<?php
require_once __DIR__ . '/../lib/Database.php';
require_once __DIR__ . '/../lib/Auth.php';

// Manejar peticiones AJAX PRIMERO, antes de cualquier otra lógica
if (isset($_GET['page']) && $_GET['page'] === 'accion' && isset($_GET['type'])) {
    // Iniciar sesión solo si es necesario para la petición AJAX
    Auth::startSession();
    
    // Limpiar cualquier output previo
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    $pdo = Database::getConnection();
    $type = $_GET['type'] ?? '';
    $id = (int)($_GET['id'] ?? 0);
    
    // Manejar get_vehicles
    if ($type === 'get_vehicles') {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        
        try {
            $customerId = (int)($_GET['customer_id'] ?? 0);
            if ($customerId) {
                $stmt = $pdo->prepare("SELECT id, plate, brand, model FROM vehicles WHERE customer_id = :customer_id ORDER BY plate");
                $stmt->execute([':customer_id' => $customerId]);
                $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $json = json_encode($vehicles, JSON_UNESCAPED_UNICODE);
                if ($json === false) {
                    throw new Exception('Error al codificar JSON: ' . json_last_error_msg());
                }
                echo $json;
            } else {
                echo json_encode([], JSON_UNESCAPED_UNICODE);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error del servidor: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
    
    // Manejar get_appointment
    if ($type === 'get_appointment' && $id) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($appointment) {
                echo json_encode($appointment, JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Cita no encontrada'], JSON_UNESCAPED_UNICODE);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error del servidor: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
}

Auth::startSession();
$appName = (require __DIR__ . '/../config/config.php')['app_name'];

// Handle logout
if (isset($_GET['logout'])) {
    Auth::logout();
    header('Location: index.php?page=login');
    exit;
}

// Default page based on user role
$defaultPage = Auth::isLoggedIn() && Auth::isCliente() ? 'citas' : 'dashboard';
$page = $_GET['page'] ?? $defaultPage;

// Check if login page
if ($page === 'login') {
    // If already logged in, redirect based on role
    if (Auth::isLoggedIn()) {
        if (Auth::isCliente()) {
            header('Location: index.php?page=citas');
        } else {
            header('Location: index.php?page=dashboard');
        }
        exit;
    }
    include __DIR__ . '/../app/views/login.php';
    exit;
}

// Check if register page
if ($page === 'register') {
    // If already logged in, redirect based on role
    if (Auth::isLoggedIn()) {
        if (Auth::isCliente()) {
            header('Location: index.php?page=citas');
        } else {
            header('Location: index.php?page=dashboard');
        }
        exit;
    }
    include __DIR__ . '/../app/views/register.php';
    exit;
}

// Show landing page if not logged in and not trying to access login or register
if (!Auth::isLoggedIn()) {
    include __DIR__ . '/landing.php';
    exit;
}

// Require login for all other pages
Auth::requireLogin();

// Check role-based access
if (!Auth::canAccess($page)) {
    // If trying to access restricted page, redirect based on role
    if (Auth::isCliente()) {
        // Clientes are redirected to citas
        header('Location: index.php?page=citas');
        exit;
    } else {
        // Others are redirected to dashboard
        $page = 'dashboard';
    }
}

// If client tries to access dashboard directly, redirect to citas
if ($page === 'dashboard' && Auth::isCliente()) {
    header('Location: index.php?page=citas');
    exit;
}

$pdo = Database::getConnection();
$user = Auth::getUser();

function active($p){ return (($_GET['page'] ?? 'dashboard')===$p) ? 'active' : ''; }

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($appName) ?></title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
  /* Navbar con paleta del landing: negro, blanco, rojo */
  .nav {
    background: #FFFFFF !important;
    border-bottom: 3px solid #DC143C !important;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1) !important;
  }
  
  .nav-brand {
    color: #DC143C !important;
    font-weight: 700 !important;
  }
  
  .nav-toggle span {
    background: #DC143C !important;
  }
  
  .nav a {
    color: #000000 !important;
  }
  
  .nav a:hover {
    background: rgba(220, 20, 60, 0.1) !important;
    color: #DC143C !important;
  }
  
  .nav a.active {
    background: #DC143C !important;
    color: #FFFFFF !important;
  }
  
  .nav-user {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 15px;
    background: #FFFFFF;
    border: 2px solid #DC143C;
    border-radius: 25px;
    font-size: 14px;
    margin-left: auto;
  }
  
  .nav-user .user-name {
    font-weight: 600;
    color: #000000;
  }
  
  .nav-user .user-role {
    background: #DC143C;
    color: #FFFFFF;
    padding: 3px 10px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 700;
  }
  
  .nav-user .btn-logout {
    padding: 5px 12px;
    background: #DC143C;
    color: #FFFFFF;
    border: 2px solid #DC143C;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    font-size: 12px;
    transition: all 0.3s ease;
    display: inline-block;
  }
  
  .nav-user .btn-logout:hover {
    background: #FFFFFF;
    color: #DC143C;
    border-color: #DC143C;
    transform: scale(1.05);
  }
  </style>
  <script>
  // Mostrar logs de debug en la consola
  console.log('%c🔍 Sistema de Gestión - Debug', 'color: #DC143C; font-size: 16px; font-weight: bold;');
  
  <?php
  // Mostrar información de debug si existe en sesión
  if (isset($_SESSION['login_debug'])) {
    $sessionDebug = $_SESSION['login_debug'];
    unset($_SESSION['login_debug']); // Limpiar después de mostrar
    echo "console.log('%c✅ Login Exitoso', 'color: green; font-size: 14px; font-weight: bold;');";
    echo "console.log('Información:', " . json_encode($sessionDebug, JSON_PRETTY_PRINT) . ");";
  }
  
  // Mostrar información del usuario actual
  if (Auth::isLoggedIn()) {
    $user = Auth::getUser();
    echo "console.log('%c👤 Usuario Actual', 'color: #DC143C; font-size: 14px; font-weight: bold;');";
    echo "console.log('Datos:', " . json_encode($user, JSON_PRETTY_PRINT) . ");";
  } else {
    echo "console.log('%c⚠️ No hay sesión activa', 'color: orange; font-size: 14px; font-weight: bold;');";
  }
  ?>
  
  // Log de errores de PHP si existen
  window.addEventListener('error', function(e) {
    console.error('❌ Error JavaScript:', e.error);
  });
  </script>
</head>
<body>
  <div class="nav">
    <div class="nav-brand" style="font-weight:700"><?= htmlspecialchars(strtoupper($appName)) ?></div>
    <button class="nav-toggle" onclick="toggleMobileMenu()">
      <span></span>
      <span></span>
      <span></span>
    </button>
    <div class="nav-menu" id="navMenu">
      <?php if (!Auth::isCliente()): ?>
        <a class="<?= active('dashboard') ?>" href="?page=dashboard">Dashboard</a>
      <?php endif; ?>
      <a class="<?= active('citas') ?>" href="?page=citas">Citas</a>
      <?php if (Auth::isCliente()): ?>
        <a class="<?= active('historial') ?>" href="?page=historial">Mi Historial</a>
        <a class="<?= active('mis_vehiculos') ?>" href="?page=mis_vehiculos">Mis Vehículos</a>
      <?php endif; ?>
      <?php if (Auth::isAdmin()): ?>
        <a class="<?= active('clientes') ?>" href="?page=clientes">Clientes</a>
        <a class="<?= active('usuarios') ?>" href="?page=usuarios">Usuarios</a>
      <?php endif; ?>
      <div class="nav-user">
        <span class="user-name"><?= htmlspecialchars($user['name']) ?></span>
        <span class="user-role"><?= strtoupper($user['role']) ?></span>
        <a href="?logout=1" class="btn-logout">Salir</a>
      </div>
    </div>
  </div>
  <div class="container">
    <?php
      if ($page==='dashboard') { include __DIR__ . '/../app/views/dashboard.php'; }
      elseif ($page==='citas') { include __DIR__ . '/../app/views/citas.php'; }
      elseif ($page==='historial') { include __DIR__ . '/../app/views/historial.php'; }
      elseif ($page==='mis_vehiculos') { include __DIR__ . '/../app/views/mis_vehiculos.php'; }
      elseif ($page==='cliente') { include __DIR__ . '/../app/views/cliente.php'; }
      elseif ($page==='clientes') { include __DIR__ . '/../app/views/clientes.php'; }
      elseif ($page==='usuarios') { include __DIR__ . '/../app/views/usuarios.php'; }
      elseif ($page==='accion') { include __DIR__ . '/../app/views/accion.php'; }
      else { echo '<div class="card">Página no encontrada</div>'; }
    ?>
  </div>

  <script src="../assets/js/tinycharts.js"></script>
  <script>
  // Funciones globales mejoradas
  function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
      modal.classList.add('show');
      document.body.style.overflow = 'hidden';
      
      // Animación de entrada
      const content = modal.querySelector('.content');
      if (content) {
        content.style.transform = 'scale(0.8) translateY(-50px)';
        content.style.opacity = '0';
        
        setTimeout(() => {
          content.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
          content.style.transform = 'scale(1) translateY(0)';
          content.style.opacity = '1';
        }, 10);
      }
    }
  }
  
  function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
      const content = modal.querySelector('.content');
      
      if (content) {
        content.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        content.style.transform = 'scale(0.8) translateY(-50px)';
        content.style.opacity = '0';
        
        setTimeout(() => {
          modal.classList.remove('show');
          document.body.style.overflow = 'auto';
        }, 300);
      } else {
        modal.classList.remove('show');
        document.body.style.overflow = 'auto';
      }
    }
  }
  
  // Efectos globales
  document.addEventListener('DOMContentLoaded', function() {
    // Animaciones de carga
    const elements = document.querySelectorAll('.card, .btn, .kpi');
    elements.forEach((el, index) => {
      el.style.opacity = '0';
      el.style.transform = 'translateY(20px)';
      setTimeout(() => {
        el.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
        el.style.opacity = '1';
        el.style.transform = 'translateY(0)';
      }, index * 50);
    });
    
    // Cerrar modal con ESC
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        const openModal = document.querySelector('.modal.show');
        if (openModal) {
          closeModal(openModal.id);
        }
      }
    });
    
    // Efectos de navegación
    const navLinks = document.querySelectorAll('.nav a');
    navLinks.forEach(link => {
      link.addEventListener('click', function(e) {
        // Efecto de ripple
        const ripple = document.createElement('span');
        ripple.style.position = 'absolute';
        ripple.style.borderRadius = '50%';
        ripple.style.background = 'rgba(255, 255, 255, 0.5)';
        ripple.style.transform = 'scale(0)';
        ripple.style.animation = 'ripple 0.6s linear';
        ripple.style.left = '50%';
        ripple.style.top = '50%';
        ripple.style.width = '20px';
        ripple.style.height = '20px';
        ripple.style.marginLeft = '-10px';
        ripple.style.marginTop = '-10px';
        
        this.appendChild(ripple);
        
        setTimeout(() => {
          ripple.remove();
        }, 600);
      });
    });
    
    console.log('🔧 Serviteca Premium - Sistema cargado correctamente!');
  });
  
  // Los estilos están ahora en el archivo CSS principal
  </script>

