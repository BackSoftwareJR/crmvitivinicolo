<?php
/**
 * Subscription Box Model
 * 
 * Gestisce le singole box/rinnovi di un abbonamento
 * Ogni box ha il suo pagamento Stripe separato
 */

class SubscriptionBoxModel {
    
    /**
     * Genera un numero ordine univoco per la box
     * Formato: SUB-00001-BOX-001
     */
    public static function generateBoxOrderNumber($subscription_number, $box_number) {
        $box_number_padded = str_pad($box_number, 3, '0', STR_PAD_LEFT);
        return $subscription_number . '-BOX-' . $box_number_padded;
    }
    
    /**
     * Crea una nuova box per un abbonamento
     */
    public static function createBox($subscription_id, $data) {
        $conn = db_connect();
        
        // Ottieni abbonamento principale
        $subscription = db_fetch_assoc("SELECT * FROM subscriptions WHERE id = ? LIMIT 1", [$subscription_id], 'i');
        if (!$subscription) {
            return false;
        }
        
        // Calcola numero box (conta quante box esistono già per questo abbonamento)
        $count_sql = "SELECT COUNT(*) as count FROM subscription_boxes WHERE subscription_id = ?";
        $count_stmt = $conn->prepare($count_sql);
        $count_stmt->bind_param('i', $subscription_id);
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        $count_row = $count_result->fetch_assoc();
        $box_number = ($count_row['count'] ?? 0) + 1;
        $count_stmt->close();
        
        // Genera numero ordine box
        $box_order_number = self::generateBoxOrderNumber($subscription['subscription_number'], $box_number);
        
        // Prepara dati inserimento
        $insert_data = [
            'subscription_id' => $subscription_id,
            'box_number' => $box_number,
            'subscription_number' => $subscription['subscription_number'],
            'box_order_number' => $box_order_number,
            'price' => $data['price'] ?? ($subscription['type'] === 'box_6' ? 150.00 : 290.00),
            'type' => $data['type'] ?? $subscription['type'],
            'payment_status' => 'pending',
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Calcola data prevista consegna (circa 10 giorni lavorativi)
        $expected_delivery = date('Y-m-d', strtotime('+10 weekdays'));
        $insert_data['expected_delivery_date'] = $expected_delivery;
        
        return db_insert('subscription_boxes', $insert_data);
    }
    
    /**
     * Ottiene una box per ID
     */
    public static function getBoxById($box_id) {
        $conn = db_connect();
        $sql = "SELECT sb.*, s.user_id, s.type as subscription_type, s.status as subscription_status,
                       u.email, u.first_name, u.last_name
                FROM subscription_boxes sb
                JOIN subscriptions s ON sb.subscription_id = s.id
                JOIN users u ON s.user_id = u.id
                WHERE sb.id = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $box_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $box = $result->num_rows > 0 ? $result->fetch_assoc() : null;
        $stmt->close();
        return $box;
    }
    
    /**
     * Ottiene una box per numero ordine
     */
    public static function getBoxByOrderNumber($box_order_number) {
        $conn = db_connect();
        $sql = "SELECT sb.*, s.user_id, s.type as subscription_type, s.status as subscription_status,
                       u.email, u.first_name, u.last_name
                FROM subscription_boxes sb
                JOIN subscriptions s ON sb.subscription_id = s.id
                JOIN users u ON s.user_id = u.id
                WHERE sb.box_order_number = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $box_order_number);
        $stmt->execute();
        $result = $stmt->get_result();
        $box = $result->num_rows > 0 ? $result->fetch_assoc() : null;
        $stmt->close();
        return $box;
    }
    
    /**
     * Ottiene tutte le box di un abbonamento
     */
    public static function getBoxesBySubscriptionId($subscription_id) {
        $conn = db_connect();
        $sql = "SELECT * FROM subscription_boxes 
                WHERE subscription_id = ? 
                ORDER BY box_number ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $subscription_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $boxes = [];
        while ($row = $result->fetch_assoc()) {
            $boxes[] = $row;
        }
        $stmt->close();
        return $boxes;
    }
    
    /**
     * Aggiorna informazioni Stripe di una box
     */
    public static function updateStripeInfo($box_id, $stripe_session_id, $stripe_payment_intent_id = null) {
        $conn = db_connect();
        $sql = "UPDATE subscription_boxes 
                SET stripe_session_id = ?, 
                    stripe_payment_intent_id = ?,
                    updated_at = NOW()
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssi', $stripe_session_id, $stripe_payment_intent_id, $box_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    
    /**
     * Aggiorna stato pagamento di una box
     */
    public static function updatePaymentStatus($box_id, $payment_status, $stripe_charge_id = null, $payment_date = null) {
        $conn = db_connect();
        $sql = "UPDATE subscription_boxes 
                SET payment_status = ?,
                    stripe_charge_id = ?,
                    payment_date = ?,
                    updated_at = NOW()
                WHERE id = ?";
        $payment_date = $payment_date ?: date('Y-m-d H:i:s');
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssi', $payment_status, $stripe_charge_id, $payment_date, $box_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    
    /**
     * Aggiorna stato di una box
     */
    public static function updateStatus($box_id, $status) {
        $conn = db_connect();
        $sql = "UPDATE subscription_boxes 
                SET status = ?,
                    updated_at = NOW()
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $status, $box_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    
    /**
     * Aggiorna stato e payment status di una box
     */
    public static function updateBoxStatus($box_id, $status, $payment_status, $notes = null) {
        $conn = db_connect();
        $sql = "UPDATE subscription_boxes 
                SET status = ?,
                    payment_status = ?,
                    notes = ?,
                    updated_at = NOW()
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssi', $status, $payment_status, $notes, $box_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    
    /**
     * Aggiunge informazioni di spedizione
     */
    public static function addShippingInfo($box_id, $tracking_number = null, $carrier = null) {
        $conn = db_connect();
        $sql = "UPDATE subscription_boxes 
                SET tracking_number = ?,
                    carrier = ?,
                    shipping_date = NOW(),
                    status = 'shipped',
                    updated_at = NOW()
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssi', $tracking_number, $carrier, $box_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    
    /**
     * Cerca box con filtri
     */
    public static function searchBoxes($filters = []) {
        $conn = db_connect();
        $sql = "SELECT sb.*, s.user_id, s.type as subscription_type,
                       u.email, u.first_name, u.last_name
                FROM subscription_boxes sb
                JOIN subscriptions s ON sb.subscription_id = s.id
                JOIN users u ON s.user_id = u.id
                WHERE 1=1";
        
        $params = [];
        $types = '';
        
        if (!empty($filters['subscription_id'])) {
            $sql .= " AND sb.subscription_id = ?";
            $params[] = (int)$filters['subscription_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['payment_status'])) {
            $sql .= " AND sb.payment_status = ?";
            $params[] = $filters['payment_status'];
            $types .= 's';
        }
        
        if (!empty($filters['status'])) {
            $sql .= " AND sb.status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $sql .= " AND (sb.box_order_number LIKE ? OR sb.subscription_number LIKE ? OR u.email LIKE ?)";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= 'sss';
        }
        
        $sql .= " ORDER BY sb.created_at DESC";
        
        if (!empty($params)) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            $boxes = [];
            while ($row = $result->fetch_assoc()) {
                $boxes[] = $row;
            }
            $stmt->close();
            return $boxes;
        } else {
            $result = $conn->query($sql);
            $boxes = [];
            while ($row = $result->fetch_assoc()) {
                $boxes[] = $row;
            }
            return $boxes;
        }
    }
}

