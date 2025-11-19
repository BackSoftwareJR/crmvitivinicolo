<?php
/**
 * Wine Club Shop - E-commerce Riservato
 * 
 * Shop esclusivo per i membri del Wine Club
 * Vendita di bottiglie con prezzi riservati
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

// Verifica se l'utente è in attesa di approvazione
$is_pending_approval = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && (($current_user['wine_club_status'] ?? '') === '' || ($current_user['wine_club_status'] ?? '') === null);

// Verifica se l'utente è in pausa
$is_paused = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'sospeso';

// Carica i modelli
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Parametri di filtro
$filters = [
    'tipologia' => $_GET['tipologia'] ?? '',
    'vintage_year' => $_GET['vintage'] ?? '',
    'format' => $_GET['format'] ?? '',
    'price_min' => $_GET['price_min'] ?? '',
    'price_max' => $_GET['price_max'] ?? '',
    'search' => $_GET['search'] ?? '',
    'sort' => $_GET['sort'] ?? 'name_asc'
];

// Ottieni i vini filtrati se l'utente è membro attivo
$wines = [];
$categories = [];
$price_range = ['min' => 0, 'max' => 0];
$tipologie_list = [];
$formati_list = [];

if ($is_wine_club_member) {
    try {
        $wines = WineClubShopModel::getShopProducts($filters);
        
        // Ottieni le categorie e il range prezzi
        $db = db_connect();
        
        // Tipologie disponibili (campo tipologia)
        $tipologie_query = "SELECT DISTINCT tipologia FROM wine_club_shop_products WHERE is_active = 1 AND is_visible = 1 AND tipologia IS NOT NULL AND tipologia != '' ORDER BY tipologia ASC";
        $tipologie_result = $db->query($tipologie_query);
        $tipologie_list = [];
        while ($row = $tipologie_result->fetch_assoc()) {
            if (!empty($row['tipologia'])) {
                $tipologie_list[] = $row['tipologia'];
            }
        }
        
        // Formati disponibili (campo format)
        $formati_query = "SELECT DISTINCT format FROM wine_club_shop_products WHERE is_active = 1 AND is_visible = 1 AND format IS NOT NULL AND format != '' ORDER BY format ASC";
        $formati_result = $db->query($formati_query);
        $formati_list = [];
        while ($row = $formati_result->fetch_assoc()) {
            if (!empty($row['format'])) {
                $formati_list[] = $row['format'];
            }
        }
        
        // Categorie (annate disponibili)
        $vintages_query = "SELECT DISTINCT vintage_year FROM wine_club_shop_products WHERE is_active = 1 AND is_visible = 1 ORDER BY vintage_year DESC";
        $vintages_result = $db->query($vintages_query);
        $categories['vintages'] = [];
        while ($row = $vintages_result->fetch_assoc()) {
            $categories['vintages'][] = $row['vintage_year'];
        }
        
        // Range prezzi
        $price_query = "SELECT MIN(member_price) as min_price, MAX(member_price) as max_price FROM wine_club_shop_products WHERE is_active = 1 AND is_visible = 1";
        $price_result = $db->query($price_query);
        $price_data = $price_result->fetch_assoc();
        $price_range = [
            'min' => $price_data['min_price'] ?? 0,
            'max' => $price_data['max_price'] ?? 0
        ];
        
    } catch (Exception $e) {
        error_log("Errore nel caricamento prodotti shop: " . $e->getMessage());
        $wines = [];
        $categories = ['vintages' => []];
        $price_range = ['min' => 0, 'max' => 0];
        $tipologie_list = [];
        $formati_list = [];
    }
}

// Titolo della pagina
$page_title = 'Shop Riservato - Wine Club - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Include CSS specifico per lo shop -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/wine-club-shop.css?v=<?php echo time(); ?>">

<style>
/* Mobile hero adjustments - Wine Club Shop */
@media (max-width: 768px) {
    .wine-shop-hero {
        padding-top: 7rem !important;
        align-items: flex-start !important;
    }
    
    .wine-shop-hero .hero-content {
        margin-top: 1rem !important;
    }
    
    .wine-shop-hero .hero-title {
        margin-top: 0 !important;
    }
    
    .wine-shop-hero .hero-title h1 {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
    }
    
    .wine-shop-hero .hero-title h1 span {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
    }
    
    .wine-shop-hero .hero-description {
        font-size: 0.95rem !important;
        line-height: 1.5 !important;
        margin-top: 1.5rem !important;
    }
}

