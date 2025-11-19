/**
 * Users Management JavaScript
 * Funzionalità specifiche per la gestione utenti
 */

// Variabili globali per i filtri
let currentFilters = {
    role: '',
    status: '',
    date: '',
    search: ''
};

// Inizializzazione
document.addEventListener('DOMContentLoaded', function() {
    console.log('Users page initialized');
    
    // Carica gli utenti all'avvio
    loadUsers(1);
    
    // Carica statistiche dettagliate
    loadDetailedStats();
    
    // Carica ultimi accessi
    loadRecentLogins();
    
    // Setup event listeners
    setupUsersEventListeners();
});

// ===== GESTIONE UTENTI AVANZATA =====

function loadUsers(page = 1) {
    const params = new URLSearchParams({
        page: page,
        search: currentFilters.search,
        role: currentFilters.role,
        status: currentFilters.status,
        date: currentFilters.date
    });
    
    fetch(`api/get_users.php?${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayUsers(data.users);
                currentPage = data.current_page;
                totalPages = data.total_pages;
                updatePagination();
            } else {
                showAlert('Errore nel caricamento degli utenti', 'error');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            showAlert('Errore di connessione', 'error');
        });
}

function displayUsers(users) {
    const tbody = document.getElementById('users-table-body');
    tbody.innerHTML = '';
    
    if (users.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                    Nessun utente trovato
                </td>
            </tr>
        `;
        return;
    }
    
    users.forEach(user => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${user.id}</td>
            <td>${user.first_name} ${user.last_name}</td>
            <td>${user.email}</td>
            <td>
                <span class="user-role-badge ${user.role}">
                    ${getRoleText(user.role)}
                </span>
            </td>
            <td>
                <span class="user-status ${user.is_active ? 'active' : 'inactive'}">
                    ${user.is_active ? 'Attivo' : 'Inattivo'}
                </span>
            </td>
            <td>${formatDate(user.last_login)}</td>
            <td>${formatDate(user.created_at)}</td>
            <td class="user-actions">
                <button class="btn-action btn-edit" onclick="showEditUserModal(${user.id})" title="Modifica">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                </button>
                <button class="btn-action btn-password" onclick="showChangePasswordModal(${user.id})" title="Cambia Password">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <circle cx="12" cy="16" r="1"></circle>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </button>
                <button class="btn-action btn-delete" onclick="deleteUser(${user.id})" title="Elimina">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3,6 5,6 21,6"></polyline>
                        <path d="M19,6v14a2,2,0,0,1-2,2H7a2,2,0,0,1-2-2V6m3,0V4a2,2,0,0,1,2-2h4a2,2,0,0,1,2,2V6"></path>
                    </svg>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

// ===== FILTRI E RICERCA =====

function searchUsers() {
    const searchInput = document.getElementById('user-search');
    currentFilters.search = searchInput.value.trim();
    loadUsers(1);
}

function applyFilters() {
    currentFilters.role = document.getElementById('role-filter').value;
    currentFilters.status = document.getElementById('status-filter').value;
    currentFilters.date = document.getElementById('date-filter').value;
    loadUsers(1);
}

// ===== AZIONI RAPIDE =====

function bulkActivate() {
    const selectedUsers = getSelectedUsers();
    if (selectedUsers.length === 0) {
        showAlert('Seleziona almeno un utente', 'warning');
        return;
    }
    
    if (confirm(`Sei sicuro di voler attivare ${selectedUsers.length} utenti?`)) {
        fetch('api/bulk_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'activate',
                user_ids: selectedUsers
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert(`${data.affected} utenti attivati con successo`, 'success');
                loadUsers(currentPage);
            } else {
                showAlert(data.message || 'Errore nell\'attivazione', 'error');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            showAlert('Errore di connessione', 'error');
        });
    }
}

function bulkDeactivate() {
    const selectedUsers = getSelectedUsers();
    if (selectedUsers.length === 0) {
        showAlert('Seleziona almeno un utente', 'warning');
        return;
    }
    
    if (confirm(`Sei sicuro di voler disattivare ${selectedUsers.length} utenti?`)) {
        fetch('api/bulk_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'deactivate',
                user_ids: selectedUsers
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert(`${data.affected} utenti disattivati con successo`, 'success');
                loadUsers(currentPage);
            } else {
                showAlert(data.message || 'Errore nella disattivazione', 'error');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            showAlert('Errore di connessione', 'error');
        });
    }
}

