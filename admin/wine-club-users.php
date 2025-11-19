<?php
/**
 * Wine Club Users - Gestione Completa Utenti
 * Vista dedicata per gestire tutti gli utenti Wine Club
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/email/config.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
	session_name(SESSION_NAME);
	session_start();
}

// Debug rapido per tracciare eventuali rewrite/redirect (attivo solo con ?debug=1)
if (isset($_GET['debug']) && $_GET['debug'] == '1') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "OK wine-club-users.php\n";
    echo "SESSION cantina_user_id: ".($_SESSION['cantina_user_id'] ?? 'none')."\n";
    exit;
}

// Verifica login area cantina
if (!isset($_SESSION['cantina_user_id'])) {
	header('Location: cantina_login.php');
	exit;
}

// Gestisce le azioni di gestione utenti
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $user_id = (int)$_POST['user_id'];
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        $update_result = db_update('users', [
            'wine_club_status' => 'attivo',
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', 'i', [$user_id]);
        
        if ($update_result) {
            $user = db_fetch_assoc("SELECT * FROM users WHERE id = $user_id");
            if ($user) {
                $welcome_email_sent = send_wine_club_welcome_email($user);
                $message = "Utente approvato" . ($welcome_email_sent ? " e email inviata" : "");
            } else {
                $message = "Utente approvato";
            }
        } else {
            $error = "Errore durante l'approvazione";
        }
    } elseif ($action === 'pause') {
        $update_result = db_update('users', [
            'wine_club_status' => 'sospeso',
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', 'i', [$user_id]);
        
        if ($update_result) {
            $message = "Utente messo in pausa - l'accesso al Wine Club è stato sospeso";
        } else {
            $error = "Errore durante l'operazione";
        }
    } elseif ($action === 'reactivate') {
        $update_result = db_update('users', [
            'wine_club_status' => 'attivo',
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', 'i', [$user_id]);
        
        if ($update_result) {
            $message = "Utente riattivato - l'accesso al Wine Club è stato ripristinato";
        } else {
            $error = "Errore durante l'operazione";
        }
    } elseif ($action === 'delete') {
        $update_result = db_update('users', [
            'wine_club' => 'non_iscritto',
            'wine_club_status' => 'cancellato',
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', 'i', [$user_id]);
        
        if ($update_result) {
            $message = "Utente rimosso dal Wine Club";
        } else {
            $error = "Errore durante l'operazione";
        }
    }
}

// Filtri e ricerca
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Query base
$where_conditions = ["wine_club = 'iscritto'"];
$params = [];

if ($status_filter !== 'all') {
    if ($status_filter === 'rejected') {
        $where_conditions[] = "(wine_club_status = 'cancellato' OR wine_club_status IS NULL OR wine_club_status = '')";
    } elseif ($status_filter === 'approved') {
        $where_conditions[] = "wine_club_status = 'attivo'";
    } elseif ($status_filter === 'paused') {
        $where_conditions[] = "wine_club_status = 'sospeso'";
    } else {
        $where_conditions[] = "wine_club_status = ?";
        $params[] = $status_filter;
    }
}

if (!empty($search)) {
    $where_conditions[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = implode(' AND ', $where_conditions);

// Ottiene tutti gli utenti Wine Club
$users = db_fetch_all("
    SELECT id, first_name, last_name, email, phone, city, postal_code, 
           wine_club_status, wine_club_join_date, created_at, last_login
    FROM users 
    WHERE $where_clause
    ORDER BY wine_club_join_date DESC
", $params);

// Ottiene le statistiche
$stats = [
    'total' => db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto'")['count'],
    'approved' => db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto' AND wine_club_status = 'attivo'")['count'],
    'paused' => db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto' AND wine_club_status = 'sospeso'")['count'],
    'rejected' => db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto' AND (wine_club_status = 'cancellato' OR wine_club_status IS NULL OR wine_club_status = '')")['count']
];

/**
 * Invia email di benvenuto al Wine Club usando il template unificato
 */
