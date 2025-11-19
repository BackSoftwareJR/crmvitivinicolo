<?php
/**
 * API Endpoint - Create User
 * Crea un nuovo utente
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
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? 'user');
    
    // Validazione dati
    $errors = [];
    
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
    
    if (empty($password)) {
        $errors[] = 'La password è obbligatoria';
    } elseif (strlen($password) < 6) {
        $errors[] = 'La password deve essere di almeno 6 caratteri';
    }
    
    if (!in_array($role, ['user', 'admin'])) {
        $errors[] = 'Ruolo non valido';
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
    
    // Prepara dati per la creazione
    $user_data = [
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'password' => $password,
        'role' => $role
    ];
    
    // Crea utente
    $result = create_user($user_data);
    
    if (!$result['success']) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $result['message']
        ]);
        exit;
    }
    
    // Log della creazione
    log_performance('api_create_user', 'success', json_encode([
        'user_id' => $result['user_id'],
        'email' => $email,
        'role' => $role
    ]));
    
    // Restituisci risposta
    echo json_encode([
        'success' => true,
        'message' => 'Utente creato con successo',
        'user_id' => $result['user_id']
    ]);
    
} catch (Exception $e) {
    // Log dell'errore
    log_system_error('api_error', 'Errore API create_user: ' . $e->getMessage(), $e->getTraceAsString());
    
    // Restituisci errore
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore interno del server',
        'error' => ENVIRONMENT === 'development' ? $e->getMessage() : null
    ]);
} 