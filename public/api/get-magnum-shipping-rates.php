<?php
/**
 * API - Get Shipping Rates for Magnum Gifts (Public)
 * Restituisce le tariffe di spedizione disponibili per i regali Magnum
 */

header('Content-Type: application/json');

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__, 2));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

try {
    // Recupera tutte le spedizioni attive (pubbliche, non richiede autenticazione wine club)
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

