<?php
/**
 * BookingModel
 * 
 * Gestisce CRUD prenotazioni, azioni admin e statistiche
 */

// Definisci BASEPATH se non è definito
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(dirname(__DIR__)));
}

// Carica le dipendenze
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

class BookingModel {
    
    /**
     * Ottiene prenotazioni con filtri
     * 
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public static function getBookings($filters = [], $limit = 0, $offset = 0) {
        $where = ['1=1'];
        
        if (!empty($filters['search'])) {
            $search = db_escape($filters['search']);
            $where[] = "(eb.guest_name LIKE '%$search%' OR eb.guest_surname LIKE '%$search%' OR eb.guest_email LIKE '%$search%' OR eb.booking_number LIKE '%$search%')";
        }
        
        if (!empty($filters['status'])) {
            $status = db_escape($filters['status']);
            $where[] = "eb.status = '$status'";
        }
        
        if (!empty($filters['event_id'])) {
            $event_id = (int)$filters['event_id'];
            $where[] = "eb.event_id = $event_id";
        }
        
        if (!empty($filters['date_from'])) {
            $date_from = db_escape($filters['date_from']);
            $where[] = "eb.booking_date >= '$date_from'";
        }
        
        if (!empty($filters['date_to'])) {
            $date_to = db_escape($filters['date_to']);
            $where[] = "eb.booking_date <= '$date_to'";
        }
        
        if (!empty($filters['source'])) {
            $source = db_escape($filters['source']);
            $where[] = "eb.source = '$source'";
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "SELECT eb.*, 
                       e.title as event_title,
                       e.experience_type,
                       e.location,
                       u.email as user_email
                FROM experience_bookings eb
                LEFT JOIN events e ON eb.event_id = e.id
                LEFT JOIN users u ON eb.user_id = u.id
                WHERE $whereClause
                ORDER BY eb.created_at DESC";
        
        if ($limit > 0) {
            $sql .= " LIMIT $offset, $limit";
        }
        
        return db_fetch_all($sql);
    }
    
    /**
     * Ottiene una prenotazione per ID
     * 
     * @param int $booking_id
     * @return array|null
     */
    public static function getBooking($booking_id) {
        $booking_id = (int)$booking_id;
        $sql = "SELECT eb.*, 
                       e.title as event_title,
                       e.experience_type,
                       e.location,
                       e.duration_hours,
                       e.price as event_price,
                       u.email as user_email,
                       u.first_name as user_first_name,
                       u.last_name as user_last_name
                FROM experience_bookings eb
                LEFT JOIN events e ON eb.event_id = e.id
                LEFT JOIN users u ON eb.user_id = u.id
                WHERE eb.id = $booking_id";
        
        $booking = db_fetch_assoc($sql);
        if (!$booking) {
            return null;
        }
        
        // Decodifica tags JSON se presente
        if ($booking['tags']) {
            $booking['tags_array'] = json_decode($booking['tags'], true) ?: [];
        } else {
            $booking['tags_array'] = [];
        }
        
        return $booking;
    }
    
