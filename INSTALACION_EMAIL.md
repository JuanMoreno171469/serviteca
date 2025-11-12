# 📧 Instalación del Servicio de Correo

## Requisitos

Para que el servicio de correo funcione correctamente con Gmail, necesitas instalar PHPMailer usando Composer.

## Instalación

1. **Instalar Composer** (si no lo tienes):
   - Descarga desde: https://getcomposer.org/download/
   - O si tienes PHP en la línea de comandos:
     ```bash
     php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
     php composer-setup.php
     php -r "unlink('composer-setup.php');"
     ```

2. **Instalar PHPMailer**:
   ```bash
   composer install
   ```
   
   O si composer está en otra ubicación:
   ```bash
   php composer.phar install
   ```

3. **Verificar instalación**:
   - Debe crearse la carpeta `vendor/` con PHPMailer
   - El archivo `vendor/autoload.php` debe existir

## Configuración

El servicio está configurado con:
- **Correo remitente**: darkseid.2401@gmail.com
- **Clave de aplicación**: zlva fqsw dovm ozju
- **SMTP**: smtp.gmail.com
- **Puerto**: 587 (TLS)

## Funcionamiento

Cuando se crea una cita, el sistema automáticamente:
1. Envía una notificación al administrador (darkseid.2401@gmail.com) con los detalles de la cita
2. Envía una confirmación al cliente con la información de su cita

## Notas

- Si PHPMailer no está instalado, el sistema intentará usar la función `mail()` nativa de PHP, pero esto probablemente no funcionará con Gmail
- Los errores se registran en el log de PHP para debugging
- El sistema no muestra errores al usuario si falla el envío de correo (solo se registra en logs)

## Solución de Problemas

Si los correos no se envían:

1. Verifica que PHPMailer esté instalado:
   ```bash
   ls vendor/phpmailer/phpmailer
   ```

2. Verifica los logs de PHP para ver errores específicos

3. Asegúrate de que la clave de aplicación de Gmail sea correcta

4. Verifica que el correo del cliente esté registrado en la base de datos

