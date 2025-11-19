<?php
/**
 * CRM Viti - Dettagli Prenotazione Esperienza
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';
require_once BASEPATH . '/src/experiences.php';
require_once BASEPATH . '/src/navigation.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$booking_id = (int)($_GET['id'] ?? 0);

// Prima verifica se la prenotazione usa una gift card
$has_gift_card_sql = "SELECT gift_card_code, gift_card_used_amount 
                      FROM experience_bookings 
                      WHERE id = $booking_id 
                      AND gift_card_code IS NOT NULL 
                      AND gift_card_code != '' 
                      AND gift_card_used_amount > 0";
$has_gift_card = db_fetch_assoc($has_gift_card_sql);

// Se non ha gift card, richiedi login obbligatorio
if (!$has_gift_card) {
    require_login('login.php');
    $current_user = get_current_user_data();
    $user_id = $current_user['id'];
    
    // Ottieni prenotazione con filtro user_id
    $booking = get_user_experience_booking($booking_id, $user_id, false);
} else {
    // Gift card usata - permetti accesso anche senza login
    if (is_logged_in()) {
        $current_user = get_current_user_data();
        $user_id = $current_user['id'];
        error_log("✅ Accesso a prenotazione con gift card da utente loggato - User ID: $user_id, Booking ID: $booking_id");
    } else {
        $user_id = 0; // Nessun utente loggato
        error_log("✅ Accesso a prenotazione con gift card senza login - Booking ID: $booking_id, Gift Card: {$has_gift_card['gift_card_code']}");
    }
    
    // Ottieni prenotazione permettendo accesso con gift card
    $booking = get_user_experience_booking($booking_id, $user_id, true);
}

if (!$booking) {
    header('Location: index_esperienze.php');
    exit;
}

// Ottiene le richieste di modifica attive per questa prenotazione
$active_modification_requests = [];
$requests_sql = "SELECT bmr.*, e.title as experience_title, eb.booking_date, eb.booking_time, eb.booking_number 
                 FROM booking_modification_requests bmr
                 JOIN experience_bookings eb ON bmr.booking_id = eb.id
                 JOIN events e ON eb.event_id = eb.id
                 WHERE bmr.booking_id = $booking_id 
                 AND bmr.user_id = $user_id 
                 AND bmr.status IN ('pending', 'approved')
                 ORDER BY bmr.created_at DESC";
$requests_result = db_query($requests_sql);
if ($requests_result && $requests_result->num_rows > 0) {
    while ($request = $requests_result->fetch_assoc()) {
        $active_modification_requests[] = $request;
    }
}

// Funzione per ottenere i dati aggiornati di una prenotazione
function get_updated_booking_data($booking_id, $active_modification_requests) {
    // Se c'è una richiesta approvata, usa i dati richiesti
    foreach ($active_modification_requests as $request) {
        if ($request['status'] === 'approved') {
            // Se la richiesta ha nuovi dati, usali
            if ($request['requested_booking_date'] || $request['requested_booking_time'] || $request['requested_guests_count']) {
                return [
                    'booking_date' => $request['requested_booking_date'] ?: $request['current_booking_date'],
                    'booking_time' => $request['requested_booking_time'] ?: $request['current_booking_time'],
                    'guests_count' => $request['requested_guests_count'] ?: $request['current_guests_count'],
                    'has_modification' => true,
                    'modification_status' => 'approved'
                ];
            }
        }
    }
    
    // Altrimenti usa i dati originali
    return [
        'has_modification' => false,
        'modification_status' => null
    ];
}

$page_title = 'Dettagli Prenotazione - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<link rel="stylesheet" href="css/dashboard-styles.css?v=<?php echo time(); ?>">
<style>
/* Booking detail refined layout */
.detail-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
@media (min-width: 900px) { .detail-grid { grid-template-columns: 2fr 1fr; } }
.kv { display: flex; justify-content: space-between; padding: .6rem 0; border-bottom: 1px solid #eee; }
.kv strong { color: var(--luxury-text, #493c57); }
.section-title { font-weight: 700; font-size: 1.05rem; color: #493c57; margin: .25rem 0 .75rem; }
.pill { display:inline-block; padding:.3rem .6rem; border-radius:999px; background:#f4f3f7; border:1px solid #e9e7ef; font-size:.85rem; color:#5a5067; }
.price-row { display:flex; justify-content:space-between; padding:.35rem 0; }
.status-badge { text-transform: capitalize; }
.status-paid { background:#e6fff2; color:#0b7a41; }
.status-pending { background:#fff8e6; color:#9a6b00; }
.status-unpaid { background:#f7f7f7; color:#666; }
.status-failed { background:#ffe6e6; color:#9a1a1a; }
.status-refunded { background:#e6f3ff; color:#0a5ea8; }
</style>
<style>.mobile-menu-toggle{display:none!important;}</style>

<?php echo generate_breadcrumb([
    ['title' => 'Le Mie Esperienze', 'url' => BASE_URL . '/my-experiences.php']
], 'Dettagli Prenotazione'); ?>

<main class="experiences-page">
    <div class="container">
        <!-- Back Button -->
        <?php echo generate_back_button(BASE_URL . '/my-experiences.php', 'Torna alle Esperienze', 'icon-arrow-left'); ?>
        
        <div class="page-header">
            <h1>Dettagli Prenotazione</h1>
            <p class="page-subtitle"><?php echo htmlspecialchars($booking['booking_number']); ?></p>
        </div>

        <?php
            // Helpers
            $fmt = function($n){ return '€' . number_format((float)$n, 2, ',', '.'); };
            $payment_status = strtolower($booking['payment_status'] ?? 'unpaid');
            $status_text_map = [
                'paid' => 'Pagamento addebitato',
                'unpaid' => 'In attesa',
                'refunded' => 'Rimborsato',
                'failed' => 'Pagamento fallito'
            ];
            $status_text = $status_text_map[$payment_status] ?? ucfirst($payment_status);
            // Preautorizzazione se PI presente e unpaid
            $is_preauth = ($payment_status === 'unpaid') && (!empty($booking['stripe_charge_id']) && strpos($booking['stripe_charge_id'], 'pi_') === 0);
            if ($is_preauth) { $status_text = 'Pre‑autorizzazione in attesa di conferma'; }

            // Extras
            $extras = [];
            $extras_total = 0.0;
            if (!empty($booking['extra_data'])) {
                $ex = json_decode($booking['extra_data'], true);
                if (is_array($ex) && isset($ex['extras']) && is_array($ex['extras'])) {
                    foreach ($ex['extras'] as $row) {
                        $name = $row['name'] ?? ('Extra #' . ($row['extra_id'] ?? '?'));
                        $price = (float)($row['price'] ?? 0);
                        $qty = (int)($row['quantity'] ?? 0);
                        if ($qty > 0) {
                            $line = $price * $qty;
                            $extras_total += $line;
                            $extras[] = ['name'=>$name,'price'=>$price,'qty'=>$qty,'line'=>$line];
                        }
                    }
                }
            }

            $coupon_code = $booking['coupon_code'] ?? '';
            $coupon_discount = (float)($booking['coupon_discount_amount'] ?? 0);
            $subtotal = (float)($booking['total_amount'] ?? 0);
            $final = (float)($booking['final_amount'] ?? ($subtotal - $coupon_discount));
        ?>

        <div class="detail-grid">
            <!-- Left: Summary -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2><?php echo htmlspecialchars($booking['title']); ?></h2>
                    <span class="status-badge status-<?php echo htmlspecialchars($payment_status); ?> pill"><?php echo $status_text; ?></span>
                </div>
                <div class="card-body">
                    <div class="section-title">Dettagli prenotazione</div>
                    <?php 
                    $updated_data = get_updated_booking_data($booking_id, $active_modification_requests);
                    ?>
                    <div class="kv">
                        <strong>Data</strong>
                        <?php if ($updated_data['has_modification'] && $updated_data['modification_status'] === 'approved'): ?>
                            <span>
                                <span style="text-decoration: line-through; color: #999; font-size: 0.9em;">
                                    <?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?>
                                </span>
                                <br>
                                <span style="color: #10B981; font-weight: bold;">
                                    <?php echo date('d/m/Y', strtotime($updated_data['booking_date'])); ?>
                                </span>
                            </span>
                        <?php else: ?>
                            <span><?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="kv">
                        <strong>Orario</strong>
                        <?php if ($updated_data['has_modification'] && $updated_data['modification_status'] === 'approved' && $updated_data['booking_time']): ?>
                            <span>
                                <span style="text-decoration: line-through; color: #999; font-size: 0.9em;">
                                    <?php echo date('H:i', strtotime($booking['booking_time'])); ?>
                                </span>
                                <br>
                                <span style="color: #10B981; font-weight: bold;">
                                    <?php echo date('H:i', strtotime($updated_data['booking_time'])); ?>
                                </span>
                            </span>
                        <?php else: ?>
                            <span><?php echo date('H:i', strtotime($booking['booking_time'])); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="kv">
                        <strong>Totale ospiti</strong>
                        <?php if ($updated_data['has_modification'] && $updated_data['modification_status'] === 'approved' && $updated_data['guests_count']): ?>
                            <span>
                                <span style="text-decoration: line-through; color: #999; font-size: 0.9em;">
                                    <?php echo (int)$booking['guests_count']; ?>
                                </span>
                                <br>
                                <span style="color: #10B981; font-weight: bold;">
                                    <?php echo (int)$updated_data['guests_count']; ?>
                                </span>
                            </span>
                        <?php else: ?>
                            <span><strong><?php echo (int)$booking['guests_count']; ?></strong></span>
                        <?php endif; ?>
                    </div>
                    <div class="kv"><strong>(18+ anni)</strong><span><?php echo (int)($booking['adults'] ?? $booking['guests_count']); ?></span></div>
                    <div class="kv"><strong>(9-17 anni)</strong><span><?php echo (int)($booking['teens_9_17'] ?? $booking['teens_11_16'] ?? 0); ?></span></div>
                    <div class="kv"><strong>(5-8 anni)</strong><span><?php echo (int)($booking['children_5_8'] ?? $booking['children_0_11'] ?? 0); ?></span></div>
                    <div class="kv"><strong>(0-4 anni)</strong><span><?php echo (int)($booking['babies_0_4'] ?? 0); ?></span></div>
                    <div class="kv"><strong>Esperienza</strong><span><?php echo htmlspecialchars($booking['experience_type']); ?> • <?php echo (int)($booking['duration_hours']*60); ?> min</span></div>
                    <div class="kv"><strong>Luogo</strong><span><?php echo htmlspecialchars($booking['location'] ?? ''); ?></span></div>
                    <div class="kv"><strong>Lingua</strong><span><?php echo htmlspecialchars($booking['language']); ?></span></div>
                    <div class="kv"><strong>Creata il</strong><span><?php echo date('d/m/Y H:i', strtotime($booking['created_at'])); ?></span></div>

                    <?php if (!empty($booking['notes'])): ?>
                        <div class="section-title" style="margin-top:1rem;">Note</div>
                        <div style="background:#faf9fb;border:1px solid #eee;border-radius:10px;padding:10px;"><?php echo nl2br(htmlspecialchars($booking['notes'])); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($extras)): ?>
                        <div class="section-title" style="margin-top:1rem;">Extra aggiunti</div>
                        <ul style="margin:0;padding-left:18px;color:#534b60;">
                            <?php foreach ($extras as $er): ?>
                                <li><?php echo htmlspecialchars($er['name']); ?> × <?php echo (int)$er['qty']; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right: Payment and totals -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2>Riepilogo</h2>
                </div>
                <div class="card-body">
                    <div class="section-title">Stato Pagamento</div>
                    <div class="kv"><strong>Stato</strong><span class="pill status-<?php echo htmlspecialchars($payment_status); ?>"><?php echo $status_text; ?></span></div>
                    <?php if (!empty($booking['payment_method'])): ?>
                        <div class="kv"><strong>Metodo</strong><span><?php echo htmlspecialchars(strtoupper($booking['payment_method'])); ?></span></div>
                    <?php endif; ?>
                    
                    <?php if (!empty($booking['payment_date'])): ?>
                        <div class="kv"><strong>Data pagamento</strong><span><?php echo date('d/m/Y H:i', strtotime($booking['payment_date'])); ?></span></div>
                    <?php endif; ?>

                    <div class="section-title" style="margin-top:1rem;">Prezzo totale</div>
                    <div class="price-row"><span>Subtotale</span><strong><?php echo $fmt($subtotal); ?></strong></div>
                    <?php if (!empty($coupon_code) || $coupon_discount>0): ?>
                        <div class="price-row"><span>Sconto coupon <?php echo htmlspecialchars($coupon_code); ?></span><strong>-<?php echo $fmt($coupon_discount); ?></strong></div>
                    <?php endif; ?>
                    <?php if ($extras_total>0): ?>
                        <div class="price-row"><span>Extra</span><strong><?php echo $fmt($extras_total); ?></strong></div>
                    <?php endif; ?>
                    <div class="price-row" style="border-top:1px solid #eee;margin-top:.35rem;padding-top:.6rem;">
                        <span>Totale</span><strong><?php echo $fmt($final ?: ($subtotal - $coupon_discount)); ?></strong>
                    </div>

                    <?php if (!empty($extras)): ?>
                        <div class="section-title" style="margin-top:1rem;">Dettaglio Extra</div>
                        <div style="background:#fafafa;border:1px solid #eee;border-radius:10px;padding:10px;">
                            <?php foreach ($extras as $er): ?>
                                <div class="price-row"><span><?php echo htmlspecialchars($er['name']); ?> × <?php echo (int)$er['qty']; ?></span><span><?php echo $fmt($er['line']); ?></span></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="dashboard-card" style="margin-top: 1.5rem;">
            <div class="card-body" style="text-align:center;">
                <a href="my-experiences.php" class="btn btn-outline">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Torna alle Tue Esperienze
                </a>
                <a href="index_esperienze.php" class="btn btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    Prenota Altra Esperienza
                </a>
            </div>
        </div>
    </div>
</main>

<?php 
// Menu laterale flottante rimosso come richiesto
include BASEPATH . '/public/templates/footer.php'; 
?> 