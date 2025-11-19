<?php
/**
 * EventModel
 * 
 * Gestisce CRUD eventi, multilingua, tag e template
 */

// Definisci BASEPATH se non è definito
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(dirname(__DIR__)));
}

// Carica le dipendenze
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

class EventModel {
    
    /**
     * Ottiene tutti gli eventi con filtri
     * 
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public static function getEvents($filters = [], $limit = 0, $offset = 0) {
        $where = ['1=1'];
        
        if (!empty($filters['search'])) {
            $search = db_escape($filters['search']);
            $where[] = "(e.title LIKE '%$search%' OR e.description LIKE '%$search%')";
        }
        
        if (!empty($filters['type'])) {
            $type = db_escape($filters['type']);
            $where[] = "e.experience_type = '$type'";
        }
        
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'active') {
                $where[] = "e.is_active = 1 AND e.is_hidden = 0";
            } elseif ($filters['status'] === 'hidden') {
                $where[] = "e.is_hidden = 1";
            } elseif ($filters['status'] === 'inactive') {
                $where[] = "e.is_active = 0";
            }
        }
        
        if (!empty($filters['tag_id'])) {
            $tag_id = (int)$filters['tag_id'];
            $where[] = "EXISTS (SELECT 1 FROM event_tag_relationships etr WHERE etr.event_id = e.id AND etr.tag_id = $tag_id)";
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "SELECT e.*, 
                       COUNT(eb.id) as bookings_count,
                       SUM(eb.guests_count) as total_guests,
                       SUM(eb.total_amount) as total_revenue
                FROM events e
                LEFT JOIN experience_bookings eb ON e.id = eb.event_id AND eb.status = 'confirmed'
                WHERE $whereClause
                GROUP BY e.id
                ORDER BY e.created_at DESC";
        
        if ($limit > 0) {
            $sql .= " LIMIT $offset, $limit";
        }
        
        $events = db_fetch_all($sql);
        
        // Aggiungi tag per ogni evento
        foreach ($events as &$event) {
            $event['tags'] = self::getEventTags($event['id']);
        }
        
        return $events;
    }
    
    /**
     * Ottiene un evento per ID
     * 
     * @param int $event_id
     * @return array|null
     */
    public static function getEvent($event_id) {
        $event_id = (int)$event_id;
        $sql = "SELECT * FROM events WHERE id = $event_id";
        
        $event = db_fetch_assoc($sql);
        if (!$event) {
            return null;
        }
        
        // Aggiungi tag
        $event['tags'] = self::getEventTags($event_id);
        
        // Decodifica time_slots JSON (gestisce null)
        $event['time_slots_array'] = $event['time_slots'] ? json_decode($event['time_slots'], true) ?: [] : [];
        
        // Decodifica languages JSON (gestisce null)
        $event['languages_array'] = $event['languages'] ? json_decode($event['languages'], true) ?: ['it'] : ['it'];
        
        return $event;
    }
    
