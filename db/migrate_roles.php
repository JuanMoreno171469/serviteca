<?php
/**
 * Migration script to convert role TEXT to role_id INTEGER
 * Run this once to migrate existing database
 */

require_once __DIR__ . '/../lib/Database.php';

try {
    $pdo = Database::getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Starting migration...\n";
    
    // Step 1: Create roles table
    echo "Creating roles table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS roles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            description TEXT,
            permissions TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Step 2: Insert default roles
    echo "Inserting default roles...\n";
    $roles = [
        [1, 'admin', 'Administrador del sistema', '{"all": true}'],
        [2, 'mecanico', 'Mecánico - Puede ver calendario de citas', '{"view_calendar": true}'],
        [3, 'cliente', 'Cliente - Puede agendar citas y ver su historial', '{"book_appointments": true, "view_own_history": true}']
    ];
    
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO roles (id, name, description, permissions) VALUES (?, ?, ?, ?)");
    foreach ($roles as $role) {
        $stmt->execute($role);
    }
    
    // Step 3: Check if role_id column exists, if not add it
    echo "Checking users table structure...\n";
    $columns = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC);
    $hasRoleId = false;
    $hasRole = false;
    
    foreach ($columns as $column) {
        if ($column['name'] === 'role_id') {
            $hasRoleId = true;
        }
        if ($column['name'] === 'role') {
            $hasRole = true;
        }
    }
    
    if (!$hasRoleId) {
        echo "Adding role_id column to users table...\n";
        $pdo->exec("ALTER TABLE users ADD COLUMN role_id INTEGER");
        
        // Step 4: Migrate existing role data
        echo "Migrating existing role data...\n";
        $roleMap = [
            'admin' => 1,
            'mecanico' => 2,
            'cliente' => 3
        ];
        
        // Get all users with their current role
        $users = $pdo->query("SELECT id, role FROM users WHERE role IS NOT NULL")->fetchAll(PDO::FETCH_ASSOC);
        
        $updateStmt = $pdo->prepare("UPDATE users SET role_id = ? WHERE id = ?");
        foreach ($users as $user) {
            $roleId = $roleMap[$user['role']] ?? 3; // Default to cliente if unknown
            $updateStmt->execute([$roleId, $user['id']]);
            echo "  Migrated user ID {$user['id']} from role '{$user['role']}' to role_id {$roleId}\n";
        }
        
        // Set default role_id for users without role
        echo "Setting default role_id for new users...\n";
        $pdo->exec("UPDATE users SET role_id = 3 WHERE role_id IS NULL"); // Default to cliente
    } else {
        echo "role_id column already exists.\n";
    }
    
    echo "\nMigration completed successfully!\n";
    echo "You can now remove the 'role' column manually if desired (it's kept for backward compatibility).\n";
    
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

