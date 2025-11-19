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
require_once BASEPATH . '/src/events.php';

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

// Preload dell'immagine hero per migliorare LCP
$hero_image_path = BASE_URL . '/images/hero-index-esperienze.webp';
$hero_image_path_absolute = rtrim(BASE_URL, '/') . '/images/hero-index-esperienze.webp';

// Timestamp per versionamento CSS (stesso del header)
$timestamp = time();

include BASEPATH . '/public/templates/header.php';
?>

<!-- Preload Hero Image per migliorare LCP con cache busting -->
<link rel="preload" as="image" href="<?php echo $hero_image_path_absolute; ?>?v=<?php echo $timestamp; ?>" fetchpriority="high">

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">

<!-- Luxury Experiences CSS -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/experiences-showcase.css?v=<?php echo $timestamp; ?>">

<!-- Josetta Saffirio Design System -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/josetta-design-system.css?v=<?php echo $timestamp; ?>">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/experiences-josetta-style.css?v=<?php echo $timestamp; ?>">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/experiences-fixes.css?v=<?php echo $timestamp; ?>">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/experiences-card-grid.css?v=<?php echo $timestamp; ?>">

<!-- CSS Inline per iOS/Safari - Fix immagine hero -->
<style>
    /* Media Query Potente per Hero Title Mobile */
    @media (max-width: 768px) {
        .experiences-luxury-hero .hero-luxury-title {
            font-size: 2.4rem !important;
            line-height: 1.2 !important;
        }
        
        .experiences-luxury-hero .hero-luxury-subtitle {
            font-size: 1rem !important;
            line-height: 1.5 !important;
        }
    }

    @media (max-width: 480px) {
        .experiences-luxury-hero .hero-luxury-title {
            font-size: 1.9rem !important;
            line-height: 1.2 !important;
        }
        
        .experiences-luxury-hero .hero-luxury-subtitle {
            font-size: 0.9rem !important;
            line-height: 1.4 !important;
        }
    }

    /* Fix per iOS/Safari - percorso assoluto immagine */
    .experiences-luxury-hero {
        background-image: linear-gradient(
            135deg,
            rgba(0, 0, 0, 0.6) 0%,
            rgba(0, 0, 0, 0.4) 100%
        ),
        url('<?php echo $hero_image_path_absolute; ?>?v=<?php echo $timestamp; ?>') !important;
    }
    
    /* Fallback per browser che non supportano webp */
    @supports not (background-image: url('test.webp')) {
        .experiences-luxury-hero {
            background-image: linear-gradient(
                135deg,
                rgba(0, 0, 0, 0.6) 0%,
                rgba(0, 0, 0, 0.4) 100%
            ),
            url('<?php echo rtrim(BASE_URL, '/'); ?>/images/hero-index-esperienze.jpg?v=<?php echo $timestamp; ?>') !important;
        }
    }
    
    /* Fix specifico per iOS Safari */
    @media screen and (-webkit-min-device-pixel-ratio: 0) {
        .experiences-luxury-hero {
            -webkit-background-size: cover !important;
            background-size: cover !important;
            background-attachment: scroll !important;
        }
    }
</style>

<!-- Luxury Hero Section -->
<section class="experiences-luxury-hero">
    <!-- Floating elements rimossi per migliorare performance -->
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
                <?php foreach ($experiences as $index => $experience): 
                    // Debug per verificare hero_image_path dal DB
                    if ($experience['id'] == 43) {
                        error_log('📸 index_esperienze.php - Esperienza 43 - hero_image_path dal DB: ' . ($experience['hero_image_path'] ?? 'NON_PRESENTE'));
                    }
                    
                    // Recupera le immagini dell'esperienza
                    $experience_images = get_event_images($experience['id']);
                    $hero_image = $experience_images['hero'] ?? null;
                    
                    // Debug per esperienza 43
                    if ($experience['id'] == 43) {
                        error_log('📸 index_esperienze.php - Esperienza 43 - hero_image restituita: ' . ($hero_image ?? 'NULL'));
                    }
                ?>
                    <a href="esperienza.php?id=<?php echo $experience['id']; ?>" class="experience-luxury-section <?php echo $index % 2 === 0 ? 'section-left' : 'section-right'; ?> scroll-fade-in" 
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
                                
                                <p class="section-description"><?php echo htmlspecialchars($experience['subtitle'] ?? ''); ?></p>

                               

                                <div class="section-price-action">
                                    <div class="section-price">
                                        <div class="price-main">
                                            <span class="price-currency">€</span>
                                            <span class="price-amount"><?php echo number_format($experience['price'], 0); ?></span>
                                            <span class="price-unit">a persona</span>
                                        </div>
                                    </div>

                                    <div class="section-actions">
                                        <button class="btn-luxury-section primary" onclick="event.stopPropagation(); window.location.href='esperienza.php?id=<?php echo $experience['id']; ?>'">
                                            <span>Prenota Esperienza</span>
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                        </button>
                                        <button class="btn-luxury-section secondary" onclick="event.stopPropagation(); showMoreDetails(<?php echo $experience['id']; ?>)">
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
                                        <?php if ($hero_image): ?>
                                            <?php 
                                            // Aggiungi cache busting se non presente
                                            $hero_image_url = $hero_image;
                                            if (strpos($hero_image_url, '?v=') === false) {
                                                $fullPath = BASEPATH . '/' . ltrim($hero_image, '/');
                                                if (file_exists($fullPath)) {
                                                    $hero_image_url = $hero_image . '?v=' . filemtime($fullPath);
                                                } else {
                                                    $hero_image_url = $hero_image . '?v=' . time();
                                                }
                                            }
                                            ?>
                                            <img src="<?php echo htmlspecialchars($hero_image_url); ?>" 
                                                 alt="<?php echo htmlspecialchars($experience['title']); ?>" 
                                                 class="experience-hero-image">
                                        <?php else: ?>
                                            <div class="visual-icon">🍷</div>
                                        <?php endif; ?>
                                        <div class="visual-pattern"></div>
                                    </div>
                                </div>
                                
                                <div class="visual-accent">
                                    <div class="accent-line"></div>
                                    <div class="accent-dot"></div>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<!-- Gift Card Section -->