function send_wine_club_welcome_email($user) {
    // Carica il sistema email
    require_once BASEPATH . '/src/email/EmailManager.php';
    
    $emailManager = new EmailManager();
    
    $subject = 'Ti diamo il benvenuto nel Saffirio Wine Club | Cantina Saffirio';
    
    // Usa il template unificato
    $sent = $emailManager->send(
        $user['email'],
        $subject,
        'wine_club_welcome',
        [
            'user_name' => $user['first_name'] ?: $user['email'],
            'wine_club_url' => 'https://josettasaffirio.backsoftware.it/public/wine-club.php',
            'faq_url' => 'https://josettasaffirio.backsoftware.it/public/wine-club.php#faq'
        ]
    );
    
    return $sent;
}

$page_title = 'Gestione Utenti Wine Club';
?>
<!-- Tailwind CSS -->
<!-- TODO: In produzione, sostituire con build Tailwind locale o PostCSS plugin -->
<script src="https://cdn.tailwindcss.com"></script>
<!-- CSS area cantina -->
<link rel="stylesheet" href="assets/css/cantina-style.css?v=<?php echo time(); ?>">

<?php include 'views/layouts/cantina-header.php'; ?>

<div class="cantina-container">
	<div class="max-w-7xl mx-auto">
		<!-- Header -->
		<div class="glass-card rounded-2xl p-6 mb-6">
			<div class="flex items-center justify-between mb-6">
				<div class="flex items-center gap-4">
					<a href="wineclub.php" class="text-[#C9A961] hover:text-[#A39067] transition-colors">
						<i class="fas fa-arrow-left text-xl"></i>
					</a>
					<div>
						<h1 class="text-2xl md:text-3xl font-semibold text-[#4a3a5a]">Gestione Utenti Wine Club</h1>
						<p class="text-gray-600 mt-1">Gestisci tutti gli utenti iscritti al Wine Club</p>
					</div>
				</div>
			</div>

			<!-- Statistiche -->
			<div class="grid grid-cols-2 md:grid-cols-4 gap-4">
				<div class="p-4 rounded-xl bg-blue-50 border border-blue-200">
					<div class="flex items-center">
						<div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 mr-3">
							<i class="fas fa-users"></i>
						</div>
						<div>
							<p class="text-sm text-gray-600">Totale</p>
							<p class="text-2xl font-bold text-blue-600"><?php echo $stats['total']; ?></p>
						</div>
					</div>
				</div>
				<div class="p-4 rounded-xl bg-green-50 border border-green-200">
					<div class="flex items-center">
						<div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center text-green-600 mr-3">
							<i class="fas fa-check"></i>
						</div>
						<div>
							<p class="text-sm text-gray-600">Approvati</p>
							<p class="text-2xl font-bold text-green-600"><?php echo $stats['approved']; ?></p>
						</div>
					</div>
				</div>
				<div class="p-4 rounded-xl bg-orange-50 border border-orange-200">
					<div class="flex items-center">
						<div class="w-8 h-8 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 mr-3">
							<i class="fas fa-pause"></i>
						</div>
						<div>
							<p class="text-sm text-gray-600">In Pausa</p>
							<p class="text-2xl font-bold text-orange-600"><?php echo $stats['paused']; ?></p>
						</div>
					</div>
				</div>
				<div class="p-4 rounded-xl bg-red-50 border border-red-200">
					<div class="flex items-center">
						<div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center text-red-600 mr-3">
							<i class="fas fa-times"></i>
						</div>
						<div>
							<p class="text-sm text-gray-600">Rifiutati</p>
							<p class="text-2xl font-bold text-red-600"><?php echo $stats['rejected']; ?></p>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Messaggi -->
		<?php if ($message): ?>
		<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
			<?php echo htmlspecialchars($message); ?>
		</div>
		<?php endif; ?>

		<?php if ($error): ?>
		<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
			<?php echo htmlspecialchars($error); ?>
		</div>
		<?php endif; ?>

		<!-- Filtri e ricerca -->
		<div class="glass-card rounded-2xl p-6 mb-6">
			<div class="flex flex-col md:flex-row gap-4">
				<div class="flex-1">
					<input type="text" id="searchInput" 
						   placeholder="Cerca per nome, cognome o email..." 
						   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
					<div id="searchLoading" class="hidden mt-2 text-sm text-gray-500">
						<i class="fas fa-spinner fa-spin mr-2"></i>Ricerca in corso...
					</div>
				</div>
				<div>
					<select id="statusFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
						<option value="all">Tutti gli stati</option>
						<option value="approved">Approvati</option>
						<option value="paused">In Pausa</option>
						<option value="rejected">Rifiutati</option>
					</select>
				</div>
				<button type="button" id="clearSearch" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition-colors">
					<i class="fas fa-times mr-2"></i>Pulisci
				</button>
			</div>
		</div>

		<!-- Lista utenti -->
		<div class="glass-card rounded-2xl p-6">
			<div class="flex items-center justify-between mb-6">
				<h2 class="text-xl font-semibold text-[#4a3a5a]" id="usersTitle">
					Utenti Wine Club (<?php echo count($users); ?>)
				</h2>
				<div id="searchResults" class="text-sm text-gray-500 hidden">
					<!-- Risultati ricerca dinamici -->
				</div>
			</div>
			
			<div id="usersContainer">
				<?php if (empty($users)): ?>
				<div class="text-center py-8">
					<i class="fas fa-users text-4xl text-gray-400 mb-4"></i>
					<p class="text-gray-600">Nessun utente trovato</p>
				</div>
				<?php else: ?>
				<div class="overflow-x-auto">
					<table class="w-full">
						<thead>
							<tr class="border-b border-gray-200">
								<th class="text-left py-3 px-4 font-medium text-gray-700">Utente</th>
								<th class="text-left py-3 px-4 font-medium text-gray-700">Contatti</th>
								<th class="text-left py-3 px-4 font-medium text-gray-700">Stato</th>
								<th class="text-left py-3 px-4 font-medium text-gray-700">Data Iscrizione</th>
								<th class="text-left py-3 px-4 font-medium text-gray-700">Azioni</th>
							</tr>
						</thead>
						<tbody id="usersTableBody">
							<?php foreach ($users as $user): ?>
							<tr class="border-b border-gray-100 hover:bg-gray-50">
								<td class="py-4 px-4">
									<div class="flex items-center gap-3">
										<div class="w-10 h-10 bg-[#C9A961] rounded-full flex items-center justify-center text-white font-semibold">
											<?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
										</div>
										<div>
											<p class="font-medium text-gray-900"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
											<?php if ($user['city']): ?>
											<p class="text-sm text-gray-500"><?php echo htmlspecialchars($user['city']); ?></p>
											<?php endif; ?>
										</div>
									</div>
								</td>
								<td class="py-4 px-4">
									<p class="text-gray-900"><?php echo htmlspecialchars($user['email']); ?></p>
									<?php if ($user['phone']): ?>
									<p class="text-sm text-gray-500"><?php echo htmlspecialchars($user['phone']); ?></p>
									<?php endif; ?>
								</td>
								<td class="py-4 px-4">
									<?php
									$status_colors = [
										'attivo' => 'bg-green-100 text-green-800',
										'sospeso' => 'bg-orange-100 text-orange-800',
										'cancellato' => 'bg-red-100 text-red-800',
										'' => 'bg-yellow-100 text-yellow-800',
										null => 'bg-yellow-100 text-yellow-800'
									];
									$status_labels = [
										'attivo' => 'Approvato',
										'sospeso' => 'In Pausa',
										'cancellato' => 'Rifiutato',
										'' => 'In Attesa',
										null => 'In Attesa'
									];
									
									// Gestisce il caso in cui wine_club_status è NULL o vuoto (trattato come in attesa)
									$user_status = $user['wine_club_status'] ?? '';
									?>
									<span class="px-3 py-1 rounded-full text-sm font-medium <?php echo $status_colors[$user_status] ?? 'bg-gray-100 text-gray-800'; ?>">
										<?php echo $status_labels[$user_status] ?? 'Sconosciuto'; ?>
									</span>
								</td>
								<td class="py-4 px-4">
									<p class="text-gray-900"><?php echo date('d/m/Y', strtotime($user['wine_club_join_date'])); ?></p>
									<?php if ($user['last_login']): ?>
									<p class="text-sm text-gray-500">Ultimo accesso: <?php echo date('d/m/Y', strtotime($user['last_login'])); ?></p>
									<?php endif; ?>
								</td>
								<td class="py-4 px-4">
									<div class="flex gap-2 flex-wrap">
										<?php 
										$user_status = $user['wine_club_status'] ?? '';
										?>
										
										<!-- Pulsante Dettagli -->
										<button onclick="showUserDetails(<?php echo htmlspecialchars(json_encode($user)); ?>)" 
												class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700 transition-colors">
											<i class="fas fa-info-circle mr-1"></i> Dettagli
										</button>
										
										<?php if ($user_status === '' || $user_status === null): ?>
											<!-- Stato: In Attesa - Mostra Approva e Pausa -->
											<form method="POST" class="inline">
												<input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
												<input type="hidden" name="action" value="approve">
												<button type="submit" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700 transition-colors">
													<i class="fas fa-check mr-1"></i> Approva
												</button>
											</form>
											<form method="POST" class="inline">
												<input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
												<input type="hidden" name="action" value="pause">
												<button type="submit" class="bg-orange-600 text-white px-3 py-1 rounded text-sm hover:bg-orange-700 transition-colors"
													onclick="return confirm('Sei sicuro di voler mettere in pausa questo utente? L\'accesso al Wine Club sarà sospeso.')">
													<i class="fas fa-pause mr-1"></i> Pausa
												</button>
											</form>
										<?php elseif ($user_status === 'attivo'): ?>
											<!-- Stato: Approvato - Mostra Pausa e Elimina -->
											<form method="POST" class="inline">
												<input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
												<input type="hidden" name="action" value="pause">
												<button type="submit" class="bg-orange-600 text-white px-3 py-1 rounded text-sm hover:bg-orange-700 transition-colors"
													onclick="return confirm('Sei sicuro di voler mettere in pausa questo utente? L\'accesso al Wine Club sarà sospeso.')">
													<i class="fas fa-pause mr-1"></i> Pausa
												</button>
											</form>
											<form method="POST" class="inline">
												<input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
												<input type="hidden" name="action" value="delete">
												<button type="submit" class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700 transition-colors"
													onclick="return confirm('ATTENZIONE: Sei sicuro di voler rimuovere questo utente dal Wine Club? Questa azione non può essere annullata.')">
													<i class="fas fa-trash mr-1"></i> Elimina
												</button>
											</form>
										<?php elseif ($user_status === 'sospeso'): ?>
											<!-- Stato: In Pausa - Mostra Riattiva e Elimina -->
											<form method="POST" class="inline">
												<input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
												<input type="hidden" name="action" value="reactivate">
												<button type="submit" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700 transition-colors">
													<i class="fas fa-play mr-1"></i> Riattiva
												</button>
											</form>
											<form method="POST" class="inline">
												<input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
												<input type="hidden" name="action" value="delete">
												<button type="submit" class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700 transition-colors"
													onclick="return confirm('ATTENZIONE: Sei sicuro di voler rimuovere questo utente dal Wine Club? Questa azione non può essere annullata.')">
													<i class="fas fa-trash mr-1"></i> Elimina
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
</div>

