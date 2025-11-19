<?php
/**
 * Test Step 2 Save - Simula il salvataggio dei dati del Step 2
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

echo "<h1>Test Step 2 Save - Simula Salvataggio Dati</h1>";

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

// Test 2: Simula dati del Step 2
echo "<h2>2. Simula Dati Step 2</h2>";
$session_id = session_id();
$step = 2;

// Dati di test (simili a quelli che dovrebbe inviare il form)
$testData = [
    'title_it' => 'Test Evento Step 2',
    'subtitle_it' => 'Sottotitolo Test',
    'slogan_it' => 'Slogan Test',
    'description_it' => 'Descrizione test dell\'evento',
    'what_to_expect_it' => "Elemento 1\nElemento 2\nElemento 3",
    'whats_included_it' => "Incluso 1\nIncluso 2\nIncluso 3"
];

echo "Session ID: {$session_id}<br>";
echo "Step: {$step}<br>";
echo "Dati di test:<br>";
echo "<pre>" . print_r($testData, true) . "</pre>";

// Test 3: Simula il processo di salvataggio del WizardController
echo "<h2>3. Simula Salvataggio WizardController</h2>";

try {
    // Carica draft esistente o crea nuovo
    $stmt = $pdo->prepare("
        SELECT * FROM event_wizard_drafts 
        WHERE session_id = ? 
        ORDER BY updated_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$session_id]);
    $existingDraft = $stmt->fetch();
    
    if ($existingDraft) {
        echo "✅ Draft esistente trovato<br>";
        $draft = [
            'step' => $existingDraft['step'],
            'languages' => json_decode($existingDraft['languages'] ?? '[]', true),
            'texts' => json_decode($existingDraft['texts'] ?? '{}', true),
            'parameters' => json_decode($existingDraft['parameters'] ?? '{}', true),
            'image_data' => json_decode($existingDraft['image_data'] ?? '{}', true)
        ];
    } else {
        echo "✅ Creando nuovo draft<br>";
        $draft = [
            'step' => 1,
            'languages' => ['it'],
            'texts' => [],
            'parameters' => [],
            'image_data' => []
        ];
    }
    
    // Aggiorna con nuovi dati (simula il comportamento del WizardController)
    $draft['texts'] = array_merge($draft['texts'], $testData);
    $draft['step'] = $step;
    
    echo "Draft aggiornato:<br>";
    echo "<pre>" . print_r($draft, true) . "</pre>";
    
    // Salva nel database
    $timestamp = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("
        INSERT INTO event_wizard_drafts 
        (session_id, step, languages, texts, parameters, image_data, updated_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
        step = VALUES(step),
        languages = VALUES(languages),
        texts = VALUES(texts),
        parameters = VALUES(parameters),
        image_data = VALUES(image_data),
        updated_at = VALUES(updated_at)
    ");
    
    $result = $stmt->execute([
        $session_id,
        $step,
        json_encode($draft['languages']),
        json_encode($draft['texts']),
        json_encode($draft['parameters']),
        json_encode($draft['image_data']),
        $timestamp
    ]);
    
    if ($result) {
        echo "✅ Draft salvato con successo!<br>";
        
        // Verifica che sia stato salvato
        $stmt = $pdo->prepare("SELECT * FROM event_wizard_drafts WHERE session_id = ?");
        $stmt->execute([$session_id]);
        $savedDraft = $stmt->fetch();
        
        if ($savedDraft) {
            echo "✅ Draft verificato nel database<br>";
            echo "Step salvato: {$savedDraft['step']}<br>";
            echo "Updated at: {$savedDraft['updated_at']}<br>";
            
            // Decodifica e mostra i testi salvati
            $savedTexts = json_decode($savedDraft['texts'], true);
            echo "<h3>Testi salvati:</h3>";
            echo "<pre>" . print_r($savedTexts, true) . "</pre>";
            
            // Verifica che i nuovi campi siano presenti
            $newFields = ['subtitle_it', 'slogan_it', 'what_to_expect_it', 'whats_included_it'];
            $missingFields = [];
            foreach ($newFields as $field) {
                if (!isset($savedTexts[$field]) || empty($savedTexts[$field])) {
                    $missingFields[] = $field;
                }
            }
            
            if (empty($missingFields)) {
                echo "✅ Tutti i nuovi campi sono stati salvati correttamente!<br>";
            } else {
                echo "❌ Campi mancanti:<br>";
                foreach ($missingFields as $field) {
                    echo "- {$field}<br>";
                }
            }
        } else {
            echo "❌ Draft non trovato dopo il salvataggio<br>";
        }
    } else {
        echo "❌ Errore nel salvataggio del draft<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Errore salvataggio: " . $e->getMessage() . "<br>";
}

// Test 4: Simula la preparazione dati per la creazione evento
echo "<h2>4. Simula Preparazione Dati Evento</h2>";
if (isset($savedDraft)) {
    $texts = json_decode($savedDraft['texts'], true);
    $languages = json_decode($savedDraft['languages'], true);
    
    $eventData = [
        // Titoli multilingua
        'title' => $texts['title_it'] ?? '',
        'title_en' => in_array('en', $languages) ? ($texts['title_en'] ?? '') : null,
        'title_fr' => in_array('fr', $languages) ? ($texts['title_fr'] ?? '') : null,
        'title_de' => in_array('de', $languages) ? ($texts['title_de'] ?? '') : null,
        
        // Sottotitoli multilingua
        'subtitle' => $texts['subtitle_it'] ?? '',
        'subtitle_en' => in_array('en', $languages) ? ($texts['subtitle_en'] ?? '') : null,
        'subtitle_fr' => in_array('fr', $languages) ? ($texts['subtitle_fr'] ?? '') : null,
        'subtitle_de' => in_array('de', $languages) ? ($texts['subtitle_de'] ?? '') : null,
        
        // Slogan multilingua
        'slogan' => $texts['slogan_it'] ?? '',
        'slogan_en' => in_array('en', $languages) ? ($texts['slogan_en'] ?? '') : null,
        'slogan_fr' => in_array('fr', $languages) ? ($texts['slogan_fr'] ?? '') : null,
        'slogan_de' => in_array('de', $languages) ? ($texts['slogan_de'] ?? '') : null,
        
        // Descrizioni multilingua
        'description' => $texts['description_it'] ?? '',
        'description_en' => in_array('en', $languages) ? ($texts['description_en'] ?? '') : null,
        'description_fr' => in_array('fr', $languages) ? ($texts['description_fr'] ?? '') : null,
        'description_de' => in_array('de', $languages) ? ($texts['description_de'] ?? '') : null,
        
        // Cosa ti aspetta multilingua
        'what_to_expect' => $texts['what_to_expect_it'] ?? '',
        'what_to_expect_en' => in_array('en', $languages) ? ($texts['what_to_expect_en'] ?? '') : null,
        'what_to_expect_fr' => in_array('fr', $languages) ? ($texts['what_to_expect_fr'] ?? '') : null,
        'what_to_expect_de' => in_array('de', $languages) ? ($texts['what_to_expect_de'] ?? '') : null,
        
        // Cosa è incluso multilingua
        'whats_included' => $texts['whats_included_it'] ?? '',
        'whats_included_en' => in_array('en', $languages) ? ($texts['whats_included_en'] ?? '') : null,
        'whats_included_fr' => in_array('fr', $languages) ? ($texts['whats_included_fr'] ?? '') : null,
        'whats_included_de' => in_array('de', $languages) ? ($texts['whats_included_de'] ?? '') : null,
    ];
    
    echo "<h3>Dati Evento Preparati:</h3>";
    echo "<pre>" . print_r($eventData, true) . "</pre>";
    
    // Verifica che i nuovi campi abbiano dati
    $newFields = ['subtitle', 'slogan', 'what_to_expect', 'whats_included'];
    $emptyFields = [];
    foreach ($newFields as $field) {
        if (empty($eventData[$field])) {
            $emptyFields[] = $field;
        }
    }
    
    if (empty($emptyFields)) {
        echo "✅ Tutti i nuovi campi hanno dati!<br>";
    } else {
        echo "❌ Campi vuoti:<br>";
        foreach ($emptyFields as $field) {
            echo "- {$field}<br>";
        }
    }
}

echo "<h2>5. Test Completato</h2>";
echo "Questo test verifica che il processo di salvataggio funzioni correttamente.<br>";
echo "Se questo test passa, il problema è nel JavaScript o nella comunicazione client-server.<br>";
?> 