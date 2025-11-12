<?php
/**
 * Script para actualizar el usuario admin directamente
 * Acceder desde: http://localhost/serviteca/public/update-admin.php
 */

// Intentar conectar directamente a SQLite
$dbPath = __DIR__ . '/../db/serviteca.sqlite';

if (!file_exists($dbPath)) {
    die("<h2 style='color: red;'>❌ Error: La base de datos no existe en: $dbPath</h2>");
}

try {
    // Intentar con PDO primero
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Actualizando usuario admin...</h2>";
    
    // Generar nuevo hash para admin123
    $newHash = password_hash('admin123', PASSWORD_DEFAULT);
    
    // Verificar si existe el usuario admin
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        // Actualizar contraseña
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
        $stmt->execute([$newHash]);
        echo "<p style='color: green;'>✅ Contraseña del usuario admin actualizada exitosamente!</p>";
    } else {
        // Crear usuario admin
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
    }
    
    echo "<hr>";
    echo "<h3>Credenciales:</h3>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    
    // Verificar que funciona
    $stmt = $pdo->prepare("SELECT id, username, password, role, name FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        $hashWorks = password_verify('admin123', $admin['password']);
        if ($hashWorks) {
            echo "<p style='color: green;'>✅ Verificación: El hash funciona correctamente!</p>";
        } else {
            echo "<p style='color: red;'>❌ Verificación: El hash NO funciona. Por favor, recarga esta página.</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>Lista de usuarios:</h3>";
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
    
    echo "<hr>";
    echo "<p><a href='index.php?page=login' style='background: #DC143C; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>Ir al Login</a></p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color: red;'>❌ Error de PDO: " . htmlspecialchars($e->getMessage()) . "</h2>";
    echo "<p>Detalles: " . htmlspecialchars($e->getTraceAsString()) . "</p>";
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</h2>";
    echo "<p>Detalles: " . htmlspecialchars($e->getTraceAsString()) . "</p>";
}
?>

