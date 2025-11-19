<?php
/**
 * Gift Card Purchase Success Page
 * 
 * Pagina di conferma acquisto gift card con generazione PDF e invio email
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/stripe-config.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/email/EmailManager.php';
require_once BASEPATH . '/src/Services/VoucherPdfService.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$session_id = $_GET['session_id'] ?? '';
$gift_card_id = $_GET['gift_card_id'] ?? '';
$error_message = '';
$gift_card = null;
$payment_successful = false;

try {
    if (!$session_id || !$gift_card_id) {
        throw new Exception('Parametri mancanti');
    }
    
    // Retrieve the Stripe session
    $session = \Stripe\Checkout\Session::retrieve($session_id);
    
    if ($session->payment_status === 'paid') {
        // Get gift card from database
        $gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE id = " . (int)$gift_card_id . " AND stripe_session_id = '" . db_escape($session_id) . "'");
        
        if (!$gift_card) {
            throw new Exception('Gift card non trovata');
        }
        
        // Update payment status if not already done
        if ($gift_card['payment_status'] === 'pending') {
            $payment_intent = \Stripe\PaymentIntent::retrieve($session->payment_intent);
            
            $update_result = db_update(
                'gift_cards',
                [
                    'payment_status' => 'paid',
                    'stripe_payment_intent_id' => $payment_intent->id
                ],
                'id = ?',
                'i',
                [$gift_card_id]
            );
            
            // Invia notifica admin per nuova gift card
            try {
                $emailManager = new EmailManager();
                
                $notificationContent = "
                    <p>È stata acquistata una nuova <strong>Gift Card</strong>.</p>
                    <table style='width:100%; border-collapse:collapse; margin:16px 0;'>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d; width:40%;'>Codice Gift Card:</td>
                            <td style='padding:8px 0; font-weight:600; font-family:monospace; color:#C9A961;'>" . htmlspecialchars($gift_card['code']) . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Valore:</td>
                            <td style='padding:8px 0; font-weight:700; color:#27ae60;'>€ " . number_format($gift_card['amount'], 2, ',', '.') . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Acquirente:</td>
                            <td style='padding:8px 0;'>" . htmlspecialchars($gift_card['buyer_name']) . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Email acquirente:</td>
                            <td style='padding:8px 0;'>" . htmlspecialchars($gift_card['buyer_email']) . "</td>
                        </tr>
                        " . (!empty($gift_card['recipient_name']) ? "
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Destinatario:</td>
                            <td style='padding:8px 0;'>" . htmlspecialchars($gift_card['recipient_name']) . "</td>
                        </tr>" : "") . "
                        " . (!empty($gift_card['custom_message']) ? "
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Messaggio:</td>
                            <td style='padding:8px 0; font-style:italic;'>" . htmlspecialchars($gift_card['custom_message']) . "</td>
                        </tr>" : "") . "
                        <tr>
                            <td style='padding:8px 0; color:#6c757d;'>Scadenza:</td>
                            <td style='padding:8px 0;'>" . date('d/m/Y', strtotime($gift_card['expiry_date'])) . "</td>
                        </tr>
                    </table>
                ";
                
                $notificationText = "Nuova Gift Card acquistata\n\n" .
                    "Codice: " . $gift_card['code'] . "\n" .
                    "Valore: €" . number_format($gift_card['amount'], 2, ',', '.') . "\n" .
                    "Acquirente: " . $gift_card['buyer_name'] . "\n" .
                    "Email: " . $gift_card['buyer_email'] . "\n" .
                    (!empty($gift_card['recipient_name']) ? "Destinatario: " . $gift_card['recipient_name'] . "\n" : "") .
                    "Scadenza: " . date('d/m/Y', strtotime($gift_card['expiry_date']));
                
                $emailManager->sendAdminNotificationEmail(
                    'Nuova Gift Card Acquistata - ' . $gift_card['code'],
                    $notificationContent,
                    $notificationText
                );
            } catch (Exception $e) {
                error_log("Errore invio notifica admin per gift card: " . $e->getMessage());
                // Non bloccare il flusso se la notifica fallisce
            }
        }
        
        // Generate PDF if it doesn't exist yet
        if (empty($gift_card['pdf_path'])) {
            generateAndSendGiftCard($gift_card_id);
            // Refresh gift card data to get the updated PDF path
            $gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE id = " . (int)$gift_card_id);
        }
        
        $payment_successful = true;
        
    } else {
        throw new Exception('Pagamento non completato');
    }
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
    error_log("Gift Card Success Error: " . $e->getMessage());
}

$page_title = 'Gift Card - Acquisto Completato - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">

<?php if ($payment_successful && $gift_card): ?>
    <!-- Success Section -->
    <section class="success-section">
        <div class="container">
            <div class="success-content">
                <div class="success-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                
                <h1 class="success-title">Acquisto Completato!</h1>
                <p class="success-subtitle">La tua Gift Card è stata creata con successo</p>
                
                <div class="gift-card-details">
                    <div class="detail-row">
                        <span class="detail-label">Codice Gift Card:</span>
                        <span class="detail-value code"><?php echo htmlspecialchars($gift_card['code']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Valore:</span>
                        <span class="detail-value amount">€ <?php echo number_format($gift_card['amount'], 2, ',', '.'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Valida fino al:</span>
                        <span class="detail-value"><?php echo date('d/m/Y', strtotime($gift_card['expiry_date'])); ?></span>
                    </div>
                    <?php if (!empty($gift_card['custom_message'])): ?>
                    <div class="detail-row message-row">
                        <span class="detail-label">Messaggio personalizzato:</span>
                        <span class="detail-value message">"<?php echo htmlspecialchars($gift_card['custom_message']); ?>"</span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="action-buttons">
                    <?php if (!empty($gift_card['pdf_path'])): ?>
                    <a href="<?php echo BASE_URL . htmlspecialchars($gift_card['pdf_path']); ?>" class="btn-primary" download>
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Scarica PDF Gift Card
                    </a>
                    <?php endif; ?>
                    <a href="<?php echo BASE_URL; ?>/index_esperienze.php" class="btn-secondary">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        Scopri le Esperienze
                    </a>
                </div>
                
                <div class="next-steps">
                    <h3>Prossimi passi:</h3>
                    <div class="steps-list">
                        <div class="step">
                            <div class="step-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#C9A961" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                            </div>
                            <div class="step-text">
                                <strong>PDF disponibile</strong><br>
                                Puoi scaricare immediatamente il PDF della gift card usando il pulsante qui sopra, oppure riceverai un'email all'indirizzo: <br>
                                <em><?php echo htmlspecialchars($gift_card['buyer_email']); ?></em>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#C9A961" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 6L9 17l-5-5"></path>
                                </svg>
                            </div>
                            <div class="step-text">
                                <strong>Condividi il regalo</strong><br>
                                Puoi stampare il PDF o inviarlo direttamente al destinatario via email o WhatsApp
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#C9A961" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M8 2v4"></path>
                                    <path d="M16 2v4"></path>
                                    <rect width="18" height="18" x="3" y="4" rx="2"></rect>
                                    <path d="M3 10h18"></path>
                                </svg>
                            </div>
                            <div class="step-text">
                                <strong>Prenotazione</strong><br>
                                Il destinatario potrà utilizzare il codice per prenotare qualsiasi esperienza sul nostro sito
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php else: ?>
    <!-- Error Section -->
    <section class="error-section">
        <div class="container">
            <div class="error-content">
                <div class="error-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
                    </svg>
                </div>
                
                <h1 class="error-title">Ops! Qualcosa è andato storto</h1>
                <p class="error-message"><?php echo htmlspecialchars($error_message ?: 'Si è verificato un errore durante il completamento dell\'acquisto.'); ?></p>
                
                <div class="error-actions">
                    <a href="<?php echo BASE_URL; ?>/gift-card.php" class="btn-primary">
                        Riprova l'Acquisto
                    </a>
                    <a href="mailto:info@josettasaffirio.it" class="btn-secondary">
                        Contatta il Supporto
                    </a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<style>
/* Success/Error Page Styles */
.success-section,
.error-section {
    min-height: 80vh;
    display: flex;
    align-items: center;
    background: linear-gradient(135deg, #f8f6f0 0%, #ede8db 100%);
    padding: 80px 0;
}

.success-content,
.error-content {
    max-width: 800px;
    margin: 0 auto;
    text-align: center;
    background: white;
    border-radius: 20px;
    padding: 60px 40px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
}

.success-icon,
.error-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 30px;
}

