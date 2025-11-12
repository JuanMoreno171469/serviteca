<?php
require_once __DIR__ . '/Database.php';

class WhatsAppService {
    private $config;
    private $pdo;
    
    public function __construct() {
        $config = require __DIR__ . '/../config/config.php';
        $this->config = $config['whatsapp'];
        $this->pdo = Database::getConnection();
    }
    
    /**
     * Verificar si WhatsApp está habilitado
     */
    public function isEnabled() {
        return $this->config['enabled'] ?? false;
    }
    
    /**
     * Procesar mensaje recibido
     */
    public function processMessage($from, $message) {
        $message = trim($message);
        $message = strtolower($message);
        
        // Detectar comandos
        if (strpos($message, 'agendar') !== false || strpos($message, 'cita') !== false) {
            return $this->handleAppointmentRequest($from, $message);
        }
        
        if (strpos($message, 'hola') !== false || strpos($message, 'buenos días') !== false || 
            strpos($message, 'buenas tardes') !== false || strpos($message, 'buenas noches') !== false) {
            return $this->sendWelcomeMessage($from);
        }
        
        if (strpos($message, 'ayuda') !== false || strpos($message, 'help') !== false) {
            return $this->sendHelpMessage($from);
        }
        
        // Mensaje no reconocido
        return $this->sendDefaultResponse($from);
    }
    
