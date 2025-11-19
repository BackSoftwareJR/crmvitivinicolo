<?php
/**
 * API Endpoint - Remove Slot
 * Rimuove definitivamente uno slot dal calendario
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Gestione preflight OPTIONS per CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed'
    ]);
    exit;
}

require_once 'db_utils.php';

try {
    // Leggi e valida input JSON
    $input = validateJsonInput();

    $pdo = getPDOConnection();

    // Modalità estesa: elimina tutti gli override per un orario nel range selezionato
    if (!empty($input['delete_all_for_time'])) {
        $event_id = validateId($input['event_id'] ?? 0, 'ID evento');
        $time = trim($input['time'] ?? '');
        $date_range = trim($input['date_range'] ?? '');
        if ($time === '' || $date_range === '') {
            throw new Exception('Parametri mancanti: time e date_range sono obbligatori con delete_all_for_time');
        }

        // Parsing range date (allineato a schedule_event.php)
        $dates = null;
        if (strpos($date_range, ' to ') !== false) {
            $dates = explode(' to ', $date_range);
        } elseif (strpos($date_range, ' - ') !== false) {
            $dates = explode(' - ', $date_range);
        } elseif (strpos($date_range, ' al ') !== false) {
            $dates = explode(' al ', $date_range);
        } elseif (strpos($date_range, ' fino al ') !== false) {
            $dates = explode(' fino al ', $date_range);
        }
        if (!$dates || count($dates) !== 2) {
            throw new Exception("Range di date non valido: '$date_range'");
        }
        $start_str = trim($dates[0]);
        $end_str = trim($dates[1]);
        $formats = ['d/m/Y', 'd-m-Y', 'Y-m-d', 'd.m.Y', 'm/d/Y'];
        $start_date = null; $end_date = null;
        foreach ($formats as $fmt) {
            if (!$start_date) { $start_date = DateTime::createFromFormat($fmt, $start_str) ?: null; }
            if (!$end_date) { $end_date = DateTime::createFromFormat($fmt, $end_str) ?: null; }
        }
        if (!$start_date || !$end_date) {
            throw new Exception('Formato date non valido per date_range');
        }
        $start = $start_date->format('Y-m-d');
        $end = $end_date->format('Y-m-d');

        // Verifica assenza prenotazioni per sicurezza (se ce ne sono, blocca)
        $bookings_stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM experience_bookings WHERE event_id = ? AND DATE(booking_date) BETWEEN ? AND ? AND booking_time = ? AND status IN ('confirmed','pending')");
        $bookings_stmt->execute([$event_id, $start, $end, $time]);
        $b = $bookings_stmt->fetch(PDO::FETCH_ASSOC);
        if ($b && (int)$b['cnt'] > 0) {
            throw new Exception('Impossibile eliminare: ci sono prenotazioni attive per almeno uno degli slot nel periodo selezionato.');
        }

        // Elimina tutti gli override manual_booking per quell'orario nel range
        $stmt = $pdo->prepare("DELETE FROM calendar_overrides WHERE event_id = ? AND time = ? AND override_type = 'manual_booking' AND date BETWEEN ? AND ?");
        $stmt->execute([$event_id, $time, $start, $end]);
        $deleted = $stmt->rowCount();

        logApiOperation('remove_slot_range', [
            'event_id' => $event_id,
            'time' => $time,
            'start' => $start,
            'end' => $end,
            'deleted' => $deleted
        ]);

        sendJsonResponse(true, [
            'message' => 'Slot rimossi per l\'orario nel range selezionato',
            'deleted' => $deleted,
            'event_id' => $event_id,
            'time' => $time,
            'start' => $start,
            'end' => $end
        ]);
        exit;
    }

    // Legacy: elimina singolo override per ID
    $override_id = validateId($input['override_id'] ?? 0, 'ID override');

    // Verifica che l'override esista e ottieni informazioni per il log
    $check_stmt = $pdo->prepare("SELECT id, event_id, date, time FROM calendar_overrides WHERE id = ?");
    $check_stmt->execute([$override_id]);
    $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        throw new Exception('Slot non trovato nel database');
    }

    // Verifica prenotazioni esistenti
    $bookings_stmt = $pdo->prepare("SELECT COUNT(*) as booking_count FROM experience_bookings WHERE event_id = ? AND DATE(booking_date) = ? AND booking_time = ? AND status IN ('confirmed', 'pending')");
    $bookings_stmt->execute([$existing['event_id'], $existing['date'], $existing['time']]);
    $booking_info = $bookings_stmt->fetch(PDO::FETCH_ASSOC);
    if ($booking_info && $booking_info['booking_count'] > 0) {
        throw new Exception('Impossibile eliminare: ci sono ' . $booking_info['booking_count'] . ' prenotazioni attive per questo slot. Cancella prima le prenotazioni o nascondi il slot.');
    }

    // Rimuovi singolo override
    $delete_stmt = $pdo->prepare("DELETE FROM calendar_overrides WHERE id = ?");
    $result = $delete_stmt->execute([$override_id]);
    if (!$result || $delete_stmt->rowCount() === 0) {
        throw new Exception('Errore nell\'eliminazione dal database o nessun record eliminato');
    }

    logApiOperation('remove_slot', [
        'override_id' => $override_id,
        'event_id' => $existing['event_id'],
        'date' => $existing['date'],
        'time' => $existing['time']
    ]);

    sendJsonResponse(true, [
        'message' => 'Slot rimosso con successo dal calendario',
        'removed_override_id' => $override_id,
        'event_id' => $existing['event_id'],
        'date' => $existing['date'],
        'time' => $existing['time']
    ]);

} catch (Exception $e) {
    handleApiError($e, 'remove_slot');
} 