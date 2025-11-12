<?php
require_once __DIR__ . '/../../lib/Auth.php';
require_once __DIR__ . '/../../lib/Database.php';

$pdo = Database::getConnection();
$currentUser = Auth::getUser();
$userName = $currentUser['name'] ?? '';

// Obtener el customer_id del usuario actual
$customerId = null;
$stmt = $pdo->prepare("SELECT id FROM customers WHERE name = ? LIMIT 1");
$stmt->execute([$userName]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);
if ($customer) {
    $customerId = $customer['id'];
}

// Procesar acciones de vehículos
if ($_POST['action'] ?? '') {
    switch ($_POST['action']) {
        case 'agregar_vehiculo':
            // Verificar que el customer_id pertenece al usuario actual
            if ($customerId && (int)$_POST['customer_id'] === $customerId) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO vehicles (customer_id, plate, brand, model, year) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$customerId, $_POST['plate'], $_POST['brand'], $_POST['model'], $_POST['year']]);
                    echo '<div class="alert success pulse">🚗 Vehículo agregado exitosamente</div>';
                } catch (Exception $e) {
                    echo '<div class="alert danger pulse">❌ Error al agregar vehículo: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
            } else {
                echo '<div class="alert danger pulse">❌ No tienes permisos para realizar esta acción</div>';
            }
            break;
            
        case 'editar_vehiculo':
            // Verificar que el vehículo pertenece al cliente actual
            $vehicleId = (int)$_POST['vehicle_id'];
            $stmt = $pdo->prepare("SELECT customer_id FROM vehicles WHERE id = ?");
            $stmt->execute([$vehicleId]);
            $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($vehicle && $vehicle['customer_id'] == $customerId) {
                try {
                    $stmt = $pdo->prepare("UPDATE vehicles SET plate=?, brand=?, model=?, year=? WHERE id=?");
                    $stmt->execute([$_POST['plate'], $_POST['brand'], $_POST['model'], $_POST['year'], $vehicleId]);
                    echo '<div class="alert success pulse">✏️ Vehículo actualizado exitosamente</div>';
                } catch (Exception $e) {
                    echo '<div class="alert danger pulse">❌ Error al actualizar vehículo: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
            } else {
                echo '<div class="alert danger pulse">❌ No tienes permisos para modificar este vehículo</div>';
            }
            break;
            
        case 'eliminar_vehiculo':
            // Verificar que el vehículo pertenece al cliente actual
            $vehicleId = (int)$_POST['vehicle_id'];
            $stmt = $pdo->prepare("SELECT customer_id FROM vehicles WHERE id = ?");
            $stmt->execute([$vehicleId]);
            $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($vehicle && $vehicle['customer_id'] == $customerId) {
                try {
                    $stmt = $pdo->prepare("DELETE FROM vehicles WHERE id=?");
                    $stmt->execute([$vehicleId]);
                    echo '<div class="alert success pulse">🗑️ Vehículo eliminado exitosamente</div>';
                } catch (Exception $e) {
                    echo '<div class="alert danger pulse">❌ Error al eliminar vehículo: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
            } else {
                echo '<div class="alert danger pulse">❌ No tienes permisos para eliminar este vehículo</div>';
            }
            break;
    }
}

// Obtener vehículos del cliente
$vehicles = [];
if ($customerId) {
    $stmt = $pdo->prepare("SELECT * FROM vehicles WHERE customer_id = ? ORDER BY plate");
    $stmt->execute([$customerId]);
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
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

.btn {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #000000 !important;
}

.btn:hover {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border: 2px solid #DC143C !important;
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

.btn.danger {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #000000 !important;
}

.btn.danger:hover {
    background: #000000 !important;
    color: #FFFFFF !important;
}

.btn.success {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #000000 !important;
}

.vehicle-card {
    background: #FFFFFF;
    border: 2px solid #DC143C;
    border-radius: 12px;
    padding: 20px;
    transition: all 0.3s ease;
}

.vehicle-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(220, 20, 60, 0.3);
    border-color: #000000;
}

.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}

