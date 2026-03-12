<?php
/**
 * Page de déconnexion SuperAdmin
 */

// Définir l'accès superadmin
define('SUPERADMIN_ACCESS', true);

// Inclure la configuration superadmin indépendante
require_once 'config.php';

// Log de la déconnexion si connecté
if (isset($_SESSION['superadmin_id'])) {
    log_activity('superadmin', $_SESSION['superadmin_id'], 'logout', 'Déconnexion');
}

// Destruction de la session
session_destroy();

// Redirection vers la page de connexion
header('Location: login.php?message=disconnected');
exit;
?>
