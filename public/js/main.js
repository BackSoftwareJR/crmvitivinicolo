/**
 * CRM Viti - Main JavaScript
 * 
 * Gestisce le interazioni dell'interfaccia utente e le chiamate AJAX
 */

document.addEventListener('DOMContentLoaded', function() {
    // Inizializzazione del menu mobile
    initMobileMenu();
    
    // Inizializzazione del dropdown utente
    initUserDropdown();
    
    // Inizializzazione dei form
    initForms();
    
    // Inizializzazione del carrello
    initCart();
    
    // Inizializzazione dei filtri dello shop
    initShopFilters();
    
    // Inizializzazione del calendario eventi
    initEventCalendar();
});

/**
 * Inizializza il menu mobile
 */
function initMobileMenu() {
    const menuToggle = document.querySelector('.menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (menuToggle && navMenu) {
        menuToggle.addEventListener('click', function() {
            menuToggle.classList.toggle('active');
            navMenu.classList.toggle('active');
        });
        
        // Chiudi il menu quando si clicca su un link
        const navLinks = navMenu.querySelectorAll('a');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                menuToggle.classList.remove('active');
                navMenu.classList.remove('active');
            });
        });
        
        // Chiudi il menu quando si clicca fuori
        document.addEventListener('click', function(event) {
            if (!menuToggle.contains(event.target) && !navMenu.contains(event.target)) {
                menuToggle.classList.remove('active');
                navMenu.classList.remove('active');
            }
        });
    }
}

/**
 * Inizializza il dropdown utente
 */
function initUserDropdown() {
    const userMenuToggle = document.querySelector('.user-menu-toggle');
    const userDropdown = document.querySelector('.user-dropdown');
    
    if (userMenuToggle && userDropdown) {
        userMenuToggle.addEventListener('click', function(event) {
            event.stopPropagation();
            userDropdown.classList.toggle('active');
        });
        
        // Chiudi il dropdown quando si clicca fuori
        document.addEventListener('click', function(event) {
            if (!userMenuToggle.contains(event.target) && !userDropdown.contains(event.target)) {
                userDropdown.classList.remove('active');
            }
        });
    }
}

/**
 * Inizializza i form con validazione
 */
function initForms() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!validateForm(form)) {
                event.preventDefault();
            }
        });
    });
}

/**
 * Valida un form
 * 
 * @param {HTMLFormElement} form Form da validare
 * @returns {boolean} True se il form è valido, false altrimenti
 */
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input, select, textarea');
    
    inputs.forEach(input => {
        // Rimuove eventuali messaggi di errore precedenti
        const errorElement = input.parentElement.querySelector('.form-error');
        if (errorElement) {
            errorElement.remove();
        }
        
        // Verifica se l'input è richiesto
        if (input.hasAttribute('required') && !input.value.trim()) {
            showError(input, 'Questo campo è obbligatorio');
            isValid = false;
            return;
        }
        
        // Verifica il tipo di input
        if (input.type === 'email' && input.value.trim()) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(input.value.trim())) {
                showError(input, 'Inserisci un indirizzo email valido');
                isValid = false;
                return;
            }
        }
        
        // Verifica la lunghezza minima
        if (input.hasAttribute('minlength') && input.value.trim()) {
            const minLength = parseInt(input.getAttribute('minlength'));
            if (input.value.trim().length < minLength) {
                showError(input, `Inserisci almeno ${minLength} caratteri`);
                isValid = false;
                return;
            }
        }
        
        // Verifica pattern (es. password)
        if (input.hasAttribute('pattern') && input.value.trim()) {
            const pattern = new RegExp(input.getAttribute('pattern'));
            if (!pattern.test(input.value.trim())) {
                showError(input, input.getAttribute('data-error-message') || 'Formato non valido');
                isValid = false;
                return;
            }
        }
        
        // Verifica corrispondenza password
        if (input.hasAttribute('data-match') && input.value.trim()) {
            const matchSelector = input.getAttribute('data-match');
            const matchInput = form.querySelector(matchSelector);
            if (matchInput && input.value !== matchInput.value) {
                showError(input, 'I campi non corrispondono');
                isValid = false;
                return;
            }
        }
    });
    
    return isValid;
}

/**
 * Mostra un messaggio di errore per un input
 * 
 * @param {HTMLElement} input Input con errore
 * @param {string} message Messaggio di errore
 */
