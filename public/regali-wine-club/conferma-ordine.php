<?php
session_start();
// Definisce BASEPATH prima di includere config.php
define('BASEPATH', dirname(dirname(__DIR__)));
require_once '../../src/config.php';

// Connessione PDO
$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
$pdo = new PDO($dsn, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
]);

// Verifica parametri
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$session_id = isset($_GET['session_id']) ? $_GET['session_id'] : '';

if (!$order_id || !$session_id) {
    header('Location: personalizza-magnum.php?error=parametri_mancanti');
    exit;
}

try {
    // Recupera ordine dal database
    $stmt = $pdo->prepare("SELECT * FROM magnum_gift_orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Ordine non trovato');
    }
    
    // Determina stato pagamento basato sui parametri URL
    $payment_success = isset($_GET['success']) && $_GET['success'] === '1';
    $payment_failed = isset($_GET['error']) && in_array($_GET['error'], ['payment_failed', 'verification_failed']);
    $payment_pending = !$payment_success && !$payment_failed;
    
} catch (Exception $e) {
    error_log("Errore conferma ordine: " . $e->getMessage());
    header('Location: personalizza-magnum.php?error=ordine_non_trovato');
    exit;
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conferma Ordine - Josetta Saffirio</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/personalizza-magnum-styles.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/navigation-styles.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include BASEPATH . '/public/templates/header.php'; ?>

    <main class="main-content">
        <div class="container">
            <?php if ($payment_success): ?>
                <!-- Pagamento riuscito -->
                <div class="confirmation-section">
                    <div class="confirmation-header">
                        <div class="status-icon success">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
                                <path d="M9 12l2 2 4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <h1>Pagamento Completato con Successo!</h1>
                        <p>Il tuo ordine è stato confermato e il pagamento è stato elaborato correttamente.</p>
                    </div>
                    
                    <div class="order-details">
                        <h2>Dettagli Ordine</h2>
                        <div class="detail-item">
                            <span class="label">Numero Ordine:</span>
                            <span class="value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Annata:</span>
                            <span class="value"><?php echo htmlspecialchars($order['vintage']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Dedica:</span>
                            <span class="value">"<?php echo htmlspecialchars($order['dedication']); ?>"</span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Totale:</span>
                            <span class="value">€<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="next-steps">
                        <h3>Prossimi Passi</h3>
                        <ul>
                            <li>Riceverai una email di conferma a breve</li>
                            <li>Il tuo Barolo Magnum personalizzato verrà preparato</li>
                            <li>Riceverai informazioni di tracking per la spedizione</li>
                        </ul>
                    </div>
                </div>
                
            <?php elseif ($payment_failed): ?>
                <!-- Pagamento fallito -->
                <div class="confirmation-section">
                    <div class="confirmation-header">
                        <div class="status-icon failed">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
                                <path d="M15 9l-6 6M9 9l6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <h1>Pagamento Non Completato</h1>
                        <p>Il pagamento non è stato elaborato correttamente. Riprova o contatta il supporto.</p>
                    </div>
                    
                    <div class="order-details">
                        <h2>Dettagli Ordine</h2>
                        <div class="detail-item">
                            <span class="label">Numero Ordine:</span>
                            <span class="value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Annata:</span>
                            <span class="value"><?php echo htmlspecialchars($order['vintage']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Dedica:</span>
                            <span class="value">"<?php echo htmlspecialchars($order['dedication']); ?>"</span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Totale:</span>
                            <span class="value">€<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <a href="<?php echo BASE_URL; ?>/regali-wine-club/personalizza-magnum.php" class="btn btn-primary">Riprova il Pagamento</a>
                        <a href="<?php echo BASE_URL; ?>/" class="btn btn-secondary">Torna al Sito</a>
                    </div>
                </div>
                
            <?php elseif ($payment_pending): ?>
                <!-- Pagamento in attesa -->
                <div class="confirmation-section">
                    <div class="confirmation-header">
                        <div class="status-icon pending">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
                                <path d="M12 6v6l4 2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <h1>Pagamento in Elaborazione</h1>
                        <p>Il tuo ordine è stato ricevuto e il pagamento è in fase di elaborazione.</p>
                    </div>
                    
                    <div class="order-details">
                        <h2>Dettagli Ordine</h2>
                        <div class="detail-item">
                            <span class="label">Numero Ordine:</span>
                            <span class="value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Annata:</span>
                            <span class="value"><?php echo htmlspecialchars($order['vintage']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Dedica:</span>
                            <span class="value">"<?php echo htmlspecialchars($order['dedication']); ?>"</span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Totale:</span>
                            <span class="value">€<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="next-steps">
                        <h3>Prossimi Passi</h3>
                        <ul>
                            <li>Riceverai una email di conferma non appena il pagamento sarà confermato</li>
                            <li>Il tuo Barolo Magnum personalizzato verrà preparato</li>
                            <li>Riceverai informazioni di tracking per la spedizione</li>
                        </ul>
                    </div>
                </div>
            <?php else: ?>
                <!-- Pagamento confermato -->
                <div class="confirmation-section">
                    <div class="confirmation-header">
                        <div class="status-icon success">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <path d="M9 12l2 2 4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
                            </svg>
                        </div>
                        <h1>Ordine Confermato!</h1>
                        <p>Grazie per il tuo acquisto. Il tuo Barolo Magnum personalizzato è in preparazione.</p>
                    </div>
                    
                    <div class="order-details">
                        <h2>Dettagli Ordine</h2>
                        <div class="detail-item">
                            <span class="label">Numero Ordine:</span>
                            <span class="value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Annata:</span>
                            <span class="value"><?php echo htmlspecialchars($customization['vintage']); ?> (€<?php echo number_format($customization['vintage_price'], 2); ?>)</span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Personalizzazione:</span>
                            <span class="value">€<?php echo number_format($order['base_price'], 2); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Dedica:</span>
                            <span class="value">"<?php echo htmlspecialchars($customization['dedication']); ?>"</span>
                        </div>
                        <div class="detail-item total">
                            <span class="label">Totale:</span>
                            <span class="value">€<?php echo number_format($order['total_price'], 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="shipping-info">
                        <h3>Informazioni Spedizione</h3>
                        <div class="shipping-details">
                            <p><strong>Destinatario:</strong> <?php echo htmlspecialchars($order['recipient_name']); ?></p>
                            <p><strong>Indirizzo:</strong> <?php echo htmlspecialchars($order['shipping_address']); ?></p>
                            <p><strong>Città:</strong> <?php echo htmlspecialchars($order['shipping_city']); ?> <?php echo htmlspecialchars($order['shipping_postal_code']); ?></p>
                            <p><strong>Telefono:</strong> <?php echo htmlspecialchars($order['recipient_phone']); ?></p>
                        </div>
                    </div>
                    
                    <div class="next-steps">
                        <h3>Cosa Succede Ora?</h3>
                        <ul>
                            <li>✅ Il pagamento è stato confermato</li>
                            <li>🔄 Il tuo Barolo Magnum personalizzato è in preparazione</li>
                            <li>📧 Riceverai una email con i dettagli di spedizione</li>
                            <li>📦 Riceverai il numero di tracking quando spedito</li>
                        </ul>
                    </div>
                    
                    <div class="contact-info">
                        <h3>Hai Domande?</h3>
                        <p>Per qualsiasi domanda sul tuo ordine, contattaci:</p>
                        <p><strong>Email:</strong> info@josettasaffirio.com</p>
                        <p><strong>Telefono:</strong> +39 0125 223860</p>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="action-buttons">
                <a href="<?php echo BASE_URL; ?>/regali-wine-club/personalizza-magnum.php" class="btn btn-secondary">
                    Ordina un Altro Magnum
                </a>
                <a href="<?php echo BASE_URL; ?>/" class="btn btn-primary">
                    Torna al Sito
                </a>
            </div>
        </div>
    </main>

    <style>
    .confirmation-section {
        max-width: 800px;
        margin: 2rem auto;
        padding: 3rem;
        background: var(--white);
        border-radius: 16px;
        box-shadow: var(--shadow-soft);
        text-align: center;
    }
    
    .confirmation-header {
        margin-bottom: 3rem;
    }
    
    .status-icon {
        width: 80px;
        height: 80px;
        margin: 0 auto 1.5rem;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .status-icon.success {
        background: #d4edda;
        color: #155724;
    }
    
    .status-icon.pending {
        background: #fff3cd;
        color: #856404;
    }
    
    .confirmation-header h1 {
        font-family: 'Playfair Display', serif;
        font-size: 2.5rem;
        font-weight: 600;
        color: var(--text-dark);
        margin-bottom: 1rem;
    }
    
    .confirmation-header p {
        font-size: 1.1rem;
        color: var(--text-light);
        margin-bottom: 0;
    }
    
    .order-details {
        background: var(--primary-beige);
        border-radius: 12px;
        padding: 2rem;
        margin-bottom: 2rem;
        text-align: left;
    }
    
    .order-details h2 {
        font-family: 'Playfair Display', serif;
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--text-dark);
        margin-bottom: 1.5rem;
        text-align: center;
    }
    
    .detail-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.8rem 0;
        border-bottom: 1px solid rgba(163, 144, 103, 0.2);
    }
    
    .detail-item:last-child {
        border-bottom: none;
    }
    
    .detail-item.total {
        font-weight: 600;
        font-size: 1.1rem;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 2px solid var(--accent-gold);
    }
    
    .detail-item .label {
        color: var(--text-light);
    }
    
    .detail-item .value {
        color: var(--text-dark);
        font-weight: 500;
    }
    
    .shipping-info, .next-steps, .contact-info {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 2rem;
        margin-bottom: 2rem;
        text-align: left;
    }
    
    .shipping-info h3, .next-steps h3, .contact-info h3 {
        font-family: 'Playfair Display', serif;
        font-size: 1.3rem;
        font-weight: 600;
        color: var(--text-dark);
        margin-bottom: 1rem;
    }
    
    .shipping-details p {
        margin-bottom: 0.5rem;
        color: var(--text-light);
    }
    
    .next-steps ul {
        list-style: none;
        padding: 0;
    }
    
    .next-steps li {
        padding: 0.5rem 0;
        color: var(--text-light);
    }
    
    .action-buttons {
        display: flex;
        gap: 1rem;
        justify-content: center;
        margin-top: 3rem;
    }
    
    .btn {
        padding: 1rem 2rem;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        transition: var(--transition);
        border: none;
        cursor: pointer;
        font-size: 1rem;
    }
    
    .btn-primary {
        background: var(--accent-gold);
        color: var(--white);
    }
    
    .btn-primary:hover {
        background: #b8941f;
    }
    
    .btn-secondary {
        background: transparent;
        color: var(--accent-gold);
        border: 2px solid var(--accent-gold);
    }
    
    .btn-secondary:hover {
        background: var(--accent-gold);
        color: var(--white);
    }
    
    @media (max-width: 768px) {
        .confirmation-section {
            margin: 1rem;
            padding: 2rem;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .detail-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
    }
    </style>

    <?php include BASEPATH . '/public/templates/footer.php'; ?>
</body>
</html>
