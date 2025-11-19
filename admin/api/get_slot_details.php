<?php
/**
 * API per caricare i dettagli completi di uno slot del calendario
 * Incluye prenotazioni, statistiche, tag, note e configurazioni
 */

require_once '../config.php';
require_once '../../src/db.php';
require_once '../models/BookingModel.php';
require_once '../models/CalendarModel.php';

header('Content-Type: application/json');

try {
    // Verifica parametri richiesti
    if (!isset($_GET['override_id'])) {
        throw new Exception('ID override mancante');
    }
    
    $override_id = intval($_GET['override_id']);
    
    // Carica dettagli dello slot
    $slot_details = CalendarModel::getSlotDetails($override_id);
    
    if (!$slot_details) {
        throw new Exception('Slot non trovato');
    }
    
    // Carica prenotazioni per questo slot
    $bookings = BookingModel::getBookingsBySlot($override_id);

    // Enrich: aggiungi rating utente per email (se presente in user_ratings)
    $emails = [];
    foreach ($bookings as $bk) {
        $email = $bk['guest_email'] ?? '';
        if (!empty($email)) { $emails[$email] = true; }
    }
    $ratingsMap = [];
    if (!empty($emails)) {
        $in = "'" . implode("','", array_map('db_escape', array_keys($emails))) . "'";
        $ratingRows = db_fetch_all("SELECT email, score FROM user_ratings WHERE email IN ($in)");
        foreach ($ratingRows as $r) { $ratingsMap[$r['email']] = (int)$r['score']; }
    }
    foreach ($bookings as &$bk) {
        $bk['rating_score'] = null;
        $em = $bk['guest_email'] ?? '';
        if ($em && isset($ratingsMap[$em])) { $bk['rating_score'] = $ratingsMap[$em]; }
    }
    unset($bk);
    
    // Calcola statistiche
    $stats = [
        'total_guests' => 0,
        'confirmed_guests' => 0,
        'pending_guests' => 0,
        'available_seats' => $slot_details['capacity']
    ];
    
    foreach ($bookings as $booking) {
        $stats['total_guests'] += $booking['guests_count'];
        
        if ($booking['status'] === 'confirmed') {
            $stats['confirmed_guests'] += $booking['guests_count'];
        } else {
            $stats['pending_guests'] += $booking['guests_count'];
        }
    }
    
    $stats['available_seats'] = max(0, $stats['available_seats'] - $stats['total_guests']);
    
    // Decodifica nota JSON per estrarre visibilità/notes/tags
    $noteRaw = $slot_details['note'] ?? '';
    $noteDecoded = json_decode($noteRaw, true);
    $notesText = '';
    $tagsText = '';
    $is_visible = 1;
    // Lo stato realtime è globale a livello evento: usa sempre events.accepts_realtime
    $accepts_realtime = isset($slot_details['event_accepts_realtime']) && (int)$slot_details['event_accepts_realtime'] ? 1 : 0;
    if (is_array($noteDecoded)) {
        $notesText = $noteDecoded['notes'] ?? '';
        $tagsText = $noteDecoded['tags'] ?? '';
        $is_visible = ($noteDecoded['status'] ?? 'active') === 'hidden' ? 0 : 1;
    } else {
        // Compatibile con vecchio schema: l'intera nota è testo note
        $notesText = $noteRaw;
        // visibilità e realtime di default
    }

    // Prepara risposta
    $response = [
        'success' => true,
        'slot' => [
            'id' => $slot_details['id'],
            'event_id' => $slot_details['event_id'],
            'event_title' => $slot_details['event_title'],
            'datetime' => $slot_details['date'] . ' ' . $slot_details['time'],
            'capacity' => $slot_details['capacity'],
            'is_visible' => $is_visible,
            'accepts_realtime' => $accepts_realtime,
            'tags' => $tagsText,
            'notes' => $notesText
        ],
        'bookings' => $bookings,
        'statistics' => $stats
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?> 