<!-- MODALES GLOBALES PARA GESTIÓN DE CLIENTES -->
<style>
/* Estilos para modales globales de clientes */
.global-customer-modal {
    z-index: 2000 !important;
}

.global-customer-modal .content {
    max-width: 600px;
}

.vehicle-card {
    background: rgba(255, 107, 53, 0.1);
    border: 1px solid rgba(255, 107, 53, 0.3);
    border-radius: 8px;
    padding: 10px;
    margin: 5px 0;
    transition: all 0.3s ease;
}

.vehicle-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3);
}

.vehicle-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 10px;
    margin: 10px 0;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}
</style>

<!-- Modal para registrar nuevo cliente desde citas -->
<div id="globalNewCustomerModal" class="modal global-customer-modal">
    <div class="content" style="max-height: 90vh; overflow-y: auto;">
        <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
            👤 Registrar Nuevo Cliente
        </h3>
        <form method="POST" action="index.php?page=clientes" style="display: grid; gap: 20px;">
            <input type="hidden" name="action" value="registrar_cliente">
            
            <div class="form-grid">
                <div class="form-group">
                    <label>👤 Nombre Completo</label>
                    <input type="text" name="name" required placeholder="Ingresa el nombre completo">
                </div>
                
                <div class="form-group">
                    <label>📧 Correo Electrónico</label>
                    <input type="email" name="email" required placeholder="ejemplo@correo.com">
                </div>
            </div>
            
            <div class="form-group">
                <label>📱 Teléfono</label>
                <input type="tel" name="phone" required placeholder="+57 300 123 4567">
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: center; margin-top: 20px;">
                <button type="submit" class="btn success">✅ Registrar Cliente</button>
                <button type="button" class="btn secondary" onclick="closeGlobalModal('globalNewCustomerModal')">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para gestionar vehículos desde citas -->
