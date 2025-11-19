<?php
/**
 * Wine Collection Navigation Menu
 * 
 * Menu di navigazione comune per tutte le pagine della gestione collezione vini
 */

// Determina la pagina corrente per evidenziare il link attivo
$current_page = basename($_SERVER['PHP_SELF']);
$current_tab = $_GET['tab'] ?? 'wines';

// Determina quale voce del menu è attiva
$active_wines = ($current_page == 'wine-collection.php' && ($current_tab == 'wines' || !isset($_GET['tab'])));
$active_groups = ($current_page == 'wine-collection.php' && $current_tab == 'groups');
$active_low_stock = ($current_page == 'wine-collection.php' && $current_tab == 'low-stock');
?>

<!-- Wine Collection Navigation -->
<div class="wine-collection-nav mb-6">
    <div class="glass-card rounded-xl p-4">
        <nav class="flex items-center gap-1 bg-gray-100 p-1 rounded-lg">
            <a href="wine-collection.php?tab=wines" 
               class="nav-item flex-1 py-2.5 px-4 text-sm font-medium rounded-md transition-all duration-200 flex items-center justify-center gap-2 <?php echo $active_wines ? 'active' : ''; ?>">
                <i class="fas fa-wine-bottle"></i>
                <span>Vini</span>
            </a>
            <a href="wine-collection.php?tab=groups" 
               class="nav-item flex-1 py-2.5 px-4 text-sm font-medium rounded-md transition-all duration-200 flex items-center justify-center gap-2 <?php echo $active_groups ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>Gruppi</span>
            </a>
            <a href="wine-collection.php?tab=low-stock" 
               class="nav-item flex-1 py-2.5 px-4 text-sm font-medium rounded-md transition-all duration-200 flex items-center justify-center gap-2 <?php echo $active_low_stock ? 'active' : ''; ?>">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Scorte Basse</span>
            </a>
            <a href="collection-orders-management.php" 
               class="nav-item flex-1 py-2.5 px-4 text-sm font-medium rounded-md transition-all duration-200 flex items-center justify-center gap-2 <?php echo $current_page == 'collection-orders-management.php' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart"></i>
                <span>Ordini Collezione</span>
            </a>
        </nav>
    </div>
</div>

<style>
.wine-collection-nav .nav-item {
    color: #6b7280;
    text-decoration: none;
    background: transparent;
}

.wine-collection-nav .nav-item:hover {
    color: #4a3a5a;
    background: rgba(255, 255, 255, 0.5);
}

.wine-collection-nav .nav-item.active {
    background: white;
    color: #4a3a5a;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
    font-weight: 600;
}

.wine-collection-nav .nav-item.active i {
    color: #C9A961;
}
</style>

