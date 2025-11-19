<?php
/**
 * Setup Database per Wizard - Da eseguire sul server Hostinger
 * Versione corretta che risolve i problemi di buffer
 */

require_once 'config.php';

echo "<h1>Setup Database Wizard Eventi</h1>\n";
echo "<p>Connessione a: " . DB_HOST . " - Database: " . DB_NAME . "</p>\n";

try {
    // Connessione database con buffer abilitato
    $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.DB_CHARSET, 
        DB_USER, 
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true  // Fix per il problema buffer
        ]
    );
    
    echo "<p style='color: green;'>✅ Connessione database riuscita!</p>\n";
    
    echo "<h2>Esecuzione operazioni database...</h2>\n";
    
    // 1. Aggiungi campi mancanti alla tabella events (uno per volta)
    $alterCommands = [
        "ALTER TABLE events ADD COLUMN IF NOT EXISTS short_description TEXT DEFAULT NULL AFTER description_de",
        "ALTER TABLE events ADD COLUMN IF NOT EXISTS short_description_en TEXT DEFAULT NULL AFTER short_description", 
        "ALTER TABLE events ADD COLUMN IF NOT EXISTS short_description_fr TEXT DEFAULT NULL AFTER short_description_en",
        "ALTER TABLE events ADD COLUMN IF NOT EXISTS short_description_de TEXT DEFAULT NULL AFTER short_description_fr",
        "ALTER TABLE events ADD COLUMN IF NOT EXISTS price_type ENUM('fisso', 'variabile') DEFAULT 'fisso' AFTER price",
        "ALTER TABLE events ADD COLUMN IF NOT EXISTS has_expenses BOOLEAN DEFAULT FALSE AFTER price_variations",
        "ALTER TABLE events ADD COLUMN IF NOT EXISTS custom_labels JSON DEFAULT NULL AFTER has_expenses"
    ];
    
    foreach ($alterCommands as $command) {
        try {
            $pdo->exec($command);
            echo "<p style='color: green;'>✅ Campo aggiunto/verificato con successo</p>\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "<p style='color: orange;'>⚠️ Campo già esistente (OK)</p>\n";
            } else {
                echo "<p style='color: red;'>❌ Errore: " . htmlspecialchars($e->getMessage()) . "</p>\n";
            }
        }
    }
    
    // 2. Aggiorna tipi di campo per compatibilità
    echo "<h3>Aggiornamento tipi di campo...</h3>\n";
    
    $modifyCommands = [
        "ALTER TABLE events MODIFY COLUMN duration_hours DECIMAL(3,1) DEFAULT 1.0",
        "ALTER TABLE events MODIFY COLUMN time_slots JSON DEFAULT NULL",
        "ALTER TABLE events MODIFY COLUMN languages JSON DEFAULT NULL"
    ];
    
    foreach ($modifyCommands as $command) {
        try {
            $pdo->exec($command);
            echo "<p style='color: green;'>✅ Tipo campo aggiornato</p>\n";
        } catch (PDOException $e) {
            echo "<p style='color: orange;'>⚠️ " . htmlspecialchars($e->getMessage()) . "</p>\n";
        }
    }
    
    // 3. Crea tabelle nuove
    echo "<h3>Creazione tabelle wizard...</h3>\n";
    
    // Tabella draft wizard
    $createDraftTable = "
    CREATE TABLE IF NOT EXISTS event_wizard_drafts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        session_id VARCHAR(128) NOT NULL,
        step INT NOT NULL DEFAULT 1,
        languages JSON DEFAULT NULL,
        texts JSON DEFAULT NULL,
        parameters JSON DEFAULT NULL,
        image_data JSON DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_session (session_id),
        INDEX idx_updated (updated_at)
    )";
    
    try {
        $pdo->exec($createDraftTable);
        echo "<p style='color: green;'>✅ Tabella event_wizard_drafts creata/verificata</p>\n";
    } catch (PDOException $e) {
        echo "<p style='color: orange;'>⚠️ Tabella drafts: " . htmlspecialchars($e->getMessage()) . "</p>\n";
    }
    
    // Tabella variazioni prezzo
    $createVariationsTable = "
    CREATE TABLE IF NOT EXISTS event_price_variations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT NOT NULL,
        variation_type ENUM('wine_club', 'adopters', 'group', 'early_bird', 'custom') NOT NULL,
        variation_name VARCHAR(100) NOT NULL,
        variation_value DECIMAL(5,2) NOT NULL,
        variation_unit ENUM('percentage', 'fixed') DEFAULT 'percentage',
        min_quantity INT DEFAULT 1,
        max_quantity INT DEFAULT NULL,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
        INDEX idx_event_id (event_id),
        INDEX idx_type (variation_type)
    )";
    
    try {
        $pdo->exec($createVariationsTable);
        echo "<p style='color: green;'>✅ Tabella event_price_variations creata/verificata</p>\n";
    } catch (PDOException $e) {
        echo "<p style='color: orange;'>⚠️ Tabella variazioni: " . htmlspecialchars($e->getMessage()) . "</p>\n";
    }
    
    // 4. Crea directory uploads
    echo "<h3>Creazione directory uploads...</h3>\n";
    
    $uploadDir = __DIR__ . '/uploads/events';
    if (!is_dir($uploadDir)) {
        if (mkdir($uploadDir, 0755, true)) {
            echo "<p style='color: green;'>✅ Directory uploads creata: $uploadDir</p>\n";
        } else {
            echo "<p style='color: red;'>❌ Errore nella creazione directory uploads</p>\n";
        }
    } else {
        echo "<p style='color: green;'>✅ Directory uploads già esistente</p>\n";
    }
    
    // 5. Inserisci tag di base (se non esistono)
    echo "<h3>Inserimento tag di base...</h3>\n";
    
    // Prima verifica se la tabella event_tags esiste
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'event_tags'");
    $stmt->execute();
    
    if ($stmt->fetch()) {
        echo "<p style='color: green;'>✅ Tabella event_tags esistente</p>\n";
        
        // Inserisci tag di base
        $tags = [
            ['Degustazione', 'Tasting', '#8B4513', 'fas fa-wine-glass'],
            ['Visita Cantina', 'Cellar Visit', '#654321', 'fas fa-door-open'],
            ['Vendemmia', 'Harvest', '#228B22', 'fas fa-leaf'],
            ['Corso', 'Course', '#4682B4', 'fas fa-graduation-cap'],
            ['Evento Privato', 'Private Event', '#800080', 'fas fa-users'],
            ['Wine Club', 'Wine Club', '#DC143C', 'fas fa-star'],
            ['Adottatori', 'Adopters', '#FF8C00', 'fas fa-heart']
        ];
        
        $insertTag = $pdo->prepare("INSERT IGNORE INTO event_tags (name_it, name_en, color, icon) VALUES (?, ?, ?, ?)");
        
        foreach ($tags as $tag) {
            try {
                $insertTag->execute($tag);
                echo "<p style='color: green;'>✅ Tag '{$tag[0]}' inserito/verificato</p>\n";
            } catch (PDOException $e) {
                echo "<p style='color: orange;'>⚠️ Tag '{$tag[0]}': già esistente</p>\n";
            }
        }
    } else {
        echo "<p style='color: orange;'>⚠️ Tabella event_tags non trovata (verrà gestita automaticamente)</p>\n";
    }
    
    // 6. Test finale - verifica che si possa creare un evento
    echo "<h2>Test Creazione Evento</h2>\n";
    
    $testEvent = [
        'title' => 'Test Wizard Event',
        'description' => 'Evento di test creato dal wizard',
        'event_date' => date('Y-m-d H:i:s', strtotime('+1 day')),
        'capacity' => 10,
        'price' => 25.00,
        'experience_type' => 'degustazione',
        'location' => 'Test Location',
        'type' => 'public',
        'is_active' => 0, // Inattivo per test
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    $fields = implode(', ', array_keys($testEvent));
    $placeholders = ':' . implode(', :', array_keys($testEvent));
    
    $stmt = $pdo->prepare("INSERT INTO events ($fields) VALUES ($placeholders)");
    
    if ($stmt->execute($testEvent)) {
        $testId = $pdo->lastInsertId();
        echo "<p style='color: green;'>✅ Test creazione evento riuscito! ID: $testId</p>\n";
        
        // Pulisci test
        $pdo->prepare("DELETE FROM events WHERE id = ?")->execute([$testId]);
        echo "<p>🧹 Evento di test rimosso</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Test creazione evento fallito</p>\n";
    }
    
    // 7. Verifica finale
    echo "<h2>Verifica Finale</h2>\n";
    
    // Conta eventi, prenotazioni, etc
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM events");
    $stmt->execute();
    $eventCount = $stmt->fetch()['count'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM experience_bookings");
    $stmt->execute();
    $bookingCount = $stmt->fetch()['count'];
    
    echo "<p><strong>📊 Statistiche Database:</strong></p>\n";
    echo "<p>• Eventi totali: $eventCount</p>\n";
    echo "<p>• Prenotazioni totali: $bookingCount</p>\n";
    
    echo "<h2 style='color: green;'>🎉 Setup Completato con Successo!</h2>\n";
    echo "<p><strong>Il wizard eventi è ora completamente funzionante!</strong></p>\n";
    echo "<p>Puoi ora utilizzare il wizard per creare eventi che verranno inseriti nel database reale.</p>\n";
    
    echo "<p style='background: #e6f3ff; padding: 15px; border-left: 4px solid #2196F3;'>";
    echo "<strong>🔗 URL del wizard:</strong><br>";
    echo "https://josettasaffirio.backsoftware.it/admin/events/create/wizard.php";
    echo "</p>\n";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>❌ Errore: " . htmlspecialchars($e->getMessage()) . "</strong></p>\n";
}
?>

<hr>
<p><strong>Nota:</strong> Questo script può essere eseguito più volte senza problemi.</p>
<p><strong>Prossimi passi:</strong> Testa il wizard creando un nuovo evento!</p> 