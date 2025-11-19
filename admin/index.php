<?php
/**
 * CRM Viti - Area Amministrativa
 * 
 * Dashboard amministrativa per gestione utenti, log e monitoraggio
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

// Ottiene le statistiche generali
$total_users = count_all_users();
$active_users = count_active_users();
$new_users_today = count_new_users_today();
$total_logins_today = count_logins_today();

// Ottiene gli ultimi accessi
$recent_logins = get_recent_logins(10);

// Ottiene gli errori recenti
$recent_errors = get_recent_errors(10);

// Ottiene le performance recenti
$recent_performance = get_recent_performance(10);

// Titolo della pagina
$page_title = 'Dashboard Amministrativa - ' . APP_NAME;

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
                <h1>Dashboard Amministrativa</h1>
                <p class="subtitle">Gestione utenti, monitoraggio e log di sistema</p>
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
                    <div class="stat-number"><?php echo $total_users; ?></div>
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
                    <div class="stat-number"><?php echo $active_users; ?></div>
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
                    <div class="stat-number"><?php echo $new_users_today; ?></div>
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
                    <div class="stat-number"><?php echo $total_logins_today; ?></div>
                    <div class="stat-label">Accessi Oggi</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contenuto principale -->
    <main class="admin-main">
        <div class="main-grid">
            <!-- Colonna sinistra - Gestione utenti -->
            <div class="main-column">
                <!-- Gestione utenti -->
                <section class="content-section users-section">
                    <div class="section-header-main">
                        <h2>Gestione Utenti</h2>
                        <div class="section-actions">
                            <button class="btn-secondary" onclick="showUserSearch()">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <path d="M21 21l-4.35-4.35"></path>
                                </svg>
                                Cerca Utente
                            </button>
                            <button class="btn-primary" onclick="showCreateUserModal()">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                </svg>
                                Nuovo Utente
                            </button>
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
                                    <th>Stato</th>
                                    <th>Ultimo Accesso</th>
                                    <th>Azioni</th>
                                </tr>
                            </thead>
                            <tbody id="users-table-body">
                                <!-- I dati verranno caricati via AJAX -->
                            </tbody>
                        </table>
                        <div class="table-pagination">
                            <button class="btn-pagination" onclick="loadUsers(1)">Prima</button>
                            <span class="pagination-info">Pagina <span id="current-page">1</span> di <span id="total-pages">1</span></span>
                            <button class="btn-pagination" onclick="loadUsers('next')">Prossima</button>
                        </div>
                    </div>
                </section>

                <!-- Log di accesso -->
                <section class="content-section logs-section">
                    <div class="section-header-main">
                        <h2>Log di Accesso</h2>
                        <div class="section-actions">
                            <button class="btn-secondary" onclick="exportLogs()">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7,10 12,15 17,10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                Esporta Log
                            </button>
                        </div>
                    </div>

                    <div class="logs-container">
                        <?php if (!empty($recent_logins)): ?>
                            <?php foreach ($recent_logins as $login): ?>
                            <div class="log-item">
                                <div class="log-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                                        <polyline points="10,17 15,12 10,7"></polyline>
                                        <line x1="15" y1="12" x2="3" y2="12"></line>
                                    </svg>
                                </div>
                                <div class="log-content">
                                    <div class="log-user"><?php echo htmlspecialchars($login['user_name'] ?? 'Utente sconosciuto'); ?></div>
                                    <div class="log-details">
                                        <span class="log-ip"><?php echo htmlspecialchars($login['ip_address'] ?? ''); ?></span>
                                        <span class="log-time"><?php echo date('d/m/Y H:i:s', strtotime($login['login_time'] ?? 'now')); ?></span>
                                    </div>
                                </div>
                                <div class="log-status <?php echo ($login['success'] ?? false) ? 'success' : 'failed'; ?>">
                                    <?php echo ($login['success'] ?? false) ? 'Successo' : 'Fallito'; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-data">Nessun log di accesso disponibile</div>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <!-- Colonna destra - Monitoraggio -->
            <div class="sidebar-column">
                <!-- Errori recenti -->
                <section class="sidebar-section errors-section">
                    <h3>Errori Recenti</h3>
                    <div class="errors-list">
                        <?php if (!empty($recent_errors)): ?>
                            <?php foreach ($recent_errors as $error): ?>
                            <div class="error-item">
                                <div class="error-type"><?php echo htmlspecialchars($error['type'] ?? ''); ?></div>
                                <div class="error-message"><?php echo htmlspecialchars($error['message'] ?? ''); ?></div>
                                <div class="error-time"><?php echo date('d/m/Y H:i', strtotime($error['timestamp'] ?? 'now')); ?></div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-data">Nessun errore recente</div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Performance -->
                <section class="sidebar-section performance-section">
                    <h3>Performance</h3>
                    <div class="performance-list">
                        <?php if (!empty($recent_performance)): ?>
                            <?php foreach ($recent_performance as $perf): ?>
                            <div class="performance-item">
                                <div class="perf-metric"><?php echo htmlspecialchars($perf['metric'] ?? ''); ?></div>
                                <div class="perf-value"><?php echo htmlspecialchars($perf['value'] ?? ''); ?></div>
                                <div class="perf-time"><?php echo date('H:i', strtotime($perf['timestamp'] ?? 'now')); ?></div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-data">Nessun dato performance disponibile</div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Azioni rapide -->
                <section class="sidebar-section quick-actions-section">
                    <h3>Azioni Rapide</h3>
                    <div class="quick-actions">
                        <button class="quick-action" onclick="showSystemStatus()">
                            <div class="action-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12,6 12,12 16,14"></polyline>
                                </svg>
                            </div>
                            <span>Stato Sistema</span>
                        </button>
                        <button class="quick-action" onclick="showBackupStatus()">
                            <div class="action-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7,10 12,15 17,10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                            </div>
                            <span>Backup</span>
                        </button>
                        <button class="quick-action" onclick="showSystemLogs()">
                            <div class="action-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14,2 14,8 20,8"></polyline>
                                    <line x1="16" y1="13" x2="8" y2="13"></line>
                                    <line x1="16" y1="17" x2="8" y2="17"></line>
                                    <polyline points="10,9 9,9 8,9"></polyline>
                                </svg>
                            </div>
                            <span>Log Sistema</span>
                        </button>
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
                    <option value="user">Utente</option>
                    <option value="admin">Amministratore</option>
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
                    <option value="user">Utente</option>
                    <option value="admin">Amministratore</option>
                </select>
            </div>
            <div class="form-group">
                <label for="edit_status">Stato</label>
                <select id="edit_status" name="status">
                    <option value="active">Attivo</option>
                    <option value="inactive">Inattivo</option>
                    <option value="suspended">Sospeso</option>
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

<?php 
// Include il footer
include BASEPATH . '/admin/views/layouts/footer.php'; 
?> 