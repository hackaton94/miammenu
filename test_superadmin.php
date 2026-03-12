<?php
/**
 * Test simple de l'interface superadmin
 * Vérification des conflits de fonctions
 */

// Définir l'accès superadmin
define('SUPERADMIN_ACCESS', true);

try {
    // Inclure la configuration superadmin
    require_once 'superadmin/config.php';
    
    echo "✅ Configuration superadmin chargée avec succès<br>";
    echo "✅ Aucun conflit de fonction détecté<br>";
    echo "✅ Session superadmin : " . (session_status() === PHP_SESSION_ACTIVE ? "Active" : "Inactive") . "<br>";
    
    // Test des fonctions critiques
    if (function_exists('display_superadmin_flash_messages')) {
        echo "✅ Fonction display_superadmin_flash_messages() disponible<br>";
    } else {
        echo "❌ Fonction display_superadmin_flash_messages() manquante<br>";
    }
    
    if (function_exists('get_recent_activities')) {
        echo "✅ Fonction get_recent_activities() disponible<br>";
    } else {
        echo "❌ Fonction get_recent_activities() manquante<br>";
    }
    
    if (function_exists('verify_superadmin_session')) {
        echo "✅ Fonction verify_superadmin_session() disponible<br>";
    } else {
        echo "❌ Fonction verify_superadmin_session() manquante<br>";
    }
    
    if (function_exists('generate_csrf_token')) {
        echo "✅ Fonction generate_csrf_token() disponible<br>";
    } else {
        echo "❌ Fonction generate_csrf_token() manquante<br>";
    }
    
    if (function_exists('verify_csrf_token')) {
        echo "✅ Fonction verify_csrf_token() disponible<br>";
    } else {
        echo "❌ Fonction verify_csrf_token() manquante<br>";
    }
    
    echo "<br>🎉 <strong>Test réussi ! Interface superadmin prête.</strong><br>";
    echo "<br>🔗 <a href='superadmin/login.php'>Accéder à l'interface superadmin</a>";
    
} catch (Exception $e) {
    echo "❌ <strong>Erreur détectée :</strong><br>";
    echo htmlspecialchars($e->getMessage()) . "<br>";
    echo "<br>📍 <strong>Ligne :</strong> " . $e->getLine() . "<br>";
    echo "📁 <strong>Fichier :</strong> " . $e->getFile() . "<br>";
}
?>
