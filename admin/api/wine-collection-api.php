<?php
/**
 * Wine Collection API
 * 
 * API per la gestione della collezione vini
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__, 2));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/admin/models/WineCollectionModel.php';
require_once BASEPATH . '/admin/models/WineGroupModel.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica login area cantina
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorizzato']);
    exit;
}

// Imposta header JSON
header('Content-Type: application/json');

// Ottieni metodo e azione
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            handleGetRequest($action);
            break;
        case 'POST':
            handlePostRequest($action);
            break;
        case 'PUT':
            handlePutRequest($action);
            break;
        case 'DELETE':
            handleDeleteRequest($action);
            break;
        default:
            throw new Exception('Metodo non supportato');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function handleGetRequest($action) {
    switch ($action) {
        case 'wines':
            getWines();
            break;
        case 'wine':
            getWine();
            break;
        case 'user_wines':
            getUserWines();
            break;
        case 'stats':
            getStats();
            break;
        case 'low_stock':
            getLowStockWines();
            break;
        case 'search':
            searchWines();
            break;
        default:
            throw new Exception('Azione non valida');
    }
}

function handlePostRequest($action) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Se l'azione è nel body JSON, usala invece di quella nell'URL
    if (isset($input['action'])) {
        $action = $input['action'];
    }
    
    switch ($action) {
        case 'wine':
            createWine($input);
            break;
        case 'assign_wine_to_group':
            assignWineToGroup($input);
            break;
        case 'update_stock':
            updateStock($input);
            break;
        default:
            throw new Exception('Azione non valida');
    }
}

function handlePutRequest($action) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Se l'azione è nel body JSON, usala invece di quella nell'URL
    if (isset($input['action'])) {
        $action = $input['action'];
    }
    
    switch ($action) {
        case 'wine':
            updateWine($input);
            break;
        default:
            throw new Exception('Azione non valida');
    }
}

function handleDeleteRequest($action) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Se l'azione è nel body JSON, usala invece di quella nell'URL
    if (isset($input['action'])) {
        $action = $input['action'];
    }
    
    switch ($action) {
        case 'wine':
            deleteWine();
            break;
        case 'remove_wine_from_group':
            removeWineFromGroup();
            break;
        default:
            throw new Exception('Azione non valida');
    }
}

function getWines() {
    $filters = [
        'is_active' => $_GET['is_active'] ?? 1,
        'is_low_stock' => $_GET['is_low_stock'] ?? null,
        'vintage' => $_GET['vintage'] ?? null,
        'format' => $_GET['format'] ?? null,
        'search' => $_GET['search'] ?? null
    ];
    
    // Rimuovi filtri vuoti
    $filters = array_filter($filters, function($value) {
        return $value !== null && $value !== '';
    });
    
    $wines = WineCollectionModel::getAllWines($filters);
    
    echo json_encode([
        'success' => true,
        'data' => $wines,
        'count' => count($wines)
    ]);
}

function getWine() {
    $wine_id = $_GET['id'] ?? null;
    
    if (!$wine_id) {
        throw new Exception('ID vino richiesto');
    }
    
    $wine = WineCollectionModel::getWineById($wine_id);
    
    if (!$wine) {
        throw new Exception('Vino non trovato');
    }
    
    echo json_encode([
        'success' => true,
        'data' => $wine
    ]);
}

function getUserWines() {
    $user_id = $_GET['user_id'] ?? null;
    
    if (!$user_id) {
        throw new Exception('ID utente richiesto');
    }
    
    $wines = WineCollectionModel::getWinesForUser($user_id);
    
    echo json_encode([
        'success' => true,
        'data' => $wines,
        'count' => count($wines)
    ]);
}

function getStats() {
    $stats = WineCollectionModel::getCollectionStats();
    
    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);
}

function getLowStockWines() {
    $wines = WineCollectionModel::getLowStockWines();
    
    echo json_encode([
        'success' => true,
        'data' => $wines,
        'count' => count($wines)
    ]);
}

function searchWines() {
    $search_term = $_GET['q'] ?? '';
    
    if (empty($search_term)) {
        throw new Exception('Termine di ricerca richiesto');
    }
    
    $wines = WineCollectionModel::searchWines($search_term);
    
    echo json_encode([
        'success' => true,
        'data' => $wines,
        'count' => count($wines)
    ]);
}

function createWine($data) {
    $required_fields = ['name', 'vintage', 'description', 'characteristics', 'available_bottles', 'format', 'member_price'];
    
    foreach ($required_fields as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            throw new Exception("Campo richiesto: $field");
        }
    }
    
    $wine_id = WineCollectionModel::createWine($data);
    
    if (!$wine_id) {
        throw new Exception('Errore nella creazione del vino');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Vino creato con successo',
        'data' => ['id' => $wine_id]
    ]);
}

function updateWine($data) {
    $wine_id = $data['id'] ?? null;
    
    if (!$wine_id) {
        throw new Exception('ID vino richiesto');
    }
    
    unset($data['id']); // Rimuovi ID dai dati da aggiornare
    
    $result = WineCollectionModel::updateWine($wine_id, $data);
    
    if (!$result) {
        throw new Exception('Errore nell\'aggiornamento del vino');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Vino aggiornato con successo'
    ]);
}

function deleteWine() {
    $wine_id = $_GET['id'] ?? null;
    
    if (!$wine_id) {
        throw new Exception('ID vino richiesto');
    }
    
    $result = WineCollectionModel::deleteWine($wine_id);
    
    if (!$result) {
        throw new Exception('Errore nell\'eliminazione del vino');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Vino eliminato con successo'
    ]);
}

function assignWineToGroup($data) {
    $wine_id = $data['wine_id'] ?? null;
    $group_id = $data['group_id'] ?? null;
    
    if (!$wine_id || !$group_id) {
        throw new Exception('ID vino e gruppo richiesti');
    }
    
    $result = WineGroupModel::assignWineToGroup($wine_id, $group_id);
    
    if (!$result) {
        throw new Exception('Errore nell\'assegnazione del vino al gruppo');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Vino assegnato al gruppo con successo'
    ]);
}

function removeWineFromGroup() {
    $wine_id = $_GET['wine_id'] ?? null;
    $group_id = $_GET['group_id'] ?? null;
    
    if (!$wine_id || !$group_id) {
        throw new Exception('ID vino e gruppo richiesti');
    }
    
    $result = WineGroupModel::removeWineFromGroup($wine_id, $group_id);
    
    if (!$result) {
        throw new Exception('Errore nella rimozione del vino dal gruppo');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Vino rimosso dal gruppo con successo'
    ]);
}

function updateStock($data) {
    $wine_id = $data['wine_id'] ?? null;
    $new_quantity = $data['quantity'] ?? null;
    
    if (!$wine_id || $new_quantity === null) {
        throw new Exception('ID vino e quantità richiesti');
    }
    
    $result = WineCollectionModel::updateStock($wine_id, $new_quantity);
    
    if (!$result) {
        throw new Exception('Errore nell\'aggiornamento delle scorte');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Scorte aggiornate con successo'
    ]);
}
?>
