<?php
/**
 * Page de déconnexion - Administration
 * 
 * Cette page déconnecte l'utilisateur en détruisant sa session
 * et le redirige vers la page de connexion.
 * 
 * @version 1.0
 * @author MiamMenu Team
 */

// Inclure la configuration et l'authentification
require_once '../config/config.php';
require_once '../includes/auth.php';

// Déconnecter l'utilisateur
logout();

// Rediriger vers la page de connexion avec un message
set_flash_message('Vous avez été déconnecté avec succès', 'success');
header('Location: http://localhost/MiamMenu/admin/login.php');
exit;
?>
