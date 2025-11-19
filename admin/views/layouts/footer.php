    <!-- Footer Admin -->
    <footer class="admin-footer">
        <div class="footer-container">
            <div class="footer-content">
                <div class="footer-info">
                    <p>&copy; <?php echo date('Y'); ?> Josetta Saffirio. Tutti i diritti riservati.</p>
                    <p>Versione: <?php echo APP_VERSION ?? '1.0.0'; ?> | Ambiente: <?php echo ENVIRONMENT ?? 'Production'; ?></p>
                </div>
                <div class="footer-links">
                    <a href="<?php echo BASE_URL; ?>/admin/system.php">Stato Sistema</a>
                    <a href="<?php echo BASE_URL; ?>/admin/logs.php">Log</a>
                    <a href="<?php echo BASE_URL; ?>/admin/settings.php">Impostazioni</a>
                </div>
            </div>
        </div>
    </footer>

    <style>
        /* Admin Footer Styles */
        .admin-footer {
            background: var(--bg-white);
            border-top: 1px solid var(--border-light);
            margin-top: 4rem;
            padding: 2rem 0;
        }
        
        .footer-container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 2rem;
        }
        
        .footer-info p {
            margin: 0;
            font-size: 0.85rem;
            color: var(--text-muted);
            line-height: 1.5;
        }
        
        .footer-links {
            display: flex;
            gap: 1.5rem;
        }
        
        .footer-links a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.85rem;
            transition: var(--transition);
        }
        
        .footer-links a:hover {
            color: var(--primary-gold);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .footer-content {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
            
            .footer-links {
                justify-content: center;
            }
        }
    </style>

    <!-- Scripts di sistema -->
    <script>
        // CSRF Token per AJAX requests
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        // Aggiungi CSRF token a tutte le richieste fetch
        const originalFetch = window.fetch;
        window.fetch = function(url, options = {}) {
            if (options.method && options.method !== 'GET') {
                options.headers = {
                    ...options.headers,
                    'X-CSRF-TOKEN': csrfToken
                };
            }
            return originalFetch(url, options);
        };
        
        // Gestione errori globali
        window.addEventListener('error', function(e) {
            console.error('Errore JavaScript:', e.error);
        });
        
        // Gestione errori AJAX
        window.addEventListener('unhandledrejection', function(e) {
            console.error('Errore Promise:', e.reason);
        });
        
        // Auto-refresh per aggiornamenti critici
        let lastActivity = Date.now();
        
        function updateActivity() {
            lastActivity = Date.now();
        }
        
        document.addEventListener('click', updateActivity);
        document.addEventListener('keypress', updateActivity);
        document.addEventListener('scroll', updateActivity);
        
        // Controlla attività ogni 5 minuti
        setInterval(function() {
            const now = Date.now();
            const timeSinceLastActivity = now - lastActivity;
            
            // Se non c'è attività da 30 minuti, mostra warning
            if (timeSinceLastActivity > 30 * 60 * 1000) {
                if (confirm('La sessione potrebbe scadere presto. Vuoi continuare?')) {
                    updateActivity();
                }
            }
        }, 5 * 60 * 1000);
        
        // Notifiche di sistema
        function showSystemNotification(message, type = 'info') {
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('Admin Panel', {
                    body: message,
                    icon: '<?php echo BASE_URL; ?>/images/logo_short.png'
                });
            }
        }
        
        // Richiedi permessi notifiche
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + K per ricerca utenti
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                showUserSearch();
            }
            
            // Ctrl/Cmd + N per nuovo utente
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault();
                showCreateUserModal();
            }
            
            // Ctrl/Cmd + L per log
            if ((e.ctrlKey || e.metaKey) && e.key === 'l') {
                e.preventDefault();
                window.location.href = '<?php echo BASE_URL; ?>/admin/logs.php';
            }
        });
        
        // Tooltip per keyboard shortcuts
        const tooltipElements = document.querySelectorAll('[data-tooltip]');
        tooltipElements.forEach(element => {
            element.addEventListener('mouseenter', function() {
                const tooltip = document.createElement('div');
                tooltip.className = 'tooltip';
                tooltip.textContent = this.getAttribute('data-tooltip');
                tooltip.style.cssText = `
                    position: absolute;
                    background: var(--text-dark);
                    color: white;
                    padding: 0.5rem;
                    border-radius: var(--radius-sm);
                    font-size: 0.8rem;
                    z-index: 1000;
                    pointer-events: none;
                `;
                
                document.body.appendChild(tooltip);
                
                const rect = this.getBoundingClientRect();
                tooltip.style.left = rect.left + 'px';
                tooltip.style.top = (rect.bottom + 5) + 'px';
                
                this.addEventListener('mouseleave', function() {
                    tooltip.remove();
                });
            });
        });
    </script>
</body>
</html> 