<?php
/**
 * Gift Card Manager
 * 
 * Gestisce l'utilizzo e il tracking delle gift card
 */

class GiftCardManager {
    
    /**
     * Utilizza una gift card per una prenotazione (conferma prenotazione temporanea)
     * 
     * @param string $gift_card_code Codice della gift card
     * @param int $booking_id ID della prenotazione
     * @param float $amount_to_use Importo da utilizzare
     * @param string $description Descrizione dell'utilizzo
     * @param string $session_id Session ID per identificare la prenotazione temporanea
     * @return array Risultato dell'operazione
     */
    public static function useGiftCard($gift_card_code, $booking_id, $amount_to_use, $description = '', $session_id = '') {
        try {
            // Start transaction
            db_query("START TRANSACTION");
            
            // Clean expired reservations
            db_query("DELETE FROM gift_card_reservations WHERE expires_at < NOW()");
            
            // Get gift card
            $gift_card = db_fetch_assoc("
                SELECT * FROM gift_cards 
                WHERE code = '" . db_escape($gift_card_code) . "' 
                AND payment_status = 'paid' 
                AND status = 'active'
                FOR UPDATE
            ");
            
            // Remove the temporary reservation for this session
            if ($session_id) {
                db_query("DELETE FROM gift_card_reservations 
                         WHERE gift_card_id = " . $gift_card['id'] . " 
                         AND session_id = '" . db_escape($session_id) . "'");
            }
            
            if (!$gift_card) {
                throw new Exception('Gift card non trovata o non valida');
            }
            
            // Check remaining balance
            if ($gift_card['remaining_balance'] < $amount_to_use) {
                throw new Exception('Credito insufficiente sulla gift card');
            }
            
            // Record usage
            $usage_data = [
                'gift_card_id' => $gift_card['id'],
                'booking_id' => $booking_id,
                'amount_used' => $amount_to_use,
                'usage_type' => 'booking',
                'usage_description' => $description ?: "Utilizzo per prenotazione #$booking_id"
            ];
            
            $usage_id = db_insert('gift_card_usage', $usage_data);
            
            if (!$usage_id) {
                throw new Exception('Errore durante la registrazione dell\'utilizzo');
            }
            
            // Get updated gift card data (trigger will have updated the balance)
            $updated_gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE id = " . $gift_card['id']);
            
            // Commit transaction
            db_query("COMMIT");
            
            // Check if there's remaining balance and send notification
            $remaining_balance = $updated_gift_card['remaining_balance'];
            
            if ($remaining_balance > 0) {
                // Send email notification about remaining balance
                self::sendRemainingBalanceNotification($updated_gift_card, $booking_id);
            }
            
            return [
                'success' => true,
                'amount_used' => $amount_to_use,
                'remaining_balance' => $remaining_balance,
                'gift_card_id' => $gift_card['id'],
                'usage_id' => $usage_id
            ];
            
        } catch (Exception $e) {
            // Rollback transaction
            db_query("ROLLBACK");
            
            error_log("Gift Card Usage Error: " . $e->getMessage());
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Invia notifica email per credito rimanente
     */
    private static function sendRemainingBalanceNotification($gift_card, $booking_id) {
        try {
            require_once BASEPATH . '/src/email/EmailManager.php';
            
            $emailManager = new EmailManager();
            
            $email_data = [
                'buyer_name' => $gift_card['buyer_name'],
                'gift_card_code' => $gift_card['code'],
                'remaining_balance' => number_format($gift_card['remaining_balance'], 2, ',', '.'),
                'used_amount' => number_format($gift_card['used_amount'], 2, ',', '.'),
                'original_amount' => number_format($gift_card['amount'], 2, ',', '.'),
                'booking_id' => $booking_id,
                'expiry_date' => date('d/m/Y', strtotime($gift_card['expiry_date']))
            ];
            
            $success = $emailManager->send(
                $gift_card['buyer_email'],
                'Credito rimanente Gift Card Josetta Saffirio',
                'gift_card_remaining_balance',
                $email_data
            );
            
            if ($success) {
                error_log("Remaining balance notification sent for gift card: " . $gift_card['code']);
            } else {
                error_log("Failed to send remaining balance notification for gift card: " . $gift_card['code']);
            }
            
        } catch (Exception $e) {
            error_log("Error sending remaining balance notification: " . $e->getMessage());
        }
    }
    
    /**
     * Ottiene tutte le gift card con filtri
     */
    public static function getGiftCards($filters = []) {
        $where_conditions = [];
        $params = [];
        
        if (!empty($filters['status'])) {
            $where_conditions[] = "status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['payment_status'])) {
            $where_conditions[] = "payment_status = ?";
            $params[] = $filters['payment_status'];
        }
        
        if (!empty($filters['buyer_email'])) {
            $where_conditions[] = "buyer_email LIKE ?";
            $params[] = '%' . $filters['buyer_email'] . '%';
        }
        
        if (!empty($filters['code'])) {
            $where_conditions[] = "code LIKE ?";
            $params[] = '%' . $filters['code'] . '%';
        }
        
        if (isset($filters['has_balance']) && $filters['has_balance']) {
            $where_conditions[] = "remaining_balance > 0";
        }
        
        if (isset($filters['expired']) && $filters['expired']) {
            $where_conditions[] = "expiry_date < CURDATE()";
        }
        
        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
        
        $sql = "SELECT * FROM gift_cards $where_clause ORDER BY created_at DESC";
        
        if (!empty($params)) {
            $types = str_repeat('s', count($params));
            $stmt = db_prepared_query($sql, $types, $params);
            if ($stmt) {
                $result = $stmt->get_result();
                $gift_cards = [];
                while ($row = $result->fetch_assoc()) {
                    $gift_cards[] = $row;
                }
                return $gift_cards;
            }
            return [];
        } else {
            return db_fetch_all($sql);
        }
    }
    
    /**
     * Ottiene l'utilizzo di una gift card
     */
    public static function getGiftCardUsage($gift_card_id) {
        $sql = "SELECT gcu.*, eb.booking_number, eb.booking_date, eb.booking_time, e.title as experience_title
                FROM gift_card_usage gcu
                LEFT JOIN experience_bookings eb ON gcu.booking_id = eb.id
                LEFT JOIN events e ON eb.event_id = e.id
                WHERE gcu.gift_card_id = " . (int)$gift_card_id . "
                ORDER BY gcu.used_at DESC";
        
        return db_fetch_all($sql);
    }
    
    /**
     * Verifica se una gift card è valida per l'utilizzo
     */
    public static function validateGiftCard($code) {
        $gift_card = db_fetch_assoc("
            SELECT * FROM gift_cards 
            WHERE code = '" . db_escape($code) . "' 
            AND payment_status = 'paid' 
            AND status = 'active' 
            AND expiry_date >= CURDATE() 
            AND remaining_balance > 0
        ");
        
        return $gift_card ?: false;
    }
}
?>
