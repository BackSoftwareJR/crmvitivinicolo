<?php
/**
 * Magnum Gift Model
 * 
 * Gestisce le operazioni per i regali Magnum personalizzati
 */

// Include il logger se non è già incluso
if (!function_exists('log_error')) {
    if (defined('BASEPATH')) {
        require_once BASEPATH . '/src/logger.php';
    } else {
        require_once dirname(__DIR__, 2) . '/src/logger.php';
    }
}

class MagnumGiftModel {
    
    /**
     * Ottiene gli ordini Magnum di un utente
     * 
     * @param int $user_id ID utente
     * @return array Array di ordini
     */
    public static function getUserOrders($user_id) {
        $sql = "SELECT * FROM magnum_gift_orders 
                WHERE user_id = ? 
                ORDER BY created_at DESC";
        
        $stmt = db_prepared_query($sql, 'i', [$user_id]);
        
        if (!$stmt) {
            return [];
        }
        
        $result_set = $stmt->get_result();
        if ($result_set && $result_set->num_rows > 0) {
            $orders = $result_set->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $orders;
        }
        
        if ($stmt) {
            $stmt->close();
        }
        
        return [];
    }
    
    /**
     * Ottiene un ordine per ID
     * 
     * @param int $order_id ID ordine
     * @return array|null Dati ordine o null
     */
    public static function getOrderById($order_id) {
        $sql = "SELECT * FROM magnum_gift_orders WHERE id = ? LIMIT 1";
        $stmt = db_prepared_query($sql, 'i', [$order_id]);
        
        if (!$stmt) {
            return null;
        }
        
        $result_set = $stmt->get_result();
        if ($result_set && $result_set->num_rows > 0) {
            $order = $result_set->fetch_assoc();
            $stmt->close();
            return $order;
        }
        
        if ($stmt) {
            $stmt->close();
        }
        
        return null;
    }
    
    /**
     * Ottiene un ordine per numero ordine
     * 
     * @param string $order_number Numero ordine
     * @return array|null Dati ordine o null
     */
    public static function getOrderByNumber($order_number) {
        $sql = "SELECT * FROM magnum_gift_orders WHERE order_number = ? LIMIT 1";
        $stmt = db_prepared_query($sql, 's', [$order_number]);
        
        if (!$stmt) {
            return null;
        }
        
        $result_set = $stmt->get_result();
        if ($result_set && $result_set->num_rows > 0) {
            $order = $result_set->fetch_assoc();
            $stmt->close();
            return $order;
        }
        
        if ($stmt) {
            $stmt->close();
        }
        
        return null;
    }
    
    /**
     * Cerca ordini con filtri
     * 
     * @param string $search Testo di ricerca
     * @param array $filters Filtri
     * @return array Array di ordini
     */
    public static function searchOrders($search = '', $filters = []) {
        $where_conditions = [];
        $params = [];
        $param_types = '';
        
        // Ricerca testuale
        if (!empty($search)) {
            $where_conditions[] = "(order_number LIKE ? OR user_first_name LIKE ? OR user_last_name LIKE ? OR user_email LIKE ? OR dedication LIKE ?)";
            $search_term = '%' . $search . '%';
            $params[] = $search_term;
            $params[] = $search_term;
            $params[] = $search_term;
            $params[] = $search_term;
            $params[] = $search_term;
            $param_types .= 'sssss';
        }
        
        // Filtro per stato
        if (!empty($filters['status'])) {
            $where_conditions[] = "status = ?";
            $params[] = $filters['status'];
            $param_types .= 's';
        }
        
        // Filtro per stato pagamento
        if (!empty($filters['payment_status'])) {
            $where_conditions[] = "payment_status = ?";
            $params[] = $filters['payment_status'];
            $param_types .= 's';
        }
        
        // Filtro per data da
        if (!empty($filters['date_from'])) {
            $where_conditions[] = "DATE(created_at) >= ?";
            $params[] = $filters['date_from'];
            $param_types .= 's';
        }
        
        // Filtro per data a
        if (!empty($filters['date_to'])) {
            $where_conditions[] = "DATE(created_at) <= ?";
            $params[] = $filters['date_to'];
            $param_types .= 's';
        }
        
        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
        
        $sql = "SELECT * FROM magnum_gift_orders 
                $where_clause 
                ORDER BY created_at DESC 
                LIMIT 200";
        
        // Se non ci sono parametri, usa db_query invece di db_prepared_query
        if (empty($params) || empty($param_types)) {
            $result = db_query($sql);
            if ($result && $result->num_rows > 0) {
                $orders = [];
                while ($row = $result->fetch_assoc()) {
                    $orders[] = $row;
                }
                return $orders;
            }
            return [];
        }
        
        $stmt = db_prepared_query($sql, $param_types, $params);
        
        if (!$stmt) {
            return [];
        }
        
        $result_set = $stmt->get_result();
        if ($result_set && $result_set->num_rows > 0) {
            $orders = $result_set->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $orders;
        }
        
        if ($stmt) {
            $stmt->close();
        }
        
        return [];
    }
    
