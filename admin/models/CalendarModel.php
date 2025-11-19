<?php
/**
 * CalendarModel
 * 
 * Gestisce la logica del calendario admin: slot, disponibilità, override
 */

require_once dirname(dirname(__DIR__)) . '/src/db.php';

class CalendarModel {
    
    /**
     * Ottiene gli slot per una settimana specifica
     * 
     * @param string $start_date Data inizio settimana (Y-m-d)
     * @return array
     */
    public static function getWeekSlots($start_date) {
        $start = new DateTime($start_date);
        $end = clone $start;
        $end->modify('+6 days');
        
        return self::getSlotsForDateRange($start->format('Y-m-d'), $end->format('Y-m-d'));
    }
    
    /**
     * Ottiene gli slot per un giorno specifico
     * 
     * @param string $date Data (Y-m-d)
     * @return array
     */
    public static function getDaySlots($date) {
        return self::getSlotsForDateRange($date, $date);
    }
    
    /**
     * Ottiene gli slot per un range di date
     * 
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    public static function getSlotsForDateRange($start_date, $end_date) {
        // Query eventi attivi nel range
        $sql = "SELECT e.*, 
                       COUNT(eb.id) as total_bookings,
                       SUM(eb.guests_count) as total_guests
                FROM events e
                LEFT JOIN experience_bookings eb ON e.id = eb.event_id 
                    AND eb.booking_date BETWEEN '$start_date' AND '$end_date'
                    AND eb.status IN ('confirmed', 'pending')
                WHERE e.is_active = 1
                GROUP BY e.id
                ORDER BY e.title";
        
        $events = db_fetch_all($sql);
        $slots = [];
        
        foreach ($events as $event) {
            $eventSlots = self::generateSlotsForEvent($event, $start_date, $end_date);
            $slots = array_merge($slots, $eventSlots);
        }
        
        // Ordina per data e ora
        usort($slots, function($a, $b) {
            $dateCompare = strcmp($a['date'], $b['date']);
            if ($dateCompare === 0) {
                return strcmp($a['time'], $b['time']);
            }
            return $dateCompare;
        });
        
        return $slots;
    }
    
    /**
     * Genera slot per un evento nel range di date
     * 
     * @param array $event
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    private static function generateSlotsForEvent($event, $start_date, $end_date) {
        $slots = [];
        $timeSlots = json_decode($event['time_slots'], true) ?: [];
        
        $current = new DateTime($start_date);
        $end = new DateTime($end_date);
        
        while ($current <= $end) {
            $dateStr = $current->format('Y-m-d');
            
            foreach ($timeSlots as $time) {
                $slot = [
                    'event_id' => $event['id'],
                    'event_title' => $event['title'],
                    'event_type' => $event['experience_type'],
                    'date' => $dateStr,
                    'time' => $time,
                    'datetime' => $dateStr . ' ' . $time,
                    'capacity' => $event['max_guests'],
                    'min_guests' => $event['min_guests'],
                    'price' => $event['price'],
                    'duration_hours' => $event['duration_hours'],
                    'location' => $event['location'],
                    'is_hidden' => $event['is_hidden']
                ];
                
                // Calcola disponibilità
                $availability = self::calculateSlotAvailability($event['id'], $dateStr, $time);
                $slot = array_merge($slot, $availability);
                
                // Applica override se presenti
                $override = self::getSlotOverride($event['id'], $dateStr, $time);
                if ($override) {
                    $slot = self::applyOverride($slot, $override);
                }
                
                $slots[] = $slot;
            }
            
            $current->modify('+1 day');
        }
        
        return $slots;
    }
    
    /**
     * Calcola disponibilità per uno slot specifico
     * 
     * @param int $event_id
     * @param string $date
     * @param string $time
     * @return array
     */
    public static function calculateSlotAvailability($event_id, $date, $time) {
        $sql = "SELECT 
                    COUNT(eb.id) as bookings_count,
                    SUM(eb.guests_count) as guests_booked
                FROM experience_bookings eb
                WHERE eb.event_id = $event_id
                AND eb.booking_date = '$date'
                AND eb.booking_time = '$time'
                AND eb.status IN ('confirmed', 'pending')";
        
        $result = db_fetch_assoc($sql);
        
        $bookingsCount = (int)($result['bookings_count'] ?? 0);
        $guestsBooked = (int)($result['guests_booked'] ?? 0);
        
        // Ottieni capacità dall'evento
        $eventSql = "SELECT max_guests FROM events WHERE id = $event_id";
        $event = db_fetch_assoc($eventSql);
        $capacity = (int)($event['max_guests'] ?? 0);
        
        $available = max(0, $capacity - $guestsBooked);
        
        // Determina stato slot
        $status = 'available';
        if ($available === 0) {
            $status = 'full';
        } elseif ($available <= 2) {
            $status = 'limited';
        }
        
        return [
            'bookings_count' => $bookingsCount,
            'guests_booked' => $guestsBooked,
            'guests_available' => $available,
            'status' => $status,
            'percentage_full' => $capacity > 0 ? round(($guestsBooked / $capacity) * 100) : 0
        ];
    }
    
