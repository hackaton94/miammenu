<?php
/**
 * Page de paramètres et configuration - Administration v2.0
 * 
 * Cette page permet aux restaurateurs de :
 * - Modifier les informations du restaurant
 * - Gérer les paramètres du menu et multilingue
 * - Configurer les notifications et préférences
 * - Changer le mot de passe et sécurité
 * - Personnaliser l'apparence et la langue
 * 
 * @version 2.0
 * @author MiamMenu Team
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
// Langue française par défaut

if (!is_logged_in()) {
    redirect('/admin/login.php');
}

$restaurant_id = $_SESSION['restaurant_id'];
$restaurant_name = $_SESSION['restaurant_name'];

// Initialiser la variable current_restaurant pour l'affichage
$current_restaurant = [
    'name' => $restaurant_name ?? 'Restaurant',
    'id' => $restaurant_id
];

// Traitement des actions AJAX et formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $db = getDatabase();
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'update_restaurant_info':
                $name = trim($_POST['name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $address = trim($_POST['address'] ?? '');
                $description = trim($_POST['description'] ?? '');
                
                if (empty($name)) {
                    throw new Exception('Le nom du restaurant est requis');
                }
                
                if (empty($email) || !validate_email($email)) {
                    throw new Exception('Une adresse email valide est requise');
                }
                
                // Vérifier si l'email existe déjà pour un autre restaurant
                $existing = $db->selectOne(
                    "SELECT id FROM restaurants WHERE email = ? AND id != ?",
                    [$email, $restaurant_id]
                );
                
                if ($existing) {
                    throw new Exception('Cette adresse email est déjà utilisée par un autre restaurant');
                }
                
                $db->execute(
                    "UPDATE restaurants SET name = ?, email = ?, phone = ?, address = ?, description = ?, updated_at = NOW() WHERE id = ?",
                    [$name, $email, $phone, $address, $description, $restaurant_id]
                );
                
                // Mettre à jour la session
                $_SESSION['restaurant_name'] = $name;
                
                echo json_encode(['success' => true, 'message' => 'Informations mises à jour avec succès']);
                exit;
                
            case 'change_password':
                $current_password = $_POST['current_password'] ?? '';
                $new_password = $_POST['new_password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                
                if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                    throw new Exception('Tous les champs sont requis');
                }
                
                if ($new_password !== $confirm_password) {
                    throw new Exception('Les nouveaux mots de passe ne correspondent pas');
                }
                
                // Vérifier le mot de passe actuel
                $restaurant = $db->selectOne(
                    "SELECT password_hash FROM restaurants WHERE id = ?",
                    [$restaurant_id]
                );
                
                if (!$restaurant || !verify_password($current_password, $restaurant['password_hash'])) {
                    throw new Exception('Mot de passe actuel incorrect');
                }
                
                // Valider le nouveau mot de passe
                $password_validation = validate_password($new_password);
                if (!$password_validation['valid']) {
                    throw new Exception(implode(', ', $password_validation['errors']));
                }
                
                // Mettre à jour le mot de passe
                $new_hash = hash_password($new_password);
                $db->execute(
                    "UPDATE restaurants SET password_hash = ?, updated_at = NOW() WHERE id = ?",
                    [$new_hash, $restaurant_id]
                );
                
                echo json_encode(['success' => true, 'message' => 'Mot de passe changé avec succès']);
                exit;
                
            case 'update_menu_settings':
                $currency = trim($_POST['currency'] ?? 'FCFA');
                $tax_rate = floatval($_POST['tax_rate'] ?? 0);
                $service_charge = floatval($_POST['service_charge'] ?? 0);
                $menu_visible = isset($_POST['menu_visible']) ? 1 : 0;
                $online_ordering = isset($_POST['online_ordering']) ? 1 : 0;
                
                // Mettre à jour les paramètres du restaurant
                $db->execute(
                    "UPDATE restaurants SET currency = ?, tax_rate = ?, service_charge = ?, menu_visible = ?, online_ordering = ?, updated_at = NOW() WHERE id = ?",
                    [$currency, $tax_rate, $service_charge, $menu_visible, $online_ordering, $restaurant_id]
                );
                
                echo json_encode(['success' => true, 'message' => 'Paramètres du menu mis à jour']);
                exit;
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Récupérer les informations actuelles du restaurant
try {
    $db = getDatabase();
    $restaurant = $db->selectOne(
        "SELECT * FROM restaurants WHERE id = ?",
        [$restaurant_id]
    );
    
    if (!$restaurant) {
        throw new Exception('Restaurant non trouvé');
    }
    
} catch (Exception $e) {
    error_log("Erreur settings: " . $e->getMessage());
    set_flash_message('Erreur lors du chargement des paramètres', 'error');
    $restaurant = [
        'name' => $restaurant_name,
        'email' => '',
        'phone' => '',
        'address' => '',
        'description' => '',
        'currency' => 'FCFA',
        'tax_rate' => 0,
        'service_charge' => 0,
        'menu_visible' => 1,
        'online_ordering' => 1
    ];
}

// Titre de la page avec traduction
$page_title = 'Paramètres';
?>

<!DOCTYPE html>
<html lang="<?php echo getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($page_title); ?> - <?php echo escape($current_restaurant['name']); ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="../assets/images/favicon.ico">
    
    <!-- CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo asset_url('css/variables.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/components.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/admin.css'); ?>">
</head>
<body class="admin-layout">
    <!-- Header moderne -->
    <header class="admin-header">
        <div class="admin-header-content">
            <div class="header-left">
                <h1 class="page-title">
                    <i class="fas fa-cog"></i>
                    <?php echo t('settings', 'Paramètres'); ?>
                </h1>
            </div>
            <div class="header-right">
                <div class="language-selector">
                    <select id="languageSelect" class="form-select" onchange="changeLanguage(this.value)">
                        <option value="fr" <?php echo ($_SESSION['language'] ?? 'fr') === 'fr' ? 'selected' : ''; ?>>🇫🇷 Français</option>
                        <option value="en" <?php echo ($_SESSION['language'] ?? 'fr') === 'en' ? 'selected' : ''; ?>>🇺🇸 English</option>
                    </select>
                </div>
                <a href="logout.php" class="btn btn-outline">
                    <i class="fas fa-sign-out-alt"></i>
                    Déconnexion
                </a>
            </div>
        </div>
    </header>

    <!-- Sidebar -->
    <?php include '../includes/admin_sidebar.php'; ?>

    <!-- Contenu principal -->
    <main class="admin-main">
        <!-- Notifications -->
        <div id="notifications"></div>

        <!-- Cartes de paramètres -->
        <div class="settings-grid">
            <!-- Informations du restaurant -->
            <div class="settings-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-store"></i>
                        Informations du Restaurant
                    </h2>
                    <p class="card-description">Gérez les informations de base de votre restaurant</p>
                </div>
                <form method="POST" class="settings-form">
                    <input type="hidden" name="action" value="update_restaurant">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <div class="form-group">
                        <label for="restaurant_name" class="form-label">
                            <i class="fas fa-utensils"></i>
                            Nom du Restaurant
                        </label>
                        <input type="text" id="restaurant_name" name="restaurant_name" 
                               value="<?php echo escape($restaurant['name'] ?? ''); ?>" 
                               class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label for="restaurant_address" class="form-label">
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo t('address', 'Adresse'); ?>
                        </label>
                        <textarea id="restaurant_address" name="restaurant_address" 
                                  class="form-textarea" rows="3"><?php echo escape($restaurant['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="restaurant_phone" class="form-label">
                                <i class="fas fa-phone"></i>
                                Téléphone
                            </label>
                            <input type="tel" id="restaurant_phone" name="restaurant_phone" 
                                   value="<?php echo escape($restaurant['phone'] ?? ''); ?>" 
                                   class="form-input">
                        </div>
                        <div class="form-group">
                            <label for="restaurant_email" class="form-label">
                                <i class="fas fa-envelope"></i>
                                Email
                            </label>
                            <input type="email" id="restaurant_email" name="restaurant_email" 
                                   value="<?php echo escape($restaurant['email'] ?? ''); ?>" 
                                   class="form-input" required>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Enregistrer les modifications
                        </button>
                    </div>
                </form>
            </div>

            <!-- Sécurité et mot de passe -->
            <div class="settings-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-shield-alt"></i>
                        Sécurité
                    </h2>
                    <p class="card-description">Modifiez votre mot de passe et gérez la sécurité</p>
                </div>
                <form method="POST" class="settings-form">
                    <input type="hidden" name="action" value="change_password">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <div class="form-group">
                        <label for="current_password" class="form-label">
                            <i class="fas fa-lock"></i>
                            <?php echo t('current_password', 'Mot de passe actuel'); ?>
                        </label>
                        <input type="password" id="current_password" name="current_password" 
                               class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label for="new_password" class="form-label">
                            <i class="fas fa-key"></i>
                            <?php echo t('new_password', 'Nouveau mot de passe'); ?>
                        </label>
                        <input type="password" id="new_password" name="new_password" 
                               class="form-input" required minlength="6">
                        <small class="form-help">Minimum 6 caractères</small>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password" class="form-label">
                            <i class="fas fa-check"></i>
                            <?php echo t('confirm_password', 'Confirmer le mot de passe'); ?>
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" 
                               class="form-input" required>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-shield-alt"></i>
                            Modifier le mot de passe
                        </button>
                    </div>
                </form>
            </div>

            <!-- Préférences -->
            <div class="settings-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-cogs"></i>
                        Préférences
                    </h2>
                    <p class="card-description">Personnalisez votre expérience</p>
                </div>
                <form method="POST" class="settings-form">
                    <input type="hidden" name="action" value="update_preferences">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <div class="form-group">
                        <label for="default_language" class="form-label">
                            <i class="fas fa-globe"></i>
                            <?php echo t('default_language', 'Langue par défaut'); ?>
                        </label>
                        <select id="default_language" name="default_language" class="form-select">
                            <option value="fr" <?php echo ($_SESSION['language'] ?? 'fr') === 'fr' ? 'selected' : ''; ?>>🇫🇷 Français</option>
                            <option value="en" <?php echo ($_SESSION['language'] ?? 'fr') === 'en' ? 'selected' : ''; ?>>🇺🇸 English</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-bell"></i>
                            Notifications
                        </label>
                        <div class="checkbox-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="email_notifications" value="1" checked>
                                <span class="checkbox-custom"></span>
                                <?php echo t('email_notifications', 'Notifications par email'); ?>
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" name="order_notifications" value="1" checked>
                                <span class="checkbox-custom"></span>
                                Notifications de commandes
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Enregistrer les préférences
                        </button>
                    </div>
                </form>
            </div>

            <!-- Statistiques et données -->
            <div class="settings-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-chart-bar"></i>
                        <?php echo t('data_stats', 'Données et Statistiques'); ?>
                    </h2>
                    <p class="card-description"><?php echo t('data_stats_desc', 'Gérez vos données et consultez les statistiques'); ?></p>
                </div>
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo $total_dishes ?? 0; ?></div>
                            <div class="stat-label"><?php echo t('total_dishes', 'Plats au menu'); ?></div>
                        </div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-list"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo $total_categories ?? 0; ?></div>
                            <div class="stat-label"><?php echo t('total_categories', 'Catégories'); ?></div>
                        </div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-calendar"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo date('d/m/Y', strtotime($restaurant['created_at'] ?? 'now')); ?></div>
                            <div class="stat-label"><?php echo t('member_since', 'Membre depuis'); ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="exportData()">
                        <i class="fas fa-download"></i>
                        <?php echo t('export_data', 'Exporter les données'); ?>
                    </button>
                    <button type="button" class="btn btn-danger" onclick="confirmDeleteAccount()">
                        <i class="fas fa-trash"></i>
                        <?php echo t('delete_account', 'Supprimer le compte'); ?>
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- Scripts -->
    <script>
        // Fonction pour changer la langue
        function changeLanguage(language) {
            fetch('change_language.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'language=' + language
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }

        // Fonction pour exporter les données
        function exportData() {
            showNotification('Exportation des données en cours...', 'info');
            // Logique d'exportation ici
        }

        // Fonction pour confirmer la suppression du compte
        function confirmDeleteAccount() {
            if (confirm('<?php echo t('confirm_delete_account', 'Êtes-vous sûr de vouloir supprimer votre compte ? Cette action est irréversible.'); ?>')) {
                // Logique de suppression ici
                showNotification('<?php echo t('account_deletion_initiated', 'Suppression du compte initiée'); ?>', 'warning');
            }
        }

        // Fonction pour afficher les notifications
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation-triangle' : 'info-circle'}"></i>
                <span>${message}</span>
                <button class="notification-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;
            document.getElementById('notifications').appendChild(notification);
            
            // Auto-remove après 5 secondes
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 5000);
        }

        // Validation du formulaire de mot de passe
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('<?php echo t('passwords_dont_match', 'Les mots de passe ne correspondent pas'); ?>');
            } else {
                this.setCustomValidity('');
            }
        });

        // Animation des cartes au chargement
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.settings-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
<style>
          .admin-header{

            background: white;
            border-bottom: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .admin-header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 70px;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        
        .admin-logo {
            font-size: 1.5rem;
            font-weight: 700;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .admin-nav {
            display: flex;
            gap: 0.5rem;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: var(--radius-md);
            transition: all 0.2s ease;
            font-weight: 500;
        }
        
        .nav-link:hover, .nav-link.active {
            background: var(--secondary-color);
            color: var(--primary-color);
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: var(--secondary-color);
            border-radius: var(--radius-lg);
        }
        
        .user-avatar {
            width: 32px;
            height: 32px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        /* Container principal moderne */
        .admin-main {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .settings-container {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        /* Navigation latérale moderne */
        .settings-sidebar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-lg);
            height: fit-content;
            position: sticky;
            top: 90px;
        }
        
        .settings-nav {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .settings-nav-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: none;
            border: none;
            border-radius: var(--radius-md);
            cursor: pointer;
            font-weight: 500;
            color: var(--text-secondary);
            transition: all 0.2s ease;
            text-align: left;
            width: 100%;
            position: relative;
            overflow: hidden;
        }
        
        .settings-nav-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 3px;
            height: 100%;
            background: var(--primary-color);
            transform: scaleY(0);
            transition: transform 0.2s ease;
        }
        
        .settings-nav-item:hover {
            background: var(--secondary-color);
            color: var(--text-primary);
        }
        
        .settings-nav-item.active {
            background: var(--primary-color);
            color: white;
        }
        
        .settings-nav-item.active::before {
            transform: scaleY(1);
        }
        
        .settings-nav-icon {
            width: 20px;
            text-align: center;
        }
        
        /* Contenu principal */
        .settings-content {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        
        .settings-section {
            display: none;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            animation: fadeInUp 0.3s ease;
        }
        
        .settings-section.active {
            display: block;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .section-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .section-icon {
            width: 40px;
            height: 40px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .section-title {
            flex: 1;
        }
        
        .section-title h2 {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .section-title p {
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .settings-group {
            margin-bottom: 2rem;
        }
        
        .settings-group h3 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .form-group label {
            font-weight: 500;
            color: var(--text-primary);
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            padding: 0.875rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 0.875rem;
            background: white;
            transition: all 0.2s ease;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        /* Boutons modernes */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 500;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            box-shadow: var(--shadow-md);
        }
        
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }
        
        .btn-success {
            background: var(--gradient-success);
            color: white;
            box-shadow: var(--shadow-md);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }
        
        .btn-outline:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }
        
        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border-color);
        }
        
        /* Sélecteur de langue */
        .language-selector {
            position: relative;
            display: inline-block;
        }
        
        .language-toggle {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            background: white;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .language-toggle:hover {
            border-color: var(--primary-color);
        }
        
        .language-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-lg);
            z-index: 1000;
            display: none;
        }
        
        .language-dropdown.active {
            display: block;
        }
        
        .language-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            text-decoration: none;
            color: var(--text-primary);
            transition: background 0.2s ease;
        }
        
        .language-option:hover {
            background: var(--secondary-color);
        }
        
        .language-option.active {
            background: var(--primary-color);
            color: white;
        }
        
        /* Notifications modernes */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-md);
            color: white;
            font-weight: 500;
            z-index: 1000;
            animation: slideIn 0.3s ease;
            box-shadow: var(--shadow-lg);
            backdrop-filter: blur(10px);
        }
        
        .notification-success { 
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .notification-error { 
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        .notification-info { 
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }
        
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
        
        /* Responsive design */
        @media (max-width: 1024px) {
            .admin-header-content {
                padding: 0 1rem;
            }
            
            .admin-nav {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .admin-main {
                padding: 1rem;
            }
            
            .settings-container {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .settings-sidebar {
                position: static;
            }
            
            .settings-nav {
                flex-direction: row;
                overflow-x: auto;
                gap: 0.25rem;
            }
            
            .settings-nav-item {
                white-space: nowrap;
                min-width: fit-content;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .btn-group {
                flex-direction: column;
            }
        }

</style>
<body class="admin-layout">
    <header class="admin-header">
        <div class="admin-header-content">
            <div class="header-left">
                <h1 class="admin-logo"><?php echo APP_NAME; ?></h1>
                <nav class="admin-nav">
                    <a href="index.php" class="nav-link">
                        <i class="fas fa-home"></i> <?php echo t('dashboard', 'Dashboard'); ?>
                    </a>
                    <a href="menu.php" class="nav-link">
                        <i class="fas fa-utensils"></i> <?php echo t('menu', 'Menu'); ?>
                    </a>
                    <a href="orders.php" class="nav-link">
                        <i class="fas fa-shopping-bag"></i> <?php echo t('orders', 'Commandes'); ?>
                    </a>
                    <a href="qrcode.php" class="nav-link">
                        <i class="fas fa-qrcode"></i> <?php echo t('qr_code', 'QR Code'); ?>
                    </a>
                    <a href="settings.php" class="nav-link active">
                        <i class="fas fa-cog"></i>
                        <?php echo t('settings', 'Paramètres'); ?>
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

    <main class="admin-main">
        <div class="settings-container">
            <!-- Sidebar Navigation -->
            <div class="settings-sidebar">
                <div class="settings-nav">
                    <button class="settings-nav-item active" onclick="showSection('restaurant')">
                        <i class="fas fa-store settings-nav-icon"></i>
                        <span><?php echo t('restaurant_info', 'Restaurant'); ?></span>
                    </button>
                    <button class="settings-nav-item" onclick="showSection('menu')">
                        <i class="fas fa-utensils settings-nav-icon"></i>
                        <span><?php echo t('menu_settings', 'Menu'); ?></span>
                    </button>
                    <button class="settings-nav-item" onclick="showSection('language')">
                        <i class="fas fa-globe settings-nav-icon"></i>
                        <span><?php echo t('language', 'Langue'); ?></span>
                    </button>
                    <button class="settings-nav-item" onclick="showSection('notifications')">
                        <i class="fas fa-bell settings-nav-icon"></i>
                        <span><?php echo t('notifications', 'Notifications'); ?></span>
                    </button>
                    <button class="settings-nav-item" onclick="showSection('security')">
                        <i class="fas fa-shield-alt settings-nav-icon"></i>
                        <span><?php echo t('security', 'Sécurité'); ?></span>
                    </button>
                </div>
            </div>
            
            <!-- Content Area -->
            <div class="settings-content">
                <?php display_flash_messages(); ?>

                <!-- Section Restaurant -->
                <div id="restaurant-section" class="settings-section active">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-store"></i>
                        </div>
                        <div class="section-title">
                            <h2><?php echo t('restaurant_information', 'Informations du Restaurant'); ?></h2>
                            <p><?php echo t('restaurant_info_desc', 'Gérez les informations de base de votre restaurant'); ?></p>
                        </div>
                    </div>
                    
                    <form id="restaurantForm">
                        <div class="settings-group">
                            <h3>
                                <i class="fas fa-info-circle"></i>
                                <?php echo t('basic_information', 'Informations de base'); ?>
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="restaurant_name">
                                        <i class="fas fa-store"></i>
                                        <?php echo t('restaurant_name', 'Nom du restaurant'); ?> *
                                    </label>
                                    <input type="text" id="restaurant_name" name="name" 
                                           value="<?php echo escape($restaurant['name']); ?>" 
                                           placeholder="<?php echo t('enter_restaurant_name', 'Entrez le nom du restaurant'); ?>" 
                                           required>
                                </div>
                                <div class="form-group">
                                    <label for="restaurant_email">
                                        <i class="fas fa-envelope"></i>
                                        <?php echo t('email_address', 'Adresse email'); ?> *
                                    </label>
                                    <input type="email" id="restaurant_email" name="email" 
                                           value="<?php echo escape($restaurant['email']); ?>" 
                                           placeholder="<?php echo t('enter_email', 'Entrez votre email'); ?>" 
                                           required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="restaurant_phone">
                                        <i class="fas fa-phone"></i>
                                        <?php echo t('phone_number', 'Numéro de téléphone'); ?>
                                    </label>
                                    <input type="tel" id="restaurant_phone" name="phone" 
                                           value="<?php echo escape($restaurant['phone']); ?>" 
                                           placeholder="<?php echo t('enter_phone', 'Entrez votre numéro'); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="restaurant_address">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo t('address', 'Adresse'); ?>
                                    </label>
                                    <input type="text" id="restaurant_address" name="address" 
                                           value="<?php echo escape($restaurant['address']); ?>" 
                                           placeholder="<?php echo t('enter_address', 'Entrez votre adresse'); ?>">
                                </div>
                            </div>
                        
                            <div class="form-row">
                                <div class="form-group" style="grid-column: 1 / -1;">
                                    <label for="restaurant_description">
                                        <i class="fas fa-align-left"></i>
                                        <?php echo t('description', 'Description'); ?>
                                    </label>
                                    <textarea id="restaurant_description" name="description" 
                                              placeholder="<?php echo t('describe_restaurant', 'Décrivez votre restaurant...'); ?>"><?php echo escape($restaurant['description'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline" onclick="resetForm('restaurantForm')">
                                    <i class="fas fa-undo"></i>
                                    <?php echo t('cancel', 'Annuler'); ?>
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    <?php echo t('save', 'Enregistrer'); ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Section Menu -->
                <div id="menu-section" class="settings-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div class="section-title">
                            <h2><?php echo t('menu_settings', 'Paramètres du Menu'); ?></h2>
                            <p><?php echo t('menu_settings_desc', 'Configurez les paramètres de votre menu et tarification'); ?></p>
                        </div>
                    </div>
                    
                    <form id="menuForm">
                        <div class="settings-group">
                            <h3>
                                <i class="fas fa-coins"></i>
                                <?php echo t('pricing_settings', 'Paramètres de tarification'); ?>
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="currency">
                                        <i class="fas fa-money-bill"></i>
                                        <?php echo t('currency', 'Devise'); ?>
                                    </label>
                                    <select id="currency" name="currency">
                                        <option value="FCFA" <?php echo ($restaurant['default_currency'] ?? 'FCFA') === 'FCFA' ? 'selected' : ''; ?>>FCFA</option>
                                        <option value="EUR" <?php echo ($restaurant['default_currency'] ?? '') === 'EUR' ? 'selected' : ''; ?>>EUR (€)</option>
                                        <option value="USD" <?php echo ($restaurant['default_currency'] ?? '') === 'USD' ? 'selected' : ''; ?>>USD ($)</option>
                                        <option value="MAD" <?php echo ($restaurant['default_currency'] ?? '') === 'MAD' ? 'selected' : ''; ?>>MAD (DH)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="tax_rate">
                                        <i class="fas fa-percentage"></i>
                                        <?php echo t('tax_rate', 'Taux de TVA'); ?> (%)
                                    </label>
                                    <input type="number" id="tax_rate" name="tax_rate" 
                                           value="<?php echo escape($restaurant['tax_rate'] ?? 0); ?>" 
                                           min="0" max="100" step="0.01" 
                                           placeholder="0.00">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="service_charge">
                                        <i class="fas fa-hand-holding-usd"></i>
                                        <?php echo t('service_charge', 'Frais de service'); ?> (%)
                                    </label>
                                    <input type="number" id="service_charge" name="service_charge" 
                                           value="<?php echo escape($restaurant['service_charge'] ?? 0); ?>" 
                                           min="0" max="100" step="0.01" 
                                           placeholder="0.00">
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-group">
                            <h3>
                                <i class="fas fa-eye"></i>
                                <?php echo t('visibility_settings', 'Paramètres de visibilité'); ?>
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="menu_visible" 
                                               <?php echo ($restaurant['menu_visible'] ?? 1) ? 'checked' : ''; ?>>
                                        <i class="fas fa-globe"></i>
                                        <?php echo t('menu_public_visible', 'Menu visible au public'); ?>
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="online_ordering" 
                                               <?php echo ($restaurant['online_ordering'] ?? 1) ? 'checked' : ''; ?>>
                                        <i class="fas fa-shopping-cart"></i>
                                        <?php echo t('allow_online_ordering', 'Autoriser les commandes en ligne'); ?>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline" onclick="resetForm('menuForm')">
                                <i class="fas fa-undo"></i>
                                <?php echo t('cancel', 'Annuler'); ?>
                            </button>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i>
                                <?php echo t('save_settings', 'Enregistrer les paramètres'); ?>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Section Langue -->
                <div id="language-section" class="settings-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-globe"></i>
                        </div>
                        <div class="section-title">
                            <h2><?php echo t('language_settings', 'Paramètres de langue'); ?></h2>
                            <p><?php echo t('language_settings_desc', 'Configurez la langue de votre interface et de votre menu'); ?></p>
                        </div>
                    </div>
                    
                    <form id="languageForm">
                        <div class="settings-group">
                            <h3>
                                <i class="fas fa-language"></i>
                                <?php echo t('interface_language', 'Langue de l\'interface'); ?>
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="default_language">
                                        <i class="fas fa-flag"></i>
                                        <?php echo t('default_language', 'Langue par défaut'); ?>
                                    </label>
                                    <select id="default_language" name="default_language">
                                        <option value="fr" <?php echo ($restaurant['default_language'] ?? 'fr') === 'fr' ? 'selected' : ''; ?>>
                                            🇫🇷 Français
                                        </option>
                                        <option value="en" <?php echo ($restaurant['default_language'] ?? '') === 'en' ? 'selected' : ''; ?>>
                                            🇬🇧 English
                                        </option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <div class="language-selector">
                                        <div class="language-toggle" onclick="toggleLanguageDropdown()">
                                            <i class="fas fa-globe"></i>
                                            <span><?php echo getCurrentLanguage() === 'fr' ? 'Français' : 'English'; ?></span>
                                            <i class="fas fa-chevron-down"></i>
                                        </div>
                                        <div class="language-dropdown" id="languageDropdown">
                                            <a href="?lang=fr" class="language-option <?php echo getCurrentLanguage() === 'fr' ? 'active' : ''; ?>">
                                                🇫🇷 Français
                                            </a>
                                            <a href="?lang=en" class="language-option <?php echo getCurrentLanguage() === 'en' ? 'active' : ''; ?>">
                                                🇬🇧 English
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-group">
                            <h3>
                                <i class="fas fa-book"></i>
                                <?php echo t('menu_language', 'Langue du menu'); ?>
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="multilingual_menu" 
                                               <?php echo ($restaurant['multilingual_menu'] ?? 1) ? 'checked' : ''; ?>>
                                        <i class="fas fa-globe-americas"></i>
                                        <?php echo t('enable_multilingual_menu', 'Activer le menu multilingue'); ?>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline" onclick="resetForm('languageForm')">
                                <i class="fas fa-undo"></i>
                                <?php echo t('cancel', 'Annuler'); ?>
                            </button>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i>
                                <?php echo t('save_language_settings', 'Enregistrer les paramètres de langue'); ?>
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Section Notifications -->
                <div id="notifications-section" class="settings-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <div class="section-title">
                            <h2><?php echo t('notification_settings', 'Paramètres de notification'); ?></h2>
                            <p><?php echo t('notification_settings_desc', 'Configurez vos préférences de notification'); ?></p>
                        </div>
                    </div>
                    
                    <form id="notificationsForm">
                        <div class="settings-group">
                            <h3>
                                <i class="fas fa-envelope"></i>
                                <?php echo t('email_notifications', 'Notifications par email'); ?>
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="email_new_orders" checked>
                                        <i class="fas fa-shopping-bag"></i>
                                        <?php echo t('notify_new_orders', 'Nouvelles commandes'); ?>
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="email_menu_updates" checked>
                                        <i class="fas fa-utensils"></i>
                                        <?php echo t('notify_menu_updates', 'Mises à jour du menu'); ?>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="email_system_alerts" checked>
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <?php echo t('notify_system_alerts', 'Alertes système'); ?>
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="email_promotions">
                                        <i class="fas fa-bullhorn"></i>
                                        <?php echo t('notify_promotions', 'Promotions et actualités'); ?>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-group">
                            <h3>
                                <i class="fas fa-mobile-alt"></i>
                                <?php echo t('push_notifications', 'Notifications push'); ?>
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="push_new_orders" checked>
                                        <i class="fas fa-bell"></i>
                                        <?php echo t('push_new_orders', 'Nouvelles commandes'); ?>
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="push_urgent_alerts" checked>
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?php echo t('push_urgent_alerts', 'Alertes urgentes'); ?>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline" onclick="resetForm('notificationsForm')">
                                <i class="fas fa-undo"></i>
                                <?php echo t('cancel', 'Annuler'); ?>
                            </button>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i>
                                <?php echo t('save_notification_settings', 'Enregistrer les paramètres'); ?>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Section Sécurité -->
                <div id="security-section" class="settings-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="section-title">
                            <h2><?php echo t('security_settings', 'Paramètres de sécurité'); ?></h2>
                            <p><?php echo t('security_settings_desc', 'Gérez la sécurité de votre compte'); ?></p>
                        </div>
                    </div>
                    
                    <form id="passwordForm">
                        <div class="settings-group">
                            <h3>
                                <i class="fas fa-key"></i>
                                <?php echo t('change_password', 'Changer le mot de passe'); ?>
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="current_password">
                                        <i class="fas fa-lock"></i>
                                        <?php echo t('current_password', 'Mot de passe actuel'); ?> *
                                    </label>
                                    <input type="password" id="current_password" name="current_password" 
                                           placeholder="<?php echo t('enter_current_password', 'Entrez votre mot de passe actuel'); ?>" 
                                           required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="new_password">
                                        <i class="fas fa-key"></i>
                                        <?php echo t('new_password', 'Nouveau mot de passe'); ?> *
                                    </label>
                                    <input type="password" id="new_password" name="new_password" 
                                           placeholder="<?php echo t('enter_new_password', 'Entrez le nouveau mot de passe'); ?>" 
                                           required>
                                </div>
                                <div class="form-group">
                                    <label for="confirm_password">
                                        <i class="fas fa-check-circle"></i>
                                        <?php echo t('confirm_password', 'Confirmer le mot de passe'); ?> *
                                    </label>
                                    <input type="password" id="confirm_password" name="confirm_password" 
                                           placeholder="<?php echo t('confirm_new_password', 'Confirmez le nouveau mot de passe'); ?>" 
                                           required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-group">
                            <h3>
                                <i class="fas fa-user-shield"></i>
                                <?php echo t('account_security', 'Sécurité du compte'); ?>
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="two_factor_auth">
                                        <i class="fas fa-mobile-alt"></i>
                                        <?php echo t('enable_2fa', 'Activer l\'authentification à deux facteurs'); ?>
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="login_notifications" checked>
                                        <i class="fas fa-sign-in-alt"></i>
                                        <?php echo t('login_notifications', 'Notifications de connexion'); ?>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline" onclick="resetForm('passwordForm')">
                                <i class="fas fa-undo"></i>
                                <?php echo t('cancel', 'Annuler'); ?>
                            </button>
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-key"></i>
                                <?php echo t('change_password', 'Changer le mot de passe'); ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Navigation entre sections moderne
        function showSection(sectionName) {
            // Masquer toutes les sections avec animation
            document.querySelectorAll('.settings-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Désactiver tous les onglets
            document.querySelectorAll('.settings-nav-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Afficher la section sélectionnée avec délai pour l'animation
            setTimeout(() => {
                const targetSection = document.getElementById(sectionName + '-section');
                if (targetSection) {
                    targetSection.classList.add('active');
                }
            }, 50);
            
            // Activer l'onglet correspondant
            if (event && event.target) {
                event.target.closest('.settings-nav-item').classList.add('active');
            }
        }
        
        // Sélecteur de langue
        function toggleLanguageDropdown() {
            const dropdown = document.getElementById('languageDropdown');
            dropdown.classList.toggle('active');
        }
        
        // Fermer le dropdown si on clique ailleurs
        document.addEventListener('click', function(e) {
            const languageSelector = document.querySelector('.language-selector');
            if (languageSelector && !languageSelector.contains(e.target)) {
                document.getElementById('languageDropdown').classList.remove('active');
            }
        });

        // Gestion du formulaire restaurant
        document.getElementById('restaurantForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo t("saving", "Enregistrement..."); ?>';
            submitBtn.disabled = true;
            
            const formData = new FormData(this);
            formData.append('action', 'update_restaurant_info');
            
            fetch('settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message || '<?php echo t("restaurant_info_updated", "Informations mises à jour"); ?>', 'success');
                    // Mettre à jour le nom dans l'en-tête si nécessaire
                    const newName = document.getElementById('restaurant_name').value;
                    const userNameEl = document.querySelector('.user-name');
                    if (userNameEl) {
                        userNameEl.textContent = newName;
                    }
                } else {
                    showNotification(data.message || '<?php echo t("error_occurred", "Une erreur est survenue"); ?>', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('<?php echo t("communication_error", "Erreur de communication"); ?>', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });

        // Gestion du formulaire menu
        document.getElementById('menuForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo t("saving", "Enregistrement..."); ?>';
            submitBtn.disabled = true;
            
            const formData = new FormData(this);
            formData.append('action', 'update_menu_settings');
            
            fetch('settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message || '<?php echo t("menu_settings_updated", "Paramètres du menu mis à jour"); ?>', 'success');
                } else {
                    showNotification(data.message || '<?php echo t("error_occurred", "Une erreur est survenue"); ?>', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('<?php echo t("communication_error", "Erreur de communication"); ?>', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        // Gestion du formulaire langue
        document.getElementById('languageForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo t("saving", "Enregistrement..."); ?>';
            submitBtn.disabled = true;
            
            const formData = new FormData(this);
            formData.append('action', 'update_language_settings');
            
            fetch('settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message || '<?php echo t("language_settings_updated", "Paramètres de langue mis à jour"); ?>', 'success');
                    // Recharger la page pour appliquer les changements de langue
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showNotification(data.message || '<?php echo t("error_occurred", "Une erreur est survenue"); ?>', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('<?php echo t("communication_error", "Erreur de communication"); ?>', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        // Gestion du formulaire notifications
        document.getElementById('notificationsForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo t("saving", "Enregistrement..."); ?>';
            submitBtn.disabled = true;
            
            const formData = new FormData(this);
            formData.append('action', 'update_notification_settings');
            
            fetch('settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message || '<?php echo t("notification_settings_updated", "Paramètres de notification mis à jour"); ?>', 'success');
                } else {
                    showNotification(data.message || '<?php echo t("error_occurred", "Une erreur est survenue"); ?>', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('<?php echo t("communication_error", "Erreur de communication"); ?>', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });

        // Gestion du formulaire mot de passe
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            // Validation côté client
            if (newPassword !== confirmPassword) {
                showNotification('<?php echo t("passwords_dont_match", "Les mots de passe ne correspondent pas"); ?>', 'error');
                return;
            }
            
            if (newPassword.length < 6) {
                showNotification('<?php echo t("password_min_length", "Le mot de passe doit contenir au moins 6 caractères"); ?>', 'error');
                return;
            }
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo t("changing_password", "Changement..."); ?>';
            submitBtn.disabled = true;
            
            const formData = new FormData(this);
            formData.append('action', 'change_password');
            
            fetch('settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message || '<?php echo t("password_changed", "Mot de passe changé avec succès"); ?>', 'success');
                    this.reset();
                } else {
                    showNotification(data.message || '<?php echo t("error_occurred", "Une erreur est survenue"); ?>', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('<?php echo t("communication_error", "Erreur de communication"); ?>', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });

        
        // Fonction pour réinitialiser un formulaire
        function resetForm(formId) {
            const form = document.getElementById(formId);
            if (form) {
                form.reset();
                showNotification('<?php echo t("form_reset", "Formulaire réinitialisé"); ?>', 'info');
            }
        }
        
        // Fonction pour afficher les notifications modernes
        function showNotification(message, type = 'info') {
            // Supprimer les notifications existantes
            document.querySelectorAll('.notification').forEach(n => n.remove());
            
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${
                    type === 'success' ? 'check-circle' : 
                    type === 'error' ? 'exclamation-triangle' : 
                    type === 'warning' ? 'exclamation-circle' : 'info-circle'
                }"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.remove()" style="background:none;border:none;color:inherit;margin-left:auto;cursor:pointer;">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            notification.style.display = 'flex';
            notification.style.alignItems = 'center';
            notification.style.gap = '0.5rem';
            
            document.body.appendChild(notification);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.style.animation = 'slideOut 0.3s ease forwards';
                    setTimeout(() => notification.remove(), 300);
                }
            }, 5000);
        }
        
        // Animation de sortie pour les notifications
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideOut {
                to {
                    transform: translateX(100%) scale(0.8);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
        
        // Initialisation au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            // Afficher la première section par défaut
            const firstNavItem = document.querySelector('.settings-nav-item');
            if (firstNavItem) {
                firstNavItem.classList.add('active');
            }
            
            const firstSection = document.querySelector('.settings-section');
            if (firstSection) {
                firstSection.classList.add('active');
            }
            
            // Gestion des paramètres de langue depuis l'URL
            const urlParams = new URLSearchParams(window.location.search);
            const lang = urlParams.get('lang');
            if (lang) {
                // Mettre à jour la session et recharger sans le paramètre
                fetch('settings.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=change_language&language=${lang}`
                })
                .then(() => {
                    // Supprimer le paramètre de l'URL
                    const newUrl = window.location.pathname;
                    window.history.replaceState({}, document.title, newUrl);
                    window.location.reload();
                });
            }
        });
    </script>
</body>
</html>
