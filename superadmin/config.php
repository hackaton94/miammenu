<?php
/**
 * Configuration Superadmin Indépendante
 * 
 * Cette configuration permet à l'interface superadmin d'être
 * complètement indépendante du projet principal.
 * 
 * @version 2.0
 * @author MiamMenu Team
 */

// Sécurité : Empêcher l'accès direct
if (!defined('SUPERADMIN_ACCESS')) {
    http_response_code(404);
    exit('Page non trouvée');
}

// Configuration de base
define('SUPERADMIN_VERSION', '2.0');
define('SUPERADMIN_NAME', 'MiamMenu SuperAdmin');

// Chemins indépendants
define('SUPERADMIN_ROOT', __DIR__);
define('PROJECT_ROOT', dirname(__DIR__));

// Configuration de session superadmin (indépendante)
ini_set('session.name', 'SUPERADMIN_SESSION');
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

// Démarrer la session superadmin
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuration de sécurité renforcée
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Inclure les dépendances du projet principal
require_once PROJECT_ROOT . '/config/database.php';
require_once PROJECT_ROOT . '/includes/functions.php';
require_once PROJECT_ROOT . '/includes/superadmin_auth.php';
require_once PROJECT_ROOT . '/includes/email_system.php';

/**
 * Vérifier l'authentification superadmin
 */
function require_superadmin_auth() {
    if (!isset($_SESSION['superadmin_id']) || !isset($_SESSION['superadmin_username'])) {
        header('Location: login.php');
        exit;
    }
    
    // Vérifier la validité de la session
    if (!verify_superadmin_session($_SESSION['superadmin_id'])) {
        session_destroy();
        header('Location: login.php?error=session_expired');
        exit;
    }
}

/**
 * Obtenir les informations du superadmin connecté
 */
function get_current_superadmin() {
    if (!isset($_SESSION['superadmin_id'])) {
        return null;
    }
    
    return [
        'id' => $_SESSION['superadmin_id'],
        'username' => $_SESSION['superadmin_username'],
        'email' => $_SESSION['superadmin_email'] ?? '',
        'last_login' => $_SESSION['superadmin_last_login'] ?? null
    ];
}

/**
 * Générer un token CSRF pour les formulaires
 */
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifier le token CSRF
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Afficher les messages flash pour superadmin
 */
function display_superadmin_flash_messages() {
    if (isset($_SESSION['flash_messages'])) {
        foreach ($_SESSION['flash_messages'] as $message) {
            echo '<div class="alert alert-' . htmlspecialchars($message['type']) . ' alert-dismissible fade show" role="alert">';
            echo htmlspecialchars($message['message']);
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            echo '</div>';
        }
        unset($_SESSION['flash_messages']);
    }
}

/**
 * Ajouter un message flash
 */
function add_flash_message($message, $type = 'info') {
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    $_SESSION['flash_messages'][] = [
        'message' => $message,
        'type' => $type
    ];
}

/**
 * Redirection sécurisée
 */
function safe_redirect($url) {
    // Vérifier que l'URL est relative ou appartient au domaine
    if (filter_var($url, FILTER_VALIDATE_URL) === false || 
        strpos($url, $_SERVER['HTTP_HOST']) !== false ||
        strpos($url, '/') === 0) {
        header('Location: ' . $url);
        exit;
    }
    
    // Redirection par défaut si URL suspecte
    header('Location: dashboard.php');
    exit;
}

/**
 * Logger les actions superadmin
 */
function log_superadmin_action($action, $details = '') {
    $superadmin = get_current_superadmin();
    if ($superadmin) {
        log_activity(
            'superadmin',
            $superadmin['id'],
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        );
    }
}

// Configuration des erreurs pour l'environnement superadmin
if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
?>
