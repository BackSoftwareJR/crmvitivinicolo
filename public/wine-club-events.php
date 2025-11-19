<?php
/**
 * Wine Club Events - Eventi Dedicati
 * 
 * Pagina dedicata agli eventi esclusivi del Wine Club
 * Accessibile sia per membri che per visitatori
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';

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

// Verifica se l'utente è un adottante controllando la tabella adopters
$is_adopter = false;
if ($is_logged_in && $current_user) {
    try {
        $adopter_check = db_fetch_assoc(
            "SELECT COUNT(*) as count FROM adopters WHERE user_id = ? AND status = 'active' AND end_date >= CURDATE()",
            [$current_user['id']],
            'i'
        );
        $is_adopter = ($adopter_check['count'] ?? 0) > 0;
    } catch (Exception $e) {
        // Se la tabella non esiste o c'è un errore, considera non adottante
        $is_adopter = false;
    }
}

// Determina il tipo di accesso
$access_type = 'visitor';
if ($is_adopter) {
    $access_type = 'adopter';
} elseif ($is_wine_club_member) {
    $access_type = 'member';
} elseif ($is_logged_in) {
    $access_type = 'logged';
}

// Carica il model per gli eventi
require_once BASEPATH . '/admin/models/WineClubEventsModel.php';

// Ottieni TUTTI gli eventi attivi (mostrati a tutti)
$events = WineClubEventsModel::getAllActiveEvents();

// Titolo della pagina
$page_title = 'Eventi Dedicati - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<style>
/* Mobile hero adjustments - Wine Club Events */
@media (max-width: 768px) {
    .events-hero-bg .hero-title h1 {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
    }
    
    .events-hero-bg .hero-title h1 span {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
        display: inline !important;
    }
    
    .events-hero-bg .hero-description {
        font-size: 0.95rem !important;
        line-height: 1.5 !important;
    }
}

@media (max-width: 480px) {
    .events-hero-bg .hero-title h1 {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
    }
    
    .events-hero-bg .hero-title h1 span {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
        display: inline !important;
    }
    
    .events-hero-bg .hero-description {
        font-size: 0.85rem !important;
        line-height: 1.4 !important;
    }
}
</style>

<?php
// Funzione helper per ottenere la CTA appropriata in base al tipo di evento e stato utente
function getEventCTA($event, $access_type, $is_logged_in, $is_wine_club_member, $is_adopter) {
    $email_subject = $event['email_subject'] ?? 'Prenotazione ' . $event['title'];
    $email_link = 'mailto:info@josettasaffirio.com?subject=' . urlencode($email_subject);
    
    switch ($event['access_type']) {
        case 'all':
            // Evento aperto a tutti - tutti possono prenotare
            return [
                'text' => 'Prenota via email',
                'href' => $email_link,
                'class' => 'primary'
            ];
            
        case 'wine_club':
            // Evento per membri Wine Club
            if ($is_wine_club_member) {
                // È membro attivo del Wine Club → può prenotare
                return [
                    'text' => 'Prenota via email',
                    'href' => $email_link,
                    'class' => 'primary'
                ];
            } else if ($is_logged_in) {
                // È loggato ma non membro → deve entrare nel wine club
                return [
                    'text' => 'Entra nel Wine Club',
                    'href' => 'wine-club.php',
                    'class' => 'secondary'
                ];
            } else {
                // Visitatore → deve registrarsi/entrare nel wine club
                return [
                    'text' => 'Entra nel Wine Club',
                    'href' => 'wine-club.php',
                    'class' => 'secondary'
                ];
            }
            
        case 'adopters':
            // Evento solo per adottanti
            if ($is_adopter) {
                // È adottante → può prenotare
                return [
                    'text' => 'Prenota via email',
                    'href' => $email_link,
                    'class' => 'primary'
                ];
            } else {
                // Non è adottante → scopri progetto adozione (sia loggato che visitatore)
                return [
                    'text' => 'Scopri il progetto di adozione',
                    'href' => 'https://adottaunfilare.com/',
                    'class' => 'secondary',
                    'target' => '_blank'
                ];
            }
            
        case 'experience_purchase':
            // Evento solo per chi acquista esperienza
            if ($is_logged_in || $is_wine_club_member) {
                // Loggato → può scoprire esperienze o prenotare direttamente
                return [
                    'text' => 'Scopri le esperienze',
                    'href' => 'esperienze.php',
                    'class' => 'secondary'
                ];
            } else {
                // Visitatore → scopri esperienze
                return [
                    'text' => 'Scopri le esperienze',
                    'href' => 'esperienze.php',
                    'class' => 'secondary'
                ];
            }
            
        default:
            return [
                'text' => 'Contattaci',
                'href' => 'contact.php',
                'class' => 'secondary'
            ];
    }
}

