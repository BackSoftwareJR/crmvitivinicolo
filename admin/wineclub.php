<?php
/**
 * Wine Club - Gestione Richieste Iscrizione
 * Area cantina per approvare le richieste di membership al Wine Club
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/email/config.php';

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


// Conta le richieste in attesa (utenti iscritti con stato vuoto/NULL = in attesa di approvazione)
$stats = [
    'pending' => db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto' AND (wine_club_status = '' OR wine_club_status IS NULL)")['count']
];

// Conta le richieste Personal Sommelier in attesa
$personal_sommelier_pending = db_fetch_assoc("SELECT COUNT(*) as count FROM personal_sommelier_requests WHERE status = 'in_attesa'")['count'];

// Conta gli ordini regalo in attesa
$gift_orders_pending = 0;
try {
    $gift_orders_pending = db_fetch_assoc("SELECT COUNT(*) as count FROM magnum_gift_orders WHERE payment_status = 'pending'")['count'];
} catch (Exception $e) {
    // Se la tabella non esiste, usa 0
    $gift_orders_pending = 0;
}

// Conta i vini con scorte basse
$low_stock_wines = 0;
try {
    $low_stock_wines = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_collection WHERE is_active = 1 AND is_low_stock = 1")['count'];
} catch (Exception $e) {
    // Se la tabella non esiste, usa 0
    $low_stock_wines = 0;
}

// Conta i vini totali nella collezione
$total_wines = 0;
try {
    $total_wines = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_collection WHERE is_active = 1")['count'];
} catch (Exception $e) {
    // Se la tabella non esiste, usa 0
    $total_wines = 0;
}

// Conta richieste abbonamento in attesa
$subscription_requests_pending = 0;
try {
    $subscription_requests_pending = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions WHERE approval_status = 'pending'")['count'];
} catch (Exception $e) {
    $subscription_requests_pending = 0;
}

// Conta abbonamenti attivi
$active_subscriptions = 0;
try {
    $active_subscriptions = db_fetch_assoc("SELECT COUNT(*) as count FROM subscriptions WHERE status = 'active' AND approval_status = 'approved'")['count'];
} catch (Exception $e) {
    $active_subscriptions = 0;
}

// Conta eventi attivi
$total_events = 0;
$upcoming_events = 0;
try {
    $total_events = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_events WHERE is_active = 1")['count'];
    $upcoming_events = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_events WHERE is_active = 1 AND event_date >= CURDATE()")['count'];
} catch (Exception $e) {
    // Se la tabella non esiste ancora
    $total_events = 0;
    $upcoming_events = 0;
}

$page_title = 'Wine Club - Gestione Richieste';
?>
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<!-- CSS area cantina -->
<link rel="stylesheet" href="assets/css/cantina-style.css?v=<?php echo time(); ?>">

<?php include 'views/layouts/cantina-header.php'; ?>

<div class="cantina-container">
	<div class="max-w-6xl mx-auto">
		<!-- Header -->
		<div class="glass-card rounded-xl p-6 mb-6">
			<div class="text-center">
				<div class="flex items-center justify-center gap-3 mb-4">
					<div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
						<i class="fas fa-wine-glass-alt"></i>
					</div>
					<div>
						<h1 class="text-2xl font-semibold text-[#4a3a5a]">Wine Club</h1>
						<p class="text-sm text-gray-600">Gestione utenti e servizi</p>
					</div>
				</div>
			</div>
		</div>

		<!-- Box di gestione -->
		<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
			<!-- Gestione Utenti Wine Club -->
			<div class="glass-card rounded-xl p-6">
				<div class="text-center">
					<div class="flex items-center justify-center gap-3 mb-4">
						<div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
							<i class="fas fa-users"></i>
						</div>
						<div>
							<h2 class="text-xl font-semibold text-[#4a3a5a]">Gestione Utenti</h2>
							<p class="text-sm text-gray-600">Richieste iscrizione Wine Club</p>
						</div>
					</div>
					
					<!-- Pulsante Gestisci Utenti con badge -->
					<div class="relative inline-block">
                        <a href="<?php echo BASE_URL; ?>/admin/wine-club-users.php" class="bg-[#C9A961] text-white px-6 py-2 rounded-lg hover:bg-[#A39067] transition-all duration-200 transform hover:scale-105 shadow-md hover:shadow-lg inline-flex items-center text-sm font-medium">
							<i class="fas fa-users mr-2"></i>Gestisci Utenti
							<?php if ($stats['pending'] > 0): ?>
							<span class="absolute -top-1 -right-1 bg-orange-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center animate-pulse">
								<?php echo $stats['pending']; ?>
							</span>
							<?php endif; ?>
						</a>
						<?php if ($stats['pending'] > 0): ?>
						<div class="mt-2 text-xs text-gray-600">
							<?php if ($stats['pending'] == 1): ?>
								<span class="text-orange-600 font-medium">1 nuova richiesta</span> in attesa
							<?php else: ?>
								<span class="text-orange-600 font-medium"><?php echo $stats['pending']; ?> nuove richieste</span> in attesa
							<?php endif; ?>
						</div>
						<?php else: ?>
						<div class="mt-2 text-xs text-gray-500">
							Nessuna richiesta in attesa
						</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- Personal Sommelier -->
			<div class="glass-card rounded-xl p-6">
				<div class="text-center">
					<div class="flex items-center justify-center gap-3 mb-4">
						<div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
							<i class="fas fa-user-tie"></i>
						</div>
						<div>
							<h2 class="text-xl font-semibold text-[#4a3a5a]">Personal Sommelier</h2>
							<p class="text-sm text-gray-600">Richieste consulenze</p>
						</div>
					</div>
					
					<!-- Pulsante Personal Sommelier con badge -->
					<div class="relative inline-block">
						<a href="personal-sommelier.php" class="bg-[#C9A961] text-white px-6 py-2 rounded-lg hover:bg-[#A39067] transition-all duration-200 transform hover:scale-105 shadow-md hover:shadow-lg inline-flex items-center text-sm font-medium">
							<i class="fas fa-user-tie mr-2"></i>Gestisci Richieste
							<?php if ($personal_sommelier_pending > 0): ?>
							<span class="absolute -top-1 -right-1 bg-orange-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center animate-pulse">
								<?php echo $personal_sommelier_pending; ?>
							</span>
							<?php endif; ?>
						</a>
						<?php if ($personal_sommelier_pending > 0): ?>
						<div class="mt-2 text-xs text-gray-600">
							<?php if ($personal_sommelier_pending == 1): ?>
								<span class="text-orange-600 font-medium">1 nuova richiesta</span> in attesa
							<?php else: ?>
								<span class="text-orange-600 font-medium"><?php echo $personal_sommelier_pending; ?> nuove richieste</span> in attesa
							<?php endif; ?>
						</div>
						<?php else: ?>
						<div class="mt-2 text-xs text-gray-500">
							Nessuna richiesta in attesa
						</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- Idee Regalo -->
			<div class="glass-card rounded-xl p-6">
				<div class="text-center">
					<div class="flex items-center justify-center gap-3 mb-4">
						<div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
							<i class="fas fa-gift"></i>
						</div>
						<div>
							<h2 class="text-xl font-semibold text-[#4a3a5a]">Idee Regalo</h2>
							<p class="text-sm text-gray-600">Ordini regalo personalizzati</p>
						</div>
					</div>
					
					<!-- Pulsante Idee Regalo con badge -->
					<div class="relative inline-block">
						<a href="magnum-gift-orders.php" class="bg-[#C9A961] text-white px-6 py-2 rounded-lg hover:bg-[#A39067] transition-all duration-200 transform hover:scale-105 shadow-md hover:shadow-lg inline-flex items-center text-sm font-medium">
							<i class="fas fa-gift mr-2"></i>Gestisci Ordini
							<?php if ($gift_orders_pending > 0): ?>
							<span class="absolute -top-1 -right-1 bg-orange-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center animate-pulse">
								<?php echo $gift_orders_pending; ?>
							</span>
							<?php endif; ?>
						</a>
						<?php if ($gift_orders_pending > 0): ?>
						<div class="mt-2 text-xs text-gray-600">
							<?php if ($gift_orders_pending == 1): ?>
								<span class="text-orange-600 font-medium">1 nuovo ordine</span> in attesa
							<?php else: ?>
								<span class="text-orange-600 font-medium"><?php echo $gift_orders_pending; ?> nuovi ordini</span> in attesa
							<?php endif; ?>
						</div>
						<?php else: ?>
						<div class="mt-2 text-xs text-gray-500">
							Nessun ordine in attesa
						</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- Collezione Vini -->
			<div class="glass-card rounded-xl p-6">
				<div class="text-center">
					<div class="flex items-center justify-center gap-3 mb-4">
						<div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
							<i class="fas fa-wine-bottle"></i>
						</div>
						<div>
							<h2 class="text-xl font-semibold text-[#4a3a5a]">Collezione Vini</h2>
							<p class="text-sm text-gray-600">Gestione collezione esclusiva</p>
						</div>
					</div>
					
					<!-- Pulsante Gestisci Collezione con badge -->
					<div class="relative inline-block">
						<a href="wine-collection.php" class="bg-[#C9A961] text-white px-6 py-2 rounded-lg hover:bg-[#A39067] transition-all duration-200 transform hover:scale-105 shadow-md hover:shadow-lg inline-flex items-center text-sm font-medium">
							<i class="fas fa-wine-bottle mr-2"></i>Gestisci Collezione
							<?php if ($low_stock_wines > 0): ?>
							<span class="absolute -top-1 -right-1 bg-orange-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center animate-pulse">
								<?php echo $low_stock_wines; ?>
							</span>
							<?php endif; ?>
						</a>
						<?php if ($low_stock_wines > 0): ?>
						<div class="mt-2 text-xs text-gray-600">
							<?php if ($low_stock_wines == 1): ?>
								<span class="text-orange-600 font-medium">1 vino</span> con scorte basse
							<?php else: ?>
								<span class="text-orange-600 font-medium"><?php echo $low_stock_wines; ?> vini</span> con scorte basse
							<?php endif; ?>
						</div>
						<?php else: ?>
						<div class="mt-2 text-xs text-gray-500">
							<?php echo $total_wines; ?> vini in collezione
						</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- Wine Club Shop -->
			<div class="glass-card rounded-xl p-6">
				<div class="text-center">
					<div class="flex items-center justify-center gap-3 mb-4">
						<div class="shrink-0 w-10 h-10 rounded-full bg-[#8B7355]/10 flex items-center justify-center text-[#8B7355]">
							<i class="fas fa-shopping-cart"></i>
						</div>
						<div>
							<h2 class="text-xl font-semibold text-[#4a3a5a]">Wine Club Shop</h2>
							<p class="text-sm text-gray-600">E-commerce riservato ai membri</p>
						</div>
					</div>
					
					<!-- Statistiche Shop -->
					<?php
					// Ottieni statistiche shop
					$shop_stats = [
						'total_orders' => 0,
						'total_revenue' => 0,
						'pending_orders' => 0
					];
					
					try {
						$shop_stats['total_orders'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders")['count'];
						$shop_stats['total_revenue'] = db_fetch_assoc("SELECT SUM(final_amount) as total FROM wine_club_orders WHERE status != 'cancelled'")['total'] ?: 0;
						$shop_stats['pending_orders'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders WHERE status = 'pending'")['count'];
					} catch (Exception $e) {
						// Se le tabelle non esistono ancora
					}
					?>
					
					<!-- Pulsante Gestisci Shop con badge -->
					<div class="relative inline-block">
						<a href="wine-club-shop-index.php" class="bg-[#8B7355] text-white px-6 py-2 rounded-lg hover:bg-[#6B5B47] transition-all duration-200 transform hover:scale-105 shadow-md hover:shadow-lg inline-flex items-center text-sm font-medium">
							<i class="fas fa-shopping-cart mr-2"></i>Gestisci Shop
							<?php if ($shop_stats['pending_orders'] > 0): ?>
							<span class="absolute -top-1 -right-1 bg-orange-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center animate-pulse">
								<?php echo $shop_stats['pending_orders']; ?>
							</span>
							<?php endif; ?>
						</a>
						
						<!-- Statistiche Shop -->
						<div class="mt-3 grid grid-cols-3 gap-4 text-xs">
							<div class="text-center">
								<div class="font-semibold text-[#8B7355]"><?php echo $shop_stats['total_orders']; ?></div>
								<div class="text-gray-500">Ordini</div>
							</div>
							<div class="text-center">
								<div class="font-semibold text-[#8B7355]">€<?php echo number_format($shop_stats['total_revenue'], 0); ?></div>
								<div class="text-gray-500">Fatturato</div>
							</div>
							<div class="text-center">
								<div class="font-semibold <?php echo $shop_stats['pending_orders'] > 0 ? 'text-orange-600' : 'text-gray-500'; ?>">
									<?php echo $shop_stats['pending_orders']; ?>
								</div>
								<div class="text-gray-500">In attesa</div>
							</div>
						</div>
						
						<?php if ($shop_stats['pending_orders'] > 0): ?>
						<div class="mt-2 text-xs text-gray-600">
							<?php if ($shop_stats['pending_orders'] == 1): ?>
								<span class="text-orange-600 font-medium">1 ordine</span> in attesa di elaborazione
							<?php else: ?>
								<span class="text-orange-600 font-medium"><?php echo $shop_stats['pending_orders']; ?> ordini</span> in attesa di elaborazione
							<?php endif; ?>
						</div>
						<?php else: ?>
						<div class="mt-2 text-xs text-gray-500">
							Nessun ordine in attesa
						</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- Gestisci Abbonamenti -->
			<div class="glass-card rounded-xl p-6">
				<div class="text-center">
					<div class="flex items-center justify-center gap-3 mb-4">
						<div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
							<i class="fas fa-calendar-check"></i>
						</div>
						<div>
							<h2 class="text-xl font-semibold text-[#4a3a5a]">Gestisci Abbonamenti</h2>
							<p class="text-sm text-gray-600">Richieste e abbonamenti attivi</p>
						</div>
					</div>
					
					<!-- Pulsante Gestisci Abbonamenti con badge -->
					<div class="relative inline-block">
						<a href="gestione-abbonamenti.php" class="bg-[#C9A961] text-white px-6 py-2 rounded-lg hover:bg-[#A39067] transition-all duration-200 transform hover:scale-105 shadow-md hover:shadow-lg inline-flex items-center text-sm font-medium">
							<i class="fas fa-calendar-check mr-2"></i>Gestisci Abbonamenti
							<?php if ($subscription_requests_pending > 0): ?>
							<span class="absolute -top-1 -right-1 bg-orange-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center animate-pulse">
								<?php echo $subscription_requests_pending; ?>
							</span>
							<?php endif; ?>
						</a>
						<?php if ($subscription_requests_pending > 0): ?>
						<div class="mt-2 text-xs text-gray-600">
							<?php if ($subscription_requests_pending == 1): ?>
								<span class="text-orange-600 font-medium">1 richiesta</span> in attesa
							<?php else: ?>
								<span class="text-orange-600 font-medium"><?php echo $subscription_requests_pending; ?> richieste</span> in attesa
							<?php endif; ?>
						</div>
						<?php else: ?>
						<div class="mt-2 text-xs text-gray-500">
							<?php echo $active_subscriptions; ?> abbonamenti attivi
						</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- Gestione Eventi -->
			<div class="glass-card rounded-xl p-6">
				<div class="text-center">
					<div class="flex items-center justify-center gap-3 mb-4">
						<div class="shrink-0 w-10 h-10 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
							<i class="fas fa-calendar-alt"></i>
						</div>
						<div>
							<h2 class="text-xl font-semibold text-[#4a3a5a]">Gestione Eventi</h2>
							<p class="text-sm text-gray-600">Eventi dedicati Wine Club</p>
						</div>
					</div>
					
					<!-- Pulsante Gestisci Eventi -->
					<div class="relative inline-block">
						<a href="wine-club-events-management.php" class="bg-[#C9A961] text-white px-6 py-2 rounded-lg hover:bg-[#A39067] transition-all duration-200 transform hover:scale-105 shadow-md hover:shadow-lg inline-flex items-center text-sm font-medium">
							<i class="fas fa-calendar-alt mr-2"></i>Gestisci Eventi
						</a>
						<div class="mt-3 grid grid-cols-2 gap-4 text-xs">
							<div class="text-center">
								<div class="font-semibold text-[#C9A961]"><?php echo $total_events; ?></div>
								<div class="text-gray-500">Eventi attivi</div>
							</div>
							<div class="text-center">
								<div class="font-semibold text-[#C9A961]"><?php echo $upcoming_events; ?></div>
								<div class="text-gray-500">In programma</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>


