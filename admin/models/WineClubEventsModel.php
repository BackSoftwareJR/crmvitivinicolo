<?php
/**
 * Wine Club Events Model
 * 
 * Gestisce gli eventi dedicati del Wine Club
 * 
 * @version 1.0
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__, 2));
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
} else {
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
}

class WineClubEventsModel {
    
    /**
     * Ottiene tutti gli eventi
     * 
     * @param array $filters Filtri opzionali
     * @return array Array di eventi
     */
    public static function getAllEvents($filters = []) {
        $sql = "SELECT * FROM wine_club_events WHERE 1=1";
        $params = [];
        $types = '';
        
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $sql .= " AND is_active = ?";
            $params[] = $filters['is_active'];
            $types .= 'i';
        }
        
        if (!empty($filters['month'])) {
            $sql .= " AND event_month = ?";
            $params[] = $filters['month'];
            $types .= 'i';
        }
        
        if (!empty($filters['year'])) {
            $sql .= " AND event_year = ?";
            $params[] = $filters['year'];
            $types .= 'i';
        }
        
        if (!empty($filters['access_type'])) {
            $sql .= " AND access_type = ?";
            $params[] = $filters['access_type'];
            $types .= 's';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (title LIKE ? OR description LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ss';
        }
        
        $sql .= " ORDER BY event_date ASC, sort_order ASC";
        
        return db_fetch_all($sql, $params, $types);
    }
    
    /**
     * Ottiene un evento per ID
     * 
     * @param int $event_id ID dell'evento
     * @return array|null Dati dell'evento
     */
    public static function getEventById($event_id) {
        $sql = "SELECT * FROM wine_club_events WHERE id = ?";
        return db_fetch_assoc($sql, [$event_id], 'i');
    }
    
    /**
     * Ottiene tutti gli eventi attivi (mostrati a tutti gli utenti)
     * Le CTA vengono gestite nella pagina pubblica in base allo stato dell'utente
     * 
     * @return array Array di eventi attivi
     */
    public static function getAllActiveEvents() {
        $sql = "SELECT * FROM wine_club_events WHERE is_active = 1 AND event_date >= CURDATE() ORDER BY event_date ASC, sort_order ASC";
        return db_fetch_all($sql);
    }
    
    /**
     * Crea un nuovo evento
     * 
     * @param array $event_data Dati dell'evento
     * @return int|false ID dell'evento creato o false in caso di errore
     */
    public static function createEvent($event_data) {
        $event_date = $event_data['event_date'];
        $event_month = (int)date('n', strtotime($event_date));
        $event_year = (int)date('Y', strtotime($event_date));
        
        $data = [
            'title' => $event_data['title'],
            'description' => $event_data['description'] ?? null,
            'event_date' => $event_date,
            'end_date' => $event_data['end_date'] ?? null,
            'event_month' => $event_month,
            'event_year' => $event_year,
            'access_type' => $event_data['access_type'] ?? 'wine_club',
            'is_active' => $event_data['is_active'] ?? 1,
            'email_subject' => $event_data['email_subject'] ?? null,
            'sort_order' => $event_data['sort_order'] ?? 0
        ];
        
        return db_insert('wine_club_events', $data);
    }
    
    /**
     * Aggiorna un evento
     * 
     * @param int $event_id ID dell'evento
     * @param array $event_data Dati aggiornati
     * @return bool
     */
    public static function updateEvent($event_id, $event_data) {
        $event_date = $event_data['event_date'];
        $event_month = (int)date('n', strtotime($event_date));
        $event_year = (int)date('Y', strtotime($event_date));
        
        $data = [
            'title' => $event_data['title'],
            'description' => $event_data['description'] ?? null,
            'event_date' => $event_date,
            'end_date' => $event_data['end_date'] ?? null,
            'event_month' => $event_month,
            'event_year' => $event_year,
            'access_type' => $event_data['access_type'] ?? 'wine_club',
            'is_active' => $event_data['is_active'] ?? 1,
            'email_subject' => $event_data['email_subject'] ?? null,
            'sort_order' => $event_data['sort_order'] ?? 0
        ];
        
        return db_update('wine_club_events', $data, 'id = ?', 'i', [$event_id]);
    }
    
    /**
     * Elimina un evento (soft delete impostando is_active = 0)
     * 
     * @param int $event_id ID dell'evento
     * @return bool
     */
    public static function deleteEvent($event_id) {
        return db_update('wine_club_events', ['is_active' => 0], 'id = ?', 'i', [$event_id]);
    }
    
    /**
     * Elimina definitivamente un evento
     * 
     * @param int $event_id ID dell'evento
     * @return bool
     */
    public static function permanentDeleteEvent($event_id) {
        return db_delete('wine_club_events', 'id = ?', 'i', [$event_id]);
    }
    
    /**
     * Ottiene statistiche eventi
     * 
     * @return array Statistiche
     */
    public static function getStats() {
        $stats = [
            'total' => 0,
            'active' => 0,
            'upcoming' => 0,
            'by_access_type' => []
        ];
        
        try {
            $stats['total'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_events")['count'];
            $stats['active'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_events WHERE is_active = 1")['count'];
            $stats['upcoming'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_events WHERE is_active = 1 AND event_date >= CURDATE()")['count'];
            
            // Statistiche per tipo di accesso
            $access_types = db_fetch_all("SELECT access_type, COUNT(*) as count FROM wine_club_events WHERE is_active = 1 GROUP BY access_type");
            foreach ($access_types as $type) {
                $stats['by_access_type'][$type['access_type']] = $type['count'];
            }
        } catch (Exception $e) {
            // Se la tabella non esiste ancora
        }
        
        return $stats;
    }
}

