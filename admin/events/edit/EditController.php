<?php
/**
 * EditController - Gestione completa della modifica evento
 */

// Definisci BASEPATH se non è definito
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(dirname(dirname(__DIR__))));
}

// Carica le dipendenze
require_once BASEPATH . '/admin/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/admin/models/EventModel.php';
require_once BASEPATH . '/src/ImageManager.php';

class EditController {
    
    private $pdo;
    private $event_id;
    private $event;
    
    public function __construct($event_id = null) {
        $this->initDatabase();
        $this->event_id = (int)($event_id ?: ($_GET['id'] ?? 0));
        
        // Avvia sessione se non già attiva
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Carica evento
        if ($this->event_id) {
            $this->event = EventModel::getEvent($this->event_id);
            error_log("EDIT_CONTROLLER: Evento caricato - extra_info_visible: " . ($this->event['extra_info_visible'] ?? 'NON_PRESENTE'));
            if (!$this->event) {
                throw new Exception('Evento non trovato');
            }
        } else {
            throw new Exception('ID evento non specificato');
        }
    }
    
    /**
     * Inizializza connessione database
     */
    private function initDatabase() {
        try {
            $db_config = getDbConfig();
            $dsn = "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset={$db_config['charset']}";
            
            $this->pdo = new PDO($dsn, $db_config['user'], $db_config['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            logError('Database connection failed', ['error' => $e->getMessage()]);
            throw new Exception('Errore di connessione al database');
        }
    }
    
    /**
     * Gestisce le richieste AJAX
     */
    public function handleAjaxRequest() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['success' => false, 'error' => 'Metodo non consentito'];
        }
        
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'update_event':
                // Controlla se è un salvataggio parziale (solo extra_info_visible)
                if (isset($_POST['extra_info_visible']) && count($_POST) <= 3) {
                    return $this->updateExtraInfoVisible();
                }
                
                // Controlla se è un salvataggio parziale SOLO di extra_info (senza altri campi dell'evento)
                // La nuova implementazione JavaScript invia solo: action, event_id, e uno dei campi extra_info_*
                $hasExtraInfo = isset($_POST['extra_info']) || isset($_POST['extra_info_en']) || isset($_POST['extra_info_fr']) || isset($_POST['extra_info_de']);
                
                // Campi standard sempre presenti nelle richieste AJAX
                $standardFields = ['action', 'event_id'];
                
                // Conta i campi extra_info presenti
                $extraInfoFieldsCount = 0;
                if (isset($_POST['extra_info'])) $extraInfoFieldsCount++;
                if (isset($_POST['extra_info_en'])) $extraInfoFieldsCount++;
                if (isset($_POST['extra_info_fr'])) $extraInfoFieldsCount++;
                if (isset($_POST['extra_info_de'])) $extraInfoFieldsCount++;
                
                // Campi che indicano un update completo (non solo extra_info)
                $mainEventFields = ['title', 'slug', 'description', 'experience_type', 'duration_hours', 'capacity', 
                    'price', 'location', 'type', 'is_active', 'is_hidden', 'accepts_realtime',
                    'what_to_expect', 'whats_included', 'faqs', 'how_it_works', 'event_extras_payload'];
                
                $hasOtherFields = false;
                foreach (array_keys($_POST) as $key) {
                    // Salta i campi standard e extra_info
                    if (in_array($key, $standardFields) || 
                        $key === 'extra_info' || 
                        $key === 'extra_info_en' || 
                        $key === 'extra_info_fr' || 
                        $key === 'extra_info_de') {
                        continue;
                    }
                    
                    // Controlla se è un campo principale dell'evento
                    foreach ($mainEventFields as $field) {
                        if (strpos($key, $field) === 0 || $key === $field) {
                            $hasOtherFields = true;
                            break 2; // Esci da entrambi i loop
                        }
                    }
                }
                
                // Se c'è solo extra_info (una o più lingue) e nessun altro campo principale, è un update parziale
                // Con la nuova implementazione: action + event_id + 1 campo extra_info = 3 campi totali
                if ($hasExtraInfo && !$hasOtherFields && count($_POST) <= (count($standardFields) + $extraInfoFieldsCount + 1)) {
                    error_log("EDIT_CONTROLLER: Rilevato update parziale di extra_info - Campi POST: " . count($_POST) . ", Campi extra_info: " . $extraInfoFieldsCount);
                    return $this->updateExtraInfoText();
                }
                
                // Altrimenti, è un update completo dell'evento
                error_log("EDIT_CONTROLLER: Rilevato update completo dell'evento - Numero campi POST: " . count($_POST));
                // If extras payload is present, save after main update
                $res = $this->updateEvent();
                if (isset($_POST['event_extras_payload'])) {
                    try {
                        $payload = json_decode($_POST['event_extras_payload'], true) ?: [];
                        $payload_extra_ids = [];
                        
                        if (method_exists('EventModel', 'setEventExtras')) {
                            EventModel::setEventExtras($this->event_id, $payload);
                        } else {
                            // Fallback manuale: upsert con PDO
                            // IMPORTANTE: Prima disattiva tutti gli extra esistenti, poi attiva solo quelli nel payload
                            
                            // 1. Disattiva tutti gli extra esistenti per questo evento
                            $deactivateAll = $this->pdo->prepare("UPDATE event_extras SET is_active = 0, updated_at = NOW() WHERE event_id = ?");
                            $deactivateAll->execute([$this->event_id]);
                            
                            // 2. Per ogni extra nel payload, aggiorna o inserisci e attiva
                            foreach ($payload as $row) {
                                $extra_id = (int)($row['extra_id'] ?? 0);
                                if ($extra_id <= 0) { continue; }
                                $payload_extra_ids[] = $extra_id;
                                $price = (float)($row['price'] ?? 0);
                                $maxq = (int)($row['max_quantity'] ?? 1);
                                
                                $exists = $this->pdo->prepare("SELECT id FROM event_extras WHERE event_id = ? AND extra_id = ? LIMIT 1");
                                $exists->execute([$this->event_id, $extra_id]);
                                $found = $exists->fetch(PDO::FETCH_ASSOC);
                                
                                if ($found) {
                                    // Aggiorna e attiva
                                    $upd = $this->pdo->prepare("UPDATE event_extras SET price = ?, max_quantity = ?, is_active = 1, updated_at = NOW() WHERE id = ?");
                                    $upd->execute([$price, $maxq, (int)$found['id']]);
                                    error_log("EDIT_CONTROLLER: Extra aggiornato - event_id: {$this->event_id}, extra_id: {$extra_id}, price: {$price}, max_quantity: {$maxq}");
                                } else {
                                    // Inserisci nuovo
                                    $ins = $this->pdo->prepare("INSERT INTO event_extras (event_id, extra_id, price, max_quantity, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
                                    $ins->execute([$this->event_id, $extra_id, $price, $maxq]);
                                    error_log("EDIT_CONTROLLER: Extra inserito - event_id: {$this->event_id}, extra_id: {$extra_id}, price: {$price}, max_quantity: {$maxq}");
                                }
                            }
                            
                            // 3. Gli extra non presenti nel payload rimangono disattivati (is_active = 0)
                            error_log("EDIT_CONTROLLER: Extras payload processato - Total nel payload: " . count($payload) . ", Extra IDs: " . implode(', ', $payload_extra_ids));
                        }
                    } catch (Exception $e) {
                        error_log("EDIT_CONTROLLER: Errore nel salvataggio extras: " . $e->getMessage());
                        if (is_array($res)) { $res['extras_warning'] = $e->getMessage(); }
                    }
                }
                return $res;
                
            case 'upload_image':
                return $this->uploadImage();
                
            case 'upload_hero_image':
                return $this->uploadHeroImage();
                
            case 'delete_image':
                return $this->deleteImage();
                
            case 'delete_hero_image':
                return $this->deleteHeroImage();
                
            default:
                return ['success' => false, 'error' => 'Azione non riconosciuta'];
        }
    }
    