// Funzione helper per ottenere il badge di accesso
function getAccessBadge($access_type) {
    $badges = [
        'all' => ['text' => 'APERTO A TUTTI', 'class' => 'member-access'],
        'wine_club' => ['text' => 'APERTO AI MEMBRI DEL WINE CLUB', 'class' => 'member-access'],
        'adopters' => ['text' => 'SOLO PER ADOTTANTI', 'class' => 'adopter-only'],
        'experience_purchase' => ['text' => 'ACQUISTA UN\'ESPERIENZA', 'class' => 'member-access']
    ];
    
    return $badges[$access_type] ?? ['text' => 'EVENTO RISERVATO', 'class' => 'member-access'];
}
?>

<!-- Wine Club Events Hero Section -->
<section class="hero events-hero-bg">
    <div class="hero-content">
        <div class="hero-title">
            <h1>
                <span data-text="Esperienze da condividere.">Esperienze da condividere</span>
            </h1>
        </div>
        <div class="hero-description">
            <p class="description-intro">Ogni evento segna un momento decisivo nel ciclo della vigna, un passaggio che merita di essere condiviso.</p>
            <div class="description-extended" id="extended-description" style="display: none;">
                <p>Il nostro calendario raccoglie appuntamenti riservati a chi ha scelto un legame più profondo con la cantina.</p>
                <p>Alcuni momenti sono riservati ai partecipanti di Adotta un filare, altri si aprono ai membri del Wine Club. Sono parentesi di autenticità, radicate nel lavoro quotidiano della nostra terra.</p>
            </div>
            <button class="read-more-btn" onclick="toggleDescription()">
                <span class="read-more-text">Leggi di più</span>
                <span class="read-more-arrow">↓</span>
            </button>
        </div>
    </div>
</section>