<div id="globalVehiclesModal" class="modal global-customer-modal">
    <div class="content" style="max-width: 900px; max-height: 80vh; overflow-y: auto; padding: 20px;">
        <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px; font-size: 18px;">
            🚗 Gestionar Vehículos - <span id="globalVehiclesCustomerName"></span>
        </h3>
        
        <!-- Formulario para agregar vehículo -->
        <div style="background: rgba(255, 107, 53, 0.1); padding: 15px; border-radius: 10px; margin-bottom: 15px;">
            <h4 style="margin: 0 0 10px 0; color: var(--primary); font-size: 16px;">➕ Agregar Nuevo Vehículo</h4>
            <form method="POST" action="index.php?page=clientes" style="display: grid; gap: 10px;">
                <input type="hidden" name="action" value="agregar_vehiculo">
                <input type="hidden" name="customer_id" id="globalVehiclesCustomerId">
                
                <!-- Todos los campos en una sola fila -->
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr auto; gap: 10px; align-items: end;">
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12px; margin-bottom: 5px;">🔖 Placa</label>
                        <input type="text" name="plate" required placeholder="ABC-123" style="text-transform: uppercase; padding: 8px; font-size: 14px;">
                    </div>
                    
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12px; margin-bottom: 5px;">🏭 Marca</label>
                        <input type="text" name="brand" required placeholder="Toyota, Honda, etc." style="padding: 8px; font-size: 14px;">
                    </div>
                    
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12px; margin-bottom: 5px;">🚗 Modelo</label>
                        <input type="text" name="model" required placeholder="Corolla, Civic, etc." style="padding: 8px; font-size: 14px;">
                    </div>
                    
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12px; margin-bottom: 5px;">📅 Año</label>
                        <input type="number" name="year" min="1990" max="2030" placeholder="2020" style="padding: 8px; font-size: 14px;">
                    </div>
                    
                    <button type="submit" class="btn success" style="padding: 8px 15px; font-size: 14px; white-space: nowrap;">
                        🚗 Agregar
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Lista de vehículos existentes -->
        <div>
            <h4 style="margin: 0 0 10px 0; color: var(--text); font-size: 16px;">📋 Vehículos Registrados</h4>
            <div id="globalVehiclesList" class="vehicle-grid" style="max-height: 300px; overflow-y: auto;">
                <!-- Los vehículos se cargarán aquí dinámicamente -->
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 15px; border-top: 1px solid rgba(255, 255, 255, 0.1); padding-top: 10px;">
            <button class="btn secondary" onclick="closeGlobalModal('globalVehiclesModal')">Cerrar</button>
        </div>
    </div>
