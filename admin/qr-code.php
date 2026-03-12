<?php
/**
 * Redirection vers la page de gestion des QR codes
 * 
 * Cette page redirige vers qrcode.php pour maintenir la compatibilité
 * avec les URLs attendues par l'utilisateur.
 */

// Rediriger vers la vraie page de gestion des QR codes
header('Location: qrcode.php');
exit;
?>
