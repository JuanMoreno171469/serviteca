<?php
require_once __DIR__ . '/../../lib/Database.php';
require_once __DIR__ . '/../../lib/Auth.php';

$config = require __DIR__ . '/../../config/config.php';
$appName = $config['app_name'];

// Process registration form
if ($_POST['action'] ?? '' === 'register') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $serviceId = $_POST['service_id'] ?? $_GET['service'] ?? null;
    
    $errors = [];
    
    // Validation
    if (empty($username)) {
        $errors[] = 'El usuario es requerido';
    } elseif (strlen($username) < 3) {
        $errors[] = 'El usuario debe tener al menos 3 caracteres';
    }
    
    if (empty($password)) {
        $errors[] = 'La contraseña es requerida';
    } elseif (strlen($password) < 6) {
        $errors[] = 'La contraseña debe tener al menos 6 caracteres';
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = 'Las contraseñas no coinciden';
    }
    
    if (empty($name)) {
        $errors[] = 'El nombre es requerido';
    }
    
    if (empty($email)) {
        $errors[] = 'El email es requerido';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'El email no es válido';
    }
    
    if (empty($phone)) {
        $errors[] = 'El teléfono es requerido';
    }
    
    if (empty($errors)) {
        try {
            $pdo = Database::getConnection();
            
            // Check if username already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = 'El usuario ya existe';
            } else {
                // Check if email already exists in customers
                $stmt = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors[] = 'El email ya está registrado';
                } else {
                    // Create user with cliente role (role_id = 3)
                    $hashedPassword = Auth::hashPassword($password);
                    
                    // Verificar el tipo de base de datos
                    $config = require __DIR__ . '/../../config/config.php';
                    $dbType = $config['db_type'] ?? 'mysql';
                    
                    // Intentar insertar con role_id primero (método preferido)
                    try {
                        $stmt = $pdo->prepare("INSERT INTO users (username, password, role_id, role, name) VALUES (?, ?, 3, 'cliente', ?)");
                        $stmt->execute([$username, $hashedPassword, $name]);
                    } catch (Exception $e) {
                        // Si falla (por ejemplo, si role_id no existe o hay problema con foreign key), intentar sin role_id
                        try {
                            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, 'cliente', ?)");
                            $stmt->execute([$username, $hashedPassword, $name]);
                        } catch (Exception $e2) {
                            // Si también falla, lanzar el error original
                            throw $e;
                        }
                    }
                    
                    $userId = $pdo->lastInsertId();
                    
                    // Create customer
                    $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone) VALUES (?, ?, ?)");
                    $stmt->execute([$name, $email, $phone]);
                    $customerId = $pdo->lastInsertId();
                    
                    // Iniciar sesión automáticamente como cliente
                    Auth::startSession();
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = 'cliente';
                    $_SESSION['role_id'] = 3; // Cliente role_id
                    $_SESSION['name'] = $name;
                    
                    // Redirect based on service selection
                    // Clientes always go to citas, not dashboard
                    if ($serviceId) {
                        header('Location: index.php?page=citas&service_id=' . $serviceId);
                    } else {
                        header('Location: index.php?page=citas');
                    }
                    exit;
                }
            }
        } catch (Exception $e) {
            $errorMessage = $e->getMessage();
            error_log("Registration error: " . $errorMessage);
            error_log("Stack trace: " . $e->getTraceAsString());
            
            // Mostrar el error específico en desarrollo, mensaje genérico en producción
            $errorMsg = 'Error al registrar usuario: ' . $errorMessage;
            
            // Detectar tipos específicos de errores
            if (strpos($errorMessage, 'FOREIGN KEY') !== false || strpos($errorMessage, 'Cannot add or update a child row') !== false) {
                $errorMsg = 'Error: El rol de cliente (id=3) no existe en la base de datos. Por favor, verifica que la tabla roles tenga el rol de cliente.';
            } elseif (strpos($errorMessage, 'no such column') !== false || strpos($errorMessage, 'Unknown column') !== false) {
                $errorMsg = 'Error: La estructura de la base de datos no está actualizada. Por favor, ejecuta el script de creación de la base de datos.';
            } elseif (strpos($errorMessage, 'UNIQUE constraint') !== false || strpos($errorMessage, 'Duplicate entry') !== false) {
                if (strpos($errorMessage, 'username') !== false) {
                    $errorMsg = 'El nombre de usuario ya está en uso. Por favor, elige otro.';
                } elseif (strpos($errorMessage, 'email') !== false) {
                    $errorMsg = 'El email ya está registrado. Por favor, usa otro email.';
                } else {
                    $errorMsg = 'El usuario o email ya está registrado. Por favor, verifica tus datos.';
                }
            } elseif (strpos($errorMessage, 'no such table') !== false || strpos($errorMessage, "doesn't exist") !== false) {
                $errorMsg = 'Error: Faltan tablas en la base de datos. Por favor, ejecuta el script de creación de la base de datos (serviteca_complete.sql).';
            } elseif (strpos($errorMessage, 'Access denied') !== false || strpos($errorMessage, 'Connection refused') !== false) {
                $errorMsg = 'Error de conexión a la base de datos. Por favor, verifica la configuración en config/config.php.';
            }
            
            $errors[] = $errorMsg;
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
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
  <title>Registro - <?= htmlspecialchars($appName) ?></title>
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
  
  .register-container {
    background: #FFFFFF;
    border-radius: clamp(15px, 3vw, 20px);
    padding: clamp(20px, 4vw, 40px);
    width: 100%;
    max-width: min(550px, 90vw);
    max-height: 95vh;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    border: 3px solid #DC143C;
    overflow-y: auto;
    overflow-x: hidden;
    display: flex;
    flex-direction: column;
  }
  
  .register-container::-webkit-scrollbar {
    display: none;
  }
  
  .register-container {
    -ms-overflow-style: none;
    scrollbar-width: none;
  }
  
  .register-header {
    text-align: center;
    margin-bottom: clamp(15px, 3vh, 30px);
    flex-shrink: 0;
  }
  
  .register-header > div {
    font-size: clamp(36px, 8vw, 56px);
    margin-bottom: clamp(10px, 2vh, 20px);
  }
  
  .register-header h1 {
    font-size: clamp(24px, 5vw, 32px);
    margin-bottom: clamp(5px, 1vh, 10px);
    color: #DC143C;
    font-weight: 700;
  }
  
  .register-header p {
    color: #000000;
    font-size: clamp(12px, 2vw, 14px);
    opacity: 0.8;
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
  
  .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: clamp(12px, 2vw, 16px);
    margin-bottom: clamp(15px, 2.5vh, 20px);
  }
  
  .form-row .form-group {
    margin-bottom: 0;
  }
  
  .btn-register {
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
  
  .btn-register:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(220, 20, 60, 0.5);
    background: #FFFFFF;
    color: #DC143C;
    border-color: #DC143C;
  }
  
  .btn-register:active {
    transform: translateY(0);
  }
  
  .login-link {
    text-align: center;
    margin-top: clamp(15px, 2.5vh, 20px);
    font-size: clamp(12px, 2vw, 14px);
    color: #000000;
  }
  
  .login-link a {
    color: #DC143C;
    text-decoration: none;
    font-weight: 600;
  }
  
  .login-link a:hover {
    text-decoration: underline;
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
  
  form {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 0;
  }
  </style>
</head>
<body>
  <a href="index.php" class="btn-back">
    ← Volver al Inicio
  </a>
  <div class="register-container">
    <div class="register-header">
      <div>🔧</div>
      <h1><?= htmlspecialchars(strtoupper($appName)) ?></h1>
      <p>Crear Nueva Cuenta</p>
    </div>
    
    <?php if (isset($error)): ?>
      <div class="error-message">❌ <?= $error ?></div>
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
    
    <form method="POST" action="">
      <input type="hidden" name="action" value="register">
      <?php if ($serviceId): ?>
        <input type="hidden" name="service_id" value="<?= htmlspecialchars($serviceId) ?>">
      <?php endif; ?>
      
      <div class="form-group">
        <label>👤 Nombre Completo</label>
        <input type="text" name="name" required autofocus placeholder="Ingresa tu nombre completo" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label>📧 Email</label>
          <input type="email" name="email" required placeholder="tu@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        
        <div class="form-group">
          <label>📱 Teléfono</label>
          <input type="tel" name="phone" required placeholder="+57 300 123 4567" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
        </div>
      </div>
      
      <div class="form-group">
        <label>👤 Usuario</label>
        <input type="text" name="username" required placeholder="Elige un nombre de usuario" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
        <small style="color: #000000; opacity: 0.7; font-size: clamp(10px, 1.5vw, 12px); margin-top: 4px; display: block;">Mínimo 3 caracteres</small>
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label>🔒 Contraseña</label>
          <input type="password" name="password" required placeholder="Mínimo 6 caracteres">
          <small style="color: #000000; opacity: 0.7; font-size: clamp(10px, 1.5vw, 12px); margin-top: 4px; display: block;">Mínimo 6 caracteres</small>
        </div>
        
        <div class="form-group">
          <label>🔒 Confirmar Contraseña</label>
          <input type="password" name="confirm_password" required placeholder="Repite tu contraseña">
        </div>
      </div>
      
      <button type="submit" class="btn-register">
        ✨ Crear Cuenta
      </button>
      
      <div class="login-link">
        ¿Ya tienes una cuenta? <a href="index.php?page=login<?= $serviceId ? '&service=' . $serviceId : '' ?>">Inicia Sesión</a>
      </div>
    </form>
  </div>
</body>
</html>

