<?php
/**
 * CRM Viti - Header Template (Versione Pulita)
 * 
 * Template per l'header del sito - versione ottimizzata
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

// Carica le funzioni di navigazione se l'utente è loggato
if ($is_logged_in && file_exists(dirname(__DIR__) . '/src/navigation.php')) {
    require_once dirname(__DIR__) . '/src/navigation.php';
}

// Verifica se è impostato il titolo della pagina
if (!isset($page_title)) {
    $page_title = APP_NAME;
}

// Conta gli elementi nel carrello se l'utente è autenticato
$cart_count = 0;
if ($is_logged_in && function_exists('count_cart_items')) {
    $cart_count = count_cart_items($current_user['id']);
}

// Timestamp per evitare cache
$timestamp = time();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($config['site_description'] ?? 'Josetta Saffirio - Esperienze esclusive nelle Langhe'); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($config['site_keywords'] ?? 'vino, barolo, langhe, degustazione, cantina'); ?>">
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo BASE_URL; ?>/assets/img/favicon.ico">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&family=Montserrat:wght@300;400;600&display=swap" rel="stylesheet">
    
    <!-- CSS Base (Versioni Aggiornate) -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/style.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/navigation-styles.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/user-menu-styles.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/footer-styles.css?v=<?php echo $timestamp; ?>">
    
    <!-- Josetta Saffirio Design System -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/josetta-design-system.css?v=<?php echo $timestamp; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/wine-club-styles.css?v=<?php echo $timestamp; ?>">
    
    <!-- Preload logo images for smooth transition -->
    <link rel="preload" href="<?php echo BASE_URL; ?>/images/JS_logo.png" as="image">
    <link rel="preload" href="<?php echo BASE_URL; ?>/images/logo_short.png" as="image">

    <!-- Header JavaScript (Versioni Aggiornate) -->
    <script src="<?php echo BASE_URL; ?>/js/header.js?v=<?php echo $timestamp; ?>" defer></script>
    <script src="<?php echo BASE_URL; ?>/js/user-menu.js?v=<?php echo $timestamp; ?>" defer></script>
    <script>
        // Variabile globale per il BASE_URL (usata in user-menu.js)
        var BASE_URL = '<?php echo BASE_URL; ?>';
    </script>
</head>
<body>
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
                    <li><a href="<?php echo BASE_URL; ?>/wine-club.php" class="nav-link">WINE CLUB</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/support.php" class="nav-link">CONTATTI</a></li>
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
                <a href="<?php echo BASE_URL; ?>/cart.php" class="cart-icon" aria-label="Carrello">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <div class="user-menu">
                    <button class="user-menu-toggle apple-style-button">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($current_user['first_name'] ?? 'U', 0, 1)); ?>
                        </div>
                        <span class="user-name"><?php echo isset($current_user['first_name']) ? htmlspecialchars($current_user['first_name']) : 'Utente'; ?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="chevron-icon">
                            <polyline points="6,9 12,15 18,9"></polyline>
                        </svg>
                    </button>
                    <div class="user-dropdown">
                        <div class="dropdown-header">
                            <div class="user-info">
                                <div class="user-avatar-large">
                                    <?php echo strtoupper(substr($current_user['first_name'] ?? 'U', 0, 1)); ?>
                                </div>
                                <div class="user-details">
                                    <div class="user-full-name"><?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?></div>
                                    <div class="user-email"><?php echo htmlspecialchars($current_user['email']); ?></div>
                                </div>
                            </div>
                        </div>
                        <ul class="dropdown-menu">
                            <li><a href="<?php echo BASE_URL; ?>/dashboard.php" class="dropdown-item">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="14" width="7" height="7"></rect>
                                    <rect x="3" y="14" width="7" height="7"></rect>
                                </svg>
                                Area Riservata
                            </a></li>
                            <li><a href="<?php echo BASE_URL; ?>/my-experiences.php" class="dropdown-item">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 11H1l8-8 8 8h-8v8z"></path>
                                </svg>
                                Le Mie Esperienze
                            </a></li>
                            <li><a href="<?php echo BASE_URL; ?>/profile.php" class="dropdown-item">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                Profilo
                            </a></li>
                            <li class="dropdown-divider"></li>
                            <li><a href="<?php echo BASE_URL; ?>/logout.php" class="dropdown-item logout">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                    <polyline points="16,17 21,12 16,7"></polyline>
                                    <line x1="21" y1="12" x2="9" y2="12"></line>
                                </svg>
                                Logout
                            </a></li>
                        </ul>
                    </div>
                </div>
            <?php else: ?>
                <div class="auth-buttons">
                    <a href="<?php echo BASE_URL; ?>/login.php" class="btn-login">Accedi</a>
                    <a href="<?php echo BASE_URL; ?>/register.php" class="btn-register">Registrati</a>
                </div>
            <?php endif; ?>
        </div>
    </header>
    
    <!-- Mobile Menu -->
    <div class="mobile-menu">
        <ul class="mobile-nav-menu">
            <li><a href="<?php echo BASE_URL; ?>/" class="mobile-nav-link">HOME</a></li>
            <li><a href="<?php echo BASE_URL; ?>/index_esperienze.php" class="mobile-nav-link">ESPERIENZE</a></li>
            <li><a href="<?php echo BASE_URL; ?>/wine-club.php" class="mobile-nav-link">WINE CLUB</a></li>
            <li><a href="<?php echo BASE_URL; ?>/support.php" class="mobile-nav-link">CONTATTI</a></li>
            <?php if ($is_logged_in): ?>
                <li><a href="<?php echo BASE_URL; ?>/dashboard.php" class="mobile-nav-link">DASHBOARD</a></li>
                <li><a href="<?php echo BASE_URL; ?>/my-experiences.php" class="mobile-nav-link">LE MIE ESPERIENZE</a></li>
                <li><a href="<?php echo BASE_URL; ?>/profile.php" class="mobile-nav-link">PROFILO</a></li>
                <li><a href="<?php echo BASE_URL; ?>/logout.php" class="mobile-nav-link logout">LOGOUT</a></li>
            <?php else: ?>
                <li><a href="<?php echo BASE_URL; ?>/login.php" class="mobile-nav-link">ACCEDI</a></li>
                <li><a href="<?php echo BASE_URL; ?>/register.php" class="mobile-nav-link">REGISTRATI</a></li>
            <?php endif; ?>
        </ul>
    </div> 