<!-- Modal Dettagli Utente -->
<div id="userDetailsModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
	<div class="flex items-center justify-center min-h-screen p-4">
		<div class="bg-white rounded-lg max-w-2xl w-full max-h-[90vh] overflow-y-auto">
			<div class="p-6">
				<div class="flex justify-between items-center mb-4">
					<h3 class="text-xl font-semibold text-gray-900">Dettagli Utente</h3>
					<button onclick="closeUserDetails()" class="text-gray-400 hover:text-gray-600">
						<i class="fas fa-times text-xl"></i>
					</button>
				</div>
				
				<div id="userDetailsContent">
					<!-- Contenuto dinamico -->
				</div>
			</div>
		</div>
	</div>
</div>

<script>
// Variabili globali
let searchTimeout;
let currentSearch = '';
let currentStatus = 'all';

// Inizializzazione
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const clearSearch = document.getElementById('clearSearch');
    
    // Event listeners
    searchInput.addEventListener('input', handleSearch);
    statusFilter.addEventListener('change', handleStatusChange);
    clearSearch.addEventListener('click', clearSearchResults);
    
    // Imposta valori iniziali se presenti nei parametri URL
    const urlParams = new URLSearchParams(window.location.search);
    const searchParam = urlParams.get('search');
    const statusParam = urlParams.get('status');
    
    if (searchParam) {
        searchInput.value = searchParam;
        currentSearch = searchParam;
    }
    if (statusParam) {
        statusFilter.value = statusParam;
        currentStatus = statusParam;
    }
});

