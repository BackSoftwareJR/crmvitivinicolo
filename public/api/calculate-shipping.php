<?php
/**
 * API - Calculate Shipping Cost
 * Calcola il costo di spedizione in base al paese e alla quantità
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
$total_items = isset($input['total_items']) ? (int)$input['total_items'] : 0;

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
    $base_price = (float)$rate['base_price'];
    $price_per_item = (float)$rate['price_per_item'];
    $free_shipping_threshold = $rate['free_shipping_threshold'] ? (float)$rate['free_shipping_threshold'] : null;
    
    // Calcola costo base + costo per articolo aggiuntivo (il primo articolo è incluso nel prezzo base)
    $additional_items = max(0, $total_items - 1);
    $shipping_cost = $base_price + ($price_per_item * $additional_items);
    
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

