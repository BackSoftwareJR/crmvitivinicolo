<?php
/**
 * Subscriptions Module
 * 
 * Gestisce le operazioni relative agli abbonamenti: creazione, modifica, eliminazione,
 * rinnovi e gestione dei pagamenti
 * 
 * @version 1.0
 * 
 * Dipendenze: config.php, db.php, auth.php
 * 
 * TODO: Implementare sistema di pagamento ricorrente
 * TODO: Aggiungere gestione delle spedizioni automatiche
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
    require_once BASEPATH . '/src/config.php';
}

require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

/**
 * Ottiene un abbonamento tramite ID
 * 
 * @param int $subscription_id ID dell'abbonamento
 * @return array|bool Dati dell'abbonamento o false se non trovato
 */
function get_subscription($subscription_id) {
    $subscription_id = (int)$subscription_id;
    $sql = "SELECT * FROM subscriptions WHERE id = $subscription_id";
    
    return db_fetch_assoc($sql);
}

/**
 * Ottiene un abbonamento tramite numero di abbonamento
 * 
 * @param string $subscription_number Numero di abbonamento
 * @return array|bool Dati dell'abbonamento o false se non trovato
 */
function get_subscription_by_number($subscription_number) {
    $subscription_number = db_escape($subscription_number);
    $sql = "SELECT * FROM subscriptions WHERE subscription_number = '$subscription_number'";
    
    return db_fetch_assoc($sql);
}

/**
 * Ottiene tutti gli abbonamenti
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @param string $order_by Campo per l'ordinamento
 * @param string $order_dir Direzione dell'ordinamento (ASC o DESC)
 * @return array Array di abbonamenti
 */
