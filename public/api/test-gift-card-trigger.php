<?php
/**
 * Script di test per verificare se il trigger funziona correttamente
 * 
 * USO: Chiama questo script con ?gift_card_code=GC2025484839&booking_id=86
 */

define('BASEPATH', dirname(dirname(__DIR__)));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

header('Content-Type: application/json');

$gift_card_code = $_GET['gift_card_code'] ?? null;
$booking_id = $_GET['booking_id'] ?? null;

if (!$gift_card_code) {
    echo json_encode(['error' => 'gift_card_code mancante']);
    exit;
}

try {
    // 1. Recupera la gift card
    $gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE code = '" . db_escape($gift_card_code) . "' LIMIT 1");
    
    if (!$gift_card) {
        echo json_encode(['error' => 'Gift card non trovata']);
        exit;
    }
    
    $result = [
        'gift_card' => [
            'id' => $gift_card['id'],
            'code' => $gift_card['code'],
            'amount' => $gift_card['amount'],
            'remaining_balance' => $gift_card['remaining_balance'],
            'used_amount' => $gift_card['used_amount'],
            'usage_count' => $gift_card['usage_count'],
            'status' => $gift_card['status']
        ],
        'usage_records' => [],
        'trigger_info' => []
    ];
    
    // 2. Verifica i record di utilizzo
    $usage_records = db_fetch_all("
        SELECT 
            gcu.*,
            COALESCE(eb.booking_number, feb.booking_number) as booking_number
        FROM 
            gift_card_usage gcu
        LEFT JOIN 
            experience_bookings eb ON gcu.booking_id = eb.id
        LEFT JOIN 
            failed_experience_bookings feb ON gcu.booking_id = feb.id
        WHERE 
            gcu.gift_card_id = " . (int)$gift_card['id'] . "
        ORDER BY 
            gcu.used_at DESC
        LIMIT 10
    ");
    
    if ($usage_records) {
        foreach ($usage_records as $usage) {
            $result['usage_records'][] = [
                'id' => $usage['id'],
                'booking_id' => $usage['booking_id'],
                'booking_number' => $usage['booking_number'],
                'amount_used' => $usage['amount_used'],
                'usage_description' => $usage['usage_description'],
                'used_at' => $usage['used_at']
            ];
        }
    }
    
    // 3. Verifica il trigger
    $trigger_info = db_fetch_assoc("
        SELECT 
            TRIGGER_NAME,
            EVENT_MANIPULATION,
            EVENT_OBJECT_TABLE,
            ACTION_TIMING,
            ACTION_STATEMENT
        FROM 
            INFORMATION_SCHEMA.TRIGGERS
        WHERE 
            TRIGGER_SCHEMA = DATABASE()
            AND TRIGGER_NAME = 'update_gift_card_balance_after_usage'
    ");
    
    if ($trigger_info) {
        $result['trigger_info'] = [
            'name' => $trigger_info['TRIGGER_NAME'],
            'event' => $trigger_info['EVENT_MANIPULATION'],
            'table' => $trigger_info['EVENT_OBJECT_TABLE'],
            'timing' => $trigger_info['ACTION_TIMING'],
            'statement' => substr($trigger_info['ACTION_STATEMENT'], 0, 500) . '...' // Tronca per leggibilità
        ];
    }
    
    // 4. Calcola il totale utilizzato dai record
    $total_used_from_records = db_fetch_assoc("
        SELECT 
            COALESCE(SUM(amount_used), 0) as total_used,
            COUNT(*) as count
        FROM 
            gift_card_usage
        WHERE 
            gift_card_id = " . (int)$gift_card['id'] . "
    ");
    
    $result['calculated_values'] = [
        'total_used_from_records' => (float)$total_used_from_records['total_used'],
        'usage_count_from_records' => (int)$total_used_from_records['count'],
        'expected_remaining_balance' => (float)$gift_card['amount'] - (float)$total_used_from_records['total_used'],
        'actual_remaining_balance' => (float)$gift_card['remaining_balance'],
        'difference' => (float)$gift_card['remaining_balance'] - ((float)$gift_card['amount'] - (float)$total_used_from_records['total_used'])
    ];
    
    // 5. Se c'è un booking_id, verifica se esiste un record di utilizzo per quella prenotazione
    if ($booking_id) {
        $booking_usage = db_fetch_assoc("
            SELECT 
                gcu.*,
                COALESCE(eb.booking_number, feb.booking_number) as booking_number
            FROM 
                gift_card_usage gcu
            LEFT JOIN 
                experience_bookings eb ON gcu.booking_id = eb.id
            LEFT JOIN 
                failed_experience_bookings feb ON gcu.booking_id = feb.id
            WHERE 
                gcu.gift_card_id = " . (int)$gift_card['id'] . "
                AND gcu.booking_id = " . (int)$booking_id . "
            LIMIT 1
        ");
        
        if ($booking_usage) {
            $result['booking_usage'] = [
                'found' => true,
                'id' => $booking_usage['id'],
                'booking_id' => $booking_usage['booking_id'],
                'booking_number' => $booking_usage['booking_number'],
                'amount_used' => $booking_usage['amount_used'],
                'usage_description' => $booking_usage['usage_description'],
                'used_at' => $booking_usage['used_at']
            ];
        } else {
            $result['booking_usage'] = [
                'found' => false,
                'message' => 'Nessun record di utilizzo trovato per questo booking_id'
            ];
        }
    }
    
    echo json_encode($result, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