    /**
     * Crea nuova prenotazione (admin/manuale)
     * 
     * @param array $data
     * @return int|false
     */
    public static function createBooking($data) {
        // Genera numero prenotazione univoco
        $booking_number = self::generateBookingNumber();
        
        $bookingData = [
            'event_id' => (int)$data['event_id'],
            'user_id' => isset($data['user_id']) ? (int)$data['user_id'] : null,
            'booking_number' => $booking_number,
            'guest_name' => $data['guest_name'],
            'guest_surname' => $data['guest_surname'] ?? '',
            'guest_email' => $data['guest_email'] ?? '',
            'guest_phone' => $data['guest_phone'] ?? '',
            'booking_date' => $data['booking_date'],
            'booking_time' => $data['booking_time'],
            'guests_count' => (int)($data['guests_count'] ?? 1),
            'language' => $data['language'] ?? 'italiano',
            'total_amount' => (float)($data['total_amount'] ?? 0),
            'final_amount' => (float)($data['final_amount'] ?? ($data['total_amount'] ?? 0)),
            'status' => $data['status'] ?? 'confirmed',
            'source' => $data['source'] ?? 'admin',
            'notes' => $data['notes'] ?? '',
            'admin_note' => $data['admin_note'] ?? '',
            'selected_language' => $data['selected_language'] ?? null,
            'adult_price_used' => isset($data['adult_price_used']) ? (float)$data['adult_price_used'] : null,
            'teen_price_used' => isset($data['teen_price_used']) ? (float)$data['teen_price_used'] : null,
            'child_price_used' => isset($data['child_price_used']) ? (float)$data['child_price_used'] : null,
            'baby_price_used' => isset($data['baby_price_used']) ? (float)$data['baby_price_used'] : null,
            'channel' => $data['channel'] ?? null,
            'extra_data' => $data['extra_data'] ?? null,
            'created_at' => date('Y-m-d H:i:s')
        ];

        // Breakdown fasce età se fornito
        if (isset($data['adults'])) {
            $bookingData['adults'] = (int)$data['adults'];
        }
        // Usa nuovi nomi con fallback per compatibilità
        if (isset($data['teens_9_17'])) {
            $bookingData['teens_9_17'] = (int)$data['teens_9_17'];
        } elseif (isset($data['teens_11_16'])) {
            // Fallback per compatibilità con vecchi dati
            $bookingData['teens_9_17'] = (int)$data['teens_11_16'];
        }
        if (isset($data['children_5_8'])) {
            $bookingData['children_5_8'] = (int)$data['children_5_8'];
        } elseif (isset($data['children_0_11'])) {
            // Fallback per compatibilità con vecchi dati
            $bookingData['children_5_8'] = (int)$data['children_0_11'];
        }
        if (isset($data['babies_0_4'])) {
            $bookingData['babies_0_4'] = (int)$data['babies_0_4'];
        }
        
        // Gestisci tags
        if (isset($data['tags']) && is_array($data['tags'])) {
            $bookingData['tags'] = json_encode($data['tags']);
        }
        
        // Verifica disponibilità prima di creare
        if (!self::checkAvailability($data['event_id'], $data['booking_date'], $data['booking_time'], $data['guests_count'])) {
            return false;
        }
        
        return db_insert('experience_bookings', $bookingData);
    }
    