// Gestisce la ricerca con debounce
function handleSearch(e) {
    const query = e.target.value.trim();
    currentSearch = query;
    
    // Cancella timeout precedente
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
    
    // Mostra loading
    showLoading(true);
    
    // Imposta nuovo timeout
    searchTimeout = setTimeout(() => {
        performSearch();
    }, 300); // 300ms di debounce
}

// Gestisce il cambio di filtro stato
function handleStatusChange(e) {
    currentStatus = e.target.value;
    showLoading(true);
    performSearch();
}

// Esegue la ricerca AJAX
async function performSearch() {
    try {
        const params = new URLSearchParams({
            search: currentSearch,
            status: currentStatus
        });
        
        const response = await fetch(`api/search-wine-club-users.php?${params}`);
        const data = await response.json();
        
        if (data.success) {
            updateUsersList(data.data.users);
            updateStats(data.data.stats);
            updateSearchResults(data.data.pagination);
        } else {
            showError('Errore durante la ricerca: ' + (data.message || 'Errore sconosciuto'));
        }
    } catch (error) {
        console.error('Errore ricerca:', error);
        showError('Errore di connessione durante la ricerca');
    } finally {
        showLoading(false);
    }
}

// Aggiorna la lista utenti
function updateUsersList(users) {
    const tableBody = document.getElementById('usersTableBody');
    const usersContainer = document.getElementById('usersContainer');
    
    if (users.length === 0) {
        usersContainer.innerHTML = `
            <div class="text-center py-8">
                <i class="fas fa-users text-4xl text-gray-400 mb-4"></i>
                <p class="text-gray-600">Nessun utente trovato</p>
            </div>
        `;
        return;
    }
    
    // Genera le righe della tabella
    const rows = users.map(user => generateUserRow(user)).join('');
    
    usersContainer.innerHTML = `
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200">
                        <th class="text-left py-3 px-4 font-medium text-gray-700">Utente</th>
                        <th class="text-left py-3 px-4 font-medium text-gray-700">Contatti</th>
                        <th class="text-left py-3 px-4 font-medium text-gray-700">Stato</th>
                        <th class="text-left py-3 px-4 font-medium text-gray-700">Data Iscrizione</th>
                        <th class="text-left py-3 px-4 font-medium text-gray-700">Azioni</th>
                    </tr>
                </thead>
                <tbody id="usersTableBody">
                    ${rows}
                </tbody>
            </table>
        </div>
    `;
}

