<?php
/**
 * Admin - Gestione Richieste Modifica Prenotazioni
 * 
 * Pagina per gestire le richieste di modifica/cancellazione inviate dagli utenti
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/admin/models/AdminAuth.php';

// Verifica autenticazione admin
AdminAuth::requireAuth();

// Gestione azioni
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $request_id = (int)($_POST['request_id'] ?? 0);
    
    if ($request_id > 0) {
        switch ($action) {
            case 'approve':
                // TODO: Implementare approvazione richiesta
                $_SESSION['success'] = 'Richiesta approvata con successo';
                break;
                
            case 'reject':
                $rejection_reason = $_POST['rejection_reason'] ?? '';
                // TODO: Implementare rifiuto richiesta
                $_SESSION['success'] = 'Richiesta rifiutata';
                break;
                
            case 'complete':
                // TODO: Implementare completamento richiesta
                $_SESSION['success'] = 'Richiesta completata';
                break;
        }
        
        header('Location: booking_modification_requests.php');
        exit;
    }
}

// Filtri
$status_filter = $_GET['status'] ?? 'pending';
$type_filter = $_GET['type'] ?? '';

// Query per ottenere le richieste
$where_conditions = ['1=1'];
$params = [];

if (!empty($status_filter)) {
    $where_conditions[] = 'bmr.status = ?';
    $params[] = $status_filter;
}

if (!empty($type_filter)) {
    $where_conditions[] = 'bmr.request_type = ?';
    $params[] = $type_filter;
}

$where_clause = implode(' AND ', $where_conditions);

$sql = "
    SELECT 
        bmr.*,
        eb.booking_number,
        eb.guest_name,
        eb.guest_surname,
        eb.guest_email,
        eb.total_amount,
        e.title as experience_title,
        u.first_name as user_first_name,
        u.last_name as user_last_name,
        u.email as user_email
    FROM booking_modification_requests bmr
    LEFT JOIN experience_bookings eb ON bmr.booking_id = eb.id
    LEFT JOIN events e ON eb.event_id = e.id
    LEFT JOIN users u ON bmr.user_id = u.id
    WHERE $where_clause
    ORDER BY bmr.created_at DESC
";

$requests = db_fetch_all($sql, str_repeat('s', count($params)), $params);

// Statistiche
$stats = [
    'pending' => db_fetch_assoc("SELECT COUNT(*) as count FROM booking_modification_requests WHERE status = 'pending'")['count'] ?? 0,
    'approved' => db_fetch_assoc("SELECT COUNT(*) as count FROM booking_modification_requests WHERE status = 'approved'")['count'] ?? 0,
    'completed' => db_fetch_assoc("SELECT COUNT(*) as count FROM booking_modification_requests WHERE status = 'completed'")['count'] ?? 0,
    'rejected' => db_fetch_assoc("SELECT COUNT(*) as count FROM booking_modification_requests WHERE status = 'rejected'")['count'] ?? 0,
];

$page_title = 'Richieste Modifica Prenotazioni - Admin';
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="assets/css/admin-main.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
        }
        
        .filters {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .request-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
            overflow: hidden;
        }
        
        .request-header {
            padding: 1rem;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .request-body {
            padding: 1rem;
        }
        
        .request-actions {
            padding: 1rem;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
            display: flex;
            gap: 0.5rem;
        }
        
        .priority-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .priority-high { background: #fee2e2; color: #991b1b; }
        .priority-medium { background: #fef3c7; color: #92400e; }
        .priority-low { background: #dcfce7; color: #166534; }
        .priority-urgent { background: #fecaca; color: #7f1d1d; }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'views/layouts/header.php'; ?>
        
        <main class="admin-main">
            <div class="page-header">
                <h1>🔄 Richieste Modifica Prenotazioni</h1>
                <p>Gestisci le richieste di modifica e cancellazione inviate dagli utenti</p>
            </div>

            <!-- Statistiche -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number" style="color: #f59e0b;"><?php echo $stats['pending']; ?></div>
                    <div class="stat-label">In Attesa</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #10b981;"><?php echo $stats['approved']; ?></div>
                    <div class="stat-label">Approvate</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #3b82f6;"><?php echo $stats['completed']; ?></div>
                    <div class="stat-label">Completate</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #ef4444;"><?php echo $stats['rejected']; ?></div>
                    <div class="stat-label">Rifiutate</div>
                </div>
            </div>

            <!-- Filtri -->
            <div class="filters">
                <label>Stato:</label>
                <select name="status" onchange="updateFilters()">
                    <option value="">Tutti</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>In Attesa</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approvate</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completate</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rifiutate</option>
                </select>

                <label>Tipo:</label>
                <select name="type" onchange="updateFilters()">
                    <option value="">Tutti</option>
                    <option value="modify_date" <?php echo $type_filter === 'modify_date' ? 'selected' : ''; ?>>Modifica Data</option>
                    <option value="modify_guests" <?php echo $type_filter === 'modify_guests' ? 'selected' : ''; ?>>Modifica Ospiti</option>
                    <option value="cancel_booking" <?php echo $type_filter === 'cancel_booking' ? 'selected' : ''; ?>>Cancellazione</option>
                    <option value="other" <?php echo $type_filter === 'other' ? 'selected' : ''; ?>>Altro</option>
                </select>
            </div>

            <!-- Lista richieste -->
            <div class="requests-list">
                <?php if (empty($requests)): ?>
                    <div class="empty-state">
                        <h3>Nessuna richiesta trovata</h3>
                        <p>Non ci sono richieste di modifica con i filtri selezionati.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($requests as $request): ?>
                        <div class="request-card">
                            <div class="request-header">
                                <div>
                                    <h3><?php echo htmlspecialchars($request['experience_title']); ?></h3>
                                    <p>Prenotazione: <?php echo htmlspecialchars($request['booking_number']); ?></p>
                                </div>
                                <div>
                                    <span class="priority-badge priority-<?php echo strtolower($request['priority']); ?>">
                                        <?php echo ucfirst($request['priority']); ?>
                                    </span>
                                    <span class="status-badge status-<?php echo strtolower($request['status']); ?>">
                                        <?php echo ucfirst($request['status']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="request-body">
                                <div class="request-details">
                                    <p><strong>Cliente:</strong> <?php echo htmlspecialchars($request['user_first_name'] . ' ' . $request['user_last_name']); ?></p>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($request['user_email']); ?></p>
                                    <p><strong>Tipo richiesta:</strong> 
                                        <?php 
                                        $type_labels = [
                                            'modify_date' => 'Modifica Data/Orario',
                                            'modify_guests' => 'Modifica Ospiti', 
                                            'cancel_booking' => 'Cancellazione',
                                            'other' => 'Altro'
                                        ];
                                        echo $type_labels[$request['request_type']] ?? $request['request_type'];
                                        ?>
                                    </p>
                                    <p><strong>Data attuale:</strong> <?php echo date('d/m/Y H:i', strtotime($request['current_booking_date'] . ' ' . $request['current_booking_time'])); ?></p>
                                    
                                    <?php if ($request['requested_booking_date']): ?>
                                        <p><strong>Nuova data richiesta:</strong> <?php echo date('d/m/Y H:i', strtotime($request['requested_booking_date'] . ' ' . $request['requested_booking_time'])); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if ($request['user_message']): ?>
                                        <p><strong>Messaggio utente:</strong></p>
                                        <div style="background: #f8f9fa; padding: 1rem; border-radius: 4px; margin-top: 0.5rem;">
                                            <?php echo nl2br(htmlspecialchars($request['user_message'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if ($request['status'] === 'pending'): ?>
                                <div class="request-actions">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-success">Approva</button>
                                    </form>
                                    
                                    <button type="button" class="btn btn-danger" onclick="showRejectModal(<?php echo $request['id']; ?>)">Rifiuta</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function updateFilters() {
            const status = document.querySelector('select[name="status"]').value;
            const type = document.querySelector('select[name="type"]').value;
            
            const params = new URLSearchParams();
            if (status) params.append('status', status);
            if (type) params.append('type', type);
            
            window.location.href = 'booking_modification_requests.php?' + params.toString();
        }
        
        function showRejectModal(requestId) {
            // TODO: Implementare modal per inserire motivo rifiuto
            const reason = prompt('Motivo del rifiuto:');
            if (reason) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="request_id" value="${requestId}">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="rejection_reason" value="${reason}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
