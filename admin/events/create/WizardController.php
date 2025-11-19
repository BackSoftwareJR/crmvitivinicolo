<?php
/**
 * WizardController - Gestione completa del wizard eventi
 * Replica esatta del gestionale esistente basata sugli screenshot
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

class WizardController {
    
    private $pdo;
    private $session_id;
    
    public function __construct() {
        $this->initDatabase();
        $this->session_id = session_id() ?: $this->generateSessionId();
        
        // Avvia sessione se non già attiva
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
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
            // Per testing locale, usa session storage invece del database
            $this->pdo = null;
            logInfo('Using session storage for wizard draft (database not available)');
        }
    }
    
    /**
     * Genera session ID univoco
     */
    private function generateSessionId() {
        return bin2hex(random_bytes(16));
    }
    
    /**
     * Renderizza il wizard principale
     */
    public function renderWizard() {
        $step = (int)($_GET['step'] ?? 1);
        $step = max(1, min(4, $step)); // Limita tra 1-4
        
        // Carica draft esistente
        $draft = $this->loadDraft();
        
        // Header comune
        $this->renderHeader();
        
        // Navigation tabs
        $this->renderNavigation($step);
        
        // Contenuto step specifico
        switch ($step) {
            case 1:
                $this->renderStep1Languages($draft);
                break;
            case 2:
                $this->renderStep2Texts($draft);
                break;
            case 3:
                $this->renderStep3Parameters($draft);
                break;
            case 4:
                $this->renderStep4Image($draft);
                break;
        }
        
        // Footer comune
        $this->renderFooter();
    }
    
    /**
     * Carica draft esistente dalla sessione
     */
    public function loadDraft() {
        if ($this->pdo) {
            $stmt = $this->pdo->prepare("
                SELECT * FROM event_wizard_drafts 
                WHERE session_id = ? 
                ORDER BY updated_at DESC 
                LIMIT 1
            ");
            $stmt->execute([$this->session_id]);
            $draft = $stmt->fetch();
            
            if ($draft) {
                return [
                    'step' => $draft['step'],
                    'languages' => json_decode($draft['languages'] ?? '[]', true),
                    'texts' => json_decode($draft['texts'] ?? '{}', true),
                    'parameters' => json_decode($draft['parameters'] ?? '{}', true),
                    'image_data' => json_decode($draft['image_data'] ?? '{}', true)
                ];
            }
        } else {
            // Per testing locale, usa session storage
            $draft = $_SESSION['wizard_draft'] ?? null;
            if ($draft) {
                return $draft;
            }
        }
        
        return [
            'step' => 1,
            'languages' => ['it'], // Italiano sempre di default
            'texts' => [],
            'parameters' => [],
            'image_data' => []
        ];
    }
    
    /**
     * Salva draft corrente
     */
    public function saveDraft($step, $data) {
        try {
            // Gestisci dati JSON se arrivano come stringa
            if (is_string($data)) {
                $data = json_decode($data, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    logError('JSON decode error', ['error' => json_last_error_msg(), 'data' => $data]);
                    return ['success' => false, 'error' => 'Errore nel parsing dei dati JSON'];
                }
            }
            
            // Carica draft esistente
            $draft = $this->loadDraft();
            
            // Aggiorna con nuovi dati
            switch ($step) {
                case 1:
                    $draft['languages'] = $data['languages'] ?? ['it'];
                    break;
                case 2:
                    $draft['texts'] = array_merge($draft['texts'], $data);
                    break;
                case 3:
                    $draft['parameters'] = array_merge($draft['parameters'], $data);
                    break;
                case 4:
                    $draft['image_data'] = array_merge($draft['image_data'], $data);
                    break;
            }
            
            $draft['step'] = $step;
            
            if ($this->pdo) {
                // Salva/aggiorna nel database
                $timestamp = date('Y-m-d H:i:s');
                $stmt = $this->pdo->prepare("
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
                    $this->session_id,
                    $step,
                    json_encode($draft['languages']),
                    json_encode($draft['texts']),
                    json_encode($draft['parameters']),
                    json_encode($draft['image_data']),
                    $timestamp
                ]);
            } else {
                // Per testing locale, salva in sessione
                $_SESSION['wizard_draft'] = $draft;
                $result = true;
            }
            
            if ($result) {
                logInfo('Draft saved successfully', [
                    'session_id' => $this->session_id, 
                    'step' => $step,
                    'data_keys' => array_keys($data),
                    'texts_count' => count($draft['texts'])
                ]);
                return ['success' => true];
            }
            
            logError('Draft save failed', [
                'session_id' => $this->session_id,
                'step' => $step,
                'data' => $data
            ]);
            return ['success' => false, 'error' => 'Errore nel salvataggio'];
            
        } catch (Exception $e) {
            logError('Error saving draft', ['error' => $e->getMessage(), 'step' => $step]);
            return ['success' => false, 'error' => 'Errore del server'];
        }
    }
    
    /**
     * Finalizza e crea l'evento
     */
    public function finalizeEvent() {
        try {
            $draft = $this->loadDraft();
            
            // Gestisci upload immagine principale se presente
            $imageData = null;
            if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === UPLOAD_ERR_OK) {
                $imageData = $this->handleImageUpload($_FILES['event_image'], 'main_image');
                if (!$imageData) {
                    return ['success' => false, 'error' => 'Errore nell\'upload dell\'immagine principale'];
                }
            }
            
            // Gestisci upload immagine hero se presente
            $heroImageData = null;
            if (isset($_FILES['hero_image']) && $_FILES['hero_image']['error'] === UPLOAD_ERR_OK) {
                $heroImageData = $this->handleImageUpload($_FILES['hero_image'], 'hero_image');
                if (!$heroImageData) {
                    return ['success' => false, 'error' => 'Errore nell\'upload dell\'immagine hero'];
                }
            }
            
            // Aggiungi dati SEO e immagini al draft
            $draft['image_data'] = [
                'path' => $imageData,
                'hero_path' => $heroImageData,
                'seo_title' => $_POST['seo_title'] ?? '',
                'seo_description' => $_POST['seo_description'] ?? ''
            ];
            
            // Validazione finale
            $validation = $this->validateFinalData($draft);
            if (!$validation['valid']) {
                return ['success' => false, 'errors' => $validation['errors']];
            }
            
            // Prepara dati per EventModel
            $eventData = $this->prepareFinalEventData($draft);
            
            // Genera slug unico per l'evento
            $eventData['slug'] = $this->generateEventSlug($eventData['title']);
            
            // Crea evento nel database reale usando EventModel
            if ($this->pdo) {
                $eventId = EventModel::createEvent($eventData);
            } else {
                // Fallback per testing locale
                $eventId = $this->createEventInSession($eventData);
            }
            
            if ($eventId && ($imageData || $heroImageData)) {
                // Rinomina la cartella temporanea con l'ID reale dell'evento
                $this->renameImageDirectory($imageData, $eventId, $heroImageData);
                
                // Prepara i percorsi finali delle immagini
                $finalImagePath = $imageData ? 'uploads/experiences/' . $eventId . '/' . $imageData['filename'] : null;
                $finalHeroImagePath = $heroImageData ? 'uploads/experiences/' . $eventId . '/' . $heroImageData['filename'] : null;
                
                // Aggiorna i percorsi delle immagini nel database
                $this->updateEventImagePath($eventId, $finalImagePath, $finalHeroImagePath);
            }
            
            if ($eventId) {
                // Inserisci FAQ dinamiche se presenti nel draft
                try {
                    $this->insertEventFaqs($eventId, $draft['texts'] ?? [], $draft['languages'] ?? ['it']);
                } catch (Exception $e) {
                    logError('Error inserting event FAQs', ['error' => $e->getMessage(), 'event_id' => $eventId]);
                    // Non bloccare la creazione dell'evento se le FAQ falliscono
                }
                // Inserisci COME FUNZIONA se presente
                try {
                    $this->insertEventHowItWorks($eventId, $draft['texts'] ?? [], $draft['languages'] ?? ['it']);
                } catch (Exception $e) {
                    logError('Error inserting HOW IT WORKS', ['error' => $e->getMessage(), 'event_id' => $eventId]);
                }
                // Elimina draft
                $this->deleteDraft();
                
                // Log successo
                logInfo('Event created successfully', [
                    'event_id' => $eventId, 
                    'session_id' => $this->session_id,
                    'image_path' => $finalImagePath ?? null
                ]);
                
                // Genera URL pubblico corretto
                $publicUrl = "https://josettasaffirio.backsoftware.it/esperienza.php?id=" . $eventId;
                
                return [
                    'success' => true, 
                    'event_id' => $eventId,
                    'public_url' => $publicUrl,
                    'slug' => $eventData['slug'],
                    'redirect_url' => '../calendar.php?created=' . $eventId
                ];
            }
            
            return ['success' => false, 'error' => 'Errore nella creazione dell\'evento'];
            
        } catch (Exception $e) {
            logError('Error finalizing event', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => 'Errore del server: ' . $e->getMessage()];
        }
    }
    
    /**
     * Gestisce l'upload delle immagini usando ImageManager
     * 
     * @param array $file Il file da uploadare ($_FILES['...'])
     * @param string $imageType Il tipo di immagine ('main_image' o 'hero_image')
     * @return array|false Array con informazioni sull'immagine o false in caso di errore
     */
    private function handleImageUpload($file, $imageType = 'main_image') {
        try {
            // Debug info
            logInfo('Starting image upload', [
                'file_type' => $file['type'],
                'file_size' => $file['size'],
                'file_name' => $file['name'],
                'image_type' => $imageType
            ]);
            
            // Valida il file usando ImageManager
            $validation = ImageManager::validateUpload($file);
            if (!$validation['success']) {
                logError('Image validation failed', ['error' => $validation['error']]);
                return false;
            }
            
            // Crea directory temporanea per il wizard
            $tempEventId = 'temp_' . time() . '_' . bin2hex(random_bytes(4));
            $tempDir = BASEPATH . '/uploads/experiences/' . $tempEventId;
            
            // Crea la directory temporanea
            if (!is_dir($tempDir)) {
                if (!mkdir($tempDir, 0755, true)) {
                    logError('Failed to create temp directory', ['dir' => $tempDir]);
                    return false;
                }
            }
            
            // Determina il nome del file basato sul tipo
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            if ($imageType === 'hero_image') {
                $filename = 'hero_image.' . $extension;
            } else {
                $filename = 'main_image.' . $extension;
            }
            
            $destination = $tempDir . '/' . $filename;
            
            // Sposta il file temporaneamente
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                logInfo('Image uploaded successfully', [
                    'temp_dir' => $tempEventId,
                    'filename' => $filename,
                    'destination' => $destination
                ]);
                
                return [
                    'temp_path' => $destination,
                    'temp_dir' => $tempEventId,
                    'filename' => $filename,
                    'type' => $imageType
                ];
            } else {
                logError('Failed to move uploaded file', ['destination' => $destination]);
                return false;
            }
            
        } catch (Exception $e) {
            logError('Image upload error', [
                'error' => $e->getMessage(),
                'type' => $imageType,
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }
    
    /**
     * Rinomina la directory temporanea delle immagini con l'ID reale dell'evento
     * 
     * @param array $imageData Dati dell'immagine principale
     * @param int $eventId ID dell'evento
     * @param array $heroImageData Dati dell'immagine hero (opzionale)
     * @return bool True se l'operazione è riuscita
     */
    private function renameImageDirectory($imageData, $eventId, $heroImageData = null) {
        try {
            // Se abbiamo entrambe le immagini ma in directory temporanee diverse
            if ($heroImageData && $imageData && $heroImageData['temp_dir'] !== $imageData['temp_dir']) {
                // Prima rinomina la directory dell'immagine principale
                $tempMainDir = BASEPATH . '/uploads/experiences/' . $imageData['temp_dir'];
                $finalDir = BASEPATH . '/uploads/experiences/' . $eventId;
                
                if (is_dir($tempMainDir) && rename($tempMainDir, $finalDir)) {
                    logInfo('Main image directory renamed successfully', [
                        'temp_dir' => $imageData['temp_dir'],
                        'final_dir' => $eventId
                    ]);
                    
                    // Poi copia l'immagine hero nella directory finale
                    $tempHeroPath = BASEPATH . '/uploads/experiences/' . $heroImageData['temp_dir'] . '/' . $heroImageData['filename'];
                    $finalHeroPath = $finalDir . '/' . $heroImageData['filename'];
                    
                    if (copy($tempHeroPath, $finalHeroPath)) {
                        // Elimina la directory temporanea dell'immagine hero
                        $this->removeDirectory(BASEPATH . '/uploads/experiences/' . $heroImageData['temp_dir']);
                        return true;
                    }
                }
                return false;
            } 
            // Caso normale: una sola immagine o entrambe nella stessa directory temporanea
            else {
                $dirToRename = $imageData ? $imageData['temp_dir'] : ($heroImageData ? $heroImageData['temp_dir'] : null);
                
                if (!$dirToRename) {
                    return false;
                }
                
                $tempDir = BASEPATH . '/uploads/experiences/' . $dirToRename;
                $finalDir = BASEPATH . '/uploads/experiences/' . $eventId;
                
                if (is_dir($tempDir)) {
                    if (rename($tempDir, $finalDir)) {
                        logInfo('Image directory renamed successfully', [
                            'temp_dir' => $dirToRename,
                            'final_dir' => $eventId
                        ]);
                        return true;
                    } else {
                        logError('Failed to rename image directory', [
                            'temp_dir' => $tempDir,
                            'final_dir' => $finalDir
                        ]);
                        return false;
                    }
                }
            }
            return false;
        } catch (Exception $e) {
            logError('Error renaming image directory', ['error' => $e->getMessage()]);
            return false;
        }
    }
    
    /**
     * Rimuove una directory e tutto il suo contenuto
     * 
     * @param string $dir Percorso della directory da rimuovere
     * @return bool True se l'operazione è riuscita
     */
    private function removeDirectory($dir) {
        if (!is_dir($dir)) {
            return false;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        
        return rmdir($dir);
    }
    
    /**
     * Aggiorna i percorsi delle immagini nel database
     * 
     * @param int $eventId ID dell'evento
     * @param string $mainImagePath Percorso dell'immagine principale
     * @param string $heroImagePath Percorso dell'immagine hero (opzionale)
     * @return bool True se l'operazione è riuscita
     */
    private function updateEventImagePath($eventId, $mainImagePath, $heroImagePath = null) {
        try {
            if ($this->pdo) {
                $fields = [];
                $params = [];
                
                if ($mainImagePath !== null) {
                    $fields[] = "image_path = ?";
                    $params[] = $mainImagePath;
                }
                
                if ($heroImagePath !== null) {
                    $fields[] = "hero_image_path = ?";
                    $params[] = $heroImagePath;
                }
                
                if (empty($fields)) {
                    return false;
                }
                
                $sql = "UPDATE events SET " . implode(", ", $fields) . " WHERE id = ?";
                $params[] = $eventId;
                
                $stmt = $this->pdo->prepare($sql);
                $result = $stmt->execute($params);
                
                if ($result) {
                    logInfo('Event image paths updated in database', [
                        'event_id' => $eventId,
                        'image_path' => $mainImagePath,
                        'hero_image_path' => $heroImagePath
                    ]);
                }
                
                return $result;
            }
            return false;
        } catch (Exception $e) {
            logError('Error updating event image path', ['error' => $e->getMessage()]);
            return false;
        }
    }
    
    /**
     * Genera slug unico per l'evento
     */
    private function generateEventSlug($title) {
        // Converte in lowercase e rimuove caratteri speciali
        $slug = strtolower($title);
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
        $slug = preg_replace('/[\s-]+/', '-', $slug);
        $slug = trim($slug, '-');
        
        if ($this->pdo) {
            // Verifica unicità nel database
            $originalSlug = $slug;
            $counter = 1;
            
            while (true) {
                $stmt = $this->pdo->prepare("SELECT id FROM events WHERE slug = ?");
                $stmt->execute([$slug]);
                
                if (!$stmt->fetch()) {
                    break; // Slug libero
                }
                
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }
        } else {
            // Aggiungi timestamp per unicità se DB non disponibile
            $slug .= '-' . time();
        }
        
        return $slug;
    }
    
    /**
     * Crea evento in sessione (per testing locale)
     */
    private function createEventInSession($eventData) {
        // Genera ID univoco
        $eventId = time();
        
        // Salva in sessione per testing
        if (!isset($_SESSION['created_events'])) {
            $_SESSION['created_events'] = [];
        }
        
        $_SESSION['created_events'][$eventId] = $eventData;
        
        return $eventId;
    }

    /**
     * Inserisce le FAQ dell'evento nella tabella event_faqs
     *
     * @param int $eventId
     * @param array $texts Draft texts contenente faqs_xx in JSON
     * @param array $languages Lingue selezionate
     */
    private function insertEventFaqs($eventId, $texts, $languages) {
        if (!$this->pdo) {
            return; // Skip se DB non disponibile
        }

        // Decodifica per lingua
        $faqs = [
            'it' => [],
            'en' => [],
            'fr' => [],
            'de' => []
        ];
        foreach (['it','en','fr','de'] as $lang) {
            $key = 'faqs_' . $lang;
            if (!empty($texts[$key])) {
                $decoded = json_decode($texts[$key], true);
                if (is_array($decoded)) {
                    // Normalizza a coppie q/a
                    foreach ($decoded as $item) {
                        $q = trim($item['q'] ?? '');
                        $a = trim($item['a'] ?? '');
                        if ($q !== '' || $a !== '') {
                            $faqs[$lang][] = ['q' => $q, 'a' => $a];
                        }
                    }
                }
            }
        }

        // Lunghezza massima tra le lingue presenti
        $max = 0;
        foreach (['it','en','fr','de'] as $lang) {
            $max = max($max, count($faqs[$lang]));
        }
        if ($max === 0) {
            return; // niente da inserire
        }

        $sql = "INSERT INTO event_faqs 
                (event_id, position, question, answer, question_en, answer_en, question_fr, answer_fr, question_de, answer_de, is_active, created_at)
                VALUES 
                (:event_id, :position, :q_it, :a_it, :q_en, :a_en, :q_fr, :a_fr, :q_de, :a_de, 1, NOW())";
        $stmt = $this->pdo->prepare($sql);

        for ($i = 0; $i < $max; $i++) {
            $q_it = $faqs['it'][$i]['q'] ?? null;
            $a_it = $faqs['it'][$i]['a'] ?? null;
            $q_en = $faqs['en'][$i]['q'] ?? null;
            $a_en = $faqs['en'][$i]['a'] ?? null;
            $q_fr = $faqs['fr'][$i]['q'] ?? null;
            $a_fr = $faqs['fr'][$i]['a'] ?? null;
            $q_de = $faqs['de'][$i]['q'] ?? null;
            $a_de = $faqs['de'][$i]['a'] ?? null;

            // Normalizza stringhe (mai NULL)
            $norm = function($v) { return is_string($v) ? trim($v) : (is_null($v) ? '' : trim((string)$v)); };
            $q_it = $norm($q_it); $a_it = $norm($a_it);
            $q_en = $norm($q_en); $a_en = $norm($a_en);
            $q_fr = $norm($q_fr); $a_fr = $norm($a_fr);
            $q_de = $norm($q_de); $a_de = $norm($a_de);

            // Salta righe completamente vuote
            if ($q_it === '' && $a_it === '' && $q_en === '' && $a_en === '' && $q_fr === '' && $a_fr === '' && $q_de === '' && $a_de === '') {
                continue;
            }

            // Fallback per colonne base: preferisci IT, poi EN, FR, DE
            $baseQ = $q_it !== '' ? $q_it : ($q_en !== '' ? $q_en : ($q_fr !== '' ? $q_fr : ($q_de !== '' ? $q_de : '')));
            $baseA = $a_it !== '' ? $a_it : ($a_en !== '' ? $a_en : ($a_fr !== '' ? $a_fr : ($a_de !== '' ? $a_de : '')));

            $stmt->execute([
                ':event_id' => $eventId,
                ':position' => $i + 1,
                ':q_it' => $baseQ,
                ':a_it' => $baseA,
                ':q_en' => $q_en,
                ':a_en' => $a_en,
                ':q_fr' => $q_fr,
                ':a_fr' => $a_fr,
                ':q_de' => $q_de,
                ':a_de' => $a_de,
            ]);
        }
    }

    /**
     * Inserisce la sezione "Come funziona" nella tabella event_how_it_works
     */
    private function insertEventHowItWorks($eventId, $texts, $languages) {
        if (!$this->pdo) return;

        $hiw = [ 'it' => [], 'en' => [], 'fr' => [], 'de' => [] ];
        foreach (['it','en','fr','de'] as $lang) {
            $key = 'how_it_works_' . $lang;
            if (!empty($texts[$key])) {
                $decoded = json_decode($texts[$key], true);
                if (is_array($decoded)) {
                    foreach ($decoded as $item) {
                        $t = trim($item['t'] ?? '');
                        $d = trim($item['d'] ?? '');
                        if ($t !== '' || $d !== '') {
                            $hiw[$lang][] = ['t' => $t, 'd' => $d];
                        }
                    }
                }
            }
        }

        $max = 0;
        foreach (['it','en','fr','de'] as $lang) { $max = max($max, count($hiw[$lang])); }
        if ($max === 0) return;

        $sql = "INSERT INTO event_how_it_works
                (event_id, position, title, description, title_en, description_en, title_fr, description_fr, title_de, description_de, is_active, created_at)
                VALUES
                (:event_id, :position, :t_it, :d_it, :t_en, :d_en, :t_fr, :d_fr, :t_de, :d_de, 1, NOW())";
        $stmt = $this->pdo->prepare($sql);

        for ($i = 0; $i < $max; $i++) {
            $t_it = $hiw['it'][$i]['t'] ?? null;
            $d_it = $hiw['it'][$i]['d'] ?? null;
            $t_en = $hiw['en'][$i]['t'] ?? null;
            $d_en = $hiw['en'][$i]['d'] ?? null;
            $t_fr = $hiw['fr'][$i]['t'] ?? null;
            $d_fr = $hiw['fr'][$i]['d'] ?? null;
            $t_de = $hiw['de'][$i]['t'] ?? null;
            $d_de = $hiw['de'][$i]['d'] ?? null;

            // Normalizza stringhe
            $norm = function($v) { return is_string($v) ? trim($v) : (is_null($v) ? '' : trim((string)$v)); };
            $t_it = $norm($t_it); $d_it = $norm($d_it);
            $t_en = $norm($t_en); $d_en = $norm($d_en);
            $t_fr = $norm($t_fr); $d_fr = $norm($d_fr);
            $t_de = $norm($t_de); $d_de = $norm($d_de);

            if ($t_it === '' && $d_it === '' && $t_en === '' && $d_en === '' && $t_fr === '' && $d_fr === '' && $t_de === '' && $d_de === '') {
                continue;
            }

            // Fallback per colonne base: preferisci IT, poi EN, FR, DE
            $baseT = $t_it !== '' ? $t_it : ($t_en !== '' ? $t_en : ($t_fr !== '' ? $t_fr : ($t_de !== '' ? $t_de : '')));
            $baseD = $d_it !== '' ? $d_it : ($d_en !== '' ? $d_en : ($d_fr !== '' ? $d_fr : ($d_de !== '' ? $d_de : '')));

            $stmt->execute([
                ':event_id' => $eventId,
                ':position' => $i + 1,
                ':t_it' => $baseT,
                ':d_it' => $baseD,
                ':t_en' => $t_en,
                ':d_en' => $d_en,
                ':t_fr' => $t_fr,
                ':d_fr' => $d_fr,
                ':t_de' => $t_de,
                ':d_de' => $d_de,
            ]);
        }
    }
    
    /**
     * Prepara dati finali per la creazione dell'evento
     */
    private function prepareFinalEventData($draft) {
        $texts = $draft['texts'];
        $params = $draft['parameters'];
        $languages = $draft['languages'];
        
        return [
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
            
            // Descrizioni brevi (mantenute per compatibilità)
            'short_description' => $texts['short_description_it'] ?? '',
            'short_description_en' => in_array('en', $languages) ? ($texts['short_description_en'] ?? '') : null,
            'short_description_fr' => in_array('fr', $languages) ? ($texts['short_description_fr'] ?? '') : null,
            'short_description_de' => in_array('de', $languages) ? ($texts['short_description_de'] ?? '') : null,
            
            // Campo obbligatorio: data evento (imposta a domani per default)
            'event_date' => date('Y-m-d H:i:s', strtotime('+1 day')),
            
            // Parametri
            'price' => (float)($params['price'] ?? 0),
            'price_type' => 'fisso', // Sempre fisso, non più selezionabile dall'utente
            'baby_price' => (float)($params['baby_price'] ?? 0),
            'child_price' => (float)($params['child_price'] ?? 0),
            'teen_price' => (float)($params['teen_price'] ?? 0),
            'capacity' => (int)($params['capacity'] ?? 10),
            'max_guests' => (int)($params['max_guests'] ?? 0),
            'min_guests' => (int)($params['min_guests'] ?? 1),
            'duration_hours' => (float)($params['duration_hours'] ?? 1.0),
            'booking_cutoff_hours' => 1, // Valore di default, campo rimosso dall'interfaccia
            'send_reminder_email' => (int)($params['send_reminder_email'] ?? 0),
            'reminder_hours_before' => (int)($params['reminder_hours_before'] ?? 24),
            'send_followup_email' => (int)($params['send_followup_email'] ?? 0),
            'followup_hours_after' => (int)($params['followup_hours_after'] ?? 48),
            'has_expenses' => false, // Sempre false, campo rimosso dall'interfaccia
            'email_template' => 'classico', // Valore di default, campo rimosso dall'interfaccia
            
            // Dati tecnici
            'languages' => is_array($languages) ? $languages : ['it'], // EventModel si aspetta array, non JSON
            'time_slots' => $params['time_slots'] ?? ['10:00', '15:00'], // Default slots
            'price_variations' => [], // Sempre array vuoto, campo rimosso dall'interfaccia
            'custom_labels' => $params['custom_labels'] ?? [],
            
            // Immagini (gestite separatamente dopo la creazione dell'evento)
            'image_path' => null, // Verrà aggiornato dopo la creazione dell'evento
            'hero_image_path' => null, // Verrà aggiornato dopo la creazione dell'evento
            
            // SEO
            'seo_title' => $draft['image_data']['seo_title'] ?? null,
            'seo_description' => $draft['image_data']['seo_description'] ?? null,
            
            // Default
            'experience_type' => 'degustazione',
            'location' => 'Cantina Josetta Saffirio, Serralunga d\'Alba',
            'type' => 'public',
            'is_active' => 1,
            'is_hidden' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Validazione finale di tutti i dati
     */
    private function validateFinalData($draft) {
        $errors = [];
        
        // Verifica lingue
        if (empty($draft['languages']) || !in_array('it', $draft['languages'])) {
            $errors[] = 'Italiano è obbligatorio';
        }
        
        // Verifica titoli
        if (empty($draft['texts']['title_it'])) {
            $errors[] = 'Titolo italiano obbligatorio';
        }
        
        // Verifica parametri base
        if (empty($draft['parameters']['price']) || $draft['parameters']['price'] <= 0) {
            $errors[] = 'Prezzo deve essere maggiore di 0';
        }
        
        if (empty($draft['parameters']['capacity']) || $draft['parameters']['capacity'] <= 0) {
            $errors[] = 'Posti disponibili devono essere maggiori di 0';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Elimina draft dalla sessione
     */
    private function deleteDraft() {
        if ($this->pdo) {
            $stmt = $this->pdo->prepare("DELETE FROM event_wizard_drafts WHERE session_id = ?");
            $stmt->execute([$this->session_id]);
        } else {
            // Per testing locale, elimina dalla sessione
            unset($_SESSION['wizard_draft']);
        }
    }
    
    /**
     * Renderizza header comune
     */
    private function renderHeader() {
        echo '<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendario - Cantina // crea evento</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/wizard-events.css">
</head>
<body class="bg-gray-100 font-sans">
    <!-- Header principale identico agli screenshot -->
    <header class="bg-purple-700 text-white px-6 py-4 flex justify-between items-center">
        <div class="flex items-center">
            <h1 class="text-xl font-medium">Calendario - Cantina // crea evento</h1>
        </div>
        <button class="bg-orange-400 hover:bg-orange-500 px-6 py-2 rounded text-white font-medium">
            BOOKING BUTTON
        </button>
    </header>';
    }
    
    /**
     * Renderizza navigation tabs
     */
    private function renderNavigation($currentStep) {
        $steps = [
            1 => 'Lingue',
            2 => 'Testi', 
            3 => 'Parametri',
            4 => 'Immagine'
        ];
        
        echo '<div class="bg-white px-6 py-4 border-b">
            <nav class="flex space-x-8">';
        
        foreach ($steps as $stepNum => $stepName) {
            $activeClass = $stepNum === $currentStep ? 'text-orange-500 border-b-2 border-orange-500' : 'text-gray-600 hover:text-gray-900';
            echo "<a href='?step={$stepNum}' class='pb-2 font-medium {$activeClass}'>{$stepName}</a>";
        }
        
        echo '</nav>
        </div>';
    }
    
    /**
     * Renderizza footer comuni
     */
    private function renderFooter() {
        echo '</body>
</html>';
    }
    
    /**
     * Renderizza Step 1: Lingue
     */
    private function renderStep1Languages($draft) {
        $selectedLanguages = $draft['languages'] ?? ['it'];
        
        include __DIR__ . '/views/step1-languages.php';
    }
    
    /**
     * Renderizza Step 2: Testi
     */
    private function renderStep2Texts($draft) {
        $languages = $draft['languages'] ?? ['it'];
        $texts = $draft['texts'] ?? [];
        
        include __DIR__ . '/views/step2-texts.php';
    }
    
    /**
     * Renderizza Step 3: Parametri
     */
    private function renderStep3Parameters($draft) {
        $parameters = $draft['parameters'] ?? [];
        
        include __DIR__ . '/views/step3-parameters.php';
    }
    
    /**
     * Renderizza Step 4: Immagine
     */
    private function renderStep4Image($draft) {
        $imageData = $draft['image_data'] ?? [];
        
        include __DIR__ . '/views/step4-image.php';
    }
}