<?php
/**
 * Create Stripe Checkout Session for an existing booking
 * Input: POST { booking_number: string }
 * Output: JSON { success, session_id, checkout_url, error }
 */

// Strict headers and error handling
ob_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    define('BASEPATH', dirname(dirname(__DIR__))); // from /public/api to project root
    require_once BASEPATH . '/stripe-config.php';

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true) ?: $_POST;

    $booking_number = isset($data['booking_number']) ? trim($data['booking_number']) : '';
    if ($booking_number === '') {
        throw new Exception('booking_number mancante');
    }

    // Carica prenotazione ed evento
    $conn = db_connect();
    // Cerca prima nella tabella provvisoria; se non trovata, nella definitiva
    $sql = "SELECT eb.*, e.title AS experience_title, e.accepts_realtime FROM failed_experience_bookings eb LEFT JOIN events e ON eb.event_id = e.id WHERE eb.booking_number = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $booking_number);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        $sql = "SELECT eb.*, e.title AS experience_title, e.accepts_realtime FROM experience_bookings eb LEFT JOIN events e ON eb.event_id = e.id WHERE eb.booking_number = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $booking_number);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            throw new Exception('Prenotazione non trovata');
        }
    }
    $booking = $result->fetch_assoc();
    $stmt->close();

    // Importo in centesimi
    $amount = (float)($booking['final_amount'] ?? $booking['total_amount'] ?? 0);
    if ($amount <= 0) {
        throw new Exception('Importo non valido per la prenotazione');
    }
    $amount_cents = (int) round($amount * 100);

    // Crea sessione di checkout (capture manuale se l'evento NON accetta realtime)
    $isPreauth = isset($booking['accepts_realtime']) ? ((int)$booking['accepts_realtime'] === 0) : false;

    $success_url = rtrim(SITE_URL, '/') . '/public/' . ($isPreauth ? 'success-preauth.php' : 'payment-success.php') . '?session_id={CHECKOUT_SESSION_ID}&booking=' . urlencode($booking_number);
    $cancel_url  = rtrim(SITE_URL, '/') . '/public/payment-cancelled.php?booking=' . urlencode($booking_number);

    // Prepara descrizione extras per metadata/linea
    $extrasSummary = '';
    if (!empty($booking['extra_data'])) {
        $extraPayload = json_decode($booking['extra_data'], true);
        if (is_array($extraPayload) && isset($extraPayload['extras']) && is_array($extraPayload['extras'])) {
            $labels = [];
            foreach ($extraPayload['extras'] as $ex) {
                $labels[] = (isset($ex['name']) ? $ex['name'] : ('Extra #' . ($ex['extra_id'] ?? '?'))) . (isset($ex['quantity']) && (int)$ex['quantity'] > 1 ? ' x' . (int)$ex['quantity'] : '');
            }
            if (!empty($labels)) { $extrasSummary = ' | Extra: ' . implode(', ', $labels); }
        }
    }

    $sessionParams = [
        'mode' => 'payment',
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price_data' => [
                'currency' => 'eur',
                'product_data' => [
                    'name' => ($booking['experience_title'] ?: 'Esperienza') . ' - Prenotazione ' . $booking_number . $extrasSummary,
                ],
                'unit_amount' => $amount_cents,
            ],
            'quantity' => 1,
        ]],
        'customer_email' => $booking['guest_email'] ?? null,
        'metadata' => [
            'booking_number' => $booking_number,
            'booking_id' => (string)$booking['id'],
            'experience_id' => (string)($booking['event_id'] ?? ''),
            'extras' => $booking['extra_data'] ?? '',
        ],
        'success_url' => $success_url,
        'cancel_url' => $cancel_url,
    ];

    // Imposta metadata anche sul PaymentIntent (fondamentale per il webhook)
    $sessionParams['payment_intent_data'] = [
        'metadata' => [
            'booking_number' => $booking_number,
            'booking_id' => (string)$booking['id'],
            'experience_id' => (string)($booking['event_id'] ?? ''),
            'extras' => $booking['extra_data'] ?? '',
        ],
    ];

    if ($isPreauth) {
        $sessionParams['payment_intent_data']['capture_method'] = 'manual';
    }

    $session = \Stripe\Checkout\Session::create($sessionParams);

    // Salva stripe_session_id e payment_status iniziale
    $initialStatus = 'unpaid';
    $upd = $conn->prepare("UPDATE experience_bookings SET stripe_session_id = ?, payment_status = ?, updated_at = NOW() WHERE id = ?");
    $upd->bind_param('ssi', $session->id, $initialStatus, $booking['id']);
    $upd->execute();
    $upd->close();

    if (ob_get_length()) { ob_clean(); }
    echo json_encode([
        'success' => true,
        'session_id' => $session->id,
        'checkout_url' => $session->url,
    ]);
} catch (Throwable $e) {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}



