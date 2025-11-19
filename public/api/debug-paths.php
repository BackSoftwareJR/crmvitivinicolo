<?php
/**
 * Debug Path API - Verifica i path usati dall'API
 */

header('Content-Type: text/plain');

echo "=== DEBUG PATH API ===\n\n";

echo "File corrente: " . __FILE__ . "\n";
echo "__DIR__: " . __DIR__ . "\n";
echo "dirname(__DIR__): " . dirname(__DIR__) . "\n";
echo "dirname(dirname(__DIR__)): " . dirname(dirname(__DIR__)) . "\n\n";

// Test path che usa l'API
$basepath = dirname(dirname(__DIR__));
echo "BASEPATH: $basepath\n\n";

$config_path = $basepath . '/public_html/src/config-hostinger.php';
$db_path = $basepath . '/public_html/src/db.php';

echo "Path config: $config_path\n";
echo "Config exists: " . (file_exists($config_path) ? 'SI' : 'NO') . "\n\n";

echo "Path db: $db_path\n";
echo "DB exists: " . (file_exists($db_path) ? 'SI' : 'NO') . "\n\n";

// Alternative paths
$alt_config = $basepath . '/src/config-hostinger.php';
$alt_db = $basepath . '/src/db.php';

echo "Alt config: $alt_config\n";
echo "Alt config exists: " . (file_exists($alt_config) ? 'SI' : 'NO') . "\n\n";

echo "Alt db: $alt_db\n";
echo "Alt db exists: " . (file_exists($alt_db) ? 'SI' : 'NO') . "\n\n";

// Test current directory files
$current_config = __DIR__ . '/../src/config-hostinger.php';
$current_db = __DIR__ . '/../src/db.php';

echo "Current config: $current_config\n";
echo "Current config exists: " . (file_exists($current_config) ? 'SI' : 'NO') . "\n\n";

echo "Current db: $current_db\n";
echo "Current db exists: " . (file_exists($current_db) ? 'SI' : 'NO') . "\n\n";

echo "=== FINE DEBUG ===\n";
?>