<?php
/**
 * API Reset Password
 * 
 * Gestisce il reset della password dopo la verifica del codice
 */

// Disabilita la visualizzazione degli errori per evitare HTML nel JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Cattura gli errori PHP
set_error_handler(function($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

define('BASEPATH', dirname(__DIR__, 2));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Headers per JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Per motivi di sicurezza, mostriamo un messaggio generico
    usleep(500000); // 0.5 secondi
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
    exit;
}

try {
    // Recupera i dati
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $action = $_POST['action'] ?? '';
    $code = trim($_POST['code'] ?? '');
    
    // Debug: Log dei parametri ricevuti
    error_log("Reset Password API - Parametri ricevuti: " . json_encode([
        'email' => $email,
        'password_length' => strlen($password),
        'code' => $code,
        'action' => $action,
        'post_data' => $_POST
    ]));
    
    // Validazione
    if (empty($email) || empty($password) || empty($code) || $action !== 'reset_password') {
        $missing = [];
        if (empty($email)) $missing[] = 'email';
        if (empty($password)) $missing[] = 'password';
        if (empty($code)) $missing[] = 'code';
        if ($action !== 'reset_password') $missing[] = 'action (deve essere reset_password)';
        
        echo json_encode(['success' => false, 'error' => 'Dati mancanti: ' . implode(', ', $missing)]);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Per motivi di sicurezza, mostriamo un messaggio generico
        usleep(500000); // 0.5 secondi
        echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
        exit;
    }
    
    if (strlen($password) < 8) {
        echo json_encode(['success' => false, 'error' => 'La password deve essere di almeno 8 caratteri']);
        exit;
    }
    
    if (!preg_match('/^\d{6}$/', $code)) {
        echo json_encode(['success' => false, 'error' => 'Codice non valido']);
        exit;
    }
    
    // Verifica che l'utente esista
    $email_escaped = db_escape($email);
    $user_sql = "SELECT id, email, first_name, last_name, is_active, wine_club FROM users WHERE email = '$email_escaped'";
    $user = db_fetch_assoc($user_sql);
    
    if (!$user) {
        // Per motivi di sicurezza, mostriamo un messaggio generico
        usleep(500000); // 0.5 secondi
        echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
        exit;
    }
    
    if ($user['is_active'] != 1) {
        // Per motivi di sicurezza, mostriamo un messaggio generico
        usleep(500000); // 0.5 secondi
        echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
        exit;
    }
    
    // Verifica che ci sia un codice di reset valido
    $code_escaped = db_escape($code);
    $code_sql = "SELECT id, code, expires_at FROM login_codes 
                 WHERE email = '$email_escaped' 
                 AND code = '$code_escaped'
                 AND used_at IS NULL 
                 AND expires_at > NOW() 
                 ORDER BY created_at DESC 
                 LIMIT 1";
    $reset_code = db_fetch_assoc($code_sql);
    
    if (!$reset_code) {
        // Per motivi di sicurezza, mostriamo un messaggio generico
        usleep(500000); // 0.5 secondi
        echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
        exit;
    }
    
    // Hash della nuova password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Inizia transazione
    db_query("START TRANSACTION");
    
    try {
        // Aggiorna la password
        $user_id = $user['id'];
        $update_sql = "UPDATE users SET password = '$password_hash', updated_at = NOW() WHERE id = $user_id";
        db_query($update_sql);
        
        // Marca il codice come usato
        $code_id = $reset_code['id'];
        db_query("UPDATE login_codes SET used_at = NOW() WHERE id = $code_id");
        
        // Invalida tutti gli altri codici per questo utente
        db_query("UPDATE login_codes SET used_at = NOW() WHERE email = '$email_escaped' AND used_at IS NULL");
        
        // Log dell'operazione
        $log_details = "Password reset completato per utente: " . $user['first_name'] . " " . $user['last_name'] . " (" . $email . ")";
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                    VALUES ($user_id, 'password_reset', '$log_details', '$ip_address', '$user_agent', NOW())";
        db_query($log_sql);
        
        // Commit transazione
        db_query("COMMIT");
        
        // Determina il tipo di accesso dell'utente per il redirect
        $is_wine_club_member = isset($user['wine_club']) && $user['wine_club'] === 'iscritto';
        $has_main_access = true; // Se ha password, ha accesso principale
        
        // Determina il redirect appropriato
        $redirect_url = 'dashboard.php'; // Default
        if ($is_wine_club_member && $has_main_access) {
            // Ha accesso a entrambi - redirect al dashboard principale
            $redirect_url = 'dashboard.php';
        } elseif ($is_wine_club_member && !$has_main_access) {
            // Solo wine club - redirect al wine club
            $redirect_url = 'wine-club.php';
        } else {
            // Solo accesso principale
            $redirect_url = 'dashboard.php';
        }
        
        // Inizializza la sessione per il login automatico
        if (session_status() == PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_start();
        }
        
        // Imposta la sessione per il login automatico
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['user_role'] = $user['role'] ?? 'user';
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        $_SESSION['password_reset_success'] = true;
        $_SESSION['user_access_type'] = $is_wine_club_member ? 'wine_club' : 'main';
        
        // Invia email di conferma
        try {
            $email_data = [
                'to' => $email,
                'subject' => 'Password reimpostata con successo - ' . APP_NAME,
                'template' => 'password_reset_success',
                'data' => [
                    'user_name' => $user['first_name'] . ' ' . $user['last_name'],
                    'login_url' => BASE_URL . '/public/login.php',
                    'support_email' => 'info@josettasaffirio.com'
                ]
            ];
            
            // Qui potresti chiamare la funzione di invio email se disponibile
            // send_email($email_data);
        } catch (Exception $e) {
            // Log dell'errore email ma non bloccare il processo
            error_log("Errore invio email reset password: " . $e->getMessage());
        }
        
        // Risposta di successo
        echo json_encode([
            'success' => true,
            'message' => 'Password reimpostata con successo',
            'redirect' => $redirect_url
        ]);
        
    } catch (Exception $e) {
        // Rollback in caso di errore
        db_query("ROLLBACK");
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Errore reset password: " . $e->getMessage());
    // Per motivi di sicurezza, mostriamo un messaggio generico anche in caso di errore
    usleep(500000); // 0.5 secondi
    echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
}
?>
