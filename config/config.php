<?php
/**
 * Configuration générale de l'application MiamMenu
 * 
 * Ce fichier contient toutes les constantes et paramètres globaux
 * de l'application. Modifiez ces valeurs selon vos besoins.
 * 
 * @version 1.0
 * @author MiamMenu Team
 */

// Configurer la session avant de la démarrer
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
    session_start();
}

// =====================================================
// CONFIGURATION GÉNÉRALE
// =====================================================

// Mode développement (mettre à false en production)
define('DEVELOPMENT_MODE', true);

// Configuration des erreurs selon le mode
if (DEVELOPMENT_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
}

// Timezone par défaut
date_default_timezone_set('Africa/Abidjan');

// =====================================================
// CHEMINS ET URLS
// =====================================================

// Chemin racine du projet
define('ROOT_PATH', dirname(dirname(__FILE__)));

// URL de base de l'application (à modifier selon votre configuration)
define('BASE_URL', 'http://localhost/MiamMenu');

// Chemins des dossiers
define('ADMIN_PATH', ROOT_PATH . '/admin');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('API_PATH', ROOT_PATH . '/api');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('UPLOADS_PATH', ROOT_PATH . '/assets/uploads');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('CONFIG_PATH', ROOT_PATH . '/config');

// URLs des dossiers
define('ADMIN_URL', BASE_URL . '/admin');
define('PUBLIC_URL', BASE_URL . '/public');
define('API_URL', BASE_URL . '/api');
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOADS_URL', BASE_URL . '/assets/uploads');

// =====================================================
// CONFIGURATION DE SÉCURITÉ
// =====================================================

// Clé secrète pour le chiffrement (CHANGEZ CETTE VALEUR EN PRODUCTION)
define('SECRET_KEY', 'MiamMenu_Secret_Key_2025_Change_In_Production');

// Durée de vie des sessions (en secondes) - 24 heures par défaut
define('SESSION_LIFETIME', 24 * 60 * 60);

// Nombre maximum de tentatives de connexion
define('MAX_LOGIN_ATTEMPTS', 5);

// Durée de blocage après échec de connexion (en minutes)
define('LOGIN_BLOCK_DURATION', 15);

// =====================================================
// CONFIGURATION DES UPLOADS
// =====================================================

// Taille maximale des fichiers uploadés (en octets) - 5MB par défaut
define('MAX_FILE_SIZE', 5 * 1024 * 1024);

// Extensions autorisées pour les images
define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Extensions autorisées pour les vidéos
define('ALLOWED_VIDEO_EXTENSIONS', ['mp4', 'webm', 'ogg']);

// Dimensions maximales des images
define('MAX_IMAGE_WIDTH', 1920);
define('MAX_IMAGE_HEIGHT', 1080);

// =====================================================
// CONFIGURATION DE L'APPLICATION
// =====================================================

// Nom de l'application
define('APP_NAME', 'MiamMenu');

// Version de l'application
define('APP_VERSION', '1.0.0');

// Langues supportées
define('SUPPORTED_LANGUAGES', ['fr', 'en']);

// Langue par défaut
define('DEFAULT_LANGUAGE', 'fr');

// Devise par défaut
define('DEFAULT_CURRENCY', 'XOF');

// Symbole de la devise
define('DEFAULT_CURRENCY_SYMBOL', 'FCFA');

// Taux de TVA par défaut (en pourcentage)
define('DEFAULT_TAX_RATE', 18.0);

// =====================================================
// CONFIGURATION DES NOTIFICATIONS
// =====================================================

// Activation des notifications par email
define('EMAIL_NOTIFICATIONS_ENABLED', false);

// Configuration email (si activée)
define('SMTP_HOST', 'localhost');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('FROM_EMAIL', 'noreply@miammenu.com');
define('FROM_NAME', 'MiamMenu');

// =====================================================
// CONFIGURATION DES QR CODES
// =====================================================

// Taille des QR codes générés (en pixels)
define('QR_CODE_SIZE', 300);

// Marge autour du QR code
define('QR_CODE_MARGIN', 2);

// =====================================================
// MESSAGES ET TEXTES
// =====================================================

// Messages d'erreur par défaut
define('ERROR_MESSAGES', [
    'login_failed' => 'Email ou mot de passe incorrect.',
    'access_denied' => 'Accès refusé. Veuillez vous connecter.',
    'invalid_token' => 'Token invalide ou expiré.',
    'file_too_large' => 'Le fichier est trop volumineux.',
    'invalid_file_type' => 'Type de fichier non autorisé.',
    'upload_failed' => 'Erreur lors de l\'upload du fichier.',
    'database_error' => 'Erreur de base de données.',
    'validation_error' => 'Données invalides.',
    'not_found' => 'Ressource non trouvée.',
    'server_error' => 'Erreur serveur interne.'
]);

// Messages de succès par défaut
define('SUCCESS_MESSAGES', [
    'login_success' => 'Connexion réussie.',
    'logout_success' => 'Déconnexion réussie.',
    'registration_success' => 'Inscription réussie.',
    'update_success' => 'Mise à jour réussie.',
    'delete_success' => 'Suppression réussie.',
    'upload_success' => 'Fichier uploadé avec succès.',
    'order_placed' => 'Commande passée avec succès.'
]);

// =====================================================
// FONCTIONS UTILITAIRES
// =====================================================

/**
 * Générer une URL complète
 * 
 * @param string $path Chemin relatif
 * @return string URL complète
 */
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Générer l'URL d'un asset (CSS, JS, images)
 */
function asset_url($path) {
    return BASE_URL . '/assets/' . ltrim($path, '/');
}

