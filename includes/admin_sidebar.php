<?php
/**
 * Sidebar Navigation pour l'administration
 * MiamMenu v2.0
 */

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['restaurant_id'])) {
    header('Location: login.php');
    exit();
}

$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-utensils"></i>
            <span>MiamMenu</span>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <ul class="nav-list">
            <li class="nav-item">
                <a href="index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span><?php echo t('dashboard'); ?></span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="menu.php" class="nav-link <?php echo $current_page == 'menu.php' ? 'active' : ''; ?>">
                    <i class="fas fa-utensils"></i>
                    <span><?php echo t('menu_management'); ?></span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="orders.php" class="nav-link <?php echo $current_page == 'orders.php' ? 'active' : ''; ?>">
                    <i class="fas fa-shopping-cart"></i>
                    <span><?php echo t('orders'); ?></span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="qrcode.php" class="nav-link <?php echo $current_page == 'qrcode.php' ? 'active' : ''; ?>">
                    <i class="fas fa-qrcode"></i>
                    <span><?php echo t('qr_code'); ?></span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="settings.php" class="nav-link <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span><?php echo t('settings'); ?></span>
                </a>
            </li>
        </ul>
    </nav>
    
    <div class="sidebar-footer">
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <div class="user-details">
                <span class="user-name"><?php echo htmlspecialchars($_SESSION['restaurant_name'] ?? 'Restaurant'); ?></span>
                <span class="user-role"><?php echo t('restaurant_owner'); ?></span>
            </div>
        </div>
        
        <div class="sidebar-actions">
            <a href="logout.php" class="btn-logout" title="<?php echo t('logout'); ?>">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</div>

<style>
.sidebar {
    width: 280px;
    height: 100vh;
    background: var(--bg-primary);
    border-right: 1px solid var(--border-color);
    display: flex;
    flex-direction: column;
    position: fixed;
    left: 0;
    top: 0;
    z-index: var(--z-fixed);
    box-shadow: var(--shadow-lg);
}

.sidebar-header {
    padding: var(--spacing-6) var(--spacing-4);
    border-bottom: 1px solid var(--border-light);
}

.sidebar-logo {
    display: flex;
    align-items: center;
    gap: var(--spacing-3);
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-bold);
    color: var(--primary-color);
}

.sidebar-logo i {
    font-size: var(--font-size-2xl);
}

.sidebar-nav {
    flex: 1;
    padding: var(--spacing-4) 0;
    overflow-y: auto;
}

.nav-list {
    list-style: none;
    margin: 0;
    padding: 0;
}

.nav-item {
    margin-bottom: var(--spacing-1);
}

.nav-link {
    display: flex;
    align-items: center;
    gap: var(--spacing-3);
    padding: var(--spacing-3) var(--spacing-4);
    color: var(--text-secondary);
    text-decoration: none;
    font-weight: var(--font-weight-medium);
    transition: var(--transition-base);
    border-radius: 0 var(--radius-lg) var(--radius-lg) 0;
    margin-right: var(--spacing-2);
}

.nav-link:hover {
    background: var(--bg-secondary);
    color: var(--text-primary);
}

.nav-link.active {
    background: var(--primary-light);
    color: var(--primary-color);
    font-weight: var(--font-weight-semibold);
}

.nav-link i {
    width: 20px;
    text-align: center;
}

.sidebar-footer {
    padding: var(--spacing-4);
    border-top: 1px solid var(--border-light);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.user-info {
    display: flex;
    align-items: center;
    gap: var(--spacing-3);
    flex: 1;
}

.user-info i {
    font-size: var(--font-size-2xl);
    color: var(--text-muted);
}

.user-details {
    display: flex;
    flex-direction: column;
}

.user-name {
    font-weight: var(--font-weight-semibold);
    color: var(--text-primary);
    font-size: var(--font-size-sm);
}

.user-role {
    font-size: var(--font-size-xs);
    color: var(--text-muted);
}

.btn-logout {
    padding: var(--spacing-2);
    color: var(--text-muted);
    text-decoration: none;
    border-radius: var(--radius-md);
    transition: var(--transition-base);
}

.btn-logout:hover {
    background: var(--danger-light);
    color: var(--danger-color);
}

/* Responsive */
@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
        transition: transform var(--transition-base);
    }
    
    .sidebar.open {
        transform: translateX(0);
    }
}
</style>
