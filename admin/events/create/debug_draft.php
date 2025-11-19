<?php
/**
 * Debug Draft - Verifica dati salvati nel draft
 */

// Definisci BASEPATH se non è definito
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(dirname(dirname(__DIR__))));
}

// Carica le dipendenze
require_once BASEPATH . '/admin/config.php';
require_once BASEPATH . '/src/db.php';

// Avvia sessione
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h1>Debug Draft - Verifica Dati Salvati</h1>";

// Test 1: Verifica connessione database
echo "<h2>1. Test Connessione Database</h2>";
try {
    $db_config = getDbConfig();
    $dsn = "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset={$db_config['charset']}";
    
    $pdo = new PDO($dsn, $db_config['user'], $db_config['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    
    echo "✅ Connessione database OK<br>";
    
} catch (PDOException $e) {
    echo "❌ Errore connessione database: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Verifica session ID
echo "<h2>2. Verifica Session ID</h2>";
$session_id = session_id();
echo "Session ID: {$session_id}<br>";

// Test 3: Cerca draft per questa sessione
echo "<h2>3. Draft per questa sessione</h2>";
try {
    $stmt = $pdo->prepare("
        SELECT * FROM event_wizard_drafts 
        WHERE session_id = ? 
        ORDER BY updated_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$session_id]);
    $draft = $stmt->fetch();
    
    if ($draft) {
        echo "✅ Draft trovato!<br>";
        echo "Step: {$draft['step']}<br>";
        echo "Updated at: {$draft['updated_at']}<br>";
        
        // Decodifica JSON
        $languages = json_decode($draft['languages'], true);
        $texts = json_decode($draft['texts'], true);
        $parameters = json_decode($draft['parameters'], true);
        $image_data = json_decode($draft['image_data'], true);
        
        echo "<h3>Lingue:</h3>";
        echo "<pre>" . print_r($languages, true) . "</pre>";
        
        echo "<h3>Testi:</h3>";
        echo "<pre>" . print_r($texts, true) . "</pre>";
        
        echo "<h3>Parametri:</h3>";
        echo "<pre>" . print_r($parameters, true) . "</pre>";
        
        echo "<h3>Dati Immagini:</h3>";
        echo "<pre>" . print_r($image_data, true) . "</pre>";
        
    } else {
        echo "❌ Nessun draft trovato per questa sessione<br>";
        
        // Mostra tutti i draft disponibili
        echo "<h3>Tutti i draft disponibili:</h3>";
        $stmt = $pdo->query("SELECT session_id, step, updated_at FROM event_wizard_drafts ORDER BY updated_at DESC LIMIT 10");
        $drafts = $stmt->fetchAll();
        
        if ($drafts) {
            echo "<table border='1'>";
            echo "<tr><th>Session ID</th><th>Step</th><th>Updated At</th></tr>";
            foreach ($drafts as $d) {
                echo "<tr>";
                echo "<td>{$d['session_id']}</td>";
                echo "<td>{$d['step']}</td>";
                echo "<td>{$d['updated_at']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "Nessun draft nel database<br>";
        }
    }
    
} catch (PDOException $e) {
    echo "❌ Errore ricerca draft: " . $e->getMessage() . "<br>";
}

// Test 4: Verifica se ci sono errori JSON
echo "<h2>4. Verifica Errori JSON</h2>";
if (isset($draft)) {
    $jsonErrors = [];
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        $jsonErrors[] = "Languages: " . json_last_error_msg();
    }
    
    $texts = json_decode($draft['texts'], true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $jsonErrors[] = "Texts: " . json_last_error_msg();
    }
    
    $parameters = json_decode($draft['parameters'], true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $jsonErrors[] = "Parameters: " . json_last_error_msg();
    }
    
    $image_data = json_decode($draft['image_data'], true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $jsonErrors[] = "Image data: " . json_last_error_msg();
    }
    
    if (empty($jsonErrors)) {
        echo "✅ Nessun errore JSON trovato<br>";
    } else {
        echo "❌ Errori JSON trovati:<br>";
        foreach ($jsonErrors as $error) {
            echo "- {$error}<br>";
        }
    }
}

// Test 5: Simula il processo di preparazione dati
echo "<h2>5. Simula Preparazione Dati Evento</h2>";
if (isset($draft) && isset($texts)) {
    $languages = json_decode($draft['languages'], true);
    $parameters = json_decode($draft['parameters'], true);
    
    $eventData = [
        // Titoli multilingua
        'title' => $texts['title_it'] ?? 'NON TROVATO',
        'title_en' => in_array('en', $languages) ? ($texts['title_en'] ?? '') : null,
        'title_fr' => in_array('fr', $languages) ? ($texts['title_fr'] ?? '') : null,
        'title_de' => in_array('de', $languages) ? ($texts['title_de'] ?? '') : null,
        
        // Sottotitoli multilingua
        'subtitle' => $texts['subtitle_it'] ?? 'NON TROVATO',
        'subtitle_en' => in_array('en', $languages) ? ($texts['subtitle_en'] ?? '') : null,
        'subtitle_fr' => in_array('fr', $languages) ? ($texts['subtitle_fr'] ?? '') : null,
        'subtitle_de' => in_array('de', $languages) ? ($texts['subtitle_de'] ?? '') : null,
        
        // Slogan multilingua
        'slogan' => $texts['slogan_it'] ?? 'NON TROVATO',
        'slogan_en' => in_array('en', $languages) ? ($texts['slogan_en'] ?? '') : null,
        'slogan_fr' => in_array('fr', $languages) ? ($texts['slogan_fr'] ?? '') : null,
        'slogan_de' => in_array('de', $languages) ? ($texts['slogan_de'] ?? '') : null,
        
        // Descrizioni multilingua
        'description' => $texts['description_it'] ?? 'NON TROVATO',
        'description_en' => in_array('en', $languages) ? ($texts['description_en'] ?? '') : null,
        'description_fr' => in_array('fr', $languages) ? ($texts['description_fr'] ?? '') : null,
        'description_de' => in_array('de', $languages) ? ($texts['description_de'] ?? '') : null,
        
        // Cosa ti aspetta multilingua
        'what_to_expect' => $texts['what_to_expect_it'] ?? 'NON TROVATO',
        'what_to_expect_en' => in_array('en', $languages) ? ($texts['what_to_expect_en'] ?? '') : null,
        'what_to_expect_fr' => in_array('fr', $languages) ? ($texts['what_to_expect_fr'] ?? '') : null,
        'what_to_expect_de' => in_array('de', $languages) ? ($texts['what_to_expect_de'] ?? '') : null,
        
        // Cosa è incluso multilingua
        'whats_included' => $texts['whats_included_it'] ?? 'NON TROVATO',
        'whats_included_en' => in_array('en', $languages) ? ($texts['whats_included_en'] ?? '') : null,
        'whats_included_fr' => in_array('fr', $languages) ? ($texts['whats_included_fr'] ?? '') : null,
        'whats_included_de' => in_array('de', $languages) ? ($texts['whats_included_de'] ?? '') : null,
    ];
    
    echo "<h3>Dati Evento Preparati:</h3>";
    echo "<pre>" . print_r($eventData, true) . "</pre>";
    
    // Verifica quali campi sono vuoti
    $emptyFields = [];
    foreach ($eventData as $field => $value) {
        if ($value === 'NON TROVATO' || $value === '') {
            $emptyFields[] = $field;
        }
    }
    
    if (empty($emptyFields)) {
        echo "✅ Tutti i campi hanno dati<br>";
    } else {
        echo "❌ Campi vuoti o mancanti:<br>";
        foreach ($emptyFields as $field) {
            echo "- {$field}<br>";
        }
    }
}

echo "<h2>6. Test Completato</h2>";
echo "Questo debug mostra esattamente cosa è stato salvato nel draft e cosa viene preparato per la creazione dell'evento.<br>";
?> 