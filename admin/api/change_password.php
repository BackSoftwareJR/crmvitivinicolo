<?php
/**
 * API Endpoint - Change User Password
 * Cambia la password di un utente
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

// Verifica metodo HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Metodo non consentito'
    ]);
    exit;
}

try {
    // Ottieni dati dal form
    $user_id = (int)($_POST['user_id'] ?? 0);
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validazione dati
    $errors = [];
    
    if ($user_id <= 0) {
        $errors[] = 'ID utente non valido';
    }
    
    if (empty($new_password)) {
        $errors[] = 'La nuova password è obbligatoria';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'La password deve essere di almeno 6 caratteri';
    }
    
    if (empty($confirm_password)) {
        $errors[] = 'La conferma password è obbligatoria';
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = 'Le password non coincidono';
    }
    
    // Se ci sono errori, restituiscili
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Dati non validi',
            'errors' => $errors
        ]);
        exit;
    }
    
    // Verifica che l'utente esista
    $existing_user = get_user_by_id($user_id);
    if (!$existing_user) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Utente non trovato'
        ]);
        exit;
    }
    
    // Cambia password
    $result = change_user_password($user_id, $new_password);
    
    if (!$result['success']) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $result['message']
        ]);
        exit;
    }
    
    // Log del cambio password
    log_performance('api_change_password', 'success', json_encode([
        'user_id' => $user_id,
        'email' => $existing_user['email']
    ]));
    
    // Restituisci risposta
    echo json_encode([
        'success' => true,
        'message' => 'Password cambiata con successo'
    ]);
    
} catch (Exception $e) {
    // Log dell'errore
    log_system_error('api_error', 'Errore API change_password: ' . $e->getMessage(), $e->getTraceAsString());
    
    // Restituisci errore
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore interno del server',
        'error' => ENVIRONMENT === 'development' ? $e->getMessage() : null
    ]);
} 