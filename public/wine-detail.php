<?php
/**
 * Wine Detail Page - Pagina dettaglio vino
 * 
 * Pagina dinamica dedicata al vino con specifiche, immagine, CTA e tasto torna indietro
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è autenticato
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Verifica se l'utente è iscritto al wine club e approvato
$is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';

// Carica i modelli
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Ottieni l'ID del vino dalla query string
$wine_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$wine_id) {
    header('Location: wine-club-shop.php');
    exit;
}

// Ottieni i dati del vino
$wine = null;
if ($is_wine_club_member) {
    try {
        $wine = WineClubShopModel::getShopProduct($wine_id);
    } catch (Exception $e) {
        error_log("Errore nel caricamento vino: " . $e->getMessage());
    }
}

// Se il vino non esiste o non è visibile, reindirizza
if (!$wine || !$wine['is_visible'] || !$wine['is_active']) {
    header('Location: wine-club-shop.php');
    exit;
}

// Titolo della pagina
$page_title = htmlspecialchars($wine['name']) . ' - Wine Club - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Include CSS specifico per lo shop -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/wine-club-shop.css">
<style>
/* Stili specifici per la pagina dettaglio */
.wine-detail-page {
    padding: 60px 0 100px;
    background: #fafafa;
    min-height: 80vh;
}

.wine-detail-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.wine-detail-back {
    margin-top: 100px;
    margin-bottom: 30px;
}

.btn-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background: transparent;
    border: 1px solid rgba(0, 0, 0, 0.1);
    border-radius: 8px;
    color: #1a1a1a;
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
    transition: all 0.2s ease;
}

.btn-back:hover {
    background: rgba(0, 0, 0, 0.03);
    border-color: rgba(0, 0, 0, 0.2);
}

.wine-detail-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    background: var(--white);
    border-radius: 16px;
    padding: 40px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.06);
}

.wine-detail-image-section {
    position: relative;
}

.wine-detail-image-wrapper {
    position: relative;
    width: 100%;
    min-height: 650px; /* Altezza minima aumentata di almeno 250px */
    background: #fafafa;
    border-radius: 12px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}

.wine-detail-image {
    position: relative;
    width: 70%;
    height: 70%;
    max-width: 70%;
    max-height: 70%;
    object-fit: contain;
}

.wine-detail-image-placeholder {
    position: relative;
    color: #ccc;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 70%;
    height: 70%;
}

