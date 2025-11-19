<?php
/**
 * API Magnum Order Actions - Gestisce le azioni sui regali Magnum
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/admin/models/MagnumGiftModel.php';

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
    $order = MagnumGiftModel::getOrderById($order_id);
    
    if (!$order) {
        throw new Exception('Regalo non trovato');
    }
    
    $user_id = $_SESSION['cantina_user_id'];
    $user_name = $_SESSION['cantina_user_name'];
    
    switch ($action) {
        case 'cancel':
            // Annulla ordine
            $reason = $input['reason'] ?? 'Annullato dalla cantina';
            
            if ($order['status'] === 'cancelled') {
                throw new Exception('Regalo già annullato');
            }
            
            $success = MagnumGiftModel::updateOrderStatus($order_id, 'cancelled', $reason);
            
            if ($success) {
                log_info('Magnum Order Actions - Regalo annullato', [
                    'order_id' => $order_id,
                    'order_number' => $order['order_number'],
                    'reason' => $reason,
                    'user_id' => $user_id,
                    'user_name' => $user_name
                ]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Regalo annullato con successo'
                ]);
            } else {
                throw new Exception('Errore nell\'annullamento del regalo');
            }
            break;
            
        case 'add_shipping':
            // Aggiungi informazioni di spedizione (con o senza tracciamento)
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
                
                $success = MagnumGiftModel::addShippingInfo($order_id, $tracking_url);
                
                if ($success) {
                    log_info('Magnum Order Actions - Spedizione aggiunta con tracciamento', [
                        'order_id' => $order_id,
                        'order_number' => $order['order_number'],
                        'tracking_url' => $tracking_url,
                        'user_id' => $user_id,
                        'user_name' => $user_name
                    ]);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Informazioni di spedizione aggiunte con successo',
                        'order' => MagnumGiftModel::getOrderById($order_id)
                    ]);
                } else {
                    throw new Exception('Errore nell\'aggiunta delle informazioni di spedizione');
                }
            } elseif ($shipping_type === 'without_tracking') {
                // Senza tracciamento
                $success = MagnumGiftModel::addShippingInfo($order_id, null);
                
                if ($success) {
                    log_info('Magnum Order Actions - Spedizione aggiunta senza tracciamento', [
                        'order_id' => $order_id,
                        'order_number' => $order['order_number'],
                        'user_id' => $user_id,
                        'user_name' => $user_name
                    ]);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Spedizione registrata con successo',
                        'order' => MagnumGiftModel::getOrderById($order_id)
                    ]);
                } else {
                    throw new Exception('Errore nella registrazione della spedizione');
                }
            } else {
                throw new Exception('Tipo di spedizione non valido');
            }
            break;
            
        case 'mark_delivered':
            // Segna come consegnato
            if ($order['status'] === 'delivered') {
                throw new Exception('Regalo già consegnato');
            }
            
            $success = MagnumGiftModel::updateOrderStatus($order_id, 'delivered', 'Regalo consegnato');
            
            if ($success) {
                log_info('Magnum Order Actions - Regalo consegnato', [
                    'order_id' => $order_id,
                    'order_number' => $order['order_number'],
                    'user_id' => $user_id,
                    'user_name' => $user_name
                ]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Regalo segnato come consegnato'
                ]);
            } else {
                throw new Exception('Errore nell\'aggiornamento dello stato');
            }
            break;
            
        case 'update_status':
            // Aggiorna stato generico
            $status = $input['status'] ?? '';
            $notes = $input['notes'] ?? '';
            
            if (empty($status)) {
                throw new Exception('Stato mancante');
            }
            
            $valid_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
            if (!in_array($status, $valid_statuses)) {
                throw new Exception('Stato non valido');
            }
            
            $success = MagnumGiftModel::updateOrderStatus($order_id, $status, $notes);
            
            if ($success) {
                log_info('Magnum Order Actions - Stato aggiornato', [
                    'order_id' => $order_id,
                    'order_number' => $order['order_number'],
                    'new_status' => $status,
                    'user_id' => $user_id,
                    'user_name' => $user_name
                ]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Stato aggiornato con successo'
                ]);
            } else {
                throw new Exception('Errore nell\'aggiornamento dello stato');
            }
            break;
            
        default:
            throw new Exception('Azione non riconosciuta');
    }
    
} catch (Exception $e) {
    log_error('Magnum Order Actions - Errore', [
        'error' => $e->getMessage(),
        'action' => $input['action'] ?? '',
        'order_id' => $input['order_id'] ?? 0
    ]);
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>

