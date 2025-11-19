<?php
/**
 * Wine Product Card Component
 * Card elegante per visualizzare un prodotto vino nello shop
 */
$wine = $wine_data ?? $wine ?? [];
$is_low_stock = ($wine['stock_quantity'] ?? 0) <= 5;
$is_out_of_stock = ($wine['stock_quantity'] ?? 0) == 0;
?>

<div class="product-card">
    <?php 
    // Costruisce il percorso completo dell'immagine
    $image_path = '';
    if (!empty($wine['main_image'])) {
        $image_path = $wine['main_image'];
        // Se il percorso non inizia con http o /, aggiungi BASE_URL
        if (strpos($image_path, 'http') !== 0 && strpos($image_path, '/') !== 0) {
            $image_path = BASE_URL . '/' . ltrim($image_path, '/');
        } elseif (strpos($image_path, '/') === 0) {
            $image_path = BASE_URL . $image_path;
        }
    }
    ?>
    <div class="product-image-container" data-image="<?php echo htmlspecialchars($image_path); ?>">
        <?php if (!empty($wine['main_image'])): ?>
            <img src="<?php echo htmlspecialchars($image_path); ?>" 
                 alt="<?php echo htmlspecialchars($wine['name'] ?? ''); ?>" 
                 class="product-image"
                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'product-image-placeholder\'><i class=\'fas fa-wine-bottle\'></i></div>';">
            <div class="product-image-zoom-icon">
                <i class="fas fa-search-plus"></i>
            </div>
        <?php else: ?>
            <div class="product-image-placeholder">
                <i class="fas fa-wine-bottle"></i>
            </div>
        <?php endif; ?>
        
        <div class="product-badges">
            <?php if ($wine['is_featured'] ?? 0): ?>
                <span class="product-badge featured">⭐ In Evidenza</span>
            <?php endif; ?>
            <?php if ($is_out_of_stock): ?>
                <span class="product-badge out-of-stock">Esaurito</span>
            <?php elseif ($is_low_stock): ?>
                <span class="product-badge low-stock">Stock Basso</span>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="product-content">
        <div class="product-header">
            <h3 class="product-title"><?php echo htmlspecialchars($wine['name'] ?? ''); ?></h3>
        </div>
        
        <div class="product-meta">
            <span class="product-type"><?php echo htmlspecialchars(ucfirst($wine['wine_type'] ?? '')); ?></span>
            <?php if (!empty($wine['vintage_year'])): ?>
                <span class="product-vintage"><?php echo $wine['vintage_year']; ?></span>
            <?php endif; ?>
            <?php if (!empty($wine['format'])): ?>
                <span class="product-vintage"><?php echo htmlspecialchars($wine['format']); ?></span>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($wine['short_description'])): ?>
            <p class="product-description"><?php echo htmlspecialchars($wine['short_description']); ?></p>
        <?php endif; ?>
        
        <div class="product-price-section">
            <div class="product-price">
                <span class="price-current">€<?php echo number_format($wine['member_price'] ?? 0, 2); ?></span>
                <?php if (!empty($wine['original_price']) && $wine['original_price'] > $wine['member_price']): ?>
                    <span class="price-original">€<?php echo number_format($wine['original_price'], 2); ?></span>
                <?php endif; ?>
            </div>
            <div class="price-label">prezzo membri</div>
            <div class="product-stock">
                Stock: <?php echo $wine['stock_quantity'] ?? 0; ?> bottiglie
            </div>
        </div>
        
        <div class="product-actions">
            <button class="btn btn-edit" onclick="editProduct(<?php echo $wine['id']; ?>)">
                <i class="fas fa-edit"></i>
                <span>Modifica</span>
            </button>
            <button class="btn btn-danger" onclick="deleteProduct(<?php echo $wine['id']; ?>)">
                <i class="fas fa-trash"></i>
                <span>Elimina</span>
            </button>
        </div>
    </div>
</div>