    /**
     * Aggiorna lo stato di un ordine
     * 
     * @param int $order_id ID ordine
     * @param string $status Nuovo stato
     * @param string $notes Note aggiuntive
     * @return bool Successo
     */
    public static function updateOrderStatus($order_id, $status, $notes = '') {
        $sql = "UPDATE magnum_gift_orders 
                SET status = ?, 
                    admin_notes = CONCAT(IFNULL(admin_notes, ''), IF(admin_notes IS NULL OR admin_notes = '', '', '\n'), ?),
                    updated_at = NOW()";
        
        $params = [$status, $notes];
        $param_types = 'ss';
        
        // Se lo stato è 'shipped', aggiorna anche la data di spedizione
        if ($status === 'shipped') {
            $sql .= ", shipping_date = NOW()";
        }
        
        // Se lo stato è 'delivered', aggiorna anche la data di consegna
        if ($status === 'delivered') {
            $sql .= ", delivery_date = NOW()";
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $order_id;
        $param_types .= 'i';
        
        $result = db_prepared_query($sql, $param_types, $params);
        
        return $result !== false;
    }
    
    /**
     * Aggiunge informazioni di spedizione per un ordine (con o senza tracciamento)
     * 
     * @param int $order_id ID ordine
     * @param string|null $tracking_url URL di tracciamento (null per spedizione senza tracciamento)
     * @return bool Successo dell'operazione
     */
    public static function addShippingInfo($order_id, $tracking_url = null) {
        try {
            // Se tracking_url è null, usa NULL esplicito nella query
            if ($tracking_url === null) {
                $sql = "UPDATE magnum_gift_orders 
                        SET tracking_number = NULL, 
                            shipping_date = NOW(), 
                            status = 'shipped',
                            updated_at = NOW() 
                        WHERE id = ?";
                
                $stmt = db_prepared_query($sql, 'i', [$order_id]);
            } else {
                $sql = "UPDATE magnum_gift_orders 
                        SET tracking_number = ?, 
                            shipping_date = NOW(), 
                            status = 'shipped',
                            updated_at = NOW() 
                        WHERE id = ?";
                
                $stmt = db_prepared_query($sql, 'si', [$tracking_url, $order_id]);
            }
            
            if (!$stmt) {
                log_error('MagnumGiftModel::addShippingInfo - Errore nella query', [
                    'error' => $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown error',
                    'order_id' => $order_id,
                    'tracking_url' => $tracking_url
                ]);
                return false;
            }
            
            $success = ($stmt->affected_rows > 0);
            $stmt->close();
            
            if ($success) {
                log_info('MagnumGiftModel::addShippingInfo - Spedizione aggiunta', [
                    'order_id' => $order_id,
                    'tracking_url' => $tracking_url ?? 'NULL (senza tracciamento)'
                ]);
            }
            
            return $success;
        } catch (Exception $e) {
            log_error('MagnumGiftModel::addShippingInfo - Exception', [
                'error' => $e->getMessage(),
                'order_id' => $order_id,
                'tracking_url' => $tracking_url
            ]);
            return false;
        }
    }
    
    /**
     * Aggiunge tracking a un ordine (metodo legacy, mantenuto per compatibilità)
     * 
     * @param int $order_id ID ordine
     * @param string $tracking_number Numero tracking
     * @param string $carrier Corriere
     * @return bool Successo
     */
    public static function addTracking($order_id, $tracking_number, $carrier = '') {
        return self::addShippingInfo($order_id, $tracking_number);
    }
    
    /**
     * Ottiene lo stato temporale di un ordine spedito
     * 
     * @param array $order Dati ordine
     * @return array|null Stato temporale o null
     */
    public static function getOrderTemporalStatus($order) {
        if (empty($order['shipping_date'])) {
            return null;
        }
        
        $shipping_date = strtotime($order['shipping_date']);
        $now = time();
        $days_since_shipping = floor(($now - $shipping_date) / (60 * 60 * 24));
        
        if ($days_since_shipping < 3) {
            return [
                'message' => 'Ordine spedito di recente. La consegna è prevista tra 7-10 giorni lavorativi.',
                'days' => $days_since_shipping
            ];
        } elseif ($days_since_shipping < 7) {
            return [
                'message' => 'Ordine in transito. La consegna è prevista tra 3-7 giorni lavorativi.',
                'days' => $days_since_shipping
            ];
        } elseif ($days_since_shipping < 14) {
            return [
                'message' => 'Ordine in consegna. Dovrebbe arrivare a breve.',
                'days' => $days_since_shipping
            ];
        } else {
            return [
                'message' => 'Ordine spedito da più di 14 giorni. Se non hai ancora ricevuto l\'ordine, contattaci.',
                'days' => $days_since_shipping
            ];
        }
    }
}

