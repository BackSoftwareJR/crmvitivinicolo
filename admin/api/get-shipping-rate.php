<?php
/**
 * API - Get Shipping Rate
 * Restituisce i dati di una spedizione per la modifica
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

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non autorizzato']);
    exit;
}

// Verifica metodo
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'error' => 'Metodo non consentito']);
    exit;
}

// Recupera ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'ID non valido']);
    exit;
}

try {
    $sql = "SELECT * FROM wine_club_shipping_rates WHERE id = ?";
    $stmt = db_prepared_query($sql, 'i', [$id]);
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'error' => 'Errore nella query']);
        exit;
    }
    
    $result = $stmt->get_result();
    $rate = $result->fetch_assoc();
    $stmt->close();
    
    if (!$rate) {
        echo json_encode(['success' => false, 'error' => 'Spedizione non trovata']);
        exit;
    }
    
    echo json_encode(['success' => true, 'rate' => $rate]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Errore nel recupero dei dati: ' . $e->getMessage()]);
}

