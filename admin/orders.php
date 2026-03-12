<?php
/**
 * Page de gestion des commandes - Administration MiamMenu v2.0
 * Interface moderne et responsive pour la gestion des commandes
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/language.php';

if (!is_logged_in()) {
    redirect('/admin/login.php');
}

$restaurant_id = $_SESSION['restaurant_id'];
$current_restaurant = [
    'id' => $restaurant_id,
    'name' => $_SESSION['restaurant_name'] ?? 'Restaurant'
];
$page_title = t('orders_management', 'Gestion des Commandes');

// Traitement AJAX pour les commandes
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    
    if ($_GET['ajax'] === 'orders') {
        $status_filter = $_GET['status'] ?? '';
        $date_filter = $_GET['date'] ?? date('Y-m-d');
        
        // Simuler des commandes pour la démo
        $orders = [
            [
                'id' => 1,
                'order_number' => 'CMD-001',
                'table_number' => 5,
                'customer_name' => 'Client Table 5',
                'status' => 'PENDING',
                'total' => 25.50,
                'created_at' => date('Y-m-d H:i:s', strtotime('-10 minutes')),
                'items' => [
                    ['name' => 'Burger Classic', 'quantity' => 2, 'price' => 12.00],
                    ['name' => 'Frites', 'quantity' => 1, 'price' => 1.50]
                ]
            ],
            [
                'id' => 2,
                'order_number' => 'CMD-002',
                'table_number' => 3,
                'customer_name' => 'Client Table 3',
                'status' => 'CONFIRMED',
                'total' => 18.00,
                'created_at' => date('Y-m-d H:i:s', strtotime('-25 minutes')),
                'items' => [
                    ['name' => 'Pizza Margherita', 'quantity' => 1, 'price' => 16.00],
                    ['name' => 'Coca Cola', 'quantity' => 1, 'price' => 2.00]
                ]
            ]
        ];
        
        echo json_encode(['success' => true, 'orders' => $orders]);
        exit;
    }
    
    if ($_GET['ajax'] === 'update_status') {
        $order_id = $_POST['order_id'] ?? 0;
        $new_status = $_POST['status'] ?? '';
        
        // Simuler la mise à jour du statut
        echo json_encode(['success' => true, 'message' => 'Statut mis à jour']);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($page_title); ?> - <?php echo escape($current_restaurant['name']); ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo asset_url('images/favicon.ico'); ?>">
    
    <!-- CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo asset_url('css/variables.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/components.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/admin.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/orders.css'); ?>">
    
<style>
        .orders-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--spacing-6);
        }
        
        .orders-title {
            font-size: var(--font-size-2xl);
            font-weight: var(--font-weight-bold);
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: var(--spacing-3);
        }
        
        .orders-stats {
            display: flex;
            gap: var(--spacing-4);
        }
        
        .stat-item {
            text-align: center;
            padding: var(--spacing-3);
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-light);
            min-width: 80px;
        }
        
        .stat-number {
            font-size: var(--font-size-xl);
            font-weight: var(--font-weight-bold);
            color: var(--primary-color);
            display: block;
        }
        
        .stat-label {
            font-size: var(--font-size-xs);
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .filters-card {
            margin-bottom: var(--spacing-6);
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--spacing-4);
            align-items: end;
        }
        
        .order-card {
            margin-bottom: var(--spacing-4);
            transition: var(--transition-base);
            position: relative;
            overflow: hidden;
        }
        
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .order-card.status-pending {
            border-left: 4px solid var(--warning-color);
        }
        
        .order-card.status-confirmed {
            border-left: 4px solid var(--info-color);
        }
        
        .order-card.status-ready {
            border-left: 4px solid var(--success-color);
        }
        
        .order-card.status-delivered {
            border-left: 4px solid var(--success-color);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--spacing-4);
        }
        
        .order-info {
            display: flex;
            flex-direction: column;
            gap: var(--spacing-1);
        }
        
        .order-number {
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
        }
        
        .order-meta {
            font-size: var(--font-size-sm);
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: var(--spacing-4);
        }
        
        .order-time {
            display: flex;
            align-items: center;
            gap: var(--spacing-1);
        }
        
        .order-items {
            margin: var(--spacing-4) 0;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--spacing-2) 0;
            border-bottom: 1px solid var(--border-light);
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-details {
            display: flex;
            align-items: center;
            gap: var(--spacing-3);
        }
        
        .item-quantity {
            background: var(--bg-tertiary);
            color: var(--text-secondary);
            padding: var(--spacing-1) var(--spacing-2);
            border-radius: var(--radius-sm);
            font-size: var(--font-size-xs);
            font-weight: var(--font-weight-medium);
            min-width: 24px;
            text-align: center;
        }
        
        .item-name {
            font-weight: var(--font-weight-medium);
            color: var(--text-primary);
        }
        
        .item-price {
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
        }
        
        .order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: var(--spacing-4);
            border-top: 1px solid var(--border-light);
        }
        
        .order-total {
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-bold);
            color: var(--text-primary);
        }
        
        .order-actions {
            display: flex;
            gap: var(--spacing-2);
        }
        
        .status-select {
            padding: var(--spacing-2) var(--spacing-3);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: var(--font-size-sm);
            cursor: pointer;
            transition: var(--transition-base);
        }
        
        .status-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .auto-refresh-indicator {
            position: fixed;
            top: var(--spacing-4);
            left: 50%;
            transform: translateX(-50%);
            background: var(--success-color);
            color: var(--text-white);
            padding: var(--spacing-2) var(--spacing-4);
            border-radius: var(--radius-full);
            font-size: var(--font-size-sm);
            font-weight: var(--font-weight-medium);
            z-index: var(--z-fixed);
            display: none;
            animation: fadeIn 0.3s ease;
        }
        
        .loading-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: var(--z-dropdown);
            backdrop-filter: blur(2px);
        }
        
        .loading-spinner {
            display: flex;
            align-items: center;
            gap: var(--spacing-2);
            color: var(--primary-color);
            font-weight: var(--font-weight-medium);
        }
        
        @media (max-width: 768px) {
            .orders-header {
                flex-direction: column;
                gap: var(--spacing-4);
                align-items: flex-start;
            }
            
            .orders-stats {
                width: 100%;
                justify-content: space-between;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: var(--spacing-2);
            }
            
            .order-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: var(--spacing-1);
            }
            
            .order-footer {
                flex-direction: column;
                gap: var(--spacing-3);
                align-items: flex-start;
            }
            
            .order-actions {
                width: 100%;
                justify-content: flex-end;
            }
        }
</style>

<body class="admin-layout">
    <!-- Header moderne -->
    <header class="admin-header">
        <div class="admin-header-content">
            <div class="header-left">
                <a href="index.php" class="admin-logo">
                    <i class="fas fa-utensils"></i>
                    <?php echo APP_NAME; ?>
                </a>
                <nav class="admin-nav">
                    <a href="index.php" class="nav-link">
                        <i class="fas fa-home"></i> <?php echo t('dashboard', 'Dashboard'); ?>
                    </a>
                    <a href="menu.php" class="nav-link">
                        <i class="fas fa-utensils"></i> <?php echo t('menu', 'Menu'); ?>
                    </a>
                    <a href="orders.php" class="nav-link active">
                        <i class="fas fa-shopping-bag"></i> <?php echo t('orders', 'Commandes'); ?>
                    </a>
                    <a href="qrcode.php" class="nav-link">
                        <i class="fas fa-qrcode"></i> <?php echo t('qr_code', 'QR Code'); ?>
                    </a>
                    <a href="settings.php" class="nav-link">
                        <i class="fas fa-cog"></i> <?php echo t('settings', 'Paramètres'); ?>
                    </a>
                </nav>
            </div>
            
            <div class="header-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($current_restaurant['name'], 0, 2)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo escape($current_restaurant['name']); ?></div>
                        <div class="user-role"><?php echo t('restaurant_owner', 'Propriétaire'); ?></div>
                    </div>
                </div>
                <a href="logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </header>

    <!-- Contenu principal -->
    <main class="admin-main">
        <!-- Indicateur auto-refresh -->
        <div class="auto-refresh-indicator" id="autoRefreshIndicator">
            <i class="fas fa-sync-alt fa-spin"></i>
            <?php echo t('auto_refresh_active', 'Actualisation automatique active'); ?>
        </div>
        
        <!-- En-tête des commandes -->
        <div class="orders-header">
            <div class="orders-title">
                <i class="fas fa-shopping-bag"></i>
                <?php echo $page_title; ?>
            </div>
            
            <div class="orders-stats">
                <div class="stat-item">
                    <span class="stat-number" id="pendingCount">0</span>
                    <span class="stat-label"><?php echo t('pending', 'En attente'); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-number" id="confirmedCount">0</span>
                    <span class="stat-label"><?php echo t('confirmed', 'Confirmées'); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-number" id="readyCount">0</span>
                    <span class="stat-label"><?php echo t('ready', 'Prêtes'); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-number" id="totalCount">0</span>
                    <span class="stat-label"><?php echo t('total', 'Total'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Filtres -->
        <div class="card filters-card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-filter"></i>
                    <?php echo t('filters', 'Filtres'); ?>
                </h3>
            </div>
            <div class="card-body">
                <div class="filters-grid">
                    <div class="form-group">
                        <label class="form-label" for="statusFilter"><?php echo t('status', 'Statut'); ?></label>
                        <select id="statusFilter" class="form-control form-select" onchange="filterOrders()">
                            <option value=""><?php echo t('all_statuses', 'Tous les statuts'); ?></option>
                            <option value="PENDING"><?php echo t('pending', 'En attente'); ?></option>
                            <option value="CONFIRMED"><?php echo t('confirmed', 'Confirmées'); ?></option>
                            <option value="READY"><?php echo t('ready', 'Prêtes'); ?></option>
                            <option value="DELIVERED"><?php echo t('delivered', 'Livrées'); ?></option>
                            <option value="CANCELLED"><?php echo t('cancelled', 'Annulées'); ?></option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="dateFilter"><?php echo t('date', 'Date'); ?></label>
                        <input type="date" id="dateFilter" class="form-control" value="<?php echo date('Y-m-d'); ?>" onchange="filterOrders()">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">&nbsp;</label>
                        <button class="btn btn-primary" onclick="refreshOrders()">
                            <i class="fas fa-sync-alt"></i>
                            <?php echo t('refresh', 'Actualiser'); ?>
                        </button>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">&nbsp;</label>
                        <button class="btn btn-secondary" onclick="toggleAutoRefresh()" id="autoRefreshBtn">
                            <i class="fas fa-play" id="autoRefreshIcon"></i>
                            <span id="autoRefreshText"><?php echo t('auto_refresh', 'Auto-actualisation'); ?></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Liste des commandes -->
        <div id="ordersContainer" style="position: relative;">
            <div class="loading-overlay">
                <div class="loading-spinner">
                    <i class="fas fa-spinner fa-spin"></i>
                    <?php echo t('loading_orders', 'Chargement des commandes...'); ?>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Scripts JavaScript -->

    <script>
        let autoRefreshInterval = null;
        let isAutoRefreshActive = false;
        const REFRESH_INTERVAL = 30000; // 30 secondes

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            loadOrders();
            updateStats();
        });

        // Chargement des commandes via AJAX
        async function loadOrders() {
            const container = document.getElementById('ordersContainer');
            const status = document.getElementById('statusFilter').value;
            const date = document.getElementById('dateFilter').value;
            
            try {
                const params = new URLSearchParams({
                    ajax: 'orders',
                    status: status,
                    date: date
                });
                
                const response = await fetch(`?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    displayOrders(data.orders);
                    updateStats(data.orders);
                } else {
                    showEmptyState();
                }
            } catch (error) {
                console.error('Erreur:', error);
                showErrorState();
            }
        }

        // Affichage des commandes
        function displayOrders(orders) {
            const container = document.getElementById('ordersContainer');
            
            if (orders.length === 0) {
                showEmptyState();
                return;
            }

            const ordersHtml = orders.map(order => `
                <div class="card order-card status-${order.status.toLowerCase()}" data-order-id="${order.id}">
                    <div class="card-body">
                        <div class="order-header">
                            <div class="order-info">
                                <div class="order-number">#${order.order_number}</div>
                                <div class="order-meta">
                                    <div class="order-time">
                                        <i class="fas fa-clock"></i>
                                        ${formatTime(order.created_at)}
                                    </div>
                                    <span><i class="fas fa-table"></i> <?php echo t('table', 'Table'); ?> ${order.table_number}</span>
                                    ${order.customer_name ? `<span><i class="fas fa-user"></i> ${order.customer_name}</span>` : ''}
                                </div>
                            </div>
                            <div class="badge badge-${getStatusColor(order.status)}">
                                ${getStatusLabel(order.status)}
                            </div>
                        </div>
                        
                        <div class="order-items">
                            ${order.items.map(item => `
                                <div class="order-item">
                                    <div class="item-details">
                                        <span class="item-quantity">${item.quantity}</span>
                                        <span class="item-name">${item.name}</span>
                                    </div>
                                    <span class="item-price">${formatPrice(item.price * item.quantity)}</span>
                                </div>
                            `).join('')}
                        </div>
                        
                        <div class="order-footer">
                            <div class="order-total">
                                <?php echo t('total', 'Total'); ?>: ${formatPrice(order.total)}
                            </div>
                            <div class="order-actions">
                                ${getStatusActions(order.id, order.status)}
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');

            container.innerHTML = ordersHtml;
        }

        // Actions selon le statut
        function getStatusActions(orderId, status) {
            const actions = [];
            
            switch(status) {
                case 'PENDING':
                    actions.push(`<button class="btn btn-sm btn-success" onclick="updateOrderStatus(${orderId}, 'CONFIRMED')"><?php echo t('confirm', 'Confirmer'); ?></button>`);
                    actions.push(`<button class="btn btn-sm btn-danger" onclick="updateOrderStatus(${orderId}, 'CANCELLED')"><?php echo t('cancel', 'Annuler'); ?></button>`);
                    break;
                case 'CONFIRMED':
                    actions.push(`<button class="btn btn-sm btn-warning" onclick="updateOrderStatus(${orderId}, 'READY')"><?php echo t('mark_ready', 'Marquer prêt'); ?></button>`);
                    break;
                case 'READY':
                    actions.push(`<button class="btn btn-sm btn-success" onclick="updateOrderStatus(${orderId}, 'DELIVERED')"><?php echo t('mark_delivered', 'Marquer livré'); ?></button>`);
                    break;
            }
            
            return actions.join(' ');
        }

        // Mise à jour du statut d'une commande
        async function updateOrderStatus(orderId, newStatus) {
            try {
                const response = await fetch('?ajax=update_status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `order_id=${orderId}&status=${newStatus}`
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('<?php echo t("status_updated", "Statut mis à jour avec succès"); ?>', 'success');
                    loadOrders(); // Recharger les commandes
                } else {
                    showNotification('<?php echo t("error_updating_status", "Erreur lors de la mise à jour"); ?>', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                showNotification('<?php echo t("connection_error", "Erreur de connexion"); ?>', 'error');
            }
        }

        // Filtrage des commandes
        function filterOrders() {
            loadOrders();
        }

        // Actualisation manuelle
        function refreshOrders() {
            const btn = event.target;
            const icon = btn.querySelector('i');
            
            icon.classList.add('fa-spin');
            btn.disabled = true;
            
            loadOrders().finally(() => {
                icon.classList.remove('fa-spin');
                btn.disabled = false;
                showNotification('<?php echo t("orders_refreshed", "Commandes actualisées"); ?>', 'success');
            });
        }

        // Auto-actualisation
        function toggleAutoRefresh() {
            const btn = document.getElementById('autoRefreshBtn');
            const icon = document.getElementById('autoRefreshIcon');
            const text = document.getElementById('autoRefreshText');
            const indicator = document.getElementById('autoRefreshIndicator');
            
            if (isAutoRefreshActive) {
                // Arrêter l'auto-actualisation
                clearInterval(autoRefreshInterval);
                isAutoRefreshActive = false;
                
                icon.className = 'fas fa-play';
                text.textContent = '<?php echo t("auto_refresh", "Auto-actualisation"); ?>';
                btn.classList.remove('btn-success');
                btn.classList.add('btn-secondary');
                indicator.style.display = 'none';
                
                showNotification('<?php echo t("auto_refresh_stopped", "Auto-actualisation arrêtée"); ?>', 'info');
            } else {
                // Démarrer l'auto-actualisation
                autoRefreshInterval = setInterval(loadOrders, REFRESH_INTERVAL);
                isAutoRefreshActive = true;
                
                icon.className = 'fas fa-pause';
                text.textContent = '<?php echo t("stop_auto_refresh", "Arrêter"); ?>';
                btn.classList.remove('btn-secondary');
                btn.classList.add('btn-success');
                indicator.style.display = 'block';
                
                showNotification('<?php echo t("auto_refresh_started", "Auto-actualisation activée"); ?>', 'success');
            }
        }

        // Mise à jour des statistiques
        function updateStats(orders = []) {
            const stats = {
                pending: 0,
                confirmed: 0,
                ready: 0,
                total: orders.length
            };
            
            orders.forEach(order => {
                switch(order.status) {
                    case 'PENDING': stats.pending++; break;
                    case 'CONFIRMED': stats.confirmed++; break;
                    case 'READY': stats.ready++; break;
                }
            });
            
            document.getElementById('pendingCount').textContent = stats.pending;
            document.getElementById('confirmedCount').textContent = stats.confirmed;
            document.getElementById('readyCount').textContent = stats.ready;
            document.getElementById('totalCount').textContent = stats.total;
        }

        // États d'affichage
        function showEmptyState() {
            const container = document.getElementById('ordersContainer');
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <h4><?php echo t('no_orders_found', 'Aucune commande trouvée'); ?></h4>
                    <p class="empty-description"><?php echo t('orders_will_appear_here', 'Les nouvelles commandes apparaîtront ici automatiquement.'); ?></p>
                </div>
            `;
        }

        function showErrorState() {
            const container = document.getElementById('ordersContainer');
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h4><?php echo t('loading_error', 'Erreur de chargement'); ?></h4>
                    <p class="empty-description"><?php echo t('connection_error_description', 'Impossible de charger les commandes. Vérifiez votre connexion.'); ?></p>
                    <button class="btn btn-primary" onclick="loadOrders()">
                        <i class="fas fa-retry"></i>
                        <?php echo t('retry', 'Réessayer'); ?>
                    </button>
                </div>
            `;
        }

        // Fonctions utilitaires
        function getStatusLabel(status) {
            const labels = {
                'PENDING': '<?php echo t("pending", "En attente"); ?>',
                'CONFIRMED': '<?php echo t("confirmed", "Confirmé"); ?>',
                'READY': '<?php echo t("ready", "Prêt"); ?>',
                'DELIVERED': '<?php echo t("delivered", "Livré"); ?>',
                'CANCELLED': '<?php echo t("cancelled", "Annulé"); ?>'
            };
            return labels[status] || status;
        }

        function getStatusColor(status) {
            const colors = {
                'PENDING': 'warning',
                'CONFIRMED': 'info',
                'READY': 'success',
                'DELIVERED': 'secondary',
                'CANCELLED': 'danger'
            };
            return colors[status] || 'primary';
        }

        function formatPrice(price) {
            return parseFloat(price).toFixed(2) + '€';
        }

        function formatTime(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diff = Math.floor((now - date) / 1000 / 60); // différence en minutes
            
            if (diff < 1) return '<?php echo t("just_now", "À l\'instant"); ?>';
            if (diff < 60) return `${diff} min`;
            if (diff < 1440) return `${Math.floor(diff / 60)}h ${diff % 60}min`;
            
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
        }

        // Système de notifications
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${
                    type === 'success' ? 'check-circle' : 
                    type === 'error' ? 'exclamation-triangle' : 
                    type === 'warning' ? 'exclamation-circle' : 'info-circle'
                }"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease forwards';
                setTimeout(() => notification.remove(), 300);
            }, 5000);
        }
    </script>
</body>
</html>
