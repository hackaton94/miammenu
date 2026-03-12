<?php
/**
 * Page d'accueil SuperAdmin - Redirection vers dashboard
 * MiamMenu v2.0 - Sécurité Avancée
 */

session_start();

// Redirection vers le dashboard si connecté, sinon vers login
if (isset($_SESSION['superadmin_id'])) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
?>
