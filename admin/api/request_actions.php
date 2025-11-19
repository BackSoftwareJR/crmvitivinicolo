<?php
/**
 * API per gestire le azioni sulle richieste di modifica prenotazioni
 */

// Abilita error reporting per debug
error_reporting(E_ALL);
ini_set('display_errors', 0); // Non mostrare errori nel browser (interferiscono con JSON)
ini_set('log_errors', 1);

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Crea directory log se non esiste
$logDir = dirname(__DIR__) . '/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

// Imposta log file personalizzato
$logFile = $logDir . '/approval_process.log';
ini_set('error_log', $logFile);

// Funzione di logging personalizzata
function logDebug($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] {$message}" . PHP_EOL;
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

// Avvia output buffering per catturare output inaspettato
ob_start();

// Imposta header JSON
header('Content-Type: application/json; charset=utf-8');

// Handler per fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && ($error['type'] === E_ERROR || $error['type'] === E_PARSE || $error['type'] === E_CORE_ERROR)) {
        logDebug("💀 FATAL ERROR DETECTED:");
        logDebug("  - Tipo: " . $error['type']);
        logDebug("  - Messaggio: " . $error['message']);
        logDebug("  - File: " . $error['file']);
        logDebug("  - Linea: " . $error['line']);
        
        // Pulisce output buffer e invia risposta di errore
        if (ob_get_level()) {
            ob_clean();
        }
        
        http_response_code(500);
        echo json_encode([
            'success' => false, 
            'message' => 'Fatal error: ' . $error['message'],
            'debug' => [
                'file' => basename($error['file']),
                'line' => $error['line']
            ]
        ]);
    }
});

