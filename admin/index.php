<?php
/**
 * Dashboard principal pour les restaurateurs - v2.0 Multilingue
 * 
 * Cette page affiche un aperçu des commandes, statistiques
 * et actions rapides pour la gestion du restaurant.
 * Design moderne avec support multilingue complet.
 * 
 * @version 2.0
 * @author MiamMenu Team
 */

// Inclure la configuration, l'authentification et le système de langue
require_once '../config/config.php';
require_once '../includes/auth.php';
// Langue française par défaut

// Vérifier l'authentification
if (!is_logged_in()) {
    redirect('/admin/login.php');
}

// Récupérer les informations du restaurant connecté
$restaurant_id = $_SESSION['restaurant_id'];
$restaurant_name = $_SESSION['restaurant_name'];

// Initialiser la variable current_restaurant pour l'affichage
$current_restaurant = [
    'name' => $restaurant_name ?? 'Restaurant',
    'id' => $restaurant_id
];

try {
    $db = getDatabase();
    
    // Récupérer les statistiques du jour
    $today_stats = $db->selectOne(
        "SELECT 
            COUNT(*) as orders_count,
            COALESCE(SUM(total), 0) as revenue,
            COALESCE(AVG(total), 0) as avg_basket,
            COUNT(DISTINCT table_number) as tables_served
         FROM orders 
         WHERE restaurant_id = ? 
           AND DATE(created_at) = CURDATE() 
           AND status != 'CANCELLED'",
        [$restaurant_id]
    );
    
    // Récupérer les statistiques de la semaine
    $week_stats = $db->selectOne(
        "SELECT 
            COUNT(*) as orders_count,
            COALESCE(SUM(total), 0) as revenue
         FROM orders 
         WHERE restaurant_id = ? 
           AND WEEK(created_at) = WEEK(NOW()) 
           AND YEAR(created_at) = YEAR(NOW())
           AND status != 'CANCELLED'",
        [$restaurant_id]
    );

    // Récupérer les commandes récentes
    $recent_orders = $db->select(
        "SELECT o.*, 
                DATE_FORMAT(o.created_at, '%H:%i') as order_time
         FROM orders o 
         WHERE o.restaurant_id = ? 
           AND DATE(o.created_at) = CURDATE()
           AND o.status != 'CANCELLED'
         ORDER BY o.created_at DESC 
         LIMIT 10",
        [$restaurant_id]
    );

    // Récupérer le nombre de plats actifs
    $menu_stats = $db->selectOne(
        "SELECT 
            COUNT(DISTINCT c.id) as total_categories,
            COUNT(d.id) as total_dishes,
            COUNT(CASE WHEN d.is_available = 1 THEN 1 END) as available_dishes
         FROM categories c
         LEFT JOIN dishes d ON c.id = d.category_id AND d.is_active = 1
         WHERE c.restaurant_id = ? AND c.is_active = 1",
        [$restaurant_id]
    );
    
} catch (Exception $e) {
    error_log("Erreur dashboard: " . $e->getMessage());
    $today_stats = ['orders_count' => 0, 'revenue' => 0, 'avg_basket' => 0, 'tables_served' => 0];
    $week_stats = ['orders_count' => 0, 'revenue' => 0];
    $recent_orders = [];
    $menu_stats = ['total_categories' => 0, 'total_dishes' => 0, 'available_dishes' => 0];
}

// S'assurer que toutes les clés nécessaires existent dans les statistiques
$today_stats = array_merge([
    'total_orders' => 0,
    'total_revenue' => 0,
    'average_order_value' => 0,
    'unique_tables' => 0
], $today_stats ?? []);

$week_stats = array_merge([
    'total_orders' => 0,
    'total_revenue' => 0,
    'average_order_value' => 0,
    'unique_tables' => 0
], $week_stats ?? []);

// Titre de la page avec traduction
$page_title = 'Dashboard - ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($page_title); ?> - <?php echo escape($current_restaurant['name']); ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="../assets/images/favicon.ico">
    
    <!-- CSS -->
    <!-- CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo asset_url('css/variables.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/components.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/admin.css'); ?>">
    
    <!-- Meta refresh pour les nouvelles commandes -->
    <meta http-equiv="refresh" content="30">
