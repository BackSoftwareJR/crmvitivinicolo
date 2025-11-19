<?php
/**
 * CRM Viti - Gestione Utenti
 * 
 * Pagina dedicata alla gestione completa degli utenti
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è admin
require_admin_login('login.php');

// Ottiene i dati dell'admin corrente
$current_admin = get_current_user_data();

// Titolo della pagina
$page_title = 'Gestione Utenti - ' . APP_NAME;

// Include l'header admin
include BASEPATH . '/admin/views/layouts/header.php';
?>

<!-- Admin CSS -->
<link rel="stylesheet" href="assets/css/admin-main.css?v=<?php echo time(); ?>">

<div class="admin-container">
    <!-- Header principale -->
    <header class="admin-header">
        <div class="header-content">
            <div class="welcome-section">
                <h1>Gestione Utenti</h1>
                <p class="subtitle">Gestione completa degli utenti del sistema</p>
                <p class="last-login">Ultimo accesso: <?php echo date('d/m/Y H:i', strtotime($current_admin['last_login'] ?? 'now')); ?></p>
            </div>
            <div class="admin-profile">
                <div class="avatar">
                    <?php echo strtoupper(substr($current_admin['first_name'] ?? 'A', 0, 1)); ?>
                </div>
                <div class="admin-info">
                    <h3><?php echo htmlspecialchars(($current_admin['first_name'] ?? '') . ' ' . ($current_admin['last_name'] ?? '')); ?></h3>
                    <p><?php echo htmlspecialchars($current_admin['email'] ?? ''); ?></p>
                    <span class="role-badge">Amministratore</span>
                </div>
            </div>
        </div>
    </header>

    <!-- Statistiche rapide -->
    <section class="stats-section">
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo count_all_users(); ?></div>
                    <div class="stat-label">Utenti Totali</div>
                </div>
            </div>
            <div class="stat-item">
                <div class="stat-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22,4 12,14.01 9,11.01"></polyline>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo count_active_users(); ?></div>
                    <div class="stat-label">Utenti Attivi</div>
                </div>
            </div>
            <div class="stat-item">
                <div class="stat-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14,2 14,8 20,8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                        <polyline points="10,9 9,9 8,9"></polyline>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo count_new_users_today(); ?></div>
                    <div class="stat-label">Nuovi Oggi</div>
                </div>
            </div>
            <div class="stat-item">
                <div class="stat-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12,6 12,12 16,14"></polyline>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo count_logins_today(); ?></div>
                    <div class="stat-label">Accessi Oggi</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contenuto principale -->
    <main class="admin-main">
        <div class="main-grid">
            <!-- Colonna principale - Gestione utenti -->
            <div class="main-column">
                <!-- Gestione utenti -->
                <section class="content-section users-section">
                    <div class="section-header-main">
                        <h2>Lista Utenti</h2>
                        <div class="section-actions">
                            <div class="search-container">
                                <input type="text" id="user-search" placeholder="Cerca utenti..." class="search-input">
                                <button class="btn-secondary" onclick="searchUsers()">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <path d="M21 21l-4.35-4.35"></path>
                                    </svg>
                                    Cerca
                                </button>
                            </div>
                            <button class="btn-primary" onclick="showCreateUserModal()">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                </svg>
                                Nuovo Utente
                            </button>
                            <button class="btn-secondary" onclick="exportUsers()">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7,10 12,15 17,10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                Esporta
                            </button>
                        </div>
                    </div>

                    <!-- Filtri avanzati -->
                    <div class="filters-section">
                        <div class="filter-group">
                            <label for="role-filter">Ruolo:</label>
                            <select id="role-filter" onchange="applyFilters()">
                                <option value="">Tutti i ruoli</option>
                                <option value="admin">Amministratori</option>
                                <option value="customer">Clienti</option>
                                <option value="staff">Staff</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="status-filter">Stato:</label>
                            <select id="status-filter" onchange="applyFilters()">
                                <option value="">Tutti gli stati</option>
                                <option value="1">Attivi</option>
                                <option value="0">Inattivi</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="date-filter">Data registrazione:</label>
                            <select id="date-filter" onchange="applyFilters()">
                                <option value="">Tutte le date</option>
                                <option value="today">Oggi</option>
                                <option value="week">Ultima settimana</option>
                                <option value="month">Ultimo mese</option>
                                <option value="year">Ultimo anno</option>
                            </select>
                        </div>
                    </div>

                    <!-- Tabella utenti -->
                    <div class="users-table-container">
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nome</th>
                                    <th>Email</th>
                                    <th>Ruolo</th>
                                    <th>Stato</th>
                                    <th>Ultimo Accesso</th>
                                    <th>Data Registrazione</th>
                                    <th>Azioni</th>
                                </tr>
                            </thead>
                            <tbody id="users-table-body">
                                <!-- I dati verranno caricati via AJAX -->
                            </tbody>
                        </table>
                        <div class="table-pagination">
                            <button class="btn-pagination" onclick="loadUsers(1)">Prima</button>
                            <button class="btn-pagination" onclick="loadUsers(currentPage - 1)">Precedente</button>
                            <span class="pagination-info">Pagina <span id="current-page">1</span> di <span id="total-pages">1</span></span>
                            <button class="btn-pagination" onclick="loadUsers(currentPage + 1)">Successiva</button>
                            <button class="btn-pagination" onclick="loadUsers(totalPages)">Ultima</button>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Sidebar - Azioni rapide e statistiche -->
            <div class="sidebar-column">
                <!-- Azioni rapide -->
                <section class="sidebar-section quick-actions-section">
                    <h3>Azioni Rapide</h3>
                    <div class="quick-actions">
                        <button class="quick-action" onclick="bulkActivate()">
                            <div class="action-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                    <polyline points="22,4 12,14.01 9,11.01"></polyline>
                                </svg>
                            </div>
                            <span>Attiva Selezionati</span>
                        </button>
                        <button class="quick-action" onclick="bulkDeactivate()">
                            <div class="action-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="15" y1="9" x2="9" y2="15"></line>
                                    <line x1="9" y1="9" x2="15" y2="15"></line>
                                </svg>
                            </div>
                            <span>Disattiva Selezionati</span>
                        </button>
                        <button class="quick-action" onclick="bulkDelete()">
                            <div class="action-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="3,6 5,6 21,6"></polyline>
                                    <path d="M19,6v14a2,2,0,0,1-2,2H7a2,2,0,0,1-2-2V6m3,0V4a2,2,0,0,1,2-2h4a2,2,0,0,1,2,2V6"></path>
                                </svg>
                            </div>
                            <span>Elimina Selezionati</span>
                        </button>
                    </div>
                </section>

                <!-- Statistiche dettagliate -->
                <section class="sidebar-section stats-detail-section">
                    <h3>Statistiche Dettagliate</h3>
                    <div class="stats-detail">
                        <div class="stat-detail-item">
                            <span class="stat-label">Amministratori:</span>
                            <span class="stat-value" id="admin-count">-</span>
                        </div>
                        <div class="stat-detail-item">
                            <span class="stat-label">Clienti:</span>
                            <span class="stat-value" id="customer-count">-</span>
                        </div>
                        <div class="stat-detail-item">
                            <span class="stat-label">Staff:</span>
                            <span class="stat-value" id="staff-count">-</span>
                        </div>
                        <div class="stat-detail-item">
                            <span class="stat-label">Nuovi questo mese:</span>
                            <span class="stat-value" id="new-month-count">-</span>
                        </div>
                    </div>
                </section>

                <!-- Ultimi accessi -->
                <section class="sidebar-section recent-logins-section">
                    <h3>Ultimi Accessi</h3>
                    <div class="recent-logins-list" id="recent-logins-list">
                        <!-- I dati verranno caricati via AJAX -->
                    </div>
                </section>
            </div>
        </div>
    </main>
</div>

<!-- Modal per creazione utente -->
<div id="create-user-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Nuovo Utente</h3>
            <button class="close-modal" onclick="closeModal('create-user-modal')">×</button>
        </div>
        <form id="create-user-form" class="modal-form">
            <div class="form-group">
                <label for="first_name">Nome *</label>
                <input type="text" id="first_name" name="first_name" required>
            </div>
            <div class="form-group">
                <label for="last_name">Cognome *</label>
                <input type="text" id="last_name" name="last_name" required>
            </div>
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="role">Ruolo</label>
                <select id="role" name="role">
                    <option value="customer">Cliente</option>
                    <option value="staff">Staff</option>
                    <option value="admin">Amministratore</option>
                </select>
            </div>
            <div class="form-group">
                <label for="is_active">Stato</label>
                <select id="is_active" name="is_active">
                    <option value="1">Attivo</option>
                    <option value="0">Inattivo</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('create-user-modal')">Annulla</button>
                <button type="submit" class="btn-primary">Crea Utente</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal per modifica utente -->
<div id="edit-user-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Modifica Utente</h3>
            <button class="close-modal" onclick="closeModal('edit-user-modal')">×</button>
        </div>
        <form id="edit-user-form" class="modal-form">
            <input type="hidden" id="edit_user_id" name="user_id">
            <div class="form-group">
                <label for="edit_first_name">Nome *</label>
                <input type="text" id="edit_first_name" name="first_name" required>
            </div>
            <div class="form-group">
                <label for="edit_last_name">Cognome *</label>
                <input type="text" id="edit_last_name" name="last_name" required>
            </div>
            <div class="form-group">
                <label for="edit_email">Email *</label>
                <input type="email" id="edit_email" name="email" required>
            </div>
            <div class="form-group">
                <label for="edit_role">Ruolo</label>
                <select id="edit_role" name="role">
                    <option value="customer">Cliente</option>
                    <option value="staff">Staff</option>
                    <option value="admin">Amministratore</option>
                </select>
            </div>
            <div class="form-group">
                <label for="edit_is_active">Stato</label>
                <select id="edit_is_active" name="is_active">
                    <option value="1">Attivo</option>
                    <option value="0">Inattivo</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('edit-user-modal')">Annulla</button>
                <button type="submit" class="btn-primary">Salva Modifiche</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal per cambio password -->
<div id="change-password-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Cambia Password</h3>
            <button class="close-modal" onclick="closeModal('change-password-modal')">×</button>
        </div>
        <form id="change-password-form" class="modal-form">
            <input type="hidden" id="password_user_id" name="user_id">
            <div class="form-group">
                <label for="new_password">Nuova Password *</label>
                <input type="password" id="new_password" name="new_password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Conferma Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('change-password-modal')">Annulla</button>
                <button type="submit" class="btn-primary">Cambia Password</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/admin-main.js"></script>
<script src="assets/js/users.js"></script>

<?php 
// Include il footer
include BASEPATH . '/admin/views/layouts/footer.php'; 
?> 