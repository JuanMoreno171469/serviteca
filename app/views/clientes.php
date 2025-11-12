<?php
// Procesar acciones de clientes y vehículos
if ($_POST['action'] ?? '') {
    switch ($_POST['action']) {
        case 'registrar_cliente':
            try {
                $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone) VALUES (?, ?, ?)");
                $stmt->execute([$_POST['name'], $_POST['email'], $_POST['phone']]);
                $newCustomerId = $pdo->lastInsertId();
                echo '<div class="alert success pulse">✅ Cliente registrado exitosamente (ID: #'.$newCustomerId.')</div>';
            } catch (Exception $e) {
                echo '<div class="alert danger pulse">❌ Error al registrar cliente: ' . $e->getMessage() . '</div>';
            }
            break;
            
        case 'agregar_vehiculo':
            try {
                $customerId = (int)$_POST['customer_id'];
                $stmt = $pdo->prepare("INSERT INTO vehicles (customer_id, plate, brand, model, year) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$customerId, $_POST['plate'], $_POST['brand'], $_POST['model'], $_POST['year']]);
                
                // Si viene desde el módulo de citas (cliente sin vehículos), redirigir a citas
                if (isset($_POST['from_citas']) && $_POST['from_citas'] == '1') {
                    header('Location: index.php?page=citas&vehicle_created=1');
                    exit;
                }
                
                echo '<div class="alert success pulse">🚗 Vehículo agregado exitosamente</div>';
            } catch (Exception $e) {
                echo '<div class="alert danger pulse">❌ Error al agregar vehículo: ' . $e->getMessage() . '</div>';
            }
            break;
            
        case 'editar_cliente':
            try {
                $customerId = (int)$_POST['customer_id'];
                $stmt = $pdo->prepare("UPDATE customers SET name=?, email=?, phone=? WHERE id=?");
                $stmt->execute([$_POST['name'], $_POST['email'], $_POST['phone'], $customerId]);
                echo '<div class="alert success pulse">✏️ Cliente actualizado exitosamente</div>';
            } catch (Exception $e) {
                echo '<div class="alert danger pulse">❌ Error al actualizar cliente: ' . $e->getMessage() . '</div>';
            }
            break;
            
        case 'eliminar_vehiculo':
            try {
                $vehicleId = (int)$_POST['vehicle_id'];
                $stmt = $pdo->prepare("DELETE FROM vehicles WHERE id=?");
                $stmt->execute([$vehicleId]);
                echo '<div class="alert success pulse">🗑️ Vehículo eliminado exitosamente</div>';
            } catch (Exception $e) {
                echo '<div class="alert danger pulse">❌ Error al eliminar vehículo: ' . $e->getMessage() . '</div>';
            }
            break;
    }
}

$stmt = $pdo->query("SELECT c.*, COUNT(v.id) as vehicle_count FROM customers c LEFT JOIN vehicles v ON v.customer_id = c.id GROUP BY c.id ORDER BY c.name");
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalCustomers = count($customers);
?>

