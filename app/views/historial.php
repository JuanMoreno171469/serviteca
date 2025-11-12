<?php
require_once __DIR__ . '/../../lib/Auth.php';
require_once __DIR__ . '/../../lib/Database.php';

$pdo = Database::getConnection();
$currentUser = Auth::getUser();
$userId = $currentUser['id'];

// Obtener el customer_id del usuario actual
// Buscar por nombre en la tabla customers (el nombre del usuario debe coincidir con el nombre del cliente)
$customer = null;
$customerId = null;

// Buscar cliente por nombre exacto
$stmt = $pdo->prepare("SELECT id FROM customers WHERE name = ? LIMIT 1");
$stmt->execute([$currentUser['name']]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if ($customer) {
    $customerId = $customer['id'];
}

// Obtener todas las citas del cliente
$appointments = [];
if ($customerId) {
    $stmt = $pdo->prepare("
        SELECT a.*, 
               c.name as customer_name,
               v.plate, v.brand, v.model, v.year,
               st.name as service_name
        FROM appointments a
        JOIN customers c ON c.id = a.customer_id
        JOIN vehicles v ON v.id = a.vehicle_id
        JOIN service_types st ON st.id = a.service_type_id
        WHERE a.customer_id = ?
        ORDER BY a.date DESC, a.time DESC
    ");
    $stmt->execute([$customerId]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Obtener servicios realizados (historial)
$services = [];
if ($customerId) {
    $stmt = $pdo->prepare("
        SELECT s.*,
               v.plate, v.brand, v.model,
               st.name as service_name
        FROM services s
        JOIN vehicles v ON v.id = s.vehicle_id
        JOIN service_types st ON st.id = s.service_type_id
        WHERE v.customer_id = ?
        ORDER BY s.date DESC
    ");
    $stmt->execute([$customerId]);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

/* Card principal */
.card {
    background: rgba(255, 255, 255, 0.95) !important;
    border: 2px solid #DC143C !important;
    color: #000000 !important;
    backdrop-filter: blur(5px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.alert.warning {
    background: #DC143C;
    color: #FFFFFF;
    border: 2px solid #000000;
    padding: 15px 20px;
    border-radius: 10px;
    margin: 15px 0;
    font-weight: 600;
}

/* Botones */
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
</style>

<div class="card">
    <h2 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px; color: #000000;">
        📋 Mi Historial de Citas y Servicios
    </h2>
    <p style="color: #000000; opacity: 0.7; margin-bottom: 20px;">
        Aquí puedes ver todas tus citas programadas y el historial de servicios realizados.
    </p>
    
    <?php if (!$customerId): ?>
        <div class="alert warning" style="margin-bottom: 20px;">
            ⚠️ No se encontró información de cliente asociada a tu cuenta. Por favor, contacta al administrador.
        </div>
    <?php endif; ?>
</div>

<!-- Citas Programadas -->
<div class="card" style="margin-top: 20px;">
    <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px; color: #000000;">
        📅 Citas Programadas (<?= count($appointments) ?>)
    </h3>
    
    <?php if (empty($appointments)): ?>
        <div style="text-align: center; padding: 40px; color: #000000; opacity: 0.7;">
            <div style="font-size: 48px; margin-bottom: 10px;">📭</div>
            <p>No tienes citas programadas</p>
            <a href="?page=citas" class="btn" style="margin-top: 15px; display: inline-block;">Agendar Nueva Cita</a>
        </div>
    <?php else: ?>
        <div style="display: grid; gap: 15px;">
            <?php foreach ($appointments as $apt): ?>
                <div style="background: #FFFFFF; padding: 20px; border-radius: 12px; border-left: 4px solid #DC143C; border: 2px solid #DC143C;">
                    <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 15px;">
                        <div style="flex: 1; min-width: 200px;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                <span style="font-size: 24px;">
                                    <?php
                                    $statusIcons = [
                                        'pendiente' => '⏰',
                                        'en curso' => '🔧',
                                        'finalizada' => '✅'
                                    ];
                                    echo $statusIcons[$apt['status']] ?? '📅';
                                    ?>
                                </span>
                                <div>
                                    <h4 style="margin: 0; color: #000000;"><?= htmlspecialchars($apt['service_name']) ?></h4>
                                    <p style="margin: 4px 0 0 0; color: #000000; opacity: 0.7; font-size: 14px;">
                                        <?= date('d/m/Y', strtotime($apt['date'])) ?> a las <?= date('H:i', strtotime($apt['time'])) ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div style="margin-top: 12px; padding-top: 12px; border-top: 2px solid #DC143C;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                    <span style="font-size: 16px;">🚗</span>
                                    <span style="color: #000000;">
                                        <strong><?= htmlspecialchars($apt['plate']) ?></strong> - 
                                        <?= htmlspecialchars($apt['brand']) ?> <?= htmlspecialchars($apt['model']) ?>
                                        <?php if ($apt['year']): ?>
                                            (<?= $apt['year'] ?>)
                                        <?php endif; ?>
                                    </span>
                                </div>
                                
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="font-size: 14px;">📊</span>
                                    <span class="status-badge status-<?= $apt['status'] ?>" style="
                                        display: inline-block;
                                        padding: 4px 12px;
                                        border-radius: 12px;
                                        font-size: 11px;
                                        font-weight: 600;
                                        text-transform: uppercase;
                                    ">
                                        <?= htmlspecialchars($apt['status']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Historial de Servicios -->
<div class="card" style="margin-top: 20px;">
    <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px; color: #000000;">
        🔧 Historial de Servicios Realizados (<?= count($services) ?>)
    </h3>
    
    <?php if (empty($services)): ?>
        <div style="text-align: center; padding: 40px; color: #000000; opacity: 0.7;">
            <div style="font-size: 48px; margin-bottom: 10px;">🔧</div>
            <p>No hay servicios registrados en tu historial</p>
        </div>
    <?php else: ?>
        <div style="display: grid; gap: 15px;">
            <?php foreach ($services as $service): ?>
                <div style="background: #FFFFFF; padding: 20px; border-radius: 12px; border-left: 4px solid #DC143C; border: 2px solid #DC143C;">
                    <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 15px;">
                        <div style="flex: 1; min-width: 200px;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                <span style="font-size: 24px;">✅</span>
                                <div>
                                    <h4 style="margin: 0; color: #000000;"><?= htmlspecialchars($service['service_name']) ?></h4>
                                    <p style="margin: 4px 0 0 0; color: #000000; opacity: 0.7; font-size: 14px;">
                                        Realizado el <?= date('d/m/Y', strtotime($service['date'])) ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div style="margin-top: 12px; padding-top: 12px; border-top: 2px solid #DC143C;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                    <span style="font-size: 16px;">🚗</span>
                                    <span style="color: #000000;">
                                        <strong><?= htmlspecialchars($service['plate']) ?></strong> - 
                                        <?= htmlspecialchars($service['brand']) ?> <?= htmlspecialchars($service['model']) ?>
                                    </span>
                                </div>
                                
                                <?php if ($service['technician']): ?>
                                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                        <span style="font-size: 14px;">👤</span>
                                        <span style="color: #000000; opacity: 0.7; font-size: 14px;">
                                            Técnico: <?= htmlspecialchars($service['technician']) ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($service['cost'] > 0): ?>
                                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                        <span style="font-size: 14px;">💰</span>
                                        <span style="color: #DC143C; font-weight: 600;">
                                            $<?= number_format($service['cost'], 0, ',', '.') ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($service['notes']): ?>
                                    <div style="margin-top: 8px; padding: 10px; background: #FFFFFF; border: 1px solid #DC143C; border-radius: 6px;">
                                        <p style="margin: 0; color: #000000; opacity: 0.7; font-size: 13px;">
                                            <strong>Notas:</strong> <?= htmlspecialchars($service['notes']) ?>
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-pendiente {
    background: #FFFFFF;
    color: #DC143C;
    border: 2px solid #DC143C;
}

.status-en_curso {
    background: #FFFFFF;
    color: #DC143C;
    border: 2px solid #DC143C;
}

.status-finalizada {
    background: #FFFFFF;
    color: #000000;
    border: 2px solid #DC143C;
}
</style>

