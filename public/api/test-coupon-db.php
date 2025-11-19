<?php
/**
 * Test rapido per verificare connessione database coupon
 */

header('Content-Type: application/json');

// Configurazione percorsi corretti
define('BASEPATH', dirname(dirname(__DIR__)));

try {
    require_once BASEPATH . '/src/config-hostinger.php';  
    require_once BASEPATH . '/src/db.php';

    // Test 1: Connessione database
    $test_sql = "SELECT 1 as test";
    $result = db_query($test_sql);
    
    if (!$result) {
        throw new Exception('Connessione database fallita');
    }

    // Test 2: Verifica tabella coupons
    $table_sql = "SHOW TABLES LIKE 'coupons'";
    $table_result = db_query($table_sql);
    
    $table_exists = $table_result && $table_result->num_rows > 0;

    // Test 3: Count coupon
    $count_sql = "SELECT COUNT(*) as total FROM coupons";
    $count_result = db_query($count_sql);
    $coupon_count = 0;
    
    if ($count_result) {
        $row = $count_result->fetch_assoc();
        $coupon_count = $row['total'];
    }

    // Test 4: Lista coupon attivi
    $active_sql = "SELECT code, description, discount_type, discount_value FROM coupons WHERE is_active = 1";
    $active_result = db_query($active_sql);
    $active_coupons = [];
    
    if ($active_result) {
        while ($row = $active_result->fetch_assoc()) {
            $active_coupons[] = $row;
        }
    }

    echo json_encode([
        'success' => true,
        'tests' => [
            'database_connection' => true,
            'coupons_table_exists' => $table_exists,
            'total_coupons' => $coupon_count,
            'active_coupons' => $active_coupons
        ],
        'message' => 'Database test completato con successo'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
} catch (Error $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Fatal error: ' . $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>