    /**
     * Aggiorna prenotazione esistente
     * 
     * @param int $booking_id
     * @param array $data
     * @return bool
     */
    public static function updateBooking($booking_id, $data) {
        $booking_id = (int)$booking_id;
        
        $bookingData = [
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Campi aggiornabili
        $updatableFields = [
            'guest_name', 'guest_surname', 'guest_email', 'guest_phone',
            'booking_date', 'booking_time', 'guests_count', 'language',
            'total_amount', 'status', 'notes', 'admin_note'
        ];
        
        foreach ($updatableFields as $field) {
            if (array_key_exists($field, $data)) {
                if (in_array($field, ['guests_count'])) {
                    $bookingData[$field] = (int)$data[$field];
                } elseif ($field === 'total_amount') {
                    $bookingData[$field] = (float)$data[$field];
                } else {
                    $bookingData[$field] = $data[$field];
                }
            }
        }
        
        // Gestisci tags
        if (isset($data['tags']) && is_array($data['tags'])) {
            $bookingData['tags'] = json_encode($data['tags']);
        }
        
        // Se cambiano data/ora/ospiti, verifica disponibilità
        if (isset($data['booking_date']) || isset($data['booking_time']) || isset($data['guests_count'])) {
            $current = self::getBooking($booking_id);
            if ($current) {
                $newDate = $data['booking_date'] ?? $current['booking_date'];
                $newTime = $data['booking_time'] ?? $current['booking_time'];
                $newGuests = $data['guests_count'] ?? $current['guests_count'];
                
                if (!self::checkAvailability($current['event_id'], $newDate, $newTime, $newGuests, $booking_id)) {
                    return false;
                }
            }
        }
        
        return db_update('experience_bookings', $bookingData, 'id = ?', 'i', [$booking_id]);
    }
    
    /**
     * Cancella prenotazione
     * 
     * @param int $booking_id
     * @param string $reason
     * @return bool
     */
    public static function cancelBooking($booking_id, $reason = '') {
        $booking_id = (int)$booking_id;
        
        $data = [
            'status' => 'cancelled',
            'admin_note' => $reason,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return db_update('experience_bookings', $data, 'id = ?', 'i', [$booking_id]);
    }
    
    /**
     * Conferma prenotazione
     * 
     * @param int $booking_id
     * @return bool
     */
    public static function confirmBooking($booking_id) {
        $booking_id = (int)$booking_id;
        
        $data = [
            'status' => 'confirmed',
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return db_update('experience_bookings', $data, 'id = ?', 'i', [$booking_id]);
    }
    
    /**
     * Sposta prenotazione a nuovo slot
     * 
     * @param int $booking_id
     * @param string $new_date
     * @param string $new_time
     * @return bool
     */
    public static function moveBooking($booking_id, $new_date, $new_time) {
        $booking = self::getBooking($booking_id);
        if (!$booking) {
            return false;
        }
        
        // Verifica disponibilità nel nuovo slot
        if (!self::checkAvailability($booking['event_id'], $new_date, $new_time, $booking['guests_count'], $booking_id)) {
            return false;
        }
        
        $data = [
            'booking_date' => $new_date,
            'booking_time' => $new_time,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return db_update('experience_bookings', $data, 'id = ?', 'i', [$booking_id]);
    }
    
    /**
     * Verifica disponibilità per uno slot
     * 
     * @param int $event_id
     * @param string $date
     * @param string $time
     * @param int $guests_needed
     * @param int $exclude_booking_id
     * @return bool
     */
    public static function checkAvailability($event_id, $date, $time, $guests_needed, $exclude_booking_id = 0) {
        // Ottieni capacità evento
        $eventSql = "SELECT max_guests FROM events WHERE id = $event_id";
        $event = db_fetch_assoc($eventSql);
        if (!$event) {
            return false;
        }
        
        $capacity = (int)$event['max_guests'];
        
        // Controlla override capacità
        $overrideSql = "SELECT value FROM calendar_overrides 
                        WHERE event_id = $event_id 
                        AND date = '$date' 
                        AND time = '$time' 
                        AND override_type = 'capacity'
                        ORDER BY created_at DESC 
                        LIMIT 1";
        
        $override = db_fetch_assoc($overrideSql);
        if ($override) {
            $capacity = (int)$override['value'];
        }
        
        // Conta ospiti già prenotati
        $bookingsSql = "SELECT SUM(guests_count) as total_guests
                        FROM experience_bookings 
                        WHERE event_id = $event_id 
                        AND booking_date = '$date' 
                        AND booking_time = '$time'
                        AND status IN ('confirmed', 'pending')";
        
        if ($exclude_booking_id > 0) {
            $bookingsSql .= " AND id != $exclude_booking_id";
        }
        
        $bookings = db_fetch_assoc($bookingsSql);
        $booked_guests = (int)($bookings['total_guests'] ?? 0);
        
        $available = $capacity - $booked_guests;
        
        return $available >= $guests_needed;
    }
    
    /**
     * Genera numero prenotazione univoco
     * 
     * @return string
     */
    private static function generateBookingNumber() {
        $prefix = 'EXP';
        $date = date('Ymd');
        $random = mt_rand(1000, 9999);
        
        $booking_number = $prefix . '-' . $date . '-' . $random;
        
        // Verifica unicità
        $sql = "SELECT id FROM experience_bookings WHERE booking_number = '$booking_number'";
        $existing = db_fetch_assoc($sql);
        
        if ($existing) {
            // Se esiste, riprova ricorsivamente
            return self::generateBookingNumber();
        }
        
        return $booking_number;
    }
    
    /**
     * Ottiene statistiche prenotazioni
     * 
     * @param string $period
     * @return array
     */
    public static function getBookingStats($period = 'month') {
        $dateFilter = '';
        switch ($period) {
            case 'week':
                $dateFilter = "AND eb.created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
                break;
            case 'month':
                $dateFilter = "AND eb.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
                break;
            case 'year':
                $dateFilter = "AND eb.created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
                break;
        }
        
        $sql = "SELECT 
                    COUNT(*) as total_bookings,
                    SUM(CASE WHEN eb.status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_bookings,
                    SUM(CASE WHEN eb.status = 'pending' THEN 1 ELSE 0 END) as pending_bookings,
                    SUM(CASE WHEN eb.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_bookings,
                    SUM(eb.guests_count) as total_guests,
                    SUM(eb.total_amount) as total_revenue,
                    AVG(eb.total_amount) as avg_booking_value,
                    COUNT(DISTINCT eb.event_id) as events_with_bookings
                FROM experience_bookings eb
                WHERE 1=1 $dateFilter";
        
        $stats = db_fetch_assoc($sql);
        
        // Calcola tasso di conversione
        $conversionSql = "SELECT 
                            SUM(CASE WHEN eb.status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                            COUNT(*) as total
                          FROM experience_bookings eb
                          WHERE 1=1 $dateFilter";
        
        $conversion = db_fetch_assoc($conversionSql);
        $stats['conversion_rate'] = $conversion['total'] > 0 ? 
            round(($conversion['confirmed'] / $conversion['total']) * 100, 1) : 0;
        
        return $stats;
    }
    
    /**
     * Ottiene prenotazioni per evento e data
     * 
     * @param int $event_id
     * @param string $date
     * @return array
     */
    public static function getBookingsByEventAndDate($event_id, $date) {
        $event_id = (int)$event_id;
        $sql = "SELECT eb.*, 
                       u.email as user_email,
                       u.first_name as user_first_name,
                       u.last_name as user_last_name
                FROM experience_bookings eb
                LEFT JOIN users u ON eb.user_id = u.id
                WHERE eb.event_id = $event_id 
                AND eb.booking_date = '$date'
                ORDER BY eb.booking_time ASC, eb.created_at ASC";
        
        return db_fetch_all($sql);
    }
    
    /**
     * Conta prenotazioni per filtri
     * 
     * @param array $filters
     * @return int
     */
    public static function countBookings($filters = []) {
        $where = ['1=1'];
        
        if (!empty($filters['search'])) {
            $search = db_escape($filters['search']);
            $where[] = "(eb.guest_name LIKE '%$search%' OR eb.guest_surname LIKE '%$search%' OR eb.guest_email LIKE '%$search%' OR eb.booking_number LIKE '%$search%')";
        }
        
        if (!empty($filters['status'])) {
            $status = db_escape($filters['status']);
            $where[] = "eb.status = '$status'";
        }
        
        if (!empty($filters['event_id'])) {
            $event_id = (int)$filters['event_id'];
            $where[] = "eb.event_id = $event_id";
        }
        
        if (!empty($filters['date_from'])) {
            $date_from = db_escape($filters['date_from']);
            $where[] = "eb.booking_date >= '$date_from'";
        }
        
        if (!empty($filters['date_to'])) {
            $date_to = db_escape($filters['date_to']);
            $where[] = "eb.booking_date <= '$date_to'";
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "SELECT COUNT(*) as count 
                FROM experience_bookings eb
                WHERE $whereClause";
        
        $result = db_fetch_assoc($sql);
        return (int)($result['count'] ?? 0);
    }
    
    /**
     * Export prenotazioni CSV
     * 
     * @param array $filters
     * @return string
     */
    public static function exportBookingsCSV($filters = []) {
        $bookings = self::getBookings($filters);
        
        $csv = "Numero Prenotazione,Evento,Data,Ora,Nome,Cognome,Email,Telefono,Ospiti,Importo,Stato,Fonte,Note\n";
        
        foreach ($bookings as $booking) {
            $csv .= sprintf(
                '"%s","%s","%s","%s","%s","%s","%s","%s","%s","%s","%s","%s","%s"' . "\n",
                $booking['booking_number'],
                $booking['event_title'],
                $booking['booking_date'],
                $booking['booking_time'],
                $booking['guest_name'],
                $booking['guest_surname'],
                $booking['guest_email'],
                $booking['guest_phone'],
                $booking['guests_count'],
                $booking['total_amount'],
                $booking['status'],
                $booking['source'],
                $booking['notes']
            );
        }
        
        return $csv;
    }
    
    /**
     * Ottiene prenotazioni per uno slot specifico (override_id)
     * 
     * @param int $override_id
     * @return array
     */
    public static function getBookingsBySlot($override_id) {
        $sql = "SELECT eb.*, 
                       e.title as event_title,
                       e.experience_type,
                       e.location
                FROM experience_bookings eb
                JOIN events e ON eb.event_id = e.id
                JOIN calendar_overrides co ON eb.event_id = co.event_id 
                    AND eb.booking_date = co.date 
                    AND eb.booking_time = co.time
                WHERE co.id = $override_id
                ORDER BY eb.created_at DESC";
        
        return db_fetch_all($sql);
    }
    
    /**
     * Ottiene una prenotazione per ID
     * 
     * @param int $booking_id
     * @return array|null
     */
    public static function getBookingById($booking_id) {
        $booking_id = (int)$booking_id;
        $sql = "SELECT eb.*, 
                       e.title as event_title,
                       e.experience_type,
                       e.location
                FROM experience_bookings eb
                JOIN events e ON eb.event_id = e.id
                WHERE eb.id = $booking_id";
        
        return db_fetch_assoc($sql);
    }
}
?> 