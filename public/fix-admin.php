<?php
/**
 * Script para verificar y corregir el usuario admin
 * Acceder desde: http://localhost/serviteca/public/fix-admin.php
 */

require_once __DIR__ . '/../lib/Database.php';

try {
    $pdo = Database::getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Verificando usuario admin...</h2>";
    
    // Verificar si existe el usuario admin
    $stmt = $pdo->prepare("SELECT id, username, password, role, role_id, name FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admin) {
        echo "<p style='color: red;'>❌ El usuario admin NO existe en la base de datos.</p>";
        echo "<p>Creando usuario admin...</p>";
        
        // Generar nuevo hash para admin123
        $newHash = password_hash('admin123', PASSWORD_DEFAULT);
        
        // Verificar si existe role_id
        $columns = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC);
        $hasRoleId = false;
        foreach ($columns as $column) {
            if ($column['name'] === 'role_id') {
                $hasRoleId = true;
                break;
            }
        }
        
        // Verificar si existe la tabla roles
        $hasRolesTable = false;
        try {
            $pdo->query("SELECT 1 FROM roles LIMIT 1");
            $hasRolesTable = true;
        } catch (Exception $e) {
            $hasRolesTable = false;
        }
        
        if ($hasRoleId && $hasRolesTable) {
            // Verificar si existe el rol admin (id=1)
            try {
                $stmt = $pdo->prepare("SELECT id FROM roles WHERE id = 1");
                $stmt->execute();
                $roleExists = $stmt->fetch();
                
                if ($roleExists) {
                    $stmt = $pdo->prepare("INSERT INTO users (username, password, role_id, role, name) VALUES (?, ?, 1, 'admin', ?)");
                    $stmt->execute(['admin', $newHash, 'Administrador']);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, 'admin', ?)");
                    $stmt->execute(['admin', $newHash, 'Administrador']);
                }
            } catch (Exception $e) {
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, 'admin', ?)");
                $stmt->execute(['admin', $newHash, 'Administrador']);
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, 'admin', ?)");
            $stmt->execute(['admin', $newHash, 'Administrador']);
        }
        
        echo "<p style='color: green;'>✅ Usuario admin creado exitosamente!</p>";
        echo "<p>Username: <strong>admin</strong></p>";
        echo "<p>Password: <strong>admin123</strong></p>";
        
    } else {
        echo "<p style='color: green;'>✓ El usuario admin existe.</p>";
        echo "<p>ID: {$admin['id']}</p>";
        echo "<p>Username: {$admin['username']}</p>";
        echo "<p>Role: {$admin['role']}</p>";
        echo "<p>Name: {$admin['name']}</p>";
        
        // Verificar si el hash funciona
        $hashWorks = password_verify('admin123', $admin['password']);
        
        if (!$hashWorks) {
            echo "<p style='color: red;'>❌ El hash de la contraseña NO es correcto para 'admin123'.</p>";
            echo "<p>Actualizando contraseña...</p>";
            
            // Generar nuevo hash
            $newHash = password_hash('admin123', PASSWORD_DEFAULT);
            
            // Actualizar contraseña
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
            $stmt->execute([$newHash]);
            
            echo "<p style='color: green;'>✅ Contraseña actualizada exitosamente!</p>";
            echo "<p>Ahora puedes iniciar sesión con:</p>";
            echo "<p>Username: <strong>admin</strong></p>";
            echo "<p>Password: <strong>admin123</strong></p>";
        } else {
            echo "<p style='color: green;'>✅ El hash de la contraseña es correcto.</p>";
            echo "<p>Puedes iniciar sesión con:</p>";
            echo "<p>Username: <strong>admin</strong></p>";
            echo "<p>Password: <strong>admin123</strong></p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>Lista de usuarios en la base de datos:</h3>";
    $stmt = $pdo->query("SELECT id, username, role, name FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($users)) {
        echo "<p>No hay usuarios en la base de datos.</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Role</th><th>Name</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>{$user['id']}</td>";
            echo "<td>{$user['username']}</td>";
            echo "<td>{$user['role']}</td>";
            echo "<td>{$user['name']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
?>

