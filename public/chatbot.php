<?php
require_once __DIR__ . '/../lib/Database.php';

$config = require __DIR__ . '/../config/config.php';
$appName = $config['app_name'];

// Obtener servicios disponibles
try {
    $pdo = Database::getConnection();
    $serviceTypes = $pdo->query("SELECT id, name FROM service_types ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $serviceTypes = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot - <?= htmlspecialchars(ucfirst($appName)) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #000000;
            color: #FFFFFF;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .chatbot-container {
            width: 100%;
            max-width: 500px;
            height: 700px;
            background: #FFFFFF;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 3px solid #DC143C;
        }
        
        .chatbot-header {
            background: #DC143C;
            color: #FFFFFF;
            padding: 1.5rem;
            text-align: center;
            position: relative;
        }
        
        .chatbot-header h1 {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
        }
        
        .chatbot-header p {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-top: 0.5rem;
        }
        
        .close-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(255,255,255,0.2);
            border: none;
            color: #FFFFFF;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.3s;
        }
        
        .close-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: rotate(90deg);
        }
        
        .chat-messages {
            flex: 1;
            padding: 1.5rem;
            overflow-y: auto;
            background: #F5F5F5;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .chat-messages::-webkit-scrollbar {
            width: 6px;
        }
        
        .chat-messages::-webkit-scrollbar-track {
            background: #E0E0E0;
        }
        
        .chat-messages::-webkit-scrollbar-thumb {
            background: #DC143C;
            border-radius: 3px;
        }
        
        .message {
            display: flex;
            gap: 0.75rem;
            animation: fadeInUp 0.3s;
            max-width: 85%;
        }
        
        .message.bot {
            align-self: flex-start;
        }
        
        .message.user {
            align-self: flex-end;
            flex-direction: row-reverse;
        }
        
        .message-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        
        .message.bot .message-avatar {
            background: #DC143C;
            color: #FFFFFF;
        }
        
        .message.user .message-avatar {
            background: #000000;
            color: #FFFFFF;
        }
        
        .message-content {
            padding: 0.75rem 1rem;
            border-radius: 15px;
            word-wrap: break-word;
        }
        
        .message.bot .message-content {
            background: #FFFFFF;
            color: #000000;
            border: 2px solid #DC143C;
            border-bottom-left-radius: 5px;
        }
        
        .message.user .message-content {
            background: #DC143C;
            color: #FFFFFF;
            border-bottom-right-radius: 5px;
        }
        
        .options-container {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin-top: 0.5rem;
        }
        
        .option-btn {
            background: #FFFFFF;
            color: #000000;
            border: 2px solid #DC143C;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            cursor: pointer;
            text-align: left;
            transition: all 0.3s;
            font-size: 0.95rem;
            font-weight: 500;
        }
        
        .option-btn:hover {
            background: #DC143C;
            color: #FFFFFF;
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(220, 20, 60, 0.3);
        }
        
        .option-btn:active {
            transform: translateX(5px) scale(0.98);
        }
        
        .chat-input {
            padding: 1rem 1.5rem;
            background: #FFFFFF;
            border-top: 2px solid #DC143C;
            display: flex;
            gap: 0.5rem;
        }
        
        .typing-indicator {
            display: flex;
            gap: 0.3rem;
            padding: 0.75rem 1rem;
            background: #FFFFFF;
            border: 2px solid #DC143C;
            border-radius: 15px;
            width: fit-content;
            border-bottom-left-radius: 5px;
        }
        
        .typing-dot {
            width: 8px;
            height: 8px;
            background: #DC143C;
            border-radius: 50%;
            animation: typing 1.4s infinite;
        }
        
        .typing-dot:nth-child(2) {
            animation-delay: 0.2s;
        }
        
        .typing-dot:nth-child(3) {
            animation-delay: 0.4s;
        }
        
        @keyframes typing {
            0%, 60%, 100% {
                transform: translateY(0);
            }
            30% {
                transform: translateY(-10px);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .register-prompt {
            background: #FFF3CD;
            border: 2px solid #DC143C;
            border-radius: 10px;
            padding: 1rem;
            margin-top: 0.5rem;
        }
        
        .register-prompt p {
            color: #000000;
            margin-bottom: 0.75rem;
            font-weight: 600;
        }
        
        .register-btn {
            background: #DC143C;
            color: #FFFFFF;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 20, 60, 0.4);
        }
        
        .service-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .service-option {
            background: #FFFFFF;
            color: #000000;
            border: 2px solid #DC143C;
            padding: 0.6rem;
            border-radius: 8px;
            cursor: pointer;
            text-align: center;
            font-size: 0.85rem;
            transition: all 0.3s;
        }
        
        .service-option:hover {
            background: #DC143C;
            color: #FFFFFF;
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="chatbot-container">
        <div class="chatbot-header">
            <button class="close-btn" onclick="window.location.href='index.php'">✕</button>
            <h1>🤖 Asistente Virtual</h1>
            <p>Estoy aquí para ayudarte</p>
        </div>
        
        <div class="chat-messages" id="chatMessages">
            <div class="message bot">
                <div class="message-avatar">🤖</div>
                <div class="message-content">
                    <p>¡Hola! 👋 Soy el asistente virtual de <?= htmlspecialchars(ucfirst($appName)) ?>.</p>
                    <p style="margin-top: 0.5rem;">¿En qué puedo ayudarte hoy?</p>
                    <div class="options-container">
                        <button class="option-btn" onclick="selectOption('servicios')">📋 Ver Servicios Disponibles</button>
                        <button class="option-btn" onclick="selectOption('horarios')">🕒 Consultar Horarios</button>
                        <button class="option-btn" onclick="selectOption('precios')">💰 Información de Precios</button>
                        <button class="option-btn" onclick="selectOption('garantia')">🛡️ Garantías y Políticas</button>
                        <button class="option-btn" onclick="selectOption('agendar')">📅 Agendar una Cita</button>
                        <button class="option-btn" onclick="selectOption('contacto')">📞 Información de Contacto</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const serviceTypes = <?= json_encode($serviceTypes) ?>;
        let conversationState = 'initial';
        let selectedService = null;
        let appointmentData = {
            service: null,
            date: null,
            time: null
        };

        function selectOption(option) {
            addUserMessage(getOptionText(option));
            showTyping();
            
            setTimeout(() => {
                handleOption(option);
            }, 800);
        }

        function getOptionText(option) {
            const texts = {
                'servicios': 'Ver Servicios Disponibles',
                'horarios': 'Consultar Horarios',
                'precios': 'Información de Precios',
                'garantia': 'Garantías y Políticas',
                'agendar': 'Agendar una Cita',
                'contacto': 'Información de Contacto'
            };
            return texts[option] || option;
        }

        function handleOption(option, serviceId = null, serviceName = null) {
            hideTyping();
            
            switch(option) {
                case 'servicios':
                    showServices();
                    break;
                case 'horarios':
                    showHorarios();
                    break;
                case 'precios':
                    showPrecios();
                    break;
                case 'garantia':
                    showGarantia();
                    break;
                case 'agendar':
                    startAppointmentFlow();
                    break;
                case 'contacto':
                    showContacto();
                    break;
                case 'select_service':
                    selectService(serviceId, serviceName);
                    break;
                case 'login':
                    window.location.href = 'index.php?page=login&service=' + (selectedService ? selectedService.id : '');
                    break;
                case 'register':
                    window.location.href = 'index.php?page=login&service=' + (selectedService ? selectedService.id : '');
                    break;
                case 'back':
                    showMainMenu();
                    selectedService = null;
                    appointmentData = { service: null, date: null, time: null };
                    break;
            }
        }

        function showServices() {
            conversationState = 'servicios';
            let html = '<p><strong>Nuestros Servicios Disponibles:</strong></p><ul style="margin: 0.5rem 0; padding-left: 1.5rem;">';
            serviceTypes.forEach(service => {
                html += `<li style="margin: 0.5rem 0;">${service.name}</li>`;
            });
            html += '</ul><p style="margin-top: 1rem;">¿Te gustaría agendar una cita para alguno de estos servicios?</p>';
            
            addBotMessage(html);
            addBotMessage('', [
                { text: 'Sí, agendar cita', action: 'agendar' },
                { text: 'Volver al menú', action: 'back' }
            ]);
        }

        function showHorarios() {
            conversationState = 'horarios';
            addBotMessage(`
                <p><strong>🕒 Nuestros Horarios de Atención:</strong></p>
                <p style="margin-top: 0.5rem;">
                    <strong>Lunes - Sábado:</strong> 7:00 AM - 6:00 PM<br>
                    <strong>Domingo:</strong> Cerrado
                </p>
                <p style="margin-top: 1rem;">Estamos disponibles para atenderte de lunes a sábado. ¿Te gustaría agendar una cita?</p>
            `);
            addBotMessage('', [
                { text: 'Agendar cita', action: 'agendar' },
                { text: 'Volver al menú', action: 'back' }
            ]);
        }

        function showPrecios() {
            conversationState = 'precios';
            addBotMessage(`
                <p><strong>💰 Información de Precios:</strong></p>
                <p style="margin-top: 0.5rem;">
                    Nuestros precios varían según el tipo de servicio y las necesidades específicas de tu vehículo.
                </p>
                <p style="margin-top: 0.5rem;">
                    <strong>Ofrecemos:</strong><br>
                    • Precios competitivos y transparentes<br>
                    • Sin costos ocultos<br>
                    • Presupuestos sin compromiso<br>
                    • Diferentes opciones de pago
                </p>
                <p style="margin-top: 1rem;">Para obtener un presupuesto exacto, te recomendamos agendar una cita de diagnóstico.</p>
            `);
            addBotMessage('', [
                { text: 'Agendar diagnóstico', action: 'agendar' },
                { text: 'Volver al menú', action: 'back' }
            ]);
        }

        function showGarantia() {
            conversationState = 'garantia';
            addBotMessage(`
                <p><strong>🛡️ Garantías y Políticas:</strong></p>
                <p style="margin-top: 0.5rem;">
                    <strong>Nuestras Garantías:</strong><br>
                    • Todos nuestros servicios tienen garantía<br>
                    • Reparaciones garantizadas por 90 días<br>
                    • Repuestos originales y de calidad<br>
                    • Atención post-servicio incluida
                </p>
                <p style="margin-top: 1rem;">
                    <strong>Políticas:</strong><br>
                    • Cancelación con 24 horas de anticipación<br>
                    • Reagendamiento sin costo adicional<br>
                    • Transparencia total en los procesos
                </p>
            `);
            addBotMessage('', [
                { text: 'Agendar cita', action: 'agendar' },
                { text: 'Volver al menú', action: 'back' }
            ]);
        }

        function showContacto() {
            conversationState = 'contacto';
            addBotMessage(`
                <p><strong>📞 Información de Contacto:</strong></p>
                <p style="margin-top: 0.5rem;">
                    <strong>Teléfono:</strong> +57 300 123 4567<br>
                    <strong>Email:</strong> contacto@serviteca.com<br>
                    <strong>Dirección:</strong> Calle Principal #123, Ciudad
                </p>
                <p style="margin-top: 1rem;">También puedes agendar tu cita directamente desde aquí o a través de WhatsApp.</p>
            `);
            addBotMessage('', [
                { text: 'Agendar cita', action: 'agendar' },
                { text: 'Volver al menú', action: 'back' }
            ]);
        }

        function startAppointmentFlow() {
            conversationState = 'agendar_servicio';
            addBotMessage('Perfecto, vamos a agendar tu cita. Primero, selecciona el tipo de servicio que necesitas:');
            
            let serviceOptions = [];
            serviceTypes.forEach(service => {
                serviceOptions.push({
                    text: service.name,
                    action: 'select_service',
                    serviceId: service.id,
                    serviceName: service.name
                });
            });
            serviceOptions.push({ text: 'Volver al menú', action: 'back' });
            
            addBotMessage('', serviceOptions);
        }

        function selectService(serviceId, serviceName) {
            selectedService = { id: serviceId, name: serviceName };
            appointmentData.service = serviceName;
            conversationState = 'agendar_registro';
            
            addUserMessage(serviceName);
            showTyping();
            
            setTimeout(() => {
                hideTyping();
                addBotMessage(`
                    <p>Excelente, has seleccionado: <strong>${serviceName}</strong></p>
                    <div class="register-prompt" style="margin-top: 1rem;">
                        <p>⚠️ Para agendar tu cita, necesitas tener una cuenta en nuestro sistema.</p>
                        <p style="font-size: 0.9rem; margin-top: 0.5rem;">Esto nos permite:</p>
                        <ul style="font-size: 0.9rem; margin: 0.5rem 0; padding-left: 1.5rem;">
                            <li>Gestionar tus citas fácilmente</li>
                            <li>Ver el historial de servicios</li>
                            <li>Recibir recordatorios</li>
                            <li>Acceder a tu información desde cualquier lugar</li>
                        </ul>
                    </div>
                `);
                addBotMessage('', [
                    { text: 'Iniciar Sesión', action: 'login' },
                    { text: 'Crear Cuenta', action: 'register' },
                    { text: 'Volver al menú', action: 'back' }
                ]);
            }, 800);
        }

        function showMainMenu() {
            conversationState = 'initial';
            addBotMessage('¿En qué más puedo ayudarte?', [
                { text: '📋 Ver Servicios', action: 'servicios' },
                { text: '🕒 Consultar Horarios', action: 'horarios' },
                { text: '💰 Información de Precios', action: 'precios' },
                { text: '🛡️ Garantías', action: 'garantia' },
                { text: '📅 Agendar Cita', action: 'agendar' },
                { text: '📞 Contacto', action: 'contacto' }
            ]);
        }

        function addUserMessage(text) {
            const messagesDiv = document.getElementById('chatMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message user';
            messageDiv.innerHTML = `
                <div class="message-avatar">👤</div>
                <div class="message-content">${text}</div>
            `;
            messagesDiv.appendChild(messageDiv);
            scrollToBottom();
        }

        function addBotMessage(html, options = []) {
            const messagesDiv = document.getElementById('chatMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message bot';
            
            let optionsHtml = '';
            if (options.length > 0) {
                optionsHtml = '<div class="options-container">';
                options.forEach(opt => {
                    if (opt.action === 'login' || opt.action === 'register') {
                        const serviceParam = selectedService ? '&service=' + selectedService.id : '';
                        optionsHtml += `<a href="index.php?page=login${serviceParam}" class="option-btn" style="text-decoration: none; display: block;">${opt.text}</a>`;
                    } else if (opt.action === 'select_service') {
                        optionsHtml += `<button class="option-btn" onclick="selectService(${opt.serviceId}, '${opt.serviceName.replace(/'/g, "\\'")}')">${opt.text}</button>`;
                    } else {
                        optionsHtml += `<button class="option-btn" onclick="selectOption('${opt.action}')">${opt.text}</button>`;
                    }
                });
                optionsHtml += '</div>';
            }
            
            messageDiv.innerHTML = `
                <div class="message-avatar">🤖</div>
                <div class="message-content">${html}${optionsHtml}</div>
            `;
            messagesDiv.appendChild(messageDiv);
            scrollToBottom();
        }

        function showTyping() {
            const messagesDiv = document.getElementById('chatMessages');
            const typingDiv = document.createElement('div');
            typingDiv.className = 'message bot';
            typingDiv.id = 'typingIndicator';
            typingDiv.innerHTML = `
                <div class="message-avatar">🤖</div>
                <div class="typing-indicator">
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                </div>
            `;
            messagesDiv.appendChild(typingDiv);
            scrollToBottom();
        }

        function hideTyping() {
            const typing = document.getElementById('typingIndicator');
            if (typing) {
                typing.remove();
            }
        }

        function scrollToBottom() {
            const messagesDiv = document.getElementById('chatMessages');
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        }
    </script>
</body>
</html>

