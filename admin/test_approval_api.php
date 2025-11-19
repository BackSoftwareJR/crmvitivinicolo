<?php
/**
 * Debug per il processo di approvazione modifica prenotazione
 * 
 * Questo file simula esattamente il processo che avviene quando l'admin approva una modifica
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/email/EmailManager.php';

echo "<h1>🔍 Debug Processo Approvazione Modifica</h1>";
echo "<p>Simulando il processo di approvazione modifica prenotazione...</p>";

// Simula i dati che arrivano dal frontend
$request_id = 14; // Cambia con un ID reale se disponibile

echo "<h2>📋 Step 1: Recupero Dati Richiesta</h2>";

// Query per recuperare i dati della richiesta (stessa del processo reale)
$check_sql = "SELECT bmr.*, eb.user_id, u.email as customer_email, u.first_name, u.last_name, e.title as experience_title
              FROM booking_modification_requests bmr
              JOIN experience_bookings eb ON bmr.booking_id = eb.id
              JOIN users u ON eb.user_id = u.id
              JOIN events e ON eb.event_id = e.id
              WHERE bmr.id = ?";

try {
    $stmt = db_prepared_query($check_sql, 'i', [$request_id]);
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo "<div style='color: red; padding: 10px; background: #ffeaea; border: 1px solid #f44336; border-radius: 5px;'>";
        echo "❌ <strong>ERRORE:</strong> Richiesta con ID {$request_id} non trovata";
        echo "</div>";
        echo "<p><strong>Suggerimento:</strong> Cambia l'ID della richiesta con uno esistente nel database.</p>";
        exit;
    }
    
    $request = $result->fetch_assoc();
    $customer_email = $request['customer_email'];
    $customer_name = $request['first_name'] . ' ' . $request['last_name'];
    $experience_title = $request['experience_title'];
    
    echo "<div style='color: green; padding: 10px; background: #e8f5e8; border: 1px solid #4caf50; border-radius: 5px;'>";
    echo "✅ <strong>SUCCESSO:</strong> Richiesta trovata nel database<br>";
    echo "📧 Email cliente: {$customer_email}<br>";
    echo "👤 Nome cliente: {$customer_name}<br>";
    echo "🍷 Esperienza: {$experience_title}<br>";
    echo "📅 Data attuale: {$request['current_booking_date']} {$request['current_booking_time']}<br>";
    echo "👥 Ospiti attuali: {$request['current_guests_count']}";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 10px; background: #ffeaea; border: 1px solid #f44336; border-radius: 5px;'>";
    echo "💥 <strong>ECCEZIONE:</strong> " . $e->getMessage();
    echo "</div>";
    exit;
}

echo "<hr>";

echo "<h2>📧 Step 2: Test Sistema Email</h2>";

try {
    // Inizializza EmailManager
    $emailManager = new EmailManager();
    echo "<div style='color: green; padding: 5px;'>✅ EmailManager inizializzato</div>";
    
    // Prepara i dati per l'email (stesso formato del processo reale)
    $modificationData = [
        'customer_name' => $customer_name,
        'experience_title' => $experience_title,
        'current_booking_date' => $request['current_booking_date'],
        'current_booking_time' => $request['current_booking_time'],
        'current_guests_count' => $request['current_guests_count'],
        'requested_booking_date' => $request['requested_booking_date'] ?? null,
        'requested_booking_time' => $request['requested_booking_time'] ?? null,
        'requested_guests_count' => $request['requested_guests_count'] ?? null,
        'language' => 'it'
    ];
    
    echo "<div style='color: blue; padding: 5px;'>📊 Dati email preparati: " . json_encode($modificationData, JSON_PRETTY_PRINT) . "</div>";
    
    // Test invio email
    echo "<h3>🧪 Test Invio Email</h3>";
    
    $testEmail = 'jrovera05@gmail.com'; // Email di test
    echo "<p>Inviando email di test a: <strong>{$testEmail}</strong></p>";
    
    $emailResult = $emailManager->sendBookingModificationApprovedEmail($testEmail, $modificationData);
    
    if ($emailResult['success']) {
        echo "<div style='color: green; padding: 10px; background: #e8f5e8; border: 1px solid #4caf50; border-radius: 5px;'>";
        echo "✅ <strong>SUCCESSO:</strong> Email di approvazione modifica inviata!<br>";
        echo "📧 Email ID: " . $emailResult['email_id'] . "<br>";
        echo "⏱️ Tempo invio: " . $emailResult['send_time'] . "s<br>";
        echo "📬 Destinatario: " . $emailResult['recipient'];
        echo "</div>";
    } else {
        echo "<div style='color: red; padding: 10px; background: #ffeaea; border: 1px solid #f44336; border-radius: 5px;'>";
        echo "❌ <strong>ERRORE:</strong> Fallimento invio email di approvazione modifica<br>";
        echo "🔍 Errore: " . ($emailResult['error'] ?? 'Errore sconosciuto');
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 10px; background: #ffeaea; border: 1px solid #f44336; border-radius: 5px;'>";
    echo "💥 <strong>ECCEZIONE:</strong> " . $e->getMessage();
    echo "<br><br><strong>Stack trace:</strong><br><pre>" . $e->getTraceAsString() . "</pre>";
    echo "</div>";
}

echo "<hr>";

echo "<h2>🔧 Step 3: Verifica Configurazione</h2>";

// Verifica costanti
$constants = ['BASE_URL', 'EMAIL_FROM_ADDRESS', 'EMAIL_FROM_NAME'];
foreach ($constants as $constant) {
    if (defined($constant)) {
        echo "<div style='color: green; padding: 5px;'>✅ {$constant}: " . constant($constant) . "</div>";
    } else {
        echo "<div style='color: red; padding: 5px;'>❌ {$constant}: NON DEFINITO</div>";
    }
}

// Verifica file template
$templateFiles = [
    'booking_modification_approved.html',
    'booking_modification_approved.txt'
];

$templatePath = BASEPATH . '/src/email/templates/';

echo "<h3>📋 Verifica Template</h3>";
foreach ($templateFiles as $template) {
    $fullPath = $templatePath . $template;
    if (file_exists($fullPath)) {
        $size = filesize($fullPath);
        echo "<div style='color: green; padding: 5px;'>✅ Template <strong>{$template}</strong> trovato ({$size} bytes)</div>";
    } else {
        echo "<div style='color: red; padding: 5px;'>❌ Template <strong>{$template}</strong> NON trovato</div>";
    }
}

echo "<hr>";

echo "<h2>📊 Riepilogo Debug</h2>";
echo "<p>Questo debug ha verificato:</p>";
echo "<ul>";
echo "<li>✅ Connessione al database e recupero dati richiesta</li>";
echo "<li>✅ Inizializzazione EmailManager</li>";
echo "<li>✅ Preparazione dati email</li>";
echo "<li>✅ Invio email di test</li>";
echo "<li>✅ Verifica configurazione e template</li>";
echo "</ul>";

echo "<p><strong>Se l'email di test funziona ma quella reale no, il problema potrebbe essere:</strong></p>";
echo "<ul>";
echo "<li>🔍 Differenze nei dati tra test e processo reale</li>";
echo "<li>🚫 Permessi o configurazioni diverse</li>";
echo "<li>⚡ Timing o race conditions</li>";
echo "<li>🌐 Differenze di ambiente (test vs produzione)</li>";
echo "</ul>";

echo "<p><strong>Prossimo step:</strong> Controllare i log del server per vedere cosa succede durante l'approvazione reale.</p>";
?>