// Inizia logging
logDebug("=== INIZIO RICHIESTA API ===");
logDebug("Method: " . $_SERVER['REQUEST_METHOD']);
logDebug("URI: " . $_SERVER['REQUEST_URI']);
logDebug("User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'N/A'));

// Carica le configurazioni
try {
    require_once BASEPATH . '/src/config.php';
    logDebug("✅ config.php caricato");
} catch (Exception $e) {
    logDebug("❌ Errore caricamento config.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Errore configurazione']);
    exit;
}

try {
    require_once BASEPATH . '/src/db.php';
    logDebug("✅ db.php caricato");
} catch (Exception $e) {
    logDebug("❌ Errore caricamento db.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Errore database']);
    exit;
}

try {
    require_once BASEPATH . '/src/auth.php';
    logDebug("✅ auth.php caricato");
} catch (Exception $e) {
    logDebug("❌ Errore caricamento auth.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Errore autenticazione']);
    exit;
}

// Inizializza la sessione
try {
    if (session_status() == PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    logDebug("✅ Sessione inizializzata");
} catch (Exception $e) {
    logDebug("❌ Errore inizializzazione sessione: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Errore sessione']);
    exit;
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    logDebug("❌ Utente non autorizzato - sessione mancante");
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorizzato']);
    exit;
}
logDebug("✅ Utente autorizzato: " . $_SESSION['cantina_user_id']);

// Verifica metodo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    logDebug("❌ Metodo non consentito: " . $_SERVER['REQUEST_METHOD']);
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
    exit;
}
logDebug("✅ Metodo POST confermato");

// Leggi il body JSON
$rawInput = file_get_contents('php://input');
logDebug("Raw input ricevuto: " . $rawInput);

$input = json_decode($rawInput, true);
logDebug("Input decodificato: " . json_encode($input));

if (!$input) {
    logDebug("❌ Errore decodifica JSON: " . json_last_error_msg());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Dati non validi']);
    exit;
}

$action = $input['action'] ?? '';
$request_id = $input['request_id'] ?? 0;

logDebug("Azione: {$action}, Request ID: {$request_id}");

if (!$request_id) {
    logDebug("❌ ID richiesta mancante");
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID richiesta mancante']);
    exit;
}

// Verifica che la richiesta esista
logDebug("=== VERIFICA RICHIESTA NEL DATABASE ===");
$check_sql = "SELECT bmr.*, eb.user_id, u.email as customer_email, u.first_name, u.last_name, e.title as experience_title
                FROM booking_modification_requests bmr
              JOIN experience_bookings eb ON bmr.booking_id = eb.id
              JOIN users u ON eb.user_id = u.id
              JOIN events e ON eb.event_id = e.id
                WHERE bmr.id = ?";

try {
    $stmt = db_prepared_query($check_sql, 'i', [$request_id]);
$result = $stmt->get_result();
    logDebug("✅ Query eseguita correttamente");
} catch (Exception $e) {
    logDebug("❌ Errore query database: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Errore database']);
    exit;
}

if ($result->num_rows === 0) {
    logDebug("❌ Richiesta non trovata con ID: {$request_id}");
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Richiesta non trovata']);
    exit;
}

$request = $result->fetch_assoc();
$customer_email = $request['customer_email'];
$customer_name = $request['first_name'] . ' ' . $request['last_name'];
$experience_title = $request['experience_title'];

logDebug("✅ Richiesta trovata:");
logDebug("  - Email: {$customer_email}");
logDebug("  - Nome: {$customer_name}");
logDebug("  - Esperienza: {$experience_title}");
logDebug("  - Stato: " . $request['status']);

try {
    logDebug("=== INIZIO SWITCH ACTION ===");
    logDebug("Azione da eseguire: {$action}");
    
    switch ($action) {
        case 'approve':
            logDebug("=== CASE APPROVE INIZIATO ===");
            // Approva la richiesta e aggiorna la prenotazione originale
            try {
                logDebug("Avvio transazione database...");
                // Inizia transazione
                db_query("START TRANSACTION");
                logDebug("✅ Transazione avviata");
                
                // 1. Aggiorna lo stato della richiesta
                logDebug("=== AGGIORNAMENTO STATO RICHIESTA ===");
                $update_request_sql = "UPDATE booking_modification_requests SET status = 'approved', updated_at = NOW() WHERE id = ?";
                logDebug("SQL: {$update_request_sql}");
                logDebug("Parametri: [" . $request_id . "]");
                
                $stmt = db_prepared_query($update_request_sql, 'i', [$request_id]);
                logDebug("Query eseguita, affected rows: " . $stmt->affected_rows);
                
                if ($stmt->affected_rows === 0) {
                    logDebug("❌ Nessuna riga aggiornata");
                    throw new Exception('Errore nell\'aggiornamento della richiesta');
                }
                logDebug("✅ Stato richiesta aggiornato");
                
                // 2. Aggiorna la prenotazione originale con i nuovi dati
                    $update_booking_sql = "UPDATE experience_bookings SET ";
                    $update_params = [];
                    $update_types = '';
                $hasChanges = false;
                    
                    if ($request['requested_booking_date']) {
                        $update_booking_sql .= "booking_date = ?, ";
                        $update_params[] = $request['requested_booking_date'];
                        $update_types .= 's';
                    $hasChanges = true;
                    }
                    
                    if ($request['requested_booking_time']) {
                        $update_booking_sql .= "booking_time = ?, ";
                        $update_params[] = $request['requested_booking_time'];
                        $update_types .= 's';
                    $hasChanges = true;
                    }
                    
                    if ($request['requested_guests_count']) {
                        $update_booking_sql .= "guests_count = ?, ";
                        $update_params[] = $request['requested_guests_count'];
                        $update_types .= 'i';
                    $hasChanges = true;
                    }
                    
                // Esegui l'aggiornamento solo se ci sono cambiamenti
                if ($hasChanges) {
                    // Rimuovi la virgola finale e aggiungi WHERE
                    $update_booking_sql = rtrim($update_booking_sql, ', ');
                    $update_booking_sql .= " WHERE id = ?";
                    $update_params[] = $request['booking_id'];
                    $update_types .= 'i';
                    
                    $stmt = db_prepared_query($update_booking_sql, $update_types, $update_params);
                    
                    // Log per debugging - non fallire se 0 righe (dati identici)
                    if ($stmt->affected_rows === 0) {
                        error_log("INFO: Nessuna riga aggiornata - i dati richiesti sono identici a quelli attuali");
                        // Non lanciare eccezione - è normale se i dati sono identici
                    } else {
                        error_log("SUCCESS: Prenotazione aggiornata - {$stmt->affected_rows} righe modificate");
                    }
                } else {
                    error_log("INFO: Nessun campo da aggiornare nella prenotazione");
                }
                
                // 3. Commit della transazione
                db_query("COMMIT");
                
                // 4. AGGIORNAMENTO CALENDARIO: Gestisci spostamento slot se è una modifica di data/ora
                // Questa logica viene eseguita DOPO il commit per non interferire con il processo esistente
                if ($request['requested_booking_date'] && $request['requested_booking_time']) {
                    try {
                        // Recupera i dettagli della prenotazione per ottenere event_id e guests_count
                        $booking_details_sql = "SELECT event_id, guests_count FROM experience_bookings WHERE id = ?";
                        $booking_stmt = db_prepared_query($booking_details_sql, 'i', [$request['booking_id']]);
                        $booking_result = $booking_stmt->get_result();
                        $booking_details = $booking_result->fetch_assoc();
                        
                        if ($booking_details) {
                            $event_id = $booking_details['event_id'];
                            $guests_count = $booking_details['guests_count'];
                            $old_date = $request['current_booking_date'];
                            $old_time = $request['current_booking_time'];
                            $new_date = $request['requested_booking_date'];
                            $new_time = $request['requested_booking_time'];
                            
                            // 4a. Libera lo slot vecchio (aumenta capacità disponibile)
                            $old_override_sql = "SELECT id, value FROM calendar_overrides 
                                                WHERE event_id = ? AND date = ? AND time = ? AND override_type = 'manual_booking'";
                            $old_override_stmt = db_prepared_query($old_override_sql, 'iss', [$event_id, $old_date, $old_time]);
                            $old_override_result = $old_override_stmt->get_result();
                            $old_override = $old_override_result->fetch_assoc();
                            
                            if ($old_override) {
                                $new_capacity = $old_override['value'] + $guests_count;
                                $update_old_sql = "UPDATE calendar_overrides SET value = ? WHERE id = ?";
                                db_prepared_query($update_old_sql, 'ii', [$new_capacity, $old_override['id']]);
                                
                                error_log("CALENDARIO AGGIORNATO: Slot vecchio liberato - Evento {$event_id}, Data: {$old_date}, Ora: {$old_time}, Nuova capacità: {$new_capacity}");
                            }
                            
                            // 4b. Aggiorna o crea il nuovo slot (diminuisci capacità disponibile)
                            $new_override_sql = "SELECT id, value FROM calendar_overrides 
                                                WHERE event_id = ? AND date = ? AND time = ? AND override_type = 'manual_booking'";
                            $new_override_stmt = db_prepared_query($new_override_sql, 'iss', [$event_id, $new_date, $new_time]);
                            $new_override_result = $new_override_stmt->get_result();
                            $new_override = $new_override_result->fetch_assoc();
                            
                            if ($new_override) {
                                // Aggiorna slot esistente
                                $new_capacity = max(0, $new_override['value'] - $guests_count);
                                $update_new_sql = "UPDATE calendar_overrides SET value = ? WHERE id = ?";
                                db_prepared_query($update_new_sql, 'ii', [$new_capacity, $new_override['id']]);
                                
                                error_log("CALENDARIO AGGIORNATO: Slot nuovo aggiornato - Evento {$event_id}, Data: {$new_date}, Ora: {$new_time}, Nuova capacità: {$new_capacity}");
                    } else {
                                // Crea nuovo slot
                                $event_capacity_sql = "SELECT capacity FROM events WHERE id = ?";
                                $event_capacity_stmt = db_prepared_query($event_capacity_sql, 'i', [$event_id]);
                                $event_capacity_result = $event_capacity_stmt->get_result();
                                $event_capacity = $event_capacity_result->fetch_assoc();
                                
                                $default_capacity = $event_capacity['capacity'] ?? 10;
                                $available_capacity = max(0, $default_capacity - $guests_count);
                                
                                $insert_new_sql = "INSERT INTO calendar_overrides 
                                                  (event_id, date, time, value, override_type, note, created_at) 
                                                  VALUES (?, ?, ?, ?, 'manual_booking', ?, NOW())";
                                $note_data = json_encode([
                                    'booking_mode' => 'confirm',
                                    'languages' => 'it',
                                    'status' => 'active',
                                    'moved_from' => [
                                        'date' => $old_date,
                                        'time' => $old_time,
                                        'request_id' => $request_id
                                    ]
                                ]);
                                
                                db_prepared_query($insert_new_sql, 'issis', [
                                    $event_id, $new_date, $new_time, $available_capacity, $note_data
                                ]);
                                
                                error_log("CALENDARIO AGGIORNATO: Nuovo slot creato - Evento {$event_id}, Data: {$new_date}, Ora: {$new_time}, Capacità: {$available_capacity}");
                            }
                            
                            error_log("CALENDARIO AGGIORNATO: Prenotazione spostata con successo - ID {$request['booking_id']} da {$old_date} {$old_time} a {$new_date} {$new_time}");
                        }
                    } catch (Exception $e) {
                        // Log dell'errore ma non bloccare il processo di approvazione
                        error_log("ERRORE AGGIORNAMENTO CALENDARIO (non bloccante): " . $e->getMessage());
                        // La prenotazione è già stata aggiornata, solo il calendario non è stato aggiornato
                    }
                }
                
                // 5. Invia email di approvazione usando il nuovo sistema
                error_log("=== INVIO EMAIL APPROVAZIONE ===");
                error_log("Destinatario: {$customer_email}");
                error_log("Cliente: {$customer_name}");
                error_log("Esperienza: {$experience_title}");
                error_log("Request ID: {$request_id}");
                
                $emailResult = sendApprovalEmailNew($customer_email, $customer_name, $experience_title, $request);
                
                if (!$emailResult) {
                    error_log("⚠️ WARNING: Email di approvazione non inviata, ma processo completato");
                } else {
                    error_log("✅ SUCCESS: Email di approvazione inviata correttamente");
                }
                
                error_log("=== FINE INVIO EMAIL APPROVAZIONE ===");
                
                // Controlla output inaspettato prima di inviare JSON
                $unexpectedOutput = ob_get_contents();
                if (!empty($unexpectedOutput)) {
                    logDebug("⚠️ OUTPUT INASPETTATO CATTURATO: " . strlen($unexpectedOutput) . " caratteri");
                    logDebug("Contenuto: " . substr($unexpectedOutput, 0, 500));
                    ob_clean(); // Pulisce l'output inaspettato
                }
                
                logDebug("=== INVIO RISPOSTA JSON SUCCESSO ===");
                echo json_encode(['success' => true, 'message' => 'Richiesta approvata e prenotazione aggiornata con successo']);
                
            } catch (Exception $e) {
                // Rollback in caso di errore
                db_query("ROLLBACK");
                error_log("Errore nell'approvazione della richiesta: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Errore: ' . $e->getMessage()]);
            }
            break;
            
        case 'reject':
            // Rifiuta la richiesta
            $reason = $input['reason'] ?? '';
            $update_sql = "UPDATE booking_modification_requests SET status = 'rejected', admin_notes = ?, updated_at = NOW() WHERE id = ?";
            $stmt = db_prepared_query($update_sql, 'si', [$reason, $request_id]);
            
            if ($stmt->affected_rows > 0) {
                // Invia email di rifiuto usando il nuovo sistema
                error_log("=== INVIO EMAIL RIFIUTO ===");
                error_log("Destinatario: {$customer_email}");
                error_log("Cliente: {$customer_name}");
                error_log("Esperienza: {$experience_title}");
                error_log("Request ID: {$request_id}");
                error_log("Motivo rifiuto: {$reason}");
                
                $emailResult = sendRejectionEmailNew($customer_email, $customer_name, $experience_title, $request, $reason);
                
                if (!$emailResult) {
                    error_log("⚠️ WARNING: Email di rifiuto non inviata");
                    } else {
                    error_log("✅ SUCCESS: Email di rifiuto inviata correttamente");
                }
                
                error_log("=== FINE INVIO EMAIL RIFIUTO ===");
                
                echo json_encode(['success' => true, 'message' => 'Richiesta rifiutata con successo']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Errore nell\'aggiornamento']);
            }
            break;
            
        case 'complete':
            // Segna come completata
            $update_sql = "UPDATE booking_modification_requests SET status = 'completed', updated_at = NOW() WHERE id = ?";
            $stmt = db_prepared_query($update_sql, 'i', [$request_id]);
            
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Richiesta segnata come completata']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Errore nell\'aggiornamento']);
            }
            break;
            
        case 'add_notes':
            // Aggiunge note amministrative
            $notes = $input['notes'] ?? '';
            $update_sql = "UPDATE booking_modification_requests SET admin_notes = ?, updated_at = NOW() WHERE id = ?";
            $stmt = db_prepared_query($update_sql, 'si', [$notes, $request_id]);
            
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Note aggiunte con successo']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Errore nell\'aggiornamento']);
            }
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Azione non valida']);
            break;
    }
    
} catch (Exception $e) {
    logDebug("❌ ERRORE GENERALE: " . $e->getMessage());
    logDebug("Stack trace: " . $e->getTraceAsString());
    error_log("Errore in request_actions.php: " . $e->getMessage());
    
    // Controlla output inaspettato anche in caso di errore
    $unexpectedOutput = ob_get_contents();
    if (!empty($unexpectedOutput)) {
        logDebug("⚠️ OUTPUT INASPETTATO IN ERRORE: " . strlen($unexpectedOutput) . " caratteri");
        logDebug("Contenuto errore: " . substr($unexpectedOutput, 0, 500));
        ob_clean();
    }
    
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Errore interno del server']);
}