    /**
     * Salva solo extra_info_visible
     */
    private function updateExtraInfoVisible() {
        try {
            $extra_info_visible = (int)($_POST['extra_info_visible'] ?? 0);
            
            $stmt = $this->pdo->prepare("UPDATE events SET extra_info_visible = ?, updated_at = NOW() WHERE id = ?");
            $result = $stmt->execute([$extra_info_visible, $this->event_id]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Visibilità Info Extra aggiornata'];
            } else {
                return ['success' => false, 'error' => 'Errore nell\'aggiornamento'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Errore: ' . $e->getMessage()];
        }
    }
    
    /**
     * Salva solo extra_info text
     */
    private function updateExtraInfoText() {
        try {
            $fields = ['extra_info', 'extra_info_en', 'extra_info_fr', 'extra_info_de'];
            $updates = [];
            $values = [];
            
            error_log("updateExtraInfoText: DEBUG - Campi POST ricevuti:");
            foreach ($fields as $field) {
                if (isset($_POST[$field])) {
                    $value = $_POST[$field];
                    $updates[] = "$field = ?";
                    $values[] = $value;
                    error_log("   {$field}: '" . substr($value, 0, 100) . "' (lunghezza: " . strlen($value) . ")");
                } else {
                    error_log("   {$field}: NON presente nel POST");
                }
            }
            
            if (empty($updates)) {
                error_log("updateExtraInfoText: ERROR - Nessun campo da aggiornare");
                return ['success' => false, 'error' => 'Nessun campo da aggiornare'];
            }
            
            $values[] = $this->event_id;
            $sql = "UPDATE events SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE id = ?";
            
            error_log("updateExtraInfoText: DEBUG - SQL: " . $sql);
            error_log("updateExtraInfoText: DEBUG - Valori: " . print_r($values, true));
            
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute($values);
            
            if ($result) {
                error_log("updateExtraInfoText: SUCCESS - Info Extra aggiornate per event_id: {$this->event_id}");
                
                // DEBUG: Verifica che i dati siano stati salvati correttamente
                $verifyQuery = $this->pdo->prepare("SELECT extra_info, extra_info_en, extra_info_fr, extra_info_de FROM events WHERE id = ?");
                $verifyQuery->execute([$this->event_id]);
                $verifyResult = $verifyQuery->fetch(PDO::FETCH_ASSOC);
                
                if ($verifyResult) {
                    error_log("updateExtraInfoText: DEBUG - Verifica DB dopo salvataggio:");
                    foreach ($fields as $field) {
                        $dbValue = $verifyResult[$field] ?? '';
                        error_log("   {$field} nel DB: '" . substr($dbValue, 0, 100) . "' (lunghezza: " . strlen($dbValue) . ")");
                    }
                }
                
                return ['success' => true, 'message' => 'Info Extra aggiornate'];
            } else {
                error_log("updateExtraInfoText: ERROR - Errore nell'esecuzione della query");
                return ['success' => false, 'error' => 'Errore nell\'aggiornamento'];
            }
        } catch (Exception $e) {
            error_log("updateExtraInfoText: EXCEPTION - " . $e->getMessage());
            return ['success' => false, 'error' => 'Errore: ' . $e->getMessage()];
        }
    }

    /**
     * Aggiorna evento
     */
    private function updateEvent() {
        try {
            $data = $_POST;
            unset($data['action']);
            
            // Debug: log dati ricevuti, in particolare i prezzi
            error_log("EDIT_CONTROLLER: baby_price ricevuto: " . ($data['baby_price'] ?? 'NON_PRESENTE'));
            error_log("EDIT_CONTROLLER: child_price ricevuto: " . ($data['child_price'] ?? 'NON_PRESENTE'));
            error_log("EDIT_CONTROLLER: teen_price ricevuto: " . ($data['teen_price'] ?? 'NON_PRESENTE'));
            
            // Debug: log dati ricevuti
            error_log("=== EDIT_CONTROLLER: INIZIO UPDATE EVENT ID: {$this->event_id} ===");
            error_log("EDIT_CONTROLLER: Dati POST ricevuti (count: " . count($data) . "): " . print_r($data, true));
            error_log("EDIT_CONTROLLER: Titolo ricevuto: " . ($data['title'] ?? 'NON_PRESENTE'));
            error_log("EDIT_CONTROLLER: Titolo_it ricevuto: " . ($data['title_it'] ?? 'NON_PRESENTE'));
            error_log("EDIT_CONTROLLER: accepts_realtime ricevuto: " . ($data['accepts_realtime'] ?? 'NON_PRESENTE'));
            
            // Log dei campi what_to_expect e whats_included
            foreach (['what_to_expect_it', 'what_to_expect_en', 'whats_included_it', 'whats_included_en'] as $field) {
                if (isset($data[$field])) {
                    error_log("EDIT_CONTROLLER: $field ricevuto: " . (is_string($data[$field]) ? substr($data[$field], 0, 200) : print_r($data[$field], true)));
                }
            }
            
            // Carica evento corrente per confrontare i valori
            $current_event = EventModel::getEvent($this->event_id);
            
            // Normalizza i campi Italiani (_it) verso le colonne base senza suffisso
            // LOGICA: Se il campo base è diverso dal valore corrente nel DB, ha priorità su quello _it
            $itToBaseMap = [
                'title' => 'title_it',
                'subtitle' => 'subtitle_it', 
                'slogan' => 'slogan_it',
                'description' => 'description_it'
            ];
            
            foreach ($itToBaseMap as $baseField => $itField) {
                $baseValue = $data[$baseField] ?? '';
                $itValue = $data[$itField] ?? '';
                $currentValue = $current_event[$baseField] ?? '';
                
                // PRIORITÀ 1: Se il campo base è presente nel POST E diverso dal valore corrente,
                // significa che l'utente l'ha modificato → ha priorità e aggiorniamo anche _it
                if (array_key_exists($baseField, $data) && !empty($baseValue) && $baseValue !== $currentValue) {
                    // Il campo base è stato modificato dall'utente
                    $data[$baseField] = $baseValue;
                    // Aggiorna anche il campo _it per mantenere sincronizzazione
                    $data[$itField] = $baseValue;
                    error_log("EDIT_CONTROLLER: Campo $baseField modificato dall'utente: '$currentValue' -> '$baseValue' (aggiornato anche $itField)");
                }
                // PRIORITÀ 2: Se il campo _it è presente nel POST, usalo per aggiornare il campo base
                elseif (isset($data[$itField]) && array_key_exists($itField, $data) && !empty($itValue)) {
                    // Se subtitle_it/slogan_it è presente, usalo per aggiornare il campo base
                    $data[$baseField] = $itValue;
                    error_log("EDIT_CONTROLLER: Campo $itField presente nel POST, aggiorno $baseField: '$itValue'");
                }
                // PRIORITÀ 3: Se il campo base è presente ma vuoto o uguale, mantieni il valore corrente
                elseif (array_key_exists($baseField, $data)) {
                    if (empty($baseValue)) {
                        // Se il campo base è vuoto, mantieni il valore corrente
                        $data[$baseField] = $currentValue;
                        error_log("EDIT_CONTROLLER: Campo $baseField vuoto nel POST, mantengo valore corrente: '$currentValue'");
                    } else {
                        // Il campo base è presente ma non modificato, mantieni il valore
                        $data[$baseField] = $baseValue;
                    }
                }
                // PRIORITÀ 4: Se nessuno dei due è presente nel POST, mantieni il valore corrente
                else {
                    $data[$baseField] = $currentValue;
                    error_log("EDIT_CONTROLLER: Né $baseField né $itField presenti nel POST, mantengo valore corrente: '$currentValue'");
                }
            }
            
            // Se title è stato modificato, aggiorna anche title_en automaticamente
            // (solo se title_en non è stato modificato separatamente dall'utente)
            if (isset($data['title']) && !empty($data['title']) && $data['title'] !== ($current_event['title'] ?? '')) {
                $current_title_en = $current_event['title_en'] ?? '';
                $posted_title_en = $data['title_en'] ?? '';
                
                // Se title_en non è stato modificato (è uguale al valore corrente), aggiornalo con title
                if ($posted_title_en === $current_title_en) {
                    $data['title_en'] = $data['title'];
                    error_log("EDIT_CONTROLLER: title modificato, aggiornato anche title_en automaticamente: '{$data['title']}'");
                } else {
                    error_log("EDIT_CONTROLLER: title modificato ma title_en è stato modificato separatamente, mantengo title_en: '{$posted_title_en}'");
                }
            }
            
            // Valida dati obbligatori
            if (empty($data['title'])) {
                return ['success' => false, 'error' => 'Il titolo è obbligatorio'];
            }
            
            // Gestisci conversione durata ore -> minuti
            $duration_hours = (float)($data['duration_hours'] ?? 2);
            // Converti virgola italiana in punto per decimali
            if (isset($data['duration_hours'])) {
                $duration_hours_str = str_replace(',', '.', $data['duration_hours']);
                $duration_hours = (float)$duration_hours_str;
            }
            $duration_minutes = (int)($duration_hours * 60);
            
            error_log("EDIT_CONTROLLER: Durata - ore: $duration_hours, minuti calcolati: $duration_minutes");
            
            // Debug titolo
            error_log("EDIT_CONTROLLER: Titolo da salvare: " . $data['title']);
            error_log("EDIT_CONTROLLER: Titolo_it presente: " . (isset($data['title_it']) ? $data['title_it'] : 'NON_PRESENTE'));
            
            // Gestisci custom_labels come JSON (solo se presente)
            $custom_labels = '';
            if (isset($data['custom_labels']) && !empty($data['custom_labels'])) {
                if (is_string($data['custom_labels'])) {
                    $decoded = json_decode($data['custom_labels'], true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $custom_labels = $data['custom_labels']; // Mantieni come stringa JSON
                    } else {
                        $custom_labels = $data['custom_labels']; // Usa come stringa normale
                    }
                } elseif (is_array($data['custom_labels'])) {
                    $custom_labels = json_encode($data['custom_labels']);
                }
            }
            
            // Prepara dati per aggiornamento
            // IMPORTANTE: Per i campi base, usa sempre il valore normalizzato da $data (che contiene i valori preservati)
            $updateData = [
                'title' => $data['title'] ?? $current_event['title'] ?? '',
                'slug' => $data['slug'] ?? $current_event['slug'] ?? '',
                'description' => $data['description'] ?? $current_event['description'] ?? '',
                'subtitle' => $data['subtitle'] ?? $current_event['subtitle'] ?? '',
                'slogan' => $data['slogan'] ?? $current_event['slogan'] ?? '',
                'experience_type' => $data['experience_type'] ?? $current_event['experience_type'] ?? 'degustazione',
                'duration_hours' => $duration_hours,
                'duration' => $duration_minutes,
                'capacity' => (int)($data['capacity'] ?? 10),
                'min_guests' => (int)($data['min_guests'] ?? 1),
                'max_guests' => (int)($data['max_guests'] ?? 10),
                'price' => (float)($data['price'] ?? 0),
                'baby_price' => isset($data['baby_price']) && $data['baby_price'] !== '' ? (float)$data['baby_price'] : null,
                'child_price' => isset($data['child_price']) && $data['child_price'] !== '' ? (float)$data['child_price'] : null,
                'teen_price' => isset($data['teen_price']) && $data['teen_price'] !== '' ? (float)$data['teen_price'] : null,
                'location' => $data['location'] ?? '',
                'type' => $data['type'] ?? 'public',
                'booking_cutoff_hours' => (int)($data['booking_cutoff_hours'] ?? 2),
                'send_reminder_email' => (int)($data['send_reminder_email'] ?? 0),
                'reminder_hours_before' => (int)($data['reminder_hours_before'] ?? 24),
                'accepts_realtime' => (int)($data['accepts_realtime'] ?? 0),
                'email_template' => $data['email_template'] ?? 'classico',
                'is_active' => (int)($data['is_active'] ?? 1),
                'is_hidden' => (int)($data['is_hidden'] ?? 0),
                'extra_info_visible' => (int)($data['extra_info_visible'] ?? 0),
                'notes' => $data['notes'] ?? '',
                'updated_at' => date('Y-m-d H:i:s')
            ];

            // Includi i campi follow-up SOLO se presenti nel POST
            if (array_key_exists('send_followup_email', $data)) {
                $updateData['send_followup_email'] = (int)$data['send_followup_email'];
            }
            if (array_key_exists('followup_hours_after', $data)) {
                $updateData['followup_hours_after'] = (int)$data['followup_hours_after'];
            }
            
            // Campi multilingua (escludiamo i campi JSON che gestiamo separatamente)
            $multilingualFields = [
                'title_en', 'title_fr', 'title_de',
                'subtitle', 'subtitle_en', 'subtitle_fr', 'subtitle_de',
                'slogan', 'slogan_en', 'slogan_fr', 'slogan_de',
                'description_en', 'description_fr', 'description_de',
                'extra_info', 'extra_info_en', 'extra_info_fr', 'extra_info_de'
                // what_to_expect e whats_included vengono gestiti separatamente per evitare problemi di encoding JSON
            ];
            
            foreach ($multilingualFields as $field) {
                // IMPORTANTE: Se il campo è presente nel POST, usalo; altrimenti mantieni il valore corrente dal DB
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                } elseif (isset($current_event[$field])) {
                    // Preserva il valore esistente dal DB se non è presente nel POST
                    $updateData[$field] = $current_event[$field];
                    error_log("EDIT_CONTROLLER: Campo multilingua $field non presente nel POST, preservato valore dal DB: '" . substr($current_event[$field], 0, 50) . "'");
                }
            }
            
            // Rimuovi campi che non devono essere passati a EventModel::updateEvent
            // I campi what_to_expect, whats_included, faqs, how_it_works vengono gestiti separatamente
            $fieldsToRemove = [
                'what_to_expect_it', 'what_to_expect_en', 'what_to_expect_fr', 'what_to_expect_de',
                'whats_included_it', 'whats_included_en', 'whats_included_fr', 'whats_included_de',
                'faqs_it', 'faqs_en', 'faqs_fr', 'faqs_de',
                'how_it_works_it', 'how_it_works_en', 'how_it_works_fr', 'how_it_works_de',
                'event_extras_payload', 'image', 'hero_image'
            ];
            
            // Prepara dati finali per EventModel
            $finalData = $updateData;
            
            // IMPORTANTE: Assicurati che tutti i campi base esistenti vengano preservati
            // Se un campo base non è presente in $finalData ma esiste nel DB, aggiungilo
            foreach ($itToBaseMap as $baseField => $itField) {
                // Se il campo base non è in $finalData ma esiste nel DB, aggiungilo dal valore corrente
                if (!isset($finalData[$baseField]) && isset($current_event[$baseField])) {
                    $finalData[$baseField] = $current_event[$baseField];
                    error_log("EDIT_CONTROLLER: Aggiunto campo $baseField mancante dal DB: '" . $current_event[$baseField] . "'");
                }
            }
            
            // Aggiungi campi multilingua che non sono già in $updateData
            foreach ($multilingualFields as $field) {
                if (isset($data[$field]) && !isset($finalData[$field])) {
                    $finalData[$field] = $data[$field];
                }
            }
            
            // IMPORTANTE: Assicurati che description_it venga preservato se presente nel POST
            if (isset($data['description_it']) && !empty($data['description_it'])) {
                // Se description_it è presente, assicurati che description lo usi
                $finalData['description'] = $data['description_it'];
                error_log("EDIT_CONTROLLER: description_it presente nel POST, aggiorno description: '" . substr($data['description_it'], 0, 100) . "'");
            }
            
            // Aggiungi custom_labels solo se presente
            if (!empty($custom_labels)) {
                $finalData['custom_labels'] = $custom_labels;
            }
            
            // Assicurati che duration_hours e duration siano corretti
            $finalData['duration_hours'] = $duration_hours;
            $finalData['duration'] = $duration_minutes;
            
            error_log("EDIT_CONTROLLER: Dati finali da passare a EventModel: " . print_r($finalData, true));
            error_log("EDIT_CONTROLLER: extra_info_visible ricevuto: " . ($data['extra_info_visible'] ?? 'NON_PRESENTE'));
            error_log("EDIT_CONTROLLER: extra_info_visible in finalData: " . ($finalData['extra_info_visible'] ?? 'NON_PRESENTE'));
            error_log("EDIT_CONTROLLER: baby_price in finalData: " . ($finalData['baby_price'] ?? 'NON_PRESENTE'));
            error_log("EDIT_CONTROLLER: child_price in finalData: " . ($finalData['child_price'] ?? 'NON_PRESENTE'));
            error_log("EDIT_CONTROLLER: teen_price in finalData: " . ($finalData['teen_price'] ?? 'NON_PRESENTE'));
            
            $result = EventModel::updateEvent($this->event_id, $finalData);
            
            error_log("EDIT_CONTROLLER: Risultato EventModel::updateEvent: " . ($result ? 'TRUE' : 'FALSE'));
            
            // Se l'update è fallito, logga più dettagli
            if (!$result) {
                error_log("EDIT_CONTROLLER: ERRORE - updateEvent ha restituito FALSE");
                error_log("EDIT_CONTROLLER: Event ID: {$this->event_id}");
                error_log("EDIT_CONTROLLER: Numero campi in finalData: " . count($finalData));
                error_log("EDIT_CONTROLLER: Chiavi in finalData: " . implode(', ', array_keys($finalData)));
            }
            
            if ($result) {
                // Verifica che i dati siano stati effettivamente salvati nel DB
                $updated_event = EventModel::getEvent($this->event_id);
                error_log("EDIT_CONTROLLER: Verifica DB dopo update:");
                error_log("EDIT_CONTROLLER: - Titolo nel DB: " . ($updated_event['title'] ?? 'NON_TROVATO'));
                error_log("EDIT_CONTROLLER: - Titolo inviato: " . ($finalData['title'] ?? 'NON_PRESENTE'));
                
                // Verifica che i dati corrispondano
                if (isset($finalData['title']) && isset($updated_event['title']) && $finalData['title'] !== $updated_event['title']) {
                    error_log("EDIT_CONTROLLER: WARNING - Titolo non corrisponde! DB: '{$updated_event['title']}' vs Invio: '{$finalData['title']}'");
                }
                
                // Debug: log dei dati ricevuti
                logInfo('Event update data received', [
                    'event_id' => $this->event_id,
                    'what_to_expect_fields' => array_filter(array_keys($data), function($key) {
                        return strpos($key, 'what_to_expect_') === 0;
                    }),
                    'whats_included_fields' => array_filter(array_keys($data), function($key) {
                        return strpos($key, 'whats_included_') === 0;
                    })
                ]);
                
                // Salva/aggiorna FAQ e HOW IT WORKS
                $this->saveFaqsFromRequest($data);
                $this->saveHowItWorksFromRequest($data);
                $this->saveWhatToExpectFromRequest($data);
                $this->saveWhatsIncludedFromRequest($data);
                logInfo('Event updated successfully', ['event_id' => $this->event_id]);
                error_log("=== EDIT_CONTROLLER: FINE UPDATE EVENT - SUCCESS ===");
                return ['success' => true, 'message' => 'Evento aggiornato con successo'];
            } else {
                error_log("=== EDIT_CONTROLLER: FINE UPDATE EVENT - FAILED ===");
                return ['success' => false, 'error' => 'Errore nell\'aggiornamento'];
            }
            
        } catch (Exception $e) {
            logError('Error updating event', ['error' => $e->getMessage(), 'event_id' => $this->event_id]);
            return ['success' => false, 'error' => 'Errore del server: ' . $e->getMessage()];
        }
    }

    private function saveFaqsFromRequest($data) {
        // IMPORTANTE: Gestisci sempre le FAQ, anche se l'array è vuoto (per permettere l'eliminazione)
        // IMPORTANTE: Usa SOLO i campi hidden JSON (faqs_en, faqs_it, etc.), ignora i campi individuali (faqs_en[0][q], etc.)
        
        // IMPORTANTE: Carica le FAQ esistenti dal database PRIMA di eliminarle
        // Questo permette di preservare le FAQ per le lingue che non sono presenti nel POST (autosave parziale)
        $existingFaqsQuery = $this->pdo->prepare("SELECT position, question, answer, question_en, answer_en, question_fr, answer_fr, question_de, answer_de FROM event_faqs WHERE event_id = ? ORDER BY position ASC");
        $existingFaqsQuery->execute([$this->event_id]);
        $existingFaqsRows = $existingFaqsQuery->fetchAll(PDO::FETCH_ASSOC);
        
        // Converti le FAQ esistenti in formato JSON per ogni lingua (preservando la struttura array)
        $existingFaqsByLang = [
            'it' => [],
            'en' => [],
            'fr' => [],
            'de' => []
        ];
        
        // IMPORTANTE: Filtra le FAQ vuote per ogni lingua quando le carichi
        // Questo è essenziale per evitare di preservare FAQ vuote che non dovrebbero essere mostrate
        foreach ($existingFaqsRows as $row) {
            // FAQ in italiano (base)
            $qit = trim($row['question'] ?? '');
            $ait = trim($row['answer'] ?? '');
            if (!empty($qit) || !empty($ait)) {
                $existingFaqsByLang['it'][] = [
                    'q' => $qit,
                    'a' => $ait
                ];
            }
            
            // FAQ in inglese
            $qen = trim($row['question_en'] ?? '');
            $aen = trim($row['answer_en'] ?? '');
            if (!empty($qen) || !empty($aen)) {
                $existingFaqsByLang['en'][] = [
                    'q' => $qen,
                    'a' => $aen
                ];
            }
            
            // FAQ in francese
            $qfr = trim($row['question_fr'] ?? '');
            $afr = trim($row['answer_fr'] ?? '');
            if (!empty($qfr) || !empty($afr)) {
                $existingFaqsByLang['fr'][] = [
                    'q' => $qfr,
                    'a' => $afr
                ];
            }
            
            // FAQ in tedesco
            $qde = trim($row['question_de'] ?? '');
            $ade = trim($row['answer_de'] ?? '');
            if (!empty($qde) || !empty($ade)) {
                $existingFaqsByLang['de'][] = [
                    'q' => $qde,
                    'a' => $ade
                ];
            }
        }
        
        error_log("saveFaqsFromRequest: FAQ esistenti caricate - IT: " . count($existingFaqsByLang['it']) . ", EN: " . count($existingFaqsByLang['en']) . ", FR: " . count($existingFaqsByLang['fr']) . ", DE: " . count($existingFaqsByLang['de']));
        
        // DEBUG: Verifica quante FAQ ci sono nel DB prima di eliminarle
        $countBeforeDelete = $this->pdo->prepare("SELECT COUNT(*) as count FROM event_faqs WHERE event_id = ?");
        $countBeforeDelete->execute([$this->event_id]);
        $countBefore = $countBeforeDelete->fetch(PDO::FETCH_ASSOC)['count'];
        error_log("saveFaqsFromRequest: DEBUG - FAQ presenti nel DB PRIMA della eliminazione: {$countBefore}");
        
        // Cancella sempre tutte le FAQ esistenti per questo evento
        $deleteStmt = $this->pdo->prepare("DELETE FROM event_faqs WHERE event_id = ?");
        $deleteStmt->execute([$this->event_id]);
        $deletedRows = $deleteStmt->rowCount();
        error_log("saveFaqsFromRequest: DEBUG - FAQ ELIMINATE dal DB: {$deletedRows} righe per event_id: {$this->event_id}");
        
        // DEBUG: Verifica che siano state effettivamente eliminate
        $countAfterDelete = $this->pdo->prepare("SELECT COUNT(*) as count FROM event_faqs WHERE event_id = ?");
        $countAfterDelete->execute([$this->event_id]);
        $countAfter = $countAfterDelete->fetch(PDO::FETCH_ASSOC)['count'];
        error_log("saveFaqsFromRequest: DEBUG - FAQ presenti nel DB DOPO la eliminazione: {$countAfter} (dovrebbe essere 0)");
        
        if ($countAfter > 0) {
            error_log("saveFaqsFromRequest: ERROR - Le FAQ NON sono state completamente eliminate! Rimangono {$countAfter} righe nel DB");
        } else {
            error_log("saveFaqsFromRequest: SUCCESS - Tutte le FAQ sono state eliminate dal DB con successo");
        }
        
        // DEBUG: Log dei campi FAQ presenti nel POST
        $faqKeys = array_filter(array_keys($data), function($key) {
            return strpos($key, 'faqs_') === 0 && strpos($key, '[') === false;
        });
        error_log("saveFaqsFromRequest: Campi FAQ hidden trovati: " . implode(', ', $faqKeys));
        
        $languages = ['it','en','fr','de'];
        $langData = [];
        
        // IMPORTANTE: Gestisci anche array vuoti o stringhe vuote per permettere l'eliminazione
        // IMPORTANTE: Usa SOLO i campi hidden JSON, ignora completamente i campi individuali
        foreach ($languages as $lang) {
            $key = 'faqs_' . $lang;
            // IMPORTANTE: Controlla SOLO il campo hidden JSON, non i campi individuali
            if (isset($data[$key]) && strpos($key, '[') === false) {
                // Se il campo è presente (anche se vuoto), processalo
                $value = $data[$key];
                if (is_string($value) && ($value === '' || $value === '[]')) {
                    // Se è una stringa vuota o '[]', considera come array vuoto
                    $langData[$lang] = [];
                    error_log("saveFaqsFromRequest: Campo $key è vuoto o '[]', array vuoto");
                } else {
                    $decoded = json_decode($value, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $langData[$lang] = $decoded;
                        error_log("saveFaqsFromRequest: Campo $key decodificato, elementi: " . count($decoded));
                    } else {
                        $langData[$lang] = [];
                        error_log("saveFaqsFromRequest: Campo $key non è un JSON valido, array vuoto");
                    }
                }
            } else {
                // Se il campo non è presente nel POST, USA le FAQ esistenti dal database
                // Questo preserva le FAQ per le lingue non modificate durante l'autosave parziale
                $langData[$lang] = $existingFaqsByLang[$lang] ?? [];
                error_log("saveFaqsFromRequest: Campo $key non presente nel POST, uso FAQ esistenti: " . count($langData[$lang]) . " elementi");
            }
        }
        
        // DEBUG: Log delle FAQ per ogni lingua prima del salvataggio
        error_log("saveFaqsFromRequest: DEBUG - FAQ per lingua PRIMA inserimento:");
        foreach ($languages as $lang) {
            $count = isset($langData[$lang]) ? count($langData[$lang]) : 0;
            error_log("   {$lang}: {$count} FAQ");
        }
        
        $max = 0;
        foreach ($languages as $lang) { 
            $max = max($max, isset($langData[$lang]) ? count($langData[$lang]) : 0); 
        }
        error_log("saveFaqsFromRequest: DEBUG - Max posizioni da inserire: {$max} (lunghezza massima tra tutte le lingue)");
        
        // IMPORTANTE: Se $max è 0, significa che tutte le FAQ sono vuote, quindi non inserire nulla
        // Le FAQ sono già state eliminate sopra, quindi basta ritornare
        if ($max === 0) {
            error_log("saveFaqsFromRequest: Nessuna FAQ da inserire (tutti gli array sono vuoti)");
            return;
        }
        
        $sql = "INSERT INTO event_faqs (event_id, position, question, answer, question_en, answer_en, question_fr, answer_fr, question_de, answer_de, is_active, created_at)
                VALUES (:eid, :pos, :qit, :ait, :qen, :aen, :qfr, :afr, :qde, :ade, 1, NOW())";
        $stmt = $this->pdo->prepare($sql);
        $insertedCount = 0;
        error_log("saveFaqsFromRequest: DEBUG - Inizio inserimento FAQ nel DB. Max posizioni da inserire: {$max}");
        
        // IMPORTANTE: Le FAQ devono essere gestite separatamente per lingua
        // Inseriamo il numero massimo di righe (MAX tra tutte le lingue)
        // Per ogni riga, inseriamo i dati di tutte le lingue (anche se alcuni sono vuoti)
        // Quando carichiamo, fetchFaqsForLang filtra solo le FAQ che hanno contenuto per quella lingua
        for ($i=0; $i<$max; $i++) {
            // Prendi i dati per ogni lingua (se esistono, altrimenti stringa vuota)
            $qit = isset($langData['it'][$i]) ? trim($langData['it'][$i]['q'] ?? '') : '';
            $ait = isset($langData['it'][$i]) ? trim($langData['it'][$i]['a'] ?? '') : '';
            $qen = isset($langData['en'][$i]) ? trim($langData['en'][$i]['q'] ?? '') : '';
            $aen = isset($langData['en'][$i]) ? trim($langData['en'][$i]['a'] ?? '') : '';
            $qfr = isset($langData['fr'][$i]) ? trim($langData['fr'][$i]['q'] ?? '') : '';
            $afr = isset($langData['fr'][$i]) ? trim($langData['fr'][$i]['a'] ?? '') : '';
            $qde = isset($langData['de'][$i]) ? trim($langData['de'][$i]['q'] ?? '') : '';
            $ade = isset($langData['de'][$i]) ? trim($langData['de'][$i]['a'] ?? '') : '';
            
            // IMPORTANTE: Per le colonne base (question, answer), usiamo IT come fallback
            // Ma solo se IT ha contenuto, altrimenti usiamo la prima lingua disponibile
            // Questo è necessario perché le colonne base non possono essere NULL
            $baseQ = $qit !== '' ? $qit : ($qen !== '' ? $qen : ($qfr !== '' ? $qfr : ($qde !== '' ? $qde : '')));
            $baseA = $ait !== '' ? $ait : ($aen !== '' ? $aen : ($afr !== '' ? $afr : ($ade !== '' ? $ade : '')));
            
            // IMPORTANTE: Inseriamo SEMPRE la riga, anche se alcune lingue sono vuote
            // Questo permette di avere FAQ separate per lingua (es. EN può avere 8 FAQ, IT può avere 9 FAQ)
            // La condizione di inserimento è: almeno una lingua deve avere contenuto
            if ($baseQ !== '' || $baseA !== '' || $qen !== '' || $aen !== '' || $qfr !== '' || $afr !== '' || $qde !== '' || $ade !== '') {
                $stmt->execute([
                    ':eid' => $this->event_id,
                    ':pos' => $i + 1,
                    ':qit' => $baseQ,  // Colonna base (fallback IT)
                    ':ait' => $baseA,  // Colonna base (fallback IT)
                    ':qen' => $qen,    // FAQ inglese (può essere vuota)
                    ':aen' => $aen,    // FAQ inglese (può essere vuota)
                    ':qfr' => $qfr,    // FAQ francese (può essere vuota)
                    ':afr' => $afr,    // FAQ francese (può essere vuota)
                    ':qde' => $qde,    // FAQ tedesco (può essere vuota)
                    ':ade' => $ade     // FAQ tedesco (può essere vuota)
                ]);
                $insertedCount++;
                
                // DEBUG: Log dettagliato per ogni riga inserita
                $hasIt = ($qit !== '' || $ait !== '') ? 'YES' : 'NO';
                $hasEn = ($qen !== '' || $aen !== '') ? 'YES' : 'NO';
                $hasFr = ($qfr !== '' || $afr !== '') ? 'YES' : 'NO';
                $hasDe = ($qde !== '' || $ade !== '') ? 'YES' : 'NO';
                error_log("saveFaqsFromRequest: DEBUG - Inserita FAQ posizione " . ($i + 1) . " - IT: {$hasIt}, EN: {$hasEn}, FR: {$hasFr}, DE: {$hasDe}");
            } else {
                error_log("saveFaqsFromRequest: DEBUG - Saltata FAQ posizione " . ($i + 1) . " (tutte le lingue sono vuote)");
            }
        }
        
        error_log("saveFaqsFromRequest: DEBUG - Inserimento completato. Totale FAQ inserite: {$insertedCount}");
        
        // DEBUG: Verifica finale che le FAQ nel DB corrispondano a quelle inserite
        $countAfterInsert = $this->pdo->prepare("SELECT COUNT(*) as count FROM event_faqs WHERE event_id = ?");
        $countAfterInsert->execute([$this->event_id]);
        $countFinal = $countAfterInsert->fetch(PDO::FETCH_ASSOC)['count'];
        error_log("saveFaqsFromRequest: DEBUG - Verifica finale: FAQ presenti nel DB dopo inserimento: {$countFinal} (inserite: {$insertedCount})");
        
        if ($countFinal !== $insertedCount) {
            error_log("saveFaqsFromRequest: WARNING - Il numero di FAQ nel DB ({$countFinal}) non corrisponde a quelle inserite ({$insertedCount})");
        } else {
            error_log("saveFaqsFromRequest: SUCCESS - FAQ salvate correttamente nel DB. Totale: {$countFinal}");
        }
    }

    private function saveHowItWorksFromRequest($data) {
        // IMPORTANTE: Carica gli step esistenti dal database PRIMA di eliminarli
        // Questo permette di preservare gli step per le lingue che non sono presenti nel POST (autosave parziale)
        $existingHiwQuery = $this->pdo->prepare("SELECT position, title, description, title_en, description_en, title_fr, description_fr, title_de, description_de FROM event_how_it_works WHERE event_id = ? ORDER BY position ASC");
        $existingHiwQuery->execute([$this->event_id]);
        $existingHiwRows = $existingHiwQuery->fetchAll(PDO::FETCH_ASSOC);
        
        // Converti gli step esistenti in formato JSON per ogni lingua (preservando la struttura array)
        $existingHiwByLang = [
            'it' => [],
            'en' => [],
            'fr' => [],
            'de' => []
        ];
        
        // IMPORTANTE: Filtra gli step vuoti per ogni lingua quando li carichi
        // Questo è essenziale per evitare di preservare step vuoti che non dovrebbero essere mostrati
        foreach ($existingHiwRows as $row) {
            // Step in italiano (base)
            $tit = trim($row['title'] ?? '');
            $dit = trim($row['description'] ?? '');
            if (!empty($tit) || !empty($dit)) {
                $existingHiwByLang['it'][] = [
                    't' => $tit,
                    'd' => $dit
                ];
            }
            
            // Step in inglese
            $ten = trim($row['title_en'] ?? '');
            $den = trim($row['description_en'] ?? '');
            if (!empty($ten) || !empty($den)) {
                $existingHiwByLang['en'][] = [
                    't' => $ten,
                    'd' => $den
                ];
            }
            
            // Step in francese
            $tfr = trim($row['title_fr'] ?? '');
            $dfr = trim($row['description_fr'] ?? '');
            if (!empty($tfr) || !empty($dfr)) {
                $existingHiwByLang['fr'][] = [
                    't' => $tfr,
                    'd' => $dfr
                ];
            }
            
            // Step in tedesco
            $tde = trim($row['title_de'] ?? '');
            $dde = trim($row['description_de'] ?? '');
            if (!empty($tde) || !empty($dde)) {
                $existingHiwByLang['de'][] = [
                    't' => $tde,
                    'd' => $dde
                ];
            }
        }
        
        error_log("saveHowItWorksFromRequest: Step esistenti caricati - IT: " . count($existingHiwByLang['it']) . ", EN: " . count($existingHiwByLang['en']) . ", FR: " . count($existingHiwByLang['fr']) . ", DE: " . count($existingHiwByLang['de']));
        
        // DEBUG: Verifica quanti step ci sono nel DB prima di eliminarli
        $countBeforeDelete = $this->pdo->prepare("SELECT COUNT(*) as count FROM event_how_it_works WHERE event_id = ?");
        $countBeforeDelete->execute([$this->event_id]);
        $countBefore = $countBeforeDelete->fetch(PDO::FETCH_ASSOC)['count'];
        error_log("saveHowItWorksFromRequest: DEBUG - Step presenti nel DB PRIMA della eliminazione: {$countBefore}");
        
        // Cancella sempre tutti gli step esistenti per questo evento
        $deleteStmt = $this->pdo->prepare("DELETE FROM event_how_it_works WHERE event_id = ?");
        $deleteStmt->execute([$this->event_id]);
        $deletedRows = $deleteStmt->rowCount();
        error_log("saveHowItWorksFromRequest: DEBUG - Step ELIMINATI dal DB: {$deletedRows} righe per event_id: {$this->event_id}");
        
        // DEBUG: Verifica che siano stati effettivamente eliminati
        $countAfterDelete = $this->pdo->prepare("SELECT COUNT(*) as count FROM event_how_it_works WHERE event_id = ?");
        $countAfterDelete->execute([$this->event_id]);
        $countAfter = $countAfterDelete->fetch(PDO::FETCH_ASSOC)['count'];
        error_log("saveHowItWorksFromRequest: DEBUG - Step presenti nel DB DOPO la eliminazione: {$countAfter} (dovrebbe essere 0)");
        
        if ($countAfter > 0) {
            error_log("saveHowItWorksFromRequest: ERROR - Gli step NON sono stati completamente eliminati! Rimangono {$countAfter} righe nel DB");
        } else {
            error_log("saveHowItWorksFromRequest: SUCCESS - Tutti gli step sono stati eliminati dal DB con successo");
        }
        
        $languages = ['it','en','fr','de'];
        $langData = [];
        
        // IMPORTANTE: Gestisci anche array vuoti o stringhe vuote per permettere l'eliminazione
        foreach ($languages as $lang) {
            $key = 'how_it_works_' . $lang;
            if (isset($data[$key]) && strpos($key, '[') === false) {
                // Se il campo è presente (anche se vuoto), processalo
                $value = $data[$key];
                if (is_string($value) && ($value === '' || $value === '[]')) {
                    // Se è una stringa vuota o '[]', considera come array vuoto
                    $langData[$lang] = [];
                    error_log("saveHowItWorksFromRequest: Campo $key è vuoto o '[]', array vuoto");
                } else {
                    $decoded = json_decode($value, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $langData[$lang] = $decoded;
                        error_log("saveHowItWorksFromRequest: Campo $key decodificato, elementi: " . count($decoded));
                    } else {
                        $langData[$lang] = [];
                        error_log("saveHowItWorksFromRequest: Campo $key non è un JSON valido, array vuoto");
                    }
                }
            } else {
                // Se il campo non è presente nel POST, USA gli step esistenti dal database
                // Questo preserva gli step per le lingue non modificate durante l'autosave parziale
                $langData[$lang] = $existingHiwByLang[$lang] ?? [];
                error_log("saveHowItWorksFromRequest: Campo $key non presente nel POST, uso step esistenti: " . count($langData[$lang]) . " elementi");
            }
        }
        
        // DEBUG: Log degli step per ogni lingua prima del salvataggio
        error_log("saveHowItWorksFromRequest: DEBUG - Step per lingua PRIMA inserimento:");
        foreach ($languages as $lang) {
            $count = isset($langData[$lang]) ? count($langData[$lang]) : 0;
            error_log("   {$lang}: {$count} step");
        }
        
        $max = 0;
        foreach ($languages as $lang) { 
            $max = max($max, isset($langData[$lang]) ? count($langData[$lang]) : 0); 
        }
        error_log("saveHowItWorksFromRequest: DEBUG - Max posizioni da inserire: {$max} (lunghezza massima tra tutte le lingue)");
        
        if ($max === 0) {
            error_log("saveHowItWorksFromRequest: Nessuno step da inserire (tutti gli array sono vuoti)");
            return;
        }
        
        $sql = "INSERT INTO event_how_it_works (event_id, position, title, description, title_en, description_en, title_fr, description_fr, title_de, description_de, is_active, created_at)
                VALUES (:eid, :pos, :tit, :dit, :ten, :den, :tfr, :dfr, :tde, :dde, 1, NOW())";
        $stmt = $this->pdo->prepare($sql);
        $insertedCount = 0;
        error_log("saveHowItWorksFromRequest: DEBUG - Inizio inserimento step nel DB. Max posizioni da inserire: {$max}");
        
        // IMPORTANTE: Gli step devono essere gestiti separatamente per lingua
        // Inseriamo il numero massimo di righe (MAX tra tutte le lingue)
        // Per ogni riga, inseriamo i dati di tutte le lingue (anche se alcuni sono vuoti)
        // Quando carichiamo, fetchHowItWorksForLang filtra solo gli step che hanno contenuto per quella lingua
        for ($i=0; $i<$max; $i++) {
            // Prendi i dati per ogni lingua (se esistono, altrimenti stringa vuota)
            $tit = isset($langData['it'][$i]) ? trim($langData['it'][$i]['t'] ?? '') : '';
            $dit = isset($langData['it'][$i]) ? trim($langData['it'][$i]['d'] ?? '') : '';
            $ten = isset($langData['en'][$i]) ? trim($langData['en'][$i]['t'] ?? '') : '';
            $den = isset($langData['en'][$i]) ? trim($langData['en'][$i]['d'] ?? '') : '';
            $tfr = isset($langData['fr'][$i]) ? trim($langData['fr'][$i]['t'] ?? '') : '';
            $dfr = isset($langData['fr'][$i]) ? trim($langData['fr'][$i]['d'] ?? '') : '';
            $tde = isset($langData['de'][$i]) ? trim($langData['de'][$i]['t'] ?? '') : '';
            $dde = isset($langData['de'][$i]) ? trim($langData['de'][$i]['d'] ?? '') : '';
            
            // IMPORTANTE: Per le colonne base (title, description), usiamo IT come fallback
            // Ma solo se IT ha contenuto, altrimenti usiamo la prima lingua disponibile
            // Questo è necessario perché le colonne base non possono essere NULL
            $baseT = $tit !== '' ? $tit : ($ten !== '' ? $ten : ($tfr !== '' ? $tfr : ($tde !== '' ? $tde : '')));
            $baseD = $dit !== '' ? $dit : ($den !== '' ? $den : ($dfr !== '' ? $dfr : ($dde !== '' ? $dde : '')));
            
            // IMPORTANTE: Inseriamo SEMPRE la riga, anche se alcune lingue sono vuote
            // Questo permette di avere step separati per lingua (es. EN può avere 2 step, IT può avere 3 step)
            // La condizione di inserimento è: almeno una lingua deve avere contenuto
            if ($baseT !== '' || $baseD !== '' || $ten !== '' || $den !== '' || $tfr !== '' || $dfr !== '' || $tde !== '' || $dde !== '') {
                $stmt->execute([
                    ':eid' => $this->event_id,
                    ':pos' => $i + 1,
                    ':tit' => $baseT,  // Colonna base (fallback IT)
                    ':dit' => $baseD,  // Colonna base (fallback IT)
                    ':ten' => $ten,    // Step inglese (può essere vuoto)
                    ':den' => $den,    // Step inglese (può essere vuoto)
                    ':tfr' => $tfr,    // Step francese (può essere vuoto)
                    ':dfr' => $dfr,    // Step francese (può essere vuoto)
                    ':tde' => $tde,    // Step tedesco (può essere vuoto)
                    ':dde' => $dde     // Step tedesco (può essere vuoto)
                ]);
                $insertedCount++;
                
                // DEBUG: Log dettagliato per ogni riga inserita
                $hasIt = ($tit !== '' || $dit !== '') ? 'YES' : 'NO';
                $hasEn = ($ten !== '' || $den !== '') ? 'YES' : 'NO';
                $hasFr = ($tfr !== '' || $dfr !== '') ? 'YES' : 'NO';
                $hasDe = ($tde !== '' || $dde !== '') ? 'YES' : 'NO';
                error_log("saveHowItWorksFromRequest: DEBUG - Inserito step posizione " . ($i + 1) . " - IT: {$hasIt}, EN: {$hasEn}, FR: {$hasFr}, DE: {$hasDe}");
            } else {
                error_log("saveHowItWorksFromRequest: DEBUG - Saltato step posizione " . ($i + 1) . " (tutte le lingue sono vuote)");
            }
        }
        
        error_log("saveHowItWorksFromRequest: DEBUG - Inserimento completato. Totale step inseriti: {$insertedCount}");
        
        // DEBUG: Verifica finale che gli step nel DB corrispondano a quelli inseriti
        $countAfterInsert = $this->pdo->prepare("SELECT COUNT(*) as count FROM event_how_it_works WHERE event_id = ?");
        $countAfterInsert->execute([$this->event_id]);
        $countFinal = $countAfterInsert->fetch(PDO::FETCH_ASSOC)['count'];
        error_log("saveHowItWorksFromRequest: DEBUG - Verifica finale: Step presenti nel DB dopo inserimento: {$countFinal} (inseriti: {$insertedCount})");
        
        if ($countFinal !== $insertedCount) {
            error_log("saveHowItWorksFromRequest: WARNING - Il numero di step nel DB ({$countFinal}) non corrisponde a quelli inseriti ({$insertedCount})");
        } else {
            error_log("saveHowItWorksFromRequest: SUCCESS - Step salvati correttamente nel DB. Totale: {$countFinal}");
        }
    }

    private function fetchFaqsForLang($lang) {
        $sql = "SELECT question, answer, question_en, answer_en, question_fr, answer_fr, question_de, answer_de
                FROM event_faqs WHERE event_id = ? AND is_active = 1 ORDER BY position ASC, id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->event_id]);
        $rows = $stmt->fetchAll();
        $out = [];
        
