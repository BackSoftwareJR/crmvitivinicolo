<?php
/**
 * Test Wizard Simulation - Replica esattamente quello che fa il wizard
 */

session_start();
require_once dirname(__DIR__, 2) . '/models/EventModel.php';
require_once 'EditController.php';

$event_id = 42;
$message = '';

// Ottieni l'evento attuale
$event = EventModel::getEvent($event_id);
$current_title = $event['title'] ?? 'NON_TROVATO';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simulate_wizard'])) {
    
    echo "<h2>🧪 Simulazione Wizard - Step by Step</h2>";
    echo "<p><strong>Titolo attuale:</strong> " . htmlspecialchars($current_title) . "</p>";
    
    // Simula esattamente i dati che invia il wizard
    $wizard_data = [
        'action' => 'update_event',
        'event_id' => $event_id,
        'title' => $_POST['new_title'],
        'slug' => $event['slug'],
        'experience_type' => $event['experience_type'],
        'duration_hours' => $event['duration_hours'],
        'capacity' => $event['capacity'],
        'duration' => $event['duration'],
        'min_guests' => $event['min_guests'],
        'max_guests' => $event['max_guests'],
        'price' => $event['price'],
        'child_price' => $event['child_price'],
        'teen_price' => $event['teen_price'],
        'price_type' => $event['price_type'],
        'has_expenses' => $event['has_expenses'],
        'location' => $event['location'],
        'booking_cutoff_hours' => $event['booking_cutoff_hours'],
        'type' => $event['type'],
        'is_active' => $event['is_active'],
        'is_hidden' => $event['is_hidden'],
        'accepts_realtime' => $event['accepts_realtime'],
        'email_template' => $event['email_template'],
        'notes' => $event['notes'],
        'custom_labels' => $event['custom_labels'],
        'seo_title' => $event['seo_title'],
        'seo_description' => $event['seo_description'],
        'seo_keywords' => $event['seo_keywords'],
        
        // Campi multilingua che potrebbero causare conflitti
        'title_en' => $event['title_en'],
        'title_it' => $_POST['new_title'], // Questo potrebbe essere il problema!
        'subtitle' => $event['subtitle'],
        'subtitle_en' => $event['subtitle_en'],
        'slogan' => $event['slogan'],
        'slogan_en' => $event['slogan_en'],
        'description' => $event['description'],
        'description_en' => $event['description_en'],
        'short_description' => $event['short_description'],
        'short_description_en' => $event['short_description_en']
    ];
    
    echo "<h3>Step 1: Dati preparati per l'update</h3>";
    echo "<pre style='background: #f5f5f5; padding: 10px; max-height: 300px; overflow: auto;'>";
    echo "Dati chiave:\n";
    echo "- title: " . $wizard_data['title'] . "\n";
    echo "- title_it: " . ($wizard_data['title_it'] ?? 'NON_PRESENTE') . "\n";
    echo "- title_en: " . ($wizard_data['title_en'] ?? 'NON_PRESENTE') . "\n";
    echo "</pre>";
    
    // Simula il processo del controller
    echo "<h3>Step 2: Simulazione logica EditController</h3>";
    
    // Replica la logica di normalizzazione del controller
    $data = $wizard_data;
    unset($data['action']);
    
    echo "<p><strong>Prima della normalizzazione:</strong></p>";
    echo "<ul>";
    echo "<li>data['title'] = " . ($data['title'] ?? 'NON_PRESENTE') . "</li>";
    echo "<li>data['title_it'] = " . ($data['title_it'] ?? 'NON_PRESENTE') . "</li>";
    echo "</ul>";
    
    // Applica la logica di normalizzazione
    $itToBaseMap = [
        'title' => 'title_it',
        'subtitle' => 'subtitle_it',
        'slogan' => 'slogan_it',
        'description' => 'description_it',
        'short_description' => 'short_description_it'
    ];
    
    foreach ($itToBaseMap as $baseField => $itField) {
        if (isset($data[$itField])) {
            echo "<p style='color: blue;'>🔄 Normalizzazione: {$baseField} ← {$itField} ('{$data[$itField]}')</p>";
            $data[$baseField] = $data[$itField];
        }
    }
    
    echo "<p><strong>Dopo la normalizzazione:</strong></p>";
    echo "<ul>";
    echo "<li>data['title'] = " . ($data['title'] ?? 'NON_PRESENTE') . "</li>";
    echo "<li>data['title_it'] = " . ($data['title_it'] ?? 'NON_PRESENTE') . "</li>";
    echo "</ul>";
    
    // Test l'update con i dati processati
    echo "<h3>Step 3: Test update con dati processati</h3>";
    
    try {
        $result = EventModel::updateEvent($event_id, $data);
        echo "<p>Risultato EventModel::updateEvent: " . ($result ? 'SUCCESS' : 'FAILED') . "</p>";
        
        // Verifica immediata
        $updated_event = EventModel::getEvent($event_id);
        $final_title = $updated_event['title'] ?? 'NON_TROVATO';
        
        echo "<p><strong>Titolo finale nel DB:</strong> " . htmlspecialchars($final_title) . "</p>";
        
        if ($final_title === $_POST['new_title']) {
            echo "<p style='color: green;'>✓ SUCCESSO: Il wizard simulato funziona!</p>";
        } else {
            echo "<p style='color: red;'>✗ PROBLEMA: Il titolo non corrisponde</p>";
            echo "<p>Atteso: " . htmlspecialchars($_POST['new_title']) . "</p>";
            echo "<p>Ottenuto: " . htmlspecialchars($final_title) . "</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>Errore: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    echo "<h3>Step 4: Test con EditController reale</h3>";
    
    // Simula la chiamata AJAX reale
    $_POST = $wizard_data; // Simula i dati POST
    
    try {
        $controller = new EditController($event_id);
        $ajax_result = $controller->handleAjaxRequest();
        
        echo "<p><strong>Risultato AJAX:</strong></p>";
        echo "<pre style='background: #f5f5f5; padding: 10px;'>";
        echo json_encode($ajax_result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        echo "</pre>";
        
        // Verifica finale
        $final_event = EventModel::getEvent($event_id);
        $ajax_final_title = $final_event['title'] ?? 'NON_TROVATO';
        
        echo "<p><strong>Titolo dopo AJAX:</strong> " . htmlspecialchars($ajax_final_title) . "</p>";
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>Errore AJAX: " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    }
    
    $current_title = $final_title ?? $ajax_final_title ?? $current_title;
}

?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Simulazione Wizard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-6xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h1 class="text-2xl font-bold text-gray-900 mb-6">
                Test Simulazione Wizard - Evento ID <?= $event_id ?>
            </h1>
            
            <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded">
                <h3 class="font-semibold text-blue-900 mb-2">Stato Attuale</h3>
                <p><strong>Titolo corrente:</strong> <?= htmlspecialchars($current_title) ?></p>
            </div>
            
            <form method="POST" class="space-y-4 mb-8">
                <div>
                    <label for="new_title" class="block text-sm font-medium text-gray-700 mb-2">
                        Nuovo Titolo (per test simulazione wizard)
                    </label>
                    <input type="text" 
                           id="new_title" 
                           name="new_title" 
                           value="<?= htmlspecialchars($current_title) ?> (Test Wizard)"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           required>
                </div>
                
                <button type="submit" 
                        name="simulate_wizard"
                        class="bg-purple-600 text-white px-6 py-2 rounded-md hover:bg-purple-700 transition-colors">
                    🧪 Simula Processo Wizard
                </button>
            </form>
            
            <div class="flex gap-4">
                <a href="test_title_update.php" 
                   class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 transition-colors">
                    Test Diretto
                </a>
                
                <a href="wizard.php?id=<?= $event_id ?>" 
                   class="bg-gray-300 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-400 transition-colors">
                    Wizard Reale
                </a>
            </div>
        </div>
    </div>
</body>
</html>
