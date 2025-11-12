<?php
/**
 * Servicio de envío de correos electrónicos
 * Usa PHPMailer si está disponible, sino usa mail() nativa
 */
class EmailService {
    private $usePHPMailer = false;
    private $mail = null;
    private $config;
    private $smtpConfig = [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'username' => 'darkseid.2401@gmail.com',
        'password' => 'zlva fqsw dovm ozju',
        'from_email' => 'darkseid.2401@gmail.com',
        'from_name' => 'Serviteca Premium'
    ];
    
    public function __construct() {
        $this->config = require __DIR__ . '/../config/config.php';
        
        // Intentar cargar PHPMailer si está disponible
        $phpmailerPath = __DIR__ . '/../vendor/autoload.php';
        if (file_exists($phpmailerPath)) {
            try {
                require_once $phpmailerPath;
                $this->usePHPMailer = class_exists('PHPMailer\PHPMailer\PHPMailer');
                if ($this->usePHPMailer) {
                    $this->mail = new PHPMailer\PHPMailer\PHPMailer(true);
                    $this->configurePHPMailer();
                }
            } catch (Exception $e) {
                error_log("Error cargando PHPMailer: " . $e->getMessage());
                $this->usePHPMailer = false;
            }
        }
    }
    
    /**
     * Configura PHPMailer para usar Gmail SMTP
     */
    private function configurePHPMailer() {
        try {
            $this->mail->isSMTP();
            $this->mail->Host = $this->smtpConfig['host'];
            $this->mail->SMTPAuth = true;
            $this->mail->Username = $this->smtpConfig['username'];
            $this->mail->Password = $this->smtpConfig['password'];
            $this->mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $this->mail->Port = $this->smtpConfig['port'];
            $this->mail->CharSet = 'UTF-8';
            $this->mail->setFrom($this->smtpConfig['from_email'], $this->smtpConfig['from_name']);
            $this->mail->isHTML(true);
        } catch (Exception $e) {
            error_log("Error configurando PHPMailer: " . $e->getMessage());
            $this->usePHPMailer = false;
        }
    }
    
    /**
     * Envía notificación al administrador sobre una nueva cita
     * 
     * @param array $appointmentData Datos de la cita
     * @return bool true si se envió correctamente, false en caso contrario
     */
    public function sendAdminNotification($appointmentData) {
        $to = 'darkseid.2401@gmail.com';
        $subject = '🔔 Nueva Cita Registrada - Serviteca Premium';
        $htmlBody = $this->buildAdminEmailBody($appointmentData);
        $textBody = $this->buildAdminEmailTextBody($appointmentData);
        
        if ($this->usePHPMailer && $this->mail) {
            try {
                $this->mail->clearAddresses();
                $this->mail->clearAttachments();
                $this->mail->addAddress($to, 'Administrador Serviteca');
                $this->mail->Subject = $subject;
                $this->mail->Body = $htmlBody;
                $this->mail->AltBody = $textBody;
                $this->mail->send();
                error_log("Email de notificación enviado al administrador para cita #{$appointmentData['id']}");
                return true;
            } catch (Exception $e) {
                error_log("Error enviando email al administrador con PHPMailer: " . $this->mail->ErrorInfo);
                // Intentar con mail() nativa como fallback
                return $this->sendWithNativeMail($to, $subject, $htmlBody, $textBody);
            }
        } else {
            return $this->sendWithNativeMail($to, $subject, $htmlBody, $textBody);
        }
    }
    
    /**
     * Envía confirmación al cliente sobre su cita registrada
     * 
     * @param string $customerEmail Correo del cliente
     * @param array $appointmentData Datos de la cita
     * @return bool true si se envió correctamente, false en caso contrario
     */
    public function sendCustomerConfirmation($customerEmail, $appointmentData) {
        if (empty($customerEmail)) {
            error_log("No se puede enviar confirmación: el cliente no tiene correo electrónico");
            return false;
        }
        
        $subject = '✅ Confirmación de Cita - Serviteca Premium';
        $htmlBody = $this->buildCustomerEmailBody($appointmentData);
        $textBody = $this->buildCustomerEmailTextBody($appointmentData);
        $customerName = $appointmentData['customer_name'] ?? 'Cliente';
        
        if ($this->usePHPMailer && $this->mail) {
            try {
                $this->mail->clearAddresses();
                $this->mail->clearAttachments();
                $this->mail->addAddress($customerEmail, $customerName);
                $this->mail->Subject = $subject;
                $this->mail->Body = $htmlBody;
                $this->mail->AltBody = $textBody;
                $this->mail->send();
                error_log("Email de confirmación enviado al cliente {$customerEmail} para cita #{$appointmentData['id']}");
                return true;
            } catch (Exception $e) {
                error_log("Error enviando email al cliente con PHPMailer: " . $this->mail->ErrorInfo);
                // Intentar con mail() nativa como fallback
                return $this->sendWithNativeMail($customerEmail, $subject, $htmlBody, $textBody);
            }
        } else {
            return $this->sendWithNativeMail($customerEmail, $subject, $htmlBody, $textBody);
        }
    }
    
