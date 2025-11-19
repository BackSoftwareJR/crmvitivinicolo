<?php
/**
 * Pagina Gestione Prenotazioni
 * 
 * Riceve i dati del form di prenotazione esperienza e li elabora:
 * - Verifica se l'email esiste già nel sistema
 * - Crea l'utente se non esiste (password NULL)
 * - Salva la prenotazione
 * - Salva i dati di pagamento dummy
 * - Reindirizza a crea-password.php
 */

// Definisce BASEPATH per includere i file del progetto
define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';
require_once BASEPATH . '/src/experiences.php';

// Inizializza la sessione
session_name(SESSION_NAME);
session_start();

// Verifica che la richiesta sia POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Riceve e sanitizza i dati del form
$event_id = (int)($_POST['event_id'] ?? 0);
$booking_date = $_POST['booking_date'] ?? '';
$booking_time = $_POST['booking_time'] ?? '';
$guests_count = (int)($_POST['guests_count'] ?? 0);
$language = $_POST['language'] ?? 'italiano';
$guest_name = trim($_POST['guest_name'] ?? '');
$guest_surname = trim($_POST['guest_surname'] ?? '');
$guest_email = strtolower(trim($_POST['guest_email'] ?? ''));
$guest_phone = trim($_POST['guest_phone'] ?? '');

// Dati carta di credito (dummy)
$card_holder_name = trim($_POST['card_holder_name'] ?? '');
$card_number = str_replace(' ', '', $_POST['card_number'] ?? '');
$card_expiry = $_POST['card_expiry'] ?? '';
$cvv = $_POST['cvv'] ?? '';

$errors = [];

// Validazione dati obbligatori
if (empty($event_id)) {
    $errors[] = 'Esperienza non valida';
}

if (empty($booking_date)) {
    $errors[] = 'Data prenotazione richiesta';
}

if (empty($booking_time)) {
    $errors[] = 'Orario prenotazione richiesto';
}

if (empty($guests_count) || $guests_count < 1) {
    $errors[] = 'Numero ospiti non valido';
}

if (empty($guest_name)) {
    $errors[] = 'Nome richiesto';
}

if (empty($guest_surname)) {
    $errors[] = 'Cognome richiesto';
}

