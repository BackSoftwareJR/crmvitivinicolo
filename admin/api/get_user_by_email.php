<?php
/**
 * API Get User By Email
 * Restituisce i dati di un utente cercato per email
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non autorizzato']);
    exit;
}

// Imposta header JSON
header('Content-Type: application/json');

try {
    $email = isset($_GET['email']) ? trim($_GET['email']) : '';
    
    if ($email === '') {
        echo json_encode(['success' => false, 'user' => null]);
        exit;
    }
    
    // Valida formato email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'error' => 'Formato email non valido']);
        exit;
    }
    
    $email_escaped = db_escape($email);
    $user = db_fetch_assoc("SELECT id, email, first_name, last_name, phone, address, shipping_address, city, postal_code, country FROM users WHERE email = '$email_escaped' LIMIT 1");
    
    if ($user) {
        echo json_encode(['success' => true, 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'user' => null]);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