<style>
/* Background image */
body {
    background-image: url('../assets/img/background.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    background-attachment: fixed;
    min-height: 100vh;
}

/* Paleta de colores del landing: negro, blanco, rojo */
.card {
    background: rgba(255, 255, 255, 0.95) !important;
    border: 2px solid #DC143C !important;
    color: #000000 !important;
    backdrop-filter: blur(5px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.alert.success {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #000000 !important;
}

.alert.danger {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #000000 !important;
}

.stat-card {
    background: #FFFFFF !important;
    border: 2px solid #DC143C !important;
    color: #000000 !important;
}

.btn {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #DC143C !important;
}

.btn:hover {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border-color: #DC143C !important;
}

.btn.secondary {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border: 2px solid #DC143C !important;
}

.btn.secondary:hover {
    background: #DC143C !important;
    color: #FFFFFF !important;
}

.btn.success {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #DC143C !important;
}

.btn.success:hover {
    background: #FFFFFF !important;
    color: #DC143C !important;
}

.table {
    border: 2px solid #DC143C !important;
}

.table th {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 1px solid #000000 !important;
}

.table td {
    border: 1px solid #DC143C !important;
    color: #FFFFFF !important;
    background: rgba(220, 20, 60, 0.8) !important;
}

.table tbody tr:hover td {
    background: rgba(220, 20, 60, 1) !important;
}

.badge.pending {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border: 2px solid #DC143C !important;
}

.form-group label {
    color: #000000 !important;
}

.form-group input,
.form-group select {
    background: #FFFFFF !important;
    color: #000000 !important;
    border: 2px solid #DC143C !important;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #DC143C !important;
    box-shadow: 0 0 0 3px rgba(220, 20, 60, 0.2) !important;
}

.vehicle-card {
    background: #FFFFFF !important;
    border: 2px solid #DC143C !important;
    color: #000000 !important;
}

.vehicle-card:hover {
    border-color: #000000 !important;
    box-shadow: 0 5px 15px rgba(220, 20, 60, 0.3);
}

.modal .content {
    background: rgba(255, 255, 255, 0.98) !important;
    border: 3px solid #DC143C !important;
    color: #000000 !important;
}
</style>

<div class="card mechanic-bg gear-animation">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h2 style="display: flex; align-items: center; gap: 10px; margin: 0; color: #000000;">
            👥 Base de Clientes
            <span class="badge pending" style="font-size: 12px;"><?= $totalCustomers ?> Total</span>
        </h2>
        <div>
            <button class="btn pulse" onclick="openModal('newCustomerModal')">
                ➕ Nuevo Cliente
            </button>
            <button class="btn secondary" onclick="exportCustomers()">
                📊 Exportar
            </button>
        </div>
    </div>
    
    <!-- Estadísticas rápidas -->
    <div class="stats-grid" style="margin-bottom: 25px;">
        <div class="stat-card interactive-panel">
            <div style="font-size: 24px; margin-bottom: 5px;">👥</div>
            <div style="font-size: 20px; font-weight: 700; color: #DC143C;"><?= $totalCustomers ?></div>
            <div style="font-size: 12px; color: #000000; opacity: 0.7;">Total Clientes</div>
        </div>
        <div class="stat-card interactive-panel">
            <div style="font-size: 24px; margin-bottom: 5px;">🚗</div>
            <div style="font-size: 20px; font-weight: 700; color: #DC143C;"><?= $pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn() ?></div>
            <div style="font-size: 12px; color: #000000; opacity: 0.7;">Vehículos Registrados</div>
        </div>
        <div class="stat-card interactive-panel">
            <div style="font-size: 24px; margin-bottom: 5px;">📅</div>
            <div style="font-size: 20px; font-weight: 700; color: #DC143C;"><?= $pdo->query("SELECT COUNT(*) FROM appointments WHERE date >= date('now')")->fetchColumn() ?></div>
            <div style="font-size: 12px; color: #000000; opacity: 0.7;">Citas Programadas</div>
        </div>
        <div class="stat-card interactive-panel">
            <div style="font-size: 24px; margin-bottom: 5px;">⭐</div>
            <div style="font-size: 20px; font-weight: 700; color: #DC143C;">VIP</div>
            <div style="font-size: 12px; color: #000000; opacity: 0.7;">Clientes Premium</div>
        </div>
    </div>
    
    <!-- Botón principal para registrar cliente -->
    <div style="text-align: center; margin: 20px 0;">
        <button class="btn success" onclick="openNewCustomerModal()" style="padding: 12px 25px; font-size: 16px; border-radius: 25px;">
            👤 Registrar Nuevo Cliente
        </button>
    </div>
    
    <!-- Filtros de búsqueda -->
    <div style="background: #FFFFFF; padding: 15px; border-radius: 15px; margin-bottom: 20px; border: 2px solid #DC143C;">
        <div style="display: grid; grid-template-columns: 1fr auto auto; gap: 15px; align-items: center;">
            <div class="form-group" style="margin: 0;">
                <input type="text" id="searchCustomers" placeholder="🔍 Buscar clientes..." 
                       onkeyup="filterCustomers()">
            </div>
            <select id="sortCustomers" onchange="sortCustomers()">
                <option value="name">📝 Por Nombre</option>
                <option value="vehicles">🚗 Por Vehículos</option>
                <option value="recent">📅 Más Recientes</option>
            </select>
            <div class="status-indicator online">
                <span>🟢 Sistema Activo</span>
            </div>
        </div>
    </div>
    
    <div style="background: #FFFFFF; border-radius: 15px; overflow: hidden; border: 2px solid #DC143C;">
        <table class="table" id="customersTable">
            <thead>
                <tr style="background: #DC143C; color: #FFFFFF;">
                    <th>👤 Cliente</th>
                    <th>📧 Contacto</th>
                    <th>📱 Teléfono</th>
                    <th>🚗 Vehículos</th>
                    <th>🔧 Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($customers)): ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 40px; color: #FFFFFF; opacity: 0.9;">
                        <div style="font-size: 48px; margin-bottom: 15px;">👥</div>
                        <div style="font-size: 18px; margin-bottom: 10px;">No hay clientes registrados</div>
                        <div style="font-size: 14px;">Comienza agregando tu primer cliente</div>
                        <div style="margin-top: 15px;">
                            <button class="btn" onclick="alert('🚧 Función en desarrollo')">
                                ➕ Agregar Cliente
                            </button>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($customers as $c): ?>
                <tr class="customer-row" style="transition: all 0.3s ease;" 
                    data-name="<?= strtolower($c['name']) ?>" 
                    data-vehicles="<?= $c['vehicle_count'] ?>"
                    onmouseover="this.style.backgroundColor='rgba(220, 20, 60, 0.1)'; this.style.transform='scale(1.01)'"
                    onmouseout="this.style.backgroundColor='transparent'; this.style.transform='scale(1)'">
                    
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: #DC143C; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-weight: 700; font-size: 16px; border: 2px solid #000000;">
                                <?= strtoupper(substr($c['name'], 0, 1)) ?>
                            </div>
                            <div>
                                <a href="?page=cliente&id=<?= $c['id'] ?>" style="color: #FFFFFF; font-weight: 600; text-decoration: none;">
                                    <?= htmlspecialchars($c['name']) ?>
                                </a>
                                <div style="font-size: 12px; color: #FFFFFF; opacity: 0.9;">Cliente #<?= $c['id'] ?></div>
                            </div>
                        </div>
                    </td>
                    
                    <td>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 16px;">📧</span>
                            <span><?= htmlspecialchars($c['email']) ?></span>
                        </div>
                    </td>
                    
                    <td>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 16px;">📱</span>
                            <span><?= htmlspecialchars($c['phone']) ?></span>
                        </div>
                    </td>
                    
                    <td>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span class="badge <?= $c['vehicle_count'] > 0 ? 'progress' : 'pending' ?>">
                                🚗 <?= $c['vehicle_count'] ?> vehículo<?= $c['vehicle_count'] != 1 ? 's' : '' ?>
                            </span>
                        </div>
                    </td>
                    
                    <td>
                        <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                            <a href="?page=cliente&id=<?= $c['id'] ?>" class="btn" style="padding: 5px 10px; font-size: 12px;" title="Ver Detalles">
                                👁️
                            </a>
                            <button class="btn secondary" style="padding: 5px 10px; font-size: 12px;" 
                                    onclick="editCustomer(<?= $c['id'] ?>, '<?= htmlspecialchars($c['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($c['email'], ENT_QUOTES) ?>', '<?= htmlspecialchars($c['phone'], ENT_QUOTES) ?>')" title="Editar Cliente">
                                ✏️
                            </button>
                            <button class="btn" style="padding: 5px 10px; font-size: 12px; background: #DC143C;" 
                                    onclick="manageVehicles(<?= $c['id'] ?>, '<?= htmlspecialchars($c['name'], ENT_QUOTES) ?>')" title="Gestionar Vehículos">
                                🚗
                            </button>
                            <button class="btn success" style="padding: 5px 10px; font-size: 12px;" 
                                    onclick="newAppointment(<?= $c['id'] ?>)" title="Nueva Cita">
                                📅
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Función para abrir modal
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'flex';
}

// Función para cerrar modal
function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Función para abrir modal de nuevo cliente
function openNewCustomerModal() {
    openModal('newCustomerModal');
}

// Función para crear nueva cita desde clientes
function newAppointment(customerId) {
    window.location.href = 'index.php?page=citas&customer_id=' + customerId;
}

// Función para editar cliente
function editCustomer(id, name, email, phone) {
    document.getElementById('editCustomerId').value = id;
    document.getElementById('editCustomerName').value = name;
    document.getElementById('editCustomerEmail').value = email;
    document.getElementById('editCustomerPhone').value = phone;
    openModal('editCustomerModal');
}

// Función para eliminar cliente con confirmación
function deleteCustomer(id, name) {
    if (confirm(`¿Estás seguro de eliminar al cliente "${name}"?\n\nEsta acción también eliminará todos sus vehículos asociados.`)) {
        // Crear formulario temporal para eliminar
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'eliminar_cliente';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'customer_id';
        idInput.value = id;
        
        form.appendChild(actionInput);
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    }
}

// Función para gestionar vehículos
function manageVehicles(customerId, customerName) {
    document.getElementById('vehiclesCustomerId').value = customerId;
    document.getElementById('vehiclesCustomerName').textContent = customerName;
    
    // Cargar vehículos del cliente
    loadCustomerVehicles(customerId);
    
    openModal('vehiclesModal');
}

// Función para cargar vehículos de un cliente
function loadCustomerVehicles(customerId) {
    const vehiclesList = document.getElementById('vehiclesList');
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
                                <h4 style="margin: 0; color: #DC143C; font-size: 16px;">🔖 ${vehicle.plate}</h4>
                                <button class="btn danger" style="padding: 4px 8px; font-size: 11px;" 
                                        onclick="deleteVehicle(${vehicle.id}, '${vehicle.plate}')" title="Eliminar Vehículo">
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
                <div style="text-align: center; padding: 40px; color: #DC143C;">
                    <div style="font-size: 3em; margin-bottom: 15px;">❌</div>
                    <p>Error al cargar los vehículos.</p>
                    <p style="font-size: 0.9em; opacity: 0.7;">Por favor, intenta nuevamente.</p>
                    <button class="btn secondary" onclick="loadCustomerVehicles(${customerId})" style="margin-top: 10px;">
                        🔄 Reintentar
                    </button>
                </div>
            `;
        });
}

// Función para eliminar vehículo
function deleteVehicle(vehicleId, plate) {
    if (confirm(`¿Eliminar el vehículo con placa "${plate}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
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

// Cerrar modal al hacer clic fuera de él
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

// Formatear placas en mayúsculas automáticamente
document.addEventListener('DOMContentLoaded', function() {
    const plateInputs = document.querySelectorAll('input[name="plate"]');
    plateInputs.forEach(input => {
        input.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    });
    
    // Auto-cerrar alertas después de 5 segundos
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });
    
    // Si hay un mensaje de éxito de vehículo agregado, recargar la lista de vehículos
    const successAlert = document.querySelector('.alert.success');
    if (successAlert && successAlert.textContent.includes('vehículo agregado')) {
        // Buscar si hay un modal de vehículos abierto
        const vehiclesModal = document.getElementById('vehiclesModal');
        if (vehiclesModal && vehiclesModal.style.display === 'flex') {
            const customerId = document.getElementById('vehiclesCustomerId').value;
            if (customerId) {
                setTimeout(() => {
                    loadCustomerVehicles(customerId);
                }, 1000);
            }
        }
    }
});
</script>