// Genera una riga utente
function generateUserRow(user) {
    const statusColors = {
        'attivo': 'bg-green-100 text-green-800',
        'sospeso': 'bg-orange-100 text-orange-800',
        'cancellato': 'bg-red-100 text-red-800',
        '': 'bg-yellow-100 text-yellow-800',
        null: 'bg-yellow-100 text-yellow-800'
    };
    
    const statusLabels = {
        'attivo': 'Approvato',
        'sospeso': 'In Pausa',
        'cancellato': 'Rifiutato',
        '': 'In Attesa',
        null: 'In Attesa'
    };
    
    const userStatus = user.status || '';
    const statusClass = statusColors[userStatus] || 'bg-gray-100 text-gray-800';
    const statusLabel = statusLabels[userStatus] || 'Sconosciuto';
    
    const initials = user.name.split(' ').map(n => n.charAt(0)).join('').toUpperCase();
    const joinDate = new Date(user.join_date).toLocaleDateString('it-IT');
    const lastLogin = user.last_login ? new Date(user.last_login).toLocaleDateString('it-IT') : '';
    
    return `
        <tr class="border-b border-gray-100 hover:bg-gray-50">
            <td class="py-4 px-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-[#C9A961] rounded-full flex items-center justify-center text-white font-semibold">
                        ${initials}
                    </div>
                    <div>
                        <p class="font-medium text-gray-900">${user.name}</p>
                        ${user.city ? `<p class="text-sm text-gray-500">${user.city}</p>` : ''}
                    </div>
                </div>
            </td>
            <td class="py-4 px-4">
                <p class="text-gray-900">${user.email}</p>
                ${user.phone ? `<p class="text-sm text-gray-500">${user.phone}</p>` : ''}
            </td>
            <td class="py-4 px-4">
                <span class="px-3 py-1 rounded-full text-sm font-medium ${statusClass}">
                    ${statusLabel}
                </span>
            </td>
            <td class="py-4 px-4">
                <p class="text-gray-900">${joinDate}</p>
                ${lastLogin ? `<p class="text-sm text-gray-500">Ultimo accesso: ${lastLogin}</p>` : ''}
            </td>
            <td class="py-4 px-4">
                <div class="flex gap-2 flex-wrap">
                    <button onclick="showUserDetails(${JSON.stringify(user).replace(/"/g, '&quot;')})" 
                            class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700 transition-colors">
                        <i class="fas fa-info-circle mr-1"></i> Dettagli
                    </button>
                    ${generateActionButtons(user)}
                </div>
            </td>
        </tr>
    `;
}

