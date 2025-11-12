<?php
/**
 * Clase para asignación automática de mecánicos a citas
 * 
 * Reglas:
 * - Asignación equitativa entre mecánicos
 * - Mínimo 1 hora de separación entre citas (si tiene cita a las 7, la siguiente puede ser a las 9)
 * - Máximo 10 trabajos por día por mecánico
 */
class MechanicAssignment {
    private $pdo;
    private $config;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->config = require __DIR__ . '/../config/config.php';
    }
    
    /**
     * Asigna automáticamente un mecánico a una cita
     * 
     * @param string $date Fecha de la cita (YYYY-MM-DD)
     * @param string $time Hora de la cita (HH:MM)
     * @return int|null ID del mecánico asignado, o null si no hay mecánicos disponibles
     */
    public function assignMechanic($date, $time) {
        // Obtener todos los mecánicos disponibles
        $mechanics = $this->getAvailableMechanics();
        
        if (empty($mechanics)) {
            return null; // No hay mecánicos disponibles
        }
        
        // Convertir hora a minutos para facilitar cálculos
        $appointmentTime = $this->timeToMinutes($time);
        
        // Calcular carga de trabajo de cada mecánico para el día
        $mechanicLoads = [];
        foreach ($mechanics as $mechanic) {
            $load = $this->calculateMechanicLoad($mechanic['id'], $date, $appointmentTime);
            $mechanicLoads[$mechanic['id']] = $load;
        }
        
        // Ordenar mecánicos por carga (menor carga primero para equidad)
        usort($mechanicLoads, function($a, $b) {
            // Primero por número de citas (menor primero)
            if ($a['appointment_count'] != $b['appointment_count']) {
                return $a['appointment_count'] - $b['appointment_count'];
            }
            // Si tienen el mismo número, priorizar el que tiene más tiempo libre
            return $b['available_slots'] - $a['available_slots'];
        });
        
        // Intentar asignar al mecánico con menor carga que cumpla las restricciones
        foreach ($mechanicLoads as $load) {
            $mechanicId = $load['mechanic_id'];
            
            // Verificar límite de 10 trabajos por día
            if ($load['appointment_count'] >= 10) {
                continue; // Este mecánico ya tiene 10 trabajos
            }
            
            // Verificar separación de 1 hora (si tiene cita a las 7, la siguiente puede ser a las 9)
            if ($this->hasTimeConflict($mechanicId, $date, $appointmentTime)) {
                continue; // Este mecánico tiene conflicto de tiempo
            }
            
            // Este mecánico es válido
            return $mechanicId;
        }
        
        // Si ningún mecánico cumple las restricciones, retornar null
        return null;
    }
    
    /**
     * Obtiene todos los mecánicos disponibles (usuarios con role_id = 2)
     * 
     * @return array Lista de mecánicos
     */
    private function getAvailableMechanics() {
        $dbType = $this->config['db_type'] ?? 'mysql';
        
        // Consulta unificada que funciona para ambos tipos de base de datos
        // Busca usuarios con role_id = 2 O role = 'mecanico'
        try {
            $stmt = $this->pdo->query("
                SELECT u.id, u.name, u.username, u.role_id, u.role
                FROM users u
                WHERE (u.role_id = 2 OR u.role = 'mecanico')
                ORDER BY u.id
            ");
            $mechanics = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Log para debugging (solo si hay problemas)
            if (empty($mechanics)) {
                error_log("MechanicAssignment: No se encontraron mecánicos. Verificando todos los usuarios...");
                $allUsers = $this->pdo->query("SELECT id, username, role_id, role FROM users")->fetchAll(PDO::FETCH_ASSOC);
                error_log("MechanicAssignment: Usuarios en BD: " . json_encode($allUsers));
            }
            
            return $mechanics;
        } catch (Exception $e) {
            error_log("MechanicAssignment::getAvailableMechanics error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Calcula la carga de trabajo de un mecánico para un día específico
     * 
     * @param int $mechanicId ID del mecánico
     * @param string $date Fecha (YYYY-MM-DD)
     * @param int $appointmentTime Hora de la nueva cita en minutos
     * @return array Información de carga del mecánico
     */
    private function calculateMechanicLoad($mechanicId, $date, $appointmentTime) {
        // Consulta unificada que funciona para ambos tipos de base de datos
        try {
            // Contar citas del día
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count
                FROM appointments
                WHERE mechanic_id = ? AND date = ? AND status NOT IN ('cancelada', 'finalizada')
            ");
            $stmt->execute([$mechanicId, $date]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $appointmentCount = (int)$result['count'];
            
            // Obtener todas las citas del día para calcular slots disponibles
            $stmt = $this->pdo->prepare("
                SELECT time
                FROM appointments
                WHERE mechanic_id = ? AND date = ? AND status NOT IN ('cancelada', 'finalizada')
                ORDER BY time
            ");
            $stmt->execute([$mechanicId, $date]);
            $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calcular slots disponibles (horas libres considerando separación de 1 hora)
            $availableSlots = $this->calculateAvailableSlots($appointments, $appointmentTime);
            
            return [
                'mechanic_id' => $mechanicId,
                'appointment_count' => $appointmentCount,
                'available_slots' => $availableSlots
            ];
        } catch (Exception $e) {
            error_log("MechanicAssignment::calculateMechanicLoad error: " . $e->getMessage());
            // Retornar carga alta para evitar asignar a este mecánico si hay error
            return [
                'mechanic_id' => $mechanicId,
                'appointment_count' => 999,
                'available_slots' => 0
            ];
        }
    }
    
    /**
     * Calcula cuántos slots disponibles tiene un mecánico
     * Considera que necesita 1 hora de separación (si tiene cita a las 7, la siguiente puede ser a las 9)
     * 
     * @param array $appointments Lista de citas existentes
     * @param int $newAppointmentTime Hora de la nueva cita en minutos
     * @return int Número de slots disponibles
     */
    private function calculateAvailableSlots($appointments, $newAppointmentTime) {
        // Horas de trabajo: 7:00 AM a 6:00 PM (420 a 1080 minutos)
        $workStart = 420; // 7:00 AM
        $workEnd = 1080; // 6:00 PM
        
        // Convertir citas existentes a minutos
        $appointmentTimes = [];
        foreach ($appointments as $apt) {
            $time = $this->timeToMinutes($apt['time']);
            if ($time >= $workStart && $time <= $workEnd) {
                $appointmentTimes[] = $time;
            }
        }
        
        // Agregar la nueva cita si está dentro del horario
        if ($newAppointmentTime >= $workStart && $newAppointmentTime <= $workEnd) {
            $appointmentTimes[] = $newAppointmentTime;
        }
        
        sort($appointmentTimes);
        
        // Calcular slots disponibles
        // Un slot es una ventana de 2 horas (1 hora para la cita + 1 hora de separación)
        $slots = 0;
        $currentTime = $workStart;
        
        foreach ($appointmentTimes as $aptTime) {
            // Si hay espacio antes de esta cita
            if ($aptTime - $currentTime >= 120) { // 2 horas = 120 minutos
                $slots += floor(($aptTime - $currentTime) / 120);
            }
            // Mover el tiempo actual a 2 horas después de esta cita
            $currentTime = max($currentTime, $aptTime + 120);
        }
        
        // Agregar slots restantes hasta el final del día
        if ($workEnd - $currentTime >= 120) {
            $slots += floor(($workEnd - $currentTime) / 120);
        }
        
        return $slots;
    }
    
    /**
     * Verifica si un mecánico tiene conflicto de tiempo con la nueva cita
     * Un conflicto ocurre si hay otra cita dentro de 1 hora antes o después
     * 
     * @param int $mechanicId ID del mecánico
     * @param string $date Fecha (YYYY-MM-DD)
     * @param int $appointmentTime Hora de la nueva cita en minutos
     * @return bool true si hay conflicto, false si no hay conflicto
     */
    private function hasTimeConflict($mechanicId, $date, $appointmentTime) {
        try {
            // Obtener todas las citas del mecánico para ese día
            $stmt = $this->pdo->prepare("
                SELECT time
                FROM appointments
                WHERE mechanic_id = ? AND date = ? AND status NOT IN ('cancelada', 'finalizada')
                ORDER BY time
            ");
            $stmt->execute([$mechanicId, $date]);
            $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Verificar conflictos: necesita al menos 1 hora de separación
            // Si tiene cita a las 7, la siguiente puede ser a las 9 (2 horas después)
            foreach ($appointments as $apt) {
                $existingTime = $this->timeToMinutes($apt['time']);
                $timeDiff = abs($existingTime - $appointmentTime);
                
                // Si la diferencia es menor a 120 minutos (2 horas), hay conflicto
                if ($timeDiff < 120) {
                    return true; // Hay conflicto
                }
            }
            
            return false; // No hay conflicto
        } catch (Exception $e) {
            error_log("MechanicAssignment::hasTimeConflict error: " . $e->getMessage());
            // Si hay error, asumir que hay conflicto para evitar asignar
            return true;
        }
    }
    
    /**
     * Convierte una hora (HH:MM) a minutos desde medianoche
     * 
     * @param string $time Hora en formato HH:MM o HH:MM:SS
     * @return int Minutos desde medianoche
     */
    private function timeToMinutes($time) {
        $parts = explode(':', $time);
        $hours = (int)$parts[0];
        $minutes = (int)$parts[1];
        return ($hours * 60) + $minutes;
    }
    
    /**
     * Obtiene el nombre del mecánico asignado
     * 
     * @param int $mechanicId ID del mecánico
     * @return string|null Nombre del mecánico o null si no existe
     */
    public function getMechanicName($mechanicId) {
        if (!$mechanicId) {
            return null;
        }
        
        $stmt = $this->pdo->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->execute([$mechanicId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result ? $result['name'] : null;
    }
}

