<?php
/**
 * Spedizioni Box - Gestione spedizioni box pagate
 * Mostra box pagate da spedire e permette di inserire informazioni spedizione
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/subscriptions.php';
require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

$box_id = isset($_GET['box_id']) ? (int)$_GET['box_id'] : 0;
$search = $_GET['search'] ?? '';

// Carica box pagate da spedire (solo payment_status = 'paid' e status != 'shipped')
// Non includere preauthorized perché non esiste più per gli abbonamenti
$where_conditions = ["sb.payment_status = 'paid'", "sb.status != 'shipped'"];

if (!empty($search)) {
    $search_escaped = db_escape($search);
    $where_conditions[] = "(sb.box_order_number LIKE '%$search_escaped%' OR sb.subscription_number LIKE '%$search_escaped%' OR u.email LIKE '%$search_escaped%' OR u.first_name LIKE '%$search_escaped%' OR u.last_name LIKE '%$search_escaped%')";
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

$sql = "SELECT sb.*, s.user_id, s.type as subscription_type,
               u.email, u.first_name, u.last_name
        FROM subscription_boxes sb
        JOIN subscriptions s ON sb.subscription_id = s.id
        JOIN users u ON s.user_id = u.id
        $where_clause
        ORDER BY sb.payment_date ASC, sb.created_at ASC";

$boxes = db_fetch_all($sql);

// Se c'è box_id, carica quella specifica
$selected_box = null;
if ($box_id > 0) {
    foreach ($boxes as $box) {
        if ($box['id'] == $box_id) {
            $selected_box = $box;
            break;
        }
    }
    if (!$selected_box) {
        $selected_box = SubscriptionBoxModel::getBoxById($box_id);
    }
}

$page_title = 'Spedizioni Box';
?>
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="assets/css/cantina-style.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<?php include 'views/layouts/cantina-header.php'; ?>

<div class="cantina-container">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="shrink-0 w-10 h-10 rounded-full bg-purple-500/10 flex items-center justify-center text-purple-500">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]">Spedizioni Box</h1>
                        <p class="text-sm text-gray-600">Box pagate da spedire</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <a href="gestione-abbonamenti.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all duration-200 flex items-center gap-2">
                        <i class="fas fa-home"></i>
                        Dashboard
                    </a>
                </div>
            </div>
        </div>

        <!-- Statistiche -->
        <div class="glass-card rounded-xl p-4 mb-6">
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-2 text-gray-700">
                    <i class="fas fa-box text-purple-500"></i>
                    <span class="font-medium">Box da spedire:</span>
                    <span class="text-xl font-bold text-purple-600"><?php echo count($boxes); ?></span>
                </div>
            </div>
        </div>

        <!-- Ricerca -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <form method="GET" class="flex gap-4">
                <div class="flex-1 relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Cerca per numero box, abbonamento, email..." 
                           class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                </div>
                <button type="submit" class="bg-purple-500 text-white px-6 py-2 rounded-lg hover:bg-purple-600 transition-colors">
                    <i class="fas fa-search mr-2"></i>Cerca
                </button>
                <?php if (!empty($search)): ?>
                <a href="spedizioni-box.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition-colors flex items-center">
                    <i class="fas fa-times mr-2"></i>Pulisci
                </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Lista Box -->
        <div class="glass-card rounded-xl overflow-hidden">
            <?php if (empty($boxes)): ?>
            <div class="p-12 text-center text-gray-500">
                <i class="fas fa-check-circle text-5xl mb-4 text-green-500"></i>
                <p class="text-lg">Tutte le box pagate sono state spedite!</p>
                <p class="text-sm mt-2">Non ci sono box in attesa di spedizione</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">N. Box</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Abbonamento</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Importo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Data Pagamento</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Azioni</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($boxes as $box): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($box['box_order_number']); ?></div>
                                <div class="text-xs text-gray-500">Box <?php echo $box['box_number']; ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($box['subscription_number']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars(trim(($box['first_name'] ?? '') . ' ' . ($box['last_name'] ?? ''))); ?>
                                </div>
                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($box['email'] ?? 'N/A'); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm text-gray-900"><?php echo $box['type'] === 'box_6' ? 'Box 6 bottiglie' : 'Box 12 bottiglie'; ?></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">€<?php echo number_format($box['price'], 2); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo $box['payment_date'] ? date('d/m/Y', strtotime($box['payment_date'])) : 'N/A'; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <button onclick="openShippingModal(<?php echo $box['id']; ?>, '<?php echo htmlspecialchars($box['box_order_number'], ENT_QUOTES); ?>')" 
                                        class="bg-purple-500 text-white px-4 py-2 rounded-lg hover:bg-purple-600 transition-colors inline-flex items-center gap-2">
                                    <i class="fas fa-truck"></i>
                                    Gestisci Spedizione
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Gestisci Spedizione -->
<div id="shippingModal" class="hidden fixed z-50 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeShippingModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                        Gestisci Spedizione
                    </h3>
                    <button onclick="closeShippingModal()" class="text-gray-400 hover:text-gray-500">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="mb-4">
                    <p class="text-sm text-gray-600 mb-4" id="boxNumberDisplay"></p>
                    <form id="shippingForm">
                        <input type="hidden" id="shippingBoxId" name="box_id">
                        <div class="mb-4">
                            <label for="shipping_type" class="block text-sm font-medium text-gray-700 mb-2">
                                Tipo di Spedizione *
                            </label>
                            <select id="shipping_type" name="shipping_type" required onchange="handleShippingTypeChange()" 
                                    class="block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-purple-500 focus:border-purple-500">
                                <option value="">Seleziona tipo...</option>
                                <option value="with_tracking">Con tracciamento</option>
                                <option value="without_tracking">Senza tracciamento</option>
                            </select>
                        </div>
                        <div class="mb-4" id="tracking_url_group" style="display: none;">
                            <label for="tracking_url" class="block text-sm font-medium text-gray-700 mb-2">
                                URL di Tracciamento *
                            </label>
                            <input type="url" id="tracking_url" name="tracking_url" placeholder="https://..." 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-purple-500 focus:border-purple-500">
                        </div>
                    </form>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                <button type="button" onclick="saveShipping()" 
                        class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-purple-500 text-base font-medium text-white hover:bg-purple-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 sm:ml-3 sm:w-auto sm:text-sm">
                    Salva e Riscuoti
                </button>
                <button type="button" onclick="closeShippingModal()" 
                        class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                    Annulla
                </button>
            </div>
        </div>
    </div>
</div>

<script>
const API_BASE = '<?php echo BASE_URL; ?>/admin/api/';

function openShippingModal(boxId, boxNumber) {
    document.getElementById('shippingBoxId').value = boxId;
    document.getElementById('boxNumberDisplay').textContent = 'Box: ' + boxNumber;
    document.getElementById('shipping_type').value = '';
    document.getElementById('tracking_url').value = '';
    document.getElementById('tracking_url_group').style.display = 'none';
    document.getElementById('tracking_url').removeAttribute('required');
    document.getElementById('shippingModal').classList.remove('hidden');
}

function closeShippingModal() {
    document.getElementById('shippingModal').classList.add('hidden');
}

function handleShippingTypeChange() {
    const shippingType = document.getElementById('shipping_type').value;
    const trackingUrlGroup = document.getElementById('tracking_url_group');
    const trackingUrlInput = document.getElementById('tracking_url');
    
    if (shippingType === 'with_tracking') {
        trackingUrlGroup.style.display = 'block';
        trackingUrlInput.setAttribute('required', 'required');
    } else {
        trackingUrlGroup.style.display = 'none';
        trackingUrlInput.removeAttribute('required');
        trackingUrlInput.value = '';
    }
}

async function saveShipping() {
    const boxId = document.getElementById('shippingBoxId').value;
    const shippingType = document.getElementById('shipping_type').value;
    const trackingUrl = document.getElementById('tracking_url').value;
    
    if (!shippingType) {
        alert('Seleziona un tipo di spedizione');
        return;
    }
    
    if (shippingType === 'with_tracking' && !trackingUrl) {
        alert('Inserisci un URL di tracciamento valido');
        return;
    }
    
    if (shippingType === 'with_tracking') {
        try {
            new URL(trackingUrl);
        } catch (e) {
            alert('URL di tracciamento non valido');
            return;
        }
    }
    
    try {
        // Aggiungi spedizione
        const response1 = await fetch(API_BASE + 'subscription-box-actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'add_shipping',
                box_id: boxId,
                shipping_type: shippingType,
                tracking_url: shippingType === 'with_tracking' ? trackingUrl : null
            })
        });
        
        const data1 = await response1.json();
        
        if (!data1.success) {
            throw new Error(data1.error || 'Errore durante il salvataggio della spedizione');
        }
        
        // Pagamento già completato (pagamento diretto, non serve riscuotere)
        alert('Spedizione aggiunta con successo!');
        location.reload();
    } catch (error) {
        console.error('Error:', error);
        alert('Errore: ' + error.message);
    }
}

// Chiudi modal cliccando fuori
document.getElementById('shippingModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeShippingModal();
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>

