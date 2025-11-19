<?php
/**
 * Wine Group Model
 * 
 * Gestisce i gruppi di utenti del Wine Club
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

class WineGroupModel {
    
    /**
     * Ottiene tutti i gruppi
     * 
     * @param array $filters Filtri opzionali
     * @return array Array di gruppi
     */
    public static function getAllGroups($filters = []) {
        $sql = "SELECT * FROM wine_club_groups WHERE 1=1";
        $params = [];
        $types = '';
        
        if (!empty($filters['is_active'])) {
            $sql .= " AND is_active = ?";
            $params[] = $filters['is_active'];
            $types .= 'i';
        }
        
        if (!empty($filters['is_default'])) {
            $sql .= " AND is_default = ?";
            $params[] = $filters['is_default'];
            $types .= 'i';
        }
        
        $sql .= " ORDER BY is_default DESC, name ASC";
        
        return db_fetch_all($sql, $params, $types);
    }
    
    /**
     * Ottiene un gruppo per ID
     * 
     * @param int $group_id ID del gruppo
     * @return array|null Dati del gruppo
     */
    public static function getGroupById($group_id) {
        $sql = "SELECT * FROM wine_club_groups WHERE id = ?";
        return db_fetch_assoc($sql, [$group_id], 'i');
    }
    
    /**
     * Ottiene il gruppo predefinito
     * 
     * @return array|null Dati del gruppo predefinito
     */
    public static function getDefaultGroup() {
        $sql = "SELECT * FROM wine_club_groups WHERE is_default = 1 AND is_active = 1 LIMIT 1";
        return db_fetch_assoc($sql);
    }
    
    /**
     * Crea un nuovo gruppo
     * 
     * @param array $data Dati del gruppo
     * @return int|false ID del gruppo creato o false in caso di errore
     */
    public static function createGroup($data) {
        $required_fields = ['name'];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field])) {
                return false;
            }
        }
        
        return db_insert('wine_club_groups', $data);
    }
    
    /**
     * Aggiorna un gruppo
     * 
     * @param int $group_id ID del gruppo
     * @param array $data Nuovi dati
     * @return bool True se aggiornato con successo
     */
    public static function updateGroup($group_id, $data) {
        return db_update('wine_club_groups', $data, 'id = ?', 'i', [$group_id]);
    }
    
    /**
     * Elimina un gruppo (soft delete)
     * 
     * @param int $group_id ID del gruppo
     * @return bool True se eliminato con successo
     */
    public static function deleteGroup($group_id) {
        // Non permettere l'eliminazione del gruppo predefinito
        $group = self::getGroupById($group_id);
        if ($group && $group['is_default']) {
            return false;
        }
        
        return db_update('wine_club_groups', ['is_active' => 0], 'id = ?', 'i', [$group_id]);
    }
    
    /**
     * Ottiene gli utenti di un gruppo
     * 
     * @param int $group_id ID del gruppo
     * @return array Array di utenti
     */
    public static function getGroupUsers($group_id) {
        $sql = "
            SELECT u.*, uga.assigned_at
            FROM users u
            JOIN user_group_assignments uga ON u.id = uga.user_id
            WHERE uga.group_id = ? 
            AND u.wine_club = 'iscritto'
            AND u.wine_club_status = 'attivo'
            AND u.is_active = 1
            ORDER BY uga.assigned_at DESC
        ";
        
        return db_fetch_all($sql, [$group_id], 'i');
    }
    
    /**
     * Ottiene gli utenti che sono attualmente in un gruppo specifico
     * (basato sul campo current_group_id)
     * 
     * @param int $group_id ID del gruppo
     * @return array Lista degli utenti nel gruppo
     */
    public static function getUsersInGroup($group_id) {
        $sql = "
            SELECT u.*, 
                   COALESCE(uga.assigned_at, u.created_at) as assigned_at,
                   COALESCE(uga.assigned_by, 1) as assigned_by
            FROM users u
            LEFT JOIN user_group_assignments uga ON u.id = uga.user_id AND uga.group_id = ?
            WHERE u.current_group_id = ? 
            AND u.is_active = 1
            AND u.wine_club = 'iscritto'
            AND u.wine_club_status = 'attivo'
            ORDER BY u.first_name, u.last_name
        ";
        
        return db_fetch_all($sql, [$group_id, $group_id], 'ii');
    }
    
    /**
     * Ottiene i vini di un gruppo
     * 
     * @param int $group_id ID del gruppo
     * @return array Array di vini
     */
    public static function getGroupWines($group_id) {
        $sql = "
            SELECT wc.*
            FROM wine_collection wc
            JOIN wine_group_assignments wga ON wc.id = wga.wine_id
            WHERE wga.group_id = ? AND wc.is_active = 1
            ORDER BY wc.vintage DESC, wc.name ASC
        ";
        
        return db_fetch_all($sql, [$group_id], 'i');
    }
    
    /**
     * Assegna un utente a un gruppo
     * 
     * @param int $user_id ID dell'utente
     * @param int $group_id ID del gruppo
     * @return bool True se assegnato con successo
     */
    public static function assignUserToGroup($user_id, $group_id) {
        // Inizia transazione
        db_begin_transaction();
        
        try {
            // Verifica che l'utente sia un membro attivo del Wine Club
            $user = db_fetch_assoc("
                SELECT current_group_id, wine_club, wine_club_status, is_active 
                FROM users 
                WHERE id = ?
            ", [$user_id], 'i');
            
            if (!$user) {
                throw new Exception('Utente non trovato');
            }
            
            if ($user['wine_club'] !== 'iscritto' || $user['wine_club_status'] !== 'attivo' || !$user['is_active']) {
                throw new Exception('L\'utente deve essere un membro attivo del Wine Club');
            }
            
            // Se l'utente è già nel gruppo, non fare nulla
            if ($user['current_group_id'] == $group_id) {
                db_rollback();
                return true; // Già nel gruppo corretto
            }
            
            // Rimuovi l'utente da tutti gli altri gruppi (un utente può essere solo in un gruppo)
            // Prima rimuovi dalle assegnazioni esistenti
            db_delete('user_group_assignments', 'user_id = ?', 'i', [$user_id]);
            
            // Assegna l'utente al nuovo gruppo
            $data = [
                'user_id' => $user_id,
                'group_id' => $group_id,
                'assigned_by' => $_SESSION['cantina_user_id'] ?? null
            ];
            
            $result = db_insert('user_group_assignments', $data) !== false;
            
            if ($result) {
                // Aggiorna il campo current_group_id nella tabella users
                $update_result = db_update('users', 
                    ['current_group_id' => $group_id], 
                    'id = ?', 
                    'i', 
                    [$user_id]
                );
                
                if (!$update_result) {
                    throw new Exception('Errore nell\'aggiornamento del gruppo utente');
                }
            }
            
            // Commit transazione
            db_commit();
            return $result;
            
        } catch (Exception $e) {
            // Rollback in caso di errore
            db_rollback();
            return false;
        }
    }
    
    /**
     * Rimuove un utente da tutti i gruppi
     * 
     * @param int $user_id ID dell'utente
     * @return bool True se rimosso con successo
     */
    public static function removeUserFromAllGroups($user_id) {
        // Inizia transazione
        db_begin_transaction();
        
        try {
            // Verifica che l'utente sia un membro attivo del Wine Club
            $user = db_fetch_assoc("
                SELECT wine_club, wine_club_status, is_active 
                FROM users 
                WHERE id = ?
            ", [$user_id], 'i');
            
            if (!$user) {
                throw new Exception('Utente non trovato');
            }
            
            if ($user['wine_club'] !== 'iscritto' || $user['wine_club_status'] !== 'attivo' || !$user['is_active']) {
                throw new Exception('L\'utente deve essere un membro attivo del Wine Club');
            }
            
            // Rimuovi dalle assegnazioni
            $result = db_delete('user_group_assignments', 'user_id = ?', 'i', [$user_id]);
            
            // Assegna al gruppo Wine Club predefinito (ID = 1)
            $update_result = db_update('users', 
                ['current_group_id' => 1], 
                'id = ?', 
                'i', 
                [$user_id]
            );
            
            if (!$update_result) {
                throw new Exception('Errore nell\'assegnazione al gruppo predefinito');
            }
            
            // Commit transazione
            db_commit();
            return true;
            
        } catch (Exception $e) {
            // Rollback in caso di errore
            db_rollback();
            return false;
        }
    }
    
    /**
     * Rimuove un utente da un gruppo specifico
     * 
     * @param int $user_id ID dell'utente
     * @param int $group_id ID del gruppo
     * @return bool True se rimosso con successo
     */
    public static function removeUserFromGroup($user_id, $group_id) {
        // Inizia transazione
        db_begin_transaction();
        
        try {
            // Verifica che l'utente sia un membro attivo del Wine Club
            $user = db_fetch_assoc("
                SELECT wine_club, wine_club_status, is_active 
                FROM users 
                WHERE id = ?
            ", [$user_id], 'i');
            
            if (!$user) {
                throw new Exception('Utente non trovato');
            }
            
            if ($user['wine_club'] !== 'iscritto' || $user['wine_club_status'] !== 'attivo' || !$user['is_active']) {
                throw new Exception('L\'utente deve essere un membro attivo del Wine Club');
            }
            
            // Rimuovi dalle assegnazioni
            $result = db_delete('user_group_assignments', 'user_id = ? AND group_id = ?', 'ii', [$user_id, $group_id]);
            
            // Assegna al gruppo Wine Club predefinito (ID = 1)
            $update_result = db_update('users', 
                ['current_group_id' => 1], 
                'id = ?', 
                'i', 
                [$user_id]
            );
            
            if (!$update_result) {
                throw new Exception('Errore nell\'assegnazione al gruppo predefinito');
            }
            
            // Commit transazione
            db_commit();
            return true;
            
        } catch (Exception $e) {
            // Rollback in caso di errore
            db_rollback();
            return false;
        }
    }
    
    /**
     * Assegna un vino a un gruppo
     * 
     * @param int $wine_id ID del vino
     * @param int $group_id ID del gruppo
     * @return bool True se assegnato con successo
     */
    public static function assignWineToGroup($wine_id, $group_id) {
        $data = [
            'wine_id' => $wine_id,
            'group_id' => $group_id
        ];
        
        return db_insert('wine_group_assignments', $data) !== false;
    }
    
    /**
     * Rimuove un vino da un gruppo
     * 
     * @param int $wine_id ID del vino
     * @param int $group_id ID del gruppo
     * @return bool True se rimosso con successo
     */
    public static function removeWineFromGroup($wine_id, $group_id) {
        return db_delete('wine_group_assignments', 'wine_id = ? AND group_id = ?', 'ii', [$wine_id, $group_id]);
    }
    
    /**
     * Ottiene il gruppo di un utente
     * 
     * @param int $user_id ID dell'utente
     * @return array|null Dati del gruppo
     */
    public static function getUserGroup($user_id) {
        $sql = "
            SELECT wcg.*
            FROM wine_club_groups wcg
            JOIN user_group_assignments uga ON wcg.id = uga.group_id
            WHERE uga.user_id = ? AND wcg.is_active = 1
            LIMIT 1
        ";
        
        $group = db_fetch_assoc($sql, [$user_id], 'i');
        
        // Se l'utente non è in nessun gruppo, restituisci il gruppo predefinito
        if (!$group) {
            $group = self::getDefaultGroup();
        }
        
        return $group;
    }
    
    /**
     * Ottiene le statistiche dei gruppi
     * 
     * @return array Statistiche
     */
    public static function getGroupsStats() {
        // Usa subquery separate per evitare problemi con COUNT multipli in JOIN multipli
        // Conta solo gli utenti attivi del Wine Club (come in getGroupUsers)
        $sql = "
            SELECT 
                wcg.id,
                wcg.name,
                wcg.is_default,
                wcg.description,
                COALESCE((
                    SELECT COUNT(DISTINCT uga.user_id)
                    FROM user_group_assignments uga
                    INNER JOIN users u ON u.id = uga.user_id
                    WHERE uga.group_id = wcg.id
                    AND u.wine_club = 'iscritto'
                    AND u.wine_club_status = 'attivo'
                    AND u.is_active = 1
                ), 0) as user_count,
                COALESCE((
                    SELECT COUNT(DISTINCT wga.wine_id)
                    FROM wine_group_assignments wga
                    INNER JOIN wine_collection wc ON wc.id = wga.wine_id
                    WHERE wga.group_id = wcg.id
                    AND wc.is_active = 1
                ), 0) as wine_count
            FROM wine_club_groups wcg
            WHERE wcg.is_active = 1
            ORDER BY wcg.is_default DESC, wcg.name ASC
        ";
        
        return db_fetch_all($sql);
    }
    
    /**
     * Ottiene gli utenti non assegnati a nessun gruppo
     * 
     * @return array Array di utenti
     */
    public static function getUnassignedUsers() {
        $sql = "
            SELECT u.*
            FROM users u
            WHERE u.wine_club = 'iscritto' 
            AND u.id NOT IN (
                SELECT user_id FROM user_group_assignments
            )
            ORDER BY u.created_at DESC
        ";
        
        return db_fetch_all($sql);
    }
    
    /**
     * Assegna tutti gli utenti non assegnati al gruppo predefinito
     * 
     * @return int Numero di utenti assegnati
     */
    public static function assignUnassignedUsersToDefault() {
        $default_group = self::getDefaultGroup();
        if (!$default_group) {
            return 0;
        }
        
        $unassigned_users = self::getUnassignedUsers();
        $assigned_count = 0;
        
        foreach ($unassigned_users as $user) {
            if (self::assignUserToGroup($user['id'], $default_group['id'])) {
                $assigned_count++;
            }
        }
        
        return $assigned_count;
    }
    
    /**
     * Ottiene i vini disponibili per un gruppo
     * 
     * @param int $group_id ID del gruppo
     * @return array Array di vini
     */
    public static function getAvailableWinesForGroup($group_id) {
        $sql = "
            SELECT wc.*
            FROM wine_collection wc
            WHERE wc.is_active = 1 
            AND wc.available_bottles > 0
            AND wc.id NOT IN (
                SELECT wine_id FROM wine_group_assignments WHERE group_id = ?
            )
            ORDER BY wc.vintage DESC, wc.name ASC
        ";
        
        return db_fetch_all($sql, [$group_id], 'i');
    }
}
