<?php
/**
 * Wine Club Products API
 * 
 * API per caricare i prodotti del Wine Club Shop
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__, 2));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è autenticato
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Verifica se l'utente è membro attivo del Wine Club
$is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';

// Headers per API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Gestisci preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Verifica autenticazione
    if (!$is_logged_in) {
        throw new Exception('Utente non autenticato');
    }
    
    if (!$is_wine_club_member) {
        throw new Exception('Accesso riservato ai membri del Wine Club');
    }
    
    // Prepara i filtri
    $filters = [
        'tipologia' => $_GET['tipologia'] ?? '',
        'format' => $_GET['format'] ?? '',
        'vintage_year' => $_GET['vintage'] ?? '',
        'min_price' => $_GET['price_min'] ?? '',
        'max_price' => $_GET['price_max'] ?? '',
        'search' => $_GET['search'] ?? '',
        'sort' => $_GET['sort'] ?? 'name_asc'
    ];
    
    // Rimuovi filtri vuoti
    $filters = array_filter($filters, function($value) {
        return $value !== '' && $value !== null;
    });
    
    // Usa il modello per ottenere i prodotti filtrati
    $products = WineClubShopModel::getShopProducts($filters);
    
    // Prepara i dati per la risposta
    $products_data = [];
    foreach ($products as $row) {
        $products_data[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'description' => $row['description'] ?? '',
            'short_description' => $row['short_description'] ?? '',
            'member_price' => (float)$row['member_price'],
            'original_price' => !empty($row['original_price']) ? (float)$row['original_price'] : null,
            'wine_type' => $row['wine_type'] ?? '',
            'tipologia' => $row['tipologia'] ?? '',
            'vigna' => $row['vigna'] ?? '',
            'vintage_year' => !empty($row['vintage_year']) ? (int)$row['vintage_year'] : null,
            'format' => $row['format'] ?? '',
            'main_image' => $row['main_image'] ?? '',
            'hero_image' => $row['hero_image'] ?? '',
            'stock_quantity' => (int)($row['stock_quantity'] ?? 0),
            'limited_availability' => !empty($row['limited_availability']) ? (bool)$row['limited_availability'] : false,
            'is_featured' => !empty($row['is_featured']) ? (bool)$row['is_featured'] : false
        ];
    }
    
    // Risposta di successo
    echo json_encode([
        'success' => true,
        'products' => $products_data,
        'count' => count($products_data)
    ]);
    
} catch (Exception $e) {
    // Risposta di errore
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
