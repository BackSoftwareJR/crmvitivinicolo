<?php
/**
 * Experiences Module
 * 
 * Gestisce le operazioni relative alle esperienze e alle prenotazioni pubbliche
 * 
 * @version 1.0
 * 
 * Dipendenze: config.php, db.php
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
    require_once BASEPATH . '/src/config.php';
}

require_once BASEPATH . '/src/db.php';

/**
 * Ottiene un'esperienza tramite ID o slug
 * 
 * @param mixed $id_or_slug ID numerico o slug dell'esperienza
 * @return array|null Dati dell'esperienza o null se non trovato
 */
function get_experience_by_id_or_slug($id_or_slug) {
    // Se è numerico, cerca per ID
    if (is_numeric($id_or_slug)) {
        return get_experience_by_id((int)$id_or_slug);
    } else {
        return get_experience_by_slug($id_or_slug);
    }
}

/**
 * Ottiene un'esperienza tramite ID
 * 
 * @param int $experience_id ID dell'esperienza
 * @return array|null Dati dell'esperienza o null se non trovato
 */
function get_experience_by_id($experience_id) {
    $experience_id = (int)$experience_id;
    $sql = "SELECT * FROM events WHERE id = $experience_id AND is_active = 1";
    
    return db_fetch_assoc($sql);
}

/**
 * Ottiene un'esperienza tramite slug
 * 
 * @param string $slug Slug dell'esperienza
 * @return array|null Dati dell'esperienza o null se non trovato
 */
function get_experience_by_slug($slug) {
    $slug = db_escape($slug);
    $sql = "SELECT * FROM events WHERE slug = '$slug' AND is_active = 1";
    
    return db_fetch_assoc($sql);
}

/**
 * Ottiene tutte le esperienze attive
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di esperienze
 */