    /**
     * Manejar solicitud de agendamiento
     */
    private function handleAppointmentRequest($from, $message) {
        // Extraer información del mensaje usando regex
        $data = $this->parseAppointmentMessage($message);
        
        if (!$data) {
            return $this->requestAppointmentInfo($from);
        }
        
        // Validar datos
        $validation = $this->validateAppointmentData($data);
        if (!$validation['valid']) {
            return $this->sendMessage($from, "❌ " . $validation['message']);
        }
        
        // Buscar cliente por teléfono
        $customer = $this->findOrCreateCustomer($from, $data);
        if (!$customer) {
            return $this->sendMessage($from, "❌ Error al registrar el cliente. Por favor, contacta directamente.");
        }
        
        // Buscar o crear vehículo
        $vehicle = $this->findOrCreateVehicle($customer['id'], $data);
        if (!$vehicle) {
            return $this->sendMessage($from, "❌ Error al registrar el vehículo. Por favor, contacta directamente.");
        }
        
        // Buscar tipo de servicio
        $serviceType = $this->findServiceType($data['service'] ?? '');
        if (!$serviceType) {
            return $this->sendMessage($from, "❌ Tipo de servicio no encontrado. Servicios disponibles:\n" . $this->getServiceTypesList());
        }
        
        // Crear cita
        try {
            require_once __DIR__ . '/MechanicAssignment.php';
            
            $date = $data['date'] ?? date('Y-m-d', strtotime('+1 day'));
            $time = $data['time'] ?? '10:00';
            
            // Asignar mecánico automáticamente
            $assignment = new MechanicAssignment($this->pdo);
            $mechanicId = $assignment->assignMechanic($date, $time);
            
            if ($mechanicId === null) {
                return $this->sendMessage($from, "❌ Lo sentimos, no hay mecánicos disponibles para la fecha y hora seleccionada. Por favor, intenta con otra fecha u hora.");
            }
            
            $stmt = $this->pdo->prepare("
                INSERT INTO appointments (customer_id, vehicle_id, service_type_id, date, time, status, mechanic_id) 
                VALUES (?, ?, ?, ?, ?, 'pendiente', ?)
            ");
            
            $stmt->execute([
                $customer['id'],
                $vehicle['id'],
                $serviceType['id'],
                $date,
                $time,
                $mechanicId
            ]);
            
            $appointmentId = $this->pdo->lastInsertId();
            $mechanicName = $assignment->getMechanicName($mechanicId);
            
            $response = "✅ *Cita agendada exitosamente*\n\n";
            $response .= "📋 *Detalles de la cita:*\n";
            $response .= "👤 Cliente: " . $customer['name'] . "\n";
            $response .= "🚗 Vehículo: " . $vehicle['plate'] . "\n";
            $response .= "🔧 Servicio: " . $serviceType['name'] . "\n";
            $response .= "📅 Fecha: " . date('d/m/Y', strtotime($date)) . "\n";
            $response .= "⏰ Hora: " . $time . "\n";
            $response .= "👨‍🔧 Mecánico: " . $mechanicName . "\n";
            $response .= "\n📝 ID de cita: #" . $appointmentId . "\n\n";
            $response .= "Te confirmaremos la cita próximamente. ¡Gracias por elegirnos!";
            
            return $this->sendMessage($from, $response);
            
        } catch (Exception $e) {
            error_log("Error creating appointment: " . $e->getMessage());
            return $this->sendMessage($from, "❌ Error al agendar la cita. Por favor, intenta nuevamente o contacta directamente.");
        }
    }
    
    /**
     * Parsear mensaje para extraer información de cita
     */
    private function parseAppointmentMessage($message) {
        $data = [];
        
        // Extraer fecha (formato: dd/mm/yyyy, dd-mm-yyyy, dd mm yyyy)
        if (preg_match('/(\d{1,2})[\/\-\s]+(\d{1,2})[\/\-\s]+(\d{4})/', $message, $matches)) {
            $data['date'] = sprintf('%04d-%02d-%02d', $matches[3], $matches[2], $matches[1]);
        } elseif (preg_match('/(\d{4})[\/\-\s]+(\d{1,2})[\/\-\s]+(\d{1,2})/', $message, $matches)) {
            $data['date'] = sprintf('%04d-%02d-%02d', $matches[1], $matches[2], $matches[3]);
        }
        
        // Extraer hora (formato: HH:MM, HHMM, HH MM)
        if (preg_match('/(\d{1,2}):?(\d{2})\s*(am|pm)?/i', $message, $matches)) {
            $hour = (int)$matches[1];
            $minute = (int)$matches[2];
            $ampm = strtolower($matches[3] ?? '');
            
            if ($ampm === 'pm' && $hour < 12) $hour += 12;
            if ($ampm === 'am' && $hour === 12) $hour = 0;
            
            $data['time'] = sprintf('%02d:%02d', $hour, $minute);
        }
        
        // Extraer placa del vehículo
        if (preg_match('/([A-Z]{2,3}[-\s]?\d{3}[A-Z]?|[A-Z]{3}[-\s]?\d{2,3})/i', $message, $matches)) {
            $data['plate'] = strtoupper(str_replace(['-', ' '], '', $matches[1]));
        }
        
        // Extraer nombre del cliente
        if (preg_match('/nombre[:\s]+([a-záéíóúñ\s]+)/i', $message, $matches)) {
            $data['name'] = trim($matches[1]);
        }
        
        // Extraer teléfono
        if (preg_match('/tel[ée]fono[:\s]+(\+?\d{7,15})/i', $message, $matches)) {
            $data['phone'] = $matches[1];
        }
        
        // Extraer servicio
        $services = ['aceite', 'frenos', 'alineación', 'balanceo', 'diagnóstico', 'llantas', 'revisión'];
        foreach ($services as $service) {
            if (strpos($message, $service) !== false) {
                $data['service'] = $service;
                break;
            }
        }
        
        return !empty($data) ? $data : null;
    }
    
    /**
     * Validar datos de cita
     */
    private function validateAppointmentData($data) {
        if (empty($data['plate'])) {
            return ['valid' => false, 'message' => 'Por favor, proporciona la placa del vehículo.'];
        }
        
        if (empty($data['date'])) {
            return ['valid' => false, 'message' => 'Por favor, proporciona la fecha deseada (formato: dd/mm/yyyy).'];
        }
        
        // Validar que la fecha no sea pasada
        if (strtotime($data['date']) < strtotime('today')) {
            return ['valid' => false, 'message' => 'La fecha debe ser hoy o una fecha futura.'];
        }
        
        if (empty($data['time'])) {
            $data['time'] = '10:00'; // Hora por defecto
        }
        
        return ['valid' => true, 'data' => $data];
    }
    
    /**
     * Buscar o crear cliente
     */
    private function findOrCreateCustomer($phone, $data) {
        // Limpiar número de teléfono
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Buscar cliente existente
        $stmt = $this->pdo->prepare("SELECT * FROM customers WHERE phone = ? OR phone LIKE ?");
        $stmt->execute([$phone, '%' . substr($phone, -10) . '%']);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($customer) {
            return $customer;
        }
        
        // Crear nuevo cliente
        $name = $data['name'] ?? 'Cliente WhatsApp';
        
        try {
            $stmt = $this->pdo->prepare("INSERT INTO customers (name, phone) VALUES (?, ?)");
            $stmt->execute([$name, $phone]);
            
            $customerId = $this->pdo->lastInsertId();
            return ['id' => $customerId, 'name' => $name, 'phone' => $phone];
        } catch (Exception $e) {
            error_log("Error creating customer: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Buscar o crear vehículo
     */
    private function findOrCreateVehicle($customerId, $data) {
        if (empty($data['plate'])) {
            return null;
        }
        
        // Buscar vehículo existente
        $stmt = $this->pdo->prepare("SELECT * FROM vehicles WHERE plate = ? AND customer_id = ?");
        $stmt->execute([$data['plate'], $customerId]);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($vehicle) {
            return $vehicle;
        }
        
        // Crear nuevo vehículo
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO vehicles (customer_id, plate, brand, model) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $customerId,
                $data['plate'],
                $data['brand'] ?? 'Sin especificar',
                $data['model'] ?? 'Sin especificar'
            ]);
            
            $vehicleId = $this->pdo->lastInsertId();
            return ['id' => $vehicleId, 'plate' => $data['plate']];
        } catch (Exception $e) {
            error_log("Error creating vehicle: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Buscar tipo de servicio
     */
    private function findServiceType($service) {
        $serviceMap = [
            'aceite' => 'Cambio de aceite',
            'frenos' => 'Revisión de frenos',
            'alineación' => 'Alineación y balanceo',
            'balanceo' => 'Alineación y balanceo',
            'diagnóstico' => 'Diagnóstico general',
            'llantas' => 'Cambio de llantas',
            'revisión' => 'Diagnóstico general'
        ];
        
        $serviceName = $serviceMap[strtolower($service)] ?? $service;
        
        $stmt = $this->pdo->prepare("SELECT * FROM service_types WHERE name LIKE ? LIMIT 1");
        $stmt->execute(['%' . $serviceName . '%']);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Obtener lista de servicios
     */
    private function getServiceTypesList() {
        $stmt = $this->pdo->query("SELECT name FROM service_types ORDER BY name");
        $services = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return implode("\n- ", $services);
    }
    
    /**
     * Solicitar información de cita
     */
    private function requestAppointmentInfo($from) {
        $message = "📅 *Para agendar una cita, necesito la siguiente información:*\n\n";
        $message .= "1️⃣ *Placa del vehículo* (ejemplo: ABC123)\n";
        $message .= "2️⃣ *Fecha* (ejemplo: 25/12/2024)\n";
        $message .= "3️⃣ *Hora* (ejemplo: 10:00 o 2:00 PM)\n";
        $message .= "4️⃣ *Tipo de servicio* (ejemplo: cambio de aceite)\n\n";
        $message .= "Puedes escribir todo en un mensaje, por ejemplo:\n";
        $message .= "*Agendar cita para el 25/12/2024 a las 10:00, placa ABC123, cambio de aceite*\n\n";
        $message .= "Servicios disponibles:\n- " . $this->getServiceTypesList();
        
        return $this->sendMessage($from, $message);
    }
    
    /**
     * Enviar mensaje de bienvenida
     */
    private function sendWelcomeMessage($from) {
        $message = "👋 *¡Hola! Bienvenido a Serviteca*\n\n";
        $message .= "Estoy aquí para ayudarte a agendar tu cita.\n\n";
        $message .= "Para agendar una cita, escribe:\n";
        $message .= "*Agendar cita*\n\n";
        $message .= "O escribe *ayuda* para más información.";
        
        return $this->sendMessage($from, $message);
    }
    
    /**
     * Enviar mensaje de ayuda
     */
    private function sendHelpMessage($from) {
        $message = "📋 *Comandos disponibles:*\n\n";
        $message .= "🔹 *Agendar cita* - Para programar una nueva cita\n";
        $message .= "🔹 *Hola* - Mensaje de bienvenida\n";
        $message .= "🔹 *Ayuda* - Mostrar esta ayuda\n\n";
        $message .= "*Ejemplo de agendamiento:*\n";
        $message .= "Agendar cita para el 25/12/2024 a las 10:00, placa ABC123, cambio de aceite";
        
        return $this->sendMessage($from, $message);
    }
    
    /**
     * Enviar respuesta por defecto
     */
    private function sendDefaultResponse($from) {
        $message = "No entendí tu mensaje. 😅\n\n";
        $message .= "Escribe *agendar cita* para programar una cita o *ayuda* para ver los comandos disponibles.";
        
        return $this->sendMessage($from, $message);
    }
    
    /**
     * Enviar mensaje
     */
    public function sendMessage($to, $message) {
        if (!$this->isEnabled()) {
            return false;
        }
        
        $provider = $this->config['provider'] ?? 'twilio';
        
        if ($provider === 'twilio') {
            return $this->sendViaTwilio($to, $message);
        } elseif ($provider === 'cloud_api') {
            return $this->sendViaCloudAPI($to, $message);
        }
        
        return false;
    }
    
    /**
     * Enviar mensaje vía Twilio
     */
    private function sendViaTwilio($to, $message) {
        $twilioConfig = $this->config['twilio'];
        
        if (empty($twilioConfig['account_sid']) || empty($twilioConfig['auth_token'])) {
            error_log("Twilio credentials not configured");
            return false;
        }
        
        $url = "https://api.twilio.com/2010-04-01/Accounts/{$twilioConfig['account_sid']}/Messages.json";
        
        $data = [
            'From' => $twilioConfig['from_number'],
            'To' => $to,
            'Body' => $message
        ];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, "{$twilioConfig['account_sid']}:{$twilioConfig['auth_token']}");
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode === 201;
    }
    
    /**
     * Enviar mensaje vía WhatsApp Cloud API
     */
    private function sendViaCloudAPI($to, $message) {
        $cloudConfig = $this->config['cloud_api'];
        
        if (empty($cloudConfig['access_token']) || empty($cloudConfig['phone_number_id'])) {
            error_log("WhatsApp Cloud API credentials not configured");
            return false;
        }
        
        $url = "https://graph.facebook.com/v18.0/{$cloudConfig['phone_number_id']}/messages";
        
        $data = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'text',
            'text' => ['body' => $message]
        ];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$cloudConfig['access_token']}",
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode === 200;
    }
}



