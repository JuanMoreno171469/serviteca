<?php
/**
 * Script de depuración para verificar la asignación automática de mecánicos
 */
require_once __DIR__ . '/../lib/Database.php';
require_once __DIR__ . '/../lib/MechanicAssignment.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug - Asignación de Mecánicos</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .section {
            background: white;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .success { color: green; }
        .error { color: red; }
        .warning { color: orange; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background: #DC143C;
            color: white;
        }
    </style>
</head>
<body>
    <h1>🔧 Debug - Asignación Automática de Mecánicos</h1>
    
    <?php
    try {
        $pdo = Database::getConnection();
        $config = require __DIR__ . '/../config/config.php';
        $dbType = $config['db_type'] ?? 'mysql';
        
        // 1. Verificar columna mechanic_id
        echo '<div class="section">';
        echo '<h2>1. Verificación de Columna mechanic_id</h2>';
        
        $hasMechanicId = false;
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
        
        if ($hasMechanicId) {
            echo '<p class="success">✅ La columna mechanic_id existe en la tabla appointments</p>';
        } else {
            echo '<p class="error">❌ La columna mechanic_id NO existe. Ejecuta la migración: <a href="migrate-mechanic-id.php">migrate-mechanic-id.php</a></p>';
        }
        echo '</div>';
        
        // 2. Verificar mecánicos registrados
        echo '<div class="section">';
        echo '<h2>2. Mecánicos Registrados</h2>';
        
        $assignment = new MechanicAssignment($pdo);
        $mechanics = $assignment->getAvailableMechanics();
        
        if (empty($mechanics)) {
            echo '<p class="error">❌ No se encontraron mecánicos registrados</p>';
            echo '<p>Verificando todos los usuarios...</p>';
            
            $allUsers = $pdo->query("SELECT id, username, name, role_id, role FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
            if (empty($allUsers)) {
                echo '<p class="error">No hay usuarios en la base de datos</p>';
            } else {
                echo '<table>';
                echo '<tr><th>ID</th><th>Username</th><th>Nombre</th><th>Role ID</th><th>Role</th></tr>';
                foreach ($allUsers as $user) {
                    $isMechanic = ($user['role_id'] == 2 || $user['role'] == 'mecanico');
                    $rowClass = $isMechanic ? 'success' : '';
                    echo '<tr class="' . $rowClass . '">';
                    echo '<td>' . htmlspecialchars($user['id']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['username']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['name']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['role_id'] ?? 'NULL') . '</td>';
                    echo '<td>' . htmlspecialchars($user['role'] ?? 'NULL') . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
                echo '<p class="warning">⚠️ Para que un usuario sea mecánico, debe tener role_id = 2 O role = "mecanico"</p>';
            }
        } else {
            echo '<p class="success">✅ Se encontraron ' . count($mechanics) . ' mecánico(s)</p>';
            echo '<table>';
            echo '<tr><th>ID</th><th>Username</th><th>Nombre</th><th>Role ID</th><th>Role</th></tr>';
            foreach ($mechanics as $mech) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($mech['id']) . '</td>';
                echo '<td>' . htmlspecialchars($mech['username']) . '</td>';
                echo '<td>' . htmlspecialchars($mech['name']) . '</td>';
                echo '<td>' . htmlspecialchars($mech['role_id'] ?? 'NULL') . '</td>';
                echo '<td>' . htmlspecialchars($mech['role'] ?? 'NULL') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
        echo '</div>';
        
        // 3. Probar asignación
        if ($hasMechanicId && !empty($mechanics)) {
            echo '<div class="section">';
            echo '<h2>3. Prueba de Asignación</h2>';
            
            $testDate = date('Y-m-d', strtotime('+1 day'));
            $testTime = '09:00';
            
            echo '<p>Probando asignación para fecha: <strong>' . htmlspecialchars($testDate) . '</strong> a las <strong>' . htmlspecialchars($testTime) . '</strong></p>';
            
            $mechanicId = $assignment->assignMechanic($testDate, $testTime);
            
            if ($mechanicId === null) {
                echo '<p class="error">❌ No se pudo asignar un mecánico</p>';
                echo '<p>Posibles razones:</p>';
                echo '<ul>';
                echo '<li>Todos los mecánicos tienen 10 o más citas ese día</li>';
                echo '<li>Todos los mecánicos tienen conflictos de horario (necesitan 2 horas de separación)</li>';
                echo '</ul>';
            } else {
                $mechanicName = $assignment->getMechanicName($mechanicId);
                echo '<p class="success">✅ Mecánico asignado: <strong>' . htmlspecialchars($mechanicName) . '</strong> (ID: ' . $mechanicId . ')</p>';
            }
            echo '</div>';
        }
        
        // 4. Verificar citas existentes
        echo '<div class="section">';
        echo '<h2>4. Citas Existentes (últimas 10)</h2>';
        
        $appointments = $pdo->query("
            SELECT a.id, a.date, a.time, a.status, a.mechanic_id, u.name as mechanic_name
            FROM appointments a
            LEFT JOIN users u ON a.mechanic_id = u.id
            ORDER BY a.date DESC, a.time DESC
            LIMIT 10
        ")->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($appointments)) {
            echo '<p>No hay citas registradas</p>';
        } else {
            echo '<table>';
            echo '<tr><th>ID</th><th>Fecha</th><th>Hora</th><th>Estado</th><th>Mecánico ID</th><th>Mecánico</th></tr>';
            foreach ($appointments as $apt) {
                $hasMechanic = !empty($apt['mechanic_id']);
                $rowClass = $hasMechanic ? 'success' : 'error';
                echo '<tr class="' . $rowClass . '">';
                echo '<td>' . htmlspecialchars($apt['id']) . '</td>';
                echo '<td>' . htmlspecialchars($apt['date']) . '</td>';
                echo '<td>' . htmlspecialchars($apt['time']) . '</td>';
                echo '<td>' . htmlspecialchars($apt['status']) . '</td>';
                echo '<td>' . ($apt['mechanic_id'] ? htmlspecialchars($apt['mechanic_id']) : '<span class="error">NULL</span>') . '</td>';
                echo '<td>' . ($apt['mechanic_name'] ? htmlspecialchars($apt['mechanic_name']) : '<span class="error">Sin asignar</span>') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
        echo '</div>';
        
    } catch (Exception $e) {
        echo '<div class="section">';
        echo '<h2 class="error">❌ Error</h2>';
        echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
        echo '</div>';
    }
    ?>
    
    <div class="section">
        <h2>Acciones</h2>
        <p><a href="migrate-mechanic-id.php">🔧 Ejecutar Migración (agregar columna mechanic_id)</a></p>
        <p><a href="index.php">🏠 Volver al inicio</a></p>
    </div>
</body>
</html>

