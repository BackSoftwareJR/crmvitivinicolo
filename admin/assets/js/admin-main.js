/**
 * Admin Main JavaScript
 * Gestione funzionalità area amministrativa
 */

// Variabili globali
let currentPage = 1;
let totalPages = 1;
let currentUserSearch = '';

// Inizializzazione
document.addEventListener('DOMContentLoaded', function() {
    console.log('Admin UI initialized');
    
    // Esegui la logica utenti SOLO nelle pagine che la supportano
    const hasUsersTable = !!document.getElementById('users-table-body');
    if (hasUsersTable) {
        // Carica gli utenti all'avvio
        loadUsers(1);
        // Setup event listeners per i form e modali
        setupFormListeners();
        setupModalListeners();
    }
});

// Funzioni globali per i pulsanti inline
window.showUserSearch = showUserSearch;
window.showCreateUserModal = showCreateUserModal;
window.showEditUserModal = showEditUserModal;
window.showChangePasswordModal = showChangePasswordModal;
window.closeModal = closeModal;
window.deleteUser = deleteUser;

// ===== GESTIONE MODALI =====

function showCreateUserModal() {
    document.getElementById('create-user-modal').style.display = 'block';
    document.getElementById('create-user-form').reset();
}

function showEditUserModal(userId) {
    // Carica i dati dell'utente
    fetch(`api/get_user.php?id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const user = data.user;
                document.getElementById('edit_user_id').value = user.id;
                document.getElementById('edit_first_name').value = user.first_name;
                document.getElementById('edit_last_name').value = user.last_name;
                document.getElementById('edit_email').value = user.email;
                document.getElementById('edit_role').value = user.role;
                document.getElementById('edit_status').value = user.status;
                document.getElementById('edit-user-modal').style.display = 'block';
            } else {
                showAlert('Errore nel caricamento dei dati utente', 'error');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            showAlert('Errore di connessione', 'error');
        });
}

function showChangePasswordModal(userId) {
    document.getElementById('password_user_id').value = userId;
    document.getElementById('change-password-modal').style.display = 'block';
    document.getElementById('change-password-form').reset();
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Chiudi modali cliccando fuori
window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
}

// ===== GESTIONE UTENTI =====

function loadUsers(page = 1, search = '') {
    const params = new URLSearchParams({
        page: page,
        search: search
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
                <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">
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
                <span class="user-status ${user.is_active ? 'active' : 'inactive'}">
                    ${user.is_active ? 'Attivo' : 'Inattivo'}
                </span>
            </td>
            <td>${formatDate(user.last_login)}</td>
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

function updatePagination() {
    document.getElementById('current-page').textContent = currentPage;
    document.getElementById('total-pages').textContent = totalPages;
}

function showUserSearch() {
    const search = prompt('Inserisci il nome, cognome o email dell\'utente:');
    if (search !== null) {
        currentUserSearch = search;
        loadUsers(1, search);
    }
}

function deleteUser(userId) {
    if (confirm('Sei sicuro di voler eliminare questo utente? Questa azione non può essere annullata.')) {
        fetch('api/delete_user.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ user_id: userId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Utente eliminato con successo', 'success');
                loadUsers(currentPage, currentUserSearch);
            } else {
                showAlert(data.message || 'Errore nell\'eliminazione dell\'utente', 'error');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            showAlert('Errore di connessione', 'error');
        });
    }
}

// ===== GESTIONE FORM =====

function setupFormListeners() {
    // Form creazione utente
    document.getElementById('create-user-form').addEventListener('submit', function(e) {
        e.preventDefault();
        createUser(this);
    });
    
    // Form modifica utente
    document.getElementById('edit-user-form').addEventListener('submit', function(e) {
        e.preventDefault();
        updateUser(this);
    });
    
    // Form cambio password
    document.getElementById('change-password-form').addEventListener('submit', function(e) {
        e.preventDefault();
        changePassword(this);
    });
}

function createUser(form) {
    const formData = new FormData(form);
    
    fetch('api/create_user.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Utente creato con successo', 'success');
            closeModal('create-user-modal');
            loadUsers(1, currentUserSearch);
        } else {
            showAlert(data.message || 'Errore nella creazione dell\'utente', 'error');
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        showAlert('Errore di connessione', 'error');
    });
}

function updateUser(form) {
    const formData = new FormData(form);
    
    fetch('api/update_user.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Utente aggiornato con successo', 'success');
            closeModal('edit-user-modal');
            loadUsers(currentPage, currentUserSearch);
        } else {
            showAlert(data.message || 'Errore nell\'aggiornamento dell\'utente', 'error');
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        showAlert('Errore di connessione', 'error');
    });
}

function changePassword(form) {
    const formData = new FormData(form);
    const newPassword = formData.get('new_password');
    const confirmPassword = formData.get('confirm_password');
    
    if (newPassword !== confirmPassword) {
        showAlert('Le password non coincidono', 'error');
        return;
    }
    
    fetch('api/change_password.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Password cambiata con successo', 'success');
            closeModal('change-password-modal');
        } else {
            showAlert(data.message || 'Errore nel cambio password', 'error');
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        showAlert('Errore di connessione', 'error');
    });
}

// ===== GESTIONE LOG =====

function exportLogs() {
    fetch('api/export_logs.php')
        .then(response => response.blob())
        .then(blob => {
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `logs_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        })
        .catch(error => {
            console.error('Errore:', error);
            showAlert('Errore nell\'esportazione dei log', 'error');
        });
}

