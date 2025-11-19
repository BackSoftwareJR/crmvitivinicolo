<?php
/**
 * Debug semplice per testare la connessione e le funzioni base
 */

// Test 1: Verifica se PHP funziona
echo "<h1>🔍 Debug Semplice - Josetta Saffirio</h1>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>Data/Ora:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Test 2: Verifica se i file di configurazione esistono
echo "<h2>2. Verifica File di Configurazione</h2>";
$config_file = __DIR__ . '/src/config.php';
$db_file = __DIR__ . '/src/db.php';
$experiences_file = __DIR__ . '/src/experiences.php';

echo "<p><strong>config.php:</strong> " . (file_exists($config_file) ? '✅ Esiste' : '❌ Non trovato') . "</p>";
echo "<p><strong>db.php:</strong> " . (file_exists($db_file) ? '✅ Esiste' : '❌ Non trovato') . "</p>";
echo "<p><strong>experiences.php:</strong> " . (file_exists($experiences_file) ? '✅ Esiste' : '❌ Non trovato') . "</p>";

// Test 3: Prova a caricare i file
echo "<h2>3. Caricamento File</h2>";
try {
    require_once $config_file;
    echo "<p>✅ config.php caricato</p>";
    
    require_once $db_file;
    echo "<p>✅ db.php caricato</p>";
    
    require_once $experiences_file;
    echo "<p>✅ experiences.php caricato</p>";
    
} catch (Exception $e) {
    echo "<p>❌ Errore nel caricamento: " . $e->getMessage() . "</p>";
}

// Test 4: Verifica connessione database
echo "<h2>4. Test Connessione Database</h2>";
try {
    if (function_exists('db_fetch_all')) {
        $result = db_fetch_all("SELECT COUNT(*) as count FROM events");
        echo "<p>✅ Connessione database OK</p>";
        echo "<p><strong>Eventi nel database:</strong> " . ($result[0]['count'] ?? 'N/A') . "</p>";
    } else {
        echo "<p>❌ Funzione db_fetch_all non disponibile</p>";
    }
} catch (Exception $e) {
    echo "<p>❌ Errore database: " . $e->getMessage() . "</p>";
}

// Test 5: Test funzioni experiences
echo "<h2>5. Test Funzioni Experiences</h2>";
try {
    if (function_exists('get_available_experiences')) {
        $experiences = get_available_experiences();
        echo "<p>✅ get_available_experiences() funziona</p>";
        echo "<p><strong>Esperienze attive:</strong> " . count($experiences) . "</p>";
        
        if (!empty($experiences)) {
            echo "<p><strong>Prima esperienza:</strong> " . $experiences[0]['title'] . "</p>";
        }
    } else {
        echo "<p>❌ Funzione get_available_experiences() non disponibile</p>";
    }
    
    if (function_exists('get_available_experiences_with_schedules')) {
        $scheduled_experiences = get_available_experiences_with_schedules();
        echo "<p>✅ get_available_experiences_with_schedules() funziona</p>";
        echo "<p><strong>Esperienze con slot programmati:</strong> " . count($scheduled_experiences) . "</p>";
    } else {
        echo "<p>❌ Funzione get_available_experiences_with_schedules() non disponibile</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Errore funzioni experiences: " . $e->getMessage() . "</p>";
}

// Test 6: Verifica errori PHP
echo "<h2>6. Errori PHP</h2>";
$errors = error_get_last();
if ($errors) {
    echo "<p>❌ <strong>Ultimo errore PHP:</strong></p>";
    echo "<pre>" . print_r($errors, true) . "</pre>";
} else {
    echo "<p>✅ Nessun errore PHP rilevato</p>";
}

echo "<hr>";
echo "<p><strong>Debug completato.</strong> Se vedi questo messaggio, PHP funziona correttamente.</p>";
?> 