<?php
/**
 * Orders Module
 * 
 * Gestisce le operazioni relative agli ordini: creazione, modifica, eliminazione
 * e gestione del carrello
 * 
 * @version 1.0
 * 
 * Dipendenze: config.php, db.php, wines.php
 * 
 * TODO: Implementare sistema di pagamento online
 * TODO: Aggiungere gestione spedizioni e tracking
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
    require_once BASEPATH . '/src/config.php';
}

require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/wines.php';

/**
 * Ottiene un ordine tramite ID
 * 
 * @param int $order_id ID dell'ordine
 * @return array|bool Dati dell'ordine o false se non trovato
 */
function get_order($order_id) {
    $order_id = (int)$order_id;
    $sql = "SELECT * FROM orders WHERE id = $order_id";
    
    return db_fetch_assoc($sql);
}

/**
 * Ottiene un ordine tramite numero d'ordine
 * 
 * @param string $order_number Numero d'ordine
 * @return array|bool Dati dell'ordine o false se non trovato
 */
function get_order_by_number($order_number) {
    $order_number = db_escape($order_number);
    $sql = "SELECT * FROM orders WHERE order_number = '$order_number'";
    
    return db_fetch_assoc($sql);
}

/**
 * Ottiene tutti gli ordini
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @param string $order_by Campo per l'ordinamento
 * @param string $order_dir Direzione dell'ordinamento (ASC o DESC)
 * @return array Array di ordini
 */
function get_all_orders($limit = 0, $offset = 0, $order_by = 'id', $order_dir = 'DESC') {
    $sql = "SELECT o.*, u.email, u.first_name, u.last_name 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            ORDER BY o.$order_by $order_dir";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Conta il numero totale di ordini
 * 
 * @return int Numero di ordini
 */
function count_orders() {
    return db_count('orders');
}

/**
 * Genera un numero d'ordine univoco
 * 
 * @return string Numero d'ordine
 */
function generate_order_number() {
    $prefix = 'ORD';
    $date = date('Ymd');
    $random = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 4));
    
    $order_number = $prefix . '-' . $date . '-' . $random;
    
    // Verifica che il numero d'ordine non esista già
    $existing_order = get_order_by_number($order_number);
    
    if ($existing_order) {
        // Se esiste già, genera un nuovo numero d'ordine
        return generate_order_number();
    }
    
    return $order_number;
}

/**
 * Crea un nuovo ordine
 * 
 * @param int $user_id ID dell'utente
 * @param array $order_data Dati dell'ordine
 * @param array $items Array di elementi dell'ordine (wine_id => quantity)
 * @return int|bool ID dell'ordine creato o false in caso di errore
 */
