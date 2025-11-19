<?php
/**
 * API - Segna iscritti newsletter come gestiti
 * Sposta gli utenti da "nuovi" a "gestiti"
 */

header('Content-Type: application/json');

define('BASEPATH', dirname(dirname(__DIR__)));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica autenticazione cantina (stesso controllo delle altre pagine cantina)
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Non autorizzato - Sessione cantina non trovata'
    ]);
    exit;
}

try {
    // Verifica che sia una richiesta POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Metodo non consentito'
        ]);
        exit;
    }
    
    // Ottieni i dati dalla richiesta
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['subscriber_ids']) || !is_array($input['subscriber_ids']) || empty($input['subscriber_ids'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'IDs iscritti non forniti o non validi'
        ]);
        exit;
    }
    
    $subscriber_ids = array_map('intval', $input['subscriber_ids']);
    
    // Verifica che ci siano ID validi
    if (empty($subscriber_ids)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Nessun ID valido fornito'
        ]);
        exit;
    }
    
    // Crea la query per aggiornare gli utenti
    $ids_string = implode(',', $subscriber_ids);
    
    $update_query = "
        UPDATE users 
        SET newsletter_managed = 1
        WHERE id IN ($ids_string)
        AND newsletter_consent = 1
        AND newsletter_managed = 0
    ";
    
    $result = db_query($update_query);
    
    if ($result) {
        $affected_rows = db_affected_rows();
        
        // Log dell'operazione
        $user_name = $_SESSION['cantina_user_name'] ?? 'Unknown';
        $user_id = $_SESSION['cantina_user_id'] ?? 0;
        
        error_log("Newsletter Management: User $user_name (ID: $user_id) marked $affected_rows subscribers as managed");
        
        echo json_encode([
            'success' => true,
            'message' => "$affected_rows iscritti segnati come gestiti",
            'affected_rows' => $affected_rows
        ]);
    } else {
        throw new Exception('Errore nell\'aggiornamento del database');
    }
    
} catch (Exception $e) {
    error_log("Errore mark subscribers managed: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore nell\'operazione: ' . $e->getMessage()
    ]);
}