</div>

<script>
// Funciones globales para manejar modales de clientes
function openGlobalModal(modalId) {
    document.getElementById(modalId).style.display = 'flex';
}

function closeGlobalModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function openGlobalNewCustomerModal() {
    openGlobalModal('globalNewCustomerModal');
}

function manageGlobalVehicles(customerId, customerName) {
    document.getElementById('globalVehiclesCustomerId').value = customerId;
    document.getElementById('globalVehiclesCustomerName').textContent = customerName;
    
    // Cargar vehículos del cliente
    loadGlobalCustomerVehicles(customerId);
    
    openGlobalModal('globalVehiclesModal');
}

function loadGlobalCustomerVehicles(customerId) {
    const vehiclesList = document.getElementById('globalVehiclesList');
    vehiclesList.innerHTML = '<div style="text-align: center; padding: 20px; color: var(--text-light);">🔄 Cargando vehículos...</div>';
    
    fetch(`?page=accion&type=get_vehicles&customer_id=${customerId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(vehicles => {
            if (vehicles.length === 0) {
                vehiclesList.innerHTML = `
                    <div style="text-align: center; padding: 40px; color: var(--text-light);">
                        <div style="font-size: 3em; margin-bottom: 15px;">🚗</div>
                        <p>No hay vehículos registrados para este cliente.</p>
                        <p style="font-size: 0.9em; opacity: 0.7;">Utiliza el formulario de arriba para agregar el primer vehículo.</p>
                    </div>
                `;
            } else {
                let vehiclesHtml = '';
                vehicles.forEach(vehicle => {
                    vehiclesHtml += `
                        <div class="vehicle-card" style="padding: 10px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                <h4 style="margin: 0; color: var(--primary); font-size: 16px;">🔖 ${vehicle.plate}</h4>
                                <button class="btn danger" style="padding: 4px 8px; font-size: 11px;" 
                                        onclick="deleteGlobalVehicle(${vehicle.id}, '${vehicle.plate}')" title="Eliminar Vehículo">
                                    🗑️
                                </button>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 13px;">
                                <div>
                                    <span style="opacity: 0.7;">🏭 Marca:</span>
                                    <strong>${vehicle.brand}</strong>
                                </div>
                                <div>
                                    <span style="opacity: 0.7;">🚗 Modelo:</span>
                                    <strong>${vehicle.model}</strong>
                                </div>
                            </div>
                        </div>
                    `;
                });
                vehiclesList.innerHTML = vehiclesHtml;
            }
        })
        .catch(error => {
            console.error('Error loading vehicles:', error);
            vehiclesList.innerHTML = `
                <div style="text-align: center; padding: 40px; color: var(--danger);">
                    <div style="font-size: 3em; margin-bottom: 15px;">❌</div>
                    <p>Error al cargar los vehículos.</p>
                    <p style="font-size: 0.9em; opacity: 0.7;">Por favor, intenta nuevamente.</p>
                    <button class="btn secondary" onclick="loadGlobalCustomerVehicles(${customerId})" style="margin-top: 10px;">
                        🔄 Reintentar
                    </button>
                </div>
            `;
        });
}

function deleteGlobalVehicle(vehicleId, plate) {
    if (confirm(`¿Eliminar el vehículo con placa "${plate}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'index.php?page=clientes';
        form.style.display = 'none';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'eliminar_vehiculo';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'vehicle_id';
        idInput.value = vehicleId;
        
        form.appendChild(actionInput);
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    }
}

// Cerrar modales globales con click fuera
window.addEventListener('click', function(event) {
    if (event.target.classList.contains('global-customer-modal')) {
        event.target.style.display = 'none';
    }
});

// Formatear placas en mayúsculas en modales globales
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(() => {
        const plateInputs = document.querySelectorAll('#globalVehiclesModal input[name="plate"]');
        plateInputs.forEach(input => {
            input.addEventListener('input', function() {
                this.value = this.value.toUpperCase();
            });
        });
    }, 100);
});

// Función para el menú hamburguesa
function toggleMobileMenu() {
    const navMenu = document.getElementById('navMenu');
    const navToggle = document.querySelector('.nav-toggle');
    
    navMenu.classList.toggle('active');
    navToggle.classList.toggle('active');
}

// Cerrar menú móvil al hacer clic en un enlace
document.addEventListener('DOMContentLoaded', function() {
    const navLinks = document.querySelectorAll('.nav-menu a');
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            const navMenu = document.getElementById('navMenu');
            const navToggle = document.querySelector('.nav-toggle');
            navMenu.classList.remove('active');
            navToggle.classList.remove('active');
        });
    });
});
</script>

</body>
</html>
