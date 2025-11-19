<?php
/**
 * API - Save User Rating
 * Salva o aggiorna la valutazione di un utente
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

// Leggi input JSON
$input = json_decode(file_get_contents('php://input'), true);
$email = $input['email'] ?? '';
$score = (int)($input['score'] ?? 0);
$notes = $input['notes'] ?? '';

// Validazione
if (empty($email)) {
    echo json_encode([
        'success' => false,
        'message' => 'Email non valida'
    ]);
    exit;
}

if ($score < 0 || $score > 100) {
    echo json_encode([
        'success' => false,
        'message' => 'Il punteggio deve essere tra 0 e 100'
    ]);
    exit;
}

try {
    $conn = db_connect();
    
    // Verifica se esiste già una valutazione per questa email
    $check_sql = "SELECT id FROM user_ratings WHERE email = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Aggiorna valutazione esistente
        $rating_id = $result->fetch_assoc()['id'];
        $update_sql = "UPDATE user_ratings SET score = ?, notes = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param('isi', $score, $notes, $rating_id);
        $stmt->execute();
        
        $message = 'Valutazione aggiornata con successo';
    } else {
        // Inserisci nuova valutazione
        $insert_sql = "INSERT INTO user_ratings (email, score, notes, created_at) VALUES (?, ?, ?, NOW())";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param('sis', $email, $score, $notes);
        $stmt->execute();
        
        $message = 'Valutazione creata con successo';
    }
    
    // Log dell'azione
    $log_message = sprintf(
        "[%s] %s (ID: %d) ha %s la valutazione per %s: Score %d/100",
        date('Y-m-d H:i:s'),
        $_SESSION['cantina_user_name'],
        $_SESSION['cantina_user_id'],
        ($result->num_rows > 0 ? 'aggiornato' : 'creato'),
        $email,
        $score
    );
    error_log($log_message . "\n", 3, dirname(__DIR__) . '/logs/user_ratings.log');
    
    echo json_encode([
        'success' => true,
        'message' => $message
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore durante il salvataggio della valutazione',
        'error' => $e->getMessage()
    ]);
}

