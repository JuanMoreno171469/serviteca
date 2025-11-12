<?php
class Auth {
    private static $pdo = null;
    
    public static function init() {
        if (self::$pdo === null) {
            self::$pdo = Database::getConnection();
        }
    }
    
    /**
     * Start session
     */
    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        self::startSession();
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Get current user information
     */
    public static function getUser() {
        self::startSession();
        if (!self::isLoggedIn()) {
            return null;
        }
        return [
            'id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'] ?? '',
            'role' => $_SESSION['role'] ?? '',
            'role_id' => $_SESSION['role_id'] ?? null,
            'name' => $_SESSION['name'] ?? ''
        ];
    }
    
    /**
     * Get user role name
     */
    public static function getRole() {
        $user = self::getUser();
        return $user ? $user['role'] : null;
    }
    
    /**
     * Get user role ID
     */
    public static function getRoleId() {
        $user = self::getUser();
        return $user ? ($user['role_id'] ?? null) : null;
    }
    
    /**
     * Check if user has admin role
     */
    public static function isAdmin() {
        return self::getRole() === 'admin';
    }
    
    /**
     * Check if user has mecanico role
     */
    public static function isMecanico() {
        return self::getRole() === 'mecanico';
    }
    
    /**
     * Check if user has cliente role
     */
    public static function isCliente() {
        return self::getRole() === 'cliente';
    }
    
    /**
     * Login user
     */
    public static function login($username, $password) {
        self::init();
        self::startSession();
        
        // Validar entrada
        if (empty($username) || empty($password)) {
            error_log("Login error: Username or password empty");
            return false;
        }
        
        try {
            // Primero intentar con LEFT JOIN (nuevo sistema con roles)
            $user = null;
            try {
                $stmt = self::$pdo->prepare("
                    SELECT u.id, u.username, u.password, u.name, u.role_id, 
                           COALESCE(r.name, u.role) as role
                    FROM users u
                    LEFT JOIN roles r ON u.role_id = r.id
                    WHERE u.username = ?
                ");
                $stmt->execute([$username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                // Si falla el LEFT JOIN (tabla roles no existe), usar consulta simple
                error_log("Login: LEFT JOIN failed, trying simple query: " . $e->getMessage());
                $stmt = self::$pdo->prepare("
                    SELECT id, username, password, name, role_id, role
                    FROM users
                    WHERE username = ?
                ");
                $stmt->execute([$username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            if (!$user) {
                error_log("Login error: User not found - username: " . $username);
                return false;
            }
            
            // Verificar contraseña
            if (empty($user['password'])) {
                error_log("Login error: User has no password hash - username: " . $username);
                return false;
            }
            
            $passwordValid = password_verify($password, $user['password']);
            
            if (!$passwordValid) {
                error_log("Login error: Invalid password for username: " . $username);
                return false;
            }
            
            // Login exitoso - establecer sesión
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'] ?? 'cliente'; // Fallback to cliente
            $_SESSION['role_id'] = $user['role_id'] ?? 3; // Fallback to cliente role_id
            $_SESSION['name'] = $user['name'];
            
            error_log("Login success: username: " . $username . ", role: " . ($user['role'] ?? 'cliente'));
            return true;
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            error_log("Login error trace: " . $e->getTraceAsString());
            return false;
        }
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        self::startSession();
        $_SESSION = array();
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        session_destroy();
    }
    
    /**
     * Require login
     */
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: index.php?page=login');
            exit;
        }
    }
    
    /**
     * Require admin role
     */
    public static function requireAdmin() {
        self::requireLogin();
        if (!self::isAdmin()) {
            header('Location: index.php?page=dashboard&error=access_denied');
            exit;
        }
    }
    
    /**
     * Check if current page requires admin
     */
    public static function canAccess($page) {
        self::startSession();
        
        // Pages accessible to everyone (when logged in)
        $publicPages = ['citas', 'historial', 'mis_vehiculos'];
        
        // Pages that require admin role
        $adminPages = ['dashboard', 'clientes', 'cliente', 'accion', 'usuarios', 'roles'];
        
        // Pages that require cliente role (can only see their own data)
        $clientePages = ['historial', 'mis_vehiculos'];
        
        // Check if logged in
        if (!self::isLoggedIn()) {
            return false;
        }
        
        // Clientes cannot access dashboard
        if ($page === 'dashboard' && self::isCliente()) {
            return false;
        }
        
        // Check if page requires admin
        if (in_array($page, $adminPages) && !self::isAdmin()) {
            return false;
        }
        
        // Clientes can only access their own history
        if (in_array($page, $clientePages) && self::isCliente()) {
            return true; // Clientes can access historial
        }
        
        return true;
    }
    
    /**
     * Generate password hash (for initial setup)
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}

