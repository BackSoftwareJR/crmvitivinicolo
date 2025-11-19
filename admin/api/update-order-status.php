<?php
/**
 * API per aggiornare lo stato di un ordine
 * 
 * Utilizzata dall'admin per gestire gli ordini
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__, 2));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/admin/models/AdminAuth.php';
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Verifica autenticazione admin
if (!AdminAuth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Accesso non autorizzato']);
    exit;
}

// Headers per API JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Verifica metodo HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
    exit;
}

try {
    // Legge i dati JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['order_id']) || !isset($input['status'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Parametri mancanti: order_id e status sono richiesti']);
        exit;
    }
    
    $order_id = (int)$input['order_id'];
    $status = $input['status'];
    
    // Valida lo stato
    $valid_statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    if (!in_array($status, $valid_statuses)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Stato non valido']);
        exit;
    }
    
    // Aggiorna lo stato
    $result = WineClubShopModel::updateOrderStatus($order_id, $status);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Stato ordine aggiornato con successo'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Errore nell\'aggiornamento dello stato'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore del server: ' . $e->getMessage()
    ]);
}
