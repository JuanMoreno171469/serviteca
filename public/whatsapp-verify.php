<?php
/**
 * Script de Verificación de Configuración WhatsApp
 * Este script verifica que todo esté configurado correctamente
 */

require_once __DIR__ . '/../lib/Database.php';
require_once __DIR__ . '/../lib/WhatsAppService.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación WhatsApp - Serviteca</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #25D366;
            border-bottom: 3px solid #25D366;
            padding-bottom: 10px;
        }
        .check {
            display: flex;
            align-items: center;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            background: #f9f9f9;
        }
        .check.success {
            background: #d4edda;
            border-left: 4px solid #28a745;
        }
        .check.error {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
        }
        .check.warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
        }
        .icon {
            font-size: 24px;
            margin-right: 15px;
        }
        .info {
            flex: 1;
        }
        .label {
            font-weight: bold;
            color: #333;
        }
        .value {
            color: #666;
            font-family: monospace;
            word-break: break-all;
        }
        .instructions {
            background: #e7f3ff;
            padding: 20px;
            border-radius: 5px;
            margin-top: 20px;
            border-left: 4px solid #2196F3;
        }
        .instructions h3 {
            margin-top: 0;
            color: #2196F3;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📱 Verificación de Configuración WhatsApp</h1>
        
        <?php
        $config = require __DIR__ . '/../config/config.php';
        $whatsappConfig = $config['whatsapp'];
        $twilioConfig = $whatsappConfig['twilio'] ?? [];
        
        $checks = [];
        
        // Check 1: WhatsApp habilitado
        $checks[] = [
            'status' => $whatsappConfig['enabled'] ? 'success' : 'warning',
            'icon' => $whatsappConfig['enabled'] ? '✅' : '⚠️',
            'label' => 'WhatsApp Habilitado',
            'value' => $whatsappConfig['enabled'] ? 'Sí' : 'No - Activa en config.php',
        ];
        
        // Check 2: Provider
        $checks[] = [
            'status' => 'info',
            'icon' => 'ℹ️',
            'label' => 'Proveedor',
            'value' => strtoupper($whatsappConfig['provider'] ?? 'no configurado'),
        ];
        
        // Check 3: Account SID
        $accountSid = $twilioConfig['account_sid'] ?? '';
        $checks[] = [
            'status' => !empty($accountSid) ? 'success' : 'error',
            'icon' => !empty($accountSid) ? '✅' : '❌',
            'label' => 'Twilio Account SID',
            'value' => !empty($accountSid) ? substr($accountSid, 0, 20) . '...' : 'No configurado',
        ];
        
        // Check 4: Auth Token
        $authToken = $twilioConfig['auth_token'] ?? '';
        $checks[] = [
            'status' => !empty($authToken) ? 'success' : 'error',
            'icon' => !empty($authToken) ? '✅' : '❌',
            'label' => 'Twilio Auth Token',
            'value' => !empty($authToken) ? 'Configurado (' . strlen($authToken) . ' caracteres)' : 'No configurado',
        ];
        
        // Check 5: From Number
        $fromNumber = $twilioConfig['from_number'] ?? '';
        $checks[] = [
            'status' => !empty($fromNumber) ? 'success' : 'error',
            'icon' => !empty($fromNumber) ? '✅' : '❌',
            'label' => 'Número de Twilio',
            'value' => $fromNumber ?: 'No configurado',
        ];
        
        // Check 6: Webhook URL
        $webhookUrl = $twilioConfig['webhook_url'] ?? '';
        $checks[] = [
            'status' => !empty($webhookUrl) ? 'success' : 'error',
            'icon' => !empty($webhookUrl) ? '✅' : '❌',
            'label' => 'Webhook URL',
            'value' => $webhookUrl ?: 'No configurado',
        ];
        
        // Check 7: Base de datos
        try {
            $pdo = Database::getConnection();
            $checks[] = [
                'status' => 'success',
                'icon' => '✅',
                'label' => 'Conexión a Base de Datos',
                'value' => 'Conectada correctamente',
            ];
            
            // Check tipos de servicio
            $stmt = $pdo->query("SELECT COUNT(*) FROM service_types");
            $serviceCount = $stmt->fetchColumn();
            $checks[] = [
                'status' => $serviceCount > 0 ? 'success' : 'warning',
                'icon' => $serviceCount > 0 ? '✅' : '⚠️',
                'label' => 'Tipos de Servicio',
                'value' => $serviceCount > 0 ? "$serviceCount servicios disponibles" : 'No hay servicios - Ejecuta seed.sql',
            ];
        } catch (Exception $e) {
            $checks[] = [
                'status' => 'error',
                'icon' => '❌',
                'label' => 'Conexión a Base de Datos',
                'value' => 'Error: ' . $e->getMessage(),
            ];
        }
        
        // Check 8: Archivo webhook
        $webhookFile = __DIR__ . '/whatsapp-webhook.php';
        $checks[] = [
            'status' => file_exists($webhookFile) ? 'success' : 'error',
            'icon' => file_exists($webhookFile) ? '✅' : '❌',
            'label' => 'Archivo Webhook',
            'value' => file_exists($webhookFile) ? 'Existe' : 'No encontrado',
        ];
        
        // Mostrar checks
        foreach ($checks as $check) {
            echo '<div class="check ' . $check['status'] . '">';
            echo '<span class="icon">' . $check['icon'] . '</span>';
            echo '<div class="info">';
            echo '<div class="label">' . htmlspecialchars($check['label']) . '</div>';
            echo '<div class="value">' . htmlspecialchars($check['value']) . '</div>';
            echo '</div>';
            echo '</div>';
        }
        
        // Determinar si todo está listo
        $allReady = $whatsappConfig['enabled'] && 
                   !empty($accountSid) && 
                   !empty($authToken) && 
                   !empty($fromNumber) && 
                   !empty($webhookUrl);
        ?>
        
        <?php if ($allReady): ?>
            <div class="instructions">
                <h3>🎉 ¡Configuración Completa!</h3>
                <p>Todo parece estar configurado correctamente. Ahora:</p>
                <ol>
                    <li>Ve a tu <strong>Dashboard de Twilio</strong></li>
                    <li>Configura el webhook URL: <code><?= htmlspecialchars($webhookUrl) ?></code></li>
                    <li>Únete al WhatsApp Sandbox enviando el código al número de Twilio</li>
                    <li>Envía un mensaje de prueba desde tu WhatsApp</li>
                </ol>
            </div>
        <?php else: ?>
            <div class="instructions">
                <h3>⚠️ Configuración Incompleta</h3>
                <p>Necesitas completar los siguientes pasos:</p>
                <ol>
                    <?php if (!$whatsappConfig['enabled']): ?>
                        <li>Activa WhatsApp en <code>config/config.php</code> cambiando <code>'enabled' => true</code></li>
                    <?php endif; ?>
                    <?php if (empty($accountSid) || empty($authToken)): ?>
                        <li>Configura tus credenciales de Twilio en <code>config/config.php</code></li>
                    <?php endif; ?>
                    <?php if (empty($webhookUrl) || strpos($webhookUrl, 'localhost') !== false): ?>
                        <li>Configura una URL pública para el webhook (usa ngrok si estás en localhost)</li>
                    <?php endif; ?>
                </ol>
                <p><strong>Lee el archivo:</strong> <code>CONFIGURACION_WHATSAPP.md</code> para instrucciones detalladas.</p>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #eee;">
            <p><strong>📚 Documentación:</strong></p>
            <ul>
                <li><code>CONFIGURACION_WHATSAPP.md</code> - Guía paso a paso</li>
                <li><code>WHATSAPP_SETUP.md</code> - Documentación técnica completa</li>
            </ul>
        </div>
    </div>
</body>
</html>



