<?php
/**
 * Wine Groups API
 * 
 * API per la gestione dei gruppi utenti
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__, 2));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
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
        case 'groups':
            getGroups();
            break;
        case 'group':
            getGroup();
            break;
        case 'group_users':
            getGroupUsers();
            break;
        case 'group_wines':
            getGroupWines();
            break;
        case 'stats':
            getGroupsStats();
            break;
        case 'unassigned_users':
            getUnassignedUsers();
            break;
        case 'available_wines':
            getAvailableWinesForGroup();
            break;
        case 'user_group':
            getUserGroup();
            break;
        default:
            throw new Exception('Azione non valida');
    }
}

function handlePostRequest($action) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'group':
            createGroup($input);
            break;
        case 'assign_user':
            assignUserToGroup($input);
            break;
        case 'assign_wine':
            assignWineToGroup($input);
            break;
        case 'assign_all_unassigned':
            assignAllUnassignedUsers();
            break;
        default:
            throw new Exception('Azione non valida');
    }
}

function handlePutRequest($action) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'group':
            updateGroup($input);
            break;
        default:
            throw new Exception('Azione non valida');
    }
}

function handleDeleteRequest($action) {
    switch ($action) {
        case 'group':
            deleteGroup();
            break;
        case 'remove_user':
            removeUserFromGroup();
            break;
        case 'remove_wine':
            removeWineFromGroup();
            break;
        default:
            throw new Exception('Azione non valida');
    }
}

function getGroups() {
    $filters = [
        'is_active' => $_GET['is_active'] ?? 1,
        'is_default' => $_GET['is_default'] ?? null
    ];
    
    // Rimuovi filtri vuoti
    $filters = array_filter($filters, function($value) {
        return $value !== null && $value !== '';
    });
    
    $groups = WineGroupModel::getAllGroups($filters);
    
    echo json_encode([
        'success' => true,
        'data' => $groups,
        'count' => count($groups)
    ]);
}

function getGroup() {
    $group_id = $_GET['id'] ?? null;
    
    if (!$group_id) {
        throw new Exception('ID gruppo richiesto');
    }
    
    $group = WineGroupModel::getGroupById($group_id);
    
    if (!$group) {
        throw new Exception('Gruppo non trovato');
    }
    
    echo json_encode([
        'success' => true,
        'data' => $group
    ]);
}

function getGroupUsers() {
    $group_id = $_GET['group_id'] ?? null;
    
    if (!$group_id) {
        throw new Exception('ID gruppo richiesto');
    }
    
    $users = WineGroupModel::getGroupUsers($group_id);
    
    echo json_encode([
        'success' => true,
        'data' => $users,
        'count' => count($users)
    ]);
}

function getGroupWines() {
    $group_id = $_GET['group_id'] ?? null;
    
    if (!$group_id) {
        throw new Exception('ID gruppo richiesto');
    }
    
    $wines = WineGroupModel::getGroupWines($group_id);
    
    echo json_encode([
        'success' => true,
        'data' => $wines,
        'count' => count($wines)
    ]);
}

function getGroupsStats() {
    $stats = WineGroupModel::getGroupsStats();
    
    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);
}

function getUnassignedUsers() {
    $users = WineGroupModel::getUnassignedUsers();
    
    echo json_encode([
        'success' => true,
        'data' => $users,
        'count' => count($users)
    ]);
}

function getAvailableWinesForGroup() {
    $group_id = $_GET['group_id'] ?? null;
    
    if (!$group_id) {
        throw new Exception('ID gruppo richiesto');
    }
    
    $wines = WineGroupModel::getAvailableWinesForGroup($group_id);
    
    echo json_encode([
        'success' => true,
        'data' => $wines,
        'count' => count($wines)
    ]);
}

function getUserGroup() {
    $user_id = $_GET['user_id'] ?? null;
    
    if (!$user_id) {
        throw new Exception('ID utente richiesto');
    }
    
    $group = WineGroupModel::getUserGroup($user_id);
    
    echo json_encode([
        'success' => true,
        'data' => $group
    ]);
}

function createGroup($data) {
    $name = $data['name'] ?? null;
    
    if (!$name) {
        throw new Exception('Nome gruppo richiesto');
    }
    
    $group_data = [
        'name' => $name,
        'description' => $data['description'] ?? null
    ];
    
    $group_id = WineGroupModel::createGroup($group_data);
    
    if (!$group_id) {
        throw new Exception('Errore nella creazione del gruppo');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Gruppo creato con successo',
        'data' => ['id' => $group_id]
    ]);
}

function updateGroup($data) {
    $group_id = $data['id'] ?? null;
    
    if (!$group_id) {
        throw new Exception('ID gruppo richiesto');
    }
    
    unset($data['id']); // Rimuovi ID dai dati da aggiornare
    
    $result = WineGroupModel::updateGroup($group_id, $data);
    
    if (!$result) {
        throw new Exception('Errore nell\'aggiornamento del gruppo');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Gruppo aggiornato con successo'
    ]);
}

function deleteGroup() {
    $group_id = $_GET['id'] ?? null;
    
    if (!$group_id) {
        throw new Exception('ID gruppo richiesto');
    }
    
    $result = WineGroupModel::deleteGroup($group_id);
    
    if (!$result) {
        throw new Exception('Errore nell\'eliminazione del gruppo');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Gruppo eliminato con successo'
    ]);
}

function assignUserToGroup($data) {
    $user_id = $data['user_id'] ?? null;
    $group_id = $data['group_id'] ?? null;
    
    if (!$user_id || !$group_id) {
        throw new Exception('ID utente e gruppo richiesti');
    }
    
    $result = WineGroupModel::assignUserToGroup($user_id, $group_id);
    
    if (!$result) {
        throw new Exception('Errore nell\'assegnazione dell\'utente al gruppo');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Utente assegnato al gruppo con successo'
    ]);
}

function removeUserFromGroup() {
    $user_id = $_GET['user_id'] ?? null;
    $group_id = $_GET['group_id'] ?? null;
    
    if (!$user_id || !$group_id) {
        throw new Exception('ID utente e gruppo richiesti');
    }
    
    $result = WineGroupModel::removeUserFromGroup($user_id, $group_id);
    
    if (!$result) {
        throw new Exception('Errore nella rimozione dell\'utente dal gruppo');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Utente rimosso dal gruppo con successo'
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

function assignAllUnassignedUsers() {
    $count = WineGroupModel::assignUnassignedUsersToDefault();
    
    echo json_encode([
        'success' => true,
        'message' => "$count utenti assegnati al gruppo predefinito",
        'data' => ['assigned_count' => $count]
    ]);
}
?>
