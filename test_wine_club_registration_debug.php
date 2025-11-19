<?php
/**
 * Test Simple Registration
 * 
 * Test semplificato per verificare la registrazione
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

echo "<h1>🔧 Test Simple Registration</h1>";

// Test con email unica
$test_email = 'test_' . time() . '@example.com';
echo "<h2>Test registrazione con email: $test_email</h2>";

// Verifica se email esiste
echo "<h3>1. Verifica email_exists()</h3>";
$email_exists = email_exists($test_email);
echo "email_exists('$test_email'): " . ($email_exists ? 'true' : 'false') . "<br>";

// Verifica get_user_by_email
echo "<h3>2. Verifica get_user_by_email()</h3>";
$user = get_user_by_email($test_email);
echo "get_user_by_email('$test_email'): " . ($user ? 'trovato' : 'non trovato') . "<br>";

// Test registrazione
echo "<h3>3. Test registrazione</h3>";
$user_id = register_user(
    $test_email,
    'password123',
    'Test',
    'User',
    '1990-01-01',
    'Italia',
    'Via Test 1',
    '1234567890',
    true,
    'customer',
    'iscritto'
);

if ($user_id) {
    echo "✅ Registrazione riuscita! ID: $user_id<br>";
    
    // Verifica che l'utente sia stato creato
    $created_user = get_user_by_email($test_email);
    if ($created_user) {
        echo "✅ Utente verificato nel database<br>";
        echo "Nome: " . $created_user['first_name'] . " " . $created_user['last_name'] . "<br>";
        echo "Email: " . $created_user['email'] . "<br>";
        echo "Wine Club: " . $created_user['wine_club'] . "<br>";
    } else {
        echo "❌ Utente non trovato dopo la registrazione<br>";
    }
    
    // Pulizia
    $conn = db_connect();
    $stmt = $conn->prepare("DELETE FROM users WHERE email = ?");
    $stmt->bind_param('s', $test_email);
    $stmt->execute();
    $stmt->close();
    echo "✅ Utente di test rimosso<br>";
    
} else {
    echo "❌ Registrazione fallita<br>";
    
    // Controlla errori DB
    if (isset($GLOBALS['DB_LAST_ERROR_MSG'])) {
        echo "Errore DB: " . $GLOBALS['DB_LAST_ERROR_MSG'] . "<br>";
    }
    if (isset($GLOBALS['DB_LAST_ERROR_CODE'])) {
        echo "Codice errore: " . $GLOBALS['DB_LAST_ERROR_CODE'] . "<br>";
    }
}

echo "<h2>🎯 Risultato</h2>";
if ($user_id) {
    echo "<p style='background: #f0f8f0; padding: 15px; border-left: 4px solid #4CAF50;'>";
    echo "✅ <strong>Registrazione funziona correttamente!</strong><br>";
    echo "Il problema potrebbe essere nei dati del form o nella validazione.<br>";
    echo "</p>";
} else {
    echo "<p style='background: #ffebee; padding: 15px; border-left: 4px solid #f44336;'>";
    echo "❌ <strong>Registrazione fallisce!</strong><br>";
    echo "Controlla gli errori DB sopra per identificare il problema.<br>";
    echo "</p>";
}

echo "<h2>🔗 Link per Testare</h2>";
echo "<a href='public/wine-club.php' target='_blank' style='background: #A39067; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🍷 Wine Club</a><br><br>";

echo "<h2>📋 Dati Form Richiesti</h2>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<strong>Campi obbligatori per la registrazione:</strong><br>";
echo "• <strong>Nome</strong> - first_name (obbligatorio)<br>";
echo "• <strong>Cognome</strong> - last_name (obbligatorio)<br>";
echo "• <strong>Email</strong> - email (obbligatorio, formato valido)<br>";
echo "• <strong>Password</strong> - password (minimo 8 caratteri)<br>";
echo "• <strong>Privacy</strong> - privacy_accepted (deve essere true)<br>";
echo "</div>";

echo "<h2>🔧 Debug Aggiunto</h2>";
echo "<div style='background: #e7f3ff; padding: 15px; border-radius: 8px; margin: 10px 0; border-left: 4px solid #007bff;'>";
echo "<strong>Correzioni implementate:</strong><br>";
echo "• <strong>email_exists()</strong> - Aggiunto strtolower() per coerenza<br>";
echo "• <strong>Doppia verifica</strong> - Rimossa per evitare conflitti<br>";
echo "• <strong>Gestione errori</strong> - Messaggi più specifici<br>";
echo "• <strong>Debug logging</strong> - Log dettagliati per errori<br>";
echo "</div>";
?>
