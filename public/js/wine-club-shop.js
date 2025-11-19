/**
 * Wine Club Shop JavaScript
 * 
 * Gestisce le funzionalità del shop riservato del Wine Club
 * Carrello, filtri, AJAX, etc.
 */

class WineClubShop {
    constructor() {
        this.cart = JSON.parse(localStorage.getItem('wineClubCart') || '[]');
        // Usa BASE_URL globale se disponibile, altrimenti path relativo
        const baseUrl = (typeof BASE_URL !== 'undefined' ? BASE_URL : '');
        this.apiBase = baseUrl + '/public/api/wine-club-cart.php';
        console.log('[WineClubShop] API Base:', this.apiBase);
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.updateCartCount();
        this.loadCartContent();
    }
    
    bindEvents() {
        // Filtri
        const filterForm = document.getElementById('filtersForm');
        if (filterForm) {
            filterForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.applyFilters();
            });
        }
        
        // Toggle filtri mobile
        const filtersToggle = document.querySelector('.filters-toggle');
        if (filtersToggle) {
            filtersToggle.addEventListener('click', () => {
                this.toggleFilters();
            });
        }
        
        // Toggle vista
        const viewToggles = document.querySelectorAll('.view-toggle');
        viewToggles.forEach(toggle => {
            toggle.addEventListener('click', (e) => {
                this.toggleView(e.target.dataset.view);
            });
        });
        
        // Carrello fluttuante - reindirizza al carrello
        const floatingCartButton = document.getElementById('floatingCartButton');
        if (floatingCartButton) {
            floatingCartButton.addEventListener('click', (e) => {
                // Il link gestisce già il reindirizzamento
                // Non serve preventDefault perché vogliamo che il link funzioni
            });
        }
        
        const cartClose = document.querySelector('.cart-close');
        if (cartClose) {
            cartClose.addEventListener('click', () => {
                this.toggleCart();
            });
        }
        
        // Checkout
        const checkoutBtn = document.querySelector('.btn-checkout');
        if (checkoutBtn) {
            checkoutBtn.addEventListener('click', () => {
                this.proceedToCheckout();
            });
        }
    }
    
    // =====================================================
    // FILTRI
    // =====================================================
    
    applyFilters() {
        const form = document.getElementById('filtersForm');
        const formData = new FormData(form);
        const params = new URLSearchParams();
        
        for (let [key, value] of formData.entries()) {
            if (value.trim()) {
                params.append(key, value);
            }
        }
        
        // Reindirizza con i parametri
        window.location.href = `wine-club-shop.php?${params.toString()}`;
    }
    
    toggleFilters() {
        const form = document.getElementById('filtersForm');
        if (form) {
            form.classList.toggle('active');
        }
    }
    
    toggleView(view) {
        const grid = document.getElementById('winesGrid');
        const buttons = document.querySelectorAll('.view-toggle');
        
        if (!grid) return;
        
        // Aggiorna pulsanti
        buttons.forEach(btn => btn.classList.remove('active'));
        document.querySelector(`[data-view="${view}"]`).classList.add('active');
        
        // Cambia classe
        grid.className = view === 'grid' ? 'wines-grid' : 'wines-list';
        
        // Salva preferenza
        localStorage.setItem('wineShopView', view);
    }
    
    // =====================================================
    // CARRELLO
    // =====================================================
    
    async addToCart(wineId, quantity = 1) {
        try {
            const response = await fetch(this.apiBase, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    wine_id: wineId,
                    quantity: quantity
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Ricarica il carrello e aggiorna il contatore
                await this.loadCartContent();
                this.updateCartCount();
                if (typeof updateWineClubCartCount === 'function') {
                    updateWineClubCartCount();
                }
                this.showNotification('Vino aggiunto al carrello', 'success');
                
                // Animazione icona carrello fluttuante
                this.animateFloatingCart();
            } else {
                this.showNotification(result.message || 'Errore nell\'aggiunta al carrello', 'error');
            }
        } catch (error) {
            console.error('Errore:', error);
            this.showNotification('Errore di connessione', 'error');
        }
    }
    
    animateFloatingCart() {
        const floatingCart = document.getElementById('floatingCart');
        const cartButton = document.getElementById('floatingCartButton');
        
        if (!floatingCart || !cartButton) return;
        
        // Aggiungi classe per animazione di ingrandimento
        cartButton.classList.add('cart-pulse');
        
        // Rimuovi animazione dopo 0.5 secondi
        setTimeout(() => {
            cartButton.classList.remove('cart-pulse');
        }, 500);
    }
    
    async updateCartItem(wineId, quantity) {
        if (quantity <= 0) {
            return this.removeFromCart(wineId);
        }
        
        try {
            const response = await fetch(this.apiBase, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    wine_id: wineId,
                    quantity: quantity
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Ricarica il carrello e aggiorna il contatore
                await this.loadCartContent();
                this.updateCartCount();
                if (typeof updateWineClubCartCount === 'function') {
                    updateWineClubCartCount();
                }
            } else {
                this.showNotification(result.message || 'Errore nell\'aggiornamento', 'error');
            }
        } catch (error) {
            console.error('Errore:', error);
            this.showNotification('Errore di connessione', 'error');
        }
    }
    
    async removeFromCart(wineId) {
        try {
            const response = await fetch(this.apiBase, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    wine_id: wineId
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Ricarica il carrello e aggiorna il contatore
                await this.loadCartContent();
                this.updateCartCount();
                if (typeof updateWineClubCartCount === 'function') {
                    updateWineClubCartCount();
                }
                this.showNotification('Vino rimosso dal carrello', 'success');
            } else {
                this.showNotification(result.message || 'Errore nella rimozione', 'error');
            }
        } catch (error) {
            console.error('Errore:', error);
            this.showNotification('Errore di connessione', 'error');
        }
    }
    
    async loadCartContent() {
        try {
            const response = await fetch(this.apiBase);
            const result = await response.json();
            
            if (result.success) {
                this.renderCartContent(result.data);
            }
        } catch (error) {
            console.error('Errore nel caricamento del carrello:', error);
        }
    }
    
    renderCartContent(data) {
        const cartContent = document.getElementById('cartContent');
        const cartTotal = document.getElementById('cartTotal');
        
        if (!cartContent) return;
        
        if (!data || !data.items || data.items.length === 0) {
            cartContent.innerHTML = `
                <div class="cart-empty">
                    <p>Il tuo carrello è vuoto</p>
                    <a href="wine-club-shop.php" class="btn-secondary">Vai allo shop</a>
                </div>
            `;
            if (cartTotal) cartTotal.textContent = '€0.00';
            
            // Aggiorna contatore
            const cartCount = document.getElementById('cartCount');
            if (cartCount) {
                cartCount.textContent = '0';
                cartCount.style.display = 'none';
            }
            return;
        }
        
        // Aggiorna contatore
        const totalItems = data.summary?.total_items || 0;
        const cartCount = document.getElementById('cartCount');
        if (cartCount) {
            cartCount.textContent = totalItems;
            cartCount.style.display = totalItems > 0 ? 'flex' : 'none';
        }
        
        let html = '';
        const BASE_URL = window.BASE_URL || '';
        
        data.items.forEach(item => {
            if (!item) return;
            
            const imageUrl = item.image_path ? 
                (item.image_path.startsWith('http') ? item.image_path : BASE_URL + '/' + item.image_path) : 
                '';
            const itemTotal = parseFloat(item.member_price || 0) * parseInt(item.quantity || 1);
            const stockQty = item.stock_quantity !== null && item.stock_quantity !== undefined ? item.stock_quantity : 999;
            
            html += `
                <div class="cart-item" data-wine-id="${item.wine_id}">
                    <div class="item-image">
                        ${imageUrl ? 
                            `<img src="${imageUrl}" alt="${item.name || 'Vino'}">` :
                            `<div class="wine-bottle-placeholder"></div>`
                        }
                    </div>
                    <div class="item-details">
                        <h4>${item.name || 'Vino'}</h4>
                        ${item.vintage_year ? `<p>${item.vintage_year}` : ''}
                        ${item.format ? ` - ${item.format}` : ''}
                        ${item.vintage_year || item.format ? '</p>' : ''}
                        <div class="item-price">€${parseFloat(item.member_price || 0).toFixed(2)}</div>
                    </div>
                    <div class="item-controls">
                        <div class="quantity-controls">
                            <button onclick="wineShop.changeQuantity(${item.wine_id}, -1)" class="qty-btn">-</button>
                            <input type="number" value="${item.quantity}" min="1" max="${stockQty}" 
                                   onchange="wineShop.updateCartItem(${item.wine_id}, this.value)" 
                                   id="cart_qty_${item.wine_id}" class="qty-input">
                            <button onclick="wineShop.changeQuantity(${item.wine_id}, 1)" class="qty-btn">+</button>
                        </div>
                        <div class="item-total-small">€${itemTotal.toFixed(2)}</div>
                        <button class="remove-item" onclick="wineShop.removeFromCart(${item.wine_id})" title="Rimuovi">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                    </div>
                </div>
            `;
        });
        
        cartContent.innerHTML = html;
        if (cartTotal) cartTotal.textContent = `€${(data.total_amount || 0).toFixed(2)}`;
    }
    
    changeQuantity(wineId, change) {
        const input = document.getElementById(`cart_qty_${wineId}`);
        if (input) {
            const currentQuantity = parseInt(input.value) || 1;
            const newQuantity = Math.max(1, currentQuantity + change);
            input.value = newQuantity;
            this.updateCartItem(wineId, newQuantity);
        } else {
            // Fallback: usa la quantità dal carrello caricato
            this.loadCartContent().then(() => {
                const input = document.getElementById(`cart_qty_${wineId}`);
                if (input) {
                    const currentQuantity = parseInt(input.value) || 1;
                    const newQuantity = Math.max(1, currentQuantity + change);
                    input.value = newQuantity;
                    this.updateCartItem(wineId, newQuantity);
                }
            });
        }
    }
    
    getCurrentQuantity(wineId) {
        // Trova la quantità attuale dall'input
        const input = document.getElementById(`cart_qty_${wineId}`);
        if (input) {
            return parseInt(input.value) || 1;
        }
        // Fallback: cerca nel DOM
        const quantitySpan = document.querySelector(`[data-wine-id="${wineId}"] .quantity`);
        if (quantitySpan) {
            return parseInt(quantitySpan.textContent);
        }
        return 1;
    }
    
    async updateCartCount() {
        try {
            const response = await fetch(this.apiBase);
            const result = await response.json();
            
            if (result.success && result.data) {
                const totalItems = result.data.summary?.total_items || 0;
                
                // Aggiorna il contatore del carrello fluttuante
        const cartCount = document.getElementById('cartCount');
        if (cartCount) {
                    cartCount.textContent = totalItems;
                    cartCount.style.display = totalItems > 0 ? 'flex' : 'none';
                }
                
                // Aggiorna anche il contatore nell'header se presente
                const headerCartCount = document.getElementById('wineClubCartCount');
                if (headerCartCount) {
                    headerCartCount.textContent = totalItems;
                    headerCartCount.style.display = totalItems > 0 ? 'flex' : 'none';
                }
            }
        } catch (error) {
            console.error('Errore nell\'aggiornamento del contatore:', error);
        }
    }
    
    toggleCart() {
        // Reindirizza al carrello invece di aprire la sidebar
        const baseUrl = (typeof BASE_URL !== 'undefined' ? BASE_URL : '');
        window.location.href = baseUrl + '/wine-club-cart.php';
    }
    
    proceedToCheckout() {
        window.location.href = 'wine-club-checkout.php';
    }
    
    // =====================================================
    // UTILITÀ
    // =====================================================
    
    showNotification(message, type = 'info') {
        // Rimuovi notifiche esistenti
        const existing = document.querySelector('.shop-notification');
        if (existing) {
            existing.remove();
        }
        
        // Crea notifica
        const notification = document.createElement('div');
        notification.className = `shop-notification ${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <span>${message}</span>
                <button onclick="this.parentElement.parentElement.remove()">×</button>
            </div>
        `;
        
        // Aggiungi stili
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            background: ${type === 'success' ? '#27ae60' : type === 'error' ? '#e74c3c' : '#3498db'};
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            animation: slideIn 0.3s ease;
            max-width: 400px;
        `;
        
        document.body.appendChild(notification);
        
        // Rimuovi automaticamente dopo 5 secondi
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }
    
    // =====================================================
    // FUNZIONI GLOBALI (per compatibilità)
    // =====================================================
}

// Funzioni globali per compatibilità con il codice esistente
function addToCart(wineId, event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    
    // Cerca l'input quantità, se non esiste usa 1 come default
    const quantityInput = document.getElementById('qty_' + wineId);
    const quantity = quantityInput ? parseInt(quantityInput.value) || 1 : 1;
    
    // Usa wineShop se disponibile, altrimenti fallback
    if (window.wineShop && typeof window.wineShop.addToCart === 'function') {
        window.wineShop.addToCart(wineId, quantity);
    } else {
        console.error('wineShop non disponibile');
    }
}

function changeQuantity(wineId, change) {
    const input = document.getElementById('qty_' + wineId);
    const currentValue = parseInt(input.value);
    const newValue = Math.max(1, currentValue + change);
    input.value = newValue;
}

function toggleCart() {
    wineShop.toggleCart();
}

function toggleFilters() {
    wineShop.toggleFilters();
}

function toggleView(view) {
    wineShop.toggleView(view);
}

function proceedToCheckout() {
    wineShop.proceedToCheckout();
}

// Inizializza quando il DOM è pronto
document.addEventListener('DOMContentLoaded', function() {
    window.wineShop = new WineClubShop();
    
    // Aggiorna il contatore del carrello all'avvio
    if (window.wineShop && typeof window.wineShop.updateCartCount === 'function') {
        window.wineShop.updateCartCount();
    }
    
    // Carica il carrello all'inizializzazione
    if (window.wineShop && typeof window.wineShop.loadCartContent === 'function') {
        window.wineShop.loadCartContent();
    }
    
    // Carica vista salvata
    const savedView = localStorage.getItem('wineShopView');
    if (savedView) {
        toggleView(savedView);
    }
    
    // Animazioni delle carte vino
    const wineCards = document.querySelectorAll('.wine-card');
    wineCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px)';
            this.style.transition = 'transform 0.3s ease';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // Validazione form checkout
    const checkoutForm = document.querySelector('.checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('error');
                    isValid = false;
                } else {
                    field.classList.remove('error');
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                wineShop.showNotification('Compila tutti i campi obbligatori.', 'error');
            }
        });
        
        // Rimuovi classe error quando l'utente inizia a digitare
        const inputs = checkoutForm.querySelectorAll('input, textarea');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('error');
            });
        });
    }
});

// Aggiungi stili CSS per le notifiche
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    .shop-notification {
        font-family: inherit;
    }
    
    .notification-content {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    
    .notification-content button {
        background: none;
        border: none;
        color: white;
        font-size: 18px;
        cursor: pointer;
        padding: 0;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .cart-empty {
        text-align: center;
        padding: 40px 20px;
        color: #666;
    }
    
    .cart-item {
        display: flex;
        gap: 15px;
        padding: 15px 0;
        border-bottom: 1px solid #e5e5e5;
    }
    
    .cart-item:last-child {
        border-bottom: none;
    }
    
    .item-image {
        width: 60px;
        height: 60px;
        background: #f5f5f5;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    
    .item-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .wine-bottle-placeholder {
        width: 30px;
        height: 40px;
        background: #8b7355;
        border-radius: 15px 15px 4px 4px;
    }
    
    .item-details {
        flex: 1;
    }
    
    .item-details h4 {
        font-size: 0.9rem;
        font-weight: 500;
        color: #2c2c2c;
        margin: 0 0 5px;
    }
    
    .item-details p {
        font-size: 0.8rem;
        color: #666;
        margin: 0 0 5px;
    }
    
    .item-price {
        font-size: 0.9rem;
        font-weight: 600;
        color: #2c2c2c;
    }
    
    .item-controls {
        display: flex;
        flex-direction: column;
        gap: 10px;
        align-items: center;
    }
    
    .quantity-controls {
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1px solid #e5e5e5;
        border-radius: 6px;
        overflow: hidden;
    }
    
    .quantity-controls button {
        background: white;
        border: none;
        padding: 5px 10px;
        cursor: pointer;
        font-size: 14px;
        color: #2c2c2c;
    }
    
    .quantity-controls button:hover {
        background: #f5f5f5;
    }
    
    .quantity-controls span {
        padding: 5px 10px;
        font-size: 14px;
        font-weight: 500;
        min-width: 30px;
        text-align: center;
    }
    
    .remove-item {
        background: none;
        border: none;
        color: #e74c3c;
        cursor: pointer;
        padding: 5px;
        border-radius: 4px;
        transition: background 0.2s ease;
    }
    
    .remove-item:hover {
        background: rgba(231, 76, 60, 0.1);
    }
`;
document.head.appendChild(style);