<section class="gift-card-luxury-section">
    <div class="container">
        <div class="gift-card-content">
            <div class="gift-card-text">
                <h2 class="gift-card-title">REGALA UN'ESPERIENZA</h2>
                <p class="gift-card-subtitle">Un modo autentico per vivere le Langhe e i suoi vini</p>
                <p class="gift-card-tagline">Attimi che restano</p>
                
                <div class="gift-card-description">
                    <p>Le nostre gift card sono il dono perfetto per chi desidera vivere esperienze autentiche tra i paesaggi delle Langhe per scoprire vini pregiati, il rispetto per la terra e l'eredità contadina.</p>
                    <p>Un invito a staccare dalla routine e ritrovare il ritmo lento e la ricchezza del vivere naturale.</p>
                    <p><strong>Scegli l'importo che preferisci:</strong> la gift card potrà essere utilizzata per una qualsiasi delle nostre esperienze.</p>
                    <p><em>E se avanza credito? Nessun problema, potrà essere usato per acquistare vino direttamente in cantina.</em></p>
                </div>
                
                <div class="gift-card-actions">
                    <a href="<?php echo BASE_URL; ?>/gift-card.php" class="gift-card-cta-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7" />
                        </svg>
                        Acquista Gift Card
                    </a>
                    <a href="#esperienze" class="gift-card-cta-secondary">
                        Vai all'elenco completo esperienze
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                        </svg>
                    </a>
                </div>
            </div>
            
            <div class="gift-card-visual">
                <div class="gift-card-mockup">
                    <div class="card-front">
                        <div class="card-logo">JS</div>
                        <div class="card-title">JOSETTA SAFFIRIO</div>
                        <div class="card-subtitle">Gift Card Esperienza</div>
                        <div class="card-amount">€ 100</div>
                        <div class="card-code">GC2024123456</div>
                        <div class="card-pattern"></div>
                    </div>
                </div>
            </div>
        </div>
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

<style>
/* Gift Card Section Styles */
.gift-card-luxury-section {
    background: linear-gradient(135deg, #f8f6f0 0%, #ede8db 100%);
    padding: 80px 0;
    position: relative;
    overflow: hidden;
}

.gift-card-luxury-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: 
        radial-gradient(circle at 20% 80%, rgba(201, 169, 97, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(201, 169, 97, 0.1) 0%, transparent 50%);
    pointer-events: none;
}

.gift-card-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    align-items: center;
    max-width: 1200px;
    margin: 0 auto;
    position: relative;
    z-index: 2;
}

.gift-card-title {
    font-family: 'Playfair Display', serif;
    font-size: 3.5rem;
    font-weight: 700;
    color: #2c2c2c;
    margin-bottom: 15px;
    letter-spacing: -1px;
}

.gift-card-subtitle {
    font-family: 'Inter', sans-serif;
    font-size: 1.3rem;
    font-weight: 500;
    color: #C9A961;
    margin-bottom: 10px;
    letter-spacing: 0.5px;
}

.gift-card-tagline {
    font-family: 'Playfair Display', serif;
    font-size: 1.1rem;
    font-style: italic;
    color: #666;
    margin-bottom: 30px;
}

.gift-card-description {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    line-height: 1.7;
    color: #4a4a4a;
    margin-bottom: 40px;
}

.gift-card-description p {
    margin-bottom: 15px;
}

.gift-card-actions {
    display: flex;
    gap: 20px;
    flex-direction: column;
}

