<?php
/**
 * Redirection vers la page de gestion du menu
 * 
 * Cette page redirige vers menu.php pour maintenir la compatibilité
 * avec les URLs attendues par l'utilisateur.
 */

// Rediriger vers la vraie page de gestion du menu
header('Location: menu.php');
exit;
?>
