<?php
/**
 * Script web para vaciar la base de datos y dejar solo el usuario admin
 * Acceder desde: http://localhost/serviteca/public/clear-db.php
 * 
 * ⚠️ ADVERTENCIA: Este script elimina TODOS los datos de la base de datos
 */

require_once __DIR__ . '/../lib/Database.php';

// Verificar que se accede intencionalmente
$confirm = $_GET['confirm'] ?? '';

if ($confirm !== 'yes') {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Limpiar Base de Datos</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                max-width: 600px;
                margin: 50px auto;
                padding: 20px;
                background: #f5f5f5;
            }
            .warning {
                background: #fff3cd;
                border: 2px solid #ffc107;
                padding: 20px;
                border-radius: 8px;
                margin-bottom: 20px;
            }
            .warning h2 {
                color: #856404;
                margin-top: 0;
            }
            .btn {
                display: inline-block;
                padding: 12px 24px;
                background: #dc3545;
                color: white;
                text-decoration: none;
                border-radius: 5px;
                font-weight: bold;
                margin-right: 10px;
            }
            .btn:hover {
                background: #c82333;
            }
            .btn-secondary {
                background: #6c757d;
            }
            .btn-secondary:hover {
                background: #5a6268;
            }
        </style>
    </head>
    <body>
        <div class="warning">
            <h2>⚠️ ADVERTENCIA</h2>
            <p><strong>Este script eliminará TODOS los datos de la base de datos:</strong></p>
            <ul>
                <li>Todos los usuarios (excepto el admin que se creará)</li>
                <li>Todos los clientes</li>
                <li>Todos los vehículos</li>
                <li>Todas las citas</li>
                <li>Todos los servicios</li>
            </ul>
            <p>Después de ejecutar, solo quedará el usuario <strong>admin/admin123</strong>.</p>
        </div>
        <p>¿Estás seguro de que quieres continuar?</p>
        <a href="?confirm=yes" class="btn">Sí, limpiar base de datos</a>
        <a href="../" class="btn btn-secondary">Cancelar</a>
    </body>
    </html>
    <?php
    exit;
}

// Proceder con la limpieza
try {
    $pdo = Database::getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $messages = [];
    $messages[] = "Iniciando limpieza de la base de datos...";
    
    // Desactivar foreign keys temporalmente
    $pdo->exec("PRAGMA foreign_keys = OFF");
    
    // Eliminar todos los datos
    $pdo->exec("DELETE FROM appointments");
    $messages[] = "✓ Citas eliminadas";
    
    $pdo->exec("DELETE FROM services");
    $messages[] = "✓ Servicios eliminados";
    
    $pdo->exec("DELETE FROM vehicles");
    $messages[] = "✓ Vehículos eliminados";
    
    $pdo->exec("DELETE FROM customers");
    $messages[] = "✓ Clientes eliminados";
    
    $pdo->exec("DELETE FROM users");
    $messages[] = "✓ Usuarios eliminados";
    
    // Reactivar foreign keys
    $pdo->exec("PRAGMA foreign_keys = ON");
    
    // Insertar solo el usuario administrador
    $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT); // Generar hash dinámicamente
    
    // Verificar si existe la columna role_id
    $columns = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC);
    $hasRoleId = false;
    foreach ($columns as $column) {
        if ($column['name'] === 'role_id') {
            $hasRoleId = true;
            break;
        }
    }
    
    if ($hasRoleId) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM roles WHERE id = 1");
            $stmt->execute();
            $roleExists = $stmt->fetch();
            
            if ($roleExists) {
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role_id, role, name) VALUES (?, ?, 1, 'admin', ?)");
                $stmt->execute(['admin', $hashedPassword, 'Administrador']);
            } else {
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, 'admin', ?)");
                $stmt->execute(['admin', $hashedPassword, 'Administrador']);
            }
        } catch (Exception $e) {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, 'admin', ?)");
            $stmt->execute(['admin', $hashedPassword, 'Administrador']);
        }
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, 'admin', ?)");
        $stmt->execute(['admin', $hashedPassword, 'Administrador']);
    }
    
    $messages[] = "✓ Usuario administrador creado";
    
    // Verificar usuarios
    $stmt = $pdo->query("SELECT id, username, role, name FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Base de Datos Limpiada</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                max-width: 600px;
                margin: 50px auto;
                padding: 20px;
                background: #f5f5f5;
            }
            .success {
                background: #d4edda;
                border: 2px solid #28a745;
                padding: 20px;
                border-radius: 8px;
                margin-bottom: 20px;
            }
            .success h2 {
                color: #155724;
                margin-top: 0;
            }
            .info {
                background: white;
                padding: 15px;
                border-radius: 5px;
                margin: 10px 0;
            }
            .btn {
                display: inline-block;
                padding: 12px 24px;
                background: #007bff;
                color: white;
                text-decoration: none;
                border-radius: 5px;
                font-weight: bold;
                margin-top: 20px;
            }
            .btn:hover {
                background: #0056b3;
            }
            ul {
                margin: 10px 0;
                padding-left: 20px;
            }
        </style>
    </head>
    <body>
        <div class="success">
            <h2>✅ Base de Datos Limpiada Exitosamente</h2>
            <ul>
                <?php foreach ($messages as $msg): ?>
                    <li><?= htmlspecialchars($msg) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        
        <div class="info">
            <h3>Usuario Administrador Creado:</h3>
            <p><strong>Username:</strong> admin</p>
            <p><strong>Password:</strong> admin123</p>
            <p><strong>Role:</strong> admin</p>
        </div>
        
        <div class="info">
            <h3>Usuarios en la base de datos:</h3>
            <ul>
                <?php foreach ($users as $user): ?>
                    <li>ID: <?= $user['id'] ?>, Username: <?= htmlspecialchars($user['username']) ?>, Role: <?= htmlspecialchars($user['role']) ?>, Name: <?= htmlspecialchars($user['name']) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        
        <a href="../index.php?page=login" class="btn">Ir al Login</a>
    </body>
    </html>
    <?php
    
} catch (Exception $e) {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Error</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                max-width: 600px;
                margin: 50px auto;
                padding: 20px;
            }
            .error {
                background: #f8d7da;
                border: 2px solid #dc3545;
                padding: 20px;
                border-radius: 8px;
                color: #721c24;
            }
        </style>
    </head>
    <body>
        <div class="error">
            <h2>❌ Error</h2>
            <p><?= htmlspecialchars($e->getMessage()) ?></p>
        </div>
        <a href="../">Volver</a>
    </body>
    </html>
    <?php
}

