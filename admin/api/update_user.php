<?php
/**
 * API Endpoint - Update User
 * Aggiorna i dati di un utente esistente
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
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? 'user');
    $status = trim($_POST['status'] ?? 'active');
    
    // Validazione dati
    $errors = [];
    
    if ($user_id <= 0) {
        $errors[] = 'ID utente non valido';
    }
    
    if (empty($first_name)) {
        $errors[] = 'Il nome è obbligatorio';
    }
    
    if (empty($last_name)) {
        $errors[] = 'Il cognome è obbligatorio';
    }
    
    if (empty($email)) {
        $errors[] = 'L\'email è obbligatoria';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Formato email non valido';
    }
    
    if (!in_array($role, ['user', 'admin'])) {
        $errors[] = 'Ruolo non valido';
    }
    
    if (!in_array($status, ['active', 'inactive', 'suspended'])) {
        $errors[] = 'Stato non valido';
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
    
    // Prepara dati per l'aggiornamento
    $user_data = [
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'role' => $role,
        'status' => $status
    ];
    
    // Aggiorna utente
    $result = update_user($user_id, $user_data);
    
    if (!$result['success']) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $result['message']
        ]);
        exit;
    }
    
    // Log dell'aggiornamento
    log_performance('api_update_user', 'success', json_encode([
        'user_id' => $user_id,
        'email' => $email,
        'role' => $role,
        'status' => $status
    ]));
    
    // Restituisci risposta
    echo json_encode([
        'success' => true,
        'message' => 'Utente aggiornato con successo'
    ]);
    
} catch (Exception $e) {
    // Log dell'errore
    log_system_error('api_error', 'Errore API update_user: ' . $e->getMessage(), $e->getTraceAsString());
    
    // Restituisci errore
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore interno del server',
        'error' => ENVIRONMENT === 'development' ? $e->getMessage() : null
    ]);
} 