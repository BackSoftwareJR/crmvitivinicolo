<?php
require_once '../config.php';
require_once '../../src/db.php';

header('Content-Type: application/json');

if (session_status() == PHP_SESSION_NONE) {
  session_name(SESSION_NAME);
  session_start();
}
if (!isset($_SESSION['cantina_user_id'])) {
  http_response_code(401);
  echo json_encode(['success' => false, 'error' => 'Non autorizzato']);
  exit;
}

try {
  $event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
  if ($event_id <= 0) throw new Exception('event_id mancante');
  $row = db_fetch_assoc("SELECT id, price, baby_price, child_price, teen_price, max_guests, min_guests, price_type FROM events WHERE id = $event_id LIMIT 1");
  if (!$row) throw new Exception('Evento non trovato');
  echo json_encode(['success' => true, 'event' => $row]);
} catch (Exception $e) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

