    </main>
    
    <footer class="site-footer">
        <!-- Linea oro sottile in alto -->
        <div class="footer-divider"></div>
        
        <div class="footer-container">
            <!-- Logo JS -->
            <div class="footer-logo">
                <img src="<?php echo BASE_URL; ?>/images/logo_short.png" alt="Josetta Saffirio Logo" class="footer-logo-image">
            </div>
            
            <!-- Informazioni aziendali -->
            <div class="footer-company-info">
                <h3 class="company-name">SAFFIRIO S.S.A.</h3>
                <p class="company-address">Località Castelletto, 39</p>
                <p class="company-location">12065 - Monforte D'Alba</p>
                <p class="company-country">CN - Italia</p>
            </div>
            
            <!-- Contatti -->
            <div class="footer-contact-info">
                <h3 class="contact-title">CONTATTI</h3>
                <p class="contact-email">E. info@josettasaffirio.com</p>
                <p class="contact-phone">T. +39 0173787278</p>
                <p class="contact-vat">P.IVA / CF 04026180044</p>
            </div>
            
            <!-- Social Media Icons -->
            <div class="footer-social">
                <a href="#" target="_blank" rel="noopener noreferrer" class="social-icon facebook-icon" aria-label="Facebook">
                    <span class="social-text">f</span>
                </a>
                <a href="#" target="_blank" rel="noopener noreferrer" class="social-icon instagram-icon" aria-label="Instagram">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                        <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                    </svg>
                </a>
            </div>
            
            <!-- Copyright e Privacy Policy -->
            <div class="footer-legal">
                <p class="copyright-text">© 2025 Josetta Saffirio. Tutti i diritti riservati.</p>
                <a href="https://www.iubenda.com/privacy-policy/10481114" target="_blank" class="privacy-link">Privacy Policy</a>
            </div>
        </div>
    </footer>
    
    <style>
    .footer-legal {
        margin-top: 20px;
        text-align: center;
        border-top: 1px solid rgba(201, 169, 97, 0.3);
        padding-top: 15px;
    }
    
    .copyright-text {
        color: #666;
        font-size: 11px;
        margin: 0 0 10px 0;
        letter-spacing: 0.5px;
    }
    
    .privacy-link {
        color: #C9A961;
        text-decoration: none;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 1px;
        transition: all 0.3s ease;
    }
    
    .privacy-link:hover {
        color: #e5c570;
        text-decoration: underline;
    }
    </style>
    
    <!-- JavaScript -->
    <script src="<?php echo BASE_URL; ?>/js/main.js"></script>
    
    <!-- AOS Animation Library -->
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        // Initialize AOS animation library
        AOS.init({
            duration: 800,
            easing: 'ease-out',
            once: true,
            offset: 100
        });
    </script>
</body>
</html>
