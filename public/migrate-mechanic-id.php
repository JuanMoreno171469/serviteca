<?php
/**
 * Script para agregar el campo mechanic_id a la tabla appointments
 * Accede desde: http://localhost/serviteca/public/migrate-mechanic-id.php
 */
require_once __DIR__ . '/../lib/Database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migración: Agregar mechanic_id</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .success { color: #28a745; background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { color: #dc3545; background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { color: #004085; background: #cce5ff; padding: 15px; border-radius: 5px; margin: 10px 0; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🔧 Migración: Agregar mechanic_id a appointments</h1>
    
    <?php
    try {
        $pdo = Database::getConnection();
        $config = require __DIR__ . '/../config/config.php';
        $dbType = $config['db_type'] ?? 'mysql';
        
        echo '<div class="info">';
        echo '<strong>Tipo de base de datos:</strong> ' . strtoupper($dbType) . '<br>';
        echo '<strong>Base de datos:</strong> ' . htmlspecialchars($config['db_name'] ?? 'serviteca');
        echo '</div>';
        
        // Verificar si la columna ya existe
        if ($dbType === 'mysql') {
            $stmt = $pdo->query("SHOW COLUMNS FROM appointments LIKE 'mechanic_id'");
            $columnExists = $stmt->fetch();
        } else {
            $stmt = $pdo->query("PRAGMA table_info(appointments)");
            $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $columnExists = false;
            foreach ($columns as $col) {
                if ($col['name'] === 'mechanic_id') {
                    $columnExists = true;
                    break;
                }
            }
        }
        
        if ($columnExists) {
            echo '<div class="success">';
            echo '✅ La columna <strong>mechanic_id</strong> ya existe en la tabla appointments.';
            echo '</div>';
        } else {
            // Ejecutar migración
            try {
                if ($dbType === 'mysql') {
                    // Para MySQL
                    $pdo->exec("ALTER TABLE appointments ADD COLUMN mechanic_id INT NULL");
                    $pdo->exec("ALTER TABLE appointments ADD INDEX idx_mechanic_id (mechanic_id)");
                    
                    // Intentar agregar foreign key (puede fallar si ya existe)
                    try {
                        $pdo->exec("ALTER TABLE appointments ADD FOREIGN KEY (mechanic_id) REFERENCES users(id) ON DELETE SET NULL");
                    } catch (Exception $e) {
                        // Ignorar si el foreign key ya existe
                        if (strpos($e->getMessage(), 'Duplicate foreign key') === false) {
                            throw $e;
                        }
                    }
                } else {
                    // Para SQLite
                    $pdo->exec("ALTER TABLE appointments ADD COLUMN mechanic_id INTEGER");
                }
                
                echo '<div class="success">';
                echo '✅ Migración ejecutada exitosamente.<br>';
                echo 'La columna <strong>mechanic_id</strong> ha sido agregada a la tabla appointments.';
                echo '</div>';
            } catch (Exception $e) {
                echo '<div class="error">';
                echo '❌ Error al ejecutar la migración: ' . htmlspecialchars($e->getMessage());
                echo '</div>';
                
                echo '<div class="info">';
                echo '<strong>Puedes ejecutar manualmente en phpMyAdmin:</strong><br>';
                echo '<pre>ALTER TABLE appointments ADD COLUMN mechanic_id INT NULL;
ALTER TABLE appointments ADD INDEX idx_mechanic_id (mechanic_id);
ALTER TABLE appointments ADD FOREIGN KEY (mechanic_id) REFERENCES users(id) ON DELETE SET NULL;</pre>';
                echo '</div>';
            }
        }
        
        // Verificar estructura final
        echo '<div class="info">';
        echo '<h3>Estructura actual de la tabla appointments:</h3>';
        if ($dbType === 'mysql') {
            $stmt = $pdo->query("SHOW COLUMNS FROM appointments");
        } else {
            $stmt = $pdo->query("PRAGMA table_info(appointments)");
        }
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo '<table border="1" cellpadding="5" style="border-collapse: collapse; width: 100%;">';
        echo '<tr><th>Columna</th><th>Tipo</th><th>Nulo</th></tr>';
        foreach ($columns as $col) {
            $name = $dbType === 'mysql' ? $col['Field'] : $col['name'];
            $type = $dbType === 'mysql' ? $col['Type'] : $col['type'];
            $null = $dbType === 'mysql' ? $col['Null'] : ($col['notnull'] ? 'NO' : 'YES');
            echo '<tr>';
            echo '<td>' . htmlspecialchars($name) . '</td>';
            echo '<td>' . htmlspecialchars($type) . '</td>';
            echo '<td>' . htmlspecialchars($null) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        echo '</div>';
        
    } catch (Exception $e) {
        echo '<div class="error">';
        echo '❌ Error: ' . htmlspecialchars($e->getMessage());
        echo '</div>';
    }
    ?>
    
    <div style="margin-top: 20px;">
        <a href="index.php">← Volver al inicio</a>
    </div>
</body>
</html>

