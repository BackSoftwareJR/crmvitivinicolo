<?php
/**
 * API per inserire una prenotazione manuale da parte dell'admin
 */

require_once '../config.php';
require_once '../../src/db.php';
require_once '../models/BookingModel.php';
require_once '../models/CalendarModel.php';

header('Content-Type: application/json');

try {
    // Verifica metodo
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Metodo non consentito');
    }
    
    // Verifica parametri richiesti (email/telefono opzionali dall'admin)
    $required_fields = ['override_id', 'customer_name', 'guests_count'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            throw new Exception("Campo obbligatorio mancante: $field");
        }
    }
    
    $override_id = intval($_POST['override_id']);
    $customer_name = trim($_POST['customer_name']);
    $customer_surname = trim($_POST['customer_surname'] ?? '');
    $customer_email = isset($_POST['customer_email']) ? trim($_POST['customer_email']) : '';
    $customer_phone = isset($_POST['customer_phone']) ? trim($_POST['customer_phone']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    $city = isset($_POST['city']) ? trim($_POST['city']) : '';
    $postal_code = isset($_POST['postal_code']) ? trim($_POST['postal_code']) : '';
    $country = isset($_POST['country']) ? trim($_POST['country']) : '';
    $language = $_POST['language'] ?? 'italiano';
    $guests_count = intval($_POST['guests_count']);
    $adults = intval($_POST['adults'] ?? 0);
    $teens = intval($_POST['teens_9_17'] ?? $_POST['teens_11_16'] ?? 0); // Compatibilità con vecchi nomi
    $children = intval($_POST['children_5_8'] ?? $_POST['children_0_11'] ?? 0); // Compatibilità con vecchi nomi
    $babies = intval($_POST['babies_0_4'] ?? 0);
    $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
    $payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : 'pay_on_confirmation';
    $status = isset($_POST['status']) ? $_POST['status'] : 'confirmed';
    
    // Validazioni
    if ($guests_count <= 0) {
        throw new Exception('Numero ospiti deve essere maggiore di 0');
    }
    
    if ($customer_email !== '' && !filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email non valida');
    }
    
    // Collega/crea utente solo se è stata fornita un'email
    $user_id = null;
    if ($customer_email !== '') {
        $userRow = db_fetch_assoc("SELECT id, first_name, last_name FROM users WHERE email = '" . db_escape($customer_email) . "' LIMIT 1");
        if ($userRow) {
            $user_id = (int)$userRow['id'];
            // Aggiorna dati anagrafici se vuoti o se diversi
            db_update('users', [
                'first_name' => $customer_name,
                'last_name' => $customer_surname,
                'phone' => $customer_phone,
                'address' => $address,
                'city' => $city,
                'postal_code' => $postal_code,
                'country' => $country,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = ?', 'i', [$user_id]);
        } else {
            $now = date('Y-m-d H:i:s');
            $user_id = db_insert('users', [
                'email' => $customer_email,
                'password' => null,
                'first_name' => $customer_name,
                'last_name' => $customer_surname,
                'phone' => $customer_phone,
                'address' => $address,
                'city' => $city,
                'postal_code' => $postal_code,
                'country' => $country,
                'role' => 'customer',
                'is_active' => 1,
                'can_access_admin' => 0,
                'privacy_accepted' => 0,
                'newsletter_consent' => 0,
                'created_at' => $now,
                'updated_at' => $now
            ]);
        }
    }

    // Verifica disponibilità dello slot
    $slot_details = CalendarModel::getSlotDetails($override_id);
    if (!$slot_details) {
        throw new Exception('Slot non trovato');
    }
    
    // Controlla se lo slot è ancora disponibile
    $existing_bookings = BookingModel::getBookingsBySlot($override_id);
    $total_booked = 0;
    foreach ($existing_bookings as $booking) {
        $total_booked += $booking['guests_count'];
    }
    
    if (($total_booked + $guests_count) > $slot_details['capacity']) {
        throw new Exception('Capacità slot insufficiente per questa prenotazione');
    }
    
    // Inserisci prenotazione: ricava event_id, data e ora dallo slot
    $event_id = (int)$slot_details['event_id'];
    $booking_date = $slot_details['date'];
    $booking_time = $slot_details['time'];

    // Calcola prezzi usati
    $eventRow = db_fetch_assoc("SELECT price, baby_price, child_price, teen_price FROM events WHERE id = $event_id");
    $adult_price_used = isset($eventRow['price']) ? (float)$eventRow['price'] : 0.0;
    $teen_price_used = array_key_exists('teen_price', $eventRow) && $eventRow['teen_price'] !== null ? (float)$eventRow['teen_price'] : $adult_price_used;
    $child_price_used = array_key_exists('child_price', $eventRow) && $eventRow['child_price'] !== null ? (float)$eventRow['child_price'] : 0.0;
    $baby_price_used = array_key_exists('baby_price', $eventRow) && $eventRow['baby_price'] !== null ? (float)$eventRow['baby_price'] : 0.0;
    $computed_total = ($adults * $adult_price_used) + ($teens * $teen_price_used) + ($children * $child_price_used) + ($babies * $baby_price_used);

    $booking_id = BookingModel::createBooking([
        'event_id' => $event_id,
        'booking_date' => $booking_date,
        'booking_time' => $booking_time,
        'guest_name' => $customer_name,
        'guest_surname' => $customer_surname,
        'guest_email' => $customer_email,
        'guest_phone' => $customer_phone,
        'guests_count' => $guests_count,
        'language' => $language,
        'adults' => $adults,
        'teens_9_17' => $teens,
        'children_5_8' => $children,
        'babies_0_4' => $babies,
        'user_id' => $user_id,
        'shipping_address' => $address,
        'status' => $status,
        'notes' => $notes,
        'source' => 'admin',
        'extra_data' => json_encode(['payment_method' => $payment_method]),
        'total_amount' => $computed_total,
        'final_amount' => $computed_total,
        'adult_price_used' => $adult_price_used,
        'teen_price_used' => $teen_price_used,
        'child_price_used' => $child_price_used,
        'baby_price_used' => $baby_price_used,
        'selected_language' => ($language === 'italiano' ? 'it' : ($language === 'inglese' ? 'en' : ($language === 'francese' ? 'fr' : ($language === 'tedesco' ? 'de' : 'it'))))
    ]);
    
    if (!$booking_id) {
        throw new Exception('Errore durante l\'inserimento della prenotazione');
    }
    
    // Carica la prenotazione appena creata
    $new_booking = BookingModel::getBookingById($booking_id);
    
    // Calcola nuove statistiche
    $updated_bookings = BookingModel::getBookingsBySlot($override_id);
    $stats = [
        'total_guests' => 0,
        'confirmed_guests' => 0,
        'pending_guests' => 0,
        'available_seats' => $slot_details['capacity']
    ];
    
    foreach ($updated_bookings as $booking) {
        $stats['total_guests'] += $booking['guests_count'];
        
        if ($booking['status'] === 'confirmed') {
            $stats['confirmed_guests'] += $booking['guests_count'];
        } else {
            $stats['pending_guests'] += $booking['guests_count'];
        }
    }
    
    $stats['available_seats'] = max(0, $stats['available_seats'] - $stats['total_guests']);
    
    $response = [
        'success' => true,
        'message' => 'Prenotazione inserita con successo',
        'booking' => $new_booking,
        'statistics' => $stats
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?> 