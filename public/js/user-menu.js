/**
 * User Menu JavaScript
 * Gestisce il comportamento del menu utente in stile Apple
 * Version: 1.1.0
 * 
 * Changelog:
 * - 1.1.0: Migliorata l'interazione del menu per evitare la chiusura durante il movimento verso il dropdown
 */

document.addEventListener('DOMContentLoaded', function() {
    // Elementi del menu utente
    const userMenu = document.querySelector('.user-menu');
    const userMenuToggle = document.querySelector('.user-menu-toggle');
    const userDropdown = document.querySelector('.user-dropdown');
    
    if (userMenuToggle) {
        // Variabile per tracciare se il menu è aperto
        let isMenuOpen = false;
        
        // Toggle del menu utente al click
        userMenuToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Inverti lo stato del menu
            isMenuOpen = !isMenuOpen;
            
            if (isMenuOpen) {
                userMenu.classList.add('active');
            } else {
                userMenu.classList.remove('active');
            }
        });
        
        // Gestione hover sul menu dropdown
        if (userDropdown) {
            userDropdown.addEventListener('mouseenter', function() {
                // Quando il mouse entra nel dropdown, assicurati che rimanga aperto
                if (userMenu.classList.contains('active')) {
                    isMenuOpen = true;
                }
            });
        }
        
        // Chiudi il menu solo quando si clicca fuori sia dal pulsante che dal dropdown
        document.addEventListener('click', function(e) {
            // Verifica se il click è avvenuto fuori dal menu e dal dropdown
            const isClickOutside = !userMenu.contains(e.target);
            
            if (isClickOutside && isMenuOpen) {
                isMenuOpen = false;
                userMenu.classList.remove('active');
            }
        });
        
        // Supporto per navigazione da tastiera
        userMenuToggle.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                isMenuOpen = !isMenuOpen;
                
                if (isMenuOpen) {
                    userMenu.classList.add('active');
                } else {
                    userMenu.classList.remove('active');
                }
            } else if (e.key === 'Escape' && isMenuOpen) {
                isMenuOpen = false;
                userMenu.classList.remove('active');
            }
        });
        
        // Previeni la chiusura quando si passa sopra lo spazio tra pulsante e dropdown
        userMenu.addEventListener('mouseleave', function(e) {
            // Calcola se il mouse sta uscendo verso il dropdown
            const rect = userMenu.getBoundingClientRect();
            
            // Se il mouse esce dal basso e siamo in modalità desktop, non chiudere
            if (e.clientY > rect.bottom && window.innerWidth > 768 && isMenuOpen) {
                // Non fare nulla, lascia il menu aperto
                // Il menu si chiuderà solo se si clicca fuori o si preme ESC
            }
        });
    }
    
    // Funzione per aprire la chat di supporto
    window.openSupportChat = function() {
        const supportChat = document.getElementById('supportChat');
        if (supportChat) {
            supportChat.style.display = 'flex';
        } else {
            // Se l'elemento non esiste, reindirizza alla pagina di supporto
            window.location.href = BASE_URL + '/support.php';
        }
    };
    
    // Funzione per chiudere la chat di supporto
    window.closeSupportChat = function() {
        const supportChat = document.getElementById('supportChat');
        if (supportChat) {
            supportChat.style.display = 'none';
        }
    };
});