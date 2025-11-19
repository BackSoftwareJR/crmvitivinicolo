<?php
/**
 * Wine Club - Collezione Vini
 * 
 * Pagina dedicata alla collezione esclusiva del Wine Club
 * Accesso riservato ai membri attivi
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

// Carica i modelli per la collezione vini
require_once BASEPATH . '/admin/models/WineCollectionModel.php';
require_once BASEPATH . '/admin/models/WineGroupModel.php';

// Ottieni i vini disponibili per l'utente se è membro attivo
$user_wines = [];
if ($is_wine_club_member) {
    $user_wines = WineCollectionModel::getWinesForUser($current_user['id']);
}

// Titolo della pagina
$page_title = 'Collezione Vini - Wine Club - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<style>
/* Mobile hero adjustments - Wine Club Collection */
@media (max-width: 768px) {
    .hero .hero-title h1 {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
    }
    
    .hero .hero-title h1 span {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
    }
    
    .hero .hero-description {
        font-size: 0.95rem !important;
        line-height: 1.5 !important;
    }
}

@media (max-width: 480px) {
    .hero .hero-title h1 {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
    }
    
    .hero .hero-title h1 span {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
    }
    
    .hero .hero-description {
        font-size: 0.85rem !important;
        line-height: 1.4 !important;
    }
}
</style>

<!-- Wine Club Collection Hero Section -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-title">
            <h1>
                <span data-text="La nostra collezione.">La nostra collezione.</span>
                <span data-text="Bottiglie che attraversano il tempo.">Bottiglie che attraversano il tempo.</span>
            </h1>
        </div>
        <div class="hero-description">
            <p>Alcuni vini non si ripetono.<br>Riserve, annate storiche e formati speciali raccontano passaggi precisi della nostra storia.</p>
        </div>
        <?php if ($is_logged_in): ?>
        <div class="hero-cta" style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-top: 2rem; opacity: 0; transform: translateY(30px); animation: titleReveal 1.5s cubic-bezier(0.19, 1, 0.22, 1) 1s forwards;">
            <a href="wine-club-collection-orders.php" class="hero-button collection-hero-btn" style="display: inline-block; padding: 1rem 2rem; background-color: rgba(255, 255, 255, 0.1); color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.3); font-size: 0.95rem; font-weight: 500; text-decoration: none; text-transform: uppercase; letter-spacing: 1px; transition: all 0.3s ease; backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);">
                I miei ordini
            </a>
        </div>
        <style>
        .collection-hero-btn:hover {
            background-color: rgba(255, 255, 255, 0.2) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.3) !important;
        }
        </style>
        <?php endif; ?>
    </div>
</section>

<?php if ($is_wine_club_member): ?>
<!-- Collezione per membri attivi -->
<section id="collection-section" class="wine-collection">
    <div class="collection-container">
        <div class="collection-intro">
            <div class="intro-text">
                <p>Questa selezione è riservata ai membri del Wine Club, con disponibilità limitate e scelte curate con attenzione.</p>
                <p>È il luogo dove conserviamo ciò che consideriamo più prezioso.</p>
            </div>
        </div>

        <!-- Sezione vini in evidenza -->
        <div class="featured-wines">
            <h2>La nostra collezione esclusiva</h2>
            <?php if (empty($user_wines)): ?>
            <div class="text-center py-12">
                <div class="wine-bottle-icon mb-6">
                    <i class="fas fa-wine-bottle text-6xl text-gray-300"></i>
                </div>
                <h3 class="text-xl font-medium text-gray-600 mb-2">Collezione in aggiornamento</h3>
                <p class="text-gray-500">Stiamo preparando una selezione speciale per te. Torna presto per scoprire i nostri vini esclusivi.</p>
            </div>
            <?php else: ?>
            <div class="wines-grid">
                <?php foreach ($user_wines as $index => $wine): ?>
                <div class="wine-card featured premium-card" data-aos="fade-up" data-aos-delay="<?php echo ($index + 1) * 100; ?>">
                    <!-- Premium Badge con Stelle -->
                    <div class="premium-badge">
                        <span class="premium-stars">★★★★★</span>
                    </div>
                    
                    <!-- Header con Annata -->
                    <div class="wine-card-header">
                        <div class="vintage-year"><?php echo htmlspecialchars($wine['vintage']); ?></div>
                        <h3 class="wine-card-title"><?php echo htmlspecialchars($wine['name']); ?></h3>
                    </div>
                    
                    <div class="wine-content">
                        <p class="wine-description"><?php echo htmlspecialchars($wine['description']); ?></p>
                        <div class="wine-details">
                            <span class="detail-item">Formato: <?php echo htmlspecialchars($wine['format']); ?></span>
                        </div>
                        <?php if (!empty($wine['characteristics'])): ?>
                        <div class="wine-characteristics">
                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($wine['characteristics']); ?></p>
                        </div>
                        <?php endif; ?>
                        <div class="wine-price">
                            <span class="price-label">Prezzo riservato:</span>
                            <span class="price-amount">€<?php echo number_format($wine['member_price'], 2); ?></span>
                        </div>
                        <button class="wine-btn primary" onclick="openPurchaseModal(<?php echo $wine['id']; ?>, '<?php echo htmlspecialchars($wine['name']); ?>', <?php echo $wine['member_price']; ?>, <?php echo $wine['available_bottles']; ?>, '<?php echo htmlspecialchars($wine['vintage']); ?>', '<?php echo htmlspecialchars($wine['format']); ?>', '<?php echo !empty($wine['image_path']) ? BASE_URL . '/' . $wine['image_path'] : ''; ?>')">
                            Richiedi
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>


        <!-- Link ai miei acquisti -->
        <div class="collection-cta">
            <div class="cta-content">
                <h2>I Miei Acquisti</h2>
                <p>Visualizza lo stato dei tuoi ordini dalla collezione esclusiva</p>
                <a href="wine-club-collection-orders.php" class="cta-button">I MIEI ACQUISTI</a>
            </div>
        </div>
    </div>
