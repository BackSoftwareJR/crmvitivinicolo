<?php
/**
 * Gestore centralizzato per le immagini delle esperienze
 * Fornisce metodi robusti per upload, gestione e pulizia delle immagini
 */

class ImageManager {
    
    /**
     * Percorsi base per le immagini
     */
    const UPLOADS_BASE = '/uploads/experiences';
    const ADMIN_UPLOADS_BASE = '/admin/uploads/events';
    
    /**
     * Tipi di immagine consentiti
     */
    const ALLOWED_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    
    /**
     * Dimensione massima file (5MB)
     */
    const MAX_FILE_SIZE = 5 * 1024 * 1024;
    
    /**
     * Nomi standard per i file
     */
    const IMAGE_NAMES = [
        'main' => 'main_image',
        'hero' => 'hero_image',
        'gallery' => 'gallery_'
    ];
    
    /**
     * Ottiene il percorso completo della directory per un evento
     */
    public static function getEventDirectory($eventId) {
        return BASEPATH . self::UPLOADS_BASE . '/' . $eventId;
    }    
    /**
     * Ottiene l'URL base per le immagini di un evento
     */
    public static function getEventImageUrl($eventId, $filename = null) {
        $baseUrl = BASE_URL . self::UPLOADS_BASE . '/' . $eventId;
        return $filename ? $baseUrl . '/' . $filename : $baseUrl;
    }
    
    /**
     * Crea la directory per un evento se non esiste
     */
    public static function ensureEventDirectory($eventId) {
        $dir = self::getEventDirectory($eventId);
        if (!is_dir($dir)) {
            $created = mkdir($dir, 0755, true);
            if (!$created) {
                error_log("❌ ImageManager: Impossibile creare directory {$dir}");
                return false;
            }
            error_log("✅ ImageManager: Directory creata {$dir}");
        }
        return true;
    }
    
    /**
     * Valida un file upload
     */
    public static function validateUpload($file) {
        if (!isset($file['error']) || is_array($file['error'])) {
            error_log("❌ ImageManager: Errore nel file upload");
            return ['success' => false, 'error' => 'Errore nel file upload'];
        }
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            error_log("❌ ImageManager: Upload error code: " . $file['error']);
            return ['success' => false, 'error' => 'Errore durante l\'upload (codice: ' . $file['error'] . ')'];
        }
        
        if (!in_array($file['type'], self::ALLOWED_TYPES)) {
            error_log("❌ ImageManager: Tipo file non consentito: " . $file['type']);
            return ['success' => false, 'error' => 'Tipo file non consentito'];
        }
        
        if ($file['size'] > self::MAX_FILE_SIZE) {
            error_log("❌ ImageManager: File troppo grande: " . $file['size']);
            return ['success' => false, 'error' => 'File troppo grande'];
        }
        
