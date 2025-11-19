<?php
/**
 * API Endpoint - Verifica Status Newsletter
 * 
 * Controlla se un'email è già iscritta alla newsletter
 * Risponde con un JSON indicando lo stato
 */

header('Content-Type: application/json');

define('BASEPATH', dirname(dirname(__DIR__)));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

// Avvia la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

try {
    // Verifica che sia una richiesta POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode([
            'success' => false,
            'message' => 'Metodo non consentito'
        ]);
        exit;
    }
    
    // Ottieni i dati dalla richiesta
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['email']) || empty($input['email'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Email non fornita'
        ]);
        exit;
    }
    
    $email = strtolower(trim($input['email']));
    
    // Valida formato email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'success' => false,
            'message' => 'Email non valida'
        ]);
        exit;
    }
    
    // Query per verificare se l'utente esiste ed è iscritto alla newsletter
    $sql = "SELECT newsletter_consent 
            FROM users 
            WHERE email = '" . db_escape($email) . "' 
            LIMIT 1";
    
    $result = db_fetch_assoc($sql);
    
    if ($result) {
        // Utente trovato, verifica lo stato newsletter
        $is_subscribed = (int)$result['newsletter_consent'] === 1;
        
        echo json_encode([
            'success' => true,
            'is_subscribed' => $is_subscribed,
            'message' => $is_subscribed ? 'Già iscritto alla newsletter' : 'Non iscritto'
        ]);
    } else {
        // Utente non trovato, può iscriversi
        echo json_encode([
            'success' => true,
            'is_subscribed' => false,
            'message' => 'Email non presente nel sistema'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Errore check newsletter status: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Errore nel controllo dello stato newsletter'
    ]);
}