<!-- Eventi Section -->
<section class="wine-events-section">
    <div class="wine-events-container">
        <div class="events-grid">
            <?php if (empty($events)): ?>
                <div class="col-span-full text-center py-12">
                    <i class="fas fa-calendar-alt text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-2xl font-semibold text-gray-700 mb-2">Nessun evento disponibile</h3>
                    <p class="text-gray-600">Non ci sono eventi programmati al momento. Controlla di nuovo presto!</p>
                </div>
            <?php else: ?>
                <?php 
                $delay = 100;
                $months = [1 => 'Gennaio', 2 => 'Febbraio', 3 => 'Marzo', 4 => 'Aprile',
                          5 => 'Maggio', 6 => 'Giugno', 7 => 'Luglio', 8 => 'Agosto',
                          9 => 'Settembre', 10 => 'Ottobre', 11 => 'Novembre', 12 => 'Dicembre'];
                ?>
                <?php foreach ($events as $event): ?>
                    <?php
                    $event_date = new DateTime($event['event_date']);
                    $day = $event_date->format('d');
                    $month_num = (int)$event_date->format('n');
                    $month_name = $months[$month_num] ?? '';
                    
                    // Se c'è una data di fine, mostra il range
                    if (!empty($event['end_date'])) {
                        $end_date = new DateTime($event['end_date']);
                        $day = $day . '-' . $end_date->format('d');
                    }
                    
                    $badge = getAccessBadge($event['access_type']);
                    $cta = getEventCTA($event, $access_type, $is_logged_in, $is_wine_club_member, $is_adopter);
                    ?>
                    <div class="event-card" data-aos="fade-up" data-aos-delay="<?php echo $delay; ?>">
                        <div class="event-date">
                            <span class="event-day"><?php echo htmlspecialchars($day); ?></span>
                            <span class="event-month"><?php echo htmlspecialchars($month_name); ?></span>
                        </div>
                        <div class="event-content">
                            <div class="event-access-badge <?php echo htmlspecialchars($badge['class']); ?>">
                                <?php echo htmlspecialchars($badge['text']); ?>
                            </div>
                            <h3><?php echo htmlspecialchars($event['title']); ?></h3>
                            <?php if (!empty($event['description'])): ?>
                                <p><?php echo htmlspecialchars($event['description']); ?></p>
                            <?php endif; ?>
                            <div class="event-actions">
                                <a href="<?php echo htmlspecialchars($cta['href']); ?>" 
                                   class="event-btn <?php echo htmlspecialchars($cta['class']); ?>"
                                   <?php if (isset($cta['target'])): ?>target="<?php echo htmlspecialchars($cta['target']); ?>"<?php endif; ?>>
                                    <?php echo htmlspecialchars($cta['text']); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php $delay += 100; ?>
                <?php endforeach; ?>
            <?php endif; ?>


        </div>
    </div>
</section>

<!-- Sala Degustazioni Section -->
<section class="tasting-room-section">
    <div class="wine-events-container">
        <div class="tasting-room-card" data-aos="fade-up" data-aos-delay="600">
            <div class="tasting-room-content">
                <h2>Sala Degustazioni</h2>
                <h3>Un luogo intimo nel cuore della nostra cantina</h3>
                <p>Uno spazio per chi vuole vivere un'esperienza privata, guidata dalle mani che coltivano queste vigne ogni giorno.<br>
                Pranzo o cena disponibili su richiesta.</p>
                <div class="tasting-room-actions">
                    <a href="mailto:info@josettasaffirio.com?subject=Prenotazione Sala Degustazioni" class="event-btn primary">
                        Prenota la tua esperienza via email
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action Section per non registrati -->
<?php if ($access_type === 'visitor' || $access_type === 'logged'): ?>
<section class="events-cta-section">
    <div class="wine-events-container">
        <div class="events-cta-content" data-aos="fade-up">
            <h2>Unisciti alla nostra comunità</h2>
            <p>Accedi a eventi esclusivi, degustazioni private e esperienze uniche riservate ai membri del Wine Club.</p>
            <div class="events-cta-actions">
                <a href="wine-club.php" class="event-btn primary large">
                    Scopri il Wine Club
                </a>
                <a href="https://adottaunfilare.com/" target="_blank" class="event-btn secondary large">
                    Adotta un Filare
                </a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
// AOS Animation initialization
document.addEventListener('DOMContentLoaded', function() {
    // Initialize AOS if available
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true,
            offset: 100
        });
    }
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});

// Toggle description functionality
function toggleDescription() {
    const extendedDesc = document.getElementById('extended-description');
    const readMoreText = document.querySelector('.read-more-text');
    const readMoreArrow = document.querySelector('.read-more-arrow');
    
    if (extendedDesc.style.display === 'none') {
        extendedDesc.style.display = 'block';
        readMoreText.textContent = 'Leggi meno';
        readMoreArrow.textContent = '↑';
        readMoreArrow.style.transform = 'rotate(180deg)';
    } else {
        extendedDesc.style.display = 'none';
        readMoreText.textContent = 'Leggi di più';
        readMoreArrow.textContent = '↓';
        readMoreArrow.style.transform = 'rotate(0deg)';
    }
}

</script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
