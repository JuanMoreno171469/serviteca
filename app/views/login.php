<?php
require_once __DIR__ . '/../../lib/Database.php';

// Process login form
if ($_POST['action'] ?? '' === 'login') {
    require_once __DIR__ . '/../../lib/Auth.php';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $serviceId = $_POST['service_id'] ?? $_GET['service'] ?? null;
    
    // Debug info para consola
    $debugInfo = [
        'username' => $username,
        'password_length' => strlen($password),
        'service_id' => $serviceId,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if (Auth::login($username, $password)) {
        // Redirect based on service selection and user role
        $user = Auth::getUser();
        $debugInfo['success'] = true;
        $debugInfo['user'] = $user;
        
        // Guardar debug info en sesión para mostrar en consola después del redirect
        $_SESSION['login_debug'] = $debugInfo;
        
        if ($serviceId) {
            header('Location: index.php?page=citas&service_id=' . $serviceId);
        } else {
            // Clientes go to citas, others go to dashboard
            if ($user && $user['role'] === 'cliente') {
                header('Location: index.php?page=citas');
            } else {
                header('Location: index.php?page=dashboard');
            }
        }
        exit;
    } else {
        $error = 'Usuario o contraseña incorrectos';
        $debugInfo['success'] = false;
        $debugInfo['error'] = $error;
    }
}

// Get service info if coming from chatbot
$serviceId = $_GET['service'] ?? null;
$serviceName = null;
if ($serviceId) {
    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT name FROM service_types WHERE id = ?");
        $stmt->execute([$serviceId]);
        $service = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($service) {
            $serviceName = $service['name'];
        }
    } catch (Exception $e) {
        // Service not found, ignore
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Iniciar Sesión - <?= htmlspecialchars($appName) ?></title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
  * {
    box-sizing: border-box;
  }
  
  html, body {
    height: 100%;
    overflow: hidden;
  }
  
  body {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    width: 100vw;
    background-image: url('../assets/img/background.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    margin: 0;
    padding: clamp(10px, 2vw, 20px);
  }
  
  .login-container {
    background: #FFFFFF;
    border-radius: clamp(15px, 3vw, 20px);
    padding: clamp(20px, 4vw, 40px);
    width: 100%;
    max-width: min(450px, 90vw);
    max-height: 95vh;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    border: 3px solid #DC143C;
    overflow-y: auto;
    overflow-x: hidden;
    display: flex;
    flex-direction: column;
  }
  
  .login-container::-webkit-scrollbar {
    display: none;
  }
  
  .login-container {
    -ms-overflow-style: none;
    scrollbar-width: none;
  }
  
  .login-header {
    text-align: center;
    margin-bottom: clamp(15px, 3vh, 30px);
    flex-shrink: 0;
  }
  
  .login-header > div {
    font-size: clamp(36px, 8vw, 56px);
    margin-bottom: clamp(10px, 2vh, 20px);
  }
  
  .login-header h1 {
    font-size: clamp(24px, 5vw, 32px);
    margin-bottom: clamp(5px, 1vh, 10px);
    color: #DC143C;
    font-weight: 700;
  }
  
  .login-header p {
    color: #000000;
    font-size: clamp(12px, 2vw, 14px);
    opacity: 0.8;
  }
  
  .form-group {
    margin-bottom: clamp(15px, 2.5vh, 20px);
  }
  
  .form-group label {
    display: block;
    margin-bottom: clamp(5px, 1vh, 8px);
    color: #000000;
    font-weight: 600;
    font-size: clamp(12px, 2vw, 14px);
  }
  
  .form-group input {
    width: 100%;
    padding: clamp(10px, 2vw, 12px) clamp(12px, 2.5vw, 15px);
    border: 2px solid #DC143C;
    border-radius: clamp(8px, 1.5vw, 10px);
    background: #FFFFFF;
    color: #000000;
    font-size: clamp(14px, 2.5vw, 16px);
    transition: all 0.3s ease;
  }
  
  .form-group input:focus {
    outline: none;
    border-color: #DC143C;
    box-shadow: 0 0 0 3px rgba(220, 20, 60, 0.2);
    background: #FFFFFF;
  }
  
  .error-message {
    background: #DC143C;
    color: #FFFFFF;
    padding: clamp(10px, 2vw, 12px) clamp(12px, 2.5vw, 15px);
    border-radius: clamp(8px, 1.5vw, 10px);
    margin-bottom: clamp(15px, 2.5vh, 20px);
    text-align: center;
    font-weight: 600;
    font-size: clamp(12px, 2vw, 14px);
    animation: shake 0.5s;
    border: 2px solid #000000;
  }
  
  .service-notification {
    background: #FFF3CD;
    border: 2px solid #DC143C;
    border-radius: clamp(10px, 2vw, 12px);
    padding: clamp(12px, 2vw, 16px);
    margin-bottom: clamp(15px, 2.5vh, 20px);
    display: flex;
    align-items: center;
    gap: clamp(12px, 2vw, 16px);
    flex-shrink: 0;
  }
  
  .service-notification-icon {
    font-size: clamp(24px, 4vw, 32px);
    flex-shrink: 0;
  }
  
  .service-notification-content {
    flex: 1;
    min-width: 0;
  }
  
  .service-notification-title {
    margin: 0 0 clamp(4px, 0.5vh, 6px) 0;
    font-weight: 600;
    color: #000000;
    font-size: clamp(13px, 2.2vw, 15px);
  }
  
  .service-notification-service {
    margin: 0;
    font-size: clamp(11px, 1.8vw, 13px);
    color: #000000;
  }
  
  .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: clamp(12px, 2vw, 16px);
    margin-bottom: clamp(15px, 2.5vh, 20px);
  }
  
  .form-row .form-group {
    margin-bottom: 0;
  }
  
  @media (max-width: 600px) {
    .form-row {
      grid-template-columns: 1fr;
    }
    
    .service-notification {
      flex-direction: column;
      text-align: center;
    }
    
    .service-notification-icon {
      margin-bottom: clamp(4px, 0.5vh, 6px);
    }
  }
  
  @keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-10px); }
    75% { transform: translateX(10px); }
  }
  
  .btn-back {
    position: fixed;
    top: clamp(15px, 3vh, 25px);
    left: clamp(15px, 3vw, 25px);
    padding: clamp(8px, 1.5vw, 12px) clamp(12px, 2.5vw, 18px);
    background: #FFFFFF;
    color: #DC143C;
    border: 2px solid #DC143C;
    border-radius: clamp(8px, 1.5vw, 12px);
    font-size: clamp(12px, 2vw, 14px);
    font-weight: 600;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: clamp(6px, 1vw, 8px);
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 1000;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
  }
  
  .btn-back:hover {
    background: #DC143C;
    color: #FFFFFF;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(220, 20, 60, 0.4);
  }
  
  .btn-back:active {
    transform: translateY(0);
  }
  
  .btn-login {
    width: 100%;
    padding: clamp(12px, 2.5vw, 14px);
    background: #DC143C;
    color: #FFFFFF;
    border: 2px solid #DC143C;
    border-radius: clamp(8px, 1.5vw, 10px);
    font-size: clamp(14px, 2.5vw, 16px);
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 5px 15px rgba(220, 20, 60, 0.3);
  }
  
  .btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(220, 20, 60, 0.5);
    background: #FFFFFF;
    color: #DC143C;
    border-color: #DC143C;
  }
  
  form {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 0;
  }
  </style>
  <script>
  // Mostrar logs de debug en la consola
  console.log('%c🔍 Sistema de Login - Debug', 'color: #DC143C; font-size: 16px; font-weight: bold;');
  
  <?php if (isset($debugInfo)): ?>
    console.group('📋 Información de Login');
    console.log('Username:', '<?= htmlspecialchars($debugInfo['username']) ?>');
    console.log('Password Length:', <?= $debugInfo['password_length'] ?>);
    console.log('Service ID:', <?= $debugInfo['service_id'] ? "'" . htmlspecialchars($debugInfo['service_id']) . "'" : 'null' ?>);
    console.log('Timestamp:', '<?= $debugInfo['timestamp'] ?>');
    console.log('Success:', <?= $debugInfo['success'] ? 'true' : 'false' ?>);
    
    <?php if (isset($debugInfo['error'])): ?>
      console.error('❌ Error:', '<?= htmlspecialchars($debugInfo['error']) ?>');
    <?php endif; ?>
    
    <?php if (isset($debugInfo['user'])): ?>
      console.log('✅ Usuario autenticado:', <?= json_encode($debugInfo['user'], JSON_PRETTY_PRINT) ?>);
    <?php endif; ?>
    
    console.groupEnd();
  <?php endif; ?>
  
  // Interceptar el envío del formulario para mostrar más info
  document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form[method="POST"]');
    if (form) {
      form.addEventListener('submit', function(e) {
        const username = form.querySelector('input[name="username"]')?.value || '';
        const password = form.querySelector('input[name="password"]')?.value || '';
        
        console.group('🚀 Intentando Login');
        console.log('Username:', username);
        console.log('Password Length:', password.length);
        console.log('Timestamp:', new Date().toISOString());
        console.groupEnd();
      });
    }
  });
  
  // Verificar si hay información de debug en la sesión (después de redirect)
  <?php
  require_once __DIR__ . '/../../lib/Auth.php';
  Auth::startSession();
  if (isset($_SESSION['login_debug'])) {
    $sessionDebug = $_SESSION['login_debug'];
    unset($_SESSION['login_debug']); // Limpiar después de mostrar
    echo "console.log('%c✅ Login Exitoso (desde sesión)', 'color: green; font-size: 14px; font-weight: bold;');";
    echo "console.log('Usuario:', " . json_encode($sessionDebug, JSON_PRETTY_PRINT) . ");";
  }
  ?>
  </script>
