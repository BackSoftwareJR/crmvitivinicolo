<?php
/**
 * Pannello Admin per la gestione dei ticket
 * Integrato con il sistema admin esistente
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';
require_once BASEPATH . '/src/TicketModel.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è admin
require_admin_login('login.php');

// Ottiene i dati dell'admin corrente
$current_admin = get_current_user_data();

// Gestione delle azioni
$action = $_GET['action'] ?? 'list';
$ticketId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Gestione azioni
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_status':
                $status = $_POST['status'];
                $priority = $_POST['priority'];
                $assignedTo = $_POST['assigned_to'] ?? null;
                
                $updateData = [
                    'status' => $status,
                    'priority' => $priority,
                    'assigned_to' => $assignedTo
                ];
                
                if ($status === 'resolved') {
                    $updateData['resolved_at'] = date('Y-m-d H:i:s');
                }
                
                if (TicketModel::updateTicket($ticketId, $updateData)) {
                    $message = 'Ticket aggiornato con successo.';
                    $messageType = 'success';
                } else {
                    $message = 'Errore durante l\'aggiornamento del ticket.';
                    $messageType = 'error';
                }
                break;
                
            case 'add_comment':
                $comment = trim($_POST['comment']);
                $isInternal = isset($_POST['is_internal']) ? 1 : 0;
                
                if (!empty($comment)) {
                    $commentData = [
                        'user_name' => $_SESSION['user_name'] ?? 'Admin',
                        'user_email' => $current_admin['email'] ?? 'admin@example.com',
                        'comment' => $comment,
                        'is_internal' => $isInternal
                    ];
                    
                    if (TicketModel::addComment($ticketId, $commentData)) {
                        $message = 'Commento aggiunto con successo.';
                        $messageType = 'success';
                    } else {
                        $message = 'Errore durante l\'aggiunta del commento.';
                        $messageType = 'error';
                    }
                }
                break;
                
            case 'delete_ticket':
                if (TicketModel::deleteTicket($ticketId)) {
                    header('Location: tickets.php?message=ticket_deleted');
                    exit;
                } else {
                    $message = 'Errore durante l\'eliminazione del ticket.';
                    $messageType = 'error';
                }
                break;
        }
    }
}

// Ottieni filtri
$filters = [
    'status' => $_GET['status'] ?? '',
    'priority' => $_GET['priority'] ?? '',
    'category' => $_GET['category'] ?? '',
    'search' => $_GET['search'] ?? ''
];

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Ottieni ticket e statistiche
$tickets = TicketModel::getTickets($filters, $limit, $offset);
$stats = TicketModel::getStats();
$totalTickets = TicketModel::getTickets($filters, 1000, 0); // Per contare il totale
$totalPages = ceil(count($totalTickets) / $limit);

// Ottieni ticket specifico se richiesto
$currentTicket = null;
if ($action === 'view' && $ticketId) {
    $currentTicket = TicketModel::getTicket($ticketId);
    if ($currentTicket) {
        $comments = TicketModel::getComments($ticketId);
        $attachments = TicketModel::getAttachments($ticketId);
    }
}

// Titolo della pagina
$page_title = 'Gestione Ticket - ' . APP_NAME;

// Include l'header admin
include BASEPATH . '/admin/views/layouts/header.php';
?>

<!-- CSS specifico per i ticket -->
<style>
    .tickets-container {
        max-width: 1600px;
        margin: 0 auto;
        padding: 2rem;
        background: var(--bg-light);
        min-height: calc(100vh - 200px);
    }
        
        .tickets-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .tickets-title {
            font-size: 2rem;
            font-weight: 300;
            color: var(--text-primary);
            margin: 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: #ffffff;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 600;
            color: #007aff;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #86868b;
            font-size: 0.9rem;
        }
        
        .filters-bar {
            background: #ffffff;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }
        
        .filters-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            font-size: 0.9rem;
            font-weight: 500;
            color: #1d1d1f;
            margin-bottom: 0.5rem;
        }
        
        .filter-group select,
        .filter-group input {
            padding: 0.75rem;
            border: 2px solid #e5e5e7;
            border-radius: 8px;
            font-size: 0.9rem;
            background: #fbfbfd;
        }
        
        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: #007aff;
            background: #ffffff;
        }
        
        .filter-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: var(--primary-gold);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-gold-dark);
            transform: translateY(-1px);
        }
        
        .btn-secondary {
            background: #f2f2f7;
            color: #1d1d1f;
        }
        
        .btn-secondary:hover {
            background: #e5e5e7;
        }
        
        .btn-danger {
            background: #ff3b30;
            color: white;
        }
        
        .btn-danger:hover {
            background: #d70015;
        }
        
        .tickets-table {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }
        
        .table-header {
            background: #f8f9fa;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e5e5e7;
        }
        
        .table-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1d1d1f;
            margin: 0;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th,
        .table td {
            padding: 1rem 1.5rem;
            text-align: left;
            border-bottom: 1px solid #f2f2f7;
        }
        
        .table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #1d1d1f;
            font-size: 0.9rem;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .ticket-code {
            font-family: 'SF Mono', Monaco, 'Cascadia Code', monospace;
            font-size: 0.85rem;
            color: #007aff;
            font-weight: 500;
        }
        
        .ticket-title {
            font-weight: 500;
            color: #1d1d1f;
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .priority-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .priority-critical {
            background: #ffebee;
            color: #c62828;
        }
        
        .priority-high {
            background: #fff3e0;
            color: #ef6c00;
        }
        
        .priority-medium {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .priority-low {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-open {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .status-in_progress {
            background: #fff3e0;
            color: #ef6c00;
        }
        
        .status-resolved {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .status-closed {
            background: #f5f5f5;
            color: #616161;
        }
        
        .ticket-detail {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }
        
        .ticket-detail-header {
            padding: 2rem;
            border-bottom: 1px solid #e5e5e7;
        }
        
        .ticket-detail-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1d1d1f;
            margin-bottom: 1rem;
        }
        
        .ticket-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .ticket-meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .ticket-meta-label {
            font-size: 0.9rem;
            color: #86868b;
            font-weight: 500;
        }
        
        .ticket-meta-value {
            font-size: 0.9rem;
            color: #1d1d1f;
        }
        
        .ticket-description {
            padding: 2rem;
            border-bottom: 1px solid #e5e5e7;
        }
        
        .ticket-description h3 {
            margin: 0 0 1rem 0;
            color: #1d1d1f;
            font-size: 1.1rem;
        }
        
        .ticket-description p {
            color: #1d1d1f;
            line-height: 1.6;
            margin: 0;
        }
        
        .ticket-actions {
            padding: 2rem;
            border-bottom: 1px solid #e5e5e7;
        }
        
        .ticket-actions h3 {
            margin: 0 0 1rem 0;
            color: #1d1d1f;
            font-size: 1.1rem;
        }
        
        .action-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }
        
        .comments-section {
            padding: 2rem;
        }
        
        .comments-section h3 {
            margin: 0 0 1rem 0;
            color: #1d1d1f;
            font-size: 1.1rem;
        }
        
        .comment {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
        }
        
        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .comment-author {
            font-weight: 500;
            color: #1d1d1f;
        }
        
        .comment-date {
            font-size: 0.8rem;
            color: #86868b;
        }
        
        .comment-content {
            color: #1d1d1f;
            line-height: 1.5;
        }
        
        .comment-internal {
            background: #fff3e0;
            border-left: 4px solid #ff9800;
        }
        
        .attachments-section {
            padding: 2rem;
        }
        
        .attachments-section h3 {
            margin: 0 0 1rem 0;
            color: #1d1d1f;
            font-size: 1.1rem;
        }
        
        .attachment {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 12px;
            margin-bottom: 0.5rem;
        }
        
        .attachment-icon {
            width: 40px;
            height: 40px;
            background: #007aff;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .attachment-info {
            flex: 1;
        }
        
        .attachment-name {
            font-weight: 500;
            color: #1d1d1f;
            margin-bottom: 0.25rem;
        }
        
        .attachment-meta {
            font-size: 0.8rem;
            color: #86868b;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        
        .pagination a,
        .pagination span {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            color: #1d1d1f;
            background: #f2f2f7;
            transition: all 0.3s ease;
        }
        
        .pagination a:hover {
            background: #e5e5e7;
        }
        
        .pagination .current {
            background: #007aff;
            color: white;
        }
        
        .message {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            font-weight: 500;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        @media (max-width: 768px) {
            .tickets-container {
                padding: 1rem;
            }
            
            .tickets-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filters-form {
                grid-template-columns: 1fr;
            }
            
            .action-form {
                grid-template-columns: 1fr;
            }
            
            .table {
                font-size: 0.8rem;
            }
            
            .table th,
            .table td {
                padding: 0.5rem;
            }
        }
    </style>

<div class="tickets-container">
        <div class="tickets-header">
            <h1 class="tickets-title">Gestione Ticket</h1>
            <div class="filter-actions">
                <a href="tickets.php" class="btn btn-secondary">Tutti i Ticket</a>
                <a href="tickets.php?status=open" class="btn btn-primary">Ticket Aperti</a>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistiche -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Totale Ticket</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['by_status']['open']; ?></div>
                <div class="stat-label">Aperti</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['by_status']['in_progress']; ?></div>
                <div class="stat-label">In Lavorazione</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['last_7_days']; ?></div>
                <div class="stat-label">Ultimi 7 giorni</div>
            </div>
        </div>
        
        <?php if ($action === 'view' && $currentTicket): ?>
            <!-- Dettaglio Ticket -->
            <div class="ticket-detail">
                <div class="ticket-detail-header">
                    <h2 class="ticket-detail-title"><?php echo htmlspecialchars($currentTicket['title']); ?></h2>
                    <div class="ticket-meta">
                        <div class="ticket-meta-item">
                            <span class="ticket-meta-label">Codice:</span>
                            <span class="ticket-meta-value ticket-code"><?php echo $currentTicket['ticket_code']; ?></span>
                        </div>
                        <div class="ticket-meta-item">
                            <span class="ticket-meta-label">Stato:</span>
                            <span class="status-badge status-<?php echo $currentTicket['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $currentTicket['status'])); ?>
                            </span>
                        </div>
                        <div class="ticket-meta-item">
                            <span class="ticket-meta-label">Priorità:</span>
                            <span class="priority-badge priority-<?php echo $currentTicket['priority']; ?>">
                                <?php echo ucfirst($currentTicket['priority']); ?>
                            </span>
                        </div>
                        <div class="ticket-meta-item">
                            <span class="ticket-meta-label">Categoria:</span>
                            <span class="ticket-meta-value"><?php echo ucfirst(str_replace('_', ' ', $currentTicket['category'])); ?></span>
                        </div>
                        <div class="ticket-meta-item">
                            <span class="ticket-meta-label">Creato:</span>
                            <span class="ticket-meta-value"><?php echo date('d/m/Y H:i', strtotime($currentTicket['created_at'])); ?></span>
                        </div>
                        <?php if ($currentTicket['user_name']): ?>
                        <div class="ticket-meta-item">
                            <span class="ticket-meta-label">Utente:</span>
                            <span class="ticket-meta-value"><?php echo htmlspecialchars($currentTicket['user_name']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($currentTicket['user_email']): ?>
                        <div class="ticket-meta-item">
                            <span class="ticket-meta-label">Email:</span>
                            <span class="ticket-meta-value"><?php echo htmlspecialchars($currentTicket['user_email']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="ticket-description">
                    <h3>Descrizione</h3>
                    <p><?php echo nl2br(htmlspecialchars($currentTicket['description'])); ?></p>
                </div>
                
                <?php if ($currentTicket['url']): ?>
                <div class="ticket-description">
                    <h3>URL</h3>
                    <p><a href="<?php echo htmlspecialchars($currentTicket['url']); ?>" target="_blank"><?php echo htmlspecialchars($currentTicket['url']); ?></a></p>
                </div>
                <?php endif; ?>
                
                <div class="ticket-actions">
                    <h3>Azioni</h3>
                    <form method="POST" class="action-form">
                        <input type="hidden" name="action" value="update_status">
                        <div class="filter-group">
                            <label for="status">Stato</label>
                            <select name="status" id="status">
                                <option value="open" <?php echo $currentTicket['status'] === 'open' ? 'selected' : ''; ?>>Aperto</option>
                                <option value="in_progress" <?php echo $currentTicket['status'] === 'in_progress' ? 'selected' : ''; ?>>In Lavorazione</option>
                                <option value="resolved" <?php echo $currentTicket['status'] === 'resolved' ? 'selected' : ''; ?>>Risolto</option>
                                <option value="closed" <?php echo $currentTicket['status'] === 'closed' ? 'selected' : ''; ?>>Chiuso</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="priority">Priorità</label>
                            <select name="priority" id="priority">
                                <option value="low" <?php echo $currentTicket['priority'] === 'low' ? 'selected' : ''; ?>>Bassa</option>
                                <option value="medium" <?php echo $currentTicket['priority'] === 'medium' ? 'selected' : ''; ?>>Media</option>
                                <option value="high" <?php echo $currentTicket['priority'] === 'high' ? 'selected' : ''; ?>>Alta</option>
                                <option value="critical" <?php echo $currentTicket['priority'] === 'critical' ? 'selected' : ''; ?>>Critica</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="assigned_to">Assegnato a</label>
                            <input type="text" name="assigned_to" id="assigned_to" 
                                   value="<?php echo htmlspecialchars($currentTicket['assigned_to'] ?? ''); ?>" 
                                   placeholder="Nome dell'assegnatario">
                        </div>
                        <div class="filter-group">
                            <button type="submit" class="btn btn-primary">Aggiorna Ticket</button>
                        </div>
                    </form>
                </div>
                
                <?php if (!empty($attachments)): ?>
                <div class="attachments-section">
                    <h3>Allegati</h3>
                    <?php foreach ($attachments as $attachment): ?>
                    <div class="attachment">
                        <div class="attachment-icon">
                            <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                        <div class="attachment-info">
                            <div class="attachment-name"><?php echo htmlspecialchars($attachment['file_name']); ?></div>
                            <div class="attachment-meta">
                                <?php echo number_format($attachment['file_size'] / 1024, 1); ?> KB • 
                                <?php echo date('d/m/Y H:i', strtotime($attachment['uploaded_at'])); ?>
                            </div>
                        </div>
                        <a href="<?php echo BASEPATH . '/' . $attachment['file_path']; ?>" target="_blank" class="btn btn-secondary">Visualizza</a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <div class="comments-section">
                    <h3>Commenti</h3>
                    
                    <!-- Form per nuovo commento -->
                    <form method="POST" style="margin-bottom: 2rem;">
                        <input type="hidden" name="action" value="add_comment">
                        <div class="filter-group">
                            <label for="comment">Aggiungi commento</label>
                            <textarea name="comment" id="comment" rows="3" style="width: 100%; padding: 0.75rem; border: 2px solid #e5e5e7; border-radius: 8px; font-family: inherit;" placeholder="Scrivi un commento..."></textarea>
                        </div>
                        <div style="margin-top: 1rem;">
                            <label style="display: flex; align-items: center; gap: 0.5rem;">
                                <input type="checkbox" name="is_internal" value="1">
                                <span>Commento interno (non visibile all'utente)</span>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Aggiungi Commento</button>
                    </form>
                    
                    <!-- Lista commenti -->
                    <?php if (!empty($comments)): ?>
                        <?php foreach ($comments as $comment): ?>
                        <div class="comment <?php echo $comment['is_internal'] ? 'comment-internal' : ''; ?>">
                            <div class="comment-header">
                                <span class="comment-author"><?php echo htmlspecialchars($comment['user_name']); ?></span>
                                <span class="comment-date"><?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?></span>
                            </div>
                            <div class="comment-content"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #86868b; font-style: italic;">Nessun commento ancora.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 2rem;">
                <a href="tickets.php" class="btn btn-secondary">← Torna alla lista</a>
                <form method="POST" style="display: inline;" onsubmit="return confirm('Sei sicuro di voler eliminare questo ticket?');">
                    <input type="hidden" name="action" value="delete_ticket">
                    <button type="submit" class="btn btn-danger">Elimina Ticket</button>
                </form>
            </div>
            
        <?php else: ?>
            <!-- Lista Ticket -->
            <div class="filters-bar">
                <form method="GET" class="filters-form">
                    <div class="filter-group">
                        <label for="search">Cerca</label>
                        <input type="text" name="search" id="search" 
                               value="<?php echo htmlspecialchars($filters['search']); ?>" 
                               placeholder="Cerca per titolo, descrizione o codice...">
                    </div>
                    <div class="filter-group">
                        <label for="status">Stato</label>
                        <select name="status" id="status">
                            <option value="">Tutti gli stati</option>
                            <option value="open" <?php echo $filters['status'] === 'open' ? 'selected' : ''; ?>>Aperto</option>
                            <option value="in_progress" <?php echo $filters['status'] === 'in_progress' ? 'selected' : ''; ?>>In Lavorazione</option>
                            <option value="resolved" <?php echo $filters['status'] === 'resolved' ? 'selected' : ''; ?>>Risolto</option>
                            <option value="closed" <?php echo $filters['status'] === 'closed' ? 'selected' : ''; ?>>Chiuso</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="priority">Priorità</label>
                        <select name="priority" id="priority">
                            <option value="">Tutte le priorità</option>
                            <option value="low" <?php echo $filters['priority'] === 'low' ? 'selected' : ''; ?>>Bassa</option>
                            <option value="medium" <?php echo $filters['priority'] === 'medium' ? 'selected' : ''; ?>>Media</option>
                            <option value="high" <?php echo $filters['priority'] === 'high' ? 'selected' : ''; ?>>Alta</option>
                            <option value="critical" <?php echo $filters['priority'] === 'critical' ? 'selected' : ''; ?>>Critica</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="category">Categoria</label>
                        <select name="category" id="category">
                            <option value="">Tutte le categorie</option>
                            <option value="bug" <?php echo $filters['category'] === 'bug' ? 'selected' : ''; ?>>Bug</option>
                            <option value="error" <?php echo $filters['category'] === 'error' ? 'selected' : ''; ?>>Errore</option>
                            <option value="ui_issue" <?php echo $filters['category'] === 'ui_issue' ? 'selected' : ''; ?>>Problema UI</option>
                            <option value="performance" <?php echo $filters['category'] === 'performance' ? 'selected' : ''; ?>>Prestazioni</option>
                            <option value="feature_request" <?php echo $filters['category'] === 'feature_request' ? 'selected' : ''; ?>>Richiesta Funzionalità</option>
                            <option value="other" <?php echo $filters['category'] === 'other' ? 'selected' : ''; ?>>Altro</option>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">Filtra</button>
                        <a href="tickets.php" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
            
            <div class="tickets-table">
                <div class="table-header">
                    <h3 class="table-title">Ticket (<?php echo count($tickets); ?> risultati)</h3>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Codice</th>
                            <th>Titolo</th>
                            <th>Utente</th>
                            <th>Priorità</th>
                            <th>Stato</th>
                            <th>Categoria</th>
                            <th>Data</th>
                            <th>Azioni</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($tickets)): ?>
                            <?php foreach ($tickets as $ticket): ?>
                            <tr>
                                <td>
                                    <span class="ticket-code"><?php echo $ticket['ticket_code']; ?></span>
                                </td>
                                <td>
                                    <div class="ticket-title" title="<?php echo htmlspecialchars($ticket['title']); ?>">
                                        <?php echo htmlspecialchars($ticket['title']); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php echo $ticket['user_name'] ? htmlspecialchars($ticket['user_name']) : 'Anonimo'; ?>
                                </td>
                                <td>
                                    <span class="priority-badge priority-<?php echo $ticket['priority']; ?>">
                                        <?php echo ucfirst($ticket['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $ticket['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo ucfirst(str_replace('_', ' ', $ticket['category'])); ?>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y H:i', strtotime($ticket['created_at'])); ?>
                                </td>
                                <td>
                                    <a href="tickets.php?action=view&id=<?php echo $ticket['id']; ?>" class="btn btn-primary">Visualizza</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2rem; color: #86868b;">
                                    Nessun ticket trovato con i filtri selezionati.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Paginazione -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">← Precedente</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Successivo →</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

<?php
// Include il footer admin
include BASEPATH . '/admin/views/layouts/footer.php';
?> 