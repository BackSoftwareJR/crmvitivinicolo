<?php
/**
 * API Endpoint - Get Single User
 * Restituisce i dati di un singolo utente
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è admin
require_admin_login();

// Imposta header JSON
header('Content-Type: application/json');

try {
    // Ottieni ID utente dalla query string
    $user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    // Validazione ID
    if ($user_id <= 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'ID utente non valido'
        ]);
        exit;
    }
    
    // Ottieni utente
    $user = get_user_by_id($user_id);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Utente non trovato'
        ]);
        exit;
    }
    
    // Log della richiesta
    log_performance('api_get_user', 'success', json_encode([
        'user_id' => $user_id
    ]));
    
    // Restituisci risposta
    echo json_encode([
        'success' => true,
        'user' => $user
    ]);
    
} catch (Exception $e) {
    // Log dell'errore
    log_system_error('api_error', 'Errore API get_user: ' . $e->getMessage(), $e->getTraceAsString());
    
    // Restituisci errore
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore interno del server',
        'error' => ENVIRONMENT === 'development' ? $e->getMessage() : null
    ]);
} 