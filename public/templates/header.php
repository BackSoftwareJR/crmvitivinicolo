<?php
/**
 * CRM Viti - Header Template
 * 
 * Template per l'header del sito
 */

// Verifica se l'utente è autenticato (se non già verificato nella pagina)
if (!isset($is_logged_in)) {
    // Controlla se le funzioni di auth sono disponibili
    if (function_exists('is_logged_in')) {
        $is_logged_in = is_logged_in();
        $current_user = $is_logged_in ? get_current_user_data() : null;
    } else {
        // Se auth.php non è caricato, assume utente non loggato
        $is_logged_in = false;
        $current_user = null;
    }
}

// Verifica se l'utente è membro del wine club
$is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';

// Carica le funzioni di navigazione se l'utente è loggato
if ($is_logged_in && file_exists(dirname(__DIR__) . '/src/navigation.php')) {
    require_once dirname(__DIR__) . '/src/navigation.php';
}

// Verifica se è impostato il titolo della pagina
if (!isset($page_title)) {
    $page_title = APP_NAME;
}

// Timestamp per versionamento CSS/JS
$timestamp = time();

// Conta gli elementi nel carrello se l'utente è autenticato
$cart_count = 0;
if ($is_logged_in && function_exists('count_cart_items')) {
    $cart_count = count_cart_items($current_user['id']);
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="robots" content="noindex,nofollow">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($config['site_description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($config['site_keywords']); ?>">
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo BASE_URL; ?>/images/favicon.ico">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&family=Montserrat:wght@300;400;600&display=swap" rel="stylesheet">
    
    <!-- AOS Animation Library -->
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/style.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/hero-styles.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/benefits-styles.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/subscription-styles.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/subscription-page.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/navigation-styles.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/icons.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/login-styles.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/register-steps.css?v=<?php echo $timestamp; ?>">
    <!-- Josetta Saffirio Design System -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/josetta-design-system.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/wine-club-styles.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/wine-events-styles.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/wine-gifts-styles.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/wine-club-collection.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/home-page.css?v=<?php echo $timestamp; ?>">
    
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/experiences-josetta-style.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/experiences-fixes.css?v=<?php echo $timestamp; ?>">
        <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/footer-styles.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/user-menu-styles.css?v=<?php echo $timestamp; ?>">

    <!-- Preload logo images for smooth transition -->
    <link rel="preload" href="<?php echo BASE_URL; ?>/images/JS_logo.png" as="image">
    <link rel="preload" href="<?php echo BASE_URL; ?>/images/logo_short.png" as="image">

    <!-- Header JavaScript -->
    <script src="<?php echo BASE_URL; ?>/js/header.js?v=<?php echo $timestamp; ?>" defer></script>
    <script src="<?php echo BASE_URL; ?>/js/user-menu.js?v=<?php echo $timestamp; ?>" defer></script>
    <?php 
    // Il JavaScript del carrello viene incluso solo nella pagina wine-club-cart.php
    // per evitare conflitti e dichiarazioni duplicate
    // if ($is_wine_club_member): ?>
    <!-- <script src="<?php echo BASE_URL; ?>/public/js/wine-club-cart.js?v=<?php echo $timestamp; ?>" defer></script> -->
    <?php // endif; ?>
    <script>
        // Variabile globale per il BASE_URL (usata in user-menu.js)
        var BASE_URL = '<?php echo BASE_URL; ?>';
        
        // Funzione per reindirizzare al carrello Wine Club
        function toggleWineClubCart() {
            window.location.href = BASE_URL + '/wine-club-cart.php';
        }
        
        // Funzione per aggiornare il contatore del carrello nell'header
        async function updateWineClubCartCount() {
            try {
                const apiBase = BASE_URL + '/public/api/wine-club-cart.php';
                console.log('[updateWineClubCartCount] Chiamata API -', apiBase);
                
                const response = await fetch(apiBase);
                console.log('[updateWineClubCartCount] Response status -', response.status);
                
                // Se 401 (non autorizzato), nascondi i contatori
                if (response.status === 401) {
                    console.log('[updateWineClubCartCount] Utente non autorizzato');
                    const cartCountDesktop = document.getElementById('wineClubCartCount');
                    if (cartCountDesktop) {
                        cartCountDesktop.style.display = 'none';
                    }
                    const cartCountMobile = document.getElementById('wineClubCartCountMobile');
                    if (cartCountMobile) {
                        cartCountMobile.style.display = 'none';
                    }
                    return;
                }
                
                // Verifica se la risposta è JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    console.error('[updateWineClubCartCount] Risposta non JSON');
                    return;
                }
                
                const result = await response.json();
                console.log('[updateWineClubCartCount] Response data -', result);
                
                if (result.success && result.data) {
                    const totalItems = result.data.summary?.total_items || 0;
                    console.log('[updateWineClubCartCount] Total items -', totalItems);
                    
                    // Aggiorna contatore desktop
                    const cartCountDesktop = document.getElementById('wineClubCartCount');
                    if (cartCountDesktop) {
                        cartCountDesktop.textContent = totalItems;
                        cartCountDesktop.style.display = totalItems > 0 ? 'flex' : 'none';
                    }
                    
                    // Aggiorna contatore mobile
                    const cartCountMobile = document.getElementById('wineClubCartCountMobile');
                    if (cartCountMobile) {
                        cartCountMobile.textContent = totalItems;
                        cartCountMobile.style.display = totalItems > 0 ? 'inline' : 'none';
                    }
                } else {
                    console.log('[updateWineClubCartCount] Errore nella risposta -', result.message);
                    // Se errore, nascondi i contatori
                    const cartCountDesktop = document.getElementById('wineClubCartCount');
                    if (cartCountDesktop) {
                        cartCountDesktop.textContent = '0';
                        cartCountDesktop.style.display = 'none';
                    }
                    const cartCountMobile = document.getElementById('wineClubCartCountMobile');
                    if (cartCountMobile) {
                        cartCountMobile.textContent = '0';
                        cartCountMobile.style.display = 'none';
                    }
                }
            } catch (error) {
                console.error('[updateWineClubCartCount] Exception -', error);
                // In caso di errore, nascondi i contatori
                const cartCountDesktop = document.getElementById('wineClubCartCount');
                if (cartCountDesktop) {
                    cartCountDesktop.style.display = 'none';
                }
                const cartCountMobile = document.getElementById('wineClubCartCountMobile');
                if (cartCountMobile) {
                    cartCountMobile.style.display = 'none';
                }
            }
        }
        
        // Aggiorna il contatore del carrello al caricamento della pagina
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof updateWineClubCartCount === 'function') {
                updateWineClubCartCount();
            }
        });
    </script>
