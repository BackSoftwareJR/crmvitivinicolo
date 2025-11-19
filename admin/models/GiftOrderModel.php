<?php
require_once __DIR__ . '/../config/database.php';

class GiftOrderModel {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Crea un nuovo ordine regalo
     */
    public function createOrder($orderData) {
        try {
            $sql = "INSERT INTO gift_orders (
                user_id, user_first_name, user_last_name, user_email,
                dedication, vintage, vintage_price, is_gift,
                gift_recipient_name, gift_recipient_surname,
                shipping_name, shipping_surname, shipping_address, shipping_address2,
                shipping_city, shipping_province, shipping_postal_code, shipping_phone,
                privacy_consent, terms_consent, motivation,
                stripe_payment_intent_id, total_amount
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $orderData['user_id'],
                $orderData['user_first_name'],
                $orderData['user_last_name'],
                $orderData['user_email'],
                $orderData['dedication'],
                $orderData['vintage'],
                $orderData['vintage_price'],
                $orderData['is_gift'],
                $orderData['gift_recipient_name'],
                $orderData['gift_recipient_surname'],
                $orderData['shipping_name'],
                $orderData['shipping_surname'],
                $orderData['shipping_address'],
                $orderData['shipping_address2'],
                $orderData['shipping_city'],
                $orderData['shipping_province'],
                $orderData['shipping_postal_code'],
                $orderData['shipping_phone'],
                $orderData['privacy_consent'],
                $orderData['terms_consent'],
                $orderData['motivation'],
                $orderData['stripe_payment_intent_id'],
                $orderData['total_amount']
            ]);
            
            if ($result) {
                return $this->db->lastInsertId();
            }
            return false;
            
        } catch (PDOException $e) {
            error_log("Errore creazione ordine regalo: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Ottiene tutti gli ordini con filtri
     */
    public function getOrders($filters = []) {
        try {
            $sql = "SELECT * FROM gift_orders WHERE 1=1";
            $params = [];
            
            if (!empty($filters['status'])) {
                $sql .= " AND order_status = ?";
                $params[] = $filters['status'];
            }
            
            if (!empty($filters['payment_status'])) {
                $sql .= " AND payment_status = ?";
                $params[] = $filters['payment_status'];
            }
            
            if (!empty($filters['date_from'])) {
                $sql .= " AND created_at >= ?";
                $params[] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $sql .= " AND created_at <= ?";
                $params[] = $filters['date_to'];
            }
            
            $sql .= " ORDER BY created_at DESC";
            
            if (!empty($filters['limit'])) {
                $sql .= " LIMIT " . (int)$filters['limit'];
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Errore recupero ordini: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Ottiene un ordine specifico
     */
    public function getOrderById($orderId) {
        try {
            $sql = "SELECT * FROM gift_orders WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$orderId]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Errore recupero ordine: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Aggiorna lo status di un ordine
     */
    public function updateOrderStatus($orderId, $status, $adminNotes = null) {
        try {
            $sql = "UPDATE gift_orders SET order_status = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute([$status, $adminNotes, $orderId]);
            
        } catch (PDOException $e) {
            error_log("Errore aggiornamento status ordine: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Aggiorna il payment status
     */
    public function updatePaymentStatus($orderId, $paymentStatus, $stripePaymentIntentId = null) {
        try {
            $sql = "UPDATE gift_orders SET payment_status = ?, stripe_payment_intent_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute([$paymentStatus, $stripePaymentIntentId, $orderId]);
            
        } catch (PDOException $e) {
            error_log("Errore aggiornamento payment status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Ottiene i prezzi delle annate
     */
    public function getVintagePrices() {
        try {
            $sql = "SELECT vintage, price FROM vintage_prices WHERE is_active = 1 ORDER BY vintage DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            $prices = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $prices[$row['vintage']] = $row['price'];
            }
            
            return $prices;
            
        } catch (PDOException $e) {
            error_log("Errore recupero prezzi annate: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Ottiene statistiche ordini
     */
    public function getOrderStats() {
        try {
            $sql = "SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
                SUM(CASE WHEN order_status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as total_revenue
                FROM gift_orders";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Errore statistiche ordini: " . $e->getMessage());
            return false;
        }
    }
}
