<?php
// Limpiar cualquier output previo para respuestas AJAX
if (isset($_GET['type']) && in_array($_GET['type'], ['get_appointment', 'get_vehicles'])) {
    // Limpiar cualquier output previo
    while (ob_get_level()) {
        ob_end_clean();
    }
}

// Asegurar que tenemos conexión a la base de datos
if (!isset($pdo)) {
    require_once __DIR__ . '/../../lib/Database.php';
    $pdo = Database::getConnection();
}

$id = (int)($_GET['id'] ?? 0);
$type = $_GET['type'] ?? '';

// Manejar solicitudes AJAX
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

if ($type === 'get_vehicles') {
    // Asegurar que no hay output previo antes de enviar JSON
    while (ob_get_level()) {
        ob_end_clean();
    }
    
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

// Acciones tradicionales
if ($id && $type==='estado') {
    $to = $_GET['to'] ?? 'pendiente';
    $stmt = $pdo->prepare("UPDATE appointments SET status = :to WHERE id = :id");
    $stmt->execute([':to'=>$to, ':id'=>$id]);
    echo '<div class="card pulse">
        <div style="text-align: center; padding: 20px;">
            <div style="font-size: 48px; margin-bottom: 15px;">✅</div>
            <h3 style="color: var(--success); margin-bottom: 10px;">Estado Actualizado</h3>
            <p>La cita ha sido marcada como <strong style="color: var(--primary);">'.htmlspecialchars($to).'</strong></p>
            <div style="margin-top: 20px;">
                <a href="?page=citas" class="btn">🔙 Volver a Citas</a>
            </div>
        </div>
    </div>';
} elseif ($id && $type==='reminder') {
    $pdo->prepare("UPDATE appointments SET reminder_sent=1 WHERE id=:id")->execute([':id'=>$id]);
    echo '<div class="card pulse">
        <div style="text-align: center; padding: 20px;">
            <div style="font-size: 48px; margin-bottom: 15px;">📧</div>
            <h3 style="color: var(--success); margin-bottom: 10px;">Recordatorio Enviado</h3>
            <p>Se ha enviado un recordatorio por email al cliente (simulado)</p>
            <div style="margin-top: 20px;">
                <a href="?page=citas" class="btn">🔙 Volver a Citas</a>
            </div>
        </div>
    </div>';
} else {
    echo '<div class="card">
        <div style="text-align: center; padding: 20px;">
            <div style="font-size: 48px; margin-bottom: 15px;">❌</div>
            <h3 style="color: var(--danger); margin-bottom: 10px;">Acción No Válida</h3>
            <p>La acción solicitada no es válida o faltan parametros</p>
            <div style="margin-top: 20px;">
                <a href="?page=citas" class="btn">🔙 Volver a Citas</a>
            </div>
        </div>
    </div>';
}
