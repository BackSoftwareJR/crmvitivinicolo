<?php
/**
 * Wine Club Cart API - Completamente ricostruita
 * 
 * API RESTful per la gestione completa del carrello Wine Club
 * Usa solo wine_club_shop_products.id (NON SKU)
 */

// Disabilita output degli errori per API JSON
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__, 2));

// Headers per API JSON - DEVE essere prima di qualsiasi output
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';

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

// Gestisci preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Verifica autenticazione
if (!$is_logged_in || !$is_wine_club_member) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Accesso non autorizzato. Devi essere un membro attivo del Wine Club.'
    ]);
    exit;
}

// Carica il modello
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Verifica metodo HTTP
$method = $_SERVER['REQUEST_METHOD'];
$user_id = $current_user['id'];

// Log iniziale
log_info('Wine Club Cart API - Request', [
    'user_id' => $user_id,
    'method' => $method,
    'uri' => $_SERVER['REQUEST_URI'] ?? '',
    'ip' => $_SERVER['REMOTE_ADDR'] ?? ''
]);

try {
    switch ($method) {
        case 'GET':
            // Log operazione GET
            log_debug('Wine Club Cart API - GET: Caricamento carrello', [
                'user_id' => $user_id
            ]);
            
            // Ottieni carrello completo con dettagli prodotti
            $cart_items = WineClubShopModel::getCart($user_id);
            
            log_debug('Wine Club Cart API - GET: Carrello caricato', [
                'user_id' => $user_id,
                'items_count' => count($cart_items)
            ]);
            
            // Calcola totali
            $total_items = 0;
            $subtotal = 0;
            
            foreach ($cart_items as $item) {
                // Log tutti i campi dell'item per debug
                log_debug('Wine Club Cart API - GET: Item completo', [
                    'item_keys' => array_keys($item),
                    'item_data' => $item
                ]);
                
                // Verifica che la quantità sia presente
                $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 1;
                $price = isset($item['member_price']) ? (float)$item['member_price'] : 0;
                
                // Verifica che i valori siano validi
                if ($quantity <= 0) {
                    log_warning('Wine Club Cart API - GET: Quantità non valida', [
                        'wine_id' => $item['wine_id'] ?? 'N/A',
                        'quantity' => $quantity,
                        'item' => $item
                    ]);
                    $quantity = 1;
                }
                if ($price < 0) {
                    log_warning('Wine Club Cart API - GET: Prezzo non valido', [
                        'wine_id' => $item['wine_id'] ?? 'N/A',
                        'price' => $price,
                        'item' => $item
                    ]);
                    $price = 0;
                }
                
                $item_total = $price * $quantity;
                $total_items += $quantity;
                $subtotal += $item_total;
                
                log_debug('Wine Club Cart API - GET: Calcolo item', [
                    'wine_id' => $item['wine_id'] ?? 'N/A',
                    'name' => $item['name'] ?? 'N/A',
                    'quantity_raw' => $item['quantity'] ?? 'NULL',
                    'quantity' => $quantity,
                    'price_raw' => $item['member_price'] ?? 'NULL',
                    'price' => $price,
                    'item_total' => $item_total,
                    'subtotal_accumulato' => $subtotal
                ]);
            }
            
            // Calcola spedizione (gratuita sopra €150)
            $shipping_cost = $subtotal >= 150 ? 0 : 15;
            $total = $subtotal + $shipping_cost;
            
            log_debug('Wine Club Cart API - GET: Totali calcolati', [
                'user_id' => $user_id,
                'total_items' => $total_items,
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping_cost,
                'total' => $total
            ]);
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'items' => $cart_items,
                    'summary' => [
                    'total_items' => $total_items,
                        'subtotal' => round($subtotal, 2),
                        'shipping_cost' => $shipping_cost,
                        'total' => round($total, 2)
                    ]
                ]
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        case 'POST':
            // Aggiungi prodotto al carrello
            $input = json_decode(file_get_contents('php://input'), true);
            
            log_debug('Wine Club Cart API - POST: Input ricevuto', [
                'user_id' => $user_id,
                'input' => $input
            ]);
            
            if (!isset($input['wine_id']) || empty($input['wine_id'])) {
                log_error('Wine Club Cart API - POST: wine_id mancante', [
                    'user_id' => $user_id,
                    'input' => $input
                ]);
                throw new Exception('Parametro mancante: wine_id è richiesto');
            }
            
            $wine_id = (int)$input['wine_id'];
            $quantity = isset($input['quantity']) ? max(1, (int)$input['quantity']) : 1;
            
            log_info('Wine Club Cart API - POST: Aggiunta prodotto', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'quantity' => $quantity
            ]);
            
            // Verifica che il prodotto esista e sia disponibile
            $product = WineClubShopModel::getShopProduct($wine_id);
            
            if (!$product) {
                log_error('Wine Club Cart API - POST: Prodotto non trovato', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id
                ]);
                throw new Exception('Prodotto non trovato o non disponibile');
            }
            
            log_debug('Wine Club Cart API - POST: Prodotto trovato', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'product_name' => $product['name'] ?? 'N/A',
                'stock_quantity' => $product['stock_quantity'] ?? null
            ]);
            
            // Verifica stock se disponibile
            if ($product['stock_quantity'] !== null && (int)$product['stock_quantity'] < $quantity) {
                log_error('Wine Club Cart API - POST: Stock insufficiente', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'stock_quantity' => $product['stock_quantity'],
                    'requested_quantity' => $quantity
                ]);
                throw new Exception("Stock insufficiente. Disponibili: {$product['stock_quantity']} unità");
            }
            
            // Verifica se già presente nel carrello
            $existing_item = WineClubShopModel::getCartItem($user_id, $wine_id);
            
            if ($existing_item) {
                log_debug('Wine Club Cart API - POST: Prodotto già nel carrello', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'existing_quantity' => $existing_item['quantity']
                ]);
                // Aggiorna quantità esistente
                $new_quantity = (int)$existing_item['quantity'] + $quantity;
                
                // Verifica stock totale
                if ($product['stock_quantity'] !== null && (int)$product['stock_quantity'] < $new_quantity) {
                    log_error('Wine Club Cart API - POST: Stock insufficiente per quantità totale', [
                        'user_id' => $user_id,
                        'wine_id' => $wine_id,
                        'stock_quantity' => $product['stock_quantity'],
                        'total_quantity' => $new_quantity
                    ]);
                    throw new Exception("Stock insufficiente. Disponibili: {$product['stock_quantity']} unità");
                }
                
                log_info('Wine Club Cart API - POST: Aggiornamento quantità', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'new_quantity' => $new_quantity
                ]);
                $result = WineClubShopModel::updateCartItem($user_id, $wine_id, $new_quantity);
            } else {
                log_info('Wine Club Cart API - POST: Aggiunta nuovo prodotto', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'quantity' => $quantity
                ]);
                // Aggiungi nuovo elemento
                $result = WineClubShopModel::addToCart($user_id, $wine_id, $quantity);
            }
            
            if ($result) {
                // Ottieni carrello aggiornato
                $cart_items = WineClubShopModel::getCart($user_id);
                $total_items = 0;
                foreach ($cart_items as $item) {
                    $total_items += (int)$item['quantity'];
                }
                
                log_info('Wine Club Cart API - POST: Successo', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'quantity' => $quantity,
                    'total_items' => $total_items
                ]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Prodotto aggiunto al carrello',
                    'data' => [
                        'cart_count' => $total_items
                    ]
                ], JSON_UNESCAPED_UNICODE);
            } else {
                log_error('Wine Club Cart API - POST: addToCart/updateCartItem ha restituito false', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'quantity' => $quantity
                ]);
                throw new Exception('Errore nell\'aggiunta al carrello');
            }
            break;
            
        case 'PUT':
            // Aggiorna quantità prodotto nel carrello
            $input = json_decode(file_get_contents('php://input'), true);
            
            log_debug('Wine Club Cart API - PUT: Input ricevuto', [
                'user_id' => $user_id,
                'input' => $input
            ]);
            
            if (!isset($input['wine_id']) || empty($input['wine_id'])) {
                log_error('Wine Club Cart API - PUT: wine_id mancante', [
                    'user_id' => $user_id,
                    'input' => $input
                ]);
                throw new Exception('Parametro mancante: wine_id è richiesto');
            }
            
            if (!isset($input['quantity'])) {
                log_error('Wine Club Cart API - PUT: quantity mancante', [
                    'user_id' => $user_id,
                    'input' => $input
                ]);
                throw new Exception('Parametro mancante: quantity è richiesto');
            }
            
            $wine_id = (int)$input['wine_id'];
            $quantity = max(1, (int)$input['quantity']);
            
            log_info('Wine Club Cart API - PUT: Aggiornamento quantità', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'quantity' => $quantity
            ]);
            
            // Verifica che il prodotto esista
            $product = WineClubShopModel::getShopProduct($wine_id);
            
            if (!$product) {
                log_error('Wine Club Cart API - PUT: Prodotto non trovato', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id
                ]);
                throw new Exception('Prodotto non trovato');
            }
            
            log_debug('Wine Club Cart API - PUT: Prodotto trovato', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'product_name' => $product['name'] ?? 'N/A',
                'stock_quantity' => $product['stock_quantity'] ?? null
            ]);
            
            // Verifica stock se disponibile
            if ($product['stock_quantity'] !== null && (int)$product['stock_quantity'] < $quantity) {
                log_error('Wine Club Cart API - PUT: Stock insufficiente', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'stock_quantity' => $product['stock_quantity'],
                    'requested_quantity' => $quantity
                ]);
                throw new Exception("Stock insufficiente. Disponibili: {$product['stock_quantity']} unità");
            }
            
            $result = WineClubShopModel::updateCartItem($user_id, $wine_id, $quantity);
            
            if ($result) {
                log_info('Wine Club Cart API - PUT: Successo', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'quantity' => $quantity
                ]);
                echo json_encode([
                    'success' => true,
                    'message' => 'Carrello aggiornato'
                ], JSON_UNESCAPED_UNICODE);
            } else {
                log_error('Wine Club Cart API - PUT: updateCartItem ha restituito false', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'quantity' => $quantity
                ]);
                throw new Exception('Errore nell\'aggiornamento del carrello');
            }
            break;
            
        case 'DELETE':
            // Rimuovi prodotto dal carrello
            $input = json_decode(file_get_contents('php://input'), true);
            
            log_debug('Wine Club Cart API - DELETE: Input ricevuto', [
                'user_id' => $user_id,
                'input' => $input
            ]);
            
            if (!isset($input['wine_id']) || empty($input['wine_id'])) {
                log_error('Wine Club Cart API - DELETE: wine_id mancante', [
                    'user_id' => $user_id,
                    'input' => $input
                ]);
                throw new Exception('Parametro mancante: wine_id è richiesto');
            }
            
            $wine_id = (int)$input['wine_id'];
            
            log_info('Wine Club Cart API - DELETE: Rimozione prodotto', [
                'user_id' => $user_id,
                'wine_id' => $wine_id
            ]);
            
            $result = WineClubShopModel::removeFromCart($user_id, $wine_id);
            
            if ($result) {
                log_info('Wine Club Cart API - DELETE: Successo', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id
                ]);
                echo json_encode([
                    'success' => true,
                    'message' => 'Prodotto rimosso dal carrello'
                ], JSON_UNESCAPED_UNICODE);
            } else {
                log_error('Wine Club Cart API - DELETE: removeFromCart ha restituito false', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id
                ]);
                throw new Exception('Errore nella rimozione dal carrello');
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'Metodo non consentito'
            ], JSON_UNESCAPED_UNICODE);
            break;
    }
    
} catch (Exception $e) {
    http_response_code(400);
    
    $error_message = $e->getMessage();
    $error_trace = $e->getTraceAsString();
    
    // Log dettagliato dell'errore nel sistema di logging
    log_error('Wine Club Cart API - Exception', [
        'user_id' => $user_id ?? 'unknown',
        'method' => $method,
        'error' => $error_message,
        'trace' => $error_trace,
        'input' => json_decode(file_get_contents('php://input'), true) ?? [],
        'uri' => $_SERVER['REQUEST_URI'] ?? '',
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
    
    echo json_encode([
        'success' => false,
        'message' => $error_message
    ], JSON_UNESCAPED_UNICODE);
}
