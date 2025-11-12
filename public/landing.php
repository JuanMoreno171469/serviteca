<?php
require_once __DIR__ . '/../lib/Database.php';

$config = require __DIR__ . '/../config/config.php';
$appName = $config['app_name'];

// Obtener métricas de la base de datos
try {
    $pdo = Database::getConnection();
    
    // Métricas
    $totalClientes = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    $totalCitas = $pdo->query("SELECT COUNT(*) FROM appointments WHERE date >= date('now')")->fetchColumn();
    $totalServicios = $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();
    $anosExperiencia = 15; // Puedes cambiar esto
    
    // Obtener servicios para el chatbot
    $serviceTypes = $pdo->query("SELECT id, name FROM service_types ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $totalClientes = 0;
    $totalCitas = 0;
    $totalServicios = 0;
    $anosExperiencia = 15;
    $serviceTypes = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(ucfirst($appName)) ?> - Servicio Automotriz de Confianza</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            line-height: 1.6;
            color: #000000;
            overflow-x: hidden;
            background: #FFFFFF;
        }
        
        /* Header */
        .header {
            background: #000000;
            color: #FFFFFF;
            padding: 1rem 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: #DC143C;
        }
        
        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
        }
        
        .nav-links a {
            color: #FFFFFF;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .nav-links a:hover {
            color: #DC143C;
        }
        
        .btn-header {
            background: #DC143C;
            color: #FFFFFF;
            padding: 0.5rem 1.5rem;
            border-radius: 5px;
            text-decoration: none;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .btn-header:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 20, 60, 0.4);
        }
        
        /* Hero Section */
        .hero {
            background: #000000;
            color: #FFFFFF;
            padding: 10rem 2rem 6rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            min-height: 90vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('../assets/img/background.jpg') center/cover;
            opacity: 0.2;
            z-index: 0;
            animation: zoomIn 20s infinite alternate;
        }
        
        .hero-content {
            max-width: 900px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }
        
        .hero h1 {
            font-size: clamp(2.5rem, 8vw, 5rem);
            margin-bottom: 1.5rem;
            animation: fadeInUp 0.8s;
            color: #FFFFFF;
            font-weight: 800;
            line-height: 1.2;
            text-shadow: 0 4px 20px rgba(0,0,0,0.5);
            letter-spacing: -1px;
        }
        
        .hero .hero-subtitle {
            font-size: clamp(1.1rem, 3vw, 1.5rem);
            margin-bottom: 1rem;
            opacity: 0.95;
            animation: fadeInUp 1s;
            color: #FFFFFF;
            font-weight: 300;
        }
        
        .hero p {
            font-size: clamp(1rem, 2.5vw, 1.3rem);
            margin-bottom: 3rem;
            opacity: 0.9;
            animation: fadeInUp 1.1s;
            color: #FFFFFF;
            line-height: 1.8;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .hero-buttons {
            display: flex;
            gap: 1.5rem;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 1.2s;
        }
        
        .btn-hero {
            background: #DC143C;
            color: #FFFFFF;
            padding: 1.2rem 3rem;
            border-radius: 50px;
            text-decoration: none;
            font-size: clamp(1rem, 2vw, 1.2rem);
            font-weight: 700;
            display: inline-block;
            transition: all 0.3s;
            border: 3px solid #DC143C;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 10px 30px rgba(220, 20, 60, 0.3);
        }
        
        .btn-hero:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 40px rgba(220, 20, 60, 0.6);
            background: #FFFFFF;
            color: #DC143C;
        }
        
        .btn-hero-secondary {
            background: transparent;
            color: #FFFFFF;
            padding: 1.2rem 3rem;
            border-radius: 50px;
            text-decoration: none;
            font-size: clamp(1rem, 2vw, 1.2rem);
            font-weight: 700;
            display: inline-block;
            transition: all 0.3s;
            border: 3px solid #FFFFFF;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .btn-hero-secondary:hover {
            transform: translateY(-5px) scale(1.05);
            background: #FFFFFF;
            color: #000000;
            box-shadow: 0 15px 40px rgba(255, 255, 255, 0.3);
        }
        
        @keyframes zoomIn {
            from { transform: scale(1); }
            to { transform: scale(1.1); }
        }
        
        /* Metrics Section */
        .metrics {
            background: #DC143C;
            color: #FFFFFF;
            padding: 6rem 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .metrics::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }
        
        .metrics-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 2.5rem;
            text-align: center;
            position: relative;
            z-index: 1;
        }
        
        .metric-card {
            padding: 3rem 2rem;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 20px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 3px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
        }
        
        .metric-card:hover {
            transform: translateY(-15px) scale(1.05);
            background: rgba(0, 0, 0, 0.5);
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
        }
        
        .metric-number {
            font-size: clamp(2.5rem, 6vw, 4.5rem);
            font-weight: 900;
            margin-bottom: 0.5rem;
            color: #FFFFFF;
            line-height: 1;
            text-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        
        .metric-label {
            font-size: clamp(0.9rem, 2vw, 1.2rem);
            opacity: 0.95;
            color: #FFFFFF;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        /* Why Choose Us */
        .why-choose {
            padding: 8rem 2rem;
            background: #FFFFFF;
            position: relative;
        }
        
        .section-title {
            text-align: center;
            font-size: clamp(2rem, 6vw, 3.5rem);
            margin-bottom: 1rem;
            color: #000000;
            font-weight: 900;
            letter-spacing: -2px;
            text-transform: uppercase;
        }
        
        .section-subtitle {
            text-align: center;
            font-size: clamp(1rem, 2.5vw, 1.3rem);
            margin-bottom: 4rem;
            color: #000000;
            opacity: 0.6;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .features-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 3rem;
        }
        
        .feature-card {
            background: #FFFFFF;
            padding: 3.5rem 2.5rem;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-align: center;
            border: 3px solid #FFFFFF;
            position: relative;
            overflow: hidden;
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(220, 20, 60, 0.1), transparent);
            transition: left 0.5s;
        }
        
        .feature-card:hover::before {
            left: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-20px) scale(1.02);
            box-shadow: 0 25px 60px rgba(220, 20, 60, 0.2);
            border-color: #DC143C;
        }
        
        .feature-icon {
            font-size: clamp(3rem, 8vw, 5rem);
            margin-bottom: 1.5rem;
            display: inline-block;
            transition: transform 0.4s;
        }
        
        .feature-card:hover .feature-icon {
            transform: scale(1.2) rotate(5deg);
        }
        
        .feature-title {
            font-size: clamp(1.3rem, 3vw, 1.8rem);
            margin-bottom: 1rem;
            color: #000000;
            font-weight: 700;
        }
        
        .feature-description {
            color: #000000;
            line-height: 1.9;
            opacity: 0.7;
            font-size: clamp(0.95rem, 2vw, 1.1rem);
        }
        
        /* Services */
        .services {
            padding: 8rem 2rem;
            background: #000000;
            color: #FFFFFF;
        }
        
        .services .section-title {
            color: #FFFFFF;
        }
        
        .services .section-subtitle {
            color: #FFFFFF;
            opacity: 0.8;
        }
        
        .services-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2.5rem;
        }
        
        .service-card {
            background: #FFFFFF;
            padding: 3rem 2.5rem;
            border-radius: 15px;
            border-left: 6px solid #DC143C;
            border-top: 2px solid #000000;
            border-right: 2px solid #000000;
            border-bottom: 2px solid #000000;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .service-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: #DC143C;
            transform: scaleX(0);
            transition: transform 0.4s;
        }
        
        .service-card:hover::after {
            transform: scaleX(1);
        }
        
        .service-card:hover {
            transform: translateX(15px) translateY(-10px);
            background: #FFFFFF;
            border-color: #DC143C;
            box-shadow: 0 20px 50px rgba(220, 20, 60, 0.3);
        }
        
        .service-title {
            font-size: clamp(1.2rem, 3vw, 1.6rem);
            margin-bottom: 1rem;
            color: #000000;
            font-weight: 700;
        }
        
        .service-card p {
            color: #000000;
            opacity: 0.7;
            line-height: 1.7;
            font-size: clamp(0.9rem, 2vw, 1rem);
        }
        
        /* Footer */
        .footer {
            background: #000000;
            color: #FFFFFF;
            padding: 2rem;
            text-align: center;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Scroll Reveal Animation */
        .reveal {
            opacity: 0;
            transform: translateY(50px);
            transition: all 0.8s ease-out;
        }
        
        .reveal.active {
            opacity: 1;
            transform: translateY(0);
        }
        
        /* Pulse Animation for Metrics */
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }
        
        .metric-card:hover .metric-number {
            animation: pulse 1s ease-in-out;
        }
        
        /* Gradient Text Effect */
        .gradient-text {
            background: linear-gradient(135deg, #DC143C 0%, #FF0000 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero {
                min-height: 80vh;
                padding: 8rem 1.5rem 4rem;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .nav-links {
                display: none;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .features-grid,
            .services-grid,
            .metrics-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
        .btn-hero,
        .btn-hero-secondary {
            width: 100%;
            max-width: 300px;
        }
    }
    
    /* Chatbot Button */
    .chatbot-toggle {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 70px;
        height: 70px;
        background: #DC143C;
        color: #FFFFFF;
        border: none;
        border-radius: 50%;
        font-size: 2rem;
        cursor: pointer;
        box-shadow: 0 10px 30px rgba(220, 20, 60, 0.4);
        transition: all 0.3s;
        z-index: 999;
        display: flex;
        align-items: center;
        justify-content: center;
        animation: pulse-chat 2s infinite;
    }
    
    .chatbot-toggle.hidden {
        display: none;
    }
    
    .chatbot-toggle:hover {
        transform: scale(1.1);
        box-shadow: 0 15px 40px rgba(220, 20, 60, 0.6);
    }
    
    @keyframes pulse-chat {
        0%, 100% {
            box-shadow: 0 10px 30px rgba(220, 20, 60, 0.4);
        }
        50% {
            box-shadow: 0 10px 30px rgba(220, 20, 60, 0.6), 0 0 0 10px rgba(220, 20, 60, 0.1);
        }
    }
    
    @media (max-width: 768px) {
        .chatbot-toggle {
            width: 60px;
            height: 60px;
            font-size: 1.5rem;
            bottom: 20px;
            right: 20px;
        }
    }
    
    /* Chatbot Window Styles */
    .chatbot-window {
        position: fixed;
        bottom: 100px;
        right: 30px;
        width: 400px;
        height: 600px;
        background: #FFFFFF;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        display: none;
        flex-direction: column;
        overflow: hidden;
        border: 3px solid #DC143C;
        z-index: 1000;
        animation: slideUp 0.3s ease-out;
    }
    
    .chatbot-window.active {
        display: flex;
    }
    
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .chatbot-header {
        background: #DC143C;
        color: #FFFFFF;
        padding: 1.5rem;
        text-align: center;
        position: relative;
        flex-shrink: 0;
    }
    
    .chatbot-header h1 {
        font-size: 1.3rem;
        font-weight: 700;
        margin: 0;
    }
    
    .chatbot-header p {
        font-size: 0.85rem;
        opacity: 0.9;
        margin-top: 0.5rem;
    }
    
    .chatbot-close-btn {
        position: absolute;
        top: 1rem;
        right: 1rem;
        background: rgba(255,255,255,0.2);
        border: none;
        color: #FFFFFF;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        cursor: pointer;
        font-size: 1.1rem;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .chatbot-close-btn:hover {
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
    
    .chat-message {
        display: flex;
        gap: 0.75rem;
        animation: fadeInUp 0.3s;
        max-width: 85%;
    }
    
    .chat-message.bot {
        align-self: flex-start;
    }
    
    .chat-message.user {
        align-self: flex-end;
        flex-direction: row-reverse;
    }
    
    .message-avatar {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    
    .chat-message.bot .message-avatar {
        background: #DC143C;
        color: #FFFFFF;
    }
    
    .chat-message.user .message-avatar {
        background: #000000;
        color: #FFFFFF;
    }
    
    .message-content {
        padding: 0.75rem 1rem;
        border-radius: 15px;
        word-wrap: break-word;
        font-size: 0.9rem;
    }
    
    .chat-message.bot .message-content {
        background: #FFFFFF;
        color: #000000;
        border: 2px solid #DC143C;
        border-bottom-left-radius: 5px;
    }
    
    .chat-message.user .message-content {
        background: #DC143C;
        color: #FFFFFF;
        border-bottom-right-radius: 5px;
    }
    
    .chat-options-container {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        margin-top: 0.5rem;
    }
    
    .chat-option-btn {
        background: #FFFFFF;
        color: #000000;
        border: 2px solid #DC143C;
        padding: 0.65rem 0.9rem;
        border-radius: 10px;
        cursor: pointer;
        text-align: left;
        transition: all 0.3s;
        font-size: 0.9rem;
        font-weight: 500;
    }
    
    .chat-option-btn:hover {
        background: #DC143C;
        color: #FFFFFF;
        transform: translateX(5px);
        box-shadow: 0 5px 15px rgba(220, 20, 60, 0.3);
    }
    
    .chat-option-btn:active {
        transform: translateX(5px) scale(0.98);
    }
    
    .chat-typing-indicator {
        display: flex;
        gap: 0.3rem;
        padding: 0.75rem 1rem;
        background: #FFFFFF;
        border: 2px solid #DC143C;
        border-radius: 15px;
        width: fit-content;
        border-bottom-left-radius: 5px;
    }
    
    .chat-typing-dot {
        width: 8px;
        height: 8px;
        background: #DC143C;
        border-radius: 50%;
        animation: typing 1.4s infinite;
    }
    
    .chat-typing-dot:nth-child(2) {
        animation-delay: 0.2s;
    }
    
    .chat-typing-dot:nth-child(3) {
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
    
    .chat-register-prompt {
        background: #FFF3CD;
        border: 2px solid #DC143C;
        border-radius: 10px;
        padding: 1rem;
        margin-top: 0.5rem;
    }
    
    .chat-register-prompt p {
        color: #000000;
        margin-bottom: 0.75rem;
        font-weight: 600;
        font-size: 0.9rem;
    }
    
    @media (max-width: 768px) {
        .chatbot-window {
            width: calc(100vw - 40px);
            height: calc(100vh - 120px);
            bottom: 90px;
            right: 20px;
            left: 20px;
            max-width: none;
        }
    }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo">🔧 <?= htmlspecialchars(strtoupper($appName)) ?></div>
            <nav>
                <ul class="nav-links">
                    <li><a href="#inicio">Inicio</a></li>
                    <li><a href="#servicios">Servicios</a></li>
                    <li><a href="#nosotros">Nosotros</a></li>
                </ul>
            </nav>
            <a href="index.php?page=login" class="btn-header">Iniciar Sesión</a>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero" id="inicio">
        <div class="hero-content">
            <h1>Tu Vehículo en las Mejores Manos</h1>
            <div class="hero-subtitle"><?= htmlspecialchars(strtoupper($appName)) ?> - Servicio Automotriz Premium</div>
            <p>Más de <?= $anosExperiencia ?> años de experiencia brindando servicios de calidad. Expertos en mantenimiento, reparación y cuidado de tu vehículo con tecnología de vanguardia y atención personalizada.</p>
            <div class="hero-buttons">
                <a href="index.php?page=login" class="btn-hero">Acceder al Sistema</a>
                <a href="#servicios" class="btn-hero-secondary">Ver Servicios</a>
            </div>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section class="why-choose" id="nosotros">
        <h2 class="section-title">¿Por Qué Elegirnos?</h2>
        <p class="section-subtitle">Somos más que un taller, somos tu aliado en el cuidado de tu vehículo</p>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">⚡</div>
                <h3 class="feature-title">Servicio Rápido</h3>
                <p class="feature-description">Atendemos tu vehículo con la mayor eficiencia posible, respetando tus tiempos y necesidades.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🛠️</div>
                <h3 class="feature-title">Técnicos Certificados</h3>
                <p class="feature-description">Nuestro equipo está altamente capacitado y certificado en las últimas tecnologías automotrices.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">💰</div>
                <h3 class="feature-title">Precios Justos</h3>
                <p class="feature-description">Ofrecemos servicios de calidad a precios competitivos, sin sorpresas ni costos ocultos.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🛡️</div>
                <h3 class="feature-title">Garantía en Servicios</h3>
                <p class="feature-description">Todos nuestros trabajos están respaldados por garantía, dándote total tranquilidad.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📱</div>
                <h3 class="feature-title">Agenda Online</h3>
                <p class="feature-description">Reserva tu cita fácilmente desde WhatsApp o nuestra plataforma web, disponible 24/7.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🚗</div>
                <h3 class="feature-title">Todas las Marcas</h3>
                <p class="feature-description">Trabajamos con todas las marcas y modelos de vehículos, nacionales e importados.</p>
            </div>
        </div>
    </section>

    <!-- Metrics Section -->
    <section class="metrics">
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-number"><?= number_format($totalClientes) ?>+</div>
                <div class="metric-label">Clientes Satisfechos</div>
            </div>
            <div class="metric-card">
                <div class="metric-number"><?= number_format($totalServicios) ?>+</div>
                <div class="metric-label">Servicios Realizados</div>
            </div>
            <div class="metric-card">
                <div class="metric-number"><?= number_format($totalCitas) ?></div>
                <div class="metric-label">Citas Programadas</div>
            </div>
            <div class="metric-card">
                <div class="metric-number"><?= $anosExperiencia ?>+</div>
                <div class="metric-label">Años de Experiencia</div>
            </div>
        </div>
    </section>

    <!-- Services -->
    <section class="services" id="servicios">
        <h2 class="section-title">Nuestros Servicios</h2>
        <p class="section-subtitle">Soluciones completas para el mantenimiento y reparación de tu vehículo</p>
        <div class="services-grid">
            <div class="service-card">
                <h3 class="service-title">🔧 Cambio de Aceite</h3>
                <p>Mantenimiento preventivo esencial para el motor de tu vehículo.</p>
            </div>
            <div class="service-card">
                <h3 class="service-title">🛑 Revisión de Frenos</h3>
                <p>Inspección y reparación completa del sistema de frenos.</p>
            </div>
            <div class="service-card">
                <h3 class="service-title">⚙️ Alineación y Balanceo</h3>
                <p>Corrección de dirección y balanceo de llantas para mayor seguridad.</p>
            </div>
            <div class="service-card">
                <h3 class="service-title">🔍 Diagnóstico General</h3>
                <p>Revisión completa del estado de tu vehículo con tecnología avanzada.</p>
            </div>
            <div class="service-card">
                <h3 class="service-title">🛞 Cambio de Llantas</h3>
                <p>Instalación de llantas nuevas con garantía de calidad.</p>
            </div>
            <div class="service-card">
                <h3 class="service-title">🔋 Servicios Eléctricos</h3>
                <p>Reparación y mantenimiento del sistema eléctrico del vehículo.</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars(ucfirst($appName)) ?>. Todos los derechos reservados.</p>
    </footer>

    <script>
        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Enhanced Scroll Animation
        const observerOptions = {
            threshold: 0.15,
            rootMargin: '0px 0px -100px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.classList.add('active');
                    }, index * 100);
                }
            });
        }, observerOptions);

        // Observe all cards and sections
        document.querySelectorAll('.feature-card, .service-card, .metric-card').forEach((card, index) => {
            card.classList.add('reveal');
            observer.observe(card);
        });

        // Parallax effect for hero
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const hero = document.querySelector('.hero');
            if (hero) {
                hero.style.transform = `translateY(${scrolled * 0.5}px)`;
            }
        });

        // Counter animation for metrics
        function animateCounter(element, target) {
            let current = 0;
            const increment = target / 50;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    element.textContent = target + (element.textContent.includes('+') ? '+' : '');
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current) + (element.textContent.includes('+') ? '+' : '');
                }
            }, 30);
        }

        const metricObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const numberElement = entry.target.querySelector('.metric-number');
                    const text = numberElement.textContent;
                    const number = parseInt(text.replace(/\D/g, ''));
                    if (number && !numberElement.dataset.animated) {
                        numberElement.dataset.animated = 'true';
                        animateCounter(numberElement, number);
                    }
                }
            });
        }, { threshold: 0.5 });

        document.querySelectorAll('.metric-card').forEach(card => {
            metricObserver.observe(card);
        });
    </script>
    
    <!-- Chatbot Window -->
    <div class="chatbot-window" id="chatbotWindow">
        <div class="chatbot-header">
            <button class="chatbot-close-btn" onclick="toggleChatbot()">✕</button>
            <h1>🤖 Asistente Virtual</h1>
            <p>Estoy aquí para ayudarte</p>
        </div>
        
        <div class="chat-messages" id="chatMessages">
            <div class="chat-message bot">
                <div class="message-avatar">🤖</div>
                <div class="message-content">
                    <p>¡Hola! 👋 Soy el asistente virtual de <?= htmlspecialchars(ucfirst($appName)) ?>.</p>
                    <p style="margin-top: 0.5rem;">¿En qué puedo ayudarte hoy?</p>
                    <div class="chat-options-container">
                        <button class="chat-option-btn" onclick="selectOption('servicios')">📋 Ver Servicios Disponibles</button>
                        <button class="chat-option-btn" onclick="selectOption('horarios')">🕒 Consultar Horarios</button>
                        <button class="chat-option-btn" onclick="selectOption('precios')">💰 Información de Precios</button>
                        <button class="chat-option-btn" onclick="selectOption('garantia')">🛡️ Garantías y Políticas</button>
                        <button class="chat-option-btn" onclick="selectOption('agendar')">📅 Agendar una Cita</button>
                        <button class="chat-option-btn" onclick="selectOption('contacto')">📞 Información de Contacto</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Chatbot Toggle Button -->
    <button class="chatbot-toggle" onclick="toggleChatbot()" title="Abrir Chatbot" id="chatbotToggle">
        💬
    </button>

    <script>
        // Chatbot functionality
        const serviceTypes = <?= json_encode($serviceTypes) ?>;
        let conversationState = 'initial';
        let selectedService = null;
        let appointmentData = {
            service: null,
            date: null,
            time: null
        };

        function toggleChatbot() {
            const chatbotWindow = document.getElementById('chatbotWindow');
            const chatbotToggle = document.getElementById('chatbotToggle');
            
            if (chatbotWindow.classList.contains('active')) {
                chatbotWindow.classList.remove('active');
                chatbotToggle.classList.remove('hidden');
            } else {
                chatbotWindow.classList.add('active');
                chatbotToggle.classList.add('hidden');
                scrollChatToBottom();
            }
        }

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
                    window.location.href = 'index.php?page=register&service=' + (selectedService ? selectedService.id : '');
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
                    <div class="chat-register-prompt" style="margin-top: 1rem;">
                        <p>⚠️ Para agendar tu cita, necesitas tener una cuenta en nuestro sistema.</p>
                        <p style="font-size: 0.85rem; margin-top: 0.5rem;">Esto nos permite:</p>
                        <ul style="font-size: 0.85rem; margin: 0.5rem 0; padding-left: 1.5rem;">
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
            messageDiv.className = 'chat-message user';
            messageDiv.innerHTML = `
                <div class="message-avatar">👤</div>
                <div class="message-content">${text}</div>
            `;
            messagesDiv.appendChild(messageDiv);
            scrollChatToBottom();
        }

        function addBotMessage(html, options = []) {
            const messagesDiv = document.getElementById('chatMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = 'chat-message bot';
            
            let optionsHtml = '';
            if (options.length > 0) {
                optionsHtml = '<div class="chat-options-container">';
                options.forEach(opt => {
                    if (opt.action === 'login') {
                        const serviceParam = selectedService ? '&service=' + selectedService.id : '';
                        optionsHtml += `<a href="index.php?page=login${serviceParam}" class="chat-option-btn" style="text-decoration: none; display: block;">${opt.text}</a>`;
                    } else if (opt.action === 'register') {
                        const serviceParam = selectedService ? '&service=' + selectedService.id : '';
                        optionsHtml += `<a href="index.php?page=register${serviceParam}" class="chat-option-btn" style="text-decoration: none; display: block;">${opt.text}</a>`;
                    } else if (opt.action === 'select_service') {
                        optionsHtml += `<button class="chat-option-btn" onclick="selectService(${opt.serviceId}, '${opt.serviceName.replace(/'/g, "\\'")}')">${opt.text}</button>`;
                    } else {
                        optionsHtml += `<button class="chat-option-btn" onclick="selectOption('${opt.action}')">${opt.text}</button>`;
                    }
                });
                optionsHtml += '</div>';
            }
            
            messageDiv.innerHTML = `
                <div class="message-avatar">🤖</div>
                <div class="message-content">${html}${optionsHtml}</div>
            `;
            messagesDiv.appendChild(messageDiv);
            scrollChatToBottom();
        }

        function showTyping() {
            const messagesDiv = document.getElementById('chatMessages');
            const typingDiv = document.createElement('div');
            typingDiv.className = 'chat-message bot';
            typingDiv.id = 'typingIndicator';
            typingDiv.innerHTML = `
                <div class="message-avatar">🤖</div>
                <div class="chat-typing-indicator">
                    <div class="chat-typing-dot"></div>
                    <div class="chat-typing-dot"></div>
                    <div class="chat-typing-dot"></div>
                </div>
            `;
            messagesDiv.appendChild(typingDiv);
            scrollChatToBottom();
        }

        function hideTyping() {
            const typing = document.getElementById('typingIndicator');
            if (typing) {
                typing.remove();
            }
        }

        function scrollChatToBottom() {
            const messagesDiv = document.getElementById('chatMessages');
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        }
    </script>
</body>
</html>

