<?php
/**
 * Gestisci Box - Gestione box abbonamenti
 * Se subscription_id non presente: mostra lista abbonamenti attivi
 * Se subscription_id presente: mostra box dell'abbonamento e possibilità di crearne nuove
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

$subscription_id = isset($_GET['subscription_id']) ? (int)$_GET['subscription_id'] : 0;
$search = $_GET['search'] ?? '';

// Se non c'è subscription_id, mostra lista abbonamenti attivi
if ($subscription_id === 0) {
    $where_conditions = ["s.status = 'active'"];
    
    // Verifica se la colonna approval_status esiste
    $approval_status_exists = false;
    try {
        $check_column = db_fetch_assoc("SHOW COLUMNS FROM subscriptions LIKE 'approval_status'");
        $approval_status_exists = !empty($check_column);
    } catch (Exception $e) {
        $approval_status_exists = false;
    }
    
    if ($approval_status_exists) {
        $where_conditions[] = "s.approval_status = 'approved'";
    }
    
    if (!empty($search)) {
        $search_escaped = db_escape($search);
        $where_conditions[] = "(s.subscription_number LIKE '%$search_escaped%' OR u.email LIKE '%$search_escaped%' OR u.first_name LIKE '%$search_escaped%' OR u.last_name LIKE '%$search_escaped%')";
    }
    
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    
    $sql = "SELECT s.*, u.email, u.first_name, u.last_name, u.phone
            FROM subscriptions s 
            LEFT JOIN users u ON s.user_id = u.id 
            $where_clause
            ORDER BY s.created_at DESC";
    
    $subscriptions = db_fetch_all($sql);
    
    $page_title = 'Gestisci Box - Seleziona Abbonamento';
} else {
    // Mostra box dell'abbonamento specifico
    $subscription = get_subscription($subscription_id);
    if (!$subscription) {
        header('Location: gestisci-box.php?error=subscription_not_found');
        exit;
    }
    
    $user = db_fetch_assoc("SELECT * FROM users WHERE id = ? LIMIT 1", [$subscription['user_id']], 'i');
    $boxes = SubscriptionBoxModel::getBoxesBySubscriptionId($subscription_id);
    
    // Ordina per numero box (più recente prima)
    usort($boxes, function($a, $b) {
        return $b['box_number'] - $a['box_number'];
    });
    
    // Raggruppa box per stato
    $boxes_pending = array_filter($boxes, function($box) {
        return $box['payment_status'] === 'pending';
    });
    
    $boxes_paid = array_filter($boxes, function($box) {
        return $box['payment_status'] === 'paid' && $box['status'] !== 'shipped';
    });
    
    $boxes_shipped = array_filter($boxes, function($box) {
        return $box['status'] === 'shipped';
    });
    
    $page_title = 'Gestisci Box - ' . htmlspecialchars($subscription['subscription_number']);
}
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
                    <div class="shrink-0 w-10 h-10 rounded-full bg-blue-500/10 flex items-center justify-center text-blue-500">
                        <i class="fas fa-box"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]">
                            <?php if ($subscription_id === 0): ?>
                            Gestisci Box
                            <?php else: ?>
                            Box Abbonamento <?php echo htmlspecialchars($subscription['subscription_number']); ?>
                            <?php endif; ?>
                        </h1>
                        <p class="text-sm text-gray-600">
                            <?php if ($subscription_id === 0): ?>
                            Seleziona un abbonamento per gestire le box
                            <?php else: ?>
                            Cliente: <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <?php if ($subscription_id > 0): ?>
                    <a href="gestisci-box.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all duration-200 flex items-center gap-2">
                        <i class="fas fa-arrow-left"></i>
                        Indietro
                    </a>
                    <?php endif; ?>
                    <a href="gestione-abbonamenti.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all duration-200 flex items-center gap-2">
                        <i class="fas fa-home"></i>
                        Dashboard
                    </a>
                </div>
            </div>
        </div>

        <?php if ($subscription_id === 0): ?>
        <!-- Lista Abbonamenti Attivi -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <form method="GET" class="mb-4">
                <div class="flex gap-4">
                    <div class="flex-1 relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Cerca abbonamento..." 
                               class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <button type="submit" class="bg-blue-500 text-white px-6 py-2 rounded-lg hover:bg-blue-600 transition-colors">
                        <i class="fas fa-search mr-2"></i>Cerca
                    </button>
                    <?php if (!empty($search)): ?>
                    <a href="gestisci-box.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition-colors flex items-center">
                        <i class="fas fa-times mr-2"></i>Pulisci
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="glass-card rounded-xl overflow-hidden">
            <?php if (empty($subscriptions)): ?>
            <div class="p-12 text-center text-gray-500">
                <i class="fas fa-inbox text-5xl mb-4"></i>
                <p class="text-lg">Nessun abbonamento attivo trovato</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">N. Abbonamento</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Azioni</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($subscriptions as $sub): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($sub['subscription_number']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars(trim(($sub['first_name'] ?? '') . ' ' . ($sub['last_name'] ?? ''))); ?>
                                </div>
                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($sub['email'] ?? 'N/A'); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm text-gray-900"><?php echo $sub['type'] === 'box_12' ? 'Box 12 bottiglie' : 'Box 6 bottiglie'; ?></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <a href="?subscription_id=<?php echo $sub['id']; ?>" 
                                   class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 transition-colors inline-flex items-center gap-2">
                                    <i class="fas fa-box"></i>
                                    Gestisci Box
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <!-- Gestione Box Abbonamento Specifico -->
        
        <!-- Statistiche Box -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="glass-card rounded-xl p-4">
                <div class="text-sm text-gray-600 mb-1">In attesa pagamento</div>
                <div class="text-2xl font-bold text-orange-600"><?php echo count($boxes_pending); ?></div>
            </div>
            <div class="glass-card rounded-xl p-4">
                <div class="text-sm text-gray-600 mb-1">Pagate</div>
                <div class="text-2xl font-bold text-green-600"><?php echo count($boxes_paid); ?></div>
            </div>
            <div class="glass-card rounded-xl p-4">
                <div class="text-sm text-gray-600 mb-1">Spedite</div>
                <div class="text-2xl font-bold text-blue-600"><?php echo count($boxes_shipped); ?></div>
            </div>
        </div>

        <!-- Crea Nuova Box -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <h2 class="text-lg font-semibold text-[#4a3a5a] mb-4">Crea Nuova Box</h2>
            <p class="text-sm text-gray-600 mb-4">Crea una nuova box per questo abbonamento e invia il link di pagamento al cliente.</p>
            <button onclick="createNewBox(<?php echo $subscription_id; ?>)" 
                    class="bg-[#C9A961] text-white px-6 py-2 rounded-lg hover:bg-[#A39067] transition-colors inline-flex items-center gap-2">
                <i class="fas fa-plus"></i>
                Crea Nuova Box
            </button>
        </div>

        <!-- Box In Attesa Pagamento -->
        <?php if (!empty($boxes_pending)): ?>
        <div class="glass-card rounded-xl p-6 mb-6">
            <h2 class="text-lg font-semibold text-[#4a3a5a] mb-4">Box in Attesa Pagamento (<?php echo count($boxes_pending); ?>)</h2>
            <div class="space-y-3">
                <?php foreach ($boxes_pending as $box): ?>
                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg border border-gray-200">
                    <div>
                        <div class="font-medium text-gray-900"><?php echo htmlspecialchars($box['box_order_number']); ?></div>
                        <div class="text-sm text-gray-500">
                            Box <?php echo $box['box_number']; ?> - €<?php echo number_format($box['price'], 2); ?>
                            - <?php echo date('d/m/Y', strtotime($box['created_at'])); ?>
                        </div>
                        <div class="text-xs text-gray-400 mt-1">
                            Stato: In attesa pagamento
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <?php if (!empty($box['stripe_session_id'])): ?>
                        <a href="https://dashboard.stripe.com/test/checkout/sessions/<?php echo htmlspecialchars($box['stripe_session_id']); ?>" 
                           target="_blank" 
                           class="bg-gray-500 text-white px-3 py-1 rounded text-xs hover:bg-gray-600 transition">
                            <i class="fas fa-external-link-alt"></i> Stripe
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Box Pagate -->
        <?php if (!empty($boxes_paid)): ?>
        <div class="glass-card rounded-xl p-6 mb-6">
            <h2 class="text-lg font-semibold text-[#4a3a5a] mb-4">Box Pagate (<?php echo count($boxes_paid); ?>)</h2>
            <div class="space-y-3">
                <?php foreach ($boxes_paid as $box): ?>
                <div class="flex items-center justify-between p-4 bg-green-50 rounded-lg border border-green-200">
                    <div>
                        <div class="font-medium text-gray-900"><?php echo htmlspecialchars($box['box_order_number']); ?></div>
                        <div class="text-sm text-gray-500">
                            Box <?php echo $box['box_number']; ?> - €<?php echo number_format($box['price'], 2); ?>
                            - Pagata il <?php echo date('d/m/Y', strtotime($box['payment_date'])); ?>
                        </div>
                    </div>
                    <a href="spedizioni-box.php?box_id=<?php echo $box['id']; ?>" 
                       class="bg-purple-500 text-white px-4 py-2 rounded-lg hover:bg-purple-600 transition-colors inline-flex items-center gap-2">
                        <i class="fas fa-truck"></i>
                        Gestisci Spedizione
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Box Spedite -->
        <?php if (!empty($boxes_shipped)): ?>
        <div class="glass-card rounded-xl p-6 mb-6">
            <h2 class="text-lg font-semibold text-[#4a3a5a] mb-4">Box Spedite (<?php echo count($boxes_shipped); ?>)</h2>
            <div class="space-y-3">
                <?php foreach ($boxes_shipped as $box): ?>
                <div class="flex items-center justify-between p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <div>
                        <div class="font-medium text-gray-900"><?php echo htmlspecialchars($box['box_order_number']); ?></div>
                        <div class="text-sm text-gray-500">
                            Box <?php echo $box['box_number']; ?> - Spedita il <?php echo date('d/m/Y', strtotime($box['shipping_date'])); ?>
                        </div>
                        <?php if (!empty($box['tracking_number'])): ?>
                        <div class="text-xs text-blue-600 mt-1">
                            <a href="<?php echo htmlspecialchars($box['tracking_number']); ?>" target="_blank" class="hover:underline">
                                <i class="fas fa-external-link-alt"></i> Tracking
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                    <span class="bg-blue-500 text-white px-3 py-1 rounded text-xs font-medium">
                        Spedita
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($boxes)): ?>
        <div class="glass-card rounded-xl p-12 text-center text-gray-500">
            <i class="fas fa-inbox text-5xl mb-4"></i>
            <p class="text-lg">Nessuna box ancora creata per questo abbonamento</p>
            <p class="text-sm mt-2">Clicca su "Crea Nuova Box" per iniziare</p>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </div>
</div>

<script>
const API_BASE = '<?php echo BASE_URL; ?>/admin/api/';

async function createNewBox(subscriptionId) {
    if (!confirm('Creare una nuova box e inviare il link di pagamento al cliente?')) {
        return;
    }
    
    try {
        const response = await fetch(API_BASE + 'send-subscription-box.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                subscription_id: subscriptionId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Box creata e email inviata con successo!');
            location.reload();
        } else {
            alert('Errore: ' + (data.error || 'Errore sconosciuto'));
        }
    } catch (error) {
        console.error('Errore:', error);
        alert('Errore durante la creazione della box');
    }
}
</script>

<?php include 'views/layouts/footer.php'; ?>