if (empty($guest_email) || !filter_var($guest_email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Email non valida';
}

if (empty($guest_phone)) {
    $errors[] = 'Telefono richiesto';
}

if (empty($card_holder_name)) {
    $errors[] = 'Nome sulla carta richiesto';
}

if (empty($card_number)) {
    $errors[] = 'Numero carta richiesto';
}

if (empty($card_expiry)) {
    $errors[] = 'Scadenza carta richiesta';
}

if (empty($cvv)) {
    $errors[] = 'CVV richiesto';
}

// Converte la data dal formato italiano (d/m/Y) al formato database (Y-m-d)
if (!empty($booking_date)) {
    $date_parts = explode('/', $booking_date);
    if (count($date_parts) === 3) {
        $booking_date = $date_parts[2] . '-' . str_pad($date_parts[1], 2, '0', STR_PAD_LEFT) . '-' . str_pad($date_parts[0], 2, '0', STR_PAD_LEFT);
    } else {
        $errors[] = 'Formato data non valido';
    }
}

// Se ci sono errori, torna indietro
if (!empty($errors)) {
    $_SESSION['booking_errors'] = $errors;
    $_SESSION['booking_data'] = $_POST;
    header('Location: esperienza.php?id=' . $event_id);
    exit;
}

// Debug: Log dei dati ricevuti
error_log("PRENOTA.PHP - Dati ricevuti: " . json_encode([
    'event_id' => $event_id,
    'booking_date' => $booking_date,
    'booking_time' => $booking_time,
    'guests_count' => $guests_count,
    'guest_email' => $guest_email
]));

// Verifica che l'esperienza esista
$experience = get_experience_by_id($event_id);
if (!$experience) {
    error_log("PRENOTA.PHP - Esperienza non trovata per ID: $event_id");
    $_SESSION['booking_errors'] = ['Esperienza non trovata'];
    header('Location: index.php');
    exit;
}

// Verifica disponibilità posti per la data e orario selezionati
$available_seats = get_available_seats_for_date_and_time($event_id, $booking_date, $booking_time);
error_log("PRENOTA.PHP - Posti disponibili: $available_seats per evento $event_id, data $booking_date, ora $booking_time");

if ($available_seats <= 0) {
    error_log("PRENOTA.PHP - Nessun posto disponibile");
    $_SESSION['booking_errors'] = ['Data e orario non disponibili'];
    $_SESSION['booking_data'] = $_POST;
    header('Location: esperienza.php?id=' . $event_id);
    exit;
}

if ($guests_count > $available_seats) {
    $_SESSION['booking_errors'] = ['Non ci sono abbastanza posti disponibili per la data e orario selezionati'];
    $_SESSION['booking_data'] = $_POST;
    header('Location: esperienza.php?id=' . $event_id);
    exit;
}

// Verifica che il numero di ospiti rispetti i limiti min/max dell'esperienza
if ($guests_count < $experience['min_guests'] || $guests_count > $experience['max_guests']) {
    $_SESSION['booking_errors'] = ['Numero di ospiti non valido per questa esperienza'];
    $_SESSION['booking_data'] = $_POST;
    header('Location: esperienza.php?id=' . $event_id);
    exit;
}

// Inizia la transazione
if (!db_begin_transaction()) {
    $_SESSION['booking_errors'] = ['Errore del sistema. Riprova più tardi.'];
    $_SESSION['booking_data'] = $_POST;
    header('Location: esperienza.php?id=' . $event_id);
    exit;
}

try {
    // Verifica se l'utente esiste già
    $existing_user = get_user_by_email($guest_email);
    $user_id = null;
    
    if ($existing_user) {
        // Utente esistente
        $user_id = $existing_user['id'];
        
        // Aggiorna i dati dell'utente se necessario
        $update_data = [];
        if ($existing_user['first_name'] !== $guest_name) {
            $update_data['first_name'] = $guest_name;
        }
        if ($existing_user['last_name'] !== $guest_surname) {
            $update_data['last_name'] = $guest_surname;
        }
        if ($existing_user['phone'] !== $guest_phone) {
            $update_data['phone'] = $guest_phone;
        }
        
        if (!empty($update_data)) {
            update_user($user_id, $update_data);
        }
    } else {
        // Crea nuovo utente con password NULL
        $user_data = [
            'email' => $guest_email,
            'password' => null, // Password NULL - da impostare dopo
            'first_name' => $guest_name,
            'last_name' => $guest_surname,
            'phone' => $guest_phone,
            'role' => 'customer'
        ];
        
        $user_id = create_user($user_data);
        
        if (!$user_id) {
            throw new Exception('Errore nella creazione dell\'utente');
        }
    }
    
    // Verifica se lo slot accetta prenotazioni real-time
    $accepts_realtime = check_slot_realtime_acceptance($event_id, $booking_date, $booking_time);
    error_log("PRENOTA.PHP - Accepts realtime: " . ($accepts_realtime ? 'true' : 'false'));
    
    // Determina lo status della prenotazione
    $booking_status = $accepts_realtime ? 'confirmed' : 'pending';
    error_log("PRENOTA.PHP - Booking status: $booking_status");
    
    // Prepara i dati della prenotazione
    $booking_data = [
        'event_id' => $event_id,
        'user_id' => $user_id,
        'guest_name' => $guest_name,
        'guest_surname' => $guest_surname,
        'guest_email' => $guest_email,
        'guest_phone' => $guest_phone,
        'booking_date' => $booking_date,
        'booking_time' => $booking_time,
        'guests_count' => $guests_count,
        'language' => $language,
        'status' => $booking_status
    ];
    
    error_log("PRENOTA.PHP - Booking data: " . json_encode($booking_data));
    
    // Crea la prenotazione
    $booking_id = create_experience_booking($booking_data);
    error_log("PRENOTA.PHP - Booking ID creato: " . ($booking_id ? $booking_id : 'FALSE'));
    
    if (!$booking_id) {
        error_log("PRENOTA.PHP - Errore nella creazione della prenotazione");
        throw new Exception('Errore nella creazione della prenotazione');
    }
    
    // Gestisci il pagamento in base allo status della prenotazione
    if ($booking_status === 'confirmed') {
        // Prenotazione confermata - salva pagamento come completato
        $payment_data = [
            'card_holder_name' => $card_holder_name,
            'card_number' => $card_number,
            'card_expiry' => $card_expiry,
            'amount' => $experience['price'] * $guests_count,
            'payment_status' => 'completed'
        ];
        
        $payment_id = save_dummy_payment($booking_id, $payment_data);
        
        if (!$payment_id) {
            throw new Exception('Errore nel salvataggio dei dati di pagamento');
        }
    } else {
        // Prenotazione in attesa - salva pagamento come pending
        $payment_data = [
            'card_holder_name' => $card_holder_name,
            'card_number' => $card_number,
            'card_expiry' => $card_expiry,
            'amount' => $experience['price'] * $guests_count,
            'payment_status' => 'pending'
        ];
        
        $payment_id = save_dummy_payment($booking_id, $payment_data);
        
        if (!$payment_id) {
            throw new Exception('Errore nel salvataggio dei dati di pagamento');
        }
    }
    
    // Commit della transazione
    db_commit();
    
    // Recupera la prenotazione creata per ottenere il numero
    $created_booking = get_booking($booking_id);
    
    // Salva i dati della prenotazione in sessione per la pagina di successo
    $_SESSION['booking_success'] = [
        'booking_id' => $booking_id,
        'booking_number' => $created_booking['booking_number'],
        'experience_title' => $experience['title'],
        'booking_date' => $booking_date,
        'guests_count' => $guests_count,
        'total_amount' => $experience['price'] * $guests_count,
        'user_email' => $guest_email,
        'user_exists' => $existing_user ? true : false,
        'booking_status' => $booking_status,
        'accepts_realtime' => $accepts_realtime
    ];
    
    // Reindirizza in base al fatto che l'utente esista già o meno
    if ($existing_user && !empty($existing_user['password'])) {
        // Utente esistente con password - reindirizza direttamente alla dashboard
        
        // Autentica l'utente automaticamente
        $_SESSION['user_id'] = $existing_user['id'];
        $_SESSION['user_email'] = $existing_user['email'];
        $_SESSION['user_name'] = $existing_user['first_name'] . ' ' . $existing_user['last_name'];
        $_SESSION['user_role'] = $existing_user['role'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        
        // Aggiorna l'ultimo accesso
        $update_data = ['last_login' => date('Y-m-d H:i:s')];
        update_user($existing_user['id'], $update_data);
        
        header('Location: dashboard.php?booking_success=1');
    } else {
        // Nuovo utente o utente senza password - reindirizza a crea-password.php
        header('Location: crea-password.php?email=' . urlencode($guest_email));
    }
    
} catch (Exception $e) {
    // Rollback della transazione
    db_rollback();
    
    $_SESSION['booking_errors'] = [$e->getMessage()];
    $_SESSION['booking_data'] = $_POST;
    
    header('Location: esperienza.php?id=' . $event_id);
}

exit;
?> 