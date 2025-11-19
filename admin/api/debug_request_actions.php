<?php
/**
 * Debug per request_actions.php - versione semplificata
 */

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Output buffer cleanup
if (ob_get_level()) {
    ob_clean();
}

// JSON header
header('Content-Type: application/json; charset=utf-8');

// Percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Log setup
$logFile = dirname(__DIR__) . '/logs/debug_request.log';
function debugLog($msg) {
    global $logFile;
    $entry = "[" . date('Y-m-d H:i:s') . "] $msg" . PHP_EOL;
    file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}

debugLog("=== DEBUG REQUEST START ===");

try {
    // Test 1: Caricamento configurazioni
    debugLog("Test 1: Caricamento config.php");
    require_once BASEPATH . '/src/config.php';
    debugLog("✅ config.php caricato");

    // Test 2: Caricamento database
    debugLog("Test 2: Caricamento db.php");
    require_once BASEPATH . '/src/db.php';
    debugLog("✅ db.php caricato");

    // Test 3: Test connessione database
    debugLog("Test 3: Test connessione database");
    $testQuery = "SELECT 1 as test";
    $result = db_query($testQuery);
    if ($result) {
        debugLog("✅ Database connesso");
    } else {
        debugLog("❌ Database non connesso");
    }

    // Test 4: Caricamento EmailManager
    debugLog("Test 4: Caricamento EmailManager");
    require_once BASEPATH . '/src/email/EmailManager.php';
    $emailManager = new EmailManager();
    debugLog("✅ EmailManager caricato");

    // Test 5: Input simulation
    debugLog("Test 5: Simulazione input");
    $testInput = [
        'action' => 'approve',
        'request_id' => 15 // Usa l'ID della tua richiesta di test
    ];
    debugLog("Input simulato: " . json_encode($testInput));

    // Test 6: Query test richiesta
    debugLog("Test 6: Query richiesta test");
    $check_sql = "SELECT bmr.*, eb.user_id, u.email as customer_email, u.first_name, u.last_name, e.title as experience_title
                    FROM booking_modification_requests bmr
                  JOIN experience_bookings eb ON bmr.booking_id = eb.id
                  JOIN users u ON eb.user_id = u.id
                  JOIN events e ON eb.event_id = e.id
                    WHERE bmr.id = ?";
    
    $stmt = db_prepared_query($check_sql, 'i', [$testInput['request_id']]);
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $request = $result->fetch_assoc();
        debugLog("✅ Richiesta trovata: " . $request['customer_email']);
        
        // Test 7: Preparazione dati email
        debugLog("Test 7: Preparazione dati email");
        $requestData = [
            'user_name' => $request['first_name'] . ' ' . $request['last_name'],
            'experience_title' => $request['experience_title'],
            'current_booking_date' => $request['current_booking_date'],
            'current_booking_time' => $request['current_booking_time'],
            'current_guests_count' => $request['current_guests_count'],
            'requested_booking_date' => $request['requested_booking_date'],
            'requested_booking_time' => $request['requested_booking_time'],
            'requested_guests_count' => $request['requested_guests_count'],
            'request_type' => $request['request_type'],
            'language' => 'it'
        ];
        debugLog("Dati preparati: " . json_encode($requestData));
        
        // Test 8: Test email (senza invio reale)
        debugLog("Test 8: Test preparazione email");
        // Qui non inviamo realmente, solo testiamo la preparazione
        
        // Risposta di successo
        $response = [
            'success' => true,
            'message' => 'Test completato con successo',
            'debug_info' => [
                'request_id' => $testInput['request_id'],
                'customer' => $request['first_name'] . ' ' . $request['last_name'],
                'email' => $request['customer_email'],
                'experience' => $request['experience_title']
            ]
        ];
        
    } else {
        debugLog("❌ Richiesta non trovata con ID: " . $testInput['request_id']);
        $response = [
            'success' => false,
            'message' => 'Richiesta non trovata',
            'request_id' => $testInput['request_id']
        ];
    }

} catch (Exception $e) {
    debugLog("❌ ERRORE: " . $e->getMessage());
    debugLog("Stack: " . $e->getTraceAsString());
    
    $response = [
        'success' => false,
        'message' => 'Errore durante il test: ' . $e->getMessage(),
        'error_details' => [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ];
}

debugLog("=== DEBUG REQUEST END ===");
debugLog("Risposta: " . json_encode($response));

// Invia risposta JSON
echo json_encode($response, JSON_PRETTY_PRINT);
?>
