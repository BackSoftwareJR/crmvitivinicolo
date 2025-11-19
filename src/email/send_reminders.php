<?php
/**
 * Cron: invia email di promemoria 24h prima dell'esperienza
 * Se l'evento ha il flag "send_reminder_email" abilitato
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/EmailManager.php';

// Finestra: invia per prenotazioni il cui start è tra X e X+1 ore (tolleranza cron)
// Predefinito 24h (compatibilità); se l'evento specifica reminder_hours_before, verrà rispettato nella query
$defaultHours = 24;
$windowStart = date('Y-m-d H:i:s', strtotime('+' . $defaultHours . ' hours'));
$windowEnd   = date('Y-m-d H:i:s', strtotime('+' . ($defaultHours + 1) . ' hours'));

// Seleziona prenotazioni confermate con email non inviata e evento con flag attivo
$sql = "
  SELECT eb.*, e.title AS event_title, e.location AS event_location, e.languages,
         e.send_reminder_email, e.reminder_hours_before
  FROM experience_bookings eb
  JOIN events e ON e.id = eb.event_id
  WHERE eb.status = 'confirmed'
    AND e.send_reminder_email = 1
    AND eb.guest_email IS NOT NULL AND eb.guest_email <> ''
    AND (
      (
        (e.reminder_hours_before IS NULL OR e.reminder_hours_before = 0)
        AND CONCAT(eb.booking_date, ' ', eb.booking_time) BETWEEN '$windowStart' AND '$windowEnd'
      )
      OR (
        e.reminder_hours_before > 0
        AND CONCAT(eb.booking_date, ' ', eb.booking_time) BETWEEN DATE_ADD(NOW(), INTERVAL e.reminder_hours_before HOUR) AND DATE_ADD(NOW(), INTERVAL (e.reminder_hours_before + 1) HOUR)
      )
    )
    AND (eb.reminder_sent_at IS NULL OR eb.reminder_sent_at = '0000-00-00 00:00:00')
";

$rows = db_fetch_all($sql) ?: [];

if (empty($rows)) {
    echo "No reminders to send in window $windowStart..$windowEnd\n";
    exit(0);
}

$emailMgr = new EmailManager();
$sent = 0; $failed = 0;

foreach ($rows as $b) {
    $data = [
        'user_name' => trim(($b['guest_name'] ?? '') . ' ' . ($b['guest_surname'] ?? '')),
        'user_email' => $b['guest_email'],
        'event_title' => $b['event_title'] ?? '',
        'booking_date' => date('d/m/Y', strtotime($b['booking_date'])),
        'booking_time' => $b['booking_time'] ?? '',
        'event_time' => $b['booking_time'] ?? '',
        'guests_count' => (int)($b['guests_count'] ?? 0),
        'language' => $b['language'] ?? '',
        'selected_language' => $b['selected_language'] ?? ''
    ];

    $res = $emailMgr->sendBookingReminderEmail($data['user_email'], $data);
    if (is_array($res) && ($res['success'] ?? false)) {
        db_update('experience_bookings', [ 'reminder_sent_at' => date('Y-m-d H:i:s') ], 'id = ?', 'i', [ (int)$b['id'] ]);
        $sent++;
    } else {
        $failed++;
    }
}

echo "Reminders sent: $sent, failed: $failed\n";
exit(0);
?>