<style>
@keyframes slideInFromLeft {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.customer-row:hover {
    box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3) !important;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
}

/* ESTILOS PARA MODALES DE CLIENTES */
.customer-modal {
    z-index: 2000 !important;
}

.customer-modal .content {
    max-width: 600px;
}

.vehicle-card {
    background: #FFFFFF;
    border: 2px solid #DC143C;
    border-radius: 10px;
    padding: 15px;
    margin: 10px 0;
    transition: all 0.3s ease;
    color: #000000;
}

.vehicle-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(220, 20, 60, 0.3);
    border-color: #000000;
}

.vehicle-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 15px;
    margin: 15px 0;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}
</style>

<!-- Modal para registrar nuevo cliente -->
<div id="newCustomerModal" class="modal customer-modal">
    <div class="content" style="max-height: 90vh; overflow-y: auto;">
        <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
            👤 Registrar Nuevo Cliente
        </h3>
        <form method="POST" style="display: grid; gap: 20px;">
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
                <button type="button" class="btn secondary" onclick="closeModal('newCustomerModal')">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para editar cliente -->
<div id="editCustomerModal" class="modal customer-modal">
    <div class="content" style="max-height: 90vh; overflow-y: auto;">
        <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
            ✏️ Editar Cliente
        </h3>
        <form method="POST" style="display: grid; gap: 20px;">
            <input type="hidden" name="action" value="editar_cliente">
            <input type="hidden" name="customer_id" id="editCustomerId">
            
            <div class="form-grid">
                <div class="form-group">
                    <label>👤 Nombre Completo</label>
                    <input type="text" name="name" id="editCustomerName" required>
                </div>
                
                <div class="form-group">
                    <label>📧 Correo Electrónico</label>
                    <input type="email" name="email" id="editCustomerEmail" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>📱 Teléfono</label>
                <input type="tel" name="phone" id="editCustomerPhone" required>
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: center; margin-top: 20px;">
                <button type="submit" class="btn">🔧 Actualizar Cliente</button>
                <button type="button" class="btn secondary" onclick="closeModal('editCustomerModal')">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para gestionar vehículos -->
