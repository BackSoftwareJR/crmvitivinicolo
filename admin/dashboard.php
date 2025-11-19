<?php
/**
 * Admin Dashboard - Gestione Prenotazioni
 * 
 * Dashboard semplificata focalizzata sulla gestione delle prenotazioni
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/admin/models/AdminAuth.php';
require_once BASEPATH . '/admin/models/CalendarModel.php';
require_once BASEPATH . '/admin/models/EventModel.php';
require_once BASEPATH . '/admin/models/BookingModel.php';

// Richiede login admin
AdminAuth::requireLogin();

// Ottiene dati utente corrente
$current_user = AdminAuth::getCurrentUser();

// Ottiene statistiche dashboard
$today = date('Y-m-d');
$week_start = date('Y-m-d', strtotime('monday this week'));
$week_end = date('Y-m-d', strtotime('sunday this week'));

// Statistiche prenotazioni
$booking_stats = BookingModel::getBookingStats('week');

// Prenotazioni in attesa di approvazione
$pending_bookings = BookingModel::getBookings([
    'status' => 'pending'
], 10);

// Prenotazioni confermate oggi
$today_confirmed = BookingModel::getBookings([
    'date_from' => $today,
    'date_to' => $today,
    'status' => 'confirmed'
], 10);

// Prenotazioni real-time (confermate automaticamente)
$realtime_bookings = BookingModel::getBookings([
    'date_from' => $today,
    'status' => 'confirmed',
    'source' => 'public'
], 5);

// Conta prenotazioni per status
$pending_count = BookingModel::countBookings(['status' => 'pending']);
$confirmed_today = BookingModel::countBookings([
    'date_from' => $today,
    'date_to' => $today,
    'status' => 'confirmed'
]);
$total_this_week = BookingModel::countBookings([
    'date_from' => $week_start,
    'date_to' => $week_end
]);

$page_title = 'Dashboard - Admin';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
    <!-- CSS Admin -->
    <link rel="stylesheet" href="assets/css/admin-main.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <!-- Fallback CSS se i file non caricano -->
    <style>
        /* CSS di emergenza per dashboard */
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; }
        .admin-layout { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 250px; background: #2c3e50; color: white; padding: 20px; }
        .admin-main { flex: 1; background: #f8f9fa; }
        .admin-header { background: white; padding: 20px; border-bottom: 1px solid #ddd; }
        .admin-content { padding: 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .booking-item { background: white; padding: 15px; margin: 10px 0; border-radius: 8px; border: 1px solid #ddd; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; margin: 2px; }
        .btn-approve { background: #28a745; color: white; }
        .btn-reject { background: #dc3545; color: white; }
        .nav-item { display: block; padding: 10px; color: white; text-decoration: none; margin: 5px 0; }
        .nav-item:hover { background: rgba(255,255,255,0.1); }
        .nav-item.active { background: rgba(255,255,255,0.2); }
    </style>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="admin-layout">
    
    <!-- Sidebar -->
    <aside class="admin-sidebar">
        <div class="nav-brand">
            <h2>Admin CRM</h2>
        </div>
        
        <nav class="nav-menu">
            <a href="dashboard.php" class="nav-item active">
                📊 Dashboard
            </a>
            <a href="calendar.php" class="nav-item">
                📅 Calendario
            </a>
            <a href="events.php" class="nav-item">
                🎯 Eventi
            </a>
            <a href="bookings.php" class="nav-item">
                📋 Prenotazioni
            </a>
            <a href="users.php" class="nav-item">
                👥 Utenti
            </a>
            <a href="settings.php" class="nav-item">
                ⚙️ Impostazioni
            </a>
        </nav>
    </aside>
    
    <!-- Main Content -->
    <main class="admin-main">
        
        <!-- Header -->
        <header class="admin-header">
            <div>
                <h1>Gestione Prenotazioni</h1>
                <p>Dashboard semplificata per gestire prenotazioni e richieste</p>
            </div>
            
            <div class="user-menu">
                <button class="user-menu-toggle">
                    <span><?php echo htmlspecialchars($current_user['name']); ?></span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>
                <div class="user-dropdown">
                    <a href="profile.php">Profilo</a>
                    <a href="settings.php">Impostazioni</a>
                    <a href="login.php?logout=1">Logout</a>
                </div>
            </div>
        </header>
        
        <!-- Content -->
        <div class="admin-content">
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card urgent">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $pending_count; ?></div>
                        <div class="stat-label">In Attesa</div>
                        <div class="stat-change">
                            Richiedono approvazione
                        </div>
                    </div>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-icon">✅</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $confirmed_today; ?></div>
                        <div class="stat-label">Confermate Oggi</div>
                        <div class="stat-change">
                            Prenotazioni approvate
                        </div>
                    </div>
                </div>
                
                <div class="stat-card info">
                    <div class="stat-icon">📊</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $total_this_week; ?></div>
                        <div class="stat-label">Questa Settimana</div>
                        <div class="stat-change">
                            Totale prenotazioni
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-content">
                        <div class="stat-value">€<?php echo number_format($booking_stats['total_revenue'] ?? 0, 0, ',', '.'); ?></div>
                        <div class="stat-label">Fatturato Settimana</div>
                        <div class="stat-change">
                            €<?php echo number_format($booking_stats['avg_booking_value'] ?? 0, 0, ',', '.'); ?> medio
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Main Dashboard Content -->
            <div class="dashboard-grid">
                
                <!-- Prenotazioni in Attesa -->
                <div class="dashboard-card urgent-card">
                    <div class="card-header">
                        <h3>⏳ Prenotazioni in Attesa</h3>
                        <span class="card-subtitle"><?php echo $pending_count; ?> richieste da approvare</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pending_bookings)): ?>
                            <div class="empty-state">
                                <p>Nessuna prenotazione in attesa di approvazione</p>
                                <span class="success-icon">✅</span>
                            </div>
                        <?php else: ?>
                            <div class="bookings-list">
                                <?php foreach ($pending_bookings as $booking): ?>
                                    <div class="booking-item pending">
                                        <div class="booking-date pending">
                                            <span class="day"><?php echo date('d', strtotime($booking['booking_date'])); ?></span>
                                            <span class="month"><?php echo date('M', strtotime($booking['booking_date'])); ?></span>
                                        </div>
                                        <div class="booking-content">
                                            <h4><?php echo htmlspecialchars($booking['guest_name'] . ' ' . $booking['guest_surname']); ?></h4>
                                            <p><?php echo htmlspecialchars($booking['event_title']); ?></p>
                                            <small><?php echo $booking['booking_time']; ?> • <?php echo $booking['guests_count']; ?> ospiti • €<?php echo number_format($booking['total_amount'], 2); ?></small>
                                        </div>
                                        <div class="booking-actions">
                                            <button class="btn btn-success btn-sm approve-booking" data-booking-id="<?php echo $booking['id']; ?>">
                                                ✅ Approva
                                            </button>
                                            <button class="btn btn-danger btn-sm reject-booking" data-booking-id="<?php echo $booking['id']; ?>">
                                                ❌ Rifiuta
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="card-footer">
                                <a href="bookings.php?status=pending" class="btn btn-outline">Vedi Tutte le Richieste</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Prenotazioni Confermate Oggi -->
                <div class="dashboard-card success-card">
                    <div class="card-header">
                        <h3>✅ Confermate Oggi</h3>
                        <span class="card-subtitle"><?php echo $confirmed_today; ?> prenotazioni approvate</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($today_confirmed)): ?>
                            <div class="empty-state">
                                <p>Nessuna prenotazione confermata oggi</p>
                            </div>
                        <?php else: ?>
                            <div class="bookings-list">
                                <?php foreach ($today_confirmed as $booking): ?>
                                    <div class="booking-item confirmed">
                                        <div class="booking-date confirmed">
                                            <span class="day"><?php echo date('d', strtotime($booking['booking_date'])); ?></span>
                                            <span class="month"><?php echo date('M', strtotime($booking['booking_date'])); ?></span>
                                        </div>
                                        <div class="booking-content">
                                            <h4><?php echo htmlspecialchars($booking['guest_name'] . ' ' . $booking['guest_surname']); ?></h4>
                                            <p><?php echo htmlspecialchars($booking['event_title']); ?></p>
                                            <small><?php echo $booking['booking_time']; ?> • <?php echo $booking['guests_count']; ?> ospiti • €<?php echo number_format($booking['total_amount'], 2); ?></small>
                                        </div>
                                        <div class="booking-actions">
                                            <a href="booking-detail.php?id=<?php echo $booking['id']; ?>" class="btn btn-outline btn-sm">
                                                📋 Dettagli
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Prenotazioni Real-time -->
                <div class="dashboard-card info-card">
                    <div class="card-header">
                        <h3>⚡ Real-time Oggi</h3>
                        <span class="card-subtitle">Confermate automaticamente</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($realtime_bookings)): ?>
                            <div class="empty-state">
                                <p>Nessuna prenotazione real-time oggi</p>
                            </div>
                        <?php else: ?>
                            <div class="bookings-list">
                                <?php foreach ($realtime_bookings as $booking): ?>
                                    <div class="booking-item realtime">
                                        <div class="booking-date realtime">
                                            <span class="day"><?php echo date('d', strtotime($booking['booking_date'])); ?></span>
                                            <span class="month"><?php echo date('M', strtotime($booking['booking_date'])); ?></span>
                                        </div>
                                        <div class="booking-content">
                                            <h4><?php echo htmlspecialchars($booking['guest_name'] . ' ' . $booking['guest_surname']); ?></h4>
                                            <p><?php echo htmlspecialchars($booking['event_title']); ?></p>
                                            <small><?php echo $booking['booking_time']; ?> • <?php echo $booking['guests_count']; ?> ospiti • ⚡ Auto-confermata</small>
                                        </div>
                                        <div class="booking-actions">
                                            <a href="booking-detail.php?id=<?php echo $booking['id']; ?>" class="btn btn-outline btn-sm">
                                                📋 Dettagli
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>🚀 Azioni Rapide</h3>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions">
                            <a href="calendar.php" class="quick-action">
                                <div class="action-icon">📅</div>
                                <div class="action-text">Gestisci Calendario</div>
                            </a>
                            <a href="events/create/wizard.php" class="quick-action">
                                <div class="action-icon">➕</div>
                                <div class="action-text">Nuovo Evento</div>
                            </a>
                            <a href="bookings.php" class="quick-action">
                                <div class="action-icon">📋</div>
                                <div class="action-text">Tutte le Prenotazioni</div>
                            </a>
                            <a href="reports.php" class="quick-action">
                                <div class="action-icon">📊</div>
                                <div class="action-text">Report</div>
                            </a>
                        </div>
                    </div>
                </div>
                
            </div>
            
        </div>
        
    </main>
    
    <script src="assets/js/admin-main.js"></script>
    <script>
        // Gestione approvazione/rifiuto prenotazioni
        document.addEventListener('DOMContentLoaded', function() {
            // Approva prenotazione
            document.querySelectorAll('.approve-booking').forEach(button => {
                button.addEventListener('click', function() {
                    const bookingId = this.dataset.bookingId;
                    if (confirm('Confermi di voler approvare questa prenotazione?')) {
                        approveBooking(bookingId, this);
                    }
                });
            });
            
            // Rifiuta prenotazione
            document.querySelectorAll('.reject-booking').forEach(button => {
                button.addEventListener('click', function() {
                    const bookingId = this.dataset.bookingId;
                    const reason = prompt('Motivo del rifiuto (opzionale):');
                    if (reason !== null) {
                        rejectBooking(bookingId, reason, this);
                    }
                });
            });
        });
        
        // Funzione per approvare prenotazione
        async function approveBooking(bookingId, button) {
            try {
                const response = await fetch('./api/booking_actions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'approve',
                        booking_id: bookingId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Prenotazione approvata con successo!', 'success');
                    // Ricarica la pagina per aggiornare le statistiche
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showNotification('Errore: ' + (result.error || 'Errore sconosciuto'), 'error');
                }
            } catch (error) {
                console.error('Errore approvazione:', error);
                showNotification('Errore di connessione', 'error');
            }
        }
        
        // Funzione per rifiutare prenotazione
        async function rejectBooking(bookingId, reason, button) {
            try {
                const response = await fetch('./api/booking_actions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'reject',
                        booking_id: bookingId,
                        reason: reason
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Prenotazione rifiutata', 'warning');
                    // Ricarica la pagina per aggiornare le statistiche
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showNotification('Errore: ' + (result.error || 'Errore sconosciuto'), 'error');
                }
            } catch (error) {
                console.error('Errore rifiuto:', error);
                showNotification('Errore di connessione', 'error');
            }
        }
        
        // Funzione per mostrare notifiche
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.textContent = message;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 1rem 1.5rem;
                border-radius: 8px;
                color: white;
                font-weight: 500;
                z-index: 9999;
                animation: slideIn 0.3s ease;
            `;
            
            // Colori per tipo
            switch(type) {
                case 'success':
                    notification.style.background = '#10B981';
                    break;
                case 'error':
                    notification.style.background = '#EF4444';
                    break;
                case 'warning':
                    notification.style.background = '#F59E0B';
                    break;
                default:
                    notification.style.background = '#3B82F6';
            }
            
            document.body.appendChild(notification);
            
            // Rimuovi dopo 3 secondi
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
        
        // Auto-refresh stats ogni 5 minuti
        setInterval(function() {
            // Implementare refresh AJAX delle statistiche
            console.log('Auto-refresh stats...');
        }, 300000);
    </script>
    
    <style>
        /* Stili per le nuove card */
        .urgent-card {
            border-left: 4px solid #F59E0B;
        }
        
        .success-card {
            border-left: 4px solid #10B981;
        }
        
        .info-card {
            border-left: 4px solid #3B82F6;
        }
        
        /* Stili per le prenotazioni */
        .booking-item.pending {
            border-left: 3px solid #F59E0B;
            background: #FFFBEB;
        }
        
        .booking-item.confirmed {
            border-left: 3px solid #10B981;
            background: #ECFDF5;
        }
        
        .booking-item.realtime {
            border-left: 3px solid #3B82F6;
            background: #EFF6FF;
        }
        
        .booking-date.pending {
            background: #F59E0B;
            color: white;
        }
        
        .booking-date.confirmed {
            background: #10B981;
            color: white;
        }
        
        .booking-date.realtime {
            background: #3B82F6;
            color: white;
        }
        
        .booking-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .btn-success {
            background: #10B981;
            border-color: #10B981;
            color: white;
        }
        
        .btn-success:hover {
            background: #059669;
            border-color: #059669;
        }
        
        .btn-danger {
            background: #EF4444;
            border-color: #EF4444;
            color: white;
        }
        
        .btn-danger:hover {
            background: #DC2626;
            border-color: #DC2626;
        }
        
        .card-footer {
            padding: 1rem;
            border-top: 1px solid #E5E7EB;
            background: #F9FAFB;
            text-align: center;
        }
        
        .success-icon {
            font-size: 2rem;
            color: #10B981;
            margin-top: 1rem;
        }
        
        /* Animazioni notifiche */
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
        
        /* Responsive */
        @media (max-width: 768px) {
            .booking-actions {
                flex-direction: column;
            }
            
            .booking-actions .btn {
                width: 100%;
            }
        }
    </style>
    
</body>
</html> 