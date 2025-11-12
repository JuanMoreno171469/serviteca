<?php
require_once __DIR__ . '/../lib/WhatsAppService.php';

header('Content-Type: application/json');

$config = require __DIR__ . '/../config/config.php';
$whatsappConfig = $config['whatsapp'];

// Verificar si WhatsApp está habilitado
if (!$whatsappConfig['enabled']) {
    http_response_code(403);
    echo json_encode(['error' => 'WhatsApp integration is disabled']);
    exit;
}

$provider = $whatsappConfig['provider'] ?? 'twilio';

// Manejar verificación de webhook (WhatsApp Cloud API)
if ($provider === 'cloud_api' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $verifyToken = $whatsappConfig['cloud_api']['verify_token'] ?? '';
    $mode = $_GET['hub_mode'] ?? '';
    $token = $_GET['hub_verify_token'] ?? '';
    $challenge = $_GET['hub_challenge'] ?? '';
    
    if ($mode === 'subscribe' && $token === $verifyToken) {
        echo $challenge;
        exit;
    } else {
        http_response_code(403);
        echo json_encode(['error' => 'Verification failed']);
        exit;
    }
}

// Procesar mensajes recibidos
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $whatsappService = new WhatsAppService();
    $from = null;
    $message = null;
    
    // Procesar según el proveedor
    if ($provider === 'twilio') {
        // Twilio envía datos como POST form-data (application/x-www-form-urlencoded)
        $from = $_POST['From'] ?? null;
        $message = $_POST['Body'] ?? null;
        
        // Log para debugging
        error_log("Twilio Webhook - From: " . ($from ?? 'null') . ", Body: " . ($message ?? 'null'));
        
        if (!$from || !$message) {
            // Twilio espera TwiML incluso en caso de error
            header('Content-Type: text/xml');
            echo '<?xml version="1.0" encoding="UTF-8"?>';
            echo '<Response><Message>Error: Missing From or Body</Message></Response>';
            exit;
        }
        
        // Procesar mensaje
        try {
            $response = $whatsappService->processMessage($from, $message);
            
            // Twilio espera TwiML
            header('Content-Type: text/xml');
            echo '<?xml version="1.0" encoding="UTF-8"?>';
            echo '<Response/>';
            exit;
        } catch (Exception $e) {
            error_log("Error processing WhatsApp message: " . $e->getMessage());
            header('Content-Type: text/xml');
            echo '<?xml version="1.0" encoding="UTF-8"?>';
            echo '<Response><Message>Error procesando mensaje. Por favor, intenta nuevamente.</Message></Response>';
            exit;
        }
        
    } elseif ($provider === 'cloud_api') {
        // WhatsApp Cloud API envía JSON
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (!$data) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON']);
            exit;
        }
        
        // WhatsApp Cloud API estructura diferente
        $entry = $data['entry'][0] ?? null;
        if (!$entry) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid webhook structure']);
            exit;
        }
        
        $changes = $entry['changes'] ?? [];
        foreach ($changes as $change) {
            $value = $change['value'] ?? [];
            $messages = $value['messages'] ?? [];
            
            foreach ($messages as $msg) {
                $from = $msg['from'] ?? null;
                $messageText = $msg['text']['body'] ?? null;
                
                if ($from && $messageText) {
                    // Procesar mensaje
                    $whatsappService->processMessage($from, $messageText);
                }
            }
        }
        
        echo json_encode(['status' => 'success']);
        exit;
    }
    
    http_response_code(400);
    echo json_encode(['error' => 'Unknown provider']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);