function bulkDelete() {
    const selectedUsers = getSelectedUsers();
    if (selectedUsers.length === 0) {
        showAlert('Seleziona almeno un utente', 'warning');
        return;
    }
    
    if (confirm(`ATTENZIONE: Sei sicuro di voler eliminare ${selectedUsers.length} utenti? Questa azione non può essere annullata!`)) {
        fetch('api/bulk_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'delete',
                user_ids: selectedUsers
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert(`${data.affected} utenti eliminati con successo`, 'success');
                loadUsers(currentPage);
            } else {
                showAlert(data.message || 'Errore nell\'eliminazione', 'error');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            showAlert('Errore di connessione', 'error');
        });
    }
}

function getSelectedUsers() {
    const checkboxes = document.querySelectorAll('input[name="user-select"]:checked');
    return Array.from(checkboxes).map(cb => cb.value);
}

// ===== STATISTICHE E LOG =====

function loadDetailedStats() {
    fetch('api/get_user_stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('admin-count').textContent = data.stats.admin_count || 0;
                document.getElementById('customer-count').textContent = data.stats.customer_count || 0;
                document.getElementById('staff-count').textContent = data.stats.staff_count || 0;
                document.getElementById('new-month-count').textContent = data.stats.new_month_count || 0;
            }
        })
        .catch(error => {
            console.error('Errore caricamento statistiche:', error);
        });
}

function loadRecentLogins() {
    fetch('api/get_recent_logins.php?limit=5')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayRecentLogins(data.logins);
            }
        })
        .catch(error => {
            console.error('Errore caricamento logins:', error);
        });
}

function displayRecentLogins(logins) {
    const container = document.getElementById('recent-logins-list');
    
    if (!logins || logins.length === 0) {
        container.innerHTML = '<div class="no-data">Nessun accesso recente</div>';
        return;
    }
    
    container.innerHTML = logins.map(login => `
        <div class="login-item">
            <div class="login-user">${login.user_name || 'Utente sconosciuto'}</div>
            <div class="login-details">
                <span class="login-ip">${login.ip_address}</span>
                <span class="login-time">${formatDate(login.login_time)}</span>
            </div>
            <div class="login-status ${login.success ? 'success' : 'failed'}">
                ${login.success ? '✓' : '✗'}
            </div>
        </div>
    `).join('');
}

// ===== ESPORTAZIONE =====

function exportUsers() {
    const params = new URLSearchParams({
        format: 'csv',
        role: currentFilters.role,
        status: currentFilters.status,
        date: currentFilters.date,
        search: currentFilters.search
    });
    
    window.open(`api/export_users.php?${params}`, '_blank');
}

// ===== UTILITY FUNCTIONS =====

function getRoleText(role) {
    const roles = {
        'admin': 'Amministratore',
        'customer': 'Cliente',
        'staff': 'Staff'
    };
    return roles[role] || role;
}

function setupUsersEventListeners() {
    // Ricerca con Enter
    document.getElementById('user-search').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            searchUsers();
        }
    });
    
    // Ricerca in tempo reale (opzionale)
    let searchTimeout;
    document.getElementById('user-search').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            searchUsers();
        }, 500);
    });
}

// Funzioni globali per i pulsanti inline
window.searchUsers = searchUsers;
window.applyFilters = applyFilters;
window.bulkActivate = bulkActivate;
window.bulkDeactivate = bulkDeactivate;
window.bulkDelete = bulkDelete;
window.exportUsers = exportUsers; 