    /**
     * Ottiene override per uno slot specifico
     * 
     * @param int $event_id
     * @param string $date
     * @param string $time
     * @return array|null
     */
    public static function getSlotOverride($event_id, $date, $time) {
        $sql = "SELECT * FROM calendar_overrides 
                WHERE event_id = $event_id 
                AND date = '$date' 
                AND time = '$time'
                ORDER BY created_at DESC 
                LIMIT 1";
        
        return db_fetch_assoc($sql);
    }
    
    /**
     * Applica override a uno slot
     * 
     * @param array $slot
     * @param array $override
     * @return array
     */
    private static function applyOverride($slot, $override) {
        switch ($override['override_type']) {
            case 'capacity':
                $newCapacity = (int)$override['value'];
                $slot['capacity'] = $newCapacity;
                $slot['override_capacity'] = $newCapacity;
                
                // Ricalcola disponibilità
                $available = max(0, $newCapacity - $slot['guests_booked']);
                $slot['guests_available'] = $available;
                $slot['percentage_full'] = $newCapacity > 0 ? round(($slot['guests_booked'] / $newCapacity) * 100) : 0;
                
                if ($available === 0) {
                    $slot['status'] = 'full';
                } elseif ($available <= 2) {
                    $slot['status'] = 'limited';
                } else {
                    $slot['status'] = 'available';
                }
                break;
                
            case 'hide':
                $slot['is_hidden'] = true;
                $slot['status'] = 'hidden';
                break;
                
            case 'note':
                $slot['admin_note'] = $override['note'];
                break;
                
            case 'manual_booking':
                $slot['manual_booking'] = true;
                $slot['admin_note'] = $override['note'];
                break;
        }
        
        $slot['has_override'] = true;
        $slot['override_type'] = $override['override_type'];
        $slot['override_note'] = $override['note'];
        
        return $slot;
    }
    