    /**
     * Crea nuovo evento
     * 
     * @param array $data
     * @return int|false
     */
    public static function createEvent($data) {
        // Prepara dati base
        $eventData = [
            'title' => $data['title'],
            'slug' => self::generateSlug($data['title']),
            'description' => $data['description'] ?? '',
            'subtitle' => $data['subtitle'] ?? '',
            'slogan' => $data['slogan'] ?? '',
            'what_to_expect' => $data['what_to_expect'] ?? '',
            'whats_included' => $data['whats_included'] ?? '',
            'experience_type' => $data['experience_type'] ?? 'degustazione',
            'duration_hours' => (int)($data['duration_hours'] ?? 2),
            'capacity' => (int)($data['capacity'] ?? 10),
            'min_guests' => (int)($data['min_guests'] ?? 1),
            'max_guests' => (int)($data['max_guests'] ?? 10),
            'price' => (float)($data['price'] ?? 0),
            'baby_price' => (float)($data['baby_price'] ?? 0),
            'child_price' => (float)($data['child_price'] ?? 0),
            'teen_price' => (float)($data['teen_price'] ?? 0),
            'location' => $data['location'] ?? '',
            'type' => $data['type'] ?? 'public',
            'booking_cutoff_hours' => (int)($data['booking_cutoff_hours'] ?? 2),
            'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
            'is_hidden' => isset($data['is_hidden']) ? (int)$data['is_hidden'] : 0,
            'notes' => $data['notes'] ?? '',
            'email_template' => $data['email_template'] ?? 'classico',
            // Reminder & Follow-up defaults
            'send_reminder_email' => (int)($data['send_reminder_email'] ?? 0),
            'reminder_hours_before' => (int)($data['reminder_hours_before'] ?? 24),
            'send_followup_email' => (int)($data['send_followup_email'] ?? 0),
            'followup_hours_after' => (int)($data['followup_hours_after'] ?? 48),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        // Aggiungi campi multilingua se presenti
        $multilingualFields = [
            'title_en', 'title_fr', 'title_de',
            'description_en', 'description_fr', 'description_de',
            'short_description', 'short_description_en', 'short_description_fr', 'short_description_de',
            'subtitle', 'subtitle_en', 'subtitle_fr', 'subtitle_de',
            'slogan', 'slogan_en', 'slogan_fr', 'slogan_de',
            'what_to_expect', 'what_to_expect_en', 'what_to_expect_fr', 'what_to_expect_de',
            'whats_included', 'whats_included_en', 'whats_included_fr', 'whats_included_de'
        ];
        
        foreach ($multilingualFields as $field) {
            if (isset($data[$field]) && !empty($data[$field])) {
                $eventData[$field] = $data[$field];
            }
        }
        
        // Aggiungi campi wizard specifici se presenti
        $wizardFields = [
            'price_type', 'has_expenses', 'custom_labels', 'image_path', 
            'seo_title', 'seo_description', 'price_variations'
        ];
        
        foreach ($wizardFields as $field) {
            if (isset($data[$field])) {
                if (in_array($field, ['custom_labels', 'price_variations']) && is_array($data[$field])) {
                    $eventData[$field] = json_encode($data[$field]);
                } elseif ($field === 'has_expenses') {
                    $eventData[$field] = (bool)$data[$field];
                } else {
                    $eventData[$field] = $data[$field];
                }
            }
        }
        
        // Gestisci time_slots
        if (isset($data['time_slots']) && is_array($data['time_slots'])) {
            $eventData['time_slots'] = json_encode($data['time_slots']);
        }
        
        // Gestisci languages
        if (isset($data['languages']) && is_array($data['languages'])) {
            $eventData['languages'] = json_encode($data['languages']);
        }
        
        // Inserisci evento
        $event_id = db_insert('events', $eventData);
        
        if ($event_id && isset($data['tag_ids']) && is_array($data['tag_ids'])) {
            self::setEventTags($event_id, $data['tag_ids']);
        }
        
        return $event_id;
    }
    
    /**
     * Aggiorna evento esistente
     * 
     * @param int $event_id
     * @param array $data
     * @return bool
     */
    public static function updateEvent($event_id, $data) {
        $event_id = (int)$event_id;
        
        // Debug logging
        error_log("EVENT_MODEL: updateEvent chiamata per ID: $event_id");
        error_log("EVENT_MODEL: Dati ricevuti: " . print_r($data, true));
        
        $eventData = [
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Campi aggiornabili base
        $updatableFields = [
            'title', 'slug', 'description', 'experience_type', 'duration_hours', 'duration',
            'capacity', 'min_guests', 'max_guests', 'price', 'baby_price', 'child_price', 'teen_price', 'location',
            'type', 'booking_cutoff_hours', 'is_active', 'is_hidden', 'accepts_realtime', 'notes',
            'send_reminder_email', 'reminder_hours_before', 'send_followup_email', 'followup_hours_after',
            'subtitle', 'slogan', 'what_to_expect', 'whats_included', 'email_template'
        ];
        
        // Campi multilingua aggiornabili
        $multilingualFields = [
            'title_en', 'title_fr', 'title_de',
            'description_en', 'description_fr', 'description_de',
            'short_description', 'short_description_en', 'short_description_fr', 'short_description_de',
            'subtitle', 'subtitle_en', 'subtitle_fr', 'subtitle_de',
            'slogan', 'slogan_en', 'slogan_fr', 'slogan_de',
            'what_to_expect', 'what_to_expect_en', 'what_to_expect_fr', 'what_to_expect_de',
            'whats_included', 'whats_included_en', 'whats_included_fr', 'whats_included_de'
        ];
        
        // Campi wizard aggiornabili (solo se presenti nei dati)
        $wizardFields = [
            'custom_labels', 'image_path', 'hero_image_path',
            'seo_title', 'seo_description', 'seo_keywords'
        ];
        
        // Aggiungi campi opzionali solo se presenti nei dati
        if (array_key_exists('price_type', $data)) {
            $wizardFields[] = 'price_type';
        }
        if (array_key_exists('has_expenses', $data)) {
            $wizardFields[] = 'has_expenses';
        }
        if (array_key_exists('price_variations', $data)) {
            $wizardFields[] = 'price_variations';
        }
        
        // Unisci tutti i campi aggiornabili
        $allUpdatableFields = array_merge($updatableFields, $multilingualFields, $wizardFields);
        
        foreach ($allUpdatableFields as $field) {
            // Salta i campi che non devono essere aggiornati se sono vuoti o non validi
            if (!array_key_exists($field, $data)) {
                continue;
            }
            
            // Gestisci i campi null o vuoti
            if ($data[$field] === null) {
                continue; // Salta i campi null
            }
            
            if (in_array($field, ['capacity', 'min_guests', 'max_guests', 'booking_cutoff_hours', 'duration', 'reminder_hours_before', 'send_reminder_email', 'send_followup_email', 'followup_hours_after'])) {
                $eventData[$field] = (int)$data[$field];
            } elseif (in_array($field, ['duration_hours', 'price', 'baby_price', 'child_price', 'teen_price'])) {
                // Gestisci formato italiano con virgola per i decimali
                $value = str_replace(',', '.', $data[$field]);
                $eventData[$field] = (float)$value;
                if ($field === 'duration_hours') {
                    error_log("EVENT_MODEL: Durata ore - valore originale: " . $data[$field] . ", convertito: " . $eventData[$field]);
                }
            } elseif (in_array($field, ['is_active', 'is_hidden', 'accepts_realtime'])) {
                // Per i checkbox, se non è presente nel POST, significa che è 0 (non selezionato)
                // Questo è importante perché i checkbox non inviati non hanno valore nel POST
                $eventData[$field] = isset($data[$field]) ? (int)$data[$field] : 0;
                error_log("EVENT_MODEL: Campo checkbox $field - presente: " . (isset($data[$field]) ? 'YES' : 'NO') . ", valore: " . $eventData[$field]);
            } elseif ($field === 'has_expenses') {
                // Gestisci has_expenses come checkbox (solo se presente nei dati)
                $eventData[$field] = isset($data[$field]) ? (int)$data[$field] : 0;
                error_log("EVENT_MODEL: Campo checkbox $field - presente: " . (isset($data[$field]) ? 'YES' : 'NO') . ", valore: " . $eventData[$field]);
            } elseif ($field === 'price_type') {
                // Gestisci price_type come stringa (solo se presente nei dati)
                $eventData[$field] = $data[$field] ?? 'fisso';
                error_log("EVENT_MODEL: Campo price_type - valore: " . $eventData[$field]);
            } elseif (in_array($field, ['custom_labels', 'price_variations'])) {
                // Gestisci custom_labels e price_variations come JSON o stringa vuota
                if (is_array($data[$field])) {
                    $eventData[$field] = json_encode($data[$field]);
                } elseif (is_string($data[$field]) && !empty($data[$field])) {
                    // Se è una stringa, prova a decodificarla come JSON
                    $decoded = json_decode($data[$field], true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $eventData[$field] = $data[$field]; // Mantieni come stringa JSON
                    } else {
                        $eventData[$field] = $data[$field]; // Usa come stringa normale
                    }
                } else {
                    // Se è vuoto o null, usa stringa vuota
                    $eventData[$field] = '';
                }
            } else {
                $eventData[$field] = $data[$field];
            }
        }
        
        // Aggiorna slug solo se non è stato fornito esplicitamente
        if (isset($data['title']) && !isset($data['slug'])) {
            $new_slug = self::generateSlug($data['title'], $event_id);
            error_log("EVENT_MODEL: Nuovo slug generato automaticamente: $new_slug per titolo: " . $data['title']);
            $eventData['slug'] = $new_slug;
        } elseif (isset($data['slug'])) {
            error_log("EVENT_MODEL: Slug fornito esplicitamente: " . $data['slug']);
        }
        
        // Gestisci time_slots
        if (isset($data['time_slots']) && is_array($data['time_slots'])) {
            $eventData['time_slots'] = json_encode($data['time_slots']);
        }
        
        // Gestisci languages
        if (isset($data['languages']) && is_array($data['languages'])) {
            $eventData['languages'] = json_encode($data['languages']);
        }
        
        // Assicurati che updated_at sia sempre presente
        $eventData['updated_at'] = date('Y-m-d H:i:s');
        
        error_log("EVENT_MODEL: Dati finali per update: " . print_r($eventData, true));
        error_log("EVENT_MODEL: Esecuzione db_update per evento ID: $event_id");
        error_log("EVENT_MODEL: Numero di campi da aggiornare: " . count($eventData));
        
        // Verifica che ci sia almeno un campo da aggiornare oltre a updated_at
        if (count($eventData) <= 1) {
            error_log("EVENT_MODEL: WARNING - Solo updated_at presente, nessun altro campo da aggiornare!");
        }
        
        $success = db_update('events', $eventData, 'id = ?', 'i', [$event_id]);
        
        error_log("EVENT_MODEL: Risultato db_update: " . ($success ? 'SUCCESS' : 'FAILED'));
        
        // Se l'update è fallito, verifica l'errore SQL
        if (!$success) {
            $conn = db_connect();
            if ($conn->error) {
                error_log("EVENT_MODEL: Errore SQL: " . $conn->error);
            } else {
                // Se non c'è errore SQL ma success è false, potrebbe essere un problema con la query
                error_log("EVENT_MODEL: db_update restituito false senza errore SQL - potrebbe essere un problema con la query");
            }
        } else {
            // Verifica che l'update sia realmente avvenuto controllando i dati nel DB
            $verify_query = "SELECT title, updated_at FROM events WHERE id = $event_id";
            $verify_result = db_fetch_assoc($verify_query);
            if ($verify_result) {
                error_log("EVENT_MODEL: Verifica DB - Titolo: " . ($verify_result['title'] ?? 'NON_TROVATO'));
                error_log("EVENT_MODEL: Verifica DB - Updated_at: " . ($verify_result['updated_at'] ?? 'NON_TROVATO'));
                
                // Verifica che i dati siano stati effettivamente salvati
                if (isset($eventData['title']) && $verify_result['title'] !== $eventData['title']) {
                    error_log("EVENT_MODEL: WARNING - Il titolo nel DB non corrisponde al valore inviato!");
                    error_log("EVENT_MODEL: DB title: " . $verify_result['title'] . " vs Invio title: " . $eventData['title']);
                }
            } else {
                error_log("EVENT_MODEL: WARNING - Non è stato possibile verificare i dati nel DB dopo l'update");
            }
        }
        
        // Aggiorna tag se specificati
        if ($success && isset($data['tag_ids']) && is_array($data['tag_ids'])) {
            self::setEventTags($event_id, $data['tag_ids']);
        }
        
        return $success;
    }
    
    /**
     * Elimina evento
     * 
     * @param int $event_id
     * @return bool
     */
    public static function deleteEvent($event_id) {
        $event_id = (int)$event_id;
        
        // Verifica se ci sono prenotazioni
        $bookingsSql = "SELECT COUNT(*) as count FROM experience_bookings WHERE event_id = $event_id";
        $bookings = db_fetch_assoc($bookingsSql);
        
        if ($bookings['count'] > 0) {
            // Non eliminare se ci sono prenotazioni, solo disattiva
            return self::updateEvent($event_id, ['is_active' => 0]);
        }
        
        // Elimina tag relationships
        db_delete('event_tag_relationships', 'event_id = ?', 'i', [$event_id]);
        
        // Elimina override
        db_delete('calendar_overrides', 'event_id = ?', 'i', [$event_id]);
        
        // Elimina evento
        return db_delete('events', 'id = ?', 'i', [$event_id]);
    }
    
    /**
     * Duplica evento
     * 
     * @param int $event_id
     * @param array $overrides
     * @return int|false
     */
    public static function duplicateEvent($event_id, $overrides = []) {
        $original = self::getEvent($event_id);
        if (!$original) {
            return false;
        }
        
        // Prepara dati per nuovo evento
        $newData = $original;
        unset($newData['id'], $newData['created_at'], $newData['updated_at']);
        
        // Applica override
        $newData = array_merge($newData, $overrides);
        
        // Modifica titolo per distinguere
        if (!isset($overrides['title'])) {
            $newData['title'] = $original['title'] . ' (Copia)';
        }
        
        // Converti tag da oggetti a array di ID
        if (isset($newData['tags']) && is_array($newData['tags'])) {
            $newData['tag_ids'] = array_column($newData['tags'], 'id');
            unset($newData['tags']);
        }
        
        // Rimuovi campi calcolati
        unset($newData['bookings_count'], $newData['total_guests'], $newData['total_revenue']);
        unset($newData['tags'], $newData['time_slots_array'], $newData['languages_array']);
        
        return self::createEvent($newData);
    }
    
    /**
     * Genera slug univoco
     * 
     * @param string $title
     * @param int $exclude_id
     * @return string
     */
    private static function generateSlug($title, $exclude_id = 0) {
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        
        error_log("EVENT_MODEL: generateSlug - slug base: $slug, exclude_id: $exclude_id");
        
        // Verifica unicità con query sicura
        $originalSlug = $slug;
        $counter = 1;
        $max_attempts = 100; // Previeni loop infiniti
        
        while ($counter <= $max_attempts) {
            // Query sicura con escape
            $escaped_slug = db_escape($slug);
            $sql = "SELECT id FROM events WHERE slug = '$escaped_slug'";
            if ($exclude_id > 0) {
                $sql .= " AND id != " . (int)$exclude_id;
            }
            
            error_log("EVENT_MODEL: Controllo unicità slug: $slug");
            $existing = db_fetch_assoc($sql);
            
            if (!$existing) {
                error_log("EVENT_MODEL: Slug unico trovato: $slug");
                break;
            }
            
            error_log("EVENT_MODEL: Slug $slug già esiste, provo con counter $counter");
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        if ($counter > $max_attempts) {
            // Fallback con timestamp per garantire unicità
            $slug = $originalSlug . '-' . time();
            error_log("EVENT_MODEL: Raggiunto limite tentativi, uso timestamp: $slug");
        }
        
        return $slug;
    }
    
    /**
     * Ottiene tag di un evento
     * 
     * @param int $event_id
     * @return array
     */
    public static function getEventTags($event_id) {
        $event_id = (int)$event_id;
        $sql = "SELECT et.* 
                FROM event_tags et
                JOIN event_tag_relationships etr ON et.id = etr.tag_id
                WHERE etr.event_id = $event_id
                ORDER BY et.name_it";
        
        return db_fetch_all($sql);
    }
    
    /**
     * Imposta tag per un evento
     * 
     * @param int $event_id
     * @param array $tag_ids
     * @return bool
     */
    public static function setEventTags($event_id, $tag_ids) {
        $event_id = (int)$event_id;
        
        // Rimuovi tag esistenti
        db_delete('event_tag_relationships', 'event_id = ?', 'i', [$event_id]);
        
        // Aggiungi nuovi tag
        foreach ($tag_ids as $tag_id) {
            $tag_id = (int)$tag_id;
            if ($tag_id > 0) {
                $data = [
                    'event_id' => $event_id,
                    'tag_id' => $tag_id
                ];
                db_insert('event_tag_relationships', $data);
            }
        }
        
        return true;
    }
    
    /**
     * Ottiene tutti i tipi di esperienza
     * 
     * @return array
     */
    public static function getExperienceTypes() {
        return [
            'degustazione' => 'Degustazione',
            'visita' => 'Visita',
            'vendemmia' => 'Vendemmia',
            'cena' => 'Cena',
            'corso' => 'Corso'
        ];
    }
    
    /**
     * Ottiene tutti i tipi di evento
     * 
     * @return array
     */
    public static function getEventTypes() {
        return [
            'public' => 'Pubblico',
            'wine_club' => 'Wine Club',
            'adopters' => 'Adottanti'
        ];
    }
    
    /**
     * Ottiene statistiche eventi
     * 
     * @param string $period
     * @return array
     */
    public static function getEventStats($period = 'month') {
        $dateFilter = '';
        switch ($period) {
            case 'week':
                $dateFilter = "AND e.created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
                break;
            case 'month':
                $dateFilter = "AND e.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
                break;
            case 'year':
                $dateFilter = "AND e.created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
                break;
        }
        
        $sql = "SELECT 
                    COUNT(*) as total_events,
                    SUM(CASE WHEN e.is_active = 1 THEN 1 ELSE 0 END) as active_events,
                    SUM(CASE WHEN e.is_hidden = 1 THEN 1 ELSE 0 END) as hidden_events,
                    AVG(e.price) as avg_price,
                    COUNT(DISTINCT eb.id) as total_bookings,
                    SUM(eb.total_amount) as total_revenue
                FROM events e
                LEFT JOIN experience_bookings eb ON e.id = eb.event_id AND eb.status = 'confirmed'
                WHERE 1=1 $dateFilter";
        
        return db_fetch_assoc($sql);
    }
    
    /**
     * Cerca eventi per autocompletamento
     * 
     * @param string $query
     * @param int $limit
     * @return array
     */
    public static function searchEventsAutocomplete($query, $limit = 10) {
        $query = db_escape($query);
        $limit = (int)$limit;
        
        $sql = "SELECT id, title, experience_type, price
                FROM events 
                WHERE (title LIKE '%$query%' OR description LIKE '%$query%')
                AND is_active = 1
                ORDER BY title ASC
                LIMIT $limit";
        
        return db_fetch_all($sql);
    }
    
    /**
     * Ottiene eventi non programmati (non assegnati al calendario)
     * 
     * @return array Array di eventi disponibili per la programmazione
     */
    public static function getUnscheduledEvents() {
        $sql = "SELECT e.*, 
                       COUNT(co.id) as scheduled_count
                FROM events e
                LEFT JOIN calendar_overrides co ON e.id = co.event_id
                WHERE e.is_active = 1 
                AND e.is_hidden = 0
                GROUP BY e.id
                ORDER BY e.created_at DESC";
        
        $events = db_fetch_all($sql);
        
        // Aggiungi informazioni di stato per ogni evento
        foreach ($events as &$event) {
            $event['is_scheduled'] = (int)$event['scheduled_count'] > 0;
            $event['status_icon'] = $event['is_scheduled'] ? 'fas fa-eye' : 'fas fa-eye-slash';
            $event['status_color'] = $event['is_scheduled'] ? '#5a406f' : '#9a8db0';
        }
        
        return $events;
    }
    
    /**
     * Ottiene eventi programmati per una data specifica
     * 
     * @param string $date Data in formato Y-m-d
     * @return array Array di eventi programmati
     */
    public static function getScheduledEventsForDate($date) {
        $date = db_escape($date);
        
        $sql = "SELECT e.*, co.date as override_date, co.time as override_time, co.value as override_capacity
                FROM events e
                INNER JOIN calendar_overrides co ON e.id = co.event_id
                WHERE DATE(co.date) = '$date'
                AND e.is_active = 1
                AND co.override_type = 'manual_booking'
                ORDER BY co.time ASC";
        
        return db_fetch_all($sql);
    }
}
?> 