</section>

<?php elseif ($is_pending_approval): ?>
<!-- Contenuto per utenti in attesa di approvazione -->
<section class="wine-collection-pending">
    <div class="collection-container">
        <div class="pending-message">
            <div class="pending-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12,6 12,12 16,14"></polyline>
                </svg>
            </div>
            <h2>La tua richiesta è in fase di valutazione</h2>
            <p>Grazie per esserti iscritto al Wine Club! Stiamo prendendo in carico la tua registrazione.<br>Entro 48 ore potrai accedere alla nostra collezione esclusiva di vini.</p>
            <div class="pending-actions">
                <a href="wine-club.php" class="pending-btn">Torna al Wine Club</a>
            </div>
        </div>
    </div>
</section>

<?php elseif ($is_paused): ?>
<!-- Contenuto per utenti in pausa -->
<section class="wine-collection-paused">
    <div class="collection-container">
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
                <a href="contact.php" class="paused-btn">Contattaci</a>
            </div>
        </div>
    </div>
</section>

<?php else: ?>
<!-- Contenuto per non iscritti -->
<section class="wine-collection-guest">
    <div class="collection-container">
        <div class="collection-intro">
            <div class="access-message">
                <div class="access-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <circle cx="12" cy="16" r="1"></circle>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>
                <div class="access-text">
                    <h3>Accesso riservato</h3>
                    <p>L'accesso a queste collezioni è riservato ai membri attivi del Wine Club.<br>La disponibilità è limitata, aggiornata in tempo reale. Una volta esaurite, molte di queste bottiglie non verranno più riproposte.</p>
                </div>
            </div>
        </div>
        <div class="guest-actions" style="text-align:center;margin-top:3rem;">
            <a href="wine-club.php" class="guest-btn primary">ENTRA NEL WINE CLUB</a>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
// Animazioni e interazioni
document.addEventListener('DOMContentLoaded', function() {
    // Animazione delle carte vino al hover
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
    
    // Animazione dei pulsanti
    const buttons = document.querySelectorAll('.wine-btn, .cta-button, .guest-btn, .pending-btn, .paused-btn');
    buttons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.05)';
            this.style.transition = 'transform 0.2s ease';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
});

// Variabili globali per il modal
let currentWineData = null;

