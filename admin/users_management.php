<?php
/**
 * Users Management - Gestione Centralizzata Utenti
 * Design Apple-style per gestire tutti gli utenti della piattaforma
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

$user_id = $_SESSION['cantina_user_id'];
$user_name = $_SESSION['cantina_user_name'];
$user_role = $_SESSION['cantina_user_role'];

// Statistiche iniziali
$conn = db_connect();
$total_users_result = db_fetch_assoc("SELECT COUNT(*) as count FROM users");
$total_users = $total_users_result['count'];

$wine_club_users_result = db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto' AND wine_club_status = 'attivo'");
$wine_club_users = $wine_club_users_result['count'];

$active_users_result = db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
$active_users = $active_users_result['count'];

$new_users_today_result = db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()");
$new_users_today = $new_users_today_result['count'];
?>

<?php
$page_title = 'Gestione Utenti';
?>
<?php include 'views/layouts/cantina-header.php'; ?>

<style>
:root {
    --spacing-xs: 0.5rem;
    --spacing-sm: 1rem;
    --spacing-md: 1.5rem;
    --spacing-lg: 2rem;
    --spacing-xl: 3rem;
    
    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    --radius-xl: 20px;
    
    --color-bg: #f5f5f7;
    --color-surface: #ffffff;
    --color-text: #1d1d1f;
    --color-text-secondary: #86868b;
    --color-border: #d2d2d7;
    --color-accent: #C9A961;
    --color-accent-hover: #A39067;
    --color-success: #10b981;
    --color-warning: #f59e0b;
    --color-danger: #ef4444;
    
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
    --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.12);
    
    --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

* {
    box-sizing: border-box;
}

body {
    background: var(--color-bg);
    color: var(--color-text);
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    line-height: 1.5;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.users-container {
    max-width: 1600px;
    margin: 0 auto;
    padding: var(--spacing-lg);
}

/* Header */
.page-header {
    margin-bottom: var(--spacing-xl);
}

.page-title {
    font-size: 2.5rem;
    font-weight: 600;
    letter-spacing: -0.02em;
    margin-bottom: var(--spacing-xs);
    color: var(--color-text);
}

.page-subtitle {
    font-size: 1.125rem;
    color: var(--color-text-secondary);
    font-weight: 400;
}

/* Stats Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: var(--spacing-md);
    margin-bottom: var(--spacing-xl);
}

.stat-card {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
}

.stat-label {
    font-size: 0.875rem;
    color: var(--color-text-secondary);
    margin-bottom: var(--spacing-xs);
    font-weight: 500;
}

.stat-value {
    font-size: 2rem;
    font-weight: 600;
    color: var(--color-text);
}

/* Search Section */
.search-section {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    margin-bottom: var(--spacing-lg);
}

.search-box {
    position: relative;
    display: flex;
    align-items: center;
}

.search-icon {
    position: absolute;
    left: var(--spacing-md);
    color: var(--color-text-secondary);
    font-size: 1.25rem;
}

#searchInput {
    width: 100%;
    padding: var(--spacing-md) var(--spacing-md) var(--spacing-md) 3.5rem;
    border: 2px solid var(--color-border);
    border-radius: var(--radius-md);
    font-size: 1rem;
    transition: var(--transition);
    background: var(--color-bg);
}

#searchInput:focus {
    outline: none;
    border-color: var(--color-accent);
    background: var(--color-surface);
}

/* Users Table */
.table-container {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    overflow: hidden;
}

.users-table {
    width: 100%;
    border-collapse: collapse;
}

.users-table thead {
    background: var(--color-bg);
}

.users-table th {
    padding: var(--spacing-md);
    text-align: left;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    border-bottom: 1px solid var(--color-border);
}

.users-table tbody tr {
    border-bottom: 1px solid var(--color-border);
    transition: var(--transition);
    cursor: pointer;
}

.users-table tbody tr:hover {
    background: var(--color-bg);
}

.users-table tbody tr:last-child {
    border-bottom: none;
}

.users-table td {
    padding: var(--spacing-md);
    font-size: 0.9375rem;
}

/* Badge Styles */
.badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.badge-success {
    background: rgba(16, 185, 129, 0.1);
    color: var(--color-success);
}

.badge-warning {
    background: rgba(245, 158, 11, 0.1);
    color: var(--color-warning);
}

