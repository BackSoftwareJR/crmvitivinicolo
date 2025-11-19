<?php
/**
 * Gestisci Abbonamenti - Vista Completa
 * Mostra richieste di abbonamento e abbonamenti attivi con possibilità di gestire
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

// Filtri
$tab = $_GET['tab'] ?? 'requests'; // 'requests' o 'active'
$search = $_GET['search'] ?? '';

    // Verifica se la colonna approval_status esiste
    $approval_status_exists = false;
    try {
        $check_column = db_fetch_assoc("SHOW COLUMNS FROM subscriptions LIKE 'approval_status'");
        $approval_status_exists = !empty($check_column);
    } catch (Exception $e) {
        $approval_status_exists = false;
    }
    
// Carica richieste
$requests = [];
if ($tab === 'requests') {
    $where_conditions = [];
    if ($approval_status_exists) {
        $where_conditions[] = "(s.approval_status = 'pending' OR s.approval_status IS NULL)";
    }
    
    if (!empty($search)) {
        $search_escaped = db_escape($search);
        $where_conditions[] = "(s.subscription_number LIKE '%$search_escaped%' OR u.email LIKE '%$search_escaped%' OR u.first_name LIKE '%$search_escaped%' OR u.last_name LIKE '%$search_escaped%')";
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    $sql = "SELECT s.*, u.email, u.first_name, u.last_name, u.phone
            FROM subscriptions s 
            LEFT JOIN users u ON s.user_id = u.id 
            $where_clause
            ORDER BY s.created_at DESC";
    
    $requests = db_fetch_all($sql);
}

// Carica abbonamenti attivi
$subscriptions = [];
if ($tab === 'active') {
    $where_conditions = ["s.status = 'active'"];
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
}

// Statistiche
$pending_count = 0;
$active_count = 0;
try {
    if ($approval_status_exists) {
        $pending_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions WHERE approval_status = 'pending' OR approval_status IS NULL")['count'];
        $active_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions WHERE status = 'active' AND approval_status = 'approved'")['count'];
    } else {
        $pending_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions")['count'];
        $active_count = 0;
    }
} catch (Exception $e) {
    // Ignora errori
}

$page_title = 'Gestisci Abbonamenti';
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
                    <div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]">Gestisci Abbonamenti</h1>
                        <p class="text-sm text-gray-600">Richieste e abbonamenti attivi</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <a href="gestione-abbonamenti.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all duration-200 flex items-center gap-2">
                        <i class="fas fa-arrow-left"></i>
                        Indietro
                    </a>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <div class="flex gap-4 border-b border-gray-200">
                <a href="?tab=requests<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                   class="px-4 py-2 font-medium <?php echo $tab === 'requests' ? 'text-[#C9A961] border-b-2 border-[#C9A961]' : 'text-gray-600 hover:text-gray-900'; ?>">
                    Richieste Abbonamento
                    <?php if ($pending_count > 0): ?>
                    <span class="ml-2 bg-orange-500 text-white text-xs font-bold rounded-full px-2 py-0.5"><?php echo $pending_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="?tab=active<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                   class="px-4 py-2 font-medium <?php echo $tab === 'active' ? 'text-[#C9A961] border-b-2 border-[#C9A961]' : 'text-gray-600 hover:text-gray-900'; ?>">
                    Abbonamenti Attivi
                    <span class="ml-2 text-gray-500 text-sm"><?php echo $active_count; ?></span>
                </a>
            </div>
        </div>

        <!-- Ricerca -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <form method="GET" class="flex gap-4">
                <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
                <div class="flex-1 relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                    </div>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Cerca per numero abbonamento, nome, email..." 
                           class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-[#C9A961]">
                </div>
                <button type="submit" class="bg-[#C9A961] text-white px-6 py-2 rounded-lg hover:bg-[#A39067] transition-colors">
                    <i class="fas fa-search mr-2"></i>Cerca
                </button>
                <?php if (!empty($search)): ?>
                <a href="?tab=<?php echo htmlspecialchars($tab); ?>" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition-colors flex items-center">
                    <i class="fas fa-times mr-2"></i>Pulisci
                </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Tab Richieste -->
        <?php if ($tab === 'requests'): ?>
        <div class="glass-card rounded-xl overflow-hidden">
            <?php if (empty($requests)): ?>
            <div class="p-12 text-center text-gray-500">
                <i class="fas fa-inbox text-5xl mb-4"></i>
                <p class="text-lg">Nessuna richiesta trovata</p>
            </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">N. Abbonamento</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Data Richiesta</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Azioni</th>
                            </tr>
                        </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($requests as $request): ?>
                        <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($request['subscription_number']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars(trim(($request['first_name'] ?? '') . ' ' . ($request['last_name'] ?? ''))); ?>
                                    </div>
                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($request['email'] ?? 'N/A'); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm text-gray-900"><?php echo $request['type'] === 'box_12' ? 'Box 12 bottiglie' : 'Box 6 bottiglie'; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('d/m/Y H:i', strtotime($request['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex items-center justify-end gap-2">
                                    <form method="POST" action="api/subscription_actions.php" class="inline" onsubmit="return confirm('Approva questa richiesta?');">
                                        <input type="hidden" name="subscription_id" value="<?php echo $request['id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="bg-green-500 text-white px-3 py-1 rounded text-xs hover:bg-green-600 transition">
                                            <i class="fas fa-check"></i> Approva
                                        </button>
                                    </form>
                                    <form method="POST" action="api/subscription_actions.php" class="inline" onsubmit="return confirm('Eliminare questa richiesta?');">
                                        <input type="hidden" name="subscription_id" value="<?php echo $request['id']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="bg-red-500 text-white px-3 py-1 rounded text-xs hover:bg-red-600 transition">
                                            <i class="fas fa-trash"></i> Elimina
                                        </button>
                                    </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Tab Abbonamenti Attivi -->
        <?php if ($tab === 'active'): ?>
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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Data Inizio</th>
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
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo $sub['start_date'] ? date('d/m/Y', strtotime($sub['start_date'])) : 'N/A'; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <a href="gestisci-box.php?subscription_id=<?php echo $sub['id']; ?>" 
                                   class="bg-[#C9A961] text-white px-4 py-2 rounded-lg hover:bg-[#A39067] transition-colors inline-flex items-center gap-2">
                                        <i class="fas fa-box"></i>
                                    Gestisci Abbonamento
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>
