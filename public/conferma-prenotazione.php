<?php
/**
 * CRM Viti - Conferma Prenotazione
 * 
 * Pagina di conferma dopo la prenotazione con opzione per impostare password
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Recupera booking_id dall'URL
$booking_id = $_GET['booking_id'] ?? null;
$booking = null;
$from_db = false;

if ($booking_id && is_numeric($booking_id)) {
    // Recupera dati direttamente dal database (prima cerca in experience_bookings)
    $booking_sql = "SELECT 
        eb.*,
        e.title as experience_title,
        e.price as experience_price,
        u.id as user_id,
        u.password as user_password,
        u.first_name,
        u.last_name,
        u.email as user_email,
        u.role,
        COALESCE(eb.coupon_discount_amount, 0) as coupon_discount,
        COALESCE(eb.gift_card_used_amount, 0) as gift_card_used_amount,
        eb.new_gift_card_generated,
        eb.new_gift_card_amount
    FROM experience_bookings eb
    LEFT JOIN events e ON eb.event_id = e.id
    LEFT JOIN users u ON eb.user_id = u.id
    WHERE eb.id = " . (int)$booking_id;
    
    $booking = db_fetch_assoc($booking_sql);
    
    // Se non trovata, cerca in failed_experience_bookings (fallback)
    if (!$booking) {
        $booking_sql_failed = "SELECT 
            eb.*,
            e.title as experience_title,
            e.price as experience_price,
            u.id as user_id,
            u.password as user_password,
            u.first_name,
            u.last_name,
            u.email as user_email,
            u.role,
            COALESCE(eb.coupon_discount_amount, 0) as coupon_discount,
            COALESCE(eb.gift_card_used_amount, 0) as gift_card_used_amount,
            eb.new_gift_card_generated,
            eb.new_gift_card_amount
        FROM failed_experience_bookings eb
        LEFT JOIN events e ON eb.event_id = e.id
        LEFT JOIN users u ON eb.user_id = u.id
        WHERE eb.id = " . (int)$booking_id;
        
        $booking = db_fetch_assoc($booking_sql_failed);
    }
    
    if ($booking) {
        $from_db = true;
        
        // SICUREZZA: Verifica che la prenotazione appartenga all'utente corrente
        // ECCEZIONE: Se la prenotazione ha usato una gift card, permetti l'accesso a chiunque conosca il booking_id
        // (le gift card sono come buoni regalo - chi li riceve può usarli indipendentemente da chi li ha acquistati)
        $is_authorized = false;
        
        // Verifica se la prenotazione ha usato una gift card
        $has_used_gift_card = !empty($booking['gift_card_code']) && !empty($booking['gift_card_used_amount']) && $booking['gift_card_used_amount'] > 0;
        
        if ($has_used_gift_card) {
            // Gift card utilizzata - permetti accesso senza verifiche troppo restrittive
            // (il semplice possesso del booking_id è sufficiente)
            $is_authorized = true;
            error_log("✅ Accesso autorizzato: Prenotazione con gift card (codice: {$booking['gift_card_code']}) - Booking ID: $booking_id");
        } elseif (is_logged_in()) {
            $current_user_id = $_SESSION['user_id'] ?? 0;
            $is_authorized = (!empty($booking['user_id']) && (int)$booking['user_id'] === (int)$current_user_id);
        } else {
            // Se non loggato, verifica almeno che l'email corrisponda (se fornita nella sessione o URL)
            $session_email = $_SESSION['booking_email'] ?? $_GET['email'] ?? null;
            if ($session_email) {
                $is_authorized = (strtolower(trim($booking['guest_email'])) === strtolower(trim($session_email)));
            } else {
                // Se non c'è email nella sessione/URL, verifica se viene da un redirect legittimo
                // Controlla se c'è un parametro preauth o paid nell'URL (viene da Stripe)
                $is_from_stripe = isset($_GET['preauth']) || isset($_GET['paid']);
                
                if ($is_from_stripe) {
                    // Viene da un redirect di Stripe dopo pagamento - permetti accesso
                    $is_authorized = true;
                    error_log("✅ Accesso autorizzato: Redirect da Stripe per booking ID: $booking_id");
                } else {
                    // Verifica almeno che la prenotazione sia recente (ultimi 30 minuti)
                    // per permettere il redirect immediato dopo la creazione
                    $booking_created = strtotime($booking['created_at'] ?? 'now');
                    $now = time();
                    $is_recent = ($now - $booking_created) < 1800; // 30 minuti
                    
                    if ($is_recent) {
                        // Prenotazione recente, probabilmente redirect immediato dopo creazione
                        $is_authorized = true;
                    } else {
                        // Prenotazione non recente e senza verifica email - richiedi verifica
                        error_log("⚠️ WARNING: Accesso a prenotazione non recente senza verifica email - Booking ID: $booking_id");
                        $is_authorized = false; // Blocca accesso non autorizzato
                    }
                }
            }
        }
        
        if (!$is_authorized) {
            error_log("❌ ACCESSO NON AUTORIZZATO: Tentativo di accesso a prenotazione ID $booking_id da utente non autorizzato");
            header('HTTP/1.1 403 Forbidden');
            die('Accesso non autorizzato a questa prenotazione.');
        }
        
        // Login automatico se l'utente non è già loggato e la prenotazione ha un user_id
        if (!is_logged_in() && !empty($booking['user_id'])) {
            $_SESSION['user_id'] = (int)$booking['user_id'];
            $_SESSION['user_email'] = $booking['user_email'] ?? $booking['guest_email'];
            $_SESSION['user_name'] = trim(($booking['first_name'] ?? $booking['guest_name'] ?? '') . ' ' . ($booking['last_name'] ?? $booking['guest_surname'] ?? ''));
            $_SESSION['user_role'] = $booking['role'] ?? 'customer';
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            // Aggiorna l'ultimo accesso
            if (!empty($booking['user_id'])) {
                db_update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', 'i', [(int)$booking['user_id']]);
            }
        }
        // Formatta i dati per la visualizzazione
        $booking['booking_date_formatted'] = date('d/m/Y', strtotime($booking['booking_date']));
        
        // Calcola prezzo finale e sconto totale
        $original_price = $booking['total_amount'];
        $coupon_discount = $booking['coupon_discount'] ?? 0;
        $gift_card_discount = $booking['gift_card_used_amount'] ?? 0;
        $total_discount = $coupon_discount + $gift_card_discount;
        
        // Usa final_amount se disponibile, altrimenti calcola
        $final_price = $booking['final_amount'] ?? max(0, $original_price - $total_discount);
        
        $booking['total_price_formatted'] = '€' . number_format($final_price, 2);
        
        // Se c'è uno sconto, mostra anche il prezzo originale barrato
        if ($total_discount > 0) {
            $booking['original_price_formatted'] = '€' . number_format($original_price, 2);
            $booking['discount_amount_formatted'] = '€' . number_format($total_discount, 2);
            
            // Aggiungi dettagli sconto per JavaScript
            $booking['coupon_discount'] = $coupon_discount;
            $booking['gift_card_used_amount'] = $gift_card_discount;
        }
        
        // Recupera credito residuo della gift card utilizzata (se presente)
        if (!empty($booking['gift_card_code']) && $booking['gift_card_used_amount'] > 0) {
            // IMPORTANTE: Verifica se la gift card è stata effettivamente utilizzata
            // Se non lo è, utilizzala ora (per prenotazioni esistenti create prima del fix)
            $check_usage_sql = "SELECT id FROM gift_card_usage WHERE booking_id = " . (int)$booking['id'] . " LIMIT 1";
            $usage_exists = db_fetch_assoc($check_usage_sql);
            
            if (!$usage_exists && ($booking['payment_status'] === 'paid' || $booking['payment_status'] === 'unpaid')) {
                // La gift card non è stata utilizzata ma dovrebbe esserlo
                // Utilizzala ora (solo se la prenotazione è valida)
                error_log("CONFERMA-PRENOTAZIONE: Gift card non utilizzata per booking " . $booking['booking_number'] . ", la utilizzo ora");
                
                $gift_card_sql = "SELECT * FROM gift_cards WHERE code = '" . db_escape($booking['gift_card_code']) . "' AND status = 'active' LIMIT 1";
                $gift_card = db_fetch_assoc($gift_card_sql);
                
                if ($gift_card && $gift_card['remaining_balance'] >= $booking['gift_card_used_amount']) {
                    // Usa transazione
                    db_query('START TRANSACTION');
                    
                    try {
                        // Lock sulla gift card
                        $gc_locked = db_fetch_assoc("SELECT remaining_balance FROM gift_cards WHERE id = " . (int)$gift_card['id'] . " FOR UPDATE");
                        $actual_amount_to_use = min($booking['gift_card_used_amount'], $gc_locked['remaining_balance'] ?? 0);
                        
                        if ($actual_amount_to_use > 0) {
                            // Verifica di nuovo se esiste già un record (con lock)
                            $check_usage_locked = db_fetch_assoc("SELECT id FROM gift_card_usage WHERE booking_id = " . (int)$booking['id'] . " LIMIT 1");
                            
                            if (!$check_usage_locked) {
                                // Crea record di utilizzo
                                $usage_sql = "INSERT INTO gift_card_usage (gift_card_id, booking_id, amount_used, usage_type, usage_description, used_at) 
                                             VALUES (" . (int)$gift_card['id'] . ", 
                                                     " . (int)$booking['id'] . ", 
                                                     " . (float)$actual_amount_to_use . ", 
                                                     'booking', 
                                                     'Utilizzo per prenotazione #" . db_escape($booking['booking_number']) . " (fix retroattivo)', 
                                                     NOW())";
                                
                                if (db_query($usage_sql)) {
                                    db_query('COMMIT');
                                    error_log("CONFERMA-PRENOTAZIONE: ✅ Gift card utilizzata con successo (fix retroattivo) per booking " . $booking['booking_number']);
                                } else {
                                    db_query('ROLLBACK');
                                    error_log("CONFERMA-PRENOTAZIONE: ❌ ERRORE durante INSERT in gift_card_usage: " . db_error());
                                }
                            } else {
                                db_query('ROLLBACK');
                                error_log("CONFERMA-PRENOTAZIONE: Gift card già utilizzata (verifica con lock)");
                            }
                        } else {
                            db_query('ROLLBACK');
                            error_log("CONFERMA-PRENOTAZIONE: ❌ Credito insufficiente");
                        }
                    } catch (Exception $e) {
                        db_query('ROLLBACK');
                        error_log("CONFERMA-PRENOTAZIONE: ❌ ERRORE transazione gift card: " . $e->getMessage());
                    }
                }
            }
            
            // Recupera la gift card per ottenere il credito residuo attuale
            $gift_card_sql = "SELECT code, remaining_balance, amount, used_amount 
                             FROM gift_cards 
                             WHERE code = '" . db_escape($booking['gift_card_code']) . "' 
                             LIMIT 1";
            $gift_card_data = db_fetch_assoc($gift_card_sql);
            
            if ($gift_card_data && $gift_card_data['remaining_balance'] > 0) {
                $booking['gift_card_remaining'] = [
                    'code' => $gift_card_data['code'],
                    'remaining_balance' => $gift_card_data['remaining_balance']
                ];
            }
        }
        
        $booking['user_name'] = $booking['guest_name'] . ' ' . $booking['guest_surname'];
        $booking['user_email'] = $booking['guest_email'];
        $booking['guests'] = $booking['guests_count'];
        
        // Determina se l'utente è nuovo (senza password)
        $booking['is_new_user'] = empty($booking['user_password']);
        
        // Debug
        error_log("Booking recuperato dal DB: " . json_encode($booking));
    } else {
        error_log("Nessuna prenotazione trovata per ID: " . $booking_id);
    }
}

// Fallback: Gestisci dati da JavaScript sessionStorage o da sessione PHP
$from_js = false;

if (!$booking && isset($_SESSION['booking_data'])) {
    // Dati da sessione PHP (sistema vecchio)
    $booking = $_SESSION['booking_data'];
} elseif (!$booking) {
    // Verifica se ci sono dati da JavaScript sessionStorage
    $from_js = true;
    // I dati verranno caricati via JavaScript
}
$page_title = 'Prenotazione Confermata - ' . APP_NAME;
// Mostra un banner in base all'esito pagamento
$paid = isset($_GET['paid']) ? (int)$_GET['paid'] : 0;
$preauth = isset($_GET['preauth']) ? (int)$_GET['preauth'] : 0;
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
    margin: 8rem auto 4rem;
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

.success-icon {
    width: 64px;
    height: 64px;
    background: var(--success-green);
    border-radius: 50%;
    margin: 0 auto 2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: bounceIn 0.6s ease;
}

@keyframes bounceIn {
    0% { transform: scale(0); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

.success-check {
    width: 28px;
    height: 28px;
    color: white;
}

.confirmation-title {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    color: var(--luxury-text);
    margin-bottom: 1rem;
    font-weight: 300;
}

.confirmation-subtitle {
    color: #666;
    margin-bottom: 2rem;
    font-size: 1.1rem;
}

.booking-number {
    background: var(--luxury-gold);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 1.1rem;
    margin-bottom: 2rem;
    display: inline-block;
}

.booking-details {
    background: #f8f8f8;
    border-radius: 12px;
    padding: 2rem;
    margin: 2rem 0;
    text-align: left;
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
}

.detail-value {
    font-weight: 500;
    color: var(--luxury-text);
}

.password-section {
    background: linear-gradient(135deg, var(--luxury-gold), #D4AF37);
    color: white;
    border-radius: 12px;
    padding: 2rem;
    margin: 2rem 0;
    text-align: center;
}

.password-title {
    font-size: 1.3rem;
    font-weight: 600;
    margin-bottom: 1rem;
}

.password-description {
    margin-bottom: 1.5rem;
    opacity: 0.9;
}

.password-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    max-width: 300px;
    margin: 0 auto;
}

.password-input {
    padding: 1rem;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
}

.password-input:focus {
    outline: none;
    box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.5);
}

.btn-password {
    background: white;
    color: var(--luxury-gold);
    border: none;
    padding: 1rem 2rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-password:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
}

.action-buttons {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
}

.btn-action {
    padding: 1rem 2rem;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.btn-primary {
    background: var(--luxury-gold);
    color: white;
}

.btn-secondary {
    background: transparent;
    color: var(--luxury-text);
    border: 2px solid #e0e0e0;
}

.btn-action:hover {
    transform: translateY(-2px);
    text-decoration: none;
}

.btn-primary:hover {
    box-shadow: 0 8px 20px rgba(201, 169, 97, 0.4);
    color: white;
}

.skip-link {
    color: rgba(255, 255, 255, 0.8);
    text-decoration: underline;
    font-size: 0.9rem;
    margin-top: 1rem;
    cursor: pointer;
}

.skip-link:hover {
    color: white;
}

@media (max-width: 768px) {
    .confirmation-container {
        margin: 10rem auto 2rem;
        padding: 0 1rem;
    }
    
    .confirmation-card {
        padding: 2rem;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .detail-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
    }
}
</style>

<div class="confirmation-container">
    <div class="confirmation-card">
        <div class="success-icon">
            <svg class="success-check" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
            </svg>
        </div>
        
        <?php if ($from_js): ?>
            <!-- Il titolo e il sottotitolo saranno popolati da JavaScript -->
            <h1 class="confirmation-title">Richiesta Inviata!</h1>
            <p class="confirmation-subtitle">
                La tua richiesta di prenotazione è stata inviata. Riceverai una email di conferma una volta che l'amministratore avrà approvato la prenotazione.
            </p>
        <?php else: ?>
                         <?php if ($booking && $booking['status'] === 'confirmed'): ?>
                <h1 class="confirmation-title">Prenotazione Confermata!</h1>
                <p class="confirmation-subtitle">
                    La tua esperienza è stata confermata automaticamente. Riceverai una email di conferma a breve.
                </p>
            <?php else: ?>
                <h1 class="confirmation-title">Richiesta Inviata!</h1>
                <p class="confirmation-subtitle">
                    La tua richiesta di prenotazione è stata inviata. Riceverai una email di conferma una volta che l'amministratore avrà approvato la prenotazione.
                </p>
            <?php endif; ?>
        <?php endif; ?>
        
                    <div class="booking-number">
                <?php echo htmlspecialchars($booking['booking_number'] ?? 'EXP-20250805-7421'); ?>
            </div>
            
            <!-- Status email -->
            <div id="email-status"></div>
        
        <?php if ($paid): ?>
            <div style="background: #ecfdf5; border: 1px solid #10B981; border-radius: 12px; padding: 1.5rem; margin: 2rem 0; color: #065f46;">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <span style="font-size: 1.2rem;">✅</span>
                    <strong>Pagamento completato</strong>
                </div>
                <p style="margin: 0; font-size: 0.9rem;">
                    Il pagamento è andato a buon fine. La tua prenotazione è confermata.
                </p>
            </div>
        <?php elseif ($preauth): ?>
            <div style="background: #eff6ff; border: 1px solid #3b82f6; border-radius: 12px; padding: 1.5rem; margin: 2rem 0; color: #1e3a8a;">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <span style="font-size: 1.2rem;">ℹ️</span>
                    <strong>Preautorizzazione registrata</strong>
                </div>
                <p style="margin: 0; font-size: 0.9rem;">
                    L'importo è stato preautorizzato. Riceverai la conferma definitiva quando la prenotazione sarà approvata e il pagamento catturato.
                </p>
            </div>
        <?php elseif (!$from_js && isset($booking['status']) && $booking['status'] === 'pending'): ?>
            <!-- Messaggio informativo per prenotazioni pending (solo se non da JS) -->
            <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 12px; padding: 1.5rem; margin: 2rem 0; color: #856404;">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <span style="font-size: 1.2rem;">⏳</span>
                    <strong>In Attesa di Conferma</strong>
                </div>
                <p style="margin: 0; font-size: 0.9rem;">
                    La tua prenotazione richiede l'approvazione dell'amministratore. Riceverai una email di conferma entro 24 ore.
                    Potrai gestire le tue prenotazioni accedendo al tuo account.
                </p>
            </div>
        <?php endif; ?>
        
        <!-- Messaggio informativo per prenotazioni da JS (sempre visibile con JS) -->
        <div id="pending-message" style="display: none; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 12px; padding: 1.5rem; margin: 2rem 0; color: #856404;">
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                <span style="font-size: 1.2rem;">⏳</span>
                <strong>In Attesa di Conferma</strong>
            </div>
            <p style="margin: 0; font-size: 0.9rem;">
                La tua prenotazione richiede l'approvazione dell'amministratore. Riceverai una email di conferma entro 24 ore.
                Potrai gestire le tue prenotazioni accedendo al tuo account.
            </p>
        </div>


        
        <div class="booking-details">
            <div class="detail-row">
                <span class="detail-label">Esperienza:</span>
                <span class="detail-value"><?php 
                    if ($from_db) {
                        echo htmlspecialchars($booking['experience_title'] ?? 'Esperienza');
                    } elseif (!$from_js) {
                        echo htmlspecialchars($booking['experience_title'] ?? '');
                    }
                ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Data:</span>
                <span class="detail-value"><?php 
                    if ($from_db) {
                        echo htmlspecialchars($booking['booking_date_formatted'] ?? '');
                    } elseif (!$from_js) {
                        echo htmlspecialchars($booking['booking_date'] ?? '');
                    }
                ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Orario:</span>
                <span class="detail-value"><?php 
                    if ($from_db) {
                        echo htmlspecialchars($booking['booking_time'] ?? '');
                    } elseif (!$from_js) {
                        echo htmlspecialchars($booking['booking_time'] ?? '');
                    }
                ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Ospiti:</span>
                <span class="detail-value"><?php 
                    if ($from_db) {
                        $guests = $booking['guests'] ?? $booking['guests_count'] ?? 0;
                        $adults = $booking['adults'] ?? 0;
                        // Leggi nuovi campi con fallback ai vecchi per compatibilità
                        $teens = $booking['teens_9_17'] ?? $booking['teens_11_16'] ?? 0;
                        $children = $booking['children_5_8'] ?? $booking['children_0_11'] ?? 0;
                        $babies = $booking['babies_0_4'] ?? 0;
                        
                        // Mostra la suddivisione se disponibile
                        if ($adults > 0 || $teens > 0 || $children > 0 || $babies > 0) {
                            $guest_details = [];
                            if ($adults > 0) $guest_details[] = $adults . ' adult' . ($adults > 1 ? 'i' : 'o');
                            if ($teens > 0) $guest_details[] = $teens . ' ragazz' . ($teens > 1 ? 'i' : 'o') . ' (9-17 anni)';
                            if ($children > 0) $guest_details[] = $children . ' bambin' . ($children > 1 ? 'i' : 'o') . ' (5-8 anni)';
                            if ($babies > 0) $guest_details[] = $babies . ' neonat' . ($babies > 1 ? 'i' : 'o') . ' (0-4 anni)';
                            echo implode(', ', $guest_details) . ' (' . $guests . ' totale)';
                        } else {
                            echo $guests . ' person' . ($guests > 1 ? 'e' : 'a');
                        }
                    } elseif (!$from_js && isset($booking['guests'])) {
                        echo $booking['guests'] . ' person' . ($booking['guests'] > 1 ? 'e' : 'a');
                    }
                ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Nome:</span>
                <span class="detail-value"><?php 
                    if ($from_db) {
                        echo htmlspecialchars($booking['user_name'] ?? '');
                    } elseif (!$from_js) {
                        echo htmlspecialchars($booking['user_name'] ?? '');
                    }
                ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Email:</span>
                <span class="detail-value"><?php 
                    if ($from_db) {
                        echo htmlspecialchars($booking['user_email'] ?? '');
                    } elseif (!$from_js) {
                        echo htmlspecialchars($booking['user_email'] ?? '');
                    }
                ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Totale:</span>
                <span class="detail-value">
                    <?php if ($from_db): ?>
                        <?php if (isset($booking['original_price_formatted'])): ?>
                            <!-- Mostra prezzo scontato con prezzo originale barrato -->
                            <div style="text-decoration: line-through; color: #666; font-size: 0.9em;">
                                <?php echo htmlspecialchars($booking['original_price_formatted']); ?>
                            </div>
                            <div style="color: #C9A961; font-weight: bold; font-size: 1.1em;">
                                <?php echo htmlspecialchars($booking['total_price_formatted']); ?>
                            </div>
                            <div style="color: #10B981; font-size: 0.8em; margin-top: 4px;">
                                Sconto: <?php echo htmlspecialchars($booking['discount_amount_formatted']); ?>
                            </div>
                        <?php else: ?>
                            <?php echo htmlspecialchars($booking['total_price_formatted'] ?? '€0.00'); ?>
                        <?php endif; ?>
                    <?php elseif (!$from_js && isset($booking['total_price'])): ?>
                        <?php if (isset($booking['final_price'])): ?>
                            <!-- Per dati da sessione con sconto -->
                            <div style="text-decoration: line-through; color: #666; font-size: 0.9em;">
                                €<?php echo number_format($booking['total_price'], 2); ?>
                            </div>
                            <div style="color: #C9A961; font-weight: bold; font-size: 1.1em;">
                                €<?php echo number_format($booking['final_price'], 2); ?>
                            </div>
                        <?php else: ?>
                            €<?php echo number_format($booking['total_price'], 2); ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </span>
            </div>
        </div>
        
        <?php if (!$from_js && isset($booking['is_new_user']) && $booking['is_new_user']): ?>
            <!-- Sezione password per nuovi utenti (solo se non da JS) -->
            <div class="password-section" id="password-section">
                <div class="password-title">🔐 Crea la tua Password</div>
                <p class="password-description">
                    Abbiamo creato un account per te! Imposta una password per accedere alla tua area personale e gestire le prenotazioni.
                </p>
                
                <form class="password-form" method="POST" action="set-password.php">
                    <input type="hidden" name="user_id" value="<?php echo $booking['user_id'] ?? ''; ?>">
                    <input type="hidden" name="booking_number" value="<?php echo $booking['booking_number'] ?? ''; ?>">
                    
                    <input type="password" name="password" class="password-input" 
                           placeholder="Inserisci password (min. 6 caratteri)" 
                           minlength="6" required>
                    
                    <input type="password" name="confirm_password" class="password-input" 
                           placeholder="Conferma password" 
                           minlength="6" required>
                    
                    <button type="submit" class="btn-password">
                        Crea Password & Accedi
                    </button>
                </form>
                
                <div class="skip-link" onclick="skipPassword()">
                    Salta per ora, creerò la password più tardi
                </div>
            </div>
        <?php elseif (!$from_js): ?>
            <!-- Messaggio per utenti esistenti (solo se non da JS) -->
            <div style="background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 12px; padding: 1.5rem; margin: 2rem 0; color: #0c4a6e;">
                <strong>👤 Account Esistente</strong><br>
                Hai già un account con noi! Puoi accedere alla tua area personale per vedere tutte le tue prenotazioni.
            </div>
        <?php endif; ?>
        
        <!-- Sezioni che verranno mostrate/nascoste da JavaScript -->
        <div id="new-user-section" style="display: none;" class="password-section">
            <div class="password-title">🔐 Crea la tua Password</div>
            <p class="password-description">
                Abbiamo creato un account per te! Imposta una password per accedere alla tua area personale e gestire le prenotazioni.
            </p>
            
            <form class="password-form" method="POST" action="set-password.php">
                <input type="hidden" name="user_id" id="js-user-id" value="">
                <input type="hidden" name="booking_number" id="js-booking-number" value="">
                
                <input type="password" name="password" class="password-input" 
                       placeholder="Inserisci password (min. 6 caratteri)" 
                       minlength="6" required>
                
                <input type="password" name="confirm_password" class="password-input" 
                       placeholder="Conferma password" 
                       minlength="6" required>
                
                <button type="submit" class="btn-password">
                    Crea Password & Accedi
                </button>
            </form>
            
            <div class="skip-link" onclick="skipPassword()">
                Salta per ora, creerò la password più tardi
            </div>
        </div>
        
        <div id="existing-user-section" style="display: none; background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 12px; padding: 1.5rem; margin: 2rem 0; color: #0c4a6e;">
            <strong>👤 Account Esistente</strong><br>
            Hai già un account con noi! Puoi accedere alla tua area personale per vedere tutte le tue prenotazioni.
        </div>
        
        <?php if (isset($booking['gift_card_remaining'])): ?>
            <!-- Credito Residuo Gift Card -->
            <div style="background: linear-gradient(135deg, #10B981, #059669); border-radius: 12px; padding: 2rem; margin: 2rem 0; color: white; text-align: center;">
                <div style="font-size: 2rem; margin-bottom: 1rem;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 48px; height: 48px; margin: 0 auto;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7h-4m0 0V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2m0 0H4m0 0a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"></path>
                    </svg>
                </div>
                <h3 style="margin-bottom: 1rem; color: white; font-size: 1.5rem;">Gift Card Ancora Utilizzabile</h3>
                <p style="margin-bottom: 1.5rem; opacity: 0.9; font-size: 1rem;">
                    La tua gift card ha ancora credito residuo disponibile. Puoi utilizzarla per future prenotazioni!
                </p>
                
                <div style="background: rgba(255, 255, 255, 0.2); border-radius: 8px; padding: 1.5rem; margin-bottom: 1.5rem;">
                    <div style="font-size: 1.2rem; font-weight: 600; margin-bottom: 0.5rem;">
                        Codice: <span style="background: white; color: #059669; padding: 0.25rem 0.5rem; border-radius: 4px; font-family: 'SF Mono', 'Monaco', 'Courier New', monospace; letter-spacing: 1px;"><?php echo htmlspecialchars($booking['gift_card_remaining']['code']); ?></span>
                    </div>
                    <div style="font-size: 1.1rem; opacity: 0.9; margin-top: 0.75rem;">
                        Credito Residuo: <strong style="font-size: 1.3rem;">€<?php echo number_format($booking['gift_card_remaining']['remaining_balance'], 2, ',', '.'); ?></strong>
                    </div>
                </div>
                
                <p style="font-size: 0.9rem; opacity: 0.8;">
                    Puoi utilizzare questo codice durante il checkout per applicare il credito residuo alla tua prossima prenotazione.
                </p>
            </div>
        <?php endif; ?>
        
        <div class="action-buttons">
            <?php if ($booking && !$booking['is_new_user']): ?>
                <a href="login.php" class="btn-action btn-primary">Accedi al tuo Account</a>
            <?php endif; ?>
            <a href="index_esperienze.php" class="btn-action btn-secondary">Altre Esperienze</a>
        </div>
    </div>
</div>

<script>
function skipPassword() {
    if (confirm('Sei sicuro di voler saltare la creazione della password? Potrai crearla più tardi dalla pagina di login.')) {
        window.location.href = 'dashboard.php?skip_password=1';
    }
}

// Auto-submit form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.password-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const password = document.querySelector('[name="password"]').value;
            const confirmPassword = document.querySelector('[name="confirm_password"]').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Le password non coincidono!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('La password deve essere di almeno 6 caratteri!');
                return false;
            }
        });
    }
});

// Invio server-side se abbiamo booking dal DB
<?php if ($from_db && $booking): ?>
<?php
    try {
        // Invia email subito lato server per massima affidabilità
        require_once BASEPATH . '/src/email/EmailManager.php';
        $emailMgr = new EmailManager();
        // Arricchisci i dati per l'Email con importi e lingua
        $bookingDataSrv = [
            'id' => $booking['id'],
            'user_name' => $booking['user_name'],
            'user_email' => $booking['user_email'],
            'experience_title' => $booking['experience_title'] ?? '',
            'booking_date' => $booking['booking_date_formatted'] ?? '',
            'booking_time' => $booking['booking_time'] ?? '',
            'guests_count' => $booking['guests'] ?? $booking['guests_count'] ?? 0,
            'language' => $booking['language'] ?? '',
            'selected_language' => $booking['selected_language'] ?? '',
            // Importi e breakdown prezzi
            'total_amount' => $booking['total_amount'] ?? 0,
            'final_amount' => $booking['final_amount'] ?? null,
            'adults' => $booking['adults'] ?? 0,
            'teens_9_17' => $booking['teens_9_17'] ?? $booking['teens_11_16'] ?? 0,
            'children_5_8' => $booking['children_5_8'] ?? $booking['children_0_11'] ?? 0,
            'babies_0_4' => $booking['babies_0_4'] ?? 0,
            'adult_price_used' => $booking['adult_price_used'] ?? 0,
            'teen_price_used' => $booking['teen_price_used'] ?? 0,
            'child_price_used' => $booking['child_price_used'] ?? 0,
            'coupon_discount_amount' => $booking['coupon_discount_amount'] ?? 0,
            'special_requests' => $booking['special_requests'] ?? '',
            'event_location' => $booking['location'] ?? ($booking['event_location'] ?? ''),
        ];
        if (($booking['status'] ?? 'pending') === 'confirmed') {
            $srvResult = $emailMgr->sendBookingConfirmationEmail($bookingDataSrv['user_email'], $bookingDataSrv);
        } else {
            // Determina template dall'evento (se disponibile)
            $event = db_fetch_assoc('SELECT email_template FROM events WHERE id = ' . (int)($booking['event_id'] ?? 0));
            $tpl = $event && !empty($event['email_template']) ? $event['email_template'] : 'classico';
            $srvResult = $emailMgr->sendBookingRequestEmail($bookingDataSrv['user_email'], $bookingDataSrv, $tpl);
        }
        echo "\n<!-- server_email_send: " . htmlspecialchars(json_encode($srvResult)) . " -->\n";
        
        // Invia notifica admin per la prenotazione (se non è già stata inviata da payment-success.php)
        // Invia SEMPRE tranne quando viene da pagamento completato (paid=1)
        // Invia anche per preautorizzazioni (preauth=1), gift card, e prenotazioni dirette
        $is_from_paid_stripe = isset($_GET['paid']);
        if (!$is_from_paid_stripe) {
            try {
                // Recupera dettagli evento se non già presenti
                if (empty($bookingDataSrv['experience_title'])) {
                    $event = db_fetch_assoc('SELECT title FROM events WHERE id = ' . (int)($booking['event_id'] ?? 0));
                    $bookingDataSrv['experience_title'] = $event['title'] ?? 'N/D';
                }
                
                // Verifica se è una preautorizzazione
                $is_preauth = isset($_GET['preauth']);
                
                $notificationContent = "
                    <p>È stata ricevuta una nuova <strong>prenotazione esperienza</strong>.</p>
                    <table style='width:100%; border-collapse:collapse; margin:16px 0;'>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d; width:40%;'>Numero prenotazione:</td>
                            <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($booking['booking_number']) . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Esperienza:</td>
                            <td style='padding:8px 0;'>" . htmlspecialchars($bookingDataSrv['experience_title']) . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Cliente:</td>
                            <td style='padding:8px 0;'>" . htmlspecialchars($bookingDataSrv['user_name']) . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Email:</td>
                            <td style='padding:8px 0;'>" . htmlspecialchars($bookingDataSrv['user_email']) . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Data esperienza:</td>
                            <td style='padding:8px 0;'>" . htmlspecialchars($bookingDataSrv['booking_date']) . " ore " . substr($bookingDataSrv['booking_time'], 0, 5) . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Ospiti:</td>
                            <td style='padding:8px 0;'>" . (int)$bookingDataSrv['guests_count'] . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Stato:</td>
                            <td style='padding:8px 0;'><span style='background:" . (($booking['status'] ?? 'pending') === 'confirmed' ? '#c8e6c9' : '#fff3cd') . "; color:" . (($booking['status'] ?? 'pending') === 'confirmed' ? '#2e7d32' : '#856404') . "; padding:4px 8px; border-radius:4px; font-size:12px;'>" . (($booking['status'] ?? 'pending') === 'confirmed' ? 'Confermata' : 'In attesa') . "</span></td>
                        </tr>
                        " . ($is_preauth ? "
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Pagamento:</td>
                            <td style='padding:8px 0;'><span style='background:#e3f2fd; color:#1976d2; padding:4px 8px; border-radius:4px; font-size:12px;'>Preautorizzato</span></td>
                        </tr>" : "") . "
                        <tr>
                            <td style='padding:8px 0; color:#6c757d;'>Importo totale:</td>
                            <td style='padding:8px 0; font-weight:700; color:#27ae60;'>€ " . number_format($bookingDataSrv['final_amount'] ?? $bookingDataSrv['total_amount'], 2, ',', '.') . "</td>
                        </tr>
                    </table>
                    " . ($is_preauth ? "
                    <div style='margin:20px 0; padding:12px; background:#e3f2fd; border-left:4px solid #2196f3; border-radius:4px;'>
                        <strong>💳 Preautorizzazione registrata</strong><br>
                        <span style='font-size:13px; color:#0d47a1;'>L'importo è stato preautorizzato. Dovrai confermare e catturare il pagamento per completare la prenotazione.</span>
                    </div>" : "") . "
                    " . (($booking['status'] ?? 'pending') !== 'confirmed' ? "
                    <p style='margin:16px 0 0 0; padding:12px; background:#fff3cd; border-left:4px solid #ffc107; border-radius:4px;'>
                        <strong>⚠️ Azione richiesta:</strong> Accedi all'area admin per confermare o rifiutare la prenotazione.
                    </p>" : "") . "
                ";
                
                $notificationText = "Nuova prenotazione esperienza\n\n" .
                    "Numero prenotazione: " . $booking['booking_number'] . "\n" .
                    "Esperienza: " . $bookingDataSrv['experience_title'] . "\n" .
                    "Cliente: " . $bookingDataSrv['user_name'] . "\n" .
                    "Email: " . $bookingDataSrv['user_email'] . "\n" .
                    "Data: " . $bookingDataSrv['booking_date'] . " ore " . substr($bookingDataSrv['booking_time'], 0, 5) . "\n" .
                    "Ospiti: " . $bookingDataSrv['guests_count'] . "\n" .
                    "Stato: " . (($booking['status'] ?? 'pending') === 'confirmed' ? 'Confermata' : 'In attesa') . "\n" .
                    ($is_preauth ? "Pagamento: Preautorizzato\n" : "") .
                    "Totale: €" . number_format($bookingDataSrv['final_amount'] ?? $bookingDataSrv['total_amount'], 2, ',', '.') .
                    ($is_preauth ? "\n\nPreautorizzazione: L'importo è stato preautorizzato. Conferma e cattura il pagamento per completare la prenotazione." : "") .
                    (($booking['status'] ?? 'pending') !== 'confirmed' ? "\n\nAzione richiesta: Accedi all'area admin per confermare o rifiutare la prenotazione." : "");
                
                $emailMgr->sendAdminNotificationEmail(
                    'Nuova Prenotazione Esperienza #' . $booking['booking_number'],
                    $notificationContent,
                    $notificationText
                );
                
                echo "\n<!-- admin_notification_sent: true -->\n";
            } catch (Throwable $eAdmin) {
                echo "\n<!-- admin_notification_error: " . htmlspecialchars($eAdmin->getMessage()) . " -->\n";
            }
        } else {
            echo "\n<!-- admin_notification_skipped: from_paid_stripe -->\n";
        }
    } catch (Throwable $e) {
        echo "\n<!-- server_email_error: " . htmlspecialchars($e->getMessage()) . " -->\n";
    }
?>
<?php endif; ?>

// Gestione dati da sessionStorage (nuovo sistema robust-booking)
<?php if ($from_js): ?>
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔄 Caricamento dati prenotazione da sessionStorage...');
    
    const bookingData = sessionStorage.getItem('booking_success');
    if (bookingData) {
        try {
            const booking = JSON.parse(bookingData);
            console.log('✅ Dati prenotazione caricati:', booking);
            
            // Popola i dati nella pagina
            populateBookingConfirmation(booking);
            
            // Rimuovi i dati dal sessionStorage (utilizzati una sola volta)
            sessionStorage.removeItem('booking_success');
            
        } catch (error) {
            console.error('❌ Errore parsing dati prenotazione:', error);
            showNoBookingMessage();
        }
    } else {
        console.error('❌ Nessun dato prenotazione trovato');
        showNoBookingMessage();
    }
});
<?php else: ?>
<script>
// Dati caricati dal database PHP
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔄 Dati prenotazione caricati dal database PHP');
    
    // I dati sono già disponibili tramite PHP, popola la pagina
    const booking = {
        experience_title: '<?php echo addslashes($booking['experience_title'] ?? ''); ?>',
        booking_date: '<?php echo addslashes($booking['booking_date_formatted'] ?? ''); ?>',
        booking_time: '<?php echo addslashes($booking['booking_time'] ?? ''); ?>',
        guests: <?php echo $booking['guests'] ?? 0; ?>,
        adults: <?php echo $booking['adults'] ?? 0; ?>,
        teens: <?php echo $booking['teens_9_17'] ?? $booking['teens_11_16'] ?? 0; ?>,
        children: <?php echo $booking['children_5_8'] ?? $booking['children_0_11'] ?? 0; ?>,
        babies: <?php echo $booking['babies_0_4'] ?? 0; ?>,
        user_name: '<?php echo addslashes($booking['user_name'] ?? ''); ?>',
        user_email: '<?php echo addslashes($booking['user_email'] ?? ''); ?>',
        total_price: <?php echo $booking['total_amount'] ?? 0; ?>,
        final_price: <?php echo $booking['final_amount'] ?? ($booking['total_amount'] ?? 0); ?>,
        coupon_discount: <?php echo $booking['coupon_discount'] ?? 0; ?>,
        gift_card_used_amount: <?php echo $booking['gift_card_used_amount'] ?? 0; ?>,
        gift_card_remaining: <?php echo isset($booking['gift_card_remaining']) ? json_encode($booking['gift_card_remaining']) : 'null'; ?>,
        status: '<?php echo addslashes($booking['status'] ?? ''); ?>',
        booking_number: '<?php echo addslashes($booking['booking_number'] ?? ''); ?>',
        user_id: <?php echo $booking['user_id'] ?? 0; ?>,
        is_new_user: <?php echo $booking['is_new_user'] ? 'true' : 'false'; ?>
    };
    
    console.log('✅ Dati PHP convertiti:', booking);
    populateBookingConfirmation(booking);
});
</script>
<?php endif; ?>

<script>
function populateBookingConfirmation(booking) {
    console.log('🔍 Popolamento dati di conferma:', booking);
    
    // Imposta titolo e sottotitolo in base allo stato
    const titleEl = document.querySelector('.confirmation-title');
    const subtitleEl = document.querySelector('.confirmation-subtitle');
    
    if (titleEl && subtitleEl) {
        if (booking.status === 'confirmed') {
            titleEl.textContent = 'Prenotazione Confermata!';
            subtitleEl.textContent = 'La tua esperienza è stata confermata automaticamente. Riceverai una email di conferma a breve.';
        } else {
            titleEl.textContent = 'Richiesta Inviata!';
            subtitleEl.textContent = 'La tua richiesta di prenotazione è stata inviata. Riceverai una email di conferma una volta che l\'amministratore avrà approvato la prenotazione.';
        }
    }
    
    // Numero prenotazione
    if (booking.booking_number) {
        const bookingNumberEl = document.querySelector('.booking-number');
        if (bookingNumberEl) {
            bookingNumberEl.innerHTML = booking.booking_number;
        }
    }
    
    // Mostra/nascondi messaggio pending
    const pendingMessage = document.getElementById('pending-message');
    if (pendingMessage) {
        if (booking.status !== 'confirmed') {
            pendingMessage.style.display = 'block';
        } else {
            pendingMessage.style.display = 'none';
        }
    }
    
    // Aggiorna i dettagli nella tabella
    const detailRows = document.querySelectorAll('.detail-row');
    if (detailRows.length > 0) {
        // Esperienza
        if (booking.experience_title) {
            const experienceEl = detailRows[0].querySelector('.detail-value');
            if (experienceEl) experienceEl.textContent = booking.experience_title;
        }
        
        // Data
        if (booking.booking_date) {
            const dateEl = detailRows[1].querySelector('.detail-value');
            if (dateEl) {
                try {
                    // Prova a formattare la data
                    const date = new Date(booking.booking_date);
                    dateEl.textContent = date.toLocaleDateString('it-IT');
                } catch (e) {
                    // Se fallisce, usa il valore originale
                    dateEl.textContent = booking.booking_date;
                }
            }
        }
        
        // Orario
        if (booking.booking_time) {
            const timeEl = detailRows[2].querySelector('.detail-value');
            if (timeEl) timeEl.textContent = booking.booking_time;
        }
        
        // Ospiti
        if (booking.guests) {
            const guestsEl = detailRows[3].querySelector('.detail-value');
            if (guestsEl) {
                // Controlla se abbiamo la suddivisione degli ospiti
                const adults = parseInt(booking.adults || 0);
                const teens = parseInt(booking.teens_9_17 || booking.teens_11_16 || 0);
                const children = parseInt(booking.children_5_8 || booking.children_0_11 || 0);
                const babies = parseInt(booking.babies_0_4 || 0);
                
                if (adults > 0 || teens > 0 || children > 0 || babies > 0) {
                    // Mostra la suddivisione dettagliata
                    const guestDetails = [];
                    if (adults > 0) guestDetails.push(adults + ' adult' + (adults > 1 ? 'i' : 'o'));
                    if (teens > 0) guestDetails.push(teens + ' ragazz' + (teens > 1 ? 'i' : 'o') + ' (9-17 anni)');
                    if (children > 0) guestDetails.push(children + ' bambin' + (children > 1 ? 'i' : 'o') + ' (5-8 anni)');
                    if (babies > 0) guestDetails.push(babies + ' neonat' + (babies > 1 ? 'i' : 'o') + ' (0-4 anni)');
                    guestsEl.textContent = guestDetails.join(', ') + ' (' + booking.guests + ' totale)';
                } else {
                    // Fallback al formato classico
                    const suffix = parseInt(booking.guests) > 1 ? 'e' : 'a';
                    guestsEl.textContent = booking.guests + ' person' + suffix;
                }
            }
        }
        
        // Nome
        const nameValue = booking.user_name || booking.guest_name || booking.first_name;
        if (nameValue) {
            const nameEl = detailRows[4].querySelector('.detail-value');
            if (nameEl) nameEl.textContent = nameValue;
        }
        
        // Email
        const emailValue = booking.user_email || booking.guest_email || booking.email;
        if (emailValue) {
            const emailEl = detailRows[5].querySelector('.detail-value');
            if (emailEl) emailEl.textContent = emailValue;
        }
        
        // Totale
        if (booking.total_price || booking.final_price) {
            const priceEl = detailRows[6].querySelector('.detail-value');
            if (priceEl) {
                const originalPrice = parseFloat(booking.total_price || 0);
                const finalPrice = parseFloat(booking.final_price || booking.total_price || 0);
                const discountAmount = parseFloat(booking.coupon_discount || 0);
                
                // Calcola sconto totale (coupon + gift card)
                const giftCardDiscount = parseFloat(booking.gift_card_used_amount || 0);
                const totalDiscount = discountAmount + giftCardDiscount;
                
                if (finalPrice !== originalPrice && totalDiscount > 0) {
                    // Mostra prezzo scontato con prezzo originale barrato
                    let discountText = '';
                    
                    if (discountAmount > 0 && giftCardDiscount > 0) {
                        // Entrambi gli sconti applicati
                        discountText = `Sconto: €${totalDiscount.toFixed(2)} (Coupon: €${discountAmount.toFixed(2)} + Gift Card: €${giftCardDiscount.toFixed(2)})`;
                    } else if (giftCardDiscount > 0) {
                        // Solo gift card
                        discountText = `Sconto Gift Card: €${giftCardDiscount.toFixed(2)}`;
                    } else {
                        // Solo coupon
                        discountText = `Sconto: €${discountAmount.toFixed(2)}`;
                    }
                    
                    priceEl.innerHTML = `
                        <div style="text-decoration: line-through; color: #666; font-size: 0.9em;">
                            €${originalPrice.toFixed(2)}
                        </div>
                        <div style="color: #C9A961; font-weight: bold; font-size: 1.1em;">
                            €${finalPrice.toFixed(2)}
                        </div>
                        <div style="color: #10B981; font-size: 0.8em; margin-top: 4px;">
                            ${discountText}
                        </div>
                    `;
                } else {
                    // Prezzo normale senza sconto
                    priceEl.textContent = '€' + finalPrice.toFixed(2);
                }
            }
        }
    }
    
    // Gestisci sezioni per utenti nuovi/esistenti
    const newUserSection = document.getElementById('new-user-section');
    const existingUserSection = document.getElementById('existing-user-section');
    
    if (booking.is_new_user) {
        if (newUserSection) {
            newUserSection.style.display = 'block';
            
            // Aggiorna i campi nascosti
            const userIdField = document.getElementById('js-user-id');
            const bookingNumberField = document.getElementById('js-booking-number');
            
            if (userIdField && booking.user_id) userIdField.value = booking.user_id;
            if (bookingNumberField && booking.booking_number) bookingNumberField.value = booking.booking_number;
        }
        if (existingUserSection) existingUserSection.style.display = 'none';
    } else {
        if (newUserSection) newUserSection.style.display = 'none';
        if (existingUserSection) existingUserSection.style.display = 'block';
    }
    
    console.log('✅ Pagina conferma popolata con i dati');
    
    // Invia automaticamente l'email di prenotazione
    sendBookingEmail();
}

function sendBookingEmail() {
    const bookingId = <?php echo $booking_id ?: 'null'; ?>;
    
    if (!bookingId) {
        console.log('❌ Nessun ID prenotazione disponibile per invio email');
        return;
    }
    
    console.log('📧 Invio email di prenotazione per ID:', bookingId);
    
    // Mostra indicatore di caricamento
    const emailStatus = document.getElementById('email-status');
    if (emailStatus) {
        emailStatus.innerHTML = '<div style="color: #C9A961; font-size: 14px; margin-top: 10px;">📧 Invio email in corso...</div>';
    }
    
    // Invia richiesta POST per inviare l'email
    fetch('send_booking_email.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'booking_id=' + bookingId
    })
    .then(response => response.json())
    .then(data => {
        console.log('📧 Risposta invio email:', data);
        
        if (data.success) {
            if (emailStatus) {
                emailStatus.innerHTML = '<div style="color: #10B981; font-size: 14px; margin-top: 10px;">✅ Email inviata con successo!</div>';
            }
            
            // Mostra notifica di successo
            showEmailNotification('success', 'Email di prenotazione inviata con successo!');
        } else {
            if (emailStatus) {
                emailStatus.innerHTML = '<div style="color: #DC2626; font-size: 14px; margin-top: 10px;">❌ Errore nell\'invio email</div>';
            }
            
            // Mostra notifica di errore
            showEmailNotification('error', 'Errore nell\'invio email: ' + (data.error || 'Errore sconosciuto'));
        }
    })
    .catch(error => {
        console.error('❌ Errore invio email:', error);
        
        if (emailStatus) {
            emailStatus.innerHTML = '<div style="color: #DC2626; font-size: 14px; margin-top: 10px;">❌ Errore di connessione</div>';
        }
        
        showEmailNotification('error', 'Errore di connessione durante l\'invio email');
    });
}

function showEmailNotification(type, message) {
    // Crea notifica temporanea
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        color: white;
        font-weight: 500;
        z-index: 1000;
        animation: slideIn 0.3s ease;
        max-width: 300px;
    `;
    
    if (type === 'success') {
        notification.style.background = '#10B981';
    } else {
        notification.style.background = '#DC2626';
    }
    
    notification.textContent = message;
    
    // Aggiungi CSS per animazione
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
    
    document.body.appendChild(notification);
    
    // Rimuovi dopo 5 secondi
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

function showNoBookingMessage() {
    const card = document.querySelector('.confirmation-card');
    if (card) {
        card.innerHTML = `
            <div class="error-message" style="text-align: center; padding: 40px;">
                <div style="font-size: 48px; margin-bottom: 20px;">⚠️</div>
                <h2 style="color: #991b1b; margin-bottom: 15px;">Nessuna Prenotazione Trovata</h2>
                <p style="margin-bottom: 30px;">Non sono stati trovati i dati della prenotazione.</p>
                <a href="index_esperienze.php" class="btn-action btn-primary" style="display: inline-block;">Torna alle Esperienze</a>
            </div>
        `;
    }
}
</script>

<?php 
// Pulisci i dati della prenotazione dalla sessione dopo averli mostrati
unset($_SESSION['booking_data']);

include BASEPATH . '/public/templates/footer.php'; 
?> 