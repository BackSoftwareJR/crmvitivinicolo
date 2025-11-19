<?php
/**
 * Wine Club Events Management
 * 
 * Gestione eventi dedicati del Wine Club
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/admin/models/WineClubEventsModel.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

$page_title = 'Gestione Eventi Wine Club';

// Filtri
$filters = [
    'month' => $_GET['month'] ?? '',
    'year' => $_GET['year'] ?? '',
    'access_type' => $_GET['access_type'] ?? '',
    'is_active' => $_GET['is_active'] ?? '1',
    'search' => $_GET['search'] ?? ''
];

// Gestione form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    $action = $_POST['form_action'] ?? '';
    $event_id = $_POST['event_id'] ?? null;
    
    switch ($action) {
        case 'create_event':
        case 'update_event':
            $event_data = [
                'title' => $_POST['title'],
                'description' => $_POST['description'] ?? '',
                'event_date' => $_POST['event_date'],
                'end_date' => !empty($_POST['end_date']) ? $_POST['end_date'] : null,
                'access_type' => $_POST['access_type'],
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'email_subject' => $_POST['email_subject'] ?? null,
                'sort_order' => $_POST['sort_order'] ?? 0
            ];
            
            if ($action === 'create_event') {
                if (WineClubEventsModel::createEvent($event_data)) {
                    $response['success'] = true;
                    $response['message'] = 'Evento creato con successo';
                } else {
                    $response['message'] = 'Errore nella creazione dell\'evento';
                }
            } else {
                if (WineClubEventsModel::updateEvent($event_id, $event_data)) {
                    $response['success'] = true;
                    $response['message'] = 'Evento aggiornato con successo';
                } else {
                    $response['message'] = 'Errore nell\'aggiornamento dell\'evento';
                }
            }
            break;
            
        case 'delete_event':
            if (WineClubEventsModel::deleteEvent($event_id)) {
                $response['success'] = true;
                $response['message'] = 'Evento eliminato con successo';
            } else {
                $response['message'] = 'Errore nell\'eliminazione dell\'evento';
            }
            break;
    }
    
    if ($response['success']) {
        header('Location: wine-club-events-management.php?success=' . urlencode($response['message']));
        exit;
    } else {
        $error_message = $response['message'];
    }
}

// Ottieni eventi
$events = WineClubEventsModel::getAllEvents($filters);
$stats = WineClubEventsModel::getStats();

// Evento selezionato per modifica
$selected_event = null;
if (isset($_GET['edit']) && $_GET['edit']) {
    $selected_event = WineClubEventsModel::getEventById($_GET['edit']);
}

// Anni disponibili per filtro
$years = [];
try {
    $year_results = db_fetch_all("SELECT DISTINCT event_year FROM wine_club_events ORDER BY event_year DESC");
    foreach ($year_results as $yr) {
        $years[] = $yr['event_year'];
    }
} catch (Exception $e) {
    $years = [date('Y'), date('Y') + 1];
}
if (empty($years)) {
    $years = [date('Y'), date('Y') + 1];
}

$months = [
    1 => 'Gennaio', 2 => 'Febbraio', 3 => 'Marzo', 4 => 'Aprile',
    5 => 'Maggio', 6 => 'Giugno', 7 => 'Luglio', 8 => 'Agosto',
    9 => 'Settembre', 10 => 'Ottobre', 11 => 'Novembre', 12 => 'Dicembre'
];

$access_types = [
    'all' => 'Aperto a tutti',
    'wine_club' => 'Solo membri Wine Club',
    'adopters' => 'Solo adottanti',
    'experience_purchase' => 'Solo per chi acquista esperienza'
];
?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="assets/css/cantina-style.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<?php include 'views/layouts/cantina-header.php'; ?>

<div class="cantina-container">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div class="flex items-center gap-3">
                    <div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]">Gestione Eventi Wine Club</h1>
                        <p class="text-sm text-gray-600">Gestisci gli eventi dedicati del Wine Club</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <a href="wineclub.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition-all duration-200 flex items-center gap-2">
                        <i class="fas fa-arrow-left"></i>
                        Torna indietro
                    </a>
                    <button onclick="showCreateEventModal()" class="bg-[#C9A961] text-white px-4 py-2 rounded-lg hover:bg-[#A39067] transition-all duration-200 flex items-center gap-2">
                        <i class="fas fa-plus"></i>
                        Nuovo Evento
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistiche -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="glass-card rounded-xl p-6">
                <div class="text-center">
                    <div class="text-3xl font-bold text-[#C9A961]"><?php echo $stats['total']; ?></div>
                    <div class="text-sm text-gray-600 mt-2">Totale Eventi</div>
                </div>
            </div>
            <div class="glass-card rounded-xl p-6">
                <div class="text-center">
                    <div class="text-3xl font-bold text-[#C9A961]"><?php echo $stats['active']; ?></div>
                    <div class="text-sm text-gray-600 mt-2">Eventi Attivi</div>
                </div>
            </div>
            <div class="glass-card rounded-xl p-6">
                <div class="text-center">
                    <div class="text-3xl font-bold text-[#C9A961]"><?php echo $stats['upcoming']; ?></div>
                    <div class="text-sm text-gray-600 mt-2">In Programma</div>
                </div>
            </div>
            <div class="glass-card rounded-xl p-6">
                <div class="text-center">
                    <div class="text-2xl font-bold text-[#C9A961]"><?php echo count($events); ?></div>
                    <div class="text-sm text-gray-600 mt-2">Risultati Filtrati</div>
                </div>
            </div>
        </div>

        <!-- Filtri -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Cerca</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($filters['search']); ?>" 
                           placeholder="Titolo o descrizione..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mese</label>
                    <select name="month" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                        <option value="">Tutti i mesi</option>
                        <?php foreach ($months as $num => $name): ?>
                            <option value="<?php echo $num; ?>" <?php echo $filters['month'] == $num ? 'selected' : ''; ?>>
                                <?php echo $name; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Anno</label>
                    <select name="year" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                        <option value="">Tutti gli anni</option>
                        <?php foreach ($years as $yr): ?>
                            <option value="<?php echo $yr; ?>" <?php echo $filters['year'] == $yr ? 'selected' : ''; ?>>
                                <?php echo $yr; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tipo Accesso</label>
                    <select name="access_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                        <option value="">Tutti</option>
                        <?php foreach ($access_types as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $filters['access_type'] == $key ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Stato</label>
                    <select name="is_active" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                        <option value="">Tutti</option>
                        <option value="1" <?php echo $filters['is_active'] == '1' ? 'selected' : ''; ?>>Attivi</option>
                        <option value="0" <?php echo $filters['is_active'] == '0' ? 'selected' : ''; ?>>Disattivi</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="bg-[#C9A961] text-white px-4 py-2 rounded-lg hover:bg-[#A39067] transition-all duration-200 flex-1">
                        <i class="fas fa-filter mr-2"></i>Filtra
                    </button>
                    <a href="wine-club-events-management.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition-all duration-200">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </form>
        </div>

        <!-- Messaggi -->
        <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Lista Eventi -->
        <div class="glass-card rounded-xl p-6">
            <?php if (empty($events)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-calendar-alt text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-600">Nessun evento trovato</p>
                    <button onclick="showCreateEventModal()" class="mt-4 bg-[#C9A961] text-white px-6 py-2 rounded-lg hover:bg-[#A39067] transition-all duration-200">
                        Crea il primo evento
                    </button>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">Data</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">Titolo</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">Tipo Accesso</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">Stato</th>
                                <th class="text-right py-3 px-4 font-semibold text-gray-700">Azioni</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($events as $event): ?>
                                <tr class="border-b border-gray-100 hover:bg-gray-50">
                                    <td class="py-3 px-4">
                                        <div class="font-medium"><?php echo date('d/m/Y', strtotime($event['event_date'])); ?></div>
                                        <?php if ($event['end_date']): ?>
                                            <div class="text-sm text-gray-500">fino al <?php echo date('d/m/Y', strtotime($event['end_date'])); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-medium"><?php echo htmlspecialchars($event['title']); ?></div>
                                        <?php if ($event['description']): ?>
                                            <div class="text-sm text-gray-500 truncate max-w-md"><?php echo htmlspecialchars($event['description']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-1 rounded text-xs font-medium 
                                            <?php 
                                            echo match($event['access_type']) {
                                                'all' => 'bg-blue-100 text-blue-800',
                                                'wine_club' => 'bg-[#C9A961] text-white',
                                                'adopters' => 'bg-purple-100 text-purple-800',
                                                'experience_purchase' => 'bg-orange-100 text-orange-800',
                                                default => 'bg-gray-100 text-gray-800'
                                            };
                                            ?>">
                                            <?php echo htmlspecialchars($access_types[$event['access_type']] ?? $event['access_type']); ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-1 rounded text-xs font-medium <?php echo $event['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo $event['is_active'] ? 'Attivo' : 'Disattivo'; ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <div class="flex justify-end gap-2">
                                            <button onclick="editEvent(<?php echo $event['id']; ?>)" 
                                                    class="text-[#C9A961] hover:text-[#A39067] transition-colors">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="deleteEvent(<?php echo $event['id']; ?>, '<?php echo htmlspecialchars($event['title'], ENT_QUOTES); ?>')" 
                                                    class="text-red-500 hover:text-red-700 transition-colors">
                                                <i class="fas fa-trash"></i>
                                            </button>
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

<!-- Modal Evento -->
<div id="eventModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl p-6 max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-semibold text-[#4a3a5a]" id="modalTitle">Nuovo Evento</h2>
            <button onclick="closeEventModal()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" action="" id="eventForm">
            <input type="hidden" name="form_action" id="formAction" value="create_event">
            <input type="hidden" name="event_id" id="eventId" value="">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Titolo *</label>
                    <input type="text" name="title" id="eventTitle" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Descrizione</label>
                    <textarea name="description" id="eventDescription" rows="4"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"></textarea>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Data Evento *</label>
                        <input type="date" name="event_date" id="eventDate" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Data Fine (opzionale)</label>
                        <input type="date" name="end_date" id="eventEndDate"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tipo Accesso *</label>
                    <select name="access_type" id="eventAccessType" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                        <?php foreach ($access_types as $key => $label): ?>
                            <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Oggetto Email</label>
                        <input type="text" name="email_subject" id="eventEmailSubject"
                               placeholder="Prenotazione [Titolo Evento]"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Ordine Visualizzazione</label>
                        <input type="number" name="sort_order" id="eventSortOrder" value="0"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                    </div>
                </div>
                
                <div>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" id="eventIsActive" checked
                               class="rounded border-gray-300 text-[#C9A961] focus:ring-[#C9A961]">
                        <span class="text-sm font-medium text-gray-700">Evento attivo</span>
                    </label>
                </div>
            </div>
            
            <div class="flex justify-end gap-4 mt-6">
                <button type="button" onclick="closeEventModal()" 
                        class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-all duration-200">
                    Annulla
                </button>
                <button type="submit" 
                        class="px-6 py-2 bg-[#C9A961] text-white rounded-lg hover:bg-[#A39067] transition-all duration-200">
                    Salva
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Conferma Eliminazione -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl p-6 max-w-md w-full mx-4">
        <h3 class="text-xl font-semibold text-[#4a3a5a] mb-4">Conferma Eliminazione</h3>
        <p class="text-gray-600 mb-6" id="deleteMessage">Sei sicuro di voler eliminare questo evento?</p>
        <form method="POST" action="" id="deleteForm">
            <input type="hidden" name="form_action" value="delete_event">
            <input type="hidden" name="event_id" id="deleteEventId">
            <div class="flex justify-end gap-4">
                <button type="button" onclick="closeDeleteModal()" 
                        class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-all duration-200">
                    Annulla
                </button>
                <button type="submit" 
                        class="px-6 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-all duration-200">
                    Elimina
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function showCreateEventModal() {
    document.getElementById('modalTitle').textContent = 'Nuovo Evento';
    document.getElementById('formAction').value = 'create_event';
    document.getElementById('eventId').value = '';
    document.getElementById('eventForm').reset();
    document.getElementById('eventIsActive').checked = true;
    document.getElementById('eventModal').classList.remove('hidden');
    document.getElementById('eventModal').classList.add('flex');
}

function editEvent(eventId) {
    // In una implementazione reale, qui caricheresti i dati dell'evento via AJAX
    // Per ora, reindirizziamo con parametro GET
    window.location.href = 'wine-club-events-management.php?edit=' + eventId;
}

function closeEventModal() {
    document.getElementById('eventModal').classList.add('hidden');
    document.getElementById('eventModal').classList.remove('flex');
}

function deleteEvent(eventId, eventTitle) {
    document.getElementById('deleteEventId').value = eventId;
    document.getElementById('deleteMessage').textContent = 'Sei sicuro di voler eliminare l\'evento "' + eventTitle + '"?';
    document.getElementById('deleteModal').classList.remove('hidden');
    document.getElementById('deleteModal').classList.add('flex');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
    document.getElementById('deleteModal').classList.remove('flex');
}

// Se siamo in modalità modifica, apri il modal con i dati
<?php if ($selected_event): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('modalTitle').textContent = 'Modifica Evento';
    document.getElementById('formAction').value = 'update_event';
    document.getElementById('eventId').value = '<?php echo $selected_event['id']; ?>';
    document.getElementById('eventTitle').value = <?php echo json_encode($selected_event['title']); ?>;
    document.getElementById('eventDescription').value = <?php echo json_encode($selected_event['description'] ?? ''); ?>;
    document.getElementById('eventDate').value = <?php echo json_encode($selected_event['event_date']); ?>;
    document.getElementById('eventEndDate').value = <?php echo json_encode($selected_event['end_date'] ?? ''); ?>;
    document.getElementById('eventAccessType').value = <?php echo json_encode($selected_event['access_type']); ?>;
    document.getElementById('eventEmailSubject').value = <?php echo json_encode($selected_event['email_subject'] ?? ''); ?>;
    document.getElementById('eventSortOrder').value = <?php echo json_encode($selected_event['sort_order'] ?? 0); ?>;
    document.getElementById('eventIsActive').checked = <?php echo $selected_event['is_active'] ? 'true' : 'false'; ?>;
    document.getElementById('eventModal').classList.remove('hidden');
    document.getElementById('eventModal').classList.add('flex');
});
<?php endif; ?>
</script>