// Log fine richiesta
logDebug("=== FINE RICHIESTA API ===");
logDebug("");

/**
 * Invia email di approvazione usando il nuovo sistema EmailManager
 */
function sendApprovalEmailNew($email, $customer_name, $experience_title, $request) {
    logDebug("--- Inizio sendApprovalEmailNew ---");
    logDebug("Email destinatario: {$email}");
    
    try {
        // Carica il sistema email
        logDebug("Caricamento EmailManager...");
        require_once BASEPATH . '/src/email/EmailManager.php';
        logDebug("✅ EmailManager.php caricato");
        
        // Crea istanza EmailManager
        $emailManager = new EmailManager();
        logDebug("✅ Istanza EmailManager creata");
        
        // Prepara i dati per il template
        $requestData = [
            'user_name' => $customer_name,
            'experience_title' => $experience_title,
            'current_booking_date' => $request['current_booking_date'],
            'current_booking_time' => $request['current_booking_time'],
            'current_guests_count' => $request['current_guests_count'],
            'requested_booking_date' => $request['requested_booking_date'],
            'requested_booking_time' => $request['requested_booking_time'],
            'requested_guests_count' => $request['requested_guests_count'],
            'request_type' => $request['request_type'],
            'language' => 'it' // Default a italiano, può essere esteso
        ];
        logDebug("✅ Dati template preparati: " . json_encode($requestData));
        
        // Invia email usando il nuovo sistema
        logDebug("Invio email in corso...");
        $result = $emailManager->sendBookingModificationApproved($email, $requestData);
        logDebug("Risultato invio: " . json_encode($result));
        
        if ($result['success']) {
            logDebug("✅ EMAIL APPROVAZIONE INVIATA: {$email} - ID: {$result['email_id']} - Tempo: {$result['send_time']}s");
            return true;
        } else {
            logDebug("❌ ERRORE EMAIL APPROVAZIONE: {$email} - Errore: " . ($result['error'] ?? 'Sconosciuto'));
            return false;
        }
        
    } catch (Exception $e) {
        logDebug("❌ ECCEZIONE EMAIL APPROVAZIONE: " . $e->getMessage());
        logDebug("Stack trace: " . $e->getTraceAsString());
        return false;
    } finally {
        logDebug("--- Fine sendApprovalEmailNew ---");
    }
}