<div id="vehiclesModal" class="modal" style="z-index: 2000 !important;">
    <div class="content" style="max-width: 900px; max-height: 80vh; overflow-y: auto; padding: 20px;">
        <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px; font-size: 18px;">
            🚗 Gestionar Vehículos - <span id="vehiclesCustomerName"></span>
        </h3>
        
        <!-- Formulario para agregar vehículo -->
        <div style="background: rgba(220, 20, 60, 0.1); padding: 15px; border-radius: 10px; margin-bottom: 15px; border: 2px solid #DC143C;">
            <h4 style="margin: 0 0 10px 0; color: #DC143C; font-size: 16px;">➕ Agregar Nuevo Vehículo</h4>
            <form method="POST" style="display: grid; gap: 10px;">
                <input type="hidden" name="action" value="agregar_vehiculo">
                <input type="hidden" name="customer_id" id="vehiclesCustomerId">
                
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
            <h4 style="margin: 0 0 10px 0; color: #000000; font-size: 16px;">📋 Vehículos Registrados</h4>
            <div id="vehiclesList" class="vehicle-grid" style="max-height: 300px; overflow-y: auto;">
                <!-- Los vehículos se cargarán aquí dinámicamente -->
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 15px; border-top: 1px solid rgba(255, 255, 255, 0.1); padding-top: 10px;">
            <button class="btn secondary" onclick="closeModal('vehiclesModal')">Cerrar</button>
        </div>
    </div>