// Funzione per aprire il modal di acquisto
function openPurchaseModal(wineId, wineName, price, availableBottles, vintage, format, imageUrl) {
    if (availableBottles <= 0) {
        alert('Questo vino non è più disponibile');
        return;
    }
    
    currentWineData = {
        wineId: wineId,
        wineName: wineName,
        price: price,
        availableBottles: availableBottles,
        vintage: vintage,
        format: format,
        imageUrl: imageUrl,
        quantity: 1
    };
    
    updatePurchaseModal();
    document.getElementById('purchaseModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

// Funzione per chiudere il modal
function closePurchaseModal() {
    document.getElementById('purchaseModal').style.display = 'none';
    document.body.style.overflow = '';
    currentWineData = null;
}

// Funzione per aggiornare il modal
function updatePurchaseModal() {
    if (!currentWineData) return;
    
    const data = currentWineData;
    const total = data.price * data.quantity;
    
    // Aggiorna contenuto modal
    document.getElementById('modalWineName').textContent = data.wineName;
    document.getElementById('modalWineDetails').textContent = data.vintage + ' - ' + data.format;
    document.getElementById('modalWinePrice').textContent = '€' + data.price.toFixed(2);
    document.getElementById('modalQuantity').value = data.quantity;
    document.getElementById('modalQuantity').max = data.availableBottles;
    document.getElementById('modalAvailable').textContent = data.availableBottles + ' bottiglie disponibili';
    document.getElementById('modalTotal').textContent = '€' + total.toFixed(2);
}

// Funzione per modificare la quantità
function changeQuantity(delta) {
    if (!currentWineData) return;
    
    const newQuantity = currentWineData.quantity + delta;
    
    if (newQuantity < 1) {
        return;
    }
    
    if (newQuantity > currentWineData.availableBottles) {
        alert('Quantità non disponibile. Disponibili: ' + currentWineData.availableBottles + ' bottiglie');
        return;
    }
    
    currentWineData.quantity = newQuantity;
    updatePurchaseModal();
}

// Funzione per aggiornare quantità da input
function updateQuantity() {
    if (!currentWineData) return;
    
    const input = document.getElementById('modalQuantity');
    const newQuantity = parseInt(input.value) || 1;
    
    if (newQuantity < 1) {
        currentWineData.quantity = 1;
    } else if (newQuantity > currentWineData.availableBottles) {
        alert('Quantità non disponibile. Disponibili: ' + currentWineData.availableBottles + ' bottiglie');
        currentWineData.quantity = currentWineData.availableBottles;
    } else {
        currentWineData.quantity = newQuantity;
    }
    
    updatePurchaseModal();
}

// Funzione per procedere al pagamento
function proceedToPayment() {
    if (!currentWineData) return;
    
    const customerNotes = document.getElementById('modalCustomerNotes').value.trim() || null;
    
    // Mostra loading
    const loadingOverlay = document.createElement('div');
    loadingOverlay.id = 'paymentLoading';
    loadingOverlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:10000;display:flex;align-items:center;justify-content:center;color:white;font-size:18px;';
    loadingOverlay.innerHTML = '<div style="text-align:center;"><i class="fas fa-spinner fa-spin" style="font-size:2rem;margin-bottom:1rem;"></i><div>Preparazione pagamento...</div></div>';
    document.body.appendChild(loadingOverlay);
    
    // Crea checkout session
    fetch('/public/api/create-collection-checkout-session.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            wine_id: currentWineData.wineId,
            quantity: currentWineData.quantity,
            shipping_address: {
                street: '',
                city: '',
                postal_code: '',
                country: 'Italia'
            },
            customer_notes: customerNotes
        })
    })
    .then(response => response.json())
    .then(data => {
        const loadingEl = document.getElementById('paymentLoading');
        if (loadingEl) {
            document.body.removeChild(loadingEl);
        }
        
        if (data.success) {
            // Chiudi modal e reindirizza a Stripe Checkout
            closePurchaseModal();
            window.location.href = data.checkout_url;
        } else {
            alert('Errore: ' + (data.error || 'Errore sconosciuto'));
        }
    })
    .catch(error => {
        const loadingEl = document.getElementById('paymentLoading');
        if (loadingEl) {
            document.body.removeChild(loadingEl);
        }
        console.error('Errore:', error);
        alert('Errore nella creazione del pagamento. Riprova più tardi.');
    });
}

// Chiudi modal cliccando fuori
window.onclick = function(event) {
    const modal = document.getElementById('purchaseModal');
    if (event.target == modal) {
        closePurchaseModal();
    }
}
</script>