@media (max-width: 480px) {
    .wine-shop-hero .hero-title h1 {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
    }
    
    .wine-shop-hero .hero-title h1 span {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
    }
    
    .wine-shop-hero .hero-description {
        font-size: 0.85rem !important;
        line-height: 1.4 !important;
    }
}
</style>

<?php
?>

<!-- Wine Club Shop Hero Section -->
<section class="wine-shop-hero">
    <div class="hero-content">
        <div class="hero-title" style="margin-top: 40px;">
            <h1>
                <span data-text="La selezione riservata">La selezione riservata</span>
                <span data-text="del Wine Club">del Wine Club</span>
            </h1>
        </div>
        <div class="hero-description">
            <p>Un accesso diretto alla nostra gamma di vini, con condizioni riservate a chi ha scelto di entrare nel Wine Club.</p>
            <p>Qui trovi le nostre etichette principali, i formati disponibili e i dettagli per ogni annata.</p>
        </div>
        <?php if ($is_logged_in): ?>
        <div class="hero-cta" style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-top: 2rem; opacity: 0; transform: translateY(30px); animation: titleReveal 1.5s cubic-bezier(0.19, 1, 0.22, 1) 1s forwards;">
            <a href="#shop-section" class="hero-button shop-hero-btn" style="display: inline-block; padding: 1rem 2rem; background-color: rgba(255, 255, 255, 0.1); color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.3); font-size: 0.95rem; font-weight: 500; text-decoration: none; text-transform: uppercase; letter-spacing: 1px; transition: all 0.3s ease; backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);">
                Scopri lo shop
            </a>
            <a href="wine-club-myorders.php" class="hero-button shop-hero-btn" style="display: inline-block; padding: 1rem 2rem; background-color: rgba(255, 255, 255, 0.1); color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.3); font-size: 0.95rem; font-weight: 500; text-decoration: none; text-transform: uppercase; letter-spacing: 1px; transition: all 0.3s ease; backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);">
                I miei ordini
            </a>
        </div>
        <style>
        .shop-hero-btn:hover {
            background-color: rgba(255, 255, 255, 0.2) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.3) !important;
        }
        </style>
        <?php endif; ?>
    </div>
</section>

<!-- Modal Filtri Mobile -->
<div class="filters-modal" id="filtersModal" aria-hidden="true">
    <div class="filters-modal-backdrop" onclick="closeFiltersModal()"></div>
    <div class="filters-modal-panel" role="dialog" aria-modal="true">
        <div class="filters-modal-header">
            <h3>Filtri</h3>
            <button class="filters-modal-close" onclick="closeFiltersModal()" aria-label="Chiudi">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <div class="filters-modal-content">
            <div id="filtersFormClone"></div>
        </div>
        <div class="filters-modal-footer">
            <button class="btn-secondary" type="button" onclick="resetFilters()">Reset</button>
            <button class="btn-primary" type="button" onclick="submitFilters()">Applica filtri</button>
        </div>
    </div>
</div>