// ===== FUNZIONI UTILITY =====

function getStatusText(status) {
    const statusMap = {
        'active': 'Attivo',
        'inactive': 'Inattivo',
        'suspended': 'Sospeso'
    };
    return statusMap[status] || status;
}

function formatDate(dateString) {
    if (!dateString) return 'Mai';
    const date = new Date(dateString);
    return date.toLocaleDateString('it-IT') + ' ' + date.toLocaleTimeString('it-IT', { hour: '2-digit', minute: '2-digit' });
}

function showAlert(message, type = 'info') {
    // Crea un elemento alert temporaneo
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        color: white;
        font-weight: 500;
        z-index: 10000;
        animation: slideIn 0.3s ease;
        max-width: 300px;
    `;
    
    // Colori per tipo
    const colors = {
        success: '#10b981',
        error: '#ef4444',
        warning: '#f59e0b',
        info: '#3b82f6'
    };
    
    alert.style.backgroundColor = colors[type] || colors.info;
    alert.textContent = message;
    
    document.body.appendChild(alert);
    
    // Rimuovi dopo 5 secondi
    setTimeout(() => {
        alert.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            if (alert.parentNode) {
                alert.parentNode.removeChild(alert);
            }
        }, 300);
    }, 5000);
}

// ===== FUNZIONI SISTEMA =====

function showSystemStatus() {
    fetch('api/system_status.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const status = data.status;
                let message = `Stato Sistema:\n`;
                message += `- CPU: ${status.cpu}%\n`;
                message += `- Memoria: ${status.memory}%\n`;
                message += `- Disco: ${status.disk}%\n`;
                message += `- Uptime: ${status.uptime}`;
                alert(message);
            } else {
                showAlert('Errore nel recupero dello stato sistema', 'error');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            showAlert('Errore di connessione', 'error');
        });
}

function showBackupStatus() {
    fetch('api/backup_status.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const backup = data.backup;
                let message = `Stato Backup:\n`;
                message += `- Ultimo backup: ${backup.last_backup}\n`;
                message += `- Prossimo backup: ${backup.next_backup}\n`;
                message += `- Dimensione: ${backup.size}\n`;
                message += `- Stato: ${backup.status}`;
                alert(message);
            } else {
                showAlert('Errore nel recupero dello stato backup', 'error');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            showAlert('Errore di connessione', 'error');
        });
}

function showSystemLogs() {
    fetch('api/system_logs.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const logs = data.logs;
                let message = 'Log di Sistema:\n\n';
                logs.forEach(log => {
                    message += `[${log.timestamp}] ${log.level}: ${log.message}\n`;
                });
                alert(message);
            } else {
                showAlert('Errore nel recupero dei log di sistema', 'error');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            showAlert('Errore di connessione', 'error');
        });
}

// ===== SETUP MODALI =====

function setupModalListeners() {
    // Chiudi modali con ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (modal.style.display === 'block') {
                    modal.style.display = 'none';
                }
            });
        }
    });
}

// ===== CSS ANIMAZIONI =====

// Aggiungi stili CSS per le animazioni
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style); 