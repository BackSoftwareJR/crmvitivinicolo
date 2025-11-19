/**
 * Wine Club Cart JavaScript - Completamente ricostruito
 * 
 * Gestisce tutte le funzionalità del carrello Wine Club
 * Usa solo wine_club_shop_products.id (NON SKU)
 */

// Evita dichiarazione duplicata
if (typeof WineClubCart === 'undefined') {
    class WineClubCart {
        constructor() {
            // Usa la configurazione globale se disponibile, altrimenti fallback
            const config = window.WINE_CLUB_CART_CONFIG || {};
            this.apiBase = config.apiBase || '/public/api/wine-club-cart.php';
            this.baseUrl = config.baseUrl || '';
            this.checkoutUrl = config.checkoutUrl || '/wine-club-checkout.php';
            this.cartData = null;
            this.currentRemoveId = null;
            this.shippingRates = [];
            this.selectedCountry = 'IT'; // Default Italia
            this.init();
        }
    
    init() {
        this.loadShippingRates();
        this.loadCart();
        this.bindEvents();
    }
    
    /**
     * Carica le tariffe di spedizione disponibili
     */
    async loadShippingRates() {
        try {
            const response = await fetch(`${this.baseUrl}/public/api/get-shipping-rates.php`);
            const data = await response.json();
            
            if (data.success && data.data) {
                this.shippingRates = data.data;
                this.populateShippingCountrySelect();
                
                // Recupera paese salvato o usa default
                const savedCountry = localStorage.getItem('wineClubShippingCountry') || 'IT';
                const shippingCountrySelect = document.getElementById('shippingCountry');
                if (shippingCountrySelect && this.shippingRates.find(r => r.country_code === savedCountry)) {
                    shippingCountrySelect.value = savedCountry;
                    this.selectedCountry = savedCountry;
                }
            }
        } catch (error) {
            console.error('[WineClubCart] loadShippingRates: Errore -', error);
        }
    }
    
    /**
     * Popola il select delle nazioni
     */
    populateShippingCountrySelect() {
        const select = document.getElementById('shippingCountry');
        if (!select) return;
        
        select.innerHTML = '<option value="">Seleziona paese...</option>';
        
        this.shippingRates.forEach(rate => {
            const option = document.createElement('option');
            option.value = rate.country_code;
            option.textContent = rate.country_name;
            if (rate.country_code === this.selectedCountry) {
                option.selected = true;
            }
            select.appendChild(option);
        });
        
        // Se non c'è una selezione, seleziona Italia se disponibile
        if (!select.value && this.shippingRates.find(r => r.country_code === 'IT')) {
            select.value = 'IT';
            this.selectedCountry = 'IT';
        }
    }
    
    /**
     * Gestisce il cambio di paese di spedizione
     */
    async onShippingCountryChange() {
        const select = document.getElementById('shippingCountry');
        if (!select || !select.value) return;
        
        this.selectedCountry = select.value;
        localStorage.setItem('wineClubShippingCountry', this.selectedCountry);
        
        // Ricalcola la spedizione
        await this.calculateShipping();
    }
    
    /**
     * Calcola il costo di spedizione in base al paese selezionato
     */
    async calculateShipping() {
        if (!this.cartData || !this.cartData.items || this.cartData.items.length === 0) {
            return;
        }
        
        const subtotal = parseFloat(this.cartData.summary?.subtotal || 0);
        const totalItems = this.cartData.items.reduce((sum, item) => sum + (parseInt(item.quantity) || 0), 0);
        
        if (!this.selectedCountry) {
            this.updateSummary({
                subtotal: subtotal,
                shipping_cost: 0,
                total: subtotal
            });
            return;
        }
        
        try {
            const response = await fetch(`${this.baseUrl}/public/api/calculate-shipping.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    country_code: this.selectedCountry,
                    subtotal: subtotal,
                    total_items: totalItems
                })
            });
            
            const data = await response.json();
            
            if (data.success && data.data) {
                const shippingCost = parseFloat(data.data.shipping_cost || 0);
                const total = subtotal + shippingCost;
                
                this.updateSummary({
                    subtotal: subtotal,
                    shipping_cost: shippingCost,
                    total: total
                });
            }
        } catch (error) {
            console.error('[WineClubCart] calculateShipping: Errore -', error);
        }
    }
    
    bindEvents() {
        // Pulsante checkout
        const checkoutBtn = document.getElementById('checkoutBtn');
        if (checkoutBtn) {
            checkoutBtn.addEventListener('click', () => this.proceedToCheckout());
        }
        
        // Pulsante svuota carrello
        const clearCartBtn = document.getElementById('clearCartBtn');
        if (clearCartBtn) {
            clearCartBtn.addEventListener('click', () => this.clearCart());
        }
        
        // Conferma rimozione
        const confirmRemoveBtn = document.getElementById('confirmRemoveBtn');
        if (confirmRemoveBtn) {
            confirmRemoveBtn.addEventListener('click', () => this.removeProduct());
        }
        
        // Chiudi modal
        const modal = document.getElementById('removeModal');
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    this.closeRemoveModal();
                }
            });
        }
        
        // Select paese spedizione
        const shippingCountry = document.getElementById('shippingCountry');
        if (shippingCountry) {
            shippingCountry.addEventListener('change', () => this.onShippingCountryChange());
        }
    }
    
    /**
     * Carica il carrello dal server
     */
    async loadCart() {
        console.log('[WineClubCart] loadCart: Inizio caricamento carrello');
        try {
            console.log('[WineClubCart] loadCart: Fetch API -', this.apiBase);
            const response = await fetch(this.apiBase);
            console.log('[WineClubCart] loadCart: Response status -', response.status, response.statusText);
            
            const result = await response.json();
            console.log('[WineClubCart] loadCart: Response data -', result);
            
            if (result.success) {
                console.log('[WineClubCart] loadCart: Successo - items=', result.data?.items?.length || 0);
                this.cartData = result.data;
                this.renderCart();
                // Ricalcola spedizione dopo aver caricato il carrello
                this.calculateShipping();
            } else {
                console.error('[WineClubCart] loadCart: Errore -', result.message);
                this.showError(result.message || 'Errore nel caricamento del carrello');
                this.renderEmptyCart();
            }
        } catch (error) {
            console.error('[WineClubCart] loadCart: Exception -', error);
            console.error('[WineClubCart] loadCart: Stack trace -', error.stack);
            this.showError('Errore di connessione. Riprova.');
            this.renderEmptyCart();
        }
    }
    
    /**
     * Renderizza il carrello
     */
    renderCart() {
        console.log('[WineClubCart] renderCart: Inizio rendering');
        const container = document.getElementById('cartItemsContainer');
        const emptyState = document.getElementById('cartEmpty');
        
        if (!this.cartData || !this.cartData.items || this.cartData.items.length === 0) {
            console.log('[WineClubCart] renderCart: Carrello vuoto');
            if (container) container.innerHTML = '';
            if (emptyState) emptyState.style.display = 'block';
            this.updateSummary({ subtotal: 0, shipping_cost: 0, total: 0 });
            // Nascondi select paese se carrello vuoto
            const shippingCountryRow = document.querySelector('.shipping-country-row');
            if (shippingCountryRow) {
                shippingCountryRow.style.display = 'none';
            }
            return;
        }
        
        // Mostra select paese se carrello non vuoto
        const shippingCountryRow = document.querySelector('.shipping-country-row');
        if (shippingCountryRow) {
            shippingCountryRow.style.display = 'flex';
        }
        
        console.log('[WineClubCart] renderCart: Rendering', this.cartData.items.length, 'items');
        if (emptyState) emptyState.style.display = 'none';
        
        // Aggiorna il riepilogo con i dati dall'API
        if (this.cartData.summary) {
            this.updateSummary(this.cartData.summary);
        }
        
        const items = this.cartData.items;
        const BASE_URL = this.baseUrl;
        
        let html = '';
        
        items.forEach((item, index) => {
            if (!item) {
                console.warn('[WineClubCart] renderCart: Item nullo all\'indice', index);
                return;
        }
        
            console.log('[WineClubCart] renderCart: Rendering item', index, '- wine_id=', item.wine_id, 'name=', item.name);
            
            const itemTotal = parseFloat(item.member_price || 0) * parseInt(item.quantity || 1);
            const imageUrl = item.main_image 
                ? (item.main_image.startsWith('http') ? item.main_image : BASE_URL + '/' + item.main_image)
                : '';
            const stockQty = item.stock_quantity !== null && item.stock_quantity !== undefined 
                ? parseInt(item.stock_quantity) 
                : 999;
            
            const escapedImageUrl = imageUrl ? imageUrl.replace(/'/g, "\\'") : '';
            const escapedWineName = this.escapeHtml(item.name || 'Vino').replace(/'/g, "\\'");
            
            html += `
                <div class="cart-item-card" data-product-id="${item.wine_id}">
                    <div class="item-image" ${imageUrl ? `data-image-url="${this.escapeHtml(imageUrl)}" onclick="wineClubCart.openImageZoom('${escapedImageUrl}', '${escapedWineName}')"` : ''}>
                        ${imageUrl ? 
                            `<img src="${this.escapeHtml(imageUrl)}" alt="${this.escapeHtml(item.name || 'Vino')}" loading="lazy">` :
                            `<div class="item-image-placeholder">
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path d="M12 2v20M2 12h20"/>
                                </svg>
                            </div>`
                        }
                    </div>
                    
                    <div class="item-details">
                        <h3 class="item-name">${this.escapeHtml(item.name || 'Vino')}</h3>
                        ${item.vintage_year ? `<p class="item-vintage">Annata ${item.vintage_year}</p>` : ''}
                        ${item.format ? `<p class="item-format">${this.escapeHtml(item.format)}</p>` : ''}
                        <div class="item-price">
                            <span class="price-amount">€${parseFloat(item.member_price || 0).toFixed(2)}</span>
                            <span class="price-unit">cad.</span>
                        </div>
                    </div>
                    
                    <div class="item-quantity">
                        <button class="qty-btn qty-decrease" onclick="wineClubCart.updateQuantity(${item.wine_id}, -1)" 
                                ${parseInt(item.quantity) <= 1 ? 'disabled' : ''}>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                            </svg>
                        </button>
                        <input type="number" 
                               value="${item.quantity}" 
                               min="1" 
                               max="${stockQty}"
                               data-wine-id="${item.wine_id}"
                               class="qty-input"
                               onchange="wineClubCart.updateQuantity(${item.wine_id}, 0, this.value)">
                        <button class="qty-btn qty-increase" onclick="wineClubCart.updateQuantity(${item.wine_id}, 1)"
                                ${stockQty > 0 && parseInt(item.quantity) >= stockQty ? 'disabled' : ''}>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="12" y1="5" x2="12" y2="19"></line>
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                            </svg>
                        </button>
                    </div>
                    
                    <div class="item-total">
                        <div class="total-amount">€${itemTotal.toFixed(2)}</div>
                        <div class="total-label">Totale</div>
                    </div>
                    
                    <div class="item-actions">
                        <button class="btn-remove" onclick="wineClubCart.confirmRemove(${item.wine_id})" title="Rimuovi">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                    </div>
                </div>
            `;
        });
        
        if (container) {
            container.innerHTML = html;
        }
    }
    
    /**
     * Renderizza carrello vuoto
     */
    renderEmptyCart() {
        const container = document.getElementById('cartItemsContainer');
        const emptyState = document.getElementById('cartEmpty');
        
        if (container) container.innerHTML = '';
        if (emptyState) emptyState.style.display = 'block';
        this.updateSummary({ subtotal: 0, shipping_cost: 0, total: 0 });
    }
    
    /**
     * Aggiorna la quantità di un prodotto
     */
    async updateQuantity(wineId, change, newValue = null) {
        console.log('[WineClubCart] updateQuantity: wineId=', wineId, 'change=', change, 'newValue=', newValue);
        const item = this.cartData?.items?.find(item => item.wine_id == wineId);
        if (!item) {
            console.error('[WineClubCart] updateQuantity: Item non trovato - wineId=', wineId);
            return;
        }
        
        console.log('[WineClubCart] updateQuantity: Item trovato - quantity=', item.quantity, 'stock=', item.stock_quantity);
        
        let quantity;
        if (newValue !== null) {
            quantity = parseInt(newValue);
        } else {
            quantity = parseInt(item.quantity) + change;
        }
        
        // Controlla i limiti
        const stockQty = item.stock_quantity !== null && item.stock_quantity !== undefined 
            ? parseInt(item.stock_quantity) 
            : 999;
        quantity = Math.max(1, Math.min(quantity, stockQty));
        
        console.log('[WineClubCart] updateQuantity: Quantità calcolata -', quantity, 'stockQty=', stockQty);
        
        // Se quantità è 0 o negativa, rimuovi
        if (quantity <= 0) {
            console.log('[WineClubCart] updateQuantity: Quantità <= 0, rimozione prodotto');
            this.confirmRemove(wineId);
            return;
        }
        
        // Aggiorna tramite API
        try {
            const requestData = {
                wine_id: wineId,
                quantity: quantity
            };
            console.log('[WineClubCart] updateQuantity: Invio richiesta PUT -', requestData);
            
            const response = await fetch(this.apiBase, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(requestData)
            });
            
            console.log('[WineClubCart] updateQuantity: Response status -', response.status);
            const result = await response.json();
            console.log('[WineClubCart] updateQuantity: Response data -', result);
            
            if (result.success) {
                console.log('[WineClubCart] updateQuantity: Successo, ricarico carrello');
                // Ricarica il carrello
                await this.loadCart();
                this.updateCartCount();
            } else {
                console.error('[WineClubCart] updateQuantity: Errore -', result.message);
                this.showError(result.message || 'Errore nell\'aggiornamento della quantità');
            }
    } catch (error) {
            console.error('[WineClubCart] updateQuantity: Exception -', error);
            console.error('[WineClubCart] updateQuantity: Stack trace -', error.stack);
            this.showError('Errore di connessione. Riprova.');
    }
}

    /**
     * Aggiunge un prodotto al carrello
     */
    async addToCart(wineId, quantity = 1) {
        console.log('[WineClubCart] addToCart: wineId=', wineId, 'quantity=', quantity);
        
        try {
            const requestData = {
                action: 'add',
                wine_id: wineId,
                quantity: quantity
            };
            
            console.log('[WineClubCart] addToCart: Invio richiesta POST -', requestData);
            
            const response = await fetch(this.apiBase, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(requestData)
            });
            
            console.log('[WineClubCart] addToCart: Response status -', response.status);
            const result = await response.json();
            console.log('[WineClubCart] addToCart: Response data -', result);
            
            if (result.success) {
                console.log('[WineClubCart] addToCart: Successo, ricarico carrello');
                // Ricarica il carrello
                await this.loadCart();
                this.updateCartCount();
            } else {
                console.error('[WineClubCart] addToCart: Errore -', result.message);
                this.showError(result.message || 'Errore nell\'aggiunta al carrello');
            }
        } catch (error) {
            console.error('[WineClubCart] addToCart: Exception -', error);
            console.error('[WineClubCart] addToCart: Stack trace -', error.stack);
            this.showError('Errore di connessione. Riprova.');
        }
    }
    
    /**
     * Conferma rimozione prodotto
     */
    confirmRemove(wineId) {
        this.currentRemoveId = wineId;
        const modal = document.getElementById('removeModal');
        if (modal) {
            modal.style.display = 'flex';
        }
    }
    
    /**
     * Rimuovi prodotto
     */
    async removeProduct() {
        const wineId = this.currentRemoveId;
        console.log('[WineClubCart] removeProduct: wineId=', wineId);
        if (!wineId) {
            console.error('[WineClubCart] removeProduct: wineId mancante');
            return;
        }
        
        try {
            const requestData = { wine_id: wineId };
            console.log('[WineClubCart] removeProduct: Invio richiesta DELETE -', requestData);
            
            const response = await fetch(this.apiBase, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(requestData)
            });
            
            console.log('[WineClubCart] removeProduct: Response status -', response.status);
            const result = await response.json();
            console.log('[WineClubCart] removeProduct: Response data -', result);
            
            if (result.success) {
                console.log('[WineClubCart] removeProduct: Successo, ricarico carrello');
                // Ricarica il carrello
                await this.loadCart();
                this.updateCartCount();
                this.closeRemoveModal();
                this.currentRemoveId = null;
            } else {
                console.error('[WineClubCart] removeProduct: Errore -', result.message);
                this.showError(result.message || 'Errore nella rimozione del prodotto');
            }
    } catch (error) {
            console.error('[WineClubCart] removeProduct: Exception -', error);
            console.error('[WineClubCart] removeProduct: Stack trace -', error.stack);
            this.showError('Errore di connessione. Riprova.');
    }
}

    /**
     * Chiudi modal rimozione
     */
    closeRemoveModal() {
        const modal = document.getElementById('removeModal');
        if (modal) {
            modal.style.display = 'none';
        }
        this.currentRemoveId = null;
    }
    
    /**
     * Svuota carrello
     */
    async clearCart() {
        console.log('[WineClubCart] clearCart: Inizio svuotamento carrello');
        if (!confirm('Sei sicuro di voler svuotare il carrello?')) {
            console.log('[WineClubCart] clearCart: Operazione annullata dall\'utente');
            return;
        }
        
        // Rimuovi tutti i prodotti uno per uno
        const items = [...(this.cartData?.items || [])];
        console.log('[WineClubCart] clearCart: Rimozione di', items.length, 'items');
        
        for (const item of items) {
            try {
                console.log('[WineClubCart] clearCart: Rimozione item - wine_id=', item.wine_id);
                const response = await fetch(this.apiBase, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        wine_id: item.wine_id
                    })
                });
                
                const result = await response.json();
                console.log('[WineClubCart] clearCart: Risultato rimozione - wine_id=', item.wine_id, 'success=', result.success);
    } catch (error) {
                console.error('[WineClubCart] clearCart: Errore nella rimozione - wine_id=', item.wine_id, 'error=', error);
    }
}

        console.log('[WineClubCart] clearCart: Svuotamento completato, ricarico carrello');
        // Ricarica il carrello
        await this.loadCart();
        this.updateCartCount();
    }
    
    /**
     * Aggiorna il riepilogo
     */
    updateSummary(summary) {
        console.log('[WineClubCart] updateSummary: summary=', summary);
        const subtotalEl = document.getElementById('summarySubtotal');
        const shippingEl = document.getElementById('summaryShipping');
        const totalEl = document.getElementById('summaryTotal');
        const checkoutBtn = document.getElementById('checkoutBtn');
        
        if (!summary) {
            console.warn('[WineClubCart] updateSummary: summary è nullo o undefined');
            return;
        }
        
        const subtotal = parseFloat(summary.subtotal || 0);
        const shippingCost = parseFloat(summary.shipping_cost || 0);
        const total = parseFloat(summary.total || 0);
        
        console.log('[WineClubCart] updateSummary: subtotal=', subtotal, 'shippingCost=', shippingCost, 'total=', total);
        
        if (subtotalEl) {
            subtotalEl.textContent = `€${subtotal.toFixed(2)}`;
        }
        
        if (shippingEl) {
            if (shippingCost === 0) {
                shippingEl.innerHTML = '<span style="color: var(--success, #27ae60);">Gratuita</span>';
            } else {
                shippingEl.textContent = `€${shippingCost.toFixed(2)}`;
            }
        }
        
        if (totalEl) {
            totalEl.textContent = `€${total.toFixed(2)}`;
        }
        
        // Abilita/disabilita checkout
        if (checkoutBtn) {
            const hasItems = this.cartData?.items && this.cartData.items.length > 0;
            checkoutBtn.disabled = !hasItems;
        }
    }

    /**
     * Procedi al checkout
     */
    proceedToCheckout() {
        if (!this.cartData || !this.cartData.items || this.cartData.items.length === 0) {
            this.showError('Il carrello è vuoto');
            return;
        }
        
        // Salva il paese selezionato per il checkout
        const shippingCountry = document.getElementById('shippingCountry');
        if (shippingCountry && shippingCountry.value) {
            localStorage.setItem('wineClubShippingCountry', shippingCountry.value);
        }
        
        window.location.href = this.checkoutUrl;
    }

    /**
     * Aggiorna contatore carrello globale
     */
    updateCartCount() {
        if (typeof updateWineClubCartCount === 'function') {
        updateWineClubCartCount();
    }
}

    /**
     * Mostra errore
     */
    showError(message) {
        // Crea notifica toast
    const notification = document.createElement('div');
        notification.className = 'cart-notification cart-notification-error';
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
            notification.classList.add('show');
        }, 10);
    
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
    }, 3000);
}

        /**
         * Escape HTML
         */
        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        /**
         * Apre il popup per visualizzare l'immagine ingrandita
         */
        openImageZoom(imageUrl, wineName) {
            const overlay = document.getElementById('imageZoomOverlay');
            const zoomedImage = document.getElementById('zoomedImage');
            
            if (overlay && zoomedImage) {
                zoomedImage.src = imageUrl;
                zoomedImage.alt = wineName || 'Immagine vino';
                overlay.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        }
        
        /**
         * Chiude il popup dell'immagine ingrandita
         */
        closeImageZoom() {
            const overlay = document.getElementById('imageZoomOverlay');
            if (overlay) {
                overlay.classList.remove('show');
                document.body.style.overflow = '';
            }
        }
    }
    
    // Inizializza quando il DOM è pronto
    let wineClubCart;
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof WineClubCart !== 'undefined') {
            wineClubCart = new WineClubCart();
            
            // Esponi globalmente per compatibilità
            window.wineClubCart = wineClubCart;
            window.closeRemoveModal = () => wineClubCart.closeRemoveModal();
            window.closeImageZoom = () => wineClubCart.closeImageZoom();
            
            // Chiudi popup immagine con ESC
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    wineClubCart.closeImageZoom();
                }
            });
            
            // Chiudi popup cliccando fuori
            const imageZoomOverlay = document.getElementById('imageZoomOverlay');
            if (imageZoomOverlay) {
                imageZoomOverlay.addEventListener('click', function(e) {
                    if (e.target === imageZoomOverlay || e.target.closest('.product-image-zoom-close')) {
                        wineClubCart.closeImageZoom();
                    }
                });
            }
        }
    });
}