.gift-card-cta-primary {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: linear-gradient(135deg, #C9A961 0%, #e5c570 100%);
    color: white;
    text-decoration: none;
    padding: 18px 35px;
    border-radius: 50px;
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    font-size: 1.1rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    transition: all 0.3s ease;
    box-shadow: 0 10px 30px rgba(201, 169, 97, 0.3);
    width: fit-content;
}

.gift-card-cta-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 15px 40px rgba(201, 169, 97, 0.4);
    background: linear-gradient(135deg, #e5c570 0%, #C9A961 100%);
}

.gift-card-cta-primary svg {
    width: 20px;
    height: 20px;
}

.gift-card-cta-secondary {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #666;
    text-decoration: none;
    font-family: 'Inter', sans-serif;
    font-weight: 500;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    width: fit-content;
}

.gift-card-cta-secondary:hover {
    color: #C9A961;
    transform: translateX(5px);
}

.gift-card-cta-secondary svg {
    width: 16px;
    height: 16px;
}

/* Gift Card Visual */
.gift-card-visual {
    display: flex;
    justify-content: center;
    align-items: center;
}

.gift-card-mockup {
    perspective: 1000px;
    animation: float 6s ease-in-out infinite;
}

.card-front {
    width: 380px;
    height: 240px;
    background: linear-gradient(135deg, #1a1a1a 0%, #000000 100%);
    border-radius: 20px;
    padding: 35px;
    color: white;
    position: relative;
    box-shadow: 
        0 25px 50px rgba(0, 0, 0, 0.25),
        0 10px 25px rgba(0, 0, 0, 0.15),
        inset 0 1px 1px rgba(255, 255, 255, 0.05);
    transform: rotateY(-5deg) rotateX(5deg);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.card-front:hover {
    transform: rotateY(-2deg) rotateX(2deg) scale(1.02);
    box-shadow: 
        0 30px 60px rgba(0, 0, 0, 0.3),
        0 15px 30px rgba(0, 0, 0, 0.2),
        inset 0 1px 1px rgba(255, 255, 255, 0.05);
}

.card-pattern {
    position: absolute;
    top: -50px;
    right: -50px;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(201, 169, 97, 0.08) 0%, transparent 70%);
    border-radius: 50%;
}

.card-logo {
    font-family: 'Playfair Display', serif;
    font-size: 2.8rem;
    font-weight: 300;
    color: #C9A961;
    margin-bottom: 8px;
    letter-spacing: 2px;
}

.card-title {
    font-family: 'Inter', sans-serif;
    font-size: 0.75rem;
    font-weight: 500;
    letter-spacing: 3px;
    color: rgba(201, 169, 97, 0.9);
    margin-bottom: 3px;
    text-transform: uppercase;
}

.card-subtitle {
    font-family: 'Inter', sans-serif;
    font-size: 0.65rem;
    color: rgba(255, 255, 255, 0.5);
    margin-bottom: 0;
    font-weight: 300;
    letter-spacing: 1px;
}

.card-amount {
    font-family: 'Inter', sans-serif;
    font-size: 3rem;
    font-weight: 200;
    color: white;
    margin: auto 0 8px 0;
    letter-spacing: -1px;
}

.card-code {
    font-family: 'SF Mono', 'Monaco', 'Courier New', monospace;
    font-size: 0.7rem;
    color: rgba(255, 255, 255, 0.4);
    letter-spacing: 2px;
    font-weight: 300;
}

@keyframes float {
    0%, 100% {
        transform: rotateY(-5deg) rotateX(5deg) translateY(0px);
    }
    50% {
        transform: rotateY(-5deg) rotateX(5deg) translateY(-10px);
    }
}

/* Responsive Design */
@media (max-width: 768px) {
    .gift-card-content {
        grid-template-columns: 1fr;
        gap: 40px;
        text-align: center;
    }
    
    .gift-card-title {
        font-size: 2.5rem;
    }
    
    .card-front {
        width: 320px;
        height: 200px;
        padding: 28px;
    }
    
    .card-logo {
        font-size: 2.2rem;
    }
    
    .card-amount {
        font-size: 2.5rem;
    }
    
    .gift-card-actions {
        align-items: center;
    }
}

@media (max-width: 480px) {
    .gift-card-luxury-section {
        padding: 60px 20px;
    }
    
    .gift-card-title {
        font-size: 2rem;
    }
    
    .card-front {
        width: 280px;
        height: 175px;
        padding: 24px;
    }
    
    .card-logo {
        font-size: 1.8rem;
    }
    
    .card-amount {
        font-size: 2rem;
    }
    
    .card-title {
        font-size: 0.7rem;
    }
    
    .card-subtitle {
        font-size: 0.6rem;
    }
}

/* Clickable Experience Box Styles */
.experience-luxury-section {
    text-decoration: none;
    color: inherit;
    display: block;
    transition: all 0.2s ease;
    cursor: pointer;
}

.experience-luxury-section:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

/* Ensure buttons don't inherit link styles */
.experience-luxury-section .btn-luxury-section {
    text-decoration: none;
    color: inherit;
}

/* Mobile responsiveness for clickable boxes */
@media (max-width: 768px) {
    .experience-luxury-section:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    }
}
</style>

<?php include BASEPATH . '/public/templates/footer.php'; ?> 