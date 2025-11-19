<?php
/**
 * Richieste Abbonamento - Vista completa
 * Pagina per vedere tutte le richieste di abbonamento (approvate, eliminate, pending)
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/subscriptions.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica login area cantina
if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

// Filtri
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Verifica se la colonna approval_status esiste
$approval_status_exists = false;
try {
    $check_column = db_fetch_assoc("SHOW COLUMNS FROM subscriptions LIKE 'approval_status'");
    $approval_status_exists = !empty($check_column);
} catch (Exception $e) {
    $approval_status_exists = false;
}

// Costruisce WHERE clause
$where_conditions = [];
if ($approval_status_exists && $status_filter !== 'all') {
    $status_filter_escaped = db_escape($status_filter);
    $where_conditions[] = "s.approval_status = '$status_filter_escaped'";
}

if (!empty($search)) {
    $search_escaped = db_escape($search);
    $where_conditions[] = "(s.subscription_number LIKE '%$search_escaped%' OR u.email LIKE '%$search_escaped%' OR u.first_name LIKE '%$search_escaped%' OR u.last_name LIKE '%$search_escaped%')";
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Se la colonna non esiste, usa una query semplificata
if (!$approval_status_exists) {
    $sql = "SELECT s.*, u.email, u.first_name, u.last_name, u.phone,
                   NULL as approved_by_name, NULL as approved_by_surname,
                   'pending' as approval_status
            FROM subscriptions s 
            LEFT JOIN users u ON s.user_id = u.id 
            $where_clause
            ORDER BY s.created_at DESC";
} else {
    // Query completa con approval_status
    $sql = "SELECT s.*, u.email, u.first_name, u.last_name, u.phone,
                   cu.name as approved_by_name, NULL as approved_by_surname
            FROM subscriptions s 
            LEFT JOIN users u ON s.user_id = u.id 
            LEFT JOIN cantina_users cu ON s.approved_by = cu.id
            $where_clause
            ORDER BY s.created_at DESC";
}

// Ottiene tutte le richieste
try {
    $conn = db_connect();
    $result = $conn->query($sql);
    
    if ($result === false) {
        error_log("Errore SQL nella query: " . $conn->error);
        $requests = [];
    } else {
        $requests = [];
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $requests[] = $row;
            }
        }
    }
} catch (Exception $e) {
    error_log("Errore query richieste abbonamento: " . $e->getMessage());
    $requests = [];
}

// Statistiche
try {
    $total_requests = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions")['count'];
    
    if ($approval_status_exists) {
        $pending_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions WHERE approval_status = 'pending' OR approval_status IS NULL")['count'];
        $approved_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions WHERE approval_status = 'approved'")['count'];
        $rejected_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions WHERE approval_status = 'rejected'")['count'];
    } else {
        // Se la colonna non esiste, considera tutte come pending
        $pending_count = $total_requests;
        $approved_count = 0;
        $rejected_count = 0;
    }
} catch (Exception $e) {
    error_log("Errore statistiche: " . $e->getMessage());
    $total_requests = 0;
    $pending_count = 0;
    $approved_count = 0;
    $rejected_count = 0;
}

$page_title = 'Richieste Abbonamento - Wine Club';
?>
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<!-- CSS area cantina -->
<link rel="stylesheet" href="assets/css/cantina-style.css?v=<?php echo time(); ?>">
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<?php include 'views/layouts/cantina-header.php'; ?>

<div class="cantina-container">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]">Richieste Abbonamento</h1>
                        <p class="text-sm text-gray-600">Tutte le richieste di abbonamento</p>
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

        <!-- Statistiche -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="glass-card rounded-xl p-4">
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 mr-3">
                        <i class="fas fa-list"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Totale</p>
                        <p class="text-2xl font-bold text-blue-600"><?php echo $total_requests; ?></p>
                    </div>
                </div>
            </div>
            <div class="glass-card rounded-xl p-4">
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 mr-3">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">In Attesa</p>
                        <p class="text-2xl font-bold text-orange-600"><?php echo $pending_count; ?></p>
                    </div>
                </div>
            </div>
            <div class="glass-card rounded-xl p-4">
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center text-green-600 mr-3">
                        <i class="fas fa-check"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Approvate</p>
                        <p class="text-2xl font-bold text-green-600"><?php echo $approved_count; ?></p>
                    </div>
                </div>
            </div>
            <div class="glass-card rounded-xl p-4">
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center text-red-600 mr-3">
                        <i class="fas fa-times"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Rifiutate</p>
                        <p class="text-2xl font-bold text-red-600"><?php echo $rejected_count; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtri e ricerca -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <form method="GET" action="" class="flex flex-col md:flex-row gap-4">
                <div class="flex-1">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Cerca per numero abbonamento, nome, cognome o email..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                </div>
                <div>
                    <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tutti gli stati</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>In Attesa</option>
                        <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approvate</option>
                        <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rifiutate</option>
                    </select>
                </div>
                <button type="submit" class="bg-[#C9A961] text-white px-6 py-2 rounded-lg hover:bg-[#A39067] transition-colors">
                    <i class="fas fa-search mr-2"></i>Cerca
                </button>
                <?php if ($search || $status_filter !== 'all'): ?>
                <a href="richieste-abbonamenti.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition-colors flex items-center">
                    <i class="fas fa-times mr-2"></i>Pulisci
                </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Lista richieste -->
        <div class="glass-card rounded-xl p-6">
            <h2 class="text-xl font-semibold text-[#4a3a5a] mb-4">
                Richieste (<?php echo count($requests); ?>)
            </h2>
            
            <?php if (empty($requests)): ?>
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-inbox text-4xl mb-2"></i>
                <p>Nessuna richiesta trovata</p>
                <?php if (!empty($search) || $status_filter !== 'all'): ?>
                <p class="text-sm mt-2">Prova a modificare i filtri di ricerca</p>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-3 px-4 font-medium text-gray-700">N. Abbonamento</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-700">Utente</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-700">Tipo</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-700">Stato Approvazione</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-700">Data Richiesta</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-700">Azioni</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request): ?>
                        <tr class="border-b border-gray-100 hover:bg-gray-50">
                            <td class="py-4 px-4">
                                <span class="font-medium text-[#4a3a5a]"><?php echo htmlspecialchars($request['subscription_number']); ?></span>
                            </td>
                            <td class="py-4 px-4">
                                <div>
                                    <p class="font-medium text-gray-900"><?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?></p>
                                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($request['email']); ?></p>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <?php
                                $type_labels = [
                                    'box_12' => 'Box 12 bottiglie',
                                    'box_6' => 'Box 6 bottiglie'
                                ];
                                echo $type_labels[$request['type']] ?? $request['type'];
                                ?>
                            </td>
                            <td class="py-4 px-4">
                                <?php
                                $status_colors = [
                                    'pending' => 'bg-orange-100 text-orange-800',
                                    'approved' => 'bg-green-100 text-green-800',
                                    'rejected' => 'bg-red-100 text-red-800'
                                ];
                                $status_labels = [
                                    'pending' => 'In Attesa',
                                    'approved' => 'Approvato',
                                    'rejected' => 'Rifiutato'
                                ];
                                $status = $request['approval_status'] ?? 'pending';
                                ?>
                                <span class="px-2 py-1 rounded text-xs font-medium <?php echo $status_colors[$status] ?? 'bg-gray-100 text-gray-800'; ?>">
                                    <?php echo $status_labels[$status] ?? ucfirst($status); ?>
                                </span>
                                <?php if ($request['approved_at'] && $request['approved_by_name']): ?>
                                <p class="text-xs text-gray-500 mt-1">
                                    Approvato da <?php echo htmlspecialchars($request['approved_by_name']); ?>
                                    <br><?php echo date('d/m/Y H:i', strtotime($request['approved_at'])); ?>
                                </p>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-4">
                                <?php echo date('d/m/Y H:i', strtotime($request['created_at'])); ?>
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex gap-2">
                                    <a href="gestisci-abbonamenti-dettaglio.php?id=<?php echo $request['id']; ?>" 
                                       class="bg-blue-500 text-white px-3 py-1 rounded text-xs hover:bg-blue-600 transition">
                                        <i class="fas fa-eye"></i> Dettagli
                                    </a>
                                    <?php if ($status === 'pending'): ?>
                                    <form method="POST" action="api/subscription_actions.php" class="inline" onsubmit="return confirm('Sei sicuro di voler approvare?');">
                                        <input type="hidden" name="subscription_id" value="<?php echo $request['id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="bg-green-500 text-white px-3 py-1 rounded text-xs hover:bg-green-600 transition">
                                            <i class="fas fa-check"></i> Approva
                                        </button>
                                    </form>
                                    <form method="POST" action="api/subscription_actions.php" class="inline" onsubmit="return confirm('Sei sicuro di voler rifiutare?');">
                                        <input type="hidden" name="subscription_id" value="<?php echo $request['id']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="bg-red-500 text-white px-3 py-1 rounded text-xs hover:bg-red-600 transition">
                                            <i class="fas fa-times"></i> Elimina
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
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

<?php include 'views/layouts/footer.php'; ?>

