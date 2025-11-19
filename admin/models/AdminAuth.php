<?php
/**
 * AdminAuth - Gestione autenticazione area admin
 * 
 * Gestisce login, logout, permessi e sessioni per l'area amministrativa
 */

require_once dirname(dirname(__DIR__)) . '/src/db.php';

class AdminAuth {
    
    /**
     * Verifica se l'utente è autenticato come admin/staff
     * 
     * @return bool
     */
    public static function isLoggedIn() {
        if (session_status() == PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_start();
        }
        
        return isset($_SESSION['admin_logged_in']) && 
               $_SESSION['admin_logged_in'] === true &&
               isset($_SESSION['admin_user_id']) &&
               self::hasAdminAccess($_SESSION['admin_user_id']);
    }
    
    /**
     * Verifica se l'utente ha accesso all'area admin
     * 
     * @param int $user_id
     * @return bool
     */
    public static function hasAdminAccess($user_id) {
        $user_id = (int)$user_id;
        $sql = "SELECT role, can_access_admin, is_active 
                FROM users 
                WHERE id = $user_id";
        
        $user = db_fetch_assoc($sql);
        
        if (!$user || !$user['is_active']) {
            return false;
        }
        
        return in_array($user['role'], ['admin', 'staff']) || $user['can_access_admin'];
    }
    
    /**
     * Effettua il login admin
     * 
     * @param string $email
     * @param string $password
     * @return array ['success' => bool, 'message' => string, 'user' => array|null]
     */
    public static function login($email, $password) {
        $email = strtolower(trim($email));
        $sql = "SELECT id, email, password, first_name, last_name, role, can_access_admin, is_active 
                FROM users 
                WHERE email = '$email'";
        
        $user = db_fetch_assoc($sql);
        
        if (!$user) {
            return ['success' => false, 'message' => 'Credenziali non valide', 'user' => null];
        }
        
        if (!$user['is_active']) {
            return ['success' => false, 'message' => 'Account disattivato', 'user' => null];
        }
        
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Credenziali non valide', 'user' => null];
        }
        
        if (!self::hasAdminAccess($user['id'])) {
            return ['success' => false, 'message' => 'Accesso non autorizzato', 'user' => null];
        }
        
        // Inizializza sessione admin
        if (session_status() == PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_start();
        }
        
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user_id'] = $user['id'];
        $_SESSION['admin_user_email'] = $user['email'];
        $_SESSION['admin_user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['admin_user_role'] = $user['role'];
        $_SESSION['admin_login_time'] = time();
        
        // Aggiorna ultimo accesso
        $timestamp = date('Y-m-d H:i:s');
        $update_sql = "UPDATE users SET last_login = ? WHERE id = ?";
        $stmt = db_prepared_query($update_sql, 'si', [$timestamp, $user['id']]);
        
        return ['success' => true, 'message' => 'Login effettuato', 'user' => $user];
    }
    
    /**
     * Effettua il logout admin
     */
    public static function logout() {
        if (session_status() == PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_start();
        }
        
        // Rimuove variabili admin dalla sessione
        unset($_SESSION['admin_logged_in']);
        unset($_SESSION['admin_user_id']);
        unset($_SESSION['admin_user_email']);
        unset($_SESSION['admin_user_name']);
        unset($_SESSION['admin_user_role']);
        unset($_SESSION['admin_login_time']);
        
        // Se non ci sono altre variabili di sessione, distrugge completamente
        if (empty($_SESSION)) {
            session_destroy();
        }
    }
    
    /**
     * Ottiene i dati dell'utente admin corrente
     * 
     * @return array|null
     */
    public static function getCurrentUser() {
        if (!self::isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['admin_user_id'],
            'email' => $_SESSION['admin_user_email'],
            'name' => $_SESSION['admin_user_name'],
            'role' => $_SESSION['admin_user_role']
        ];
    }
    
    /**
     * Verifica se l'utente ha un ruolo specifico
     * 
     * @param string|array $roles
     * @return bool
     */
    public static function hasRole($roles) {
        if (!self::isLoggedIn()) {
            return false;
        }
        
        $userRole = $_SESSION['admin_user_role'];
        
        if (is_string($roles)) {
            return $userRole === $roles;
        }
        
        if (is_array($roles)) {
            return in_array($userRole, $roles);
        }
        
        return false;
    }
    
    /**
     * Richiede login admin (redirect se non autenticato)
     * 
     * @param string $redirect_url
     */
    public static function requireLogin($redirect_url = '/admin/login.php') {
        if (!self::isLoggedIn()) {
            header('Location: ' . $redirect_url);
            exit;
        }
        
        // Verifica timeout sessione (2 ore)
        if (isset($_SESSION['admin_login_time']) && 
            (time() - $_SESSION['admin_login_time']) > SESSION_LIFETIME) {
            self::logout();
            header('Location: ' . $redirect_url . '?timeout=1');
            exit;
        }
        
        // Aggiorna timestamp
        $_SESSION['admin_login_time'] = time();
    }
    
    /**
     * Richiede un ruolo specifico
     * 
     * @param string|array $roles
     * @param string $redirect_url
     */
    public static function requireRole($roles, $redirect_url = '/admin/dashboard.php') {
        self::requireLogin();
        
        if (!self::hasRole($roles)) {
            header('Location: ' . $redirect_url . '?access_denied=1');
            exit;
        }
    }
    
    /**
     * Genera token CSRF per form admin
     * 
     * @return string
     */
    public static function generateCSRFToken() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['admin_csrf_token'])) {
            $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION['admin_csrf_token'];
    }
    
    /**
     * Verifica token CSRF
     * 
     * @param string $token
     * @return bool
     */
    public static function verifyCSRFToken($token) {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        return isset($_SESSION['admin_csrf_token']) && 
               hash_equals($_SESSION['admin_csrf_token'], $token);
    }
}
?> 