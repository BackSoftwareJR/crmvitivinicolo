<?php
/**
 * API Wine Club Order Actions - Gestisce le azioni sugli ordini Wine Club
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorizzato']);
    exit;
}

// Imposta header JSON
header('Content-Type: application/json');

// Verifica metodo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
    exit;
}

try {
    // Leggi input JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Dati JSON non validi');
    }
    
    $action = $input['action'] ?? '';
    $order_id = (int)($input['order_id'] ?? 0);
    
    if (!$order_id) {
        throw new Exception('ID ordine mancante');
    }
    
    // Verifica che l'ordine esista
    $order = WineClubShopModel::getOrderById($order_id);
    
    if (!$order) {
        throw new Exception('Ordine non trovato');
    }
    
    $user_id = $_SESSION['cantina_user_id'];
    $user_name = $_SESSION['cantina_user_name'];
    
    switch ($action) {
        case 'cancel':
            // Annulla ordine
            $reason = $input['reason'] ?? 'Annullato dalla cantina';
            
            if ($order['status'] === 'cancelled') {
                throw new Exception('Ordine già annullato');
            }
            
            $success = WineClubShopModel::cancelOrder($order_id, $reason);
            
            if ($success) {
                log_info('Wine Club Order Actions - Ordine annullato', [
                    'order_id' => $order_id,
                    'order_number' => $order['order_number'],
                    'reason' => $reason,
                    'user_id' => $user_id,
                    'user_name' => $user_name
                ]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Ordine annullato con successo',
                    'order' => WineClubShopModel::getOrderById($order_id)
                ]);
            } else {
                throw new Exception('Errore nell\'annullamento dell\'ordine');
            }
            break;
            
        case 'add_shipping':
            // Aggiungi informazioni di spedizione
            $shipping_type = $input['shipping_type'] ?? '';
            $tracking_url = $input['tracking_url'] ?? null;
            
            if (empty($shipping_type)) {
                throw new Exception('Tipo di spedizione mancante');
            }
            
            if ($shipping_type === 'with_tracking') {
                // Con tracciamento: richiede URL
                if (empty($tracking_url)) {
                    throw new Exception('URL di tracciamento mancante');
                }
                
                // Valida URL
                if (!filter_var($tracking_url, FILTER_VALIDATE_URL)) {
                    throw new Exception('URL di tracciamento non valido');
                }
                
                $success = WineClubShopModel::addShippingInfo($order_id, $tracking_url);
                
                if ($success) {
                    log_info('Wine Club Order Actions - Spedizione aggiunta con tracciamento', [
                        'order_id' => $order_id,
                        'order_number' => $order['order_number'],
                        'tracking_url' => $tracking_url,
                        'user_id' => $user_id,
                        'user_name' => $user_name
                    ]);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Informazioni di spedizione aggiunte con successo',
                        'order' => WineClubShopModel::getOrderById($order_id)
                    ]);
                } else {
                    throw new Exception('Errore nell\'aggiunta delle informazioni di spedizione');
                }
            } elseif ($shipping_type === 'without_tracking') {
                // Senza tracciamento: segna come spedito senza URL
                $success = WineClubShopModel::addShippingInfo($order_id, null);
                
                if ($success) {
                    log_info('Wine Club Order Actions - Spedizione aggiunta senza tracciamento', [
                        'order_id' => $order_id,
                        'order_number' => $order['order_number'],
                        'user_id' => $user_id,
                        'user_name' => $user_name
                    ]);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Spedizione registrata con successo',
                        'order' => WineClubShopModel::getOrderById($order_id)
                    ]);
                } else {
                    throw new Exception('Errore nella registrazione della spedizione');
                }
            } else {
                throw new Exception('Tipo di spedizione non valido');
            }
            break;
            
        case 'update_status':
            // Aggiorna stato ordine
            $status = $input['status'] ?? '';
            
            if (empty($status)) {
                throw new Exception('Stato ordine mancante');
            }
            
            $valid_statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
            if (!in_array($status, $valid_statuses)) {
                throw new Exception('Stato ordine non valido');
            }
            
            $success = WineClubShopModel::updateOrderStatus($order_id, $status);
            
            if ($success) {
                log_info('Wine Club Order Actions - Stato ordine aggiornato', [
                    'order_id' => $order_id,
                    'order_number' => $order['order_number'],
                    'status' => $status,
                    'user_id' => $user_id,
                    'user_name' => $user_name
                ]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Stato ordine aggiornato con successo',
                    'order' => WineClubShopModel::getOrderById($order_id)
                ]);
            } else {
                throw new Exception('Errore nell\'aggiornamento dello stato dell\'ordine');
            }
            break;
            
        case 'mark_as_paid':
            // Contrassegna ordine come pagato
            if ($order['payment_status'] === 'paid') {
                throw new Exception('Ordine già contrassegnato come pagato');
            }
            
            // Aggiorna payment_status e payment_date
            $sql = "UPDATE wine_club_orders 
                    SET payment_status = 'paid', 
                        payment_date = NOW(),
                        updated_at = NOW()
                    WHERE id = ?";
            
            $stmt = db_prepared_query($sql, 'i', [$order_id]);
            
            if (!$stmt) {
                throw new Exception('Errore nell\'aggiornamento del pagamento');
            }
            
            $success = ($stmt->affected_rows > 0);
            $stmt->close();
            
            if ($success) {
                log_info('Wine Club Order Actions - Ordine contrassegnato come pagato', [
                    'order_id' => $order_id,
                    'order_number' => $order['order_number'],
                    'user_id' => $user_id,
                    'user_name' => $user_name
                ]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Ordine contrassegnato come pagato con successo',
                    'order' => WineClubShopModel::getOrderById($order_id)
                ]);
            } else {
                throw new Exception('Errore nell\'aggiornamento del pagamento');
            }
            break;
            
        default:
            throw new Exception('Azione non riconosciuta');
    }
    
} catch (Exception $e) {
    log_error('Wine Club Order Actions - Errore', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'input' => $input ?? null
    ]);
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

