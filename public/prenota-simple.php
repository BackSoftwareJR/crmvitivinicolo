<?php
/**
 * Prenotazione Semplificata - Basata sulla logica admin funzionante
 */

session_start();

// Configurazione
define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';
require_once BASEPATH . '/src/experiences.php';

// Importa BookingModel dall'admin
require_once BASEPATH . '/admin/models/BookingModel.php';

// Abilita logging per debug COMPLETO
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', BASEPATH . '/prenota_simple.log');

// Funzione per debug dettagliato
function debug_log($message) {
    $timestamp = date('Y-m-d H:i:s');
    error_log("[$timestamp] PRENOTA-SIMPLE: $message");
    
    // ANCHE output diretto per debug immediato
    if (ini_get('display_errors')) {
        echo "<!-- DEBUG: $message -->\n";
    }
}

// Verifica metodo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Metodo non consentito.';
    header('Location: esperienza.php?id=15');
    exit;
}

debug_log("=== INIZIO PROCESSO ===");
debug_log("POST data ricevuti: " . json_encode($_POST));

try {
    // 1. RACCOLTA E VALIDAZIONE DATI
    $experience_id = (int)($_POST['experience_id'] ?? 0);
    $guests = (int)($_POST['guests'] ?? 0);
    $booking_date = $_POST['booking_date'] ?? '';
    $booking_time = $_POST['booking_time'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    debug_log("Dati parsed - ID:$experience_id, Ospiti:$guests, Data:$booking_date, Ora:$booking_time, Nome:$first_name, Email:$email");

    // Validazioni base
    if (!$experience_id || !$guests || !$booking_date || !$booking_time || !$first_name || !$email || !$phone) {
        throw new Exception('Tutti i campi obbligatori devono essere compilati.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Formato email non valido.');
    }

    // 2. VERIFICA ESPERIENZA
    $experience = get_experience_by_id_or_slug($experience_id);
    if (!$experience) {
        throw new Exception('Esperienza non trovata.');
    }

    debug_log("✅ Esperienza trovata: " . $experience['title']);

    // 3. VALIDAZIONI BUSINESS
    if ($guests < $experience['min_guests'] || $guests > $experience['max_guests']) {
        throw new Exception("Numero ospiti non valido. Min: {$experience['min_guests']}, Max: {$experience['max_guests']}");
    }

    // Validazione data
    $booking_date_obj = DateTime::createFromFormat('Y-m-d', $booking_date);
    if (!$booking_date_obj || $booking_date_obj < new DateTime('today')) {
        throw new Exception('Data di prenotazione non valida.');
    }

    // 4. VERIFICA SLOT DISPONIBILE (usa logica admin)
    debug_log("🔍 STEP: Verifica disponibilità slot");
    debug_log("Query slot: $slot_sql");
    
    // Verifica che lo slot esista nel calendario
    $slot_sql = "
        SELECT * FROM calendar_overrides 
        WHERE event_id = " . (int)$experience_id . " 
        AND date = '" . db_escape($booking_date) . "' 
        AND time = '" . db_escape($booking_time) . "' 
        AND override_type = 'manual_booking'
    ";
    $slot = db_fetch_assoc($slot_sql);
    
    if (!$slot) {
        debug_log("❌ ERRORE: Slot non trovato nel database");
        debug_log("Query eseguita: $slot_sql");
        throw new Exception('Slot orario non disponibile per la data selezionata.');
    }
    
    debug_log("✅ Slot trovato: " . json_encode($slot));

    debug_log("🔍 STEP: Verifica disponibilità con BookingModel");
    
    // Verifica disponibilità usando BookingModel
    try {
        $availability = BookingModel::checkAvailability($experience_id, $booking_date, $booking_time, $guests);
        debug_log("BookingModel::checkAvailability risultato: " . ($availability ? 'true' : 'false'));
        
        if (!$availability) {
            debug_log("❌ ERRORE: BookingModel dice che non c'è disponibilità");
            throw new Exception('Slot non ha abbastanza posti disponibili.');
        }
    } catch (Exception $e) {
        debug_log("❌ EXCEPTION in BookingModel::checkAvailability: " . $e->getMessage());
        throw new Exception('Errore verifica disponibilità: ' . $e->getMessage());
    }

    debug_log("✅ Slot validato con successo");

    // 5. GESTIONE UTENTE (Semplificata)
    $existing_user = get_user_by_email($email);
    if ($existing_user) {
        $user_id = $existing_user['id'];
        $is_new_user = false;
        debug_log("✅ Utente esistente trovato: ID $user_id");
    } else {
        $user_id = create_user_without_password($first_name, $email, $phone);
        if (!$user_id) {
            throw new Exception('Errore nella creazione dell\'account utente.');
        }
        $is_new_user = true;
        debug_log("✅ Nuovo utente creato: ID $user_id");
    }

    // 6. DETERMINA STATUS PRENOTAZIONE
    // Verifica modalità da metadata slot
    $slot_metadata = json_decode($slot['note'], true) ?? [];
    $booking_mode = $slot_metadata['booking_mode'] ?? 'confirm';
    $booking_status = ($booking_mode === 'realtime') ? 'confirmed' : 'pending';

    debug_log("🔍 STEP: Modalità booking determinata");
    debug_log("Slot metadata: " . json_encode($slot_metadata));
    debug_log("Booking mode: $booking_mode, Status: $booking_status");

    // 7. CALCOLA TOTALE
    $total_amount = $experience['price'] * $guests;

    // 8. PREPARA DATI PER BOOKINGMODEL (Stesso formato dell'admin)
    $name_parts = explode(' ', trim($first_name), 2);
    $guest_name = $name_parts[0];
    $guest_surname = isset($name_parts[1]) ? $name_parts[1] : '';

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
        'status' => $booking_status,
        'source' => 'widget',
        'notes' => $notes
    ];

    debug_log("🔍 STEP: Tentativo inserimento prenotazione");
    debug_log("Dati booking: " . json_encode($booking_data));

    // 9. CREA PRENOTAZIONE USANDO BOOKINGMODEL (Stessa logica admin)
    try {
        debug_log("Chiamata BookingModel::createBooking...");
        $booking_id = BookingModel::createBooking($booking_data);
        debug_log("BookingModel::createBooking risultato: " . ($booking_id ? "ID $booking_id" : "false"));
        
        if (!$booking_id) {
            debug_log("❌ ERRORE: BookingModel::createBooking ha restituito false");
            throw new Exception('Errore durante il salvataggio della prenotazione.');
        }
    } catch (Exception $e) {
        debug_log("❌ EXCEPTION in BookingModel::createBooking: " . $e->getMessage());
        throw new Exception('Errore BookingModel: ' . $e->getMessage());
    }

    debug_log("✅ Prenotazione creata con successo - ID: $booking_id");

    // 10. OTTIENI NUMERO PRENOTAZIONE GENERATO
    $booking_sql = "SELECT booking_number FROM experience_bookings WHERE id = " . (int)$booking_id;
    $booking_result = db_fetch_assoc($booking_sql);
    $booking_number = $booking_result['booking_number'];

    // 11. SALVA DATI IN SESSIONE PER CONFERMA
    $_SESSION['booking_data'] = [
        'booking_number' => $booking_number,
        'booking_id' => $booking_id,
        'experience_title' => $experience['title'],
        'booking_date' => $booking_date_obj->format('d/m/Y'),
        'booking_time' => $booking_time,
        'guests' => $guests,
        'total_price' => $total_amount,
        'user_name' => $first_name,
        'user_email' => $email,
        'user_phone' => $phone,
        'is_new_user' => $is_new_user,
        'user_id' => $user_id,
        'booking_status' => $booking_status,
        'needs_confirmation' => ($booking_status === 'pending')
    ];

    debug_log("✅ SUCCESSO COMPLETO! Dati sessione salvati");
    debug_log("Booking number: $booking_number");
    debug_log("Redirect a: conferma-prenotazione.php");

    // 12. REDIRECT ALLA CONFERMA
    header('Location: conferma-prenotazione.php');
    exit;

} catch (Exception $e) {
    debug_log('❌ ERRORE FATALE: ' . $e->getMessage());
    debug_log('Stack trace: ' . $e->getTraceAsString());
    
    $_SESSION['error'] = $e->getMessage();
    
    $experience_id = $_POST['experience_id'] ?? 15;
    debug_log("Redirect errore a: esperienza.php?id=$experience_id");
    
    header('Location: esperienza.php?id=' . urlencode($experience_id));
    exit;
}
?> 