        return ['success' => true];
    }
    
    /**
     * Elimina tutte le immagini di un evento
     */
    public static function deleteAllEventImages($eventId) {
        $dir = self::getEventDirectory($eventId);
        if (!is_dir($dir)) {
            return true; // Directory non esiste, niente da fare
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        $deleted = 0;
        
        foreach ($files as $file) {
            $filePath = $dir . '/' . $file;
            if (is_file($filePath) && unlink($filePath)) {
                $deleted++;
                error_log("✅ ImageManager: File eliminato: {$filePath}");
            }
        }
        
        error_log("✅ ImageManager: Eliminati {$deleted} file per evento {$eventId}");
        
        // Prova a eliminare la directory se è vuota
        if (count(array_diff(scandir($dir), ['.', '..'])) === 0) {
            rmdir($dir);
            error_log("✅ ImageManager: Directory eliminata: {$dir}");
        }
        
        return $deleted;
    }
    
    /**
     * Elimina una specifica immagine
     */
    public static function deleteImage($eventId, $filename) {
        $filePath = self::getEventDirectory($eventId) . '/' . $filename;
        if (file_exists($filePath) && unlink($filePath)) {
            error_log("✅ ImageManager: Immagine eliminata: {$filePath}");
            return true;
        }
        return false;
    }
    
    /**
     * Carica un'immagine hero per un evento
     */
    public static function uploadHeroImage($eventId, $file) {
        $validation = self::validateUpload($file);
        if (!$validation['success']) {
            return $validation;
        }
        
        if (!self::ensureEventDirectory($eventId)) {
            return ['success' => false, 'error' => "Impossibile creare la directory per l'evento {$eventId}"];
        }
        
        // Elimina l'immagine hero esistente
        self::deleteHeroImage($eventId);
        
        // Genera il nome file standard
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = self::IMAGE_NAMES['hero'] . '.' . $extension;
        $destination = self::getEventDirectory($eventId) . '/' . $filename;
        
        // Sposta il file
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            error_log("✅ ImageManager: Hero image caricata: {$destination}");
            
            // Restituisci percorso senza / iniziale per coerenza con il database
            $basePath = ltrim(self::UPLOADS_BASE, '/');
            $relativePath = $basePath . '/' . $eventId . '/' . $filename;
            error_log("✅ ImageManager: Hero image path restituito: {$relativePath}");
            error_log("✅ ImageManager: Hero image path completo: " . BASEPATH . '/' . $relativePath);
            error_log("✅ ImageManager: Hero image file esiste: " . (file_exists(BASEPATH . '/' . $relativePath) ? 'YES' : 'NO'));
            return ['success' => true, 'path' => $relativePath];
        }
        
        error_log("❌ ImageManager: Impossibile spostare il file uploadato");
        return ['success' => false, 'error' => 'Impossibile spostare il file uploadato'];
    }
    
    /**
     * Carica un'immagine principale per un evento
     */
    public static function uploadMainImage($eventId, $file) {
        $validation = self::validateUpload($file);
        if (!$validation['success']) {
            return $validation;
        }
        
        if (!self::ensureEventDirectory($eventId)) {
            return ['success' => false, 'error' => "Impossibile creare la directory per l'evento {$eventId}"];
        }
        
        // Elimina l'immagine principale esistente
        self::deleteMainImage($eventId);
        
        // Genera il nome file standard
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = self::IMAGE_NAMES['main'] . '.' . $extension;
        $destination = self::getEventDirectory($eventId) . '/' . $filename;
        
        // Sposta il file
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            error_log("✅ ImageManager: Main image caricata: {$destination}");
            
            // Restituisci percorso senza / iniziale per coerenza con il database
            $basePath = ltrim(self::UPLOADS_BASE, '/');
            $relativePath = $basePath . '/' . $eventId . '/' . $filename;
            error_log("✅ ImageManager: Main image path restituito: {$relativePath}");
            error_log("✅ ImageManager: Main image path completo: " . BASEPATH . '/' . $relativePath);
            error_log("✅ ImageManager: Main image file esiste: " . (file_exists(BASEPATH . '/' . $relativePath) ? 'YES' : 'NO'));
            return ['success' => true, 'path' => $relativePath];
        }
        
        error_log("❌ ImageManager: Impossibile spostare il file uploadato");
        return ['success' => false, 'error' => 'Impossibile spostare il file uploadato'];
    }
    
    /**
     * Elimina l'immagine hero di un evento
     */
    public static function deleteHeroImage($eventId) {
        $dir = self::getEventDirectory($eventId);
        if (!is_dir($dir)) {
            return true;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        $deleted = false;
        
        foreach ($files as $file) {
            if (strpos($file, self::IMAGE_NAMES['hero']) === 0) {
                if (unlink($dir . '/' . $file)) {
                    error_log("✅ ImageManager: Hero image eliminata: {$dir}/{$file}");
                    $deleted = true;
                }
            }
        }
        
        return $deleted;
    }
    
    /**
     * Elimina l'immagine principale di un evento
     */
    public static function deleteMainImage($eventId) {
        $dir = self::getEventDirectory($eventId);
        if (!is_dir($dir)) {
            return true;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        $deleted = false;
        
        foreach ($files as $file) {
            if (strpos($file, self::IMAGE_NAMES['main']) === 0) {
                if (unlink($dir . '/' . $file)) {
                    error_log("✅ ImageManager: Main image eliminata: {$dir}/{$file}");
                    $deleted = true;
                }
            }
        }
        
        return $deleted;
    }
    
    /**
     * Pulisce tutte le immagini orfane (senza evento corrispondente)
     */
    public static function cleanupOrphanImages() {
        $uploadsDir = BASEPATH . self::UPLOADS_BASE;
        if (!is_dir($uploadsDir)) {
            return 0;
        }
        
        $cleaned = 0;
        $directories = array_diff(scandir($uploadsDir), ['.', '..']);
        
        foreach ($directories as $dir) {
            $dirPath = $uploadsDir . '/' . $dir;
            
            // Controlla se è una directory numerica (ID evento)
            if (is_dir($dirPath) && is_numeric($dir)) {
                $eventId = (int)$dir;
                
                // Verifica se l'evento esiste nel database
                $sql = "SELECT id FROM events WHERE id = {$eventId}";
                $result = db_fetch_one($sql);
                
                if (!$result) {
                    // L'evento non esiste, elimina tutte le immagini
                    $deleted = self::deleteAllEventImages($eventId);
                    $cleaned++;
                    error_log("✅ ImageManager: Pulita directory orfana per evento {$eventId}");
                }
            }
        }
        
        error_log("✅ ImageManager: Pulite {$cleaned} directory orfane");
        return $cleaned;
    }
    
    /**
     * Ottiene tutte le immagini di un evento
     */
    public static function getEventImages($eventId) {
        $dir = self::getEventDirectory($eventId);
        if (!is_dir($dir)) {
            return [];
        }
        
        $images = [];
        $files = array_diff(scandir($dir), ['.', '..']);
        
        foreach ($files as $file) {
            $filePath = $dir . '/' . $file;
            if (is_file($filePath)) {
                $images[] = [
                    'filename' => $file,
                    'path' => self::UPLOADS_BASE . '/' . $eventId . '/' . $file,
                    'url' => self::getEventImageUrl($eventId, $file),
                    'size' => filesize($filePath),
                    'modified' => filemtime($filePath)
                ];
            }
        }
        
        return $images;
    }
    
    /**
     * Genera URL con cache busting
     */
    public static function getCacheBustedUrl($path) {
        if (empty($path)) {
            return null;
        }
        
        $fullPath = BASEPATH . '/' . ltrim($path, '/');
        if (file_exists($fullPath)) {
            $timestamp = filemtime($fullPath);
            return $path . '?v=' . $timestamp;
        }
        
        return $path;
    }

    /**
     * Aggiorna i percorsi delle immagini di un evento nel database.
     *
     * @param int $eventId ID dell'evento.
     * @param string|null $mainImagePath Percorso dell'immagine principale.
     * @param string|null $heroImagePath Percorso dell'immagine hero.
     * @return bool True se l'aggiornamento ha avuto successo, altrimenti false.
     */
    public function updateEventImagePaths($eventId, $mainImagePath = null, $heroImagePath = null)
    {
        if (!$this->pdo) {
            return false;
        }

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

        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            // Log dell'errore
            error_log("Errore nell'aggiornamento dei percorsi delle immagini: " . $e->getMessage());
            return false;
        }
    }
}