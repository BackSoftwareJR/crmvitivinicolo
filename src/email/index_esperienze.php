<?php
/**
 * CRM Viti - Test Esperienze (Apple Style)
 * 
 * Pagina di test per visualizzare tutte le esperienze disponibili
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

// Controlla autenticazione per header
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Recupera le esperienze disponibili
// Se non ci sono esperienze con slot programmati, mostra tutte le esperienze attive
$experiences = get_available_experiences_with_schedules();

// Fallback: se non ci sono esperienze con slot programmati, mostra tutte le esperienze attive
if (empty($experiences)) {
    $experiences = get_available_experiences();
}

// Debug: mostra informazioni sulle esperienze trovate
$debug_info = [
    'total_experiences' => count($experiences),
    'with_schedules' => count(get_available_experiences_with_schedules()),
    'all_active' => count(get_available_experiences()),
    'total_events_in_db' => db_fetch_all("SELECT COUNT(*) as count FROM events WHERE is_active = 1")[0]['count'] ?? 0
];

$page_title = 'Esperienze Disponibili - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">

<!-- Luxury Experiences CSS -->
<link rel="stylesheet" href="css/experiences-showcase.css?v=<?php echo time(); ?>">

<!-- Josetta Saffirio Design System -->
<link rel="stylesheet" href="css/josetta-design-system.css?v=1.0.0">
<link rel="stylesheet" href="css/experiences-josetta-style.css?v=1.0.0">
<link rel="stylesheet" href="css/experiences-fixes.css?v=1.0.0">

<!-- Luxury Hero Section -->
<section class="experiences-luxury-hero">
    <div class="floating-elements">
        <div class="floating-element"></div>
        <div class="floating-element"></div>
        <div class="floating-element"></div>
    </div>
    <div class="hero-luxury-content">
        <h1 class="hero-luxury-title">Esperienze Esclusive</h1>
        <p class="hero-luxury-subtitle">
            Immergiti nel mondo del vino attraverso degustazioni raffinate, visite private in cantina 
            e momenti unici nelle Langhe. Ogni esperienza è un viaggio sensoriale indimenticabile.
        </p>
        <div class="hero-cta-group">
            <a href="#esperienze" class="hero-cta-primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                </svg>
                Scopri le Esperienze
            </a>
            <a href="<?php echo BASE_URL; ?>/my-experiences.php" class="hero-cta-secondary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                Le Mie Prenotazioni
            </a>
        </div>
    </div>
</section>

<!-- Main Content -->
<section class="experiences-luxury-main" id="esperienze">
    <div class="container">
        <!-- Debug Section (temporaneo) -->
        <?php if (isset($debug_info)): ?>
        <div style="background: #f8f9fa; padding: 15px; margin: 20px 0; border-radius: 8px; border-left: 4px solid #007bff;">
            <h4 style="margin: 0 0 10px 0; color: #007bff;">🔍 Debug Informazioni</h4>
            <p style="margin: 5px 0;"><strong>Esperienze totali caricate:</strong> <?php echo $debug_info['total_experiences']; ?></p>
            <p style="margin: 5px 0;"><strong>Con slot programmati:</strong> <?php echo $debug_info['with_schedules']; ?></p>
            <p style="margin: 5px 0;"><strong>Tutte le esperienze attive:</strong> <?php echo $debug_info['all_active']; ?></p>
            <p style="margin: 5px 0;"><strong>Eventi attivi nel database:</strong> <?php echo $debug_info['total_events_in_db']; ?></p>
        </div>
        <?php endif; ?>
        <!-- Filters Section -->
        <div class="luxury-filters-section scroll-fade-in">
            <div class="filters-luxury-container">
                <h2 class="filters-luxury-title">Trova la Tua Esperienza Perfetta</h2>
                <div class="filters-luxury-grid">
                    <div class="filter-luxury-group">
                        <label class="filter-luxury-label">Tipo Esperienza</label>
                        <select class="filter-luxury-select" id="filterType">
                            <option value="">Tutte le esperienze</option>
                            <option value="degustazione">Degustazioni</option>
                            <option value="cooking">Cooking Class</option>
                            <option value="tour">Tour in Cantina</option>
                            <option value="caccia_tartufo">Caccia al Tartufo</option>
                        </select>
                    </div>
                    <div class="filter-luxury-group">
                        <label class="filter-luxury-label">Numero Ospiti</label>
                        <select class="filter-luxury-select" id="filterGuests">
                            <option value="">Qualsiasi numero</option>
                            <option value="1-2">1-2 persone</option>
                            <option value="3-4">3-4 persone</option>
                            <option value="5-8">5-8 persone</option>
                            <option value="9+">9+ persone</option>
                        </select>
                    </div>
                    <div class="filter-luxury-group">
                        <label class="filter-luxury-label">Fascia di Prezzo</label>
                        <select class="filter-luxury-select" id="filterPrice">
                            <option value="">Tutti i prezzi</option>
                            <option value="0-50">€0 - €50</option>
                            <option value="51-100">€51 - €100</option>
                            <option value="101-150">€101 - €150</option>
                            <option value="151+">€151+</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <?php if (empty($experiences)): ?>
            <div class="luxury-empty-state">
                <div class="luxury-empty-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                    </svg>
                </div>
                <h3 class="luxury-empty-title">Nessuna Esperienza Disponibile</h3>
                <p class="luxury-empty-text">
                    Al momento non ci sono esperienze disponibili.<br>
                    <strong>Debug:</strong> 
                    <?php 
                    $total_events = db_fetch_all("SELECT COUNT(*) as count FROM events WHERE is_active = 1");
                    $total_events_count = $total_events[0]['count'] ?? 0;
                    echo "Eventi attivi nel database: " . $total_events_count;
                    ?>
                </p>
                <a href="<?php echo BASE_URL; ?>/dashboard.php" class="hero-cta-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Torna alla Dashboard
                </a>
            </div>
        <?php else: ?>
            <!-- Luxury Experiences Sections -->
            <div class="experiences-luxury-sections">
                <?php foreach ($experiences as $index => $experience): ?>
                    <section class="experience-luxury-section <?php echo $index % 2 === 0 ? 'section-left' : 'section-right'; ?> scroll-fade-in" 
                             data-type="<?php echo htmlspecialchars($experience['experience_type'] ?? 'degustazione'); ?>" 
                             data-price="<?php echo $experience['price']; ?>" 
                             data-min-guests="<?php echo $experience['min_guests']; ?>" 
                             data-max-guests="<?php echo $experience['max_guests']; ?>">
                        
                        <div class="section-background-elements">
                            <div class="floating-wine-glass"></div>
                            <div class="geometric-pattern"></div>
                        </div>

                        <div class="section-content-wrapper">
                            <!-- Content Side -->
                            <div class="section-content">
                                <div class="section-number"><?php echo str_pad($index + 1, 2, '0', STR_PAD_LEFT); ?></div>
                                
                                <div class="section-badge">
                                    <?php if ($experience['is_active']): ?>
                                        <span class="badge-available">Disponibile</span>
                                    <?php else: ?>
                                        <span class="badge-unavailable">Non Disponibile</span>
                                    <?php endif; ?>
                                </div>

                                <h2 class="section-title"><?php echo htmlspecialchars($experience['title']); ?></h2>
                                
                                <p class="section-description"><?php echo htmlspecialchars($experience['description']); ?></p>

                                <div class="section-details">
                                    <div class="detail-item">
                                        <div class="detail-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </div>
                                        <div class="detail-content">
                                            <span class="detail-label">Durata</span>
                                            <span class="detail-value"><?php echo ($experience['duration_hours'] * 60); ?> minuti</span>
                                        </div>
                                    </div>

                                    <div class="detail-item">
                                        <div class="detail-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z" />
                                            </svg>
                                        </div>
                                        <div class="detail-content">
                                            <span class="detail-label">Partecipanti</span>
                                            <span class="detail-value"><?php echo $experience['min_guests']; ?>-<?php echo $experience['max_guests']; ?> persone</span>
                                        </div>
                                    </div>

                                    <div class="detail-item">
                                        <div class="detail-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </div>
                                        <div class="detail-content">
                                            <span class="detail-label">Luogo</span>
                                            <span class="detail-value">Cantina & Vigneti</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="section-price-action">
                                    <div class="section-price">
                                        <span class="price-label">A partire da</span>
                                        <div class="price-main">
                                            <span class="price-currency">€</span>
                                            <span class="price-amount"><?php echo number_format($experience['price'], 0); ?></span>
                                            <span class="price-unit">a persona</span>
                                        </div>
                                    </div>

                                    <div class="section-actions">
                                        <a href="esperienza.php?id=<?php echo $experience['id']; ?>" class="btn-luxury-section primary">
                                            <span>Prenota Esperienza</span>
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                        </a>
                                        <button class="btn-luxury-section secondary" onclick="showMoreDetails(<?php echo $experience['id']; ?>)">
                                            <span>Dettagli</span>
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Visual Side -->
                            <div class="section-visual">
                                <div class="visual-main">
                                    <div class="visual-overlay"></div>
                                    <div class="visual-content">
                                        <div class="visual-icon">🍷</div>
                                        <div class="visual-pattern"></div>
                                    </div>
                                </div>
                                
                                <div class="visual-accent">
                                    <div class="accent-line"></div>
                                    <div class="accent-dot"></div>
                                </div>
                            </div>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- JavaScript for Animations and Filters -->
<script>
// Smooth Scroll for Anchor Links
document.addEventListener('DOMContentLoaded', function() {
    // Parallax effect disabled to avoid white margin issues
    /* 
    // Original parallax code removed
    const hero = document.querySelector('.experiences-luxury-hero');
    let heroHeight = hero.offsetHeight;
    
    function parallaxEffect() {
        const scrolled = window.pageYOffset;
        const rate = scrolled * -0.5;
        
        if (scrolled <= heroHeight) {
            hero.style.transform = `translateY(${rate}px)`;
        }
    }
    
    // Throttled scroll listener for better performance
    let ticking = false;
    function updateParallax() {
        if (!ticking) {
            requestAnimationFrame(() => {
                parallaxEffect();
                ticking = false;
            });
            ticking = true;
        }
    }
    
    window.addEventListener('scroll', updateParallax);
    */
    
    // Smooth scroll for hero CTA
    const scrollLinks = document.querySelectorAll('a[href^="#"]');
    scrollLinks.forEach(link => {
        link.addEventListener('click', function(e) {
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
    
    // Floating elements animation enhancement
    const floatingElements = document.querySelectorAll('.floating-element');
    floatingElements.forEach((element, index) => {
        const randomDelay = Math.random() * 2;
        const randomDuration = 4 + Math.random() * 4;
        element.style.animationDelay = `${randomDelay}s`;
        element.style.animationDuration = `${randomDuration}s`;
    });

    // Scroll animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
            }
        });
    }, observerOptions);

    // Observe elements for scroll animations
    document.querySelectorAll('.scroll-fade-in').forEach(el => {
        observer.observe(el);
    });

    // Filters functionality
    const typeFilter = document.getElementById('filterType');
    const guestsFilter = document.getElementById('filterGuests');
    const priceFilter = document.getElementById('filterPrice');
    const sections = document.querySelectorAll('.experience-luxury-section');

    function filterSections() {
        const typeValue = typeFilter.value;
        const guestsValue = guestsFilter.value;
        const priceValue = priceFilter.value;

        sections.forEach(section => {
            let show = true;

            // Type filter
            if (typeValue && section.dataset.type !== typeValue) {
                show = false;
            }

            // Guests filter
            if (guestsValue && show) {
                const minGuests = parseInt(section.dataset.minGuests);
                const maxGuests = parseInt(section.dataset.maxGuests);
                
                switch(guestsValue) {
                    case '1-2':
                        show = minGuests <= 2;
                        break;
                    case '3-4':
                        show = minGuests <= 4 && maxGuests >= 3;
                        break;
                    case '5-8':
                        show = minGuests <= 8 && maxGuests >= 5;
                        break;
                    case '9+':
                        show = maxGuests >= 9;
                        break;
                }
            }

            // Price filter
            if (priceValue && show) {
                const price = parseFloat(section.dataset.price);
                
                switch(priceValue) {
                    case '0-50':
                        show = price <= 50;
                        break;
                    case '51-100':
                        show = price >= 51 && price <= 100;
                        break;
                    case '101-150':
                        show = price >= 101 && price <= 150;
                        break;
                    case '151+':
                        show = price >= 151;
                        break;
                }
            }

            // Show/hide section with animation
            if (show) {
                section.style.display = '';
                setTimeout(() => {
                    section.style.opacity = '1';
                    section.style.transform = 'translateY(0)';
                }, 10);
            } else {
                section.style.opacity = '0';
                section.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    section.style.display = 'none';
                }, 300);
            }
        });
    }

    // Add event listeners to filters
    typeFilter.addEventListener('change', filterSections);
    guestsFilter.addEventListener('change', filterSections);
    priceFilter.addEventListener('change', filterSections);
});

// Function for showing more details
function showMoreDetails(experienceId) {
    // For now, redirect to the main experience page
    window.location.href = `esperienza.php?id=${experienceId}`;
}
</script>

<?php include BASEPATH . '/public/templates/footer.php'; ?> 