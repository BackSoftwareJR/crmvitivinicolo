<?php
/**
 * Adopters Module
 * 
 * Gestisce le operazioni relative alle adozioni di filari: creazione, modifica, eliminazione
 * e gestione dei benefici per gli adottanti
 * 
 * @version 1.0
 * 
 * Dipendenze: config.php, db.php, auth.php
 * 
 * TODO: Implementare sistema di notifiche automatiche per eventi esclusivi
 * TODO: Aggiungere gestione dei benefici personalizzati
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
    require_once BASEPATH . '/src/config.php';
}

require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

/**
 * Ottiene un'adozione tramite ID
 * 
 * @param int $adoption_id ID dell'adozione
 * @return array|bool Dati dell'adozione o false se non trovata
 */
function get_adoption($adoption_id) {
    $adoption_id = (int)$adoption_id;
    $sql = "SELECT * FROM adopters WHERE id = $adoption_id";
    
    return db_fetch_assoc($sql);
}

/**
 * Ottiene tutte le adozioni
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @param string $order_by Campo per l'ordinamento
 * @param string $order_dir Direzione dell'ordinamento (ASC o DESC)
 * @return array Array di adozioni
 */
function get_all_adoptions($limit = 0, $offset = 0, $order_by = 'id', $order_dir = 'DESC') {
    $sql = "SELECT a.*, u.email, u.first_name, u.last_name 
            FROM adopters a 
            JOIN users u ON a.user_id = u.id 
            ORDER BY a.$order_by $order_dir";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Conta il numero totale di adozioni
 * 
 * @return int Numero di adozioni
 */
function count_adoptions() {
    return db_count('adopters');
}

/**
 * Crea una nuova adozione
 * 
 * @param int $user_id ID dell'utente
 * @param array $adoption_data Dati dell'adozione
 * @return int|bool ID dell'adozione creata o false in caso di errore
 */
function create_adoption($user_id, $adoption_data) {
    // Verifica se il filare è già adottato
    $row_number = $adoption_data['row_number'];
    
    $sql = "SELECT id FROM adopters 
            WHERE row_number = '$row_number' 
            AND status = 'active' 
            AND end_date >= CURDATE()";
    
    $existing_adoption = db_fetch_assoc($sql);
    
    if ($existing_adoption) {
        return false; // Il filare è già adottato
    }
    
    // Prepara i dati dell'adozione
    $adoption_data['user_id'] = (int)$user_id;
    $adoption_data['created_at'] = date('Y-m-d H:i:s');
    
    return db_insert('adopters', $adoption_data);
}

/**
 * Aggiorna un'adozione esistente
 * 
 * @param int $adoption_id ID dell'adozione
 * @param array $adoption_data Dati dell'adozione da aggiornare
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function update_adoption($adoption_id, $adoption_data) {
    // Se viene aggiornato il numero di filare, verifica che non sia già adottato
    if (isset($adoption_data['row_number'])) {
        $row_number = $adoption_data['row_number'];
        $adoption_id = (int)$adoption_id;
        
        $sql = "SELECT id FROM adopters 
                WHERE row_number = '$row_number' 
                AND id != $adoption_id 
                AND status = 'active' 
                AND end_date >= CURDATE()";
        
        $existing_adoption = db_fetch_assoc($sql);
        
        if ($existing_adoption) {
            return false; // Il filare è già adottato
        }
    }
    
    // Aggiunge la data di aggiornamento
    $adoption_data['updated_at'] = date('Y-m-d H:i:s');
    
    return db_update('adopters', $adoption_data, 'id = ?', 'i', [$adoption_id]);
}

/**
 * Elimina un'adozione
 * 
 * @param int $adoption_id ID dell'adozione
 * @return bool True se l'eliminazione è riuscita, false altrimenti
 */
function delete_adoption($adoption_id) {
    return db_delete('adopters', 'id = ?', 'i', [$adoption_id]);
}

/**
 * Aggiorna lo stato di un'adozione
 * 
 * @param int $adoption_id ID dell'adozione
 * @param string $status Nuovo stato dell'adozione
 * @param string $payment_status Nuovo stato del pagamento (opzionale)
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function update_adoption_status($adoption_id, $status, $payment_status = '') {
    $adoption_id = (int)$adoption_id;
    $status = db_escape($status);
    
    $update_data = [
        'status' => $status,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    if (!empty($payment_status)) {
        $update_data['payment_status'] = db_escape($payment_status);
    }
    
    return db_update('adopters', $update_data, 'id = ?', 'i', [$adoption_id]);
}

/**
 * Ottiene le adozioni attive
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di adozioni attive
 */
function get_active_adoptions($limit = 0, $offset = 0) {
    $today = date('Y-m-d');
    
    $sql = "SELECT a.*, u.email, u.first_name, u.last_name 
            FROM adopters a 
            JOIN users u ON a.user_id = u.id 
            WHERE a.status = 'active' AND a.end_date >= '$today' 
            ORDER BY a.end_date ASC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene le adozioni in scadenza
 * 
 * @param int $days_threshold Soglia di giorni per considerare un'adozione in scadenza
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di adozioni in scadenza
 */
function get_expiring_adoptions($days_threshold = 30, $limit = 0, $offset = 0) {
    $days_threshold = (int)$days_threshold;
    $today = date('Y-m-d');
    $expiry_date = date('Y-m-d', strtotime("+$days_threshold days"));
    
    $sql = "SELECT a.*, u.email, u.first_name, u.last_name 
            FROM adopters a 
            JOIN users u ON a.user_id = u.id 
            WHERE a.status = 'active' 
            AND a.end_date BETWEEN '$today' AND '$expiry_date' 
            ORDER BY a.end_date ASC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene le adozioni scadute
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di adozioni scadute
 */
function get_expired_adoptions($limit = 0, $offset = 0) {
    $today = date('Y-m-d');
    
    $sql = "SELECT a.*, u.email, u.first_name, u.last_name 
            FROM adopters a 
            JOIN users u ON a.user_id = u.id 
            WHERE a.status = 'active' 
            AND a.end_date < '$today' 
            ORDER BY a.end_date DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Aggiorna automaticamente lo stato delle adozioni scadute
 * 
 * @return int Numero di adozioni aggiornate
 */
function update_expired_adoptions() {
    $today = date('Y-m-d');
    
    $sql = "UPDATE adopters 
            SET status = 'expired', updated_at = NOW() 
            WHERE status = 'active' AND end_date < '$today'";
    
    db_query($sql);
    
    return db_affected_rows();
}

/**
 * Ottiene le adozioni con pagamento in sospeso
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di adozioni con pagamento in sospeso
 */
function get_pending_payment_adoptions($limit = 0, $offset = 0) {
    $sql = "SELECT a.*, u.email, u.first_name, u.last_name 
            FROM adopters a 
            JOIN users u ON a.user_id = u.id 
            WHERE a.payment_status = 'pending' 
            ORDER BY a.created_at ASC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Cerca adozioni in base a criteri specifici
 * 
 * @param string $search Termine di ricerca
 * @param string $status Stato dell'adozione (opzionale)
 * @param string $payment_status Stato del pagamento (opzionale)
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di adozioni che corrispondono ai criteri di ricerca
 */
function search_adoptions($search = '', $status = '', $payment_status = '', $limit = 0, $offset = 0) {
    $search = db_escape($search);
    $status = db_escape($status);
    $payment_status = db_escape($payment_status);
    
    $sql = "SELECT a.*, u.email, u.first_name, u.last_name 
            FROM adopters a 
            JOIN users u ON a.user_id = u.id 
            WHERE 1=1";
    
    if (!empty($search)) {
        $sql .= " AND (a.row_number LIKE '%$search%' OR u.email LIKE '%$search%' OR u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%')";
    }
    
    if (!empty($status)) {
        $sql .= " AND a.status = '$status'";
    }
    
    if (!empty($payment_status)) {
        $sql .= " AND a.payment_status = '$payment_status'";
    }
    
    $sql .= " ORDER BY a.created_at DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene le adozioni di un utente
 * 
 * @param int $user_id ID dell'utente
 * @param string $status Stato dell'adozione (opzionale)
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di adozioni dell'utente
 */
function get_user_adoptions($user_id, $status = '', $limit = 0, $offset = 0) {
    $user_id = (int)$user_id;
    
    // Usa prepared statement per maggiore sicurezza
    $conn = db_connect();
    
    if (!empty($status)) {
        $sql = "SELECT * FROM adopters WHERE user_id = ? AND status = ? ORDER BY created_at DESC";
        
        if ($limit > 0) {
            $offset = (int)$offset;
            $limit = (int)$limit;
            $sql .= " LIMIT ?, ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('isii', $user_id, $status, $offset, $limit);
        } else {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('is', $user_id, $status);
        }
    } else {
        $sql = "SELECT * FROM adopters WHERE user_id = ? ORDER BY created_at DESC";
        
        if ($limit > 0) {
            $offset = (int)$offset;
            $limit = (int)$limit;
            $sql .= " LIMIT ?, ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iii', $user_id, $offset, $limit);
        } else {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $user_id);
        }
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $adoptions = [];
    while ($row = $result->fetch_assoc()) {
        $adoptions[] = $row;
    }
    
    return $adoptions;
}

/**
 * Verifica se un utente è un adottante attivo
 * 
 * @param int $user_id ID dell'utente
 * @return bool True se l'utente è un adottante attivo, false altrimenti
 */
function is_active_adopter($user_id) {
    $user_id = (int)$user_id;
    $today = date('Y-m-d');
    
    // Usa prepared statement per maggiore sicurezza
    $conn = db_connect();
    $sql = "SELECT COUNT(*) as count 
            FROM adopters 
            WHERE user_id = ? 
            AND status = 'active' 
            AND end_date >= ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('is', $user_id, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['count'] > 0;
    }
    
    return false;
}

/**
 * Ottiene l'adozione attiva di un utente
 * 
 * @param int $user_id ID dell'utente
 * @return array|bool Dati dell'adozione attiva o false se non trovata
 */
function get_active_user_adoption($user_id) {
    $user_id = (int)$user_id;
    $today = date('Y-m-d');
    
    $sql = "SELECT * 
            FROM adopters 
            WHERE user_id = $user_id 
            AND status = 'active' 
            AND end_date >= '$today' 
            ORDER BY end_date DESC 
            LIMIT 1";
    
    return db_fetch_assoc($sql);
}

/**
 * Ottiene i filari disponibili per l'adozione
 * 
 * @return array Array di filari disponibili
 */
function get_available_rows() {
    $today = date('Y-m-d');
    
    // Ottiene i filari già adottati
    $sql = "SELECT row_number 
            FROM adopters 
            WHERE status = 'active' 
            AND end_date >= '$today'";
    
    $adopted_rows = db_fetch_all($sql);
    
    // Estrae i numeri di filare
    $adopted_row_numbers = [];
    foreach ($adopted_rows as $row) {
        $adopted_row_numbers[] = $row['row_number'];
    }
    
    // Definisce i filari disponibili (esempio: filari da 1 a 50)
    $all_rows = [];
    for ($i = 1; $i <= 50; $i++) {
        $row_number = 'F' . str_pad($i, 2, '0', STR_PAD_LEFT);
        
        if (!in_array($row_number, $adopted_row_numbers)) {
            $all_rows[] = [
                'row_number' => $row_number,
                'available' => true
            ];
        }
    }
    
    return $all_rows;
}

/**
 * Rinnova un'adozione
 * 
 * @param int $adoption_id ID dell'adozione
 * @param int $duration_months Durata del rinnovo in mesi
 * @return bool True se il rinnovo è riuscito, false altrimenti
 */
function renew_adoption($adoption_id, $duration_months = 12) {
    $adoption = get_adoption($adoption_id);
    
    if (!$adoption) {
        return false;
    }
    
    // Calcola le nuove date
    $start_date = new DateTime($adoption['end_date']);
    $start_date->modify('+1 day'); // Inizia il giorno dopo la fine dell'adozione corrente
    
    $end_date = clone $start_date;
    $end_date->modify("+$duration_months months");
    
    // Aggiorna l'adozione
    $update_data = [
        'start_date' => $start_date->format('Y-m-d'),
        'end_date' => $end_date->format('Y-m-d'),
        'status' => 'active',
        'payment_status' => 'pending',
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    return db_update('adopters', $update_data, 'id = ?', 'i', [$adoption_id]);
}

/**
 * Esporta le adozioni in formato CSV
 * 
 * @param string $status Stato delle adozioni da esportare (opzionale)
 * @return string Contenuto CSV
 */
function export_adoptions_csv($status = '') {
    $sql = "SELECT a.id, a.row_number, a.start_date, a.end_date, a.status, 
                   a.price, a.payment_status, a.benefits, a.notes, a.created_at, 
                   u.email, u.first_name, u.last_name, u.phone 
            FROM adopters a 
            JOIN users u ON a.user_id = u.id 
            WHERE 1=1";
    
    if (!empty($status)) {
        $status = db_escape($status);
        $sql .= " AND a.status = '$status'";
    }
    
    $sql .= " ORDER BY a.created_at DESC";
    
    $adoptions = db_fetch_all($sql);
    
    if (empty($adoptions)) {
        return '';
    }
    
    $output = fopen('php://temp', 'r+');
    
    // Intestazioni CSV
    fputcsv($output, array_keys($adoptions[0]));
    
    // Dati
    foreach ($adoptions as $adoption) {
        fputcsv($output, $adoption);
    }
    
    rewind($output);
    $csv = stream_get_contents($output);
    fclose($output);
    
    return $csv;
}
