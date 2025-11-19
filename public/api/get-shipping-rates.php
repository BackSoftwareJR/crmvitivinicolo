<?php
/**
 * API - Get Shipping Rates
 * Restituisce le tariffe di spedizione disponibili
 */

header('Content-Type: application/json');

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__, 2));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è autenticato
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Verifica se l'utente è iscritto al wine club e approvato
$is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';

// Verifica autenticazione
if (!$is_logged_in || !$is_wine_club_member) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Accesso non autorizzato'
    ]);
    exit;
}

try {
    // Recupera tutte le spedizioni attive
    $shipping_rates = db_fetch_all("SELECT * FROM wine_club_shipping_rates WHERE is_active = 1 ORDER BY sort_order ASC, country_name ASC");
    
    echo json_encode([
        'success' => true,
        'data' => $shipping_rates
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore nel recupero delle tariffe di spedizione: ' . $e->getMessage()
    ]);
}