// Genera i pulsanti di azione
function generateActionButtons(user) {
    const userStatus = user.status || '';
    
    if (userStatus === '' || userStatus === null) {
        return `
            <form method="POST" class="inline">
                <input type="hidden" name="user_id" value="${user.id}">
                <input type="hidden" name="action" value="approve">
                <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700 transition-colors">
                    <i class="fas fa-check mr-1"></i> Approva
                </button>
            </form>
            <form method="POST" class="inline">
                <input type="hidden" name="user_id" value="${user.id}">
                <input type="hidden" name="action" value="pause">
                <button type="submit" class="bg-orange-600 text-white px-3 py-1 rounded text-sm hover:bg-orange-700 transition-colors"
                    onclick="return confirm('Sei sicuro di voler mettere in pausa questo utente? L\\'accesso al Wine Club sarà sospeso.')">
                    <i class="fas fa-pause mr-1"></i> Pausa
                </button>
            </form>
        `;
    } else if (userStatus === 'attivo') {
        return `
            <form method="POST" class="inline">
                <input type="hidden" name="user_id" value="${user.id}">
                <input type="hidden" name="action" value="pause">
                <button type="submit" class="bg-orange-600 text-white px-3 py-1 rounded text-sm hover:bg-orange-700 transition-colors"
                    onclick="return confirm('Sei sicuro di voler mettere in pausa questo utente? L\\'accesso al Wine Club sarà sospeso.')">
                    <i class="fas fa-pause mr-1"></i> Pausa
                </button>
            </form>
            <form method="POST" class="inline">
                <input type="hidden" name="user_id" value="${user.id}">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700 transition-colors"
                    onclick="return confirm('ATTENZIONE: Sei sicuro di voler rimuovere questo utente dal Wine Club? Questa azione non può essere annullata.')">
                    <i class="fas fa-trash mr-1"></i> Elimina
                </button>
            </form>
        `;
    } else if (userStatus === 'sospeso') {
        return `
            <form method="POST" class="inline">
                <input type="hidden" name="user_id" value="${user.id}">
                <input type="hidden" name="action" value="reactivate">
                <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700 transition-colors">
                    <i class="fas fa-play mr-1"></i> Riattiva
                </button>
            </form>
            <form method="POST" class="inline">
                <input type="hidden" name="user_id" value="${user.id}">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700 transition-colors"
                    onclick="return confirm('ATTENZIONE: Sei sicuro di voler rimuovere questo utente dal Wine Club? Questa azione non può essere annullata.')">
                    <i class="fas fa-trash mr-1"></i> Elimina
                </button>
            </form>
        `;
    }
    
    return '';
}

