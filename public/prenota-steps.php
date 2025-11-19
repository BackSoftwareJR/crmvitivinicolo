<?php
/**
 * CRM Viti - Prenotazione Step
 */

// Abilita errori per debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('BASEPATH', dirname(__DIR__));

// Configura logging dopo aver definito BASEPATH
ini_set('log_errors', 1);
ini_set('error_log', BASEPATH . '/error.log');

try {
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
    require_once BASEPATH . '/src/auth.php';
    require_once BASEPATH . '/src/users.php';
    require_once BASEPATH . '/src/experiences.php';
} catch (Exception $e) {
    die('Errore caricamento file: ' . $e->getMessage());
}

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica che sia una richiesta POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index_esperienze.php');
    exit;
}

// Validazione dati di input
$experience_id = $_POST['experience_id'] ?? null;
$guests = (int)($_POST['guests'] ?? 0);
$booking_date = $_POST['booking_date'] ?? null;
$booking_time = $_POST['booking_time'] ?? null;
$first_name = trim($_POST['first_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$notes = trim($_POST['notes'] ?? '');

try {
    
    // DEBUG: Log inizio processo
    error_log("PRENOTA-STEPS: Inizio processo prenotazione per experience_id: $experience_id");
    
    // Validazione campi obbligatori
    if (!$experience_id || !$guests || !$booking_date || !$booking_time || !$first_name || !$email || !$phone) {
        error_log("PRENOTA-STEPS: Errore validazione campi obbligatori");
        $_SESSION['error'] = 'Tutti i campi obbligatori devono essere compilati.';
        header('Location: esperienza.php?id=' . urlencode($experience_id));
        exit;
    }
    
    // Validazione email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Formato email non valido.';
        header('Location: esperienza.php?id=' . urlencode($experience_id));
        exit;
    }
    
    // Recupera l'esperienza
    $experience = get_experience_by_id_or_slug($experience_id);
    if (!$experience) {
        $_SESSION['error'] = 'Esperienza non trovata.';
        header('Location: index_esperienze.php');
        exit;
    }
    
    // Validazione numero ospiti
    if ($guests < $experience['min_guests'] || $guests > $experience['max_guests']) {
        $_SESSION['error'] = "Numero di ospiti non valido. Min: {$experience['min_guests']}, Max: {$experience['max_guests']}";
        header('Location: esperienza.php?id=' . urlencode($experience_id));
        exit;
    }
    
    // Validazione data (deve essere futura)
    $booking_date_obj = DateTime::createFromFormat('Y-m-d', $booking_date);
    if (!$booking_date_obj || $booking_date_obj < new DateTime('today')) {
        $_SESSION['error'] = 'Data di prenotazione non valida.';
        header('Location: esperienza.php?id=' . urlencode($experience_id));
        exit;
    }
    
    // VALIDAZIONE CRITICA: Verifica disponibilità orario usando il calendario admin
    $available_time_slots = get_experience_time_slots($experience_id, $booking_date);
    
    // DEBUG: Log slot disponibili
    error_log("PRENOTA-STEPS: Slot disponibili per $booking_date: " . json_encode($available_time_slots));
    error_log("PRENOTA-STEPS: Orario richiesto: $booking_time");
    
    if (empty($available_time_slots)) {
        error_log("PRENOTA-STEPS: ERRORE - Nessun slot programmato per $booking_date");
        $_SESSION['error'] = "Nessun orario programmato per la data " . $booking_date_obj->format('d/m/Y') . ". Seleziona una data diversa.";
        header('Location: esperienza.php?id=' . urlencode($experience_id));
        exit;
    }
    
    if (!in_array($booking_time, $available_time_slots)) {
        error_log("PRENOTA-STEPS: ERRORE - Orario $booking_time non trovato negli slot disponibili");
        $available_times_display = array_map(function($time) { return substr($time, 0, 5); }, $available_time_slots);
        $_SESSION['error'] = "Orario {$booking_time} non disponibile per " . $booking_date_obj->format('d/m/Y') . ". Orari disponibili: " . implode(', ', $available_times_display);
        header('Location: esperienza.php?id=' . urlencode($experience_id));
        exit;
    }
    
    error_log("PRENOTA-STEPS: ✅ Orario validato correttamente");
    
    // Calcola il totale
    $total_price = $experience['price'] * $guests;
    
    // Verifica se l'utente esiste già
    $existing_user = get_user_by_email($email);
    $user_id = null;
    $is_new_user = false;
    
    if ($existing_user) {
        // Utente esistente - aggiorna i dati se necessario
        $user_id = $existing_user['id'];
        $update_data = ['first_name' => $first_name, 'phone' => $phone];
        db_update('users', $update_data, 'id = ?', 'i', [$user_id]);
        
    } else {
        // Nuovo utente - crea account senza password
        $is_new_user = true;
        $user_id = create_user_without_password($first_name, $email, $phone);
        
        if (!$user_id) {
            $_SESSION['error'] = 'Errore nella creazione dell\'account utente.';
            header('Location: esperienza.php?id=' . urlencode($experience_id));
            exit;
        }
    }
    
    // Genera numero di prenotazione unico
    $booking_number = 'EXP-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Controlla unicità del numero di prenotazione  
    $check_booking_sql = "SELECT id FROM experience_bookings WHERE booking_number = '" . db_escape($booking_number) . "'";
    while (db_fetch_assoc($check_booking_sql)) {
        $booking_number = 'EXP-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $check_booking_sql = "SELECT id FROM experience_bookings WHERE booking_number = '" . db_escape($booking_number) . "'";
    }
    
    // DEBUG: Log prima della verifica modalità
    error_log("PRENOTA-STEPS: Verifico modalità per evento $experience_id, data $booking_date, ora $booking_time");
    
    // Verifica la modalità di prenotazione dello slot selezionato
    $accepts_realtime = check_slot_realtime_acceptance($experience_id, $booking_date, $booking_time);
    
    // DEBUG: Log risultato modalità
    error_log("PRENOTA-STEPS: Accepts realtime: " . ($accepts_realtime ? 'true' : 'false'));
    
    // Determina lo status della prenotazione basato sulla modalità dello slot
    $booking_status = $accepts_realtime ? 'confirmed' : 'pending';
    
    // DEBUG: Log status determinato
    error_log("PRENOTA-STEPS: Status booking: $booking_status");
    
    // Inserisci la prenotazione
    $name_parts = explode(' ', trim($first_name), 2);
    $guest_name = $name_parts[0];
    $guest_surname = isset($name_parts[1]) ? $name_parts[1] : '';
    
    $booking_data = [
        'booking_number' => $booking_number,
        'event_id' => $experience_id,
        'experience_id' => $experience_id, // Aggiunto per compatibilità
        'user_id' => $user_id,
        'guest_name' => $guest_name,
        'guest_surname' => $guest_surname,
        'guest_email' => $email,
        'guest_phone' => $phone,
        'booking_date' => $booking_date,
        'booking_time' => $booking_time,
        'guests_count' => $guests,
        'language' => 'italiano',
        'total_amount' => $total_price,
        'status' => $booking_status,
        'source' => 'widget',
        'notes' => $notes,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // DEBUG: Log prima dell'inserimento
    error_log("PRENOTA-STEPS: Tentativo inserimento prenotazione: " . json_encode($booking_data));
    
    $booking_result = db_insert('experience_bookings', $booking_data);
    
    // DEBUG: Log risultato inserimento
    error_log("PRENOTA-STEPS: Risultato inserimento: " . ($booking_result ? "ID $booking_result" : "ERRORE"));
    
    if (!$booking_result) {
        error_log("PRENOTA-STEPS: ERRORE inserimento prenotazione");
        $_SESSION['error'] = 'Errore nel salvataggio della prenotazione.';
        header('Location: esperienza.php?id=' . urlencode($experience_id));
        exit;
    }
    
    // Salva dati dummy per il pagamento (bypass)
    $transaction_id = 'TXN-' . time() . '-' . rand(1000, 9999);
    $payment_data = [
        'booking_id' => $booking_result,
        'amount' => $total_price,
        'payment_method' => 'card',
        'status' => 'completed',
        'transaction_id' => $transaction_id,
        'payment_data' => json_encode([
            'card_holder_name' => $first_name,
            'card_number_masked' => '****-****-****-0000',
            'card_expiry' => '12/2025',
            'payment_method' => 'card'
        ]),
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    $payment_result = db_insert('payments', $payment_data);
    
    // Salva i dati della prenotazione in sessione per la conferma
    $_SESSION['booking_data'] = [
        'booking_number' => $booking_number,
        'experience_title' => $experience['title'],
        'booking_date' => $booking_date_obj->format('d/m/Y'),
        'booking_time' => $booking_time,
        'guests' => $guests,
        'total_price' => $total_price,
        'user_name' => $first_name,
        'user_email' => $email,
        'user_phone' => $phone,
        'is_new_user' => $is_new_user,
        'user_id' => $user_id,
        'booking_status' => $booking_status,
        'accepts_realtime' => $accepts_realtime,
        'needs_confirmation' => !$accepts_realtime
    ];
    
    // DEBUG: Log prima del redirect
    error_log("PRENOTA-STEPS: Tutto completato, redirect a conferma-prenotazione.php");
    
    // Redirect alla pagina di conferma
    header('Location: conferma-prenotazione.php');
    exit;
    
} catch (Exception $e) {
    error_log('PRENOTA-STEPS: EXCEPTION - ' . $e->getMessage());
    error_log('PRENOTA-STEPS: STACK TRACE - ' . $e->getTraceAsString());
    $_SESSION['error'] = 'Si è verificato un errore durante la prenotazione. Riprova più tardi.';
    
    $experience_id = $_POST['experience_id'] ?? null;
    if ($experience_id) {
        header('Location: esperienza.php?id=' . urlencode($experience_id));
    } else {
        header('Location: index_esperienze.php');
    }
    exit;
}

/**
 * Crea un nuovo utente senza password
 */
function create_user_without_password($first_name, $email, $phone) {
    $user_data = [
        'first_name' => $first_name,
        'email' => $email,
        'phone' => $phone,
        'password' => null,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    return db_insert('users', $user_data);
}
?> 