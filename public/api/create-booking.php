<?php
/**
 * API Create Booking - LOGICA ADMIN ROBUSTA
 * Crea una prenotazione usando ESATTAMENTE la stessa logica dell'admin testata
 */

// Inizia output buffering per catturare eventuali output non desiderati
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', dirname(__DIR__) . '/experience_booking.log');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Gestione CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function log_booking($message) {
    $timestamp = date('Y-m-d H:i:s');
    error_log("[$timestamp] CREATE-BOOKING: $message");
}

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    // Configurazione diretta senza dipendenze complesse  
    define('BASEPATH', dirname(dirname(__DIR__))); // Dalla cartella /public/api/ risali a /public_html
    
    // Disabilita output di errori per evitare HTML nella risposta JSON
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT & ~E_WARNING);
    
    // Carica solo i file essenziali
    require_once BASEPATH . '/src/config-hostinger.php';
    require_once BASEPATH . '/src/db.php';

    log_booking("=== INIZIO PROCESSO PRENOTAZIONE ROBUSTA ===");

    // Leggi dati JSON o form
    $input = file_get_contents('php://input');
    $data = json_decode($input, true) ?: $_POST;
    
    log_booking("=== DEBUG DETTAGLIATO ===");
    log_booking("Method: " . $_SERVER['REQUEST_METHOD']);
    log_booking("Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'non specificato'));
    log_booking("Raw input: " . $input);
    log_booking("POST data: " . json_encode($_POST));
    log_booking("Parsed data: " . json_encode($data));
    log_booking("=== FINE DEBUG ===");

    // 1. VALIDAZIONE DATI (Robusta)
    // Fallback alias da form: accetta anche "date"/"time" se i campi canonici sono vuoti
    if ((!isset($data['booking_time']) || trim((string)$data['booking_time']) === '') && isset($data['time']) && trim((string)$data['time']) !== '') {
        $data['booking_time'] = trim((string)$data['time']);
    }
    if ((!isset($data['booking_date']) || trim((string)$data['booking_date']) === '') && isset($data['date']) && trim((string)$data['date']) !== '') {
        $data['booking_date'] = trim((string)$data['date']);
    }
    $required_fields = ['experience_id', 'guests', 'booking_date', 'booking_time', 'first_name', 'email', 'phone'];
    foreach ($required_fields as $field) {
        if (!isset($data[$field]) || empty(trim($data[$field]))) {
            throw new Exception("Campo obbligatorio mancante: $field");
        }
    }

    $experience_id = (int)$data['experience_id'];
    $guests = (int)$data['guests'];
    $booking_date = trim($data['booking_date']);
    $booking_time = trim($data['booking_time']);
    $first_name = trim($data['first_name']);
    $email = trim($data['email']);
    $phone = trim($data['phone']);
    $notes = trim($data['notes'] ?? '');
    
    // Nuovi campi aggiunti
    $shipping_address = trim($data['shipping_address'] ?? '');
    $coupon_code = strtoupper(trim($data['coupon_code'] ?? ''));
    $gift_card_code = strtoupper(trim($data['gift_card_code'] ?? ''));
    $newsletter_consent = isset($data['newsletter_consent']) ? (int)$data['newsletter_consent'] : 0;
    $selected_language = strtolower(trim($data['selected_language'] ?? 'it'));
    // Mappa codice -> enum testuale DB
    $lang_map = [
        'it' => 'italiano',
        'en' => 'inglese',
        'fr' => 'francese',
        'de' => 'tedesco',
    ];
    $language_text = $lang_map[$selected_language] ?? 'italiano';

    log_booking("Dati validati - ID:$experience_id, Ospiti:$guests, Data:$booking_date, Ora:$booking_time");

    // 2. VALIDAZIONI SPECIFICHE
    if ($guests <= 0) {
        throw new Exception('Numero ospiti deve essere maggiore di 0');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email non valida');
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date)) {
        throw new Exception('Formato data non valido');
    }

    if ($booking_date < date('Y-m-d')) {
        throw new Exception('Non è possibile prenotare per date passate');
    }

    // 3. TROVA OVERRIDE_ID (ESATTO COME ADMIN)
    log_booking("STEP 1: Cerca override_id per evento $experience_id, data $booking_date, ora $booking_time");
    
    $override_sql = "SELECT id FROM calendar_overrides 
                     WHERE event_id = $experience_id 
                     AND date = '$booking_date' 
                     AND time = '$booking_time' 
                     AND override_type = 'manual_booking'";
    
    log_booking("Query override: $override_sql");
    $override_result = db_fetch_assoc($override_sql);
    
    if (!$override_result) {
        log_booking("❌ ERRORE: Override non trovato");
        throw new Exception('Slot orario non disponibile per la data selezionata.');
    }
    
    $override_id = $override_result['id'];
    log_booking("✅ Override trovato: ID $override_id");

    // 4. OTTIENI DETTAGLI SLOT (DIRETTO)
    log_booking("STEP 2: Ottengo dettagli slot direttamente");
    
    $slot_sql = "SELECT co.*, e.title as event_title, e.price as event_price 
                 FROM calendar_overrides co 
                 LEFT JOIN events e ON co.event_id = e.id 
                 WHERE co.id = $override_id";
    $slot_details = db_fetch_assoc($slot_sql);
    
    if (!$slot_details) {
        log_booking("❌ ERRORE: Slot non trovato");
        throw new Exception('Slot non trovato');
    }
    
    log_booking("✅ Slot details ottenuti: " . json_encode($slot_details));

    // 5. VERIFICA DISPONIBILITÀ (DIRETTO)
    log_booking("STEP 3: Verifica disponibilità direttamente");
    
    // Verifica prenotazioni esistenti per la stessa data, ora ed evento
    $bookings_sql = "SELECT guests_count FROM experience_bookings 
                     WHERE event_id = $experience_id 
                     AND booking_date = '$booking_date' 
                     AND booking_time = '$booking_time' 
                     AND status != 'cancelled'";
    $existing_bookings = db_fetch_all($bookings_sql);
    $total_booked = 0;
    foreach ($existing_bookings as $booking) {
        $total_booked += $booking['guests_count'];
    }
    
    $capacity = $slot_details['capacity'] ?? 10; // Default capacity
    log_booking("Prenotazioni esistenti: $total_booked ospiti su capacità $capacity");
    
    if (($total_booked + $guests) > $capacity) {
        log_booking("❌ ERRORE: Capacità insufficiente ($total_booked + $guests > $capacity)");
        throw new Exception('Capacità slot insufficiente per questa prenotazione');
    }
    
    log_booking("✅ Disponibilità verificata");

    // 6. GESTIONE UTENTE (Robusta)
    log_booking("STEP 4: Gestione utente");
    
    // Usa first_name e last_name separatamente dal frontend
    $guest_name = trim($first_name);
    $guest_surname = trim($data['last_name'] ?? '');
    
    log_booking("Nome ricevuto: guest_name='$guest_name', guest_surname='$guest_surname'");
    
    // Verifica utente esistente con query diretta (controlla anche se ha password)
    $existing_user_sql = "SELECT id, password FROM users WHERE email = '" . db_escape($email) . "'";
    $existing_user = db_fetch_assoc($existing_user_sql);
    $is_new_user = false;
    
    if ($existing_user) {
        $user_id = $existing_user['id'];
        $has_password = !empty($existing_user['password']);
        
        // Aggiorna i dati dell'utente esistente (contatti e newsletter)
        $update_fields = [];
        
        // Aggiorna sempre telefono e indirizzo se forniti (potrebbero essere cambiati)
        if (!empty($phone)) {
            $update_fields[] = "phone = '" . db_escape($phone) . "'";
        }
        if (!empty($shipping_address)) {
            $update_fields[] = "shipping_address = '" . db_escape($shipping_address) . "'";
        }
        
        // Aggiorna il consenso newsletter se fornito
        if ($newsletter_consent) {
            // Controlla se l'utente ha già dato il consenso
            $check_consent_sql = "SELECT newsletter_consent FROM users WHERE id = $user_id";
            $current_consent = db_fetch_assoc($check_consent_sql);
            
            // Se non ha ancora dato il consenso, aggiornalo
            if (!$current_consent['newsletter_consent']) {
                $update_fields[] = "newsletter_consent = 1";
                $update_fields[] = "newsletter_consent_date = NOW()";
                $update_fields[] = "newsletter_source = 'esperienza'";
                $update_fields[] = "newsletter_managed = 0";
                log_booking("✅ Consenso newsletter da aggiornare per utente esistente ID: $user_id");
            } else {
                log_booking("ℹ️ Utente ID $user_id ha già dato il consenso newsletter");
            }
        }
        
        // Esegui l'UPDATE se ci sono campi da aggiornare
        if (!empty($update_fields)) {
            $update_sql = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE id = $user_id";
            
            if (db_query($update_sql)) {
                log_booking("✅ Dati utente aggiornati per ID: $user_id");
            } else {
                log_booking("⚠️ Errore nell'aggiornamento dati utente ID: $user_id");
            }
        }
        
        if (!$has_password) {
            // Utente esiste ma non ha password → trattalo come nuovo utente per il form password
            $is_new_user = true;
            log_booking("✅ Utente esistente SENZA password: ID $user_id (richiederà password)");
        } else {
            log_booking("✅ Utente esistente CON password: ID $user_id");
        }
    } else {
        $is_new_user = true;
        // Crea nuovo utente con query diretta e nuovi campi
        $newsletter_date = $newsletter_consent ? 'NOW()' : 'NULL';
        $newsletter_source = $newsletter_consent ? "'esperienza'" : 'NULL';
        $user_insert_sql = "
            INSERT INTO users (first_name, last_name, email, phone, shipping_address, newsletter_consent, newsletter_consent_date, newsletter_source, newsletter_managed, role, is_active, privacy_accepted, created_at)
            VALUES (
                '" . db_escape($guest_name) . "',
                '" . db_escape($guest_surname) . "',
                '" . db_escape($email) . "',
                '" . db_escape($phone) . "',
                '" . db_escape($shipping_address) . "',
                $newsletter_consent,
                $newsletter_date,
                $newsletter_source,
                0,
                'customer',
                1,
                1,
                NOW()
            )
        ";
        
        if (db_query($user_insert_sql)) {
            $user_id = db_last_insert_id();
            log_booking("✅ Nuovo utente creato: ID $user_id");
        } else {
            throw new Exception('Errore nella creazione dell\'account utente.');
        }
    }

    // 7. DETERMINA STATUS (Dal metadata dello slot come admin)
    log_booking("STEP 5: Determina status prenotazione");
    
    $slot_metadata = json_decode($slot_details['note'], true) ?? [];
    $booking_mode = $slot_metadata['booking_mode'] ?? 'confirm';
    $status = ($booking_mode === 'realtime') ? 'confirmed' : 'pending';
    
    // Determina payment_status (sarà aggiornato dopo il calcolo del prezzo finale)
    $payment_status = 'unpaid'; // Default, sarà aggiornato se gift card copre tutto
    
    log_booking("Booking mode: $booking_mode, Status: $status, Payment Status: $payment_status");

    // 8. CALCOLA PREZZO CON SUDDIVISIONE OSPITI + EXTRAS
    log_booking("STEP 8: Calcolo prezzo con suddivisione ospiti");
    
    // Recupera i dati di suddivisione ospiti e prezzi dal frontend
    $adults = (int)($data['adults'] ?? $guests); // Fallback al totale se non specificato
    $teens = (int)($data['teens_9_17'] ?? $data['teens_11_16'] ?? 0); // Compatibilità con vecchi nomi
    $children = (int)($data['children_5_8'] ?? $data['children_0_11'] ?? 0); // Compatibilità con vecchi nomi
    $babies = (int)($data['babies_0_4'] ?? 0);
    
    // Recupera prezzi dall'evento
    $event_sql = "SELECT price, baby_price, child_price, teen_price FROM events WHERE id = $experience_id";
    $event_data = db_fetch_assoc($event_sql);
    
    $base_price = $event_data['price'] ?? 0;
    $baby_price = $event_data['baby_price'] ?? 0;
    $child_price = $event_data['child_price'] ?? 0;
    $teen_price = $event_data['teen_price'] ?? 0;
    
    // Calcola il totale in base alla suddivisione
    $total_amount = ($adults * $base_price) + ($teens * $teen_price) + ($children * $child_price) + ($babies * $baby_price);

    // Extras (opzionali) dal frontend: JSON [{extra_id, price, quantity}]
    $extras_json = $data['extras'] ?? '';
    $extras = [];
    if (!empty($extras_json)) {
        $decoded = json_decode($extras_json, true);
        if (is_array($decoded)) { $extras = $decoded; }
    }
    $extras_total = 0;
    foreach ($extras as $ex) {
        $q = (int)($ex['quantity'] ?? 0);
        $p = (float)($ex['price'] ?? 0);
        if ($q > 0 && $p >= 0) { $extras_total += ($q * $p); }
    }
    $total_amount += $extras_total;
    
    log_booking("Calcolo prezzo dettagliato:");
    log_booking("- Adulti: $adults × $base_price = " . ($adults * $base_price));
    log_booking("- Ragazzi (9-17): $teens × $teen_price = " . ($teens * $teen_price));
    log_booking("- Bambini (5-8): $children × $child_price = " . ($children * $child_price));
    log_booking("- Neonati (0-4): $babies × $baby_price = " . ($babies * $baby_price));
    log_booking("- Totale: $total_amount");
    
    // 8.1. CALCOLA SCONTO COUPON SE APPLICATO
    $coupon_discount_amount = 0;
    $gift_card_used_amount = 0;
    $final_amount = $total_amount;
    
    if (!empty($coupon_code)) {
        log_booking("STEP 8.1: Calcolo sconto coupon '$coupon_code'");
        
        // Verifica coupon nel database
        $coupon_sql = "SELECT * FROM coupons 
                       WHERE code = '" . db_escape($coupon_code) . "' 
                       AND is_active = 1 
                       AND (valid_from IS NULL OR valid_from <= NOW()) 
                       AND (valid_until IS NULL OR valid_until >= NOW())
                       LIMIT 1";
        
        $coupon = db_fetch_assoc($coupon_sql);
        
        if ($coupon) {
            log_booking("✅ Coupon trovato: " . json_encode($coupon));
            
            // Calcola sconto
            if ($coupon['discount_type'] === 'percentage') {
                $coupon_discount_amount = $total_amount * ($coupon['discount_value'] / 100);
                log_booking("Sconto percentuale: {$coupon['discount_value']}% = €$coupon_discount_amount");
            } else {
                $coupon_discount_amount = min($coupon['discount_value'], $total_amount);
                log_booking("Sconto fisso: €{$coupon['discount_value']} = €$coupon_discount_amount");
            }
            
            $final_amount = max(0, $total_amount - $coupon_discount_amount);
            log_booking("Prezzo finale dopo sconto coupon: €$final_amount");
        } else {
            log_booking("⚠️ Coupon '$coupon_code' non trovato o non valido");
            $coupon_code = ''; // Reset coupon code se non valido
        }
    }
    
    // 8.2. CALCOLA SCONTO GIFT CARD SE APPLICATA
    if (!empty($gift_card_code)) {
        log_booking("STEP 8.2: Calcolo sconto gift card '$gift_card_code'");
        
        // Verifica gift card nel database
        $gift_card_sql = "SELECT * FROM gift_cards 
                          WHERE code = '" . db_escape($gift_card_code) . "' 
                          AND payment_status = 'paid' 
                          AND status = 'active' 
                          AND expiry_date >= CURDATE() 
                          AND remaining_balance > 0
                          LIMIT 1";
        
        $gift_card = db_fetch_assoc($gift_card_sql);
        
        if ($gift_card) {
            log_booking("✅ Gift Card trovata: " . json_encode($gift_card));
            
            // Calcola quanto utilizzare della gift card
            $gift_card_used_amount = min($final_amount, $gift_card['remaining_balance']);
            $final_amount = max(0, $final_amount - $gift_card_used_amount);
            
            log_booking("Gift Card utilizzata: €$gift_card_used_amount");
            log_booking("Prezzo finale dopo gift card: €$final_amount");
            
            // 8.3. VERIFICA SE GIFT CARD COPRE TUTTO IL COSTO
            if ($final_amount == 0) {
                log_booking("GIFT CARD COPRE TUTTO IL COSTO - Procedi con logica normale (status: pending, payment_status: paid)");
                // Non uscire qui, continua con la logica normale
                // La prenotazione verrà creata con status 'pending' e payment_status 'paid'
                // La cantina dovrà comunque confermare la prenotazione
                // Il pagamento è già stato fatto tramite gift card
                $payment_status = 'paid';
            }
        } else {
            log_booking("⚠️ Gift Card '$gift_card_code' non trovata o non valida");
            $gift_card_code = ''; // Reset gift card code se non valida
        }
    }
    
    // Verifica che il totale ospiti corrisponda (INCLUDE BABIES!)
    $total_guests_calculated = $adults + $teens + $children + $babies;
    if ($total_guests_calculated !== $guests) {
        log_booking("⚠️ ATTENZIONE: Discrepanza ospiti - Totale calcolato: $total_guests_calculated vs Ricevuto: $guests");
        // Usa il totale calcolato dalla suddivisione
        $guests = $total_guests_calculated;
    }

    // 9. PREPARA DATI BOOKING (FORMATO ESATTO ADMIN)
    log_booking("STEP 6: Prepara dati prenotazione per BookingModel");
    
    // Assicuriamoci che guest_name non sia mai NULL
    if (empty($guest_name)) {
        $guest_name = 'Guest'; // Valore di fallback
        log_booking("⚠️ ATTENZIONE: guest_name era vuoto, impostato valore di fallback");
    }
    
    $booking_data = [
        'event_id' => $experience_id,
        'user_id' => $user_id,
        'guest_name' => $guest_name,
        'guest_surname' => $guest_surname ?: '', // Assicuriamoci che non sia mai NULL
        'guest_email' => $email,
        'guest_phone' => $phone,
        'shipping_address' => $shipping_address,
        'booking_date' => $booking_date,
        'booking_time' => $booking_time,
        'guests_count' => $guests,
        'adults' => $adults,
        'teens_9_17' => $teens,
        'children_5_8' => $children,
        'babies_0_4' => $babies,
        'adult_price_used' => $base_price,
        'teen_price_used' => $teen_price,
        'child_price_used' => $child_price,
        'baby_price_used' => $baby_price,
        'language' => $language_text,
        'selected_language' => $selected_language,
        'special_requests' => $notes,
        'event_location' => $slot_details['location'] ?? 'Monforte d\'Alba',
        'experience_title' => $slot_details['event_title'] ?? 'Esperienza Josetta Saffirio',
        'total_amount' => $total_amount,
        'status' => $status,
        'payment_status' => $payment_status,
        'source' => 'website',
        'notes' => $notes,
        'coupon_code' => $coupon_code,
        'gift_card_code' => $gift_card_code,
        'gift_card_used_amount' => $gift_card_used_amount,
        'newsletter_consent' => $newsletter_consent,
        'extra_data' => !empty($extras) ? json_encode(['extras' => $extras, 'extras_total' => $extras_total], JSON_UNESCAPED_UNICODE) : null
    ];
    
    // Verifica finale che non ci siano valori NULL nei campi obbligatori
    foreach (['guest_name', 'guest_surname', 'guest_email', 'guest_phone'] as $required_field) {
        if ($booking_data[$required_field] === null) {
            log_booking("❌ ERRORE: Campo $required_field è NULL prima dell'inserimento");
            throw new Exception("Campo $required_field non può essere vuoto");
        }
    }
    
    log_booking("Dati booking preparati: " . json_encode($booking_data));

    // 10. CREA PRENOTAZIONE PROVVISORIA (in failed_experience_bookings)
    log_booking("STEP 7: Creazione prenotazione PROVVISORIA (failed_experience_bookings)");
    
    // Assicurati esista la tabella provvisoria con stesso schema
    db_query("CREATE TABLE IF NOT EXISTS failed_experience_bookings LIKE experience_bookings");
    
    // IMPORTANTE: Verifica se esiste già una prenotazione provvisoria creata negli ultimi 2 minuti
    // SOLO per evitare doppi click/submit accidentali, NON per aggiornare prenotazioni vecchie
    $existing_booking = null;
    $booking_id = null;
    $booking_number = null;
    
    // Cerca SOLO prenotazioni create negli ultimi 2 minuti con stesso email, data, ora E user_id
    // Questo previene doppi click ma permette prenotazioni multiple della stessa persona
    $user_id_check = !empty($booking_data['user_id']) ? "AND user_id = " . (int)$booking_data['user_id'] : "AND (user_id IS NULL OR user_id = 0)";
    $check_existing_sql = "
        SELECT id, booking_number, created_at
        FROM failed_experience_bookings 
        WHERE guest_email = '" . db_escape($booking_data['guest_email']) . "'
        AND booking_date = '" . db_escape($booking_data['booking_date']) . "'
        AND booking_time = '" . db_escape($booking_data['booking_time']) . "'
        AND event_id = " . (int)$booking_data['event_id'] . "
        AND status = 'pending'
        $user_id_check
        AND created_at >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)
        ORDER BY created_at DESC
        LIMIT 1
    ";
    
    $existing_booking = db_fetch_assoc($check_existing_sql);
    
    if ($existing_booking) {
        // Prenotazione esistente trovata creata negli ultimi 2 minuti - probabilmente doppio click
        // Aggiorna invece di inserire per evitare duplicati
        $booking_id = (int)$existing_booking['id'];
        $booking_number = $existing_booking['booking_number'];
        $created_at = $existing_booking['created_at'] ?? 'unknown';
        log_booking("⚠️ Prenotazione esistente trovata (ID: $booking_id, Number: $booking_number, Creata: $created_at) - Probabile doppio click, aggiorno invece di inserire");
        
        // Aggiorna la prenotazione esistente
        $update_sql = "UPDATE failed_experience_bookings SET
            guest_name = '" . db_escape($booking_data['guest_name']) . "',
            guest_surname = '" . db_escape($booking_data['guest_surname']) . "',
            guest_phone = '" . db_escape($booking_data['guest_phone']) . "',
            shipping_address = '" . db_escape($booking_data['shipping_address']) . "',
            guests_count = {$booking_data['guests_count']},
            adults = {$booking_data['adults']},
            teens_9_17 = {$booking_data['teens_9_17']},
            children_5_8 = {$booking_data['children_5_8']},
            babies_0_4 = {$booking_data['babies_0_4']},
            adult_price_used = {$booking_data['adult_price_used']},
            teen_price_used = {$booking_data['teen_price_used']},
            child_price_used = {$booking_data['child_price_used']},
            baby_price_used = {$booking_data['baby_price_used']},
            language = '" . db_escape($booking_data['language']) . "',
            selected_language = '" . db_escape($booking_data['selected_language']) . "',
            special_requests = '" . db_escape($booking_data['special_requests']) . "',
            event_location = '" . db_escape($booking_data['event_location']) . "',
            experience_title = '" . db_escape($booking_data['experience_title']) . "',
            total_amount = {$booking_data['total_amount']},
            coupon_code = '" . db_escape($coupon_code) . "',
            coupon_discount_amount = $coupon_discount_amount,
            gift_card_code = '" . db_escape($gift_card_code) . "',
            gift_card_used_amount = $gift_card_used_amount,
            final_amount = $final_amount,
            newsletter_consent = {$booking_data['newsletter_consent']},
            extra_data = " . (!empty($booking_data['extra_data']) ? "'" . db_escape($booking_data['extra_data']) . "'" : "NULL") . ",
            updated_at = NOW()
            WHERE id = $booking_id
        ";
        
        if (!db_query($update_sql)) {
            log_booking("❌ ERRORE: Aggiornamento prenotazione fallito");
            throw new Exception('Abbiamo riscontrato un problema al momento. Riprova.');
        }
        
        log_booking("✅ Prenotazione aggiornata con ID: $booking_id");
    } else {
        // Nessuna prenotazione esistente - crea nuova
        // Genera numero prenotazione
        $booking_number = 'JS' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Verifica unicità del booking_number
        $check_booking_number = db_fetch_assoc("SELECT id FROM failed_experience_bookings WHERE booking_number = '$booking_number' LIMIT 1");
        while ($check_booking_number) {
            $booking_number = 'JS' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $check_booking_number = db_fetch_assoc("SELECT id FROM failed_experience_bookings WHERE booking_number = '$booking_number' LIMIT 1");
        }
        
        log_booking("📝 Creazione nuova prenotazione con booking_number: $booking_number");

        // Inserisci prenotazione provvisoria con nuovi campi inclusi coupon e gift card
        $insert_sql = "INSERT INTO failed_experience_bookings (
            event_id, user_id, guest_name, guest_surname, guest_email, 
            guest_phone, shipping_address, booking_date, booking_time, guests_count, 
            adults, teens_9_17, children_5_8, babies_0_4, 
            adult_price_used, teen_price_used, child_price_used, baby_price_used,
            language, selected_language, special_requests, event_location, experience_title,
            total_amount, status, payment_status, source, notes, 
            coupon_code, coupon_discount_amount, gift_card_code, gift_card_used_amount, 
            final_amount, newsletter_consent, booking_number, created_at, extra_data
        ) VALUES (
            {$booking_data['event_id']}, {$booking_data['user_id']}, 
            '" . db_escape($booking_data['guest_name']) . "', 
            '" . db_escape($booking_data['guest_surname']) . "', 
            '" . db_escape($booking_data['guest_email']) . "', 
            '" . db_escape($booking_data['guest_phone']) . "', 
            '" . db_escape($booking_data['shipping_address']) . "', 
            '" . db_escape($booking_data['booking_date']) . "', 
            '" . db_escape($booking_data['booking_time']) . "', 
            {$booking_data['guests_count']}, 
            {$booking_data['adults']}, 
            {$booking_data['teens_9_17']}, 
            {$booking_data['children_5_8']}, 
            {$booking_data['babies_0_4']}, 
            {$booking_data['adult_price_used']}, 
            {$booking_data['teen_price_used']}, 
            {$booking_data['child_price_used']}, 
            {$booking_data['baby_price_used']}, 
            '" . db_escape($booking_data['language']) . "', 
            '" . db_escape($booking_data['selected_language']) . "', 
            '" . db_escape($booking_data['special_requests']) . "', 
            '" . db_escape($booking_data['event_location']) . "', 
            '" . db_escape($booking_data['experience_title']) . "', 
            {$booking_data['total_amount']}, 
            '" . db_escape($booking_data['status']) . "', 
            '" . db_escape($booking_data['payment_status']) . "', 
            '" . db_escape($booking_data['source']) . "', 
            '" . db_escape($booking_data['notes']) . "', 
            '" . db_escape($coupon_code) . "', 
            $coupon_discount_amount, 
            '" . db_escape($gift_card_code) . "', 
            $gift_card_used_amount, 
            $final_amount, 
            {$booking_data['newsletter_consent']}, 
            '$booking_number', NOW(),
            " . (!empty($booking_data['extra_data']) ? "'" . db_escape($booking_data['extra_data']) . "'" : "NULL") . "
        )";
        
        try {
            $result = db_query($insert_sql);
            if (!$result) {
                // Verifica se è un errore di duplicate key
                $conn = db_connect();
                $error = $conn->error ?? '';
                if (strpos($error, 'Duplicate entry') !== false || strpos($error, 'PRIMARY') !== false) {
                    log_booking("⚠️ Errore duplicate key rilevato - Tentativo aggiornamento prenotazione esistente");
                    // Prova a recuperare la prenotazione esistente e aggiornarla
                    $existing_booking_retry = db_fetch_assoc($check_existing_sql);
                    if ($existing_booking_retry) {
                        $booking_id = (int)$existing_booking_retry['id'];
                        $booking_number = $existing_booking_retry['booking_number'];
                        // Aggiorna invece di inserire
                        $update_sql = "UPDATE failed_experience_bookings SET
                            guest_name = '" . db_escape($booking_data['guest_name']) . "',
                            guest_surname = '" . db_escape($booking_data['guest_surname']) . "',
                            guest_phone = '" . db_escape($booking_data['guest_phone']) . "',
                            shipping_address = '" . db_escape($booking_data['shipping_address']) . "',
                            guests_count = {$booking_data['guests_count']},
                            adults = {$booking_data['adults']},
                            teens_9_17 = {$booking_data['teens_9_17']},
                            children_5_8 = {$booking_data['children_5_8']},
                            babies_0_4 = {$booking_data['babies_0_4']},
                            adult_price_used = {$booking_data['adult_price_used']},
                            teen_price_used = {$booking_data['teen_price_used']},
                            child_price_used = {$booking_data['child_price_used']},
                            baby_price_used = {$booking_data['baby_price_used']},
                            language = '" . db_escape($booking_data['language']) . "',
                            selected_language = '" . db_escape($booking_data['selected_language']) . "',
                            special_requests = '" . db_escape($booking_data['special_requests']) . "',
                            event_location = '" . db_escape($booking_data['event_location']) . "',
                            experience_title = '" . db_escape($booking_data['experience_title']) . "',
                            total_amount = {$booking_data['total_amount']},
                            coupon_code = '" . db_escape($coupon_code) . "',
                            coupon_discount_amount = $coupon_discount_amount,
                            gift_card_code = '" . db_escape($gift_card_code) . "',
                            gift_card_used_amount = $gift_card_used_amount,
                            final_amount = $final_amount,
                            newsletter_consent = {$booking_data['newsletter_consent']},
                            extra_data = " . (!empty($booking_data['extra_data']) ? "'" . db_escape($booking_data['extra_data']) . "'" : "NULL") . ",
                            updated_at = NOW()
                            WHERE id = $booking_id
                        ";
                        if (db_query($update_sql)) {
                            log_booking("✅ Prenotazione aggiornata dopo errore duplicate key (ID: $booking_id)");
                        } else {
                            log_booking("❌ ERRORE: Aggiornamento prenotazione fallito dopo duplicate key");
                            throw new Exception('Abbiamo riscontrato un problema al momento. Riprova.');
                        }
                    } else {
                        log_booking("❌ ERRORE: Duplicate key ma prenotazione esistente non trovata");
                        throw new Exception('Abbiamo riscontrato un problema al momento. Riprova.');
                    }
                } else {
                    log_booking("❌ ERRORE: Inserimento prenotazione fallito: " . $error);
                    throw new Exception('Abbiamo riscontrato un problema al momento. Riprova.');
                }
            } else {
                $booking_id = db_last_insert_id();
                log_booking("✅ Prenotazione creata con ID: $booking_id");
            }
        } catch (Exception $e) {
            // Se è già un'Exception con messaggio user-friendly, rilanciala
            if (strpos($e->getMessage(), 'Abbiamo riscontrato') !== false) {
                throw $e;
            }
            // Altrimenti cattura l'errore e mostra messaggio user-friendly
            log_booking("❌ ERRORE: " . $e->getMessage());
            throw new Exception('Abbiamo riscontrato un problema al momento. Riprova.');
        }
    }

    // 11. GESTIONE CASO TOTALE 0€ (Gift Card o Coupon copre tutto)
    // Se il totale è 0€, spostiamo immediatamente la prenotazione in experience_bookings
    // e utilizziamo la gift card (non aspettiamo Stripe)
    if ($final_amount == 0) {
        log_booking("STEP 11: Totale 0€ - Spostamento immediato in experience_bookings e utilizzo gift card");
        
        // Ottieni la prenotazione provvisoria
        $new_booking_sql = "SELECT * FROM failed_experience_bookings WHERE id = $booking_id";
        $new_booking = db_fetch_assoc($new_booking_sql);
        
        if ($new_booking) {
            // Sposta la prenotazione in experience_bookings
            // Escludi l'ID e le colonne vecchie per evitare duplicati e errori SQL
            $fields = array_keys($new_booking);
            $fields = array_filter($fields, function($f) { 
                // Escludi ID e colonne vecchie che non esistono più
                return $f !== 'id' && $f !== 'teens_11_16' && $f !== 'children_0_11'; 
            });
            $fieldsList = '`' . implode('`,`', $fields) . '`';
            $values = [];
            foreach ($fields as $f) {
                $val = $new_booking[$f];
                if ($val === null) {
                    $values[] = 'NULL';
                } else {
                    $values[] = "'" . db_escape((string)$val) . "'";
                }
            }
            $valuesList = implode(',', $values);
            
            $move_sql = "INSERT INTO experience_bookings ($fieldsList) VALUES ($valuesList)";
            if (db_query($move_sql)) {
                $new_booking_id = db_last_insert_id();
                log_booking("✅ Prenotazione spostata in experience_bookings con ID: $new_booking_id");
                
                // Aggiorna booking_id per la risposta
                $booking_id = $new_booking_id;
                
                // Rimuovi dalla tabella provvisoria
                db_query("DELETE FROM failed_experience_bookings WHERE id = " . (int)$new_booking['id']);
                log_booking("✅ Prenotazione rimossa da failed_experience_bookings");
                
                // Utilizza la gift card immediatamente se presente
                if (!empty($gift_card_code) && $gift_card_used_amount > 0) {
                    log_booking("STEP 11.1: Utilizzo immediato gift card per totale 0€");
                    
                    // IMPORTANTE: Verifica PRIMA se esiste già un record di utilizzo per questa prenotazione
                    // usando il booking_number (più affidabile del booking_id)
                    $check_existing_usage = db_fetch_assoc("
                        SELECT gcu.id 
                        FROM gift_card_usage gcu
                        INNER JOIN experience_bookings eb ON gcu.booking_id = eb.id
                        WHERE eb.booking_number = '" . db_escape($booking_number) . "'
                        LIMIT 1
                    ");
                    
                    if ($check_existing_usage) {
                        log_booking("⚠️ Gift card già utilizzata per questa prenotazione (booking_number: $booking_number) - Skip doppio utilizzo");
                    } else {
                        // Verifica anche con booking_id (per sicurezza)
                        $check_existing_usage_id = db_fetch_assoc("
                            SELECT id FROM gift_card_usage 
                            WHERE booking_id = " . (int)$new_booking_id . " 
                            LIMIT 1
                        ");
                        
                        if ($check_existing_usage_id) {
                            log_booking("⚠️ Gift card già utilizzata per questa prenotazione (booking_id: $new_booking_id) - Skip doppio utilizzo");
                        } else {
                            // Recupera la gift card
                            $gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE code = '" . db_escape($gift_card_code) . "' AND status = 'active' LIMIT 1");
                            
                            if ($gift_card && $gift_card['remaining_balance'] >= $gift_card_used_amount) {
                                // IMPORTANTE: Usa transazione con lock per evitare race conditions
                                // Questo garantisce che solo un processo possa aggiornare la gift card
                                db_query('START TRANSACTION');
                                
                                try {
                                    // Lock esplicito sulla gift card per evitare race conditions
                                    $lock_gc_sql = "SELECT * FROM gift_cards WHERE id = " . (int)$gift_card['id'] . " FOR UPDATE";
                                    db_query($lock_gc_sql);
                                    
                                    // Verifica di nuovo se esiste già un record di utilizzo (con lock)
                                    $check_usage_locked = db_fetch_assoc("
                                        SELECT gcu.id 
                                        FROM gift_card_usage gcu
                                        INNER JOIN experience_bookings eb ON gcu.booking_id = eb.id
                                        WHERE eb.booking_number = '" . db_escape($booking_number) . "'
                                        LIMIT 1
                                    ");
                                    
                                    if ($check_usage_locked) {
                                        // La gift card è già stata utilizzata
                                        db_query('ROLLBACK');
                                        log_booking("⚠️ Gift card già utilizzata per booking $booking_number - Skip doppio utilizzo (con lock)");
                                    } else {
                                        // Verifica anche con booking_id
                                        $check_usage_id_locked = db_fetch_assoc("
                                            SELECT id FROM gift_card_usage 
                                            WHERE gift_card_id = " . (int)$gift_card['id'] . " 
                                            AND booking_id = " . (int)$new_booking_id . " 
                                            LIMIT 1
                                        ");
                                        
                                        if ($check_usage_id_locked) {
                                            // La gift card è già stata utilizzata
                                            db_query('ROLLBACK');
                                            log_booking("⚠️ Gift card già utilizzata per booking $booking_number - Skip doppio utilizzo (verifica booking_id con lock)");
                                        } else {
                                            // Recupera la gift card con lock per verificare il credito
                                            $gc_locked = db_fetch_assoc("SELECT remaining_balance FROM gift_cards WHERE id = " . (int)$gift_card['id'] . " FOR UPDATE");
                                            
                                            if ($gc_locked && $gc_locked['remaining_balance'] >= $gift_card_used_amount) {
                                                // IMPORTANTE: Il trigger update_gift_card_balance_after_usage aggiorna automaticamente
                                                // remaining_balance, used_amount, usage_count, last_used_date quando inseriamo in gift_card_usage
                                                // Quindi NON facciamo UPDATE manuale, solo INSERT
                                                
                                                // Crea record di utilizzo (il trigger aggiornerà automaticamente gift_cards)
                                                $usage_sql = "INSERT INTO gift_card_usage (gift_card_id, booking_id, amount_used, usage_type, usage_description, used_at) 
                                                             VALUES (" . (int)$gift_card['id'] . ", 
                                                                     " . (int)$new_booking_id . ", 
                                                                     " . (float)$gift_card_used_amount . ", 
                                                                     'booking', 
                                                                     'Utilizzo per prenotazione #$booking_number', 
                                                                     NOW())";
                                                
                                                if (db_query($usage_sql)) {
                                                    // Commit transazione
                                                    db_query('COMMIT');
                                                    
                                                    log_booking("✅ Gift card utilizzata: €$gift_card_used_amount");
                                                    log_booking("✅ Record utilizzo gift card creato");
                                                    
                                                    // Recupera il nuovo credito residuo
                                                    $updated_gift_card = db_fetch_assoc("SELECT remaining_balance FROM gift_cards WHERE id = " . (int)$gift_card['id']);
                                                    $new_remaining_balance = $updated_gift_card['remaining_balance'] ?? 0;
                                                    
                                                    // Il credito residuo rimane sulla gift card originale
                                                    // Non generiamo più una nuova gift card, lasciamo il credito residuo sulla stessa
                                                    if ($new_remaining_balance > 0) {
                                                        log_booking("✅ Credito residuo rimasto sulla gift card originale: €$new_remaining_balance");
                                                        log_booking("✅ La gift card " . $gift_card['code'] . " è ancora utilizzabile con credito residuo di €$new_remaining_balance");
                                                        
                                                        // Aggiungi alla risposta per mostrare il credito residuo
                                                        $response['gift_card_remaining_balance'] = [
                                                            'code' => $gift_card['code'],
                                                            'remaining_balance' => $new_remaining_balance
                                                        ];
                                                    }
                                                } else {
                                                    db_query('ROLLBACK');
                                                    log_booking("⚠️ Errore inserimento record utilizzo gift card");
                                                }
                                            } else {
                                                // Credito insufficiente
                                                db_query('ROLLBACK');
                                                log_booking("⚠️ Gift card non aggiornata - Credito insufficiente");
                                            }
                                        }
                                    }
                                } catch (Exception $e) {
                                    db_query('ROLLBACK');
                                    log_booking("⚠️ Errore transazione gift card: " . $e->getMessage());
                                }
                            } else {
                                log_booking("⚠️ Gift card non trovata o credito insufficiente");
                            }
                        }
                    }
                }
            } else {
                log_booking("❌ Errore spostamento prenotazione in experience_bookings");
            }
        }
    } else {
        // 11. GIFT CARD CON UTILIZZO PARZIALE (final_amount > 0)
        // IMPORTANTE: Quando final_amount > 0, la prenotazione è ancora in failed_experience_bookings
        // NON possiamo inserire il record in gift_card_usage perché la foreign key booking_id
        // fa riferimento a experience_bookings.id, non a failed_experience_bookings.id
        // Il record in gift_card_usage verrà creato dal webhook di Stripe quando la prenotazione
        // viene spostata in experience_bookings dopo il pagamento
        // Qui salviamo solo le informazioni nella prenotazione provvisoria
        log_booking("STEP 11: Verifica utilizzo gift card parziale (final_amount > 0)");
        log_booking("DEBUG: final_amount = €$final_amount");
        log_booking("DEBUG: gift_card_code = " . ($gift_card_code ?? 'NULL'));
        log_booking("DEBUG: gift_card_used_amount = €$gift_card_used_amount");
        log_booking("DEBUG: booking_id = $booking_id");
        log_booking("DEBUG: booking_number = $booking_number");
        
        if (!empty($gift_card_code) && $gift_card_used_amount > 0) {
            log_booking("STEP 11: Salvataggio info gift card per utilizzo futuro (final_amount > 0)");
            log_booking("Gift card code: $gift_card_code, Importo da utilizzare: €$gift_card_used_amount");
            
            // IMPORTANTE: Verifica se esiste già un record di utilizzo per questa prenotazione
            // usando il booking_number (più affidabile del booking_id quando la prenotazione è ancora provvisoria)
                $check_existing_usage_number = db_fetch_assoc("
                    SELECT gcu.id 
                    FROM gift_card_usage gcu
                    WHERE gcu.usage_description LIKE '%" . db_escape($booking_number) . "%'
                    LIMIT 1
                ");
                
                if ($check_existing_usage_number) {
                    log_booking("⚠️ Gift card già utilizzata per questa prenotazione (booking_number: $booking_number) - Skip doppio utilizzo");
                } else {
                // Recupera la gift card per verificare che esista e sia valida
                    $gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE code = '" . db_escape($gift_card_code) . "' AND status = 'active' LIMIT 1");
                    
                    log_booking("DEBUG: Gift card recuperata: " . json_encode($gift_card));
                    
                    if ($gift_card) {
                        log_booking("DEBUG: Gift card remaining_balance: €" . $gift_card['remaining_balance']);
                        log_booking("DEBUG: Gift card id: " . $gift_card['id']);
                    
                    // Verifica che il credito sia sufficiente
                    $actual_amount_to_use = min($gift_card_used_amount, $gift_card['remaining_balance'] ?? 0);
                                    
                    if ($actual_amount_to_use > 0) {
                        log_booking("✅ Gift card valida e credito sufficiente: €$actual_amount_to_use");
                        log_booking("ℹ️ Il record in gift_card_usage verrà creato dal webhook di Stripe quando la prenotazione verrà spostata in experience_bookings");
                                            
                                            // Aggiorna l'importo utilizzato nella prenotazione provvisoria
                        // Il webhook di Stripe userà queste informazioni per creare il record in gift_card_usage
                                            db_query("UPDATE failed_experience_bookings SET gift_card_used_amount = " . (float)$actual_amount_to_use . " WHERE id = " . (int)$booking_id);
                                            
                                            // Aggiorna anche final_amount nella prenotazione provvisoria
                                            db_query("UPDATE failed_experience_bookings SET final_amount = total_amount - " . (float)$actual_amount_to_use . " WHERE id = " . (int)$booking_id);
                        
                        log_booking("✅ Informazioni gift card salvate nella prenotazione provvisoria");
                        log_booking("✅ Il webhook di Stripe creerà il record in gift_card_usage dopo il pagamento");
                                        } else {
                        log_booking("⚠️ Gift card non aggiornata - Credito insufficiente (remaining_balance: " . ($gift_card['remaining_balance'] ?? 0) . ", richiesto: $gift_card_used_amount)");
                        }
                    } else {
                        log_booking("⚠️ Gift card non trovata o non attiva");
                        log_booking("DEBUG: Query gift card: SELECT * FROM gift_cards WHERE code = '" . db_escape($gift_card_code) . "' AND status = 'active' LIMIT 1");
                }
            }
        } else {
            log_booking("⚠️ Gift card NON utilizzata: gift_card_code vuoto o gift_card_used_amount = 0");
            log_booking("DEBUG: gift_card_code = " . ($gift_card_code ?? 'NULL'));
            log_booking("DEBUG: gift_card_used_amount = €$gift_card_used_amount");
        }
        
        // 12. OTTIENI PRENOTAZIONE PROVVISORIA CREATA
        $new_booking_sql = "SELECT * FROM failed_experience_bookings WHERE id = $booking_id";
        $new_booking = db_fetch_assoc($new_booking_sql);
        log_booking("Prenotazione ottenuta: " . json_encode($new_booking));
    }

    // 13. RISPOSTA DI SUCCESSO
    $response = [
        'success' => true,
        'message' => 'Prenotazione creata con successo',
        'booking' => [
            'id' => $booking_id,
            'booking_number' => $booking_number,
            'experience_title' => $slot_details['event_title'] ?? 'Esperienza',
            'booking_date' => date('d/m/Y', strtotime($booking_date)),
            'booking_time' => $booking_time,
            'guests' => $guests,
            'total_price' => $total_amount,
            'final_price' => $final_amount,
            'coupon_discount' => $coupon_discount_amount,
            'coupon_code' => $coupon_code,
            'gift_card_used' => $gift_card_used_amount,
            'gift_card_code' => $gift_card_code,
            'user_name' => $guest_name . ' ' . $guest_surname,
            'user_email' => $email,
            'user_phone' => $phone,
            'user_id' => $user_id,
            'status' => $status,
            'payment_status' => $payment_status,
            'needs_confirmation' => ($status === 'pending'),
            'is_new_user' => $is_new_user
        ]
    ];
    
    // Se il totale è 0€ (gift card o coupon copre tutto), aggiungi informazioni per il redirect
    if ($final_amount == 0) {
        $response['fully_covered'] = true;
        // Aggiungi email all'URL per verifica sicurezza
        $email_param = urlencode($booking_data['guest_email']);
        $response['redirect_url'] = 'conferma-prenotazione.php?booking_id=' . $booking_id . '&email=' . $email_param;
        if (!empty($gift_card_code)) {
            $response['gift_card_fully_covered'] = true;
            log_booking("✅ Gift card copre tutto - Redirect a conferma-prenotazione.php");
        } elseif (!empty($coupon_code)) {
            $response['coupon_fully_covered'] = true;
            log_booking("✅ Coupon copre tutto - Redirect a conferma-prenotazione.php");
        } else {
            log_booking("✅ Totale 0€ - Redirect a conferma-prenotazione.php");
        }
    }

    log_booking("✅ SUCCESSO COMPLETO! Prenotazione $booking_number creata");
    
    // Assicurati che non ci sia output prima del JSON
    if (ob_get_length()) {
        ob_clean();
    }
    
    echo json_encode($response);

} catch (Exception $e) {
    log_booking("❌ ERRORE FATALE: " . $e->getMessage());
    log_booking("Stack trace: " . $e->getTraceAsString());
    
    // Pulisci qualsiasi output precedente
    if (ob_get_length()) {
        ob_clean();
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => (defined('DEBUG_MODE') && DEBUG_MODE) ? [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ] : null
    ]);
}
?> 