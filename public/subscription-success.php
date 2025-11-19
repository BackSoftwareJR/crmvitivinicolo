<?php
/**
 * Subscription Success
 * 
 * Pagina di conferma sottoscrizione abbonamento Wine Club
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/src/subscriptions.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è autenticato
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Verifica se l'utente è iscritto al wine club e approvato
$is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';

// Ottieni l'abbonamento appena creato
$subscription_id = $_GET['subscription_id'] ?? 0;
$subscription = null;

if ($subscription_id && $is_wine_club_member && $current_user) {
    $subscription = get_subscription($subscription_id);
    
    // Verifica che l'abbonamento appartenga all'utente corrente
    if ($subscription && $subscription['user_id'] != $current_user['id']) {
        $subscription = null;
    }
}

// Se non c'è abbonamento valido, reindirizza
if (!$subscription) {
    header('Location: wine-club-subscriptions.php');
    exit;
}

// Titolo della pagina
$page_title = 'Conferma Abbonamento - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<section class="subscription-success">
    <div class="success-container">
        
        <div class="success-content">
            <!-- Icona successo -->
            <div class="success-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <path d="M9 12l2 2 4-4"></path>
                </svg>
            </div>
            
            <!-- Titolo principale -->
            <div class="success-header">
                <h1>La tua richiesta di abbonamento 
                    <?php if ($subscription['type'] === 'box_6'): ?>
                        Radici
                    <?php else: ?>
                        Cru
                    <?php endif; ?>
                    è stata ricevuta.
                </h1>
                <p class="success-subtitle">Entro le prossime 24 ore riceverai un'email di conferma con il link per procedere al pagamento della tua prima box.</p>
            </div>
            
            <!-- Riepilogo abbonamento -->
            <div class="success-summary">
                <div class="summary-card">
                    <div class="card-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                            <line x1="12" y1="22.08" x2="12" y2="12"></line>
                        </svg>
                    </div>
                    <div class="card-content">
                        <h3>
                            <?php if ($subscription['type'] === 'box_6'): ?>
                                Abbonamento Radici
                            <?php else: ?>
                                Abbonamento Cru
                            <?php endif; ?>
                        </h3>
                        <p class="subscription-number">n. <?php echo htmlspecialchars($subscription['subscription_number']); ?></p>
                        <p class="subscription-price">€<?php echo number_format($subscription['price'], 2); ?> ogni 4 mesi</p>
                    </div>
                </div>
            </div>
            
            <!-- Informazioni importanti -->
            <div class="success-info">
                <div class="info-section">
                    <div class="info-header">
                        <div class="info-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 4H4C2.9 4 2.01 4.9 2.01 6L2 18C2 19.1 2.9 20 4 20H20C21.1 20 22 19.1 22 18V6C22 4.9 21.1 4 20 4ZM20 8L12 13L4 8V6L12 11L20 6V8Z"></path>
                            </svg>
                        </div>
                        <h3>Email di conferma</h3>
                    </div>
                    <p>Il link di pagamento sarà disponibile anche nella tua area personale.</p>
                </div>
                
                <div class="info-section">
                    <div class="info-header">
                        <div class="info-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"></path>
                            </svg>
                        </div>
                        <h3>Promemoria automatico</h3>
                    </div>
                    <p>Ogni 4 mesi, alcuni giorni prima della scadenza, riceverai un'email di promemoria con il link per confermare e pagare la box successiva.</p>
                    <p class="highlight"><strong>Nessun rinnovo automatico:</strong> sarai sempre tu a decidere se procedere con la prossima box.</p>
                </div>
                
                <div class="info-section">
                    <div class="info-header">
                        <div class="info-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 12c-1 0-3-1-3-3s2-3 3-3 3 1 3 3-2 3-3 3"></path>
                                <path d="M3 12c1 0 3-1 3-3s-2-3-3-3-3 1-3 3 2 3 3 3"></path>
                                <path d="M5 6H3a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h2"></path>
                            </svg>
                        </div>
                        <h3>Disdici quando vuoi</h3>
                    </div>
                    <p>Puoi disdire l'abbonamento in qualsiasi momento scrivendoci a <a href="mailto:info@josettasaffirio.com">info@josettasaffirio.com</a> o dalla tua area personale.</p>
                    <p>Nessun costo di disdetta, nessun vincolo.</p>
                </div>
            </div>
            
            <!-- Azioni -->
            <div class="success-actions">
                <a href="my-subscription.php" class="btn-primary">Vedi il mio abbonamento</a>
                <a href="dashboard.php" class="btn-secondary">Vai alla dashboard</a>
            </div>
        </div>
    </div>
</section>

<style>
.subscription-success {
    padding: 60px 0;
    margin-top: 120px;
    background: #fafafa;
    min-height: 100vh;
}

.success-container {
    max-width: 900px;
    margin: 0 auto;
    padding: 0 20px;
}

.success-content {
    background: white;
    padding: 50px 40px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    text-align: center;
}

.success-icon {
    width: 100px;
    height: 100px;
    margin: 0 auto 30px;
    background: #e8f5e9;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #4caf50;
}

.success-icon svg {
    width: 60px;
    height: 60px;
}

.success-header h1 {
    font-family: var(--font-primary);
    font-size: 2.5rem;
    font-weight: 300;
    margin-bottom: 15px;
    color: #2c2c2c;
    letter-spacing: -0.5px;
}

.success-subtitle {
    font-size: 1.2rem;
    color: #666;
    margin-bottom: 40px;
}

.success-summary {
    margin: 40px 0;
    text-align: left;
}

.summary-card {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 25px;
    background: #fafafa;
    border-radius: 12px;
    border: 2px solid #A39067;
}

.card-icon {
    flex-shrink: 0;
    width: 50px;
    height: 50px;
    background: #A39067;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

.card-content h3 {
    font-family: var(--font-primary);
    font-size: 1.4rem;
    font-weight: 400;
    margin-bottom: 8px;
    color: #2c2c2c;
}

.subscription-number {
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 8px;
}

.subscription-price {
    font-size: 1.3rem;
    font-weight: 300;
    color: #A39067;
    margin-top: 5px;
}

.success-info {
    margin: 50px 0 40px;
    text-align: left;
}

.info-section {
    margin-bottom: 35px;
    padding-bottom: 35px;
    border-bottom: 1px solid #eee;
}

.info-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.info-header {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}

.info-icon {
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    background: rgba(163, 144, 103, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #A39067;
}

.info-header h3 {
    font-family: var(--font-primary);
    font-size: 1.2rem;
    font-weight: 400;
    color: #2c2c2c;
    margin: 0;
}

.info-section p {
    margin: 0 0 10px 0;
    color: #666;
    line-height: 1.6;
    font-size: 0.95rem;
}

.info-section p:last-child {
    margin-bottom: 0;
}

.highlight {
    background: #fff3e0;
    padding: 12px 15px;
    border-radius: 6px;
    border-left: 3px solid #ff9800;
    margin-top: 15px !important;
}

.highlight strong {
    color: #e65100;
}

.info-section a {
    color: #A39067;
    text-decoration: none;
    font-weight: 500;
}

.info-section a:hover {
    text-decoration: underline;
}

.success-actions {
    display: flex;
    gap: 20px;
    justify-content: center;
    margin-top: 40px;
}

.btn-primary,
.btn-secondary {
    padding: 14px 30px;
    border: none;
    border-radius: 8px;
    font-size: 0.95rem;
    font-weight: 500;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s ease;
    cursor: pointer;
}

.btn-primary {
    background: #A39067;
    color: white;
}

.btn-primary:hover {
    background: #8b7554;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(163, 144, 103, 0.3);
}

.btn-secondary {
    background: white;
    color: #2c2c2c;
    border: 1px solid #ddd;
}

.btn-secondary:hover {
    border-color: #A39067;
    color: #A39067;
}

/* Responsive */
@media (max-width: 768px) {
    .subscription-success {
        padding: 40px 0;
    }
    
    .success-content {
        padding: 40px 25px;
    }
    
    .success-header h1 {
        font-size: 2rem;
    }
    
    .success-icon {
        width: 80px;
        height: 80px;
    }
    
    .success-icon svg {
        width: 50px;
        height: 50px;
    }
    
    .summary-card {
        flex-direction: column;
        text-align: center;
    }
    
    .success-actions {
        flex-direction: column;
    }
    
    .info-section {
        margin-bottom: 25px;
        padding-bottom: 25px;
    }
}
</style>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>

