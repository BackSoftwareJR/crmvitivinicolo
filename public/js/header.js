/**
 * Header JavaScript - Josetta Saffirio
 * Gestisce scroll effects e layout compatto
 * Version: 2.3.0
 */

document.addEventListener('DOMContentLoaded', function() {
    const header = document.querySelector('.site-header');
    const logo = document.querySelector('.header-logo');
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    const mobileMenuOverlay = document.querySelector('.mobile-menu-overlay');
    const mobileMenuClose = document.querySelector('.mobile-menu-close');
    const mobileNavLinks = document.querySelectorAll('.mobile-nav-link');
    
    // ===== SCROLL BEHAVIOR - HEADER COMPACT MODE =====
    function handleScroll() {
        const scrollY = window.pageYOffset || document.documentElement.scrollTop;
        const threshold = 50; // Punto di attivazione modalità compatta
        
        // Transizione progressiva basata sulla posizione di scroll
        if (scrollY > threshold) {
            header.classList.add('header-compact');
        } else {
            header.classList.remove('header-compact');
        }
        
        // Gestione transizione smooth del logo
        handleSmoothTransition();
    }
    
    // Throttled scroll handler per performance
    let ticking = false;
    function optimizedScrollHandler() {
        if (!ticking) {
            requestAnimationFrame(function() {
                handleScroll();
                ticking = false;
            });
            ticking = true;
        }
    }
    
    // Gestione transizione progressiva più smooth
    function handleSmoothTransition() {
        const scrollY = window.pageYOffset || document.documentElement.scrollTop;
        const threshold = 50;
        const maxThreshold = 100;
        
        // Calcola progresso di transizione con easing
        let progress = 0;
        if (scrollY > threshold) {
            progress = Math.min((scrollY - threshold) / (maxThreshold - threshold), 1);
            // Applica easing per transizione più naturale
            progress = 1 - Math.pow(1 - progress, 3); // Easing cubic-bezier
        }
        
        // Imposta la variabile CSS per controllare la transizione
        document.documentElement.style.setProperty('--scroll-progress', progress);
        
        // Debug solo in ambiente di sviluppo
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            console.log('Scroll progress:', progress);
        }
    }
    
    // Event listener per scroll con gestione smooth
    window.addEventListener('scroll', function() {
        optimizedScrollHandler();
        handleSmoothTransition();
    }, { passive: true });
    
    // ===== MOBILE MENU =====
    function openMobileMenu() {
        mobileMenuOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeMobileMenu() {
        mobileMenuOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    // Event listeners per mobile menu
    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', openMobileMenu);
    }
    
    if (mobileMenuClose) {
        mobileMenuClose.addEventListener('click', closeMobileMenu);
    }
    
    // Chiudi menu quando si clicca su un link (escludi dropdown triggers)
    mobileNavLinks.forEach(link => {
        // Non chiudere il menu se è un dropdown trigger
        if (!link.classList.contains('mobile-dropdown-trigger')) {
            link.addEventListener('click', function(e) {
                // Non chiudere se si clicca su un link dentro un dropdown attivo
                const dropdown = this.closest('.mobile-nav-item-dropdown');
                if (!dropdown || !dropdown.classList.contains('active')) {
                    closeMobileMenu();
                }
            });
        }
    });
    
    // Chiudi menu quando si clicca su un link del dropdown (non sul trigger)
    document.addEventListener('click', function(e) {
        const dropdownLink = e.target.closest('.mobile-dropdown-link');
        if (dropdownLink) {
            closeMobileMenu();
        }
    });
    
    // ===== MOBILE DROPDOWN MENU =====
    const mobileDropdownTriggers = document.querySelectorAll('.mobile-dropdown-trigger');
    
    mobileDropdownTriggers.forEach(trigger => {
        trigger.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const dropdown = this.closest('.mobile-nav-item-dropdown');
            const isActive = dropdown.classList.contains('active');
            
            // Chiudi tutti gli altri dropdown
            document.querySelectorAll('.mobile-nav-item-dropdown').forEach(item => {
                if (item !== dropdown) {
                    item.classList.remove('active');
                }
            });
            
            // Toggle del dropdown corrente
            if (!isActive) {
                dropdown.classList.add('active');
            } else {
                dropdown.classList.remove('active');
            }
        });
    });
    
    // Chiudi dropdown quando si clicca fuori
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.mobile-nav-item-dropdown')) {
            document.querySelectorAll('.mobile-nav-item-dropdown').forEach(item => {
                item.classList.remove('active');
            });
        }
    });
    
    // Chiudi menu quando si clicca fuori
    if (mobileMenuOverlay) {
        mobileMenuOverlay.addEventListener('click', function(e) {
            if (e.target === mobileMenuOverlay) {
                closeMobileMenu();
            }
        });
    }
    
    // ===== ACTIVE NAVIGATION LINK =====
    function setActiveNavLink() {
        const currentPath = window.location.pathname;
        const navLinks = document.querySelectorAll('.nav-link');
        
        navLinks.forEach(link => {
            link.classList.remove('active');
            
            const linkPath = new URL(link.href).pathname;
            if (currentPath === linkPath || 
                (currentPath === '/' && linkPath.includes('index')) ||
                (currentPath.includes('index_esperienze') && linkPath.includes('index_esperienze')) ||
                (currentPath.includes('support') && linkPath.includes('support'))) {
                link.classList.add('active');
            }
        });
    }
    
    // Imposta link attivo al caricamento
    setActiveNavLink();
    
    // ===== SMOOTH SCROLLING =====
    const smoothScrollLinks = document.querySelectorAll('a[href^="#"]');
    smoothScrollLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            
            if (targetElement) {
                const headerHeight = header.offsetHeight;
                const targetPosition = targetElement.offsetTop - headerHeight;
                
                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // ===== HAMBURGER ANIMATION =====
    if (mobileMenuToggle) {
        const hamburgerLines = mobileMenuToggle.querySelectorAll('.hamburger-line');
        
        mobileMenuToggle.addEventListener('click', function() {
            hamburgerLines.forEach((line, index) => {
                if (index === 0) {
                    line.style.transform = 'rotate(45deg) translate(5px, 5px)';
                } else if (index === 1) {
                    line.style.opacity = '0';
                } else if (index === 2) {
                    line.style.transform = 'rotate(-45deg) translate(7px, -6px)';
                }
            });
        });
        
        mobileMenuClose.addEventListener('click', function() {
            hamburgerLines.forEach((line) => {
                line.style.transform = '';
                line.style.opacity = '';
            });
        });
    }
    
    // ===== ACCESSIBILITY =====
    // Gestione tastiera per menu mobile
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && mobileMenuOverlay.classList.contains('active')) {
            closeMobileMenu();
        }
    });
    
    // Focus trap nel menu mobile
    if (mobileMenuOverlay) {
        const focusableElements = mobileMenuOverlay.querySelectorAll(
            'a[href], button, [tabindex]:not([tabindex="-1"])'
        );
        const firstFocusable = focusableElements[0];
        const lastFocusable = focusableElements[focusableElements.length - 1];
        
        mobileMenuOverlay.addEventListener('keydown', function(e) {
            if (e.key === 'Tab') {
                if (e.shiftKey) {
                    if (document.activeElement === firstFocusable) {
                        e.preventDefault();
                        lastFocusable.focus();
                    }
                } else {
                    if (document.activeElement === lastFocusable) {
                        e.preventDefault();
                        firstFocusable.focus();
                    }
                }
            }
        });
    }
});

// ===== UTILITY FUNCTIONS =====
// Funzione per rilevare se è mobile
function isMobile() {
    return window.innerWidth <= 768;
}

// Funzione per aggiornare layout al resize
window.addEventListener('resize', function() {
    const mobileMenuOverlay = document.querySelector('.mobile-menu-overlay');
    if (!isMobile() && mobileMenuOverlay && mobileMenuOverlay.classList.contains('active')) {
        mobileMenuOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }
});

// Debug: Log dello scroll per testing
if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
    window.addEventListener('scroll', function() {
        console.log('Scroll Y:', window.pageYOffset);
    });
}