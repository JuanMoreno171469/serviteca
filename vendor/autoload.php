<?php
/**
 * Autoloader simple para PHPMailer
 */
spl_autoload_register(function ($class) {
    // Convertir namespace a ruta de archivo
    $prefix = 'PHPMailer\\PHPMailer\\';
    $base_dir = __DIR__ . '/phpmailer/phpmailer/';
    
    // Verificar si la clase pertenece al namespace PHPMailer
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    // Obtener el nombre de la clase relativo
    $relative_class = substr($class, $len);
    
    // Convertir namespace separators a directory separators
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    // Si el archivo existe, cargarlo
    if (file_exists($file)) {
        require $file;
    }
});