</div>

<script>
// Función para convertir tabla a tarjetas en móvil
function convertTableToMobile() {
    const table = document.getElementById('customersTable');
    const isMobile = window.innerWidth <= 768;
    
    if (isMobile && !table.classList.contains('mobile-converted')) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr:not(.empty-state)'));
        
        // Crear contenedor móvil
        const mobileContainer = document.createElement('div');
        mobileContainer.className = 'table-mobile';
        mobileContainer.id = 'mobileCustomersContainer';
        
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            if (cells.length >= 5) {
                const card = document.createElement('div');
                card.className = 'mobile-card';
                
                // Extraer datos de las celdas
                const nameCell = cells[0];
                const emailCell = cells[1];
                const phoneCell = cells[2];
                const vehiclesCell = cells[3];
                const actionsCell = cells[4];
                
                const name = nameCell.querySelector('a')?.textContent || nameCell.textContent.trim();
                const clientId = nameCell.querySelector('div:last-child')?.textContent || '';
                const email = emailCell.querySelector('span:not([style*="font-size: 16px"])')?.textContent.trim() || emailCell.textContent.trim();
                const phone = phoneCell.querySelector('span:not([style*="font-size: 16px"])')?.textContent.trim() || phoneCell.textContent.trim();
                const vehicles = vehiclesCell.textContent.trim();
                
                // Preservar atributos de datos
                card.setAttribute('data-name', row.getAttribute('data-name') || '');
                card.setAttribute('data-vehicles', row.getAttribute('data-vehicles') || '');
                
                card.innerHTML = `
                    <h4>${name}</h4>
                    <div class="detail">
                        <label>Cliente ID</label>
                        <value>${clientId}</value>
                    </div>
                    <div class="detail">
                        <label>📧 Email</label>
                        <value>${email}</value>
                    </div>
                    <div class="detail">
                        <label>📱 Teléfono</label>
                        <value>${phone}</value>
                    </div>
                    <div class="detail">
                        <label>🚗 Vehículos</label>
                        <value>${vehicles}</value>
                    </div>
                    <div class="detail">
                        <label>Acciones</label>
                        <value></value>
                    </div>
                `;
                
                // Copiar botones de acciones
                const actionsDiv = card.querySelector('.detail:last-child value');
                const originalActions = actionsCell.querySelector('div');
                if (originalActions) {
                    actionsDiv.innerHTML = originalActions.innerHTML;
                }
                
                mobileContainer.appendChild(card);
            }
        });
        
        // Reemplazar tabla con versión móvil
        table.parentNode.insertBefore(mobileContainer, table);
        table.style.display = 'none';
        table.classList.add('mobile-converted');
        
    } else if (!isMobile && table.classList.contains('mobile-converted')) {
        // Restaurar tabla original
        const mobileContainer = document.getElementById('mobileCustomersContainer');
        if (mobileContainer) {
            mobileContainer.remove();
        }
        table.style.display = 'table';
        table.classList.remove('mobile-converted');
    }
}

