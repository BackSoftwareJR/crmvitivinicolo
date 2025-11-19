<?php
/**
 * Gestione Newsletter - Nuovi iscritti e Gestiti
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

$user_id = $_SESSION['cantina_user_id'];
$user_name = $_SESSION['cantina_user_name'];
$user_role = $_SESSION['cantina_user_role'];

$page_title = 'Gestione Newsletter - ' . APP_NAME;

// Recupera nuovi iscritti (non ancora gestiti)
$new_subscribers_query = "
    SELECT id, first_name, last_name, email, newsletter_source, newsletter_consent_date, created_at
    FROM users
    WHERE newsletter_consent = 1 
    AND newsletter_managed = 0
    ORDER BY newsletter_consent_date DESC
";
$new_subscribers = db_fetch_all($new_subscribers_query);

// Recupera iscritti già gestiti
$managed_subscribers_query = "
    SELECT id, first_name, last_name, email, newsletter_source, newsletter_consent_date, created_at
    FROM users
    WHERE newsletter_consent = 1 
    AND newsletter_managed = 1
    ORDER BY newsletter_consent_date DESC
";
$managed_subscribers = db_fetch_all($managed_subscribers_query);

// Calcola statistiche
$total_new = count($new_subscribers);
$total_managed = count($managed_subscribers);
$total_subscribers = $total_new + $total_managed;

// Recupera contatori per badge menu
$pending_bookings_count = (int)db_count('experience_bookings', "status = 'pending'");
$pending_modifications_count = (int)db_count('booking_modification_requests', "status = 'pending'");
$pending_gift_cards_count = (int)db_count('gift_cards', "status = 'pending'");

// Include header
include_once 'views/layouts/cantina-header.php';
?>

<style>
    :root {
        --primary-gold: #C9A961;
        --primary-gold-light: #D4B976;
        --primary-gold-dark: #B8964E;
        --bg-white: #FFFFFF;
        --bg-light: #F8F9FA;
        --border-light: #E5E7EB;
        --text-dark: #1F2937;
        --text-light: #6B7280;
        --text-muted: #9CA3AF;
        --shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.07);
        --shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.1);
        --radius-sm: 6px;
        --radius-md: 8px;
        --radius-lg: 12px;
        --transition: all 0.2s ease;
    }
    
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Inter', sans-serif;
        background: var(--bg-light);
        color: var(--text-dark);
        line-height: 1.6;
    }
    
    .cantina-container {
        max-width: 1600px;
        margin: 0 auto;
        padding: 2rem;
    }
    
    .page-header {
        margin-bottom: 2rem;
    }
    
    .page-title {
        font-size: 2.5rem;
        font-weight: 600;
        letter-spacing: -0.02em;
        margin-bottom: 0.5rem;
        color: var(--text-dark);
    }
    
    .page-subtitle {
        font-size: 1.125rem;
        color: var(--text-light);
        font-weight: 400;
    }
    
    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .stat-card {
        background: var(--bg-white);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        box-shadow: var(--shadow-sm);
    }
    
    .stat-label {
        font-size: 0.875rem;
        color: var(--text-light);
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.5rem;
    }
    
    .stat-value {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--primary-gold);
        line-height: 1;
    }
    
    /* Boxes Grid */
    .boxes-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(600px, 1fr));
        gap: 2rem;
        margin-bottom: 2rem;
    }
    
    .box-container {
        background: var(--bg-white);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
        overflow: hidden;
    }
    
    .box-header {
        padding: 1.5rem;
        border-bottom: 1px solid var(--border-light);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .box-header h2 {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--text-dark);
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .box-header .badge {
        background: var(--primary-gold);
        color: white;
        padding: 0.25rem 0.75rem;
        border-radius: 999px;
        font-size: 0.875rem;
        font-weight: 600;
    }
    
    .box-actions {
        display: flex;
        gap: 0.75rem;
    }
    
    .btn {
        padding: 0.625rem 1.25rem;
        border: none;
        border-radius: var(--radius-md);
        font-weight: 500;
        font-size: 0.875rem;
        cursor: pointer;
        transition: var(--transition);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .btn-primary {
        background: var(--primary-gold);
        color: white;
    }
    
    .btn-primary:hover {
        background: var(--primary-gold-dark);
    }
    
    .btn-secondary {
        background: var(--bg-light);
        color: var(--text-dark);
        border: 1px solid var(--border-light);
    }
    
    .btn-secondary:hover {
        background: #E5E7EB;
    }
    
    .btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    
    /* Subscribers List */
    .subscribers-list {
        max-height: 600px;
        overflow-y: auto;
    }
    
    .subscriber-item {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid var(--border-light);
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: var(--transition);
    }
    
    .subscriber-item:hover {
        background: var(--bg-light);
    }
    
    .subscriber-item:last-child {
        border-bottom: none;
    }
    
    .subscriber-info {
        flex: 1;
    }
    
    .subscriber-name {
        font-weight: 600;
        color: var(--text-dark);
        font-size: 1rem;
        margin-bottom: 0.25rem;
    }
    
    .subscriber-email {
        color: var(--text-light);
        font-size: 0.875rem;
        margin-bottom: 0.25rem;
    }
    
    .subscriber-meta {
        display: flex;
        gap: 1rem;
        font-size: 0.75rem;
        color: var(--text-muted);
    }
    
    .subscriber-source {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        background: var(--bg-light);
        padding: 0.25rem 0.625rem;
        border-radius: var(--radius-sm);
        font-weight: 500;
    }
    
    .empty-state {
        padding: 4rem 2rem;
        text-align: center;
        color: var(--text-muted);
    }
    
    .empty-state svg {
        margin: 0 auto 1rem;
        opacity: 0.5;
    }
    
    .empty-state h3 {
        font-size: 1.125rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: var(--text-light);
    }
    
    .empty-state p {
        font-size: 0.875rem;
    }
    
    /* Toast Notification */
    .toast {
        position: fixed;
        top: 100px;
        right: 2rem;
        background: var(--text-dark);
        color: white;
        padding: 1rem 1.5rem;
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-lg);
        display: none;
        align-items: center;
        gap: 0.75rem;
        z-index: 1000;
        animation: slideIn 0.3s ease;
    }
    
    .toast.show {
        display: flex;
    }
    
    .toast.success {
        background: #10B981;
    }
    
    .toast.error {
        background: #EF4444;
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    /* Responsive */
    @media (max-width: 1024px) {
        .boxes-grid {
            grid-template-columns: 1fr;
        }
    }
    
    @media (max-width: 768px) {
        .cantina-container {
            padding: 1rem;
        }
        
        .page-title {
            font-size: 2rem;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .box-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .box-actions {
            width: 100%;
            flex-direction: column;
        }
        
        .btn {
            width: 100%;
            justify-content: center;
        }
        
        .tab-navigation {
            flex-direction: column;
            gap: 0;
        }
        
        .tab-link {
            border-bottom: 1px solid var(--border-light);
            border-left: 2px solid transparent;
            margin-bottom: 0;
        }
        
        .tab-link.active {
            border-bottom-color: var(--border-light);
            border-left-color: var(--primary-gold);
        }
    }
    
    /* Tab Navigation - Stile uniforme con altre pagine cantina */
    .tab-navigation {
        display: flex;
        gap: 1.5rem;
        border-bottom: 1px solid var(--border-light);
        margin-bottom: 3rem;
        flex-wrap: wrap;
    }
    
    .tab-link {
        padding: 1rem 1.5rem;
        text-decoration: none;
        color: var(--text-muted);
        font-weight: 500;
        font-size: 0.9375rem;
        border-bottom: 2px solid transparent;
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: -1px;
    }
    
    .tab-link:hover {
        color: var(--text-dark);
    }
    
    .tab-link.active {
        color: var(--primary-gold);
        border-bottom-color: var(--primary-gold);
    }
    
    .tab-badge {
        background: var(--bg-light);
        color: var(--text-muted);
        padding: 0.125rem 0.5rem;
        border-radius: 12px;
        font-size: 0.8125rem;
        font-weight: 600;
        min-width: 20px;
        text-align: center;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
    }
    
    .tab-link.active .tab-badge {
        background: var(--primary-gold);
        color: white;
    }
</style>

<div class="cantina-container">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">Gestione Newsletter</h1>
        <p class="page-subtitle">Gestisci gli iscritti alla newsletter della cantina</p>
    </div>

    <!-- Tab Navigation -->
    <div class="tab-navigation">
        <a href="cantina_bookings.php?tab=bookings" class="tab-link">
            <i class="fas fa-calendar-check"></i>
            <span>Prenotazioni</span>
            <?php if ($pending_bookings_count > 0): ?>
                <span class="tab-badge" style="background: #f97316; color: white;"><?php echo $pending_bookings_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="cantina_bookings.php?tab=requests" class="tab-link">
            <i class="fas fa-edit"></i>
            <span>Richieste di Modifica</span>
            <?php if ($pending_modifications_count > 0): ?>
                <span class="tab-badge" style="background: #f97316; color: white;"><?php echo $pending_modifications_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="cantina_gift_cards.php" class="tab-link">
            <i class="fas fa-gift"></i>
            <span>Gestione Gift Card</span>
            <?php if ($pending_gift_cards_count > 0): ?>
                <span class="tab-badge" style="background: #f97316; color: white;"><?php echo $pending_gift_cards_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="cantina_experiences.php" class="tab-link">
            <i class="fas fa-wine-glass"></i>
            <span>Modifica Esperienze</span>
        </a>
        <a href="calendar.php" class="tab-link">
            <i class="fas fa-calendar-alt"></i>
            <span>A Calendario</span>
        </a>
        <a href="newsletter_management.php" class="tab-link active">
            <i class="fas fa-envelope"></i>
            <span>Newsletter</span>
        </a>
    </div>
    
    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Nuovi Iscritti</div>
            <div class="stat-value"><?php echo $total_new; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Già Gestiti</div>
            <div class="stat-value"><?php echo $total_managed; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Totale Iscritti</div>
            <div class="stat-value"><?php echo $total_subscribers; ?></div>
        </div>
    </div>
    
    <!-- Boxes Grid -->
    <div class="boxes-grid">
        <!-- Nuovi Iscritti Box -->
        <div class="box-container">
            <div class="box-header">
                <h2>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <line x1="19" y1="8" x2="19" y2="14"></line>
                        <line x1="22" y1="11" x2="16" y2="11"></line>
                    </svg>
                    Nuovi Iscritti
                    <span class="badge"><?php echo $total_new; ?></span>
                </h2>
                <div class="box-actions">
                    <button type="button" class="btn btn-secondary" onclick="copyNewEmails()" <?php echo $total_new === 0 ? 'disabled' : ''; ?>>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                        </svg>
                        Copia Email
                    </button>
                    <button type="button" class="btn btn-primary" onclick="markAsManaged()" <?php echo $total_new === 0 ? 'disabled' : ''; ?>>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="9 11 12 14 22 4"></polyline>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                        Segna come Gestiti
                    </button>
                </div>
            </div>
            <div class="subscribers-list">
                <?php if ($total_new > 0): ?>
                    <?php foreach ($new_subscribers as $subscriber): ?>
                        <div class="subscriber-item">
                            <div class="subscriber-info">
                                <div class="subscriber-name">
                                    <?php echo htmlspecialchars($subscriber['first_name'] . ' ' . $subscriber['last_name']); ?>
                                </div>
                                <div class="subscriber-email">
                                    <?php echo htmlspecialchars($subscriber['email']); ?>
                                </div>
                                <div class="subscriber-meta">
                                    <?php if ($subscriber['newsletter_source']): ?>
                                        <span class="subscriber-source">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                                <circle cx="12" cy="10" r="3"></circle>
                                            </svg>
                                            <?php echo htmlspecialchars(ucfirst($subscriber['newsletter_source'])); ?>
                                        </span>
                                    <?php endif; ?>
                                    <span>
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <polyline points="12 6 12 12 16 14"></polyline>
                                        </svg>
                                        <?php echo date('d/m/Y H:i', strtotime($subscriber['newsletter_consent_date'] ?? $subscriber['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <line x1="19" y1="8" x2="19" y2="14"></line>
                            <line x1="22" y1="11" x2="16" y2="11"></line>
                        </svg>
                        <h3>Nessun nuovo iscritto</h3>
                        <p>Tutti gli iscritti sono stati gestiti</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Gestiti Box -->
        <div class="box-container">
            <div class="box-header">
                <h2>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <polyline points="17 11 19 13 23 9"></polyline>
                    </svg>
                    Già Gestiti
                    <span class="badge"><?php echo $total_managed; ?></span>
                </h2>
            </div>
            <div class="subscribers-list">
                <?php if ($total_managed > 0): ?>
                    <?php foreach ($managed_subscribers as $subscriber): ?>
                        <div class="subscriber-item">
                            <div class="subscriber-info">
                                <div class="subscriber-name">
                                    <?php echo htmlspecialchars($subscriber['first_name'] . ' ' . $subscriber['last_name']); ?>
                                </div>
                                <div class="subscriber-email">
                                    <?php echo htmlspecialchars($subscriber['email']); ?>
                                </div>
                                <div class="subscriber-meta">
                                    <?php if ($subscriber['newsletter_source']): ?>
                                        <span class="subscriber-source">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                                <circle cx="12" cy="10" r="3"></circle>
                                            </svg>
                                            <?php echo htmlspecialchars(ucfirst($subscriber['newsletter_source'])); ?>
                                        </span>
                                    <?php endif; ?>
                                    <span>
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <polyline points="12 6 12 12 16 14"></polyline>
                                        </svg>
                                        <?php echo date('d/m/Y H:i', strtotime($subscriber['newsletter_consent_date'] ?? $subscriber['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <polyline points="17 11 19 13 23 9"></polyline>
                        </svg>
                        <h3>Nessun iscritto gestito</h3>
                        <p>Gli iscritti gestiti appariranno qui</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="toast">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <polyline points="20 6 9 17 4 12"></polyline>
    </svg>
    <span id="toast-message"></span>
</div>

<script>
    // Funzione per mostrare toast
    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        const toastMessage = document.getElementById('toast-message');
        
        toastMessage.textContent = message;
        toast.className = 'toast show ' + type;
        
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }
    
    // Copia le email dei nuovi iscritti
    function copyNewEmails() {
        const newSubscribers = <?php echo json_encode($new_subscribers); ?>;
        
        if (newSubscribers.length === 0) {
            showToast('Nessun nuovo iscritto da copiare', 'error');
            return;
        }
        
        // Crea stringa con nome, cognome e email
        const emailList = newSubscribers.map(sub => 
            `${sub.first_name} ${sub.last_name} <${sub.email}>`
        ).join('\n');
        
        // Copia negli appunti
        navigator.clipboard.writeText(emailList).then(() => {
            showToast(`${newSubscribers.length} email copiate negli appunti!`, 'success');
        }).catch(err => {
            console.error('Errore nella copia:', err);
            showToast('Errore nella copia delle email', 'error');
        });
    }
    
    // Segna tutti i nuovi come gestiti
    function markAsManaged() {
        const newSubscribers = <?php echo json_encode($new_subscribers); ?>;
        
        if (newSubscribers.length === 0) {
            showToast('Nessun nuovo iscritto da gestire', 'error');
            return;
        }
        
        if (!confirm(`Vuoi segnare ${newSubscribers.length} iscritti come gestiti?\nQuesta operazione non può essere annullata.`)) {
            return;
        }
        
        // Invia richiesta API
        fetch('<?php echo BASE_URL; ?>/admin/api/mark_subscribers_managed.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                subscriber_ids: newSubscribers.map(sub => sub.id)
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                // Ricarica la pagina dopo 1.5 secondi
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showToast(data.message || 'Errore nell\'operazione', 'error');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            showToast('Errore nella comunicazione con il server', 'error');
        });
    }
</script>

</body>
</html>

