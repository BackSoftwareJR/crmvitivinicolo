<?php
/**
 * Subscription Box Actions API
 * Gestisce le azioni sulle box degli abbonamenti
 */

ob_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    define('BASEPATH', dirname(dirname(__DIR__)));
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
    require_once BASEPATH . '/src/auth.php';
    require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';
    
    // Verifica autenticazione cantina
    if (session_status() == PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    
    if (!isset($_SESSION['cantina_user_id'])) {
        throw new Exception('Accesso non autorizzato');
    }
    
    $payload = file_get_contents('php://input');
    $data = json_decode($payload, true) ?: $_POST;
    
    $action = $data['action'] ?? '';
    $box_id = isset($data['box_id']) ? (int)$data['box_id'] : 0;
    
    if ($box_id <= 0) {
        throw new Exception('ID box non valido');
    }
    
    $box = SubscriptionBoxModel::getBoxById($box_id);
    if (!$box) {
        throw new Exception('Box non trovata');
    }
    
    switch ($action) {
        case 'add_shipping':
            $shipping_type = $data['shipping_type'] ?? '';
            $tracking_url = $data['tracking_url'] ?? null;
            
            if ($shipping_type !== 'with_tracking' && $shipping_type !== 'without_tracking') {
                throw new Exception('Tipo di spedizione non valido');
            }
            
            if ($shipping_type === 'with_tracking' && empty($tracking_url)) {
                throw new Exception('URL di tracciamento richiesto per spedizione con tracciamento');
            }
            
            if ($shipping_type === 'with_tracking') {
                // Valida URL
                if (!filter_var($tracking_url, FILTER_VALIDATE_URL)) {
                    throw new Exception('URL di tracciamento non valido');
                }
            }
            
            // Estrai carrier da URL se possibile
            $carrier = null;
            if ($tracking_url) {
                $host = parse_url($tracking_url, PHP_URL_HOST);
                if ($host) {
                    $carrier = $host;
                }
            }
            
            // Aggiungi spedizione
            SubscriptionBoxModel::addShippingInfo($box_id, $tracking_url, $carrier);
            
            if (ob_get_length()) { ob_clean(); }
            echo json_encode([
                'success' => true,
                'message' => 'Spedizione aggiunta con successo'
            ]);
            break;
            
        case 'reject':
            // Rifiuta box (per pagamenti diretti non serve rilasciare nulla)
            // Aggiorna stato box
            $reason = $data['reason'] ?? '';
            $notes = $box['notes'] ?? '';
            if (!empty($reason)) {
                $notes .= "\n\n[Rifiutata il " . date('d/m/Y H:i') . "] Motivo: " . $reason;
            }
            
            SubscriptionBoxModel::updateBoxStatus($box_id, 'cancelled', 'cancelled', $notes);
            
            if (ob_get_length()) { ob_clean(); }
            echo json_encode([
                'success' => true,
                'message' => 'Box rifiutata con successo'
            ]);
            break;
            
        default:
            throw new Exception('Azione non valida');
    }
} catch (Throwable $e) {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

