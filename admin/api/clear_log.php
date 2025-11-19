<?php
/**
 * API - Clear Log
 * Cancella un file di log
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

// Verifica autenticazione cantina
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Non autorizzato'
    ]);
    exit;
}

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$log_file = $input['log_file'] ?? '';

$log_files = [
    'api_debug' => 'logs/api_debug.log',
    'api_errors' => 'logs/api_errors.log',
    'password_resets' => 'logs/password_resets.log',
    'user_deletions' => 'logs/user_deletions.log'
];

if (!isset($log_files[$log_file])) {
    echo json_encode([
        'success' => false,
        'message' => 'File di log non valido'
    ]);
    exit;
}

$log_path = dirname(__DIR__) . '/' . $log_files[$log_file];

try {
    if (file_exists($log_path)) {
        file_put_contents($log_path, '');
        
        echo json_encode([
            'success' => true,
            'message' => 'Log cancellato con successo'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'File di log non trovato'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Errore durante la cancellazione del log',
        'error' => $e->getMessage()
    ]);
}