.modal.show {
    display: flex;
}

.modal .content {
    background: #FFFFFF;
    border: 2px solid #DC143C;
    border-radius: 20px;
    padding: 30px;
    max-width: 600px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
}

.modal-close-btn {
    position: absolute;
    top: 15px;
    right: 15px;
    background: #DC143C;
    color: #FFFFFF;
    border: 2px solid #000000;
    border-radius: 50%;
    width: 35px;
    height: 35px;
    cursor: pointer;
    font-size: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.modal-close-btn:hover {
    background: #000000;
    color: #FFFFFF;
    transform: rotate(90deg);
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #000000;
    font-weight: 600;
    font-size: 14px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 2px solid #DC143C;
    border-radius: 8px;
    font-size: 14px;
    color: #000000;
    background: #FFFFFF;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #000000;
    box-shadow: 0 0 0 3px rgba(220, 20, 60, 0.1);
}

.pulse {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.8; }
}
</style>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1 style="margin: 0; color: #000000; font-size: 28px; font-weight: 700; display: flex; align-items: center; gap: 12px;">
            🚗 Mis Vehículos
        </h1>
        <button class="btn success" onclick="openModal('newVehicleModal')" style="padding: 12px 24px;">
            ➕ Agregar Vehículo
        </button>
    </div>

    <?php if (empty($vehicles)): ?>
        <div style="text-align: center; padding: 60px 20px; color: #000000;">
            <div style="font-size: 64px; margin-bottom: 20px;">🚗</div>
            <h3 style="margin: 0 0 10px 0; font-size: 24px; font-weight: 700;">No tienes vehículos registrados</h3>
            <p style="margin: 0 0 30px 0; font-size: 16px; opacity: 0.7;">Agrega tu primer vehículo para poder crear citas</p>
            <button class="btn success" onclick="openModal('newVehicleModal')" style="padding: 15px 30px; font-size: 16px;">
                ➕ Agregar Mi Primer Vehículo
            </button>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
            <?php foreach ($vehicles as $vehicle): ?>
                <div class="vehicle-card">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                        <div style="flex: 1;">
                            <div style="font-size: 32px; margin-bottom: 10px;">🚗</div>
                            <h3 style="margin: 0 0 5px 0; color: #DC143C; font-size: 20px; font-weight: 700;">
                                <?= htmlspecialchars($vehicle['plate']) ?>
                            </h3>
                            <p style="margin: 0; color: #000000; font-size: 16px; font-weight: 600;">
                                <?= htmlspecialchars($vehicle['brand'] ?? '') ?> <?= htmlspecialchars($vehicle['model'] ?? '') ?>
                            </p>
                            <?php if ($vehicle['year']): ?>
                                <p style="margin: 5px 0 0 0; color: #000000; opacity: 0.7; font-size: 14px;">
                                    Año: <?= htmlspecialchars($vehicle['year']) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px; margin-top: 15px;">
                        <button class="btn secondary" onclick="editVehicle(<?= $vehicle['id'] ?>, '<?= htmlspecialchars($vehicle['plate'], ENT_QUOTES) ?>', '<?= htmlspecialchars($vehicle['brand'] ?? '', ENT_QUOTES) ?>', '<?= htmlspecialchars($vehicle['model'] ?? '', ENT_QUOTES) ?>', <?= $vehicle['year'] ? $vehicle['year'] : 'null' ?>)" style="flex: 1; padding: 10px;">
                            ✏️ Editar
                        </button>
                        <button class="btn danger" onclick="deleteVehicle(<?= $vehicle['id'] ?>, '<?= htmlspecialchars($vehicle['plate'], ENT_QUOTES) ?>')" style="flex: 1; padding: 10px;">
                            🗑️ Eliminar
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal para agregar vehículo -->
<div id="newVehicleModal" class="modal">
    <div class="content">
        <button type="button" onclick="closeModal('newVehicleModal')" class="modal-close-btn" title="Cerrar">✕</button>
        <h2 style="margin: 0 0 20px 0; color: #000000; font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 10px;">
            ➕ Agregar Nuevo Vehículo
        </h2>
        <form method="POST" style="display: grid; gap: 20px;">
            <input type="hidden" name="action" value="agregar_vehiculo">
            <input type="hidden" name="customer_id" value="<?= $customerId ?>">
            
            <div class="form-group">
                <label>🔖 Placa *</label>
                <input type="text" name="plate" required placeholder="ABC-123" style="text-transform: uppercase;">
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>🏭 Marca *</label>
                    <input type="text" name="brand" required placeholder="Toyota, Honda, etc.">
                </div>
                
                <div class="form-group">
                    <label>🚗 Modelo *</label>
                    <input type="text" name="model" required placeholder="Corolla, Civic, etc.">
                </div>
            </div>
            
            <div class="form-group">
                <label>📅 Año</label>
                <input type="number" name="year" min="1990" max="2030" placeholder="2020">
            </div>
            
            <div style="display: flex; gap: 15px; margin-top: 10px;">
                <button type="button" class="btn secondary" onclick="closeModal('newVehicleModal')" style="flex: 1;">
                    Cancelar
                </button>
                <button type="submit" class="btn success" style="flex: 1;">
                    ✅ Registrar Vehículo
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para editar vehículo -->
<div id="editVehicleModal" class="modal">
    <div class="content">
        <button type="button" onclick="closeModal('editVehicleModal')" class="modal-close-btn" title="Cerrar">✕</button>
        <h2 style="margin: 0 0 20px 0; color: #000000; font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 10px;">
            ✏️ Editar Vehículo
        </h2>
        <form method="POST" style="display: grid; gap: 20px;">
            <input type="hidden" name="action" value="editar_vehiculo">
            <input type="hidden" name="vehicle_id" id="editVehicleId">
            
            <div class="form-group">
                <label>🔖 Placa *</label>
                <input type="text" name="plate" id="editPlate" required placeholder="ABC-123" style="text-transform: uppercase;">
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>🏭 Marca *</label>
                    <input type="text" name="brand" id="editBrand" required placeholder="Toyota, Honda, etc.">
                </div>
                
                <div class="form-group">
                    <label>🚗 Modelo *</label>
                    <input type="text" name="model" id="editModel" required placeholder="Corolla, Civic, etc.">
                </div>
            </div>
            
            <div class="form-group">
                <label>📅 Año</label>
                <input type="number" name="year" id="editYear" min="1990" max="2030" placeholder="2020">
            </div>
            
            <div style="display: flex; gap: 15px; margin-top: 10px;">
                <button type="button" class="btn secondary" onclick="closeModal('editVehicleModal')" style="flex: 1;">
                    Cancelar
                </button>
                <button type="submit" class="btn success" style="flex: 1;">
                    ✅ Actualizar Vehículo
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) {
    document.getElementById(id).classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeModal(id) {
    document.getElementById(id).classList.remove('show');
    document.body.style.overflow = '';
}

function editVehicle(id, plate, brand, model, year) {
    document.getElementById('editVehicleId').value = id;
    document.getElementById('editPlate').value = plate;
    document.getElementById('editBrand').value = brand || '';
    document.getElementById('editModel').value = model || '';
    document.getElementById('editYear').value = year || '';
    openModal('editVehicleModal');
}

function deleteVehicle(id, plate) {
    if (confirm(`🗑️ ¿Estás seguro de que deseas eliminar el vehículo con placa "${plate}"?\n\nEsta acción no se puede deshacer.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="eliminar_vehiculo">
            <input type="hidden" name="vehicle_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Cerrar modal al hacer clic fuera
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        closeModal(e.target.id);
    }
});
</script>