/**
 * Alias pour asset_url() pour compatibilité
 */
function asset($path) {
    return asset_url($path);
}

// Fonction display_flash_messages() déplacée vers superadmin/config.php
// pour éviter les conflits de déclaration

/**
 * Générer une URL pour les uploads
 * 
 * @param string $path Chemin vers le fichier uploadé
 * @return string URL complète du fichier
 */
function upload_url($path) {
    return UPLOADS_URL . '/' . ltrim($path, '/');
}

/**
 * Rediriger vers une URL
 * 
 * @param string $url URL de redirection
 * @param int $code Code de statut HTTP
 */
function redirect($url, $code = 302) {
    if (!headers_sent()) {
        header("Location: $url", true, $code);
        exit();
    }
}

/**
 * Échapper les données pour l'affichage HTML
 */
function escape($data) {
    if ($data === null || $data === '') {
        return '';
    }
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

/**
 * Générer un token CSRF (si pas déjà défini)
 */
if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

/**
 * Vérifier un token CSRF (si pas déjà défini)
 */
if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

/**
 * Afficher les messages flash (si pas déjà défini)
 */
if (!function_exists('display_flash_messages')) {
    function display_flash_messages() {
        if (isset($_SESSION['flash_messages']) && !empty($_SESSION['flash_messages'])) {
            foreach ($_SESSION['flash_messages'] as $type => $messages) {
                foreach ($messages as $message) {
                    $alertClass = '';
                    $icon = '';
                    
                    switch ($type) {
                        case 'success':
                            $alertClass = 'alert-success';
                            $icon = 'fas fa-check-circle';
                            break;
                        case 'error':
                            $alertClass = 'alert-danger';
                            $icon = 'fas fa-exclamation-circle';
                            break;
                        case 'warning':
                            $alertClass = 'alert-warning';
                            $icon = 'fas fa-exclamation-triangle';
                            break;
                        case 'info':
                            $alertClass = 'alert-info';
                            $icon = 'fas fa-info-circle';
                            break;
                        default:
                            $alertClass = 'alert-info';
                            $icon = 'fas fa-info-circle';
                    }
                    
                    echo '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">';
                    echo '<i class="' . $icon . '"></i> ';
                    echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
                    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                    echo '</div>';
                }
            }
            
            // Nettoyer les messages après affichage
            unset($_SESSION['flash_messages']);
        }
    }
}

/**
 * Générer un identifiant unique
 * 
 * @param int $length Longueur de l'identifiant
 * @return string Identifiant unique
 */
function generate_unique_id($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $id = '';
    for ($i = 0; $i < $length; $i++) {
        $id .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $id;
}

/**
 * Formater un prix avec la devise
 * 
 * @param float $price Prix à formater
 * @param string $currency Devise (optionnel)
 * @return string Prix formaté
 */
function format_price($price, $currency = DEFAULT_CURRENCY_SYMBOL) {
    // Gérer les valeurs null pour éviter les avertissements de dépréciation
    if ($price === null || $price === '') {
        $price = 0;
    }
    return number_format((float)$price, 0, ',', ' ') . ' ' . $currency;
}

/**
 * Logger une erreur
 * 
 * @param string $message Message d'erreur
 * @param string $file Fichier où l'erreur s'est produite
 * @param int $line Ligne où l'erreur s'est produite
 */
function log_error($message, $file = '', $line = 0) {
    $log_message = date('Y-m-d H:i:s') . " - ERROR: $message";
    if ($file) {
        $log_message .= " in $file";
    }
    if ($line) {
        $log_message .= " on line $line";
    }
    error_log($log_message);
}

/**
 * Vérifier si l'utilisateur est connecté
 * 
 * @return bool True si connecté, false sinon
 */
function is_logged_in() {
    return isset($_SESSION['restaurant_id']) && !empty($_SESSION['restaurant_id']);
}

/**
 * Obtenir l'ID du restaurant connecté
 * 
 * @return int|null ID du restaurant ou null
 */
function get_current_restaurant_id() {
    return isset($_SESSION['restaurant_id']) ? (int)$_SESSION['restaurant_id'] : null;
}

/**
 * Définir un message flash
 * 
 * @param string $type Type de message (success, error, warning, info)
 * @param string $message Message à afficher
 */
function set_flash_message($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Obtenir et supprimer les messages flash
 * 
 * @return array Messages flash
 */
function get_flash_messages() {
    $messages = isset($_SESSION['flash_messages']) ? $_SESSION['flash_messages'] : [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

// =====================================================
// CHARGEMENT DES DÉPENDANCES
// =====================================================

// Inclure la configuration de la base de données
require_once CONFIG_PATH . '/database.php';

// Inclure les fonctions utilitaires
if (file_exists(INCLUDES_PATH . '/functions.php')) {
    require_once INCLUDES_PATH . '/functions.php';
}

// Inclure les fonctions d'authentification
if (file_exists(INCLUDES_PATH . '/auth.php')) {
    require_once INCLUDES_PATH . '/auth.php';
}

// =====================================================
// INITIALISATION
// =====================================================

// Configuration de session déplacée avant session_start() (lignes 14-17)

// Régénérer l'ID de session périodiquement
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 300) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

// Vérifier l'expiration de la session
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_LIFETIME)) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// Message de débogage en mode développement
if (DEVELOPMENT_MODE) {
    // Vérifier que tous les dossiers nécessaires existent
    $required_dirs = [UPLOADS_PATH, ASSETS_PATH . '/css', ASSETS_PATH . '/js', ASSETS_PATH . '/images'];
    foreach ($required_dirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}
?>
