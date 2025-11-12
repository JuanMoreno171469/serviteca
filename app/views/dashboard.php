<?php
// Detectar tipo de base de datos
$cfg = require __DIR__ . '/../../config/config.php';
$dbType = $cfg['db_type'] ?? 'mysql';

// KPIs
$today = date('Y-m-d');
$month = date('Y-m');

if ($dbType === 'mysql') {
    $kpi_income_today = $pdo->query("SELECT FORMAT(COALESCE(SUM(cost),0), 0) as total FROM services WHERE date = '$today'")->fetchColumn();
    $kpi_income_month = $pdo->query("SELECT FORMAT(COALESCE(SUM(cost),0), 0) as total FROM services WHERE DATE_FORMAT(date, '%Y-%m') = '$month'")->fetchColumn();
    $kpi_new_customers = $pdo->query("SELECT COUNT(*) FROM customers WHERE DATE_FORMAT((SELECT MIN(date) FROM services s JOIN vehicles v ON s.vehicle_id=v.id WHERE v.customer_id=customers.id), '%Y-%m') = '$month'")->fetchColumn();
    $kpi_pending = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='pendiente' AND date >= '$today'")->fetchColumn();
    
    // Bar data: services per month (last 6 months)
    $rows = $pdo->query("
      SELECT DATE_FORMAT(date, '%Y-%m') as ym, COUNT(*) c
      FROM services
      WHERE date >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 5 MONTH)
      GROUP BY ym
      ORDER BY ym
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Pie data: service type breakdown (this month)
    $rows2 = $pdo->query("
      SELECT st.name, COUNT(*) c
      FROM services s
      JOIN service_types st ON st.id = s.service_type_id
      WHERE DATE_FORMAT(s.date, '%Y-%m') = '$month'
      GROUP BY st.name
      ORDER BY c DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $kpi_income_today = $pdo->query("SELECT printf('%.0f', COALESCE(SUM(cost),0)) as total FROM services WHERE date = '$today'")->fetchColumn();
    $kpi_income_month = $pdo->query("SELECT printf('%.0f', COALESCE(SUM(cost),0)) as total FROM services WHERE strftime('%Y-%m', date) = '$month'")->fetchColumn();
    $kpi_new_customers = $pdo->query("SELECT COUNT(*) FROM customers WHERE id IN (SELECT id FROM customers WHERE 1) AND strftime('%Y-%m', (SELECT MIN(date) FROM services s JOIN vehicles v ON s.vehicle_id=v.id WHERE v.customer_id=customers.id)) = '$month'")->fetchColumn();
    $kpi_pending = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='pendiente' AND date >= '$today'")->fetchColumn();
    
    // Bar data: services per month (last 6 months)
    $rows = $pdo->query("
      WITH m AS (
        SELECT date(substr(date('now','start of month','-5 months'),1,7) || '-01') as start
      )
      SELECT strftime('%Y-%m', date) as ym, COUNT(*) c
      FROM services
      WHERE date >= date('now','start of month','-5 months')
      GROUP BY ym
      ORDER BY ym
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Pie data: service type breakdown (this month)
    $rows2 = $pdo->query("
      SELECT st.name, COUNT(*) c
      FROM services s
      JOIN service_types st ON st.id = s.service_type_id
      WHERE strftime('%Y-%m', s.date) = '$month'
      GROUP BY st.name
      ORDER BY c DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

$bar_labels = array_map(fn($r)=>$r['ym'], $rows);
$bar_data = array_map(fn($r)=>(int)$r['c'], $rows);
$pie_labels = array_map(fn($r)=>$r['name'], $rows2);
$pie_data = array_map(fn($r)=>(int)$r['c'], $rows2);
?>
<!-- Hero Section -->
<div class="card" style="background: #DC143C; color: #FFFFFF; text-align: center; padding: 40px; border: 3px solid #000000;">
    <div style="font-size: 48px; margin-bottom: 15px;">🔧</div>
    <h1 style="font-family: 'Orbitron', monospace; font-size: 36px; margin-bottom: 10px; text-shadow: 0 0 20px rgba(0, 0, 0, 0.5);">
        SERVITECA PREMIUM
    </h1>
    <p style="font-size: 18px; opacity: 0.95; margin-bottom: 20px;">
        Sistema de gestión automotriz de última generación
    </p>
    <div style="display: flex; justify-content: center; gap: 15px; flex-wrap: wrap;">
        <a href="?page=citas" class="btn" style="background: #FFFFFF; color: #DC143C; border: 2px solid #FFFFFF;">
            📅 Ver Citas
        </a>
        <a href="?page=clientes" class="btn" style="background: #FFFFFF; color: #DC143C; border: 2px solid #FFFFFF;">
            👥 Clientes
        </a>
    </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2 style="display: flex; align-items: center; gap: 10px; margin-bottom: 25px; color: #000000;">
        📊 Panel de Control
    </h2>
    <div class="kpis">
      <div class="kpi">
        <div style="font-size: 24px; margin-bottom: 5px;">💰</div>
        <div class="small">Ingresos Hoy</div>
        <div style="font-size:28px;font-weight:700;color:#DC143C">$<?= number_format($kpi_income_today,0,',','.') ?></div>
      </div>
      <div class="kpi">
        <div style="font-size: 24px; margin-bottom: 5px;">🏦</div>
        <div class="small">Ingresos del Mes</div>
        <div style="font-size:28px;font-weight:700;color:#DC143C">$<?= number_format($kpi_income_month,0,',','.') ?></div>
      </div>
      <div class="kpi">
        <div style="font-size: 24px; margin-bottom: 5px;">👥</div>
        <div class="small">Clientes Nuevos</div>
        <div style="font-size:28px;font-weight:700;color:#DC143C"><?= (int)$kpi_new_customers ?></div>
      </div>
      <div class="kpi">
        <div style="font-size: 24px; margin-bottom: 5px;">⏰</div>
        <div class="small">Servicios Pendientes</div>
        <div style="font-size:28px;font-weight:700;color:#DC143C"><?= (int)$kpi_pending ?></div>
      </div>
    </div>
  </div>
  
  <div class="card">
    <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px; color: #000000;">
        📈 Estadísticas de Servicios
    </h3>
    <div class="chart-container" style="background: #FFFFFF; padding: 15px; border-radius: 10px; margin-bottom: 15px; border: 2px solid #DC143C;">
        <canvas id="bar"></canvas>
    </div>
    <div style="text-align: center; color: #000000; opacity: 0.7; font-size: 14px;">
        Servicios realizados en los últimos 6 meses
    </div>
  </div>
</div>
<div class="grid grid-2">
  <div class="card">
    <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px; color: #000000;">
        🥧 Servicios por Tipo
    </h3>
    <div class="chart-container" style="background: #FFFFFF; padding: 15px; border-radius: 10px; margin-bottom: 15px; border: 2px solid #DC143C;">
        <canvas id="pie"></canvas>
    </div>
    <div style="text-align: center; color: #000000; opacity: 0.7; font-size: 14px;">
        Distribución de servicios del mes actual
    </div>
  </div>
  
  <div class="card">
    <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px; color: #000000;">
        🚗 Próximas Citas
    </h3>
    <div style="max-height: 400px; overflow-y: auto;">
        <table class="table">
            <thead>
                <tr>
                    <th>📅 Fecha</th>
                    <th>⏰ Hora</th>
                    <th>👤 Cliente</th>
                    <th>🚗 Vehículo</th>
                    <th>🔧 Servicio</th>
                    <th>📊 Estado</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $stmt = $pdo->query("
                SELECT a.*, c.name as customer, v.plate, st.name as service_name
                FROM appointments a
                JOIN customers c ON c.id = a.customer_id
                JOIN vehicles v ON v.id = a.vehicle_id
                JOIN service_types st ON st.id = a.service_type_id
                WHERE date >= date('now')
                ORDER BY date, time
                LIMIT 8
            ");
            $hasAppointments = false;
            foreach ($stmt as $r) {
                $hasAppointments = true;
                $badge = $r['status']=='pendiente'?'pending':($r['status']=='en curso'?'progress':'done');
                $icon = $r['status']=='pendiente'?'⏰':($r['status']=='en curso'?'🔧':'✅');
                echo '<tr style="transition: all 0.3s ease;" onmouseover="this.style.backgroundColor=\'rgba(220, 20, 60, 0.1)\'" onmouseout="this.style.backgroundColor=\'transparent\'">
                    <td>'.htmlspecialchars($r['date']).'</td>
                    <td>'.htmlspecialchars($r['time']).'</td>
                    <td><a href="?page=cliente&id='.$r['customer_id'].'" style="color: #DC143C; font-weight: 600;">'.htmlspecialchars($r['customer']).'</a></td>
                    <td style="font-weight: 600;">'.htmlspecialchars($r['plate']).'</td>
                    <td>'.htmlspecialchars($r['service_name']).'</td>
                    <td><span class="badge '.$badge.'">'.$icon.' '.htmlspecialchars($r['status']).'</span></td>
                </tr>';
            }
            if (!$hasAppointments) {
                echo '<tr><td colspan="6" style="text-align: center; padding: 30px; color: #000000; opacity: 0.7;">
                    <div style="font-size: 48px; margin-bottom: 15px;">📅</div>
                    <div>No hay citas programadas próximamente</div>
                    <div style="margin-top: 10px;">
                        <a href="?page=citas" class="btn">Ver Calendario</a>
                    </div>
                </td></tr>';
            }
            ?>
            </tbody>
        </table>
    </div>
    <?php if ($hasAppointments): ?>
    <div style="text-align: center; margin-top: 15px; padding-top: 15px; border-top: 2px solid #DC143C;">
        <a href="?page=citas" class="btn">📅 Ver Todas las Citas</a>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Sección de acceso rápido -->
<div class="card" style="margin-top: 30px;">
    <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px; color: #000000;">
        ⚡ Acceso Rápido
    </h3>
    <div class="grid grid-4">
        <a href="?page=citas" class="btn" style="display: flex; flex-direction: column; align-items: center; padding: 20px; text-decoration: none; height: auto;">
            <div style="font-size: 32px; margin-bottom: 10px;">📅</div>
            <div style="font-weight: 600;">Gestionar Citas</div>
            <div style="font-size: 12px; opacity: 0.8; margin-top: 5px;">Ver y administrar calendario</div>
        </a>
        
        <a href="?page=clientes" class="btn secondary" style="display: flex; flex-direction: column; align-items: center; padding: 20px; text-decoration: none; height: auto;">
            <div style="font-size: 32px; margin-bottom: 10px;">👥</div>
            <div style="font-weight: 600;">Clientes</div>
            <div style="font-size: 12px; opacity: 0.8; margin-top: 5px;">Administrar base de datos</div>
        </a>
        
        <button onclick="openModal('quickStatsModal')" class="btn" style="display: flex; flex-direction: column; align-items: center; padding: 20px; border: none; height: auto;">
            <div style="font-size: 32px; margin-bottom: 10px;">📊</div>
            <div style="font-weight: 600;">Estadísticas</div>
            <div style="font-size: 12px; opacity: 0.8; margin-top: 5px;">Ver métricas detalladas</div>
        </button>
        
        <button onclick="alert('🚧 Funcionalidad en desarrollo')" class="btn success" style="display: flex; flex-direction: column; align-items: center; padding: 20px; border: none; height: auto;">
            <div style="font-size: 32px; margin-bottom: 10px;">⚙️</div>
            <div style="font-weight: 600;">Configuración</div>
            <div style="font-size: 12px; opacity: 0.8; margin-top: 5px;">Ajustes del sistema</div>
        </button>
    </div>
</div>

<!-- Modal de estadísticas rápidas -->
<div id="quickStatsModal" class="modal">
    <div class="content">
        <h3 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px; color: #000000;">
            📊 Estadísticas Detalladas
        </h3>
        <div class="grid grid-2" style="gap: 15px;">
            <div style="background: #FFFFFF; padding: 15px; border-radius: 10px; border: 2px solid #DC143C;">
                <h4 style="margin-bottom: 10px; color: #DC143C;">💰 Ingresos</h4>
                <p style="color: #000000;"><strong>Hoy:</strong> $<?= number_format($kpi_income_today,0,',','.') ?></p>
                <p style="color: #000000;"><strong>Este mes:</strong> $<?= number_format($kpi_income_month,0,',','.') ?></p>
            </div>
            <div style="background: #FFFFFF; padding: 15px; border-radius: 10px; border: 2px solid #DC143C;">
                <h4 style="margin-bottom: 10px; color: #DC143C;">👥 Clientes</h4>
                <p style="color: #000000;"><strong>Nuevos este mes:</strong> <?= (int)$kpi_new_customers ?></p>
                <p style="color: #000000;"><strong>Total:</strong> <?= $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn() ?></p>
            </div>
            <div style="background: #FFFFFF; padding: 15px; border-radius: 10px; border: 2px solid #DC143C;">
                <h4 style="margin-bottom: 10px; color: #DC143C;">⏰ Citas</h4>
                <p style="color: #000000;"><strong>Pendientes:</strong> <?= (int)$kpi_pending ?></p>
                <p style="color: #000000;"><strong>Total este mes:</strong> <?= count($appts ?? []) ?></p>
            </div>
            <div style="background: #FFFFFF; padding: 15px; border-radius: 10px; border: 2px solid #DC143C;">
                <h4 style="margin-bottom: 10px; color: #DC143C;">✅ Completadas</h4>
                <p style="color: #000000;"><strong>Este mes:</strong> <?php 
                if ($dbType === 'mysql') {
                    echo $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='finalizada' AND DATE_FORMAT(date, '%Y-%m') = '".date('Y-m')."'")->fetchColumn();
                } else {
                    echo $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='finalizada' AND strftime('%Y-%m', date) = '".date('Y-m')."'")->fetchColumn();
                }
                ?></p>
            </div>
        </div>
        <div style="text-align: center; margin-top: 20px;">
            <button class="btn secondary" onclick="closeModal('quickStatsModal')">Cerrar</button>
        </div>
    </div>
</div>
<script>
const barLabels = <?= json_encode($bar_labels) ?>;
const barData = <?= json_encode($bar_data) ?>;
const pieLabels = <?= json_encode($pie_labels) ?>;
const pieData = <?= json_encode($pie_data) ?>;

// Función para ajustar tamaño de canvas responsivo
function resizeCanvas(canvas, isBarChart = false) {
    const container = canvas.parentElement;
    const containerWidth = container.offsetWidth - 30; // Restar padding
    const isMobile = window.innerWidth <= 768;
    const isTablet = window.innerWidth > 768 && window.innerWidth <= 1024;
    
    let width, height;
    
    if (isMobile) {
        width = Math.min(containerWidth, 300);
        height = isBarChart ? 180 : 200;
    } else if (isTablet) {
        width = Math.min(containerWidth, 400);
        height = isBarChart ? 220 : 250;
    } else {
        width = Math.min(containerWidth, 520);
        height = isBarChart ? 220 : 280;
    }
    
    // Establecer dimensiones del canvas
    canvas.width = width;
    canvas.height = height;
    canvas.style.width = width + 'px';
    canvas.style.height = height + 'px';
}

document.addEventListener('DOMContentLoaded', function() {
    // Dibujar gráficos con animación responsiva
    setTimeout(() => {
        const barCanvas = document.getElementById('bar');
        const pieCanvas = document.getElementById('pie');
        
        if (barCanvas && pieCanvas) {
            // Ajustar tamaños
            resizeCanvas(barCanvas, true); // true para gráfica de barras
            resizeCanvas(pieCanvas, false); // false para gráfica de pie
            
            const b = barCanvas.getContext('2d');
            TinyCharts.drawBar(b, barLabels.length?barLabels:['(sin datos)'], barData.length?barData:[0]);
            
            const p = pieCanvas.getContext('2d');
            TinyCharts.drawPie(p, pieLabels.length?pieLabels:['(sin datos)'], pieData.length?pieData:[1]);
        }
    }, 500);
    
    // Redimensionar gráficas cuando cambia el tamaño de ventana
    let resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(() => {
            const barCanvas = document.getElementById('bar');
            const pieCanvas = document.getElementById('pie');
            
            if (barCanvas && pieCanvas) {
                resizeCanvas(barCanvas, true);
                resizeCanvas(pieCanvas, false);
                
                const b = barCanvas.getContext('2d');
                TinyCharts.drawBar(b, barLabels.length?barLabels:['(sin datos)'], barData.length?barData:[0]);
                
                const p = pieCanvas.getContext('2d');
                TinyCharts.drawPie(p, pieLabels.length?pieLabels:['(sin datos)'], pieData.length?pieData:[1]);
            }
        }, 150);
    });
    
    // Animaciones de entrada para KPIs
    const kpis = document.querySelectorAll('.kpi');
    kpis.forEach((kpi, index) => {
        kpi.style.opacity = '0';
        kpi.style.transform = 'translateY(20px)';
        setTimeout(() => {
            kpi.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
            kpi.style.opacity = '1';
            kpi.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Efecto de contador para números grandes
    const counters = document.querySelectorAll('.kpi div[style*="font-size:28px"]');
    counters.forEach(counter => {
        const target = parseInt(counter.textContent.replace(/[^\d]/g, ''));
        if (target > 0) {
            animateCounter(counter, target, counter.textContent.includes('$'));
        }
    });
    
    // Efectos de hover para tarjetas
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});

function animateCounter(element, target, isCurrency = false) {
    let current = 0;
    const increment = target / 60; // 1 segundo de animación
    const prefix = isCurrency ? '$' : '';
    
    const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
            current = target;
            clearInterval(timer);
        }
        
        const value = Math.floor(current);
        element.textContent = prefix + (isCurrency ? number_format(value) : value);
    }, 16);
}

function number_format(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

// Funciones de modal mejoradas
function openModal(id) {
    const modal = document.getElementById(id);
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
    
    // Animación de entrada
    const content = modal.querySelector('.content');
    content.style.transform = 'scale(0.8) translateY(-50px)';
    content.style.opacity = '0';
    
    setTimeout(() => {
        content.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        content.style.transform = 'scale(1) translateY(0)';
        content.style.opacity = '1';
    }, 10);
}

function closeModal(id) {
    const modal = document.getElementById(id);
    const content = modal.querySelector('.content');
    
    content.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
    content.style.transform = 'scale(0.8) translateY(-50px)';
    content.style.opacity = '0';
    
    setTimeout(() => {
        modal.classList.remove('show');
        document.body.style.overflow = 'auto';
    }, 300);
}

// Cerrar modal al hacer clic fuera
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        closeModal(e.target.id);
    }
});

// Efectos especiales
setInterval(() => {
    const gearIcon = document.querySelector('.nav::before');
    if (gearIcon) {
        gearIcon.style.animation = 'rotate 4s linear infinite';
    }
}, 100);

console.log('🔧 Dashboard de Serviteca cargado correctamente!');
</script>

<style>
@keyframes slideInFromLeft {
    from {
        opacity: 0;
        transform: translateX(-50px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes slideInFromRight {
    from {
        opacity: 0;
        transform: translateX(50px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.card:nth-child(odd) {
    animation: slideInFromLeft 0.6s ease-out;
}

.card:nth-child(even) {
    animation: slideInFromRight 0.6s ease-out;
}

.table tr {
    transition: all 0.3s ease;
}

.table tr:hover {
    background: rgba(220, 20, 60, 0.1) !important;
    transform: scale(1.01);
}

.btn {
    position: relative;
    overflow: hidden;
}

.btn::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 50%;
    transform: translate(-50%, -50%);
    transition: width 0.3s ease, height 0.3s ease;
}

.btn:hover::after {
    width: 300px;
    height: 300px;
}

/* Paleta de colores del landing: negro, blanco, rojo */
.card {
    background: rgba(255, 255, 255, 0.95) !important;
    border: 2px solid #DC143C !important;
    color: #000000 !important;
    backdrop-filter: blur(5px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.card h2,
.card h3 {
    color: #000000 !important;
}

.kpi {
    background: #FFFFFF !important;
    border: 2px solid #DC143C !important;
    color: #000000 !important;
}

.kpi .small {
    color: #000000 !important;
    opacity: 0.7;
}

.btn {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #DC143C !important;
}

.btn:hover {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border-color: #DC143C !important;
}

.btn.secondary {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border: 2px solid #DC143C !important;
}

.btn.secondary:hover {
    background: #DC143C !important;
    color: #FFFFFF !important;
}

.btn.success {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #DC143C !important;
}

.btn.success:hover {
    background: #FFFFFF !important;
    color: #DC143C !important;
}

.table {
    border: 2px solid #DC143C !important;
}

.table th {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 1px solid #000000 !important;
}

.table td {
    border: 1px solid #DC143C !important;
    color: #000000 !important;
}

.badge.pending {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border: 2px solid #DC143C !important;
}

.badge.progress {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border: 2px solid #DC143C !important;
}

.badge.done {
    background: #FFFFFF !important;
    color: #000000 !important;
    border: 2px solid #DC143C !important;
}

/* Background image */
body {
    background-image: url('../assets/img/background.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    background-attachment: fixed;
    min-height: 100vh;
}

/* Modal styles */
.modal {
    background: rgba(0, 0, 0, 0.7) !important;
}

.modal .content {
    background: rgba(255, 255, 255, 0.98) !important;
    border: 3px solid #DC143C !important;
    color: #000000 !important;
}

.modal .content h3 {
    color: #000000 !important;
}

.modal-close-btn {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #000000 !important;
}

.modal-close-btn:hover {
    background: #FFFFFF !important;
    color: #DC143C !important;
    border-color: #DC143C !important;
}
</style>
