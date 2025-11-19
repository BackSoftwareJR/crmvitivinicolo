<?php
/**
 * Gestione Abbonamenti - Pagina Principale
 * Area cantina per gestire richieste abbonamento e abbonamenti attivi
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

// Statistiche richieste abbonamento
$pending_requests_count = 0;
$approved_requests_count = 0;
$rejected_requests_count = 0;
try {
    $pending_requests_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions WHERE approval_status = 'pending'")['count'];
    $approved_requests_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions WHERE approval_status = 'approved'")['count'];
    $rejected_requests_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions WHERE approval_status = 'rejected'")['count'];
} catch (Exception $e) {
    // Se la colonna non esiste ancora
}

// Statistiche abbonamenti attivi
$active_subscriptions_count = 0;
try {
    $active_subscriptions_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions WHERE status = 'active' AND approval_status = 'approved'")['count'];
} catch (Exception $e) {
    // Se la tabella non esiste ancora
}

// Statistiche box
require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';
$boxes_paid_count = 0;
$boxes_pending_count = 0;
$boxes_shipped_count = 0;
try {
    $boxes_paid_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscription_boxes WHERE payment_status = 'paid' AND status != 'shipped'")['count'];
    $boxes_pending_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscription_boxes WHERE payment_status = 'pending'")['count'];
    $boxes_shipped_count = db_fetch_assoc("SELECT COUNT(*) as count FROM subscription_boxes WHERE status = 'shipped'")['count'];
} catch (Exception $e) {
    // Se la tabella non esiste ancora
}


$page_title = 'Gestione Abbonamenti - Wine Club';
?>
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<!-- CSS area cantina -->
<link rel="stylesheet" href="assets/css/cantina-style.css?v=<?php echo time(); ?>">

<?php include 'views/layouts/cantina-header.php'; ?>

<div class="cantina-container">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]">Gestione Abbonamenti</h1>
                        <p class="text-sm text-gray-600">Gestisci richieste di abbonamento e abbonamenti attivi</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <a href="wineclub.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all duration-200 flex items-center gap-2">
                        <i class="fas fa-arrow-left"></i>
                        Indietro
                    </a>
                </div>
            </div>
        </div>

        <!-- Messaggi -->
        <?php if (isset($_GET['message'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
            <?php echo htmlspecialchars($_GET['message']); ?>
        </div>
        <?php endif; ?>

        <!-- Tre Box Principali -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            
            <!-- Box 1: Gestisci Abbonamenti -->
            <div class="glass-card rounded-xl p-6 hover:shadow-lg transition-shadow duration-200 cursor-pointer" onclick="window.location.href='gestisci-abbonamenti-dettaglio.php'">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="shrink-0 w-12 h-12 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
                            <i class="fas fa-calendar-check text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-semibold text-[#4a3a5a]">Gestisci Abbonamenti</h2>
                            <p class="text-sm text-gray-600">Richieste e abbonamenti attivi</p>
                        </div>
                    </div>
                </div>

                <!-- Statistiche -->
                <div class="space-y-3 mb-4">
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="text-sm text-gray-600">Richieste in attesa</span>
                        <span class="text-lg font-bold text-orange-600"><?php echo $pending_requests_count; ?></span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="text-sm text-gray-600">Abbonamenti attivi</span>
                        <span class="text-lg font-bold text-green-600"><?php echo $active_subscriptions_count; ?></span>
                    </div>
                </div>

                <!-- CTA -->
                <div class="mt-4 pt-4 border-t border-gray-200">
                    <div class="flex items-center justify-between text-[#C9A961] font-medium">
                        <span>Vai alla gestione</span>
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </div>

            <!-- Box 2: Gestisci Box -->
            <div class="glass-card rounded-xl p-6 hover:shadow-lg transition-shadow duration-200 cursor-pointer" onclick="window.location.href='gestisci-box.php'">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="shrink-0 w-12 h-12 rounded-full bg-blue-500/10 flex items-center justify-center text-blue-500">
                            <i class="fas fa-box text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-semibold text-[#4a3a5a]">Gestisci Box</h2>
                            <p class="text-sm text-gray-600">Crea e gestisci le box</p>
                        </div>
                    </div>
                </div>

                <!-- Statistiche -->
                <div class="space-y-3 mb-4">
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="text-sm text-gray-600">Box in attesa pagamento</span>
                        <span class="text-lg font-bold text-orange-600"><?php echo $boxes_pending_count; ?></span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="text-sm text-gray-600">Box spedite</span>
                        <span class="text-lg font-bold text-green-600"><?php echo $boxes_shipped_count; ?></span>
                    </div>
                </div>

                <!-- CTA -->
                <div class="mt-4 pt-4 border-t border-gray-200">
                    <div class="flex items-center justify-between text-blue-500 font-medium">
                        <span>Vai alla gestione</span>
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </div>

            <!-- Box 3: Spedizioni Box -->
            <div class="glass-card rounded-xl p-6 hover:shadow-lg transition-shadow duration-200 cursor-pointer" onclick="window.location.href='spedizioni-box.php'">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="shrink-0 w-12 h-12 rounded-full bg-purple-500/10 flex items-center justify-center text-purple-500">
                            <i class="fas fa-truck text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-semibold text-[#4a3a5a]">Spedizioni Box</h2>
                            <p class="text-sm text-gray-600">Box pagate da spedire</p>
                        </div>
                    </div>
                    <?php if ($boxes_paid_count > 0): ?>
                    <span class="bg-purple-500 text-white text-xs font-bold rounded-full h-6 w-6 flex items-center justify-center">
                        <?php echo $boxes_paid_count; ?>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Statistiche -->
                <div class="space-y-3 mb-4">
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="text-sm text-gray-600">Box da spedire</span>
                        <span class="text-lg font-bold text-purple-600"><?php echo $boxes_paid_count; ?></span>
                    </div>
                </div>

                <!-- CTA -->
                <div class="mt-4 pt-4 border-t border-gray-200">
                    <div class="flex items-center justify-between text-purple-500 font-medium">
                        <span>Vai alle spedizioni</span>
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>

