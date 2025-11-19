<?php
/**
 * API per validazione coupon
 * Verifica la validità di un codice coupon e calcola lo sconto
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Gestione OPTIONS per CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Solo metodo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
    exit();
}

// Configurazione percorsi corretti
define('BASEPATH', dirname(dirname(__DIR__)));

require_once BASEPATH . '/src/config-hostinger.php';  
require_once BASEPATH . '/src/db.php';

try {
    // Log per debug
    error_log("VALIDATE-COUPON: Richiesta ricevuta");
    error_log("VALIDATE-COUPON: DB_HOST=" . DB_HOST . ", DB_NAME=" . DB_NAME . ", DB_USER=" . DB_USER);
    
    // Leggi dati POST
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    error_log("VALIDATE-COUPON: Input ricevuto: " . $input);
    error_log("VALIDATE-COUPON: Data parsed: " . json_encode($data));
    
    if (!$data) {
        throw new Exception('Dati non validi');
    }
    
    $coupon_code = strtoupper(trim($data['coupon_code'] ?? ''));
    $experience_id = (int)($data['experience_id'] ?? 0);
    $total_amount = (float)($data['total_amount'] ?? 0);
    
    // Validazione input
    if (empty($coupon_code)) {
        throw new Exception('Codice coupon richiesto');
    }
    
    if ($experience_id <= 0) {
        throw new Exception('ID esperienza non valido');
    }
    
    if ($total_amount <= 0) {
        throw new Exception('Importo totale non valido');
    }
    
    // Connessione diretta PDO per evitare problemi con db_prepared_query
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        
        error_log("VALIDATE-COUPON: Connessione PDO stabilita");
        
    } catch (PDOException $e) {
        error_log("VALIDATE-COUPON: Errore connessione PDO: " . $e->getMessage());
        throw new Exception('Errore connessione database: ' . $e->getMessage());
    }
    
    // Cerca coupon nel database
    $coupon_sql = "SELECT * FROM coupons 
                   WHERE code = ? 
                   AND is_active = 1 
                   AND (valid_from IS NULL OR valid_from <= NOW()) 
                   AND (valid_until IS NULL OR valid_until >= NOW())
                   LIMIT 1";
    
    error_log("VALIDATE-COUPON: Cerco coupon: $coupon_code");
    
    try {
        $stmt = $pdo->prepare($coupon_sql);
        $stmt->execute([$coupon_code]);
        $coupon = $stmt->fetch();
        
        error_log("VALIDATE-COUPON: Query eseguita, risultato: " . ($coupon ? "TROVATO" : "NON_TROVATO"));
        
    } catch (PDOException $e) {
        error_log("VALIDATE-COUPON: Errore query: " . $e->getMessage());
        throw new Exception('Errore database durante la ricerca del coupon: ' . $e->getMessage());
    }
    
    if (!$coupon) {
        error_log("VALIDATE-COUPON: Coupon $coupon_code non trovato");
        throw new Exception('Codice coupon non valido o scaduto');
    }
    error_log("VALIDATE-COUPON: Coupon trovato: " . json_encode($coupon));
    
    // Verifica limiti di utilizzo
    if ($coupon['max_uses'] !== null && $coupon['used_count'] >= $coupon['max_uses']) {
        throw new Exception('Codice coupon esaurito');
    }
    
    // Verifica importo minimo
    if ($coupon['min_amount'] > 0 && $total_amount < $coupon['min_amount']) {
        throw new Exception("Importo minimo richiesto: €" . number_format($coupon['min_amount'], 2, ',', '.'));
    }
    
    // Calcola sconto
    $discount_amount = 0;
    $discount_text = '';
    
    if ($coupon['discount_type'] === 'percentage') {
        $discount_amount = $total_amount * ($coupon['discount_value'] / 100);
        $discount_text = $coupon['discount_value'] . '%';
    } else {
        $discount_amount = min($coupon['discount_value'], $total_amount);
        $discount_text = '€' . number_format($coupon['discount_value'], 2, ',', '.');
    }
    
    $final_amount = max(0, $total_amount - $discount_amount);
    
    // Risposta successo
    echo json_encode([
        'success' => true,
        'coupon' => [
            'id' => $coupon['id'],
            'code' => $coupon['code'],
            'description' => $coupon['description'],
            'discount_type' => $coupon['discount_type'],
            'discount_value' => $coupon['discount_value'],
            'discount_amount' => round($discount_amount, 2),
            'discount_text' => $discount_text,
            'original_amount' => $total_amount,
            'final_amount' => round($final_amount, 2)
        ],
        'message' => 'Coupon valido'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} catch (Error $e) {
    error_log("Errore validate-coupon.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore interno del server'
    ]);
}
?>