</head>
<body<?php 
// Aggiunge classi specifiche per pagina
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$body_classes = [];
if ($current_page === 'wine-club') {
    $body_classes[] = 'wine-club-page';
}
if ($current_page === 'index' || $current_page === '') {
    $body_classes[] = 'index-page';
}
if (!empty($body_classes)) {
    echo ' class="' . implode(' ', $body_classes) . '"';
}
?>>
    <header class="site-header">
        <!-- Logo Section -->
        <div class="header-logo">
            <div class="logo-container">
                <a href="<?php echo BASE_URL; ?>/" class="logo-link">
                    <!-- Logo esteso (versione normale) -->
                    <img src="<?php echo BASE_URL; ?>/images/JS_logo.png" alt="Josetta Saffirio Logo" class="logo-image logo-full">
                    <!-- Logo compatto (versione scroll) -->
                    <img src="<?php echo BASE_URL; ?>/images/logo_short.png" alt="Josetta Saffirio Logo" class="logo-image logo-compact">
                </a>
            </div>
        </div>
        
        <!-- Navigation Section -->
        <nav class="main-navigation">
            <div class="nav-container">
                <!-- Desktop Menu -->
                <ul class="nav-menu desktop-menu">
                    <li><a href="<?php echo BASE_URL; ?>/" class="nav-link">HOME</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/index_esperienze.php" class="nav-link">ESPERIENZE</a></li>
                    <li class="nav-item-dropdown">
                        <a href="<?php echo BASE_URL; ?>/wine-club.php" class="nav-link dropdown-trigger">
                            WINE CLUB
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="dropdown-arrow">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </a>
                        <ul class="dropdown-menu wine-club-dropdown">
                            <?php if ($is_wine_club_member): ?>
                                <li><a href="<?php echo BASE_URL; ?>/wine-club-shop.php" class="dropdown-link">Shop Esclusivo</a></li>
                            <?php else: ?>
                                <li><a href="<?php echo BASE_URL; ?>/wine-club-shop.php" class="dropdown-link member-only">Shop Esclusivo</a></li>
                            <?php endif; ?>
                            <li><a href="<?php echo BASE_URL; ?>/wine-club-events.php" class="dropdown-link">Eventi Dedicati</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/wine-club-collection.php" class="dropdown-link <?php echo !$is_wine_club_member ? 'member-only' : ''; ?>">Collezione Saffirio</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/wine-club-gifts.php" class="dropdown-link">Idee Regalo</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/personal-sommelier.php" class="dropdown-link">Personal Sommelier</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/wine-club-subscriptions.php" class="dropdown-link">Abbonamenti</a></li>
                        </ul>
                    </li>
                    <li><a href="https://josettasaffirio.com/it/contatti/" class="nav-link">CONTATTI</a></li>
                </ul>
                
                <!-- Mobile Menu Toggle -->
                <button class="mobile-menu-toggle" aria-label="Toggle menu">
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                </button>
            </div>
        </nav>
        
        <!-- User Actions -->
        <div class="header-actions">
            <?php if ($is_logged_in): ?>
                <?php if ($is_wine_club_member): ?>
                    <!-- Carrello Wine Club Shop (solo per membri attivi) -->
                    <button class="cart-icon wine-club-cart" aria-label="Carrello Wine Club" onclick="toggleWineClubCart()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="9" cy="21" r="1"></circle>
                            <circle cx="20" cy="21" r="1"></circle>
                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                        </svg>
                        <span class="cart-count" id="wineClubCartCount">0</span>
                    </button>
                <?php endif; ?>
                <div class="user-menu">
                    <button class="user-menu-toggle apple-style-button">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($current_user['first_name'] ?? 'U', 0, 1)); ?>
                        </div>
                        <span class="user-name"><?php echo isset($current_user['first_name']) ? htmlspecialchars($current_user['first_name']) : 'Utente'; ?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="chevron-icon">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <ul class="user-dropdown">
                        <li>
                            <a href="<?php echo BASE_URL; ?>/dashboard.php">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="14" width="7" height="7"></rect>
                                    <rect x="3" y="14" width="7" height="7"></rect>
                                </svg>
                                Area Riservata
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo BASE_URL; ?>/my-experiences.php">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                </svg>
                                Le Mie Esperienze
                            </a>
                        </li>
                        <li class="dropdown-divider"></li>
                        <li>
                            <a href="<?php echo BASE_URL; ?>/logout.php">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                    <polyline points="16 17 21 12 16 7"></polyline>
                                    <line x1="21" y1="12" x2="9" y2="12"></line>
                                </svg>
                                Logout
                            </a>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-sm btn-outline">Accedi</a>
                <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-sm btn-primary">Registrati</a>
            <?php endif; ?>
        </div>
        
        <!-- Mobile Menu Overlay -->
        <div class="mobile-menu-overlay">
            <div class="mobile-menu-content">
                <div class="mobile-menu-header">
                    <div class="mobile-logo">
                        <img src="<?php echo BASE_URL; ?>/images/logo_short.png" alt="Josetta Saffirio Logo" class="mobile-logo-image">
                    </div>
                    <button class="mobile-menu-close">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>
                <ul class="mobile-nav-menu">
                    <li><a href="<?php echo BASE_URL; ?>/" class="mobile-nav-link">HOME</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/index_esperienze.php" class="mobile-nav-link">ESPERIENZE</a></li>
                    <li class="mobile-nav-item-dropdown">
                        <a href="#" class="mobile-nav-link mobile-dropdown-trigger">
                            WINE CLUB
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mobile-dropdown-arrow">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </a>
                        <ul class="mobile-dropdown-menu wine-club-mobile-dropdown">
                            <li><a href="<?php echo BASE_URL; ?>/wine-club.php" class="mobile-dropdown-link">Home Wine Club</a></li>
                            <?php if ($is_wine_club_member): ?>
                                <li><a href="<?php echo BASE_URL; ?>/wine-club-shop.php" class="mobile-dropdown-link">Shop Esclusivo</a></li>
                            <?php else: ?>
                                <li><a href="<?php echo BASE_URL; ?>/wine-club-shop.php" class="mobile-dropdown-link member-only">Shop Esclusivo</a></li>
                            <?php endif; ?>
                            <li><a href="<?php echo BASE_URL; ?>/wine-club-events.php" class="mobile-dropdown-link">Eventi Dedicati</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/wine-club-collection.php" class="mobile-dropdown-link <?php echo !$is_wine_club_member ? 'member-only' : ''; ?>">Collezione Saffirio</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/wine-club-gifts.php" class="mobile-dropdown-link">Idee Regalo</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/personal-sommelier.php" class="mobile-dropdown-link">Personal Sommelier</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/wine-club-subscriptions.php" class="mobile-dropdown-link">Abbonamenti</a></li>
                        </ul>
                    </li>
                    <li><a href="https://josettasaffirio.com/it/contatti/" class="mobile-nav-link">CONTATTI</a></li>
                    <?php if ($is_logged_in): ?>
                        <li class="mobile-menu-divider"></li>
                        <li><a href="<?php echo BASE_URL; ?>/dashboard.php" class="mobile-nav-link">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7"></rect>
                                <rect x="14" y="3" width="7" height="7"></rect>
                                <rect x="14" y="14" width="7" height="7"></rect>
                                <rect x="3" y="14" width="7" height="7"></rect>
                            </svg>
                            Area Riservata
                        </a></li>
                        <li><a href="<?php echo BASE_URL; ?>/my-experiences.php" class="mobile-nav-link">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                            </svg>
                            Le Mie Esperienze
                        </a></li>
                        <li class="mobile-menu-divider"></li>
                        <li><a href="<?php echo BASE_URL; ?>/logout.php" class="mobile-nav-link mobile-nav-logout">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                            Logout
                        </a></li>
                    <?php endif; ?>
                </ul>
                <!-- Pulsanti Accedi/Registrati sempre visibili in basso -->
                <div class="mobile-menu-actions">
                    <?php if (!$is_logged_in): ?>
                        <a href="<?php echo BASE_URL; ?>/login.php" class="mobile-action-btn">Accedi</a>
                        <a href="<?php echo BASE_URL; ?>/register.php" class="mobile-action-btn">Registrati</a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>/dashboard.php" class="mobile-action-btn">Area Riservata</a>
                        <a href="<?php echo BASE_URL; ?>/logout.php" class="mobile-action-btn">Logout</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>
    
    <main class="site-content">
