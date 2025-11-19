<?php
/**
 * CRM Viti - Dashboard
 * 
 * Dashboard utente con focus sulle esperienze, prenotazioni e supporto
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';
require_once BASEPATH . '/src/experiences.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è autenticato
require_login('login.php');

// Debug: Verifica stato sessione
error_log("Dashboard: Session data: " . json_encode($_SESSION));

// Ottiene i dati dell'utente corrente
$current_user = get_current_user_data();

// Debug: Verifica dati utente
error_log("Dashboard: Current user data: " . json_encode($current_user));

// Verifica se il profilo è completo
$is_profile_complete = is_profile_complete($current_user);

// Verifica se l'utente è membro del Wine Club
$is_wine_club_member = isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';

// Verifica che l'utente sia autenticato correttamente
if (!$current_user || !isset($current_user['id'])) {
    // Log dell'errore per debug
    error_log("Dashboard: Utente non autenticato o dati mancanti. Session: " . json_encode($_SESSION));
    
    // Reindirizza alla pagina di errore (percorso relativo perché siamo in public/)
    header('Location: error.php?type=session_expired');
    exit;
}

$user_id = $current_user['id'];

// Verifica se l'utente ha una password impostata - controlla direttamente dal database
$password_check_sql = "SELECT password FROM users WHERE id = " . (int)$user_id;
$password_result = db_fetch_assoc($password_check_sql);
$has_password = !empty($password_result['password']) && $password_result['password'] !== null;

// Ottiene le prenotazioni esperienze dell'utente
$upcoming_experiences = get_user_upcoming_experiences($user_id, 5);
$pending_experiences = get_user_experience_bookings($user_id, 'pending', true, 3);

// Unisce le esperienze confermate e quelle in attesa nella stessa lista
$all_experiences = array_merge($upcoming_experiences, $pending_experiences);

// Ordina per data di prenotazione (più recenti prima)
usort($all_experiences, function($a, $b) {
    $date_a = strtotime($a['booking_date'] . ' ' . $a['booking_time']);
    $date_b = strtotime($b['booking_date'] . ' ' . $b['booking_time']);
    return $date_a - $date_b;
});

// Ottiene le esperienze passate (date precedenti a oggi)
$past_experiences = [];
$past_sql = "SELECT eb.*, e.title, e.description, e.price, e.location, e.duration_hours, e.experience_type
             FROM experience_bookings eb
             JOIN events e ON eb.event_id = e.id
             WHERE eb.user_id = $user_id 
             AND eb.booking_date < CURDATE()
             AND eb.status IN ('confirmed', 'completed')
             ORDER BY eb.booking_date DESC, eb.booking_time DESC
             LIMIT 3";
$past_result = db_query($past_sql);
if ($past_result && $past_result->num_rows > 0) {
    while ($experience = $past_result->fetch_assoc()) {
        $past_experiences[] = $experience;
    }
}

// Ottiene le richieste di modifica attive dell'utente e le mappa per booking_id
$active_modification_requests = [];
$requests_sql = "SELECT bmr.*, e.title as experience_title, eb.booking_date, eb.booking_time, eb.booking_number 
                 FROM booking_modification_requests bmr
                 JOIN experience_bookings eb ON bmr.booking_id = eb.id
                 JOIN events e ON eb.event_id = e.id
                 WHERE bmr.user_id = $user_id 
                 AND bmr.status IN ('pending', 'approved')
                 ORDER BY bmr.created_at DESC";
$requests_result = db_query($requests_sql);
if ($requests_result && $requests_result->num_rows > 0) {
    while ($request = $requests_result->fetch_assoc()) {
        $active_modification_requests[$request['booking_id']] = $request;
    }
}

// Funzione per ottenere i dati aggiornati di una prenotazione
function get_updated_booking_data($booking_id, $active_modification_requests) {
    // Se c'è una richiesta approvata, usa i dati richiesti
    if (isset($active_modification_requests[$booking_id]) && 
        $active_modification_requests[$booking_id]['status'] === 'approved') {
        
        $request = $active_modification_requests[$booking_id];
        
        // Se la richiesta ha nuovi dati, usali
        if ($request['requested_booking_date'] || $request['requested_booking_time'] || $request['requested_guests_count']) {
            return [
                // Nuovi dati
                'booking_date' => $request['requested_booking_date'] ?: $request['current_booking_date'],
                'booking_time' => $request['requested_booking_time'] ?: $request['current_booking_time'],
                'guests_count' => $request['requested_guests_count'] ?: $request['current_guests_count'],
                // Dati originali (al momento della richiesta)
                'original_booking_date' => $request['current_booking_date'] ?? null,
                'original_booking_time' => $request['current_booking_time'] ?? null,
                'original_guests_count' => $request['current_guests_count'] ?? null,
                'has_modification' => true,
                'modification_status' => 'approved'
            ];
        }
    }
    
    // Altrimenti usa i dati originali
    return [
        'has_modification' => false,
        'modification_status' => null
    ];
}

// Statistiche KPI rimosse come richiesto

// Titolo della pagina
$page_title = 'Dashboard Esperienze - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<?php if (!empty($_SESSION['needs_password_setup'])): ?>
    <div class="alert alert-warning" style="margin-top:16px;">
        <strong>Benvenuto!</strong> Per completare la sicurezza del tuo account, imposta adesso una password.
        <a href="crea-password.php?email=<?php echo urlencode($current_user['email']); ?>" class="login-link" style="margin-left:8px;">Crea password</a>
    </div>
    <?php unset($_SESSION['needs_password_setup']); ?>
<?php endif; ?>

<?php if (!empty($_SESSION['password_reset_success'])): ?>
    <div class="alert alert-success" style="margin:16px;">
        <strong>Password aggiornata!</strong> La tua password è stata reimpostata con successo. Il tuo account è ora più sicuro.
    </div>
    <?php unset($_SESSION['password_reset_success']); ?>
<?php endif; ?>

<?php if (!empty($_SESSION['profile_update_success']) || isset($_GET['profile_updated'])): ?>
    <div class="alert alert-success profile-update-alert" style="margin:140px 16px 24px;">
        <strong>Profilo aggiornato!</strong> I tuoi dati sono stati salvati con successo.
    </div>
    <?php unset($_SESSION['profile_update_success']); ?>
    <script>
        // Nascondi il messaggio dopo 1 secondo
        setTimeout(function() {
            const alert = document.querySelector('.profile-update-alert');
            if (alert) {
                alert.style.transition = 'opacity 0.3s ease';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 300);
            }
        }, 1000);
    </script>
<?php endif; ?>

<?php if (!$has_password): ?>
    <div class="password-security-alert" style="margin: 140px 16px 24px; background: #FEF2F2; border: 1px solid #FECACA; border-left: 3px solid #DC2626; border-radius: var(--radius-md); padding: 20px 24px; box-shadow: var(--shadow-sm); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
        <div style="flex: 1; min-width: 250px;">
            <strong style="display: block; margin-bottom: 6px; font-size: 0.95rem; font-weight: 600; color: #DC2626;">🔒 Sicurezza Account</strong>
            <span style="font-size: 0.875rem; color: #991B1B; line-height: 1.5;">Per motivi di sicurezza, ti consigliamo di impostare una password per proteggere il tuo account.</span>
        </div>
        <a href="setup-password.php" style="background: #DC2626; color: #fff; padding: 10px 20px; border-radius: var(--radius-sm); text-decoration: none; font-weight: 500; font-size: 0.875rem; white-space: nowrap; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(220, 38, 38, 0.2);" onmouseover="this.style.background='#B91C1C'; this.style.transform='translateY(-1px)'; this.style.boxShadow='0 2px 6px rgba(220, 38, 38, 0.3)'" onmouseout="this.style.background='#DC2626'; this.style.transform='translateY(0)'; this.style.boxShadow='0 1px 3px rgba(220, 38, 38, 0.2)'">Imposta password</a>
    </div>
<?php elseif (!$is_profile_complete): ?>
    <div class="profile-incomplete-alert" style="margin: 140px 16px 24px; background: var(--bg-white); border: 1px solid var(--border-light); border-left: 3px solid var(--primary-gold); border-radius: var(--radius-md); padding: 20px 24px; box-shadow: var(--shadow-sm); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
        <div style="flex: 1; min-width: 250px;">
            <strong style="display: block; margin-bottom: 6px; font-size: 0.95rem; font-weight: 600; color: var(--text-dark);">Completa il tuo profilo</strong>
            <span style="font-size: 0.875rem; color: var(--text-light); line-height: 1.5;">Aggiungi alcuni dei tuoi dati per migliorare la tua esperienza con Josetta Saffirio.</span>
        </div>
        <a href="profile.php" style="background: var(--primary-gold); color: #fff; padding: 10px 20px; border-radius: var(--radius-sm); text-decoration: none; font-weight: 500; font-size: 0.875rem; white-space: nowrap; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(201, 169, 97, 0.2);" onmouseover="this.style.background='var(--primary-gold-dark)'; this.style.transform='translateY(-1px)'; this.style.boxShadow='0 2px 6px rgba(201, 169, 97, 0.3)'" onmouseout="this.style.background='var(--primary-gold)'; this.style.transform='translateY(0)'; this.style.boxShadow='0 1px 3px rgba(201, 169, 97, 0.2)'">Completa profilo</a>
    </div>
<?php endif; ?>

<!-- Dashboard CSS -->
<link rel="stylesheet" href="css/dashboard-styles.css?v=<?php echo time(); ?>">

<div class="dashboard-container">
    <!-- Alert di successo per prenotazioni -->
    <?php if (isset($_GET['booking_success']) && isset($_SESSION['booking_success'])): ?>
        <div class="success-alert">
            <div class="success-content">
                <div class="success-icon">✓</div>
                <div class="success-text">
                    <h3>
                        <?php if ($_SESSION['booking_success']['booking_status'] === 'confirmed'): ?>
                            Prenotazione Confermata!
                        <?php else: ?>
                            Prenotazione Inviata!
                        <?php endif; ?>
                    </h3>
                    <p>
                        <?php if ($_SESSION['booking_success']['booking_status'] === 'confirmed'): ?>
                            La tua esperienza è stata confermata immediatamente. Riceverai una email di conferma a breve.
                        <?php else: ?>
                            La tua prenotazione è stata inviata e sarà confermata a breve. Riceverai una email di conferma non appena sarà approvata.
                        <?php endif; ?>
                    </p>
                    <div class="booking-details">
                        <strong><?php echo htmlspecialchars($_SESSION['booking_success']['experience_title']); ?></strong><br>
                        Data: <?php echo date('d/m/Y', strtotime($_SESSION['booking_success']['booking_date'])); ?> 
                        alle <?php echo $_SESSION['booking_success']['booking_time']; ?><br>
                        Numero: <?php echo htmlspecialchars($_SESSION['booking_success']['booking_number']); ?>
                    </div>
                </div>
            </div>
            <button class="close-alert" onclick="this.parentElement.remove()">×</button>
        </div>
    <?php endif; ?>

    <!-- Header principale -->
    <header class="dashboard-header" style="margin-top: <?php echo (!$is_profile_complete) ? '0' : '140px'; ?>;">
        <div class="header-content">
            <div class="welcome-section">
                <h1>Benvenuto, <?php echo htmlspecialchars($current_user['first_name'] ?? 'Utente'); ?>!</h1>
                <p class="subtitle">Le tue esperienze nelle Langhe con Josetta Saffirio</p>
                <p class="last-login">Ultimo accesso: <?php echo date('d/m/Y H:i', strtotime($current_user['last_login'] ?? 'now')); ?></p>
            </div>
            <div class="user-profile">
                <div class="avatar">
                    <?php echo strtoupper(substr($current_user['first_name'] ?? 'U', 0, 1)); ?>
                </div>
                <div class="user-info">
                    <h3><?php echo htmlspecialchars(($current_user['first_name'] ?? '') . ' ' . ($current_user['last_name'] ?? '')); ?></h3>
                    <p><?php echo htmlspecialchars($current_user['email'] ?? ''); ?></p>
                </div>
            </div>
        </div>
    </header>



        <!-- Contenuto principale -->
    <main class="dashboard-main">
        <?php if ($is_wine_club_member): ?>
            <!-- Sezione Wine Club - Box moderni -->
            <section class="wine-club-section">
                <div class="section-header-main">
                    <h2>Wine Club</h2>
                    <p class="section-subtitle">Gestisci le tue attività esclusive del Wine Club</p>
                </div>
                <div class="wine-club-grid">
                    <a href="my-experiences.php" class="wine-club-box">
                        <div class="wine-club-box-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14,2 14,8 20,8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                <polyline points="10,9 9,9 8,9"></polyline>
                            </svg>
                        </div>
                        <div class="wine-club-box-content">
                            <h3>Le Mie Esperienze</h3>
                            <p>Visualizza e gestisci le tue prenotazioni</p>
                        </div>
                        <div class="wine-club-box-arrow">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14M12 5l7 7-7 7"></path>
                            </svg>
                        </div>
                    </a>
                    
                    <a href="wine-club-myorders.php" class="wine-club-box">
                        <div class="wine-club-box-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                <line x1="3" y1="6" x2="21" y2="6"></line>
                                <path d="M16 10a4 4 0 0 1-8 0"></path>
                            </svg>
                        </div>
                        <div class="wine-club-box-content">
                            <h3>Ordini dello Shop</h3>
                            <p>I tuoi ordini dallo shop esclusivo</p>
                        </div>
                        <div class="wine-club-box-arrow">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14M12 5l7 7-7 7"></path>
                            </svg>
                        </div>
                    </a>
                    
                    <a href="wine-club-collection-orders.php" class="wine-club-box">
                        <div class="wine-club-box-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                <line x1="12" y1="22.08" x2="12" y2="12"></line>
                            </svg>
                        </div>
                        <div class="wine-club-box-content">
                            <h3>Ordini Collezione Saffirio</h3>
                            <p>Le tue selezioni dalla collezione</p>
                        </div>
                        <div class="wine-club-box-arrow">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14M12 5l7 7-7 7"></path>
                            </svg>
                        </div>
                    </a>
                    
                    <a href="magnum-my-gifts.php" class="wine-club-box">
                        <div class="wine-club-box-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 12 20 8 6 8 6 12"></polyline>
                                <rect x="6" y="14" width="14" height="6"></rect>
                                <path d="M6 10a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v4H6v-4z"></path>
                            </svg>
                        </div>
                        <div class="wine-club-box-content">
                            <h3>I Miei Regali</h3>
                            <p>Regali personalizzati e gift card</p>
                        </div>
                        <div class="wine-club-box-arrow">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14M12 5l7 7-7 7"></path>
                            </svg>
                        </div>
                    </a>
                    
                    <a href="my-subscription.php" class="wine-club-box">
                        <div class="wine-club-box-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </div>
                        <div class="wine-club-box-content">
                            <h3>Il Mio Abbonamento</h3>
                            <p>Gestisci il tuo abbonamento Wine Club</p>
                        </div>
                        <div class="wine-club-box-arrow">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14M12 5l7 7-7 7"></path>
                            </svg>
                        </div>
                    </a>
                </div>
            </section>
        <?php else: ?>
            <!-- Sezione esperienze attive -->
            <section class="experiences-section">
                <div class="section-header-main">
                    <h2>Le Tue Esperienze</h2>
                    <div class="section-actions">
                        <a href="my-experiences.php" class="btn-secondary">Visualizza Tutte</a>
                        <a href="index_esperienze.php" class="btn-primary">Prenota Nuova</a>
                    </div>
                </div>

            <!-- Esperienze in programma -->
            <div class="experiences-container">
                <?php if (empty($all_experiences)): ?>
                    <div class="empty-state-main">
                        <div class="empty-icon">
                            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
                            </svg>
                        </div>
                        <div class="empty-content">
                            <h3>Nessuna esperienza in programma</h3>
                            <p>Scopri le nostre esperienze esclusive nelle Langhe e prenota la tua prossima avventura</p>
                            <a href="index_esperienze.php" class="cta-button">Esplora Esperienze</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="experiences-grid">
                        <?php foreach ($all_experiences as $experience): ?>
                            <?php
                            $booking_datetime = strtotime($experience['booking_date'] . ' ' . $experience['booking_time']);
                            ?>
                            <div class="experience-card-modern">
                                <div class="card-header-minimal">
                                    <div class="experience-date-minimal">
                                    <?php 
                                    $updated_data = get_updated_booking_data($experience['id'], $active_modification_requests);
                                    if ($updated_data['has_modification'] && $updated_data['modification_status'] === 'approved'): 
                                    ?>
                                            <div class="date-wrapper">
                                                <div class="date-old"><?php echo date('d M', strtotime($updated_data['original_booking_date'] ?? $experience['booking_date'])); ?></div>
                                                <div class="date-new"><?php echo date('d M', strtotime($updated_data['booking_date'])); ?></div>
                                        </div>
                                    <?php else: ?>
                                            <div class="date-single"><?php echo date('d M', strtotime($experience['booking_date'])); ?></div>
                                    <?php endif; ?>
                                    </div>
                                    <div class="status-badge-minimal">
                                        <span class="status-dot status-<?php echo strtolower($experience['status']); ?>"></span>
                                        <span class="status-text">
                                            <?php 
                                            $status_labels = [
                                                'confirmed' => 'Confermata',
                                                'pending' => 'In attesa',
                                                'completed' => 'Completata',
                                                'cancelled' => 'Cancellata'
                                            ];
                                            echo $status_labels[strtolower($experience['status'])] ?? ucfirst($experience['status']);
                                            ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="card-body-minimal">
                                    <h3 class="experience-title-minimal"><?php echo htmlspecialchars($experience['title']); ?></h3>
                                <?php if (isset($active_modification_requests[$experience['id']])): ?>
                                    <?php $request = $active_modification_requests[$experience['id']]; ?>
                                        <div class="modification-indicator-minimal">
                                            <span class="mod-badge mod-<?php echo $request['status']; ?>">
                                                <?php 
                                                $request_type_labels = [
                                                    'cancel_booking' => 'Cancellazione',
                                                    'modify_date' => 'Modifica Data',
                                                    'modify_guests' => 'Modifica Ospiti',
                                                    'other' => 'Modifica'
                                                ];
                                                echo ($request_type_labels[$request['request_type']] ?? 'Modifica') . ' • ' . ($request['status'] === 'pending' ? 'In Elaborazione' : ($request['status'] === 'approved' ? 'Approvata' : ($request['status'] === 'rejected' ? 'Rifiutata' : 'Completata')));
                                                ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                        </div>
                                <div class="card-action-minimal">
                                    <a href="experience-booking-detail.php?id=<?php echo $experience['id']; ?>" class="btn-details-minimal">
                                        Dettagli
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M5 12h14M12 5l7 7-7 7"></path>
                                        </svg>
                                    </a>
                                    <a href="modify-booking.php?id=<?php echo $experience['id']; ?>" class="btn-modify-minimal">
                                        Modifica
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Richieste di modifica attive (stile minimalista) -->
            <?php if (!empty($active_modification_requests)): ?>
            <section class="modification-requests-section-compact">
                <h3>Richieste di Modifica Attive</h3>
                <div class="requests-grid-compact">
                    <?php foreach ($active_modification_requests as $request): ?>
                        <div class="request-card-compact">
                            <div class="request-header-compact">
                                <div class="request-type-compact">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <?php if ($request['request_type'] === 'cancel_booking'): ?>
                                            <path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/>
                                        <?php elseif ($request['request_type'] === 'modify_date'): ?>
                                            <path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/>
                                        <?php elseif ($request['request_type'] === 'modify_guests'): ?>
                                            <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 7a4 4 0 100 8 4 4 0 000-8z"/>
                                        <?php else: ?>
                                            <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                        <?php endif; ?>
                                    </svg>
                                    <span>
                                        <?php 
                                        $request_type_labels = [
                                            'cancel_booking' => 'Cancellazione',
                                            'modify_date' => 'Modifica Data/Orario',
                                            'modify_guests' => 'Modifica Ospiti',
                                            'other' => 'Modifica'
                                        ];
                                        echo $request_type_labels[$request['request_type']] ?? 'Modifica';
                                        ?>
                                    </span>
                                </div>
                                <div class="request-status-compact">
                                    <span class="status-badge-compact status-<?php echo $request['status']; ?>">
                                        <?php 
                                        $status_labels = [
                                            'pending' => 'In Elaborazione',
                                            'approved' => 'Approvata',
                                            'rejected' => 'Rifiutata',
                                            'completed' => 'Completata'
                                        ];
                                        echo $status_labels[$request['status']] ?? 'In Elaborazione';
                                        ?>
                                    </span>
                                </div>
                            </div>
                            <div class="request-body-compact">
                                <h4><?php echo htmlspecialchars($request['experience_title'] ?? ''); ?></h4>
                                <div class="request-details-compact">
                                    <span>Prenotazione #<?php echo htmlspecialchars($request['booking_number'] ?? ''); ?></span>
                                    <span>Richiesta: <?php echo date('d/m/Y', strtotime($request['created_at'])); ?></span>
                                </div>
                            </div>
                            <div class="request-actions-compact">
                                <a href="modify-booking.php?id=<?php echo $request['booking_id']; ?>" class="btn-view-request-compact">
                                    Dettagli
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 12h14M12 5l7 7-7 7"></path>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <!-- Sidebar con azioni e informazioni -->
        <aside class="dashboard-sidebar">
            <!-- Azioni rapide -->
            <section class="sidebar-section">
                <h3>Azioni Rapide</h3>
                <div class="quick-actions">
                    <a href="profile.php" class="quick-action">
                        <div class="action-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        <span>Modifica Profilo</span>
                    </a>
                    <a href="my-experiences.php" class="quick-action">
                        <div class="action-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14,2 14,8 20,8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                <polyline points="10,9 9,9 8,9"></polyline>
                            </svg>
                        </div>
                        <span>Le Mie Esperienze</span>
                    </a>
                    <a href="my-gift-cards.php" class="quick-action">
                        <div class="action-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 7h-4m0 0V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2m0 0H4m0 0a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"></path>
                            </svg>
                        </div>
                        <span>Le Mie Gift Card</span>
                    </a>
                    <a href="#" class="quick-action" onclick="openSupportChat()">
                        <div class="action-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </div>
                        <span>Supporto</span>
                    </a>
                </div>
            </section>

            <!-- Esperienze passate - nascosto per membri Wine Club -->
            <?php if (!$is_wine_club_member): ?>
            <section class="sidebar-section">
                <h3>Esperienze Passate</h3>
                <?php if (empty($past_experiences)): ?>
                    <div class="empty-sidebar">
                        <p>Nessuna esperienza completata</p>
                    </div>
                <?php else: ?>
                    <div class="past-experiences">
                        <?php foreach ($past_experiences as $experience): ?>
                            <div class="past-item-modern">
                                <div class="past-date-modern">
                                    <?php echo date('d/m/Y', strtotime($experience['booking_date'])); ?>
                                </div>
                                <div class="past-info-modern">
                                    <h4><?php echo htmlspecialchars($experience['title']); ?></h4>
                                    <p><?php echo $experience['guests_count']; ?> ospiti</p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>
        </aside>
    </main>
</div>

<script>
function openSupportChat() {
    // Implementa l'apertura del chat di supporto
    alert('Funzionalità di supporto in arrivo!');
}
</script>

<?php 
// Include il footer
include BASEPATH . '/public/templates/footer.php'; 
?>