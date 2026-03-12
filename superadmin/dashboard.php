<?php
/**
 * Dashboard SuperAdmin
 * MiamMenu v2.0 - Gestion des restaurateurs
 */

// Définir l'accès superadmin
define('SUPERADMIN_ACCESS', true);

// Inclure la configuration superadmin indépendante
require_once 'config.php';

// Vérification de l'authentification
if (!isset($_SESSION['superadmin_id'])) {
    header('Location: login.php');
    exit;
}

$superadmin_id = $_SESSION['superadmin_id'];
$section = $_GET['section'] ?? 'overview';
$action = $_GET['action'] ?? '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    switch ($_POST['action']) {
        case 'approve_restaurant':
            $restaurant_id = (int)$_POST['restaurant_id'];
            $trial_days = (int)($_POST['trial_days'] ?? 30);
            $response = approve_restaurant($restaurant_id, $superadmin_id, $trial_days);
            break;
            
        case 'reject_restaurant':
            $restaurant_id = (int)$_POST['restaurant_id'];
            $reason = $_POST['reason'] ?? '';
            $response = reject_restaurant($restaurant_id, $superadmin_id, $reason);
            break;
            
        case 'suspend_restaurant':
            $restaurant_id = (int)$_POST['restaurant_id'];
            $response = suspend_restaurant($restaurant_id, $superadmin_id);
            break;
            
        case 'create_code':
            $code_data = [
                'code' => $_POST['code'],
                'description' => $_POST['description'],
                'max_uses' => (int)$_POST['max_uses'],
                'expires_at' => $_POST['expires_at'] ?: null
            ];
            $response = create_restaurant_code($code_data, $superadmin_id);
            break;
    }
    
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
}

