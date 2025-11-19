<?php
/**
 * API - Reset User Password
 * Imposta direttamente una nuova password per un utente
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

// Verifica autenticazione cantina e permessi admin/manager
if (!isset($_SESSION['cantina_user_id']) || !in_array($_SESSION['cantina_user_role'], ['admin', 'manager'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Non autorizzato. Solo admin e manager possono resettare password.'
    ]);
    exit;
}

header('Content-Type: application/json');

// Leggi input JSON
$input = json_decode(file_get_contents('php://input'), true);
$user_id = (int)($input['user_id'] ?? 0);
$new_password = trim($input['new_password'] ?? '');

if ($user_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID utente non valido'
    ]);
    exit;
}

if (empty($new_password)) {
    echo json_encode([
        'success' => false,
        'message' => 'Password non fornita'
    ]);
    exit;
}

if (strlen($new_password) < 6) {
    echo json_encode([
        'success' => false,
        'message' => 'La password deve essere di almeno 6 caratteri'
    ]);
    exit;
}

try {
    $conn = db_connect();
    
    // Verifica che l'utente esista
    $check_sql = "SELECT id, email, first_name, last_name FROM users WHERE id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Utente non trovato'
        ]);
        exit;
    }
    
    $user = $result->fetch_assoc();
    
    // Hash della nuova password
    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Aggiorna la password nel database e azzera eventuali token di reset esistenti
    $update_sql = "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param('si', $password_hash, $user_id);
    
    if ($stmt->execute()) {
        // Log dell'azione
        $log_message = sprintf(
            "[%s] Admin %s (ID: %d) ha impostato una nuova password per l'utente %s %s (ID: %d, Email: %s)",
            date('Y-m-d H:i:s'),
            $_SESSION['cantina_user_name'],
            $_SESSION['cantina_user_id'],
            $user['first_name'],
            $user['last_name'],
            $user_id,
            $user['email']
        );
        error_log($log_message . "\n", 3, dirname(__DIR__) . '/logs/password_resets.log');
        
        echo json_encode([
            'success' => true,
            'message' => 'Password aggiornata con successo'
        ]);
    } else {
        throw new Exception('Errore durante l\'aggiornamento della password nel database');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore durante l\'aggiornamento della password',
        'error' => $e->getMessage()
    ]);
}

