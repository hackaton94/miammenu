<?php
/**
 * Dashboard simple pour les restaurateurs
 * Version simplifiée pour éviter les erreurs
 */

// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['restaurant_id'])) {
    // Rediriger vers la page de connexion
    header('Location: login.php');
    exit();
}

$restaurant_name = $_SESSION['restaurant_name'] ?? 'Restaurant';
$restaurant_id = $_SESSION['restaurant_id'];

// Inclure la configuration de base
try {
    require_once '../config/config.php';
    $config_loaded = true;
} catch (Exception $e) {
    $config_loaded = false;
    $error_message = "Erreur de configuration: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo escape($restaurant_name); ?></title>
    <link rel="stylesheet" href="<?php echo asset_url('css/variables.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/components.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/admin.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .dashboard-container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        .welcome-section { background: white; padding: 2rem; border-radius: 8px; margin-bottom: 2rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .quick-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
        .action-card { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; }
        .action-card i { font-size: 2rem; color: #3b82f6; margin-bottom: 1rem; }
        .action-card h3 { margin: 0 0 0.5rem 0; color: #1f2937; }
        .action-card p { color: #6b7280; margin-bottom: 1rem; }
        .btn { display: inline-block; padding: 0.75rem 1.5rem; background: #3b82f6; color: white; text-decoration: none; border-radius: 6px; border: none; cursor: pointer; }
        .btn:hover { background: #2563eb; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; }
        .stat-number { font-size: 2rem; font-weight: bold; color: #3b82f6; }
        .stat-label { color: #6b7280; margin-top: 0.5rem; }
        .error-message { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 1rem; border-radius: 6px; margin-bottom: 1rem; }
        .header { background: #1f2937; color: white; padding: 1rem 0; }
        .header-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; padding: 0 2rem; }
        .header-title { margin: 0; }
        .nav-links { display: flex; gap: 1rem; }
        .nav-links a { color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 4px; }
        .nav-links a:hover { background: rgba(255,255,255,0.1); }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <h1 class="header-title">
                <i class="fas fa-utensils"></i>
                MiamMenu Dashboard
            </h1>
            <nav class="nav-links">
                <a href="menu.php"><i class="fas fa-utensils"></i> Menu</a>
                <a href="orders.php"><i class="fas fa-shopping-cart"></i> Commandes</a>
                <a href="qrcode.php"><i class="fas fa-qrcode"></i> QR Code</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </nav>
        </div>
    </header>

    <main class="dashboard-container">
        <!-- Message d'erreur si configuration non chargée -->
        <?php if (!$config_loaded): ?>
            <div class="error-message">
                <strong>⚠️ Problème de configuration détecté</strong><br>
                <?php echo escape($error_message); ?><br>
                <a href="diagnostic.php">🔍 Lancer le diagnostic</a>
            </div>
        <?php endif; ?>

        <!-- Section de bienvenue -->
        <div class="welcome-section">
            <h2>👋 Bienvenue, <?php echo escape($restaurant_name); ?>!</h2>
            <p>Gérez votre restaurant facilement avec MiamMenu. Voici vos actions rapides :</p>
        </div>

        <!-- Statistiques rapides -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number">0</div>
                <div class="stat-label">Commandes aujourd'hui</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">0€</div>
                <div class="stat-label">Chiffre d'affaires</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">0</div>
                <div class="stat-label">Plats au menu</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">0</div>
                <div class="stat-label">Tables servies</div>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="quick-actions">
            <div class="action-card">
                <i class="fas fa-utensils"></i>
                <h3>Gérer le Menu</h3>
                <p>Ajoutez, modifiez ou supprimez vos plats et catégories</p>
                <a href="menu.php" class="btn">
                    <i class="fas fa-arrow-right"></i>
                    Accéder au menu
                </a>
            </div>

            <div class="action-card">
                <i class="fas fa-shopping-cart"></i>
                <h3>Commandes</h3>
                <p>Consultez et gérez les commandes en temps réel</p>
                <a href="orders.php" class="btn">
                    <i class="fas fa-arrow-right"></i>
                    Voir les commandes
                </a>
            </div>

            <div class="action-card">
                <i class="fas fa-qrcode"></i>
                <h3>QR Code</h3>
                <p>Générez et téléchargez votre QR code menu</p>
                <a href="qrcode.php" class="btn">
                    <i class="fas fa-arrow-right"></i>
                    Générer QR Code
                </a>
            </div>

            <div class="action-card">
                <i class="fas fa-cog"></i>
                <h3>Paramètres</h3>
                <p>Configurez votre restaurant et vos préférences</p>
                <a href="settings.php" class="btn">
                    <i class="fas fa-arrow-right"></i>
                    Paramètres
                </a>
            </div>
        </div>

        <!-- Informations système -->
        <div class="welcome-section">
            <h3>🔧 Informations système</h3>
            <p><strong>Restaurant ID:</strong> <?php echo $restaurant_id; ?></p>
            <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
            <p><strong>Configuration:</strong> <?php echo $config_loaded ? '✅ Chargée' : '❌ Erreur'; ?></p>
            
            <div style="margin-top: 1rem;">
                <a href="diagnostic.php" class="btn" style="background: #6b7280;">
                    <i class="fas fa-stethoscope"></i>
                    Diagnostic complet
                </a>
            </div>
        </div>

        <!-- Instructions de première utilisation -->
        <div class="welcome-section">
            <h3>🚀 Premiers pas</h3>
            <ol>
                <li><strong>Créez votre menu</strong> : Ajoutez des catégories et des plats</li>
                <li><strong>Générez votre QR code</strong> : Pour que vos clients accèdent au menu</li>
                <li><strong>Testez une commande</strong> : Vérifiez que tout fonctionne</li>
                <li><strong>Imprimez vos QR codes</strong> : Placez-les sur vos tables</li>
            </ol>
        </div>
    </main>

    <script>
        // Fonction pour actualiser les statistiques (placeholder)
        function refreshStats() {
            console.log('Actualisation des statistiques...');
            // TODO: Implémenter via AJAX
        }

        // Actualiser automatiquement toutes les 30 secondes
        setInterval(refreshStats, 30000);
    </script>
</body>
</html>