// Ejecutar al cargar la página y al redimensionar
document.addEventListener('DOMContentLoaded', convertTableToMobile);
window.addEventListener('resize', convertTableToMobile);

// Función para filtrar clientes
function filterCustomers() {
    const searchTerm = document.getElementById('searchCustomers').value.toLowerCase();
    const table = document.getElementById('customersTable');
    const mobileContainer = document.getElementById('mobileCustomersContainer');
    
    // Filtrar tabla tradicional
    if (table.style.display !== 'none') {
        const rows = table.querySelectorAll('tbody tr:not(.empty-state)');
        let visibleCount = 0;
        
        rows.forEach(row => {
            const customerData = row.dataset.name || '';
            const nameCell = row.querySelector('td:first-child');
            const emailCell = row.querySelector('td:nth-child(2)');
            const phoneCell = row.querySelector('td:nth-child(3)');
            
            let searchableText = '';
            if (nameCell) searchableText += nameCell.textContent.toLowerCase() + ' ';
            if (emailCell) searchableText += emailCell.textContent.toLowerCase() + ' ';
            if (phoneCell) searchableText += phoneCell.textContent.toLowerCase() + ' ';
            
            if (searchableText.includes(searchTerm) || customerData.includes(searchTerm)) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        
        // Mostrar mensaje si no hay resultados
        showNoResultsMessage(table, visibleCount === 0, searchTerm);
    }
    
    // Filtrar versión móvil
    if (mobileContainer) {
        const cards = mobileContainer.querySelectorAll('.mobile-card');
        let visibleCount = 0;
        
        cards.forEach(card => {
            const cardText = card.textContent.toLowerCase();
            
            if (cardText.includes(searchTerm)) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });
        
        // Mostrar mensaje si no hay resultados en móvil
        showNoResultsMessageMobile(mobileContainer, visibleCount === 0, searchTerm);
    }
}

// Función para ordenar clientes
function sortCustomers() {
    const sortBy = document.getElementById('sortCustomers').value;
    const table = document.getElementById('customersTable');
    const mobileContainer = document.getElementById('mobileCustomersContainer');
    
    // Ordenar tabla tradicional
    if (table.style.display !== 'none') {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr:not(.empty-state, .no-results)'));
        
        rows.sort((a, b) => {
            switch (sortBy) {
                case 'name':
                    const nameA = a.querySelector('td:first-child a')?.textContent || '';
                    const nameB = b.querySelector('td:first-child a')?.textContent || '';
                    return nameA.localeCompare(nameB);
                    
                case 'vehicles':
                    const vehiclesA = parseInt(a.dataset.vehicles) || 0;
                    const vehiclesB = parseInt(b.dataset.vehicles) || 0;
                    return vehiclesB - vehiclesA; // Descendente
                    
                case 'recent':
                    // Ordenar por ID (más recientes primero)
                    const idTextA = a.querySelector('td:first-child div:last-child')?.textContent || '';
                    const idTextB = b.querySelector('td:first-child div:last-child')?.textContent || '';
                    const idA = parseInt(idTextA.replace(/[^\d]/g, '')) || 0;
                    const idB = parseInt(idTextB.replace(/[^\d]/g, '')) || 0;
                    return idB - idA; // Descendente
                    
                default:
                    return 0;
            }
        });
        
        // Reordenar filas en la tabla
        rows.forEach(row => tbody.appendChild(row));
    }
    
    // Ordenar versión móvil
    if (mobileContainer) {
        const cards = Array.from(mobileContainer.querySelectorAll('.mobile-card:not(.no-results)'));
        
        cards.sort((a, b) => {
            switch (sortBy) {
                case 'name':
                    const nameA = a.querySelector('h4')?.textContent || '';
                    const nameB = b.querySelector('h4')?.textContent || '';
                    return nameA.localeCompare(nameB);
                    
                case 'vehicles':
                    const vehiclesA = parseInt(a.querySelector('.detail:nth-child(4) value')?.textContent.match(/\d+/)?.[0]) || 0;
                    const vehiclesB = parseInt(b.querySelector('.detail:nth-child(4) value')?.textContent.match(/\d+/)?.[0]) || 0;
                    return vehiclesB - vehiclesA;
                    
                case 'recent':
                    const idA = parseInt(a.querySelector('.detail:first-child value')?.textContent.replace(/[^\d]/g, '')) || 0;
                    const idB = parseInt(b.querySelector('.detail:first-child value')?.textContent.replace(/[^\d]/g, '')) || 0;
                    return idB - idA;
                    
                default:
                    return 0;
            }
        });
        
        // Reordenar tarjetas
        cards.forEach(card => mobileContainer.appendChild(card));
    }
}

// Función para mostrar mensaje de "sin resultados" en tabla
function showNoResultsMessage(table, show, searchTerm) {
    const tbody = table.querySelector('tbody');
    let noResultsRow = tbody.querySelector('.no-results');
    
    if (show && !noResultsRow) {
        noResultsRow = document.createElement('tr');
        noResultsRow.className = 'no-results';
        noResultsRow.innerHTML = `
            <td colspan="5" style="text-align: center; padding: 40px; color: #FFFFFF; opacity: 0.9;">
                <div style="font-size: 48px; margin-bottom: 15px;">🔍</div>
                <div style="font-size: 18px; margin-bottom: 10px;">No se encontraron resultados</div>
                <div style="font-size: 14px;">No hay clientes que coincidan con "${searchTerm}"</div>
                <div style="margin-top: 15px;">
                    <button class="btn secondary" onclick="document.getElementById('searchCustomers').value=''; filterCustomers();">
                        🔄 Limpiar búsqueda
                    </button>
                </div>
            </td>
        `;
        tbody.appendChild(noResultsRow);
    } else if (!show && noResultsRow) {
        noResultsRow.remove();
    }
}

// Función para mostrar mensaje de "sin resultados" en móvil
function showNoResultsMessageMobile(container, show, searchTerm) {
    let noResultsCard = container.querySelector('.no-results');
    
    if (show && !noResultsCard) {
        noResultsCard = document.createElement('div');
        noResultsCard.className = 'mobile-card no-results';
        noResultsCard.innerHTML = `
            <div style="text-align: center; padding: 20px; color: #000000; opacity: 0.7;">
                <div style="font-size: 48px; margin-bottom: 15px;">🔍</div>
                <div style="font-size: 18px; margin-bottom: 10px;">No se encontraron resultados</div>
                <div style="font-size: 14px; margin-bottom: 15px;">No hay clientes que coincidan con "${searchTerm}"</div>
                <button class="btn secondary" onclick="document.getElementById('searchCustomers').value=''; filterCustomers();">
                    🔄 Limpiar búsqueda
                </button>
            </div>
        `;
        container.appendChild(noResultsCard);
    } else if (!show && noResultsCard) {
        noResultsCard.remove();
    }
}
</script>
