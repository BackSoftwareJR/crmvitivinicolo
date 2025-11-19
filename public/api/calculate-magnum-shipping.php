<?php
/**
 * API - Calculate Shipping Cost for Magnum Gifts (Public)
 * Calcola il costo di spedizione per un regalo Magnum in base al paese
 */

header('Content-Type: application/json');

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__, 2));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

// Verifica metodo
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Metodo non consentito'
    ]);
    exit;
}

// Recupera parametri
$input = json_decode(file_get_contents('php://input'), true);
$country_code = isset($input['country_code']) ? strtoupper(trim($input['country_code'])) : 'IT';
$subtotal = isset($input['subtotal']) ? (float)$input['subtotal'] : 0;
// Per un Magnum è sempre 1 articolo
$total_items = 1;

try {
    // Recupera la tariffa di spedizione per il paese
    $sql = "SELECT * FROM wine_club_shipping_rates WHERE country_code = ? AND is_active = 1 LIMIT 1";
    $stmt = db_prepared_query($sql, 's', [$country_code]);
    
    if (!$stmt) {
        throw new Exception('Errore nella query');
    }
    
    $result = $stmt->get_result();
    $rate = $result->fetch_assoc();
    $stmt->close();
    
    if (!$rate) {
        // Se non trova il paese, usa Italia come default
        $sql = "SELECT * FROM wine_club_shipping_rates WHERE country_code = 'IT' AND is_active = 1 LIMIT 1";
        $stmt = db_prepared_query($sql);
        $result = $stmt->get_result();
        $rate = $result->fetch_assoc();
        $stmt->close();
        
        if (!$rate) {
            throw new Exception('Nessuna tariffa di spedizione disponibile');
        }
    }
    
    // Calcola il costo di spedizione
    // Per un Magnum (1 articolo), il costo è solo il base_price
    $base_price = (float)$rate['base_price'];
    $price_per_item = (float)$rate['price_per_item'];
    $free_shipping_threshold = $rate['free_shipping_threshold'] ? (float)$rate['free_shipping_threshold'] : null;
    
    // Per un Magnum è sempre 1 articolo, quindi solo base_price
    $shipping_cost = $base_price;
    
    // Verifica se la spedizione è gratuita
    $is_free_shipping = false;
    if ($free_shipping_threshold !== null && $subtotal >= $free_shipping_threshold) {
        $shipping_cost = 0;
        $is_free_shipping = true;
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'shipping_cost' => round($shipping_cost, 2),
            'is_free_shipping' => $is_free_shipping,
            'free_shipping_threshold' => $free_shipping_threshold,
            'estimated_days_min' => (int)$rate['estimated_days_min'],
            'estimated_days_max' => (int)$rate['estimated_days_max'],
            'country_name' => $rate['country_name'],
            'zone' => $rate['zone']
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore nel calcolo della spedizione: ' . $e->getMessage()
    ]);
}

