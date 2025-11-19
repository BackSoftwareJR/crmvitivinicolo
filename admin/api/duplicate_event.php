<?php
/**
 * API per duplicare un evento
 * Endpoint: admin/api/duplicate_event.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Gestione errori per evitare output HTML
error_reporting(0);
ini_set('display_errors', 0);

try {
    // Carica configurazione admin
    require_once __DIR__ . '/../config.php';
    
    // Connessione al database usando la configurazione
    $db_config = getDbConfig();
    $dsn = "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset={$db_config['charset']}";
    
    $pdo = new PDO($dsn, $db_config['user'], $db_config['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    
    // Verifica che sia una richiesta POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Metodo non consentito');
    }
    
    // Verifica parametri
    $event_id = $_POST['event_id'] ?? null;
    
    if (!$event_id || !is_numeric($event_id)) {
        throw new Exception('ID evento non valido');
    }
    
    // Log dell'inizio operazione
    error_log("DUPLICATE_EVENT: Inizio duplicazione evento ID: $event_id");
    
    // Carica l'evento originale
    $original_event_query = "SELECT * FROM events WHERE id = :event_id";
    $stmt = $pdo->prepare($original_event_query);
    $stmt->execute([':event_id' => $event_id]);
    $original_event = $stmt->fetch();
    
    if (!$original_event) {
        error_log("DUPLICATE_EVENT: Evento non trovato con ID: $event_id");
        throw new Exception('Evento non trovato');
    }
    
    error_log("DUPLICATE_EVENT: Evento trovato - Titolo: " . $original_event['title']);
    
    // Genera nuovo slug unico
    $base_slug = $original_event['slug'] . '-copia';
    $new_slug = $base_slug;
    $counter = 1;
    
    // Verifica unicità dello slug
    do {
        if ($counter > 1) {
            $new_slug = $base_slug . '-' . $counter;
        }
        
        $slug_check = $pdo->prepare("SELECT COUNT(*) FROM events WHERE slug = :slug");
        $slug_check->execute([':slug' => $new_slug]);
        $slug_exists = $slug_check->fetchColumn() > 0;
        
        if ($slug_exists) {
            $counter++;
        }
    } while ($slug_exists);
    
    // Genera nuovo titolo
    $new_title = $original_event['title'] . ' (Copia)';
    
    // Prepara i dati per la duplicazione
    $duplicate_data = $original_event;
    
    // Rimuovi campi che non devono essere duplicati
    unset($duplicate_data['id']); // Auto-increment
    
    // Modifica campi specifici
    $duplicate_data['title'] = $new_title;
    $duplicate_data['slug'] = $new_slug;
    $duplicate_data['is_hidden'] = 0; // Visibile ma non programmato
    $duplicate_data['created_at'] = date('Y-m-d H:i:s');
    $duplicate_data['updated_at'] = date('Y-m-d H:i:s');
    
    // Rimuovi programmazione calendario - evento template senza orari
    // Imposta una data di default molto lontana per indicare "non programmato"
    $duplicate_data['event_date'] = '2099-12-31 00:00:00';
    $duplicate_data['end_date'] = null; // Questo può essere NULL
    $duplicate_data['time_slots'] = null; // Rimuovi tutti gli orari programmati
    
    // Duplica anche i titoli multilingue se presenti
    if (!empty($duplicate_data['title_en'])) {
        $duplicate_data['title_en'] = $duplicate_data['title_en'] . ' (Copy)';
    }
    if (!empty($duplicate_data['title_fr'])) {
        $duplicate_data['title_fr'] = $duplicate_data['title_fr'] . ' (Copie)';
    }
    if (!empty($duplicate_data['title_de'])) {
        $duplicate_data['title_de'] = $duplicate_data['title_de'] . ' (Kopie)';
    }
    
    // Costruisci query di inserimento
    $columns = array_keys($duplicate_data);
    $placeholders = array_map(function($col) { return ":$col"; }, $columns);
    
    $insert_query = "INSERT INTO events (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
    
    // Log della query
    error_log("DUPLICATE_EVENT: Query di inserimento preparata");
    error_log("DUPLICATE_EVENT: Numero campi da inserire: " . count($duplicate_data));
    
    // Esegui inserimento
    $insert_stmt = $pdo->prepare($insert_query);
    
    // Bind dei parametri
    foreach ($duplicate_data as $key => $value) {
        $insert_stmt->bindValue(":$key", $value);
    }
    
    error_log("DUPLICATE_EVENT: Parametri bindati, esecuzione query...");
    
    $insert_result = $insert_stmt->execute();
    
    if (!$insert_result) {
        error_log("DUPLICATE_EVENT: Errore nell'esecuzione della query");
        error_log("DUPLICATE_EVENT: Error info: " . print_r($insert_stmt->errorInfo(), true));
        throw new Exception('Errore durante la duplicazione dell\'evento');
    }
    
    error_log("DUPLICATE_EVENT: Query eseguita con successo");
    
    // Ottieni l'ID del nuovo evento
    $new_event_id = $pdo->lastInsertId();
    
    // Log dell'operazione
    error_log("DUPLICATE_EVENT: Successo - Nuovo evento ID: $new_event_id, Titolo: $new_title");
    
    if (function_exists('logInfo')) {
        logInfo('Event duplicated', [
            'original_event_id' => $event_id,
            'new_event_id' => $new_event_id,
            'original_title' => $original_event['title'],
            'new_title' => $new_title,
            'new_slug' => $new_slug
        ]);
    }
    
    // Risposta di successo
    echo json_encode([
        'success' => true,
        'message' => 'Evento duplicato con successo',
        'new_event_id' => $new_event_id,
        'new_title' => $new_title,
        'new_slug' => $new_slug,
        'original_event_id' => $event_id,
        'original_title' => $original_event['title'],
        'meta' => [
            'duplicated_at' => date('Y-m-d H:i:s'),
            'app_version' => defined('APP_VERSION') ? APP_VERSION : '1.0'
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    error_log("DUPLICATE_EVENT: PDO Exception - " . $e->getMessage());
    error_log("DUPLICATE_EVENT: PDO Code - " . $e->getCode());
    error_log("DUPLICATE_EVENT: PDO File - " . $e->getFile() . ":" . $e->getLine());
    
    if (function_exists('logError')) {
        logError('Database error in duplicate event', [
            'error' => $e->getMessage(), 
            'event_id' => $_POST['event_id'] ?? null,
            'code' => $e->getCode()
        ]);
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Errore database: ' . $e->getMessage(),
        'details' => $e->getMessage(),
        'code' => 'DB_ERROR',
        'pdo_code' => $e->getCode()
    ]);
} catch (Exception $e) {
    error_log("DUPLICATE_EVENT: General Exception - " . $e->getMessage());
    error_log("DUPLICATE_EVENT: Exception File - " . $e->getFile() . ":" . $e->getLine());
    
    if (function_exists('logError')) {
        logError('Error in duplicate event', [
            'error' => $e->getMessage(), 
            'event_id' => $_POST['event_id'] ?? null
        ]);
    }
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'details' => $e->getMessage(),
        'code' => 'API_ERROR'
    ]);
}
?>
