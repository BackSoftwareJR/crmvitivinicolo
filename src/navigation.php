<?php
/**
 * Navigation Helper Functions
 * 
 * Funzioni per breadcrumb, bottoni indietro e navigazione
 */

/**
 * Genera il breadcrumb per la navigazione
 * 
 * @param array $items Array di items del breadcrumb [['title' => 'Nome', 'url' => 'link'], ...]
 * @param string $current Pagina corrente (opzionale)
 * @return string HTML del breadcrumb
 */
function generate_breadcrumb($items = [], $current = '') {
    if (empty($items) && empty($current)) {
        return '';
    }
    
    $html = '<nav class="breadcrumb-nav">';
    $html .= '<div class="container">';
    $html .= '<ol class="breadcrumb">';
    
    // Item di base (Dashboard) - senza icona
    $html .= '<li><a href="' . BASE_URL . '/dashboard.php">Dashboard</a></li>';
    
    // Items personalizzati
    foreach ($items as $item) {
        if (isset($item['url']) && !empty($item['url'])) {
            $html .= '<li><a href="' . htmlspecialchars($item['url']) . '">' . htmlspecialchars($item['title']) . '</a></li>';
        } else {
            $html .= '<li><span class="current">' . htmlspecialchars($item['title']) . '</span></li>';
        }
    }
    
    // Pagina corrente
    if (!empty($current)) {
        $html .= '<li><span class="current">' . htmlspecialchars($current) . '</span></li>';
    }
    
    $html .= '</ol>';
    $html .= '</div>';
    $html .= '</nav>';
    
    return $html;
}

/**
 * Genera un bottone indietro
 * 
 * @param string $url URL di destinazione
 * @param string $text Testo del bottone (default: "Torna Indietro")
 * @param string $icon_class Classe icona (default: "icon-arrow-left")
 * @return string HTML del bottone
 */
function generate_back_button($url, $text = 'Torna Indietro', $icon_class = 'icon-arrow-left') {
    return '<a href="' . htmlspecialchars($url) . '" class="back-button">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                ' . htmlspecialchars($text) . '
            </a>';
}

/**
 * Genera helper di navigazione flottanti
 * 
 * @param array $buttons Array di bottoni [['url' => 'link', 'icon_class' => 'icon-class', 'title' => 'titolo'], ...]
 * @return string HTML degli helper
 */
function generate_nav_helper($buttons = []) {
    $default_buttons = [
        [
            'url' => BASE_URL . '/dashboard.php',
            'icon_class' => 'icon-home',
            'title' => 'Dashboard'
        ]
    ];
    
    $all_buttons = array_merge($default_buttons, $buttons);
    
    $html = '<div class="nav-helper">';
    foreach ($all_buttons as $button) {
        $html .= '<a href="' . htmlspecialchars($button['url']) . '" class="nav-helper-btn" title="' . htmlspecialchars($button['title']) . '">';
        $html .= '<span class="icon ' . $button['icon_class'] . ' helper-icon"></span>';
        $html .= '</a>';
    }
    $html .= '</div>';
    
    return $html;
}

/**
 * Determina la pagina corrente per evidenziarla nel menu
 * 
 * @return string Nome della pagina corrente
 */
function get_current_page() {
    $script_name = basename($_SERVER['SCRIPT_NAME'], '.php');
    
    $page_map = [
        'dashboard' => 'dashboard',
        'my-experiences' => 'esperienze',
        'index_esperienze' => 'esperienze',
        'esperienza' => 'esperienze',
        'shop' => 'shop',
        'subscriptions' => 'wine-club',
        'my-subscriptions' => 'wine-club',
        'support' => 'supporto'
    ];
    
    return isset($page_map[$script_name]) ? $page_map[$script_name] : '';
}

/**
 * Aggiunge classe current-page al menu se siamo nella pagina corretta
 * 
 * @param string $page_id ID della pagina da controllare
 * @return string Classe CSS se è la pagina corrente
 */
function nav_current_class($page_id) {
    return get_current_page() === $page_id ? ' current-page' : '';
}

/**
 * Crea header di pagina con navigazione
 * 
 * @param string $title Titolo della pagina
 * @param string $subtitle Sottotitolo (opzionale)
 * @param array $actions Array di azioni [['text' => 'Testo', 'url' => 'link', 'class' => 'classe css'], ...]
 * @return string HTML dell'header
 */
function generate_page_header($title, $subtitle = '', $actions = []) {
    $html = '<div class="page-header-nav">';
    $html .= '<div class="page-title-section">';
    $html .= '<h1>' . htmlspecialchars($title) . '</h1>';
    if (!empty($subtitle)) {
        $html .= '<p class="page-subtitle">' . htmlspecialchars($subtitle) . '</p>';
    }
    $html .= '</div>';
    
    if (!empty($actions)) {
        $html .= '<div class="page-actions">';
        foreach ($actions as $action) {
            $class = isset($action['class']) ? $action['class'] : 'btn btn-primary';
            $html .= '<a href="' . htmlspecialchars($action['url']) . '" class="' . $class . '">';
            $html .= htmlspecialchars($action['text']);
            $html .= '</a>';
        }
        $html .= '</div>';
    }
    
    $html .= '</div>';
    
    return $html;
}
?> 