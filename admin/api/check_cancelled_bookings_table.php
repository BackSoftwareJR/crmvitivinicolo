<?php
// Script per verificare e creare la tabella cancelled_bookings

// Pulisci output buffer
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/../config.php';
    
    // Connessione al database
    $db_config = getDbConfig();
    $dsn = "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset={$db_config['charset']}";
    
    $pdo = new PDO($dsn, $db_config['user'], $db_config['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    
    // Verifica se la tabella esiste
    $checkTable = $pdo->query("SHOW TABLES LIKE 'cancelled_bookings'");
    $tableExists = $checkTable->rowCount() > 0;
    
    if (!$tableExists) {
        // Crea la tabella
        $createTableSQL = "
        CREATE TABLE `cancelled_bookings` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `original_booking_id` int(11) NOT NULL COMMENT 'ID originale dalla tabella experience_bookings',
          `event_id` int(11) NOT NULL,
          `booking_number` varchar(50) NOT NULL,
          `guest_name` varchar(100) NOT NULL,
          `guest_surname` varchar(100) NOT NULL,
          `guest_email` varchar(255) NOT NULL,
          `guest_phone` varchar(20) DEFAULT NULL,
          `shipping_address` text DEFAULT NULL,
          `booking_date` date NOT NULL,
          `booking_time` time NOT NULL,
          `guests_count` int(11) NOT NULL DEFAULT 1,
          `adults` int(11) NOT NULL DEFAULT 1,
          `teens_9_17` int(11) NOT NULL DEFAULT 0,
          `children_5_8` int(11) NOT NULL DEFAULT 0,
          `babies_0_4` int(11) NOT NULL DEFAULT 0,
          `adult_price_used` decimal(10,2) NOT NULL DEFAULT 0.00,
          `teen_price_used` decimal(10,2) NOT NULL DEFAULT 0.00,
          `child_price_used` decimal(10,2) NOT NULL DEFAULT 0.00,
          `baby_price_used` decimal(10,2) NOT NULL DEFAULT 0.00,
          `language` varchar(10) NOT NULL DEFAULT 'it',
          `selected_language` varchar(10) DEFAULT NULL,
          `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
          `status` enum('confirmed','pending','cancelled') NOT NULL DEFAULT 'cancelled',
          `notes` text DEFAULT NULL,
          `admin_note` text DEFAULT NULL,
          `extra_data` json DEFAULT NULL,
          `coupon_code` varchar(50) DEFAULT NULL,
          `payment_status` enum('pending','completed','failed','refunded','cancelled') NOT NULL DEFAULT 'cancelled',
          `payment_method` varchar(50) DEFAULT NULL,
          `payment_date` datetime DEFAULT NULL,
          `stripe_session_id` varchar(255) DEFAULT NULL,
          `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
          `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
          `cancelled_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Data e ora di annullamento',
          `cancelled_by` varchar(100) DEFAULT NULL COMMENT 'Chi ha annullato (admin username o sistema)',
          `cancellation_reason` text DEFAULT NULL COMMENT 'Motivo dell\'annullamento',
          `refund_status` enum('not_required','pending','completed','failed') DEFAULT 'not_required',
          `refund_amount` decimal(10,2) DEFAULT 0.00,
          `refund_notes` text DEFAULT NULL,
          PRIMARY KEY (`id`),
          KEY `idx_original_booking_id` (`original_booking_id`),
          KEY `idx_event_id` (`event_id`),
          KEY `idx_booking_number` (`booking_number`),
          KEY `idx_guest_email` (`guest_email`),
          KEY `idx_booking_date_time` (`booking_date`,`booking_time`),
          KEY `idx_cancelled_at` (`cancelled_at`),
          KEY `idx_payment_status` (`payment_status`),
          KEY `idx_refund_status` (`refund_status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cestino delle prenotazioni annullate'
        ";
        
        $pdo->exec($createTableSQL);
        
        echo json_encode([
            'success' => true,
            'message' => 'Tabella cancelled_bookings creata con successo',
            'action' => 'created'
        ]);
    } else {
        // Verifica struttura tabella e migra se necessario
        $columns = $pdo->query("DESCRIBE cancelled_bookings")->fetchAll(PDO::FETCH_COLUMN);
        $column_names = array_column($pdo->query("DESCRIBE cancelled_bookings")->fetchAll(PDO::FETCH_ASSOC), 'Field');
        
        $needs_migration = false;
        $migration_queries = [];
        
        // Verifica se mancano le colonne nuove
        if (!in_array('teens_9_17', $column_names)) {
            $migration_queries[] = "ALTER TABLE cancelled_bookings ADD COLUMN teens_9_17 INT(11) DEFAULT 0 AFTER adults";
            $needs_migration = true;
        }
        if (!in_array('children_5_8', $column_names)) {
            $migration_queries[] = "ALTER TABLE cancelled_bookings ADD COLUMN children_5_8 INT(11) DEFAULT 0 AFTER teens_9_17";
            $needs_migration = true;
        }
        if (!in_array('babies_0_4', $column_names)) {
            $migration_queries[] = "ALTER TABLE cancelled_bookings ADD COLUMN babies_0_4 INT(11) DEFAULT 0 AFTER children_5_8";
            $needs_migration = true;
        }
        if (!in_array('baby_price_used', $column_names)) {
            $migration_queries[] = "ALTER TABLE cancelled_bookings ADD COLUMN baby_price_used DECIMAL(10,2) DEFAULT 0.00 AFTER child_price_used";
            $needs_migration = true;
        }
        
        // Migra dati dalle colonne vecchie alle nuove se esistono
        if (in_array('teens_11_16', $column_names) && in_array('teens_9_17', $column_names)) {
            $migration_queries[] = "UPDATE cancelled_bookings SET teens_9_17 = teens_11_16 WHERE teens_9_17 = 0 AND teens_11_16 > 0";
        }
        if (in_array('children_0_11', $column_names) && in_array('children_5_8', $column_names)) {
            $migration_queries[] = "UPDATE cancelled_bookings SET children_5_8 = children_0_11 WHERE children_5_8 = 0 AND children_0_11 > 0";
        }
        
        // Rimuovi colonne vecchie se esistono
        if (in_array('teens_11_16', $column_names)) {
            $migration_queries[] = "ALTER TABLE cancelled_bookings DROP COLUMN teens_11_16";
            $needs_migration = true;
        }
        if (in_array('children_0_11', $column_names)) {
            $migration_queries[] = "ALTER TABLE cancelled_bookings DROP COLUMN children_0_11";
            $needs_migration = true;
        }
        
        if ($needs_migration && !empty($migration_queries)) {
            foreach ($migration_queries as $migration_query) {
                try {
                    $pdo->exec($migration_query);
                } catch (PDOException $e) {
                    // Ignora errori se la colonna non esiste o è già stata rimossa
                    if (strpos($e->getMessage(), 'Unknown column') === false && strpos($e->getMessage(), 'Duplicate column') === false) {
                        throw $e;
                    }
                }
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Tabella cancelled_bookings migrata con successo',
                'action' => 'migrated',
                'migrations_applied' => count($migration_queries)
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'message' => 'Tabella cancelled_bookings esiste già e è aggiornata',
                'action' => 'exists',
                'columns_count' => count($columns),
                'columns' => $column_names
            ]);
        }
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Errore database: ' . $e->getMessage(),
        'code' => 'DB_ERROR'
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Errore generico: ' . $e->getMessage(),
        'code' => 'GENERAL_ERROR'
    ]);
}
?>
