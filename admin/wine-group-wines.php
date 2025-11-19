<?php
/**
 * Wine Group Wines Management
 * 
 * Gestione vini di un gruppo specifico
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/admin/models/WineGroupModel.php';
require_once BASEPATH . '/admin/models/WineCollectionModel.php';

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

$group_id = $_GET['group_id'] ?? null;
if (!$group_id) {
    header('Location: wine-collection.php');
    exit;
}

$group = WineGroupModel::getGroupById($group_id);
if (!$group) {
    header('Location: wine-collection.php');
    exit;
}

$page_title = 'Gestione Vini - ' . $group['name'];

// Gestione azioni
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    switch ($_POST['form_action']) {
        case 'assign_wine':
            $wine_id = $_POST['wine_id'];
            if (WineGroupModel::assignWineToGroup($wine_id, $group_id)) {
                $response['success'] = true;
                $response['message'] = 'Vino assegnato al gruppo con successo';
            } else {
                $response['message'] = 'Errore nell\'assegnazione del vino';
            }
            break;
            
        case 'remove_wine':
            $wine_id = $_POST['wine_id'];
            if (WineGroupModel::removeWineFromGroup($wine_id, $group_id)) {
                $response['success'] = true;
                $response['message'] = 'Vino rimosso dal gruppo con successo';
            } else {
                $response['message'] = 'Errore nella rimozione del vino';
            }
            break;
    }
    
    if ($response['success']) {
        header('Location: wine-group-wines.php?group_id=' . $group_id . '&success=' . urlencode($response['message']));
        exit;
    } else {
        $error_message = $response['message'];
    }
}

// Ottieni dati
$group_wines = WineGroupModel::getGroupWines($group_id);
$available_wines = WineGroupModel::getAvailableWinesForGroup($group_id);
$groups_stats = WineGroupModel::getGroupsStats();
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
        <!-- Navigation Menu -->
        <?php include 'views/wine-collection-nav.php'; ?>
        
        <!-- Header -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button onclick="history.back()" class="text-gray-600 hover:text-gray-800">
                        <i class="fas fa-arrow-left text-xl"></i>
                    </button>
                    <div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
                        <i class="fas fa-wine-bottle"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]"><?php echo htmlspecialchars($group['name']); ?></h1>
                        <p class="text-sm text-gray-600">Gestione vini del gruppo</p>
                    </div>
                </div>
                <div class="text-sm text-gray-500">
                    <?php echo count($group_wines); ?> vini assegnati
                </div>
            </div>
        </div>

        <!-- Statistiche gruppo -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center text-purple-600">
                        <i class="fas fa-wine-bottle"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Vini Assegnati</p>
                        <p class="text-2xl font-bold text-[#4a3a5a]"><?php echo count($group_wines); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center text-green-600">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Vini Disponibili</p>
                        <p class="text-2xl font-bold text-[#4a3a5a]"><?php echo count($available_wines); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Utenti del Gruppo</p>
                        <p class="text-2xl font-bold text-[#4a3a5a]">
                            <?php 
                            $group_stats = array_filter($groups_stats, function($g) use ($group_id) { return $g['id'] == $group_id; });
                            echo $group_stats ? reset($group_stats)['user_count'] : 0;
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Vini assegnati al gruppo -->
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold text-[#4a3a5a]">Vini del Gruppo</h2>
                    <span class="bg-purple-100 text-purple-800 text-sm px-3 py-1 rounded-full">
                        <?php echo count($group_wines); ?>
                    </span>
                </div>
                
                <?php if (empty($group_wines)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-wine-bottle text-gray-300 text-4xl mb-4"></i>
                    <p class="text-gray-500">Nessun vino assegnato a questo gruppo</p>
                </div>
                <?php else: ?>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach ($group_wines as $wine): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-[#C9A961]/20 flex items-center justify-center text-[#C9A961] text-sm font-medium">
                                <i class="fas fa-wine-bottle"></i>
                            </div>
                            <div>
                                <div class="font-medium text-[#4a3a5a]"><?php echo htmlspecialchars($wine['name']); ?></div>
                                <div class="text-sm text-gray-600">
                                    <?php echo $wine['vintage']; ?> - <?php echo $wine['format']; ?> - 
                                    <span class="<?php echo $wine['is_low_stock'] ? 'text-orange-600' : 'text-green-600'; ?>">
                                        <?php echo $wine['available_bottles']; ?> bottiglie
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-medium text-[#4a3a5a]">€<?php echo number_format($wine['member_price'], 2); ?></span>
                            <form method="POST" class="inline">
                                <input type="hidden" name="form_action" value="remove_wine">
                                <input type="hidden" name="wine_id" value="<?php echo $wine['id']; ?>">
                                <button type="submit" onclick="return confirm('Rimuovere questo vino dal gruppo?')" 
                                        class="text-red-600 hover:text-red-800">
                                    <i class="fas fa-times"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Vini disponibili per assegnazione -->
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold text-[#4a3a5a]">Vini Disponibili</h2>
                    <span class="bg-green-100 text-green-800 text-sm px-3 py-1 rounded-full">
                        <?php echo count($available_wines); ?>
                    </span>
                </div>
                
                <?php if (empty($available_wines)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-check-circle text-green-500 text-4xl mb-4"></i>
                    <p class="text-gray-500">Tutti i vini sono già assegnati a questo gruppo</p>
                </div>
                <?php else: ?>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach ($available_wines as $wine): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 text-sm font-medium">
                                <i class="fas fa-wine-bottle"></i>
                            </div>
                            <div>
                                <div class="font-medium text-[#4a3a5a]"><?php echo htmlspecialchars($wine['name']); ?></div>
                                <div class="text-sm text-gray-600">
                                    <?php echo $wine['vintage']; ?> - <?php echo $wine['format']; ?> - 
                                    <span class="<?php echo $wine['is_low_stock'] ? 'text-orange-600' : 'text-green-600'; ?>">
                                        <?php echo $wine['available_bottles']; ?> bottiglie
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-medium text-[#4a3a5a]">€<?php echo number_format($wine['member_price'], 2); ?></span>
                            <form method="POST" class="inline">
                                <input type="hidden" name="form_action" value="assign_wine">
                                <input type="hidden" name="wine_id" value="<?php echo $wine['id']; ?>">
                                <button type="submit" class="text-green-600 hover:text-green-800">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Azioni rapide -->
        <div class="glass-card rounded-xl p-6 mt-6">
            <h3 class="text-lg font-semibold text-[#4a3a5a] mb-4">Azioni Rapide</h3>
            <div class="flex gap-3">
                <a href="wine-group-users.php?group_id=<?php echo $group_id; ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2">
                    <i class="fas fa-users"></i>
                    Gestisci Utenti del Gruppo
                </a>
                <a href="wine-collection.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors flex items-center gap-2">
                    <i class="fas fa-arrow-left"></i>
                    Torna alla Collezione
                </a>
            </div>
        </div>
    </div>
</div>


<?php include 'views/layouts/footer.php'; ?>
