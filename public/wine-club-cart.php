<?php
/**
 * Wine Club Cart - Carrello Professionale
 * 
 * Pagina dedicata per visualizzare e gestire il carrello del Wine Club Shop
 * Completamente ricostruita da zero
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

// Se non è membro attivo, reindirizza al Wine Club Shop
if (!$is_wine_club_member) {
    header('Location: ' . BASE_URL . '/wine-club-shop.php');
    exit;
}

// Titolo della pagina
$page_title = 'Carrello Wine Club - ' . APP_NAME;

// Carica i modelli
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Ottieni vini casuali esclusi quelli nel carrello
$related_wines = [];
if ($is_wine_club_member && isset($current_user['id'])) {
    try {
        $related_wines = WineClubShopModel::getRandomWinesExcludingCart($current_user['id'], 3);
    } catch (Exception $e) {
        log_error('Errore nel caricamento vini correlati', [
            'error' => $e->getMessage(),
            'user_id' => $current_user['id'] ?? null
        ]);
    }
}

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Include CSS specifico per il carrello -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/wine-club-cart.css?v=<?php echo time(); ?>">

<!-- Carrello -->
<section class="wine-cart-section">
    <div class="cart-container">
        
        <!-- Header Carrello -->
        <div class="cart-header" style="margin-top: 130px;">
            <div class="cart-title" >
                <h1>Il tuo carrello</h1>
                <p class="cart-subtitle">Modifica le quantità o rimuovi i prodotti dal carrello</p>
            </div>
            <div class="cart-actions">
                <a href="<?php echo BASE_URL; ?>/wine-club-shop.php" class="btn-continue-shopping">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Continua lo shopping
                </a>
            </div>
        </div>
        
        <!-- Contenuto Carrello -->
        <div class="cart-content-wrapper">
            <!-- Lista Prodotti -->
            <div class="cart-items-section">
                <div id="cartItemsContainer">
                <!-- Gli elementi del carrello verranno caricati via JavaScript -->
                    <div class="cart-loading">
                        <div class="loading-spinner"></div>
                        <p>Caricamento carrello...</p>
                    </div>
                </div>
                
                <!-- Carrello Vuoto -->
                <div class="cart-empty" id="cartEmpty" style="display: none;">
                    <div class="empty-icon">
                        <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <circle cx="9" cy="21" r="1"></circle>
                            <circle cx="20" cy="21" r="1"></circle>
                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                        </svg>
                    </div>
                    <h2>Il tuo carrello è vuoto</h2>
                    <p>Inizia a esplorare la nostra selezione di vini riservati</p>
                    <a href="<?php echo BASE_URL; ?>/wine-club-shop.php" class="btn-primary">
                        Vai allo shop
                    </a>
                </div>
            </div>
            
            <!-- Riepilogo Ordine -->
            <aside class="cart-summary-section">
                <div class="cart-summary-card">
                    <div class="summary-header">
                        <h3>Riepilogo ordine</h3>
                    </div>
                    
                    <div class="summary-details">
                        <div class="summary-row">
                            <span class="summary-label">Subtotale</span>
                            <span class="summary-value" id="summarySubtotal">€0.00</span>
                        </div>
                        
                        <!-- Selezione Paese Spedizione -->
                        <div class="summary-row shipping-country-row">
                            <label class="summary-label" for="shippingCountry">Paese di spedizione</label>
                            <select id="shippingCountry" class="shipping-country-select">
                                <option value="">Caricamento...</option>
                            </select>
                        </div>
                        
                        <div class="summary-row">
                            <span class="summary-label">Spedizione</span>
                            <span class="summary-value" id="summaryShipping">Gratuita</span>
                        </div>
                        <div class="summary-row summary-total">
                            <span class="summary-label">Totale</span>
                            <span class="summary-value" id="summaryTotal">€0.00</span>
                    </div>
                </div>
                
                    <div class="summary-actions">
                        <button class="btn-checkout" id="checkoutBtn" disabled>
                        Procedi al checkout
                    </button>
                        <a href="<?php echo BASE_URL; ?>/wine-club-myorders.php" class="btn-recent-orders">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="8.5" cy="7" r="4"></circle>
                                <path d="M20 8v6M23 11h-6"></path>
                            </svg>
                            Ordini recenti
                        </a>
                        <a href="<?php echo BASE_URL; ?>/wine-club-shop.php" class="btn-back-to-shop">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M19 12H5M12 19l-7-7 7-7"/>
                            </svg>
                            Torna allo shop
                        </a>
                </div>
                
                    <div class="summary-info">
                        <div class="info-item">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 12l2 2 4-4"/>
                            <circle cx="12" cy="12" r="10"/>
                        </svg>
                        <span>Spedizione gratuita per ordini sopra €150</span>
                    </div>
                        <div class="info-item">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 12l2 2 4-4"/>
                            <circle cx="12" cy="12" r="10"/>
                        </svg>
                        <span>Consegna in 7-10 giorni lavorativi</span>
                    </div>
                        <div class="info-item">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 12l2 2 4-4"/>
                            <circle cx="12" cy="12" r="10"/>
                        </svg>
                        <span>Pagamento sicuro</span>
                    </div>
                </div>
            </div>
            </aside>
        </div>
    </div>
</section>

<!-- Modal Conferma Rimozione -->
<div class="modal-overlay" id="removeModal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Rimuovi prodotto</h3>
            <button class="modal-close" onclick="closeRemoveModal()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <div class="modal-body">
            <p>Sei sicuro di voler rimuovere questo prodotto dal carrello?</p>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeRemoveModal()">Annulla</button>
            <button class="btn-danger" id="confirmRemoveBtn">Rimuovi</button>
        </div>
    </div>
</div>

<!-- Overlay Immagine Ingrandita -->
<div id="imageZoomOverlay" class="product-image-zoom-overlay">
    <div class="product-image-zoom-content">
        <button class="product-image-zoom-close" onclick="closeImageZoom()" aria-label="Chiudi">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
        <img id="zoomedImage" src="" alt="Immagine ingrandita">
    </div>
</div>

<?php if (!empty($related_wines)): ?>
<!-- Sezione Ti potrebbe interessare anche -->
<section class="related-wines-section">
    <div class="cart-container">
        <div class="related-wines-header">
            <h2>Ti potrebbe interessare anche</h2>
            <a href="<?php echo BASE_URL; ?>/wine-club-shop.php" class="btn-view-more">
                Visualizza più
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M5 12h14M12 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
        
        <div class="related-wines-grid">
            <?php foreach ($related_wines as $wine): ?>
            <div class="wine-card-new" data-wine-id="<?php echo $wine['id']; ?>">
                <div class="wine-card-image-wrapper">
                    <?php if (!empty($wine['main_image']) && file_exists(BASEPATH . '/' . $wine['main_image'])): ?>
                    <img src="<?php echo BASE_URL . '/' . $wine['main_image']; ?>" 
                         alt="<?php echo htmlspecialchars($wine['name']); ?>" 
                         class="wine-card-image">
                    <?php else: ?>
                    <div class="wine-card-placeholder">
                        <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <path d="M12 2v20M2 12h20"/>
                        </svg>
                </div>
                    <?php endif; ?>
                    
                    <!-- Overlay con pulsanti hover -->
                    <div class="wine-card-overlay">
                        <a href="wine-detail.php?id=<?php echo $wine['id']; ?>" class="wine-card-btn wine-card-btn-discover">
                            Scopri di più
                        </a>
                        <button class="wine-card-btn wine-card-btn-cart" onclick="addRelatedWineToCart(<?php echo $wine['id']; ?>, event)" <?php echo ($wine['stock_quantity'] ?? 0) <= 0 ? 'disabled' : ''; ?>>
                            Aggiungi al carrello
                        </button>
                    </div>
                </div>
                
                <div class="wine-card-content">
                    <h3 class="wine-card-title"><?php echo htmlspecialchars($wine['name']); ?></h3>
                    
                    <?php if (!empty($wine['vigna']) || !empty($wine['vintage_year'])): ?>
                    <div class="wine-card-subtitle">
                        <?php if (!empty($wine['vigna'])): ?>
                        <span class="wine-card-vigna"><?php echo htmlspecialchars($wine['vigna']); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($wine['vigna']) && !empty($wine['vintage_year'])): ?>
                        <span class="wine-card-separator"> • </span>
                        <?php endif; ?>
                        <?php if (!empty($wine['vintage_year'])): ?>
                        <span class="wine-card-vintage"><?php echo (int)$wine['vintage_year']; ?></span>
                        <?php endif; ?>
                </div>
                    <?php endif; ?>
                    
                    <div class="wine-card-price">
                        <span class="wine-price-current">€<?php echo number_format($wine['member_price'], 2); ?></span>
                        <?php if (!empty($wine['original_price']) && $wine['original_price'] > $wine['member_price']): ?>
                        <span class="wine-price-original">€<?php echo number_format($wine['original_price'], 2); ?></span>
                        <?php endif; ?>
                </div>
                    <?php if (!empty($wine['limited_availability']) && $wine['limited_availability'] == 1): ?>
                    <div class="wine-card-limited-availability">Poca disponibilità</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Configurazione JavaScript -->
<script>
    // Configurazione globale per il carrello
    window.WINE_CLUB_CART_CONFIG = {
        apiBase: '<?php echo BASE_URL; ?>/public/api/wine-club-cart.php',
        baseUrl: '<?php echo BASE_URL; ?>',
        checkoutUrl: '<?php echo BASE_URL; ?>/wine-club-checkout.php'
    };
    
    // Funzione per aggiungere vino correlato al carrello
    function addRelatedWineToCart(wineId, event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        // Usa WineClubCart se disponibile (l'istanza viene creata alla fine del file JS)
        if (window.wineClubCart && typeof window.wineClubCart.addToCart === 'function') {
            window.wineClubCart.addToCart(wineId, 1);
        } else if (window.wineShop && typeof window.wineShop.addToCart === 'function') {
            window.wineShop.addToCart(wineId, 1);
    } else {
            // Fallback: chiamata API diretta
            fetch(window.WINE_CLUB_CART_CONFIG.apiBase, {
                method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                    action: 'add',
                    wine_id: wineId,
                    quantity: 1
            })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Ricarica il carrello dopo un breve delay per permettere al JS di caricarsi
                    setTimeout(() => {
                        if (window.wineClubCart && typeof window.wineClubCart.loadCart === 'function') {
                            window.wineClubCart.loadCart();
        }
                    }, 500);
                }
            })
            .catch(error => {
                console.error('Errore nell\'aggiunta al carrello:', error);
            });
    }
    }
</script>

<!-- Include JavaScript specifico per il carrello -->
<script src="<?php echo BASE_URL; ?>/public/js/wine-club-cart.js?v=<?php echo time(); ?>"></script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
