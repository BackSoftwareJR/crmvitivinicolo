<?php
/**
 * Test Title Update - Pagina di test per modificare direttamente il titolo
 */

session_start();
require_once dirname(__DIR__, 2) . '/models/EventModel.php';

$event_id = 42;
$message = '';
$current_title = '';

// Ottieni il titolo attuale
try {
    $event = EventModel::getEvent($event_id);
    $current_title = $event['title'] ?? 'NON_TROVATO';
} catch (Exception $e) {
    $message = "Errore nel recupero evento: " . $e->getMessage();
}

// Gestione form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_title'])) {
    $new_title = trim($_POST['new_title']);
    
    if (empty($new_title)) {
        $message = "Il titolo non può essere vuoto";
    } else {
        try {
            echo "<h3>Test di aggiornamento diretto</h3>";
            echo "<p><strong>Titolo attuale:</strong> " . htmlspecialchars($current_title) . "</p>";
            echo "<p><strong>Nuovo titolo:</strong> " . htmlspecialchars($new_title) . "</p>";
            
            // Test 1: Update diretto con solo il titolo
            echo "<h4>Test 1: Update con solo il titolo</h4>";
            $result1 = EventModel::updateEvent($event_id, ['title' => $new_title]);
            echo "<p>Risultato: " . ($result1 ? 'SUCCESS' : 'FAILED') . "</p>";
            
            // Verifica immediata
            $updated_event = EventModel::getEvent($event_id);
            $updated_title = $updated_event['title'] ?? 'NON_TROVATO';
            echo "<p>Titolo dopo update: " . htmlspecialchars($updated_title) . "</p>";
            
            if ($updated_title === $new_title) {
                echo "<p style='color: green;'>✓ SUCCESSO: Il titolo è stato aggiornato correttamente!</p>";
            } else {
                echo "<p style='color: red;'>✗ FALLIMENTO: Il titolo non è stato aggiornato</p>";
                
                // Test 2: Query diretta
                echo "<h4>Test 2: Query SQL diretta</h4>";
                require_once dirname(__DIR__, 2) . '/../src/db.php';
                
                $direct_result = db_update('events', ['title' => $new_title], 'id = ?', 'i', [$event_id]);
                echo "<p>Risultato query diretta: " . ($direct_result ? 'SUCCESS' : 'FAILED') . "</p>";
                
                // Verifica con query diretta
                $direct_check = db_fetch_assoc("SELECT title FROM events WHERE id = $event_id");
                echo "<p>Titolo dopo query diretta: " . htmlspecialchars($direct_check['title'] ?? 'NON_TROVATO') . "</p>";
                
                if ($direct_check['title'] === $new_title) {
                    echo "<p style='color: green;'>✓ La query diretta funziona - il problema è nel metodo EventModel::updateEvent</p>";
                } else {
                    echo "<p style='color: red;'>✗ Anche la query diretta fallisce - problema nel database o nelle connessioni</p>";
                }
            }
            
            $current_title = $updated_title;
            
        } catch (Exception $e) {
            $message = "Errore nell'aggiornamento: " . $e->getMessage();
            echo "<p style='color: red;'>Errore: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Aggiornamento Titolo - Evento ID <?= $event_id ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h1 class="text-2xl font-bold text-gray-900 mb-6">
                Test Aggiornamento Titolo - Evento ID <?= $event_id ?>
            </h1>
            
            <?php if ($message): ?>
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>
            
            <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded">
                <h3 class="font-semibold text-blue-900 mb-2">Stato Attuale</h3>
                <p><strong>Titolo corrente:</strong> <?= htmlspecialchars($current_title) ?></p>
                <p><strong>Timestamp:</strong> <?= date('Y-m-d H:i:s') ?></p>
            </div>
            
            <form method="POST" class="space-y-4">
                <div>
                    <label for="new_title" class="block text-sm font-medium text-gray-700 mb-2">
                        Nuovo Titolo
                    </label>
                    <input type="text" 
                           id="new_title" 
                           name="new_title" 
                           value="<?= htmlspecialchars($current_title) ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           required>
                </div>
                
                <div class="flex gap-4">
                    <button type="submit" 
                            class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 transition-colors">
                        Aggiorna Titolo
                    </button>
                    
                    <a href="wizard.php?id=<?= $event_id ?>" 
                       class="bg-gray-300 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-400 transition-colors">
                        Torna al Wizard
                    </a>
                </div>
            </form>
            
            <div class="mt-8 p-4 bg-gray-50 border rounded">
                <h3 class="font-semibold text-gray-900 mb-3">Debug Info</h3>
                <div class="text-sm text-gray-600 space-y-1">
                    <p><strong>Event ID:</strong> <?= $event_id ?></p>
                    <p><strong>PHP Version:</strong> <?= PHP_VERSION ?></p>
                    <p><strong>Server Time:</strong> <?= date('Y-m-d H:i:s') ?></p>
                    <p><strong>Session ID:</strong> <?= session_id() ?></p>
                </div>
            </div>
            
            <div class="mt-6">
                <h3 class="font-semibold text-gray-900 mb-3">Test Database Diretti</h3>
                <div class="space-y-2">
                    <a href="test_db_connection.php" 
                       class="inline-block bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition-colors">
                        Test Connessione DB
                    </a>
                    
                    <a href="debug_logs.php" 
                       class="inline-block bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700 transition-colors">
                        Visualizza Log
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