        foreach ($rows as $r) {
            // IMPORTANTE: Per ogni lingua, usa SOLO i campi di quella lingua
            // NON usare fallback perché le FAQ devono essere gestite separatamente per lingua
            if ($lang === 'it') {
                $q = trim($r['question'] ?? '');
                $a = trim($r['answer'] ?? '');
            } else {
                $q = trim($r['question_' . $lang] ?? '');
                $a = trim($r['answer_' . $lang] ?? '');
            }
            
            // IMPORTANTE: Inserisci solo se la FAQ ha almeno domanda O risposta per questa lingua
            // Questo permette di avere FAQ separate per lingua (es. EN può avere 8 FAQ, IT può avere 9 FAQ)
            if (!empty($q) || !empty($a)) {
                $out[] = ['q' => $q, 'a' => $a];
            }
            // Se la FAQ è vuota per questa lingua, non la includiamo (non usiamo fallback)
        }
        
        error_log("fetchFaqsForLang: Caricate " . count($out) . " FAQ per lingua {$lang} (totale righe nel DB: " . count($rows) . ")");
        return $out;
    }

    private function fetchHowItWorksForLang($lang) {
        $sql = "SELECT title, description, title_en, description_en, title_fr, description_fr, title_de, description_de
                FROM event_how_it_works WHERE event_id = ? AND is_active = 1 ORDER BY position ASC, id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->event_id]);
        $rows = $stmt->fetchAll();
        $out = [];
        
        foreach ($rows as $r) {
            // IMPORTANTE: Per ogni lingua, usa SOLO i campi di quella lingua
            // NON usare fallback perché gli step devono essere gestiti separatamente per lingua
            if ($lang === 'it') {
                $t = trim($r['title'] ?? '');
                $d = trim($r['description'] ?? '');
            } else {
                $t = trim($r['title_' . $lang] ?? '');
                $d = trim($r['description_' . $lang] ?? '');
            }
            
            // IMPORTANTE: Inserisci solo se lo step ha almeno titolo O descrizione per questa lingua
            // Questo permette di avere step separati per lingua (es. EN può avere 2 step, IT può avere 3 step)
            if (!empty($t) || !empty($d)) {
                $out[] = ['t' => $t, 'd' => $d];
            }
            // Se lo step è vuoto per questa lingua, non lo includiamo (non usiamo fallback)
        }
        
        error_log("fetchHowItWorksForLang: Caricati " . count($out) . " step per lingua {$lang} (totale righe nel DB: " . count($rows) . ")");
        return $out;
    }

    private function fetchWhatToExpectForLang($lang) {
        $field = $lang === 'it' ? 'what_to_expect' : 'what_to_expect_' . $lang;
        $value = $this->event[$field] ?? '';
        if (empty($value)) return [];

        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            // JSON valido -> normalizza ed eventualmente splitta voci con separatori
            $normalized = [];
            foreach ($decoded as $entry) {
                $text = '';
                if (is_array($entry) && isset($entry['item'])) {
                    $text = (string)$entry['item'];
                } elseif (is_string($entry)) {
                    $text = $entry;
                }
                if ($text === '') { continue; }
                $parts = preg_split("/(\r\n|\n|\r|•|\xE2\x80\xA2|;)+/", $text);
                foreach ($parts as $part) {
                    $trimmed = trim($part);
                    if ($trimmed !== '') { $normalized[] = ['item' => $trimmed]; }
                }
            }
            return $normalized;
        }

        // Dati legacy in testo semplice: prova a splittare in righe per creare elementi multipli
        $parts = preg_split("/(\r\n|\n|\r|•|\xE2\x80\xA2|;)+/", $value);
        $items = [];
        foreach ($parts as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '') {
                $items[] = ['item' => $trimmed];
            }
        }
        // Se non siamo riusciti a splittare, ritorna comunque come singolo elemento
        return !empty($items) ? $items : [['item' => $value]];
    }

    private function fetchWhatsIncludedForLang($lang) {
        $field = $lang === 'it' ? 'whats_included' : 'whats_included_' . $lang;
        $value = $this->event[$field] ?? '';
        if (empty($value)) return [];

        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $normalized = [];
            foreach ($decoded as $entry) {
                $text = '';
                if (is_array($entry) && isset($entry['item'])) { $text = (string)$entry['item']; }
                elseif (is_string($entry)) { $text = $entry; }
                if ($text === '') { continue; }
                $parts = preg_split("/(\r\n|\n|\r|•|\xE2\x80\xA2|;)+/", $text);
                foreach ($parts as $part) {
                    $trimmed = trim($part);
                    if ($trimmed !== '') { $normalized[] = ['item' => $trimmed]; }
                }
            }
            return $normalized;
        }

        // Dati legacy in testo semplice: splitta in righe
        $parts = preg_split("/(\r\n|\n|\r|•|\xE2\x80\xA2|;)+/", $value);
        $items = [];
        foreach ($parts as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '') {
                $items[] = ['item' => $trimmed];
            }
        }
        return !empty($items) ? $items : [['item' => $value]];
    }

    private function saveWhatToExpectFromRequest($data) {
        $languages = ['it', 'en', 'fr', 'de'];
        foreach ($languages as $lang) {
            $field = 'what_to_expect_' . $lang; // nome del campo nel form (hidden/array)
            $column = ($lang === 'it') ? 'what_to_expect' : ('what_to_expect_' . $lang); // nome colonna DB
            
            // Controlla se abbiamo dati dagli input fields (array PHP) o dal campo hidden (JSON)
            $items = [];
            
            // Prima prova a prendere i dati dagli input fields (array PHP)
            if (isset($data[$field]) && is_array($data[$field])) {
                foreach ($data[$field] as $item) {
                    if (!empty($item['item'])) {
                        $items[] = ['item' => trim($item['item'])];
                    }
                }
            } 
            // Altrimenti prova dal campo hidden (JSON)
            // IMPORTANTE: Gestisci anche il caso in cui il campo è presente ma vuoto (array vuoto [])
            elseif (isset($data[$field])) {
                // Se il campo è presente, anche se è vuoto o "[]", processalo
                if (is_string($data[$field])) {
                    // Se è una stringa vuota o "[]", significa che tutti gli elementi sono stati eliminati
                    if ($data[$field] === '' || $data[$field] === '[]' || trim($data[$field]) === '[]') {
                        $items = []; // Array vuoto
                        error_log("EDIT_CONTROLLER: Campo $field vuoto o array vuoto, elimino tutti gli elementi");
                    } else {
                        // Prova a decodificare il JSON
                        try {
                            $decoded = json_decode($data[$field], true);
                            if (is_array($decoded)) {
                                foreach ($decoded as $item) {
                                    if (!empty($item['item'])) {
                                        $items[] = ['item' => trim($item['item'])];
                                    }
                                }
                            }
                        } catch (Exception $e) {
                            logError('Error parsing JSON for what_to_expect', [
                                'event_id' => $this->event_id,
                                'lang' => $lang,
                                'raw_data' => $data[$field],
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }
                // Se il campo è presente ma è una stringa vuota o "[]", significa che tutti gli elementi sono stati eliminati
                // In questo caso, $items rimane vuoto e verrà salvato come stringa vuota
            }
            
            // Salva i dati nel database (anche se vuoto, per eliminare gli elementi esistenti)
            try {
                // Converti a testo semplice, ogni elemento su una nuova riga
                $lines = array_map(function($it){ return isset($it['item']) ? trim($it['item']) : ''; }, $items);
                $lines = array_values(array_filter($lines, function($s){ return $s !== ''; }));
                $textValue = implode("\n", $lines);

                // IMPORTANTE: Salva sempre, anche se è vuoto, per eliminare gli elementi esistenti
                $sql = "UPDATE events SET {$column} = ? WHERE id = ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$textValue, $this->event_id]);
                
                logInfo('What to expect updated', [
                    'event_id' => $this->event_id, 
                    'lang' => $lang, 
                    'items_count' => count($lines),
                    'is_empty' => empty($textValue),
                    'data_preview' => mb_substr($textValue, 0, 200)
                ]);
            } catch (Exception $e) {
                logError('Error saving what to expect', [
                    'error' => $e->getMessage(), 
                    'event_id' => $this->event_id, 
                    'lang' => $lang
                ]);
            }
        }
    }

    private function saveWhatsIncludedFromRequest($data) {
        $languages = ['it', 'en', 'fr', 'de'];
        foreach ($languages as $lang) {
            $field = 'whats_included_' . $lang; // nome del campo nel form
            $column = ($lang === 'it') ? 'whats_included' : ('whats_included_' . $lang); // nome colonna DB
            
            // Controlla se abbiamo dati dagli input fields (array PHP) o dal campo hidden (JSON)
            $items = [];
            
            // Prima prova a prendere i dati dagli input fields (array PHP)
            if (isset($data[$field]) && is_array($data[$field])) {
                foreach ($data[$field] as $item) {
                    if (!empty($item['item'])) {
                        $items[] = ['item' => trim($item['item'])];
                    }
                }
            } 
            // Altrimenti prova dal campo hidden (JSON)
            // IMPORTANTE: Gestisci anche il caso in cui il campo è presente ma vuoto (array vuoto [])
            elseif (isset($data[$field])) {
                // Se il campo è presente, anche se è vuoto o "[]", processalo
                if (is_string($data[$field])) {
                    // Se è una stringa vuota, significa che tutti gli elementi sono stati eliminati
                    if ($data[$field] === '' || $data[$field] === '[]') {
                        $items = []; // Array vuoto
                        error_log("EDIT_CONTROLLER: Campo $field vuoto o array vuoto, elimino tutti gli elementi");
                    } else {
                        // Prova a decodificare il JSON
                        try {
                            $decoded = json_decode($data[$field], true);
                            if (is_array($decoded)) {
                                foreach ($decoded as $item) {
                                    if (!empty($item['item'])) {
                                        $items[] = ['item' => trim($item['item'])];
                                    }
                                }
                            }
                        } catch (Exception $e) {
                            logError('Error parsing JSON for whats_included', [
                                'event_id' => $this->event_id,
                                'lang' => $lang,
                                'raw_data' => $data[$field],
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }
                // Se il campo è presente ma è una stringa vuota o "[]", significa che tutti gli elementi sono stati eliminati
                // In questo caso, $items rimane vuoto e verrà salvato come stringa vuota
            }
            
            // Salva i dati nel database (anche se vuoto, per eliminare gli elementi esistenti)
            try {
                // Converti a testo semplice, una voce per riga
                $lines = array_map(function($it){ return isset($it['item']) ? trim($it['item']) : ''; }, $items);
                $lines = array_values(array_filter($lines, function($s){ return $s !== ''; }));
                $textValue = implode("\n", $lines);

                // IMPORTANTE: Salva sempre, anche se è vuoto, per eliminare gli elementi esistenti
                $sql = "UPDATE events SET {$column} = ? WHERE id = ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$textValue, $this->event_id]);
                
                logInfo('Whats included updated', [
                    'event_id' => $this->event_id, 
                    'lang' => $lang, 
                    'items_count' => count($lines),
                    'is_empty' => empty($textValue),
                    'data_preview' => mb_substr($textValue, 0, 200)
                ]);
            } catch (Exception $e) {
                logError('Error saving whats included', [
                    'error' => $e->getMessage(), 
                    'event_id' => $this->event_id, 
                    'lang' => $lang
                ]);
            }
        }
    }
    
    /**
     * Carica immagine
     */
    private function uploadImage() {
        try {
            if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                return ['success' => false, 'error' => 'Nessuna immagine caricata'];
            }
            
            $file = $_FILES['image'];
            
            // Valida file
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!in_array($file['type'], $allowedTypes)) {
                return ['success' => false, 'error' => 'Tipo di file non supportato'];
            }
            
            if ($file['size'] > 5 * 1024 * 1024) { // 5MB
                return ['success' => false, 'error' => 'File troppo grande (max 5MB)'];
            }
            
            // Genera nome file univoco
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'event_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
            $uploadPath = BASEPATH . '/admin/uploads/events/';
            
            // Crea directory se non esiste
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }
            
            $filepath = $uploadPath . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Aggiorna evento con nuovo percorso immagine
                $relativePath = 'admin/uploads/events/' . $filename;
                EventModel::updateEvent($this->event_id, ['image_path' => $relativePath]);
                
                logInfo('Image uploaded successfully', ['event_id' => $this->event_id, 'filename' => $filename]);
                return [
                    'success' => true, 
                    'image_path' => $relativePath,
                    'message' => 'Immagine caricata con successo'
                ];
            } else {
                return ['success' => false, 'error' => 'Errore nel caricamento del file'];
            }
            
        } catch (Exception $e) {
            logError('Error uploading image', ['error' => $e->getMessage(), 'event_id' => $this->event_id]);
            return ['success' => false, 'error' => 'Errore del server'];
        }
    }
    
    /**
     * Elimina immagine
     */
    private function deleteImage() {
        try {
            // Ottieni evento aggiornato
            $event = EventModel::getEvent($this->event_id);
            
            if ($event && $event['image_path']) {
                // Elimina file fisico
                $fullPath = BASEPATH . '/' . $event['image_path'];
                if (file_exists($fullPath)) {
                    unlink($fullPath);
                }
                
                // Aggiorna database
                EventModel::updateEvent($this->event_id, ['image_path' => null]);
                
                logInfo('Image deleted successfully', ['event_id' => $this->event_id]);
                return ['success' => true, 'message' => 'Immagine eliminata con successo'];
            } else {
                return ['success' => false, 'error' => 'Nessuna immagine da eliminare'];
            }
            
        } catch (Exception $e) {
            logError('Error deleting image', ['error' => $e->getMessage(), 'event_id' => $this->event_id]);
            return ['success' => false, 'error' => 'Errore del server'];
        }
    }

    /**
     * Carica immagine hero usando ImageManager
     */
    private function uploadHeroImage() {
        try {
            error_log('📸 UPLOAD HERO IMAGE - Inizio upload con ImageManager');
            
            if (!isset($_FILES['hero_image']) || $_FILES['hero_image']['error'] !== UPLOAD_ERR_OK) {
                error_log('❌ UPLOAD HERO IMAGE - Nessuna immagine caricata o errore: ' . ($_FILES['hero_image']['error'] ?? 'file non presente'));
                return ['success' => false, 'error' => 'Nessuna immagine caricata'];
            }
            
            $file = $_FILES['hero_image'];
            error_log('📸 UPLOAD HERO IMAGE - File ricevuto: ' . $file['name'] . ', Tipo: ' . $file['type'] . ', Dimensione: ' . $file['size']);
            
            // Inizializza ImageManager
            $imageManager = new ImageManager();
            
            // Elimina eventuali vecchie immagini hero prima di caricare la nuova
            error_log('📸 UPLOAD HERO IMAGE - Pulizia vecchie immagini hero...');
            $imageManager->deleteHeroImage($this->event_id);
            
            // Carica la nuova immagine hero
            error_log('📸 UPLOAD HERO IMAGE - Caricamento nuova immagine...');
            $result = $imageManager->uploadHeroImage($this->event_id, $file);
            
            if ($result['success']) {
                // Aggiorna il database con il nuovo percorso
                $updateResult = EventModel::updateEvent($this->event_id, ['hero_image_path' => $result['path']]);
                error_log('📸 UPLOAD HERO IMAGE - Aggiornamento database: ' . ($updateResult ? 'success' : 'failed'));
                
                logInfo('Hero image uploaded successfully with ImageManager', ['event_id' => $this->event_id, 'path' => $result['path']]);
                
                error_log('✅ UPLOAD HERO IMAGE - Upload completato con successo usando ImageManager');
                return [
                    'success' => true, 
                    'image_path' => $result['path'],
                    'message' => 'Immagine hero caricata con successo'
                ];
            } else {
                error_log('❌ UPLOAD HERO IMAGE - Errore ImageManager: ' . $result['error']);
                return ['success' => false, 'error' => $result['error']];
            }
            
        } catch (Exception $e) {
            error_log('❌ UPLOAD HERO IMAGE - Exception: ' . $e->getMessage());
            error_log('   Trace: ' . $e->getTraceAsString());
            logError('Error uploading hero image with ImageManager', ['error' => $e->getMessage(), 'event_id' => $this->event_id]);
            return ['success' => false, 'error' => 'Errore del server: ' . $e->getMessage()];
        }
    }

    /**
     * Elimina immagine hero usando ImageManager
     */
    private function deleteHeroImage() {
        try {
            error_log('🗑️ DELETE HERO IMAGE - Inizio eliminazione con ImageManager');
            
            // Inizializza ImageManager
            $imageManager = new ImageManager();
            
            // Elimina l'immagine hero usando ImageManager
            $result = $imageManager->deleteHeroImage($this->event_id);
            
            if ($result['success']) {
                // Aggiorna database
                EventModel::updateEvent($this->event_id, ['hero_image_path' => null]);
                
                logInfo('Hero image deleted successfully with ImageManager', ['event_id' => $this->event_id]);
                error_log('✅ DELETE HERO IMAGE - Immagine hero eliminata con successo usando ImageManager');
                return ['success' => true, 'message' => 'Immagine hero eliminata con successo'];
            } else {
                error_log('⚠️ DELETE HERO IMAGE - Nessuna immagine hero da eliminare');
                return ['success' => false, 'error' => 'Nessuna immagine hero da eliminare'];
            }
            
        } catch (Exception $e) {
            error_log('❌ DELETE HERO IMAGE - Exception: ' . $e->getMessage());
            logError('Error deleting hero image with ImageManager', ['error' => $e->getMessage(), 'event_id' => $this->event_id]);
            return ['success' => false, 'error' => 'Errore del server: ' . $e->getMessage()];
        }
    }
    
    /**
     * Renderizza la pagina di modifica
     */
    public function renderEditPage() {
        $this->renderHeader();
        $this->renderMainContent();
        $this->renderFooter();
    }
    
    /**
     * Renderizza header
     */
    private function renderHeader() {
        ?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifica Evento - <?= htmlspecialchars($this->event['title']) ?> | Josetta Saffirio</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <?php
        $adminCssPath = BASEPATH . '/admin/assets/css/admin-main.css';
        $editCssPath  = BASEPATH . '/admin/assets/css/edit-event.css';
        $adminCssVer  = is_file($adminCssPath) ? filemtime($adminCssPath) : time();
        $editCssVer   = is_file($editCssPath) ? filemtime($editCssPath) : time();
    ?>
    <link rel="stylesheet" href="../../assets/css/admin-main.css?v=<?= $adminCssVer ?>">
    <link rel="stylesheet" href="../../assets/css/edit-event.css?v=<?= $editCssVer ?>">
    
    <style>
        .edit-form { max-width: 800px; margin: 0 auto; }
        .form-section { background: white; border-radius: 12px; padding: 24px; margin-bottom: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .form-section h3 { color: #4C1D95; font-size: 18px; font-weight: 600; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 6px; }
        .form-input { width: 100%; padding: 12px 16px; border: 2px solid #E5E7EB; border-radius: 8px; font-size: 14px; transition: all 0.3s ease; }
        .form-input:focus { outline: none; border-color: #8B5CF6; box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1); }
        .form-textarea { min-height: 120px; resize: vertical; }
        .form-select { background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e"); background-position: right 12px center; background-repeat: no-repeat; background-size: 16px; padding-right: 40px; }
        
        /* Feedback visivo per autosave */
        .form-input.saving { box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.3); border-color: #FBBF24; }
        .form-input.saved { box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.3); border-color: #22C55E; }
        .form-input.error { box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.3); border-color: #EF4444; }
        .form-textarea.saving { box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.3); border-color: #FBBF24; }
        .form-textarea.saved { box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.3); border-color: #22C55E; }
        .form-textarea.error { box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.3); border-color: #EF4444; }
        .form-select.saving { box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.3); border-color: #FBBF24; }
        .form-select.saved { box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.3); border-color: #22C55E; }
        .form-select.error { box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.3); border-color: #EF4444; }
        
        /* Feedback per checkbox e radio */
        input[type="checkbox"].saving, input[type="radio"].saving { 
            box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.3); 
            outline: 2px solid #FBBF24; 
            outline-offset: 2px;
        }
        input[type="checkbox"].saved, input[type="radio"].saved { 
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.3); 
            outline: 2px solid #22C55E; 
            outline-offset: 2px;
        }
        input[type="checkbox"].error, input[type="radio"].error { 
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.3); 
            outline: 2px solid #EF4444; 
            outline-offset: 2px;
        }
        .btn { padding: 12px 24px; border-radius: 8px; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; border: none; cursor: pointer; }
        .btn-primary { background: #8B5CF6; color: white; }
        .btn-primary:hover { background: #7C3AED; }
        .btn-secondary { background: #6B7280; color: white; }
        .btn-secondary:hover { background: #4B5563; }
        .btn-danger { background: #EF4444; color: white; }
        .btn-danger:hover { background: #DC2626; }
        .image-preview { max-width: 200px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #D1FAE5; color: #065F46; border: 1px solid #A7F3D0; }
        .alert-error { background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5; }
        .loading { opacity: 0.6; pointer-events: none; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Header -->
        <header class="bg-white shadow-sm border-b">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center py-4">
                    <div class="flex items-center space-x-4">
                        <a href="../../calendar.php" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-arrow-left text-xl"></i>
                        </a>
                        <h1 class="text-2xl font-bold text-gray-900">
                            Modifica Evento
                        </h1>
                    </div>
                    <div class="flex items-center space-x-4">
                        <span class="text-sm text-gray-500">
                            ID: <?= $this->event_id ?>
                        </span>
                    </div>
                </div>
            </div>
        </header>
        <?php
    }
    
    /**
     * Renderizza contenuto principale
     */
    private function renderMainContent() {
        ?>
        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="edit-form pb-24">
                <!-- Alert per messaggi -->
                <div id="alert-container"></div>
                
                <form id="edit-event-form" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_event">
                    <input type="hidden" name="event_id" value="<?= $this->event_id ?>">
                    <?php
                        // Lingue disponibili per l'evento (default: it)
                        $languages = ['it'];
                        if (!empty($this->event['languages'])) {
                            $decoded = json_decode($this->event['languages'], true);
                            if (is_array($decoded) && !empty($decoded)) {
                                $languages = $decoded;
                            }
                        }
                        if (!in_array('it', $languages)) { array_unshift($languages, 'it'); }
                        $languages = array_values(array_unique($languages));
                    ?>
                    
                    <!-- Sezione Informazioni Base -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-info-circle text-purple-600"></i>
                            Informazioni Base
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="form-label" for="title">Titolo Evento *</label>
                            <input type="text" id="title" name="title" class="form-input" 
                                   value="<?= htmlspecialchars($this->event['title']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="slug">Slug URL</label>
                                <input type="text" id="slug" name="slug" class="form-input" 
                                       value="<?= htmlspecialchars($this->event['slug'] ?? '') ?>" placeholder="auto-generato">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="experience_type">Tipo Esperienza</label>
                            <select id="experience_type" name="experience_type" class="form-input form-select">
                                <option value="degustazione" <?= $this->event['experience_type'] === 'degustazione' ? 'selected' : '' ?>>Degustazione</option>
                                <option value="visita" <?= $this->event['experience_type'] === 'visita' ? 'selected' : '' ?>>Visita</option>
                                <option value="vendemmia" <?= $this->event['experience_type'] === 'vendemmia' ? 'selected' : '' ?>>Vendemmia</option>
                                <option value="cena" <?= $this->event['experience_type'] === 'cena' ? 'selected' : '' ?>>Cena</option>
                                <option value="corso" <?= $this->event['experience_type'] === 'corso' ? 'selected' : '' ?>>Corso</option>
                            </select>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="form-group">
                                <label class="form-label" for="duration_hours">Durata (ore)</label>
                                <input type="number" id="duration_hours" name="duration_hours" class="form-input" 
                                       value="<?= $this->event['duration_hours'] ?>" min="0.5" step="0.5">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="capacity">Capacità Massima</label>
                                <input type="number" id="capacity" name="capacity" class="form-input" 
                                       value="<?= $this->event['capacity'] ?>" min="1">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="duration">Durata (minuti)</label>
                                <input type="number" id="duration" name="duration" class="form-input" 
                                       value="<?= $this->event['duration'] ?? 120 ?>" min="1">
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="form-group">
                                <label class="form-label" for="min_guests">Minimo Partecipanti</label>
                                <input type="number" id="min_guests" name="min_guests" class="form-input" 
                                       value="<?= $this->event['min_guests'] ?>" min="1">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="max_guests">Massimo Partecipanti</label>
                                <input type="number" id="max_guests" name="max_guests" class="form-input" 
                                       value="<?= $this->event['max_guests'] ?>" min="1">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sezione Titoli e Slogan -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-heading text-purple-600"></i>
                            Titoli e Slogan
                        </h3>
                        
                        <!-- Tabs lingue per titoli -->
                        <div class="border-b border-gray-200 mb-4">
                            <nav class="flex space-x-6" id="title-lang-tabs">
                                <?php foreach ($languages as $idx => $lang): 
                                    $labelMap = ['it' => 'Italiano', 'en' => 'English', 'fr' => 'Français', 'de' => 'Deutsch'];
                                    $label = $labelMap[$lang] ?? strtoupper($lang);
                                    $active = $idx === 0;
                                ?>
                                    <button type="button" class="title-lang-tab pb-2 <?php echo $active ? 'text-purple-600 border-b-2 border-purple-600' : 'text-gray-500'; ?>" data-lang="<?= $lang ?>" data-active="<?= $active ? 'true' : 'false' ?>">
                                        <?= $label ?>
                                    </button>
                                <?php endforeach; ?>
                            </nav>
                        </div>

                        <?php foreach ($languages as $idx => $lang): ?>
                        <div class="title-lang-pane" data-lang="<?= $lang ?>" style="display: <?= $idx === 0 ? 'block' : 'none' ?>;">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="form-group">
                                    <label class="form-label" for="title_<?= $lang ?>"><?= $lang === 'it' ? 'Titolo' : 'Title' ?></label>
                                    <input type="text" id="title_<?= $lang ?>" name="title_<?= $lang ?>" class="form-input" 
                                           value="<?= htmlspecialchars($lang === 'it' ? ($this->event['title'] ?? '') : ($this->event['title_' . $lang] ?? '')) ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="subtitle_<?= $lang ?>"><?= $lang === 'it' ? 'Sottotitolo' : 'Subtitle' ?></label>
                                    <input type="text" id="subtitle_<?= $lang ?>" name="subtitle_<?= $lang ?>" class="form-input" 
                                           value="<?= htmlspecialchars($lang === 'it' ? ($this->event['subtitle'] ?? '') : ($this->event['subtitle_' . $lang] ?? '')) ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="slogan_<?= $lang ?>"><?= $lang === 'it' ? 'Slogan' : 'Slogan' ?></label>
                                <textarea id="slogan_<?= $lang ?>" name="slogan_<?= $lang ?>" class="form-input form-textarea" rows="2"><?= htmlspecialchars($lang === 'it' ? ($this->event['slogan'] ?? '') : ($this->event['slogan_' . $lang] ?? '')) ?></textarea>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Sezione Descrizione -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-align-left text-purple-600"></i>
                            Descrizione
                        </h3>
                        
                        <!-- Tabs lingue per descrizioni -->
                        <div class="border-b border-gray-200 mb-4">
                            <nav class="flex space-x-6" id="desc-lang-tabs">
                                <?php foreach ($languages as $idx => $lang): 
                                    $labelMap = ['it' => 'Italiano', 'en' => 'English', 'fr' => 'Français', 'de' => 'Deutsch'];
                                    $label = $labelMap[$lang] ?? strtoupper($lang);
                                    $active = $idx === 0;
                                ?>
                                    <button type="button" class="desc-lang-tab pb-2 <?php echo $active ? 'text-purple-600 border-b-2 border-purple-600' : 'text-gray-500'; ?>" data-lang="<?= $lang ?>" data-active="<?= $active ? 'true' : 'false' ?>">
                                        <?= $label ?>
                                    </button>
                                <?php endforeach; ?>
                            </nav>
                        </div>

                        <?php foreach ($languages as $idx => $lang): ?>
                        <div class="desc-lang-pane" data-lang="<?= $lang ?>" style="display: <?= $idx === 0 ? 'block' : 'none' ?>;">
                        <div class="form-group">
                                <label class="form-label" for="description_<?= $lang ?>"><?= $lang === 'it' ? 'Descrizione Completa' : 'Full Description' ?></label>
                                <textarea id="description_<?= $lang ?>" name="description_<?= $lang ?>" class="form-input form-textarea"><?= htmlspecialchars($lang === 'it' ? ($this->event['description'] ?? '') : ($this->event['description_' . $lang] ?? '')) ?></textarea>
                        </div>
                        
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Sezione Cosa Aspettarsi e Cosa Include -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-list-check text-purple-600"></i>
                            Cosa Aspettarsi e Cosa Include
                        </h3>
                        
                        <!-- Tabs lingue -->
                        <div class="border-b border-gray-200 mb-4">
                            <nav class="flex space-x-6" id="expect-lang-tabs">
                                <?php foreach ($languages as $idx => $lang): 
                                    $labelMap = ['it' => 'Italiano', 'en' => 'English', 'fr' => 'Français', 'de' => 'Deutsch'];
                                    $label = $labelMap[$lang] ?? strtoupper($lang);
                                    $active = $idx === 0;
                                ?>
                                    <button type="button" class="expect-lang-tab pb-2 <?php echo $active ? 'text-purple-600 border-b-2 border-purple-600' : 'text-gray-500'; ?>" data-lang="<?= $lang ?>" data-active="<?= $active ? 'true' : 'false' ?>">
                                        <?= $label ?>
                                    </button>
                                <?php endforeach; ?>
                            </nav>
                        </div>

                        <?php foreach ($languages as $idx => $lang): 
                            // Prefill What to expect
                            $expectRows = $this->fetchWhatToExpectForLang($lang);
                            $expectJson = json_encode($expectRows, JSON_UNESCAPED_UNICODE);
                            if (empty($expectRows)) { $expectRows = [['item' => '']]; }
                            // Prefill What's included
                            $includedRows = $this->fetchWhatsIncludedForLang($lang);
                            $includedJson = json_encode($includedRows, JSON_UNESCAPED_UNICODE);
                            if (empty($includedRows)) { $includedRows = [['item' => '']]; }
                        ?>
                        <div class="expect-lang-pane" data-lang="<?= $lang ?>" style="display: <?= $idx === 0 ? 'block' : 'none' ?>;">
                            <div class="mb-6">
                                <h4 class="text-gray-800 font-semibold mb-2">🎯 Cosa aspettarsi</h4>
                                <div id="what_to_expect_<?= $lang ?>_container">
                                    <?php foreach ($expectRows as $i => $item): ?>
                                        <div class="expect-item flex items-center space-x-2 mb-2" data-index="<?= $i ?>">
                                            <input type="text" class="form-input flex-1" name="what_to_expect_<?= $lang ?>[<?= $i ?>][item]" placeholder="Elemento" value="<?= htmlspecialchars($item['item'] ?? '') ?>">
                                            <button type="button" class="remove-expect-btn btn btn-danger"><i class="fas fa-trash"></i></button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="add-expect-btn btn btn-secondary" data-list="what_to_expect_<?= $lang ?>"><i class="fas fa-plus"></i> Aggiungi elemento</button>
                                <input type="hidden" id="what_to_expect_<?= $lang ?>" name="what_to_expect_<?= $lang ?>" value='<?= htmlspecialchars($expectJson, ENT_QUOTES) ?>'>
                            </div>

                            <div class="mb-2">
                                <h4 class="text-gray-800 font-semibold mb-2">✅ Cosa include</h4>
                                <div id="whats_included_<?= $lang ?>_container">
                                    <?php foreach ($includedRows as $i => $item): ?>
                                        <div class="included-item flex items-center space-x-2 mb-2" data-index="<?= $i ?>">
                                            <input type="text" class="form-input flex-1" name="whats_included_<?= $lang ?>[<?= $i ?>][item]" placeholder="Elemento" value="<?= htmlspecialchars($item['item'] ?? '') ?>">
                                            <button type="button" class="remove-included-btn btn btn-danger"><i class="fas fa-trash"></i></button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="add-included-btn btn btn-secondary" data-list="whats_included_<?= $lang ?>"><i class="fas fa-plus"></i> Aggiungi elemento</button>
                                <input type="hidden" id="whats_included_<?= $lang ?>" name="whats_included_<?= $lang ?>" value='<?= htmlspecialchars($includedJson, ENT_QUOTES) ?>'>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Sezione Prezzi -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-euro-sign text-purple-600"></i>
                            Prezzi e Tariffe
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div class="form-group">
                                <label class="form-label" for="price">Prezzo Adulti (€)</label>
                                <input type="number" id="price" name="price" class="form-input" 
                                       value="<?= $this->event['price'] ?>" min="0" step="0.01">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="baby_price">Prezzo 0-4 anni (€)</label>
                                <input type="number" id="baby_price" name="baby_price" class="form-input" 
                                       value="<?= $this->event['baby_price'] ?? '' ?>" min="0" step="0.01">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="child_price">Prezzo 5-8 anni (€)</label>
                                <input type="number" id="child_price" name="child_price" class="form-input" 
                                       value="<?= $this->event['child_price'] ?? '' ?>" min="0" step="0.01">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="teen_price">Prezzo 9-17 anni (€)</label>
                                <input type="number" id="teen_price" name="teen_price" class="form-input" 
                                       value="<?= $this->event['teen_price'] ?? '' ?>" min="0" step="0.01">
                            </div>
                        </div>
                        
                    </div>

                    
                    <!-- Sezione Impostazioni Avanzate -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-cog text-purple-600"></i>
                            Impostazioni Avanzate
                        </h3>
                        
                        <!-- Campi nascosti: Luogo, Anticipo Prenotazione, Tipo Evento, Template Email, Note Interne, Etichette Personalizzate -->
                        <input type="hidden" id="location" name="location" value="<?= htmlspecialchars($this->event['location'] ?? '') ?>">
                        <input type="hidden" id="booking_cutoff_hours" name="booking_cutoff_hours" value="<?= $this->event['booking_cutoff_hours'] ?? 2 ?>">
                        <input type="hidden" id="type" name="type" value="<?= htmlspecialchars($this->event['type'] ?? 'public') ?>">
                        <input type="hidden" id="email_template" name="email_template" value="<?= htmlspecialchars($this->event['email_template'] ?? 'classico') ?>">
                        <input type="hidden" id="notes" name="notes" value="<?= htmlspecialchars($this->event['notes'] ?? '') ?>">
                        <input type="hidden" id="custom_labels" name="custom_labels" value="<?= htmlspecialchars($this->event['custom_labels'] ?? '') ?>">
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="form-group">
                                <label class="form-label" for="is_active">Stato</label>
                                <select id="is_active" name="is_active" class="form-input form-select">
                                    <option value="1" <?= $this->event['is_active'] ? 'selected' : '' ?>>Attivo</option>
                                    <option value="0" <?= !$this->event['is_active'] ? 'selected' : '' ?>>Inattivo</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="is_hidden">Visibilità</label>
                                <select id="is_hidden" name="is_hidden" class="form-input form-select">
                                    <option value="0" <?= !$this->event['is_hidden'] ? 'selected' : '' ?>>Visibile</option>
                                    <option value="1" <?= $this->event['is_hidden'] ? 'selected' : '' ?>>Nascosto</option>
                                </select>
                            </div>
                            
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="form-group">
                                <label class="form-label" for="accepts_realtime">Accetta Prenotazioni Realtime</label>
                                <select id="accepts_realtime" name="accepts_realtime" class="form-input form-select">
                                    <option value="0" <?= !$this->event['accepts_realtime'] ? 'selected' : '' ?>>No</option>
                                    <option value="1" <?= $this->event['accepts_realtime'] ? 'selected' : '' ?>>Sì</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="form-group">
                                <label class="form-label" for="send_reminder_email">Invia promemoria 24h prima</label>
                                <select id="send_reminder_email" name="send_reminder_email" class="form-input form-select">
                                    <option value="0" <?= empty($this->event['send_reminder_email']) ? 'selected' : '' ?>>No</option>
                                    <option value="1" <?= !empty($this->event['send_reminder_email']) ? 'selected' : '' ?>>Sì</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="reminder_hours_before">Ore prima del promemoria</label>
                                <input type="number" id="reminder_hours_before" name="reminder_hours_before" class="form-input" min="1" value="<?= (int)($this->event['reminder_hours_before'] ?? 24) ?>">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                            <div class="form-group">
                                <label class="form-label" for="send_followup_email">Invia follow-up 48h dopo</label>
                                <select id="send_followup_email" name="send_followup_email" class="form-input form-select">
                                    <option value="0" <?= empty($this->event['send_followup_email']) ? 'selected' : '' ?>>No</option>
                                    <option value="1" <?= !empty($this->event['send_followup_email']) ? 'selected' : '' ?>>Sì</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="followup_hours_after">Ore dopo l'esperienza (follow-up)</label>
                                <input type="number" id="followup_hours_after" name="followup_hours_after" class="form-input" min="1" value="<?= (int)($this->event['followup_hours_after'] ?? 48) ?>">
                            </div>
                        </div>
                        
                    </div>
                    
                    <!-- Sezione Extra -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-plus-circle text-purple-600"></i>
                            Extra
                        </h3>

                        <?php
                        // Assicura schema e seed (con fallback se i metodi non esistono)
                        if (method_exists('EventModel', 'seedDefaultExtrasIfEmpty')) {
                            EventModel::seedDefaultExtrasIfEmpty();
                            $allExtras = EventModel::getAllExtras();
                            $selectedExtras = EventModel::getEventExtras($this->event_id);
                        } else {
                            // Fallback: crea tabelle se mancanti e seed minimale
                            try {
                                $this->pdo->exec("CREATE TABLE IF NOT EXISTS extras (
                                    id INT AUTO_INCREMENT PRIMARY KEY,
                                    slug VARCHAR(100) UNIQUE,
                                    name_it VARCHAR(255) NOT NULL,
                                    name_en VARCHAR(255) DEFAULT NULL,
                                    is_active TINYINT(1) DEFAULT 1,
                                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                                    updated_at DATETIME DEFAULT NULL
                                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                                $this->pdo->exec("CREATE TABLE IF NOT EXISTS event_extras (
                                    id INT AUTO_INCREMENT PRIMARY KEY,
                                    event_id INT NOT NULL,
                                    extra_id INT NOT NULL,
                                    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                                    max_quantity INT NOT NULL DEFAULT 1,
                                    is_active TINYINT(1) NOT NULL DEFAULT 1,
                                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                                    updated_at DATETIME DEFAULT NULL,
                                    UNIQUE KEY uniq_event_extra (event_id, extra_id)
                                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                                // Seed base se tabella vuota
                                $count = $this->pdo->query("SELECT COUNT(*) AS c FROM extras")->fetch(PDO::FETCH_ASSOC);
                                if ((int)($count['c'] ?? 0) === 0) {
                                    $defaults = [
                                        'Bambini 0-6','Bambini da 7-14','Bambina da 4 a 8','Bambini da 0 a 3','Ragazzi da 8 a 17 anni','Bambini',
                                        'Pranzo in Cantina per 2 persone','Tagliere affettati e formaggi','Bambini da 4 a 12 anni','Bambini da 0 a 3 anni','Ragazzi da 9 a 17',
                                        'Ragazzi dai 13 ai 17 anni','Cena per 2 persone','Menu Bambino','Cena per 1 persona','Bambini da 0 a 11 anni','Ragazzi da 12 a 16 anni',
                                        'Brunch Ragazzi 4-17','Brunch Bambini 0-3 anni','Cena adottanti per 2','Bambini fino a 12 anni','Pranzo in cantina 2 NO ADOTT','pranzo 5-10','pranzo 11-18','Test drive'
                                    ];
                                    $stmt = $this->pdo->prepare("INSERT INTO extras (slug, name_it, is_active) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE name_it=VALUES(name_it), is_active=VALUES(is_active)");
                                    foreach ($defaults as $name) {
                                        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i','-', $name), '-'));
                                        $stmt->execute([$slug, $name]);
                                    }
                                }
                            } catch (Exception $e) { /* ignore */ }
                            // Carica dati con SQL diretto
                            $allExtras = $this->pdo->query("SELECT * FROM extras WHERE is_active = 1 ORDER BY name_it ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                            $selectedExtras = $this->pdo->query("SELECT ee.*, ex.name_it, ex.slug FROM event_extras ee JOIN extras ex ON ex.id = ee.extra_id WHERE ee.event_id = {$this->event_id} AND ee.is_active = 1 ORDER BY ex.name_it ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                        }
                        $selectedById = [];
                        foreach ($selectedExtras as $ex) { $selectedById[(int)$ex['extra_id']] = $ex; }
                        ?>

                        <div class="grid grid-cols-1 gap-4">
                            <div class="text-sm text-gray-600">Seleziona uno o più extra fra quelli disponibili e imposta prezzo e quantità massima per questo evento.</div>
                            <div class="flex flex-wrap gap-2" id="extras-chip-container">
                                <?php foreach ($allExtras as $ex):
                                    $isActive = isset($selectedById[$ex['id']]);
                                ?>
                                    <button type="button" class="px-3 py-1 rounded-full border text-sm <?php echo $isActive ? 'bg-purple-100 border-purple-300 text-purple-800' : 'bg-gray-100 border-gray-300 text-gray-700'; ?> extra-chip" data-extra-id="<?= (int)$ex['id'] ?>">
                                        <?= htmlspecialchars($ex['name_it']) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>

                            <div id="extras-config-list" class="space-y-3 mt-3">
                                <?php foreach ($selectedById as $extraId => $conf): ?>
                                    <div class="p-3 border rounded-lg extra-config" data-extra-id="<?= (int)$extraId ?>">
                                        <div class="font-medium mb-2"><?php echo htmlspecialchars($conf['name_it'] ?? 'Extra'); ?></div>
                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                            <div>
                                                <label class="form-label">Prezzo (€)</label>
                                                <input type="number" step="0.01" min="0" class="form-input extra-price" value="<?= number_format((float)$conf['price'], 2, '.', '') ?>">
                                            </div>
                                            <div>
                                                <label class="form-label">Quantità massima</label>
                                                <input type="number" min="0" class="form-input extra-maxqty" value="<?= (int)$conf['max_quantity'] ?>">
                                            </div>
                                            <div class="flex items-end">
                                                <button type="button" class="btn btn-danger remove-extra-config w-full"><i class="fas fa-trash"></i> Rimuovi</button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <input type="hidden" id="event_extras_payload" name="event_extras_payload" value="<?= htmlspecialchars(json_encode(array_values(array_map(function($r){return ['extra_id'=>(int)$r['extra_id'],'price'=>(float)$r['price'],'max_quantity'=>(int)$r['max_quantity'],'is_active'=>1];}, $selectedExtras)), JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
                    </div>

                    <!-- Sezione Testi Avanzati (FAQ & Come funziona) -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-language text-purple-600"></i>
                            Contenuti multilingua: FAQ e Come funziona
                        </h3>

                        <!-- Tabs lingue -->
                        <div class="border-b border-gray-200 mb-4">
                            <nav class="flex space-x-6" id="lang-tabs">
                                <?php foreach ($languages as $idx => $lang): 
                                    $labelMap = ['it' => 'Italiano', 'en' => 'English', 'fr' => 'Français', 'de' => 'Deutsch'];
                                    $label = $labelMap[$lang] ?? strtoupper($lang);
                                    $active = $idx === 0;
                                ?>
                                    <button type="button" class="lang-tab pb-2 <?php echo $active ? 'text-purple-600 border-b-2 border-purple-600' : 'text-gray-500'; ?>" data-lang="<?= $lang ?>" data-active="<?= $active ? 'true' : 'false' ?>">
                                        <?= $label ?>
                                    </button>
                                <?php endforeach; ?>
                            </nav>
                        </div>

                        <?php foreach ($languages as $idx => $lang): 
                            // Prefill FAQ
                            $faqsRows = $this->fetchFaqsForLang($lang);
                            $faqsJson = json_encode($faqsRows, JSON_UNESCAPED_UNICODE);
                            if (empty($faqsRows)) { $faqsRows = [['q' => '', 'a' => '']]; }
                            // Prefill How it works
                            $hiwRows = $this->fetchHowItWorksForLang($lang);
                            $hiwJson = json_encode($hiwRows, JSON_UNESCAPED_UNICODE);
                            if (empty($hiwRows)) { $hiwRows = [['t' => '', 'd' => '']]; }
                        ?>
                        <div class="lang-pane" data-lang="<?= $lang ?>" style="display: <?= $idx === 0 ? 'block' : 'none' ?>;">
                            <!-- FAQ -->
                            <div class="mb-6">
                                <h4 class="text-gray-800 font-semibold mb-2">❓ Domande frequenti (FAQ)</h4>
                                <div id="faqs_<?= $lang ?>_container">
                                    <?php foreach ($faqsRows as $i => $item): ?>
                                        <div class="faq-item flex flex-col md:flex-row md:items-start md:space-x-2 mb-3" data-index="<?= $i ?>">
                                            <div class="flex-1 mb-2 md:mb-0">
                                                <input type="text" class="form-input" name="faqs_<?= $lang ?>[<?= $i ?>][q]" placeholder="Domanda" value="<?= htmlspecialchars($item['q'] ?? '') ?>">
                                            </div>
                                            <div class="flex-1 md:mr-2">
                                                <textarea class="form-input form-textarea" rows="2" name="faqs_<?= $lang ?>[<?= $i ?>][a]" placeholder="Risposta"><?= htmlspecialchars($item['a'] ?? '') ?></textarea>
                                            </div>
                                            <button type="button" class="remove-faq-btn btn btn-danger"><i class="fas fa-trash"></i></button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="add-faq-btn btn btn-secondary" data-list="faqs_<?= $lang ?>"><i class="fas fa-plus"></i> Aggiungi FAQ</button>
                                <input type="hidden" id="faqs_<?= $lang ?>" name="faqs_<?= $lang ?>" value='<?= htmlspecialchars($faqsJson, ENT_QUOTES) ?>'>
                            </div>

                            <!-- Come funziona -->
                            <div class="mb-2">
                                <h4 class="text-gray-800 font-semibold mb-2">🧭 Come funziona</h4>
                                <div id="how_it_works_<?= $lang ?>_container">
                                    <?php foreach ($hiwRows as $i => $item): ?>
                                        <div class="hiw-item flex flex-col md:flex-row md:items-start md:space-x-2 mb-3" data-index="<?= $i ?>">
                                            <div class="flex-1 mb-2 md:mb-0">
                                                <input type="text" class="form-input" name="how_it_works_<?= $lang ?>[<?= $i ?>][t]" placeholder="Titolo" value="<?= htmlspecialchars($item['t'] ?? '') ?>">
                                            </div>
                                            <div class="flex-1 md:mr-2">
                                                <textarea class="form-input form-textarea" rows="2" name="how_it_works_<?= $lang ?>[<?= $i ?>][d]" placeholder="Descrizione"><?= htmlspecialchars($item['d'] ?? '') ?></textarea>
                                            </div>
                                            <button type="button" class="remove-hiw-btn btn btn-danger"><i class="fas fa-trash"></i></button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="add-hiw-btn btn btn-secondary" data-list="how_it_works_<?= $lang ?>"><i class="fas fa-plus"></i> Aggiungi step</button>
                                <input type="hidden" id="how_it_works_<?= $lang ?>" name="how_it_works_<?= $lang ?>" value='<?= htmlspecialchars($hiwJson, ENT_QUOTES) ?>'>
                            </div>

                            <!-- Info Extra -->
                            <div class="mb-6">
                                <h4 class="text-gray-800 font-semibold mb-2">ℹ️ Info Extra</h4>
                                <div class="form-group">
                                    <div class="flex items-center mb-2">
                                        <label class="flex items-center cursor-pointer">
                                            <input 
                                                type="checkbox" 
                                                id="extra_info_visible_<?= $lang ?>" 
                                                name="extra_info_visible_<?= $lang ?>"
                                                class="form-checkbox mr-2"
                                                <?= !empty($this->event['extra_info' . ($lang !== 'it' ? '_' . $lang : '')]) ? 'checked' : '' ?>
                                            >
                                            <span class="text-sm text-gray-700">
                                                <?= $lang === 'en' ? 'Visible' : 'Visibile' ?>
                                            </span>
                                        </label>
                                    </div>
                                    <textarea 
                                        id="extra_info_<?= $lang ?>" 
                                        name="extra_info_<?= $lang ?>" 
                                        class="form-input form-textarea extra-info-textarea" 
                                        rows="4" 
                                        placeholder="<?= $lang === 'en' ? 'Additional information to display above the booking section...' : 'Informazioni aggiuntive da mostrare sopra il box di prenotazione...' ?>"
                                    ><?= htmlspecialchars($this->event['extra_info' . ($lang !== 'it' ? '_' . $lang : '')] ?? '') ?></textarea>
                                    <p class="text-sm text-gray-500 mt-1">
                                        <?= $lang === 'en' ? 'This content will appear in a box above the booking section' : 'Questo contenuto apparirà in un box sopra la sezione di prenotazione' ?>
                                    </p>
                                    <div id="extra_info_text_<?= $lang ?>_status" class="text-sm font-medium mt-2" style="display: none;">
                                        <span id="extra_info_text_<?= $lang ?>_message"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Sezione Immagini -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-image text-purple-600"></i>
                            Immagini Evento
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Immagine Principale -->
                            <div class="border border-gray-200 rounded-lg p-4 bg-white">
                                <h4 class="text-gray-800 font-semibold mb-4 text-lg">🖼️ Immagine Principale</h4>
                                
                                <!-- Immagine Attuale - Sempre visibile -->
                                <div class="form-group mb-4">
                                    <label class="form-label font-medium text-gray-700 mb-2 block">Immagine Attuale</label>
                                    <div id="current_image_container" class="border border-gray-300 rounded-lg p-3 bg-gray-50 min-h-[200px] flex items-center justify-center">
                                        <?php 
                                        $currentImagePath = $this->event['image_path'] ?? null;
                                        if ($currentImagePath && file_exists(BASEPATH . '/' . $currentImagePath)): 
                                            // Costruisci percorso corretto
                                            $imageUrl = '/' . ltrim($currentImagePath, '/');
                                            // Aggiungi cache busting per forzare il ricaricamento
                                            $fullImagePath = BASEPATH . '/' . ltrim($currentImagePath, '/');
                                            if (file_exists($fullImagePath)) {
                                                $imageUrl .= '?v=' . filemtime($fullImagePath);
                                            } else {
                                                $imageUrl .= '?v=' . time();
                                            }
                                        ?>
                                            <div class="text-center">
                                                <img src="<?= htmlspecialchars($imageUrl) ?>" alt="Immagine evento" id="current_image_display" class="max-w-full max-h-[300px] object-contain rounded-lg shadow-sm" style="display: block;">
                                                <button type="button" id="delete-image-btn" class="btn btn-danger mt-3">
                                    <i class="fas fa-trash"></i>
                                                    Elimina Immagine
                                </button>
                            </div>
                                        <?php else: ?>
                                            <div class="text-center text-gray-400 py-8">
                                                <i class="fas fa-image text-4xl mb-2"></i>
                                                <p class="text-sm">Nessuna immagine caricata</p>
                        </div>
                        <?php endif; ?>
                                    </div>
                    </div>
                    
                                <!-- Sezione Caricamento Nuova Immagine -->
                                <div class="border-t border-gray-200 pt-4">
                                    <label class="form-label font-medium text-gray-700 mb-2 block">Carica Nuova Immagine</label>
                                    <input type="file" id="event_image" name="image" class="form-input mb-2" accept="image/jpeg,image/jpg,image/png,image/webp">
                                    <p class="text-xs text-gray-500 mb-3">Formati supportati: JPG, PNG, WebP. Dimensione massima: 5MB</p>
                                    
                                    <!-- Preview nuova immagine -->
                                    <div id="event_image_preview_container" class="form-group" style="display: none;">
                                        <label class="form-label text-sm font-medium text-gray-600 mb-2 block">Anteprima Nuova Immagine</label>
                                        <div class="mb-3 border border-gray-300 rounded-lg p-3 bg-gray-50">
                                            <img id="event_image_preview" src="" alt="Anteprima immagine" class="max-w-full max-h-[200px] object-contain rounded-lg mx-auto" style="display: block;">
                                        </div>
                                        <div class="flex gap-2">
                                            <button type="button" id="save-event-image-btn" class="btn btn-primary flex-1">
                                                <i class="fas fa-save"></i>
                                                Salva Immagine
                                            </button>
                                            <button type="button" id="cancel-event-image-btn" class="btn btn-secondary">
                                                Annulla
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                </div>
                                
                            <!-- Immagine Hero -->
                            <div class="border border-gray-200 rounded-lg p-4 bg-white">
                                <h4 class="text-gray-800 font-semibold mb-4 text-lg">🌟 Immagine Hero</h4>
                                
                                <!-- Immagine Hero Attuale - Sempre visibile -->
                                <div class="form-group mb-4">
                                    <label class="form-label font-medium text-gray-700 mb-2 block">Immagine Hero Attuale</label>
                                    <div id="current_hero_image_container" class="border border-gray-300 rounded-lg p-3 bg-gray-50 min-h-[200px] flex items-center justify-center">
                                        <?php 
                                        $currentHeroImagePath = $this->event['hero_image_path'] ?? null;
                                        if ($currentHeroImagePath && file_exists(BASEPATH . '/' . $currentHeroImagePath)): 
                                            // Costruisci percorso corretto
                                            $heroImageUrl = '/' . ltrim($currentHeroImagePath, '/');
                                            // Aggiungi cache busting per forzare il ricaricamento
                                            $fullHeroImagePath = BASEPATH . '/' . ltrim($currentHeroImagePath, '/');
                                            if (file_exists($fullHeroImagePath)) {
                                                $heroImageUrl .= '?v=' . filemtime($fullHeroImagePath);
                                            } else {
                                                $heroImageUrl .= '?v=' . time();
                                            }
                                        ?>
                                            <div class="text-center">
                                                <img src="<?= htmlspecialchars($heroImageUrl) ?>" alt="Immagine hero" id="current_hero_image_display" class="max-w-full max-h-[300px] object-contain rounded-lg shadow-sm" style="display: block;">
                                                <button type="button" id="delete-hero-image-btn" class="btn btn-danger mt-3">
                                            <i class="fas fa-trash"></i>
                                                    Elimina Immagine Hero
                                        </button>
                                    </div>
                                        <?php else: ?>
                                            <div class="text-center text-gray-400 py-8">
                                                <i class="fas fa-image text-4xl mb-2"></i>
                                                <p class="text-sm">Nessuna immagine hero caricata</p>
                                </div>
                                <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Sezione Caricamento Nuova Immagine Hero -->
                                <div class="border-t border-gray-200 pt-4">
                                    <label class="form-label font-medium text-gray-700 mb-2 block">Carica Nuova Immagine Hero</label>
                                    <input type="file" id="hero_image" name="hero_image" class="form-input mb-2" accept="image/jpeg,image/jpg,image/png,image/webp">
                                    <p class="text-xs text-gray-500 mb-3">Formati supportati: JPG, PNG, WebP. Dimensione massima: 5MB</p>
                                    
                                    <!-- Preview nuova immagine hero -->
                                    <div id="hero_image_preview_container" class="form-group" style="display: none;">
                                        <label class="form-label text-sm font-medium text-gray-600 mb-2 block">Anteprima Nuova Immagine Hero</label>
                                        <div class="mb-3 border border-gray-300 rounded-lg p-3 bg-gray-50">
                                            <img id="hero_image_preview" src="" alt="Anteprima immagine hero" class="max-w-full max-h-[200px] object-contain rounded-lg mx-auto" style="display: block;">
                                        </div>
                                        <div class="flex gap-2">
                                            <button type="button" id="save-hero-image-btn" class="btn btn-primary flex-1">
                                                <i class="fas fa-save"></i>
                                                Salva Immagine Hero
                                            </button>
                                            <button type="button" id="cancel-hero-image-btn" class="btn btn-secondary">
                                                Annulla
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sticky Bar in basso -->
                    <div class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 px-4 py-3 z-50">
                        <div class="max-w-7xl mx-auto flex justify-between items-center">
                            <div class="flex items-center space-x-4">
                            <a href="../../calendar.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                                Annulla
                            </a>
                                <span class="text-sm text-gray-500">
                                    ID: <?= $this->event_id ?>
                                </span>
                            </div>
                            
                            <div class="flex space-x-4">
                                <button type="button" id="preview-btn" class="btn btn-secondary">
                                    <i class="fas fa-eye"></i>
                                    Anteprima
                                </button>
                                <button type="submit" class="btn btn-primary" id="manual-save-btn" title="Salva manualmente (l'autosave salva automaticamente)">
                                    <i class="fas fa-save"></i>
                                    Salva Manuale
                                    <span id="autosave-status" style="margin-left: 10px; font-size: 12px; opacity: 0.7; font-weight: normal;">✓ Autosave Attivo</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </main>
        <?php
    }
    
    /**
     * Renderizza footer
     */
    private function renderFooter() {
        ?>
        </div>
        
        <!-- JavaScript -->
        <?php $adminJsPath = BASEPATH . '/admin/assets/js/admin-main.js'; $adminJsVer = is_file($adminJsPath) ? filemtime($adminJsPath) : time(); ?>
        <script src="../../assets/js/admin-main.js?v=<?= $adminJsVer ?>"></script>
        <script>
            // Variabili globali per memorizzare i file selezionati
            let selectedEventImageFile = null;
            let selectedHeroImageFile = null;
            
            document.addEventListener('DOMContentLoaded', function() {
                // Gestione form submit (mantenuto come backup, ma l'autosave gestisce tutto)
                const form = document.getElementById('edit-event-form');
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    // Salva manualmente tutti i campi
                    submitForm();
                });
                
                // Gestione eliminazione immagine
                const deleteImageBtn = document.getElementById('delete-image-btn');
                if (deleteImageBtn) {
                    deleteImageBtn.addEventListener('click', function() {
                        if (confirm('Sei sicuro di voler eliminare l\'immagine?')) {
                            deleteImage();
                        }
                    });
                }
                
                // Gestione selezione immagine principale
                const imageInput = document.getElementById('event_image');
                const eventImagePreview = document.getElementById('event_image_preview');
                const eventImagePreviewContainer = document.getElementById('event_image_preview_container');
                const saveEventImageBtn = document.getElementById('save-event-image-btn');
                const cancelEventImageBtn = document.getElementById('cancel-event-image-btn');
                
                if (imageInput) {
                    imageInput.addEventListener('change', function() {
                        if (this.files.length > 0) {
                            selectedEventImageFile = this.files[0];
                            
                            // Mostra preview
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                eventImagePreview.src = e.target.result;
                                eventImagePreviewContainer.style.display = 'block';
                            };
                            reader.readAsDataURL(selectedEventImageFile);
                        }
                    });
                }
                
                // Gestione salvataggio immagine principale
                if (saveEventImageBtn) {
                    saveEventImageBtn.addEventListener('click', function() {
                        if (selectedEventImageFile) {
                            uploadImage(selectedEventImageFile);
                        }
                    });
                }
                
                // Gestione annullamento immagine principale
                if (cancelEventImageBtn) {
                    cancelEventImageBtn.addEventListener('click', function() {
                        selectedEventImageFile = null;
                        eventImagePreviewContainer.style.display = 'none';
                        eventImagePreview.src = '';
                        if (imageInput) {
                            imageInput.value = '';
                        }
                    });
                }

                // Gestione eliminazione immagine hero
                const deleteHeroImageBtn = document.getElementById('delete-hero-image-btn');
                if (deleteHeroImageBtn) {
                    deleteHeroImageBtn.addEventListener('click', function() {
                        if (confirm('Sei sicuro di voler eliminare l\'immagine hero?')) {
                            deleteHeroImage();
                        }
                    });
                }
                
                // Gestione selezione immagine hero
                const heroImageInput = document.getElementById('hero_image');
                const heroImagePreview = document.getElementById('hero_image_preview');
                const heroImagePreviewContainer = document.getElementById('hero_image_preview_container');
                const saveHeroImageBtn = document.getElementById('save-hero-image-btn');
                const cancelHeroImageBtn = document.getElementById('cancel-hero-image-btn');
                
                if (heroImageInput) {
                    heroImageInput.addEventListener('change', function() {
                        if (this.files.length > 0) {
                            selectedHeroImageFile = this.files[0];
                            
                            // Mostra preview
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                heroImagePreview.src = e.target.result;
                                heroImagePreviewContainer.style.display = 'block';
                            };
                            reader.readAsDataURL(selectedHeroImageFile);
                        }
                    });
                }
                
                // Gestione salvataggio immagine hero
                if (saveHeroImageBtn) {
                    saveHeroImageBtn.addEventListener('click', function() {
                        if (selectedHeroImageFile) {
                            uploadHeroImage(selectedHeroImageFile);
                        }
                    });
                }
                
                // Gestione annullamento immagine hero
                if (cancelHeroImageBtn) {
                    cancelHeroImageBtn.addEventListener('click', function() {
                        selectedHeroImageFile = null;
                        heroImagePreviewContainer.style.display = 'none';
                        heroImagePreview.src = '';
                        if (heroImageInput) {
                            heroImageInput.value = '';
                        }
                    });
                }
                
                // Gestione pulsante Anteprima
                const previewBtn = document.getElementById('preview-btn');
                if (previewBtn) {
                    previewBtn.addEventListener('click', function() {
                        const eventId = <?= $this->event_id ?>;
                        if (eventId) {
                            // Apri la pagina di anteprima in una nuova tab
                            // Usa l'URL pubblico dell'esperienza con parametro preview per bypassare controlli
                            // Il file esperienza.php si trova in public/, quindi dobbiamo usare il percorso assoluto
                            const previewUrl = '<?php echo BASE_URL; ?>/esperienza.php?id=' + eventId + '&preview=1';
                            window.open(previewUrl, '_blank');
                        } else {
                            alert('ID evento non valido');
                        }
                    });
                }
                
                // Inizializza autosave
                initAutosave();
            });

            // ===== Extras UI logic =====
            const extrasChipContainer = document.getElementById('extras-chip-container');
            const extrasConfigList = document.getElementById('extras-config-list');
            const extrasPayload = document.getElementById('event_extras_payload');

            function syncExtrasPayload() {
                const rows = Array.from(extrasConfigList.querySelectorAll('.extra-config'));
                const data = rows.map(row => ({
                    extra_id: parseInt(row.dataset.extraId),
                    price: parseFloat(row.querySelector('.extra-price').value || '0'),
                    max_quantity: parseInt(row.querySelector('.extra-maxqty').value || '0'),
                    is_active: 1,
                }));
                extrasPayload.value = JSON.stringify(data);
            }

            function addExtraConfig(extraId, label){
                // Avoid duplicates
                if (extrasConfigList.querySelector(`.extra-config[data-extra-id="${extraId}"]`)) return;
                const wrapper = document.createElement('div');
                wrapper.className = 'p-3 border rounded-lg extra-config';
                wrapper.dataset.extraId = String(extraId);
                wrapper.innerHTML = `
                    <div class="font-medium mb-2">${label}</div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="form-label">Prezzo (€)</label>
                            <input type="number" step="0.01" min="0" class="form-input extra-price" value="0.00">
                        </div>
                        <div>
                            <label class="form-label">Quantità massima</label>
                            <input type="number" min="0" class="form-input extra-maxqty" value="1">
                        </div>
                        <div class="flex items-end">
                            <button type="button" class="btn btn-danger remove-extra-config w-full"><i class="fas fa-trash"></i> Rimuovi</button>
                        </div>
                    </div>`;
                extrasConfigList.appendChild(wrapper);
                syncExtrasPayload();
            }

            extrasChipContainer?.addEventListener('click', function(e){
                const btn = e.target.closest('.extra-chip');
                if (!btn) return;
                const id = parseInt(btn.dataset.extraId);
                const label = btn.textContent.trim();
                btn.classList.toggle('bg-purple-100');
                btn.classList.toggle('border-purple-300');
                btn.classList.toggle('text-purple-800');
                btn.classList.toggle('bg-gray-100');
                btn.classList.toggle('border-gray-300');
                btn.classList.toggle('text-gray-700');
                if (btn.classList.contains('text-purple-800')) {
                    addExtraConfig(id, label);
                    // IMPORTANTE: Attiva autosave quando si aggiunge un extra
                    if (extrasPayload && typeof autosaveField === 'function') {
                        setTimeout(() => {
                            autosaveField(extrasPayload);
                        }, 300);
                    }
                } else {
                    const row = extrasConfigList.querySelector(`.extra-config[data-extra-id="${id}"]`);
                    if (row) row.remove();
                    syncExtrasPayload();
                    // IMPORTANTE: Attiva autosave quando si rimuove un extra dal chip
                    if (extrasPayload && typeof autosaveField === 'function') {
                        setTimeout(() => {
                            autosaveField(extrasPayload);
                        }, 300);
                    }
                }
            });

            extrasConfigList?.addEventListener('input', function(e){
                if (e.target.closest('.extra-config')) { 
                    syncExtrasPayload();
                    // IMPORTANTE: Attiva autosave per salvare immediatamente le modifiche agli extra
                    if (extrasPayload && typeof autosaveField === 'function') {
                        setTimeout(() => {
                            autosaveField(extrasPayload);
                        }, 300);
                    }
                }
            });
            extrasConfigList?.addEventListener('click', function(e){
                if (e.target.closest('.remove-extra-config')) {
                    const row = e.target.closest('.extra-config');
                    const id = parseInt(row.dataset.extraId);
                    row.remove();
                    const chip = extrasChipContainer.querySelector(`.extra-chip[data-extra-id="${id}"]`);
                    if (chip) {
                        chip.classList.remove('bg-purple-100','border-purple-300','text-purple-800');
                        chip.classList.add('bg-gray-100','border-gray-300','text-gray-700');
                    }
                    syncExtrasPayload();
                    // IMPORTANTE: Attiva autosave per salvare immediatamente la rimozione
                    if (extrasPayload && typeof autosaveField === 'function') {
                        setTimeout(() => {
                            autosaveField(extrasPayload);
                        }, 300);
                    }
                }
            });

            // Gestione tabs lingue per FAQ e Come funziona
            const langTabs = document.querySelectorAll('.lang-tab');
            const langPanes = document.querySelectorAll('.lang-pane');
            langTabs.forEach(tab => {
                tab.addEventListener('click', function(){
                    const lang = this.dataset.lang;
                    langTabs.forEach(t => { t.classList.remove('text-purple-600','border-purple-600','border-b-2'); t.classList.add('text-gray-500'); });
                    this.classList.add('text-purple-600','border-purple-600','border-b-2');
                    langPanes.forEach(p => { p.style.display = (p.dataset.lang === lang) ? 'block' : 'none'; });
                });
            });

            // Gestione tabs titoli
            const titleLangTabs = document.querySelectorAll('.title-lang-tab');
            const titleLangPanes = document.querySelectorAll('.title-lang-pane');
            titleLangTabs.forEach(tab => {
                tab.addEventListener('click', function(){
                    const lang = this.dataset.lang;
                    titleLangTabs.forEach(t => { t.classList.remove('text-purple-600','border-purple-600','border-b-2'); t.classList.add('text-gray-500'); });
                    this.classList.add('text-purple-600','border-purple-600','border-b-2');
                    titleLangPanes.forEach(p => { p.style.display = (p.dataset.lang === lang) ? 'block' : 'none'; });
                });
            });

            // Gestione tabs descrizioni
            const descLangTabs = document.querySelectorAll('.desc-lang-tab');
            const descLangPanes = document.querySelectorAll('.desc-lang-pane');
            descLangTabs.forEach(tab => {
                tab.addEventListener('click', function(){
                    const lang = this.dataset.lang;
                    descLangTabs.forEach(t => { t.classList.remove('text-purple-600','border-purple-600','border-b-2'); t.classList.add('text-gray-500'); });
                    this.classList.add('text-purple-600','border-purple-600','border-b-2');
                    descLangPanes.forEach(p => { p.style.display = (p.dataset.lang === lang) ? 'block' : 'none'; });
                });
            });

            // Gestione tabs cosa aspettarsi
            const expectLangTabs = document.querySelectorAll('.expect-lang-tab');
            const expectLangPanes = document.querySelectorAll('.expect-lang-pane');
            expectLangTabs.forEach(tab => {
                tab.addEventListener('click', function(){
                    const lang = this.dataset.lang;
                    expectLangTabs.forEach(t => { t.classList.remove('text-purple-600','border-purple-600','border-b-2'); t.classList.add('text-gray-500'); });
                    this.classList.add('text-purple-600','border-purple-600','border-b-2');
                    expectLangPanes.forEach(p => { p.style.display = (p.dataset.lang === lang) ? 'block' : 'none'; });
                });
            });

            // FAQ dinamiche
            document.querySelectorAll('.add-faq-btn').forEach(btn => {
                btn.addEventListener('click', function(){
                    const base = this.dataset.list; // faqs_it
                    const container = document.getElementById(base + '_container');
                    const index = container.querySelectorAll('.faq-item').length;
                    const wrapper = document.createElement('div');
                    wrapper.className = 'faq-item flex flex-col md:flex-row md:items-start md:space-x-2 mb-3';
                    wrapper.dataset.index = index;
                    wrapper.innerHTML = `
                        <div class="flex-1 mb-2 md:mb-0">
                            <input type="text" class="form-input" name="${base}[${index}][q]" placeholder="Domanda">
                        </div>
                        <div class="flex-1 md:mr-2">
                            <textarea class="form-input form-textarea" rows="2" name="${base}[${index}][a]" placeholder="Risposta"></textarea>
                        </div>
                        <button type="button" class="remove-faq-btn btn btn-danger"><i class="fas fa-trash"></i></button>`;
                    container.appendChild(wrapper);
                    updateFaqHidden(base);
                    wrapper.querySelector('.remove-faq-btn').addEventListener('click', function(){ wrapper.remove(); updateFaqHidden(base); });
                });
            });

            document.addEventListener('click', function(e){
                // IMPORTANTE: Usa closest() per gestire i click anche sull'icona dentro il pulsante
                const removeFaqBtn = e.target.closest('.remove-faq-btn');
                if (removeFaqBtn) {
                    const item = removeFaqBtn.closest('.faq-item');
                    if (item) {
                        const base = item.parentElement.id.replace('_container','');
                        const itemsBefore = item.parentElement.querySelectorAll('.faq-item').length;
                        
                        // DEBUG: Ottieni la FAQ che verrà rimossa
                        const questionInput = item.querySelector('input[name*="[q]"]');
                        const answerTextarea = item.querySelector('textarea[name*="[a]"]');
                        const questionText = questionInput ? questionInput.value : '';
                        const answerText = answerTextarea ? answerTextarea.value : '';
                        
                        // Rimuovi l'elemento dal DOM
                        item.remove();
                        
                        // IMPORTANTE: Aspetta che il DOM sia aggiornato prima di aggiornare il campo hidden
                        setTimeout(() => {
                            updateFaqHidden(base);
                            
                            // IMPORTANTE: Attiva autosave per salvare immediatamente la modifica
                            const hiddenField = document.getElementById(base);
                            if (hiddenField) {
                                // Forza l'autosave manualmente
                                autosaveField(hiddenField);
                            }
                        }, 50);
                    }
                }
                
                const removeHiwBtn = e.target.closest('.remove-hiw-btn');
                if (removeHiwBtn) {
                    const item = removeHiwBtn.closest('.hiw-item');
                    if (item) {
                        const base = item.parentElement.id.replace('_container','');
                        item.remove();
                        updateHiwHidden(base);
                    }
                }
                
                const removeExpectBtn = e.target.closest('.remove-expect-btn');
                if (removeExpectBtn) {
                    const item = removeExpectBtn.closest('.expect-item');
                    if (item) {
                        const base = item.parentElement.id.replace('_container','');
                        console.log('Rimozione elemento expect, campo:', base, 'Elementi prima:', item.parentElement.querySelectorAll('.expect-item').length);
                        
                        // Rimuovi l'elemento dal DOM
                        item.remove();
                        
                        // IMPORTANTE: Aspetta che il DOM sia aggiornato prima di aggiornare il campo hidden
                        setTimeout(() => {
                            updateExpectHidden(base);
                            
                            // IMPORTANTE: Attiva autosave per salvare immediatamente la modifica
                            const hiddenField = document.getElementById(base);
                            if (hiddenField) {
                                // Forza l'autosave manualmente
                                autosaveField(hiddenField);
                            }
                        }, 50);
                    }
                }
                
                const removeIncludedBtn = e.target.closest('.remove-included-btn');
                if (removeIncludedBtn) {
                    const item = removeIncludedBtn.closest('.included-item');
                    if (item) {
                        const base = item.parentElement.id.replace('_container','');
                        console.log('Rimozione elemento included, campo:', base, 'Elementi prima:', item.parentElement.querySelectorAll('.included-item').length);
                        
                        // Rimuovi l'elemento dal DOM
                        item.remove();
                        
                        // IMPORTANTE: Aspetta che il DOM sia aggiornato prima di aggiornare il campo hidden
                        setTimeout(() => {
                            updateIncludedHidden(base);
                            
                            // IMPORTANTE: Attiva autosave per salvare immediatamente la modifica
                            const hiddenField = document.getElementById(base);
                            if (hiddenField) {
                                // Forza l'autosave manualmente
                                autosaveField(hiddenField);
                            }
                        }, 50);
                    }
                }
            });

            document.addEventListener('input', function(e){
                const name = e.target.name || '';
                if (name.startsWith('faqs_') && (name.endsWith('[q]') || name.endsWith('[a]'))) {
                    const base = name.substring(0, name.indexOf('['));
                    updateFaqHidden(base);
                }
                if (name.startsWith('how_it_works_') && (name.endsWith('[t]') || name.endsWith('[d]'))) {
                    const base = name.substring(0, name.indexOf('['));
                    updateHiwHidden(base);
                }
                if (name.startsWith('what_to_expect_') && name.endsWith('[item]')) {
                    const base = name.substring(0, name.indexOf('['));
                    updateExpectHidden(base);
                }
                if (name.startsWith('whats_included_') && name.endsWith('[item]')) {
                    const base = name.substring(0, name.indexOf('['));
                    updateIncludedHidden(base);
                }
            });

            function updateFaqHidden(base) {
                const container = document.getElementById(base + '_container');
                if (!container) {
                    return;
                }
                const rows = container.querySelectorAll('.faq-item');
                const data = [];
                rows.forEach((row, index) => {
                    const q = row.querySelector(`input[name^="${base}"][name$="[q]"]`);
                    const a = row.querySelector(`textarea[name^="${base}"][name$="[a]"]`);
                    const qVal = (q && q.value) ? q.value.trim() : '';
                    const aVal = (a && a.value) ? a.value.trim() : '';
                    if (qVal !== '' || aVal !== '') { 
                        data.push({q: qVal, a: aVal});
                    }
                });
                const hiddenField = document.getElementById(base);
                if (hiddenField) {
                    const jsonValue = JSON.stringify(data);
                    hiddenField.value = jsonValue;
                    
                    // IMPORTANTE: Se l'array è vuoto, assicurati che il valore sia "[]" (non stringa vuota)
                    if (data.length === 0) {
                        hiddenField.value = '[]';
                    }
                }
            }

            // HOW IT WORKS dinamico
            document.querySelectorAll('.add-hiw-btn').forEach(btn => {
                btn.addEventListener('click', function(){
                    const base = this.dataset.list; // how_it_works_it
                    const container = document.getElementById(base + '_container');
                    const index = container.querySelectorAll('.hiw-item').length;
                    const wrapper = document.createElement('div');
                    wrapper.className = 'hiw-item flex flex-col md:flex-row md:items-start md:space-x-2 mb-3';
                    wrapper.dataset.index = index;
                    wrapper.innerHTML = `
                        <div class="flex-1 mb-2 md:mb-0">
                            <input type="text" class="form-input" name="${base}[${index}][t]" placeholder="Titolo">
                        </div>
                        <div class="flex-1 md:mr-2">
                            <textarea class="form-input form-textarea" rows="2" name="${base}[${index}][d]" placeholder="Descrizione"></textarea>
                        </div>
                        <button type="button" class="remove-hiw-btn btn btn-danger"><i class="fas fa-trash"></i></button>`;
                    container.appendChild(wrapper);
                    updateHiwHidden(base);
                });
            });

            // COSA ASPETTARSI dinamico
            document.querySelectorAll('.add-expect-btn').forEach(btn => {
                btn.addEventListener('click', function(){
                    const base = this.dataset.list; // what_to_expect_it
                    const container = document.getElementById(base + '_container');
                    const index = container.querySelectorAll('.expect-item').length;
                    const wrapper = document.createElement('div');
                    wrapper.className = 'expect-item flex items-center space-x-2 mb-2';
                    wrapper.dataset.index = index;
                    wrapper.innerHTML = `
                        <input type="text" class="form-input flex-1" name="${base}[${index}][item]" placeholder="Elemento">
                        <button type="button" class="remove-expect-btn btn btn-danger"><i class="fas fa-trash"></i></button>`;
                    container.appendChild(wrapper);
                    updateExpectHidden(base);
                });
            });

            // COSA INCLUDE dinamico
            document.querySelectorAll('.add-included-btn').forEach(btn => {
                btn.addEventListener('click', function(){
                    const base = this.dataset.list; // whats_included_it
                    const container = document.getElementById(base + '_container');
                    const index = container.querySelectorAll('.included-item').length;
                    const wrapper = document.createElement('div');
                    wrapper.className = 'included-item flex items-center space-x-2 mb-2';
                    wrapper.dataset.index = index;
                    wrapper.innerHTML = `
                        <input type="text" class="form-input flex-1" name="${base}[${index}][item]" placeholder="Elemento">
                        <button type="button" class="remove-included-btn btn btn-danger"><i class="fas fa-trash"></i></button>`;
                    container.appendChild(wrapper);
                    updateIncludedHidden(base);
                });
            });

            function updateHiwHidden(base) {
                const container = document.getElementById(base + '_container');
                const rows = container.querySelectorAll('.hiw-item');
                const data = [];
                rows.forEach(row => {
                    const t = row.querySelector(`input[name^="${base}"][name$="[t]"]`);
                    const d = row.querySelector(`textarea[name^="${base}"][name$="[d]"]`);
                    const tVal = (t && t.value) ? t.value.trim() : '';
                    const dVal = (d && d.value) ? d.value.trim() : '';
                    if (tVal !== '' || dVal !== '') { data.push({t: tVal, d: dVal}); }
                });
                document.getElementById(base).value = JSON.stringify(data);
            }

            function updateExpectHidden(base) {
                const container = document.getElementById(base + '_container');
                if (!container) {
                    console.error('updateExpectHidden: Container non trovato per:', base);
                    return;
                }
                const rows = container.querySelectorAll('.expect-item');
                const data = [];
                rows.forEach((row, index) => {
                    const item = row.querySelector(`input[name^="${base}"][name$="[item]"]`);
                    const itemVal = (item && item.value) ? item.value.trim() : '';
                    if (itemVal !== '') { 
                        data.push({item: itemVal});
                    } else {
                    }
                });
                // IMPORTANTE: Salva sempre, anche se l'array è vuoto ([]), per permettere l'eliminazione di tutti gli elementi
                const hiddenField = document.getElementById(base);
                if (hiddenField) {
                    const jsonValue = JSON.stringify(data);
                    hiddenField.value = jsonValue;
                    
                    // IMPORTANTE: Se l'array è vuoto, assicurati che il valore sia "[]" (non stringa vuota)
                    if (data.length === 0) {
                        hiddenField.value = '[]';
                    }
                } else {
                    console.error('updateExpectHidden: Campo hidden non trovato per:', base);
                }
            }

            function updateIncludedHidden(base) {
                const container = document.getElementById(base + '_container');
                if (!container) {
                    console.error('updateIncludedHidden: Container non trovato per:', base);
                    return;
                }
                const rows = container.querySelectorAll('.included-item');
                const data = [];
                rows.forEach((row, index) => {
                    const item = row.querySelector(`input[name^="${base}"][name$="[item]"]`);
                    const itemVal = (item && item.value) ? item.value.trim() : '';
                    if (itemVal !== '') { 
                        data.push({item: itemVal});
                    }
                });
                // IMPORTANTE: Salva sempre, anche se l'array è vuoto ([]), per permettere l'eliminazione di tutti gli elementi
                const hiddenField = document.getElementById(base);
                if (hiddenField) {
                    const jsonValue = JSON.stringify(data);
                    hiddenField.value = jsonValue;
                    
                    // IMPORTANTE: Se l'array è vuoto, assicurati che il valore sia "[]" (non stringa vuota)
                    if (data.length === 0) {
                        hiddenField.value = '[]';
                    }
                }
            }
            
            // Funzione submit form
            async function submitForm() {
                const form = document.getElementById('edit-event-form');
                // Sincronizza SEMPRE gli hidden prima di leggere i dati del form
                const langs = Array.from(document.querySelectorAll('.title-lang-pane'))
                    .map(p => p.getAttribute('data-lang'))
                    .filter(Boolean);
                langs.forEach(lang => {
                    if (document.getElementById('faqs_' + lang)) {
                        updateFaqHidden('faqs_' + lang);
                    }
                    if (document.getElementById('how_it_works_' + lang)) {
                        updateHiwHidden('how_it_works_' + lang);
                    }
                    if (document.getElementById('what_to_expect_' + lang)) {
                        updateExpectHidden('what_to_expect_' + lang);
                    }
                    if (document.getElementById('whats_included_' + lang)) {
                        updateIncludedHidden('whats_included_' + lang);
                    }
                });

                // IMPORTANTE: Rimuovi i campi individuali dinamici e usa solo i campi hidden JSON
                const allFormData = new FormData(form);
                const formData = new FormData();
                
                // IMPORTANTE: Rimuovi i campi individuali dinamici (es. faqs_en[0][q], faqs_en[0][a])
                // e usa solo i campi hidden JSON (es. faqs_en) per evitare conflitti
                const dynamicFieldPrefixes = ['faqs_', 'how_it_works_', 'what_to_expect_', 'whats_included_'];
                
                for (let [key, value] of allFormData.entries()) {
                    // Controlla se è un campo individuale dinamico (es. faqs_en[0][q])
                    let isDynamicField = false;
                    for (const prefix of dynamicFieldPrefixes) {
                        if (key.startsWith(prefix) && (key.includes('[') || key.includes(']'))) {
                            // Se esiste già il campo hidden JSON corrispondente, salta questo campo individuale
                            const baseField = key.substring(0, key.indexOf('['));
                            if (allFormData.has(baseField)) {
                                isDynamicField = true;
                                break;
                            }
                        }
                    }
                    
                    // Se non è un campo dinamico individuale, aggiungilo
                    if (!isDynamicField) {
                        formData.append(key, value);
                    }
                }
                
                // Include extras payload
                if (extrasPayload) { formData.set('event_extras_payload', extrasPayload.value); }
                
                // Debug: log dei dati che stiamo inviando
                console.log('Form data being sent (filtrato):');
                for (let pair of formData.entries()) {
                    console.log(pair[0] + ': ' + pair[1]);
                }
                
                try {
                    showLoading(true);
                    
                    const response = await fetch('', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        showAlert('Evento aggiornato con successo!', 'success');
                    } else {
                        showAlert(result.error || 'Errore nell\'aggiornamento', 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showAlert('Errore di connessione', 'error');
                } finally {
                    showLoading(false);
                }
            }
            
            // Sistema di autosave con feedback visivo
            const autosaveTimers = new Map();
            const eventId = <?= $this->event_id ?>;
            
            // Funzione per mostrare feedback visivo
            function showFieldFeedback(field, status) {
                // Rimuovi tutte le classi di stato
                field.classList.remove('saving', 'saved', 'error');
                
                // Aggiungi la classe appropriata
                if (status === 'saving') {
                    field.classList.add('saving');
                } else if (status === 'saved') {
                    field.classList.add('saved');
                    // Rimuovi dopo 2 secondi
                    setTimeout(() => {
                        field.classList.remove('saved');
                    }, 2000);
                } else if (status === 'error') {
                    field.classList.add('error');
                    // Rimuovi dopo 3 secondi
                    setTimeout(() => {
                        field.classList.remove('error');
                    }, 3000);
                }
            }
            
            // Funzione autosave per un singolo campo
            async function autosaveField(field) {
                const fieldName = field.name || field.id;
                if (!fieldName || fieldName === 'action' || fieldName === 'event_id') {
                    return;
                }
                
                // Mostra feedback "salvataggio in corso"
                showFieldFeedback(field, 'saving');
                
                // Prepara i dati da inviare
                const form = document.getElementById('edit-event-form');
                const formData = new FormData();
                formData.append('action', 'update_event');
                formData.append('event_id', eventId);
                
                // IMPORTANTE: Sincronizza SEMPRE gli hidden fields per tutti i campi dinamici
                // Questo assicura che i dati dinamici siano aggiornati prima del salvataggio
                const langs = Array.from(document.querySelectorAll('.title-lang-pane'))
                    .map(p => p.getAttribute('data-lang'))
                    .filter(Boolean);
                
                // Sincronizza SEMPRE tutti gli hidden fields, non solo per i campi specifici
                langs.forEach(lang => {
                    if (document.getElementById('faqs_' + lang)) {
                        updateFaqHidden('faqs_' + lang);
                    }
                    if (document.getElementById('how_it_works_' + lang)) {
                        updateHiwHidden('how_it_works_' + lang);
                    }
                    if (document.getElementById('what_to_expect_' + lang)) {
                        updateExpectHidden('what_to_expect_' + lang);
                    }
                    if (document.getElementById('whats_included_' + lang)) {
                        updateIncludedHidden('whats_included_' + lang);
                    }
                });
                
                // IMPORTANTE: Sincronizza sempre anche il payload degli extra
                if (typeof syncExtrasPayload === 'function' && extrasPayload) {
                    syncExtrasPayload();
                }
                
                // Se il campo modificato è un campo dinamico, sincronizza specificamente quello
                if (fieldName.includes('faqs_') || fieldName.includes('how_it_works_') || 
                    fieldName.includes('what_to_expect_') || fieldName.includes('whats_included_')) {
                    // Estrai la lingua dal nome del campo
                    const langMatch = fieldName.match(/_([it|en|fr|de]+)(\[|$)/);
                    if (langMatch) {
                        const lang = langMatch[1];
                        if (fieldName.includes('faqs_')) {
                            updateFaqHidden('faqs_' + lang);
                        }
                        if (fieldName.includes('how_it_works_')) {
                            updateHiwHidden('how_it_works_' + lang);
                        }
                        if (fieldName.includes('what_to_expect_')) {
                            updateExpectHidden('what_to_expect_' + lang);
                        }
                        if (fieldName.includes('whats_included_')) {
                            updateIncludedHidden('whats_included_' + lang);
                        }
                    }
                }
                
                // Aggiungi tutti i campi del form
                const allFormData = new FormData(form);
                
                // IMPORTANTE: Rimuovi i campi individuali dinamici (es. faqs_en[0][q], faqs_en[0][a])
                // e usa solo i campi hidden JSON (es. faqs_en) per evitare conflitti
                const dynamicFieldPrefixes = ['faqs_', 'how_it_works_', 'what_to_expect_', 'whats_included_'];
                
                for (let [key, value] of allFormData.entries()) {
                    if (key === 'action' || key === 'event_id') {
                        continue; // Salta action ed event_id
                    }
                    
                    // Controlla se è un campo individuale dinamico (es. faqs_en[0][q])
                    let isDynamicField = false;
                    for (const prefix of dynamicFieldPrefixes) {
                        if (key.startsWith(prefix) && (key.includes('[') || key.includes(']'))) {
                            // Se esiste già il campo hidden JSON corrispondente, salta questo campo individuale
                            const baseField = key.substring(0, key.indexOf('['));
                            if (allFormData.has(baseField)) {
                                isDynamicField = true;
                                break;
                            }
                        }
                    }
                    
                    // Se non è un campo dinamico individuale, aggiungilo
                    if (!isDynamicField) {
                        formData.append(key, value);
                    }
                }
                
                // Debug: log dei campi che stiamo inviando
                
                // NOTA: extra_info viene gestito da un sistema dedicato (saveExtraInfoText)
                // e non dovrebbe mai arrivare qui perché i textarea extra_info sono esclusi da initAutosave()
                // Ma lasciamo questo controllo come sicurezza per evitare conflitti
                if (fieldName.includes('extra_info_') || fieldName === 'extra_info') {
                    console.warn('⚠️ Autosave: Campo extra_info rilevato in autosaveField - questo non dovrebbe succedere. Usa saveExtraInfoText() invece.');
                    // Rimuovi il campo dal FormData per evitare conflitti
                    formData.delete(fieldName);
                    return { success: false, error: 'extra_info deve essere salvato con saveExtraInfoText()' };
                }
                
                // Debug: verifica che il campo modificato sia presente
                const fieldValue = formData.get(fieldName);
                
                // Aggiungi extras payload se presente
                if (extrasPayload) { 
                    formData.set('event_extras_payload', extrasPayload.value); 
                }
                
                try {
                    const response = await fetch('', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        showFieldFeedback(field, 'saved');
                    } else {
                        showFieldFeedback(field, 'error');
                    }
                    
                    // Restituisci il risultato per permettere al chiamante di gestirlo
                    return result;
                } catch (error) {
                    showFieldFeedback(field, 'error');
                    console.error('❌ DEBUG - Errore nella richiesta autosave:', error);
                    return { success: false, error: error.message };
                }
            }
            
            // Funzione debounced per autosave
            function debounceAutosave(field, delay = 1500) {
                // Cancella il timer precedente se esiste
                if (autosaveTimers.has(field)) {
                    clearTimeout(autosaveTimers.get(field));
                }
                
                // Imposta nuovo timer
                const timer = setTimeout(() => {
                    autosaveField(field);
                    autosaveTimers.delete(field);
                }, delay);
                
                autosaveTimers.set(field, timer);
            }
            
            // Inizializza autosave per tutti i campi del form
            function initAutosave() {
                const form = document.getElementById('edit-event-form');
                if (!form) return;
                
                // Seleziona tutti gli input, textarea e select
                // IMPORTANTE: Escludi i textarea extra_info che hanno un sistema di salvataggio dedicato
                const inputs = form.querySelectorAll('input:not([type="file"]):not([type="hidden"]):not([type="button"]):not([type="submit"]), textarea:not([id^="extra_info_"]), select');
                
                inputs.forEach(input => {
                    // Escludi anche le checkbox extra_info_visible che hanno un sistema dedicato
                    if (input.id && input.id.startsWith('extra_info_visible_')) {
                        return; // Salta questo campo, ha un handler dedicato
                    }
                    
                    // Per checkbox e radio button usa il change event immediato (senza debounce)
                    if (input.type === 'checkbox' || input.type === 'radio') {
                        input.addEventListener('change', function() {
                            // Salva immediatamente per checkbox/radio
                            autosaveField(this);
                        });
                    } else {
                        // Per input, textarea e select usa debounce
                        input.addEventListener('input', function() {
                            debounceAutosave(this);
                        });
                        
                        // Per select, anche il change event (senza debounce per immediate feedback)
                        if (input.tagName === 'SELECT') {
                            input.addEventListener('change', function() {
                                debounceAutosave(this);
                            });
                        }
                    }
                });
                
                // Gestisci anche i campi dinamici (FAQ, How it works, etc.)
                const dynamicContainers = form.querySelectorAll('[id$="_container"]');
                dynamicContainers.forEach(container => {
                    // Usa MutationObserver per rilevare aggiunte di nuovi elementi
                    const observer = new MutationObserver(function(mutations) {
                        mutations.forEach(function(mutation) {
                            mutation.addedNodes.forEach(function(node) {
                                if (node.nodeType === 1 && node.querySelector) {
                                    const inputs = node.querySelectorAll('input, textarea');
                                    inputs.forEach(input => {
                                        input.addEventListener('input', function() {
                                            debounceAutosave(this);
                                        });
                                    });
                                }
                            });
                        });
                    });
                    
                    observer.observe(container, {
                        childList: true,
                        subtree: true
                    });
                });
            }
            
            // Funzione upload immagine
            async function uploadImage(file) {
                console.log('📸 UPLOAD IMAGE - Inizio upload');
                console.log('   File:', file.name, 'Tipo:', file.type, 'Dimensione:', file.size);
                
                const formData = new FormData();
                formData.append('action', 'upload_image');
                formData.append('image', file);
                
                try {
                    showLoading(true);
                    
                    console.log('📤 UPLOAD IMAGE - Invio richiesta al server');
                    const response = await fetch('', {
                        method: 'POST',
                        body: formData
                    });
                    
                    console.log('📥 UPLOAD IMAGE - Risposta ricevuta, status:', response.status);
                    const result = await response.json();
                    console.log('📥 UPLOAD IMAGE - Risposta completa:', result);
                    
                    if (result.success) {
                        console.log('✅ UPLOAD IMAGE - Successo! Percorso:', result.image_path);
                        showAlert('Immagine caricata con successo!', 'success');
                        
                        // Reset preview e input
                        selectedEventImageFile = null;
                        const eventImagePreviewContainer = document.getElementById('event_image_preview_container');
                        const eventImagePreview = document.getElementById('event_image_preview');
                        const imageInput = document.getElementById('event_image');
                        
                        if (eventImagePreviewContainer) {
                            eventImagePreviewContainer.style.display = 'none';
                        }
                        if (eventImagePreview) {
                            eventImagePreview.src = '';
                        }
                        if (imageInput) {
                            imageInput.value = '';
                        }
                        
                        // Aggiorna dinamicamente l'immagine attuale
                        if (result.image_path) {
                            console.log('🔄 UPLOAD IMAGE - Aggiornamento immagine attuale con percorso:', result.image_path);
                            updateCurrentImage(result.image_path);
                    } else {
                            console.warn('⚠️ UPLOAD IMAGE - Nessun percorso immagine nella risposta');
                        }
                    } else {
                        console.error('❌ UPLOAD IMAGE - Errore:', result.error);
                        showAlert(result.error || 'Errore nel caricamento', 'error');
                    }
                } catch (error) {
                    console.error('❌ UPLOAD IMAGE - Errore di connessione:', error);
                    showAlert('Errore di connessione', 'error');
                } finally {
                    showLoading(false);
                }
            }
            
            // Funzione per aggiornare l'immagine attuale
            function updateCurrentImage(imagePath) {
                const container = document.getElementById('current_image_container');
                // Normalizza il percorso (aggiungi / iniziale se manca)
                const imageUrl = '/' + imagePath.replace(/^\//, '');
                // Aggiungi cache busting per evitare problemi di cache
                const cacheBuster = '?v=' + Date.now();
                const imageUrlWithCache = imageUrl + cacheBuster;
                
                if (container) {
                    container.innerHTML = `
                        <div class="text-center">
                            <img src="${imageUrlWithCache}" alt="Immagine evento" id="current_image_display" class="max-w-full max-h-[300px] object-contain rounded-lg shadow-sm" style="display: block;">
                            <button type="button" id="delete-image-btn" class="btn btn-danger mt-3">
                                <i class="fas fa-trash"></i>
                                Elimina Immagine
                            </button>
                        </div>
                    `;
                    
                    // Re-attach delete button listener
                    const deleteBtn = document.getElementById('delete-image-btn');
                    if (deleteBtn) {
                        deleteBtn.addEventListener('click', function() {
                            if (confirm('Sei sicuro di voler eliminare l\'immagine?')) {
                                deleteImage();
                            }
                        });
                    }
                }
            }

            // Funzione upload immagine hero
            async function uploadHeroImage(file) {
                console.log('📸 UPLOAD HERO IMAGE - Inizio upload');
                console.log('   File:', file.name, 'Tipo:', file.type, 'Dimensione:', file.size);
                
                const formData = new FormData();
                formData.append('action', 'upload_hero_image');
                formData.append('hero_image', file);
                
                try {
                    showLoading(true);
                    
                    console.log('📤 UPLOAD HERO IMAGE - Invio richiesta al server');
                    const response = await fetch('', {
                        method: 'POST',
                        body: formData
                    });
                    
                    console.log('📥 UPLOAD HERO IMAGE - Risposta ricevuta, status:', response.status);
                    const result = await response.json();
                    console.log('📥 UPLOAD HERO IMAGE - Risposta completa:', result);
                    
                    if (result.success) {
                        console.log('✅ UPLOAD HERO IMAGE - Successo! Percorso:', result.image_path);
                        showAlert('Immagine hero caricata con successo!', 'success');
                        
                        // Reset preview e input
                        selectedHeroImageFile = null;
                        const heroImagePreviewContainer = document.getElementById('hero_image_preview_container');
                        const heroImagePreview = document.getElementById('hero_image_preview');
                        const heroImageInput = document.getElementById('hero_image');
                        
                        if (heroImagePreviewContainer) {
                            heroImagePreviewContainer.style.display = 'none';
                        }
                        if (heroImagePreview) {
                            heroImagePreview.src = '';
                        }
                        if (heroImageInput) {
                            heroImageInput.value = '';
                        }
                        
                        // Aggiorna dinamicamente l'immagine hero attuale
                        if (result.image_path) {
                            console.log('🔄 UPLOAD HERO IMAGE - Aggiornamento immagine attuale con percorso:', result.image_path);
                            updateCurrentHeroImage(result.image_path);
                    } else {
                            console.warn('⚠️ UPLOAD HERO IMAGE - Nessun percorso immagine nella risposta');
                        }
                    } else {
                        console.error('❌ UPLOAD HERO IMAGE - Errore:', result.error);
                        showAlert(result.error || 'Errore nel caricamento', 'error');
                    }
                } catch (error) {
                    console.error('❌ UPLOAD HERO IMAGE - Errore di connessione:', error);
                    showAlert('Errore di connessione', 'error');
                } finally {
                    showLoading(false);
                }
            }
            
            // Funzione per aggiornare l'immagine hero attuale
            function updateCurrentHeroImage(imagePath) {
                const container = document.getElementById('current_hero_image_container');
                // Normalizza il percorso (aggiungi / iniziale se manca)
                const imageUrl = '/' + imagePath.replace(/^\//, '');
                // Aggiungi cache busting per evitare problemi di cache
                const cacheBuster = '?v=' + Date.now();
                const imageUrlWithCache = imageUrl + cacheBuster;
                
                if (container) {
                    container.innerHTML = `
                        <div class="text-center">
                            <img src="${imageUrlWithCache}" alt="Immagine hero" id="current_hero_image_display" class="max-w-full max-h-[300px] object-contain rounded-lg shadow-sm" style="display: block;">
                            <button type="button" id="delete-hero-image-btn" class="btn btn-danger mt-3">
                                <i class="fas fa-trash"></i>
                                Elimina Immagine Hero
                            </button>
                        </div>
                    `;
                    
                    // Re-attach delete button listener
                    const deleteBtn = document.getElementById('delete-hero-image-btn');
                    if (deleteBtn) {
                        deleteBtn.addEventListener('click', function() {
                            if (confirm('Sei sicuro di voler eliminare l\'immagine hero?')) {
                                deleteHeroImage();
                            }
                        });
                    }
                }
            }
            
            // Funzione elimina immagine
            async function deleteImage() {
                const formData = new FormData();
                formData.append('action', 'delete_image');
                
                try {
                    showLoading(true);
                    
                    const response = await fetch('', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        showAlert('Immagine eliminata con successo!', 'success');
                        
                        // Aggiorna dinamicamente la sezione immagine attuale
                        const container = document.getElementById('current_image_container');
                        if (container) {
                            container.innerHTML = `
                                <div class="text-center text-gray-400 py-8">
                                    <i class="fas fa-image text-4xl mb-2"></i>
                                    <p class="text-sm">Nessuna immagine caricata</p>
                                </div>
                            `;
                        }
                    } else {
                        showAlert(result.error || 'Errore nell\'eliminazione', 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showAlert('Errore di connessione', 'error');
                } finally {
                    showLoading(false);
                }
            }

            // Funzione elimina immagine hero
            async function deleteHeroImage() {
                const formData = new FormData();
                formData.append('action', 'delete_hero_image');
                
                try {
                    showLoading(true);
                    
                    const response = await fetch('', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        showAlert('Immagine hero eliminata con successo!', 'success');
                        
                        // Aggiorna dinamicamente la sezione immagine hero attuale
                        const container = document.getElementById('current_hero_image_container');
                        if (container) {
                            container.innerHTML = `
                                <div class="text-center text-gray-400 py-8">
                                    <i class="fas fa-image text-4xl mb-2"></i>
                                    <p class="text-sm">Nessuna immagine hero caricata</p>
                                </div>
                            `;
                        }
                    } else {
                        showAlert(result.error || 'Errore nell\'eliminazione', 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showAlert('Errore di connessione', 'error');
                } finally {
                    showLoading(false);
                }
            }
            
            // Funzione mostra alert
            function showAlert(message, type) {
                const container = document.getElementById('alert-container');
                const alertClass = type === 'success' ? 'alert-success' : 'alert-error';
                
                container.innerHTML = `
                    <div class="alert ${alertClass}">
                        ${message}
                    </div>
                `;
                
                setTimeout(() => {
                    container.innerHTML = '';
                }, 5000);
            }
            
            // Funzione loading
            function showLoading(show) {
                const form = document.getElementById('edit-event-form');
                if (show) {
                    form.classList.add('loading');
                } else {
                    form.classList.remove('loading');
                }
            }

            // ===== SALVATAGGIO AUTOMATICO EXTRA INFO =====
            
            // Funzione per salvare automaticamente extra_info_visible
            function saveExtraInfoVisible() {
                const select = document.getElementById('extra_info_visible');
                const status = document.getElementById('extra_info_status');
                const message = document.getElementById('extra_info_message');
                
                if (!select) return;
                
                const formData = new FormData();
                formData.append('action', 'update_event');
                formData.append('extra_info_visible', select.value);
                
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showStatus(status, message, '✅ Salvato automaticamente', 'text-green-600');
                    } else {
                        showStatus(status, message, '❌ Errore: ' + (data.error || 'Sconosciuto'), 'text-red-600');
                    }
                })
                .catch(error => {
                    showStatus(status, message, '❌ Errore di connessione', 'text-red-600');
                });
            }
            
            // Timer di debounce specifici per extra_info (uno per lingua)
            const extraInfoTimers = new Map();
            
            // Funzione per salvare automaticamente extra_info text
            async function saveExtraInfoText(lang, showFeedback = true) {
                const textarea = document.getElementById('extra_info_' + lang);
                const checkbox = document.getElementById('extra_info_visible_' + lang);
                const status = document.getElementById('extra_info_text_' + lang + '_status');
                const message = document.getElementById('extra_info_text_' + lang + '_message');
                
                if (!textarea || !checkbox) {
                    console.error('❌ saveExtraInfoText: Textarea o checkbox non trovati per lingua:', lang);
                    return { success: false, error: 'Elementi non trovati' };
                }
                
                // Mostra feedback "salvataggio in corso" se richiesto
                if (showFeedback) {
                    showFieldFeedback(textarea, 'saving');
                }
                
                // IMPORTANTE: Se la checkbox non è selezionata, il campo deve essere vuoto
                const fieldValue = checkbox.checked ? (textarea.value || '') : '';
                const fieldName = 'extra_info' + (lang !== 'it' ? '_' + lang : '');
                
                console.log('💾 saveExtraInfoText: Lingua:', lang);
                console.log('   Checkbox checked:', checkbox.checked);
                console.log('   Textarea value length:', textarea.value ? textarea.value.length : 0);
                console.log('   Field name:', fieldName);
                console.log('   Field value (primi 100 caratteri):', fieldValue.substring(0, 100));
                
                const formData = new FormData();
                formData.append('action', 'update_event');
                formData.append('event_id', eventId);
                formData.append(fieldName, fieldValue);
                
                console.log('   📤 Invio richiesta con fieldName:', fieldName, 'fieldValue:', fieldValue.substring(0, 50));
                
                try {
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    });
                    
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    
                    const data = await response.json();
                    console.log('   📥 Risposta ricevuta:', data);
                    
                    if (data.success) {
                        if (showFeedback) {
                            showStatus(status, message, '✅ Salvato automaticamente', 'text-green-600');
                            showFieldFeedback(textarea, 'saved');
                        }
                        console.log('   ✅ Salvataggio riuscito!');
                        
                        // Se la checkbox non è selezionata, svuota anche il textarea nel DOM
                        if (!checkbox.checked) {
                            textarea.value = '';
                            console.log('   ⚠️ Checkbox non selezionata, textarea svuotato nel DOM');
                        }
                    } else {
                        if (showFeedback) {
                            showStatus(status, message, '❌ Errore: ' + (data.error || 'Sconosciuto'), 'text-red-600');
                            showFieldFeedback(textarea, 'error');
                        }
                        console.error('   ❌ Errore nel salvataggio:', data.error);
                    }
                    
                    return data;
                } catch (error) {
                    if (showFeedback) {
                        showStatus(status, message, '❌ Errore di connessione', 'text-red-600');
                        showFieldFeedback(textarea, 'error');
                    }
                    console.error('   ❌ Errore nella richiesta:', error);
                    return { success: false, error: error.message };
                }
            }
            
            // Funzione debounced specifica per extra_info (una per lingua)
            function debounceExtraInfoSave(lang, delay = 1500) {
                // Cancella il timer precedente se esiste per questa lingua
                if (extraInfoTimers.has(lang)) {
                    clearTimeout(extraInfoTimers.get(lang));
                }
                
                // Imposta nuovo timer
                const timer = setTimeout(() => {
                    saveExtraInfoText(lang, true);
                    extraInfoTimers.delete(lang);
                }, delay);
                
                extraInfoTimers.set(lang, timer);
            }
            
            // Funzione per mostrare lo status
            function showStatus(statusEl, messageEl, text, className) {
                statusEl.style.display = 'block';
                messageEl.textContent = text;
                messageEl.className = className;
                
                // Nascondi dopo 3 secondi
                setTimeout(() => {
                    statusEl.style.display = 'none';
                }, 3000);
            }
            
            // Event listeners per salvataggio automatico
            document.addEventListener('DOMContentLoaded', function() {
                // Salvataggio automatico per extra_info_visible
                const extraInfoVisibleSelect = document.getElementById('extra_info_visible');
                if (extraInfoVisibleSelect) {
                    extraInfoVisibleSelect.addEventListener('change', function() {
                        saveExtraInfoVisible();
                    });
                }
                
                // Salvataggio automatico per extra_info text (tutte le lingue)
                // Usa un sistema dedicato e solido per gestire correttamente il salvataggio
                const languages = ['it', 'en', 'fr', 'de'];
                languages.forEach(lang => {
                    const textarea = document.getElementById('extra_info_' + lang);
                    const checkbox = document.getElementById('extra_info_visible_' + lang);
                    
                    if (textarea) {
                        // IMPORTANTE: Usa la funzione dedicata debounceExtraInfoSave invece di autosaveField
                        // Questo garantisce che vengano inviati solo i 3 campi necessari (action, event_id, fieldName)
                        // e il backend riconosca correttamente il salvataggio parziale
                        textarea.addEventListener('input', function() {
                            // Estrai la lingua dal nome/id del textarea
                            const textareaLang = lang;
                            console.log('📝 Textarea extra_info modificato per lingua:', textareaLang);
                            debounceExtraInfoSave(textareaLang, 1500);
                        });
                        
                        // Gestisci anche il blur event per salvataggio immediato quando si esce dal campo
                        textarea.addEventListener('blur', function() {
                            // Cancella il timer di debounce se esiste
                            if (extraInfoTimers.has(lang)) {
                                clearTimeout(extraInfoTimers.get(lang));
                                extraInfoTimers.delete(lang);
                            }
                            // Salva immediatamente
                            saveExtraInfoText(lang, true);
                        });
                    }
                    
                    if (checkbox) {
                        // Quando la checkbox cambia, salva immediatamente (senza debounce)
                        checkbox.addEventListener('change', function() {
                            console.log('🔔 Checkbox extra_info cambiata per lingua:', lang);
                            console.log('   Checkbox checked:', checkbox.checked);
                            if (textarea) {
                                console.log('   Textarea value length:', textarea.value ? textarea.value.length : 0);
                            }
                            
                            // Se la checkbox viene deselezionata, svuota il textarea
                            if (!checkbox.checked && textarea) {
                                textarea.value = '';
                                console.log('   ⚠️ Checkbox deselezionata, textarea svuotato');
                            } else {
                                console.log('   ✅ Checkbox selezionata, manterrò il valore del textarea');
                            }
                            
                            // Cancella eventuali timer di debounce pendenti
                            if (extraInfoTimers.has(lang)) {
                                clearTimeout(extraInfoTimers.get(lang));
                                extraInfoTimers.delete(lang);
                            }
                            
                            // Salva immediatamente (senza debounce per feedback immediato)
                            console.log('   💾 Avvio salvataggio extra_info immediato...');
                            saveExtraInfoText(lang, true).then(result => {
                                console.log('   ✅ Salvataggio completato:', result);
                            }).catch(error => {
                                console.error('   ❌ Errore salvataggio:', error);
                            });
                        });
                    }
                });
            });
        </script>
    </body>
</html>
        <?php
    }
} 