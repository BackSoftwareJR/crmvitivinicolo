<?php
// Definisci BASEPATH per permettere l'accesso a config.php
define('BASEPATH', dirname(__DIR__, 2));

// Disabilita output di errori per evitare HTML nel JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Inizia buffer di output per catturare eventuali output indesiderati
ob_start();

// Include configurazione PRIMA di configurare la sessione
try {
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
} catch (Exception $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Errore configurazione: ' . $e->getMessage()]);
    exit;
}

// Crea connessione PDO come nel file principale
try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (Exception $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Errore connessione database: ' . $e->getMessage()]);
    exit;
}

// Configura la sessione personalizzata come nel file principale
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica autenticazione
if (!isset($_SESSION['cantina_user_id'])) {
    ob_clean();
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorizzato']);
    exit;
}

// Imposta header JSON
header('Content-Type: application/json');

try {
    $order_id = intval($_GET['id']);
    
    if (!$order_id) {
        throw new Exception('ID ordine non valido');
    }
    
    // Query per ottenere i dettagli dell'ordine
    $stmt = $pdo->prepare("
        SELECT * FROM magnum_gift_orders 
        WHERE id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Ordine non trovato');
    }
    
    // Determina il tipo di regalo
    $gift_type = $order['gift_type'] ?? 'magnum';
    $is_barolo_docg = ($gift_type === 'barolo_docg');
    $gift_type_names = [
        'magnum' => 'Barolo Magnum',
        'barolo_docg' => 'Barolo DOCG'
    ];
    $gift_type_name = $gift_type_names[$gift_type] ?? 'Regalo Personalizzato';
    
    // Prepara i dati per la visualizzazione
    $customization = [
        'dedication' => $order['dedication'],
        'vintage' => $order['vintage']
    ];
    
    $html = '
    <div class="order-details">
        <div class="order-header">
            <h3>Ordine #' . htmlspecialchars($order['order_number']) . '</h3>
            <div class="order-status">
                <span class="status-badge status-' . $order['status'] . '">' . ucfirst($order['status']) . '</span>
                <span class="payment-badge payment-' . $order['payment_status'] . '">' . ucfirst($order['payment_status']) . '</span>
            </div>
        </div>
        
        <div class="order-info-grid">
            <div class="info-section">
                <h4>Informazioni Cliente</h4>
                <p><strong>Nome:</strong> ' . htmlspecialchars($order['user_first_name'] . ' ' . $order['user_last_name']) . '</p>
                <p><strong>Email:</strong> ' . htmlspecialchars($order['user_email']) . '</p>
                <p><strong>Telefono:</strong> ' . htmlspecialchars($order['shipping_phone']) . '</p>
            </div>
            
            <div class="info-section">
                <h4>Indirizzo di Spedizione</h4>
                <p>' . htmlspecialchars($order['shipping_name'] . ' ' . $order['shipping_surname']) . '</p>
                <p>' . htmlspecialchars($order['shipping_address']) . '</p>
                ' . ($order['shipping_address2'] ? '<p>' . htmlspecialchars($order['shipping_address2']) . '</p>' : '') . '
                <p>' . htmlspecialchars($order['shipping_postal_code'] . ' ' . $order['shipping_city'] . ' (' . $order['shipping_province'] . ')') . '</p>
                <p>' . htmlspecialchars($order['shipping_country']) . '</p>
            </div>
        </div>
        
        <div class="info-section">
            <h4>Personalizzazione ' . htmlspecialchars($gift_type_name) . '</h4>
            <div class="customization-details">
                ' . (!$is_barolo_docg ? '<p><strong>Annata:</strong> ' . htmlspecialchars($customization['vintage']) . '</p>' : '') . '
                <p><strong>Dedica:</strong> "' . htmlspecialchars($customization['dedication']) . '"</p>
            </div>
        </div>
        
        ' . ($order['is_gift'] ? '
        <div class="info-section">
            <h4>Informazioni Regalo</h4>
            <p><strong>Destinatario:</strong> ' . htmlspecialchars($order['gift_recipient_name'] . ' ' . $order['gift_recipient_surname']) . '</p>
            <p><strong>Email destinatario:</strong> ' . htmlspecialchars($order['gift_recipient_email']) . '</p>
        </div>
        ' : '') . '
        
        <div class="info-section">
            <h4>Dettagli Pagamento</h4>
            <div class="payment-details">
                ' . ($is_barolo_docg ? '
                <p><strong>Barolo DOCG + scatola:</strong> €' . number_format($order['base_price'], 2) . '</p>
                <p><strong>Personalizzazione etichetta:</strong> €20.00</p>
                ' : '
                <p><strong>Prezzo base:</strong> €' . number_format($order['base_price'], 2) . '</p>
                <p><strong>Prezzo annata:</strong> €' . number_format($order['vintage_price'], 2) . '</p>
                ') . '
                <p><strong>Spedizione:</strong> €' . number_format($order['shipping_cost'], 2) . '</p>
                <p><strong>Sconto:</strong> €' . number_format($order['discount_amount'], 2) . '</p>
                <p><strong>Totale:</strong> €' . number_format($order['total_amount'], 2) . '</p>
            </div>
        </div>
        
        ' . ($order['stripe_charge_id'] ? '
        <div class="info-section">
            <h4>Informazioni Pagamento Stripe</h4>
            <p><strong>Charge ID:</strong> ' . htmlspecialchars($order['stripe_charge_id']) . '</p>
            <p><strong>Data pagamento:</strong> ' . ($order['payment_date'] ? date('d/m/Y H:i', strtotime($order['payment_date'])) : 'N/A') . '</p>
        </div>
        ' : '') . '
        
        ' . ($order['tracking_number'] ? '
        <div class="info-section">
            <h4>Tracking</h4>
            <p><strong>Numero tracking:</strong> ' . htmlspecialchars($order['tracking_number']) . '</p>
            <p><strong>Corriere:</strong> ' . htmlspecialchars($order['carrier']) . '</p>
            <p><strong>Data spedizione:</strong> ' . ($order['shipping_date'] ? date('d/m/Y H:i', strtotime($order['shipping_date'])) : 'N/A') . '</p>
            <p><strong>Data consegna:</strong> ' . ($order['delivery_date'] ? date('d/m/Y H:i', strtotime($order['delivery_date'])) : 'N/A') . '</p>
        </div>
        ' : '') . '
        
        ' . ($order['admin_notes'] ? '
        <div class="info-section">
            <h4>Note Amministrative</h4>
            <div class="admin-notes">' . nl2br(htmlspecialchars($order['admin_notes'])) . '</div>
        </div>
        ' : '') . '
        
        <div class="info-section">
            <h4>Date</h4>
            <p><strong>Creato:</strong> ' . date('d/m/Y H:i', strtotime($order['created_at'])) . '</p>
            <p><strong>Aggiornato:</strong> ' . date('d/m/Y H:i', strtotime($order['updated_at'])) . '</p>
        </div>
    </div>
    ';
    
    // Pulisci buffer e invia risposta JSON
    ob_clean();
    echo json_encode([
        'success' => true,
        'html' => $html
    ]);
    
} catch (Exception $e) {
    // Pulisci buffer e invia errore JSON
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>