</head>
<body>
  <a href="index.php" class="btn-back">
    ← Volver al Inicio
  </a>
  <div class="login-container">
    <div class="login-header">
      <div>🔧</div>
      <h1><?= htmlspecialchars(strtoupper($appName)) ?></h1>
      <p>Sistema de Gestión Automotriz</p>
    </div>
    
    <?php if (isset($error)): ?>
      <div class="error-message">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($serviceName): ?>
      <div class="service-notification">
        <div class="service-notification-icon">📅</div>
        <div class="service-notification-content">
          <p class="service-notification-title">Continuar con tu cita</p>
          <p class="service-notification-service">Has seleccionado: <strong><?= htmlspecialchars($serviceName) ?></strong></p>
        </div>
      </div>
    <?php endif; ?>
    
    <form method="POST" action="" class="<?= $serviceName ? 'has-service' : '' ?>">
      <input type="hidden" name="action" value="login">
      <?php if ($serviceId): ?>
        <input type="hidden" name="service_id" value="<?= htmlspecialchars($serviceId) ?>">
      <?php endif; ?>
      
      <div class="form-row">
        <div class="form-group">
          <label>👤 Usuario</label>
          <input type="text" name="username" required autofocus placeholder="Ingresa tu usuario">
        </div>
        
        <div class="form-group">
          <label>🔒 Contraseña</label>
          <input type="password" name="password" required placeholder="Ingresa tu contraseña">
        </div>
      </div>
      
      <button type="submit" class="btn-login">
        🚀 Iniciar Sesión
      </button>
    </form>
    
    <div style="text-align: center; margin-top: clamp(15px, 2.5vh, 20px); font-size: clamp(12px, 2vw, 14px); color: #000000;">
      ¿No tienes cuenta? <a href="index.php?page=register<?= $serviceId ? '&service=' . $serviceId : '' ?>" style="color: #DC143C; text-decoration: none; font-weight: 600;">Crear Cuenta</a>
    </div>
  </div>
</body>
</html>

