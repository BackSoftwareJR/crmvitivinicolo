<?php
/**
 * API per ottenere i dati di un prodotto
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica autenticazione
if (!isset($_SESSION['cantina_user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Non autorizzato']);
    exit;
}

// Verifica che l'ID sia presente
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'ID prodotto non specificato']);
    exit;
}

$product_id = (int)$_GET['id'];

try {
    $sql = "SELECT * FROM wine_club_shop_products WHERE id = ?";
    $stmt = db_prepared_query($sql, 'i', [$product_id]);
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'product' => $product
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Prodotto non trovato'
        ]);
    }
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Errore nel caricamento: ' . $e->getMessage()
    ]);
}

