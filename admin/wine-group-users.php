<?php
/**
 * Wine Group Users Management
 * 
 * Gestione utenti di un gruppo specifico
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/admin/models/WineGroupModel.php';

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

$page_title = 'Gestione Utenti - ' . $group['name'];

// Gestione azioni
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    switch ($_POST['form_action']) {
        case 'assign_user':
            $user_id = $_POST['user_id'];
            
            // Debug: log dell'operazione
            error_log("Tentativo di assegnazione utente $user_id al gruppo $group_id");
            
            $result = WineGroupModel::assignUserToGroup($user_id, $group_id);
            error_log("Risultato assegnazione: " . ($result ? 'successo' : 'fallito'));
            
            if ($result) {
                $response['success'] = true;
                $response['message'] = 'Utente spostato nel gruppo con successo';
            } else {
                $response['message'] = 'Errore nello spostamento dell\'utente';
            }
            break;
            
        case 'remove_user':
            $user_id = $_POST['user_id'];
            if (WineGroupModel::removeUserFromGroup($user_id, $group_id)) {
                $response['success'] = true;
                $response['message'] = 'Utente spostato nel gruppo Wine Club con successo';
            } else {
                $response['message'] = 'Errore nello spostamento dell\'utente';
            }
            break;
    }
    
    if ($response['success']) {
        header('Location: wine-group-users.php?group_id=' . $group_id . '&success=' . urlencode($response['message']));
        exit;
    } else {
        $error_message = $response['message'];
    }
}

// Ottieni dati
$group_users = WineGroupModel::getUsersInGroup($group_id);

// Ottieni utenti disponibili per l'assegnazione
if ($group['is_default']) {
    // Per il gruppo Wine Club, mostra tutti gli utenti che sono attualmente nel Wine Club
    $unassigned_users = []; // Non mostrare utenti aggiuntivi per il gruppo Wine Club
} else {
    // Per altri gruppi, mostra utenti che sono nel Wine Club e possono essere spostati
    $wine_club_users = WineGroupModel::getUsersInGroup(1); // Utenti nel Wine Club
    $unassigned_users = $wine_club_users; // Mostra gli utenti del Wine Club come disponibili
}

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
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]"><?php echo htmlspecialchars($group['name']); ?></h1>
                        <p class="text-sm text-gray-600">Gestione utenti del gruppo</p>
                    </div>
                </div>
                <div class="text-sm text-gray-500">
                    <?php echo count($group_users); ?> utenti in questo gruppo
                </div>
            </div>
        </div>

        <!-- Statistiche gruppo -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Utenti in questo Gruppo</p>
                        <p class="text-2xl font-bold text-[#4a3a5a]"><?php echo count($group_users); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center text-green-600">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Utenti Disponibili</p>
                        <p class="text-2xl font-bold text-[#4a3a5a]"><?php echo count($unassigned_users); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center text-purple-600">
                        <i class="fas fa-wine-bottle"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Vini del Gruppo</p>
                        <p class="text-2xl font-bold text-[#4a3a5a]">
                            <?php 
                            $group_stats = array_filter($groups_stats, function($g) use ($group_id) { return $g['id'] == $group_id; });
                            echo $group_stats ? reset($group_stats)['wine_count'] : 0;
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Utenti assegnati al gruppo -->
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold text-[#4a3a5a]">Utenti in questo Gruppo</h2>
                    <span class="bg-blue-100 text-blue-800 text-sm px-3 py-1 rounded-full">
                        <?php echo count($group_users); ?>
                    </span>
                </div>
                
                <?php if (empty($group_users)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-users text-gray-300 text-4xl mb-4"></i>
                    <p class="text-gray-500">Nessun utente in questo gruppo</p>
                </div>
                <?php else: ?>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach ($group_users as $user): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-[#C9A961]/20 flex items-center justify-center text-[#C9A961] text-sm font-medium">
                                <?php echo strtoupper(substr($user['first_name'] . ' ' . $user['last_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div class="font-medium text-[#4a3a5a]"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                <div class="text-sm text-gray-600"><?php echo htmlspecialchars($user['email']); ?></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-gray-500">
                                In questo gruppo: <?php echo date('d/m/Y', strtotime($user['assigned_at'])); ?>
                            </span>
                            <form method="POST" class="inline">
                                <input type="hidden" name="form_action" value="remove_user">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" onclick="return confirm('Spostare questo utente nel gruppo Wine Club?')" 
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

            <!-- Utenti nel gruppo Wine Club -->
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold text-[#4a3a5a]">Utenti nel Gruppo Wine Club</h2>
                    <span class="bg-green-100 text-green-800 text-sm px-3 py-1 rounded-full">
                        <?php echo count($unassigned_users); ?>
                    </span>
                </div>
                
                <?php if (empty($unassigned_users)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-check-circle text-green-500 text-4xl mb-4"></i>
                    <p class="text-gray-500">Tutti gli utenti sono già in gruppi specifici</p>
                </div>
                <?php else: ?>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach ($unassigned_users as $user): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 text-sm font-medium">
                                <?php echo strtoupper(substr($user['first_name'] . ' ' . $user['last_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div class="font-medium text-[#4a3a5a]"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                <div class="text-sm text-gray-600"><?php echo htmlspecialchars($user['email']); ?></div>
                            </div>
                        </div>
                        <form method="POST" class="inline">
                            <input type="hidden" name="form_action" value="assign_user">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <button type="submit" class="text-green-600 hover:text-green-800">
                                <i class="fas fa-plus"></i>
                            </button>
                        </form>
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
                <a href="wine-group-wines.php?group_id=<?php echo $group_id; ?>" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors flex items-center gap-2">
                    <i class="fas fa-wine-bottle"></i>
                    Gestisci Vini del Gruppo
                </a>
            </div>
        </div>
    </div>
</div>


<?php include 'views/layouts/footer.php'; ?>