function showError(input, message) {
    const errorElement = document.createElement('div');
    errorElement.className = 'form-error';
    errorElement.textContent = message;
    input.parentElement.appendChild(errorElement);
    input.classList.add('is-invalid');
}

/**
 * Inizializza le funzionalità del carrello
 */
function initCart() {
    // Aggiunta al carrello
    const addToCartButtons = document.querySelectorAll('.add-to-cart');
    
    addToCartButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault();
            
            const wineId = this.getAttribute('data-id');
            const quantity = document.querySelector(`input[name="quantity"][data-id="${wineId}"]`)?.value || 1;
            
            addToCart(wineId, quantity);
        });
    });
    
    // Aggiornamento quantità nel carrello
    const quantityInputs = document.querySelectorAll('.cart-quantity-input');
    
    quantityInputs.forEach(input => {
        input.addEventListener('change', function() {
            const wineId = this.getAttribute('data-id');
            const quantity = parseInt(this.value);
            
            if (quantity <= 0) {
                if (confirm('Vuoi rimuovere questo prodotto dal carrello?')) {
                    updateCartItem(wineId, 0);
                } else {
                    this.value = 1;
                }
            } else {
                updateCartItem(wineId, quantity);
            }
        });
    });
    
    // Rimozione dal carrello
    const removeButtons = document.querySelectorAll('.remove-from-cart');
    
    removeButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault();
            
            const wineId = this.getAttribute('data-id');
            
            if (confirm('Sei sicuro di voler rimuovere questo prodotto dal carrello?')) {
                updateCartItem(wineId, 0);
            }
        });
    });
}

/**
 * Aggiunge un prodotto al carrello
 * 
 * @param {string} wineId ID del vino
 * @param {number} quantity Quantità
 */
function addToCart(wineId, quantity) {
    // Se il Wine Club shop è presente, delega al suo handler
    if (window.wineShop && typeof window.wineShop.addToCart === 'function') {
        return window.wineShop.addToCart(parseInt(wineId), parseInt(quantity || 1));
    }

    // Fallback legacy: chiamata AJAX per aggiungere al carrello
    const formData = new FormData();
    formData.append('wine_id', wineId);
    formData.append('quantity', quantity);
    formData.append('action', 'add');
    
    fetch('cart-ajax.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Aggiorna il contatore del carrello
            const cartCount = document.querySelector('.cart-count');
            if (cartCount) {
                cartCount.textContent = data.cart_count;
                cartCount.style.display = data.cart_count > 0 ? 'flex' : 'none';
            }
            
            // Mostra messaggio di successo
            showNotification('Prodotto aggiunto al carrello', 'success');
        } else {
            showNotification(data.message || 'Si è verificato un errore', 'error');
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        showNotification('Si è verificato un errore', 'error');
    });
}

/**
 * Aggiorna un elemento nel carrello
 * 
 * @param {string} wineId ID del vino
 * @param {number} quantity Nuova quantità
 */
function updateCartItem(wineId, quantity) {
    // Se il Wine Club shop è presente, delega al suo handler
    if (window.wineShop && typeof window.wineShop.updateCartItem === 'function') {
        return window.wineShop.updateCartItem(parseInt(wineId), parseInt(quantity));
    }

    // Fallback legacy: chiamata AJAX per aggiornare il carrello
    const formData = new FormData();
    formData.append('wine_id', wineId);
    formData.append('quantity', quantity);
    formData.append('action', 'update');
    
    fetch('cart-ajax.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Aggiorna il contatore del carrello
            const cartCount = document.querySelector('.cart-count');
            if (cartCount) {
                cartCount.textContent = data.cart_count;
                cartCount.style.display = data.cart_count > 0 ? 'flex' : 'none';
            }
            
            // Se la pagina è il carrello, aggiorna la visualizzazione
            if (window.location.pathname.includes('cart.php')) {
                if (quantity === 0) {
                    // Rimuovi la riga
                    const cartItem = document.querySelector(`.cart-item[data-id="${wineId}"]`);
                    if (cartItem) {
                        cartItem.remove();
                    }
                }
                
                // Aggiorna il totale
                const cartTotal = document.querySelector('.cart-total');
                if (cartTotal && data.cart_total) {
                    cartTotal.textContent = data.cart_total;
                }
                
                // Se il carrello è vuoto, mostra il messaggio
                if (data.cart_count === 0) {
                    const cartTable = document.querySelector('.cart-table');
                    const emptyCart = document.querySelector('.empty-cart');
                    
                    if (cartTable) cartTable.style.display = 'none';
                    if (emptyCart) emptyCart.style.display = 'block';
                }
            }
            
            // Mostra messaggio di successo
            showNotification('Carrello aggiornato', 'success');
        } else {
            showNotification(data.message || 'Si è verificato un errore', 'error');
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        showNotification('Si è verificato un errore', 'error');
    });
}

