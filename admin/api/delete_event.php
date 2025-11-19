<?php
/**
 * API Delete Event - Elimina un evento
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/admin/models/EventModel.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorizzato']);
    exit;
}

// Imposta header JSON
header('Content-Type: application/json');

// Verifica metodo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
    exit;
}

try {
    // Leggi dati dal FormData
    $action = $_POST['action'] ?? '';
    $event_id = (int)($_POST['event_id'] ?? 0);
    
    if ($action !== 'delete_event') {
        throw new Exception('Azione non valida');
    }
    
    if (!$event_id) {
        throw new Exception('ID evento mancante');
    }
    
    // Verifica che l'evento esista
    $event = EventModel::getEvent($event_id);
    if (!$event) {
        throw new Exception('Evento non trovato');
    }
    
    $user_id = $_SESSION['cantina_user_id'];
    $user_name = $_SESSION['cantina_user_name'];
    
    // Elimina l'evento usando il modello
    $result = EventModel::deleteEvent($event_id);
    
    if (!$result) {
        throw new Exception('Errore durante l\'eliminazione dell\'evento');
    }
    
    // Log dell'azione
    $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                VALUES (?, 'event_deleted', ?, ?, ?, ?)";
    
    $details = "Evento #$event_id eliminato - " . $event['title'];
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    db_prepared_query($log_sql, 'issss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
    
    echo json_encode(['success' => true, 'message' => 'Evento eliminato con successo']);
    
} catch (Exception $e) {
    // Log dell'errore
    if (isset($user_id)) {
        $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                    VALUES (?, 'event_delete_error', ?, ?, ?, ?)";
        
        $details = "Errore eliminazione evento: " . $e->getMessage();
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        db_prepared_query($log_sql, 'issss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
    }
    
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?> 