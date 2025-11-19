<?php
/**
 * API User Rating
 * - GET action=summary&email=... → profilo utente, rating corrente, ordini e esperienze
 * - POST { action: 'save', email, score, notes } → salva/aggiorna rating
 */

require_once '../config.php';
require_once '../../src/db.php';

header('Content-Type: application/json');

// Inizializza sessione e verifica auth admin cantina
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
  $method = $_SERVER['REQUEST_METHOD'];
  if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
    if ($action === 'summary') {
      $email = trim($_GET['email'] ?? '');
      $event_id_filter = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
      if ($email === '') throw new Exception('Email mancante');

      // Profilo utente
      $profile = db_fetch_assoc("SELECT id, email, first_name, last_name FROM users WHERE email = '" . db_escape($email) . "'");

      // Rating corrente
      $rating = db_fetch_assoc("SELECT email, score, notes, updated_at FROM user_ratings WHERE email = '" . db_escape($email) . "'");

      // Ordini/esperienze (prenotazioni)
      $ordersSql = "SELECT COUNT(*) AS cnt FROM experience_bookings WHERE guest_email = '" . db_escape($email) . "'";
      $orders = db_fetch_assoc($ordersSql);
      $expSql = "SELECT eb.id AS booking_id, eb.id AS id, eb.event_id, e.title, eb.booking_date, eb.booking_time,
                         eb.status, eb.guests_count, eb.guests_count AS guests, eb.admin_note,
                         co.note AS override_note
                 FROM experience_bookings eb
                 JOIN events e ON e.id = eb.event_id
                 LEFT JOIN calendar_overrides co
                   ON co.event_id = eb.event_id
                  AND co.date = eb.booking_date
                  AND co.time = eb.booking_time
                 WHERE eb.guest_email = '" . db_escape($email) . "'
                 ORDER BY eb.booking_date DESC, eb.booking_time DESC
                 LIMIT 50";
      $experiences = db_fetch_all($expSql) ?: [];
      // Enrich: slot_note from override_note JSON and activity_status
      $nowTs = time();
      foreach ($experiences as &$exp) {
        // slot_note from override_note JSON (key 'notes') or raw text
        $slotNote = '';
        if (!empty($exp['override_note'])) {
          $decoded = json_decode($exp['override_note'], true);
          if (is_array($decoded) && isset($decoded['notes'])) {
            $slotNote = (string)$decoded['notes'];
          } else {
            $slotNote = $exp['override_note'];
          }
        }
        $exp['slot_note'] = $slotNote;
        // activity status
        $dtStr = $exp['booking_date'] . ' ' . ($exp['booking_time'] ?: '00:00:00');
        $expTs = strtotime($dtStr);
        $exp['activity_status'] = ($expTs !== false && $expTs >= $nowTs) ? 'upcoming' : 'past';
        unset($exp['override_note']);
      }
      unset($exp);

      // Event-level note (ultima nota admin per quell'evento di quell'utente)
      $event_note = null;
      if ($event_id_filter > 0) {
        $row = db_fetch_assoc(
          "SELECT admin_note FROM experience_bookings 
            WHERE guest_email = '" . db_escape($email) . "' 
              AND event_id = $event_id_filter 
              AND admin_note IS NOT NULL AND admin_note <> '' 
            ORDER BY updated_at DESC, id DESC LIMIT 1"
        );
        $event_note = $row['admin_note'] ?? '';
      }

      echo json_encode([
        'success' => true,
        'profile' => $profile,
        'rating' => $rating,
        'orders_count' => (int)($orders['cnt'] ?? 0),
        'experiences' => $experiences,
        'event_id' => $event_id_filter,
        'event_note' => $event_note
      ]);
      exit;
    }
    throw new Exception('Azione GET non valida');
  }

  if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) throw new Exception('JSON non valido');
    $action = $input['action'] ?? '';
    if (!in_array($action, ['save', 'save_booking_note', 'save_event_note'])) throw new Exception('Azione POST non valida');

    if ($action === 'save') {
      $email = trim($input['email'] ?? '');
      $score = isset($input['score']) ? (int)$input['score'] : null;
      $notes = trim($input['notes'] ?? '');
      if ($email === '' || $score === null || $score < 0 || $score > 100) {
        throw new Exception('Parametri non validi (email/score)');
      }

      // Tabella user_ratings
      db_query("CREATE TABLE IF NOT EXISTS user_ratings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL UNIQUE,
        score INT NOT NULL DEFAULT 0,
        notes TEXT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL,
        INDEX(email)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

      // Upsert rating
      $existing = db_fetch_assoc("SELECT id FROM user_ratings WHERE email = '" . db_escape($email) . "'");
      if ($existing) {
        db_prepared_query(
          "UPDATE user_ratings SET score = ?, notes = ?, updated_at = NOW() WHERE email = ?",
          'iss',
          [$score, $notes, $email]
        );
      } else {
        db_prepared_query(
          "INSERT INTO user_ratings (email, score, notes, created_at) VALUES (?, ?, ?, NOW())",
          'sis',
          [$email, $score, $notes]
        );
      }

      echo json_encode(['success' => true, 'message' => 'Valutazione salvata']);
      exit;
    }

    if ($action === 'save_booking_note') {
      $booking_id = isset($input['booking_id']) ? (int)$input['booking_id'] : 0;
      $admin_note = trim($input['admin_note'] ?? '');
      if ($booking_id <= 0) throw new Exception('booking_id mancante');
      db_prepared_query(
        "UPDATE experience_bookings SET admin_note = ?, updated_at = NOW() WHERE id = ?",
        'si',
        [$admin_note, $booking_id]
      );
      echo json_encode(['success' => true, 'message' => 'Nota evento salvata']);
      exit;
    }

    if ($action === 'save_event_note') {
      $email = trim($input['email'] ?? '');
      $event_id = isset($input['event_id']) ? (int)$input['event_id'] : 0;
      $admin_note = trim($input['admin_note'] ?? '');
      if ($email === '' || $event_id <= 0) throw new Exception('email/event_id mancanti');
      // Salva nota per tutte le prenotazioni di quell'utente su quell'evento
      db_prepared_query(
        "UPDATE experience_bookings SET admin_note = ?, updated_at = NOW() WHERE guest_email = ? AND event_id = ?",
        'ssi',
        [$admin_note, $email, $event_id]
      );
      echo json_encode(['success' => true, 'message' => 'Note per evento aggiornate']);
      exit;
    }
  }

  throw new Exception('Metodo non consentito');

} catch (Exception $e) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