.wine-detail-info {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.wine-detail-header {
    border-bottom: 1px solid rgba(0, 0, 0, 0.06);
    padding-bottom: 20px;
}

.wine-detail-title {
    font-size: 2rem;
    font-weight: 400;
    color: #1a1a1a;
    margin: 0 0 8px;
    font-family: serif;
    letter-spacing: -0.02em;
    line-height: 1.2;
}

.wine-detail-tipologia {
    font-size: 1rem;
    color: #666;
    margin-bottom: 12px;
    font-weight: 400;
}

.wine-detail-meta {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.wine-detail-vintage {
    background: #f5f5f5;
    color: #666;
    padding: 6px 12px;
    border-radius: 12px;
    font-size: 0.875rem;
    font-weight: 500;
}

.wine-detail-type {
    background: #f5f5f5;
    color: #666;
    padding: 6px 12px;
    border-radius: 12px;
    font-size: 0.875rem;
    font-weight: 500;
    text-transform: capitalize;
}

.wine-detail-rating {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 12px;
}

.wine-detail-stars {
    display: flex;
    gap: 2px;
    color: #ddd;
}

.wine-detail-star {
    width: 16px;
    height: 16px;
}

.wine-detail-star.filled {
    color: #fbbf24;
    fill: #fbbf24;
}

.wine-detail-reviews {
    font-size: 0.875rem;
    color: #999;
}

.wine-detail-description {
    line-height: 1.7;
    color: #666;
    font-size: 1rem;
}

.wine-detail-specs {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
    padding: 24px;
    background: #fafafa;
    border-radius: 12px;
}

.wine-detail-spec {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.wine-detail-spec-label {
    font-size: 0.75rem;
    color: #999;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 500;
}

.wine-detail-spec-value {
    font-size: 1rem;
    color: #1a1a1a;
    font-weight: 500;
}

.wine-detail-price-section {
    padding: 24px;
    background: #fafafa;
    border-radius: 12px;
    border: 1px solid rgba(0, 0, 0, 0.06);
}

.wine-detail-price-label {
    font-size: 0.75rem;
    color: #999;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
    font-weight: 500;
}

.wine-detail-price-container {
    display: flex;
    align-items: baseline;
    gap: 12px;
    margin-bottom: 24px;
}

.wine-detail-price-current {
    font-size: 2rem;
    font-weight: 600;
    color: #1a1a1a;
}

.wine-detail-price-original {
    font-size: 1.25rem;
    color: #999;
    text-decoration: line-through;
}

.wine-detail-actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.wine-detail-quantity {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
}

.wine-detail-quantity-label {
    font-size: 0.875rem;
    color: #666;
    font-weight: 500;
}

.wine-detail-quantity-selector {
    display: flex;
    align-items: center;
    border: 1px solid rgba(0, 0, 0, 0.1);
    border-radius: 8px;
    overflow: hidden;
}

.wine-detail-qty-btn {
    background: var(--white);
    border: none;
    padding: 10px 16px;
    cursor: pointer;
    transition: all 0.2s ease;
    color: #1a1a1a;
    font-size: 1rem;
}

.wine-detail-qty-btn:hover {
    background: #f5f5f5;
}

.wine-detail-qty-input {
    border: none;
    width: 60px;
    text-align: center;
    padding: 10px 5px;
    font-weight: 500;
    font-size: 1rem;
}

.wine-detail-add-cart {
    width: 100%;
    padding: 16px 24px;
    background: #1a1a1a;
    color: var(--white);
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.wine-detail-add-cart:hover {
    background: #2c2c2c;
}

.wine-detail-add-cart:disabled {
    background: #999;
    cursor: not-allowed;
    opacity: 0.6;
}

.wine-detail-stock {
    font-size: 0.875rem;
    color: #666;
    margin-top: 8px;
    text-align: center;
}

.wine-detail-stock.low {
    color: #e74c3c;
    font-weight: 500;
}

.wine-detail-stock.out {
    color: #e74c3c;
    font-weight: 600;
}

.wine-detail-limited-availability {
    font-size: 0.875rem;
    color: #f97316;
    font-weight: 500;
    margin-top: 8px;
    text-align: center;
}

@media (max-width: 968px) {
    .wine-detail-content {
        grid-template-columns: 1fr;
        gap: 40px;
        padding: 30px 20px;
    }
    
    .wine-detail-specs {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .wine-detail-title {
        font-size: 1.5rem;
    }
    
    .wine-detail-price-current {
        font-size: 1.5rem;
    }
}
</style>

<?php if (!$is_wine_club_member): ?>
<!-- Messaggio per non membri -->
<section class="wine-shop-guest">
    <div class="shop-container">
        <div class="guest-message">
            <div class="guest-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <circle cx="12" cy="16" r="1"></circle>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            <h2>Il nostro catalogo è riservato ai membri del Wine Club</h2>
            <p>Qui non troverai solo vini, ma storie, tempo, cura.<br>Per accedere alla selezione, iscriviti gratuitamente al Wine Club e scopri tutti i vantaggi dedicati.</p>
            <div class="guest-actions">
                <a href="wine-club.php" class="btn-primary">Scopri il Wine Club</a>
                <a href="wine-club.php" class="btn-secondary">Iscriviti gratuitamente</a>
            </div>
        </div>
    </div>
</section>
<?php else: ?>
<!-- Pagina dettaglio vino -->
<section class="wine-detail-page">
    <div class="wine-detail-container">
        <div class="wine-detail-back">
            <a href="wine-club-shop.php" class="btn-back" id="backToShop">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Torna indietro
            </a>
        </div>
        
        <div class="wine-detail-content">
            <!-- Immagine -->
            <div class="wine-detail-image-section">
                <div class="wine-detail-image-wrapper">
                    <?php if (!empty($wine['main_image']) && file_exists(BASEPATH . '/' . $wine['main_image'])): ?>
                    <img src="<?php echo BASE_URL . '/' . $wine['main_image']; ?>" 
                         alt="<?php echo htmlspecialchars($wine['name']); ?>" 
                         class="wine-detail-image">
                    <?php else: ?>
                    <div class="wine-detail-image-placeholder">
                        <svg width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <path d="M12 2v20M2 12h20"/>
                        </svg>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Informazioni -->
            <div class="wine-detail-info">
                <div class="wine-detail-header">
                    <h1 class="wine-detail-title"><?php echo htmlspecialchars($wine['name']); ?></h1>
                    <?php if (!empty($wine['tipologia'])): ?>
                    <div class="wine-detail-tipologia"><?php echo htmlspecialchars($wine['tipologia']); ?></div>
                    <?php endif; ?>
                    <div class="wine-detail-meta">
                        <?php if (!empty($wine['vintage_year'])): ?>
                        <span class="wine-detail-vintage"><?php echo $wine['vintage_year']; ?></span>
                        <?php endif; ?>
                        <?php if (!empty($wine['wine_type'])): ?>
                        <span class="wine-detail-type"><?php echo ucfirst($wine['wine_type']); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($wine['format'])): ?>
                        <span class="wine-detail-type"><?php echo htmlspecialchars($wine['format']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!empty($wine['description'])): ?>
                <div class="wine-detail-description">
                    <?php echo nl2br(htmlspecialchars($wine['description'])); ?>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($wine['short_description'])): ?>
                <div class="wine-detail-description">
                    <?php echo nl2br(htmlspecialchars($wine['short_description'])); ?>
                </div>
                <?php endif; ?>
                
                <!-- Specifiche -->
                <div class="wine-detail-specs">
                    <?php if (!empty($wine['wine_type'])): ?>
                    <div class="wine-detail-spec">
                        <span class="wine-detail-spec-label">Tipo Vino</span>
                        <span class="wine-detail-spec-value"><?php echo ucfirst($wine['wine_type']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($wine['vigna'])): ?>
                    <div class="wine-detail-spec">
                        <span class="wine-detail-spec-label">Vigna</span>
                        <span class="wine-detail-spec-value"><?php echo htmlspecialchars($wine['vigna']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($wine['vintage_year'])): ?>
                    <div class="wine-detail-spec">
                        <span class="wine-detail-spec-label">Annata</span>
                        <span class="wine-detail-spec-value"><?php echo $wine['vintage_year']; ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($wine['format'])): ?>
                    <div class="wine-detail-spec">
                        <span class="wine-detail-spec-label">Formato</span>
                        <span class="wine-detail-spec-value"><?php echo htmlspecialchars($wine['format']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($wine['sku'])): ?>
                    <div class="wine-detail-spec">
                        <span class="wine-detail-spec-label">SKU</span>
                        <span class="wine-detail-spec-value"><?php echo htmlspecialchars($wine['sku']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Prezzo e CTA -->
                <div class="wine-detail-price-section">
                    <div class="wine-detail-price-label">Prezzo riservato</div>
                    <div class="wine-detail-price-container">
                        <span class="wine-detail-price-current">€<?php echo number_format($wine['member_price'], 2); ?></span>
                        <?php if (!empty($wine['original_price']) && $wine['original_price'] > $wine['member_price']): ?>
                        <span class="wine-detail-price-original">€<?php echo number_format($wine['original_price'], 2); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($wine['limited_availability']) && $wine['limited_availability'] == 1): ?>
                    <div class="wine-detail-limited-availability">Poca disponibilità</div>
                    <?php endif; ?>
                    
                    <div class="wine-detail-actions">
                        <div class="wine-detail-quantity">
                            <span class="wine-detail-quantity-label">Quantità:</span>
                            <div class="wine-detail-quantity-selector">
                                <button class="wine-detail-qty-btn" onclick="changeWineDetailQuantity(-1)">-</button>
                                <input type="number" id="wineDetailQty" value="1" min="1" max="<?php echo $wine['stock_quantity']; ?>" class="wine-detail-qty-input">
                                <button class="wine-detail-qty-btn" onclick="changeWineDetailQuantity(1)">+</button>
                            </div>
                        </div>
                        <button class="wine-detail-add-cart" onclick="addWineToCart(<?php echo $wine['id']; ?>)" <?php echo $wine['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="m1 1 4 4 13 0 4-4"></path>
                            </svg>
                            <?php echo $wine['stock_quantity'] <= 0 ? 'Esaurito' : 'Aggiungi al carrello'; ?>
                        </button>
                        <div class="wine-detail-stock <?php echo $wine['stock_quantity'] <= 0 ? 'out' : ($wine['stock_quantity'] <= 5 ? 'low' : ''); ?>">
                            <?php if ($wine['stock_quantity'] <= 0): ?>
                                Esaurito
                            <?php elseif ($wine['stock_quantity'] <= 5): ?>
                                Solo <?php echo $wine['stock_quantity']; ?> disponibili
                            <?php else: ?>
                                Disponibile
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Gestione quantità
function changeWineDetailQuantity(change) {
    const input = document.getElementById('wineDetailQty');
    const currentValue = parseInt(input.value);
    const maxValue = parseInt(input.max);
    const newValue = Math.max(1, Math.min(maxValue, currentValue + change));
    input.value = newValue;
}

// Aggiungi al carrello dalla pagina dettaglio
async function addWineToCart(wineId) {
    const quantityInput = document.getElementById('wineDetailQty');
    const quantity = quantityInput ? parseInt(quantityInput.value) || 1 : 1;
    
    console.log('[addWineToCart] Aggiunta vino - wineId=', wineId, 'quantity=', quantity);
    
    try {
        const apiBase = (typeof BASE_URL !== 'undefined' ? BASE_URL : '') + '/public/api/wine-club-cart.php';
        console.log('[addWineToCart] Chiamata API -', apiBase);
        
        const response = await fetch(apiBase, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                wine_id: wineId,
                quantity: quantity
            })
        });
        
        console.log('[addWineToCart] Response status -', response.status);
        const result = await response.json();
        console.log('[addWineToCart] Response data -', result);
        
        if (result.success) {
            showCartNotification('Vino aggiunto al carrello');
            // Aggiorna il contatore del carrello
            await updateCartCount();
            if (typeof updateWineClubCartCount === 'function') {
                updateWineClubCartCount();
            }
            // Animazione icona carrello fluttuante
            animateFloatingCart();
        } else {
            showCartNotification(result.message || 'Errore nell\'aggiunta al carrello', 'error');
        }
    } catch (error) {
        console.error('[addWineToCart] Exception -', error);
        showCartNotification('Errore di connessione. Riprova.', 'error');
    }
}