function get_all_subscriptions($limit = 0, $offset = 0, $order_by = 'id', $order_dir = 'DESC') {
    $sql = "SELECT s.*, u.email, u.first_name, u.last_name 
            FROM subscriptions s 
            JOIN users u ON s.user_id = u.id 
            ORDER BY s.$order_by $order_dir";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Conta il numero totale di abbonamenti
 * 
 * @return int Numero di abbonamenti
 */
function count_subscriptions() {
    return db_count('subscriptions');
}

/**
 * Genera un numero di abbonamento univoco
 * 
 * @return string Numero di abbonamento
 */
function generate_subscription_number() {
    // Ottiene il conteggio totale degli abbonamenti e aggiunge 1
    $count = count_subscriptions();
    $next_number = $count + 1;
    
    // Formato: SUB-00001, SUB-00002, etc.
    $subscription_number = 'SUB-' . str_pad($next_number, 5, '0', STR_PAD_LEFT);
    
    // Verifica che il numero di abbonamento non esista già (per sicurezza)
    $existing_subscription = get_subscription_by_number($subscription_number);
    
    if ($existing_subscription) {
        // Se esiste già, incrementa fino a trovare un numero disponibile
        do {
            $next_number++;
            $subscription_number = 'SUB-' . str_pad($next_number, 5, '0', STR_PAD_LEFT);
            $existing_subscription = get_subscription_by_number($subscription_number);
        } while ($existing_subscription);
    }
    
    return $subscription_number;
}

/**
 * Crea un nuovo abbonamento
 * 
 * @param int $user_id ID dell'utente
 * @param array $subscription_data Dati dell'abbonamento
 * @return int|bool ID dell'abbonamento creato o false in caso di errore
 */
function create_subscription($user_id, $subscription_data) {
    // Prepara i dati dell'abbonamento
    $subscription_data['user_id'] = (int)$user_id;
    $subscription_data['subscription_number'] = generate_subscription_number();
    $subscription_data['created_at'] = date('Y-m-d H:i:s');
    
    // Calcola la data di rinnovo (se non specificata)
    if (!isset($subscription_data['renewal_date']) && isset($subscription_data['end_date'])) {
        $subscription_data['renewal_date'] = $subscription_data['end_date'];
    }
    
    return db_insert('subscriptions', $subscription_data);
}

/**
 * Aggiorna un abbonamento esistente
 * 
 * @param int $subscription_id ID dell'abbonamento
 * @param array $subscription_data Dati dell'abbonamento da aggiornare
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function update_subscription($subscription_id, $subscription_data) {
    // Aggiunge la data di aggiornamento
    $subscription_data['updated_at'] = date('Y-m-d H:i:s');
    
    return db_update('subscriptions', $subscription_data, 'id = ?', 'i', [$subscription_id]);
}

/**
 * Elimina un abbonamento
 * 
 * @param int $subscription_id ID dell'abbonamento
 * @return bool True se l'eliminazione è riuscita, false altrimenti
 */
function delete_subscription($subscription_id) {
    return db_delete('subscriptions', 'id = ?', 'i', [$subscription_id]);
}

/**
 * Rinnova un abbonamento
 * 
 * @param int $subscription_id ID dell'abbonamento
 * @param int $duration_months Durata del rinnovo in mesi
 * @return bool True se il rinnovo è riuscito, false altrimenti
 */
function renew_subscription($subscription_id, $duration_months = 12) {
    $subscription = get_subscription($subscription_id);
    
    if (!$subscription) {
        return false;
    }
    
    // Calcola le nuove date
    $start_date = new DateTime($subscription['end_date']);
    $start_date->modify('+1 day'); // Inizia il giorno dopo la fine dell'abbonamento corrente
    
    $end_date = clone $start_date;
    $end_date->modify("+$duration_months months");
    
    $renewal_date = clone $end_date;
    
    // Aggiorna l'abbonamento
    $update_data = [
        'start_date' => $start_date->format('Y-m-d'),
        'end_date' => $end_date->format('Y-m-d'),
        'renewal_date' => $renewal_date->format('Y-m-d'),
        'status' => 'active',
        'payment_status' => 'pending',
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    return db_update('subscriptions', $update_data, 'id = ?', 'i', [$subscription_id]);
}

/**
 * Aggiorna lo stato di un abbonamento
 * 
 * @param int $subscription_id ID dell'abbonamento
 * @param string $status Nuovo stato dell'abbonamento
 * @param string $payment_status Nuovo stato del pagamento (opzionale)
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function update_subscription_status($subscription_id, $status, $payment_status = '') {
    $subscription_id = (int)$subscription_id;
    $status = db_escape($status);
    
    $update_data = [
        'status' => $status,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    if (!empty($payment_status)) {
        $update_data['payment_status'] = db_escape($payment_status);
    }
    
    return db_update('subscriptions', $update_data, 'id = ?', 'i', [$subscription_id]);
}

/**
 * Ottiene gli abbonamenti attivi
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di abbonamenti attivi
 */
function get_active_subscriptions($limit = 0, $offset = 0) {
    $sql = "SELECT s.*, u.email, u.first_name, u.last_name 
            FROM subscriptions s 
            JOIN users u ON s.user_id = u.id 
            WHERE s.status = 'active' 
            ORDER BY s.renewal_date ASC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene gli abbonamenti in scadenza
 * 
 * @param int $days_threshold Soglia di giorni per considerare un abbonamento in scadenza
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di abbonamenti in scadenza
 */
function get_expiring_subscriptions($days_threshold = 30, $limit = 0, $offset = 0) {
    $days_threshold = (int)$days_threshold;
    $today = date('Y-m-d');
    $expiry_date = date('Y-m-d', strtotime("+$days_threshold days"));
    
    $sql = "SELECT s.*, u.email, u.first_name, u.last_name 
            FROM subscriptions s 
            JOIN users u ON s.user_id = u.id 
            WHERE s.status = 'active' 
            AND s.end_date BETWEEN '$today' AND '$expiry_date' 
            ORDER BY s.end_date ASC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene gli abbonamenti scaduti
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di abbonamenti scaduti
 */
function get_expired_subscriptions($limit = 0, $offset = 0) {
    $today = date('Y-m-d');
    
    $sql = "SELECT s.*, u.email, u.first_name, u.last_name 
            FROM subscriptions s 
            JOIN users u ON s.user_id = u.id 
            WHERE s.status = 'active' 
            AND s.end_date < '$today' 
            ORDER BY s.end_date DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Aggiorna automaticamente lo stato degli abbonamenti scaduti
 * 
 * @return int Numero di abbonamenti aggiornati
 */
function update_expired_subscriptions() {
    $today = date('Y-m-d');
    
    $sql = "UPDATE subscriptions 
            SET status = 'expired', updated_at = NOW() 
            WHERE status = 'active' AND end_date < '$today'";
    
    db_query($sql);
    
    return db_affected_rows();
}

/**
 * Ottiene gli abbonamenti con pagamento in sospeso
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di abbonamenti con pagamento in sospeso
 */
function get_pending_payment_subscriptions($limit = 0, $offset = 0) {
    $sql = "SELECT s.*, u.email, u.first_name, u.last_name 
            FROM subscriptions s 
            JOIN users u ON s.user_id = u.id 
            WHERE s.payment_status = 'pending' 
            ORDER BY s.created_at ASC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Cerca abbonamenti in base a criteri specifici
 * 
 * @param string $search Termine di ricerca
 * @param string $status Stato dell'abbonamento (opzionale)
 * @param string $type Tipo di abbonamento (opzionale)
 * @param string $payment_status Stato del pagamento (opzionale)
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di abbonamenti che corrispondono ai criteri di ricerca
 */
function search_subscriptions($search = '', $status = '', $type = '', $payment_status = '', $limit = 0, $offset = 0) {
    $search = db_escape($search);
    $status = db_escape($status);
    $type = db_escape($type);
    $payment_status = db_escape($payment_status);
    
    $sql = "SELECT s.*, u.email, u.first_name, u.last_name 
            FROM subscriptions s 
            JOIN users u ON s.user_id = u.id 
            WHERE 1=1";
    
    if (!empty($search)) {
        $sql .= " AND (s.subscription_number LIKE '%$search%' OR u.email LIKE '%$search%' OR u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%')";
    }
    
    if (!empty($status)) {
        $sql .= " AND s.status = '$status'";
    }
    
    if (!empty($type)) {
        $sql .= " AND s.type = '$type'";
    }
    
    if (!empty($payment_status)) {
        $sql .= " AND s.payment_status = '$payment_status'";
    }
    
    $sql .= " ORDER BY s.created_at DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene gli abbonamenti di un utente
 * 
 * @param int $user_id ID dell'utente
 * @param string $status Stato dell'abbonamento (opzionale)
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di abbonamenti dell'utente
 */
function get_user_subscriptions($user_id, $status = '', $limit = 0, $offset = 0) {
    $user_id = (int)$user_id;
    
    // Usa prepared statement per maggiore sicurezza
    $conn = db_connect();
    
    if (!empty($status)) {
        $sql = "SELECT * FROM subscriptions WHERE user_id = ? AND status = ? ORDER BY created_at DESC";
        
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
        $sql = "SELECT * FROM subscriptions WHERE user_id = ? ORDER BY created_at DESC";
        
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
    
    $subscriptions = [];
    while ($row = $result->fetch_assoc()) {
        $subscriptions[] = $row;
    }
    
    return $subscriptions;
}

/**
 * Verifica se un utente ha un abbonamento attivo
 * 
 * @param int $user_id ID dell'utente
 * @return bool True se l'utente ha un abbonamento attivo, false altrimenti
 */
function has_active_subscription($user_id) {
    $user_id = (int)$user_id;
    $today = date('Y-m-d');
    
    // Usa prepared statement per maggiore sicurezza
    $conn = db_connect();
    $sql = "SELECT COUNT(*) as count 
            FROM subscriptions 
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
 * Ottiene l'abbonamento attivo di un utente
 * 
 * @param int $user_id ID dell'utente
 * @return array|bool Dati dell'abbonamento attivo o false se non trovato
 */
function get_active_user_subscription($user_id) {
    $user_id = (int)$user_id;
    $today = date('Y-m-d');
    
    $sql = "SELECT * 
            FROM subscriptions 
            WHERE user_id = $user_id 
            AND status = 'active' 
            AND end_date >= '$today' 
            ORDER BY end_date DESC 
            LIMIT 1";
    
    return db_fetch_assoc($sql);
}

/**
 * Esporta gli abbonamenti in formato CSV
 * 
 * @param string $status Stato degli abbonamenti da esportare (opzionale)
 * @param string $type Tipo degli abbonamenti da esportare (opzionale)
 * @return string Contenuto CSV
 */
function export_subscriptions_csv($status = '', $type = '') {
    $sql = "SELECT s.id, s.subscription_number, s.type, s.status, s.start_date, s.end_date, 
                   s.renewal_date, s.price, s.payment_status, s.payment_method, 
                   s.shipping_address, s.shipping_city, s.shipping_postal_code, s.shipping_country, 
                   s.notes, s.created_at, u.email, u.first_name, u.last_name, u.phone 
            FROM subscriptions s 
            JOIN users u ON s.user_id = u.id 
            WHERE 1=1";
    
    if (!empty($status)) {
        $status = db_escape($status);
        $sql .= " AND s.status = '$status'";
    }
    
    if (!empty($type)) {
        $type = db_escape($type);
        $sql .= " AND s.type = '$type'";
    }
    
    $sql .= " ORDER BY s.created_at DESC";
    
    $subscriptions = db_fetch_all($sql);
    
    if (empty($subscriptions)) {
        return '';
    }
    
    $output = fopen('php://temp', 'r+');
    
    // Intestazioni CSV
    fputcsv($output, array_keys($subscriptions[0]));
    
    // Dati
    foreach ($subscriptions as $subscription) {
        fputcsv($output, $subscription);
    }
    
    rewind($output);
    $csv = stream_get_contents($output);
    fclose($output);
    
    return $csv;
}
