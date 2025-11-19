<?php
/**
 * User Details - Pagina Dettaglio Utente
 * Design Apple-style per visualizzare tutti i dettagli di un utente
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

$user_id = (int)($_GET['id'] ?? 0);
$cantina_user_role = $_SESSION['cantina_user_role'];

if ($user_id <= 0) {
    header('Location: users_management.php');
    exit;
}

// Carica i dettagli utente
$conn = db_connect();

// Dati utente base
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: users_management.php?error=user_not_found');
    exit;
}

$user = $result->fetch_assoc();

// Prenotazioni esperienze
$bookings = [];
try {
    $bookings_sql = "
        SELECT 
            eb.id,
            eb.booking_date,
            eb.status,
            eb.guest_count,
            eb.total_price,
            eb.created_at,
            e.name,
            e.slug
        FROM experience_bookings eb
        LEFT JOIN experiences e ON eb.experience_id = e.id
        WHERE eb.user_id = ?
        ORDER BY eb.booking_date DESC
        LIMIT 20
    ";
    $stmt = $conn->prepare($bookings_sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {}

// Ordini Wine Club
$orders = [];
try {
    $orders_sql = "
        SELECT 
            id,
            order_number,
            created_at,
            status,
            total_amount,
            shipping_status
        FROM wine_club_orders
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 20
    ";
    $stmt = $conn->prepare($orders_sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {}

// Adozioni filari
$adoptions = [];
try {
    $adoptions_sql = "
        SELECT 
            id,
            row_number,
            adoption_year,
            start_date,
            end_date,
            status,
            amount
        FROM adopters
        WHERE user_id = ?
        ORDER BY start_date DESC
    ";
    $stmt = $conn->prepare($adoptions_sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $adoptions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {}

// Conteggi semplici per visualizzazione
$bookings_count = count($bookings);
$orders_count = count($orders);
$adoptions_count = count($adoptions);

// Valutazione utente
$user_rating = null;
try {
    $rating_sql = "SELECT * FROM user_ratings WHERE email = ?";
    $stmt = $conn->prepare($rating_sql);
    $stmt->bind_param('s', $user['email']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user_rating = $result->fetch_assoc();
    }
} catch (Exception $e) {}

// Determina fonte iscrizione
$source = 'Registrazione Diretta';
if ($user['referral_source']) {
    $source = ucfirst($user['referral_source']);
} elseif ($adoptions_count > 0) {
    $source = 'Adotta un Filare';
} elseif ($user['wine_club'] === 'iscritto') {
    $source = 'Wine Club';
} elseif ($bookings_count > 0) {
    $source = 'Esperienze';
}

$page_title = 'Dettagli Utente: ' . trim($user['first_name'] . ' ' . $user['last_name']);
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
    
    --color-bg: #f5f5f7;
    --color-surface: #ffffff;
    --color-text: #1d1d1f;
    --color-text-secondary: #86868b;
    --color-border: #d2d2d7;
    --color-accent: #C9A961;
    --color-success: #10b981;
    --color-warning: #f59e0b;
    --color-danger: #ef4444;
    
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
}

body {
    background: var(--color-bg);
    color: var(--color-text);
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    line-height: 1.5;
}

.user-details-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: var(--spacing-lg);
}

.back-button {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.25rem;
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    color: var(--color-text);
    text-decoration: none;
    font-weight: 500;
    margin-bottom: var(--spacing-lg);
    transition: all 0.2s;
}

.back-button:hover {
    background: var(--color-accent);
    color: white;
    border-color: var(--color-accent);
}

.user-header {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    margin-bottom: var(--spacing-lg);
}

.user-header-top {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: var(--spacing-md);
}

.user-title {
    font-size: 2rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.user-email {
    color: var(--color-text-secondary);
    font-size: 1.125rem;
}

.user-actions {
    display: flex;
    gap: var(--spacing-sm);
}

.btn {
    padding: 0.75rem 1.25rem;
    border-radius: var(--radius-md);
    border: none;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-primary {
    background: var(--color-accent);
    color: white;
}

.btn-primary:hover {
    background: #A39067;
}

.btn-danger {
    background: var(--color-danger);
    color: white;
}

.btn-danger:hover {
    background: #dc2626;
}

.content-grid {
    display: grid;
    gap: var(--spacing-lg);
}

.section-card {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
}

.section-title {
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: var(--spacing-md);
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: var(--spacing-md);
}

.info-item {
    padding: var(--spacing-sm);
    background: var(--color-bg);
    border-radius: var(--radius-sm);
}

.info-label {
    font-size: 0.875rem;
    color: var(--color-text-secondary);
    margin-bottom: 0.25rem;
}

.info-value {
    font-weight: 500;
}

.badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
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

table {
    width: 100%;
    border-collapse: collapse;
}

table th {
    text-align: left;
    padding: var(--spacing-sm);
    border-bottom: 2px solid var(--color-border);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text-secondary);
}

table td {
    padding: var(--spacing-sm);
    border-bottom: 1px solid var(--color-border);
}

table tr:last-child td {
    border-bottom: none;
}

.empty-state {
    text-align: center;
    padding: var(--spacing-xl);
    color: var(--color-text-secondary);
}

@media (max-width: 768px) {
    .user-header-top {
        flex-direction: column;
        gap: var(--spacing-md);
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="user-details-container">
    <a href="users_management.php" class="back-button">
        <i class="fas fa-arrow-left"></i>
        Torna alla Lista Utenti
    </a>
    
    <!-- Header Utente -->
    <div class="user-header">
        <div class="user-header-top">
            <div>
                <h1 class="user-title"><?php echo htmlspecialchars(trim($user['first_name'] . ' ' . $user['last_name'])); ?></h1>
                <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
            </div>
            <div class="user-actions">
                <button class="btn btn-primary" onclick="resetPassword(<?php echo $user_id; ?>)">
                    <i class="fas fa-key"></i>
                    Reset Password
                </button>
                <button class="btn btn-danger" onclick="deleteUser(<?php echo $user_id; ?>, '<?php echo htmlspecialchars(trim($user['first_name'] . ' ' . $user['last_name'])); ?>')">
                    <i class="fas fa-trash"></i>
                    Elimina Account
                </button>
            </div>
        </div>
        
    </div>
    
    <!-- Contenuto -->
    <div class="content-grid">
        <!-- Informazioni Base -->
        <div class="section-card">
            <h2 class="section-title">Informazioni Base</h2>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Nome Completo</div>
                    <div class="info-value"><?php echo htmlspecialchars(trim($user['first_name'] . ' ' . $user['last_name'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Telefono</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['phone'] ?: '-'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Data di Nascita</div>
                    <div class="info-value"><?php echo $user['birth_date'] ? date('d/m/Y', strtotime($user['birth_date'])) : '-'; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Indirizzo</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['address'] ?: '-'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Città</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['city'] ?: '-'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">CAP</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['postal_code'] ?: '-'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Paese</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['country'] ?: '-'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Fonte Iscrizione</div>
                    <div class="info-value"><?php echo htmlspecialchars($source); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Wine Club -->
        <?php if ($user['wine_club'] === 'iscritto'): ?>
        <div class="section-card">
            <h2 class="section-title">Wine Club</h2>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Stato</div>
                    <div class="info-value">
                        <?php 
                        if ($user['wine_club_status'] === 'attivo') {
                            echo '<span class="badge badge-success">Attivo</span>';
                        } elseif ($user['wine_club_status'] === 'sospeso') {
                            echo '<span class="badge badge-warning">Sospeso</span>';
                        } else {
                            echo '<span class="badge badge-danger">Cancellato</span>';
                        }
                        ?>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-label">Data Iscrizione</div>
                    <div class="info-value"><?php echo $user['wine_club_join_date'] ? date('d/m/Y', strtotime($user['wine_club_join_date'])) : '-'; ?></div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Valutazione Utente -->
        <div class="section-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-md);">
                <h2 class="section-title" style="margin-bottom: 0;">Valutazione Utente</h2>
                <button class="btn btn-primary" onclick="openRatingModal()" style="padding: 0.5rem 1rem; font-size: 0.875rem;">
                    <i class="fas fa-edit"></i>
                    <?php echo $user_rating ? 'Modifica Valutazione' : 'Aggiungi Valutazione'; ?>
                </button>
            </div>
            
            <?php if ($user_rating): ?>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Punteggio</div>
                    <div class="info-value">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <div style="font-size: 1.5rem; font-weight: 600; color: var(--color-accent);">
                                <?php echo $user_rating['score']; ?>/100
                            </div>
                            <div style="flex: 1; height: 8px; background: var(--color-bg); border-radius: 4px; overflow: hidden;">
                                <div style="width: <?php echo $user_rating['score']; ?>%; height: 100%; background: var(--color-accent); transition: width 0.3s;"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php if ($user_rating['notes']): ?>
                <div class="info-item" style="grid-column: 1 / -1;">
                    <div class="info-label">Note</div>
                    <div class="info-value" style="white-space: pre-wrap;"><?php echo htmlspecialchars($user_rating['notes']); ?></div>
                </div>
                <?php endif; ?>
                <div class="info-item">
                    <div class="info-label">Ultima Modifica</div>
                    <div class="info-value"><?php echo $user_rating['updated_at'] ? date('d/m/Y H:i', strtotime($user_rating['updated_at'])) : date('d/m/Y H:i', strtotime($user_rating['created_at'])); ?></div>
                </div>
            </div>
            <?php else: ?>
            <div class="empty-state" style="padding: var(--spacing-lg);">
                <i class="fas fa-star" style="font-size: 2rem; opacity: 0.3; margin-bottom: var(--spacing-sm);"></i>
                <p>Nessuna valutazione assegnata a questo utente</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Account Info -->
        <div class="section-card">
            <h2 class="section-title">Informazioni Account</h2>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Ruolo</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['role']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Stato Account</div>
                    <div class="info-value">
                        <?php echo $user['is_active'] ? '<span class="badge badge-success">Attivo</span>' : '<span class="badge badge-danger">Disattivato</span>'; ?>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-label">Ultimo Login</div>
                    <div class="info-value"><?php echo $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : 'Mai'; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Registrato il</div>
                    <div class="info-value"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Newsletter</div>
                    <div class="info-value"><?php echo $user['newsletter_consent'] ? 'Iscritto (' . $user['newsletter_frequency'] . ')' : 'Non iscritto'; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Lingua Preferita</div>
                    <div class="info-value"><?php echo strtoupper($user['preferred_language']); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Prenotazioni Esperienze -->
        <?php if (count($bookings) > 0): ?>
        <div class="section-card">
            <h2 class="section-title">Prenotazioni Esperienze (<?php echo count($bookings); ?>)</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Esperienza</th>
                        <th>Data</th>
                        <th>Ospiti</th>
                        <th>Importo</th>
                        <th>Stato</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td>#<?php echo $booking['id']; ?></td>
                        <td><?php echo htmlspecialchars($booking['name']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?></td>
                        <td><?php echo $booking['guest_count']; ?></td>
                        <td>€<?php echo number_format($booking['total_price'], 2); ?></td>
                        <td>
                            <?php 
                            if ($booking['status'] === 'confirmed') {
                                echo '<span class="badge badge-success">Confermato</span>';
                            } elseif ($booking['status'] === 'pending') {
                                echo '<span class="badge badge-warning">In attesa</span>';
                            } else {
                                echo '<span class="badge badge-danger">' . ucfirst($booking['status']) . '</span>';
                            }
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Ordini Wine Club -->
        <?php if (count($orders) > 0): ?>
        <div class="section-card">
            <h2 class="section-title">Ordini Wine Club (<?php echo count($orders); ?>)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Numero Ordine</th>
                        <th>Data</th>
                        <th>Importo</th>
                        <th>Stato Ordine</th>
                        <th>Stato Spedizione</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                        <td>€<?php echo number_format($order['total_amount'], 2); ?></td>
                        <td>
                            <?php 
                            if ($order['status'] === 'completed') {
                                echo '<span class="badge badge-success">Completato</span>';
                            } elseif ($order['status'] === 'pending') {
                                echo '<span class="badge badge-warning">In attesa</span>';
                            } else {
                                echo '<span class="badge badge-info">' . ucfirst($order['status']) . '</span>';
                            }
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($order['shipping_status'] ?: '-'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Adozioni -->
        <?php if (count($adoptions) > 0): ?>
        <div class="section-card">
            <h2 class="section-title">Adozioni Filari (<?php echo count($adoptions); ?>)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Numero Filare</th>
                        <th>Anno</th>
                        <th>Data Inizio</th>
                        <th>Data Fine</th>
                        <th>Importo</th>
                        <th>Stato</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($adoptions as $adoption): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($adoption['row_number']); ?></td>
                        <td><?php echo $adoption['adoption_year']; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($adoption['start_date'])); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($adoption['end_date'])); ?></td>
                        <td>€<?php echo number_format($adoption['amount'], 2); ?></td>
                        <td>
                            <?php 
                            if ($adoption['status'] === 'active') {
                                echo '<span class="badge badge-success">Attivo</span>';
                            } else {
                                echo '<span class="badge badge-danger">' . ucfirst($adoption['status']) . '</span>';
                            }
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Valutazione -->
<div id="ratingModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: white; border-radius: var(--radius-lg); max-width: 600px; width: 100%; box-shadow: var(--shadow-lg);">
        <div style="padding: var(--spacing-lg); border-bottom: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.5rem; font-weight: 600; margin: 0;">Valutazione Utente</h3>
            <button onclick="closeRatingModal()" style="width: 32px; height: 32px; border-radius: 50%; background: var(--color-bg); border: none; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div style="padding: var(--spacing-lg);">
            <div style="margin-bottom: var(--spacing-md);">
                <label style="display: block; font-weight: 500; margin-bottom: 0.5rem;">Punteggio (0-100)</label>
                <input type="range" id="ratingScore" min="0" max="100" value="<?php echo $user_rating['score'] ?? 50; ?>" 
                       style="width: 100%; height: 8px; border-radius: 4px; background: var(--color-bg); outline: none; -webkit-appearance: none;"
                       oninput="updateScoreDisplay(this.value)">
                <div style="display: flex; justify-content: space-between; margin-top: 0.5rem;">
                    <span style="font-size: 0.875rem; color: var(--color-text-secondary);">0</span>
                    <span id="scoreDisplay" style="font-size: 1.25rem; font-weight: 600; color: var(--color-accent);"><?php echo $user_rating['score'] ?? 50; ?></span>
                    <span style="font-size: 0.875rem; color: var(--color-text-secondary);">100</span>
                </div>
            </div>
            
            <div style="margin-bottom: var(--spacing-md);">
                <label style="display: block; font-weight: 500; margin-bottom: 0.5rem;">Note</label>
                <textarea id="ratingNotes" rows="4" 
                          style="width: 100%; padding: 0.75rem; border: 2px solid var(--color-border); border-radius: var(--radius-md); font-family: inherit; resize: vertical;"
                          placeholder="Aggiungi note sulla valutazione dell'utente..."><?php echo htmlspecialchars($user_rating['notes'] ?? ''); ?></textarea>
            </div>
            
            <div style="display: flex; gap: var(--spacing-sm);">
                <button onclick="saveRating()" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i>
                    Salva Valutazione
                </button>
                <button onclick="closeRatingModal()" class="btn" style="flex: 1; background: var(--color-bg); color: var(--color-text);">
                    Annulla
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Gestione Modal Valutazione
function openRatingModal() {
    document.getElementById('ratingModal').style.display = 'flex';
}

function closeRatingModal() {
    document.getElementById('ratingModal').style.display = 'none';
}

function updateScoreDisplay(value) {
    document.getElementById('scoreDisplay').textContent = value;
}

function saveRating() {
    const score = document.getElementById('ratingScore').value;
    const notes = document.getElementById('ratingNotes').value;
    const email = '<?php echo addslashes($user['email']); ?>';
    
    fetch('api/save_user_rating.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            email: email,
            score: parseInt(score),
            notes: notes
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Valutazione salvata con successo!');
            location.reload();
        } else {
            alert('Errore: ' + data.message);
        }
    })
    .catch(error => {
        alert('Errore durante il salvataggio della valutazione');
        console.error(error);
    });
}

// Click fuori dal modal per chiudere
document.getElementById('ratingModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeRatingModal();
    }
});

function resetPassword(userId) {
    if (!confirm('Vuoi generare un link di reset password per questo utente?')) {
        return;
    }
    
    fetch('api/reset_user_password.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({user_id: userId, send_email: false})
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            prompt('Link di reset password generato. Copia e condividi con l\'utente:', data.reset_link);
        } else {
            alert('Errore: ' + data.message);
        }
    })
    .catch(error => alert('Errore durante la generazione del link'));
}

function deleteUser(userId, userName) {
    // Primo avviso - dettagliato
    const firstConfirm = confirm(
        `⚠️ ATTENZIONE: ELIMINAZIONE PERMANENTE ⚠️\n\n` +
        `Stai per eliminare l'account di: ${userName}\n\n` +
        `QUESTA AZIONE ELIMINERÀ DEFINITIVAMENTE:\n` +
        `• Tutti i dati personali dell'utente\n` +
        `• Tutte le prenotazioni esperienze effettuate\n` +
        `• Tutti gli ordini Wine Club\n` +
        `• Tutte le adozioni filari\n` +
        `• Carrello e sessioni di pagamento\n` +
        `• Storico completo delle attività\n\n` +
        `⚠️ QUESTA AZIONE È IRREVERSIBILE ⚠️\n\n` +
        `Usare questo pulsante SOLO se si vuole eliminare completamente l'utente e tutti i suoi dati.\n\n` +
        `Vuoi continuare?`
    );
    
    if (!firstConfirm) {
        return;
    }
    
    // Secondo avviso - conferma finale
    const finalConfirm = confirm(
        `CONFERMA FINALE\n\n` +
        `Digitando OK confermi di voler eliminare PERMANENTEMENTE:\n` +
        `• Utente: ${userName}\n` +
        `• Tutti i suoi dati e attività\n\n` +
        `Sei ASSOLUTAMENTE sicuro?`
    );
    
    if (!finalConfirm) {
        return;
    }
    
    // Procedi con l'eliminazione
    fetch('api/delete_user.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({user_id: userId})
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✅ Utente eliminato con successo.\n\nTutti i dati associati sono stati rimossi definitivamente.');
            window.location.href = 'users_management.php';
        } else {
            alert('❌ Errore durante l\'eliminazione:\n' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Errore di connessione durante l\'eliminazione dell\'utente');
    });
}
</script>

</body>
</html>

