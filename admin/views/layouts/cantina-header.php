<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Cantina - ' . APP_NAME; ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo BASE_URL; ?>/images/favicon.ico">
    
    <!-- Meta tags -->
    <meta name="description" content="Area cantina per la gestione delle esperienze Josetta Saffirio">
    <meta name="author" content="Josetta Saffirio">
    <meta name="robots" content="noindex, nofollow">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?php echo isset($page_title) ? $page_title : 'Area Cantina'; ?>">
    <meta property="og:description" content="Gestione esperienze e prenotazioni cantina">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo BASE_URL; ?>/admin/">
    
    <!-- CSRF Protection -->
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Cantina CSS -->
    <link rel="stylesheet" href="assets/css/cantina-style.css">
    
    <style>
        /* Body padding for fixed header */
        body {
            padding-top: 70px;
        }
        
        /* Loading spinner */
        .loading {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #C9A961;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Hide loading after page load */
        .page-loaded .loading {
            display: none;
        }
    </style>
</head>
<body>
    <!-- Loading spinner -->
    <div class="loading">
        <div class="spinner"></div>
    </div>

    <!-- Navigation Cantina -->
    <nav class="admin-nav">
        <div class="nav-container">
            <div class="nav-brand">
                <a href="<?php echo BASE_URL; ?>/admin/cantina_dashboard.php">
                    <img src="<?php echo BASE_URL; ?>/images/logo_short.png" alt="Josetta Saffirio Cantina" class="nav-logo">
                    <span class="nav-title">Cantina</span>
                </a>
            </div>
            
            <div class="nav-menu">
                <a href="<?php echo BASE_URL; ?>/admin/cantina_dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'cantina_dashboard.php' ? 'active' : ''; ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="7"></rect>
                        <rect x="14" y="3" width="7" height="7"></rect>
                        <rect x="14" y="14" width="7" height="7"></rect>
                        <rect x="3" y="14" width="7" height="7"></rect>
                    </svg>
                    Dashboard
                </a>
                
                <a href="<?php echo BASE_URL; ?>/admin/cantina_bookings.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'cantina_bookings.php' ? 'active' : ''; ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 12l2 2 4-4"></path>
                        <path d="M21 12c-1 0-2-1-2-2s1-2 2-2 2 1 2 2-1 2-2 2z"></path>
                        <path d="M3 12c1 0 2-1 2-2s-1-2-2-2-2 1-2 2 1 2 2 2z"></path>
                        <path d="M12 3c0 1-1 2-2 2s-2-1-2-2 1-2 2-2 2 1 2 2z"></path>
                        <path d="M12 21c0-1 1-2 2-2s2 1 2 2-1 2-2 2-2-1-2-2z"></path>
                    </svg>
                    Esperienze
                </a>
                
                <a href="<?php echo BASE_URL; ?>/admin/calendar.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'calendar.php' ? 'active' : ''; ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    Calendario
                </a>

                <a href="<?php echo BASE_URL; ?>/admin/cantina_adotta_filare.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'cantina_adotta_filare.php' ? 'active' : ''; ?>">
                    <i class="fas fa-leaf"></i>
                    Adotta un Filare
                </a>

                <a href="<?php echo BASE_URL; ?>/admin/wineclub.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'wineclub.php' ? 'active' : ''; ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 2C8 2 6 5 6 8c0 5 6 8 6 8s6-3 6-8c0-3-2-6-6-6z"></path>
                        <path d="M12 16v6"></path>
                    </svg>
                    Wine Club
                </a>
                
                <a href="<?php echo BASE_URL; ?>/admin/users_management.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users_management.php' ? 'active' : ''; ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    Utenti
                </a>
            </div>
            
            <div class="nav-user">
                <div class="user-menu">
                    <div class="user-info">
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['cantina_user_name'] ?? 'Utente Cantina'); ?></span>
                        <span class="user-role"><?php echo ucfirst($_SESSION['cantina_user_role'] ?? 'staff'); ?></span>
                    </div>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['cantina_user_name'] ?? 'C', 0, 1)); ?>
                    </div>
                    <div class="user-dropdown">
                        <a href="<?php echo BASE_URL; ?>/admin/cantina_dashboard.php" class="dropdown-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="7" height="7"></rect>
                                <rect x="14" y="3" width="7" height="7"></rect>
                                <rect x="14" y="14" width="7" height="7"></rect>
                                <rect x="3" y="14" width="7" height="7"></rect>
                            </svg>
                            Dashboard
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin/cantina_bookings.php" class="dropdown-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9 12l2 2 4-4"></path>
                                <path d="M21 12c-1 0-2-1-2-2s1-2 2-2 2 1 2 2-1 2-2 2z"></path>
                                <path d="M3 12c1 0 2-1 2-2s-1-2-2-2-2 1-2 2 1 2 2 2z"></path>
                                <path d="M12 3c0 1-1 2-2 2s-2-1-2-2 1-2 2-2 2 1 2 2z"></path>
                                <path d="M12 21c0-1 1-2 2-2s2 1 2 2-1 2-2 2-2-1-2-2z"></path>
                            </svg>
                            Esperienze
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="<?php echo BASE_URL; ?>/admin/wineclub.php" class="dropdown-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2C8 2 6 5 6 8c0 5 6 8 6 8s6-3 6-8c0-3-2-6-6-6z"></path>
                                <path d="M12 16v6"></path>
                            </svg>
                            Wine Club
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin/users_management.php" class="dropdown-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            Utenti
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="<?php echo BASE_URL; ?>/admin/cantina_logout.php" class="dropdown-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                            Logout
                        </a>
                    </div>
                </div>
                
                <!-- Mobile menu toggle -->
                <button class="mobile-menu-toggle" aria-label="Menu" type="button">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </nav>

    <style>
        /* Admin Navigation Styles */
        .admin-nav {
            background: var(--bg-white);
            border-bottom: 1px solid var(--border-light);
            box-shadow: var(--shadow-sm);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 900;
        }
        
        .nav-container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 70px;
        }
        
        .nav-brand a {
            display: flex;
            align-items: center;
            gap: 1rem;
            text-decoration: none;
            color: var(--text-dark);
        }
        
        .nav-logo {
            height: 40px;
            width: auto;
        }
        
        .nav-title {
            font-family: var(--font-heading);
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary-gold);
        }
        
        .nav-menu {
            display: flex;
            gap: 2rem;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            text-decoration: none;
            color: var(--text-light);
            border-radius: var(--radius-md);
            transition: var(--transition);
            font-weight: 500;
        }
        
        .nav-link:hover {
            background: var(--bg-light);
            color: var(--text-dark);
        }
        
        .nav-link.active {
            background: var(--primary-gold);
            color: white;
        }
        
        .nav-user {
            position: relative;
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.5rem;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: var(--transition);
        }
        
        .user-menu:hover {
            background: var(--bg-light);
        }
        
        .user-menu:hover .user-dropdown {
            display: block;
        }
        
        /* Pseudo-elemento per eliminare il gap */
        .user-dropdown::before {
            content: '';
            position: absolute;
            top: -10px;
            left: 0;
            right: 0;
            height: 10px;
            background: transparent;
        }
        
        .user-info {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }
        
        .user-name {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .user-role {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-gold) 0%, var(--primary-gold-light) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1rem;
        }
        
        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--bg-white);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            min-width: 200px;
            display: none;
            z-index: 1000;
            margin-top: 0;
            padding-top: 0.5rem;
            overflow: visible;
        }
        
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: var(--text-dark);
            text-decoration: none;
            transition: var(--transition);
            font-size: 0.9rem;
            position: relative;
            z-index: 1;
        }
        
        .dropdown-item:hover {
            background: var(--bg-light);
        }
        
        .dropdown-divider {
            height: 1px;
            background: var(--border-light);
            margin: 0.5rem 0;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .nav-container {
                padding: 0 1rem;
            }
            
            .nav-menu {
                display: none;
            }
            
            .nav-title {
                display: none;
            }
            
            .user-info {
                display: none;
            }
            
            .mobile-menu-toggle {
                display: flex;
                flex-direction: column;
                justify-content: center;
                gap: 6px;
                width: 32px;
                height: 24px;
                background: none;
                border: none;
                cursor: pointer;
            }
            
            .mobile-menu-toggle span {
                display: block;
                height: 3px;
                width: 100%;
                background: var(--text-dark);
                border-radius: 2px;
                transition: var(--transition);
            }
            
            .mobile-menu-toggle:hover span {
                background: var(--primary-gold);
            }
        }
        
        .mobile-menu-toggle {
            display: none;
        }
        
        /* Mobile menu when shown */
        @media (max-width: 768px) {
            .nav-menu.show {
                display: flex;
                flex-direction: column;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: var(--bg-white);
                border: 1px solid var(--border-light);
                border-top: none;
                box-shadow: var(--shadow-lg);
                padding: 1rem;
                gap: 0.5rem;
                z-index: 1000;
            }
            
            .nav-menu.show .nav-link {
                padding: 0.75rem 1rem;
                border-radius: var(--radius-md);
            }
        }
    </style>

    <script>
        // Remove loading spinner when page is loaded
        window.addEventListener('load', function() {
            document.body.classList.add('page-loaded');
        });
        
        // Mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const mobileToggle = document.querySelector('.mobile-menu-toggle');
            const navMenu = document.querySelector('.nav-menu');
            
            if (mobileToggle && navMenu) {
                mobileToggle.addEventListener('click', function() {
                    navMenu.classList.toggle('show');
                });
            }
        });
    </script> 