.badge-danger {
    background: rgba(239, 68, 68, 0.1);
    color: var(--color-danger);
}

.badge-info {
    background: rgba(59, 130, 246, 0.1);
    color: #3b82f6;
}

.badge-accent {
    background: rgba(201, 169, 97, 0.1);
    color: var(--color-accent);
}

/* Loading */
.loading-spinner {
    display: none;
    text-align: center;
    padding: var(--spacing-xl);
    color: var(--color-text-secondary);
}

.loading-spinner.active {
    display: block;
}

.spinner {
    display: inline-block;
    width: 40px;
    height: 40px;
    border: 3px solid var(--color-border);
    border-top-color: var(--color-accent);
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: var(--spacing-xl);
    color: var(--color-text-secondary);
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: var(--spacing-md);
    opacity: 0.5;
}

/* Responsive */
@media (max-width: 1024px) {
    .users-table {
        font-size: 0.875rem;
    }
    
    .users-table th,
    .users-table td {
        padding: var(--spacing-sm);
    }
}

@media (max-width: 768px) {
    .users-container {
        padding: var(--spacing-md);
    }
    
    .page-title {
        font-size: 2rem;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .table-container {
        overflow-x: auto;
    }
    
    .users-table {
        min-width: 800px;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: var(--spacing-xs);
}

.btn-icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    border: none;
    background: var(--color-bg);
    color: var(--color-text);
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-icon:hover {
    background: var(--color-accent);
    color: white;
}

.btn-icon.danger:hover {
    background: var(--color-danger);
}
</style>

<div class="users-container">
    <!-- Header -->
    <div class="page-header">
        <h1 class="page-title">Gestione Utenti</h1>
        <p class="page-subtitle">Visualizza e gestisci tutti gli utenti della piattaforma</p>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Totale Utenti</div>
            <div class="stat-value"><?php echo number_format($total_users); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Utenti Attivi</div>
            <div class="stat-value"><?php echo number_format($active_users); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Membri Wine Club</div>
            <div class="stat-value"><?php echo number_format($wine_club_users); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Nuovi Oggi</div>
            <div class="stat-value"><?php echo number_format($new_users_today); ?></div>
        </div>
    </div>

    <!-- Search Section -->
    <div class="search-section">
        <div class="search-box">
            <i class="fas fa-search search-icon"></i>
            <input 
                type="text" 
                id="searchInput" 
                placeholder="Cerca per nome, email, telefono..."
                autocomplete="off"
            >
        </div>
    </div>

    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
        <p style="margin-top: var(--spacing-md);">Caricamento...</p>
    </div>

    <!-- Users Table -->
    <div class="table-container" id="tableContainer">
        <table class="users-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome Completo</th>
                    <th>Email</th>
                    <th>Telefono</th>
                    <th>Fonte</th>
                    <th>Wine Club</th>
                    <th>Stato</th>
                    <th>Registrato</th>
                    <th>Azioni</th>
                </tr>
            </thead>
            <tbody id="usersTableBody">
                <!-- Populated by JavaScript -->
            </tbody>
        </table>
    </div>

    <!-- Empty State -->
    <div class="empty-state" id="emptyState" style="display: none;">
        <i class="fas fa-users"></i>
        <p>Nessun utente trovato</p>
    </div>
</div>

<script>
let searchTimeout;
let currentUsers = [];

// Carica utenti iniziali
document.addEventListener('DOMContentLoaded', function() {
    loadUsers();
});

// Search input con debounce
document.getElementById('searchInput').addEventListener('input', function(e) {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        loadUsers(e.target.value);
    }, 300);
});

// Funzione per caricare utenti
function loadUsers(search = '') {
    const spinner = document.getElementById('loadingSpinner');
    const tableContainer = document.getElementById('tableContainer');
    const emptyState = document.getElementById('emptyState');
    
    spinner.classList.add('active');
    tableContainer.style.display = 'none';
    emptyState.style.display = 'none';
    
    const url = new URL('api/search_users.php', window.location.origin + '/admin/');
    if (search) url.searchParams.append('search', search);
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            spinner.classList.remove('active');
            
            if (data.success && data.users.length > 0) {
                currentUsers = data.users;
                renderUsersTable(data.users);
                tableContainer.style.display = 'block';
            } else {
                emptyState.style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Error loading users:', error);
            spinner.classList.remove('active');
            emptyState.style.display = 'block';
        });
}

