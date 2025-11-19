<?php
/**
 * Wine Collection Management
 * 
 * Gestione della collezione vini del Wine Club
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/admin/models/WineCollectionModel.php';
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

$page_title = 'Gestione Collezione Vini';

// Gestione azioni
$action = $_GET['action'] ?? 'list';
$wine_id = $_GET['wine_id'] ?? null;
$group_id = $_GET['group_id'] ?? null;
$tab = $_GET['tab'] ?? 'wines'; // Tab attivo dall'URL

// Statistiche
$stats = WineCollectionModel::getCollectionStats();
$groups_stats = WineGroupModel::getGroupsStats();

// Gestione form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gestione AJAX per upload/delete immagini
    if (isset($_POST['action']) && ($_POST['action'] === 'upload_wine_image' || $_POST['action'] === 'delete_wine_image')) {
        header('Content-Type: application/json');
        
        if ($_POST['action'] === 'upload_wine_image') {
            $wine_id = $_POST['wine_id'] ?? null;
            if (!$wine_id) {
                echo json_encode(['success' => false, 'error' => 'ID vino non valido']);
                exit;
            }
            
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $image_path = handleImageUpload($_FILES['image']);
                if ($image_path) {
                    WineCollectionModel::updateWine($wine_id, ['image_path' => $image_path]);
                    echo json_encode(['success' => true, 'image_path' => $image_path]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Errore nel caricamento dell\'immagine']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Nessuna immagine caricata']);
            }
        } elseif ($_POST['action'] === 'delete_wine_image') {
            $wine_id = $_POST['wine_id'] ?? null;
            if (!$wine_id) {
                echo json_encode(['success' => false, 'error' => 'ID vino non valido']);
                exit;
            }
            
            $wine = WineCollectionModel::getWineById($wine_id);
            if ($wine && $wine['image_path']) {
                // Elimina file fisico
                $fullPath = BASEPATH . '/' . $wine['image_path'];
                if (file_exists($fullPath)) {
                    unlink($fullPath);
                }
                
                // Aggiorna database
                WineCollectionModel::updateWine($wine_id, ['image_path' => null]);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Nessuna immagine da eliminare']);
            }
        }
        exit;
    }
    
    $response = ['success' => false, 'message' => ''];
    
    switch ($_POST['form_action']) {
        case 'create_wine':
            $wine_data = [
                'name' => $_POST['name'],
                'vintage' => $_POST['vintage'],
                'description' => $_POST['description'],
                'characteristics' => $_POST['characteristics'],
                'available_bottles' => $_POST['available_bottles'],
                'format' => $_POST['format'],
                'member_price' => $_POST['member_price'],
                'low_stock_threshold' => $_POST['low_stock_threshold'] ?? 5
            ];
            
            // Gestione upload immagine
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $image_path = handleImageUpload($_FILES['image']);
                if ($image_path) {
                    $wine_data['image_path'] = $image_path;
                }
            }
            
            if (WineCollectionModel::createWine($wine_data)) {
                $response['success'] = true;
                $response['message'] = 'Vino creato con successo';
            } else {
                $response['message'] = 'Errore nella creazione del vino';
            }
            break;
            
        case 'update_wine':
            // Prendi l'ID del vino da POST (dal form) o da GET (se presente)
            $wine_id_to_update = $_POST['wine_id'] ?? $_GET['wine_id'] ?? null;
            
            if (!$wine_id_to_update) {
                $response['message'] = 'ID vino non valido';
                break;
            }
            
            $wine_data = [
                'name' => $_POST['name'],
                'vintage' => $_POST['vintage'],
                'description' => $_POST['description'],
                'characteristics' => $_POST['characteristics'],
                'available_bottles' => $_POST['available_bottles'],
                'format' => $_POST['format'],
                'member_price' => $_POST['member_price'],
                'low_stock_threshold' => $_POST['low_stock_threshold']
            ];
            
            // Gestione upload immagine
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $image_path = handleImageUpload($_FILES['image']);
                if ($image_path) {
                    $wine_data['image_path'] = $image_path;
                }
            }
            
            if (WineCollectionModel::updateWine($wine_id_to_update, $wine_data)) {
                $response['success'] = true;
                $response['message'] = 'Vino aggiornato con successo';
            } else {
                $response['message'] = 'Errore nell\'aggiornamento del vino';
            }
            break;
            
        case 'delete_wine':
            if (WineCollectionModel::deleteWine($wine_id)) {
                $response['success'] = true;
                $response['message'] = 'Vino eliminato con successo';
            } else {
                $response['message'] = 'Errore nell\'eliminazione del vino';
            }
            break;
            
        case 'create_group':
            $group_data = [
                'name' => $_POST['name'],
                'description' => $_POST['description']
            ];
            
            if (WineGroupModel::createGroup($group_data)) {
                $response['success'] = true;
                $response['message'] = 'Gruppo creato con successo';
            } else {
                $response['message'] = 'Errore nella creazione del gruppo';
            }
            break;
            
        case 'update_group':
            $group_data = [
                'name' => $_POST['name'],
                'description' => $_POST['description']
            ];
            
            if (WineGroupModel::updateGroup($group_id, $group_data)) {
                $response['success'] = true;
                $response['message'] = 'Gruppo aggiornato con successo';
            } else {
                $response['message'] = 'Errore nell\'aggiornamento del gruppo';
            }
            break;
    }
    
    if ($response['success']) {
        header('Location: wine-collection.php?success=' . urlencode($response['message']));
        exit;
    } else {
        $error_message = $response['message'];
    }
}

// Ottieni dati per la visualizzazione
$wines = WineCollectionModel::getAllWines(['is_active' => 1]);
$groups = WineGroupModel::getAllGroups(['is_active' => 1]);
$low_stock_wines = WineCollectionModel::getLowStockWines();

// Vino selezionato per modifica
$selected_wine = null;
if ($wine_id && $action === 'edit') {
    $selected_wine = WineCollectionModel::getWineById($wine_id);
}

// Gruppo selezionato per modifica
$selected_group = null;
if ($group_id && $action === 'edit_group') {
    $selected_group = WineGroupModel::getGroupById($group_id);
}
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
                    <div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
                        <i class="fas fa-wine-bottle"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]">Gestione Collezione Vini</h1>
                        <p class="text-sm text-gray-600">Gestisci la collezione esclusiva del Wine Club</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button onclick="showCreateWineModal()" class="bg-[#C9A961] text-white px-4 py-2 rounded-lg hover:bg-[#A39067] transition-all duration-200 flex items-center gap-2">
                        <i class="fas fa-plus"></i>
                        Nuovo Vino
                    </button>
                    <button onclick="showCreateGroupModal()" class="bg-[#4a3a5a] text-white px-4 py-2 rounded-lg hover:bg-[#3a2a4a] transition-all duration-200 flex items-center gap-2">
                        <i class="fas fa-users"></i>
                        Nuovo Gruppo
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistiche -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600">
                        <i class="fas fa-wine-bottle"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Vini Totali</p>
                        <p class="text-2xl font-bold text-[#4a3a5a]"><?php echo $stats['total_wines'] ?? 0; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center text-green-600">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Bottiglie Totali</p>
                        <p class="text-2xl font-bold text-[#4a3a5a]"><?php echo $stats['total_bottles'] ?? 0; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-orange-100 flex items-center justify-center text-orange-600">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Scorte Basse</p>
                        <p class="text-2xl font-bold text-[#4a3a5a]"><?php echo $stats['low_stock_wines'] ?? 0; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-xl p-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center text-purple-600">
                        <i class="fas fa-euro-sign"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Prezzo Medio</p>
                        <p class="text-2xl font-bold text-[#4a3a5a]">€<?php echo number_format($stats['avg_price'] ?? 0, 0); ?></p>
                    </div>
                </div>
            </div>
        </div>


        <!-- Tab Content -->
        <div id="tab-content">
            <!-- Tab Vini -->
            <div id="tab-wines-content" class="tab-content <?php echo $tab !== 'wines' ? 'hidden' : ''; ?>">
                <div class="glass-card rounded-xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-semibold text-[#4a3a5a]">Lista Vini</h2>
                        <div class="flex gap-2">
                            <input type="text" id="search-wines" placeholder="Cerca vini..." class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                            <select id="filter-format" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                                <option value="">Tutti i formati</option>
                                <option value="0.75L">0.75L</option>
                                <option value="1.5L">Magnum</option>
                                <option value="3L">Jeroboam</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left py-3 px-4 font-medium text-gray-700">Foto</th>
                                    <th class="text-left py-3 px-4 font-medium text-gray-700">Vino</th>
                                    <th class="text-left py-3 px-4 font-medium text-gray-700">Annata</th>
                                    <th class="text-left py-3 px-4 font-medium text-gray-700">Formato</th>
                                    <th class="text-left py-3 px-4 font-medium text-gray-700">Disponibilità</th>
                                    <th class="text-left py-3 px-4 font-medium text-gray-700">Prezzo</th>
                                    <th class="text-left py-3 px-4 font-medium text-gray-700">Gruppi</th>
                                    <th class="text-left py-3 px-4 font-medium text-gray-700">Azioni</th>
                                </tr>
                            </thead>
                            <tbody id="wines-table-body">
                                <?php foreach ($wines as $wine): ?>
                                <tr class="border-b border-gray-100 hover:bg-gray-50">
                                    <td class="py-3 px-4">
                                        <?php if (!empty($wine['image_path'])): ?>
                                        <?php 
                                        // Aggiungi cache busting
                                        $imageUrl = BASE_URL . '/' . $wine['image_path'];
                                        $fullImagePath = BASEPATH . '/' . $wine['image_path'];
                                        if (file_exists($fullImagePath)) {
                                            $imageUrl .= '?v=' . filemtime($fullImagePath);
                                        } else {
                                            $imageUrl .= '?v=' . time();
                                        }
                                        ?>
                                        <img src="<?php echo htmlspecialchars($imageUrl); ?>" 
                                             alt="<?php echo htmlspecialchars($wine['name']); ?>" 
                                             class="w-16 h-16 object-cover rounded-lg">
                                        <?php else: ?>
                                        <div class="w-16 h-16 bg-gray-200 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-wine-bottle text-gray-400"></i>
                                        </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div>
                                            <div class="font-medium text-[#4a3a5a]"><?php echo htmlspecialchars($wine['name']); ?></div>
                                            <div class="text-sm text-gray-600"><?php echo htmlspecialchars(substr($wine['description'], 0, 50)) . '...'; ?></div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-gray-700"><?php echo $wine['vintage']; ?></td>
                                    <td class="py-3 px-4 text-gray-700"><?php echo $wine['format']; ?></td>
                                    <td class="py-3 px-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $wine['is_low_stock'] ? 'bg-orange-100 text-orange-800' : 'bg-green-100 text-green-800'; ?>">
                                            <?php echo $wine['available_bottles']; ?> bottiglie
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-gray-700">€<?php echo number_format($wine['member_price'], 2); ?></td>
                                    <td class="py-3 px-4">
                                        <?php
                                        // Ottieni i gruppi assegnati a questo vino
                                        $wine_groups = db_fetch_all("
                                            SELECT wcg.name 
                                            FROM wine_club_groups wcg
                                            JOIN wine_group_assignments wga ON wcg.id = wga.group_id
                                            WHERE wga.wine_id = ? AND wcg.is_active = 1
                                        ", [$wine['id']], 'i');
                                        
                                        if (!empty($wine_groups)) {
                                            $group_names = array_column($wine_groups, 'name');
                                            echo implode(', ', $group_names);
                                        } else {
                                            echo '<span class="text-gray-400 text-sm">Nessun gruppo</span>';
                                        }
                                        ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex gap-2">
                                            <button onclick="editWine(<?php echo $wine['id']; ?>)" class="text-blue-600 hover:text-blue-800" title="Modifica vino">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="manageWineGroups(<?php echo $wine['id']; ?>)" class="text-purple-600 hover:text-purple-800" title="Gestisci gruppi">
                                                <i class="fas fa-users"></i>
                                            </button>
                                            <button onclick="updateStock(<?php echo $wine['id']; ?>, <?php echo $wine['available_bottles']; ?>)" class="text-green-600 hover:text-green-800" title="Aggiorna scorte">
                                                <i class="fas fa-boxes"></i>
                                            </button>
                                            <button onclick="deleteWine(<?php echo $wine['id']; ?>)" class="text-red-600 hover:text-red-800" title="Elimina vino">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab Gruppi -->
            <div id="tab-groups-content" class="tab-content <?php echo $tab !== 'groups' ? 'hidden' : ''; ?>">
                <div class="glass-card rounded-xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-semibold text-[#4a3a5a]">Gestione Gruppi</h2>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($groups_stats as $group): ?>
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="font-medium text-[#4a3a5a]"><?php echo htmlspecialchars($group['name']); ?></h3>
                                <?php if ($group['is_default']): ?>
                                <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full">Predefinito</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars($group['description'] ?? ''); ?></p>
                            <div class="flex justify-between text-sm text-gray-500 mb-3">
                                <?php if (!($group['is_default'] && $group['user_count'] == 0)): ?>
                                <span><?php echo $group['user_count']; ?> utenti</span>
                                <?php else: ?>
                                <span></span>
                                <?php endif; ?>
                                <span><?php echo $group['wine_count']; ?> vini</span>
                            </div>
                            <div class="flex gap-2 flex-wrap">
                                <button onclick="editGroup(<?php echo $group['id']; ?>)" class="text-blue-600 hover:text-blue-800 text-sm">
                                    <i class="fas fa-edit mr-1"></i>Modifica
                                </button>
                                <button onclick="manageGroupUsers(<?php echo $group['id']; ?>)" class="text-green-600 hover:text-green-800 text-sm">
                                    <i class="fas fa-users mr-1"></i>Utenti
                                </button>
                                <button onclick="manageGroupWines(<?php echo $group['id']; ?>)" class="text-purple-600 hover:text-purple-800 text-sm">
                                    <i class="fas fa-wine-bottle mr-1"></i>Vini
                                </button>
                                <?php if (!$group['is_default']): ?>
                                <button onclick="deleteGroup(<?php echo $group['id']; ?>)" class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fas fa-trash mr-1"></i>Elimina
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Tab Scorte Basse -->
            <div id="tab-low-stock-content" class="tab-content <?php echo $tab !== 'low-stock' ? 'hidden' : ''; ?>">
                <div class="glass-card rounded-xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-semibold text-[#4a3a5a]">Vini con Scorte Basse</h2>
                    </div>
                    
                    <?php if (empty($low_stock_wines)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-check-circle text-green-500 text-4xl mb-4"></i>
                        <p class="text-gray-600">Nessun vino con scorte basse</p>
                    </div>
                    <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($low_stock_wines as $wine): ?>
                        <div class="border border-orange-200 rounded-lg p-4 bg-orange-50">
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="font-medium text-[#4a3a5a]"><?php echo htmlspecialchars($wine['name']); ?></h3>
                                <span class="bg-orange-100 text-orange-800 text-xs px-2 py-1 rounded-full">
                                    <?php echo $wine['available_bottles']; ?> bottiglie
                                </span>
                            </div>
                            <p class="text-sm text-gray-600 mb-2"><?php echo $wine['vintage']; ?> - <?php echo $wine['format']; ?></p>
                            <p class="text-sm text-gray-500 mb-3">Soglia: <?php echo $wine['low_stock_threshold']; ?> bottiglie</p>
                            <div class="flex gap-2 flex-wrap">
                                <button onclick="updateStock(<?php echo $wine['id']; ?>, <?php echo $wine['available_bottles']; ?>)" class="text-green-600 hover:text-green-800 text-sm">
                                    <i class="fas fa-boxes mr-1"></i>Aggiorna Scorte
                                </button>
                                <button onclick="editWine(<?php echo $wine['id']; ?>)" class="text-blue-600 hover:text-blue-800 text-sm">
                                    <i class="fas fa-edit mr-1"></i>Modifica
                                </button>
                                <button onclick="deleteWine(<?php echo $wine['id']; ?>)" class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fas fa-trash mr-1"></i>Elimina
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modali -->
<?php include 'views/modals/wine-modal.php'; ?>
<?php include 'views/modals/group-modal.php'; ?>

<script>
// Gestione tab - inizializza il tab corretto al caricamento
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const tab = urlParams.get('tab') || 'wines';
    showTab(tab);
});

// Gestione tab
function showTab(tabName) {
    // Nascondi tutti i contenuti
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.add('hidden');
    });
    
    // Mostra il contenuto selezionato
    const contentElement = document.getElementById('tab-' + tabName + '-content');
    if (contentElement) {
        contentElement.classList.remove('hidden');
    }
    
    // Aggiorna l'URL senza ricaricare la pagina
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.pushState({}, '', url);
}

// Funzioni per gestione vini
function editWine(wineId) {
    // Carica i dati del vino via AJAX
    fetch(`api/wine-collection-api.php?action=wine&id=${wineId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showWineModal(data.data);
            } else {
                alert('Errore nel caricamento del vino: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            alert('Errore nel caricamento del vino');
        });
}

function deleteWine(wineId) {
    if (confirm('Sei sicuro di voler eliminare questo vino?')) {
        fetch(`api/wine-collection-api.php?action=wine&id=${wineId}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Vino eliminato con successo');
                location.reload();
            } else {
                alert('Errore nell\'eliminazione del vino: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            alert('Errore nell\'eliminazione del vino');
        });
    }
}

function showCreateWineModal() {
    showWineModal();
}

function showCreateGroupModal() {
    showGroupModal();
}

function updateStock(wineId, currentStock) {
    const newStock = prompt(`Aggiorna scorte per questo vino:\n\nScorte attuali: ${currentStock}`, currentStock);
    
    if (newStock !== null && newStock !== '' && !isNaN(newStock)) {
        const quantity = parseInt(newStock);
        if (quantity < 0) {
            alert('Le scorte non possono essere negative');
            return;
        }
        
        fetch('api/wine-collection-api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'update_stock',
                wine_id: wineId,
                quantity: quantity
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Scorte aggiornate con successo');
                location.reload();
            } else {
                alert('Errore nell\'aggiornamento delle scorte: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            alert('Errore nell\'aggiornamento delle scorte');
        });
    }
}

function editGroup(groupId) {
    // Carica i dati del gruppo via AJAX
    fetch(`api/wine-groups-api.php?action=group&id=${groupId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showGroupModal(data.data);
            } else {
                alert('Errore nel caricamento del gruppo: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            alert('Errore nel caricamento del gruppo');
        });
}

function manageGroupUsers(groupId) {
    window.location.href = 'wine-group-users.php?group_id=' + groupId;
}

function manageGroupWines(groupId) {
    window.location.href = 'wine-group-wines.php?group_id=' + groupId;
}

function manageWineGroups(wineId) {
    window.location.href = 'wine-groups-management.php?wine_id=' + wineId;
}

function deleteGroup(groupId) {
    if (confirm('Sei sicuro di voler eliminare questo gruppo?')) {
        fetch(`api/wine-groups-api.php?action=group&id=${groupId}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Gruppo eliminato con successo');
                location.reload();
            } else {
                alert('Errore nell\'eliminazione del gruppo: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            alert('Errore nell\'eliminazione del gruppo');
        });
    }
}

// Filtri
document.getElementById('search-wines').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#wines-table-body tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

document.getElementById('filter-format').addEventListener('change', function() {
    const format = this.value;
    const rows = document.querySelectorAll('#wines-table-body tr');
    
    rows.forEach(row => {
        const formatCell = row.cells[2];
        if (format === '' || formatCell.textContent.includes(format)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});
</script>

<?php
/**
 * Gestisce l'upload delle immagini per i vini
 */
function handleImageUpload($file) {
    // Verifica che sia un'immagine
    $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowed_types)) {
        return false;
    }
    
    // Verifica dimensione (max 10MB)
    if ($file['size'] > 10 * 1024 * 1024) {
        return false;
    }
    
    // Crea directory se non esiste
    $upload_dir = BASEPATH . '/uploads/wine-collection/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Genera nome file unico
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'wine_' . time() . '_' . uniqid() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Sposta il file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return 'uploads/wine-collection/' . $filename;
    }
    
    return false;
}
?>

<?php include 'views/layouts/footer.php'; ?>