/**
 * Inizializza i filtri dello shop
 */
function initShopFilters() {
    const filterForm = document.querySelector('#shop-filters');
    
    if (filterForm) {
        // Aggiorna i risultati quando cambia un filtro
        const filterInputs = filterForm.querySelectorAll('input, select');
        
        filterInputs.forEach(input => {
            input.addEventListener('change', function() {
                filterForm.submit();
            });
        });
        
        // Range di prezzo
        const priceRange = document.querySelector('#price-range');
        const priceOutput = document.querySelector('#price-output');
        
        if (priceRange && priceOutput) {
            priceRange.addEventListener('input', function() {
                priceOutput.textContent = `€ ${this.value}`;
            });
        }
    }
}

/**
 * Inizializza il calendario degli eventi
 */
function initEventCalendar() {
    const calendar = document.querySelector('#event-calendar');
    
    if (calendar) {
        const monthSelect = document.querySelector('#month-select');
        const yearSelect = document.querySelector('#year-select');
        
        if (monthSelect && yearSelect) {
            // Carica gli eventi quando cambia il mese o l'anno
            monthSelect.addEventListener('change', loadEvents);
            yearSelect.addEventListener('change', loadEvents);
            
            // Carica gli eventi iniziali
            loadEvents();
        }
    }
}

/**
 * Carica gli eventi per il mese e l'anno selezionati
 */
function loadEvents() {
    const monthSelect = document.querySelector('#month-select');
    const yearSelect = document.querySelector('#year-select');
    const eventsContainer = document.querySelector('#events-container');
    const eventTypeSelect = document.querySelector('#event-type-select');
    
    if (monthSelect && yearSelect && eventsContainer) {
        const month = monthSelect.value;
        const year = yearSelect.value;
        const eventType = eventTypeSelect ? eventTypeSelect.value : '';
        
        // Mostra il loader
        eventsContainer.innerHTML = '<div class="loader"></div>';
        
        // Chiamata AJAX per caricare gli eventi
        const formData = new FormData();
        formData.append('month', month);
        formData.append('year', year);
        formData.append('type', eventType);
        formData.append('action', 'get_events');
        
        fetch('events-ajax.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Aggiorna il contenitore degli eventi
                eventsContainer.innerHTML = data.html;
            } else {
                eventsContainer.innerHTML = '<p class="no-results">Nessun evento trovato</p>';
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            eventsContainer.innerHTML = '<p class="error">Si è verificato un errore nel caricamento degli eventi</p>';
        });
    }
}

/**
 * Mostra una notifica
 * 
 * @param {string} message Messaggio da mostrare
 * @param {string} type Tipo di notifica (success, error, info)
 */
function showNotification(message, type = 'info') {
    // Rimuove eventuali notifiche esistenti
    const existingNotifications = document.querySelectorAll('.notification');
    existingNotifications.forEach(notification => {
        notification.remove();
    });
    
    // Crea la notifica
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    
    // Aggiunge il pulsante di chiusura
    const closeButton = document.createElement('button');
    closeButton.className = 'notification-close';
    closeButton.innerHTML = '&times;';
    closeButton.addEventListener('click', function() {
        notification.remove();
    });
    
    notification.appendChild(closeButton);
    
    // Aggiunge la notifica al DOM
    document.body.appendChild(notification);
    
    // Mostra la notifica con animazione
    setTimeout(() => {
        notification.classList.add('show');
    }, 10);
    
    // Rimuove la notifica dopo 5 secondi
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 5000);
}

/**
 * Helper per le chiamate AJAX
 * 
 * @param {string} url URL della richiesta
 * @param {Object} data Dati da inviare
 * @param {string} method Metodo HTTP (GET, POST)
 * @returns {Promise} Promise con la risposta
 */
function ajax(url, data = {}, method = 'POST') {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };
    
    if (method === 'POST') {
        options.body = JSON.stringify(data);
    } else if (method === 'GET' && Object.keys(data).length) {
        const params = new URLSearchParams();
        for (const key in data) {
            params.append(key, data[key]);
        }
        url = `${url}?${params.toString()}`;
    }
    
    return fetch(url, options).then(response => response.json());
}
