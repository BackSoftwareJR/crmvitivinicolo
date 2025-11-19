<?php
/**
 * Debug Script per Esperienza ID 23 - Controllo Slot
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Slot Esperienza ID 23</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        pre { background: #f5f5f5; padding: 10px; overflow-x: auto; }
        .slot-item { border: 1px solid #ccc; margin: 10px 0; padding: 10px; background: #f9f9f9; }
    </style>
</head>
<body>

<h1>🔍 Debug Slot Esperienza ID 23</h1>

<?php
$experience_id = 23;

echo "<div class='section'>";
echo "<h2>1. Verifica Esperienza nel Database</h2>";
$exp_sql = "SELECT * FROM events WHERE id = $experience_id";
$exp_result = db_query($exp_sql);
if ($exp_result && $exp_result->num_rows > 0) {
    $experience = $exp_result->fetch_assoc();
    echo "<p class='success'><strong>✅ Esperienza trovata:</strong></p>";
    echo "<p><strong>Titolo:</strong> " . htmlspecialchars($experience['title']) . "</p>";
    echo "<p><strong>Prezzo:</strong> €" . $experience['price'] . "</p>";
    echo "<p><strong>Attiva:</strong> " . ($experience['is_active'] ? 'Sì' : 'No') . "</p>";
    echo "<p><strong>Lingue:</strong> " . htmlspecialchars($experience['languages']) . "</p>";
    echo "<details><summary>Dati completi</summary><pre>" . json_encode($experience, JSON_PRETTY_PRINT) . "</pre></details>";
} else {
    echo "<p class='error'><strong>❌ Esperienza NON trovata!</strong></p>";
    exit;
}
echo "</div>";

echo "<div class='section'>";
echo "<h2>2. Controllo Slot Programmati</h2>";
$slots_sql = "SELECT * FROM calendar_overrides WHERE event_id = $experience_id ORDER BY date, time";
$slots_result = db_query($slots_sql);
if ($slots_result && $slots_result->num_rows > 0) {
    echo "<p class='success'><strong>✅ Slot trovati (" . $slots_result->num_rows . "):</strong></p>";
    while ($slot = $slots_result->fetch_assoc()) {
        echo "<div class='slot-item'>";
        echo "<strong>ID:</strong> " . $slot['id'] . "<br>";
        echo "<strong>Data:</strong> " . $slot['date'] . "<br>";
        echo "<strong>Ora:</strong> " . $slot['time'] . "<br>";
        echo "<strong>Tipo:</strong> " . $slot['override_type'] . "<br>";
        echo "<strong>Capacità:</strong> " . $slot['value'] . "<br>";
        echo "<strong>Note:</strong> " . htmlspecialchars($slot['note']) . "<br>";
        
        // Decodifica note se è JSON
        $note_data = json_decode($slot['note'], true);
        if ($note_data) {
            echo "<strong>Metadata:</strong><br>";
            foreach ($note_data as $key => $value) {
                echo "&nbsp;&nbsp;• $key: " . (is_array($value) ? json_encode($value) : $value) . "<br>";
            }
        }
        echo "</div>";
    }
} else {
    echo "<p class='error'><strong>❌ Nessuno slot programmato trovato!</strong></p>";
    echo "<p class='info'>Questo spiega perché non vengono mostrati orari disponibili. Devi creare slot dall'admin.</p>";
}
echo "</div>";

echo "<div class='section'>";
echo "<h2>3. Controllo Prenotazioni Esistenti</h2>";
$bookings_sql = "SELECT * FROM experience_bookings WHERE event_id = $experience_id ORDER BY booking_date, booking_time";
$bookings_result = db_query($bookings_sql);
if ($bookings_result && $bookings_result->num_rows > 0) {
    echo "<p class='info'><strong>📅 Prenotazioni trovate (" . $bookings_result->num_rows . "):</strong></p>";
    while ($booking = $bookings_result->fetch_assoc()) {
        echo "<div class='slot-item'>";
        echo "<strong>ID:</strong> " . $booking['id'] . "<br>";
        echo "<strong>Data:</strong> " . $booking['booking_date'] . "<br>";
        echo "<strong>Ora:</strong> " . $booking['booking_time'] . "<br>";
        echo "<strong>Ospiti:</strong> " . $booking['guests_count'] . "<br>";
        echo "<strong>Status:</strong> " . $booking['status'] . "<br>";
        echo "<strong>Cliente:</strong> " . htmlspecialchars($booking['guest_name'] . ' ' . $booking['guest_surname']) . "<br>";
        echo "</div>";
    }
} else {
    echo "<p class='info'><strong>ℹ️ Nessuna prenotazione esistente trovata.</strong></p>";
}
echo "</div>";

echo "<div class='section'>";
echo "<h2>4. Test API Diretta</h2>";
$test_dates = [
    date('Y-m-d', strtotime('+1 day')),
    date('Y-m-d', strtotime('+2 days')),
    date('Y-m-d', strtotime('+7 days'))
];

foreach ($test_dates as $test_date) {
    echo "<h3>Test per data: $test_date</h3>";
    
    $api_url = "/api/experience-slots.php?experience_id=$experience_id&date=$test_date";
    echo "<p>URL API: <a href='$api_url' target='_blank'>$api_url</a></p>";
    
    // Simula chiamata API
    $api_slots_sql = "SELECT co.*, e.title as event_title, e.max_guests as capacity 
                      FROM calendar_overrides co
                      JOIN events e ON co.event_id = e.id
                      WHERE co.event_id = $experience_id 
                      AND co.date = '$test_date' 
                      AND co.override_type = 'manual_booking'
                      ORDER BY co.time ASC";
    
    $api_result = db_query($api_slots_sql);
    if ($api_result && $api_result->num_rows > 0) {
        echo "<p class='success'>✅ Slot trovati per questa data:</p>";
        while ($slot = $api_result->fetch_assoc()) {
            echo "<div style='background: #e8f5e8; margin: 5px 0; padding: 5px;'>";
            echo "Orario: " . $slot['time'] . " - Capacità: " . $slot['value'];
            echo "</div>";
        }
    } else {
        echo "<p class='error'>❌ Nessuno slot trovato per questa data</p>";
    }
}
echo "</div>";

echo "<div class='section'>";
echo "<h2>5. Raccomandazioni per Risolvere</h2>";
echo "<ol>";
echo "<li><strong>Accedi all'admin:</strong> <a href='/admin/calendar.php' target='_blank'>Admin Calendar</a></li>";
echo "<li><strong>Seleziona l'esperienza ID 23</strong> nel filtro</li>";
echo "<li><strong>Crea slot manualmente</strong> per le date desiderate</li>";
echo "<li><strong>Assicurati che:</strong>";
echo "<ul>";
echo "<li>override_type = 'manual_booking'</li>";
echo "<li>Capacità > 0</li>";
echo "<li>Status = 'active' nelle note</li>";
echo "</ul>";
echo "</li>";
echo "<li><strong>Oppure usa il wizard eventi</strong> per programmare automaticamente</li>";
echo "</ol>";
echo "</div>";

?>

<script>
// Auto refresh ogni 30 secondi per test live
setTimeout(() => location.reload(), 30000);
</script>

</body>
</html>