    /**
     * Crea o aggiorna override per uno slot
     * 
     * @param int $event_id
     * @param string $date
     * @param string $time
     * @param string $type
     * @param string $value
     * @param string $note
     * @param int $created_by
     * @return bool
     */
    public static function setSlotOverride($event_id, $date, $time, $type, $value, $note, $created_by) {
        // Rimuovi override esistente
        self::removeSlotOverride($event_id, $date, $time);
        
        $data = [
            'event_id' => $event_id,
            'date' => $date,
            'time' => $time,
            'override_type' => $type,
            'value' => $value,
            'note' => $note,
            'created_by' => $created_by,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        return db_insert('calendar_overrides', $data) !== false;
    }
    
    /**
     * Rimuove override per uno slot
     * 
     * @param int $event_id
     * @param string $date
     * @param string $time
     * @return bool
     */
    public static function removeSlotOverride($event_id, $date, $time) {
        return db_delete('calendar_overrides', 
            'event_id = ? AND date = ? AND time = ?', 
            'iss', 
            [$event_id, $date, $time]
        );
    }
    
    /**
     * Ottiene prenotazioni per uno slot specifico
     * 
     * @param int $event_id
     * @param string $date
     * @param string $time
     * @return array
     */
    public static function getSlotBookings($event_id, $date, $time) {
        $sql = "SELECT eb.*, u.email as user_email, u.first_name as user_first_name, u.last_name as user_last_name
                FROM experience_bookings eb
                LEFT JOIN users u ON eb.user_id = u.id
                WHERE eb.event_id = $event_id
                AND eb.booking_date = '$date'
                AND eb.booking_time = '$time'
                ORDER BY eb.created_at ASC";
        
        return db_fetch_all($sql);
    }
    
    /**
     * Ottiene statistiche calendario per dashboard
     * 
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    public static function getCalendarStats($start_date, $end_date) {
        $sql = "SELECT 
                    COUNT(DISTINCT e.id) as total_events,
                    COUNT(DISTINCT eb.id) as total_bookings,
                    SUM(eb.guests_count) as total_guests,
                    SUM(eb.total_amount) as total_revenue
                FROM events e
                LEFT JOIN experience_bookings eb ON e.id = eb.event_id 
                    AND eb.booking_date BETWEEN '$start_date' AND '$end_date'
                    AND eb.status = 'confirmed'
                WHERE e.is_active = 1";
        
        $stats = db_fetch_assoc($sql);
        
        // Calcola tasso di occupazione medio
        $occupancySql = "SELECT AVG(
                            (SELECT SUM(eb2.guests_count) 
                             FROM experience_bookings eb2 
                             WHERE eb2.event_id = e.id 
                             AND eb2.booking_date BETWEEN '$start_date' AND '$end_date'
                             AND eb2.status = 'confirmed') / e.max_guests * 100
                         ) as avg_occupancy
                         FROM events e 
                         WHERE e.is_active = 1 AND e.max_guests > 0";
        
        $occupancy = db_fetch_assoc($occupancySql);
        $stats['avg_occupancy'] = round($occupancy['avg_occupancy'] ?? 0, 1);
        
        return $stats;
    }
    
    /**
     * Cerca slot disponibili
     * 
     * @param array $filters
     * @return array
     */
    public static function searchSlots($filters = []) {
        $where = ['e.is_active = 1'];
        
        if (!empty($filters['date_from'])) {
            $where[] = "e.event_date >= '{$filters['date_from']}'";
        }
        
        if (!empty($filters['date_to'])) {
            $where[] = "e.event_date <= '{$filters['date_to']}'";
        }
        
        if (!empty($filters['type'])) {
            $where[] = "e.experience_type = '{$filters['type']}'";
        }
        
        if (!empty($filters['status'])) {
            switch ($filters['status']) {
                case 'available':
                    $where[] = "e.max_guests > (SELECT COALESCE(SUM(eb.guests_count), 0) FROM experience_bookings eb WHERE eb.event_id = e.id AND eb.status IN ('confirmed', 'pending'))";
                    break;
                case 'full':
                    $where[] = "e.max_guests <= (SELECT COALESCE(SUM(eb.guests_count), 0) FROM experience_bookings eb WHERE eb.event_id = e.id AND eb.status IN ('confirmed', 'pending'))";
                    break;
                case 'hidden':
                    $where[] = "e.is_hidden = 1";
                    break;
            }
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "SELECT e.*, 
                       COUNT(eb.id) as bookings_count,
                       SUM(eb.guests_count) as guests_booked
                FROM events e
                LEFT JOIN experience_bookings eb ON e.id = eb.event_id 
                    AND eb.status IN ('confirmed', 'pending')
                WHERE $whereClause
                GROUP BY e.id
                ORDER BY e.event_date ASC";
        
        return db_fetch_all($sql);
    }
    
    /**
     * Ottiene dati calendario per un range di date
     * 
     * @param string $start_date
     * @param string $end_date
     * @param array $filters
     * @return array
     */
    public static function getCalendarData($start_date, $end_date, $filters = []) {
        // Ottieni eventi
        $events = self::getEventsForCalendar($start_date, $end_date, $filters);
        
        // Ottieni override
        $overrides = self::getOverridesForCalendar($start_date, $end_date);
        
        return [
            'events' => $events,
            'overrides' => $overrides
        ];
    }
    
    /**
     * Ottiene eventi per il calendario
     * 
     * @param string $start_date
     * @param string $end_date
     * @param array $filters
     * @return array
     */
    private static function getEventsForCalendar($start_date, $end_date, $filters = []) {
        $where = ["e.is_active = 1"];
        $params = [];
        
        // Filtri
        if (!empty($filters['tags'])) {
            $tagIds = implode(',', array_map('intval', $filters['tags']));
            $where[] = "EXISTS (SELECT 1 FROM event_tag_relationships etr WHERE etr.event_id = e.id AND etr.tag_id IN ($tagIds))";
        }
        
        if (!empty($filters['event_types'])) {
            $types = "'" . implode("','", $filters['event_types']) . "'";
            $where[] = "e.experience_type IN ($types)";
        }
        
        if ($filters['visibility'] === 'visible') {
            $where[] = "e.is_hidden = 0";
        } elseif ($filters['visibility'] === 'hidden') {
            $where[] = "e.is_hidden = 1";
        }
        
        if (!empty($filters['languages'])) {
            $langs = "'" . implode("','", $filters['languages']) . "'";
            $where[] = "e.languages LIKE '%$langs%'";
        }
        
        $whereClause = 'WHERE ' . implode(' AND ', $where);
        
        $sql = "SELECT e.*, 
                       COUNT(eb.id) as booked_count,
                       GROUP_CONCAT(DISTINCT etr.tag_id) as tag_ids
                FROM events e
                LEFT JOIN experience_bookings eb ON e.id = eb.event_id 
                    AND eb.booking_date BETWEEN '$start_date' AND '$end_date'
                    AND eb.status IN ('confirmed', 'pending')
                LEFT JOIN event_tag_relationships etr ON e.id = etr.event_id
                $whereClause
                GROUP BY e.id
                ORDER BY e.date, e.time";
        
        $events = db_fetch_all($sql, $params);
        
        // Aggiungi tag per ogni evento
        foreach ($events as &$event) {
            if (!empty($event['tag_ids'])) {
                $tagIds = explode(',', $event['tag_ids']);
                $event['tags'] = self::getTagsByIds($tagIds);
            } else {
                $event['tags'] = [];
            }
        }
        
        return $events;
    }
    
    /**
     * Ottiene override per il calendario
     * 
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    private static function getOverridesForCalendar($start_date, $end_date) {
        $sql = "SELECT * FROM calendar_overrides 
                WHERE date BETWEEN '$start_date' AND '$end_date'
                ORDER BY date, time";
        
        return db_fetch_all($sql);
    }
    
    /**
     * Ottiene tutti i tag
     * 
     * @return array
     */
    public static function getAllTags() {
        $sql = "SELECT * FROM event_tags ORDER BY name_it";
        return db_fetch_all($sql);
    }
    
    /**
     * Ottiene tag per ID
     * 
     * @param array $tagIds
     * @return array
     */
    private static function getTagsByIds($tagIds) {
        if (empty($tagIds)) return [];
        
        $ids = implode(',', array_map('intval', $tagIds));
        $sql = "SELECT * FROM event_tags WHERE id IN ($ids)";
        return db_fetch_all($sql);
    }
    
    /**
     * Ottiene tipi di evento
     * 
     * @return array
     */
    public static function getEventTypes() {
        $sql = "SELECT DISTINCT experience_type FROM events WHERE is_active = 1 ORDER BY experience_type";
        $results = db_fetch_all($sql);
        
        return array_column($results, 'experience_type');
    }
    
    /**
     * Ottiene i dettagli completi di uno slot
     * 
     * @param int $override_id
     * @return array|null
     */
    public static function getSlotDetails($override_id) {
        $sql = "SELECT co.*, e.title as event_title, e.max_guests as capacity, e.accepts_realtime as event_accepts_realtime
                FROM calendar_overrides co
                JOIN events e ON co.event_id = e.id
                WHERE co.id = $override_id";
        
        return db_fetch_assoc($sql);
    }
    
    /**
     * Ottiene i tag di uno slot
     * 
     * @param int $override_id
     * @return string
     */
    public static function getSlotTags($override_id) {
        // Colonna tags non esiste nella tabella attuale
        return '';
    }
    
    /**
     * Ottiene le note di uno slot
     * 
     * @param int $override_id
     * @return string
     */
    public static function getSlotNotes($override_id) {
        $sql = "SELECT note FROM calendar_overrides WHERE id = $override_id";
        $result = db_fetch_assoc($sql);
        
        return $result['note'] ?? '';
    }
    
    /**
     * Aggiorna l'accettazione real-time per uno slot
     * 
     * @param int $override_id
     * @param bool $accepts_realtime
     * @return bool
     */
    public static function updateRealtimeAcceptance($override_id, $accepts_realtime) {
        $override_id = (int)$override_id;
        // Leggi nota esistente (può essere JSON oppure testo semplice)
        $current = db_fetch_assoc("SELECT note FROM calendar_overrides WHERE id = $override_id");
        $noteRaw = $current['note'] ?? '';
        $noteDecoded = json_decode($noteRaw, true);

        if (!is_array($noteDecoded)) {
            // Se era testo semplice, preservalo dentro la chiave 'notes'
            $noteDecoded = [];
            if ($noteRaw !== '') {
                $noteDecoded['notes'] = $noteRaw;
            }
        }

        // Aggiorna modalità prenotazione coerente con UI: realtime vs confirm
        $noteDecoded['booking_mode'] = $accepts_realtime ? 'realtime' : 'confirm';

        $updated = db_update(
            'calendar_overrides',
            [
                'note' => json_encode($noteDecoded, JSON_UNESCAPED_UNICODE),
                'updated_at' => date('Y-m-d H:i:s')
            ],
            'id = ?',
            'i',
            [$override_id]
        );

        return (bool)$updated;
    }
    
    /**
     * Salva note di uno slot
     * 
     * @param int $override_id
     * @param string $tags (non utilizzato - colonna non esistente)
     * @param string $notes
     * @return bool
     */
    public static function saveSlotMetadata($override_id, $tags, $notes) {
        $override_id = (int)$override_id;
        // Leggi nota attuale, preservando altre chiavi (es. status, booking_mode)
        $current = db_fetch_assoc("SELECT note FROM calendar_overrides WHERE id = $override_id");
        $noteRaw = $current['note'] ?? '';
        $noteDecoded = json_decode($noteRaw, true);

        if (!is_array($noteDecoded)) {
            // Se non era JSON, converti in JSON strutturato mantenendo il testo come 'notes'
            $noteDecoded = [];
            if ($noteRaw !== '') {
                $noteDecoded['notes'] = $noteRaw;
            }
        }

        // Aggiorna metadati richiesti
        // NB: la colonna 'tags' non esiste, quindi salviamo un semplice campo testuale 'tags'
        if ($tags !== '') {
            $noteDecoded['tags'] = $tags;
        } else {
            unset($noteDecoded['tags']);
        }
        $noteDecoded['notes'] = $notes; // sempre aggiornate

        $updated = db_update(
            'calendar_overrides',
            [
                'note' => json_encode($noteDecoded, JSON_UNESCAPED_UNICODE),
                'updated_at' => date('Y-m-d H:i:s')
            ],
            'id = ?',
            'i',
            [$override_id]
        );

        return (bool)$updated;
    }
}
?> 