// Récupération des données pour le dashboard
$stats = get_dashboard_stats();
$pending_restaurants = get_pending_restaurants();
$recent_activities = get_recent_activities(20);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard SuperAdmin - MiamMenu</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8fafc;
            color: #1a202c;
        }
        
        .header {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .logo-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .logo-icon {
            font-size: 2rem;
            color: #ffd700;
        }
        
        .app-info h1 {
            font-size: 1.5rem;
            margin-bottom: 0.25rem;
        }
        
        .app-info p {
            opacity: 0.8;
            font-size: 0.9rem;
        }
        
        .user-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-info {
            text-align: right;
        }
        
        .user-name {
            font-weight: 600;
        }
        
        .user-role {
            font-size: 0.8rem;
            opacity: 0.8;
        }
        
        .logout-btn {
            background: rgba(255,255,255,0.1);
            color: white;
            border: 1px solid rgba(255,255,255,0.2);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .nav-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .nav-tab {
            padding: 1rem 1.5rem;
            background: none;
            border: none;
            color: #64748b;
            font-weight: 500;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .nav-tab.active {
            color: #1a1a2e;
            border-bottom-color: #ffd700;
        }
        
        .nav-tab:hover {
            color: #1a1a2e;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border-left: 4px solid;
        }
        
        .stat-card.primary { border-left-color: #3b82f6; }
        .stat-card.success { border-left-color: #10b981; }
        .stat-card.warning { border-left-color: #f59e0b; }
        .stat-card.danger { border-left-color: #ef4444; }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .stat-title {
            font-size: 0.9rem;
            color: #64748b;
            font-weight: 500;
        }
        
        .stat-icon {
            font-size: 1.5rem;
            opacity: 0.7;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1a202c;
        }
        
        .content-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .section-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1a202c;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #3b82f6;
            color: white;
        }
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-warning {
            background: #f59e0b;
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th,
        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .table th {
            background: #f8fafc;
            font-weight: 600;
            color: #374151;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .status-suspended {
            background: #e5e7eb;
            color: #374151;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
        }
        
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin: 0;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-actions {
            padding: 1.5rem;
            border-top: 1px solid #e2e8f0;
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #374151;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3b82f6;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .header-content {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .nav-tabs {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo-section">
                <div class="logo-icon">
                    <i class="fas fa-crown"></i>
                </div>
                <div class="app-info">
                    <h1>MiamMenu SuperAdmin</h1>
                    <p>Plateforme de gestion des restaurateurs</p>
                </div>
            </div>
            <div class="user-section">
                <div class="user-info">
                    <div class="user-name"><?php echo escape($_SESSION['superadmin_name']); ?></div>
                    <div class="user-role">Super Administrateur</div>
                </div>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Déconnexion
                </a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="nav-tabs">
            <a href="?section=overview" class="nav-tab <?php echo $section === 'overview' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i>
                Vue d'ensemble
            </a>
            <a href="?section=restaurants" class="nav-tab <?php echo $section === 'restaurants' ? 'active' : ''; ?>">
                <i class="fas fa-store"></i>
                Restaurateurs
            </a>
            <a href="?section=codes" class="nav-tab <?php echo $section === 'codes' ? 'active' : ''; ?>">
                <i class="fas fa-key"></i>
                Codes d'accès
            </a>
            <a href="?section=activities" class="nav-tab <?php echo $section === 'activities' ? 'active' : ''; ?>">
                <i class="fas fa-history"></i>
                Activités
            </a>
            <a href="?section=settings" class="nav-tab <?php echo $section === 'settings' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i>
                Paramètres
            </a>
        </div>
        
        <?php if ($section === 'overview'): ?>
            <div class="stats-grid">
                <div class="stat-card primary">
                    <div class="stat-header">
                        <span class="stat-title">Total Restaurateurs</span>
                        <i class="fas fa-store stat-icon"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['total_restaurants']; ?></div>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-header">
                        <span class="stat-title">En attente</span>
                        <i class="fas fa-clock stat-icon"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['pending_restaurants']; ?></div>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-header">
                        <span class="stat-title">Approuvés</span>
                        <i class="fas fa-check-circle stat-icon"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['approved_restaurants']; ?></div>
                </div>
                
                <div class="stat-card danger">
                    <div class="stat-header">
                        <span class="stat-title">En ligne</span>
                        <i class="fas fa-wifi stat-icon"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['online_restaurants']; ?></div>
                </div>
            </div>
            
            <?php if (!empty($pending_restaurants)): ?>
            <div class="content-section">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-exclamation-triangle"></i>
                        Demandes en attente (<?php echo count($pending_restaurants); ?>)
                    </h2>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Restaurant</th>
                            <th>Email</th>
                            <th>Date d'inscription</th>
                            <th>Code utilisé</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_restaurants as $restaurant): ?>
                        <tr>
                            <td>
                                <strong><?php echo escape($restaurant['name']); ?></strong><br>
                                <small><?php echo escape($restaurant['city'] ?? 'Non spécifié'); ?></small>
                            </td>
                            <td><?php echo escape($restaurant['email']); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($restaurant['created_at'])); ?></td>
                            <td><code><?php echo escape($restaurant['registration_code']); ?></code></td>
                            <td>
                                <button class="btn btn-success" onclick="approveRestaurant(<?php echo $restaurant['id']; ?>)">
                                    <i class="fas fa-check"></i>
                                    Approuver
                                </button>
                                <button class="btn btn-danger" onclick="rejectRestaurant(<?php echo $restaurant['id']; ?>)">
                                    <i class="fas fa-times"></i>
                                    Rejeter
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
        <?php endif; ?>
    </div>
    
    <!-- Modales -->
    <div id="approveModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Approuver le restaurant</h3>
            </div>
            <div class="modal-body">
                <form id="approveForm">
                    <input type="hidden" id="approveRestaurantId" name="restaurant_id">
                    <div class="form-group">
                        <label for="trialDays">Période d'essai (jours)</label>
                        <input type="number" id="trialDays" name="trial_days" value="30" min="1" max="365">
                    </div>
                </form>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn" onclick="closeModal('approveModal')">Annuler</button>
                <button type="button" class="btn btn-success" onclick="confirmApprove()">
                    <i class="fas fa-check"></i>
                    Approuver
                </button>
            </div>
        </div>
    </div>
    
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Rejeter le restaurant</h3>
            </div>
            <div class="modal-body">
                <form id="rejectForm">
                    <input type="hidden" id="rejectRestaurantId" name="restaurant_id">
                    <div class="form-group">
                        <label for="rejectReason">Raison du rejet</label>
                        <textarea id="rejectReason" name="reason" rows="4" placeholder="Expliquez pourquoi cette demande est rejetée..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn" onclick="closeModal('rejectModal')">Annuler</button>
                <button type="button" class="btn btn-danger" onclick="confirmReject()">
                    <i class="fas fa-times"></i>
                    Rejeter
                </button>
            </div>
        </div>
    </div>
    
    <script>
        function approveRestaurant(id) {
            document.getElementById('approveRestaurantId').value = id;
            document.getElementById('approveModal').style.display = 'block';
        }
        
        function rejectRestaurant(id) {
            document.getElementById('rejectRestaurantId').value = id;
            document.getElementById('rejectModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        function confirmApprove() {
            const formData = new FormData();
            formData.append('action', 'approve_restaurant');
            formData.append('restaurant_id', document.getElementById('approveRestaurantId').value);
            formData.append('trial_days', document.getElementById('trialDays').value);
            formData.append('ajax', '1');
            
            fetch('dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            });
        }
        
        function confirmReject() {
            const formData = new FormData();
            formData.append('action', 'reject_restaurant');
            formData.append('restaurant_id', document.getElementById('rejectRestaurantId').value);
            formData.append('reason', document.getElementById('rejectReason').value);
            formData.append('ajax', '1');
            
            fetch('dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            });
        }
        
        // Fermer les modales en cliquant à l'extérieur
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>