/**
 * Invia email di rifiuto usando il nuovo sistema EmailManager
 */
function sendRejectionEmailNew($email, $customer_name, $experience_title, $request, $reason) {
    try {
        // Carica il sistema email
        require_once BASEPATH . '/src/email/EmailManager.php';
        
        // Crea istanza EmailManager
        $emailManager = new EmailManager();
        
        // Prepara i dati per il template
        $requestData = [
            'user_name' => $customer_name,
            'experience_title' => $experience_title,
            'current_booking_date' => $request['current_booking_date'],
            'current_booking_time' => $request['current_booking_time'],
            'current_guests_count' => $request['current_guests_count'],
            'request_type' => $request['request_type'],
            'language' => 'it' // Default a italiano, può essere esteso
        ];
        
        // Invia email usando il nuovo sistema
        $result = $emailManager->sendBookingModificationRejected($email, $requestData, $reason);
        
        if ($result['success']) {
            error_log("✅ EMAIL RIFIUTO INVIATA: {$email} - ID: {$result['email_id']} - Tempo: {$result['send_time']}s");
            return true;
        } else {
            error_log("❌ ERRORE EMAIL RIFIUTO: {$email} - Errore: " . ($result['error'] ?? 'Sconosciuto'));
            return false;
        }
        
    } catch (Exception $e) {
        error_log("❌ ECCEZIONE EMAIL RIFIUTO: " . $e->getMessage());
        return false;
    }
}

/**
 * Restituisce l'etichetta leggibile per il tipo di richiesta
 */
function getRequestTypeLabel($type) {
    switch ($type) {
        case 'cancel_booking': return 'Cancellazione Prenotazione';
        case 'modify_date': return 'Modifica Data/Orario';
        case 'modify_guests': return 'Modifica Numero Ospiti';
        default: return 'Modifica';
    }
}


?>