// Aggiorna le statistiche
function updateStats(stats) {
    // Aggiorna i contatori nelle card statistiche
    document.querySelector('.bg-blue-50 .text-2xl').textContent = stats.total;
    document.querySelector('.bg-green-50 .text-2xl').textContent = stats.approved;
    document.querySelector('.bg-orange-50 .text-2xl').textContent = stats.paused;
    document.querySelector('.bg-red-50 .text-2xl').textContent = stats.rejected;
}

// Aggiorna i risultati della ricerca
function updateSearchResults(pagination) {
    const searchResults = document.getElementById('searchResults');
    const usersTitle = document.getElementById('usersTitle');
    
    if (currentSearch || currentStatus !== 'all') {
        const total = pagination.total;
        const page = pagination.page;
        const pages = pagination.pages;
        
        searchResults.innerHTML = `
            <span class="text-gray-500">
                ${total} risultati trovati
                ${pages > 1 ? `(pagina ${page} di ${pages})` : ''}
            </span>
        `;
        searchResults.classList.remove('hidden');
        
        usersTitle.textContent = `Utenti Wine Club (${total})`;
    } else {
        searchResults.classList.add('hidden');
        usersTitle.textContent = `Utenti Wine Club (${pagination.total})`;
    }
}

// Pulisce la ricerca
function clearSearchResults() {
    document.getElementById('searchInput').value = '';
    document.getElementById('statusFilter').value = 'all';
    currentSearch = '';
    currentStatus = 'all';
    
    showLoading(true);
    performSearch();
}

// Mostra/nasconde il loading
function showLoading(show) {
    const loading = document.getElementById('searchLoading');
    if (show) {
        loading.classList.remove('hidden');
    } else {
        loading.classList.add('hidden');
    }
}

