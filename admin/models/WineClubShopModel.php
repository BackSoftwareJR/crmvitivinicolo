<?php
/**
 * Wine Club Shop Model
 * 
 * Gestisce le operazioni per il shop riservato del Wine Club
 * Vendita di bottiglie con prezzi riservati e gestione carrello
 */

// Include il logger se non è già incluso
if (!function_exists('log_error')) {
    if (defined('BASEPATH')) {
        require_once BASEPATH . '/src/logger.php';
    } else {
        require_once dirname(__DIR__, 2) . '/src/logger.php';
    }
}

class WineClubShopModel {
    
    /**
     * Ottiene i vini per lo shop con filtri
     * 
     * @param array $filters Filtri di ricerca
     * @return array Array di vini
     */
    public static function getWinesForShop($filters = []) {
        $sql = "SELECT wc.*, 
                       CASE 
                           WHEN wc.format = '1.5L' THEN 'Magnum'
                           ELSE wc.format
                       END as display_format
                FROM wine_collection wc 
                WHERE wc.is_active = 1";
        
        $params = [];
        $param_types = '';
        
        // Filtro per tipologia
        if (!empty($filters['wine_type'])) {
            $sql .= " AND wc.wine_type = ?";
            $params[] = $filters['wine_type'];
            $param_types .= 's';
        }
        
        // Filtro per annata
        if (!empty($filters['vintage'])) {
            $sql .= " AND wc.vintage_year = ?";
            $params[] = $filters['vintage'];
            $param_types .= 'i';
        }
        
        // Filtro per formato
        if (!empty($filters['format'])) {
            $sql .= " AND wc.format = ?";
            $params[] = $filters['format'];
            $param_types .= 's';
        }
        
        // Filtro per prezzo minimo
        if (!empty($filters['price_min'])) {
            $sql .= " AND wc.member_price >= ?";
            $params[] = $filters['price_min'];
            $param_types .= 'd';
        }
        
        // Filtro per prezzo massimo
        if (!empty($filters['price_max'])) {
            $sql .= " AND wc.member_price <= ?";
            $params[] = $filters['price_max'];
            $param_types .= 'd';
        }
        
        // Filtro per ricerca testuale
        if (!empty($filters['search'])) {
            $sql .= " AND (wc.name LIKE ? OR wc.description LIKE ?)";
            $search_term = '%' . $filters['search'] . '%';
            $params[] = $search_term;
            $params[] = $search_term;
            $param_types .= 'ss';
        }
        
        // Ordinamento
        $sort_options = [
            'name_asc' => 'wc.name ASC',
            'name_desc' => 'wc.name DESC',
            'price_asc' => 'wc.member_price ASC',
            'price_desc' => 'wc.member_price DESC',
            'vintage_asc' => 'wc.vintage_year ASC',
            'vintage_desc' => 'wc.vintage_year DESC'
        ];
        
        $sort = $filters['sort'] ?? 'name_asc';
        if (isset($sort_options[$sort])) {
            $sql .= " ORDER BY " . $sort_options[$sort];
        }
        
        $result = db_prepared_query($sql, $param_types, $params);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        
        return [];
    }
    
