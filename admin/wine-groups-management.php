<?php
/**
 * Wine Groups Management
 * 
 * Gestione gruppi per un vino specifico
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

$wine_id = $_GET['wine_id'] ?? null;
if (!$wine_id) {
    header('Location: wine-collection.php');
    exit;
}

$wine = WineCollectionModel::getWineById($wine_id);
if (!$wine) {
    header('Location: wine-collection.php');
    exit;
}

$page_title = 'Gestione Gruppi - ' . $wine['name'];

// Gestione azioni
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    switch ($_POST['form_action']) {
        case 'assign_wine_to_group':
            $group_id = $_POST['group_id'];
            if (WineGroupModel::assignWineToGroup($wine_id, $group_id)) {
                $response['success'] = true;
                $response['message'] = 'Vino assegnato al gruppo con successo';
            } else {
                $response['message'] = 'Errore nell\'assegnazione del vino al gruppo';
            }
            break;
            
        case 'remove_wine_from_group':
            $group_id = $_POST['group_id'];
            if (WineGroupModel::removeWineFromGroup($wine_id, $group_id)) {
                $response['success'] = true;
                $response['message'] = 'Vino rimosso dal gruppo con successo';
            } else {
                $response['message'] = 'Errore nella rimozione del vino dal gruppo';
            }
            break;
    }
    
    if ($response['success']) {
        header('Location: wine-groups-management.php?wine_id=' . $wine_id . '&success=' . urlencode($response['message']));
        exit;
    } else {
        $error_message = $response['message'];
    }
}

// Ottieni dati
$assigned_groups = db_fetch_all("
    SELECT wcg.*
    FROM wine_club_groups wcg
    JOIN wine_group_assignments wga ON wcg.id = wga.group_id
    WHERE wga.wine_id = ? AND wcg.is_active = 1
    ORDER BY wcg.name ASC
", [$wine_id], 'i');

$available_groups = db_fetch_all("
    SELECT wcg.*
    FROM wine_club_groups wcg
    WHERE wcg.is_active = 1 
    AND wcg.id NOT IN (
        SELECT group_id FROM wine_group_assignments WHERE wine_id = ?
    )
    ORDER BY wcg.name ASC
", [$wine_id], 'i');

$all_groups = WineGroupModel::getAllGroups(['is_active' => 1]);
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
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]"><?php echo htmlspecialchars($wine['name']); ?></h1>
                        <p class="text-sm text-gray-600">Gestione gruppi per questo vino</p>
                    </div>
                </div>
                <div class="text-sm text-gray-500">
                    <?php echo count($assigned_groups); ?> gruppi assegnati
                </div>
            </div>
        </div>

        <!-- Informazioni vino -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="text-center">
                    <div class="text-2xl font-bold text-[#4a3a5a]"><?php echo $wine['vintage']; ?></div>
                    <div class="text-sm text-gray-600">Annata</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-[#4a3a5a]"><?php echo $wine['format']; ?></div>
                    <div class="text-sm text-gray-600">Formato</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-[#4a3a5a]"><?php echo $wine['available_bottles']; ?></div>
                    <div class="text-sm text-gray-600">Bottiglie</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-[#4a3a5a]">€<?php echo number_format($wine['member_price'], 2); ?></div>
                    <div class="text-sm text-gray-600">Prezzo</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Gruppi assegnati -->
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold text-[#4a3a5a]">Gruppi Assegnati</h2>
                    <span class="bg-purple-100 text-purple-800 text-sm px-3 py-1 rounded-full">
                        <?php echo count($assigned_groups); ?>
                    </span>
                </div>
                
                <?php if (empty($assigned_groups)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-users text-gray-300 text-4xl mb-4"></i>
                    <p class="text-gray-500">Nessun gruppo assegnato a questo vino</p>
                </div>
                <?php else: ?>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach ($assigned_groups as $group): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-[#C9A961]/20 flex items-center justify-center text-[#C9A961] text-sm font-medium">
                                <i class="fas fa-users"></i>
                            </div>
                            <div>
                                <div class="font-medium text-[#4a3a5a]"><?php echo htmlspecialchars($group['name']); ?></div>
                                <div class="text-sm text-gray-600"><?php echo htmlspecialchars($group['description'] ?? ''); ?></div>
                            </div>
                        </div>
                        <form method="POST" class="inline">
                            <input type="hidden" name="form_action" value="remove_wine_from_group">
                            <input type="hidden" name="group_id" value="<?php echo $group['id']; ?>">
                            <button type="submit" onclick="return confirm('Rimuovere questo vino dal gruppo?')" 
                                    class="text-red-600 hover:text-red-800">
                                <i class="fas fa-times"></i>
                            </button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Gruppi disponibili -->
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold text-[#4a3a5a]">Gruppi Disponibili</h2>
                    <span class="bg-green-100 text-green-800 text-sm px-3 py-1 rounded-full">
                        <?php echo count($available_groups); ?>
                    </span>
                </div>
                
                <?php if (empty($available_groups)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-check-circle text-green-500 text-4xl mb-4"></i>
                    <p class="text-gray-500">Tutti i gruppi sono già assegnati a questo vino</p>
                </div>
                <?php else: ?>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach ($available_groups as $group): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 text-sm font-medium">
                                <i class="fas fa-users"></i>
                            </div>
                            <div>
                                <div class="font-medium text-[#4a3a5a]"><?php echo htmlspecialchars($group['name']); ?></div>
                                <div class="text-sm text-gray-600"><?php echo htmlspecialchars($group['description'] ?? ''); ?></div>
                            </div>
                        </div>
                        <form method="POST" class="inline">
                            <input type="hidden" name="form_action" value="assign_wine_to_group">
                            <input type="hidden" name="group_id" value="<?php echo $group['id']; ?>">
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
                <button onclick="assignToAllGroups()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                    <i class="fas fa-plus-circle"></i>
                    Assegna a Tutti i Gruppi
                </button>
                <button onclick="removeFromAllGroups()" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                    <i class="fas fa-minus-circle"></i>
                    Rimuovi da Tutti i Gruppi
                </button>
                <a href="wine-collection.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors flex items-center gap-2">
                    <i class="fas fa-arrow-left"></i>
                    Torna alla Collezione
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function assignToAllGroups() {
    if (confirm('Assegnare questo vino a tutti i gruppi disponibili?')) {
        // Implementa assegnazione di massa
        alert('Funzionalità da implementare');
    }
}

function removeFromAllGroups() {
    if (confirm('Rimuovere questo vino da tutti i gruppi?')) {
        // Implementa rimozione di massa
        alert('Funzionalità da implementare');
    }
}
</script>

<?php include 'views/layouts/footer.php'; ?>