// Mostra errore
function showError(message) {
    // Crea un toast di errore
    const toast = document.createElement('div');
    toast.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
    toast.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-exclamation-circle mr-2"></i>
            ${message}
        </div>
    `;
    
    document.body.appendChild(toast);
    
    // Rimuovi dopo 5 secondi
    setTimeout(() => {
        toast.remove();
    }, 5000);
}

// Funzioni per il modal dettagli utente
function showUserDetails(user) {
    const modal = document.getElementById('userDetailsModal');
    const content = document.getElementById('userDetailsContent');
    
    // Normalizza i dati per gestire sia il formato dalla tabella PHP che dalla ricerca AJAX
    const normalizedUser = {
        name: user.name || (user.first_name && user.last_name ? `${user.first_name} ${user.last_name}` : user.email || 'Utente'),
        email: user.email || '',
        phone: user.phone || '',
        city: user.city || '',
        postal_code: user.postal_code || '',
        status: user.status || user.wine_club_status || '',
        join_date: user.join_date || user.wine_club_join_date || '',
        last_login: user.last_login || '',
        created_at: user.created_at || ''
    };
    
    // Mappa stati per display
    const statusMap = {
        'attivo': { label: 'Approvato', class: 'bg-green-100 text-green-800' },
        'sospeso': { label: 'In Pausa', class: 'bg-orange-100 text-orange-800' },
        'cancellato': { label: 'Rifiutato', class: 'bg-red-100 text-red-800' },
        '': { label: 'In Attesa', class: 'bg-yellow-100 text-yellow-800' },
        null: { label: 'In Attesa', class: 'bg-yellow-100 text-yellow-800' }
    };
    
    const status = statusMap[normalizedUser.status] || { label: 'Sconosciuto', class: 'bg-gray-100 text-gray-800' };
    
    // Calcola le iniziali in modo sicuro
    let initials = '';
    if (normalizedUser.name) {
        const nameParts = normalizedUser.name.trim().split(' ').filter(n => n.length > 0);
        if (nameParts.length >= 2) {
            initials = (nameParts[0].charAt(0) + nameParts[nameParts.length - 1].charAt(0)).toUpperCase();
        } else if (nameParts.length === 1) {
            initials = nameParts[0].charAt(0).toUpperCase();
        }
    }
    if (!initials && normalizedUser.email) {
        initials = normalizedUser.email.charAt(0).toUpperCase();
    }
    
    content.innerHTML = `
        <div class="space-y-6">
            <!-- Header con avatar e nome -->
            <div class="flex items-center gap-4 pb-4 border-b">
                <div class="w-16 h-16 bg-[#C9A961] rounded-full flex items-center justify-center text-white font-bold text-xl">
                    ${initials}
                </div>
                <div>
                    <h4 class="text-xl font-semibold text-gray-900">${normalizedUser.name}</h4>
                    <p class="text-gray-600">${normalizedUser.email}</p>
                    <span class="inline-block px-3 py-1 rounded-full text-sm font-medium ${status.class}">
                        ${status.label}
                    </span>
                </div>
            </div>
            
            <!-- Informazioni di contatto -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h5 class="font-semibold text-gray-900 mb-3">Informazioni di Contatto</h5>
                    <div class="space-y-2">
                        <p><span class="font-medium">Email:</span> ${normalizedUser.email}</p>
                        ${normalizedUser.phone ? `<p><span class="font-medium">Telefono:</span> ${normalizedUser.phone}</p>` : ''}
                        ${normalizedUser.city ? `<p><span class="font-medium">Città:</span> ${normalizedUser.city}</p>` : ''}
                        ${normalizedUser.postal_code ? `<p><span class="font-medium">CAP:</span> ${normalizedUser.postal_code}</p>` : ''}
                    </div>
                </div>
                
                <div>
                    <h5 class="font-semibold text-gray-900 mb-3">Informazioni Account</h5>
                    <div class="space-y-2">
                        <p><span class="font-medium">Wine Club:</span> Iscritto</p>
                        ${normalizedUser.last_login ? `<p><span class="font-medium">Ultimo accesso:</span> ${new Date(normalizedUser.last_login).toLocaleDateString('it-IT')}</p>` : '<p><span class="font-medium">Ultimo accesso:</span> Mai</p>'}
                    </div>
                </div>
            </div>
            
            <!-- Informazioni Wine Club -->
            <div>
                <h5 class="font-semibold text-gray-900 mb-3">Informazioni Wine Club</h5>
                <div class="space-y-2">
                    ${normalizedUser.join_date ? `<p><span class="font-medium">Data iscrizione:</span> ${new Date(normalizedUser.join_date).toLocaleDateString('it-IT')}</p>` : ''}
                    <p><span class="font-medium">Stato:</span> ${status.label}</p>
                </div>
            </div>
            
            <!-- Date di sistema -->
            <div>
                <h5 class="font-semibold text-gray-900 mb-3">Date di Sistema</h5>
                <div class="space-y-2">
                    ${normalizedUser.created_at ? `<p><span class="font-medium">Account creato:</span> ${new Date(normalizedUser.created_at).toLocaleDateString('it-IT')}</p>` : ''}
                </div>
            </div>
        </div>
    `;
    
    modal.classList.remove('hidden');
}

function closeUserDetails() {
    document.getElementById('userDetailsModal').classList.add('hidden');
}

// Chiudi modal cliccando fuori
document.getElementById('userDetailsModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeUserDetails();
    }
});
</script>