    /**
     * Ottiene le categorie per i filtri
     * 
     * @return array Array con le categorie
     */
    public static function getWineCategories() {
        $categories = [
            'types' => [],
            'vintages' => [],
            'formats' => []
        ];
        
        // Tipologie
        $sql = "SELECT DISTINCT wine_type FROM wine_collection WHERE is_active = 1 ORDER BY wine_type";
        $result = db_query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories['types'][] = $row['wine_type'];
            }
        }
        
        // Annate
        $sql = "SELECT DISTINCT vintage_year FROM wine_collection WHERE is_active = 1 ORDER BY vintage_year DESC";
        $result = db_query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories['vintages'][] = $row['vintage_year'];
            }
        }
        
        // Formati
        $sql = "SELECT DISTINCT format FROM wine_collection WHERE is_active = 1 ORDER BY format";
        $result = db_query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories['formats'][] = $row['format'];
            }
        }
        
        return $categories;
    }
    
    /**
     * Ottiene il range di prezzi
     * 
     * @return array Array con min e max
     */
    public static function getPriceRange() {
        $sql = "SELECT MIN(member_price) as min_price, MAX(member_price) as max_price 
                FROM wine_collection 
                WHERE is_active = 1";
        
        $result = db_query($sql);
        
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return [
                'min' => (float)$row['min_price'],
                'max' => (float)$row['max_price']
            ];
        }
        
        return ['min' => 0, 'max' => 0];
    }
    
    /**
     * Aggiunge un vino al carrello
     * 
     * @param int $user_id ID utente
     * @param int $wine_id ID vino
     * @param int $quantity Quantità
     * @return bool Successo dell'operazione
     */
    public static function addToCart($user_id, $wine_id, $quantity) {
        // Verifica che il vino sia disponibile (usa wine_club_shop_products)
        $wine = self::getShopProduct($wine_id);
        
        // Se il vino non esiste o non è attivo/visibile, restituisci false
        if (!$wine) {
            log_error('WineClubShopModel::addToCart - Vino non trovato o non disponibile', [
                'user_id' => $user_id,
                'wine_id' => $wine_id
            ]);
            return false;
        }
        
        // Gestisci stock_quantity: se è NULL o non impostato, considera disponibilità illimitata
        // Se è impostato, verifica che sia sufficiente
        $stock_quantity = isset($wine['stock_quantity']) && $wine['stock_quantity'] !== null 
            ? (int)$wine['stock_quantity'] 
            : null;
        
        // Se stock_quantity è NULL, considera disponibilità illimitata
        // Altrimenti verifica che ci sia abbastanza stock
        if ($stock_quantity !== null && $stock_quantity < $quantity) {
            log_error('WineClubShopModel::addToCart - Stock insufficiente', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'stock_quantity' => $stock_quantity,
                'requested_quantity' => $quantity
            ]);
            return false;
        }
        
        // Verifica se il vino è già nel carrello
        $existing = self::getCartItem($user_id, $wine_id);
        
        if ($existing) {
            // Aggiorna la quantità
            $new_quantity = $existing['quantity'] + $quantity;
            
            // Se stock_quantity è impostato, verifica che la nuova quantità totale non superi lo stock
            if ($stock_quantity !== null && $new_quantity > $stock_quantity) {
                log_error('WineClubShopModel::addToCart - Stock insufficiente per quantità totale', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'stock_quantity' => $stock_quantity,
                    'total_quantity' => $new_quantity
                ]);
                return false;
            }
            
            return self::updateCartItem($user_id, $wine_id, $new_quantity);
        } else {
            // Aggiunge nuovo elemento
            log_info('WineClubShopModel::addToCart - Inserimento nuovo item', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'quantity' => $quantity
            ]);
            $sql = "INSERT INTO wine_club_cart (user_id, wine_id, quantity) VALUES (?, ?, ?)";
            $stmt = db_prepared_query($sql, 'iii', [$user_id, $wine_id, $quantity]);
            
            if (!$stmt) {
                log_error('WineClubShopModel::addToCart - Errore nell\'inserimento nel carrello', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'quantity' => $quantity,
                    'db_error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error'
                ]);
                return false;
            }
            
            $success = ($stmt->affected_rows > 0);
            $stmt->close();
            
            if ($success) {
                log_info('WineClubShopModel::addToCart - Successo inserimento', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'quantity' => $quantity
                ]);
            } else {
                log_error('WineClubShopModel::addToCart - Nessuna riga inserita', [
                    'user_id' => $user_id,
                    'wine_id' => $wine_id,
                    'quantity' => $quantity
                ]);
            }
            
            return $success;
        }
    }
    
    /**
     * Ottiene il carrello di un utente
     * 
     * @param int $user_id ID utente
     * @return array Array con gli elementi del carrello
     */
    public static function getCart($user_id) {
        log_debug('WineClubShopModel::getCart - Caricamento carrello', [
            'user_id' => $user_id
        ]);
        
        // Prima verifica quanti items ci sono nel carrello senza filtri
        $sql_count = "SELECT COUNT(*) as total FROM wine_club_cart WHERE user_id = ?";
        $stmt_count = db_prepared_query($sql_count, 'i', [$user_id]);
        $total_in_cart = 0;
        if ($stmt_count) {
            $result_count = $stmt_count->get_result();
            if ($result_count && $result_count->num_rows > 0) {
                $row = $result_count->fetch_assoc();
                $total_in_cart = (int)$row['total'];
            }
            $stmt_count->close();
        }
        
        log_debug('WineClubShopModel::getCart - Items totali nel carrello (senza filtri)', [
            'user_id' => $user_id,
            'total_items' => $total_in_cart
        ]);
        
        // Query con JOIN - usa LEFT JOIN per includere tutti gli items anche se il prodotto non esiste
        // Seleziona esplicitamente i campi per evitare conflitti
        $sql = "SELECT c.id, c.user_id, c.wine_id, c.quantity, c.created_at, c.updated_at,
                       wc.name, wc.member_price, wc.format, wc.main_image, wc.main_image as image_path, 
                       wc.stock_quantity, wc.vintage_year, wc.vigna, wc.is_active, wc.is_visible
                FROM wine_club_cart c
                LEFT JOIN wine_club_shop_products wc ON c.wine_id = wc.id
                WHERE c.user_id = ?
                ORDER BY c.created_at DESC";
        
        $stmt = db_prepared_query($sql, 'i', [$user_id]);
        
        if (!$stmt) {
            log_error('WineClubShopModel::getCart - Errore nella query', [
                'user_id' => $user_id,
                'db_error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error'
            ]);
            return [];
        }
        
        $result = $stmt->get_result();
        if (!$result) {
            log_error('WineClubShopModel::getCart - Errore nel get_result', [
                'user_id' => $user_id,
                'stmt_error' => $stmt->error ?? 'Unknown error'
            ]);
            $stmt->close();
        return [];
        }
        
        $items = [];
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                // Se il prodotto non esiste o non è attivo/visibile, logga ma includilo comunque
                if (!$row['name'] || $row['is_active'] != 1 || $row['is_visible'] != 1) {
                    log_warning('WineClubShopModel::getCart - Prodotto filtrato', [
                        'user_id' => $user_id,
                        'wine_id' => $row['wine_id'],
                        'is_active' => $row['is_active'] ?? 'NULL',
                        'is_visible' => $row['is_visible'] ?? 'NULL',
                        'product_exists' => !empty($row['name'])
                    ]);
                    // Includi comunque l'item per mostrarlo nel carrello
                    // Se mancano dati, usa valori di default
                    if (!$row['name']) {
                        $row['name'] = 'Prodotto #' . $row['wine_id'];
                        $row['member_price'] = 0;
                        $row['format'] = '';
                        $row['main_image'] = null;
                        $row['image_path'] = null;
                        $row['stock_quantity'] = null;
                        $row['vintage_year'] = null;
                        $row['vigna'] = null;
                    }
                }
                $items[] = $row;
            }
        }
        
        $stmt->close();
        
        log_debug('WineClubShopModel::getCart - Items trovati', [
            'user_id' => $user_id,
            'items_count' => count($items),
            'total_in_cart' => $total_in_cart
        ]);
        
        return $items;
    }
    
    /**
     * Aggiorna la quantità di un elemento nel carrello
     * 
     * @param int $user_id ID utente
     * @param int $wine_id ID vino
     * @param int $quantity Nuova quantità
     * @return bool Successo dell'operazione
     */
    public static function updateCartItem($user_id, $wine_id, $quantity) {
        log_debug('WineClubShopModel::updateCartItem - Aggiornamento quantità', [
            'user_id' => $user_id,
            'wine_id' => $wine_id,
            'quantity' => $quantity
        ]);
        
        if ($quantity <= 0) {
            log_info('WineClubShopModel::updateCartItem - Quantità <= 0, rimozione', [
                'user_id' => $user_id,
                'wine_id' => $wine_id
            ]);
            return self::removeFromCart($user_id, $wine_id);
        }
        
        $sql = "UPDATE wine_club_cart SET quantity = ?, updated_at = NOW() 
                WHERE user_id = ? AND wine_id = ?";
        
        $stmt = db_prepared_query($sql, 'iii', [$quantity, $user_id, $wine_id]);
        
        if (!$stmt) {
            log_error('WineClubShopModel::updateCartItem - Errore nella query', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'quantity' => $quantity,
                'db_error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error'
            ]);
            return false;
        }
        
        $success = ($stmt->affected_rows > 0);
        $stmt->close();
        
        if ($success) {
            log_info('WineClubShopModel::updateCartItem - Successo', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'quantity' => $quantity
            ]);
        } else {
            log_warning('WineClubShopModel::updateCartItem - Nessuna riga aggiornata', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'quantity' => $quantity
            ]);
        }
        
        return $success;
    }
    
    /**
     * Rimuove un vino dal carrello
     * 
     * @param int $user_id ID utente
     * @param int $wine_id ID vino
     * @return bool Successo dell'operazione
     */
    public static function removeFromCart($user_id, $wine_id) {
        log_info('WineClubShopModel::removeFromCart - Rimozione prodotto', [
            'user_id' => $user_id,
            'wine_id' => $wine_id
        ]);
        
        $sql = "DELETE FROM wine_club_cart WHERE user_id = ? AND wine_id = ?";
        $stmt = db_prepared_query($sql, 'ii', [$user_id, $wine_id]);
        
        if (!$stmt) {
            log_error('WineClubShopModel::removeFromCart - Errore nella query', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'db_error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error'
            ]);
            return false;
        }
        
        $success = ($stmt->affected_rows > 0);
        $stmt->close();
        
        if ($success) {
            log_info('WineClubShopModel::removeFromCart - Successo', [
                'user_id' => $user_id,
                'wine_id' => $wine_id
            ]);
        } else {
            log_warning('WineClubShopModel::removeFromCart - Nessuna riga eliminata', [
                'user_id' => $user_id,
                'wine_id' => $wine_id
            ]);
        }
        
        return $success;
    }
    
    /**
     * Svuota il carrello di un utente
     * 
     * @param int $user_id ID utente
     * @return bool Successo dell'operazione
     */
    public static function clearCart($user_id) {
        $sql = "DELETE FROM wine_club_cart WHERE user_id = ?";
        return db_prepared_query($sql, 'i', [$user_id]);
    }
    
    /**
     * Ottiene un vino per ID
     * 
     * @param int $wine_id ID vino
     * @return array|null Dati del vino
     */
    public static function getWineById($wine_id) {
        $sql = "SELECT * FROM wine_collection WHERE id = ? AND is_active = 1";
        $result = db_prepared_query($sql, 'i', [$wine_id]);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
    
    /**
     * Ottiene un elemento del carrello
     * 
     * @param int $user_id ID utente
     * @param int $wine_id ID vino
     * @return array|null Dati dell'elemento
     */
    public static function getCartItem($user_id, $wine_id) {
        log_debug('WineClubShopModel::getCartItem - Ricerca item', [
            'user_id' => $user_id,
            'wine_id' => $wine_id
        ]);
        
        $sql = "SELECT * FROM wine_club_cart WHERE user_id = ? AND wine_id = ?";
        $stmt = db_prepared_query($sql, 'ii', [$user_id, $wine_id]);
        
        if (!$stmt) {
            log_error('WineClubShopModel::getCartItem - Errore nella query', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'db_error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error'
            ]);
            return null;
        }
        
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $item = $result->fetch_assoc();
            $stmt->close();
            log_debug('WineClubShopModel::getCartItem - Item trovato', [
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'quantity' => $item['quantity'] ?? null
            ]);
            return $item;
        }
        
        $stmt->close();
        log_debug('WineClubShopModel::getCartItem - Item non trovato', [
            'user_id' => $user_id,
            'wine_id' => $wine_id
        ]);
        return null;
    }
    
    /**
     * Crea un ordine
     * 
     * @param int $user_id ID utente
     * @param array $order_data Dati dell'ordine
     * @param array $cart_items Elementi del carrello
     * @return int|false ID ordine o false
     */
    public static function createOrder($user_id, $order_data, $cart_items) {
        if (empty($cart_items)) {
            return false;
        }
        
        // Inizia transazione
        db_begin_transaction();
        
        try {
            // Genera numero ordine
            $order_number = self::generateOrderNumber();
            
            // Calcola totali
            $total_amount = 0;
            foreach ($cart_items as $item) {
                $total_amount += $item['member_price'] * $item['quantity'];
            }
            
            $shipping_cost = $order_data['shipping_cost'] ?? 0;
            $discount_amount = $order_data['discount_amount'] ?? 0;
            $final_amount = $total_amount + $shipping_cost - $discount_amount;
            
            // Crea ordine
            $sql = "INSERT INTO wine_club_orders 
                    (order_number, user_id, total_amount, shipping_cost, discount_amount, 
                     final_amount, status, payment_status, payment_method, shipping_address, 
                     billing_address, notes) 
                    VALUES (?, ?, ?, ?, ?, ?, 'pending', 'pending', ?, ?, ?, ?)";
            
            $params = [
                $order_number,
                $user_id,
                $total_amount,
                $shipping_cost,
                $discount_amount,
                $final_amount,
                $order_data['payment_method'] ?? '',
                $order_data['shipping_address'] ?? '',
                $order_data['billing_address'] ?? '',
                $order_data['notes'] ?? ''
            ];
            
            $stmt = db_prepared_query($sql, 'sidddsssss', $params);
            
            if (!$stmt) {
                $error_msg = $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Errore sconosciuto';
                log_error('WineClubShopModel::createOrder - Errore nella creazione dell\'ordine', [
                    'error' => $error_msg,
                    'sql' => $sql,
                    'params' => $params
                ]);
                throw new Exception('Errore nella creazione dell\'ordine: ' . $error_msg);
            }
            
            // Verifica che lo statement sia stato eseguito correttamente
            $affected_rows = $stmt->affected_rows;
            log_debug('WineClubShopModel::createOrder - Dopo INSERT', [
                'affected_rows' => $affected_rows,
                'order_number' => $order_number
            ]);
            
            if ($affected_rows <= 0) {
                $stmt->close();
                log_error('WineClubShopModel::createOrder - Nessuna riga inserita', [
                    'affected_rows' => $affected_rows,
                    'order_number' => $order_number
                ]);
                throw new Exception('Nessuna riga inserita. affected_rows: ' . $affected_rows);
            }
            
            // Ottieni l'ID dell'ordine inserito dalla stessa connessione
            // Leggi insert_id PRIMA di chiudere lo statement
            $conn = db_connect();
            $order_id = $conn->insert_id;
            
            log_debug('WineClubShopModel::createOrder - insert_id recuperato', [
                'insert_id' => $order_id,
                'order_number' => $order_number,
                'conn_error' => $conn->error ?? 'none',
                'conn_errno' => $conn->errno ?? 'none'
            ]);
            
            // Chiudi lo statement solo dopo aver letto insert_id
            $stmt->close();
            
            if (!$order_id || $order_id == 0) {
                log_error('WineClubShopModel::createOrder - Errore nel recupero dell\'ID ordine', [
                    'insert_id' => $order_id,
                    'order_number' => $order_number,
                    'conn_error' => $conn->error ?? 'none',
                    'conn_errno' => $conn->errno ?? 'none',
                    'affected_rows' => $affected_rows
                ]);
                throw new Exception('Errore nel recupero dell\'ID ordine. insert_id: ' . ($order_id ?? 'null') . ', affected_rows: ' . $affected_rows);
            }
            
            log_info('WineClubShopModel::createOrder - Ordine creato', [
                'order_id' => $order_id,
                'order_number' => $order_number,
                'user_id' => $user_id,
                'final_amount' => $final_amount
            ]);
            
            // Aggiunge elementi dell'ordine
            foreach ($cart_items as $item) {
                $item_total = $item['member_price'] * $item['quantity'];
                
                $sql = "INSERT INTO wine_club_order_items 
                        (order_id, wine_id, quantity, unit_price, total_price) 
                        VALUES (?, ?, ?, ?, ?)";
                
                $item_stmt = db_prepared_query($sql, 'iiidd', [
                    $order_id,
                    $item['wine_id'],
                    $item['quantity'],
                    $item['member_price'],
                    $item_total
                ]);
                
                if (!$item_stmt) {
                    throw new Exception('Errore nell\'aggiunta degli elementi dell\'ordine');
                }
                
                $item_stmt->close();
                
                // Aggiorna stock (usa wine_club_shop_products)
                $sql = "UPDATE wine_club_shop_products 
                        SET stock_quantity = stock_quantity - ? 
                        WHERE id = ? AND stock_quantity IS NOT NULL";
                
                $stock_stmt = db_prepared_query($sql, 'ii', [$item['quantity'], $item['wine_id']]);
                
                if (!$stock_stmt) {
                    log_warning('WineClubShopModel::createOrder - Errore nell\'aggiornamento dello stock', [
                        'wine_id' => $item['wine_id'],
                        'quantity' => $item['quantity']
                    ]);
                    // Non bloccare l'ordine se lo stock non può essere aggiornato
                } else {
                    $stock_stmt->close();
                }
            }
            
            // Svuota carrello
            self::clearCart($user_id);
            
            // Conferma transazione
            db_commit();
            
            return $order_id;
            
        } catch (Exception $e) {
            // Rollback in caso di errore
            db_rollback();
            log_error('WineClubShopModel::createOrder - Errore durante creazione ordine', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $user_id
            ]);
            return false;
        } catch (Throwable $e) {
            // Rollback in caso di errore fatale
            db_rollback();
            log_error('WineClubShopModel::createOrder - Errore fatale durante creazione ordine', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $user_id
            ]);
            return false;
        }
    }
    
    /**
     * Genera numero ordine univoco
     * 
     * @return string Numero ordine
     */
    private static function generateOrderNumber() {
        // Formato: JS + anno a 2 cifre + mese + giorno + contatore a 2 cifre
        // Esempio: JS25110914 (JS + 25/11/09 + 14)
        $date_part = date('ymd'); // Anno a 2 cifre, mese, giorno (es: 251109)
        $prefix = 'JS' . $date_part;
        $counter = 1;
        $max_attempts = 1000; // Limite per evitare loop infiniti
        $attempts = 0;
        
        do {
            // Usa 2 cifre per il contatore (fino a 99 ordini al giorno)
            // Se superiamo 99, usa 3 cifre
            $counter_padding = $counter > 99 ? 3 : 2;
            $order_number = $prefix . str_pad($counter, $counter_padding, '0', STR_PAD_LEFT);
            
            $sql = "SELECT id FROM wine_club_orders WHERE order_number = ? LIMIT 1";
            $stmt = db_prepared_query($sql, 's', [$order_number]);
            
            if (!$stmt) {
                // Se c'è un errore nella query, usa un numero con timestamp per garantire unicità
                log_warning('WineClubShopModel::generateOrderNumber - Errore nella query', [
                    'order_number' => $order_number,
                    'error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error'
                ]);
                return $prefix . str_pad($counter, $counter_padding, '0', STR_PAD_LEFT) . substr(time(), -4);
            }
            
            $result = $stmt->get_result();
            $exists = $result && $result->num_rows > 0;
            $stmt->close();
            
            $counter++;
            $attempts++;
            
            // Se abbiamo raggiunto il limite, usa un timestamp per garantire unicità
            if ($attempts >= $max_attempts) {
                log_warning('WineClubShopModel::generateOrderNumber - Raggiunto limite tentativi', [
                    'prefix' => $prefix,
                    'counter' => $counter
                ]);
                return $prefix . str_pad($counter, 3, '0', STR_PAD_LEFT) . substr(time(), -4);
            }
            
        } while ($exists);
        
        log_debug('WineClubShopModel::generateOrderNumber - Numero ordine generato', [
            'order_number' => $order_number,
            'attempts' => $attempts
        ]);
        
        return $order_number;
    }
    
    /**
     * Ottiene i vini correlati per cross-selling
     * 
     * @param int $wine_id ID vino
     * @param int $limit Limite risultati
     * @return array Array di vini correlati
     */
    public static function getRelatedWines($wine_id, $limit = 4) {
        $sql = "SELECT wc.*, wrp.relationship_type
                FROM wine_related_products wrp
                JOIN wine_collection wc ON wrp.related_wine_id = wc.id
                WHERE wrp.wine_id = ? AND wc.is_active = 1 AND wrp.is_active = 1
                ORDER BY wrp.sort_order ASC, wc.name ASC
                LIMIT ?";
        
        $result = db_prepared_query($sql, 'ii', [$wine_id, $limit]);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        
        return [];
    }
    
    /**
     * Ottiene suggerimenti personalizzati per un utente
     * 
     * @param int $user_id ID utente
     * @param int $limit Limite risultati
     * @return array Array di vini suggeriti
     */
    public static function getPersonalizedSuggestions($user_id, $limit = 6) {
        // Ottiene le preferenze dell'utente
        $sql = "SELECT DISTINCT wc.wine_type, wc.vintage_year
                FROM user_wine_preferences uwp
                JOIN wine_collection wc ON uwp.wine_id = wc.id
                WHERE uwp.user_id = ? AND uwp.preference_type IN ('purchased', 'favorite')
                ORDER BY uwp.created_at DESC
                LIMIT 10";
        
        $result = db_prepared_query($sql, 'i', [$user_id]);
        $preferences = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $preferences[] = $row;
            }
        }
        
        if (empty($preferences)) {
            // Se non ci sono preferenze, restituisce vini in evidenza
            return self::getFeaturedWines($limit);
        }
        
        // Costruisce query per suggerimenti basati sulle preferenze
        $sql = "SELECT DISTINCT wc.*
                FROM wine_collection wc
                WHERE wc.is_active = 1 AND wc.id NOT IN (
                    SELECT wine_id FROM user_wine_preferences 
                    WHERE user_id = ? AND preference_type = 'purchased'
                ) AND (";
        
        $conditions = [];
        $params = [$user_id];
        $param_types = 'i';
        
        foreach ($preferences as $pref) {
            $conditions[] = "(wc.wine_type = ? AND wc.vintage_year = ?)";
            $params[] = $pref['wine_type'];
            $params[] = $pref['vintage_year'];
            $param_types .= 'si';
        }
        
        $sql .= implode(' OR ', $conditions) . ")
                ORDER BY wc.is_featured DESC, wc.member_price ASC
                LIMIT ?";
        
        $params[] = $limit;
        $param_types .= 'i';
        
        $result = db_prepared_query($sql, $param_types, $params);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        
        return self::getFeaturedWines($limit);
    }
    
    /**
     * Ottiene vini in evidenza
     * 
     * @param int $limit Limite risultati
     * @return array Array di vini
     */
    public static function getFeaturedWines($limit = 6) {
        $sql = "SELECT * FROM wine_collection 
                WHERE is_active = 1 AND is_featured = 1
                ORDER BY sort_order ASC, name ASC
                LIMIT ?";
        
        $result = db_prepared_query($sql, 'i', [$limit]);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        
        return [];
    }
    
    /**
     * Ottiene un ordine per ID
     * 
     * @param int $order_id ID ordine
     * @return array|null Dati dell'ordine
     */
    public static function getOrderById($order_id) {
        log_debug('WineClubShopModel::getOrderById - Ricerca ordine', [
            'order_id' => $order_id
        ]);
        
        $sql = "SELECT * FROM wine_club_orders WHERE id = ? LIMIT 1";
        $stmt = db_prepared_query($sql, 'i', [$order_id]);
        
        if (!$stmt) {
            log_error('WineClubShopModel::getOrderById - Errore nella query', [
                'order_id' => $order_id,
                'error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error'
            ]);
            return null;
        }
        
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $order = $result->fetch_assoc();
            $stmt->close();
            
            log_debug('WineClubShopModel::getOrderById - Ordine trovato', [
                'order_id' => $order_id,
                'order_number' => $order['order_number'] ?? 'N/A'
            ]);
            
            return $order;
        }
        
        $stmt->close();
        
        log_warning('WineClubShopModel::getOrderById - Ordine non trovato', [
            'order_id' => $order_id
        ]);
        
        return null;
    }
    
    /**
     * Ottiene gli elementi di un ordine
     * 
     * @param int $order_id ID ordine
     * @return array Array di elementi
     */
    public static function getOrderItems($order_id) {
        $sql = "SELECT oi.*, wc.name, wc.format, wc.vintage_year, wc.vigna, wc.main_image
                FROM wine_club_order_items oi
                JOIN wine_club_shop_products wc ON oi.wine_id = wc.id
                WHERE oi.order_id = ?
                ORDER BY oi.id ASC";
        
        $stmt = db_prepared_query($sql, 'i', [$order_id]);
        
        if (!$stmt) {
            log_error('WineClubShopModel::getOrderItems - Errore nella query', [
                'order_id' => $order_id,
                'error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error'
            ]);
            return [];
        }
        
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $items = $result->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $items;
        }
        
        $stmt->close();
        return [];
    }
    
    /**
     * Aggiunge una preferenza utente
     * 
     * @param int $user_id ID utente
     * @param int $wine_id ID vino
     * @param string $preference_type Tipo preferenza
     * @return bool Successo dell'operazione
     */
    public static function addUserPreference($user_id, $wine_id, $preference_type) {
        $sql = "INSERT IGNORE INTO user_wine_preferences (user_id, wine_id, preference_type) 
                VALUES (?, ?, ?)";
        
        return db_prepared_query($sql, 'iis', [$user_id, $wine_id, $preference_type]);
    }
    
    /**
     * Ottiene gli ordini di un utente
     * 
     * @param int $user_id ID utente
     * @return array Array di ordini
     */
    public static function getUserOrders($user_id) {
        log_debug('WineClubShopModel::getUserOrders - Ricerca ordini utente', [
            'user_id' => $user_id
        ]);
        
        $sql = "SELECT * FROM wine_club_orders 
                WHERE user_id = ? 
                ORDER BY created_at DESC";
        
        $stmt = db_prepared_query($sql, 'i', [$user_id]);
        
        if (!$stmt) {
            log_error('WineClubShopModel::getUserOrders - Errore nella query', [
                'user_id' => $user_id,
                'error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error'
            ]);
            return [];
        }
        
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $orders = $result->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            
            log_debug('WineClubShopModel::getUserOrders - Ordini trovati', [
                'user_id' => $user_id,
                'orders_count' => count($orders)
            ]);
            
            return $orders;
        }
        
        $stmt->close();
        return [];
    }
    
    /**
     * Ottiene tutti gli ordini per l'admin
     * 
     * @return array Array di ordini
     */
    public static function getAllOrders() {
        $sql = "SELECT o.*, u.first_name, u.last_name, u.email,
                       IFNULL(CONCAT(u.first_name, ' ', u.last_name), 'Cliente non registrato') as customer_name
                FROM wine_club_orders o
                LEFT JOIN users u ON o.user_id = u.id
                ORDER BY o.created_at DESC";
        
        $result = db_query($sql);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        
        return [];
    }
    
    /**
     * Ottiene le statistiche dello shop
     * 
     * @return array Statistiche
     */
    public static function getShopStats() {
        $stats = [];
        
        // Vini totali
        $sql = "SELECT COUNT(*) as total_wines FROM wine_collection WHERE is_active = 1";
        $result = db_query($sql);
        $stats['total_wines'] = $result ? $result->fetch_assoc()['total_wines'] : 0;
        
        // Ordini totali
        $sql = "SELECT COUNT(*) as total_orders FROM wine_club_orders";
        $result = db_query($sql);
        $stats['total_orders'] = $result ? $result->fetch_assoc()['total_orders'] : 0;
        
        // Fatturato totale
        $sql = "SELECT SUM(final_amount) as total_revenue FROM wine_club_orders WHERE status != 'cancelled'";
        $result = db_query($sql);
        $stats['total_revenue'] = $result ? $result->fetch_assoc()['total_revenue'] : 0;
        
        // Clienti attivi
        $sql = "SELECT COUNT(DISTINCT user_id) as active_customers FROM wine_club_orders";
        $result = db_query($sql);
        $stats['active_customers'] = $result ? $result->fetch_assoc()['active_customers'] : 0;
        
        // Vini più venduti
        $sql = "SELECT wc.name, SUM(oi.quantity) as total_sold
                FROM wine_club_order_items oi
                JOIN wine_collection wc ON oi.wine_id = wc.id
                JOIN wine_club_orders o ON oi.order_id = o.id
                WHERE o.status != 'cancelled'
                GROUP BY oi.wine_id, wc.name
                ORDER BY total_sold DESC
                LIMIT 5";
        
        $result = db_query($sql);
        $stats['top_wines'] = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['top_wines'][] = $row;
            }
        }
        
        return $stats;
    }
    
    /**
     * Ottiene ordini recenti
     * 
     * @param int $limit Limite risultati
     * @return array Array di ordini
     */
    public static function getRecentOrders($limit = 5) {
        $sql = "SELECT o.*, u.first_name, u.last_name, u.email,
                       IFNULL(CONCAT(u.first_name, ' ', u.last_name), 'Cliente non registrato') as customer_name
                FROM wine_club_orders o
                LEFT JOIN users u ON o.user_id = u.id
                ORDER BY o.created_at DESC
                LIMIT ?";
        
        $stmt = db_prepared_query($sql, 'i', [$limit]);
        
        if (!$stmt) {
            log_error('WineClubShopModel::getRecentOrders - Errore nella query', [
                'error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error'
            ]);
            return [];
        }
        
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $orders = $result->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $orders;
        }
        
        $stmt->close();
        return [];
    }
    
    /**
     * Aggiunge un vino correlato
     * 
     * @param int $wine_id ID vino principale
     * @param int $related_wine_id ID vino correlato
     * @param string $relationship_type Tipo relazione
     * @return bool Successo dell'operazione
     */
    public static function addRelatedWine($wine_id, $related_wine_id, $relationship_type) {
        $sql = "INSERT INTO wine_related_products (wine_id, related_wine_id, relationship_type) 
                VALUES (?, ?, ?)";
        
        return db_prepared_query($sql, 'iis', [$wine_id, $related_wine_id, $relationship_type]);
    }
    
    /**
     * Rimuove un vino correlato
     * 
     * @param int $id ID della relazione
     * @return bool Successo dell'operazione
     */
    public static function removeRelatedWine($id) {
        $sql = "DELETE FROM wine_related_products WHERE id = ?";
        
        return db_prepared_query($sql, 'i', [$id]);
    }
    
    /**
     * Aggiorna lo stato di un ordine
     * 
     * @param int $order_id ID ordine
     * @param string $status Nuovo stato
     * @return bool Successo dell'operazione
     */
    public static function updateOrderStatus($order_id, $status) {
        $sql = "UPDATE wine_club_orders SET status = ?, updated_at = NOW() WHERE id = ?";
        
        $stmt = db_prepared_query($sql, 'si', [$status, $order_id]);
        
        if (!$stmt) {
            log_error('WineClubShopModel::updateOrderStatus - Errore nella query', [
                'error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error',
                'order_id' => $order_id,
                'status' => $status
            ]);
            return false;
        }
        
        $success = ($stmt->affected_rows > 0);
        $stmt->close();
        
        if ($success) {
            log_info('WineClubShopModel::updateOrderStatus - Stato ordine aggiornato', [
                'order_id' => $order_id,
                'status' => $status
            ]);
        }
        
        return $success;
    }
    
    /**
     * Cerca ordini per utente o codice ordine
     * 
     * @param string $search Termine di ricerca (nome utente, email, codice ordine)
     * @param array $filters Filtri aggiuntivi (status, order_type, date_from, date_to)
     * @return array Array di ordini
     */
    public static function searchOrders($search = '', $filters = []) {
        try {
            $where_conditions = [];
            $params = [];
            $types = '';
            
            // Ricerca per nome, cognome, email, codice ordine, o combinazioni
            if (!empty($search)) {
                $search_term = '%' . $search . '%';
                // Cerca in: numero ordine, nome, cognome, email, nome completo
                // Gestisce NULL quando LEFT JOIN non trova corrispondenze
                $where_conditions[] = "(o.order_number LIKE ? OR (u.first_name IS NOT NULL AND u.first_name LIKE ?) OR (u.last_name IS NOT NULL AND u.last_name LIKE ?) OR (u.email IS NOT NULL AND u.email LIKE ?) OR (u.first_name IS NOT NULL AND u.last_name IS NOT NULL AND CONCAT(u.first_name, ' ', u.last_name) LIKE ?) OR (u.first_name IS NOT NULL AND u.last_name IS NOT NULL AND CONCAT(u.last_name, ' ', u.first_name) LIKE ?))";
                $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term, $search_term, $search_term]);
                $types .= 'ssssss';
            }
            
            // Filtro per stato
            if (!empty($filters['status'])) {
                $where_conditions[] = "o.status = ?";
                $params[] = $filters['status'];
                $types .= 's';
            }
            
            // Filtro per tipo ordine
            if (!empty($filters['order_type'])) {
                $where_conditions[] = "o.order_type = ?";
                $params[] = $filters['order_type'];
                $types .= 's';
            }
            
            // Filtro per data da
            if (!empty($filters['date_from'])) {
                $where_conditions[] = "DATE(o.created_at) >= ?";
                $params[] = $filters['date_from'];
                $types .= 's';
            }
            
            // Filtro per data a
            if (!empty($filters['date_to'])) {
                $where_conditions[] = "DATE(o.created_at) <= ?";
                $params[] = $filters['date_to'];
                $types .= 's';
            }
            
            $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
            
            $sql = "SELECT o.*, 
                           u.first_name,
                           u.last_name,
                           u.email,
                           IFNULL(CONCAT(u.first_name, ' ', u.last_name), 'Cliente non registrato') as customer_name
                    FROM wine_club_orders o
                    LEFT JOIN users u ON o.user_id = u.id
                    $where_clause
                    ORDER BY o.created_at DESC
                    LIMIT 100";
            
            // Se non ci sono parametri, usa query normale
            if (empty($params) || empty($types)) {
                log_debug('WineClubShopModel::searchOrders - Query senza parametri', [
                    'sql' => $sql
                ]);
                
                $result = db_query($sql);
                $orders = [];
                
                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $orders[] = $row;
                    }
                }
                
                return $orders;
            }
            
            // Verifica che il numero di parametri corrisponda ai tipi
            if (count($params) !== strlen($types)) {
                log_error('WineClubShopModel::searchOrders - Mismatch parametri/tipi', [
                    'params_count' => count($params),
                    'types_length' => strlen($types),
                    'params' => $params,
                    'types' => $types,
                    'sql' => $sql
                ]);
                return [];
            }
            
            log_debug('WineClubShopModel::searchOrders - Query con parametri', [
                'sql' => $sql,
                'types' => $types,
                'params_count' => count($params)
            ]);
            
            $stmt = db_prepared_query($sql, $types, $params);
            
            if (!$stmt) {
                $error_msg = $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error';
                $error_code = $GLOBALS['DB_LAST_ERROR_CODE'] ?? 0;
                
                log_error('WineClubShopModel::searchOrders - Errore nella query', [
                    'error_code' => $error_code,
                    'error' => $error_msg,
                    'search' => $search,
                    'filters' => $filters,
                    'sql' => $sql,
                    'types' => $types,
                    'params' => $params
                ]);
                
                // Rilancia l'eccezione per essere gestita dall'API
                throw new Exception("Errore database: $error_msg (codice: $error_code)");
            }
            
            $result = $stmt->get_result();
            $orders = [];
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $orders[] = $row;
                }
            }
            
            $stmt->close();
            
            log_debug('WineClubShopModel::searchOrders - Query completata', [
                'orders_count' => count($orders)
            ]);
            
            return $orders;
        } catch (Exception $e) {
            log_error('WineClubShopModel::searchOrders - Exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'search' => $search,
                'filters' => $filters
            ]);
            // Rilancia l'eccezione per essere gestita dall'API
            throw $e;
        }
    }
    
    /**
     * Inserisce informazioni di spedizione per un ordine
     * 
     * @param int $order_id ID ordine
     * @param string $tracking_url URL di tracciamento
     * @return bool Successo dell'operazione
     */
    public static function addShippingInfo($order_id, $tracking_url = null) {
        try {
            // Se tracking_url è null, usa NULL esplicito nella query
            if ($tracking_url === null) {
                $sql = "UPDATE wine_club_orders 
                        SET tracking_url = NULL, 
                            shipped_at = NOW(), 
                            status = 'shipped',
                            updated_at = NOW() 
                        WHERE id = ?";
                
                $stmt = db_prepared_query($sql, 'i', [$order_id]);
            } else {
                $sql = "UPDATE wine_club_orders 
                        SET tracking_url = ?, 
                            shipped_at = NOW(), 
                            status = 'shipped',
                            updated_at = NOW() 
                        WHERE id = ?";
                
                $stmt = db_prepared_query($sql, 'si', [$tracking_url, $order_id]);
            }
            
            if (!$stmt) {
                log_error('WineClubShopModel::addShippingInfo - Errore nella query', [
                    'error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error',
                    'order_id' => $order_id,
                    'tracking_url' => $tracking_url
                ]);
                return false;
            }
            
            $success = ($stmt->affected_rows > 0);
            $stmt->close();
            
            if ($success) {
                log_info('WineClubShopModel::addShippingInfo - Spedizione aggiunta', [
                    'order_id' => $order_id,
                    'tracking_url' => $tracking_url ?? 'NULL (senza tracciamento)'
                ]);
            }
            
            return $success;
        } catch (Exception $e) {
            log_error('WineClubShopModel::addShippingInfo - Exception', [
                'error' => $e->getMessage(),
                'order_id' => $order_id,
                'tracking_url' => $tracking_url
            ]);
            return false;
        }
    }
    
    /**
     * Annulla un ordine
     * 
     * @param int $order_id ID ordine
     * @param string $reason Motivo dell'annullamento
     * @return bool Successo dell'operazione
     */
    public static function cancelOrder($order_id, $reason = '') {
        try {
            $sql = "UPDATE wine_club_orders 
                    SET status = 'cancelled', 
                        notes = CONCAT(COALESCE(notes, ''), '\nOrdine annullato: ', ?),
                        updated_at = NOW() 
                    WHERE id = ?";
            
            $reason_text = !empty($reason) ? $reason : 'Annullato dalla cantina';
            $stmt = db_prepared_query($sql, 'si', [$reason_text, $order_id]);
            
            if (!$stmt) {
                log_error('WineClubShopModel::cancelOrder - Errore nella query', [
                    'error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error',
                    'order_id' => $order_id,
                    'reason' => $reason
                ]);
                return false;
            }
            
            $success = ($stmt->affected_rows > 0);
            $stmt->close();
            
            if ($success) {
                log_info('WineClubShopModel::cancelOrder - Ordine annullato', [
                    'order_id' => $order_id,
                    'reason' => $reason
                ]);
            }
            
            return $success;
        } catch (Exception $e) {
            log_error('WineClubShopModel::cancelOrder - Exception', [
                'error' => $e->getMessage(),
                'order_id' => $order_id,
                'reason' => $reason
            ]);
            return false;
        }
    }
    
    /**
     * Crea un ordine manuale dalla cantina
     * 
     * @param int|null $user_id ID utente (NULL per ordini senza utente)
     * @param array $order_data Dati dell'ordine
     * @param array $order_items Elementi dell'ordine
     * @param int $created_by ID admin che crea l'ordine
     * @return int|false ID ordine o false
     */
    public static function createManualOrder($user_id, $order_data, $order_items, $created_by) {
        try {
            db_begin_transaction();
            
            // Genera numero ordine
            $order_number = self::generateOrderNumber();
            
            // Calcola totali
            $total_amount = 0;
            foreach ($order_items as $item) {
                $item_price = (float)($item['price'] ?? $item['member_price'] ?? 0);
                $item_quantity = (int)($item['quantity'] ?? 1);
                $total_amount += $item_price * $item_quantity;
            }
            
            $shipping_cost = (float)($order_data['shipping_cost'] ?? 0);
            $discount_amount = (float)($order_data['discount_amount'] ?? 0);
            $final_amount = $total_amount + $shipping_cost - $discount_amount;
            
            // Determina tipo ordine e stato pagamento
            $order_type = $order_data['order_type'] ?? 'online';
            $status = 'confirmed';
            
            // Per i regali, il pagamento è sempre 'paid' (non viene mostrato lato utente)
            if ($order_type === 'gift') {
                $payment_status = 'paid';
            } else {
                // Per gli altri ordini, usa il payment_status passato o default 'pending'
                $payment_status = $order_data['payment_status'] ?? 'pending';
            }
            
            // Se è già pagato, imposta la data di pagamento
            $payment_date = null;
            if ($payment_status === 'paid' && isset($order_data['payment_date'])) {
                $payment_date = $order_data['payment_date'];
            } elseif ($payment_status === 'paid') {
                $payment_date = date('Y-m-d H:i:s');
            }
            
            // Prepara parametri - user_id può essere NULL
            // Se user_id è NULL, usiamo una query diversa con NULL esplicito
            if ($user_id === null) {
                // Query con NULL esplicito per user_id
                if ($payment_date) {
                    $sql = "INSERT INTO wine_club_orders 
                            (order_number, user_id, total_amount, shipping_cost, discount_amount, 
                             final_amount, status, payment_status, payment_method, payment_date, shipping_address, 
                             billing_address, notes, order_type, created_by) 
                            VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $params = [
                        $order_number,
                        $total_amount,
                        $shipping_cost,
                        $discount_amount,
                        $final_amount,
                        $status,
                        $payment_status,
                        $order_data['payment_method'] ?? 'manual',
                        $payment_date,
                        $order_data['shipping_address'] ?? '',
                        $order_data['billing_address'] ?? '',
                        $order_data['notes'] ?? '',
                        $order_type,
                        $created_by
                    ];
                    // Stringa tipo: s (order_number), d (total_amount), d (shipping_cost), d (discount_amount), d (final_amount), s (status), s (payment_status), s (payment_method), s (payment_date), s (shipping_address), s (billing_address), s (notes), s (order_type), i (created_by)
                    // Totale: 13 parametri (user_id è NULL esplicito nella query)
                    $type_string = 'sddddssssssssi';
                } else {
                    $sql = "INSERT INTO wine_club_orders 
                            (order_number, user_id, total_amount, shipping_cost, discount_amount, 
                             final_amount, status, payment_status, payment_method, shipping_address, 
                             billing_address, notes, order_type, created_by) 
                            VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $params = [
                        $order_number,
                        $total_amount,
                        $shipping_cost,
                        $discount_amount,
                        $final_amount,
                        $status,
                        $payment_status,
                        $order_data['payment_method'] ?? 'manual',
                        $order_data['shipping_address'] ?? '',
                        $order_data['billing_address'] ?? '',
                        $order_data['notes'] ?? '',
                        $order_type,
                        $created_by
                    ];
                    // Stringa tipo: s (order_number), d (total_amount), d (shipping_cost), d (discount_amount), d (final_amount), s (status), s (payment_status), s (payment_method), s (shipping_address), s (billing_address), s (notes), s (order_type), i (created_by)
                    // Totale: 12 parametri (user_id è NULL esplicito nella query)
                    $type_string = 'sddddssssssi';
                }
            } else {
                // Query normale con user_id
                if ($payment_date) {
                    $sql = "INSERT INTO wine_club_orders 
                            (order_number, user_id, total_amount, shipping_cost, discount_amount, 
                             final_amount, status, payment_status, payment_method, payment_date, shipping_address, 
                             billing_address, notes, order_type, created_by) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $params = [
                        $order_number,
                        $user_id,
                        $total_amount,
                        $shipping_cost,
                        $discount_amount,
                        $final_amount,
                        $status,
                        $payment_status,
                        $order_data['payment_method'] ?? 'manual',
                        $payment_date,
                        $order_data['shipping_address'] ?? '',
                        $order_data['billing_address'] ?? '',
                        $order_data['notes'] ?? '',
                        $order_type,
                        $created_by
                    ];
                    // Stringa tipo: s (order_number), i (user_id), d (total_amount), d (shipping_cost), d (discount_amount), d (final_amount), s (status), s (payment_status), s (payment_method), s (payment_date), s (shipping_address), s (billing_address), s (notes), s (order_type), i (created_by)
                    // Totale: 15 parametri
                    $type_string = 'sidddsssssssssi';
                } else {
                    $sql = "INSERT INTO wine_club_orders 
                            (order_number, user_id, total_amount, shipping_cost, discount_amount, 
                             final_amount, status, payment_status, payment_method, shipping_address, 
                             billing_address, notes, order_type, created_by) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $params = [
                        $order_number,
                        $user_id,
                        $total_amount,
                        $shipping_cost,
                        $discount_amount,
                        $final_amount,
                        $status,
                        $payment_status,
                        $order_data['payment_method'] ?? 'manual',
                        $order_data['shipping_address'] ?? '',
                        $order_data['billing_address'] ?? '',
                        $order_data['notes'] ?? '',
                        $order_type,
                        $created_by
                    ];
                    // Stringa tipo: s (order_number), i (user_id), d (total_amount), d (shipping_cost), d (discount_amount), d (final_amount), s (status), s (payment_status), s (payment_method), s (shipping_address), s (billing_address), s (notes), s (order_type), i (created_by)
                    // Totale: 14 parametri
                    $type_string = 'sidddssssssssi';
                }
            }
            
            // Log per debug
            log_debug('WineClubShopModel::createManualOrder - Query preparata', [
                'user_id' => $user_id,
                'params_count' => count($params),
                'type_string_length' => strlen($type_string),
                'type_string' => $type_string,
                'sql_placeholders' => substr_count($sql, '?')
            ]);
            
            $stmt = db_prepared_query($sql, $type_string, $params);
            
            if (!$stmt) {
                db_rollback();
                log_error('WineClubShopModel::createManualOrder - Errore nella creazione dell\'ordine', [
                    'error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error',
                    'order_data' => $order_data
                ]);
                return false;
            }
            
            $conn = db_connect();
            $order_id = $conn->insert_id;
            
            if (!$order_id || $order_id == 0) {
                db_rollback();
                log_error('WineClubShopModel::createManualOrder - Errore nel recupero dell\'ID ordine', [
                    'insert_id' => $order_id
                ]);
                return false;
            }
            
            // Aggiunge elementi dell'ordine
            foreach ($order_items as $item) {
                $wine_id = (int)($item['wine_id'] ?? $item['id'] ?? 0);
                $quantity = (int)($item['quantity'] ?? 1);
                $unit_price = (float)($item['price'] ?? $item['member_price'] ?? 0);
                $total_price = $unit_price * $quantity;
                
                $item_sql = "INSERT INTO wine_club_order_items 
                            (order_id, wine_id, quantity, unit_price, total_price) 
                            VALUES (?, ?, ?, ?, ?)";
                
                $item_stmt = db_prepared_query($item_sql, 'iiidd', [$order_id, $wine_id, $quantity, $unit_price, $total_price]);
                
                if (!$item_stmt) {
                    db_rollback();
                    log_error('WineClubShopModel::createManualOrder - Errore nell\'inserimento item', [
                        'order_id' => $order_id,
                        'item' => $item
                    ]);
                    return false;
                }
                
                // Aggiorna stock se necessario
                if ($wine_id > 0) {
                    $stock_sql = "UPDATE wine_club_shop_products 
                                 SET stock_quantity = stock_quantity - ?,
                                     updated_at = NOW()
                                 WHERE id = ? AND stock_quantity IS NOT NULL";
                    db_prepared_query($stock_sql, 'ii', [$quantity, $wine_id]);
                }
            }
            
            db_commit();
            
            log_info('WineClubShopModel::createManualOrder - Ordine manuale creato', [
                'order_id' => $order_id,
                'order_number' => $order_number,
                'order_type' => $order_type,
                'created_by' => $created_by
            ]);
            
            return $order_id;
        } catch (Exception $e) {
            db_rollback();
            log_error('WineClubShopModel::createManualOrder - Exception', [
                'error' => $e->getMessage(),
                'order_data' => $order_data
            ]);
            return false;
        }
    }
    
    /**
     * Calcola lo stato temporale di un ordine in base alla data di spedizione
     * 
     * @param array $order Dati dell'ordine
     * @return array Array con status temporale e messaggio
     */
    public static function getOrderTemporalStatus($order) {
        if (empty($order['shipped_at'])) {
            return [
                'status' => 'pending',
                'message' => 'Ordine in elaborazione',
                'days_since_shipped' => null
            ];
        }
        
        $shipped_at = strtotime($order['shipped_at']);
        $now = time();
        $days_since_shipped = floor(($now - $shipped_at) / 86400);
        
        // Determina se c'è un link di tracciamento
        $has_tracking = !empty($order['tracking_url']);
        
        if ($days_since_shipped < 2) {
            $message = 'Nei prossimi giorni riceverai il pacco.';
            if ($has_tracking) {
                $message .= ' Puoi consultare i dettagli di tracciamento qui.';
            }
            return [
                'status' => 'in_transit',
                'message' => $message,
                'days_since_shipped' => $days_since_shipped
            ];
        } elseif ($days_since_shipped < 5) {
            $message = 'A breve riceverai l\'ordine.';
            if ($has_tracking) {
                $message .= ' Puoi consultare i dettagli di tracciamento qui.';
            }
            return [
                'status' => 'arriving_soon',
                'message' => $message,
                'days_since_shipped' => $days_since_shipped
            ];
        } elseif ($days_since_shipped < 10) {
            $message = 'Dovresti aver già ricevuto l\'ordine.';
            if ($has_tracking) {
                $message .= ' Se non l\'hai ancora ricevuto, consulta i dettagli di tracciamento qui.';
            } else {
                $message .= ' Se non l\'hai ancora ricevuto, contattaci.';
            }
            return [
                'status' => 'should_arrive',
                'message' => $message,
                'days_since_shipped' => $days_since_shipped
            ];
        } else {
            // Dopo 10 giorni, considera completato se non già marcato
            if ($order['status'] !== 'delivered') {
                // Aggiorna automaticamente lo stato
                self::updateOrderStatus($order['id'], 'delivered');
                return [
                    'status' => 'delivered',
                    'message' => 'Ordine completato',
                    'days_since_shipped' => $days_since_shipped
                ];
            }
            return [
                'status' => 'delivered',
                'message' => 'Ordine completato',
                'days_since_shipped' => $days_since_shipped
            ];
        }
    }
    
    /**
     * Ottiene tutti i prodotti dello shop
     * 
     * @param array $filters Filtri di ricerca
     * @return array Lista dei prodotti
     */
    public static function getShopProducts($filters = []) {
        try {
            $where_conditions = ["is_active = 1", "is_visible = 1"];
            $params = [];
            $types = '';
            
            // Filtro per tipologia (campo tipologia nella tabella wine_club_shop_products)
            if (!empty($filters['tipologia'])) {
                $where_conditions[] = "tipologia = ?";
                $params[] = $filters['tipologia'];
                $types .= 's';
            }
            
            // Filtro per formato (campo format nella tabella wine_club_shop_products)
            if (!empty($filters['format'])) {
                $where_conditions[] = "format = ?";
                $params[] = $filters['format'];
                $types .= 's';
            }
            
            // Filtro per annata
            if (!empty($filters['vintage_year'])) {
                $where_conditions[] = "vintage_year = ?";
                $params[] = (int)$filters['vintage_year'];
                $types .= 'i';
            }
            
            // Filtro per prezzo
            if (!empty($filters['min_price'])) {
                $where_conditions[] = "member_price >= ?";
                $params[] = (float)$filters['min_price'];
                $types .= 'd';
            }
            
            if (!empty($filters['max_price'])) {
                $where_conditions[] = "member_price <= ?";
                $params[] = (float)$filters['max_price'];
                $types .= 'd';
            }
            
            // Filtro per prodotti in evidenza
            if (isset($filters['is_featured']) && $filters['is_featured'] !== '') {
                $where_conditions[] = "is_featured = ?";
                $params[] = (int)$filters['is_featured'];
                $types .= 'i';
            }
            
            $where_clause = implode(' AND ', $where_conditions);
            $order_by = $filters['order_by'] ?? 'sort_order ASC, name ASC';
            
            $sql = "SELECT * FROM wine_club_shop_products WHERE $where_clause ORDER BY $order_by";
            
            if (!empty($params)) {
                $stmt = db_prepared_query($sql, $types, $params);
                if ($stmt) {
                    $result = $stmt->get_result();
                    $rows = [];
                    if ($result) {
                        while ($row = $result->fetch_assoc()) {
                            $rows[] = $row;
                        }
                    }
                    $stmt->close();
                    return $rows;
                }
                return [];
            } else {
                return db_fetch_all($sql);
            }
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Ottiene un prodotto dello shop per ID
     * 
     * @param int $product_id ID del prodotto
     * @return array|null Dati del prodotto
     */
    public static function getShopProduct($product_id) {
        try {
            $sql = "SELECT * FROM wine_club_shop_products WHERE id = ? AND is_active = 1 AND is_visible = 1";
            $stmt = db_prepared_query($sql, 'i', [$product_id]);
            
            if (!$stmt) {
                error_log("WineClubShopModel::getShopProduct - Errore nella query: product_id=$product_id");
                return null;
            }
            
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                $product = $result->fetch_assoc();
                $stmt->close();
                return $product;
            }
            
            // Se non trovato con is_active=1 e is_visible=1, prova senza questi filtri per debug
            $sql_debug = "SELECT * FROM wine_club_shop_products WHERE id = ?";
            $stmt_debug = db_prepared_query($sql_debug, 'i', [$product_id]);
            if ($stmt_debug) {
                $result_debug = $stmt_debug->get_result();
                if ($result_debug && $result_debug->num_rows > 0) {
                    $product_debug = $result_debug->fetch_assoc();
                    error_log("WineClubShopModel::getShopProduct - Prodotto trovato ma non attivo/visibile: product_id=$product_id, is_active=" . ($product_debug['is_active'] ?? 'NULL') . ", is_visible=" . ($product_debug['is_visible'] ?? 'NULL'));
                    $stmt_debug->close();
                } else {
                    error_log("WineClubShopModel::getShopProduct - Prodotto non trovato: product_id=$product_id");
                }
            }
            
            $stmt->close();
            return null;
        } catch (Exception $e) {
            error_log("WineClubShopModel::getShopProduct - Eccezione: " . $e->getMessage() . " - product_id=$product_id");
            return null;
        }
    }
    
    /**
     * Crea un nuovo prodotto dello shop
     * 
     * @param array $data Dati del prodotto
     * @return int|false ID del prodotto creato o false
     */
    public static function createShopProduct($data) {
        try {
            $fields = [];
            $values = [];
            $types = '';
            
            foreach ($data as $field => $value) {
                $fields[] = $field;
                $values[] = $value;
                
                if (is_int($value)) {
                    $types .= 'i';
                } elseif (is_float($value)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            
            $fields[] = 'created_at';
            $values[] = date('Y-m-d H:i:s');
            $types .= 's';
            
            $sql = "INSERT INTO wine_club_shop_products (" . implode(', ', $fields) . ") VALUES (" . str_repeat('?,', count($fields) - 1) . "?)";
            
            if (db_prepared_query($sql, $types, $values)) {
                return db_insert_id();
            }
            
            return false;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Aggiorna un prodotto dello shop
     * 
     * @param int $product_id ID del prodotto
     * @param array $data Dati da aggiornare
     * @return bool True se l'aggiornamento è riuscito
     */
    public static function updateShopProduct($product_id, $data) {
        try {
            $fields = [];
            $values = [];
            $types = '';
            
            foreach ($data as $field => $value) {
                $fields[] = "$field = ?";
                $values[] = $value;
                
                if (is_int($value)) {
                    $types .= 'i';
                } elseif (is_float($value)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            
            $values[] = $product_id;
            $types .= 'i';
            
            $sql = "UPDATE wine_club_shop_products SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = ?";
            
            return db_prepared_query($sql, $types, $values);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Elimina un prodotto dello shop (soft delete)
     * 
     * @param int $product_id ID del prodotto
     * @return bool True se l'eliminazione è riuscita
     */
    public static function deleteShopProduct($product_id) {
        try {
            $sql = "UPDATE wine_club_shop_products SET is_active = 0, updated_at = NOW() WHERE id = ?";
            return db_prepared_query($sql, 'i', [$product_id]);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Ottiene vini casuali esclusi quelli nel carrello
     * 
     * @param int $user_id ID utente
     * @param int $limit Limite risultati (default 3)
     * @return array Array di vini
     */
    public static function getRandomWinesExcludingCart($user_id, $limit = 3) {
        log_debug('WineClubShopModel::getRandomWinesExcludingCart - Ricerca vini casuali', [
            'user_id' => $user_id,
            'limit' => $limit
        ]);
        
        // Ottiene gli ID dei vini nel carrello
        $cart_items = self::getCart($user_id);
        $excluded_ids = [];
        
        if (!empty($cart_items['items'])) {
            foreach ($cart_items['items'] as $item) {
                if (isset($item['wine_id'])) {
                    $excluded_ids[] = (int)$item['wine_id'];
                }
            }
        }
        
        // Costruisce la query escludendo i vini nel carrello
        if (!empty($excluded_ids)) {
            $placeholders = implode(',', array_fill(0, count($excluded_ids), '?'));
            $sql = "SELECT * FROM wine_club_shop_products 
                    WHERE is_active = 1 AND is_visible = 1 AND id NOT IN ($placeholders)
                    ORDER BY RAND()
                    LIMIT ?";
            
            $params = array_merge($excluded_ids, [$limit]);
            $param_types = str_repeat('i', count($excluded_ids)) . 'i';
        } else {
            $sql = "SELECT * FROM wine_club_shop_products 
                    WHERE is_active = 1 AND is_visible = 1
                    ORDER BY RAND()
                    LIMIT ?";
            
            $params = [$limit];
            $param_types = 'i';
        }
        
        $stmt = db_prepared_query($sql, $param_types, $params);
        
        if (!$stmt) {
            $error_msg = $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Errore sconosciuto';
            log_error('WineClubShopModel::getRandomWinesExcludingCart - Errore nella query', [
                'error' => $error_msg,
                'sql' => $sql,
                'params' => $params
            ]);
            return [];
        }
        
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $wines = $result->fetch_all(MYSQLI_ASSOC);
            log_debug('WineClubShopModel::getRandomWinesExcludingCart - Vini trovati', [
                'count' => count($wines),
                'excluded_ids' => $excluded_ids
            ]);
            return $wines;
        }
        
        log_debug('WineClubShopModel::getRandomWinesExcludingCart - Nessun vino trovato', [
            'excluded_ids' => $excluded_ids
        ]);
        return [];
    }
}
