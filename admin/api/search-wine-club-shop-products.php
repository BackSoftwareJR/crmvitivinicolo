<?php
/**
 * Wine Club Shop Products Search API
 * API per la ricerca AJAX dei prodotti dello shop
 */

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
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non autorizzato']);
    exit;
}

// Headers per API
header('Content-Type: application/json');

try {
    $search_term = trim($_GET['search'] ?? '');
    
    if (empty($search_term)) {
        // Se non c'è ricerca, restituisci tutti i prodotti
        $sql = "SELECT * FROM wine_club_shop_products WHERE is_active = 1 ORDER BY sort_order ASC, name ASC";
        $wines = db_fetch_all($sql);
    } else {
        // Ricerca con LIKE su tutti i campi rilevanti
        $search_param = '%' . $search_term . '%';
        
        // Verifica se il termine di ricerca è un numero (potrebbe essere un anno)
        $is_numeric = is_numeric($search_term);
        $vintage_year = $is_numeric ? (int)$search_term : null;
        
        // Costruisce la query con tutti i campi di ricerca
        // Cerca in: nome, descrizione, descrizione breve, tipologia, vigna, tipo vino, formato, anno
        $sql = "SELECT * FROM wine_club_shop_products 
                WHERE is_active = 1 
                AND (
                    name LIKE ? 
                    OR description LIKE ? 
                    OR short_description LIKE ? 
                    OR tipologia LIKE ? 
                    OR vigna LIKE ?
                    OR wine_type LIKE ?
                    OR format LIKE ?
                    OR CAST(vintage_year AS CHAR) LIKE ?
                    " . ($is_numeric ? "OR vintage_year = ?" : "") . "
                )
                ORDER BY sort_order ASC, name ASC";
        
        // Prepara i parametri
        $params = [
            $search_param,  // name
            $search_param,  // description
            $search_param,  // short_description
            $search_param,  // tipologia
            $search_param,  // vigna
            $search_param,  // wine_type
            $search_param,  // format
            $search_param   // vintage_year come stringa
        ];
        
        $types = 'ssssssss';
        
        // Se è numerico, aggiungi anche la ricerca esatta per l'anno
        if ($is_numeric) {
            $params[] = $vintage_year;
            $types .= 'i';
        }
        
        $stmt = db_prepared_query($sql, $types, $params);
        
        $wines = [];
        if ($stmt) {
            $result = $stmt->get_result();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $wines[] = $row;
                }
            }
        } else {
            // Log errore se la query fallisce
            error_log('Errore ricerca prodotti: ' . ($GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Errore sconosciuto'));
        }
    }
    
    echo json_encode([
        'success' => true,
        'products' => $wines,
        'count' => count($wines)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Errore nella ricerca: ' . $e->getMessage()
    ]);
}