    /**
     * Envía correo usando la función mail() nativa de PHP
     * Nota: Esta función requiere configuración SMTP en php.ini o usar sendmail
     * Para Gmail, es mejor usar PHPMailer con SMTP
     */
    private function sendWithNativeMail($to, $subject, $htmlBody, $textBody) {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: {$this->smtpConfig['from_name']} <{$this->smtpConfig['from_email']}>\r\n";
        $headers .= "Reply-To: {$this->smtpConfig['from_email']}\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();
        
        // Para Gmail, necesitamos usar SMTP, así que esto probablemente no funcionará
        // pero lo dejamos como fallback
        $result = @mail($to, $subject, $htmlBody, $headers);
        if ($result) {
            error_log("Email enviado usando mail() nativa a: {$to}");
            return true;
        } else {
            error_log("Error enviando email usando mail() nativa. Se recomienda instalar PHPMailer para Gmail SMTP.");
            return false;
        }
    }
    
    /**
     * Construye el cuerpo HTML del email para el administrador
     */
    private function buildAdminEmailBody($data) {
        $date = date('d/m/Y', strtotime($data['date']));
        $time = $data['time'];
        $customerName = htmlspecialchars($data['customer_name'] ?? 'N/A');
        $vehiclePlate = htmlspecialchars($data['vehicle_plate'] ?? 'N/A');
        $serviceName = htmlspecialchars($data['service_name'] ?? 'N/A');
        $mechanicName = htmlspecialchars($data['mechanic_name'] ?? 'Sin asignar');
        $status = htmlspecialchars($data['status'] ?? 'pendiente');
        
        return "
        <!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Nueva Cita Registrada</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: #DC143C; color: #FFFFFF; padding: 20px; border-radius: 10px 10px 0 0; text-align: center;'>
                <h1 style='margin: 0; font-size: 24px;'>🔔 Nueva Cita Registrada</h1>
                <p style='margin: 10px 0 0 0; font-size: 14px; opacity: 0.9;'>Serviteca Premium</p>
            </div>
            
            <div style='background: #FFFFFF; border: 2px solid #DC143C; border-top: none; padding: 30px; border-radius: 0 0 10px 10px;'>
                <h2 style='color: #DC143C; margin-top: 0;'>Información de la Cita</h2>
                
                <table style='width: 100%; border-collapse: collapse; margin: 20px 0;'>
                    <tr style='background: #f5f5f5;'>
                        <td style='padding: 12px; border: 1px solid #ddd; font-weight: bold; width: 40%;'>📅 Fecha:</td>
                        <td style='padding: 12px; border: 1px solid #ddd;'>{$date}</td>
                    </tr>
                    <tr>
                        <td style='padding: 12px; border: 1px solid #ddd; font-weight: bold;'>⏰ Hora:</td>
                        <td style='padding: 12px; border: 1px solid #ddd;'>{$time}</td>
                    </tr>
                    <tr style='background: #f5f5f5;'>
                        <td style='padding: 12px; border: 1px solid #ddd; font-weight: bold;'>👤 Cliente:</td>
                        <td style='padding: 12px; border: 1px solid #ddd;'>{$customerName}</td>
                    </tr>
                    <tr>
                        <td style='padding: 12px; border: 1px solid #ddd; font-weight: bold;'>🚗 Vehículo:</td>
                        <td style='padding: 12px; border: 1px solid #ddd;'>{$vehiclePlate}</td>
                    </tr>
                    <tr style='background: #f5f5f5;'>
                        <td style='padding: 12px; border: 1px solid #ddd; font-weight: bold;'>🔧 Servicio:</td>
                        <td style='padding: 12px; border: 1px solid #ddd;'>{$serviceName}</td>
                    </tr>
                    <tr>
                        <td style='padding: 12px; border: 1px solid #ddd; font-weight: bold;'>👷 Mecánico:</td>
                        <td style='padding: 12px; border: 1px solid #ddd;'>{$mechanicName}</td>
                    </tr>
                    <tr style='background: #f5f5f5;'>
                        <td style='padding: 12px; border: 1px solid #ddd; font-weight: bold;'>📊 Estado:</td>
                        <td style='padding: 12px; border: 1px solid #ddd;'><strong>{$status}</strong></td>
                    </tr>
                </table>
                
                <div style='margin-top: 30px; padding: 15px; background: #f9f9f9; border-left: 4px solid #DC143C; border-radius: 5px;'>
                    <p style='margin: 0; font-size: 14px; color: #666;'>
                        <strong>Nota:</strong> Esta es una notificación automática del sistema. 
                        La cita ha sido registrada y asignada automáticamente a un mecánico.
                    </p>
                </div>
            </div>
            
            <div style='text-align: center; margin-top: 20px; color: #999; font-size: 12px;'>
                <p>Serviteca Premium - Sistema de Gestión de Citas</p>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Construye el cuerpo de texto plano del email para el administrador
     */
    private function buildAdminEmailTextBody($data) {
        $date = date('d/m/Y', strtotime($data['date']));
        return "Nueva Cita Registrada\n\n" .
               "Fecha: {$date}\n" .
               "Hora: {$data['time']}\n" .
               "Cliente: " . ($data['customer_name'] ?? 'N/A') . "\n" .
               "Vehículo: " . ($data['vehicle_plate'] ?? 'N/A') . "\n" .
               "Servicio: " . ($data['service_name'] ?? 'N/A') . "\n" .
               "Mecánico: " . ($data['mechanic_name'] ?? 'Sin asignar') . "\n" .
               "Estado: " . ($data['status'] ?? 'pendiente');
    }
    
    /**
     * Construye el cuerpo HTML del email para el cliente
     */
    private function buildCustomerEmailBody($data) {
        $date = date('d/m/Y', strtotime($data['date']));
        $time = $data['time'];
        $customerName = htmlspecialchars($data['customer_name'] ?? 'Estimado Cliente');
        $vehiclePlate = htmlspecialchars($data['vehicle_plate'] ?? 'N/A');
        $serviceName = htmlspecialchars($data['service_name'] ?? 'N/A');
        $mechanicName = htmlspecialchars($data['mechanic_name'] ?? 'Por asignar');
        
        return "
        <!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Confirmación de Cita</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: #DC143C; color: #FFFFFF; padding: 20px; border-radius: 10px 10px 0 0; text-align: center;'>
                <h1 style='margin: 0; font-size: 24px;'>✅ Cita Registrada Exitosamente</h1>
                <p style='margin: 10px 0 0 0; font-size: 14px; opacity: 0.9;'>Serviteca Premium</p>
            </div>
            
            <div style='background: #FFFFFF; border: 2px solid #DC143C; border-top: none; padding: 30px; border-radius: 0 0 10px 10px;'>
                <p style='font-size: 16px;'>Hola <strong>{$customerName}</strong>,</p>
                
                <p style='font-size: 16px;'>Tu cita ha sido registrada exitosamente. A continuación encontrarás los detalles:</p>
                
                <div style='background: #f9f9f9; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #DC143C;'>
                    <h3 style='color: #DC143C; margin-top: 0;'>📋 Detalles de tu Cita</h3>
                    <p style='margin: 10px 0;'><strong>📅 Fecha:</strong> {$date}</p>
                    <p style='margin: 10px 0;'><strong>⏰ Hora:</strong> {$time}</p>
                    <p style='margin: 10px 0;'><strong>🚗 Vehículo:</strong> {$vehiclePlate}</p>
                    <p style='margin: 10px 0;'><strong>🔧 Servicio:</strong> {$serviceName}</p>
                    <p style='margin: 10px 0;'><strong>👷 Mecánico Asignado:</strong> {$mechanicName}</p>
                </div>
                
                <div style='background: #FFF3CD; border: 2px solid #DC143C; border-radius: 8px; padding: 15px; margin: 20px 0;'>
                    <p style='margin: 0; font-size: 14px; color: #000;'>
                        <strong>⚠️ Importante:</strong> Por favor, asegúrate de llegar puntualmente a tu cita. 
                        Si necesitas cancelar o reprogramar, contáctanos con al menos 24 horas de anticipación.
                    </p>
                </div>
                
                <p style='font-size: 16px;'>¡Esperamos verte pronto en Serviteca Premium!</p>
                
                <p style='font-size: 14px; color: #666; margin-top: 30px;'>
                    Saludos cordiales,<br>
                    <strong>Equipo Serviteca Premium</strong>
                </p>
            </div>
            
            <div style='text-align: center; margin-top: 20px; color: #999; font-size: 12px;'>
                <p>Este es un correo automático, por favor no respondas a este mensaje.</p>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Construye el cuerpo de texto plano del email para el cliente
     */
    private function buildCustomerEmailTextBody($data) {
        $date = date('d/m/Y', strtotime($data['date']));
        $customerName = $data['customer_name'] ?? 'Estimado Cliente';
        return "Confirmación de Cita - Serviteca Premium\n\n" .
               "Hola {$customerName},\n\n" .
               "Tu cita ha sido registrada exitosamente.\n\n" .
               "Detalles de tu Cita:\n" .
               "Fecha: {$date}\n" .
               "Hora: {$data['time']}\n" .
               "Vehículo: " . ($data['vehicle_plate'] ?? 'N/A') . "\n" .
               "Servicio: " . ($data['service_name'] ?? 'N/A') . "\n" .
               "Mecánico Asignado: " . ($data['mechanic_name'] ?? 'Por asignar') . "\n\n" .
               "¡Esperamos verte pronto!\n\n" .
               "Equipo Serviteca Premium";
    }
}

