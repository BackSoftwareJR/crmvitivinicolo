<?php
/**
 * Gestisci Pagamenti - Inserimento link pagamento abbonamenti
 * Permette di inserire un link di pagamento per un abbonamento e inviarlo via email
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/subscriptions.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica login area cantina
if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

// Messaggi
$message = '';
$error = '';

// Gestisce il parametro GET per pre-selezionare l'abbonamento
$selected_subscription_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$selected_subscription = null;
$selected_user = null;

if ($selected_subscription_id > 0) {
    $selected_subscription = get_subscription($selected_subscription_id);
    if ($selected_subscription) {
        $selected_user = db_fetch_assoc("SELECT * FROM users WHERE id = " . (int)$selected_subscription['user_id']);
    }
}

// Ottiene tutti gli abbonamenti attivi per la selezione
$active_subscriptions = [];
try {
    $active_subscriptions = db_fetch_all("
        SELECT s.*, u.email, u.first_name, u.last_name 
        FROM subscriptions s 
        LEFT JOIN users u ON s.user_id = u.id 
        WHERE s.status = 'active' AND s.approval_status = 'approved'
        ORDER BY s.created_at DESC
    ");
} catch (Exception $e) {
    // Gestisce errori
}

// Filtro per stato pagamento
$payment_status_filter = $_GET['payment_status'] ?? 'all';
// Filtro per abbonamento (se selezionato)
$subscription_filter = $selected_subscription_id > 0 ? $selected_subscription_id : 0;

// Ottiene i link di pagamento esistenti
$payment_links = [];
try {
    $where_conditions = ["s.payment_link_url IS NOT NULL", "s.payment_link_url != ''"];
    
    // Filtra per abbonamento se specificato
    if ($subscription_filter > 0) {
        $where_conditions[] = "s.id = " . (int)$subscription_filter;
    }
    
    // Aggiungi filtro per stato pagamento
    if ($payment_status_filter !== 'all') {
        $status_filter = db_escape($payment_status_filter);
        $where_conditions[] = "s.payment_status = '$status_filter'";
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    $payment_links = db_fetch_all("
        SELECT s.*, u.email, u.first_name, u.last_name, 
               s.payment_link_url, s.payment_link_expires_at, s.payment_status, s.renewal_date
        FROM subscriptions s 
        LEFT JOIN users u ON s.user_id = u.id 
        WHERE $where_clause
        ORDER BY s.updated_at DESC
        LIMIT 100
    ");
} catch (Exception $e) {
    // Gestisce errori
    error_log("Error fetching payment links: " . $e->getMessage());
}

$page_title = 'Gestisci Pagamenti - Wine Club';
?>
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<!-- CSS area cantina -->
<link rel="stylesheet" href="assets/css/cantina-style.css?v=<?php echo time(); ?>">
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<?php include 'views/layouts/cantina-header.php'; ?>

<div class="cantina-container">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]">Gestisci Pagamenti</h1>
                        <p class="text-sm text-gray-600">Inserisci link di pagamento e invia email ai clienti</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <a href="gestione-abbonamenti.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all duration-200 flex items-center gap-2">
                        <i class="fas fa-arrow-left"></i>
                        Indietro
                    </a>
                </div>
            </div>
        </div>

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

        <!-- Informazioni Abbonamento Selezionato -->
        <?php if ($selected_subscription && $selected_user): ?>
        <div class="glass-card rounded-xl p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-[#4a3a5a]">
                    <i class="fas fa-user-circle mr-2"></i>Informazioni Abbonamento
                </h2>
                <a href="gestisci-pagamenti.php" class="text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i> Rimuovi selezione
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-sm text-gray-600">Cliente</p>
                    <p class="font-medium"><?php echo htmlspecialchars($selected_user['first_name'] . ' ' . $selected_user['last_name']); ?></p>
                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($selected_user['email']); ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Numero Abbonamento</p>
                    <p class="font-medium"><?php echo htmlspecialchars($selected_subscription['subscription_number']); ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Stato Pagamento</p>
                    <?php
                    $payment_status = $selected_subscription['payment_status'] ?? 'pending';
                    $status_colors = [
                        'paid' => 'bg-green-100 text-green-800',
                        'pending' => 'bg-orange-100 text-orange-800',
                        'failed' => 'bg-red-100 text-red-800'
                    ];
                    $status_labels = [
                        'paid' => 'Avvenuto con successo',
                        'pending' => 'In attesa',
                        'failed' => 'Rifiutato'
                    ];
                    $color = $status_colors[$payment_status] ?? 'bg-gray-100 text-gray-800';
                    $label = $status_labels[$payment_status] ?? ucfirst($payment_status);
                    ?>
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-medium <?php echo $color; ?>">
                        <?php echo htmlspecialchars($label); ?>
                    </span>
                </div>
            </div>
            
            <!-- Timeline Prossimo Rinnovo -->
            <?php if (!empty($selected_subscription['renewal_date'])): ?>
            <div class="mt-4 pt-4 border-t border-gray-200">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Prossimo Rinnovo</p>
                        <p class="font-medium text-lg"><?php echo date('d/m/Y', strtotime($selected_subscription['renewal_date'])); ?></p>
                        <?php
                        $renewal_date = strtotime($selected_subscription['renewal_date']);
                        $days_until_renewal = ceil(($renewal_date - time()) / 86400);
                        if ($days_until_renewal > 0):
                        ?>
                        <p class="text-xs text-gray-500">Tra <?php echo $days_until_renewal; ?> giorni</p>
                        <?php elseif ($days_until_renewal == 0): ?>
                        <p class="text-xs text-orange-600 font-medium">Scade oggi</p>
                        <?php else: ?>
                        <p class="text-xs text-red-600 font-medium">Scaduto <?php echo abs($days_until_renewal); ?> giorni fa</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Form Inserimento Link Pagamento -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <h2 class="text-xl font-semibold text-[#4a3a5a] mb-4">
                <i class="fas fa-plus-circle mr-2"></i>Inserisci Nuovo Link di Pagamento
            </h2>
            
            <form id="paymentLinkForm" method="POST" action="api/save_payment_link.php">
                <div class="space-y-4">
                    <!-- Selezione Abbonamento -->
                    <div>
                        <label for="subscription_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Seleziona Abbonamento <span class="text-red-500">*</span>
                        </label>
                        <?php if ($selected_subscription_id > 0): ?>
                        <!-- Abbonamento pre-selezionato tramite GET -->
                        <div class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-gray-50">
                            <input type="hidden" name="subscription_id" value="<?php echo $selected_subscription_id; ?>">
                            <p class="font-medium"><?php echo htmlspecialchars($selected_subscription['subscription_number']); ?> - 
                                <?php echo htmlspecialchars($selected_user['first_name'] . ' ' . $selected_user['last_name']); ?> 
                                (<?php echo htmlspecialchars($selected_user['email']); ?>)</p>
                            <p class="text-sm text-gray-500">Abbonamento pre-selezionato</p>
                        </div>
                        <?php else: ?>
                        <!-- Select per selezionare abbonamento -->
                        <select id="subscription_id" name="subscription_id" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"
                                onchange="onSubscriptionChange(this.value)">
                            <option value="">-- Seleziona un abbonamento --</option>
                            <?php foreach ($active_subscriptions as $sub): ?>
                            <option value="<?php echo $sub['id']; ?>" 
                                    data-user-email="<?php echo htmlspecialchars($sub['email']); ?>">
                                <?php echo htmlspecialchars($sub['subscription_number']); ?> - 
                                <?php echo htmlspecialchars($sub['first_name'] . ' ' . $sub['last_name']); ?> 
                                (<?php echo htmlspecialchars($sub['email']); ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php endif; ?>
                    </div>

                    <!-- Link di Pagamento -->
                    <div>
                        <label for="payment_link_url" class="block text-sm font-medium text-gray-700 mb-2">
                            Link di Pagamento (Stripe/PayPal) <span class="text-red-500">*</span>
                        </label>
                        <input type="url" id="payment_link_url" name="payment_link_url" required
                               placeholder="https://buy.stripe.com/..."
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                        <p class="mt-1 text-sm text-gray-500">Incolla il link completo di pagamento</p>
                    </div>

                    <!-- Data Scadenza (opzionale) -->
                    <div>
                        <label for="payment_link_expires_at" class="block text-sm font-medium text-gray-700 mb-2">
                            Data Scadenza Link (opzionale)
                        </label>
                        <input type="datetime-local" id="payment_link_expires_at" name="payment_link_expires_at"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                        <p class="mt-1 text-sm text-gray-500">Il link scadrà automaticamente dopo questa data</p>
                    </div>

                    <!-- Invia Email -->
                    <div class="flex items-center">
                        <input type="checkbox" id="send_email" name="send_email" checked
                               class="w-4 h-4 text-[#C9A961] border-gray-300 rounded focus:ring-[#C9A961]">
                        <label for="send_email" class="ml-2 text-sm text-gray-700">
                            Invia email automaticamente al cliente con il link di pagamento
                        </label>
                    </div>

                    <!-- Bottone Submit -->
                    <div class="flex gap-2">
                        <button type="submit" class="bg-[#C9A961] text-white px-6 py-3 rounded-lg hover:bg-[#A39067] transition-all duration-200 flex items-center gap-2">
                            <i class="fas fa-save mr-2"></i>
                            Salva e Invia
                        </button>
                        <button type="reset" class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-300 transition-all duration-200">
                            Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Lista Link di Pagamento Esistenti -->
        <div class="glass-card rounded-xl p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-[#4a3a5a]">
                    <i class="fas fa-list mr-2"></i>Link di Pagamento Attivi
                </h2>
                
                <!-- Filtro per Stato Pagamento -->
                <div class="flex items-center gap-2">
                    <label for="paymentStatusFilter" class="text-sm font-medium text-gray-700">
                        Filtra per stato:
                    </label>
                    <select id="paymentStatusFilter" 
                            class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"
                            onchange="filterByPaymentStatus(this.value)">
                        <option value="all" <?php echo $payment_status_filter === 'all' ? 'selected' : ''; ?>>Tutti</option>
                        <option value="pending" <?php echo $payment_status_filter === 'pending' ? 'selected' : ''; ?>>In attesa</option>
                        <option value="paid" <?php echo $payment_status_filter === 'paid' ? 'selected' : ''; ?>>Avvenuto con successo</option>
                        <option value="failed" <?php echo $payment_status_filter === 'failed' ? 'selected' : ''; ?>>Rifiutato</option>
                    </select>
                </div>
            </div>

            <?php if (empty($payment_links)): ?>
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-link text-4xl mb-2"></i>
                <p>Nessun link di pagamento inserito</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Abbonamento</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Cliente</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Link</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Scadenza</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Stato Pagamento</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Azioni</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payment_links as $link): ?>
                        <tr class="border-b border-gray-100 hover:bg-gray-50">
                            <td class="py-3 px-4">
                                <span class="font-medium"><?php echo htmlspecialchars($link['subscription_number']); ?></span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="text-sm">
                                    <p class="font-medium"><?php echo htmlspecialchars($link['first_name'] . ' ' . $link['last_name']); ?></p>
                                    <p class="text-gray-500"><?php echo htmlspecialchars($link['email']); ?></p>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <a href="<?php echo htmlspecialchars($link['payment_link_url']); ?>" 
                                   target="_blank" 
                                   class="text-[#C9A961] hover:underline text-sm break-all">
                                    <?php echo htmlspecialchars(substr($link['payment_link_url'], 0, 50)); ?>...
                                </a>
                            </td>
                            <td class="py-3 px-4">
                                <?php if ($link['payment_link_expires_at']): ?>
                                    <?php 
                                    $expires = strtotime($link['payment_link_expires_at']);
                                    $now = time();
                                    $is_expired = $expires < $now;
                                    ?>
                                    <span class="text-sm <?php echo $is_expired ? 'text-red-600' : 'text-gray-700'; ?>">
                                        <?php echo date('d/m/Y H:i', $expires); ?>
                                        <?php if ($is_expired): ?>
                                            <span class="text-xs text-red-600">(Scaduto)</span>
                                        <?php endif; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-sm text-gray-500">Nessuna scadenza</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4">
                                <?php
                                $payment_status = $link['payment_status'] ?? 'pending';
                                $status_labels = [
                                    'paid' => 'Avvenuto con successo',
                                    'pending' => 'In attesa',
                                    'failed' => 'Rifiutato'
                                ];
                                $status_colors = [
                                    'paid' => 'bg-green-100 text-green-800',
                                    'pending' => 'bg-orange-100 text-orange-800',
                                    'failed' => 'bg-red-100 text-red-800'
                                ];
                                $label = $status_labels[$payment_status] ?? ucfirst($payment_status);
                                $color = $status_colors[$payment_status] ?? 'bg-gray-100 text-gray-800';
                                ?>
                                <span class="px-3 py-1 rounded-full text-xs font-medium <?php echo $color; ?>">
                                    <?php echo htmlspecialchars($label); ?>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex gap-2">
                                    <button onclick="resendEmail(<?php echo $link['id']; ?>, '<?php echo htmlspecialchars($link['email']); ?>')" 
                                            class="text-[#C9A961] hover:text-[#A39067] text-sm" 
                                            title="Invia email">
                                        <i class="fas fa-envelope"></i>
                                    </button>
                                    <button onclick="removeLink(<?php echo $link['id']; ?>)" 
                                            class="text-red-500 hover:text-red-700 text-sm" 
                                            title="Rimuovi link">
                                        <i class="fas fa-trash"></i>
                                    </button>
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

<script>
// Gestione submit form
document.getElementById('paymentLinkForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const formObject = {};
    formData.forEach((value, key) => {
        formObject[key] = value;
    });
    
    // Aggiungi checkbox se non è presente
    if (!formData.has('send_email')) {
        formObject['send_email'] = '0';
    }
    
    try {
        const response = await fetch('api/save_payment_link.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(formObject)
        });
        
        // Leggi la risposta come testo prima
        let responseText = await response.text();
        console.log('Risposta server (raw):', responseText);
        
        // Estrai JSON dalla risposta (potrebbe esserci HTML/PHP errors prima)
        // Cerca l'ultimo { che inizia il JSON valido
        let jsonStart = responseText.lastIndexOf('{');
        let jsonEnd = responseText.lastIndexOf('}') + 1;
        
        if (jsonStart !== -1 && jsonEnd > jsonStart) {
            responseText = responseText.substring(jsonStart, jsonEnd);
            console.log('JSON estratto:', responseText);
        }
        
        // Verifica se la risposta è ok
        if (!response.ok) {
            console.error('Errore HTTP:', response.status, responseText);
            // Prova a parsare come JSON per vedere se c'è un messaggio
            try {
                const errorData = JSON.parse(responseText);
                alert('Errore: ' + (errorData.message || 'Errore sconosciuto'));
            } catch (e) {
                alert('Errore HTTP ' + response.status + ': ' + responseText.substring(0, 200));
            }
            return;
        }
        
        // Prova a parsare come JSON
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (e) {
            console.error('Errore parsing JSON:', e, 'Response:', responseText);
            alert('Errore: La risposta del server non è valida. Controlla la console per dettagli.');
            return;
        }
        
        if (data.success) {
            alert('Link di pagamento salvato con successo!' + (data.email_sent ? '\nEmail inviata al cliente.' : ''));
            location.reload();
        } else {
            alert('Errore: ' + (data.message || 'Errore sconosciuto'));
        }
    } catch (error) {
        console.error('Errore completo:', error);
        alert('Errore di comunicazione con il server: ' + error.message + '\n\nControlla la console del browser (F12) per più dettagli.');
    }
});

// Re-invia email
async function resendEmail(subscriptionId, userEmail) {
    if (!confirm('Inviare nuovamente l\'email a ' + userEmail + '?')) {
        return;
    }
    
    try {
        const response = await fetch('api/save_payment_link.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'resend_email',
                subscription_id: subscriptionId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Email inviata con successo!');
        } else {
            alert('Errore: ' + data.message);
        }
    } catch (error) {
        console.error('Errore:', error);
        alert('Errore di comunicazione con il server.');
    }
}

// Rimuovi link
async function removeLink(subscriptionId) {
    if (!confirm('Sei sicuro di voler rimuovere questo link di pagamento?')) {
        return;
    }
    
    try {
        const response = await fetch('api/save_payment_link.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'remove_link',
                subscription_id: subscriptionId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Link rimosso con successo!');
            location.reload();
        } else {
            alert('Errore: ' + data.message);
        }
    } catch (error) {
        console.error('Errore:', error);
        alert('Errore di comunicazione con il server.');
    }
}

// Funzione per filtrare per stato pagamento
function filterByPaymentStatus(status) {
    const currentUrl = new URL(window.location.href);
    if (status === 'all') {
        currentUrl.searchParams.delete('payment_status');
    } else {
        currentUrl.searchParams.set('payment_status', status);
    }
    window.location.href = currentUrl.toString();
}

// Funzione chiamata quando si cambia abbonamento nel select
function onSubscriptionChange(subscriptionId) {
    if (subscriptionId && subscriptionId !== '') {
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('id', subscriptionId);
        window.location.href = currentUrl.toString();
    } else {
        // Se si deseleziona, ricarica senza filtro
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.delete('id');
        window.location.href = currentUrl.toString();
    }
}
</script>

<?php include 'views/layouts/footer.php'; ?>

