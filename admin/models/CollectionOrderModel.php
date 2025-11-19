<?php
/**
 * Collection Order Model
 * 
 * Gestisce gli ordini della collezione vini con preautorizzazione Stripe
 * 
 * @version 1.0
 */

if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__, 2));
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
} else {
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
}

class CollectionOrderModel {
    
    /**
     * Genera un numero ordine univoco
     * 
     * @return string Numero ordine (es. COL2024001)
     */
    public static function generateOrderNumber() {
        $year = date('Y');
        $prefix = 'COL' . $year;
        
        // Trova l'ultimo ordine dell'anno
        $sql = "SELECT order_number FROM collection_orders 
                WHERE order_number LIKE ? 
                ORDER BY order_number DESC LIMIT 1";
        $pattern = $prefix . '%';
        $last_order = db_fetch_assoc($sql, [$pattern], 's');
        
        if ($last_order) {
            $last_number = (int) substr($last_order['order_number'], -3);
            $new_number = $last_number + 1;
        } else {
            $new_number = 1;
        }
        
        return $prefix . str_pad($new_number, 3, '0', STR_PAD_LEFT);
    }
    
    /**
     * Crea un nuovo ordine collezione
     * 
     * @param int $user_id ID utente
     * @param int $wine_id ID vino
     * @param int $quantity Quantità
     * @param array $order_data Dati aggiuntivi
     * @return int|false ID ordine o false
     */
    public static function createOrder($user_id, $wine_id, $quantity, $order_data = []) {
        // Verifica disponibilità vino
        $wine = db_fetch_assoc("SELECT * FROM wine_collection WHERE id = ?", [$wine_id], 'i');
        if (!$wine || $wine['is_active'] != 1) {
            return false;
        }
        
        if ($wine['available_bottles'] < $quantity) {
            return false;
        }
        
        // Calcola importi
        $unit_price = $wine['member_price'];
        $total_amount = $unit_price * $quantity;
        $shipping_cost = $order_data['shipping_cost'] ?? 0.00;
        $final_amount = $total_amount + $shipping_cost;
        
        // Genera numero ordine
        $order_number = self::generateOrderNumber();
        
        // Prepara shipping_address (può essere array, JSON string o null)
        $shipping_address = $order_data['shipping_address'] ?? null;
        if (is_array($shipping_address)) {
            $shipping_address = json_encode($shipping_address);
        }
        $shipping_address = $shipping_address !== null ? (string)$shipping_address : null;
        
        // Prepara customer_notes
        $customer_notes = isset($order_data['customer_notes']) && $order_data['customer_notes'] !== '' 
            ? (string)$order_data['customer_notes'] 
            : null;
        
        // Inizia transazione
        if (!db_begin_transaction()) {
            error_log('CollectionOrderModel::createOrder - Errore nell\'avvio della transazione');
            return false;
        }
        
        try {
            // Prepara dati ordine per db_insert (come per le esperienze)
            $order_insert_data = [
                'order_number' => $order_number,
                'user_id' => $user_id,
                'wine_id' => $wine_id,
                'quantity' => $quantity,
                'unit_price' => $unit_price,
                'total_amount' => $total_amount,
                'shipping_cost' => $shipping_cost,
                'final_amount' => $final_amount,
                'shipping_address' => $shipping_address,
                'customer_notes' => $customer_notes,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Crea ordine usando db_insert (gestisce automaticamente i tipi)
            $order_id = db_insert('collection_orders', $order_insert_data);
            
            if (!$order_id) {
                throw new Exception('Errore nella creazione dell\'ordine');
            }
            
            // Crea item ordine
            $item_insert_data = [
                'order_id' => $order_id,
                'wine_id' => $wine_id,
                'quantity' => $quantity,
                'unit_price' => $unit_price,
                'subtotal' => $total_amount,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $item_id = db_insert('collection_order_items', $item_insert_data);
            
            if (!$item_id) {
                throw new Exception('Errore nella creazione dell\'item ordine');
            }
            
            // Commit transazione
            if (!db_commit()) {
                throw new Exception('Errore nel commit della transazione');
            }
            
            return $order_id;
            
        } catch (Exception $e) {
            db_rollback();
            error_log('CollectionOrderModel::createOrder - Errore: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Ottiene un ordine per ID
     * 
     * @param int $order_id ID ordine
     * @return array|null Dati ordine
     */
    public static function getOrderById($order_id) {
        $sql = "SELECT co.*, 
                       u.first_name, u.last_name, u.email,
                       wc.name as wine_name, wc.vintage, wc.format, wc.image_path
                FROM collection_orders co
                LEFT JOIN users u ON co.user_id = u.id
                LEFT JOIN wine_collection wc ON co.wine_id = wc.id
                WHERE co.id = ?";
        
        return db_fetch_assoc($sql, [$order_id], 'i');
    }
    
    /**
     * Ottiene un ordine per numero ordine
     * 
     * @param string $order_number Numero ordine
     * @return array|null Dati ordine
     */
    public static function getOrderByNumber($order_number) {
        $sql = "SELECT co.*, 
                       u.first_name, u.last_name, u.email,
                       wc.name as wine_name, wc.vintage, wc.format, wc.image_path
                FROM collection_orders co
                LEFT JOIN users u ON co.user_id = u.id
                LEFT JOIN wine_collection wc ON co.wine_id = wc.id
                WHERE co.order_number = ?";
        
        return db_fetch_assoc($sql, [$order_number], 's');
    }
    
    /**
     * Ottiene tutti gli ordini con filtri
     * 
     * @param array $filters Filtri opzionali
     * @return array Array di ordini
     */
    public static function getAllOrders($filters = []) {
        $sql = "SELECT co.*, 
                       u.first_name, u.last_name, u.email,
                       wc.name as wine_name, wc.vintage, wc.format, wc.image_path
                FROM collection_orders co
                LEFT JOIN users u ON co.user_id = u.id
                LEFT JOIN wine_collection wc ON co.wine_id = wc.id
                WHERE 1=1";
        
        $params = [];
        $types = '';
        
        if (!empty($filters['status'])) {
            $sql .= " AND co.status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['payment_status'])) {
            $sql .= " AND co.payment_status = ?";
            $params[] = $filters['payment_status'];
            $types .= 's';
        }
        
        if (!empty($filters['user_id'])) {
            $sql .= " AND co.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (co.order_number LIKE ? OR u.email LIKE ? OR wc.name LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'sss';
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND co.created_at >= ?";
            $params[] = $filters['date_from'];
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND co.created_at <= ?";
            $params[] = $filters['date_to'];
            $types .= 's';
        }
        
        $sql .= " ORDER BY co.created_at DESC";
        
        return db_fetch_all($sql, $params, $types);
    }
    
    /**
     * Aggiorna lo stato di un ordine
     * 
     * @param int $order_id ID ordine
     * @param string $status Nuovo stato
     * @param int|null $approved_by ID utente che approva
     * @return bool Successo
     */
    public static function updateOrderStatus($order_id, $status, $approved_by = null) {
        $sql = "UPDATE collection_orders SET status = ?, updated_at = NOW()";
        $params = [$status];
        $types = 's';
        
        if ($status === 'approved' && $approved_by) {
            $sql .= ", approved_at = NOW(), approved_by = ?";
            $params[] = $approved_by;
            $types .= 'i';
        }
        
        if ($status === 'rejected') {
            $sql .= ", approved_at = NULL, approved_by = NULL";
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $order_id;
        $types .= 'i';
        
        $stmt = db_prepared_query($sql, $types, $params);
        return $stmt && $stmt->affected_rows > 0;
    }
    
    /**
     * Aggiorna lo stato pagamento
     * 
     * @param int $order_id ID ordine
     * @param string $payment_status Nuovo stato pagamento
     * @param string|null $stripe_charge_id ID Stripe
     * @return bool Successo
     */
    public static function updatePaymentStatus($order_id, $payment_status, $stripe_charge_id = null) {
        $sql = "UPDATE collection_orders SET payment_status = ?, updated_at = NOW()";
        $params = [$payment_status];
        $types = 's';
        
        if ($stripe_charge_id) {
            $sql .= ", stripe_charge_id = ?";
            $params[] = $stripe_charge_id;
            $types .= 's';
        }
        
        if ($payment_status === 'paid') {
            $sql .= ", payment_date = NOW()";
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $order_id;
        $types .= 'i';
        
        $stmt = db_prepared_query($sql, $types, $params);
        return $stmt && $stmt->affected_rows > 0;
    }
    
    /**
     * Aggiorna informazioni Stripe
     * 
     * @param int $order_id ID ordine
     * @param string $stripe_session_id ID sessione Stripe
     * @param string|null $stripe_charge_id ID PaymentIntent
     * @param string|null $payment_method Metodo pagamento
     * @return bool Successo
     */
    public static function updateStripeInfo($order_id, $stripe_session_id, $stripe_charge_id = null, $payment_method = null) {
        $sql = "UPDATE collection_orders SET stripe_session_id = ?, updated_at = NOW()";
        $params = [$stripe_session_id];
        $types = 's';
        
        if ($stripe_charge_id) {
            $sql .= ", stripe_charge_id = ?";
            $params[] = $stripe_charge_id;
            $types .= 's';
        }
        
        if ($payment_method) {
            $sql .= ", payment_method = ?";
            $params[] = $payment_method;
            $types .= 's';
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $order_id;
        $types .= 'i';
        
        $stmt = db_prepared_query($sql, $types, $params);
        return $stmt && $stmt->affected_rows > 0;
    }
    
    /**
     * Aggiorna informazioni spedizione
     * 
     * @param int $order_id ID ordine
     * @param string|null $tracking_url URL tracking
     * @return bool Successo
     */
    public static function updateShippingInfo($order_id, $tracking_url = null) {
        $sql = "UPDATE collection_orders 
                SET tracking_url = ?, shipped_at = NOW(), status = 'shipped', updated_at = NOW() 
                WHERE id = ?";
        
        // Converti null in stringa vuota per MySQL
        $tracking_url = $tracking_url !== null ? (string)$tracking_url : '';
        
        $stmt = db_prepared_query($sql, 'si', [$tracking_url, $order_id]);
        return $stmt && $stmt->affected_rows > 0;
    }
    
    /**
     * Ottiene statistiche ordini
     * 
     * @return array Statistiche
     */
    public static function getStats() {
        return [
            'total' => db_fetch_assoc("SELECT COUNT(*) as count FROM collection_orders")['count'] ?? 0,
            'pending' => db_fetch_assoc("SELECT COUNT(*) as count FROM collection_orders WHERE status = 'pending'")['count'] ?? 0,
            'approved' => db_fetch_assoc("SELECT COUNT(*) as count FROM collection_orders WHERE status = 'approved'")['count'] ?? 0,
            'preauthorized' => db_fetch_assoc("SELECT COUNT(*) as count FROM collection_orders WHERE payment_status = 'preauthorized'")['count'] ?? 0,
            'paid' => db_fetch_assoc("SELECT COUNT(*) as count FROM collection_orders WHERE payment_status = 'paid'")['count'] ?? 0,
            'shipped' => db_fetch_assoc("SELECT COUNT(*) as count FROM collection_orders WHERE status = 'shipped'")['count'] ?? 0,
        ];
    }
}

