<aside class="admin-sidebar">
    <nav class="sidebar-nav">
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="calendar.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'calendar.php' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Calendario</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="events/list.php" class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'events/') !== false ? 'active' : '' ?>">
                    <i class="fas fa-calendar-plus"></i>
                    <span>Eventi</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="bookings/list.php" class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'bookings/') !== false ? 'active' : '' ?>">
                    <i class="fas fa-users"></i>
                    <span>Prenotazioni</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="overrides/list.php" class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'overrides/') !== false ? 'active' : '' ?>">
                    <i class="fas fa-edit"></i>
                    <span>Override</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="tags/list.php" class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'tags/') !== false ? 'active' : '' ?>">
                    <i class="fas fa-tags"></i>
                    <span>Tag</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="templates/list.php" class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'templates/') !== false ? 'active' : '' ?>">
                    <i class="fas fa-layer-group"></i>
                    <span>Template</span>
                </a>
            </li>
            
            <li class="nav-divider"></li>
            
            <li class="nav-item">
                <a href="users/list.php" class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'users/') !== false ? 'active' : '' ?>">
                    <i class="fas fa-user-friends"></i>
                    <span>Utenti</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="reports/index.php" class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'reports/') !== false ? 'active' : '' ?>">
                    <i class="fas fa-chart-bar"></i>
                    <span>Report</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="settings.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : '' ?>">
                    <i class="fas fa-cog"></i>
                    <span>Impostazioni</span>
                </a>
            </li>
        </ul>
    </nav>
    
    <div class="sidebar-footer">
        <div class="sidebar-info">
            <div class="info-item">
                <span class="info-label">Versione:</span>
                <span class="info-value">1.0.0</span>
            </div>
            <div class="info-item">
                <span class="info-label">Ambiente:</span>
                <span class="info-value"><?= defined('ENVIRONMENT') ? ENVIRONMENT : 'Production' ?></span>
            </div>
        </div>
    </div>
</aside> 