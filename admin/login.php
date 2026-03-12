<?php
/**
 * Page de connexion pour les restaurateurs - MiamMenu v2.0
 * Version française simplifiée
 */

// Configuration et sécurité
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

// La session est déjà démarrée dans config.php

// Redirection si déjà connecté
if (isset($_SESSION['restaurant_id'])) {
    header('Location: index.php');
    exit;
}

// Initialisation des variables
$email = '';
$error_message = '';
$success_message = '';
$login_attempts = 0;

// Récupération des messages de session
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validation des données
    if (empty($email)) {
        $error_message = 'L\'adresse email est requise.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'L\'adresse email n\'est pas valide.';
    } elseif (empty($password)) {
        $error_message = 'Le mot de passe est requis.';
    } else {
        // Vérification du blocage de connexion
        if (function_exists('is_login_blocked') && is_login_blocked($email)) {
            $error_message = 'Trop de tentatives de connexion. Veuillez patienter.';
        } else {
            // Tentative de connexion
            $login_result = login_restaurant($email, $password);
            
            if ($login_result && $login_result['success']) {
                // Connexion réussie - redirection
                header('Location: index.php');
                exit;
            } else {
                $error_message = isset($login_result['error']) ? $login_result['error'] : 'Email ou mot de passe incorrect.';
            }
        }
    }
}

// Génération du titre de page
$page_title = 'Connexion Restaurateur - MiamMenu';
$page_description = 'Connectez-vous à votre espace de gestion MiamMenu pour gérer votre menu numérique.';

// Génération du token CSRF simple
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    
    <!-- Titre et description -->
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    
    <!-- Favicon et icônes -->
    <link rel="icon" type="image/x-icon" href="<?php echo asset_url('images/favicon.ico'); ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo asset_url('images/apple-touch-icon.png'); ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo asset_url('images/favicon-32x32.png'); ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo asset_url('images/favicon-16x16.png'); ?>">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" 
          integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" 
          crossorigin="anonymous" referrerpolicy="no-referrer">
    
    <!-- Styles CSS -->
    <link rel="stylesheet" href="../css/auth.css">
    
    <!-- Meta tags SEO et réseaux sociaux -->
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#667eea">
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="../images/og-image.png">
</head>
<body>
    <!-- Version française uniquement -->
    <div class="language-info">
        <i class="fas fa-globe" aria-hidden="true"></i>
        <span>Français</span>
    </div>

    <!-- Container principal -->
    <main class="auth-container" role="main">
        <!-- En-tête avec logo -->
        <header class="auth-header">
            <div class="auth-logo">
                <h1>
                    <i class="fas fa-utensils" aria-hidden="true"></i>
                    MiamMenu
                </h1>
            </div>
            <p class="auth-tagline">
                Votre solution de menu numérique intelligent
            </p>
        </header>

        <!-- Carte de connexion -->
        <section class="auth-card" role="form" aria-labelledby="login-title">
            <header class="auth-card-header">
                <h2 id="login-title">Connexion Restaurateur</h2>
                <p>Accédez à votre espace de gestion</p>
            </header>
            
            <div class="auth-card-body">
                <!-- Messages d'alerte -->
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger" role="alert" aria-live="assertive">
                        <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success" role="alert" aria-live="polite">
                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Formulaire de connexion -->
                <form method="POST" action="" class="auth-form" novalidate autocomplete="on">
                    <!-- Token CSRF -->
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    
                    <!-- Champ email -->
                    <div class="form-group">
                        <label for="email" class="form-label">
                            Adresse email
                            <span class="required" aria-label="Champ obligatoire">*</span>
                        </label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-input" 
                            value="<?php echo htmlspecialchars($email); ?>"
                            placeholder="votre@email.com"
                            required
                            autocomplete="email"
                            autofocus
                            aria-describedby="email-help"
                        >
                        <small id="email-help" class="form-help">
                            Utilisez l'adresse email de votre restaurant
                        </small>
                    </div>
                    
                    <!-- Champ mot de passe -->
                    <div class="form-group">
                        <label for="password" class="form-label">
                            Mot de passe
                            <span class="required" aria-label="Champ obligatoire">*</span>
                        </label>
                        <div class="password-input-container">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                class="form-input" 
                                placeholder="Votre mot de passe" 
                                required
                                autocomplete="current-password"
                                data-min-length="6"
                                aria-describedby="password-help"
                            >
                            <button type="button" class="password-toggle" 
                                    aria-label="Afficher/masquer le mot de passe">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <small id="password-help" class="form-help">
                            Minimum 6 caractères
                        </small>
                    </div>
                    
                    <!-- Options du formulaire -->
                    <div class="form-options">
                        <div class="form-check">
                            <input type="checkbox" id="remember" name="remember" class="form-check-input">
                            <label for="remember" class="form-check-label">
                                Se souvenir de moi
                            </label>
                        </div>
                        
                        <a href="forgot-password.php" class="forgot-password-link">
                            Mot de passe oublié ?
                        </a>
                    </div>
                    
                    <!-- Bouton de connexion -->
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-sign-in-alt" aria-hidden="true"></i>
                        Se connecter
                    </button>
                </form>
            </div>
            
            <!-- Pied de la carte -->
            <footer class="auth-card-footer">
                <p>
                    Pas encore de compte ?
                    <a href="register.php" class="auth-link">
                        Créer un compte
                    </a>
                </p>
            </footer>
        </section>

        <!-- Informations supplémentaires -->
        <aside class="auth-info" role="complementary">
            <div class="auth-features">
                <h3>Pourquoi choisir MiamMenu ?</h3>
                <ul class="features-list">
                    <li>Menu numérique moderne et interactif</li>
                    <li>QR Code personnalisé pour vos tables</li>
                    <li>Support multilingue automatique</li>
                    <li>Statistiques et analyses en temps réel</li>
                    <li>Gestion simple et intuitive</li>
                </ul>
            </div>
            
            <!-- Compte démo -->
            <div class="demo-info">
                <h4>Compte de démonstration</h4>
                <p>Testez notre plateforme avec le compte démo :</p>
                <div class="demo-credentials">
                    <div class="demo-field">
                        <strong>Email:</strong> 
                        <code>demo@miammenu.com</code>
                    </div>
                    <div class="demo-field">
                        <strong>Mot de passe:</strong> 
                        <code>demo123</code>
                    </div>
                </div>
            </div>
        </aside>
    </main>
    
    <!-- Scripts JavaScript -->
    <script src="../js/auth.js" defer></script>
</body>
</html>
