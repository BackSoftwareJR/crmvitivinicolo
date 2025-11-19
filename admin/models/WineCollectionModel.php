<?php
/**
 * Wine Collection Model
 * 
 * Gestisce la collezione vini del Wine Club
 * 
 * @version 1.0
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__, 2));
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
} else {
    // Se BASEPATH è già definito, carica solo le dipendenze necessarie
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
}

class WineCollectionModel {
    
    /**
     * Ottiene tutti i vini della collezione
     * 
     * @param array $filters Filtri opzionali
     * @return array Array di vini
     */
    public static function getAllWines($filters = []) {
        $sql = "SELECT * FROM wine_collection WHERE 1=1";
        $params = [];
        $types = '';
        
        if (!empty($filters['is_active'])) {
            $sql .= " AND is_active = ?";
            $params[] = $filters['is_active'];
            $types .= 'i';
        }
        
        if (!empty($filters['is_low_stock'])) {
            $sql .= " AND is_low_stock = ?";
            $params[] = $filters['is_low_stock'];
            $types .= 'i';
        }
        
        if (!empty($filters['vintage'])) {
            $sql .= " AND vintage = ?";
            $params[] = $filters['vintage'];
            $types .= 'i';
        }
        
        if (!empty($filters['format'])) {
            $sql .= " AND format = ?";
            $params[] = $filters['format'];
            $types .= 's';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (name LIKE ? OR description LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ss';
        }
        
        $sql .= " ORDER BY vintage DESC, name ASC";
        
        return db_fetch_all($sql, $params, $types);
    }
    
    /**
     * Ottiene un vino per ID
     * 
     * @param int $wine_id ID del vino
     * @return array|null Dati del vino
     */
    public static function getWineById($wine_id) {
        $sql = "SELECT * FROM wine_collection WHERE id = ?";
        return db_fetch_assoc($sql, [$wine_id], 'i');
    }
    
    /**
     * Ottiene i vini disponibili per un utente (basato sui suoi gruppi)
     * 
     * @param int $user_id ID dell'utente
     * @return array Array di vini disponibili
     */
    public static function getWinesForUser($user_id) {
        $sql = "
            SELECT DISTINCT wc.*, wcg.name as group_name
            FROM wine_collection wc
            JOIN wine_group_assignments wga ON wc.id = wga.wine_id
            JOIN wine_club_groups wcg ON wga.group_id = wcg.id
            WHERE wc.is_active = 1 
            AND wcg.is_active = 1
            AND wc.available_bottles > 0
            AND wcg.id = (
                SELECT current_group_id 
                FROM users 
                WHERE id = ? 
                AND wine_club = 'iscritto'
                AND wine_club_status = 'attivo'
                AND is_active = 1
            )
            ORDER BY wc.vintage DESC, wc.name ASC
        ";
        
        return db_fetch_all($sql, [$user_id], 'i');
    }
    
    /**
     * Crea un nuovo vino
     * 
     * @param array $data Dati del vino
     * @return int|false ID del vino creato o false in caso di errore
     */
    public static function createWine($data) {
        $required_fields = ['name', 'vintage', 'description', 'characteristics', 'available_bottles', 'format', 'member_price'];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field])) {
                return false;
            }
        }
        
        // Calcola automaticamente is_low_stock
        $data['is_low_stock'] = ($data['available_bottles'] <= ($data['low_stock_threshold'] ?? 5)) ? 1 : 0;
        
        $wine_id = db_insert('wine_collection', $data);
        
        if ($wine_id) {
            // Log della creazione
            self::logWineAction($wine_id, 'created', null, $data);
        }
        
        return $wine_id;
    }
    
    /**
     * Aggiorna un vino
     * 
     * @param int $wine_id ID del vino
     * @param array $data Nuovi dati
     * @return bool True se aggiornato con successo
     */
    public static function updateWine($wine_id, $data) {
        $old_wine = self::getWineById($wine_id);
        if (!$old_wine) {
            return false;
        }
        
        // Calcola automaticamente is_low_stock
        if (isset($data['available_bottles'])) {
            $threshold = $data['low_stock_threshold'] ?? $old_wine['low_stock_threshold'];
            $data['is_low_stock'] = ($data['available_bottles'] <= $threshold) ? 1 : 0;
        }
        
        $result = db_update('wine_collection', $data, 'id = ?', 'i', [$wine_id]);
        
        if ($result) {
            // Log dell'aggiornamento
            self::logWineAction($wine_id, 'updated', $old_wine, $data);
        }
        
        return $result;
    }
    
    /**
     * Elimina un vino (soft delete)
     * 
     * @param int $wine_id ID del vino
     * @return bool True se eliminato con successo
     */
    public static function deleteWine($wine_id) {
        $old_wine = self::getWineById($wine_id);
        if (!$old_wine) {
            return false;
        }
        
        $result = db_update('wine_collection', ['is_active' => 0], 'id = ?', 'i', [$wine_id]);
        
        if ($result) {
            // Log dell'eliminazione
            self::logWineAction($wine_id, 'deleted', $old_wine, null);
        }
        
        return $result;
    }
    
    /**
     * Aggiorna le scorte di un vino
     * 
     * @param int $wine_id ID del vino
     * @param int $new_quantity Nuova quantità
     * @return bool True se aggiornato con successo
     */
    public static function updateStock($wine_id, $new_quantity) {
        $wine = self::getWineById($wine_id);
        if (!$wine) {
            return false;
        }
        
        $old_quantity = $wine['available_bottles'];
        $data = ['available_bottles' => $new_quantity];
        
        $result = db_update('wine_collection', $data, 'id = ?', 'i', [$wine_id]);
        
        if ($result) {
            // Log dell'aggiornamento scorte
            self::logWineAction($wine_id, 'stock_updated', 
                ['available_bottles' => $old_quantity], 
                ['available_bottles' => $new_quantity]
            );
        }
        
        return $result;
    }
    
    /**
     * Ottiene le statistiche della collezione
     * 
     * @return array Statistiche
     */
    public static function getCollectionStats() {
        $sql = "
            SELECT 
                COUNT(*) as total_wines,
                SUM(available_bottles) as total_bottles,
                SUM(CASE WHEN is_low_stock = 1 THEN 1 ELSE 0 END) as low_stock_wines,
                AVG(member_price) as avg_price,
                MIN(member_price) as min_price,
                MAX(member_price) as max_price
            FROM wine_collection 
            WHERE is_active = 1
        ";
        
        return db_fetch_assoc($sql) ?: [];
    }
    
    /**
     * Registra un'azione sui vini
     * 
     * @param int $wine_id ID del vino
     * @param string $action Azione eseguita
     * @param array|null $old_values Valori precedenti
     * @param array|null $new_values Nuovi valori
     * @param int|null $changed_by ID dell'admin
     */
    private static function logWineAction($wine_id, $action, $old_values = null, $new_values = null, $changed_by = null) {
        $log_data = [
            'wine_id' => $wine_id,
            'action' => $action,
            'old_values' => $old_values ? json_encode($old_values) : null,
            'new_values' => $new_values ? json_encode($new_values) : null,
            'changed_by' => $changed_by ?: ($_SESSION['cantina_user_id'] ?? null)
        ];
        
        db_insert('wine_collection_logs', $log_data);
    }
    
    /**
     * Ottiene i vini con scorte basse
     * 
     * @return array Array di vini con scorte basse
     */
    public static function getLowStockWines() {
        $sql = "SELECT * FROM wine_collection WHERE is_active = 1 AND is_low_stock = 1 ORDER BY available_bottles ASC";
        return db_fetch_all($sql);
    }
    
    /**
     * Cerca vini
     * 
     * @param string $search_term Termine di ricerca
     * @return array Array di vini trovati
     */
    public static function searchWines($search_term) {
        $sql = "
            SELECT * FROM wine_collection 
            WHERE is_active = 1 
            AND (name LIKE ? OR description LIKE ? OR characteristics LIKE ?)
            ORDER BY vintage DESC, name ASC
        ";
        
        $search = '%' . $search_term . '%';
        return db_fetch_all($sql, [$search, $search, $search], 'sss');
    }
    
    /**
     * Ottiene i vini per lo shop con filtri
     * 
     * @param array $filters Filtri di ricerca
     * @return array Array di vini
     */
    public static function getWinesForShop($filters = []) {
        $sql = "SELECT wc.*, 
                       CASE 
                           WHEN wc.format = '1.5L' THEN 'Magnum'
                           ELSE wc.format
                       END as display_format
                FROM wine_collection wc 
                WHERE wc.is_active = 1";
        
        $params = [];
        $param_types = '';
        
        // Filtro per tipologia
        if (!empty($filters['wine_type'])) {
            $sql .= " AND wc.wine_type = ?";
            $params[] = $filters['wine_type'];
            $param_types .= 's';
        }
        
        // Filtro per annata
        if (!empty($filters['vintage'])) {
            $sql .= " AND wc.vintage_year = ?";
            $params[] = $filters['vintage'];
            $param_types .= 'i';
        }
        
        // Filtro per formato
        if (!empty($filters['format'])) {
            $sql .= " AND wc.format = ?";
            $params[] = $filters['format'];
            $param_types .= 's';
        }
        
        // Filtro per prezzo minimo
        if (!empty($filters['price_min'])) {
            $sql .= " AND wc.member_price >= ?";
            $params[] = $filters['price_min'];
            $param_types .= 'd';
        }
        
        // Filtro per prezzo massimo
        if (!empty($filters['price_max'])) {
            $sql .= " AND wc.member_price <= ?";
            $params[] = $filters['price_max'];
            $param_types .= 'd';
        }
        
        // Filtro per ricerca testuale
        if (!empty($filters['search'])) {
            $sql .= " AND (wc.name LIKE ? OR wc.description LIKE ?)";
            $search_term = '%' . $filters['search'] . '%';
            $params[] = $search_term;
            $params[] = $search_term;
            $param_types .= 'ss';
        }
        
        // Ordinamento
        $sort_options = [
            'name_asc' => 'wc.name ASC',
            'name_desc' => 'wc.name DESC',
            'price_asc' => 'wc.member_price ASC',
            'price_desc' => 'wc.member_price DESC',
            'vintage_asc' => 'wc.vintage_year ASC',
            'vintage_desc' => 'wc.vintage_year DESC'
        ];
        
        $sort = $filters['sort'] ?? 'name_asc';
        if (isset($sort_options[$sort])) {
            $sql .= " ORDER BY " . $sort_options[$sort];
        }
        
        $result = db_prepared_query($sql, $param_types, $params);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        
        return [];
    }
    
    /**
     * Ottiene le categorie per i filtri
     * 
     * @return array Array con le categorie
     */
    public static function getWineCategories() {
        $categories = [
            'types' => [],
            'vintages' => [],
            'formats' => []
        ];
        
        // Tipologie
        $sql = "SELECT DISTINCT wine_type FROM wine_collection WHERE is_active = 1 ORDER BY wine_type";
        $result = db_query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories['types'][] = $row['wine_type'];
            }
        }
        
        // Annate
        $sql = "SELECT DISTINCT vintage_year FROM wine_collection WHERE is_active = 1 ORDER BY vintage_year DESC";
        $result = db_query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories['vintages'][] = $row['vintage_year'];
            }
        }
        
        // Formati
        $sql = "SELECT DISTINCT format FROM wine_collection WHERE is_active = 1 ORDER BY format";
        $result = db_query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories['formats'][] = $row['format'];
            }
        }
        
        return $categories;
    }
    
    /**
     * Ottiene il range di prezzi
     * 
     * @return array Array con min e max
     */
    public static function getPriceRange() {
        $sql = "SELECT MIN(member_price) as min_price, MAX(member_price) as max_price 
                FROM wine_collection 
                WHERE is_active = 1";
        
        $result = db_query($sql);
        
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return [
                'min' => (float)$row['min_price'],
                'max' => (float)$row['max_price']
            ];
        }
        
        return ['min' => 0, 'max' => 0];
    }
    
}
