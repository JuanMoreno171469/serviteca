<?php
return [
    'app_name' => 'serviteca',
    // Database configuration
    'db_type' => 'mysql', // 'mysql' or 'sqlite'
    'db_host' => 'localhost',
    'db_name' => 'serviteca',
    'db_user' => 'root',
    'db_pass' => '', // Empty password for XAMPP default
    'db_charset' => 'utf8mb4',
    // SQLite file path (for backward compatibility)
    'sqlite_path' => __DIR__ . '/../db/serviteca.sqlite',
    'timezone' => 'America/Bogota',
    
    // WhatsApp Configuration
    'whatsapp' => [
        'enabled' => false, // Activar/desactivar integración
        'provider' => 'twilio', // 'twilio' o 'cloud_api'
        
        // Twilio Configuration
        'twilio' => [
            'account_sid' => getenv('TWILIO_ACCOUNT_SID') ?: '',
            'auth_token' => getenv('TWILIO_AUTH_TOKEN') ?: '',
            'from_number' => getenv('TWILIO_WHATSAPP_NUMBER') ?: 'whatsapp:+14155238886', // Número sandbox de Twilio
            'webhook_url' => getenv('APP_URL') ?: 'http://localhost/serviteca/public/whatsapp-webhook.php',
        ],
        
        // WhatsApp Business Cloud API Configuration
        'cloud_api' => [
            'access_token' => getenv('WHATSAPP_ACCESS_TOKEN') ?: '',
            'phone_number_id' => getenv('WHATSAPP_PHONE_NUMBER_ID') ?: '',
            'verify_token' => getenv('WHATSAPP_VERIFY_TOKEN') ?: 'mi_token_secreto_123',
            'webhook_url' => getenv('APP_URL') ?: 'http://localhost/serviteca/public/whatsapp-webhook.php',
        ],
    ],
];
