<?php
/**
 * Cron: invia email di follow-up 48h dopo l'esperienza
 * Se l'evento ha il flag "send_followup_email" abilitato
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/EmailManager.php';

// Finestra: invia per prenotazioni terminate tra X e X+1 ore fa (tolleranza cron)
$defaultHours = 48;

$sql = "
  SELECT eb.*, e.title AS event_title, e.location AS event_location, e.languages,
         e.send_followup_email, e.followup_hours_after
  FROM experience_bookings eb
  JOIN events e ON e.id = eb.event_id
  WHERE eb.status = 'confirmed'
    AND e.send_followup_email = 1
    AND eb.guest_email IS NOT NULL AND eb.guest_email <> ''
    AND (
      (
        (e.followup_hours_after IS NULL OR e.followup_hours_after = 0)
        AND CONCAT(eb.booking_date, ' ', eb.booking_time) BETWEEN DATE_SUB(NOW(), INTERVAL ($defaultHours + 1) HOUR) AND DATE_SUB(NOW(), INTERVAL $defaultHours HOUR)
      )
      OR (
        e.followup_hours_after > 0
        AND CONCAT(eb.booking_date, ' ', eb.booking_time) BETWEEN DATE_SUB(NOW(), INTERVAL (e.followup_hours_after + 1) HOUR) AND DATE_SUB(NOW(), INTERVAL e.followup_hours_after HOUR)
      )
    )
    AND (eb.followup_sent_at IS NULL OR eb.followup_sent_at = '0000-00-00 00:00:00')
";

$rows = db_fetch_all($sql) ?: [];

if (empty($rows)) {
    echo "No follow-ups to send\n";
    exit(0);
}

$emailMgr = new EmailManager();
$sent = 0; $failed = 0;

foreach ($rows as $b) {
    $data = [
        'user_name' => trim(($b['guest_name'] ?? '') . ' ' . ($b['guest_surname'] ?? '')),
        'user_email' => $b['guest_email'],
        'experience_title' => $b['experience_title'] ?? ($b['event_title'] ?? ''),
        'language' => $b['language'] ?? '',
        'selected_language' => $b['selected_language'] ?? ''
    ];

    $res = $emailMgr->sendBookingFollowUpEmail($data['user_email'], $data);
    if (is_array($res) && ($res['success'] ?? false)) {
        db_update('experience_bookings', [ 'followup_sent_at' => date('Y-m-d H:i:s') ], 'id = ?', 'i', [ (int)$b['id'] ]);
        $sent++;
    } else {
        $failed++;
    }
}

echo "Follow-ups sent: $sent, failed: $failed\n";
exit(0);
?>