<!-- Modal Acquisto Vino -->
<div id="purchaseModal" class="purchase-modal" style="display:none;position:fixed;z-index:9999;left:0;top:0;width:100%;height:100%;overflow:auto;background-color:rgba(0,0,0,0.5);align-items:center;justify-content:center;">
    <div class="purchase-modal-content" style="background-color:#fff;margin:auto;padding:0;border-radius:16px;width:90%;max-width:600px;box-shadow:0 20px 60px rgba(0,0,0,0.3);max-height:90vh;overflow-y:auto;">
        <div class="purchase-modal-header" style="padding:1.5rem;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;">
            <h2 style="margin:0;font-size:1.5rem;font-weight:600;color:#1d1d1f;">Richiedi Acquisto</h2>
            <button onclick="closePurchaseModal()" style="background:none;border:none;font-size:1.5rem;color:#86868b;cursor:pointer;padding:0.5rem;line-height:1;">&times;</button>
        </div>
        
        <div class="purchase-modal-body" style="padding:1.5rem;">
            <!-- Info Vino -->
            <div style="margin-bottom:1.5rem;padding-bottom:1.5rem;border-bottom:1px solid #e5e7eb;">
                <h3 id="modalWineName" style="margin:0 0 0.5rem 0;font-size:1.25rem;font-weight:600;color:#1d1d1f;"></h3>
                <p id="modalWineDetails" style="margin:0 0 0.5rem 0;color:#86868b;font-size:0.875rem;"></p>
                <p id="modalWinePrice" style="margin:0;font-size:1.125rem;font-weight:600;color:#C9A961;"></p>
            </div>
            
            <!-- Quantità -->
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;margin-bottom:0.5rem;font-weight:500;color:#1d1d1f;">Quantità</label>
                <div style="display:flex;align-items:center;gap:1rem;">
                    <button onclick="changeQuantity(-1)" style="width:40px;height:40px;border:1px solid #d1d5d7;background:white;border-radius:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:1.25rem;color:#1d1d1f;">-</button>
                    <input type="number" id="modalQuantity" min="1" value="1" onchange="updateQuantity()" style="width:80px;padding:0.5rem;border:1px solid #d1d5d7;border-radius:8px;text-align:center;font-size:1rem;font-weight:500;">
                    <button onclick="changeQuantity(1)" style="width:40px;height:40px;border:1px solid #d1d5d7;background:white;border-radius:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:1.25rem;color:#1d1d1f;">+</button>
                    <span id="modalAvailable" style="margin-left:auto;color:#86868b;font-size:0.875rem;"></span>
                </div>
            </div>
            
            <!-- Note Cliente -->
            <div style="margin-bottom:1.5rem;">
                <label for="modalCustomerNotes" style="display:block;margin-bottom:0.5rem;font-weight:500;color:#1d1d1f;">Note (opzionale)</label>
                <textarea id="modalCustomerNotes" rows="3" placeholder="Aggiungi note per la cantina..." style="width:100%;padding:0.75rem;border:1px solid #d1d5d7;border-radius:8px;font-family:inherit;font-size:0.9375rem;resize:vertical;"></textarea>
            </div>
            
            <!-- Totale -->
            <div style="padding:1rem;background:#f9fafb;border-radius:8px;margin-bottom:1.5rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-weight:500;color:#1d1d1f;">Totale:</span>
                    <span id="modalTotal" style="font-size:1.5rem;font-weight:600;color:#1d1d1f;">€0.00</span>
                </div>
            </div>
            
            <!-- Info Preautorizzazione -->
            <div style="padding:1rem;background:#dbeafe;border-left:4px solid #1e40af;border-radius:8px;margin-bottom:1.5rem;">
                <div style="display:flex;gap:0.75rem;align-items:flex-start;">
                    <i class="fas fa-info-circle" style="color:#1e40af;margin-top:0.125rem;"></i>
                    <div style="flex:1;">
                        <p style="margin:0;color:#1e40af;font-size:0.875rem;line-height:1.5;">
                            <strong>Importante:</strong> L'importo verrà <strong>preautorizzato</strong> sulla tua carta. 
                            Il pagamento verrà <strong>addebitato solo dopo l'approvazione</strong> della cantina. 
                            Riceverai una notifica via email quando l'ordine sarà approvato.
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="purchase-modal-footer" style="padding:1.5rem;border-top:1px solid #e5e7eb;display:flex;gap:1rem;justify-content:flex-end;">
            <button onclick="closePurchaseModal()" style="padding:0.75rem 1.5rem;border:1px solid #d1d5d7;background:white;border-radius:8px;cursor:pointer;font-weight:500;color:#1d1d1f;">Annulla</button>
            <button onclick="proceedToPayment()" style="padding:0.75rem 1.5rem;background:#C9A961;color:white;border:none;border-radius:8px;cursor:pointer;font-weight:500;font-size:1rem;">
                <i class="fas fa-credit-card" style="margin-right:0.5rem;"></i>Paga ora
            </button>
        </div>
    </div>
</div>

<style>
.purchase-modal {
    animation: fadeIn 0.2s ease-out;
}

.purchase-modal-content {
    animation: slideUp 0.3s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.purchase-modal button:hover {
    opacity: 0.9;
}

.purchase-modal input[type="number"]:focus,
.purchase-modal textarea:focus {
    outline: none;
    border-color: #C9A961;
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
}
</style>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
