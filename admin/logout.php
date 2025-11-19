<?php
/**
 * CRM Viti - Admin Logout
 * 
 * Gestisce il logout degli amministratori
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
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $logout_time = date('Y-m-d H:i:s');
    
    // Log del logout
    $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                VALUES (?, 'logout', 'Admin logout', ?, ?, ?)";
    
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    db_prepared_query($log_sql, 'isss', [$user_id, $ip_address, $user_agent, $logout_time]);
}

// Esegue il logout
logout_user();

// Reindirizza alla pagina di login admin
header('Location: login.php?message=logout_success');
exit;
?> 