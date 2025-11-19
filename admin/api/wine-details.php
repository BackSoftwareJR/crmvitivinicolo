<?php
/**
 * API per ottenere dettagli di un vino
 * 
 * Utilizzata dall'admin per popolare i form di modifica
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__, 2));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/admin/models/AdminAuth.php';

// Verifica autenticazione admin
if (!AdminAuth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Accesso non autorizzato']);
    exit;
}

// Headers per API JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Verifica metodo HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
    exit;
}

// Ottieni ID vino
$wine_id = (int)($_GET['id'] ?? 0);

if (!$wine_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID vino richiesto']);
    exit;
}

try {
    // Ottieni dettagli vino
    $sql = "SELECT * FROM wine_collection WHERE id = ?";
    $result = db_prepared_query($sql, 'i', [$wine_id]);
    
    if ($result && $result->num_rows > 0) {
        $wine = $result->fetch_assoc();
        
        echo json_encode([
            'success' => true,
            'data' => $wine
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Vino non trovato'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore del server: ' . $e->getMessage()
    ]);
}
