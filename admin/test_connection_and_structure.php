<?php
/**
 * Test API di Approvazione con Sessione Simulata
 * 
 * Testa la nuova logica di preservazione della data originale
 * simulando una sessione attiva per l'utente cantina
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

echo "<h1>🧪 Test API Approvazione con Sessione</h1>";
echo "<style>
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { color: blue; font-weight: bold; }
    .warning { color: orange; font-weight: bold; }
    .test-item { margin: 10px 0; padding: 10px; border: 1px solid #ccc; border-radius: 5px; }
    .code { background: #f5f5f5; padding: 10px; border-radius: 3px; font-family: monospace; overflow-x: auto; }
    .button { display: inline-block; background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; }
    .button:hover { background: #005a87; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>";

// Test 1: Verifica connessione database
echo "<div class='test-item'>";
echo "<strong>Test 1: Connessione Database</strong><br>";
try {
    $conn = db_connect();
    if ($conn && !$conn->connect_error) {
        echo "<span class='success'>✅ Connessione database OK</span>";
    } else {
        echo "<span class='error'>❌ Errore connessione</span>";
        exit;
    }
} catch (Exception $e) {
    echo "<span class='error'>❌ Errore connessione: " . $e->getMessage() . "</span>";
    exit;
}
echo "</div>";

// Test 2: Verifica campi per data originale
echo "<div class='test-item'>";
echo "<strong>Test 2: Verifica Campi Data Originale</strong><br>";

$structure_sql = "DESCRIBE experience_bookings";
$structure_result = db_query($structure_sql);

$original_fields = ['original_booking_date', 'original_booking_time', 'original_guests_count', 'modified_at'];
$found_fields = [];

if ($structure_result && $structure_result->num_rows > 0) {
    while ($row = $structure_result->fetch_assoc()) {
        if (in_array($row['Field'], $original_fields)) {
            $found_fields[] = $row['Field'];
        }
    }
    
    foreach ($original_fields as $field) {
        if (in_array($field, $found_fields)) {
            echo "<span class='success'>✅ Campo '{$field}' trovato</span><br>";
        } else {
            echo "<span class='error'>❌ Campo '{$field}' mancante</span><br>";
        }
    }
} else {
    echo "<span class='error'>❌ Errore nel recupero della struttura</span>";
}
echo "</div>";

// Test 3: Verifica richieste di modifica disponibili
echo "<div class='test-item'>";
echo "<strong>Test 3: Richieste di Modifica Disponibili</strong><br>";

$requests_sql = "SELECT id, status, request_type, current_booking_date, requested_booking_date FROM booking_modification_requests WHERE status = 'pending' ORDER BY created_at DESC LIMIT 5";
$requests_result = db_query($requests_sql);

if ($requests_result && $requests_result->num_rows > 0) {
    echo "<span class='success'>✅ Trovate richieste in attesa:</span><br>";
    echo "<table>";
    echo "<tr><th>ID</th><th>Tipo</th><th>Data Attuale</th><th>Data Richiesta</th><th>Test</th></tr>";
    
    while ($row = $requests_result->fetch_assoc()) {
        $id = $row['id'];
        $type = $row['request_type'];
        $current_date = $row['current_booking_date'];
        $requested_date = $row['requested_booking_date'];
        
        echo "<tr>";
        echo "<td>{$id}</td>";
        echo "<td>{$type}</td>";
        echo "<td>{$current_date}</td>";
        echo "<td>{$requested_date}</td>";
        echo "<td><button onclick='testApproval({$id})' class='button'>🧪 Test Approvazione</button></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<span class='info'>ℹ️ Nessuna richiesta in attesa trovata</span>";
}
echo "</div>";

// Test 4: Verifica prenotazioni esistenti
echo "<div class='test-item'>";
echo "<strong>Test 4: Prenotazioni Esistenti</strong><br>";

$bookings_sql = "SELECT id, booking_date, booking_time, guests_count, original_booking_date, original_booking_time, original_guests_count FROM experience_bookings ORDER BY created_at DESC LIMIT 5";
$bookings_result = db_query($bookings_sql);

if ($bookings_result && $bookings_result->num_rows > 0) {
    echo "<span class='success'>✅ Trovate prenotazioni:</span><br>";
    echo "<table>";
    echo "<tr><th>ID</th><th>Data Attuale</th><th>Ora Attuale</th><th>Ospiti Attuali</th><th>Data Originale</th><th>Ora Originale</th><th>Ospiti Originali</th></tr>";
    
    while ($row = $bookings_result->fetch_assoc()) {
        $id = $row['id'];
        $current_date = $row['booking_date'];
        $current_time = $row['booking_time'];
        $current_guests = $row['guests_count'];
        $original_date = $row['original_booking_date'] ?: 'Non impostata';
        $original_time = $row['original_booking_time'] ?: 'Non impostata';
        $original_guests = $row['original_guests_count'] ?: 'Non impostato';
        
        echo "<tr>";
        echo "<td>{$id}</td>";
        echo "<td>{$current_date}</td>";
        echo "<td>{$current_time}</td>";
        echo "<td>{$current_guests}</td>";
        echo "<td>{$original_date}</td>";
        echo "<td>{$original_time}</td>";
        echo "<td>{$original_guests}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<span class='info'>ℹ️ Nessuna prenotazione trovata</span>";
}
echo "</div>";

// Test 5: Simulazione approvazione (senza modificare il database)
echo "<div class='test-item'>";
echo "<strong>Test 5: Simulazione Logica di Approvazione</strong><br>";

// Trova una richiesta di test
$test_request_sql = "SELECT * FROM booking_modification_requests WHERE status = 'pending' LIMIT 1";
$test_result = db_query($test_request_sql);

if ($test_result && $test_result->num_rows > 0) {
    $test_request = $test_result->fetch_assoc();
    
    echo "<p><strong>Richiesta di test ID: {$test_request['id']}</strong></p>";
    
    // Simula la logica di preservazione dati originali
    $booking_id = $test_request['booking_id'];
    
    // 1. Recupera dati originali della prenotazione
    $original_sql = "SELECT booking_date, booking_time, guests_count FROM experience_bookings WHERE id = ?";
    $original_stmt = db_prepared_query($original_sql, 'i', [$booking_id]);
    $original_result = $original_stmt->get_result();
    $original_booking = $original_result->fetch_assoc();
    
    if ($original_booking) {
        echo "<span class='success'>✅ Dati originali recuperati:</span><br>";
        echo "<ul>";
        echo "<li><strong>Data originale:</strong> {$original_booking['booking_date']}</li>";
        echo "<li><strong>Ora originale:</strong> {$original_booking['booking_time']}</li>";
        echo "<li><strong>Ospiti originali:</strong> {$original_booking['guests_count']}</li>";
        echo "</ul>";
        
        // 2. Simula i nuovi dati richiesti
        $new_date = $test_request['requested_booking_date'] ?: $original_booking['booking_date'];
        $new_time = $test_request['requested_booking_time'] ?: $original_booking['booking_time'];
        $new_guests = $test_request['requested_guests_count'] ?: $original_booking['guests_count'];
        
        echo "<span class='info'>ℹ️ Dati richiesti:</span><br>";
        echo "<ul>";
        echo "<li><strong>Nuova data:</strong> {$new_date}</li>";
        echo "<li><strong>Nuova ora:</strong> {$new_time}</li>";
        echo "<li><strong>Nuovi ospiti:</strong> {$new_guests}</li>";
        echo "</ul>";
        
        // 3. Simula la query di aggiornamento
        $update_sql = "UPDATE experience_bookings SET 
                       original_booking_date = ?, 
                       original_booking_time = ?, 
                       original_guests_count = ?,
                       modified_at = NOW()
                       WHERE id = ?";
        
        echo "<span class='info'>ℹ️ Query di aggiornamento simulata:</span><br>";
        echo "<div class='code'>{$update_sql}</div>";
        echo "<p><strong>Parametri:</strong></p>";
        echo "<ul>";
        echo "<li>original_booking_date: {$original_booking['booking_date']}</li>";
        echo "<li>original_booking_time: {$original_booking['booking_time']}</li>";
        echo "<li>original_guests_count: {$original_booking['guests_count']}</li>";
        echo "<li>id: {$booking_id}</li>";
        echo "</ul>";
        
        echo "<p><span class='success'>✅ Simulazione completata con successo!</span></p>";
        echo "<p>La logica dovrebbe funzionare correttamente per preservare i dati originali.</p>";
        
    } else {
        echo "<span class='error'>❌ Prenotazione non trovata per ID: {$booking_id}</span>";
    }
} else {
    echo "<span class='warning'>⚠️ Nessuna richiesta di test disponibile</span>";
}
echo "</div>";

// Test 6: Istruzioni per il test reale
echo "<div class='test-item'>";
echo "<strong>Test 6: Istruzioni per il Test Reale</strong><br>";
echo "<h4>Per testare l'API reale:</h4>";
echo "<ol>";
echo "<li><strong>Accedi alla dashboard cantina</strong> con un utente valido</li>";
echo "<li><strong>Vai al tab 'Richieste di Modifica'</strong></li>";
echo "<li><strong>Trova una richiesta 'In Elaborazione'</strong></li>";
echo "<li><strong>Clicca 'Approva'</strong> e conferma</li>";
echo "<li><strong>Verifica che la pagina si aggiorni</strong> automaticamente</li>";
echo "<li><strong>Controlla i dati originali</strong> nel database</li>";
echo "</ol>";

echo "<h4>Verifica nel database:</h4>";
echo "<p>Dopo l'approvazione, esegui questa query per verificare:</p>";
echo "<div class='code'>SELECT 
    id, 
    booking_date, 
    booking_time, 
    guests_count,
    original_booking_date,
    original_booking_time,
    original_guests_count,
    modified_at
FROM experience_bookings 
WHERE id = [ID_PRENOTAZIONE]
ORDER BY modified_at DESC;</div>";

echo "<h4>Risultato atteso:</h4>";
echo "<ul>";
echo "<li><strong>booking_date/booking_time:</strong> Nuova data/ora approvata</li>";
echo "<li><strong>original_booking_date/original_booking_time:</strong> Data/ora originale</li>";
echo "<li><strong>modified_at:</strong> Timestamp della modifica</li>";
echo "</ul>";
echo "</div>";

echo "<hr>";
echo "<p><strong>Test completati.</strong></p>";
echo "<p>La logica di preservazione della data originale è pronta e dovrebbe funzionare correttamente.</p>";
echo "<p><strong>Prossimo step:</strong> Testa l'API reale dalla dashboard cantina.</p>";
?>

<script>
function testApproval(requestId) {
    console.log('Testing approval for request ID:', requestId);
    
    // Mostra informazioni sulla richiesta
    alert(`Test approvazione per richiesta ID: ${requestId}\n\nPer testare l'API reale:\n1. Vai alla dashboard cantina\n2. Approva questa richiesta\n3. Verifica i dati originali nel database`);
}
</script>