function create_order($user_id, $order_data, $items) {
    if (empty($items)) {
        return false; // Nessun elemento nell'ordine
    }
    
    // Inizia una transazione
    db_begin_transaction();
    
    try {
        // Prepara i dati dell'ordine
        $order_data['user_id'] = (int)$user_id;
        $order_data['order_number'] = generate_order_number();
        $order_data['created_at'] = date('Y-m-d H:i:s');
        
        // Calcola il totale dell'ordine
        $total_amount = 0;
        
        foreach ($items as $wine_id => $quantity) {
            $wine = get_wine($wine_id);
            
            if (!$wine || !is_wine_available($wine_id, $quantity)) {
                // Rollback se un vino non è disponibile
                db_rollback();
                return false;
            }
            
            $total_amount += $wine['price'] * $quantity;
        }
        
        $order_data['total_amount'] = $total_amount;
        
        // Inserisce l'ordine
        $order_id = db_insert('orders', $order_data);
        
        if (!$order_id) {
            // Rollback se l'inserimento dell'ordine fallisce
            db_rollback();
            return false;
        }
        
        // Inserisce gli elementi dell'ordine
        foreach ($items as $wine_id => $quantity) {
            $wine = get_wine($wine_id);
            
            $item_data = [
                'order_id' => $order_id,
                'wine_id' => $wine_id,
                'quantity' => $quantity,
                'price' => $wine['price'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $item_id = db_insert('order_items', $item_data);
            
            if (!$item_id) {
                // Rollback se l'inserimento di un elemento fallisce
                db_rollback();
                return false;
            }
            
            // Aggiorna la quantità di magazzino
            update_wine_stock($wine_id, -$quantity);
        }
        
        // Commit della transazione
        db_commit();
        
        // Svuota il carrello dell'utente
        empty_cart($user_id);
        
        return $order_id;
    } catch (Exception $e) {
        // Rollback in caso di eccezione
        db_rollback();
        return false;
    }
}

/**
 * Aggiorna lo stato di un ordine
 * 
 * @param int $order_id ID dell'ordine
 * @param string $status Nuovo stato dell'ordine
 * @param string $payment_status Nuovo stato del pagamento (opzionale)
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function update_order_status($order_id, $status, $payment_status = '') {
    $order_id = (int)$order_id;
    $status = db_escape($status);
    
    $update_data = [
        'status' => $status,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    if (!empty($payment_status)) {
        $update_data['payment_status'] = db_escape($payment_status);
    }
    
    return db_update('orders', $update_data, 'id = ?', 'i', [$order_id]);
}

/**
 * Elimina un ordine
 * 
 * @param int $order_id ID dell'ordine
 * @return bool True se l'eliminazione è riuscita, false altrimenti
 */
function delete_order($order_id) {
    $order_id = (int)$order_id;
    
    // Ottiene gli elementi dell'ordine
    $items = get_order_items($order_id);
    
    // Inizia una transazione
    db_begin_transaction();
    
    try {
        // Elimina gli elementi dell'ordine
        $deleted_items = db_delete('order_items', 'order_id = ?', 'i', [$order_id]);
        
        if (!$deleted_items) {
            // Rollback se l'eliminazione degli elementi fallisce
            db_rollback();
            return false;
        }
        
        // Elimina l'ordine
        $deleted_order = db_delete('orders', 'id = ?', 'i', [$order_id]);
        
        if (!$deleted_order) {
            // Rollback se l'eliminazione dell'ordine fallisce
            db_rollback();
            return false;
        }
        
        // Ripristina la quantità di magazzino
        foreach ($items as $item) {
            update_wine_stock($item['wine_id'], $item['quantity']);
        }
        
        // Commit della transazione
        db_commit();
        
        return true;
    } catch (Exception $e) {
        // Rollback in caso di eccezione
        db_rollback();
        return false;
    }
}

/**
 * Ottiene gli elementi di un ordine
 * 
 * @param int $order_id ID dell'ordine
 * @return array Array di elementi dell'ordine
 */
function get_order_items($order_id) {
    $order_id = (int)$order_id;
    
    $sql = "SELECT oi.*, w.name, w.year, w.type, w.image_path 
            FROM order_items oi 
            JOIN wines w ON oi.wine_id = w.id 
            WHERE oi.order_id = $order_id";
    
    return db_fetch_all($sql);
}

/**
 * Aggiunge un elemento al carrello
 * 
 * @param int $user_id ID dell'utente
 * @param int $wine_id ID del vino
 * @param int $quantity Quantità
 * @return bool True se l'aggiunta è riuscita, false altrimenti
 */
function add_to_cart($user_id, $wine_id, $quantity = 1) {
    $user_id = (int)$user_id;
    $wine_id = (int)$wine_id;
    $quantity = (int)$quantity;
    
    if ($quantity <= 0) {
        return false;
    }
    
    // Verifica se il vino è disponibile
    if (!is_wine_available($wine_id, $quantity)) {
        return false;
    }
    
    // Verifica se l'elemento è già nel carrello
    $sql = "SELECT * FROM cart_items WHERE user_id = $user_id AND wine_id = $wine_id";
    $existing_item = db_fetch_assoc($sql);
    
    if ($existing_item) {
        // Aggiorna la quantità
        $new_quantity = $existing_item['quantity'] + $quantity;
        
        // Verifica se la nuova quantità è disponibile
        if (!is_wine_available($wine_id, $new_quantity)) {
            return false;
        }
        
        $update_data = [
            'quantity' => $new_quantity,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return db_update('cart_items', $update_data, 'id = ?', 'i', [$existing_item['id']]);
    } else {
        // Inserisce un nuovo elemento
        $data = [
            'user_id' => $user_id,
            'wine_id' => $wine_id,
            'quantity' => $quantity,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        return db_insert('cart_items', $data) ? true : false;
    }
}

/**
 * Aggiorna la quantità di un elemento nel carrello
 * 
 * @param int $user_id ID dell'utente
 * @param int $wine_id ID del vino
 * @param int $quantity Nuova quantità
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function update_cart_item($user_id, $wine_id, $quantity) {
    $user_id = (int)$user_id;
    $wine_id = (int)$wine_id;
    $quantity = (int)$quantity;
    
    if ($quantity <= 0) {
        // Rimuove l'elemento dal carrello
        return remove_from_cart($user_id, $wine_id);
    }
    
    // Verifica se il vino è disponibile
    if (!is_wine_available($wine_id, $quantity)) {
        return false;
    }
    
    // Aggiorna la quantità
    $update_data = [
        'quantity' => $quantity,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    return db_update('cart_items', $update_data, 'user_id = ? AND wine_id = ?', 'ii', [$user_id, $wine_id]);
}

/**
 * Rimuove un elemento dal carrello
 * 
 * @param int $user_id ID dell'utente
 * @param int $wine_id ID del vino
 * @return bool True se la rimozione è riuscita, false altrimenti
 */
function remove_from_cart($user_id, $wine_id) {
    $user_id = (int)$user_id;
    $wine_id = (int)$wine_id;
    
    return db_delete('cart_items', 'user_id = ? AND wine_id = ?', 'ii', [$user_id, $wine_id]);
}

/**
 * Svuota il carrello di un utente
 * 
 * @param int $user_id ID dell'utente
 * @return bool True se lo svuotamento è riuscito, false altrimenti
 */
function empty_cart($user_id) {
    $user_id = (int)$user_id;
    
    return db_delete('cart_items', 'user_id = ?', 'i', [$user_id]);
}

/**
 * Ottiene il contenuto del carrello di un utente
 * 
 * @param int $user_id ID dell'utente
 * @return array Array di elementi del carrello
 */
function get_cart_items($user_id) {
    $user_id = (int)$user_id;
    
    $sql = "SELECT ci.*, w.name, w.price, w.year, w.type, w.image_path, w.stock_quantity 
            FROM cart_items ci 
            JOIN wines w ON ci.wine_id = w.id 
            WHERE ci.user_id = $user_id";
    
    return db_fetch_all($sql);
}

/**
 * Conta il numero di elementi nel carrello di un utente
 * 
 * @param int $user_id ID dell'utente
 * @return int Numero di elementi
 */
function count_cart_items($user_id) {
    $user_id = (int)$user_id;
    
    $sql = "SELECT SUM(quantity) as total FROM cart_items WHERE user_id = $user_id";
    $result = db_fetch_assoc($sql);
    
    return $result ? (int)$result['total'] : 0;
}

/**
 * Calcola il totale del carrello di un utente
 * 
 * @param int $user_id ID dell'utente
 * @return float Totale del carrello
 */
function calculate_cart_total($user_id) {
    $user_id = (int)$user_id;
    
    $sql = "SELECT SUM(ci.quantity * w.price) as total 
            FROM cart_items ci 
            JOIN wines w ON ci.wine_id = w.id 
            WHERE ci.user_id = $user_id";
    
    $result = db_fetch_assoc($sql);
    
    return $result ? (float)$result['total'] : 0;
}

/**
 * Cerca ordini in base a criteri specifici
 * 
 * @param string $search Termine di ricerca
 * @param string $status Stato dell'ordine (opzionale)
 * @param string $payment_status Stato del pagamento (opzionale)
 * @param string $date_from Data di inizio (opzionale, formato Y-m-d)
 * @param string $date_to Data di fine (opzionale, formato Y-m-d)
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di ordini che corrispondono ai criteri di ricerca
 */
function search_orders($search = '', $status = '', $payment_status = '', $date_from = '', $date_to = '', $limit = 0, $offset = 0) {
    $search = db_escape($search);
    $status = db_escape($status);
    $payment_status = db_escape($payment_status);
    $date_from = db_escape($date_from);
    $date_to = db_escape($date_to);
    
    $sql = "SELECT o.*, u.email, u.first_name, u.last_name 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            WHERE 1=1";
    
    if (!empty($search)) {
        $sql .= " AND (o.order_number LIKE '%$search%' OR u.email LIKE '%$search%' OR u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%')";
    }
    
    if (!empty($status)) {
        $sql .= " AND o.status = '$status'";
    }
    
    if (!empty($payment_status)) {
        $sql .= " AND o.payment_status = '$payment_status'";
    }
    
    if (!empty($date_from)) {
        $sql .= " AND DATE(o.created_at) >= '$date_from'";
    }
    
    if (!empty($date_to)) {
        $sql .= " AND DATE(o.created_at) <= '$date_to'";
    }
    
    $sql .= " ORDER BY o.created_at DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Esporta gli ordini in formato CSV
 * 
 * @param string $status Stato degli ordini da esportare (opzionale)
 * @param string $date_from Data di inizio (opzionale, formato Y-m-d)
 * @param string $date_to Data di fine (opzionale, formato Y-m-d)
 * @return string Contenuto CSV
 */
function export_orders_csv($status = '', $date_from = '', $date_to = '') {
    $sql = "SELECT o.id, o.order_number, o.status, o.total_amount, o.payment_status, o.payment_method, 
                   o.shipping_address, o.shipping_city, o.shipping_postal_code, o.shipping_country, 
                   o.notes, o.created_at, u.email, u.first_name, u.last_name, u.phone 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            WHERE 1=1";
    
    if (!empty($status)) {
        $status = db_escape($status);
        $sql .= " AND o.status = '$status'";
    }
    
    if (!empty($date_from)) {
        $date_from = db_escape($date_from);
        $sql .= " AND DATE(o.created_at) >= '$date_from'";
    }
    
    if (!empty($date_to)) {
        $date_to = db_escape($date_to);
        $sql .= " AND DATE(o.created_at) <= '$date_to'";
    }
    
    $sql .= " ORDER BY o.created_at DESC";
    
    $orders = db_fetch_all($sql);
    
    if (empty($orders)) {
        return '';
    }
    
    $output = fopen('php://temp', 'r+');
    
    // Intestazioni CSV
    fputcsv($output, array_keys($orders[0]));
    
    // Dati
    foreach ($orders as $order) {
        fputcsv($output, $order);
    }
    
    rewind($output);
    $csv = stream_get_contents($output);
    fclose($output);
    
    return $csv;
}
