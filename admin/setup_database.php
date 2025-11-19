<?php
/**
 * Database Setup Script
 * Executes the wizard database setup
 */

require_once 'config.php';

try {
    // Connect to database
    $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.DB_CHARSET, 
        DB_USER, 
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    // Read SQL file
    $sql = file_get_contents(__DIR__ . '/database/wizard_setup_safe.sql');
    
    if (!$sql) {
        throw new Exception('Could not read SQL file');
    }
    
    // Split SQL statements (handle multiple statements)
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && !preg_match('/^\s*--/', $stmt);
        }
    );
    
    // Execute each statement
    foreach ($statements as $statement) {
        if (trim($statement)) {
            $pdo->exec($statement);
        }
    }
    
    echo "✅ Database setup completed successfully!\n";
    echo "Created/updated tables:\n";
    echo "- event_wizard_drafts\n";
    echo "- event_price_variations\n";
    echo "- Added missing fields to events table\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?> 