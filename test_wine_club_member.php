<?php
/**
 * Test Wine Club Member - Simula utente loggato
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

// Simula l'utente jrovera05@gmail.com (ID 42)
$_SESSION['user_id'] = 42;
$_SESSION['user_email'] = 'jrovera05@gmail.com';
$_SESSION['user_name'] = 'Julian Rovera';
$_SESSION['user_role'] = 'customer';
$_SESSION['logged_in'] = true;
$_SESSION['login_time'] = time();

echo "<h1>Test Wine Club Member</h1>";

// Verifica se l'utente è autenticato
$is_logged_in = is_logged_in();
echo "is_logged_in: " . ($is_logged_in ? 'true' : 'false') . "<br>";

if ($is_logged_in) {
    // Ottiene i dati dell'utente corrente
    $current_user = get_current_user_data();
    echo "<h2>Dati Utente:</h2>";
    echo "<pre>" . print_r($current_user, true) . "</pre>";
    
    // Verifica specifica wine club
    if ($current_user) {
        echo "<h2>Verifica Wine Club:</h2>";
        echo "wine_club: " . ($current_user['wine_club'] ?? 'NULL') . "<br>";
        echo "wine_club_status: " . ($current_user['wine_club_status'] ?? 'NULL') . "<br>";
        
        // Verifica condizioni
        $is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';
        echo "is_wine_club_member: " . ($is_wine_club_member ? 'true' : 'false') . "<br>";
        
        if ($is_wine_club_member) {
            echo "<h2>✅ L'utente dovrebbe vedere i box del Wine Club!</h2>";
        } else {
            echo "<h2>❌ L'utente NON dovrebbe vedere i box del Wine Club</h2>";
        }
    }
} else {
    echo "<p>❌ Utente non loggato</p>";
}
?>