</head>
<body class="admin-layout">
    <!-- Header moderne -->
    <header class="admin-header">
        <div class="header-actions">
            <div class="header-left">
                <h1 class="admin-logo"><?php echo APP_NAME; ?></h1>
                <nav class="admin-nav">
                    <a href="index.php" class="nav-link active">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                    <a href="menu.php" class="nav-link">
                        <i class="fas fa-utensils"></i> Menu
                    </a>
                    <a href="orders.php" class="nav-link">
                        <i class="fas fa-shopping-bag"></i> Commandes
                    </a>
                    <a href="qrcode.php" class="nav-link">
                        <i class="fas fa-qrcode"></i> QR Code
                    </a>
                    <a href="settings.php" class="nav-link">
                        <i class="fas fa-cog"></i> Paramètres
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
                        <div class="user-role">Propriétaire</div>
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
        <!-- En-tête du dashboard -->
        <div class="dashboard-header">
            <div class="welcome-section">
                <h2>Bienvenue, <?php echo escape($current_restaurant['name']); ?> !</h2>
                <p>Voici un aperçu de votre activité du <?php echo date('d/m/Y'); ?></p>
            </div>
        </div>
            
        <!-- Cartes de statistiques -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> +12%
                    </div>
                </div>
                <div class="stat-value"><?php echo $today_stats['orders_count'] ?? 0; ?></div>
                <div class="stat-label">Commandes aujourd'hui</div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-euro-sign"></i>
                    </div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> +8%
                    </div>
                </div>
                <div class="stat-value"><?php echo format_price($today_stats['revenue'] ?? 0); ?></div>
                <div class="stat-label"><?php echo t('revenue_today', 'Chiffre d\'affaires'); ?></div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon warning">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> +5%
                    </div>
                </div>
                <div class="stat-value"><?php echo format_price($today_stats['avg_basket'] ?? 0); ?></div>
                <div class="stat-label"><?php echo t('average_basket', 'Panier moyen'); ?></div>
            </div>
            
            <div class="stat-card danger">
                <div class="stat-header">
                    <div class="stat-icon danger">
                        <i class="fas fa-table"></i>
                    </div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> +3%
                    </div>
                </div>
                <div class="stat-value"><?php echo $today_stats['tables_served'] ?? 0; ?></div>
                <div class="stat-label"><?php echo t('tables_served', 'Tables servies'); ?></div>
            </div>
        </div>

            
        <!-- Contenu du dashboard -->
        <div class="dashboard-content">
            <!-- Commandes récentes -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-clock"></i>
                        <?php echo t('recent_orders', 'Commandes récentes'); ?>
                    </h3>
                    <a href="orders.php" class="btn btn-sm btn-outline">
                        <?php echo t('view_all', 'Voir tout'); ?>
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_orders)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <h4><?php echo t('no_recent_orders', 'Aucune commande récente'); ?></h4>
                            <p class="text-muted"><?php echo t('no_orders_description', 'Vos commandes apparaîtront ici une fois que vos clients commenceront à passer des commandes.'); ?></p>
                            <a href="menu.php" class="btn btn-primary">
                                <i class="fas fa-utensils"></i>
                                <?php echo t('manage_menu', 'Gérer le menu'); ?>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="orders-list">
                            <?php foreach ($recent_orders as $order): ?>
                                <div class="order-item">
                                    <div class="order-info">
                                        <div class="order-number">#<?php echo $order['id']; ?></div>
                                        <div class="order-details">
                                            <?php echo t('table', 'Table'); ?> <?php echo $order['table_number']; ?> • 
                                            <?php echo format_price($order['total']); ?> •
                                            <?php echo date('H:i', strtotime($order['created_at'])); ?>
                                        </div>
                                    </div>
                                    <div class="order-status status-<?php echo strtolower($order['status']); ?>">
                                        <?php 
                                        $status_translations = [
                                            'PENDING' => t('pending', 'En attente'),
                                            'CONFIRMED' => t('confirmed', 'Confirmé'),
                                            'READY' => t('ready', 'Prêt'),
                                            'DELIVERED' => t('delivered', 'Livré'),
                                            'CANCELLED' => t('cancelled', 'Annulé')
                                        ];
                                        echo $status_translations[$order['status']] ?? $order['status'];
                                        ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Actions rapides -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-bolt"></i>
                        <?php echo t('quick_actions', 'Actions rapides'); ?>
                    </h3>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <a href="menu.php" class="action-btn">
                            <div class="action-icon">
                                <i class="fas fa-utensils"></i>
                            </div>
                            <div class="action-text">
                                <div class="action-title"><?php echo t('manage_menu', 'Gérer le Menu'); ?></div>
                                <div class="action-desc"><?php echo t('add_edit_dishes', 'Ajouter, modifier ou supprimer des plats'); ?></div>
                            </div>
                        </a>
                        
                        <a href="qrcode.php" class="action-btn">
                            <div class="action-icon">
                                <i class="fas fa-qrcode"></i>
                            </div>
                            <div class="action-text">
                                <div class="action-title"><?php echo t('qr_code', 'QR Code'); ?></div>
                                <div class="action-desc"><?php echo t('generate_print_qr', 'Générer et imprimer vos QR codes'); ?></div>
                            </div>
                        </a>
                        
                        <a href="settings.php" class="action-btn">
                            <div class="action-icon">
                                <i class="fas fa-cog"></i>
                            </div>
                            <div class="action-text">
                                <div class="action-title"><?php echo t('settings', 'Paramètres'); ?></div>
                                <div class="action-desc"><?php echo t('configure_restaurant', 'Configurer votre restaurant'); ?></div>
                            </div>
                        </a>
                        
                        <a href="orders.php" class="action-btn">
                            <div class="action-icon">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <div class="action-text">
                                <div class="action-title"><?php echo t('orders', 'Commandes'); ?></div>
                                <div class="action-desc"><?php echo t('view_all_orders', 'Voir toutes les commandes'); ?></div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Scripts JavaScript -->
    <script>
        // Actualisation automatique des statistiques
        function refreshStats() {
            fetch('index.php?ajax=stats')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Mettre à jour les statistiques
                        document.querySelectorAll('.stat-value').forEach((el, index) => {
                            if (data.stats[index]) {
                                el.textContent = data.stats[index];
                            }
                        });
                    }
                })
                .catch(error => console.error('Erreur lors de l\'actualisation:', error));
        }
        
        // Actualiser toutes les 30 secondes
        setInterval(refreshStats, 30000);
        
        // Notifications en temps réel (simulation)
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
            
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 1rem 1.5rem;
                border-radius: 8px;
                color: white;
                font-weight: 500;
                z-index: 1000;
                animation: slideIn 0.3s ease;
                box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
                backdrop-filter: blur(10px);
                display: flex;
                align-items: center;
                gap: 0.5rem;
                background: ${
                    type === 'success' ? 'linear-gradient(135deg, #10b981 0%, #059669 100%)' :
                    type === 'error' ? 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)' :
                    type === 'warning' ? 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)' :
                    'linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)'
                };
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease forwards';
                setTimeout(() => notification.remove(), 300);
            }, 5000);
        }
        
        // Animation CSS pour les notifications
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from { 
                    transform: translateX(100%) scale(0.8); 
                    opacity: 0; 
                }
                to { 
                    transform: translateX(0) scale(1); 
                    opacity: 1; 
                }
            }
            @keyframes slideOut {
                to {
                    transform: translateX(100%) scale(0.8);
                    opacity: 0;
                }
            }
            .empty-state {
                text-align: center;
                padding: 3rem 2rem;
            }
            .empty-icon {
                width: 80px;
                height: 80px;
                margin: 0 auto 1.5rem;
                background: var(--secondary-color);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 2rem;
                color: var(--text-secondary);
            }
            .empty-state h4 {
                font-size: 1.25rem;
                font-weight: 600;
                color: var(--text-primary);
                margin-bottom: 0.5rem;
            }
            .empty-state p {
                color: var(--text-secondary);
                margin-bottom: 2rem;
                max-width: 400px;
                margin-left: auto;
                margin-right: auto;
            }
            .action-text {
                flex: 1;
            }
            .action-title {
                font-weight: 600;
                margin-bottom: 0.25rem;
            }
            .action-desc {
                font-size: 0.875rem;
                color: var(--text-secondary);
            }
        `;
        document.head.appendChild(style);
        
        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Simulation de nouvelles commandes (pour démo)
            setTimeout(() => {
                showNotification('<?php echo t("new_order_received", "Nouvelle commande reçue !"); ?>', 'success');
            }, 10000);
        });
    </script>
</body>
</html>
