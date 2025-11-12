<?php
/**
 * Script de diagnóstico para verificar el estado de la base de datos
 * Accede desde: http://localhost/serviteca/public/check-db.php
 */
require_once __DIR__ . '/../lib/Database.php';
require_once __DIR__ . '/../config/config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnóstico de Base de Datos</title>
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
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f8f9fa;
            font-weight: bold;
        }
        pre {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <h1>🔍 Diagnóstico de Base de Datos - Serviteca</h1>
    
    <?php
    try {
        $pdo = Database::getConnection();
        $config = require __DIR__ . '/../config/config.php';
        $dbType = $config['db_type'] ?? 'mysql';
        
        echo '<div class="section">';
        echo '<h2>✅ Conexión a la Base de Datos</h2>';
        echo '<p class="success">✓ Conexión exitosa</p>';
        echo '<p><strong>Tipo de BD:</strong> ' . strtoupper($dbType) . '</p>';
        if ($dbType === 'mysql') {
            echo '<p><strong>Host:</strong> ' . htmlspecialchars($config['db_host']) . '</p>';
            echo '<p><strong>Base de datos:</strong> ' . htmlspecialchars($config['db_name']) . '</p>';
        }
        echo '</div>';
        
        // Verificar tabla roles
        echo '<div class="section">';
        echo '<h2>👥 Tabla: roles</h2>';
        try {
            $roles = $pdo->query("SELECT * FROM roles ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
            if (empty($roles)) {
                echo '<p class="error">❌ La tabla roles está vacía. Necesitas ejecutar el script de seed.</p>';
            } else {
                echo '<p class="success">✓ La tabla roles existe y tiene ' . count($roles) . ' rol(es)</p>';
                echo '<table>';
                echo '<tr><th>ID</th><th>Nombre</th><th>Descripción</th></tr>';
                foreach ($roles as $role) {
                    $highlight = ($role['id'] == 3) ? 'style="background: #d4edda;"' : '';
                    echo '<tr ' . $highlight . '>';
                    echo '<td>' . htmlspecialchars($role['id']) . '</td>';
                    echo '<td>' . htmlspecialchars($role['name']) . '</td>';
                    echo '<td>' . htmlspecialchars($role['description'] ?? 'N/A') . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
                
                // Verificar si existe el rol cliente (id=3)
                $clienteRole = array_filter($roles, function($r) { return $r['id'] == 3; });
                if (empty($clienteRole)) {
                    echo '<p class="error">❌ <strong>PROBLEMA:</strong> No existe el rol cliente con id=3. Esto impedirá el registro de usuarios.</p>';
                    echo '<p><strong>Solución:</strong> Ejecuta este SQL en phpMyAdmin:</p>';
                    echo '<pre>INSERT INTO roles (id, name, description, permissions) VALUES (3, \'cliente\', \'Cliente - Puede agendar citas y ver su historial\', \'{"book_appointments": true, "view_own_history": true}\');</pre>';
                } else {
                    echo '<p class="success">✓ El rol cliente (id=3) existe correctamente</p>';
                }
            }
        } catch (Exception $e) {
            echo '<p class="error">❌ Error al acceder a la tabla roles: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
        echo '</div>';
        
        // Verificar tabla users
        echo '<div class="section">';
        echo '<h2>👤 Tabla: users</h2>';
        try {
            $users = $pdo->query("SELECT id, username, name, role_id, role, created_at FROM users ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
            echo '<p class="success">✓ La tabla users existe y tiene ' . count($users) . ' usuario(s) (mostrando últimos 10)</p>';
            
            // Verificar estructura
            if ($dbType === 'mysql') {
                $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_ASSOC);
                $hasRoleId = false;
                foreach ($columns as $col) {
                    if ($col['Field'] === 'role_id') {
                        $hasRoleId = true;
                        break;
                    }
                }
                if (!$hasRoleId) {
                    echo '<p class="error">❌ La columna role_id no existe en la tabla users</p>';
                } else {
                    echo '<p class="success">✓ La columna role_id existe</p>';
                }
            }
            
            if (!empty($users)) {
                echo '<table>';
                echo '<tr><th>ID</th><th>Usuario</th><th>Nombre</th><th>role_id</th><th>role</th><th>Fecha</th></tr>';
                foreach ($users as $user) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($user['id']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['username']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['name']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['role_id'] ?? 'NULL') . '</td>';
                    echo '<td>' . htmlspecialchars($user['role'] ?? 'NULL') . '</td>';
                    echo '<td>' . htmlspecialchars($user['created_at']) . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            }
        } catch (Exception $e) {
            echo '<p class="error">❌ Error al acceder a la tabla users: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
        echo '</div>';
        
        // Verificar tabla customers
        echo '<div class="section">';
        echo '<h2>👥 Tabla: customers</h2>';
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
            echo '<p class="success">✓ La tabla customers existe y tiene ' . $count . ' cliente(s)</p>';
        } catch (Exception $e) {
            echo '<p class="error">❌ Error al acceder a la tabla customers: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
        echo '</div>';
        
        // Resumen y recomendaciones
        echo '<div class="section">';
        echo '<h2>📋 Resumen y Recomendaciones</h2>';
        
        $issues = [];
        
        // Verificar rol cliente
        try {
            $stmt = $pdo->prepare("SELECT id FROM roles WHERE id = 3");
            $stmt->execute();
            if (!$stmt->fetch()) {
                $issues[] = 'El rol cliente (id=3) no existe en la tabla roles';
            }
        } catch (Exception $e) {
            $issues[] = 'No se pudo verificar el rol cliente: ' . $e->getMessage();
        }
        
        if (empty($issues)) {
            echo '<p class="success">✓ Todo parece estar correcto. El registro de usuarios debería funcionar.</p>';
        } else {
            echo '<p class="error">❌ Se encontraron los siguientes problemas:</p>';
            echo '<ul>';
            foreach ($issues as $issue) {
                echo '<li>' . htmlspecialchars($issue) . '</li>';
            }
            echo '</ul>';
            echo '<p><strong>Para solucionar:</strong></p>';
            echo '<ol>';
            echo '<li>Abre phpMyAdmin en <a href="http://localhost/phpmyadmin" target="_blank">http://localhost/phpmyadmin</a></li>';
            echo '<li>Selecciona la base de datos "serviteca"</li>';
            echo '<li>Ve a la pestaña "SQL"</li>';
            echo '<li>Ejecuta el siguiente comando:</li>';
            echo '</ol>';
            echo '<pre>INSERT INTO roles (id, name, description, permissions) VALUES 
(3, \'cliente\', \'Cliente - Puede agendar citas y ver su historial\', \'{"book_appointments": true, "view_own_history": true}\')
ON DUPLICATE KEY UPDATE name = \'cliente\', description = \'Cliente - Puede agendar citas y ver su historial\';</pre>';
        }
        echo '</div>';
        
    } catch (Exception $e) {
        echo '<div class="section">';
        echo '<h2 class="error">❌ Error de Conexión</h2>';
        echo '<p class="error">' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<p>Verifica la configuración en <code>config/config.php</code></p>';
        echo '</div>';
    }
    ?>
    
    <div class="section">
        <p><a href="index.php">← Volver al inicio</a></p>
    </div>
</body>
</html>

