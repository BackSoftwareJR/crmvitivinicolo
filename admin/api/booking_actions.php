<?php
/**
 * API Booking Actions - Gestisce le azioni sulle prenotazioni
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/email/EmailManager.php';
// Carica Stripe e chiavi per eventuale cattura preautorizzazioni
require_once BASEPATH . '/stripe-config.php';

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
    // Leggi input JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Dati JSON non validi');
    }
    
    $action = $input['action'] ?? '';
    $booking_id = (int)($input['booking_id'] ?? 0);
    
    if (!$booking_id) {
        throw new Exception('ID prenotazione mancante');
    }
    
    // Verifica che la prenotazione esista
    $sql_check = "SELECT eb.*, e.title as event_title, e.location as event_location,
                         CONCAT(u.first_name, ' ', u.last_name) as customer_name, 
                         u.email as customer_email,
                         u.wine_club as user_wine_club,
                         u.wine_club_status as user_wine_club_status
                  FROM experience_bookings eb
                  LEFT JOIN events e ON eb.event_id = e.id
                  LEFT JOIN users u ON eb.user_id = u.id
                  WHERE eb.id = ?";
    
    $stmt = db_prepared_query($sql_check, 'i', [$booking_id]);
    $result = $stmt->get_result();
    $booking = $result->fetch_assoc();
    
    if (!$booking) {
        throw new Exception('Prenotazione non trovata');
    }
    
    $user_id = $_SESSION['cantina_user_id'];
    $user_name = $_SESSION['cantina_user_name'];
    
    switch ($action) {
        case 'approve':
            // Approva prenotazione
            if ($booking['status'] !== 'pending') {
                throw new Exception('Prenotazione non in attesa di approvazione');
            }
            
            // Tentativo di cattura Stripe se c'è una preautorizzazione
            $didCapture = false;
            $captureError = null;
            try {
                $paymentIntentId = $booking['stripe_charge_id'] ?? '';
                if ($paymentIntentId && strpos($paymentIntentId, 'pi_') === 0) {
                    $pi = \Stripe\PaymentIntent::retrieve($paymentIntentId);
                    if ($pi && $pi->status === 'requires_capture') {
                        $pi->capture();
                        $didCapture = true;
                    }
                }
            } catch (\Throwable $e) {
                $captureError = $e->getMessage();
            }

            if ($captureError) {
                throw new Exception('Errore cattura pagamento: ' . $captureError);
            }

            // Aggiorna stato prenotazione
            if ($didCapture) {
                $sql_update = "UPDATE experience_bookings SET status = 'confirmed', payment_status = 'paid', payment_date = NOW(), updated_at = NOW() WHERE id = ?";
            } else {
                $sql_update = "UPDATE experience_bookings SET status = 'confirmed', updated_at = NOW() WHERE id = ?";
            }
            db_prepared_query($sql_update, 'i', [$booking_id]);
            
            // Log dell'azione
            $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                        VALUES (?, 'booking_approved', ?, ?, ?, ?)";
            
            $details = "Prenotazione #$booking_id approvata - " . $booking['event_title'] . " - " . $booking['customer_name'];
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            db_prepared_query($log_sql, 'issss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
            
            // Invia email di conferma al cliente
            $emailMgr = new EmailManager();
            $bookingData = [
                'id' => $booking['id'],
                'user_name' => trim(($booking['guest_name'] ?? '') . ' ' . ($booking['guest_surname'] ?? '')),
                'user_email' => $booking['guest_email'] ?? $booking['customer_email'],
                'event_title' => $booking['event_title'] ?? '',
                'booking_date' => date('d/m/Y', strtotime($booking['booking_date'])),
                'event_time' => $booking['booking_time'] ?? '',
                'guests_count' => $booking['guests_count'] ?? 0,
                'total_amount' => $booking['final_amount'] ?? $booking['total_amount'] ?? 0,
                'final_amount' => $booking['final_amount'] ?? null,
                'language' => $booking['language'] ?? '',
                'selected_language' => $booking['selected_language'] ?? '',
                'event_location' => $booking['event_location'] ?? ''
            ];
            $emailResult = $emailMgr->sendBookingConfirmationEmail($bookingData['user_email'], $bookingData);

            echo json_encode([
                'success' => (bool)($emailResult['success'] ?? true),
                'message' => ($didCapture ? 'Pagamento catturato. ' : '') . (($emailResult['success'] ?? false) ? 'Prenotazione approvata ed email inviata' : 'Prenotazione approvata'),
                'captured' => $didCapture,
                'email' => $emailResult
            ]);
            break;
            
        case 'reject':
            // Rifiuta prenotazione
            if ($booking['status'] !== 'pending') {
                throw new Exception('Prenotazione non in attesa di approvazione');
            }
            
            $reason = $input['reason'] ?? 'Rifiutata dalla cantina';
            
            $sql_update = "UPDATE experience_bookings SET status = 'rejected', notes = CONCAT(IFNULL(notes, ''), '\nRifiutata: ', ?), updated_at = NOW() WHERE id = ?";
            db_prepared_query($sql_update, 'si', [$reason, $booking_id]);
            
            // Log dell'azione
            $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                        VALUES (?, 'booking_rejected', ?, ?, ?, ?)";
            
            $details = "Prenotazione #$booking_id rifiutata - " . $booking['event_title'] . " - " . $booking['customer_name'] . " - Motivo: $reason";
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            db_prepared_query($log_sql, 'issss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
            
            echo json_encode(['success' => true, 'message' => 'Prenotazione rifiutata']);
            break;
            
        case 'cancel':
            // Cancella prenotazione confermata
            if ($booking['status'] !== 'confirmed') {
                throw new Exception('Prenotazione non confermata');
            }
            
            $sql_update = "UPDATE experience_bookings SET status = 'cancelled', updated_at = NOW() WHERE id = ?";
            db_prepared_query($sql_update, 'i', [$booking_id]);
            
            // Log dell'azione
            $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                        VALUES (?, 'booking_cancelled', ?, ?, ?, ?)";
            
            $details = "Prenotazione #$booking_id cancellata - " . $booking['event_title'] . " - " . $booking['customer_name'];
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            db_prepared_query($log_sql, 'issss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
            
            echo json_encode(['success' => true, 'message' => 'Prenotazione cancellata']);
            break;
            
        case 'move':
            // Sposta prenotazione
            $new_date = $input['new_date'] ?? '';
            $reason = $input['reason'] ?? 'Spostata dalla cantina';
            
            if (!$new_date) {
                throw new Exception('Nuova data mancante');
            }
            
            // Verifica che la nuova data sia nel futuro
            if (strtotime($new_date) <= time()) {
                throw new Exception('La nuova data deve essere nel futuro');
            }
            
            $sql_update = "UPDATE experience_bookings SET 
                          booking_date = ?, 
                          notes = CONCAT(IFNULL(notes, ''), '\nSpostata: ', ?), 
                          updated_at = NOW() 
                          WHERE id = ?";
            db_prepared_query($sql_update, 'ssi', [$new_date, $reason, $booking_id]);
            
            // Log dell'azione
            $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                        VALUES (?, 'booking_moved', ?, ?, ?, ?)";
            
            $details = "Prenotazione #$booking_id spostata - " . $booking['event_title'] . " - " . $booking['customer_name'] . " - Nuova data: $new_date - Motivo: $reason";
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            db_prepared_query($log_sql, 'issss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
            
            echo json_encode(['success' => true, 'message' => 'Prenotazione spostata']);
            break;
            
        case 'send_confirmation_email':
            // Reinvia email di conferma per prenotazioni confermate
            if ($booking['status'] !== 'confirmed') {
                throw new Exception('La prenotazione deve essere confermata prima di inviare la email');
            }

            $emailMgr = new EmailManager();
            $bookingData = [
                'id' => $booking['id'],
                'user_name' => trim(($booking['guest_name'] ?? '') . ' ' . ($booking['guest_surname'] ?? '')),
                'user_email' => $booking['guest_email'] ?? $booking['customer_email'],
                'event_title' => $booking['event_title'] ?? '',
                'booking_date' => date('d/m/Y', strtotime($booking['booking_date'])),
                'event_time' => $booking['booking_time'] ?? '',
                'guests_count' => $booking['guests_count'] ?? 0,
                'total_amount' => $booking['final_amount'] ?? $booking['total_amount'] ?? 0,
                'final_amount' => $booking['final_amount'] ?? null,
                'language' => $booking['language'] ?? '',
                'selected_language' => $booking['selected_language'] ?? '',
                'event_location' => $booking['event_location'] ?? ''
            ];
            $emailResult = $emailMgr->sendBookingConfirmationEmail($bookingData['user_email'], $bookingData);

            echo json_encode([
                'success' => (bool)($emailResult['success'] ?? false),
                'message' => ($emailResult['success'] ?? false) ? 'Email di conferma inviata' : ('Errore invio email: ' . ($emailResult['error'] ?? '')),
                'email' => $emailResult
            ]);
            break;

        case 'send_reminder_email':
            // Invia email di reminder e marca reminder_sent_at
            if ($booking['status'] !== 'confirmed') {
                throw new Exception('La prenotazione deve essere confermata prima di inviare il promemoria');
            }

            if (!empty($booking['reminder_sent_at'])) {
                throw new Exception('Promemoria già inviato il ' . date('d/m/Y H:i', strtotime($booking['reminder_sent_at'])));
            }

            $emailMgr = new EmailManager();
            $bookingData = [
                'user_name' => trim(($booking['guest_name'] ?? '') . ' ' . ($booking['guest_surname'] ?? '')),
                'user_email' => $booking['guest_email'] ?? $booking['customer_email'],
                'event_title' => $booking['event_title'] ?? '',
                'booking_date' => date('d/m/Y', strtotime($booking['booking_date'])),
                'event_time' => $booking['booking_time'] ?? '',
                'guests_count' => $booking['guests_count'] ?? 0,
                'language' => $booking['language'] ?? '',
                'selected_language' => $booking['selected_language'] ?? ''
            ];
            $emailResult = $emailMgr->sendBookingReminderEmail($bookingData['user_email'], $bookingData);

            if (is_array($emailResult) && ($emailResult['success'] ?? false)) {
                $now = date('Y-m-d H:i:s');
                db_prepared_query("UPDATE experience_bookings SET reminder_sent_at = ?, updated_at = ? WHERE id = ?", 'ssi', [$now, $now, $booking_id]);
            }

            echo json_encode([
                'success' => (bool)($emailResult['success'] ?? false),
                'message' => ($emailResult['success'] ?? false) ? 'Promemoria inviato' : ('Errore invio promemoria: ' . ($emailResult['error'] ?? '')),
                'email' => $emailResult,
                'reminder_sent_at' => ($emailResult['success'] ?? false) ? date('Y-m-d H:i:s') : null
            ]);
            break;

        case 'send_followup_email':
            // Invia email di follow-up post esperienza (disponibile solo per prenotazioni confermate)
            if ($booking['status'] !== 'confirmed') {
                throw new Exception('La prenotazione deve essere confermata per inviare il follow-up');
            }

            $emailMgr = new EmailManager();
            
            // Verifica se l'utente è membro attivo del Wine Club
            $is_wine_club_member = ($booking['user_wine_club'] === 'iscritto' && ($booking['user_wine_club_status'] ?? '') === 'attivo');
            
            $bookingData = [
                'user_name' => trim(($booking['guest_name'] ?? '') . ' ' . ($booking['guest_surname'] ?? '')),
                'user_email' => $booking['guest_email'] ?? $booking['customer_email'],
                'event_title' => $booking['event_title'] ?? '',
                'experience_title' => $booking['event_title'] ?? '',
                'language' => $booking['language'] ?? '',
                'selected_language' => $booking['selected_language'] ?? '',
                'is_wine_club_member' => $is_wine_club_member
            ];

            $emailResult = $emailMgr->sendBookingFollowUpEmail($bookingData['user_email'], $bookingData);

            if (is_array($emailResult) && ($emailResult['success'] ?? false)) {
                $now = date('Y-m-d H:i:s');
                db_prepared_query("UPDATE experience_bookings SET followup_sent_at = ?, updated_at = ? WHERE id = ?", 'ssi', [$now, $now, $booking_id]);
            }

            echo json_encode([
                'success' => (bool)($emailResult['success'] ?? false),
                'message' => ($emailResult['success'] ?? false) ? 'Follow-up inviato' : ('Errore invio follow-up: ' . ($emailResult['error'] ?? '')),
                'email' => $emailResult,
                'followup_sent_at' => ($emailResult['success'] ?? false) ? date('Y-m-d H:i:s') : null
            ]);
            break;

        default:
            throw new Exception('Azione non valida');
    }
    
} catch (Exception $e) {
    // Log dell'errore
    if (isset($user_id)) {
        $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                    VALUES (?, 'booking_action_error', ?, ?, ?, ?)";
        
        $details = "Errore azione prenotazione: " . $e->getMessage();
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        db_prepared_query($log_sql, 'issss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
    }
    
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 