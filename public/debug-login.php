<?php
/**
 * Script de diagnóstico para el sistema de login
 * Acceder desde: http://localhost/serviteca/public/debug-login.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../lib/Database.php';
require_once __DIR__ . '/../lib/Auth.php';

echo "<h2>Diagnóstico del Sistema de Login</h2>";
echo "<hr>";

try {
    $pdo = Database::getConnection();
    echo "<p style='color: green;'>✅ Conexión a la base de datos: OK</p>";
    
    // Verificar si existe la tabla users
    $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetchAll();
    if (empty($tables)) {
        echo "<p style='color: red;'>❌ La tabla 'users' NO existe</p>";
    } else {
        echo "<p style='color: green;'>✅ La tabla 'users' existe</p>";
    }
    
    // Verificar usuarios
    echo "<h3>Usuarios en la base de datos:</h3>";
    $stmt = $pdo->query("SELECT id, username, role, role_id, name FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($users)) {
        echo "<p style='color: red;'>❌ No hay usuarios en la base de datos</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Role</th><th>Role ID</th><th>Name</th><th>Password Hash</th><th>Verificación</th></tr>";
        foreach ($users as $user) {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user['id']]);
            $pwdData = $stmt->fetch(PDO::FETCH_ASSOC);
            $hash = $pwdData['password'] ?? 'N/A';
            $hashPreview = substr($hash, 0, 30) . '...';
            
            // Probar diferentes contraseñas comunes
            $testPasswords = ['admin123', 'mecanico123', 'password', '123456'];
            $verified = false;
            $workingPassword = null;
            
            foreach ($testPasswords as $testPwd) {
                if (password_verify($testPwd, $hash)) {
                    $verified = true;
                    $workingPassword = $testPwd;
                    break;
                }
            }
            
            $verificationStatus = $verified 
                ? "<span style='color: green;'>✅ Funciona con: $workingPassword</span>" 
                : "<span style='color: red;'>❌ No funciona con ninguna contraseña común</span>";
            
            echo "<tr>";
            echo "<td>{$user['id']}</td>";
            echo "<td><strong>{$user['username']}</strong></td>";
            echo "<td>{$user['role']}</td>";
            echo "<td>{$user['role_id']}</td>";
            echo "<td>{$user['name']}</td>";
            echo "<td style='font-size: 10px;'>{$hashPreview}</td>";
            echo "<td>{$verificationStatus}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Probar la consulta del login
    echo "<hr>";
    echo "<h3>Prueba de consulta de login:</h3>";
    
    $testUsername = 'admin';
    echo "<p>Probando login para usuario: <strong>$testUsername</strong></p>";
    
    try {
        $stmt = $pdo->prepare("
            SELECT u.id, u.username, u.password, u.name, u.role_id, 
                   COALESCE(r.name, u.role) as role
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            WHERE u.username = ?
        ");
        $stmt->execute([$testUsername]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            echo "<p style='color: green;'>✅ Usuario encontrado en la base de datos</p>";
            echo "<pre>";
            print_r($user);
            echo "</pre>";
            
            // Probar verificación de contraseña
            echo "<h4>Prueba de verificación de contraseña:</h4>";
            $testPasswords = ['admin123', 'mecanico123', 'password'];
            foreach ($testPasswords as $testPwd) {
                $result = password_verify($testPwd, $user['password']);
                $status = $result ? "✅ CORRECTO" : "❌ Incorrecto";
                echo "<p>Password '$testPwd': $status</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Usuario NO encontrado</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error en la consulta: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    // Probar Auth::login directamente
    echo "<hr>";
    echo "<h3>Prueba de Auth::login():</h3>";
    
    $testUsername = 'admin';
    $testPassword = 'admin123';
    
    echo "<p>Probando: username='$testUsername', password='$testPassword'</p>";
    
    $result = Auth::login($testUsername, $testPassword);
    
    if ($result) {
        echo "<p style='color: green; font-size: 20px;'>✅ LOGIN EXITOSO</p>";
        $loggedUser = Auth::getUser();
        echo "<pre>";
        print_r($loggedUser);
        echo "</pre>";
    } else {
        echo "<p style='color: red; font-size: 20px;'>❌ LOGIN FALLIDO</p>";
        echo "<p>Posibles causas:</p>";
        echo "<ul>";
        echo "<li>El usuario no existe</li>";
        echo "<li>La contraseña es incorrecta</li>";
        echo "<li>Error en la consulta SQL</li>";
        echo "<li>Error en la verificación del hash</li>";
        echo "</ul>";
    }
    
    // Verificar si hay errores en error_log
    echo "<hr>";
    echo "<h3>Últimos errores del sistema:</h3>";
    $errorLog = ini_get('error_log');
    if ($errorLog && file_exists($errorLog)) {
        $lines = file($errorLog);
        $recentErrors = array_slice($lines, -10);
        if (!empty($recentErrors)) {
            echo "<pre style='background: #f0f0f0; padding: 10px; max-height: 200px; overflow-y: auto;'>";
            echo htmlspecialchars(implode('', $recentErrors));
            echo "</pre>";
        } else {
            echo "<p>No hay errores recientes en el log</p>";
        }
    } else {
        echo "<p>No se pudo acceder al error_log</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "<hr>";
echo "<p><a href='index.php?page=login' style='background: #DC143C; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>Ir al Login</a></p>";
?>

<script>
// Mostrar información en la consola del navegador
console.log('%c🔍 Diagnóstico del Sistema de Login', 'color: #DC143C; font-size: 18px; font-weight: bold;');

<?php
try {
    $pdo = Database::getConnection();
    echo "console.log('%c✅ Conexión a la base de datos: OK', 'color: green; font-size: 14px;');";
    
    // Usuarios
    $stmt = $pdo->query("SELECT id, username, role, role_id, name FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($users)) {
        echo "console.group('👥 Usuarios en la base de datos');";
        foreach ($users as $user) {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user['id']]);
            $pwdData = $stmt->fetch(PDO::FETCH_ASSOC);
            $hash = $pwdData['password'] ?? 'N/A';
            
            // Probar contraseñas
            $testPasswords = ['admin123', 'mecanico123', 'password', '123456'];
            $verified = false;
            $workingPassword = null;
            
            foreach ($testPasswords as $testPwd) {
                if (password_verify($testPwd, $hash)) {
                    $verified = true;
                    $workingPassword = $testPwd;
                    break;
                }
            }
            
            $status = $verified ? "✅ Funciona con: $workingPassword" : "❌ No funciona";
            echo "console.log('Usuario: {$user['username']} - $status');";
        }
        echo "console.groupEnd();";
    }
    
    // Probar login
    $testUsername = 'admin';
    $testPassword = 'admin123';
    $result = Auth::login($testUsername, $testPassword);
    
    if ($result) {
        echo "console.log('%c✅ Prueba de login EXITOSA', 'color: green; font-size: 14px; font-weight: bold;');";
        $loggedUser = Auth::getUser();
        echo "console.log('Usuario autenticado:', " . json_encode($loggedUser, JSON_PRETTY_PRINT) . ");";
    } else {
        echo "console.error('%c❌ Prueba de login FALLIDA', 'color: red; font-size: 14px; font-weight: bold;');";
        echo "console.error('Username:', '$testUsername');";
        echo "console.error('Password:', '$testPassword');";
    }
} catch (Exception $e) {
    echo "console.error('❌ Error:', " . json_encode($e->getMessage()) . ");";
}
?>
</script>