.success-icon {
    background: linear-gradient(135deg, #10B981 0%, #059669 100%);
}

.error-icon {
    background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
}

.success-icon svg,
.error-icon svg {
    width: 40px;
    height: 40px;
    color: white;
}

.success-title,
.error-title {
    font-family: 'Playfair Display', serif;
    font-size: 3rem;
    font-weight: 700;
    color: #2c2c2c;
    margin-bottom: 15px;
}

.success-subtitle {
    font-family: 'Inter', sans-serif;
    font-size: 1.2rem;
    color: #666;
    margin-bottom: 40px;
}

.error-message {
    font-family: 'Inter', sans-serif;
    font-size: 1.1rem;
    color: #666;
    margin-bottom: 40px;
    line-height: 1.6;
}

/* Gift Card Details */
.gift-card-details {
    background: #f8f6f0;
    border-radius: 15px;
    padding: 30px;
    margin-bottom: 40px;
    text-align: left;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 12px 0;
    border-bottom: 1px solid rgba(201, 169, 97, 0.2);
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-label {
    font-family: 'Inter', sans-serif;
    font-weight: 500;
    color: #666;
    flex: 1;
}

.detail-value {
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    color: #2c2c2c;
    flex: 1;
    text-align: right;
}

.detail-value.code {
    font-family: 'Courier New', monospace;
    background: #C9A961;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 0.9rem;
    letter-spacing: 1px;
}

.detail-value.amount {
    font-size: 1.2rem;
    color: #C9A961;
}

.message-row {
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
}

.message-row .detail-value {
    text-align: left;
    font-style: italic;
    color: #555;
    line-height: 1.5;
}

/* Next Steps */
.next-steps {
    margin-bottom: 40px;
    text-align: left;
}

.next-steps h3 {
    font-family: 'Inter', sans-serif;
    font-size: 1.4rem;
    font-weight: 600;
    color: #2c2c2c;
    margin-bottom: 25px;
    text-align: center;
}

.steps-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.step {
    display: flex;
    gap: 15px;
    align-items: flex-start;
}

.step-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.step-text {
    font-family: 'Inter', sans-serif;
    line-height: 1.5;
}

.step-text strong {
    color: #2c2c2c;
    font-weight: 600;
}

    .step-text em {
        color: #C9A961;
        font-weight: 500;
    }
    

/* Action Buttons */
.action-buttons,
.error-actions {
    display: flex;
    gap: 20px;
    justify-content: center;
    flex-wrap: wrap;
}

.btn-primary,
.btn-secondary {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 15px 30px;
    border-radius: 50px;
    text-decoration: none;
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    font-size: 1rem;
    transition: all 0.3s ease;
    text-align: center;
}

.btn-primary {
    background: linear-gradient(135deg, #C9A961 0%, #e5c570 100%);
    color: white;
    box-shadow: 0 10px 30px rgba(201, 169, 97, 0.3);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 15px 40px rgba(201, 169, 97, 0.4);
}

.btn-secondary {
    background: white;
    color: #666;
    border: 2px solid #e0e0e0;
}

.btn-secondary:hover {
    border-color: #C9A961;
    color: #C9A961;
    transform: translateY(-1px);
}

.btn-tertiary {
    background: #f8f6f0;
    color: #666;
    border: 2px solid #e0e0e0;
}

.btn-tertiary:hover {
    border-color: #C9A961;
    color: #C9A961;
    background: #f0ede0;
    transform: translateY(-1px);
}

.btn-primary svg,
.btn-secondary svg {
    width: 18px;
    height: 18px;
}

/* Responsive Design */
@media (max-width: 768px) {
    .success-content,
    .error-content {
        padding: 40px 30px;
        margin: 0 20px;
    }
    
    .success-title,
    .error-title {
        font-size: 2.2rem;
    }
    
    .action-buttons,
    .error-actions {
        flex-direction: column;
        align-items: center;
    }
    
    .btn-primary,
    .btn-secondary,
    .btn-tertiary {
        width: 100%;
        max-width: 300px;
        justify-content: center;
    }
    
    .steps-list {
        gap: 15px;
    }
    
    .step {
        gap: 12px;
    }
    
}

@media (max-width: 480px) {
    .success-content,
    .error-content {
        padding: 30px 20px;
    }
    
    .success-title,
    .error-title {
        font-size: 1.8rem;
    }
    
    .gift-card-details {
        padding: 20px;
    }
    
    .detail-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .detail-value {
        text-align: left;
    }
    
    .pdf-notice {
        padding: 20px;
        gap: 15px;
    }
    
    .pdf-notice-icon {
        width: 40px;
        height: 40px;
    }
    
}
</style>

<?php include BASEPATH . '/public/templates/footer.php'; ?>

<?php
/**
 * Generate and send gift card PDF via email
 */
function generateAndSendGiftCard($gift_card_id) {
    try {
        // Get updated gift card data
        $gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE id = " . (int)$gift_card_id);
        
        if (!$gift_card) {
            throw new Exception('Gift card not found');
        }
        
        // Generate PDF (placeholder for now - implement PDF generation)
        $pdf_path = generateGiftCardPDF($gift_card);
        
        // Update gift card with PDF path
        db_update(
            'gift_cards',
            [
                'pdf_path' => $pdf_path,
                'pdf_generated_at' => date('Y-m-d H:i:s')
            ],
            'id = ?',
            'i',
            [$gift_card_id]
        );
        
        // Send email with PDF attachment
        $emailManager = new EmailManager();
        
        $email_data = [
            'buyer_name' => $gift_card['buyer_name'],
            'gift_card_code' => $gift_card['code'],
            'gift_card_amount' => number_format($gift_card['amount'], 2, ',', '.'),
            'expiry_date' => date('d/m/Y', strtotime($gift_card['expiry_date'])),
            'custom_message' => $gift_card['custom_message'] ?: '',
            'recipient_name' => $gift_card['recipient_name'] ?: $gift_card['buyer_name']
        ];
        
        $options = [];
        
        // Aggiungi allegato solo se il PDF esiste
        // Il path è relativo pubblico, quindi rimuovi lo slash iniziale per path assoluto
        $pdf_path_clean = ltrim($pdf_path, '/');
        $full_pdf_path = BASEPATH . '/public' . $pdf_path;
        
        if ($pdf_path && file_exists($full_pdf_path)) {
            $options['attachments'] = [
                [
                    'path' => $full_pdf_path,
                    'name' => 'GiftCard_' . $gift_card['code'] . '.pdf',
                    'type' => 'application/pdf'
                ]
            ];
        }
        
        $success = $emailManager->send(
            $gift_card['buyer_email'],
            'La tua Gift Card Josetta Saffirio è pronta!',
            'gift_card_confirmation',
            $email_data,
            $options
        );
        
        if (!$success) {
            error_log("Failed to send gift card email for ID: $gift_card_id");
        }
        
    } catch (Exception $e) {
        error_log("Error generating/sending gift card: " . $e->getMessage());
    }
}

/**
 * Generate gift card PDF using VoucherPdfService
 */
function generateGiftCardPDF($gift_card) {
    try {
        // Formatta importo SENZA € e con ,00 finale (es. "50,00")
        $amountLabel = number_format($gift_card['amount'], 2, ',', '.');
        
        // Formatta data scadenza (es. "31/12/2025")
        $expiresLabel = date('d/m/Y', strtotime($gift_card['expiry_date']));
        
        // Codice voucher
        $code = $gift_card['code'];
        
        // Genera PDF usando VoucherPdfService
        $voucherService = new VoucherPdfService();
        $pdfPath = $voucherService->generate($amountLabel, $expiresLabel, $code);
        
        return $pdfPath;
    } catch (Exception $e) {
        error_log("PDF Generation Error: " . $e->getMessage());
        return null;
    }
}
?>
