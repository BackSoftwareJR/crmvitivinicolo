<?php
/**
 * Test Wine Club Boxes
 * 
 * Test per verificare se i box del wine club vengono renderizzati
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Simula l'utente jrovera05@gmail.com
$_SESSION['user_id'] = 42;
$_SESSION['user_email'] = 'jrovera05@gmail.com';
$_SESSION['user_role'] = 'customer';
$_SESSION['user_wine_club'] = 'iscritto';

// Verifica se l'utente è autenticato
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Verifica se l'utente è iscritto al wine club e approvato
$is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';

echo "<h1>Test Wine Club Boxes</h1>";
echo "<p>is_logged_in: " . ($is_logged_in ? 'TRUE' : 'FALSE') . "</p>";
echo "<p>is_wine_club_member: " . ($is_wine_club_member ? 'TRUE' : 'FALSE') . "</p>";

if ($is_wine_club_member) {
    echo "<h2>✅ I box DOVREBBERO essere visibili</h2>";
    
    // Test 1: Verifica se le immagini esistono
    echo "<h3>Test Immagini:</h3>";
    $images = [
        'images/JS-vini-banner.avif',
        'images/esperienze.avif',
        'images/hero-index.jpg'
    ];
    
    foreach ($images as $img) {
        $full_path = BASEPATH . '/public/' . $img;
        $exists = file_exists($full_path);
        echo "{$img}: " . ($exists ? '✅ ESISTE' : '❌ NON ESISTE') . "<br>";
    }
    
    // Test 2: Verifica CSS
    echo "<h3>Test CSS:</h3>";
    $css_path = BASEPATH . '/public/css/wine-club-styles.css';
    $css_exists = file_exists($css_path);
    echo "wine-club-styles.css: " . ($css_exists ? '✅ ESISTE' : '❌ NON ESISTE') . "<br>";
    
    // Test 3: Renderizza i box con stile inline per test
    echo "<h3>Test Renderizzazione Box:</h3>";
    echo "<div style='border: 2px solid red; padding: 20px; margin: 20px 0;'>";
    echo "<h4>Shop Esclusivo</h4>";
    echo "<p>Questo box dovrebbe essere visibile se il CSS funziona</p>";
    echo "<a href='wine-shop.php' style='background: #A39067; color: white; padding: 10px 20px; text-decoration: none;'>Scopri la selezione</a>";
    echo "</div>";
    
} else {
    echo "<h2>❌ I box NON dovrebbero essere visibili</h2>";
    echo "<p>Controlla i dati dell'utente:</p>";
    if ($current_user) {
        echo "wine_club: " . ($current_user['wine_club'] ?? 'NULL') . "<br>";
        echo "wine_club_status: " . ($current_user['wine_club_status'] ?? 'NULL') . "<br>";
    }
}
?>