// Animazione icona carrello fluttuante
function animateFloatingCart() {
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

// Aggiorna contatore carrello
async function updateCartCount() {
    try {
        const apiBase = (typeof BASE_URL !== 'undefined' ? BASE_URL : '') + '/public/api/wine-club-cart.php';
        const response = await fetch(apiBase);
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

// Mostra notifica
function showCartNotification(message) {
    // Crea un toast notification
    const toast = document.createElement('div');
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #1a1a1a;
        color: white;
        padding: 16px 24px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 10000;
        animation: slideIn 0.3s ease;
    `;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Gestione del pulsante "Torna indietro"
document.addEventListener('DOMContentLoaded', function() {
    const backButton = document.getElementById('backToShop');
    if (backButton) {
        backButton.addEventListener('click', function(e) {
            // Se c'è uno stato salvato, usa il link normale (lo stato verrà ripristinato)
            // Altrimenti usa history.back()
            const savedState = sessionStorage.getItem('wineShopState');
            if (!savedState) {
                // Se non c'è stato salvato, prova a tornare indietro nella history
                if (window.history.length > 1) {
                    e.preventDefault();
                    window.history.back();
                }
            }
            // Se c'è stato salvato, lascia che il link normale funzioni
        });
    }
    
    // Aggiorna contatore carrello all'avvio
    updateCartCount();
});

</script>
<style>
@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
@keyframes slideOut {
    from { transform: translateX(0); opacity: 1; }
    to { transform: translateX(100%); opacity: 0; }
}
</style>

<!-- Carrello flottante -->
<?php if ($is_wine_club_member): ?>
<div class="floating-cart" id="floatingCart">
    <a href="<?php echo BASE_URL; ?>/wine-club-cart.php" class="cart-toggle" id="floatingCartButton">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="9" cy="21" r="1"></circle>
            <circle cx="20" cy="21" r="1"></circle>
            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
        </svg>
        <span class="cart-count" id="cartCount">0</span>
    </a>
</div>
<?php endif; ?>

<?php endif; ?>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>

