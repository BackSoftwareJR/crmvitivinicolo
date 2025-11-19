<?php
/**
 * Ticket Model
 * 
 * Gestisce tutte le operazioni relative ai ticket di supporto
 * 
 * @version 1.0
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
}

class TicketModel {
    
    /**
     * Crea un nuovo ticket
     * 
     * @param array $data Dati del ticket
     * @return int|false ID del ticket creato o false in caso di errore
     */
    public static function createTicket($data) {
        // Rileva automaticamente informazioni del dispositivo
        $deviceInfo = self::detectDeviceInfo();
        
        // Dati base del ticket (senza codice ancora)
        $baseData = [
            'title' => $data['title'],
            'description' => $data['description'],
            'user_email' => $data['user_email'] ?? null,
            'user_name' => $data['user_name'] ?? null,
            'device_type' => $data['device_type'] ?? $deviceInfo['device_type'],
            'operating_system' => $data['operating_system'] ?? $deviceInfo['os'],
            'browser' => $data['browser'] ?? $deviceInfo['browser'],
            'url' => $data['url'] ?? ($_SERVER['HTTP_REFERER'] ?? null),
            'priority' => $data['priority'] ?? 'medium',
            'category' => $data['category'] ?? 'bug',
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ];

        // Prova inserimento con rigenerazione in caso di collisione (race condition)
        $maxAttempts = 5;
        for ($i = 0; $i < $maxAttempts; $i++) {
            $ticketData = $baseData;
            $ticketData['ticket_code'] = self::generateUniqueTicketCode();
            
            $ticketId = db_insert('tickets', $ticketData);
            if ($ticketId) {
                self::logActivity($ticketId, 'ticket_created', 'Ticket creato');
                return $ticketId;
            }
            // Se l'errore è una chiave duplicata (1062), riprova con un nuovo codice
            if (!empty($GLOBALS['DB_LAST_ERROR_CODE']) && (int)$GLOBALS['DB_LAST_ERROR_CODE'] === 1062) {
                continue;
            }
            break; // altro errore: interrompi il ciclo
        }

        return false;
    }

    /**
     * Genera un codice ticket univoco con prefisso mensile.
     * Formato: TKT-YYYYMM-#### (parte numerica a partire da 1000)
     */
    private static function generateUniqueTicketCode() {
        $currentMonth = date('Ym');
        $prefix = 'TKT-' . $currentMonth . '-';

        // Ricava l'ultimo codice del mese ordinando in modo decrescente
        $lastNumber = 999; // così il primo sarà 1000
        $stmt = db_prepared_query(
            'SELECT ticket_code FROM tickets WHERE ticket_code LIKE ? ORDER BY ticket_code DESC LIMIT 1',
            's',
            [$prefix . '%']
        );
        if ($stmt) {
            $res = $stmt->get_result();
            if ($res && ($row = $res->fetch_assoc())) {
                $code = $row['ticket_code'];
                $tail = substr($code, -4);
                if (ctype_digit($tail)) {
                    $lastNumber = max($lastNumber, (int)$tail);
                }
            }
            $stmt->close();
        }

        // Incrementa finché non trova un codice libero (gestisce rari casi di concorrenza)
        $attempts = 0;
        $maxAttempts = 25;
        $number = $lastNumber + 1;
        while ($attempts < $maxAttempts) {
            $code = $prefix . sprintf('%04d', $number);
            $check = db_prepared_query('SELECT 1 FROM tickets WHERE ticket_code = ? LIMIT 1', 's', [$code]);
            $exists = false;
            if ($check) {
                $r = $check->get_result();
                $exists = $r && $r->num_rows > 0;
                $check->close();
            }
            if (!$exists) {
                return $code;
            }
            $number++;
            $attempts++;
        }

        // Fallback ultra-sicuro con random se non trovato (probabilità collisione minima)
        try {
            $rand = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        } catch (Exception $e) {
            $rand = (string)random_int(1000, 9999);
        }
        return $prefix . $rand;
    }
    
    /**
     * Ottiene tutti i ticket con filtri opzionali
     * 
     * @param array $filters Filtri da applicare
     * @param int $limit Limite di risultati
     * @param int $offset Offset per paginazione
     * @return array Array di ticket
     */
    public static function getTickets($filters = [], $limit = 50, $offset = 0) {
        $where = [];
        $params = [];
        
        if (!empty($filters['status'])) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['priority'])) {
            $where[] = "priority = ?";
            $params[] = $filters['priority'];
        }
        
        if (!empty($filters['category'])) {
            $where[] = "category = ?";
            $params[] = $filters['category'];
        }
        
        if (!empty($filters['search'])) {
            $where[] = "(title LIKE ? OR description LIKE ? OR ticket_code LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT * FROM tickets $whereClause ORDER BY 
                CASE priority 
                    WHEN 'critical' THEN 1 
                    WHEN 'high' THEN 2 
                    WHEN 'medium' THEN 3 
                    WHEN 'low' THEN 4 
                END, 
                created_at DESC 
                LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = db_prepared_query($sql, str_repeat('s', count($params) - 2) . 'ii', $params);
        
        if ($stmt) {
            $result = $stmt->get_result();
            $tickets = [];
            while ($row = $result->fetch_assoc()) {
                $tickets[] = $row;
            }
            $stmt->close();
            return $tickets;
        }
        
        return [];
    }
    
    /**
     * Ottiene un singolo ticket per ID
     * 
     * @param int $ticketId ID del ticket
     * @return array|null Dati del ticket
     */
    public static function getTicket($ticketId) {
        $sql = "SELECT * FROM tickets WHERE id = ?";
        $stmt = db_prepared_query($sql, 'i', [$ticketId]);
        
        if ($stmt) {
            $result = $stmt->get_result();
            $ticket = $result->fetch_assoc();
            $stmt->close();
            return $ticket;
        }
        
        return null;
    }
    
    /**
     * Ottiene un ticket per codice
     * 
     * @param string $ticketCode Codice del ticket
     * @return array|null Dati del ticket
     */
    public static function getTicketByCode($ticketCode) {
        $sql = "SELECT * FROM tickets WHERE ticket_code = ?";
        $stmt = db_prepared_query($sql, 's', [$ticketCode]);
        
        if ($stmt) {
            $result = $stmt->get_result();
            $ticket = $result->fetch_assoc();
            $stmt->close();
            return $ticket;
        }
        
        return null;
    }
    
    /**
     * Aggiorna un ticket
     * 
     * @param int $ticketId ID del ticket
     * @param array $data Dati da aggiornare
     * @return bool True se l'aggiornamento è riuscito
     */
    public static function updateTicket($ticketId, $data) {
        $result = db_update('tickets', $data, 'id = ?', 'i', [$ticketId]);
        
        if ($result) {
            self::logActivity($ticketId, 'ticket_updated', 'Ticket aggiornato');
            return true;
        }
        
        return false;
    }
    
    /**
     * Elimina un ticket
     * 
     * @param int $ticketId ID del ticket
     * @return bool True se l'eliminazione è riuscita
     */
    public static function deleteTicket($ticketId) {
        $result = db_delete('tickets', 'id = ?', 'i', [$ticketId]);
        
        if ($result) {
            self::logActivity($ticketId, 'ticket_deleted', 'Ticket eliminato');
            return true;
        }
        
        return false;
    }
    
    /**
     * Aggiunge un commento a un ticket
     * 
     * @param int $ticketId ID del ticket
     * @param array $data Dati del commento
     * @return int|false ID del commento o false in caso di errore
     */
    public static function addComment($ticketId, $data) {
        $commentData = [
            'ticket_id' => $ticketId,
            'user_id' => $data['user_id'] ?? null,
            'user_name' => $data['user_name'],
            'user_email' => $data['user_email'] ?? null,
            'comment' => $data['comment'],
            'is_internal' => $data['is_internal'] ?? 0
        ];
        
        $commentId = db_insert('ticket_comments', $commentData);
        
        if ($commentId) {
            self::logActivity($ticketId, 'comment_added', 'Commento aggiunto');
            return $commentId;
        }
        
        return false;
    }
    
    /**
     * Ottiene i commenti di un ticket
     * 
     * @param int $ticketId ID del ticket
     * @param bool $includeInternal Se includere commenti interni
     * @return array Array di commenti
     */
    public static function getComments($ticketId, $includeInternal = true) {
        $sql = "SELECT * FROM ticket_comments WHERE ticket_id = ?";
        $params = [$ticketId];
        
        if (!$includeInternal) {
            $sql .= " AND is_internal = 0";
        }
        
        $sql .= " ORDER BY created_at ASC";
        
        $stmt = db_prepared_query($sql, 'i', $params);
        
        if ($stmt) {
            $result = $stmt->get_result();
            $comments = [];
            while ($row = $result->fetch_assoc()) {
                $comments[] = $row;
            }
            $stmt->close();
            return $comments;
        }
        
        return [];
    }
    
    /**
     * Carica un allegato per un ticket
     * 
     * @param int $ticketId ID del ticket
     * @param array $file Dati del file
     * @return int|false ID dell'allegato o false in caso di errore
     */
    public static function uploadAttachment($ticketId, $file) {
        $uploadDir = BASEPATH . '/uploads/tickets/' . $ticketId . '/';
        
        // Crea la directory se non esiste
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
        $filePath = $uploadDir . $fileName;
        
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            $attachmentData = [
                'ticket_id' => $ticketId,
                'file_name' => $file['name'],
                'file_path' => 'uploads/tickets/' . $ticketId . '/' . $fileName,
                'file_type' => $file['type'],
                'file_size' => $file['size']
            ];
            
            $attachmentId = db_insert('ticket_attachments', $attachmentData);
            
            if ($attachmentId) {
                self::logActivity($ticketId, 'attachment_uploaded', 'Allegato caricato: ' . $file['name']);
                return $attachmentId;
            }
        }
        
        return false;
    }
    
    /**
     * Ottiene gli allegati di un ticket
     * 
     * @param int $ticketId ID del ticket
     * @return array Array di allegati
     */
    public static function getAttachments($ticketId) {
        $sql = "SELECT * FROM ticket_attachments WHERE ticket_id = ? ORDER BY uploaded_at ASC";
        $stmt = db_prepared_query($sql, 'i', [$ticketId]);
        
        if ($stmt) {
            $result = $stmt->get_result();
            $attachments = [];
            while ($row = $result->fetch_assoc()) {
                $attachments[] = $row;
            }
            $stmt->close();
            return $attachments;
        }
        
        return [];
    }
    
    /**
     * Ottiene le statistiche dei ticket
     * 
     * @return array Statistiche
     */
    public static function getStats() {
        $stats = [];
        
        // Totale ticket
        $stats['total'] = db_count('tickets');
        
        // Ticket per status
        $stats['by_status'] = [
            'open' => db_count('tickets', "status = 'open'"),
            'in_progress' => db_count('tickets', "status = 'in_progress'"),
            'resolved' => db_count('tickets', "status = 'resolved'"),
            'closed' => db_count('tickets', "status = 'closed'")
        ];
        
        // Ticket per priorità
        $stats['by_priority'] = [
            'critical' => db_count('tickets', "priority = 'critical'"),
            'high' => db_count('tickets', "priority = 'high'"),
            'medium' => db_count('tickets', "priority = 'medium'"),
            'low' => db_count('tickets', "priority = 'low'")
        ];
        
        // Ticket per categoria
        $stats['by_category'] = [
            'bug' => db_count('tickets', "category = 'bug'"),
            'error' => db_count('tickets', "category = 'error'"),
            'feature_request' => db_count('tickets', "category = 'feature_request'"),
            'ui_issue' => db_count('tickets', "category = 'ui_issue'"),
            'performance' => db_count('tickets', "category = 'performance'"),
            'other' => db_count('tickets', "category = 'other'")
        ];
        
        // Ticket degli ultimi 7 giorni
        $stats['last_7_days'] = db_count('tickets', "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        
        return $stats;
    }
    
    /**
     * Logga un'attività per un ticket
     * 
     * @param int $ticketId ID del ticket
     * @param string $action Azione eseguita
     * @param string $description Descrizione dell'azione
     * @param string $oldValue Valore precedente (opzionale)
     * @param string $newValue Nuovo valore (opzionale)
     */
    private static function logActivity($ticketId, $action, $description, $oldValue = null, $newValue = null) {
        $activityData = [
            'ticket_id' => $ticketId,
            'user_id' => $_SESSION['user_id'] ?? null,
            'action' => $action,
            'description' => $description,
            'old_value' => $oldValue,
            'new_value' => $newValue
        ];
        
        db_insert('ticket_activities', $activityData);
    }
    
    /**
     * Rileva automaticamente le informazioni del dispositivo
     * 
     * @return array Informazioni del dispositivo
     */
    private static function detectDeviceInfo() {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $info = [
            'device_type' => 'pc',
            'os' => 'Unknown',
            'browser' => 'Unknown'
        ];
        
        // Rileva tipo dispositivo
        if (preg_match('/(iPad|Android.*Tablet)/i', $userAgent)) {
            $info['device_type'] = 'tablet';
        } elseif (preg_match('/(iPhone|Android.*Mobile|Mobile)/i', $userAgent)) {
            $info['device_type'] = 'phone';
        }
        
        // Rileva sistema operativo
        if (preg_match('/Windows NT (\d+\.\d+)/', $userAgent, $matches)) {
            $version = $matches[1];
            if ($version == '10.0') $info['os'] = 'Windows 10';
            elseif ($version == '6.3') $info['os'] = 'Windows 8.1';
            elseif ($version == '6.2') $info['os'] = 'Windows 8';
            elseif ($version == '6.1') $info['os'] = 'Windows 7';
            else $info['os'] = 'Windows ' . $version;
        } elseif (preg_match('/Mac OS X (\d+[._]\d+)/', $userAgent, $matches)) {
            $info['os'] = 'macOS ' . str_replace('_', '.', $matches[1]);
        } elseif (preg_match('/Android (\d+\.\d+)/', $userAgent, $matches)) {
            $info['os'] = 'Android ' . $matches[1];
        } elseif (preg_match('/iPhone OS (\d+[._]\d+)/', $userAgent, $matches)) {
            $info['os'] = 'iOS ' . str_replace('_', '.', $matches[1]);
        } elseif (preg_match('/Linux/', $userAgent)) {
            $info['os'] = 'Linux';
        }
        
        // Rileva browser
        if (preg_match('/Chrome\/(\d+)/', $userAgent, $matches)) {
            $info['browser'] = 'Chrome ' . $matches[1];
        } elseif (preg_match('/Firefox\/(\d+)/', $userAgent, $matches)) {
            $info['browser'] = 'Firefox ' . $matches[1];
        } elseif (preg_match('/Safari\/(\d+)/', $userAgent, $matches)) {
            $info['browser'] = 'Safari ' . $matches[1];
        } elseif (preg_match('/Edge\/(\d+)/', $userAgent, $matches)) {
            $info['browser'] = 'Edge ' . $matches[1];
        }
        
        return $info;
    }
} 