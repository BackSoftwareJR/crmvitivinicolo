<?php
/**
 * API Endpoint - Schedule Event
 * Salva la programmazione di un evento nel calendario
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Debug: log delle informazioni della richiesta
error_log("=== Schedule Event API Called ===");
error_log("Method: " . ($_SERVER['REQUEST_METHOD'] ?? 'unknown'));
error_log("Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'unknown'));
error_log("User-Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'));

// Gestione preflight OPTIONS per CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    error_log("OPTIONS preflight request handled");
    http_response_code(200);
    exit;
}

// Inizializzazione
require_once 'db_utils.php';

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Method not allowed: " . $_SERVER['REQUEST_METHOD']);
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed. Only POST requests are accepted.',
        'method_received' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
        'debug_info' => [
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'script_name' => $_SERVER['SCRIPT_NAME'] ?? 'unknown',
            'headers' => getallheaders()
        ]
    ]);
    exit;
}

try {
    // Leggi dati JSON
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('Dati JSON non validi');
    }
    
    // Validazione dati richiesti
    $required = ['event_id', 'date_range', 'languages', 'booking_mode', 'time_slots'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            throw new Exception("Campo obbligatorio mancante: $field");
        }
    }
    
    $event_id = (int)$data['event_id'];
    $date_range = $data['date_range'];
    $languages = $data['languages'];
    $booking_mode = $data['booking_mode'];
    $time_slots = $data['time_slots'];
    
    // Validazione event_id
    if ($event_id <= 0) {
        throw new Exception('ID evento non valido');
    }
    
    // Validazione time_slots
    if (empty($time_slots) || !is_array($time_slots)) {
        throw new Exception('Almeno un orario è richiesto');
    }
    
    // Parsing date range - gestione flessibile formati  
    // Prova diversi separatori comuni
    $dates = null;
    if (strpos($date_range, ' to ') !== false) {
        $dates = explode(' to ', $date_range);
    } elseif (strpos($date_range, ' - ') !== false) {
        $dates = explode(' - ', $date_range);  
    } elseif (strpos($date_range, ' al ') !== false) {
        $dates = explode(' al ', $date_range);
    } elseif (strpos($date_range, ' fino al ') !== false) {
        $dates = explode(' fino al ', $date_range);
    }
    
    if (!$dates || count($dates) !== 2) {
        throw new Exception("Range di date non valido. Formato ricevuto: '$date_range'. Atteso: 'DD/MM/YYYY to DD/MM/YYYY'");
    }
    
    $start_str = trim($dates[0]);
    $end_str = trim($dates[1]);
    
    // Prova diversi formati di data
    $formats = ['d/m/Y', 'd-m-Y', 'Y-m-d', 'd.m.Y', 'm/d/Y'];
    $start_date = null;
    $end_date = null;
    
    foreach ($formats as $format) {
        if (!$start_date) {
            $start_date = DateTime::createFromFormat($format, $start_str);
            // Reset errori per provare il formato successivo
            if ($start_date === false) {
                $start_date = null;
            }
        }
        if (!$end_date) {
            $end_date = DateTime::createFromFormat($format, $end_str);
            // Reset errori per provare il formato successivo
            if ($end_date === false) {
                $end_date = null;
            }
        }
    }
    
    if (!$start_date || !$end_date) {
        throw new Exception("Formato date non valido. Start: '$start_str', End: '$end_str'. Formati supportati: DD/MM/YYYY, DD-MM-YYYY, YYYY-MM-DD");
    }
    
    // Validazione logica delle date
    if ($start_date > $end_date) {
        throw new Exception("La data di inizio deve essere precedente o uguale alla data di fine");
    }
    
    // Verifica che l'evento esista
    $event = db_fetch_assoc("SELECT * FROM events WHERE id = $event_id");
    if (!$event) {
        throw new Exception('Evento non trovato');
    }
    
    // Inizia transazione
    $pdo = getPDOConnection();
    $pdo->beginTransaction();
    
    try {
        // Rimuovi programmazioni esistenti per questo evento
        $stmt = $pdo->prepare("DELETE FROM calendar_overrides WHERE event_id = ?");
        $stmt->execute([$event_id]);
        
        $inserted_count = 0;
        
        // Genera tutte le date nel range per ogni time slot
        foreach ($time_slots as $time_slot) {
            $time = $time_slot['time'];
            $days = $time_slot['days'] ?? [];
            $capacity = $time_slot['capacity'] ?? 10;
            
            error_log("Processing time slot: " . $time);
            error_log("Days for this slot: " . json_encode($days));
            
            // Se non ci sono giorni specifici, usa tutti i giorni
            if (empty($days)) {
                error_log("WARNING: No days specified, using all days");
                $days = [
                    ['day' => 'mon', 'duration' => 1],
                    ['day' => 'tue', 'duration' => 1],
                    ['day' => 'wed', 'duration' => 1],
                    ['day' => 'thu', 'duration' => 1],
                    ['day' => 'fri', 'duration' => 1],
                    ['day' => 'sat', 'duration' => 1],
                    ['day' => 'sun', 'duration' => 1]
                ];
            }
            
            // Mappa giorni
            $day_map = [
                'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4,
                'fri' => 5, 'sat' => 6, 'sun' => 0
            ];
            
            // Itera su tutte le date nel range
            $current_date = clone $start_date;
            while ($current_date <= $end_date) {
                $day_of_week = (int)$current_date->format('w'); // 0=Dom, 1=Lun, ...
                
                // Controlla se questo giorno è selezionato
                foreach ($days as $day_config) {
                    $target_day = $day_map[$day_config['day']];
                    
                    if ($day_of_week === $target_day) {
                        // Inserisci nella tabella calendar_overrides
                        // Usa la struttura corretta della tabella esistente
                        $timestamp = date('Y-m-d H:i:s');
                        $stmt = $pdo->prepare("
                            INSERT INTO calendar_overrides 
                            (event_id, date, time, override_type, value, note, created_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");
                        
                        // Crea nota con informazioni programmazione
                        $schedule_info = json_encode([
                            'booking_mode' => $booking_mode,
                            'languages' => $languages,
                            'capacity' => $capacity,
                            'programmed_via' => 'wizard',
                            'status' => 'active'
                        ]);
                        
                        $result = $stmt->execute([
                            $event_id,
                            $current_date->format('Y-m-d'),
                            $time,
                            'manual_booking', // Tipo override per eventi programmati
                            $capacity, // Valore capacità specifica per questo slot
                            $schedule_info, // Note con dettagli programmazione
                            $timestamp // Timestamp per created_at
                        ]);
                        
                        if ($result) {
                            $inserted_count++;
                        }
                        break; // Un solo inserimento per giorno
                    }
                }
                
                $current_date->modify('+1 day');
            }
        }
        
        // Commit transazione
        $pdo->commit();
        
        // Successo
        echo json_encode([
            'success' => true,
            'message' => "Programmazione salvata con successo",
            'inserted_slots' => $inserted_count,
            'event_id' => $event_id,
            'date_range' => $date_range
        ]);
        
    } catch (Exception $e) {
        $pdo->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    handleApiError($e, 'schedule_event');
} 