<?php
require_once __DIR__ . '/../../lib/Auth.php';
require_once __DIR__ . '/../../lib/Database.php';
Auth::requireAdmin();

$pdo = Database::getConnection();
?>
<style>
/* Background image */
body {
    background-image: url('../../assets/img/background.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    background-attachment: fixed;
    min-height: 100vh;
}

/* Paleta de colores del landing: negro, blanco, rojo */
.card {
    background: rgba(255, 255, 255, 0.95) !important;
    border: 2px solid #DC143C !important;
    color: #000000 !important;
    backdrop-filter: blur(5px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.alert.success {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #000000 !important;
}

.alert.danger {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 2px solid #000000 !important;
}

table {
    border: 2px solid #DC143C !important;
}

table th {
    background: #DC143C !important;
    color: #FFFFFF !important;
    border: 1px solid #000000 !important;
}

table td {
    border: 1px solid #DC143C !important;
    color: #FFFFFF !important;
    background: rgba(220, 20, 60, 0.8) !important;
}

table tbody tr:hover td {
    background: rgba(220, 20, 60, 1) !important;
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

.form-group label {
    color: #000000 !important;
}

.form-group input,
.form-group select {
    background: #FFFFFF !important;
    color: #000000 !important;
    border: 2px solid #DC143C !important;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #DC143C !important;
    box-shadow: 0 0 0 3px rgba(220, 20, 60, 0.2) !important;
}

.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(5px);
}

.modal.show {
    display: flex;
}

.modal-content {
    background: rgba(255, 255, 255, 0.98) !important;
    border: 3px solid #DC143C !important;
    color: #000000 !important;
    border-radius: 20px;
    max-width: 600px;
    width: 90%;
    max-height: 90vh;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
    animation: modalSlideIn 0.3s ease-out;
}

@keyframes modalSlideIn {
    from {
        transform: scale(0.9) translateY(-20px);
        opacity: 0;
    }
    to {
        transform: scale(1) translateY(0);
        opacity: 1;
    }
}

.modal-header {
    background: #DC143C;
    color: #FFFFFF;
    padding: 25px;
    margin: 0;
    border-radius: 20px 20px 0 0;
    position: relative;
    border-bottom: 3px solid #000000;
    flex-shrink: 0;
}

.modal-header h3 {
    margin: 0;
    font-size: 22px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 12px;
}

.modal-header p {
    margin: 8px 0 0 0;
    font-size: 14px;
    opacity: 0.95;
}

.modal-close {
    position: absolute;
    top: 15px;
    right: 15px;
    background: #FFFFFF;
    color: #DC143C;
    border: 2px solid #000000;
    border-radius: 50%;
    width: 35px;
    height: 35px;
    font-size: 18px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    padding: 0;
}

.modal-close:hover {
    background: #000000;
    color: #FFFFFF;
    transform: rotate(90deg);
}

.modal-body {
    padding: 30px;
    overflow-y: auto;
    flex: 1;
}

.role-select-container {
    margin-top: 20px;
}

.role-option {
    background: #FFFFFF;
    border: 2px solid #DC143C;
    border-radius: 12px;
    padding: 15px;
    margin-bottom: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 15px;
}

.role-option:hover {
    background: rgba(220, 20, 60, 0.1);
    border-color: #000000;
    transform: translateX(5px);
}

.role-option input[type="radio"] {
    width: 20px;
    height: 20px;
    cursor: pointer;
    accent-color: #DC143C;
}

.role-option.selected {
    background: rgba(220, 20, 60, 0.15);
    border-color: #000000;
    border-width: 3px;
}

.role-option-content {
    flex: 1;
}

.role-option-title {
    font-weight: 700;
    font-size: 16px;
    color: #000000;
    margin-bottom: 5px;
    text-transform: uppercase;
}

.role-option-description {
    font-size: 13px;
    color: #000000;
    opacity: 0.8;
    line-height: 1.4;
}

.role-icon {
    font-size: 28px;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #DC143C;
    color: #FFFFFF;
    flex-shrink: 0;
}

.user-info-card {
    background: rgba(220, 20, 60, 0.1);
    border: 2px solid #DC143C;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.user-info-icon {
    font-size: 40px;
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #DC143C;
    color: #FFFFFF;
    flex-shrink: 0;
}

.user-info-text {
    flex: 1;
}

.user-info-label {
    font-size: 12px;
    color: #000000;
    opacity: 0.7;
    text-transform: uppercase;
    font-weight: 600;
    margin-bottom: 5px;
}

.user-info-value {
    font-size: 18px;
    font-weight: 700;
    color: #000000;
}

.role-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    border: 2px solid #000000;
}

.role-admin {
    background: #DC143C !important;
    color: #FFFFFF !important;
}

.role-mecanico {
    background: #000000 !important;
    color: #FFFFFF !important;
}

.role-cliente {
    background: #DC143C !important;
    color: #FFFFFF !important;
}
</style>
<?php

// Procesar acciones de usuarios
if ($_POST['action'] ?? '') {
    switch ($_POST['action']) {
        case 'cambiar_rol':
            $userId = (int)$_POST['user_id'];
            $roleId = (int)$_POST['role_id'];
            
            // Obtener nombre del rol
            $stmt = $pdo->prepare("SELECT name FROM roles WHERE id = ?");
            $stmt->execute([$roleId]);
            $role = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($role) {
                $stmt = $pdo->prepare("UPDATE users SET role_id = ?, role = ? WHERE id = ?");
                $stmt->execute([$roleId, $role['name'], $userId]);
                echo '<div class="alert success pulse">✅ Rol actualizado exitosamente</div>';
            } else {
                echo '<div class="alert danger pulse">❌ Rol no válido</div>';
            }
            break;
            
        case 'cambiar_password':
            $userId = (int)$_POST['user_id'];
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            // Validar que la contraseña no esté vacía
            if (empty($newPassword)) {
                echo '<div class="alert danger pulse">❌ La contraseña no puede estar vacía</div>';
                break;
            }
            
            // Validar que las contraseñas coincidan
            if ($newPassword !== $confirmPassword) {
                echo '<div class="alert danger pulse">❌ Las contraseñas no coinciden</div>';
                break;
            }
            
            // Validar que la contraseña tenga al menos 6 caracteres
            if (strlen($newPassword) < 6) {
                echo '<div class="alert danger pulse">❌ La contraseña debe tener al menos 6 caracteres</div>';
                break;
            }
            
            // Verificar que el usuario sea admin o mecánico
            $stmt = $pdo->prepare("SELECT role_id, role FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                echo '<div class="alert danger pulse">❌ Usuario no encontrado</div>';
                break;
            }
            
            $isAdmin = ($user['role_id'] == 1 || $user['role'] == 'admin');
            $isMechanic = ($user['role_id'] == 2 || $user['role'] == 'mecanico');
            
            if (!$isAdmin && !$isMechanic) {
                echo '<div class="alert danger pulse">❌ Solo se pueden cambiar contraseñas de usuarios administrativos (admin o mecánico)</div>';
                break;
            }
            
            // Hashear y actualizar contraseña
            try {
                $hashedPassword = Auth::hashPassword($newPassword);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $userId]);
                echo '<div class="alert success pulse">✅ Contraseña actualizada exitosamente</div>';
            } catch (Exception $e) {
                echo '<div class="alert danger pulse">❌ Error al actualizar contraseña: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
            break;
    }
}

// Obtener todos los usuarios con sus roles
$users = $pdo->query("
    SELECT u.id, u.username, u.name, u.created_at, u.role_id, 
           COALESCE(r.name, u.role) as role_name, r.description as role_description
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.id
    ORDER BY u.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Obtener todos los roles disponibles
$roles = $pdo->query("SELECT id, name, description FROM roles ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card">
    <h2 style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px; color: #000000;">
        👥 Gestión de Usuarios y Roles
    </h2>
    <p style="color: #000000; opacity: 0.7; margin-bottom: 20px;">
        Administra los usuarios del sistema y asigna roles. Solo los administradores pueden modificar roles.
    </p>
    
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #DC143C; color: #FFFFFF; border-bottom: 2px solid #000000;">
                    <th style="padding: 12px; text-align: left; font-weight: 600;">Usuario</th>
                    <th style="padding: 12px; text-align: left; font-weight: 600;">Nombre</th>
                    <th style="padding: 12px; text-align: left; font-weight: 600;">Rol Actual</th>
                    <th style="padding: 12px; text-align: left; font-weight: 600;">Fecha Registro</th>
                    <th style="padding: 12px; text-align: center; font-weight: 600;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr style="border-bottom: 1px solid #DC143C;">
                        <td style="padding: 12px; color: #FFFFFF;">
                            <strong><?= htmlspecialchars($user['username']) ?></strong>
                        </td>
                        <td style="padding: 12px; color: #FFFFFF;">
                            <?= htmlspecialchars($user['name']) ?>
                        </td>
                        <td style="padding: 12px;">
                            <span class="role-badge role-<?= htmlspecialchars($user['role_name']) ?>" style="
                                display: inline-block;
                                padding: 4px 12px;
                                border-radius: 12px;
                                font-size: 12px;
                                font-weight: 600;
                                text-transform: uppercase;
                            ">
                                <?= htmlspecialchars(strtoupper($user['role_name'] ?? 'Sin rol')) ?>
                            </span>
                            <?php if ($user['role_description']): ?>
                                <br><small style="color: #FFFFFF; opacity: 0.9; font-size: 11px; margin-top: 4px; display: block;">
                                    <?= htmlspecialchars($user['role_description']) ?>
                                </small>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 12px; color: #FFFFFF; opacity: 0.9;">
                            <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                        </td>
                        <td style="padding: 12px; text-align: center;">
                            <div style="display: flex; gap: 8px; justify-content: center; flex-wrap: wrap;">
                                <button onclick="openRoleModal(<?= $user['id'] ?>, '<?= htmlspecialchars($user['username']) ?>', <?= $user['role_id'] ?? 'null' ?>)" 
                                        class="btn secondary" style="padding: 6px 12px; font-size: 12px;">
                                    🔄 Cambiar Rol
                                </button>
                                <?php 
                                // Solo mostrar botón de cambiar contraseña para roles administrativos (admin y mecánico)
                                $isAdminRole = ($user['role_id'] == 1 || $user['role_name'] == 'admin');
                                $isMechanicRole = ($user['role_id'] == 2 || $user['role_name'] == 'mecanico');
                                if ($isAdminRole || $isMechanicRole): 
                                ?>
                                    <button onclick="openPasswordModal(<?= $user['id'] ?>, '<?= htmlspecialchars($user['username']) ?>')" 
                                            class="btn" style="padding: 6px 12px; font-size: 12px; background: #000000; color: #FFFFFF;">
                                        🔑 Cambiar Contraseña
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal para cambiar rol -->
<div id="roleModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>🔄 Cambiar Rol de Usuario</h3>
            <p>Selecciona el nuevo rol para el usuario</p>
            <button onclick="closeModal('roleModal')" class="modal-close" title="Cerrar">✕</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="roleForm">
                <input type="hidden" name="action" value="cambiar_rol">
                <input type="hidden" name="user_id" id="roleUserId">
                
                <!-- Información del usuario -->
                <div class="user-info-card">
                    <div class="user-info-icon">👤</div>
                    <div class="user-info-text">
                        <div class="user-info-label">Usuario</div>
                        <div class="user-info-value" id="roleUsernameDisplay">-</div>
                    </div>
                </div>
                
                <!-- Selección de roles con opciones visuales -->
                <div class="role-select-container">
                    <label style="display: block; font-weight: 700; font-size: 16px; color: #000000; margin-bottom: 15px;">
                        📋 Seleccionar Nuevo Rol
                    </label>
                    
                    <div id="roleOptions">
                        <?php foreach ($roles as $role): 
                            $roleIcon = $role['id'] == 1 ? '👑' : ($role['id'] == 2 ? '🔧' : '👤');
                        ?>
                            <div class="role-option" data-role-id="<?= $role['id'] ?>" onclick="selectRole(<?= $role['id'] ?>)">
                                <input type="radio" name="role_id" value="<?= $role['id'] ?>" id="role_<?= $role['id'] ?>" data-description="<?= htmlspecialchars($role['description']) ?>">
                                <div class="role-icon"><?= $roleIcon ?></div>
                                <div class="role-option-content">
                                    <div class="role-option-title"><?= htmlspecialchars(strtoupper($role['name'])) ?></div>
                                    <div class="role-option-description"><?= htmlspecialchars($role['description']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 30px; padding-top: 20px; border-top: 2px solid #DC143C;">
                    <button type="submit" class="btn" style="flex: 1; padding: 14px; font-size: 16px; font-weight: 700;">
                        ✅ Confirmar Cambio
                    </button>
                    <button type="button" onclick="closeModal('roleModal')" class="btn secondary" style="flex: 1; padding: 14px; font-size: 16px; font-weight: 700;">
                        ❌ Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para cambiar contraseña -->
<div id="passwordModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>🔑 Cambiar Contraseña</h3>
            <p>Establece una nueva contraseña para el usuario administrativo</p>
            <button onclick="closeModal('passwordModal')" class="modal-close" title="Cerrar">✕</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="passwordForm">
                <input type="hidden" name="action" value="cambiar_password">
                <input type="hidden" name="user_id" id="passwordUserId">
                
                <!-- Información del usuario -->
                <div class="user-info-card">
                    <div class="user-info-icon">👤</div>
                    <div class="user-info-text">
                        <div class="user-info-label">Usuario</div>
                        <div class="user-info-value" id="passwordUsernameDisplay">-</div>
                    </div>
                </div>
                
                <!-- Campos de contraseña -->
                <div style="margin-top: 20px;">
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; font-weight: 700; font-size: 14px; color: #000000; margin-bottom: 8px;">
                            🔒 Nueva Contraseña *
                        </label>
                        <input type="password" name="new_password" id="newPassword" required 
                               placeholder="Mínimo 6 caracteres" 
                               minlength="6"
                               style="width: 100%; padding: 12px; border: 2px solid #DC143C; border-radius: 8px; font-size: 14px; background: #FFFFFF; color: #000000;">
                        <small style="color: #000000; opacity: 0.7; font-size: 12px; margin-top: 5px; display: block;">
                            La contraseña debe tener al menos 6 caracteres
                        </small>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; font-weight: 700; font-size: 14px; color: #000000; margin-bottom: 8px;">
                            🔒 Confirmar Contraseña *
                        </label>
                        <input type="password" name="confirm_password" id="confirmPassword" required 
                               placeholder="Repite la contraseña" 
                               minlength="6"
                               style="width: 100%; padding: 12px; border: 2px solid #DC143C; border-radius: 8px; font-size: 14px; background: #FFFFFF; color: #000000;">
                    </div>
                    
                    <!-- Indicador de coincidencia de contraseñas -->
                    <div id="passwordMatch" style="display: none; padding: 10px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; font-weight: 600;"></div>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 30px; padding-top: 20px; border-top: 2px solid #DC143C;">
                    <button type="submit" class="btn" style="flex: 1; padding: 14px; font-size: 16px; font-weight: 700;">
                        ✅ Confirmar Cambio
                    </button>
                    <button type="button" onclick="closeModal('passwordModal')" class="btn secondary" style="flex: 1; padding: 14px; font-size: 16px; font-weight: 700;">
                        ❌ Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openRoleModal(userId, username, currentRoleId) {
    document.getElementById('roleUserId').value = userId;
    document.getElementById('roleUsernameDisplay').textContent = username;
    
    // Reset all role options
    document.querySelectorAll('.role-option').forEach(option => {
        option.classList.remove('selected');
        const radio = option.querySelector('input[type="radio"]');
        radio.checked = false;
    });
    
    // Select current role if exists
    if (currentRoleId) {
        const currentOption = document.querySelector(`.role-option[data-role-id="${currentRoleId}"]`);
        if (currentOption) {
            selectRole(currentRoleId);
        }
    }
    
    // Show modal
    const modal = document.getElementById('roleModal');
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
}

function selectRole(roleId) {
    // Remove selected class from all options
    document.querySelectorAll('.role-option').forEach(option => {
        option.classList.remove('selected');
        const radio = option.querySelector('input[type="radio"]');
        radio.checked = false;
    });
    
    // Add selected class to clicked option
    const selectedOption = document.querySelector(`.role-option[data-role-id="${roleId}"]`);
    if (selectedOption) {
        selectedOption.classList.add('selected');
        const radio = selectedOption.querySelector('input[type="radio"]');
        radio.checked = true;
    }
}

function openPasswordModal(userId, username) {
    document.getElementById('passwordUserId').value = userId;
    document.getElementById('passwordUsernameDisplay').textContent = username;
    
    // Limpiar campos
    document.getElementById('newPassword').value = '';
    document.getElementById('confirmPassword').value = '';
    document.getElementById('passwordMatch').style.display = 'none';
    
    // Abrir modal
    document.getElementById('passwordModal').classList.add('show');
    document.body.style.overflow = 'hidden';
    
    // Validar coincidencia de contraseñas en tiempo real
    const newPasswordInput = document.getElementById('newPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    const matchDiv = document.getElementById('passwordMatch');
    
    function checkPasswordMatch() {
        const newPass = newPasswordInput.value;
        const confirmPass = confirmPasswordInput.value;
        
        if (newPass && confirmPass) {
            if (newPass === confirmPass) {
                matchDiv.style.display = 'block';
                matchDiv.style.background = 'rgba(0, 255, 0, 0.1)';
                matchDiv.style.border = '2px solid #00AA00';
                matchDiv.style.color = '#00AA00';
                matchDiv.textContent = '✅ Las contraseñas coinciden';
            } else {
                matchDiv.style.display = 'block';
                matchDiv.style.background = 'rgba(220, 20, 60, 0.1)';
                matchDiv.style.border = '2px solid #DC143C';
                matchDiv.style.color = '#DC143C';
                matchDiv.textContent = '❌ Las contraseñas no coinciden';
            }
        } else {
            matchDiv.style.display = 'none';
        }
    }
    
    // Remover listeners previos si existen
    newPasswordInput.removeEventListener('input', checkPasswordMatch);
    confirmPasswordInput.removeEventListener('input', checkPasswordMatch);
    
    // Agregar listeners
    newPasswordInput.addEventListener('input', checkPasswordMatch);
    confirmPasswordInput.addEventListener('input', checkPasswordMatch);
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.remove('show');
    document.body.style.overflow = 'auto';
}

// Close modal when clicking outside
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        closeModal(e.target.id);
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const openModal = document.querySelector('.modal.show');
        if (openModal) {
            closeModal(openModal.id);
        }
    }
});
</script>

