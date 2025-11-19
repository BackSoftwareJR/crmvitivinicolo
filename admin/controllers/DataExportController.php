<?php
/**
 * DataExportController - Gestisce l'export dei dati in XLSX/JSON
 * Supporta filtri avanzati e dataset multipli
 */

// Definisce il percorso base se non è definito
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(dirname(__DIR__)));
}

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once __DIR__ . '/../vendor/SimpleXLSXGen.php';

class DataExportController {
    
    private $allowedDatasets = ['bookings', 'booking_extras', 'events', 'users', 'cancellations', 'modifications'];
    private $allowedFormats = ['xlsx', 'json'];
    
    public function handleExport() {
        try {
            // Validazione input
            $dataset = $_POST['dataset'] ?? 'bookings';
            $format = $_POST['format'] ?? 'xlsx';
            
            if (!in_array($dataset, $this->allowedDatasets)) {
                throw new Exception('Dataset non valido');
            }
            
            if (!in_array($format, $this->allowedFormats)) {
                throw new Exception('Formato non valido');
            }
            
            // Ottieni dati
            $data = $this->getData($dataset, $_POST);
            
            // Genera export
            if ($format === 'xlsx') {
                $this->exportToXLSX($data, $dataset);
            } else {
                $this->exportToJSON($data, $dataset);
            }
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    private function getData($dataset, $filters) {
        switch ($dataset) {
            case 'bookings':
                return $this->getBookingsData($filters);
            case 'booking_extras':
                return $this->getBookingExtrasData($filters);
            case 'events':
                return $this->getEventsData($filters);
            case 'users':
                return $this->getUsersData($filters);
            case 'cancellations':
                return $this->getCancellationsData($filters);
            case 'modifications':
                return $this->getModificationsData($filters);
            default:
                throw new Exception('Dataset non implementato');
        }
    }
    
    private function getBookingsData($filters) {
        $where = ['1=1'];
        $params = [];
        $types = '';
        
        // Filtri date
        if (!empty($filters['date_from'])) {
            $where[] = 'eb.booking_date >= ?';
            $params[] = $filters['date_from'];
            $types .= 's';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'eb.booking_date <= ?';
            $params[] = $filters['date_to'];
            $types .= 's';
        }
        
        // Filtri stato
        if (!empty($filters['status'])) {
            $where[] = 'eb.status = ?';
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['payment_status'])) {
            $where[] = 'eb.payment_status = ?';
            $params[] = $filters['payment_status'];
            $types .= 's';
        }
        
        // Filtro evento
        if (!empty($filters['event_id'])) {
            $where[] = 'eb.event_id = ?';
            $params[] = (int)$filters['event_id'];
            $types .= 'i';
        }
        
        // Filtro lingua
        if (!empty($filters['language'])) {
            $where[] = '(eb.language = ? OR eb.selected_language = ?)';
            $params[] = $filters['language'];
            $params[] = $filters['language'];
            $types .= 'ss';
        }
        
        // Filtri avanzati
        if (!empty($filters['has_extras'])) {
            $where[] = 'EXISTS (SELECT 1 FROM booking_extras be WHERE be.booking_id = eb.id)';
        }
        
        if (!empty($filters['has_coupon'])) {
            $where[] = 'eb.coupon_code IS NOT NULL AND eb.coupon_code != ""';
        }
        
        if (!empty($filters['reminder_sent'])) {
            $where[] = 'eb.reminder_sent_at IS NOT NULL';
        }
        
        if (!empty($filters['followup_sent'])) {
            $where[] = 'eb.followup_sent_at IS NOT NULL';
        }
        
        $whereClause = implode(' AND ', $where);
        
        // Query base
        $sql = "
            SELECT 
                eb.id,
                eb.booking_number,
                eb.event_id,
                eb.user_id,
                eb.guest_name,
                eb.guest_surname,
                eb.guest_email,
                eb.guest_phone,
                eb.shipping_address,
                eb.booking_date,
                eb.booking_time,
                eb.guests_count,
                eb.adults,
                eb.teens_9_17,
                eb.children_5_8,
                eb.babies_0_4,
                eb.adult_price_used,
                eb.teen_price_used,
                eb.child_price_used,
                eb.baby_price_used,
                eb.language,
                eb.selected_language,
                eb.total_amount,
                eb.final_amount,
                eb.coupon_code,
                eb.coupon_discount_amount,
                eb.status,
                eb.payment_status,
                eb.payment_method,
                eb.payment_date,
                eb.stripe_session_id,
                eb.stripe_charge_id,
                eb.reminder_sent_at,
                eb.followup_sent_at,
                eb.notes,
                eb.admin_note,
                eb.extra_data,
                eb.newsletter_consent,
                eb.source,
                eb.created_at,
                eb.updated_at";
        
        // Include dettagli evento se richiesto
        if (!empty($filters['include_event_details'])) {
            $sql .= ",
                e.title as event_title,
                e.experience_type,
                e.duration_hours,
                e.location as event_location,
                e.type as event_type,
                e.email_template";
        }
        
        // Include dettagli utente se richiesto
        if (!empty($filters['include_user_details'])) {
            $sql .= ",
                u.first_name as user_first_name,
                u.last_name as user_last_name,
                u.email as user_email,
                u.phone as user_phone";
        }
        
        $sql .= "
            FROM experience_bookings eb";
        
        if (!empty($filters['include_event_details'])) {
            $sql .= " LEFT JOIN events e ON eb.event_id = e.id";
        }
        
        if (!empty($filters['include_user_details'])) {
            $sql .= " LEFT JOIN users u ON eb.user_id = u.id";
        }
        
        $sql .= " WHERE $whereClause ORDER BY eb.booking_date DESC, eb.created_at DESC";
        
        // Esegui query
        if (empty($params)) {
            $result = db_fetch_all($sql);
        } else {
            $stmt = db_prepared_query($sql, $types, $params);
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $result = $data;
        }
        
        // Aggiungi extra se modalità aggregata
        if (($filters['extras_mode'] ?? 'aggregated') === 'aggregated') {
            foreach ($result as &$booking) {
                $extras_sql = "SELECT name, unit_price, quantity, line_total FROM booking_extras WHERE booking_id = ?";
                $extras_stmt = db_prepared_query($extras_sql, 'i', [$booking['id']]);
                $extras_result = $extras_stmt->get_result();
                $extras = [];
                while ($extra = $extras_result->fetch_assoc()) {
                    $extras[] = $extra;
                }
                $booking['extras'] = json_encode($extras, JSON_UNESCAPED_UNICODE);
            }
        }
        
        return $result;
    }
    
    private function getBookingExtrasData($filters) {
        $where = ['1=1'];
        $params = [];
        $types = '';
        
        // Filtri date (sulla prenotazione collegata)
        if (!empty($filters['date_from'])) {
            $where[] = 'eb.booking_date >= ?';
            $params[] = $filters['date_from'];
            $types .= 's';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'eb.booking_date <= ?';
            $params[] = $filters['date_to'];
            $types .= 's';
        }
        
        // Filtro stato prenotazione
        if (!empty($filters['status'])) {
            $where[] = 'eb.status = ?';
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        // Filtro evento
        if (!empty($filters['event_id'])) {
            $where[] = 'eb.event_id = ?';
            $params[] = (int)$filters['event_id'];
            $types .= 'i';
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "
            SELECT 
                be.id,
                be.booking_id,
                be.extra_id,
                be.name as extra_name,
                be.unit_price,
                be.quantity,
                be.line_total,
                be.created_at,
                eb.booking_number,
                eb.guest_name,
                eb.guest_surname,
                eb.booking_date,
                eb.booking_time,
                eb.status as booking_status";
        
        if (!empty($filters['include_event_details'])) {
            $sql .= ",
                e.title as event_title,
                e.experience_type";
        }
        
        $sql .= "
            FROM booking_extras be
            INNER JOIN experience_bookings eb ON be.booking_id = eb.id";
        
        if (!empty($filters['include_event_details'])) {
            $sql .= " LEFT JOIN events e ON eb.event_id = e.id";
        }
        
        $sql .= " WHERE $whereClause ORDER BY eb.booking_date DESC, be.id";
        
        if (empty($params)) {
            return db_fetch_all($sql) ?: [];
        } else {
            $stmt = db_prepared_query($sql, $types, $params);
            if (!$stmt) {
                return [];
            }
            $result = $stmt->get_result();
            if (!$result) {
                return [];
            }
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            return $data;
        }
    }
    
    private function getEventsData($filters) {
        $sql = "
            SELECT 
                id,
                title,
                slug,
                experience_type,
                duration_hours,
                capacity,
                min_guests,
                max_guests,
                price,
                child_price,
                teen_price,
                location,
                type,
                booking_cutoff_hours,
                send_reminder_email,
                reminder_hours_before,
                send_followup_email,
                followup_hours_after,
                is_active,
                is_hidden,
                accepts_realtime,
                email_template,
                languages,
                time_slots,
                created_at,
                updated_at
            FROM events 
            ORDER BY created_at DESC";
        
        return db_fetch_all($sql);
    }
    
    private function getUsersData($filters) {
        $sql = "
            SELECT 
                id,
                first_name,
                last_name,
                email,
                phone,
                birth_date,
                address,
                shipping_address,
                city,
                postal_code,
                country,
                role,
                is_active,
                can_access_admin,
                privacy_accepted,
                newsletter_consent,
                newsletter_consent_date,
                created_at,
                updated_at,
                last_login
            FROM users 
            ORDER BY created_at DESC";
        
        return db_fetch_all($sql);
    }
    
    private function getCancellationsData($filters) {
        $where = ['1=1'];
        $params = [];
        $types = '';
        
        if (!empty($filters['date_from'])) {
            $where[] = 'cb.cancelled_at >= ?';
            $params[] = $filters['date_from'];
            $types .= 's';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'cb.cancelled_at <= ?';
            $params[] = $filters['date_to'];
            $types .= 's';
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "
            SELECT 
                cb.*,
                eb.booking_number,
                eb.guest_name,
                eb.guest_surname,
                eb.booking_date,
                eb.booking_time,
                eb.total_amount,
                e.title as event_title
            FROM cancelled_bookings cb
            LEFT JOIN experience_bookings eb ON cb.booking_id = eb.id
            LEFT JOIN events e ON eb.event_id = e.id
            WHERE $whereClause
            ORDER BY cb.cancelled_at DESC";
        
        if (empty($params)) {
            return db_fetch_all($sql) ?: [];
        } else {
            $stmt = db_prepared_query($sql, $types, $params);
            if (!$stmt) {
                return [];
            }
            $result = $stmt->get_result();
            if (!$result) {
                return [];
            }
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            return $data;
        }
    }
    
    private function getModificationsData($filters) {
        $where = ['1=1'];
        $params = [];
        $types = '';
        
        if (!empty($filters['date_from'])) {
            $where[] = 'bmr.created_at >= ?';
            $params[] = $filters['date_from'];
            $types .= 's';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'bmr.created_at <= ?';
            $params[] = $filters['date_to'];
            $types .= 's';
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "
            SELECT 
                bmr.*,
                eb.booking_number,
                eb.guest_name,
                eb.guest_surname,
                e.title as event_title
            FROM booking_modification_requests bmr
            LEFT JOIN experience_bookings eb ON bmr.booking_id = eb.id
            LEFT JOIN events e ON eb.event_id = e.id
            WHERE $whereClause
            ORDER BY bmr.created_at DESC";
        
        if (empty($params)) {
            return db_fetch_all($sql) ?: [];
        } else {
            $stmt = db_prepared_query($sql, $types, $params);
            if (!$stmt) {
                return [];
            }
            $result = $stmt->get_result();
            if (!$result) {
                return [];
            }
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            return $data;
        }
    }
    
    private function exportToXLSX($data, $dataset) {
        if (empty($data)) {
            throw new Exception('Nessun dato da esportare con i filtri selezionati');
        }
        
        // Prepara headers
        $headers = $this->getXLSXHeaders($dataset, $data[0]);
        
        // Prepara righe
        $rows = [$headers];
        foreach ($data as $row) {
            $rows[] = $this->formatXLSXRow($row, $dataset);
        }
        
        // Genera file
        $filename = $this->getFilename($dataset, 'xlsx');
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $xlsx = Shuchkin\SimpleXLSXGen::fromArray($rows);
        $xlsx->downloadAs($filename);
    }
    
    private function exportToJSON($data, $dataset) {
        $filename = $this->getFilename($dataset, 'json');
        
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $export = [
            'dataset' => $dataset,
            'generated_at' => date('Y-m-d H:i:s'),
            'timezone' => 'Europe/Rome',
            'count' => count($data),
            'data' => $data
        ];
        
        echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
    
    private function getXLSXHeaders($dataset, $sampleRow) {
        switch ($dataset) {
            case 'bookings':
                return [
                    'ID', 'Numero Prenotazione', 'Nome', 'Cognome', 'Email', 'Telefono',
                    'Data Esperienza', 'Orario', 'Ospiti Totali', 'Adulti', 'Ragazzi (11-16)', 'Bambini (0-11)',
                    'Lingua', 'Importo Totale', 'Importo Finale', 'Coupon', 'Sconto Coupon',
                    'Stato', 'Stato Pagamento', 'Metodo Pagamento', 'Data Pagamento',
                    'Promemoria Inviato', 'Follow-up Inviato', 'Note', 'Note Admin',
                    'Indirizzo Spedizione', 'Consenso Newsletter', 'Sorgente',
                    'Extra (JSON)', 'Data Creazione', 'Ultimo Aggiornamento'
                ] + (isset($sampleRow['event_title']) ? ['Titolo Evento', 'Tipo Esperienza', 'Durata (ore)', 'Location Evento'] : [])
                  + (isset($sampleRow['user_first_name']) ? ['Nome Utente', 'Cognome Utente', 'Email Utente'] : []);
                
            case 'booking_extras':
                return [
                    'ID Extra', 'ID Prenotazione', 'Numero Prenotazione', 'Nome Extra', 
                    'Prezzo Unitario', 'Quantità', 'Totale Riga', 'Data Aggiunta',
                    'Nome Ospite', 'Cognome Ospite', 'Data Esperienza', 'Stato Prenotazione'
                ] + (isset($sampleRow['event_title']) ? ['Titolo Evento'] : []);
                
            case 'events':
                return [
                    'ID', 'Titolo', 'Slug', 'Tipo Esperienza', 'Durata (ore)', 
                    'Capacità', 'Min Ospiti', 'Max Ospiti', 'Prezzo', 'Prezzo Bambini', 'Prezzo Ragazzi',
                    'Location', 'Tipo Evento', 'Ore Cutoff', 'Promemoria Email', 'Ore Prima Promemoria',
                    'Follow-up Email', 'Ore Dopo Follow-up', 'Attivo', 'Nascosto', 'Real-time',
                    'Template Email', 'Lingue (JSON)', 'Slot Orari (JSON)', 'Data Creazione', 'Ultimo Aggiornamento'
                ];
                
            case 'users':
                return [
                    'ID', 'Nome', 'Cognome', 'Email', 'Telefono', 'Data Nascita',
                    'Indirizzo', 'Indirizzo Spedizione', 'Città', 'CAP', 'Paese',
                    'Ruolo', 'Attivo', 'Accesso Admin', 'Privacy Accettata', 'Consenso Newsletter', 'Data Consenso Newsletter',
                    'Data Registrazione', 'Ultimo Aggiornamento', 'Ultimo Login'
                ];
                
            case 'cancellations':
                return [
                    'ID Cancellazione', 'ID Prenotazione', 'Numero Prenotazione', 'Nome', 'Cognome',
                    'Data Esperienza', 'Orario', 'Importo', 'Titolo Evento', 'Motivo Cancellazione',
                    'Stato Rimborso', 'Importo Rimborso', 'Data Cancellazione'
                ];
                
            case 'modifications':
                return [
                    'ID Richiesta', 'ID Prenotazione', 'Numero Prenotazione', 'Nome', 'Cognome',
                    'Tipo Richiesta', 'Data Corrente', 'Orario Corrente', 'Ospiti Correnti',
                    'Data Richiesta', 'Orario Richiesto', 'Ospiti Richiesti', 'Messaggio Utente',
                    'Stato', 'Priorità', 'Motivo Rifiuto', 'Note Admin', 'Data Richiesta', 'Data Processazione'
                ];
                
            default:
                return array_keys($sampleRow);
        }
    }
    
    private function formatXLSXRow($row, $dataset) {
        // Formatta date per Excel (timezone Europe/Rome già impostata)
        $formatDate = function($dateStr) {
            return $dateStr ? date('d/m/Y', strtotime($dateStr)) : '';
        };
        
        $formatDateTime = function($dateTimeStr) {
            return $dateTimeStr ? date('d/m/Y H:i', strtotime($dateTimeStr)) : '';
        };
        
        switch ($dataset) {
            case 'bookings':
                $formatted = [
                    $row['id'],
                    $row['booking_number'] ?? '',
                    $row['guest_name'] ?? '',
                    $row['guest_surname'] ?? '',
                    $row['guest_email'] ?? '',
                    $row['guest_phone'] ?? '',
                    $formatDate($row['booking_date']),
                    $row['booking_time'] ?? '',
                    $row['guests_count'] ?? 0,
                    $row['adults'] ?? 0,
                    ($row['teens_9_17'] ?? $row['teens_11_16'] ?? 0),
                    ($row['children_5_8'] ?? $row['children_0_11'] ?? 0),
                    ($row['babies_0_4'] ?? 0),
                    $row['language'] ?? $row['selected_language'] ?? '',
                    number_format($row['total_amount'] ?? 0, 2, ',', '.'),
                    number_format($row['final_amount'] ?? $row['total_amount'] ?? 0, 2, ',', '.'),
                    $row['coupon_code'] ?? '',
                    number_format($row['coupon_discount_amount'] ?? 0, 2, ',', '.'),
                    $row['status'] ?? '',
                    $row['payment_status'] ?? '',
                    $row['payment_method'] ?? '',
                    $formatDateTime($row['payment_date']),
                    $formatDateTime($row['reminder_sent_at']),
                    $formatDateTime($row['followup_sent_at']),
                    $row['notes'] ?? '',
                    $row['admin_note'] ?? '',
                    $row['shipping_address'] ?? '',
                    $row['newsletter_consent'] ? 'Sì' : 'No',
                    $row['source'] ?? '',
                    $row['extras'] ?? '',
                    $formatDateTime($row['created_at']),
                    $formatDateTime($row['updated_at'])
                ];
                
                // Aggiungi dettagli evento se presenti
                if (isset($row['event_title'])) {
                    $formatted = array_merge($formatted, [
                        $row['event_title'] ?? '',
                        $row['experience_type'] ?? '',
                        $row['duration_hours'] ?? '',
                        $row['event_location'] ?? ''
                    ]);
                }
                
                // Aggiungi dettagli utente se presenti
                if (isset($row['user_first_name'])) {
                    $formatted = array_merge($formatted, [
                        $row['user_first_name'] ?? '',
                        $row['user_last_name'] ?? '',
                        $row['user_email'] ?? ''
                    ]);
                }
                
                return $formatted;
                
            case 'booking_extras':
                return [
                    $row['id'],
                    $row['booking_id'],
                    $row['booking_number'] ?? '',
                    $row['extra_name'] ?? '',
                    number_format($row['unit_price'] ?? 0, 2, ',', '.'),
                    $row['quantity'] ?? 0,
                    number_format($row['line_total'] ?? 0, 2, ',', '.'),
                    $formatDateTime($row['created_at']),
                    $row['guest_name'] ?? '',
                    $row['guest_surname'] ?? '',
                    $formatDate($row['booking_date']),
                    $row['booking_status'] ?? ''
                ] + (isset($row['event_title']) ? [$row['event_title']] : []);
                
            default:
                return array_values($row);
        }
    }
    
    private function getFilename($dataset, $format) {
        $timestamp = date('Y-m-d_H-i-s');
        $datasetNames = [
            'bookings' => 'prenotazioni',
            'booking_extras' => 'extra-prenotazioni',
            'events' => 'eventi',
            'users' => 'utenti',
            'cancellations' => 'cancellazioni',
            'modifications' => 'richieste-modifica'
        ];
        
        $name = $datasetNames[$dataset] ?? $dataset;
        return "saffirio-export-{$name}_{$timestamp}.{$format}";
    }
}
?>
