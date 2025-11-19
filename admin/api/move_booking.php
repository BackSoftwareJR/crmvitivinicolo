<?php
/**
 * API per spostare prenotazioni
 * Sposta una prenotazione a un nuovo slot e invia email di notifica al cliente
 */

// Debug e gestione errori - disabilita warnings per output JSON pulito
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

define('BASEPATH', dirname(__DIR__, 2));

require_once '../config.php';
require_once '../../src/db.php';
require_once BASEPATH . '/src/email/EmailManager.php';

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

header('Content-Type: application/json');

try {
    // Leggi input JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Dati non validi');
    }
    
    $booking_id = (int)($input['booking_id'] ?? 0);
    $new_date = trim($input['new_date'] ?? '');
    $new_time = trim($input['new_time'] ?? '');
    $reason = trim($input['reason'] ?? 'Spostata dalla cantina');
    
    // Validazione input
    if (!$booking_id) {
        throw new Exception('ID prenotazione mancante');
    }
    
    if (!$new_date || !$new_time) {
        throw new Exception('Data e orario sono obbligatori');
    }
    
    // Valida formato data
    $dateObj = DateTime::createFromFormat('Y-m-d', $new_date);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $new_date) {
        throw new Exception('Formato data non valido');
    }
    
    // Verifica che la data sia nel futuro
    if ($dateObj <= new DateTime()) {
        throw new Exception('La nuova data deve essere nel futuro');
    }
    
    // Inizia transazione
    db_query("START TRANSACTION");
    
    // Prima verifica se la prenotazione esiste con una query semplice
    $simple_check = "SELECT id, event_id FROM experience_bookings WHERE id = ?";
    $check_stmt = db_prepared_query($simple_check, 'i', [$booking_id]);
    
    if (!$check_stmt) {
        error_log("move_booking.php: ERRORE - Anche la query semplice fallisce");
        throw new Exception('Errore database: impossibile accedere alle prenotazioni');
    }
    
    $check_result = $check_stmt->get_result();
    if ($check_result->num_rows === 0) {
        $check_stmt->close();
        throw new Exception("Prenotazione con ID $booking_id non trovata");
    }
    $check_stmt->close();
    
    // Ottieni dettagli prenotazione corrente
    $booking_sql = "SELECT 
                        eb.*,
                        e.title as event_title,
                        eb.guest_name as customer_name,
                        eb.guest_surname as customer_surname,
                        eb.guest_email as customer_email
                    FROM experience_bookings eb
                    JOIN events e ON eb.event_id = e.id
                    WHERE eb.id = ?";
    
    error_log("move_booking.php: Query prenotazione per booking_id $booking_id");
    error_log("move_booking.php: SQL = $booking_sql");
    
    $booking_stmt = db_prepared_query($booking_sql, 'i', [$booking_id]);
    
    if (!$booking_stmt) {
        error_log("move_booking.php: ERRORE - db_prepared_query fallita per booking query");
        error_log("move_booking.php: DB error code: " . ($GLOBALS['DB_LAST_ERROR_CODE'] ?? 'N/A'));
        error_log("move_booking.php: DB error msg: " . ($GLOBALS['DB_LAST_ERROR_MSG'] ?? 'N/A'));
        throw new Exception('Errore nella query della prenotazione: ' . ($GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Errore database sconosciuto'));
    }
    
    $booking_result = $booking_stmt->get_result();
    
    if ($booking_result->num_rows === 0) {
        $booking_stmt->close();
        throw new Exception('Prenotazione non trovata');
    }
    
    $booking = $booking_result->fetch_assoc();
    $booking_stmt->close();
    
    // Verifica disponibilità nel nuovo slot usando calendar_overrides
    $availability_sql = "SELECT 
                            co.id,
                            co.value as capacity,
                            co.note
                        FROM calendar_overrides co
                        WHERE co.date = ?
                            AND co.time = ?
                            AND co.event_id = ?
                            AND co.override_type = 'manual_booking'";
    
    $availability_stmt = db_prepared_query($availability_sql, 'ssi', [$new_date, $new_time, (int)$booking['event_id']]);
    
    if (!$availability_stmt) {
        throw new Exception('Errore nella verifica disponibilità slot');
    }
    
    $availability_result = $availability_stmt->get_result();
    
    if ($availability_result->num_rows === 0) {
        $availability_stmt->close();
        throw new Exception('Slot non trovato o non disponibile');
    }
    
    $slot = $availability_result->fetch_assoc();
    $availability_stmt->close();
    
    // Verifica metadata dello slot
    $slot_metadata = json_decode($slot['note'], true) ?? [];
    $status = $slot_metadata['status'] ?? 'active';
    
    if ($status !== 'active') {
        throw new Exception('Slot non attivo');
    }
    
    // Calcola prenotazioni esistenti per questo slot (escludendo la prenotazione corrente)
    $bookings_sql = "SELECT SUM(guests_count) as total_booked 
                    FROM experience_bookings 
                    WHERE event_id = ? 
                    AND booking_date = ? 
                    AND booking_time = ? 
                    AND status IN ('confirmed', 'pending')
                    AND id != ?";
    
    $bookings_stmt = db_prepared_query($bookings_sql, 'issi', [(int)$booking['event_id'], $new_date, $new_time, $booking_id]);
    $total_booked = 0;
    if ($bookings_stmt) {
        $bookings_result = $bookings_stmt->get_result();
        if ($bookings_result && $bookings_result->num_rows > 0) {
            $booking_row = $bookings_result->fetch_assoc();
            $total_booked = (int)($booking_row['total_booked'] ?? 0);
        }
        $bookings_stmt->close();
    }

    $capacity = (int)$slot['capacity'];
    $available_seats = max(0, $capacity - $total_booked);
    
    if ($available_seats < $booking['guests_count']) {
        throw new Exception('Posti insufficienti nel nuovo slot (disponibili: ' . $available_seats . ', richiesti: ' . $booking['guests_count'] . ')');
    }
    
    // Aggiorna prenotazione
    $update_sql = "UPDATE experience_bookings SET 
                      booking_date = ?,
                      booking_time = ?,
                      notes = CONCAT(COALESCE(notes, ''), '\nSpostata il ', NOW(), ': ', ?),
                      updated_at = NOW()
                   WHERE id = ?";
    
    $update_result = db_prepared_query($update_sql, 'sssi', [$new_date, $new_time, $reason, $booking_id]);
    
    if (!$update_result) {
        throw new Exception('Errore nell\'aggiornamento della prenotazione');
    }
    
    // Log dell'operazione
    $user_id = $_SESSION['cantina_user_id'];
    $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                VALUES (?, 'booking_moved', ?, ?, ?, NOW())";
    
    $details = "Prenotazione #$booking_id spostata - {$booking['event_title']} - {$booking['customer_name']} {$booking['customer_surname']} - Da: {$booking['booking_date']} {$booking['booking_time']} - A: $new_date $new_time - Motivo: $reason";
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    db_prepared_query($log_sql, 'isss', [(int)$user_id, $details, $ip_address, $user_agent]);
    
    // Commit transazione
    db_query("COMMIT");
    
    // Invia email di notifica al cliente
    $email_success = false;
    $email_error = null;
    
    try {
        $emailManager = new EmailManager();
        
        // Prepara dati per template email
        $emailData = [
            'user_name' => $booking['customer_name'],
            'experience_title' => $booking['event_title'],
            'original_date' => date('d/m/Y', strtotime($booking['booking_date'])),
            'original_time' => $booking['booking_time'],
            'new_date' => date('d/m/Y', strtotime($new_date)),
            'new_time' => $new_time,
            'guests_count' => $booking['guests_count'],
            'reason' => $reason,
            'booking_id' => $booking_id,
            'language' => 'it'
        ];
        
        // Invia email usando il metodo per spostamento prenotazioni
        $email_result = $emailManager->sendBookingMoved($booking['customer_email'], $emailData);
        
        if ($email_result && $email_result['success']) {
            $email_success = true;
        } else {
            $email_error = $email_result['error'] ?? 'Errore sconosciuto nell\'invio email';
        }
        
    } catch (Exception $e) {
        $email_error = $e->getMessage();
        error_log("Errore invio email spostamento prenotazione: " . $e->getMessage());
    }
    
    // Risposta di successo
    $response = [
        'success' => true,
        'message' => 'Prenotazione spostata con successo',
        'booking_id' => $booking_id,
        'old_date' => $booking['booking_date'],
        'old_time' => $booking['booking_time'],
        'new_date' => $new_date,
        'new_time' => $new_time,
        'email' => [
            'success' => $email_success,
            'error' => $email_error
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    // Rollback in caso di errore
    db_query("ROLLBACK");
    
    error_log("Errore move_booking.php: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
