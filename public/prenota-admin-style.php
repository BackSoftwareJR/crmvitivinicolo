<?php
/**
 * Prenotazione Admin-Style - USA ESATTAMENTE LA LOGICA ADMIN
 */

session_start();

// Configurazione - stesso dell'admin
define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';

// USA GLI STESSI MODEL DELL'ADMIN
require_once BASEPATH . '/admin/models/BookingModel.php';
require_once BASEPATH . '/admin/models/CalendarModel.php';

// Debug
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', BASEPATH . '/prenota_admin_style.log');

function debug_log($message) {
    $timestamp = date('Y-m-d H:i:s');
    error_log("[$timestamp] ADMIN-STYLE: $message");
}

// Verifica metodo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Metodo non consentito.';
    header('Location: esperienza.php?id=15');
    exit;
}

debug_log("=== INIZIO PROCESSO ADMIN-STYLE ===");
debug_log("POST data: " . json_encode($_POST));

try {
    // 1. RACCOLTA DATI (stesso formato dell'admin ma da form frontend)
    $experience_id = (int)($_POST['experience_id'] ?? 0);
    $guests = (int)($_POST['guests'] ?? 0);
    $booking_date = $_POST['booking_date'] ?? '';
    $booking_time = $_POST['booking_time'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    debug_log("Dati parsed - ID:$experience_id, Ospiti:$guests, Data:$booking_date, Ora:$booking_time");

    // 2. VALIDAZIONI BASE (stesso dell'admin)
    if (!$experience_id || !$guests || !$booking_date || !$booking_time || !$first_name || !$email || !$phone) {
        throw new Exception('Tutti i campi obbligatori devono essere compilati.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email non valida');
    }

    if ($guests <= 0) {
        throw new Exception('Numero ospiti deve essere maggiore di 0');
    }

    // 3. TROVA OVERRIDE_ID (come fa l'admin)
    debug_log("STEP 1: Cerca override_id per evento $experience_id, data $booking_date, ora $booking_time");
    
    $override_sql = "SELECT id FROM calendar_overrides 
                     WHERE event_id = " . (int)$experience_id . " 
                     AND date = '" . db_escape($booking_date) . "' 
                     AND time = '" . db_escape($booking_time) . "' 
                     AND override_type = 'manual_booking'";
    
    debug_log("Query override: $override_sql");
    $override_result = db_fetch_assoc($override_sql);
    
    if (!$override_result) {
        debug_log("❌ ERRORE: Override non trovato");
        throw new Exception('Slot orario non disponibile per la data selezionata.');
    }
    
    $override_id = $override_result['id'];
    debug_log("✅ Override trovato: ID $override_id");

    // 4. USA CALENDARMODEL::GETSLOTDETAILS (ESATTO COME ADMIN)
    debug_log("STEP 2: Ottengo dettagli slot con CalendarModel::getSlotDetails($override_id)");
    
    $slot_details = CalendarModel::getSlotDetails($override_id);
    if (!$slot_details) {
        debug_log("❌ ERRORE: getSlotDetails ha restituito null");
        throw new Exception('Slot non trovato');
    }
    
    debug_log("✅ Slot details ottenuti: " . json_encode($slot_details));

    // 5. VERIFICA DISPONIBILITÀ (ESATTO COME ADMIN) 
    debug_log("STEP 3: Verifica disponibilità con BookingModel::getBookingsBySlot($override_id)");
    
    $existing_bookings = BookingModel::getBookingsBySlot($override_id);
    $total_booked = 0;
    foreach ($existing_bookings as $booking) {
        $total_booked += $booking['guests_count'];
    }
    
    debug_log("Prenotazioni esistenti: $total_booked ospiti su capacità " . $slot_details['capacity']);
    
    if (($total_booked + $guests) > $slot_details['capacity']) {
        debug_log("❌ ERRORE: Capacità insufficiente ($total_booked + $guests > {$slot_details['capacity']})");
        throw new Exception('Capacità slot insufficiente per questa prenotazione');
    }
    
    debug_log("✅ Disponibilità verificata");

    // 6. GESTIONE UTENTE (Semplificata ma robusta)
    debug_log("STEP 4: Gestione utente");
    
    $existing_user = get_user_by_email($email);
    if ($existing_user) {
        $user_id = $existing_user['id'];
        debug_log("✅ Utente esistente: ID $user_id");
    } else {
        // Split nome per creare utente
        $name_parts = explode(' ', trim($first_name), 2);
        $guest_name = $name_parts[0];
        $guest_surname = isset($name_parts[1]) ? $name_parts[1] : '';
        
        $user_data = [
            'email' => $email,
            'first_name' => $guest_name,
            'last_name' => $guest_surname,
            'phone' => $phone,
            'role' => 'customer',
            'privacy_accepted' => 1
        ];
        
        $user_id = create_user($user_data);
        if (!$user_id) {
            throw new Exception('Errore nella creazione dell\'account utente.');
        }
        debug_log("✅ Nuovo utente creato: ID $user_id");
    }

    // 7. DETERMINA STATUS (Dal metadata dello slot come admin)
    debug_log("STEP 5: Determina status prenotazione");
    
    $slot_metadata = json_decode($slot_details['note'], true) ?? [];
    $booking_mode = $slot_metadata['booking_mode'] ?? 'confirm';
    $status = ($booking_mode === 'realtime') ? 'confirmed' : 'pending';
    
    debug_log("Booking mode: $booking_mode, Status: $status");

    // 8. PREPARA DATI BOOKING (FORMATO ESATTO ADMIN)
    debug_log("STEP 6: Prepara dati prenotazione per BookingModel");
    
    // Calcola prezzo dall'evento
    $event_sql = "SELECT price FROM events WHERE id = " . (int)$experience_id;
    $event_data = db_fetch_assoc($event_sql);
    $total_amount = ($event_data['price'] ?? 0) * $guests;
    
    // ESATTO FORMATO ADMIN  
    $booking_data = [
        'event_id' => $experience_id,
        'user_id' => $user_id,
        'guest_name' => $guest_name,
        'guest_surname' => $guest_surname,
        'guest_email' => $email,
        'guest_phone' => $phone,
        'booking_date' => $booking_date,
        'booking_time' => $booking_time,
        'guests_count' => $guests,
        'language' => 'italiano',
        'total_amount' => $total_amount,
        'status' => $status,
        'source' => 'widget',
        'notes' => $notes
    ];
    
    debug_log("Dati booking preparati: " . json_encode($booking_data));

    // 9. CREA PRENOTAZIONE (ESATTO COME ADMIN)
    debug_log("STEP 7: Chiamata BookingModel::createBooking (STESSA DELL'ADMIN)");
    
    $booking_id = BookingModel::createBooking($booking_data);
    
    if (!$booking_id) {
        debug_log("❌ ERRORE: BookingModel::createBooking ha restituito false");
        throw new Exception('Errore durante l\'inserimento della prenotazione');
    }
    
    debug_log("✅ Prenotazione creata con ID: $booking_id");

    // 10. OTTIENI PRENOTAZIONE CREATA (COME ADMIN)
    debug_log("STEP 8: Ottengo prenotazione creata");
    
    $new_booking = BookingModel::getBookingById($booking_id);
    debug_log("Prenotazione ottenuta: " . json_encode($new_booking));

    // 11. PREPARA SESSIONE PER CONFERMA
    debug_log("STEP 9: Prepara dati sessione");
    
    $_SESSION['booking_data'] = [
        'booking_number' => $new_booking['booking_number'],
        'booking_id' => $booking_id,
        'experience_title' => $slot_details['event_title'],
        'booking_date' => DateTime::createFromFormat('Y-m-d', $booking_date)->format('d/m/Y'),
        'booking_time' => $booking_time,
        'guests' => $guests,
        'total_price' => $total_amount,
        'user_name' => $first_name,
        'user_email' => $email,
        'user_phone' => $phone,
        'user_id' => $user_id,
        'booking_status' => $status,
        'needs_confirmation' => ($status === 'pending')
    ];

    debug_log("✅ SUCCESSO COMPLETO! Prenotazione " . $new_booking['booking_number'] . " creata");
    debug_log("Redirect a: conferma-prenotazione.php");

    // 12. REDIRECT ALLA CONFERMA
    header('Location: conferma-prenotazione.php');
    exit;

} catch (Exception $e) {
    debug_log("❌ ERRORE FATALE: " . $e->getMessage());
    debug_log("Stack trace: " . $e->getTraceAsString());
    
    $_SESSION['error'] = $e->getMessage();
    
    $experience_id = $_POST['experience_id'] ?? 15;
    debug_log("Redirect errore a: esperienza.php?id=$experience_id");
    
    header('Location: esperienza.php?id=' . urlencode($experience_id));
    exit;
}
?> 