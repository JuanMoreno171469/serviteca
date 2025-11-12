<?php
/**
 * Script para vaciar la base de datos y dejar solo el usuario admin
 * Ejecutar: php db/clear_database.php
 */

require_once __DIR__ . '/../lib/Database.php';

try {
    $pdo = Database::getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Iniciando limpieza de la base de datos...\n\n";
    
    // Desactivar foreign keys temporalmente
    $pdo->exec("PRAGMA foreign_keys = OFF");
    
    // Eliminar todos los datos (en orden para respetar foreign keys)
    echo "Eliminando citas...\n";
    $pdo->exec("DELETE FROM appointments");
    echo "  ✓ Citas eliminadas\n";
    
    echo "Eliminando servicios...\n";
    $pdo->exec("DELETE FROM services");
    echo "  ✓ Servicios eliminados\n";
    
    echo "Eliminando vehículos...\n";
    $pdo->exec("DELETE FROM vehicles");
    echo "  ✓ Vehículos eliminados\n";
    
    echo "Eliminando clientes...\n";
    $pdo->exec("DELETE FROM customers");
    echo "  ✓ Clientes eliminados\n";
    
    echo "Eliminando usuarios...\n";
    $pdo->exec("DELETE FROM users");
    echo "  ✓ Usuarios eliminados\n";
    
    // Reactivar foreign keys
    $pdo->exec("PRAGMA foreign_keys = ON");
    
    // Insertar solo el usuario administrador
    echo "\nInsertando usuario administrador...\n";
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
        // Verificar si existe la tabla roles y el rol admin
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
            // Si la tabla roles no existe, usar solo role
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, 'admin', ?)");
            $stmt->execute(['admin', $hashedPassword, 'Administrador']);
        }
    } else {
        // Si no existe role_id, usar solo role
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, 'admin', ?)");
        $stmt->execute(['admin', $hashedPassword, 'Administrador']);
    }
    
    echo "  ✓ Usuario administrador creado\n";
    echo "  Username: admin\n";
    echo "  Password: admin123\n\n";
    
    // Verificar que se insertó correctamente
    $stmt = $pdo->query("SELECT id, username, role, name FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Usuarios en la base de datos:\n";
    foreach ($users as $user) {
        echo "  - ID: {$user['id']}, Username: {$user['username']}, Role: {$user['role']}, Name: {$user['name']}\n";
    }
    
    echo "\n✅ Base de datos limpiada exitosamente!\n";
    echo "Solo queda el usuario administrador (admin/admin123)\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}