<?php if ($is_wine_club_member): ?>
<!-- Shop per membri attivi -->
<section id="shop-section" class="wine-shop">
    <div class="shop-container shop-with-sidebar">
        
        <!-- Filtri e ricerca (sidebar desktop) -->
        <aside class="filters-sidebar" id="shop-filters">
            <div class="filters-header">
                <h2>Filtri</h2>
            </div>
            
            <form class="filters-form" id="filtersForm" method="GET" onsubmit="return applyFilters(event);">
                <div class="filters-grid">
                    
                    <!-- Tipologia -->
                    <div class="filter-group">
                        <label for="tipologia">Tipologia</label>
                        <select id="tipologia" name="tipologia" onchange="applyFilters(event);">
                            <option value="">Tutte le tipologie</option>
                            <?php foreach ($tipologie_list as $tipologia): ?>
                            <option value="<?php echo htmlspecialchars($tipologia); ?>" <?php echo $filters['tipologia'] === $tipologia ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($tipologia); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Formato -->
                    <div class="filter-group">
                        <label for="format">Formato</label>
                        <select id="format" name="format" onchange="applyFilters(event);">
                            <option value="">Tutti i formati</option>
                            <?php foreach ($formati_list as $formato): ?>
                            <option value="<?php echo htmlspecialchars($formato); ?>" <?php echo $filters['format'] === $formato ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($formato); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="filters-actions">
                    <button type="button" class="btn-primary" onclick="applyFilters(event);">Applica filtri</button>
                    <button type="button" class="btn-secondary" onclick="resetFilters();">Reset</button>
                </div>
            </form>
        </aside>
        
        <!-- Risultati -->
        <div class="shop-results">
            <!-- Trigger filtri per mobile -->
            <div class="mobile-filters-trigger">
                <button class="btn-open-filters" type="button" onclick="openFiltersModal()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="4" y1="21" x2="4" y2="14"></line>
                        <line x1="12" y1="21" x2="12" y2="10"></line>
                        <line x1="20" y1="21" x2="20" y2="6"></line>
                    </svg>
                    Filtri
                </button>
            </div>
            <div class="results-header">
                <div class="results-count">
                    <p>Selezione riservata ai membri del Wine Club</p>
                </div>
            </div>
            
            <div id="winesContainer">
            <?php if (empty($wines)): ?>
            <div class="no-results">
                <div class="no-results-icon">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                </div>
                <h3>Nessun vino trovato</h3>
                <p>Prova a modificare i filtri di ricerca o contattaci per maggiori informazioni.</p>
                <button type="button" class="btn-primary" onclick="resetFilters();">Rimuovi filtri</button>
            </div>
            <?php else: ?>
            <div class="wines-grid" id="winesGrid">
                <?php foreach ($wines as $index => $wine): ?>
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
                            <button class="wine-card-btn wine-card-btn-cart" onclick="addToCart(<?php echo $wine['id']; ?>, event)" <?php echo $wine['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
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
                        
                        <!-- CTA per vista lista -->
                        <div class="wine-card-list-actions">
                            <a href="wine-detail.php?id=<?php echo $wine['id']; ?>" class="wine-card-list-btn wine-card-list-btn-discover">
                                Dettagli
                            </a>
                            <button class="wine-card-list-btn wine-card-list-btn-cart" onclick="addToCart(<?php echo $wine['id']; ?>, event)" <?php echo $wine['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                                Aggiungi al carrello
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Carrello flottante -->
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

<!-- Sidebar carrello -->
<div class="cart-sidebar" id="cartSidebar">
    <div class="cart-header">
        <h3>Il tuo carrello</h3>
        <button class="cart-close" onclick="toggleCart()">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    </div>
    <div class="cart-content" id="cartContent">
        <!-- Contenuto dinamico del carrello -->
    </div>
    <div class="cart-footer">
        <div class="cart-total">
            <span>Totale: <strong id="cartTotal">€0.00</strong></span>
        </div>
        <button class="btn-checkout" onclick="proceedToCheckout()">
            Procedi al checkout
        </button>
    </div>
</div>

<?php elseif ($is_pending_approval): ?>
<!-- Contenuto per utenti in attesa di approvazione -->
<section class="wine-shop-pending">
    <div class="shop-container">
        <div class="pending-message">
            <div class="pending-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12,6 12,12 16,14"></polyline>
                </svg>
            </div>
            <h2>La tua richiesta è in fase di valutazione</h2>
            <p>Grazie per esserti iscritto al Wine Club! Stiamo prendendo in carico la tua registrazione.<br>Entro 48 ore potrai accedere al nostro shop riservato con condizioni esclusive.</p>
            <div class="pending-actions">
                <a href="wine-club.php" class="btn-primary">Torna al Wine Club</a>
            </div>
        </div>
    </div>
</section>

<?php elseif ($is_paused): ?>
<!-- Contenuto per utenti in pausa -->
<section class="wine-shop-paused">
    <div class="shop-container">
        <div class="paused-message">
            <div class="paused-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="6" y="4" width="4" height="16"></rect>
                    <rect x="14" y="4" width="4" height="16"></rect>
                </svg>
            </div>
            <h2>Il tuo account è stato sospeso</h2>
            <p>Il tuo accesso al Wine Club è stato temporaneamente sospeso.<br>Contattaci tramite la pagina contatti per maggiori informazioni.</p>
            <div class="paused-actions">
                <a href="contact.php" class="btn-primary">Contattaci</a>
            </div>
        </div>
    </div>
</section>

<?php else: ?>
<!-- Contenuto per non iscritti -->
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
<?php endif; ?>

<script>
// Carrello e funzionalità shop
let cart = JSON.parse(localStorage.getItem('wineClubCart') || '[]');

// Aggiorna il contatore del carrello
function updateCartCount() {
    // Usa la funzione globale se disponibile
    if (typeof updateWineClubCartCount === 'function') {
        updateWineClubCartCount();
    } else {
        // Fallback per compatibilità
        const count = cart.reduce((total, item) => total + item.quantity, 0);
        const cartCountElement = document.getElementById('cartCount');
        if (cartCountElement) {
            cartCountElement.textContent = count;
        }
    }
}

// Cambia quantità
function changeQuantity(wineId, change) {
    const input = document.getElementById('qty_' + wineId);
    const currentValue = parseInt(input.value);
    const newValue = Math.max(1, currentValue + change);
    input.value = newValue;
}

// Aggiungi al carrello
function addToCart(wineId, event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    
    // Cerca l'input quantità, se non esiste usa 1 come default
    const quantityInput = document.getElementById('qty_' + wineId);
    const quantity = quantityInput ? parseInt(quantityInput.value) || 1 : 1;
    
    // Usa wineShop se disponibile (chiama l'API)
    if (window.wineShop && typeof window.wineShop.addToCart === 'function') {
        window.wineShop.addToCart(wineId, quantity);
    } else if (typeof addToWineClubCart === 'function') {
        // Fallback: usa la funzione globale del carrello Wine Club (localStorage)
        addToWineClubCart(wineId, quantity);
    } else {
        // Fallback per compatibilità (localStorage locale)
        const existingItem = cart.find(item => item.wine_id === wineId);
        
        if (existingItem) {
            existingItem.quantity += quantity;
        } else {
            cart.push({
                wine_id: wineId,
                quantity: quantity
            });
        }
        
        localStorage.setItem('wineClubCart', JSON.stringify(cart));
        updateCartCount();
        showCartNotification('Vino aggiunto al carrello');
    }
}

// Mostra notifica
function showCartNotification(message) {
    // Implementa notifica toast
    console.log(message);
}

// Toggle carrello
function toggleCart() {
    const sidebar = document.getElementById('cartSidebar');
    if (sidebar) {
        const isActive = sidebar.classList.contains('active');
        sidebar.classList.toggle('active');
        
        // Se si apre la sidebar e wineShop è disponibile, carica il contenuto del carrello
        if (!isActive && window.wineShop && typeof window.wineShop.loadCartContent === 'function') {
            window.wineShop.loadCartContent();
        }
    }
}

// Toggle filtri
function toggleFilters() {
    const form = document.getElementById('filtersForm');
    form.classList.toggle('active');
}

// Modal Filtri Mobile
function openFiltersModal() {
    const modal = document.getElementById('filtersModal');
    const cloneContainer = document.getElementById('filtersFormClone');
    const form = document.getElementById('filtersForm');
    cloneContainer.innerHTML = '';
    const cloned = form.cloneNode(true);
    cloned.id = 'filtersFormMobile';
    cloneContainer.appendChild(cloned);
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeFiltersModal() {
    const modal = document.getElementById('filtersModal');
    modal.classList.remove('open');
    document.body.style.overflow = '';
}

// Applica filtri via AJAX
function applyFilters(event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    
    // Salva la posizione di scroll corrente
    const scrollPosition = window.pageYOffset || document.documentElement.scrollTop;
    
    // Ottieni i valori dei filtri
    const tipologia = document.getElementById('tipologia')?.value || '';
    const format = document.getElementById('format')?.value || '';
    
    // Salva i filtri in localStorage
    const filters = { tipologia, format };
    localStorage.setItem('wineClubShopFilters', JSON.stringify(filters));
    
    // Costruisci i parametri URL
    const params = new URLSearchParams();
    if (tipologia) params.append('tipologia', tipologia);
    if (format) params.append('format', format);
    
    // Aggiorna l'URL senza ricaricare la pagina
    const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
    window.history.pushState({}, '', newUrl);
    
    // Mostra loading
    showLoading();
    
    // Carica i prodotti via AJAX
    fetch('<?php echo BASE_URL; ?>/public/api/wine-club-products.php?' + params.toString())
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                updateWinesGrid(data.products);
                updateResultsCount(data.count);
                // Ripristina la posizione di scroll
                window.scrollTo({ top: scrollPosition, behavior: 'auto' });
            } else {
                console.error('Errore nel caricamento prodotti:', data.error);
                showError('Errore nel caricamento dei prodotti');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Errore nella richiesta:', error);
            showError('Errore nella richiesta');
        });
}

function submitFilters() {
    const mobileForm = document.getElementById('filtersFormMobile');
    if (mobileForm) {
        // Applica i filtri dal form mobile
        const tipologia = mobileForm.querySelector('[name="tipologia"]')?.value || '';
        const format = mobileForm.querySelector('[name="format"]')?.value || '';
        
        // Aggiorna i valori nel form principale
        if (document.getElementById('tipologia')) {
            document.getElementById('tipologia').value = tipologia;
        }
        if (document.getElementById('format')) {
            document.getElementById('format').value = format;
        }
        
        // Applica i filtri
        applyFilters();
        closeFiltersModal();
    }
}

function resetFilters() {
    // Reset filtri
    if (document.getElementById('tipologia')) {
        document.getElementById('tipologia').value = '';
    }
    if (document.getElementById('format')) {
        document.getElementById('format').value = '';
    }
    
    // Rimuovi filtri da localStorage
    localStorage.removeItem('wineClubShopFilters');
    
    // Aggiorna URL
    window.history.pushState({}, '', 'wine-club-shop.php');
    
    // Carica tutti i prodotti
    applyFilters();
}

// Aggiorna la griglia dei vini
function updateWinesGrid(products) {
    const container = document.getElementById('winesContainer');
    if (!container) return;
    
    if (products.length === 0) {
        container.innerHTML = `
            <div class="no-results">
                <div class="no-results-icon">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                </div>
                <h3>Nessun vino trovato</h3>
                <p>Prova a modificare i filtri di ricerca o contattaci per maggiori informazioni.</p>
                <button type="button" class="btn-primary" onclick="resetFilters();">Rimuovi filtri</button>
            </div>
        `;
        return;
    }
    
    const baseUrl = '<?php echo BASE_URL; ?>';
    let html = '<div class="wines-grid" id="winesGrid">';
    
    products.forEach(wine => {
        const imageUrl = wine.main_image && wine.main_image.trim() ? baseUrl + '/' + wine.main_image : '';
        const hasImage = imageUrl && imageUrl.trim();
        
        html += `
            <div class="wine-card-new" data-wine-id="${wine.id}">
                <div class="wine-card-image-wrapper">
                    ${hasImage ? `
                    <img src="${imageUrl}" alt="${escapeHtml(wine.name)}" class="wine-card-image">
                    ` : `
                    <div class="wine-card-placeholder">
                        <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <path d="M12 2v20M2 12h20"/>
                        </svg>
                    </div>
                    `}
                    <div class="wine-card-overlay">
                        <a href="wine-detail.php?id=${wine.id}" class="wine-card-btn wine-card-btn-discover">
                            Scopri di più
                        </a>
                        <button class="wine-card-btn wine-card-btn-cart" onclick="addToCart(${wine.id}, event)" ${wine.stock_quantity <= 0 ? 'disabled' : ''}>
                            Aggiungi al carrello
                        </button>
                    </div>
                </div>
                <div class="wine-card-content">
                    <h3 class="wine-card-title">${escapeHtml(wine.name)}</h3>
                    ${(wine.vigna || wine.vintage_year) ? `
                    <div class="wine-card-subtitle">
                        ${wine.vigna ? `<span class="wine-card-vigna">${escapeHtml(wine.vigna)}</span>` : ''}
                        ${wine.vigna && wine.vintage_year ? '<span class="wine-card-separator"> • </span>' : ''}
                        ${wine.vintage_year ? `<span class="wine-card-vintage">${wine.vintage_year}</span>` : ''}
                    </div>
                    ` : ''}
                    <div class="wine-card-price">
                        <span class="wine-price-current">€${parseFloat(wine.member_price).toFixed(2)}</span>
                        ${wine.original_price && wine.original_price > wine.member_price ? `
                        <span class="wine-price-original">€${parseFloat(wine.original_price).toFixed(2)}</span>
                        ` : ''}
                    </div>
                    ${wine.limited_availability ? '<div class="wine-card-limited-availability">Poca disponibilità</div>' : ''}
                    <div class="wine-card-list-actions">
                        <a href="wine-detail.php?id=${wine.id}" class="wine-card-list-btn wine-card-list-btn-discover">
                            Dettagli
                        </a>
                        <button class="wine-card-list-btn wine-card-list-btn-cart" onclick="addToCart(${wine.id}, event)" ${wine.stock_quantity <= 0 ? 'disabled' : ''}>
                            Aggiungi al carrello
                        </button>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    container.innerHTML = html;
}

// Aggiorna il conteggio dei risultati (rimosso - non più necessario)
function updateResultsCount(count) {
    // Funzione mantenuta per compatibilità ma non fa nulla
}

// Mostra loading
function showLoading() {
    const container = document.getElementById('winesContainer');
    if (container) {
        container.style.opacity = '0.5';
        container.style.pointerEvents = 'none';
    }
}

// Nascondi loading
function hideLoading() {
    const container = document.getElementById('winesContainer');
    if (container) {
        container.style.opacity = '1';
        container.style.pointerEvents = 'auto';
    }
}

// Mostra errore
function showError(message) {
    console.error(message);
    // Puoi aggiungere una notifica visiva qui
}

// Escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
// Toggle vista rimosso - solo vista a card disponibile

// Procedi al checkout
function proceedToCheckout() {
    if (cart.length === 0) {
        alert('Il carrello è vuoto');
        return;
    }
    
    // Reindirizza al checkout
    window.location.href = 'wine-club-checkout.php';
}

// Salva lo stato della pagina prima di andare al dettaglio
function saveShopState() {
    const urlParams = new URLSearchParams(window.location.search);
    const state = {
        scrollPosition: window.pageYOffset || document.documentElement.scrollTop,
        url: window.location.href,
        filters: {
            tipologia: urlParams.get('tipologia') || document.querySelector('[name="tipologia"]')?.value || '',
            format: urlParams.get('format') || document.querySelector('[name="format"]')?.value || '',
            search: urlParams.get('search') || document.querySelector('[name="search"]')?.value || ''
        }
    };
    sessionStorage.setItem('wineShopState', JSON.stringify(state));
}

// Ripristina lo stato della pagina
function restoreShopState() {
    const savedState = sessionStorage.getItem('wineShopState');
    if (!savedState) return;
    
    try {
        const state = JSON.parse(savedState);
        
        // Ripristina l'URL se diverso (per mantenere i filtri)
        const currentUrl = new URL(window.location.href);
        const savedUrl = state.url ? new URL(state.url) : null;
        
        if (savedUrl && savedUrl.search !== currentUrl.search) {
            // Se l'URL salvato ha parametri diversi, ripristinali
            const savedParams = new URLSearchParams(savedUrl.search);
            const currentParams = new URLSearchParams(currentUrl.search);
            
            let needsReload = false;
            savedParams.forEach((value, key) => {
                if (currentParams.get(key) !== value) {
                    currentParams.set(key, value);
                    needsReload = true;
                }
            });
            
            if (needsReload) {
                window.location.href = currentUrl.pathname + '?' + currentParams.toString();
                return; // La pagina si ricaricherà, lo stato verrà ripristinato dopo
            }
        }
        
        // Ripristina i filtri nei form
        if (state.filters) {
            setTimeout(() => {
                if (state.filters.tipologia && document.querySelector('[name="tipologia"]')) {
                    document.querySelector('[name="tipologia"]').value = state.filters.tipologia;
                }
                if (state.filters.format && document.querySelector('[name="format"]')) {
                    document.querySelector('[name="format"]').value = state.filters.format;
                }
                if (state.filters.search && document.querySelector('[name="search"]')) {
                    document.querySelector('[name="search"]').value = state.filters.search;
                }
            }, 50);
        }
        
        // Ripristina lo scroll position dopo un delay per permettere il rendering completo
        setTimeout(() => {
            if (state.scrollPosition) {
                window.scrollTo({
                    top: state.scrollPosition,
                    behavior: 'auto'
                });
            }
        }, 200);
        
        // Rimuovi lo stato salvato dopo il ripristino
        setTimeout(() => {
            sessionStorage.removeItem('wineShopState');
        }, 1000);
    } catch (e) {
        console.error('Errore nel ripristino dello stato:', e);
    }
}

// Aggiungi event listener ai link del dettaglio
document.addEventListener('DOMContentLoaded', function() {
    // Salva lo stato quando si clicca su un link al dettaglio
    const detailLinks = document.querySelectorAll('a[href*="wine-detail.php"]');
    detailLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            saveShopState();
        });
    });
    
    // Ripristina lo stato se si torna indietro dalla pagina dettaglio
    const savedState = sessionStorage.getItem('wineShopState');
    if (savedState) {
        restoreShopState();
    }
});

// Inizializza
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    
    // Ripristina i filtri da localStorage
    const savedFilters = localStorage.getItem('wineClubShopFilters');
    if (savedFilters) {
        try {
            const filters = JSON.parse(savedFilters);
            if (filters.tipologia && document.getElementById('tipologia')) {
                document.getElementById('tipologia').value = filters.tipologia;
            }
            if (filters.format && document.getElementById('format')) {
                document.getElementById('format').value = filters.format;
            }
        } catch (e) {
            console.error('Errore nel ripristino dei filtri:', e);
        }
    }
    
    // Animazioni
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
});
</script>

<!-- Include JavaScript specifico per lo shop -->
<script src="<?php echo BASE_URL; ?>/public/js/wine-club-shop.js"></script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
