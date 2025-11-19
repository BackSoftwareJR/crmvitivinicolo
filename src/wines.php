<?php
/**
 * Wines Module
 * 
 * Gestisce le operazioni relative ai vini: creazione, modifica, eliminazione, ricerca
 * e gestione del catalogo
 * 
 * @version 1.0
 * 
 * Dipendenze: config.php, db.php
 * 
 * TODO: Implementare sistema di rating e recensioni
 * TODO: Aggiungere gestione delle promozioni e sconti
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
    require_once BASEPATH . '/src/config.php';
}

require_once BASEPATH . '/src/db.php';

/**
 * Ottiene un vino tramite ID
 * 
 * @param int $wine_id ID del vino
 * @return array|bool Dati del vino o false se non trovato
 */
function get_wine($wine_id) {
    $wine_id = (int)$wine_id;
    $sql = "SELECT * FROM wines WHERE id = $wine_id";
    
    return db_fetch_assoc($sql);
}

/**
 * Ottiene tutti i vini
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @param string $order_by Campo per l'ordinamento
 * @param string $order_dir Direzione dell'ordinamento (ASC o DESC)
 * @return array Array di vini
 */
function get_all_wines($limit = 0, $offset = 0, $order_by = 'id', $order_dir = 'ASC') {
    $sql = "SELECT * FROM wines ORDER BY $order_by $order_dir";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Conta il numero totale di vini
 * 
 * @return int Numero di vini
 */
function count_wines() {
    return db_count('wines');
}

/**
 * Crea un nuovo vino
 * 
 * @param array $wine_data Dati del vino
 * @return int|bool ID del vino creato o false in caso di errore
 */
function create_wine($wine_data) {
    // Aggiunge la data di creazione
    $wine_data['created_at'] = date('Y-m-d H:i:s');
    
    return db_insert('wines', $wine_data);
}

/**
 * Aggiorna un vino esistente
 * 
 * @param int $wine_id ID del vino
 * @param array $wine_data Dati del vino da aggiornare
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function update_wine($wine_id, $wine_data) {
    // Aggiunge la data di aggiornamento
    $wine_data['updated_at'] = date('Y-m-d H:i:s');
    
    return db_update('wines', $wine_data, 'id = ?', 'i', [$wine_id]);
}

/**
 * Elimina un vino
 * 
 * @param int $wine_id ID del vino
 * @return bool True se l'eliminazione è riuscita, false altrimenti
 */
function delete_wine($wine_id) {
    return db_delete('wines', 'id = ?', 'i', [$wine_id]);
}

/**
 * Cerca vini in base a criteri specifici
 * 
 * @param string $search Termine di ricerca
 * @param string $type Tipo di vino (opzionale)
 * @param int $min_price Prezzo minimo (opzionale)
 * @param int $max_price Prezzo massimo (opzionale)
 * @param int $year Anno di produzione (opzionale)
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di vini che corrispondono ai criteri di ricerca
 */
function search_wines($search = '', $type = '', $min_price = 0, $max_price = 0, $year = 0, $limit = 0, $offset = 0) {
    $search = db_escape($search);
    $type = db_escape($type);
    $min_price = (float)$min_price;
    $max_price = (float)$max_price;
    $year = (int)$year;
    
    $sql = "SELECT * FROM wines WHERE is_active = 1";
    
    if (!empty($search)) {
        $sql .= " AND (name LIKE '%$search%' OR description LIKE '%$search%')";
    }
    
    if (!empty($type)) {
        $sql .= " AND type = '$type'";
    }
    
    if ($min_price > 0) {
        $sql .= " AND price >= $min_price";
    }
    
    if ($max_price > 0) {
        $sql .= " AND price <= $max_price";
    }
    
    if ($year > 0) {
        $sql .= " AND year = $year";
    }
    
    $sql .= " ORDER BY is_featured DESC, name ASC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene i vini in evidenza
 * 
 * @param int $limit Limite di risultati
 * @return array Array di vini in evidenza
 */
function get_featured_wines($limit = 4) {
    $limit = (int)$limit;
    $sql = "SELECT * FROM wines WHERE is_active = 1 AND is_featured = 1 ORDER BY RAND() LIMIT $limit";
    
    return db_fetch_all($sql);
}

/**
 * Ottiene i vini più venduti
 * 
 * @param int $limit Limite di risultati
 * @return array Array di vini più venduti
 */
function get_best_selling_wines($limit = 4) {
    $limit = (int)$limit;
    $sql = "SELECT w.*, SUM(oi.quantity) as total_sold 
            FROM wines w 
            JOIN order_items oi ON w.id = oi.wine_id 
            JOIN orders o ON oi.order_id = o.id 
            WHERE w.is_active = 1 AND o.status != 'cancelled' 
            GROUP BY w.id 
            ORDER BY total_sold DESC 
            LIMIT $limit";
    
    return db_fetch_all($sql);
}

/**
 * Ottiene i vini correlati a un vino specifico
 * 
 * @param int $wine_id ID del vino
 * @param int $limit Limite di risultati
 * @return array Array di vini correlati
 */
function get_related_wines($wine_id, $limit = 4) {
    $wine_id = (int)$wine_id;
    $limit = (int)$limit;
    
    // Ottiene il tipo del vino corrente
    $current_wine = get_wine($wine_id);
    
    if (!$current_wine) {
        return [];
    }
    
    $type = db_escape($current_wine['type']);
    
    // Ottiene vini dello stesso tipo
    $sql = "SELECT * FROM wines 
            WHERE id != $wine_id AND type = '$type' AND is_active = 1 
            ORDER BY RAND() 
            LIMIT $limit";
    
    return db_fetch_all($sql);
}

/**
 * Ottiene i tipi di vino disponibili
 * 
 * @return array Array di tipi di vino
 */
function get_wine_types() {
    $sql = "SELECT DISTINCT type FROM wines WHERE is_active = 1 ORDER BY type ASC";
    $results = db_fetch_all($sql);
    
    $types = [];
    foreach ($results as $result) {
        $types[] = $result['type'];
    }
    
    return $types;
}

/**
 * Ottiene gli anni di produzione disponibili
 * 
 * @return array Array di anni
 */
function get_wine_years() {
    $sql = "SELECT DISTINCT year FROM wines WHERE is_active = 1 AND year > 0 ORDER BY year DESC";
    $results = db_fetch_all($sql);
    
    $years = [];
    foreach ($results as $result) {
        $years[] = $result['year'];
    }
    
    return $years;
}

/**
 * Ottiene il range di prezzi dei vini
 * 
 * @return array Array con prezzo minimo e massimo
 */
function get_wine_price_range() {
    $sql = "SELECT MIN(price) as min_price, MAX(price) as max_price FROM wines WHERE is_active = 1";
    $result = db_fetch_assoc($sql);
    
    return [
        'min' => $result ? (float)$result['min_price'] : 0,
        'max' => $result ? (float)$result['max_price'] : 0
    ];
}

/**
 * Aggiorna la quantità di magazzino di un vino
 * 
 * @param int $wine_id ID del vino
 * @param int $quantity Quantità da aggiungere (positiva) o sottrarre (negativa)
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function update_wine_stock($wine_id, $quantity) {
    $wine_id = (int)$wine_id;
    $quantity = (int)$quantity;
    
    // Ottiene la quantità attuale
    $wine = get_wine($wine_id);
    
    if (!$wine) {
        return false;
    }
    
    $new_quantity = $wine['stock_quantity'] + $quantity;
    
    // Assicura che la quantità non sia negativa
    if ($new_quantity < 0) {
        $new_quantity = 0;
    }
    
    // Aggiorna la quantità
    $update_data = [
        'stock_quantity' => $new_quantity,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    return db_update('wines', $update_data, 'id = ?', 'i', [$wine_id]);
}

/**
 * Verifica se un vino è disponibile in una certa quantità
 * 
 * @param int $wine_id ID del vino
 * @param int $quantity Quantità richiesta
 * @return bool True se il vino è disponibile nella quantità richiesta, false altrimenti
 */
function is_wine_available($wine_id, $quantity = 1) {
    $wine = get_wine($wine_id);
    
    return $wine && $wine['is_active'] && $wine['stock_quantity'] >= $quantity;
}

/**
 * Ottiene le categorie di un vino
 * 
 * @param int $wine_id ID del vino
 * @return array Array di categorie
 */
function get_wine_categories($wine_id) {
    $wine_id = (int)$wine_id;
    
    $sql = "SELECT c.* 
            FROM wine_categories c 
            JOIN wine_category_relationships r ON c.id = r.category_id 
            WHERE r.wine_id = $wine_id 
            ORDER BY c.name ASC";
    
    return db_fetch_all($sql);
}

/**
 * Assegna categorie a un vino
 * 
 * @param int $wine_id ID del vino
 * @param array $category_ids Array di ID delle categorie
 * @return bool True se l'operazione è riuscita, false altrimenti
 */
function set_wine_categories($wine_id, $category_ids) {
    $wine_id = (int)$wine_id;
    
    // Elimina le relazioni esistenti
    db_delete('wine_category_relationships', 'wine_id = ?', 'i', [$wine_id]);
    
    // Se non ci sono categorie, termina
    if (empty($category_ids)) {
        return true;
    }
    
    // Inserisce le nuove relazioni
    $success = true;
    
    foreach ($category_ids as $category_id) {
        $data = [
            'wine_id' => $wine_id,
            'category_id' => (int)$category_id
        ];
        
        $result = db_insert('wine_category_relationships', $data);
        
        if (!$result) {
            $success = false;
        }
    }
    
    return $success;
}

/**
 * Esporta i vini in formato CSV
 * 
 * @return string Contenuto CSV
 */
function export_wines_csv() {
    $sql = "SELECT * FROM wines ORDER BY id ASC";
    $wines = db_fetch_all($sql);
    
    if (empty($wines)) {
        return '';
    }
    
    $output = fopen('php://temp', 'r+');
    
    // Intestazioni CSV
    fputcsv($output, array_keys($wines[0]));
    
    // Dati
    foreach ($wines as $wine) {
        fputcsv($output, $wine);
    }
    
    rewind($output);
    $csv = stream_get_contents($output);
    fclose($output);
    
    return $csv;
}
