<?php
require_once __DIR__ . '/../../lib/MechanicAssignment.php';
require_once __DIR__ . '/../../lib/Auth.php';

// Obtener usuario actual
Auth::startSession();
$currentUser = Auth::getUser();
$isMechanic = Auth::isMecanico();
$currentUserId = $currentUser['id'] ?? null;

// Obtener tipo de base de datos
$cfg = require __DIR__ . '/../../config/config.php';
$dbType = $cfg['db_type'] ?? 'mysql';

// Procesar acciones de citas
if ($_POST['action'] ?? '') {
    switch ($_POST['action']) {
        case 'registrar':
            // Los mecánicos no pueden crear citas
            if ($isMechanic) {
                echo '<div class="alert danger pulse">❌ No tienes permisos para crear citas. Solo puedes ver y gestionar tus citas asignadas.</div>';
                break;
            }
            
            // Si es cliente, auto-asignar su customer_id
            if (Auth::isCliente() && !isset($_POST['customer_id'])) {
                $userName = $currentUser['name'] ?? '';
                if ($userName) {
                    $stmt = $pdo->prepare("SELECT id FROM customers WHERE name = ? LIMIT 1");
                    $stmt->execute([$userName]);
                    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($customer) {
                        $_POST['customer_id'] = $customer['id'];
                    } else {
                        echo '<div class="alert danger pulse">❌ No se encontró tu información de cliente. Por favor, contacta al administrador.</div>';
                        break;
                    }
                } else {
                    echo '<div class="alert danger pulse">❌ No se pudo identificar tu usuario. Por favor, inicia sesión nuevamente.</div>';
                    break;
                }
            }
            
            // Verificar si existe la columna mechanic_id
            $hasMechanicId = false;
            try {
                if ($dbType === 'mysql') {
                    $checkStmt = $pdo->query("SHOW COLUMNS FROM appointments LIKE 'mechanic_id'");
                    $hasMechanicId = $checkStmt->rowCount() > 0;
                } else {
                    $checkStmt = $pdo->query("PRAGMA table_info(appointments)");
                    $columns = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($columns as $col) {
                        if ($col['name'] === 'mechanic_id') {
                            $hasMechanicId = true;
                            break;
                        }
                    }
                }
            } catch (Exception $e) {
                error_log("Error verificando columna mechanic_id: " . $e->getMessage());
                $hasMechanicId = false;
            }
            
            // Log para debugging
            if (!$hasMechanicId) {
                error_log("La columna mechanic_id no existe en la tabla appointments. Ejecuta la migración: public/migrate-mechanic-id.php");
            }
            
            if ($hasMechanicId) {
                // Asignar mecánico automáticamente
                try {
                    $assignment = new MechanicAssignment($pdo);
                    $mechanicId = $assignment->assignMechanic($_POST['date'], $_POST['time']);
                    
                    if ($mechanicId === null) {
                        // Verificar si hay mecánicos registrados
                        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role_id = 2 OR role = 'mecanico'");
                        $mechCount = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($mechCount['count'] == 0) {
                            echo '<div class="alert danger pulse">❌ No hay mecánicos registrados en el sistema. Por favor, registra al menos un mecánico antes de crear citas.</div>';
                        } else {
                            echo '<div class="alert danger pulse">❌ No hay mecánicos disponibles para esta fecha y hora. Todos los mecánicos tienen el máximo de trabajos (10) o tienen conflictos de horario. Por favor, intenta con otra fecha u hora.</div>';
                        }
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO appointments (customer_id, vehicle_id, service_type_id, date, time, status, mechanic_id) VALUES (?, ?, ?, ?, ?, 'pendiente', ?)");
                        $stmt->execute([$_POST['customer_id'], $_POST['vehicle_id'], $_POST['service_type_id'], $_POST['date'], $_POST['time'], $mechanicId]);
                        
                        $appointmentId = $pdo->lastInsertId();
                        $mechanicName = $assignment->getMechanicName($mechanicId);
                        
                        // Obtener información completa de la cita para el email
                        $stmt = $pdo->prepare("
                            SELECT a.*, c.name as customer_name, c.email as customer_email, 
                                   v.plate as vehicle_plate, st.name as service_name, u.name as mechanic_name
                            FROM appointments a
                            JOIN customers c ON c.id = a.customer_id
                            JOIN vehicles v ON v.id = a.vehicle_id
                            JOIN service_types st ON st.id = a.service_type_id
                            LEFT JOIN users u ON u.id = a.mechanic_id
                            WHERE a.id = ?
                        ");
                        $stmt->execute([$appointmentId]);
                        $appointmentData = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($appointmentData) {
                            // Enviar notificaciones por correo
                            try {
                                require_once __DIR__ . '/../../lib/EmailService.php';
                                $emailService = new EmailService();
                                
                                // Enviar notificación al administrador
                                $emailService->sendAdminNotification($appointmentData);
                                
                                // Enviar confirmación al cliente
                                if (!empty($appointmentData['customer_email'])) {
                                    $emailService->sendCustomerConfirmation($appointmentData['customer_email'], $appointmentData);
                                }
                            } catch (Exception $e) {
                                error_log("Error enviando correos: " . $e->getMessage());
                                // No mostrar error al usuario, solo loguear
                            }
                        }
                        
                        echo '<div class="alert success pulse">✅ Cita registrada exitosamente. Mecánico asignado: <strong>' . htmlspecialchars($mechanicName) . '</strong></div>';
                    }
                } catch (Exception $e) {
                    error_log("Error en asignación de mecánico: " . $e->getMessage());
                    echo '<div class="alert danger pulse">❌ Error al asignar mecánico: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
            } else {
                // Si no existe la columna, insertar sin mechanic_id
                $stmt = $pdo->prepare("INSERT INTO appointments (customer_id, vehicle_id, service_type_id, date, time, status) VALUES (?, ?, ?, ?, ?, 'pendiente')");
                $stmt->execute([$_POST['customer_id'], $_POST['vehicle_id'], $_POST['service_type_id'], $_POST['date'], $_POST['time']]);
                
                $appointmentId = $pdo->lastInsertId();
                
                // Obtener información completa de la cita para el email
                $stmt = $pdo->prepare("
                    SELECT a.*, c.name as customer_name, c.email as customer_email, 
                           v.plate as vehicle_plate, st.name as service_name, NULL as mechanic_name
                    FROM appointments a
                    JOIN customers c ON c.id = a.customer_id
                    JOIN vehicles v ON v.id = a.vehicle_id
                    JOIN service_types st ON st.id = a.service_type_id
                    WHERE a.id = ?
                ");
                $stmt->execute([$appointmentId]);
                $appointmentData = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($appointmentData) {
                    // Enviar notificaciones por correo
                    try {
                        require_once __DIR__ . '/../../lib/EmailService.php';
                        $emailService = new EmailService();
                        
                        // Enviar notificación al administrador
                        $emailService->sendAdminNotification($appointmentData);
                        
                        // Enviar confirmación al cliente
                        if (!empty($appointmentData['customer_email'])) {
                            $emailService->sendCustomerConfirmation($appointmentData['customer_email'], $appointmentData);
                        }
                    } catch (Exception $e) {
                        error_log("Error enviando correos: " . $e->getMessage());
                        // No mostrar error al usuario, solo loguear
                    }
                }
                
                echo '<div class="alert success pulse">✅ Cita registrada exitosamente. <small style="opacity: 0.8;">Nota: Ejecuta la migración para habilitar la asignación automática de mecánicos. <a href="?page=migrate-mechanic-id" style="color: #FFFFFF; text-decoration: underline;">Ejecutar migración ahora</a></small></div>';
            }
            break;
        case 'modificar':
            // Los mecánicos no pueden modificar citas (solo cambiar estado)
            if ($isMechanic) {
                echo '<div class="alert danger pulse">❌ No tienes permisos para modificar citas. Solo puedes cambiar el estado de tus citas asignadas.</div>';
                break;
            }
            
            // Verificar si existe la columna mechanic_id
            $hasMechanicId = false;
            try {
                if ($dbType === 'mysql') {
                    $checkStmt = $pdo->query("SHOW COLUMNS FROM appointments LIKE 'mechanic_id'");
                    $hasMechanicId = $checkStmt->rowCount() > 0;
                } else {
                    $checkStmt = $pdo->query("PRAGMA table_info(appointments)");
                    $columns = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($columns as $col) {
                        if ($col['name'] === 'mechanic_id') {
                            $hasMechanicId = true;
                            break;
                        }
                    }
                }
            } catch (Exception $e) {
                $hasMechanicId = false;
            }
            
            if ($hasMechanicId) {
                // Si se cambió la fecha u hora, reasignar mecánico automáticamente
                $assignment = new MechanicAssignment($pdo);
                $mechanicId = $assignment->assignMechanic($_POST['date'], $_POST['time']);
                
                if ($mechanicId === null) {
                    echo '<div class="alert danger pulse">❌ No hay mecánicos disponibles para esta fecha y hora. Por favor, intenta con otra fecha u hora.</div>';
                } else {
                    // Verificar si la cita tiene mechanic_id (para compatibilidad con citas antiguas)
                    $stmt = $pdo->prepare("SELECT mechanic_id FROM appointments WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $currentAppt = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($currentAppt && $currentAppt['mechanic_id']) {
                        // Si ya tiene mecánico asignado y la fecha/hora cambió, reasignar
                        $stmt = $pdo->prepare("UPDATE appointments SET customer_id=?, vehicle_id=?, service_type_id=?, date=?, time=?, status=?, mechanic_id=? WHERE id=?");
                        $stmt->execute([$_POST['customer_id'], $_POST['vehicle_id'], $_POST['service_type_id'], $_POST['date'], $_POST['time'], $_POST['status'], $mechanicId, $_POST['id']]);
                    } else {
                        // Si no tiene mecánico, asignar uno nuevo
                        $stmt = $pdo->prepare("UPDATE appointments SET customer_id=?, vehicle_id=?, service_type_id=?, date=?, time=?, status=?, mechanic_id=? WHERE id=?");
                        $stmt->execute([$_POST['customer_id'], $_POST['vehicle_id'], $_POST['service_type_id'], $_POST['date'], $_POST['time'], $_POST['status'], $mechanicId, $_POST['id']]);
                    }
                    
                    $mechanicName = $assignment->getMechanicName($mechanicId);
                    echo '<div class="alert success pulse">🔧 Cita modificada exitosamente. Mecánico asignado: <strong>' . htmlspecialchars($mechanicName) . '</strong></div>';
                }
            } else {
                // Si no existe la columna, actualizar sin mechanic_id
                $stmt = $pdo->prepare("UPDATE appointments SET customer_id=?, vehicle_id=?, service_type_id=?, date=?, time=?, status=? WHERE id=?");
                $stmt->execute([$_POST['customer_id'], $_POST['vehicle_id'], $_POST['service_type_id'], $_POST['date'], $_POST['time'], $_POST['status'], $_POST['id']]);
                echo '<div class="alert success pulse">🔧 Cita modificada exitosamente</div>';
            }
            break;
        case 'cancelar':
            // Los mecánicos no pueden cancelar citas
            if ($isMechanic) {
                echo '<div class="alert danger pulse">❌ No tienes permisos para cancelar citas.</div>';
                break;
            }
            $stmt = $pdo->prepare("DELETE FROM appointments WHERE id=?");
            $stmt->execute([$_POST['id']]);
            echo '<div class="alert danger pulse">❌ Cita cancelada</div>';
            break;
        case 'cambiar_estado':
            $appointmentId = (int)$_POST['appointment_id'];
            $newStatus = $_POST['new_status'];
            
            // Validar estado
            $validStatuses = ['pendiente', 'en curso', 'finalizada'];
            if (in_array($newStatus, $validStatuses)) {
                // Si es mecánico, verificar que la cita esté asignada a él
                if ($isMechanic) {
                    // Asegurar que currentUserId sea un entero
                    $currentUserId = (int)($currentUser['id'] ?? 0);
                    
                    // Verificar si existe la columna mechanic_id
                    $checkHasMechanicId = false;
                    try {
                        if ($dbType === 'mysql') {
                            $checkStmt = $pdo->query("SHOW COLUMNS FROM appointments LIKE 'mechanic_id'");
                            $checkHasMechanicId = $checkStmt->rowCount() > 0;
                        } else {
                            $checkStmt = $pdo->query("PRAGMA table_info(appointments)");
                            $columns = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($columns as $col) {
                                if ($col['name'] === 'mechanic_id') {
                                    $checkHasMechanicId = true;
                                    break;
                                }
                            }
                        }
                    } catch (Exception $e) {
                        $checkHasMechanicId = false;
                    }
                    
                    if ($checkHasMechanicId) {
                        $stmt = $pdo->prepare("SELECT mechanic_id FROM appointments WHERE id = ?");
                        $stmt->execute([$appointmentId]);
                        $appt = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if (!$appt) {
                            echo '<div class="alert danger pulse">❌ Cita no encontrada.</div>';
                            break;
                        }
                        
                        $apptMechanicId = (int)($appt['mechanic_id'] ?? 0);
                        
                        if ($apptMechanicId != $currentUserId) {
                            echo '<div class="alert danger pulse">❌ No tienes permisos para cambiar el estado de esta cita. Solo puedes gestionar tus propias citas asignadas.</div>';
                            break;
                        }
                    } else {
                        // Si no existe la columna mechanic_id, no permitir cambiar estado (por seguridad)
                        echo '<div class="alert danger pulse">❌ No se puede cambiar el estado. La columna mechanic_id no existe en la base de datos. Ejecuta la migración primero.</div>';
                        break;
                    }
                }
                
                $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
                $stmt->execute([$newStatus, $appointmentId]);
                
                $statusIcons = [
                    'pendiente' => '⏰',
                    'en curso' => '🔧',
                    'finalizada' => '✅'
                ];
                
                $icon = $statusIcons[$newStatus] ?? '📊';
                echo '<div class="alert success pulse">'.$icon.' Estado cambiado a "<strong>'.htmlspecialchars($newStatus).'</strong>" exitosamente</div>';
            } else {
                echo '<div class="alert danger pulse">❌ Estado no válido</div>';
            }
            break;
    }
}

// Si es mecánico, forzar día de hoy
if ($isMechanic) {
    $year = (int)date('Y');
    $month = (int)date('n');
    $day = (int)date('j');
} else {
    $year = (int)($_GET['y'] ?? date('Y'));
    $month = (int)($_GET['m'] ?? date('n'));
    $day = (int)($_GET['d'] ?? date('j'));
}
$firstDay = mktime(0,0,0,$month,1,$year);
$daysInMonth = (int)date('t', $firstDay);
$startWeekday = (int)date('N', $firstDay);

// Obtener citas del mes
// Compatible con MySQL y SQLite
$cfg = require __DIR__ . '/../../config/config.php';
$dbType = $cfg['db_type'] ?? 'mysql';

// Verificar si existe la columna mechanic_id
$hasMechanicId = false;
try {
    if ($dbType === 'mysql') {
        $checkStmt = $pdo->query("SHOW COLUMNS FROM appointments LIKE 'mechanic_id'");
        $hasMechanicId = $checkStmt->rowCount() > 0;
    } else {
        $checkStmt = $pdo->query("PRAGMA table_info(appointments)");
        $columns = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($columns as $col) {
            if ($col['name'] === 'mechanic_id') {
                $hasMechanicId = true;
                break;
            }
        }
    }
} catch (Exception $e) {
    // Si hay error, asumir que no existe
    $hasMechanicId = false;
}

// Si es mecánico, filtrar solo citas del día de hoy y mañana asignadas a él
if ($isMechanic) {
    $today = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    
    // Asegurar que currentUserId sea un entero
    $currentUserId = (int)($currentUser['id'] ?? 0);
    
    // Debug: Log para verificar valores
    if (!$currentUserId) {
        error_log("Mechanic view: currentUserId es null o 0. currentUser: " . json_encode($currentUser));
    }
    
    if ($dbType === 'mysql') {
        if ($hasMechanicId) {
            // Usar CAST para asegurar comparación correcta de tipos
            // Filtrar por hoy y mañana
            $stmt = $pdo->prepare("
              SELECT a.*, c.name as customer, v.plate, st.name as service_name, u.name as mechanic_name
              FROM appointments a
              JOIN customers c ON c.id = a.customer_id
              JOIN vehicles v ON v.id = a.vehicle_id
              JOIN service_types st ON st.id = a.service_type_id
              LEFT JOIN users u ON u.id = a.mechanic_id
              WHERE (a.date = :today OR a.date = :tomorrow) 
                AND CAST(a.mechanic_id AS UNSIGNED) = :mechanic_id
              ORDER BY a.date, a.time
            ");
            $stmt->execute([':today' => $today, ':tomorrow' => $tomorrow, ':mechanic_id' => $currentUserId]);
        } else {
            // Si no existe mechanic_id, no mostrar citas (no se puede asignar sin la columna)
            $stmt = $pdo->prepare("
              SELECT a.*, c.name as customer, v.plate, st.name as service_name, NULL as mechanic_name
              FROM appointments a
              JOIN customers c ON c.id = a.customer_id
              JOIN vehicles v ON v.id = a.vehicle_id
              JOIN service_types st ON st.id = a.service_type_id
              WHERE (a.date = :today OR a.date = :tomorrow) AND 1=0
              ORDER BY a.date, a.time
            ");
            $stmt->execute([':today' => $today, ':tomorrow' => $tomorrow]);
        }
    } else {
        if ($hasMechanicId) {
            // Para SQLite, usar CAST también
            // Filtrar por hoy y mañana
            $stmt = $pdo->prepare("
              SELECT a.*, c.name as customer, v.plate, st.name as service_name, u.name as mechanic_name
              FROM appointments a
              JOIN customers c ON c.id = a.customer_id
              JOIN vehicles v ON v.id = a.vehicle_id
              JOIN service_types st ON st.id = a.service_type_id
              LEFT JOIN users u ON u.id = a.mechanic_id
              WHERE (a.date = :today OR a.date = :tomorrow) 
                AND CAST(a.mechanic_id AS INTEGER) = :mechanic_id
              ORDER BY a.date, a.time
            ");
            $stmt->execute([':today' => $today, ':tomorrow' => $tomorrow, ':mechanic_id' => $currentUserId]);
        } else {
            $stmt = $pdo->prepare("
              SELECT a.*, c.name as customer, v.plate, st.name as service_name, NULL as mechanic_name
              FROM appointments a
              JOIN customers c ON c.id = a.customer_id
              JOIN vehicles v ON v.id = a.vehicle_id
              JOIN service_types st ON st.id = a.service_type_id
              WHERE (a.date = :today OR a.date = :tomorrow) AND 1=0
              ORDER BY a.date, a.time
            ");
            $stmt->execute([':today' => $today, ':tomorrow' => $tomorrow]);
        }
    }
    
    // Debug: Verificar cuántas citas se encontraron
    $appts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    error_log("Mechanic view: Usuario ID=$currentUserId, Fecha hoy=$today, Fecha mañana=$tomorrow, Citas encontradas=" . count($appts));
    if (count($appts) == 0 && $hasMechanicId) {
        // Verificar si hay citas del día sin asignar o asignadas a otros mecánicos
        $debugStmt = $pdo->prepare("
            SELECT a.id, a.date, a.time, a.mechanic_id, u.name as mechanic_name
            FROM appointments a
            LEFT JOIN users u ON u.id = a.mechanic_id
            WHERE a.date = :today OR a.date = :tomorrow
            LIMIT 10
        ");
        $debugStmt->execute([':today' => $today, ':tomorrow' => $tomorrow]);
        $debugAppts = $debugStmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Mechanic view: Todas las citas de hoy y mañana: " . json_encode($debugAppts));
    }
} else {
    // Para admin y otros roles, mostrar todas las citas del mes
    if ($dbType === 'mysql') {
        if ($hasMechanicId) {
            $stmt = $pdo->prepare("
              SELECT a.*, c.name as customer, v.plate, st.name as service_name, u.name as mechanic_name
              FROM appointments a
              JOIN customers c ON c.id = a.customer_id
              JOIN vehicles v ON v.id = a.vehicle_id
              JOIN service_types st ON st.id = a.service_type_id
              LEFT JOIN users u ON u.id = a.mechanic_id
              WHERE YEAR(a.date) = :y AND MONTH(a.date) = :m2
              ORDER BY a.time
            ");
        } else {
            $stmt = $pdo->prepare("
              SELECT a.*, c.name as customer, v.plate, st.name as service_name, NULL as mechanic_name
              FROM appointments a
              JOIN customers c ON c.id = a.customer_id
              JOIN vehicles v ON v.id = a.vehicle_id
              JOIN service_types st ON st.id = a.service_type_id
              WHERE YEAR(a.date) = :y AND MONTH(a.date) = :m2
              ORDER BY a.time
            ");
        }
    } else {
        if ($hasMechanicId) {
            $stmt = $pdo->prepare("
              SELECT a.*, c.name as customer, v.plate, st.name as service_name, u.name as mechanic_name
              FROM appointments a
              JOIN customers c ON c.id = a.customer_id
              JOIN vehicles v ON v.id = a.vehicle_id
              JOIN service_types st ON st.id = a.service_type_id
              LEFT JOIN users u ON u.id = a.mechanic_id
              WHERE strftime('%Y', a.date) = :y AND strftime('%m', a.date) = :m2
              ORDER BY a.time
            ");
        } else {
            $stmt = $pdo->prepare("
              SELECT a.*, c.name as customer, v.plate, st.name as service_name, NULL as mechanic_name
              FROM appointments a
              JOIN customers c ON c.id = a.customer_id
              JOIN vehicles v ON v.id = a.vehicle_id
              JOIN service_types st ON st.id = a.service_type_id
              WHERE strftime('%Y', a.date) = :y AND strftime('%m', a.date) = :m2
              ORDER BY a.time
            ");
        }
    }
    $stmt->execute([':y'=>sprintf('%04d',$year), ':m2'=>sprintf('%02d',$month)]);
    $appts = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
// Nota: Si es mecánico, $appts ya se obtuvo arriba en el bloque if ($isMechanic)

// Agrupar por día
$byDay = [];
foreach ($appts as $a) {
  $d = (int)substr($a['date'],8,2);
  $byDay[$d][] = $a;
}

// Obtener datos para formularios
$customers = $pdo->query("SELECT id, name FROM customers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$serviceTypes = $pdo->query("SELECT id, name FROM service_types ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Si es cliente, buscar su customer_id asociado (por nombre) y verificar si tiene vehículos
$clientCustomerId = null;
$clientHasVehicles = false;
if ($isMechanic === false && Auth::isCliente()) {
    $userName = $currentUser['name'] ?? '';
    if ($userName) {
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE name = ? LIMIT 1");
        $stmt->execute([$userName]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($customer) {
            $clientCustomerId = $customer['id'];
            // Verificar si tiene vehículos
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM vehicles WHERE customer_id = ?");
            $stmt->execute([$clientCustomerId]);
            $vehicleCount = $stmt->fetch(PDO::FETCH_ASSOC);
            $clientHasVehicles = ($vehicleCount['count'] > 0);
        }
    }
}

$monthNames = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
?>

<style>
/* Background image */
body {
    background-image: url('../assets/img/background.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    background-attachment: fixed;
    min-height: 100vh;
}

.alert {
    padding: 15px 20px;
    border-radius: 10px;
    margin: 15px 0;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
}
.alert.success {
    background: #DC143C;
    color: #FFFFFF;
    border: 2px solid #000000;
}
.alert.danger {
    background: #DC143C;
    color: #FFFFFF;
    border: 2px solid #000000;
}
.floating-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: #DC143C;
    color: #FFFFFF;
    border: 2px solid #DC143C;
    font-size: 24px;
    cursor: pointer;
    box-shadow: 0 10px 30px rgba(220, 20, 60, 0.4);
    transition: all 0.3s ease;
    z-index: 999;
}
.floating-btn:hover {
    transform: scale(1.1) rotate(180deg);
    box-shadow: 0 15px 40px rgba(220, 20, 60, 0.6);
    background: #FFFFFF;
    color: #DC143C;
    border-color: #DC143C;
}
.calendar-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding: 20px;
    background: #FFFFFF;
    border-radius: 15px;
    border: 2px solid #DC143C;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}
.stat-card {
    background: #FFFFFF;
    padding: 15px;
    border-radius: 10px;
    text-align: center;
    border: 2px solid #DC143C;
    transition: all 0.3s ease;
}
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(220, 20, 60, 0.3);
    border-color: #000000;
}
.day-add-btn {
    background: #FFFFFF;
    border: 2px dashed #DC143C;
    border-radius: 8px;
    padding: 5px;
    margin-top: 5px;
    cursor: pointer;
    text-align: center;
    font-size: 11px;
    color: #DC143C;
    transition: all 0.3s ease;
}
.day-add-btn:hover {
    background: #DC143C;
    color: #FFFFFF;
    border-color: #DC143C;
    transform: scale(1.05);
}

.past-day .day-add-btn {
    display: none !important;
}

/* Paleta de colores del landing: negro, blanco, rojo */
.cal-header {
    background: #DC143C !important;
    color: #FFFFFF !important;
}

.cal-header > div {
    background: #DC143C !important;
    color: #FFFFFF !important;
}

.day {
    background: #FFFFFF !important;
    border: 1px solid #DC143C !important;
    color: #000000 !important;
}

.day:hover {
    background: #FFFFFF !important;
    border-left: 3px solid #DC143C !important;
}

.day .date {
    color: #000000 !important;
}

.appt {
    background: #FFFFFF !important;
    border-left: 3px solid #DC143C !important;
    color: #000000 !important;
}

.appt:hover {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border-left-color: #000000 !important;
}

.appt.pending {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border-left-color: #DC143C !important;
}

.appt.pending:hover {
    background: #DC143C !important;
    color: #FFFFFF !important;
}

.appt.progress {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border-left-color: #DC143C !important;
}

.appt.progress:hover {
    background: #DC143C !important;
    color: #FFFFFF !important;
}

.appt.done {
    background: #FFFFFF !important;
    color: #000000 !important;
    border-left-color: #DC143C !important;
}

.appt.done:hover {
    background: #DC143C !important;
    color: #FFFFFF !important;
}

.badge.pending {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border: 2px solid #DC143C !important;
}

.badge.progress {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border: 2px solid #DC143C !important;
}

.badge.done {
    background: #FFFFFF !important;
    color: #000000 !important;
    border: 2px solid #DC143C !important;
}

.day.past-day {
    background: #FFFFFF !important;
    opacity: 0.6 !important;
    border-color: #000000 !important;
}

.day.past-day .date {
    color: #000000 !important;
    opacity: 0.5 !important;
}

.day.past-day .appt {
    background: #FFFFFF !important;
    color: #000000 !important;
    opacity: 0.5 !important;
    border-left-color: #000000 !important;
}

.day.glow {
    border: 2px solid #DC143C !important;
    box-shadow: 0 0 10px rgba(220, 20, 60, 0.3) !important;
}

.day.glow .date {
    color: #DC143C !important;
    font-weight: 700 !important;
}

/* Botones con paleta del landing */
.btn {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #DC143C !important;
}

.btn:hover {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border-color: #DC143C !important;
}

.btn.secondary {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border: 2px solid #DC143C !important;
}

.btn.secondary:hover {
    background: #DC143C !important;
    color: #FFFFFF !important;
}

.btn.success {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #DC143C !important;
}

.btn.success:hover {
    background: #FFFFFF !important;
    color: #DC143C !important;
}

.btn.danger {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #000000 !important;
}

.btn.danger:hover {
    background: #000000 !important;
    color: #FFFFFF !important;
    border-color: #DC143C !important;
}

/* Formularios */
.form-group label {
    color: #000000 !important;
}

.form-group input,
.form-group select {
    background: #FFFFFF !important;
    color: #000000 !important;
    border: 2px solid #DC143C !important;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #DC143C !important;
    box-shadow: 0 0 0 3px rgba(220, 20, 60, 0.2) !important;
}

/* Card principal */
.card {
    background: rgba(255, 255, 255, 0.95) !important;
    border: 2px solid #DC143C !important;
    color: #000000 !important;
    backdrop-filter: blur(5px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}
</style>

<!-- RF4: Observar citas en calendario -->
<div class="card">
    <div class="calendar-controls">
        <div>
            <h2 style="margin: 0; display: flex; align-items: center; gap: 10px; color: #000000;">
                <?php if ($isMechanic): ?>
                    🔧 Mis Citas de Hoy — <?= date('d/m/Y') ?>
                <?php else: ?>
                    🔧 Agenda de Citas — <?= $monthNames[$month] . ' ' . $year ?>
                <?php endif; ?>
            </h2>
        </div>
        <?php if (!$isMechanic): ?>
        <div style="display: flex; gap: 10px;">
            <?php
            $prevY = $month==1? $year-1 : $year;
            $prevM = $month==1? 12 : $month-1;
            $nextY = $month==12? $year+1 : $year;
            $nextM = $month==12? 1 : $month+1;
            ?>
            <a class="btn secondary" href="?page=citas&y=<?= $prevY ?>&m=<?= $prevM ?>">⬅️ Anterior</a>
            <a class="btn" href="?page=citas&y=<?= date('Y') ?>&m=<?= date('n') ?>">📅 Hoy</a>
            <a class="btn" href="?page=citas&y=<?= $nextY ?>&m=<?= $nextM ?>">Siguiente ➡️</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Estadísticas rápidas -->
    <div class="stats-grid">
        <?php
        $totalCitas = count($appts);
        $pendientes = count(array_filter($appts, fn($a) => $a['status'] == 'pendiente'));
        $enCurso = count(array_filter($appts, fn($a) => $a['status'] == 'en curso'));
        $finalizadas = count(array_filter($appts, fn($a) => $a['status'] == 'finalizada'));
        ?>
        <div class="stat-card">
            <div style="font-size: 24px; font-weight: 700; color: #DC143C;"><?= $totalCitas ?></div>
            <div style="font-size: 12px; color: #000000; opacity: 0.7;">Total Citas</div>
        </div>
        <div class="stat-card">
            <div style="font-size: 24px; font-weight: 700; color: #DC143C;"><?= $pendientes ?></div>
            <div style="font-size: 12px; color: #000000; opacity: 0.7;">Pendientes</div>
        </div>
        <div class="stat-card">
            <div style="font-size: 24px; font-weight: 700; color: #DC143C;"><?= $enCurso ?></div>
            <div style="font-size: 12px; color: #000000; opacity: 0.7;">En Curso</div>
        </div>
        <div class="stat-card">
            <div style="font-size: 24px; font-weight: 700; color: #DC143C;"><?= $finalizadas ?></div>
            <div style="font-size: 12px; color: #000000; opacity: 0.7;">Finalizadas</div>
        </div>
    </div>

    <?php if ($isMechanic): ?>
        <!-- Vista simplificada para mecánicos: día de hoy y mañana -->
        <?php
        // Separar citas por día
        $apptsToday = [];
        $apptsTomorrow = [];
        $todayDate = date('Y-m-d');
        $tomorrowDate = date('Y-m-d', strtotime('+1 day'));
        
        foreach ($appts as $apt) {
            if ($apt['date'] == $todayDate) {
                $apptsToday[] = $apt;
            } elseif ($apt['date'] == $tomorrowDate) {
                $apptsTomorrow[] = $apt;
            }
        }
        ?>
        
        <!-- Citas de hoy -->
        <div style="background: #FFFFFF; border: 2px solid #DC143C; border-radius: 15px; padding: 30px; margin-top: 20px;">
            <h3 style="margin: 0 0 20px 0; color: #000000; font-size: 18px; font-weight: 700; display: flex; align-items: center; gap: 10px;">
                📅 Hoy - <?php 
                $dayNames = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
                echo $dayNames[date('w')] . ', ' . date('d') . ' de ' . $monthNames[$month] . ' de ' . $year;
                ?>
            </h3>
            
            <?php if (empty($apptsToday)): ?>
                <div style="text-align: center; padding: 40px; color: #000000; opacity: 0.7;">
                    <div style="font-size: 48px; margin-bottom: 15px;">📋</div>
                    <div style="font-size: 18px; margin-bottom: 10px;">No tienes citas asignadas para hoy</div>
                    <div style="font-size: 14px;">Las citas que te asignen aparecerán aquí</div>
                </div>
            <?php else: ?>
                <div style="display: grid; gap: 15px;">
                    <?php foreach ($apptsToday as $a): 
                        $cls = $a['status']=='pendiente'?'pending':($a['status']=='en curso'?'progress':'done');
                        $id = 'modal'.$a['id'];
                        $icon = $a['status']=='pendiente'?'⏰':($a['status']=='en curso'?'🔧':'✅');
                    ?>
                        <div class="appt <?= $cls ?>" onclick="openModal('<?= $id ?>')" style="background: #FFFFFF; border: 2px solid #DC143C; border-radius: 12px; padding: 20px; cursor: pointer; transition: all 0.3s ease;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div style="flex: 1;">
                                    <div style="font-size: 24px; font-weight: 700; color: #DC143C; margin-bottom: 5px;"><?= $a['time'] ?></div>
                                    <div style="font-size: 16px; color: #000000; font-weight: 600; margin-bottom: 5px;"><?= htmlspecialchars($a['service_name']) ?></div>
                                    <div style="font-size: 14px; color: #000000; opacity: 0.7;">👤 <?= htmlspecialchars($a['customer']) ?> • 🚗 <?= htmlspecialchars($a['plate']) ?></div>
                                    <?php if (!empty($a['mechanic_name'])): ?>
                                        <div style="font-size: 13px; color: #DC143C; font-weight: 600; margin-top: 5px;">👷 <?= htmlspecialchars($a['mechanic_name']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 32px; margin-left: 20px;"><?= $icon ?></div>
                            </div>
                        </div>
                        
                        <!-- Modal para la cita -->
                        <?php
                        echo '<div id="'.$id.'" class="modal appointment-modal"><div class="content">';
                        echo '<div class="modal-header" style="background: #DC143C; color: #FFFFFF; padding: 25px; margin: 0; border-radius: 20px 20px 0 0; position: relative; border: 2px solid #000000;">';
                        echo '<button type="button" onclick="closeModalProperly(\''.$id.'\')" class="modal-close-btn" title="Cerrar">✕</button>';
                        echo '<div style="display: flex; justify-content: space-between; align-items: flex-start;">';
                        echo '<div>';
                        echo '<h2 style="margin: 0; font-size: 20px; font-weight: 700;">🔧 Cita #'.$a['id'].'</h2>';
                        echo '<p style="margin: 5px 0 0 0; font-size: 16px; opacity: 0.95; font-weight: 500;">'.htmlspecialchars($a['service_name']).'</p>';
                        echo '<p style="margin: 8px 0 0 0; font-size: 14px; opacity: 0.85;">📅 '.htmlspecialchars($a['date']).' • ⏰ '.$a['time'].'</p>';
                        if (!empty($a['mechanic_name'])) {
                            echo '<p style="margin: 8px 0 0 0; font-size: 14px; opacity: 0.85;">👷 Mecánico: <strong>'.htmlspecialchars($a['mechanic_name']).'</strong></p>';
                        }
                        echo '</div>';
                        echo '<div class="badge '.($cls).'" style="font-size: 12px; padding: 6px 12px; border-radius: 20px;">'.$icon.' '.strtoupper(htmlspecialchars($a['status'])).'</div>';
                        echo '</div>';
                        echo '</div>';
                        echo '<div style="padding: 25px;">';
                        echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">';
                        echo '<div class="info-card" style="background: #FFFFFF; padding: 20px; border-radius: 12px; border: 2px solid #DC143C;">';
                        echo '<div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">';
                        echo '<div style="width: 40px; height: 40px; background: #DC143C; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #FFFFFF;">👤</div>';
                        echo '<div>';
                        echo '<h4 style="margin: 0; color: #000000; font-size: 14px; font-weight: 600;">Cliente</h4>';
                        echo '<p style="margin: 2px 0 0 0; color: #000000; font-size: 18px; font-weight: 700;">'.htmlspecialchars($a['customer']).'</p>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                        echo '<div class="info-card" style="background: #FFFFFF; padding: 20px; border-radius: 12px; border: 2px solid #DC143C;">';
                        echo '<div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">';
                        echo '<div style="width: 40px; height: 40px; background: #000000; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #FFFFFF;">🚗</div>';
                        echo '<div>';
                        echo '<h4 style="margin: 0; color: #000000; font-size: 14px; font-weight: 600;">Vehículo</h4>';
                        echo '<p style="margin: 2px 0 0 0; color: #000000; font-size: 18px; font-weight: 700;">'.htmlspecialchars($a['plate']).'</p>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                        // Información del mecánico asignado
                        if (!empty($a['mechanic_name'])) {
                            echo '<div style="background: #FFFFFF; padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 2px solid #DC143C;">';
                            echo '<div style="display: flex; align-items: center; gap: 12px;">';
                            echo '<div style="width: 40px; height: 40px; background: #DC143C; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #FFFFFF;">👷</div>';
                            echo '<div>';
                            echo '<h4 style="margin: 0; color: #000000; font-size: 14px; font-weight: 600;">Mecánico Asignado</h4>';
                            echo '<p style="margin: 2px 0 0 0; color: #000000; font-size: 18px; font-weight: 700;">'.htmlspecialchars($a['mechanic_name']).'</p>';
                            echo '</div>';
                            echo '</div>';
                            echo '</div>';
                        }
                        echo '<div style="background: #FFFFFF; padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 2px solid #DC143C;">';
                        echo '<h3 style="margin: 0 0 15px 0; color: #000000; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">📊 Estado de la Cita</h3>';
                        echo '<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">';
                        echo '<span style="font-size: 14px; color: #000000; opacity: 0.7;">Estado actual:</span>';
                        echo '<span class="badge '.($cls).' pulse" style="font-size: 14px; padding: 10px 16px; font-weight: 600;">'.$icon.' '.htmlspecialchars($a['status']).'</span>';
                        echo '</div>';
                        echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">';
                        $stateButtons = [];
                        if ($a['status'] != 'pendiente') {
                            $stateButtons[] = '<button class="btn secondary status-btn" onclick="changeAppointmentStatus('.$a['id'].', \'pendiente\', \'⏰\')" style="font-size: 13px;">⏰ Marcar Pendiente</button>';
                        }
                        if ($a['status'] != 'en curso') {
                            $stateButtons[] = '<button class="btn status-btn" onclick="changeAppointmentStatus('.$a['id'].', \'en curso\', \'🔧\')" style="font-size: 13px;">🔧 Marcar En Curso</button>';
                        }
                        if ($a['status'] != 'finalizada') {
                            $stateButtons[] = '<button class="btn success status-btn" onclick="changeAppointmentStatus('.$a['id'].', \'finalizada\', \'✅\')" style="font-size: 13px;">✅ Marcar Finalizada</button>';
                        }
                        if (count($stateButtons) <= 2) {
                            echo implode('', $stateButtons);
                        } else {
                            echo '<div style="grid-column: 1 / -1; display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px;">';
                            echo implode('', $stateButtons);
                            echo '</div>';
                        }
                        echo '</div>';
                        echo '</div>';
                        echo '<div style="text-align: center; border-top: 2px solid #DC143C; padding-top: 20px;">';
                        echo '<button class="btn secondary" onclick="closeModal(\''.$id.'\')" style="padding: 10px 30px;">Cerrar</button>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div></div>';
                        ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Citas de mañana -->
        <div style="background: #FFFFFF; border: 2px solid #DC143C; border-radius: 15px; padding: 30px; margin-top: 20px;">
            <h3 style="margin: 0 0 20px 0; color: #000000; font-size: 18px; font-weight: 700; display: flex; align-items: center; gap: 10px;">
                📅 Mañana - <?php 
                $tomorrowDay = date('w', strtotime('+1 day'));
                $tomorrowDayNum = date('d', strtotime('+1 day'));
                $tomorrowMonth = date('n', strtotime('+1 day'));
                $tomorrowYear = date('Y', strtotime('+1 day'));
                echo $dayNames[$tomorrowDay] . ', ' . $tomorrowDayNum . ' de ' . $monthNames[$tomorrowMonth] . ' de ' . $tomorrowYear;
                ?>
            </h3>
            
            <?php if (empty($apptsTomorrow)): ?>
                <div style="text-align: center; padding: 40px; color: #000000; opacity: 0.7;">
                    <div style="font-size: 48px; margin-bottom: 15px;">📋</div>
                    <div style="font-size: 18px; margin-bottom: 10px;">No tienes citas asignadas para mañana</div>
                    <div style="font-size: 14px;">Las citas que te asignen aparecerán aquí</div>
                </div>
            <?php else: ?>
                <div style="display: grid; gap: 15px;">
                    <?php foreach ($apptsTomorrow as $a): 
                        $cls = $a['status']=='pendiente'?'pending':($a['status']=='en curso'?'progress':'done');
                        $id = 'modal'.$a['id'];
                        $icon = $a['status']=='pendiente'?'⏰':($a['status']=='en curso'?'🔧':'✅');
                    ?>
                        <div class="appt <?= $cls ?>" onclick="openModal('<?= $id ?>')" style="background: #FFFFFF; border: 2px solid #DC143C; border-radius: 12px; padding: 20px; cursor: pointer; transition: all 0.3s ease;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div style="flex: 1;">
                                    <div style="font-size: 24px; font-weight: 700; color: #DC143C; margin-bottom: 5px;"><?= $a['time'] ?></div>
                                    <div style="font-size: 16px; color: #000000; font-weight: 600; margin-bottom: 5px;"><?= htmlspecialchars($a['service_name']) ?></div>
                                    <div style="font-size: 14px; color: #000000; opacity: 0.7;">👤 <?= htmlspecialchars($a['customer']) ?> • 🚗 <?= htmlspecialchars($a['plate']) ?></div>
                                    <?php if (!empty($a['mechanic_name'])): ?>
                                        <div style="font-size: 13px; color: #DC143C; font-weight: 600; margin-top: 5px;">👷 <?= htmlspecialchars($a['mechanic_name']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 32px; margin-left: 20px;"><?= $icon ?></div>
                            </div>
                        </div>
                        
                        <!-- Modal para la cita -->
                        <?php
                        echo '<div id="'.$id.'" class="modal appointment-modal"><div class="content">';
                        echo '<div class="modal-header" style="background: #DC143C; color: #FFFFFF; padding: 25px; margin: 0; border-radius: 20px 20px 0 0; position: relative; border: 2px solid #000000;">';
                        echo '<button type="button" onclick="closeModalProperly(\''.$id.'\')" class="modal-close-btn" title="Cerrar">✕</button>';
                        echo '<div style="display: flex; justify-content: space-between; align-items: flex-start;">';
                        echo '<div>';
                        echo '<h2 style="margin: 0; font-size: 20px; font-weight: 700;">🔧 Cita #'.$a['id'].'</h2>';
                        echo '<p style="margin: 5px 0 0 0; font-size: 16px; opacity: 0.95; font-weight: 500;">'.htmlspecialchars($a['service_name']).'</p>';
                        echo '<p style="margin: 8px 0 0 0; font-size: 14px; opacity: 0.85;">📅 '.htmlspecialchars($a['date']).' • ⏰ '.$a['time'].'</p>';
                        if (!empty($a['mechanic_name'])) {
                            echo '<p style="margin: 8px 0 0 0; font-size: 14px; opacity: 0.85;">👷 Mecánico: <strong>'.htmlspecialchars($a['mechanic_name']).'</strong></p>';
                        }
                        echo '</div>';
                        echo '<div class="badge '.($cls).'" style="font-size: 12px; padding: 6px 12px; border-radius: 20px;">'.$icon.' '.strtoupper(htmlspecialchars($a['status'])).'</div>';
                        echo '</div>';
                        echo '</div>';
                        echo '<div style="padding: 25px;">';
                        echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">';
                        echo '<div class="info-card" style="background: #FFFFFF; padding: 20px; border-radius: 12px; border: 2px solid #DC143C;">';
                        echo '<div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">';
                        echo '<div style="width: 40px; height: 40px; background: #DC143C; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #FFFFFF;">👤</div>';
                        echo '<div>';
                        echo '<h4 style="margin: 0; color: #000000; font-size: 14px; font-weight: 600;">Cliente</h4>';
                        echo '<p style="margin: 2px 0 0 0; color: #000000; font-size: 18px; font-weight: 700;">'.htmlspecialchars($a['customer']).'</p>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                        echo '<div class="info-card" style="background: #FFFFFF; padding: 20px; border-radius: 12px; border: 2px solid #DC143C;">';
                        echo '<div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">';
                        echo '<div style="width: 40px; height: 40px; background: #000000; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #FFFFFF;">🚗</div>';
                        echo '<div>';
                        echo '<h4 style="margin: 0; color: #000000; font-size: 14px; font-weight: 600;">Vehículo</h4>';
                        echo '<p style="margin: 2px 0 0 0; color: #000000; font-size: 18px; font-weight: 700;">'.htmlspecialchars($a['plate']).'</p>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                        // Información del mecánico asignado
                        if (!empty($a['mechanic_name'])) {
                            echo '<div style="background: #FFFFFF; padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 2px solid #DC143C;">';
                            echo '<div style="display: flex; align-items: center; gap: 12px;">';
                            echo '<div style="width: 40px; height: 40px; background: #DC143C; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #FFFFFF;">👷</div>';
                            echo '<div>';
                            echo '<h4 style="margin: 0; color: #000000; font-size: 14px; font-weight: 600;">Mecánico Asignado</h4>';
                            echo '<p style="margin: 2px 0 0 0; color: #000000; font-size: 18px; font-weight: 700;">'.htmlspecialchars($a['mechanic_name']).'</p>';
                            echo '</div>';
                            echo '</div>';
                            echo '</div>';
                        }
                        echo '<div style="background: #FFFFFF; padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 2px solid #DC143C;">';
                        echo '<h3 style="margin: 0 0 15px 0; color: #000000; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">📊 Estado de la Cita</h3>';
                        echo '<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">';
                        echo '<span style="font-size: 14px; color: #000000; opacity: 0.7;">Estado actual:</span>';
                        echo '<span class="badge '.($cls).' pulse" style="font-size: 14px; padding: 10px 16px; font-weight: 600;">'.$icon.' '.htmlspecialchars($a['status']).'</span>';
                        echo '</div>';
                        echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">';
                        $stateButtons = [];
                        if ($a['status'] != 'pendiente') {
                            $stateButtons[] = '<button class="btn secondary status-btn" onclick="changeAppointmentStatus('.$a['id'].', \'pendiente\', \'⏰\')" style="font-size: 13px;">⏰ Marcar Pendiente</button>';
                        }
                        if ($a['status'] != 'en curso') {
                            $stateButtons[] = '<button class="btn status-btn" onclick="changeAppointmentStatus('.$a['id'].', \'en curso\', \'🔧\')" style="font-size: 13px;">🔧 Marcar En Curso</button>';
                        }
                        if ($a['status'] != 'finalizada') {
                            $stateButtons[] = '<button class="btn success status-btn" onclick="changeAppointmentStatus('.$a['id'].', \'finalizada\', \'✅\')" style="font-size: 13px;">✅ Marcar Finalizada</button>';
                        }
                        if (count($stateButtons) <= 2) {
                            echo implode('', $stateButtons);
                        } else {
                            echo '<div style="grid-column: 1 / -1; display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px;">';
                            echo implode('', $stateButtons);
                            echo '</div>';
                        }
                        echo '</div>';
                        echo '</div>';
                        echo '<div style="text-align: center; border-top: 2px solid #DC143C; padding-top: 20px;">';
                        echo '<button class="btn secondary" onclick="closeModal(\''.$id.'\')" style="padding: 10px 30px;">Cerrar</button>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div></div>';
                        ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Vista completa del calendario para admin -->
        <div class="cal-header">
            <div>🌑 Lun</div><div>🔥 Mar</div><div>⚡ Mié</div><div>🔧 Jue</div><div>🛠️ Vie</div><div>🏁 Sáb</div><div>🌟 Dom</div>
        </div>
        
        <div class="calendar">
            <?php
            $today = date('Y-m-d');
            $currentMonth = date('Y-m');
            $viewingMonth = sprintf('%04d-%02d', $year, $month);
            
            for ($i=1; $i<$startWeekday; $i++) echo '<div></div>';
            for ($day=1; $day<=$daysInMonth; $day++) {
            $currentDate = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $isToday = ($day == date('j') && $month == date('n') && $year == date('Y'));
            $isPastDay = ($currentDate < $today);
            
            $dayClass = 'day';
            if ($isToday) $dayClass .= ' glow';
            if ($isPastDay) $dayClass .= ' past-day';
            
            $title = '';
            if ($isPastDay) {
                $title = 'title="Fecha pasada - No se pueden crear nuevas citas"';
            } elseif ($isToday) {
                $title = 'title="Hoy - Crear nueva cita"';
            } else {
                $title = 'title="Crear nueva cita para el '.sprintf('%02d/%02d/%04d', $day, $month, $year).'"';
            }
            
            echo '<div class="'.$dayClass.'" '.$title.'>';
            echo '<div class="date">'.($isToday ? '🎯 ' : '').$day.($isPastDay ? ' 🔒' : '').'</div>';
            
            if (!empty($byDay[$day])) {
                foreach ($byDay[$day] as $a) {
                    $cls = $a['status']=='pendiente'?'pending':($a['status']=='en curso'?'progress':'done');
                    $id = 'modal'.$a['id'];
                    $icon = $a['status']=='pendiente'?'⏰':($a['status']=='en curso'?'🔧':'✅');
                    echo '<div class="appt '.$cls.'" onclick="openModal(\''.$id.'\')">'
                        . $icon . ' ' . htmlspecialchars($a['time'].' · '.$a['service_name'])
                        . '</div>';
                    
                    // Modal optimizado con mejor organización
                    echo '<div id="'.$id.'" class="modal appointment-modal"><div class="content">';
                    
                    // Header compacto con información esencial
                    echo '<div class="modal-header" style="background: #DC143C; color: #FFFFFF; padding: 25px; margin: 0; border-radius: 20px 20px 0 0; position: relative; border: 2px solid #000000;">';
                    echo '<button type="button" onclick="closeModalProperly(\''.$id.'\')" class="modal-close-btn" title="Cerrar">✕</button>';
                    echo '<div style="display: flex; justify-content: space-between; align-items: flex-start;">';
                    echo '<div>';
                    echo '<h2 style="margin: 0; font-size: 20px; font-weight: 700;">🔧 Cita #'.$a['id'].'</h2>';
                    echo '<p style="margin: 5px 0 0 0; font-size: 16px; opacity: 0.95; font-weight: 500;">'.htmlspecialchars($a['service_name']).'</p>';
                    echo '<p style="margin: 8px 0 0 0; font-size: 14px; opacity: 0.85;">📅 '.htmlspecialchars($a['date']).' • ⏰ '.$a['time'].'</p>';
                    if (!empty($a['mechanic_name'])) {
                        echo '<p style="margin: 8px 0 0 0; font-size: 14px; opacity: 0.85;">👷 Mecánico: <strong>'.htmlspecialchars($a['mechanic_name']).'</strong></p>';
                    }
                    echo '</div>';
                    echo '<div class="badge '.($cls).'" style="font-size: 12px; padding: 6px 12px; border-radius: 20px;">'.$icon.' '.strtoupper(htmlspecialchars($a['status'])).'</div>';
                    echo '</div>';
                    echo '</div>';
                    
                    // Contenido principal con padding
                    echo '<div style="padding: 25px;">';
                    
                    // Información del cliente y vehículo - Layout horizontal mejorado
                    echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">';
                    
                    // Tarjeta de Cliente
                    echo '<div class="info-card" style="background: #FFFFFF; padding: 20px; border-radius: 12px; border: 2px solid #DC143C;">';
                    echo '<div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">';
                    echo '<div style="width: 40px; height: 40px; background: #DC143C; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #FFFFFF;">👤</div>';
                    echo '<div>';
                    echo '<h4 style="margin: 0; color: #000000; font-size: 14px; font-weight: 600;">Cliente</h4>';
                    echo '<p style="margin: 2px 0 0 0; color: #000000; font-size: 18px; font-weight: 700;">'.htmlspecialchars($a['customer']).'</p>';
                    echo '</div>';
                    echo '</div>';
                    echo '<a href="?page=cliente&id='.$a['customer_id'].'" class="btn secondary" style="width: 100%; justify-content: center; padding: 8px;">Ver Perfil Completo</a>';
                    echo '</div>';
                    
                    // Tarjeta de Vehículo  
                    echo '<div class="info-card" style="background: #FFFFFF; padding: 20px; border-radius: 12px; border: 2px solid #DC143C;">';
                    echo '<div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">';
                    echo '<div style="width: 40px; height: 40px; background: #000000; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #FFFFFF;">🚗</div>';
                    echo '<div>';
                    echo '<h4 style="margin: 0; color: #000000; font-size: 14px; font-weight: 600;">Vehículo</h4>';
                    echo '<p style="margin: 2px 0 0 0; color: #000000; font-size: 18px; font-weight: 700;">'.htmlspecialchars($a['plate']).'</p>';
                    echo '</div>';
                    echo '</div>';
                    echo '<div style="background: #FFFFFF; padding: 8px 12px; border-radius: 8px; font-size: 12px; color: #000000; opacity: 0.7; text-align: center; border: 1px solid #DC143C;">Placa del vehículo</div>';
                    echo '</div>';
                    echo '</div>';
                    
                    // Información del mecánico asignado
                    if (!empty($a['mechanic_name'])) {
                        echo '<div style="background: #FFFFFF; padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 2px solid #DC143C;">';
                        echo '<div style="display: flex; align-items: center; gap: 12px;">';
                        echo '<div style="width: 40px; height: 40px; background: #DC143C; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #FFFFFF;">👷</div>';
                        echo '<div>';
                        echo '<h4 style="margin: 0; color: #000000; font-size: 14px; font-weight: 600;">Mecánico Asignado</h4>';
                        echo '<p style="margin: 2px 0 0 0; color: #000000; font-size: 18px; font-weight: 700;">'.htmlspecialchars($a['mechanic_name']).'</p>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                    }
                    
                    // Sección de cambio de estado - Más prominente
                    echo '<div style="background: #FFFFFF; padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 2px solid #DC143C;">';
                    echo '<h3 style="margin: 0 0 15px 0; color: #000000; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">📊 Estado de la Cita</h3>';
                    
                    // Estado actual más visible
                    echo '<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">';
                    echo '<span style="font-size: 14px; color: #000000; opacity: 0.7;">Estado actual:</span>';
                    echo '<span class="badge '.($cls).' pulse" style="font-size: 14px; padding: 10px 16px; font-weight: 600;">'.$icon.' '.htmlspecialchars($a['status']).'</span>';
                    echo '</div>';
                    
                    // Botones de cambio - Solo los disponibles
                    echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">';
                    
                    $stateButtons = [];
                    if ($a['status'] != 'pendiente') {
                        $stateButtons[] = '<button class="btn secondary status-btn" onclick="changeAppointmentStatus('.$a['id'].', \'pendiente\', \'⏰\')" style="font-size: 13px;">⏰ Marcar Pendiente</button>';
                    }
                    if ($a['status'] != 'en curso') {
                        $stateButtons[] = '<button class="btn status-btn" onclick="changeAppointmentStatus('.$a['id'].', \'en curso\', \'🔧\')" style="font-size: 13px;">🔧 Marcar En Curso</button>';
                    }
                    if ($a['status'] != 'finalizada') {
                        $stateButtons[] = '<button class="btn success status-btn" onclick="changeAppointmentStatus('.$a['id'].', \'finalizada\', \'✅\')" style="font-size: 13px;">✅ Marcar Finalizada</button>';
                    }
                    
                    // Mostrar botones en filas si hay más de 2
                    if (count($stateButtons) <= 2) {
                        echo implode('', $stateButtons);
                    } else {
                        echo '<div style="grid-column: 1 / -1; display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px;">';
                        echo implode('', $stateButtons);
                        echo '</div>';
                    }
                    
                    echo '</div>';
                    echo '</div>';
                    
                    // Acciones secundarias - Solo para admin (no para mecánicos)
                    if (!$isMechanic) {
                        echo '<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 25px;">';
                        echo '<button class="btn secondary" onclick="editAppointment('.$a['id'].')" style="font-size: 13px;">✏️ Modificar</button>';
                        echo '<button class="btn" onclick="sendReminder('.$a['id'].')" style="font-size: 13px;">📧 Recordatorio</button>';
                        echo '<button class="btn danger" onclick="cancelAppointment('.$a['id'].')" style="font-size: 13px;">❌ Cancelar</button>';
                        echo '</div>';
                    }
                    
                    // Botón de cierre centrado
                    echo '<div style="text-align: center; border-top: 2px solid #DC143C; padding-top: 20px;">';
                    echo '<button class="btn secondary" onclick="closeModal(\''.$id.'\')" style="padding: 10px 30px;">Cerrar</button>';
                    echo '</div>';
                    
                    echo '</div>'; // Cierre del padding principal
                    
                    echo '</div></div>';
                }
            } else {
                if ($isPastDay) {
                    echo '<div class="small" style="margin-top: 8px; color: #000000; opacity: 0.5;">No hubo citas</div>';
                } else {
                    echo '<div class="small" style="margin-top: 8px; color: #000000; opacity: 0.7;">Sin citas</div>';
                }
            }
            
            // Botón para agregar cita rápida - solo para días actuales y futuros y solo para admin
            if (!$isPastDay && !$isMechanic) {
                echo '<div class="day-add-btn" onclick="quickAddAppointment('.$year.', '.$month.', '.$day.')">+ Agregar cita</div>';
            }
            echo '</div>';
        }
        ?>
    </div>
    <?php endif; ?>
</div>

<!-- RF1: Botón flotante para registrar cita (solo para admin y clientes, no para mecánicos) -->
<?php if (!$isMechanic): ?>
    <?php if (Auth::isCliente() && !$clientHasVehicles): ?>
        <!-- Si es cliente sin vehículos, mostrar botón que abre modal de crear vehículo -->
        <button class="floating-btn pulse" onclick="openModal('createVehicleFirstModal')" title="Crear Vehículo Primero">🚗</button>
    <?php else: ?>
        <button class="floating-btn pulse" onclick="openModal('newAppointmentModal')" title="Nueva Cita">+</button>
    <?php endif; ?>
<?php endif; ?>

<!-- RF1: Modal para registrar nueva cita -->
<div id="newAppointmentModal" class="modal">
    <div class="content" style="max-height: 90vh; overflow: hidden; display: flex; flex-direction: column;">
        <!-- Header del modal -->
        <div style="background: #DC143C; color: #FFFFFF; padding: 25px; margin: 0; border-radius: 20px 20px 0 0; position: relative; flex-shrink: 0; border: 2px solid #000000;">
            <button type="button" onclick="closeModalProperly('newAppointmentModal')" 
                    class="modal-close-btn" title="Cerrar">
                ✕
            </button>
            <h2 style="margin: 0; font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 12px;">
                ➕ Registrar Nueva Cita
            </h2>
            <p style="margin: 8px 0 0 0; font-size: 14px; opacity: 0.9;">Complete la información para programar una nueva cita</p>
        </div>
        
        <!-- Contenido del formulario con scroll -->
        <div style="padding: 25px; overflow-y: auto; flex: 1;">
            <form method="POST" style="display: grid; gap: 20px;">
                <input type="hidden" name="action" value="registrar">
                
                <!-- Sección Cliente -->
                <div style="background: #FFFFFF; padding: 20px; border-radius: 12px; border: 2px solid #DC143C;">
                    <h4 style="margin: 0 0 15px 0; color: #000000; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        👤 Información del Cliente
                    </h4>
                    <?php if ($clientCustomerId): ?>
                        <!-- Si es cliente, mostrar su información de forma automática -->
                        <div style="background: #F0F0F0; padding: 15px; border-radius: 8px; border: 2px solid #DC143C;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 40px; height: 40px; background: #DC143C; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #FFFFFF;">👤</div>
                                <div style="flex: 1;">
                                    <div style="font-size: 12px; color: #000000; opacity: 0.7; margin-bottom: 4px;">Cliente</div>
                                    <div style="font-size: 16px; font-weight: 700; color: #000000;"><?= htmlspecialchars($currentUser['name'] ?? '') ?></div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="customer_id" value="<?= $clientCustomerId ?>" id="autoCustomerId">
                        <?php if (!$clientHasVehicles): ?>
                            <!-- Si no tiene vehículos, mostrar mensaje y botón para crear -->
                            <div style="background: #FFF3CD; border: 2px solid #DC143C; border-radius: 8px; padding: 15px; margin-top: 15px; text-align: center;">
                                <div style="font-size: 48px; margin-bottom: 10px;">🚗</div>
                                <div style="font-size: 16px; font-weight: 700; color: #000000; margin-bottom: 8px;">No tienes vehículos registrados</div>
                                <div style="font-size: 14px; color: #000000; opacity: 0.7; margin-bottom: 15px;">Debes registrar al menos un vehículo antes de crear una cita</div>
                                <button type="button" class="btn success" onclick="closeModalProperly('newAppointmentModal'); openModal('createVehicleFirstModal');" style="padding: 12px 24px;">
                                    ➕ Crear Vehículo
                                </button>
                            </div>
                        <?php else: ?>
                            <script>
                                // Cargar vehículos del cliente automáticamente cuando se abre el modal
                                (function() {
                                    const customerId = <?= $clientCustomerId ?>;
                                    if (customerId) {
                                        // Observar cuando se abre el modal
                                        const modal = document.getElementById('newAppointmentModal');
                                        if (modal) {
                                            const observer = new MutationObserver(function(mutations) {
                                                mutations.forEach(function(mutation) {
                                                    if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                                                        if (modal.classList.contains('show')) {
                                                            loadCustomerVehicles(customerId);
                                                        }
                                                    }
                                                });
                                            });
                                            observer.observe(modal, { attributes: true, attributeFilter: ['class'] });
                                            
                                            // También cargar si el modal ya está visible
                                            if (modal.classList.contains('show')) {
                                                loadCustomerVehicles(customerId);
                                            }
                                        }
                                    }
                                })();
                            </script>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Si es admin, mostrar selector de cliente -->
                        <div style="display: flex; gap: 12px; align-items: end;">
                            <div class="form-group" style="flex: 1; margin: 0;">
                                <label style="margin-bottom: 8px;">Cliente</label>
                                <select name="customer_id" required onchange="loadCustomerVehicles(this.value)">
                                    <option value="">Seleccionar cliente...</option>
                                    <?php foreach ($customers as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="button" class="btn success" onclick="openGlobalNewCustomerModal()" style="padding: 12px 16px; white-space: nowrap; margin-bottom: 0;" title="Registrar Nuevo Cliente">
                                👤 Nuevo
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Sección Vehículo -->
                <div style="background: #FFFFFF; padding: 20px; border-radius: 12px; border: 2px solid #DC143C;">
                    <h4 style="margin: 0 0 15px 0; color: #000000; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        🚗 Información del Vehículo
                    </h4>
                    <div style="display: flex; gap: 12px; align-items: end;">
                        <div class="form-group" style="flex: 1; margin: 0;">
                            <label style="margin-bottom: 8px;">Vehículo</label>
                            <select name="vehicle_id" id="vehicleSelect" required>
                                <option value="">Primero selecciona un cliente...</option>
                            </select>
                        </div>
                        <button type="button" class="btn" id="manageVehiclesBtn" onclick="openVehicleManagement()" 
                                style="padding: 12px 16px; white-space: nowrap; display: none; margin-bottom: 0;" title="Gestionar Vehículos del Cliente">
                            🚗 Gestionar
                        </button>
                    </div>
                </div>
                
                <!-- Sección Servicio -->
                <div style="background: #FFFFFF; padding: 20px; border-radius: 12px; border: 2px solid #DC143C;">
                    <h4 style="margin: 0 0 15px 0; color: #000000; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        🔧 Tipo de Servicio
                    </h4>
                    <div class="form-group" style="margin: 0;">
                        <select name="service_type_id" required>
                            <option value="">Seleccionar servicio...</option>
                            <?php foreach ($serviceTypes as $st): ?>
                                <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Sección Fecha y Hora -->
                <div style="background: #FFFFFF; padding: 20px; border-radius: 12px; border: 2px solid #DC143C;">
                    <h4 style="margin: 0 0 15px 0; color: #000000; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        📅 Programación
                    </h4>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group" style="margin: 0;">
                            <label style="margin-bottom: 8px;">📅 Fecha</label>
                            <input type="date" name="date" required min="<?= date('Y-m-d') ?>">
                        </div>
                        
                        <div class="form-group" style="margin: 0;">
                            <label style="margin-bottom: 8px;">⏰ Hora</label>
                            <input type="time" name="time" required min="07:00" max="18:00">
                        </div>
                    </div>
                </div>
                
                <!-- Botones de acción -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; padding-top: 10px; border-top: 2px solid #DC143C;">
                    <button type="button" class="btn secondary" onclick="closeModalProperly('newAppointmentModal')">
                        Cancelar
                    </button>
                    <button type="submit" class="btn success">
                        ✅ Registrar Cita
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para crear vehículo primero (solo para clientes sin vehículos) -->
<?php if (Auth::isCliente() && $clientCustomerId): ?>
<div id="createVehicleFirstModal" class="modal">
    <div class="content" style="max-width: 600px; max-height: 90vh; overflow-y: auto;">
        <!-- Header del modal -->
        <div style="background: #DC143C; color: #FFFFFF; padding: 25px; margin: 0; border-radius: 20px 20px 0 0; position: relative; border: 2px solid #000000;">
            <button type="button" onclick="closeModalProperly('createVehicleFirstModal')" 
                    class="modal-close-btn" title="Cerrar">
                ✕
            </button>
            <h2 style="margin: 0; font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 12px;">
                🚗 Registrar Tu Primer Vehículo
            </h2>
            <p style="margin: 8px 0 0 0; font-size: 14px; opacity: 0.9;">Necesitas registrar al menos un vehículo para poder crear citas</p>
        </div>
        
        <!-- Contenido del formulario -->
        <div style="padding: 25px;">
            <form method="POST" action="index.php?page=clientes" style="display: grid; gap: 20px;" id="createVehicleForm">
                <input type="hidden" name="action" value="agregar_vehiculo">
                <input type="hidden" name="customer_id" value="<?= $clientCustomerId ?>">
                <input type="hidden" name="from_citas" value="1">
                
                <!-- Información del cliente -->
                <div style="background: #F0F0F0; padding: 15px; border-radius: 8px; border: 2px solid #DC143C;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 40px; height: 40px; background: #DC143C; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #FFFFFF;">👤</div>
                        <div>
                            <div style="font-size: 12px; color: #000000; opacity: 0.7;">Cliente</div>
                            <div style="font-size: 16px; font-weight: 700; color: #000000;"><?= htmlspecialchars($currentUser['name'] ?? '') ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Campos del vehículo -->
                <div style="background: #FFFFFF; padding: 20px; border-radius: 12px; border: 2px solid #DC143C;">
                    <h4 style="margin: 0 0 15px 0; color: #000000; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        🚗 Información del Vehículo
                    </h4>
                    
                    <div style="display: grid; gap: 15px;">
                        <div class="form-group" style="margin: 0;">
                            <label style="margin-bottom: 8px;">🔖 Placa *</label>
                            <input type="text" name="plate" required placeholder="ABC-123" style="text-transform: uppercase; padding: 12px; font-size: 14px; border: 2px solid #DC143C; border-radius: 8px;">
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div class="form-group" style="margin: 0;">
                                <label style="margin-bottom: 8px;">🏭 Marca *</label>
                                <input type="text" name="brand" required placeholder="Toyota, Honda, etc." style="padding: 12px; font-size: 14px; border: 2px solid #DC143C; border-radius: 8px;">
                            </div>
                            
                            <div class="form-group" style="margin: 0;">
                                <label style="margin-bottom: 8px;">🚗 Modelo *</label>
                                <input type="text" name="model" required placeholder="Corolla, Civic, etc." style="padding: 12px; font-size: 14px; border: 2px solid #DC143C; border-radius: 8px;">
                            </div>
                        </div>
                        
                        <div class="form-group" style="margin: 0;">
                            <label style="margin-bottom: 8px;">📅 Año</label>
                            <input type="number" name="year" min="1990" max="2030" placeholder="2020" style="padding: 12px; font-size: 14px; border: 2px solid #DC143C; border-radius: 8px;">
                        </div>
                    </div>
                </div>
                
                <!-- Botones de acción -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; padding-top: 10px; border-top: 2px solid #DC143C;">
                    <button type="button" class="btn secondary" onclick="closeModalProperly('createVehicleFirstModal')">
                        Cancelar
                    </button>
                    <button type="submit" class="btn success">
                        ✅ Registrar Vehículo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- RF2: Modal para modificar cita -->
<div id="editAppointmentModal" class="modal">
    <div class="content" style="max-height: 90vh; overflow-y: auto;">
        <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
            ✏️ Modificar Cita
        </h3>
        <form method="POST" style="display: grid; gap: 15px;">
            <input type="hidden" name="action" value="modificar">
            <input type="hidden" name="id" id="editAppointmentId">
            
            <div class="form-group">
                <label>👤 Cliente</label>
                <select name="customer_id" id="editCustomerId" required onchange="loadCustomerVehicles(this.value, 'editVehicleId')">
                    <option value="">Seleccionar cliente...</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>🚗 Vehículo</label>
                <select name="vehicle_id" id="editVehicleId" required>
                    <option value="">Seleccionar vehículo...</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>🔧 Tipo de Servicio</label>
                <select name="service_type_id" id="editServiceTypeId" required>
                    <option value="">Seleccionar servicio...</option>
                    <?php foreach ($serviceTypes as $st): ?>
                        <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>📅 Fecha</label>
                    <input type="date" name="date" id="editDate" required>
                </div>
                
                <div class="form-group">
                    <label>⏰ Hora</label>
                    <input type="time" name="time" id="editTime" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>📊 Estado</label>
                <select name="status" id="editStatus" required>
                    <option value="pendiente">⏰ Pendiente</option>
                    <option value="en curso">🔧 En Curso</option>
                    <option value="finalizada">✅ Finalizada</option>
                </select>
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: center; margin-top: 20px;">
                <button type="submit" class="btn">🔧 Modificar Cita</button>
                <button type="button" class="btn secondary" onclick="closeModalProperly('editAppointmentModal')">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>
// RF2: Función para editar cita
function editAppointment(id) {
    fetch(`?page=accion&type=get_appointment&id=${id}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('La respuesta no es JSON válido');
            }
            return response.json();
        })
        .then(data => {
            if (data && data.id) {
                document.getElementById('editAppointmentId').value = data.id;
                document.getElementById('editCustomerId').value = data.customer_id;
                document.getElementById('editServiceTypeId').value = data.service_type_id;
                document.getElementById('editDate').value = data.date;
                document.getElementById('editTime').value = data.time;
                document.getElementById('editStatus').value = data.status;
                
                loadCustomerVehicles(data.customer_id, 'editVehicleId', data.vehicle_id);
                closeModal(document.querySelector('.modal.show').id);
                openModal('editAppointmentModal');
            } else {
                throw new Error('Datos de cita no válidos');
            }
        })
        .catch(error => {
            console.error('Error al cargar los datos de la cita:', error);
            alert('❌ Error al cargar los datos de la cita. Por favor, intenta de nuevo.');
        });
}

// RF3: Función para cancelar cita
function cancelAppointment(id) {
    if (confirm('🚨 ¿Estás seguro de que deseas cancelar esta cita? Esta acción no se puede deshacer.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="cancelar">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Función para cambiar el estado de una cita
function changeAppointmentStatus(appointmentId, newStatus, icon) {
    // Mostrar confirmación visual
    const confirmation = confirm(`🔧 ¿Confirmas cambiar el estado de la cita a "${newStatus}"?`);
    
    if (confirmation) {
        // Mostrar indicador de carga
        showLoadingIndicator(`Cambiando estado a ${newStatus}...`);
        
        // Crear formulario y enviarlo
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        
        form.innerHTML = `
            <input type="hidden" name="action" value="cambiar_estado">
            <input type="hidden" name="appointment_id" value="${appointmentId}">
            <input type="hidden" name="new_status" value="${newStatus}">
        `;
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Función para enviar recordatorio
function sendReminder(appointmentId) {
    showLoadingIndicator('Enviando recordatorio...');
    
    fetch(`?page=accion&type=reminder&id=${appointmentId}`)
        .then(response => {
            if (response.ok) {
                hideLoadingIndicator();
                showNotification('📧 Recordatorio enviado exitosamente', 'success');
            } else {
                throw new Error('Error al enviar recordatorio');
            }
        })
        .catch(error => {
            hideLoadingIndicator();
            showNotification('❌ Error al enviar recordatorio', 'error');
            console.error('Error:', error);
        });
}

// Función para mostrar indicador de carga
function showLoadingIndicator(message = 'Cargando...') {
    // Crear o actualizar el indicador de carga
    let loadingDiv = document.getElementById('loadingIndicator');
    if (!loadingDiv) {
        loadingDiv = document.createElement('div');
        loadingDiv.id = 'loadingIndicator';
        loadingDiv.style.cssText = `
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #FFFFFF;
            color: #000000;
            padding: 20px 30px;
            border-radius: 15px;
            z-index: 10000;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            border: 2px solid #DC143C;
            display: flex;
            align-items: center;
            gap: 15px;
            font-weight: 600;
        `;
        document.body.appendChild(loadingDiv);
    }
    
    loadingDiv.innerHTML = `
        <div style="width: 20px; height: 20px; border: 2px solid #DC143C; border-top: 2px solid transparent; border-radius: 50%; animation: spin 1s linear infinite;"></div>
        ${message}
    `;
    loadingDiv.style.display = 'flex';
}

// Función para ocultar indicador de carga
function hideLoadingIndicator() {
    const loadingDiv = document.getElementById('loadingIndicator');
    if (loadingDiv) {
        loadingDiv.style.display = 'none';
    }
}

// Función para mostrar notificaciones
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 10px;
        color: white;
        font-weight: 600;
        z-index: 10000;
        animation: slideInFromRight 0.3s ease, fadeOut 0.3s ease 2.7s;
        max-width: 350px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
    `;
    
    // Configurar colores según el tipo (paleta landing: negro, blanco, rojo)
    switch (type) {
        case 'success':
            notification.style.background = '#DC143C';
            notification.style.border = '2px solid #000000';
            break;
        case 'error':
            notification.style.background = '#DC143C';
            notification.style.border = '2px solid #000000';
            break;
        case 'warning':
            notification.style.background = '#DC143C';
            notification.style.border = '2px solid #000000';
            break;
        default:
            notification.style.background = '#DC143C';
            notification.style.border = '2px solid #000000';
    }
    
    notification.textContent = message;
    document.body.appendChild(notification);
    
    // Remover después de 3 segundos
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 3000);
}

// Variable global para almacenar el cliente seleccionado
let selectedCustomerData = null;

// Función para cargar vehículos del cliente
function loadCustomerVehicles(customerId, targetSelect = 'vehicleSelect', selectedVehicle = null) {
    const select = document.getElementById(targetSelect);
    const manageBtn = document.getElementById('manageVehiclesBtn');
    
    select.innerHTML = '<option value="">Cargando...</option>';
    
    if (!customerId) {
        select.innerHTML = '<option value="">Primero selecciona un cliente...</option>';
        if (manageBtn) manageBtn.style.display = 'none';
        selectedCustomerData = null;
        return;
    }
    
    // Obtener información del cliente para el botón de gestionar vehículos
    const customerSelect = document.querySelector('select[name="customer_id"]');
    const customerName = customerSelect.options[customerSelect.selectedIndex].text;
    selectedCustomerData = { id: customerId, name: customerName };
    
    fetch(`?page=accion&type=get_vehicles&customer_id=${customerId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('La respuesta no es JSON válido');
            }
            return response.json();
        })
        .then(vehicles => {
            select.innerHTML = '<option value="">Seleccionar vehículo...</option>';
            if (Array.isArray(vehicles)) {
                vehicles.forEach(vehicle => {
                    const option = document.createElement('option');
                    option.value = vehicle.id;
                    option.textContent = `${vehicle.plate} - ${vehicle.brand} ${vehicle.model}`;
                    if (selectedVehicle && vehicle.id == selectedVehicle) {
                        option.selected = true;
                    }
                    select.appendChild(option);
                });
            }
            
            // Mostrar el botón de gestionar vehículos
            if (manageBtn) {
                manageBtn.style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Error al cargar vehículos:', error);
            select.innerHTML = '<option value="">Error al cargar vehículos</option>';
            if (manageBtn) manageBtn.style.display = 'none';
        });
}

// Función para abrir gestión de vehículos desde el modal de citas
function openVehicleManagement() {
    if (selectedCustomerData) {
        manageGlobalVehicles(selectedCustomerData.id, selectedCustomerData.name);
    } else {
        alert('Por favor, selecciona un cliente primero.');
    }
}

// Función para agregar cita rápida
function quickAddAppointment(year, month, day) {
    // Validar que no sea una fecha pasada
    const selectedDate = new Date(year, month - 1, day);
    const today = new Date();
    today.setHours(0, 0, 0, 0); // Resetear horas para comparar solo fechas
    
    if (selectedDate < today) {
        alert('❌ No se pueden crear citas en fechas pasadas.');
        return;
    }
    
    const date = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    document.querySelector('#newAppointmentModal input[name="date"]').value = date;
    openModal('newAppointmentModal');
}

// Mejorar las funciones de modal existentes
function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        // Limpiar estilos previos
        modal.style.opacity = '';
        modal.style.transform = '';
        modal.style.display = 'flex';
        
        // Aplicar clase helper al body
        document.body.classList.add('modal-open');
        document.body.style.overflow = 'hidden';
        
        // Mostrar modal con animación
        requestAnimationFrame(() => {
            modal.classList.add('show');
        });
    }
}

function closeModal(id) {
    closeModalProperly(id);
}

// Nueva función mejorada para cerrar modales correctamente
function closeModalProperly(id) {
    const modal = document.getElementById(id);
    if (modal) {
        // Limpiar formularios si los hay
        const forms = modal.querySelectorAll('form');
        forms.forEach(form => form.reset());
        
        // Animación de salida
        modal.style.opacity = '0';
        modal.style.transform = 'scale(0.95)';
        
        setTimeout(() => {
            // Cerrar modal completamente
            modal.classList.remove('show');
            modal.style.display = 'none';
            modal.style.opacity = '';
            modal.style.transform = '';
            
            // Limpiar estilos del body
            document.body.style.overflow = 'auto';
            document.body.style.position = '';
            document.body.style.backdropFilter = '';
            document.body.style.filter = '';
            
            // Verificar si hay otros modales abiertos
            const openModals = document.querySelectorAll('.modal.show');
            if (openModals.length === 0) {
                // No hay modales abiertos, limpiar completamente
                document.body.classList.remove('modal-open');
                
                // Forzar repaint del viewport
                const html = document.documentElement;
                html.style.overflow = 'auto';
                
                // Limpiar cualquier filtro residual
                const allModals = document.querySelectorAll('.modal');
                allModals.forEach(m => {
                    m.style.backdropFilter = '';
                    m.style.background = '';
                });
                
                // Forzar repaint completo
                requestAnimationFrame(() => {
                    document.body.offsetHeight; // Trigger reflow
                });
            }
        }, 200);
    }
}

// Cerrar modal haciendo clic fuera
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        closeModalProperly(e.target.id);
    }
});

// Cerrar modal con tecla Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const openModal = document.querySelector('.modal.show');
        if (openModal) {
            closeModalProperly(openModal.id);
        }
    }
});

// Animaciones y efectos adicionales
document.addEventListener('DOMContentLoaded', function() {
    // Animación de entrada para las citas
    const appointments = document.querySelectorAll('.appt');
    appointments.forEach((appt, index) => {
        appt.style.animationDelay = `${index * 0.1}s`;
        appt.classList.add('fadeInUp');
    });
    
    // Efecto de hover mejorado para días
    const days = document.querySelectorAll('.day');
    days.forEach(day => {
        day.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.02)';
            this.style.zIndex = '10';
        });
        
        day.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
            this.style.zIndex = '1';
        });
    });
    
    // Función de prueba para verificar las respuestas AJAX en desarrollo
    if (window.location.hostname === 'localhost') {
        setTimeout(() => {
            console.log('🧪 Probando conexiones AJAX...');
            
            // Probar get_vehicles (solo si hay clientes)
            fetch(`?page=accion&type=get_vehicles&customer_id=1`)
                .then(response => {
                    console.log('📝 Respuesta get_vehicles:', response.status, response.headers.get('content-type'));
                    return response.text();
                })
                .then(data => {
                    console.log('📋 Datos get_vehicles:', data.substring(0, 200));
                    try {
                        JSON.parse(data);
                        console.log('✅ get_vehicles JSON válido');
                    } catch (e) {
                        console.warn('⚠️ get_vehicles no es JSON válido');
                    }
                })
                .catch(error => {
                    console.error('❌ Error get_vehicles:', error);
                });
        }, 2000);
    }
    
    console.log('🔧 Sistema de Citas cargado correctamente!');

    // Función para mover modales al body y centrarlos perfectamente
    function ensureModalInBody() {
        const modals = document.querySelectorAll('.appointment-modal');
        modals.forEach(modal => {
            // Mover el modal al body si no está ahí
            if (modal.parentNode !== document.body) {
                document.body.appendChild(modal);
            }
            
            // Asegurar que el modal esté completamente libre de contenedores
            modal.style.position = 'fixed';
            modal.style.top = '0';
            modal.style.left = '0';
            modal.style.width = '100vw';
            modal.style.height = '100vh';
            modal.style.zIndex = '10000';
            modal.style.display = 'flex';
            modal.style.alignItems = 'center';
            modal.style.justifyContent = 'center';
            modal.style.margin = '0';
            modal.style.padding = '0';
        });
    }

    // Ejecutar al cargar la página
    ensureModalInBody();

    // Override la función original para abrir modales
    window.originalOpenModal = window.openModal;
    window.openModal = function(modalId) {
        ensureModalInBody(); // Asegurar que esté en el body
        
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'flex';
            modal.classList.add('show');
        }
    };
    
    // Manejar parámetros de la URL
    const urlParams = new URLSearchParams(window.location.search);
    const customerId = urlParams.get('customer_id');
    const serviceId = urlParams.get('service_id');
    
    if (customerId || serviceId) {
        // Buscar los selects en el modal de nueva cita
        const customerSelect = document.querySelector('#newAppointmentModal select[name="customer_id"]');
        const serviceSelect = document.querySelector('#newAppointmentModal select[name="service_type_id"]');
        
        if (customerId && customerSelect) {
            customerSelect.value = customerId;
            // Trigger evento change para cargar vehículos
            customerSelect.dispatchEvent(new Event('change'));
        }
        
        if (serviceId && serviceSelect) {
            serviceSelect.value = serviceId;
        }
        
        // Abrir el modal de nueva cita
        setTimeout(() => openModal('newAppointmentModal'), 500);
    }
    
    // Verificar si se acaba de crear un vehículo y abrir modal de cita
    if (urlParams.get('vehicle_created') === '1') {
        // Mostrar notificación
        showNotification('✅ Vehículo creado exitosamente. Ahora puedes crear tu cita.', 'success');
        // Abrir modal de nueva cita después de un breve delay
        setTimeout(function() {
            openModal('newAppointmentModal');
            // Limpiar el parámetro de la URL
            window.history.replaceState({}, document.title, window.location.pathname + '?page=citas');
        }, 1000);
    }
});

// Los estilos de animación están ahora en el CSS principal
</script>
