<?php
require_once __DIR__ . '/ImageManager.php';
/**
 * Events Module
 * 
 * Gestisce le operazioni relative agli eventi: creazione, modifica, eliminazione,
 * registrazione e gestione del calendario
 * 
 * @version 1.0
 * 
 * Dipendenze: config.php, db.php, auth.php
 * 
 * TODO: Implementare sistema di notifiche automatiche
 * TODO: Aggiungere gestione dei posti disponibili in tempo reale
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
    require_once BASEPATH . '/src/config.php';
}

require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

/**
 * Ottiene un evento tramite ID
 * 
 * @param int $event_id ID dell'evento
 * @return array|bool Dati dell'evento o false se non trovato
 */
function get_event($event_id) {
    $event_id = (int)$event_id;
    $sql = "SELECT * FROM events WHERE id = $event_id";
    
    return db_fetch_assoc($sql);
}

/**
 * Ottiene tutti gli eventi
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @param string $order_by Campo per l'ordinamento
 * @param string $order_dir Direzione dell'ordinamento (ASC o DESC)
 * @return array Array di eventi
 */
function get_all_events($limit = 0, $offset = 0, $order_by = 'event_date', $order_dir = 'ASC') {
    $sql = "SELECT * FROM events ORDER BY $order_by $order_dir";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Conta il numero totale di eventi
 * 
 * @return int Numero di eventi
 */
function count_events() {
    return db_count('events');
}

/**
 * Crea un nuovo evento
 * 
 * @param array $event_data Dati dell'evento
 * @return int|bool ID dell'evento creato o false in caso di errore
 */
function create_event($event_data) {
    // Aggiunge la data di creazione
    $event_data['created_at'] = date('Y-m-d H:i:s');
    
    return db_insert('events', $event_data);
}

/**
 * Aggiorna un evento esistente
 * 
 * @param int $event_id ID dell'evento
 * @param array $event_data Dati dell'evento da aggiornare
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function update_event($event_id, $event_data) {
    // Aggiunge la data di aggiornamento
    $event_data['updated_at'] = date('Y-m-d H:i:s');
    
    return db_update('events', $event_data, 'id = ?', 'i', [$event_id]);
}

/**
 * Elimina un evento
 * 
 * @param int $event_id ID dell'evento
 * @return bool True se l'eliminazione è riuscita, false altrimenti
 */
function delete_event($event_id) {
    // Elimina prima le registrazioni all'evento
    db_delete('event_registrations', 'event_id = ?', 'i', [$event_id]);
    
    // Poi elimina l'evento
    return db_delete('events', 'id = ?', 'i', [$event_id]);
}

/**
 * Ottiene gli eventi futuri
 * 
 * @param string $type Tipo di evento (opzionale)
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di eventi futuri
 */
function get_upcoming_events($type = '', $limit = 0, $offset = 0) {
    $now = date('Y-m-d H:i:s');
    $type_condition = '';
    
    if (!empty($type)) {
        $type = db_escape($type);
        $type_condition = " AND type = '$type'";
    }
    
    $sql = "SELECT * FROM events 
            WHERE event_date >= '$now' AND is_active = 1 $type_condition 
            ORDER BY event_date ASC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene gli eventi passati
 * 
 * @param string $type Tipo di evento (opzionale)
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di eventi passati
 */
function get_past_events($type = '', $limit = 0, $offset = 0) {
    $now = date('Y-m-d H:i:s');
    $type_condition = '';
    
    if (!empty($type)) {
        $type = db_escape($type);
        $type_condition = " AND type = '$type'";
    }
    
    $sql = "SELECT * FROM events 
            WHERE event_date < '$now' AND is_active = 1 $type_condition 
            ORDER BY event_date DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene gli eventi di un mese specifico
 * 
 * @param int $month Mese (1-12)
 * @param int $year Anno
 * @param string $type Tipo di evento (opzionale)
 * @return array Array di eventi del mese
 */
function get_events_by_month($month, $year, $type = '') {
    $month = (int)$month;
    $year = (int)$year;
    $type_condition = '';
    
    if (!empty($type)) {
        $type = db_escape($type);
        $type_condition = " AND type = '$type'";
    }
    
    $sql = "SELECT * FROM events 
            WHERE MONTH(event_date) = $month AND YEAR(event_date) = $year AND is_active = 1 $type_condition 
            ORDER BY event_date ASC";
    
    return db_fetch_all($sql);
}

/**
 * Registra un utente a un evento
 * 
 * @param int $event_id ID dell'evento
 * @param int $user_id ID dell'utente
 * @param string $notes Note (opzionale)
 * @return int|bool ID della registrazione o false in caso di errore
 */
function register_for_event($event_id, $user_id, $notes = '') {
    $event_id = (int)$event_id;
    $user_id = (int)$user_id;
    
    // Verifica se l'evento esiste e ha posti disponibili
    $event = get_event($event_id);
    
    if (!$event || !$event['is_active']) {
        return false; // Evento non trovato o non attivo
    }
    
    // Verifica se l'utente è già registrato
    $sql = "SELECT id FROM event_registrations WHERE event_id = $event_id AND user_id = $user_id";
    $existing_registration = db_fetch_assoc($sql);
    
    if ($existing_registration) {
        return false; // Utente già registrato
    }
    
    // Verifica se ci sono posti disponibili
    $registered_count = count_event_registrations($event_id);
    
    if ($registered_count >= $event['capacity']) {
        return false; // Evento al completo
    }
    
    // Verifica se l'utente può partecipare in base al tipo di evento
    if ($event['type'] == 'wine_club' && !has_active_subscription($user_id)) {
        return false; // Evento riservato ai membri del wine club
    }
    
    if ($event['type'] == 'adopters' && !is_active_adopter($user_id)) {
        return false; // Evento riservato agli adottanti
    }
    
    // Registra l'utente
    $data = [
        'event_id' => $event_id,
        'user_id' => $user_id,
        'status' => 'registered',
        'notes' => $notes,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    return db_insert('event_registrations', $data);
}

/**
 * Annulla la registrazione di un utente a un evento
 * 
 * @param int $event_id ID dell'evento
 * @param int $user_id ID dell'utente
 * @return bool True se l'annullamento è riuscito, false altrimenti
 */
function cancel_event_registration($event_id, $user_id) {
    $event_id = (int)$event_id;
    $user_id = (int)$user_id;
    
    // Verifica se l'evento è futuro
    $event = get_event($event_id);
    
    if (!$event || strtotime($event['event_date']) < time()) {
        return false; // Evento passato o non trovato
    }
    
    // Aggiorna lo stato della registrazione
    $update_data = [
        'status' => 'cancelled',
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    return db_update('event_registrations', $update_data, 'event_id = ? AND user_id = ?', 'ii', [$event_id, $user_id]);
}

/**
 * Verifica se un utente è registrato a un evento
 * 
 * @param int $event_id ID dell'evento
 * @param int $user_id ID dell'utente
 * @return bool True se l'utente è registrato, false altrimenti
 */
function is_registered_for_event($event_id, $user_id) {
    $event_id = (int)$event_id;
    $user_id = (int)$user_id;
    
    $sql = "SELECT id FROM event_registrations 
            WHERE event_id = $event_id AND user_id = $user_id AND status = 'registered'";
    
    $result = db_fetch_assoc($sql);
    
    return $result ? true : false;
}

/**
 * Ottiene le registrazioni di un evento
 * 
 * @param int $event_id ID dell'evento
 * @return array Array di registrazioni
 */
function get_event_registrations($event_id) {
    $event_id = (int)$event_id;
    
    $sql = "SELECT er.*, u.email, u.first_name, u.last_name, u.phone 
            FROM event_registrations er 
            JOIN users u ON er.user_id = u.id 
            WHERE er.event_id = $event_id 
            ORDER BY er.created_at ASC";
    
    return db_fetch_all($sql);
}

/**
 * Conta il numero di registrazioni a un evento
 * 
 * @param int $event_id ID dell'evento
 * @param string $status Stato delle registrazioni (opzionale)
 * @return int Numero di registrazioni
 */
function count_event_registrations($event_id, $status = 'registered') {
    $event_id = (int)$event_id;
    $status = db_escape($status);
    
    $sql = "SELECT COUNT(*) as count FROM event_registrations 
            WHERE event_id = $event_id AND status = '$status'";
    
    $result = db_fetch_assoc($sql);
    
    return $result ? (int)$result['count'] : 0;
}

/**
 * Ottiene i posti disponibili per un evento
 * 
 * @param int $event_id ID dell'evento
 * @return int Numero di posti disponibili
 */
function get_available_seats($event_id) {
    $event = get_event($event_id);
    
    if (!$event) {
        return 0;
    }
    
    $registered_count = count_event_registrations($event_id);
    
    return max(0, $event['capacity'] - $registered_count);
}

/**
 * Cerca eventi in base a criteri specifici
 * 
 * @param string $search Termine di ricerca
 * @param string $type Tipo di evento (opzionale)
 * @param string $date_from Data di inizio (opzionale, formato Y-m-d)
 * @param string $date_to Data di fine (opzionale, formato Y-m-d)
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di eventi che corrispondono ai criteri di ricerca
 */
function search_events($search = '', $type = '', $date_from = '', $date_to = '', $limit = 0, $offset = 0) {
    $search = db_escape($search);
    $type = db_escape($type);
    $date_from = db_escape($date_from);
    $date_to = db_escape($date_to);
    
    $sql = "SELECT * FROM events WHERE is_active = 1";
    
    if (!empty($search)) {
        $sql .= " AND (title LIKE '%$search%' OR description LIKE '%$search%' OR location LIKE '%$search%')";
    }
    
    if (!empty($type)) {
        $sql .= " AND type = '$type'";
    }
    
    if (!empty($date_from)) {
        $sql .= " AND DATE(event_date) >= '$date_from'";
    }
    
    if (!empty($date_to)) {
        $sql .= " AND DATE(event_date) <= '$date_to'";
    }
    
    $sql .= " ORDER BY event_date ASC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene gli eventi a cui un utente è registrato
 * 
 * @param int $user_id ID dell'utente
 * @param string $status Stato della registrazione (opzionale)
 * @param bool $upcoming_only Se true, restituisce solo gli eventi futuri
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di eventi
 */
function get_user_registered_events($user_id, $status = 'registered', $upcoming_only = false, $limit = 0, $offset = 0) {
    $user_id = (int)$user_id;
    $status = db_escape($status);
    
    $sql = "SELECT e.*, er.status as registration_status, er.created_at as registration_date 
            FROM events e 
            JOIN event_registrations er ON e.id = er.event_id 
            WHERE er.user_id = $user_id AND er.status = '$status'";
    
    if ($upcoming_only) {
        $now = date('Y-m-d H:i:s');
        $sql .= " AND e.event_date >= '$now'";
    }
    
    $sql .= " ORDER BY e.event_date ASC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Esporta le registrazioni a un evento in formato CSV
 * 
 * @param int $event_id ID dell'evento
 * @return string Contenuto CSV
 */
function export_event_registrations_csv($event_id) {
    $event_id = (int)$event_id;
    
    $sql = "SELECT er.id, er.status, er.notes, er.created_at, 
                   u.email, u.first_name, u.last_name, u.phone, u.address, u.city, u.postal_code, u.country 
            FROM event_registrations er 
            JOIN users u ON er.user_id = u.id 
            WHERE er.event_id = $event_id 
            ORDER BY er.created_at ASC";
    
    $registrations = db_fetch_all($sql);
    
    if (empty($registrations)) {
        return '';
    }
    
    $output = fopen('php://temp', 'r+');
    
    // Intestazioni CSV
    fputcsv($output, array_keys($registrations[0]));
    
    // Dati
    foreach ($registrations as $registration) {
        fputcsv($output, $registration);
    }
    
    rewind($output);
    $csv = stream_get_contents($output);
    fclose($output);
    
    return $csv;
}

// ===== FUNZIONI HELPER PER GESTIONE IMMAGINI =====

/**
 * Ottiene le immagini di un evento organizzate per tipo
 * 
 * @param int $event_id ID dell'evento
 * @return array Array con 'main' e 'gallery' delle immagini
 */
function get_event_images($event_id) {
    $event_id = (int)$event_id;
    $images = [
        'main' => null,
        'hero' => null,
        'gallery' => []
    ];
    
    // Carica evento dal database per avere i percorsi aggiornati
    $event = get_event($event_id);
    if (!$event) {
        return $images;
    }
    
    // PRIORITÀ 1: Cerca nella struttura nuova usando ImageManager (più affidabile)
    $imageManagerImages = ImageManager::getEventImages($event_id);
    error_log('📸 get_event_images - Immagini trovate da ImageManager per evento ' . $event_id . ': ' . count($imageManagerImages));
    
    // Processa le immagini trovate nella struttura nuova
    foreach ($imageManagerImages as $img) {
        $filename = $img['filename'];
        $path = $img['path'];
        
        // Normalizza il percorso (aggiungi / iniziale se manca)
        $normalizedPath = '/' . ltrim($path, '/');
        
        // Verifica che il file esista fisicamente
        $fullPath = BASEPATH . '/' . ltrim($path, '/');
        if (!file_exists($fullPath)) {
            error_log('⚠️ get_event_images - File non esiste: ' . $fullPath);
            continue; // Salta se il file non esiste
        }
        
        // Identifica il tipo di immagine dal nome
        if (strpos($filename, 'main_image') === 0) {
            // Aggiungi cache busting
            $images['main'] = ImageManager::getCacheBustedUrl($normalizedPath);
            error_log('✅ get_event_images - Immagine main trovata: ' . $images['main']);
        } elseif (strpos($filename, 'hero_image') === 0) {
            // Aggiungi cache busting
            $images['hero'] = ImageManager::getCacheBustedUrl($normalizedPath);
            error_log('✅ get_event_images - Immagine hero trovata: ' . $images['hero']);
        } elseif (strpos($filename, 'gallery_') === 0) {
            // Aggiungi cache busting
            $images['gallery'][] = ImageManager::getCacheBustedUrl($normalizedPath);
        }
    }
    
    // PRIORITÀ 2: Fallback al database se non trovato nella struttura nuova
    // Fallback per immagine principale
    if (!$images['main'] && !empty($event['image_path'])) {
        $path = $event['image_path'];
        if (strpos($path, 'http') !== 0) {
            $normalizedPath = '/' . ltrim($path, '/');
            $fullPath = BASEPATH . '/' . ltrim($path, '/');
            
            // Verifica che il file esista
            if (file_exists($fullPath)) {
                $images['main'] = ImageManager::getCacheBustedUrl($normalizedPath);
            } else {
                // Prova comunque a restituire il percorso (potrebbe essere un problema di cache)
                $images['main'] = $normalizedPath;
            }
        } else {
            $images['main'] = $path;
        }
    }
    
    // Fallback per immagine hero
    if (!$images['hero'] && !empty($event['hero_image_path'])) {
        $path = $event['hero_image_path'];
        
        if (strpos($path, 'http') !== 0) {
            // Normalizza il percorso per il web
            $normalizedPath = '/' . ltrim($path, '/');
            $fullPath = BASEPATH . '/' . ltrim($path, '/');
            
            // Verifica che il file esista fisicamente
            if (file_exists($fullPath)) {
                // Aggiungi cache busting
                $images['hero'] = ImageManager::getCacheBustedUrl($normalizedPath);
            } else {
                // Prova comunque a restituire il percorso con cache busting
                // Potrebbe essere un problema di cache del browser
                $images['hero'] = $normalizedPath . '?v=' . time();
            }
        } else {
            $images['hero'] = $path;
        }
    }
    
    // PRIORITÀ 3: Se ancora non abbiamo un'immagine hero, usa l'immagine principale come fallback
    if (!$images['hero'] && $images['main']) {
        $images['hero'] = $images['main'];
    }
    
    return $images;
}

/**
 * Ottiene l'immagine principale di un evento
 * 
 * @param int $event_id ID dell'evento
 * @return string|null Percorso dell'immagine principale o null se non trovata
 */
function get_event_main_image($event_id) {
    $images = get_event_images($event_id);
    return $images['main'];
}

/**
 * Ottiene l'immagine hero di un evento
 * 
 * @param int $event_id ID dell'evento
 * @return string|null Percorso dell'immagine hero o null se non trovata
 */
function get_event_hero_image($event_id) {
    $images = get_event_images($event_id);
    return $images['hero'];
}

/**
 * Ottiene la galleria di immagini di un evento
 * 
 * @param int $event_id ID dell'evento
 * @return array Array di percorsi delle immagini della galleria
 */
function get_event_gallery($event_id) {
    $images = get_event_images($event_id);
    return $images['gallery'];
}

/**
 * Verifica se un evento ha immagini
 * 
 * @param int $event_id ID dell'evento
 * @return bool True se l'evento ha almeno un'immagine
 */
function event_has_images($event_id) {
    $images = get_event_images($event_id);
    return !empty($images['main']) || !empty($images['gallery']);
}

/**
 * Ottiene il numero totale di immagini di un evento
 * 
 * @param int $event_id ID dell'evento
 * @return int Numero di immagini
 */
function count_event_images($event_id) {
    $images = get_event_images($event_id);
    $count = 0;
    
    if ($images['main']) $count++;
    $count += count($images['gallery']);
    
    return $count;
}

/**
 * Recupera le FAQ di una esperienza con gestione lingua e fallback
 *
 * @param int $event_id ID evento
 * @param string $language Codice lingua ('it', 'en', 'fr', 'de')
 * @return array Lista di FAQ con chiavi 'question' e 'answer'
 */
function get_event_faqs($event_id, $language = 'it') {
    $event_id = (int)$event_id;
    $language = in_array($language, ['it', 'en', 'fr', 'de']) ? $language : 'it';

    // Leggi tutte le colonne multilingua e gestisci il fallback in PHP
    $sql = "SELECT id, position,
                   question, question_en, question_fr, question_de,
                   answer, answer_en, answer_fr, answer_de
            FROM event_faqs
            WHERE event_id = $event_id AND is_active = 1
            ORDER BY position ASC, id ASC";

    $rows = db_fetch_all($sql);
    $faqs = [];

    foreach ($rows as $row) {
        $question = $row['question'];
        $answer = $row['answer'];

        if ($language !== 'it') {
            $qField = 'question_' . $language;
            $aField = 'answer_' . $language;
            if (!empty($row[$qField])) {
                $question = $row[$qField];
            }
            if (!empty($row[$aField])) {
                $answer = $row[$aField];
            }
        }

        $faqs[] = [
            'id' => (int)$row['id'],
            'position' => (int)$row['position'],
            'question' => $question,
            'answer' => $answer,
        ];
    }

    return $faqs;
}

/**
 * Recupera la sezione "Come funziona" (lista di blocchi titolo/descrizione)
 * con gestione lingua e fallback
 *
 * @param int $event_id
 * @param string $language
 * @return array Lista di step con 'title' e 'description'
 */
function get_event_how_it_works($event_id, $language = 'it') {
    $event_id = (int)$event_id;
    $language = in_array($language, ['it', 'en', 'fr', 'de']) ? $language : 'it';

    $sql = "SELECT id, position,
                   title, title_en, title_fr, title_de,
                   description, description_en, description_fr, description_de
            FROM event_how_it_works
            WHERE event_id = $event_id AND is_active = 1
            ORDER BY position ASC, id ASC";

    $rows = db_fetch_all($sql);
    $steps = [];

    foreach ($rows as $row) {
        $title = $row['title'];
        $description = $row['description'];

        if ($language !== 'it') {
            $tField = 'title_' . $language;
            $dField = 'description_' . $language;
            if (!empty($row[$tField])) {
                $title = $row[$tField];
            }
            if (!empty($row[$dField])) {
                $description = $row[$dField];
            }
        }

        $steps[] = [
            'id' => (int)$row['id'],
            'position' => (int)$row['position'],
            'title' => $title,
            'description' => $description,
        ];
    }

    return $steps;
}

/**
 * Genera un URL completo per un'immagine di evento
 * 
 * @param string $image_path Percorso relativo dell'immagine
 * @return string URL completo dell'immagine
 */
function get_event_image_url($image_path) {
    if (empty($image_path)) {
        return null;
    }
    
    // Se è già un URL completo, restituiscilo
    if (strpos($image_path, 'http') === 0) {
        return $image_path;
    }
    
    // Altrimenti, costruisci l'URL completo
    return BASE_URL . '/' . ltrim($image_path, '/');
}

/**
 * Ottiene le dimensioni di un'immagine di evento
 * 
 * @param string $image_path Percorso dell'immagine
 * @return array|false Array con 'width' e 'height' o false se errore
 */
function get_event_image_dimensions($image_path) {
    if (empty($image_path)) {
        return false;
    }
    
    $fullPath = BASEPATH . '/' . ltrim($image_path, '/');
    
    if (!file_exists($fullPath)) {
        return false;
    }
    
    $imageInfo = getimagesize($fullPath);
    
    if ($imageInfo) {
        return [
            'width' => $imageInfo[0],
            'height' => $imageInfo[1],
            'type' => $imageInfo[2],
            'mime' => $imageInfo['mime']
        ];
    }
    
    return false;
}
