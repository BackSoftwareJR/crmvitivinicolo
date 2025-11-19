<?php
/**
 * Logout Cantina - Gestisce il logout degli utenti cantina
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Log dell'azione di logout
if (isset($_SESSION['cantina_user_id'])) {
    $user_name = $_SESSION['cantina_user_name'] ?? 'Unknown';
    $user_email = $_SESSION['cantina_user_email'] ?? 'Unknown';
    $user_role = $_SESSION['cantina_user_role'] ?? 'Unknown';
    $logout_time = date('Y-m-d H:i:s');
    
    // Log del logout - Passa NULL per user_id e include dettagli cantina
    $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                VALUES (NULL, 'cantina_logout', ?, ?, ?, ?)";
    
    $details = "Logout cantina - Utente: $user_name ($user_email) - Ruolo: $user_role";
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    db_prepared_query($log_sql, 'ssss', [$details, $ip_address, $user_agent, $logout_time]);
}

// Distrugge la sessione cantina
unset($_SESSION['cantina_user_id']);
unset($_SESSION['cantina_user_email']);
unset($_SESSION['cantina_user_name']);
unset($_SESSION['cantina_user_role']);

// Reindirizza alla pagina di login cantina
header('Location: cantina_login.php?message=logout_success');
exit;
?> 