// Render tabella utenti
function renderUsersTable(users) {
    const tbody = document.getElementById('usersTableBody');
    tbody.innerHTML = '';
    
    users.forEach(user => {
        const row = document.createElement('tr');
        row.onclick = () => showUserDetails(user.id);
        
        // Badge Wine Club
        let wineClubBadge = '<span class="badge badge-danger">No</span>';
        if (user.wine_club === 'iscritto') {
            if (user.wine_club_status === 'attivo') {
                wineClubBadge = '<span class="badge badge-success">Attivo</span>';
            } else if (user.wine_club_status === 'sospeso') {
                wineClubBadge = '<span class="badge badge-warning">Sospeso</span>';
            } else {
                wineClubBadge = '<span class="badge badge-danger">Cancellato</span>';
            }
        }
        
        // Badge Stato
        const stateBadge = user.is_active 
            ? '<span class="badge badge-success">Attivo</span>' 
            : '<span class="badge badge-danger">Disattivato</span>';
        
        // Badge Fonte
        let sourceBadgeClass = 'badge-info';
        if (user.source === 'Wine Club') sourceBadgeClass = 'badge-accent';
        else if (user.source === 'Adotta un Filare') sourceBadgeClass = 'badge-success';
        else if (user.source === 'Esperienze') sourceBadgeClass = 'badge-warning';
        
        const sourceBadge = `<span class="badge ${sourceBadgeClass}">${user.source}</span>`;
        
        // Formatta data
        const createdDate = new Date(user.created_at);
        const formattedDate = createdDate.toLocaleDateString('it-IT', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
        
        row.innerHTML = `
            <td><strong>#${user.id}</strong></td>
            <td>${user.full_name}</td>
            <td>${user.email}</td>
            <td>${user.phone || '-'}</td>
            <td>${sourceBadge}</td>
            <td>${wineClubBadge}</td>
            <td>${stateBadge}</td>
            <td>${formattedDate}</td>
            <td>
                <div class="action-buttons" onclick="event.stopPropagation();">
                    <button class="btn-icon" onclick="showUserDetails(${user.id})" title="Visualizza dettagli">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn-icon" onclick="resetUserPassword(${user.id})" title="Reset password">
                        <i class="fas fa-key"></i>
                    </button>
                    <?php if ($user_role === 'admin'): ?>
                    <button class="btn-icon danger" onclick="deleteUser(${user.id}, '${user.full_name}')" title="Elimina utente">
                        <i class="fas fa-trash"></i>
                    </button>
                    <?php endif; ?>
                </div>
            </td>
        `;
        
        tbody.appendChild(row);
    });
}

// Mostra dettagli utente
function showUserDetails(userId) {
    window.location.href = `user_details.php?id=${userId}`;
}

// Reset password
function resetUserPassword(userId) {
    const newPassword = prompt('Inserisci la nuova password per questo utente:\n\n(Minimo 6 caratteri)');
    
    if (!newPassword) {
        return; // L'utente ha annullato
    }
    
    if (newPassword.length < 6) {
        alert('La password deve essere di almeno 6 caratteri');
        return;
    }
    
    if (!confirm('Confermi di voler impostare questa nuova password per l\'utente?')) {
        return;
    }
    
    fetch('api/reset_user_password.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            user_id: userId,
            new_password: newPassword
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Password aggiornata con successo!');
        } else {
            alert('Errore: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Errore durante l\'aggiornamento della password');
    });
}

// Elimina utente
function deleteUser(userId, userName) {
    if (!confirm(`Sei sicuro di voler eliminare l'utente "${userName}"?\n\nQuesta azione eliminerà anche tutte le prenotazioni, ordini e adozioni associate.\n\nQUESTA AZIONE È IRREVERSIBILE!`)) {
        return;
    }
    
    if (!confirm('CONFERMA FINALE: Stai per eliminare definitivamente questo utente. Sei assolutamente sicuro?')) {
        return;
    }
    
    fetch('api/delete_user.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            user_id: userId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Utente eliminato con successo');
            closeUserModal();
            loadUsers(document.getElementById('searchInput').value);
        } else {
            alert('Errore: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Errore durante l\'eliminazione dell\'utente');
    });
}
</script>

</body>
</html>

