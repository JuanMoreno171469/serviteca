<?php
/**
 * Script de prueba para WhatsApp
 * Este archivo te permite probar la funcionalidad de WhatsApp localmente
 * 
 * USO: Accede a este archivo desde tu navegador o ejecuta:
 * php whatsapp-test.php "mensaje de prueba"
 */

require_once __DIR__ . '/../lib/WhatsAppService.php';

$config = require __DIR__ . '/../config/config.php';

if (!$config['whatsapp']['enabled']) {
    echo "❌ WhatsApp no está habilitado. Actívalo en config/config.php\n";
    exit(1);
}

// Obtener mensaje de prueba desde argumentos o input
$testMessage = $argv[1] ?? 'Hola';
$testPhone = $argv[2] ?? 'whatsapp:+1234567890'; // Número de prueba

echo "🧪 Probando WhatsApp Service...\n\n";
echo "📱 Mensaje: $testMessage\n";
echo "📞 Teléfono: $testPhone\n\n";

try {
    $service = new WhatsAppService();
    
    echo "📨 Procesando mensaje...\n";
    $result = $service->processMessage($testPhone, $testMessage);
    
    if ($result) {
        echo "✅ Mensaje procesado exitosamente\n";
        echo "📤 Respuesta enviada\n";
    } else {
        echo "⚠️ El mensaje fue procesado pero no se pudo enviar respuesta\n";
        echo "💡 Esto es normal si no tienes credenciales configuradas o el número no es válido\n";
    }
    
    echo "\n✅ Prueba completada\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "📋 Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\n💡 Para probar con un mensaje real, usa:\n";
echo "   php whatsapp-test.php \"Agendar cita para el 25/12/2024 a las 10:00, placa ABC123, cambio de aceite\" \"whatsapp:+1234567890\"\n";