function get_all_experiences($limit = 0, $offset = 0) {
    $sql = "SELECT * FROM events WHERE is_active = 1 ORDER BY created_at DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene tutte le esperienze pubbliche disponibili
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di esperienze
 */
function get_available_experiences($limit = 0, $offset = 0) {
    $sql = "SELECT * FROM events WHERE is_active = 1 ORDER BY created_at DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * NUOVO: Ottiene solo le esperienze che hanno slot programmati nel calendario admin
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di esperienze con programmazioni
 */
function get_available_experiences_with_schedules($limit = 0, $offset = 0) {
    // Solo esperienze che hanno almeno uno slot programmato nel futuro
    $today = date('Y-m-d');
    
    $sql = "SELECT DISTINCT e.* 
            FROM events e
            INNER JOIN calendar_overrides co ON e.id = co.event_id
            WHERE e.is_active = 1 
            AND e.is_hidden = 0
            AND co.override_type = 'manual_booking'
            AND co.date >= '$today'
            ORDER BY e.created_at DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Genera un numero di prenotazione univoco
 * 
 * @return string Numero di prenotazione
 */
function generate_booking_number() {
    $prefix = 'BK';
    $date = date('Ymd');
    $random = mt_rand(1000, 9999);
    
    return $prefix . $date . $random;
}

/**
 * Crea una nuova prenotazione esperienza
 * 
 * @param array $booking_data Dati della prenotazione
 * @return int|bool ID della prenotazione creata o false in caso di errore
 */
function create_experience_booking($booking_data) {
    // Gestisce sia experience_id che event_id per compatibilità
    $event_id = $booking_data['event_id'] ?? $booking_data['experience_id'] ?? 0;
    
    // Verifica se l'esperienza esiste e ha posti disponibili
    $experience = get_experience_by_id($event_id);
    
    if (!$experience || $experience['is_active'] != 1) {
        return false; // Esperienza non trovata o non attiva
    }
    
    // Verifica se ci sono posti disponibili per la data e ora richieste
    $booking_date = $booking_data['booking_date'];
    $booking_time = $booking_data['booking_time'];
    $guests_count = (int)($booking_data['guests_count'] ?? $booking_data['guests'] ?? 0);
    
    $available_seats = get_available_seats_for_date_and_time($event_id, $booking_date, $booking_time);
    
    if ($guests_count > $available_seats) {
        return false; // Non ci sono posti sufficienti
    }
    
    // Genera numero di prenotazione univoco
    do {
        $booking_number = generate_booking_number();
        $existing = get_booking_by_number($booking_number);
    } while ($existing);
    
    // Prepara i dati per l'inserimento
    // Normalizza lingua: enum testuale + salvataggio codice in selected_language
    $langCode = strtolower($booking_data['language'] ?? ($booking_data['selected_language'] ?? 'it'));
    $langMap = ['it' => 'italiano', 'en' => 'inglese', 'fr' => 'francese', 'de' => 'tedesco'];
    $languageText = $langMap[$langCode] ?? 'italiano';

    $insert_data = [
        'event_id' => $event_id,
        'experience_id' => $event_id, // experience_id = event_id per compatibilità
        'user_id' => $booking_data['user_id'] ?? null,
        'booking_number' => $booking_number,
        'guest_name' => $booking_data['guest_name'],
        'guest_surname' => $booking_data['guest_surname'] ?? '',
        'guest_email' => $booking_data['guest_email'],
        'guest_phone' => $booking_data['guest_phone'] ?? '',
        'booking_date' => $booking_date,
        'booking_time' => $booking_time,
        'guests_count' => $guests_count,
        'language' => $languageText,
        'selected_language' => $langCode,
        'total_amount' => $experience['price'] * $guests_count,
        'status' => $booking_data['status'] ?? 'confirmed',
        'source' => $booking_data['source'] ?? 'public',
        'notes' => $booking_data['notes'] ?? '',
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    return db_insert('experience_bookings', $insert_data);
}

/**
 * Ottiene il numero di posti prenotati per una data e orario specifici
 * 
 * @param int $experience_id ID dell'esperienza
 * @param string $date Data della prenotazione (Y-m-d)
 * @param string $time Orario della prenotazione (H:i)
 * @return int Numero di posti prenotati
 */
function get_booked_seats_for_date_and_time($experience_id, $date, $time) {
    $experience_id = (int)$experience_id;
    $date = db_escape($date);
    $time = db_escape($time);
    
    $sql = "SELECT SUM(guests_count) as total_guests 
            FROM experience_bookings 
            WHERE event_id = $experience_id 
            AND booking_date = '$date' 
            AND booking_time = '$time'
            AND status IN ('confirmed', 'pending')";
    
    $result = db_fetch_assoc($sql);
    
    return $result && $result['total_guests'] ? (int)$result['total_guests'] : 0;
}

/**
 * Ottiene i posti disponibili per una data e orario specifici
 * AGGIORNATO: Ora usa il calendario admin per la capacità degli slot
 * 
 * @param int $experience_id ID dell'esperienza
 * @param string $date Data della prenotazione (Y-m-d)
 * @param string $time Orario della prenotazione (H:i)
 * @return int Numero di posti disponibili
 */
function get_available_seats_for_date_and_time($experience_id, $date, $time) {
    $experience_id = (int)$experience_id;
    $date = db_escape($date);
    $time = db_escape($time);
    
    // Verifica se esiste uno slot programmato nel calendario admin
    $sql = "SELECT value as capacity, note 
            FROM calendar_overrides 
            WHERE event_id = $experience_id 
            AND date = '$date' 
            AND time = '$time' 
            AND override_type = 'manual_booking'";
    
    $slot = db_fetch_assoc($sql);
    
    if (!$slot) {
        // Se non c'è uno slot programmato, usa la capacità di default dell'evento
        $event_sql = "SELECT max_guests FROM events WHERE id = $experience_id";
        $event = db_fetch_assoc($event_sql);
        
        if (!$event) {
            return 0; // Evento non trovato
        }
        
        $capacity = (int)$event['max_guests'];
    } else {
        // Verifica se lo slot è nascosto tramite override
        $metadata = json_decode($slot['note'], true) ?? [];
        $status = $metadata['status'] ?? 'active';
        
        if ($status === 'hidden') {
            return 0; // Slot nascosto
        }
        
        $capacity = (int)$slot['capacity'];
    }
    
    $booked_seats = get_booked_seats_for_date_and_time($experience_id, $date, $time);
    
    return max(0, $capacity - $booked_seats);
}

/**
 * Salva i dati di pagamento dummy
 * 
 * @param int $booking_id ID della prenotazione
 * @param array $payment_data Dati del pagamento
 * @return int|bool ID del pagamento creato o false in caso di errore
 */
function save_dummy_payment($booking_id, $payment_data) {
    // Maschera il numero della carta (mostra solo le ultime 4 cifre)
    $card_number = $payment_data['card_number'];
    $masked_number = '****-****-****-' . substr($card_number, -4);
    
    // Prepara i dati per la tabella payments
    $payment_insert_data = [
        'booking_id' => (int)$booking_id,
        'amount' => $payment_data['amount'] ?? 0,
        'payment_method' => $payment_data['payment_method'] ?? 'card',
        'status' => 'completed',
        'transaction_id' => 'TX' . time() . mt_rand(1000, 9999),
        'payment_data' => json_encode([
            'card_number_masked' => $masked_number,
            'card_type' => $payment_data['card_type'] ?? 'unknown',
            'payment_method' => $payment_data['payment_method'] ?? 'card'
        ]),
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    return db_insert('payments', $payment_insert_data);
}

/**
 * Ottiene una prenotazione tramite ID
 * 
 * @param int $booking_id ID della prenotazione
 * @return array|null Dati della prenotazione o null se non trovato
 */
function get_booking($booking_id) {
    $booking_id = (int)$booking_id;
    
    $sql = "SELECT eb.*, e.title, e.description, e.duration, e.price 
            FROM experience_bookings eb 
            JOIN events e ON eb.event_id = e.id 
            WHERE eb.id = $booking_id";
    
    return db_fetch_assoc($sql);
}

/**
 * Ottiene una prenotazione tramite numero di prenotazione
 * 
 * @param string $booking_number Numero di prenotazione
 * @return array|null Dati della prenotazione o null se non trovato
 */
function get_booking_by_number($booking_number) {
    $booking_number = db_escape($booking_number);
    
    $sql = "SELECT eb.*, e.title, e.description, e.duration, e.price 
            FROM experience_bookings eb 
            JOIN events e ON eb.event_id = e.id 
            WHERE eb.booking_number = '$booking_number'";
    
    return db_fetch_assoc($sql);
}

/**
 * Aggiorna lo stato di una prenotazione
 * 
 * @param int $booking_id ID della prenotazione
 * @param string $status Nuovo stato
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function update_booking_status($booking_id, $status) {
    $booking_id = (int)$booking_id;
    $status = db_escape($status);
    
    $update_data = [
        'status' => $status,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    return db_update('experience_bookings', $update_data, 'id = ?', 'i', [$booking_id]);
}

/**
 * Ottiene le prenotazioni di un utente
 * 
 * @param int $user_id ID dell'utente
 * @param string $status Stato delle prenotazioni (opzionale)
 * @return array Array di prenotazioni
 */
function get_user_bookings($user_id, $status = '') {
    $user_id = (int)$user_id;
    $status_condition = '';
    
    if (!empty($status)) {
        $status = db_escape($status);
        $status_condition = " AND eb.status = '$status'";
    }
    
    $sql = "SELECT eb.*, e.title, e.description, e.duration 
            FROM experience_bookings eb 
            JOIN events e ON eb.event_id = e.id 
            WHERE eb.user_id = $user_id $status_condition 
            ORDER BY eb.booking_date DESC";
    
    return db_fetch_all($sql);
}

/**
 * Verifica se una data è disponibile per le prenotazioni
 * AGGIORNATO: Ora usa il calendario admin dinamico
 * 
 * @param int $experience_id ID dell'esperienza
 * @param string $date Data da verificare (Y-m-d)
 * @return bool True se la data è disponibile, false altrimenti
 */
function is_date_available($experience_id, $date) {
    $experience_id = (int)$experience_id;
    $date = db_escape($date);
    
    // La data deve essere futura
    if (strtotime($date) < strtotime(date('Y-m-d'))) {
        return false;
    }
    
    // Verifica se ci sono slot programmati per questa data
    $time_slots = get_experience_time_slots($experience_id, $date);
    
    if (empty($time_slots)) {
        return false;
    }
    
    // Verifica se ci sono slot temporali con posti disponibili
    foreach ($time_slots as $time) {
        if (get_available_seats_for_date_and_time($experience_id, $date, $time) > 0) {
            return true;
        }
    }
    
    return false;
}

/**
 * Ottiene gli orari disponibili per un'esperienza
 * AGGIORNATO: Ora legge dal calendario admin dinamico
 * 
 * @param int $experience_id ID dell'esperienza
 * @param string $date Data specifica (Y-m-d) - opzionale
 * @return array Array di orari disponibili
 */
function get_experience_time_slots($experience_id, $date = null) {
    $experience_id = (int)$experience_id;
    
    if ($date) {
        // Se è specificata una data, ottieni gli slot programmati per quella data
        $date = db_escape($date);
        $sql = "SELECT DISTINCT time 
                FROM calendar_overrides 
                WHERE event_id = $experience_id 
                AND date = '$date' 
                AND override_type = 'manual_booking'
                ORDER BY time ASC";
        
        $slots = db_fetch_all($sql);
        return array_column($slots, 'time');
    } else {
        // Se non è specificata una data, ottieni tutti gli orari mai programmati
        $sql = "SELECT DISTINCT time 
                FROM calendar_overrides 
                WHERE event_id = $experience_id 
                AND override_type = 'manual_booking'
                ORDER BY time ASC";
        
        $slots = db_fetch_all($sql);
        return array_column($slots, 'time');
    }
}

/**
 * Ottiene le date e orari disponibili per un'esperienza nel prossimo mese
 * AGGIORNATO: Ora usa il calendario admin per ottenere date/orari realmente programmati
 * 
 * @param int $experience_id ID dell'esperienza
 * @param int $days_ahead Numero di giorni da oggi da considerare
 * @return array Array di date e orari disponibili
 */
function get_available_dates_and_times($experience_id, $days_ahead = 30) {
    $experience_id = (int)$experience_id;
    
    // Ottieni tutte le date programmate per questa esperienza nei prossimi giorni
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d', strtotime("+$days_ahead days"));
    
    $sql = "SELECT DISTINCT date, time, value as capacity, note
            FROM calendar_overrides 
            WHERE event_id = $experience_id 
            AND date BETWEEN '$start_date' AND '$end_date'
            AND override_type = 'manual_booking'
            ORDER BY date ASC, time ASC";
    
    $scheduled_slots = db_fetch_all($sql);
    
    if (empty($scheduled_slots)) {
        return [];
    }
    
    // Raggruppa per data
    $dates_data = [];
    foreach ($scheduled_slots as $slot) {
        $date = $slot['date'];
        $time = $slot['time'];
        $capacity = (int)$slot['capacity'];
        
        // Verifica se lo slot è nascosto
        $slot_metadata = json_decode($slot['note'], true) ?? [];
        if (($slot_metadata['status'] ?? 'active') === 'hidden') {
            continue; // Salta gli slot nascosti
        }
        
        $available_seats = get_available_seats_for_date_and_time($experience_id, $date, $time);
        
        if ($available_seats > 0) {
            if (!isset($dates_data[$date])) {
                $date_obj = new DateTime($date);
                $dates_data[$date] = [
                    'date' => $date,
                    'formatted_date' => $date_obj->format('d/m/Y'),
                    'day_name' => $date_obj->format('l'),
                    'times' => [],
                    'total_available_seats' => 0
                ];
            }
            
            $dates_data[$date]['times'][] = [
                'time' => substr($time, 0, 5), // Rimuovi secondi
                'available_seats' => $available_seats,
                'capacity' => $capacity
            ];
            
            $dates_data[$date]['total_available_seats'] += $available_seats;
        }
    }
    
    return array_values($dates_data);
}

/**
 * Ottiene le date disponibili per un'esperienza nel prossimo mese (versione semplificata)
 * AGGIORNATO: Ora usa il calendario admin dinamico
 * 
 * @param int $experience_id ID dell'esperienza
 * @param int $days_ahead Numero di giorni da oggi da considerare
 * @return array Array di date disponibili
 */
function get_available_dates($experience_id, $days_ahead = 30) {
    $dates_and_times = get_available_dates_and_times($experience_id, $days_ahead);
    
    // Semplifica rimuovendo i dettagli degli orari
    $available_dates = [];
    foreach ($dates_and_times as $date_info) {
        $available_dates[] = [
            'date' => $date_info['date'],
            'formatted_date' => $date_info['formatted_date'],
            'day_name' => $date_info['day_name'],
            'available_seats' => $date_info['total_available_seats']
        ];
    }
    
    return $available_dates;
}

/**
 * Ottiene la connessione PDO per operazioni avanzate
 * 
 * @return PDO Connessione PDO
 */
function get_pdo_connection() {
    static $pdo;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            if (DEBUG_MODE) {
                die('Errore di connessione PDO: ' . $e->getMessage());
            } else {
                die('Si è verificato un errore. Contattare l\'amministratore.');
            }
        }
    }
    
    return $pdo;
}

/**
 * Ottiene le esperienze prenotate da un utente
 * 
 * @param int $user_id ID dell'utente
 * @param string $status Stato della prenotazione (opzionale)
 * @param bool $future_only Se true, mostra solo esperienze future
 * @param int $limit Limite di risultati
 * @return array Array di prenotazioni esperienze
 */
function get_user_experience_bookings($user_id, $status = '', $future_only = false, $limit = 0) {
    $user_id = (int)$user_id;
    
    $sql = "SELECT eb.*, e.title, e.description, e.price, e.location, e.duration_hours, e.experience_type,
                   eb.coupon_discount_amount, eb.final_amount, eb.coupon_code
            FROM experience_bookings eb
            JOIN events e ON eb.event_id = e.id
            WHERE eb.user_id = $user_id";
    
    if (!empty($status)) {
        $status = db_escape($status);
        $sql .= " AND eb.status = '$status'";
    }
    
    if ($future_only) {
        $sql .= " AND eb.booking_date >= CURDATE()";
    }
    
    $sql .= " ORDER BY eb.booking_date DESC, eb.booking_time DESC";
    
    if ($limit > 0) {
        $limit = (int)$limit;
        $sql .= " LIMIT $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Conta le esperienze prenotate da un utente
 * 
 * @param int $user_id ID dell'utente
 * @param string $status Stato della prenotazione (opzionale)
 * @param bool $future_only Se true, conta solo esperienze future
 * @return int Numero di prenotazioni
 */
function count_user_experience_bookings($user_id, $status = '', $future_only = false) {
    $user_id = (int)$user_id;
    
    $sql = "SELECT COUNT(*) as count
            FROM experience_bookings eb
            JOIN events e ON eb.event_id = e.id
            WHERE eb.user_id = $user_id";
    
    if (!empty($status)) {
        $status = db_escape($status);
        $sql .= " AND eb.status = '$status'";
    }
    
    if ($future_only) {
        $sql .= " AND eb.booking_date >= CURDATE()";
    }
    
    $result = db_fetch_assoc($sql);
    return $result ? (int)$result['count'] : 0;
}

/**
 * Ottiene le prossime esperienze prenotate da un utente
 * 
 * @param int $user_id ID dell'utente
 * @param int $limit Limite di risultati
 * @return array Array di prenotazioni future
 */
function get_user_upcoming_experiences($user_id, $limit = 3) {
    return get_user_experience_bookings($user_id, 'confirmed', true, $limit);
}

/**
 * Ottiene una singola prenotazione esperienza per ID
 * 
 * @param int $booking_id ID della prenotazione
 * @param int $user_id ID dell'utente (per sicurezza)
 * @return array|null Dati della prenotazione o null se non trovata
 */
function get_user_experience_booking($booking_id, $user_id, $allow_gift_card_access = false) {
    $booking_id = (int)$booking_id;
    $user_id = (int)$user_id;
    
    // Prima verifica se la prenotazione usa una gift card (se allow_gift_card_access è true)
    if ($allow_gift_card_access) {
        $check_gift_card = "SELECT gift_card_code, gift_card_used_amount 
                           FROM experience_bookings 
                           WHERE id = $booking_id 
                           AND gift_card_code IS NOT NULL 
                           AND gift_card_code != '' 
                           AND gift_card_used_amount > 0";
        $has_gift_card = db_fetch_assoc($check_gift_card);
        
        // Se ha usato una gift card, permetti l'accesso senza controllare user_id
        if ($has_gift_card) {
            error_log("✅ Accesso prenotazione con gift card permesso - Booking ID: $booking_id, Gift Card: {$has_gift_card['gift_card_code']}");
            $sql = "SELECT eb.*, e.title, e.description, e.price, e.location, e.duration_hours, e.experience_type,
                           eb.coupon_discount_amount, eb.final_amount, eb.coupon_code
                    FROM experience_bookings eb
                    JOIN events e ON eb.event_id = e.id
                    WHERE eb.id = $booking_id";
            
            return db_fetch_assoc($sql);
        }
    }
    
    // Altrimenti, verifica che la prenotazione appartenga all'utente
    $sql = "SELECT eb.*, e.title, e.description, e.price, e.location, e.duration_hours, e.experience_type,
                   eb.coupon_discount_amount, eb.final_amount, eb.coupon_code
            FROM experience_bookings eb
            JOIN events e ON eb.event_id = e.id
            WHERE eb.id = $booking_id AND eb.user_id = $user_id";
    
    return db_fetch_assoc($sql);
}

/**
 * Cancella una prenotazione esperienza
 * 
 * @param int $booking_id ID della prenotazione
 * @param int $user_id ID dell'utente (per sicurezza)
 * @return bool True se cancellata con successo
 */
function cancel_user_experience_booking($booking_id, $user_id) {
    $booking_id = (int)$booking_id;
    $user_id = (int)$user_id;
    
    // Verifica che la prenotazione appartenga all'utente
    $booking = get_user_experience_booking($booking_id, $user_id);
    if (!$booking) {
        return false;
    }
    
    // Verifica che la data sia futura (almeno 24 ore prima)
    $booking_datetime = $booking['booking_date'] . ' ' . $booking['booking_time'];
    $booking_timestamp = strtotime($booking_datetime);
    $min_cancel_time = time() + (24 * 60 * 60); // 24 ore da ora
    
    if ($booking_timestamp < $min_cancel_time) {
        return false; // Troppo tardi per cancellare
    }
    
    // Aggiorna lo stato a cancelled
    $update_data = [
        'status' => 'cancelled',
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    return db_update('experience_bookings', $update_data, 'id = ? AND user_id = ?', 'ii', [$booking_id, $user_id]);
}

/**
 * Verifica se uno slot accetta prenotazioni real-time
 * 
 * @param int $event_id ID dell'evento
 * @param string $date Data dello slot (formato Y-m-d)
 * @param string $time Orario dello slot (formato H:i:s)
 * @return bool True se accetta prenotazioni real-time, false altrimenti
 */
function check_slot_realtime_acceptance($event_id, $date, $time) {
    $event_id = (int)$event_id;
    $date = db_escape($date);
    $time = db_escape($time);
    
    // Cerca override specifico per questo slot
    $sql = "SELECT note 
            FROM calendar_overrides 
            WHERE event_id = $event_id 
            AND date = '$date' 
            AND time = '$time' 
            AND override_type = 'manual_booking'
            ORDER BY created_at DESC 
            LIMIT 1";
    
    $override = db_fetch_assoc($sql);
    
    if ($override) {
        // Se c'è un override specifico, estrai il flag dal JSON nelle note
        $metadata = json_decode($override['note'], true) ?? [];
        $booking_mode = $metadata['booking_mode'] ?? 'confirm';
        
        // Se booking_mode è 'realtime', accetta prenotazioni real-time
        return $booking_mode === 'realtime';
    }
    
    // Altrimenti, usa il valore di default dell'evento
    $sql = "SELECT accepts_realtime FROM events WHERE id = $event_id";
    $event = db_fetch_assoc($sql);
    
    return $event ? (bool)$event['accepts_realtime'] : false;
}
?> 