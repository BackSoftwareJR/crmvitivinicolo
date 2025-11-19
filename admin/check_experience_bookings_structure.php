<?php
/**
 * Verifica struttura tabella experience_bookings
 */

require_once '../src/config-hostinger.php';
require_once '../src/db.php';

echo "<h2>Struttura Tabella Experience Bookings</h2>";

try {
    // Verifica se la tabella esiste
    $table_exists = db_table_exists('experience_bookings');
    echo "<p><strong>Tabella experience_bookings esiste:</strong> " . ($table_exists ? 'SÌ' : 'NO') . "</p>";
    
    if ($table_exists) {
        // Mostra struttura tabella
        $sql = "DESCRIBE experience_bookings";
        $columns = db_fetch_all($sql);
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($column['Field'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($column['Type'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($column['Null'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($column['Key'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($column['Default'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($column['Extra'] ?? '') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Conta record
        $count_sql = "SELECT COUNT(*) as count FROM experience_bookings";
        $count_result = db_fetch_assoc($count_sql);
        echo "<p><strong>Numero di prenotazioni:</strong> " . ($count_result['count'] ?? 0) . "</p>";
        
        // Mostra alcuni record di esempio
        $sample_sql = "SELECT * FROM experience_bookings LIMIT 3";
        $sample_records = db_fetch_all($sample_sql);
        
        if ($sample_records) {
            echo "<h3>Record di esempio:</h3>";
            echo "<pre>" . print_r($sample_records, true) . "</pre>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Errore:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<p><a href='../admin/index.php'>← Torna alla Dashboard</a></p>";
?> 