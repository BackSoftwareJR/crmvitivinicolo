<?php
/**
 * TEST COMPLETO PRENOTAZIONE - Analisi approfondita
 * Simula tutto il processo per identificare dove si blocca
 */

// Configura ambiente di test
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('BASEPATH', __DIR__);
ini_set('log_errors', 1);
ini_set('error_log', BASEPATH . '/test_error.log');

echo "=== TEST COMPLETO PRENOTAZIONE ===\n\n";

try {
    // STEP 1: Carica configurazioni
    echo "STEP 1: Caricamento configurazioni...\n";
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
    require_once BASEPATH . '/src/auth.php';
    require_once BASEPATH . '/src/users.php';
    require_once BASEPATH . '/src/experiences.php';
    echo "   ✅ Configurazioni caricate\n\n";

    // STEP 2: Test connessione database
    echo "STEP 2: Test connessione database...\n";
    $conn = db_connect();
    if ($conn->connect_error) {
        throw new Exception("Errore connessione DB: " . $conn->connect_error);
    }
    echo "   ✅ Database connesso\n\n";

    // STEP 3: Simula dati POST dalla form
    echo "STEP 3: Simulazione dati form...\n";
    $test_data = [
        'experience_id' => 1, // AAAAAASAAA 
        'guests' => 3,
        'booking_date' => '2025-07-24',
        'booking_time' => '08:00:00',
        'first_name' => 'Mario Rossi Test',
        'email' => 'test.debug@example.com',
        'phone' => '+393334455666',
        'notes' => 'Test di debug'
    ];
    
    foreach ($test_data as $key => $value) {
        echo "   $key: $value\n";
    }
    echo "   ✅ Dati test preparati\n\n";

    // STEP 4: Test recupero esperienza
    echo "STEP 4: Test recupero esperienza...\n";
    $experience = get_experience_by_id_or_slug($test_data['experience_id']);
    if (!$experience) {
        throw new Exception("Esperienza non trovata!");
    }
    echo "   ✅ Esperienza trovata: " . $experience['title'] . "\n";
    echo "   - Prezzo: €" . $experience['price'] . "\n";
    echo "   - Min ospiti: " . $experience['min_guests'] . "\n";
    echo "   - Max ospiti: " . $experience['max_guests'] . "\n\n";

    // STEP 5: Test validazione numero ospiti
    echo "STEP 5: Test validazione ospiti...\n";
    if ($test_data['guests'] < $experience['min_guests'] || $test_data['guests'] > $experience['max_guests']) {
        throw new Exception("Numero ospiti non valido: {$test_data['guests']} (min: {$experience['min_guests']}, max: {$experience['max_guests']})");
    }
    echo "   ✅ Numero ospiti valido: " . $test_data['guests'] . "\n\n";

    // STEP 6: Test validazione data
    echo "STEP 6: Test validazione data...\n";
    $booking_date_obj = DateTime::createFromFormat('Y-m-d', $test_data['booking_date']);
    if (!$booking_date_obj || $booking_date_obj < new DateTime('today')) {
        throw new Exception("Data non valida o passata: " . $test_data['booking_date']);
    }
    echo "   ✅ Data valida: " . $booking_date_obj->format('d/m/Y') . "\n\n";

    // STEP 7: Test disponibilità slot
    echo "STEP 7: Test disponibilità slot...\n";
    $available_time_slots = get_experience_time_slots($test_data['experience_id'], $test_data['booking_date']);
    echo "   Slot programmati per {$test_data['booking_date']}: " . count($available_time_slots) . "\n";
    foreach ($available_time_slots as $slot) {
        echo "   - $slot\n";
    }
    
    if (!empty($available_time_slots) && !in_array($test_data['booking_time'], $available_time_slots)) {
        throw new Exception("Orario {$test_data['booking_time']} non disponibile");
    }
    echo "   ✅ Orario disponibile\n\n";

    // STEP 8: Test modalità prenotazione
    echo "STEP 8: Test modalità prenotazione...\n";
    $accepts_realtime = check_slot_realtime_acceptance($test_data['experience_id'], $test_data['booking_date'], $test_data['booking_time']);
    $booking_status = $accepts_realtime ? 'confirmed' : 'pending';
    echo "   Accepts realtime: " . ($accepts_realtime ? 'SÌ' : 'NO') . "\n";
    echo "   Status booking: $booking_status\n\n";

    // STEP 9: Test gestione utente
    echo "STEP 9: Test gestione utente...\n";
    $existing_user = get_user_by_email($test_data['email']);
    if ($existing_user) {
        echo "   Utente esistente trovato: ID " . $existing_user['id'] . "\n";
        $user_id = $existing_user['id'];
        $is_new_user = false;
    } else {
        echo "   Creazione nuovo utente...\n";
        $user_id = create_user_without_password($test_data['first_name'], $test_data['email'], $test_data['phone']);
        if (!$user_id) {
            throw new Exception("Errore creazione utente");
        }
        echo "   ✅ Nuovo utente creato: ID $user_id\n";
        $is_new_user = true;
    }

    // STEP 10: Test generazione numero prenotazione
    echo "STEP 10: Test numero prenotazione...\n";
    $booking_number = 'EXP-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    echo "   Numero generato: $booking_number\n";
    
    // Verifica unicità
    $check_sql = "SELECT id FROM experience_bookings WHERE booking_number = '" . db_escape($booking_number) . "'";
    $existing = db_fetch_assoc($check_sql);
    if ($existing) {
        echo "   ⚠️ Numero già esistente, rigenerando...\n";
        $booking_number = 'EXP-' . date('Ymd') . '-' . str_pad(rand(5000, 9999), 4, '0', STR_PAD_LEFT);
    }
    echo "   ✅ Numero finale: $booking_number\n\n";

    // STEP 11: Test preparazione dati prenotazione
    echo "STEP 11: Test dati prenotazione...\n";
    $total_price = $experience['price'] * $test_data['guests'];
    $name_parts = explode(' ', trim($test_data['first_name']), 2);
    $guest_name = $name_parts[0];
    $guest_surname = isset($name_parts[1]) ? $name_parts[1] : '';
    
    $booking_data = [
        'booking_number' => $booking_number,
        'event_id' => $test_data['experience_id'],
        'experience_id' => $test_data['experience_id'], // Per compatibilità
        'user_id' => $user_id,
        'guest_name' => $guest_name,
        'guest_surname' => $guest_surname,
        'guest_email' => $test_data['email'],
        'guest_phone' => $test_data['phone'],
        'booking_date' => $test_data['booking_date'],
        'booking_time' => $test_data['booking_time'],
        'guests_count' => $test_data['guests'],
        'language' => 'italiano',
        'total_amount' => $total_price,
        'status' => $booking_status,
        'source' => 'widget',
        'notes' => $test_data['notes'],
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    echo "   Dati preparati:\n";
    foreach ($booking_data as $key => $value) {
        echo "   - $key: $value\n";
    }
    echo "\n";

    // STEP 12: Test inserimento nel database
    echo "STEP 12: Test inserimento database...\n";
    echo "   Tentativo inserimento...\n";
    
    $booking_result = db_insert('experience_bookings', $booking_data);
    
    if (!$booking_result) {
        // Ottieni errore MySQL dettagliato
        $conn = db_connect();
        $error = $conn->error;
        throw new Exception("Errore inserimento DB: $error");
    }
    
    echo "   ✅ Prenotazione inserita con ID: $booking_result\n\n";

    // STEP 13: Test verifica inserimento
    echo "STEP 13: Verifica inserimento...\n";
    $check_sql = "SELECT * FROM experience_bookings WHERE id = $booking_result";
    $inserted_booking = db_fetch_assoc($check_sql);
    
    if (!$inserted_booking) {
        throw new Exception("Prenotazione non trovata dopo inserimento!");
    }
    
    echo "   ✅ Prenotazione verificata nel DB\n";
    echo "   - ID: " . $inserted_booking['id'] . "\n";
    echo "   - Numero: " . $inserted_booking['booking_number'] . "\n";
    echo "   - Status: " . $inserted_booking['status'] . "\n";
    echo "   - Email: " . $inserted_booking['guest_email'] . "\n\n";

    // STEP 14: Test dati sessione
    echo "STEP 14: Test dati sessione...\n";
    $session_data = [
        'booking_number' => $booking_number,
        'experience_title' => $experience['title'],
        'booking_date' => $booking_date_obj->format('d/m/Y'),
        'booking_time' => $test_data['booking_time'],
        'guests' => $test_data['guests'],
        'total_price' => $total_price,
        'user_name' => $test_data['first_name'],
        'user_email' => $test_data['email'],
        'user_phone' => $test_data['phone'],
        'is_new_user' => $is_new_user,
        'user_id' => $user_id,
        'booking_status' => $booking_status,
        'accepts_realtime' => $accepts_realtime,
        'needs_confirmation' => !$accepts_realtime
    ];
    
    echo "   ✅ Dati sessione preparati\n\n";

    echo "🎉 TUTTI I TEST SUPERATI!\n";
    echo "Il processo di prenotazione dovrebbe funzionare correttamente.\n\n";

    // Cleanup: rimuovi prenotazione di test
    echo "CLEANUP: Rimozione prenotazione di test...\n";
    $delete_sql = "DELETE FROM experience_bookings WHERE id = $booking_result";
    db_query($delete_sql);
    echo "   ✅ Prenotazione di test rimossa\n\n";

} catch (Exception $e) {
    echo "\n❌ ERRORE TROVATO!\n";
    echo "Errore: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Linea: " . $e->getLine() . "\n\n";
    
    echo "Stack trace:\n";
    echo $e->getTraceAsString() . "\n";
}

echo "\n=== TEST COMPLETATO ===\n";
?> 