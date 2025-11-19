<?php
/**
 * Success page for collection order preauthorization
 * Mostra messaggio che l'importo è preautorizzato e l'ordine è in attesa di approvazione
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/stripe-config.php';
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/admin/models/CollectionOrderModel.php';
require_once BASEPATH . '/src/email/EmailManager.php';

$session_id = $_GET['session_id'] ?? '';
$order_number = $_GET['order'] ?? '';

if ($session_id === '' || $order_number === '') {
    http_response_code(400);
    echo 'Parametri mancanti.';
    exit;
}

$conn = db_connect();

// Verifica ordine
$order = CollectionOrderModel::getOrderByNumber($order_number);

if (!$order) {
    http_response_code(404);
    echo 'Ordine non trovato.';
    exit;
}

try {
    $checkout_session = \Stripe\Checkout\Session::retrieve($session_id);
    $payment_intent = \Stripe\PaymentIntent::retrieve($checkout_session->payment_intent);
    
    if ($payment_intent->status === 'requires_capture') {
        // Aggiorna ordine con PaymentIntent e stato preautorizzato
        CollectionOrderModel::updateStripeInfo(
            $order['id'],
            $session_id,
            $payment_intent->id,
            isset($checkout_session->payment_method_types[0]) ? $checkout_session->payment_method_types[0] : null
        );
        
        CollectionOrderModel::updatePaymentStatus($order['id'], 'preauthorized', $payment_intent->id);
        
        // Invia notifica admin per nuovo ordine collezione
        try {
            $emailManager = new EmailManager();
            
            // Recupera dati utente
            $user = db_fetch_assoc("SELECT id, email, first_name, last_name FROM users WHERE id = " . (int)$order['user_id']);
            $user_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            if (empty($user_name)) $user_name = 'Cliente';
            
            $notificationContent = "
                <p>È stato ricevuto un nuovo <strong>ordine dalla Collezione</strong> in attesa di approvazione.</p>
                <table style='width:100%; border-collapse:collapse; margin:16px 0;'>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d; width:40%;'>Numero ordine:</td>
                        <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($order['order_number']) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Cliente:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($user_name) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Email:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($user['email']) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Data ordine:</td>
                        <td style='padding:8px 0;'>" . date('d/m/Y H:i', strtotime($order['created_at'])) . "</td>
                    </tr>
                </table>
                
                <h3 style='font-size:15px; margin:20px 0 10px 0; color:#2c2c2c;'>Dettagli prodotto</h3>
                <table style='width:100%; border-collapse:collapse; margin:10px 0;'>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Vino:</td>
                        <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($order['wine_name'] ?? 'N/A') . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Annata:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($order['vintage'] ?? 'N/A') . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Formato:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($order['format'] ?? 'N/A') . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Quantità:</td>
                        <td style='padding:8px 0; font-weight:600;'>" . (int)$order['quantity'] . " bottiglie</td>
                    </tr>
                    <tr>
                        <td style='padding:8px 0; color:#6c757d;'>Importo totale:</td>
                        <td style='padding:8px 0; font-weight:700; color:#27ae60; font-size:16px;'>€ " . number_format($order['final_amount'], 2, ',', '.') . "</td>
                    </tr>
                </table>
                
                <div style='margin:20px 0; padding:12px; background:#fff9e6; border-left:4px solid #ffc107; border-radius:4px;'>
                    <strong>⏳ Stato pagamento:</strong> Preautorizzato<br>
                    <span style='font-size:13px; color:#666;'>L'importo è stato preautorizzato ma non ancora addebitato. Sarà necessario approvare l'ordine per procedere con l'addebito.</span>
                </div>
                
                <p style='margin:16px 0 0 0; padding:12px; background:#fff3cd; border-left:4px solid #ffc107; border-radius:4px;'>
                    <strong>⚠️ Azione richiesta:</strong> Accedi all'area admin per approvare o rifiutare l'ordine.
                </p>
            ";
            
            $notificationText = "Nuovo ordine Collezione\n\n" .
                "Numero ordine: " . $order['order_number'] . "\n" .
                "Cliente: " . $user_name . "\n" .
                "Email: " . $user['email'] . "\n" .
                "Data: " . date('d/m/Y H:i', strtotime($order['created_at'])) . "\n\n" .
                "DETTAGLI:\n" .
                "Vino: " . ($order['wine_name'] ?? 'N/A') . "\n" .
                "Annata: " . ($order['vintage'] ?? 'N/A') . "\n" .
                "Formato: " . ($order['format'] ?? 'N/A') . "\n" .
                "Quantità: " . $order['quantity'] . " bottiglie\n" .
                "Totale: €" . number_format($order['final_amount'], 2, ',', '.') . "\n\n" .
                "Stato pagamento: Preautorizzato\n" .
                "Azione richiesta: Accedi all'area admin per approvare o rifiutare l'ordine.";
            
            $emailManager->sendAdminNotificationEmail(
                'Nuovo Ordine Collezione #' . $order['order_number'],
                $notificationContent,
                $notificationText
            );
        } catch (Exception $e) {
            error_log("Errore invio notifica admin collezione: " . $e->getMessage());
            // Non bloccare il flusso se la notifica fallisce
        }
        
        $page_title = 'Preautorizzazione Confermata - ' . APP_NAME;
        include BASEPATH . '/public/templates/header.php';
        ?>
        
        <style>
        :root {
            --luxury-gold: #C9A961;
            --luxury-dark: #0D0D0D;
            --luxury-cream: #F8F6F0;
            --luxury-text: #2C2C2C;
            --success-green: #10B981;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, var(--luxury-cream) 0%, #f0f0f0 100%);
            min-height: 100vh;
        }

        .confirmation-container {
            max-width: 600px;
            margin: 4rem auto;
            padding: 0 2rem;
        }

        .confirmation-card {
            background: white;
            border-radius: 16px;
            padding: 3rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .confirmation-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent 30%, var(--luxury-gold) 50%, transparent 70%);
            opacity: 0.05;
            animation: shimmer 3s ease-in-out infinite;
        }

        @keyframes shimmer {
            0%, 100% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            50% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .confirmation-title {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--luxury-text);
            margin-top: 4rem;
            margin-bottom: 1rem;
            font-weight: 300;
            position: relative;
            z-index: 1;
        }

        .confirmation-subtitle {
            color: #666;
            margin-bottom: 2rem;
            font-size: 1.1rem;
            line-height: 1.6;
            position: relative;
            z-index: 1;
        }

        .order-number {
            background: var(--luxury-gold);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 2rem;
            display: inline-block;
            position: relative;
            z-index: 1;
        }

        .order-details {
            background: #f8f8f8;
            border-radius: 12px;
            padding: 2rem;
            margin: 2rem 0;
            text-align: left;
            position: relative;
            z-index: 1;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #eee;
        }

        .detail-row:last-child {
            border-bottom: none;
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--luxury-text);
        }

        .detail-label {
            color: #666;
            font-size: 0.95rem;
        }

        .detail-value {
            font-weight: 500;
            color: var(--luxury-text);
            font-size: 0.95rem;
        }

        .detail-value.amount {
            font-size: 1.2rem;
            color: var(--luxury-gold);
            font-weight: 600;
        }

        .preauth-info {
            background: #f8f8f8;
            border-left: 4px solid var(--luxury-gold);
            border-radius: 12px;
            padding: 1.5rem;
            margin: 2rem 0;
            text-align: left;
            position: relative;
            z-index: 1;
        }

        .preauth-info-icon {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }

        .preauth-info-icon svg {
            width: 20px;
            height: 20px;
            color: var(--luxury-gold);
            margin-top: 0.125rem;
            flex-shrink: 0;
        }

        .preauth-info-content {
            flex: 1;
        }

        .preauth-info-title {
            font-weight: 600;
            color: var(--luxury-text);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .preauth-info-text {
            color: var(--luxury-text);
            font-size: 0.875rem;
            line-height: 1.6;
            margin: 0;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
            flex-wrap: wrap;
            position: relative;
            z-index: 1;
        }

        .btn-action {
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--luxury-gold);
            color: white;
        }

        .btn-primary:hover {
            background: #A39067;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(201, 169, 97, 0.3);
        }

        .btn-secondary {
            background: white;
            color: var(--luxury-text);
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background: #f8f8f8;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        @media (max-width: 768px) {
            .confirmation-container {
                margin: 2rem auto;
                padding: 0 1rem;
            }

            .confirmation-card {
                padding: 2rem 1.5rem;
            }

            .confirmation-title {
                font-size: 1.5rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-action {
                width: 100%;
                justify-content: center;
            }
        }
        </style>

        <div class="confirmation-container">
            <div class="confirmation-card">
                <h1 class="confirmation-title">Preautorizzazione Confermata</h1>
                <p class="confirmation-subtitle">
                    La tua richiesta di acquisto è stata registrata con successo.<br>
                    L'importo di <strong>€<?php echo number_format($order['final_amount'], 2); ?></strong> è stato preautorizzato sulla tua carta.
                </p>
                
                <div class="order-number">
                    <?php echo htmlspecialchars($order['order_number']); ?>
                </div>
                
                <div class="order-details">
                    <div class="detail-row">
                        <span class="detail-label">Vino</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['wine_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Annata</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['vintage'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Formato</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['format'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Quantità</span>
                        <span class="detail-value"><?php echo $order['quantity']; ?> bottiglie</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Importo Totale</span>
                        <span class="detail-value amount">€<?php echo number_format($order['final_amount'], 2); ?></span>
                    </div>
                </div>
                
                <div class="preauth-info">
                    <div class="preauth-info-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="preauth-info-content">
                            <div class="preauth-info-title">Importante</div>
                            <p class="preauth-info-text">
                                Il pagamento verrà <strong>riscosso solo dopo l'approvazione</strong> della cantina. 
                                Riceverai una notifica via email quando l'ordine sarà approvato.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <a href="wine-club-collection-orders.php" class="btn-action btn-primary">
                        <i class="fas fa-shopping-bag"></i>
                        I Miei Acquisti
                    </a>
                    <a href="wine-club-collection.php" class="btn-action btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Torna alla Collezione
                    </a>
                </div>
            </div>
        </div>
        
        <?php
    } else {
        throw new Exception('Stato pagamento non valido: ' . $payment_intent->status);
    }
} catch (Exception $e) {
    error_log('Success Collection Preauth Error: ' . $e->getMessage());
    http_response_code(500);
    echo 'Errore nel processamento della preautorizzazione.';
}

include BASEPATH . '/public/templates/footer.php';
?>
