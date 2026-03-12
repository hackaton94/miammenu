<?php
/**
 * Page de diagnostic pour identifier les problèmes
 */

echo "<h1>🔍 Diagnostic MiamMenu</h1>";

// 1. Vérifier les fichiers de configuration
echo "<h2>📁 Vérification des fichiers</h2>";

$files_to_check = [
    '../config/config.php',
    '../config/database.php',
    '../includes/auth.php',
    '../includes/functions.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "✅ $file existe<br>";
    } else {
        echo "❌ $file MANQUANT<br>";
    }
}

// 2. Vérifier les dossiers
echo "<h2>📂 Vérification des dossiers</h2>";

$dirs_to_check = [
    '../uploads',
    '../uploads/dishes',
    '../uploads/logos',
    '../uploads/qr-codes'
];

foreach ($dirs_to_check as $dir) {
    if (is_dir($dir)) {
        echo "✅ $dir existe<br>";
        if (is_writable($dir)) {
            echo "✅ $dir est accessible en écriture<br>";
        } else {
            echo "⚠️ $dir n'est pas accessible en écriture<br>";
        }
    } else {
        echo "❌ $dir MANQUANT<br>";
    }
}

// 3. Tester l'inclusion des fichiers
echo "<h2>🔧 Test des inclusions</h2>";

try {
    require_once '../config/config.php';
    echo "✅ config.php inclus avec succès<br>";
} catch (Exception $e) {
    echo "❌ Erreur config.php: " . $e->getMessage() . "<br>";
}

try {
    require_once '../includes/auth.php';
    echo "✅ auth.php inclus avec succès<br>";
} catch (Exception $e) {
    echo "❌ Erreur auth.php: " . $e->getMessage() . "<br>";
}

// 4. Tester la connexion base de données
echo "<h2>🗄️ Test de la base de données</h2>";

try {
    $db = getDatabase();
    echo "✅ Connexion à la base de données réussie<br>";
    
    // Tester une requête simple
    $result = $db->selectOne("SELECT COUNT(*) as count FROM restaurants");
    echo "✅ Requête test réussie - " . $result['count'] . " restaurants trouvés<br>";
    
} catch (Exception $e) {
    echo "❌ Erreur base de données: " . $e->getMessage() . "<br>";
}

// 5. Vérifier les constantes
echo "<h2>⚙️ Vérification des constantes</h2>";

$constants_to_check = [
    'BASE_URL',
    'DB_HOST',
    'DB_NAME',
    'DB_USER',
    'APP_NAME'
];

foreach ($constants_to_check as $constant) {
    if (defined($constant)) {
        echo "✅ $constant = " . constant($constant) . "<br>";
    } else {
        echo "❌ $constant NON DÉFINIE<br>";
    }
}

// 6. Vérifier les fonctions
echo "<h2>🔧 Vérification des fonctions</h2>";

$functions_to_check = [
    'getDatabase',
    'is_logged_in',
    'redirect',
    'asset_url',
    'display_flash_messages',
    'escape'
];

foreach ($functions_to_check as $function) {
    if (function_exists($function)) {
        echo "✅ Fonction $function() existe<br>";
    } else {
        echo "❌ Fonction $function() MANQUANTE<br>";
    }
}

// 7. Informations PHP
echo "<h2>🐘 Informations PHP</h2>";
echo "Version PHP: " . PHP_VERSION . "<br>";
echo "Extensions chargées: " . implode(', ', get_loaded_extensions()) . "<br>";

// 8. Test des sessions
echo "<h2>🔐 Test des sessions</h2>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "✅ Session démarrée - ID: " . session_id() . "<br>";

echo "<h2>✅ Diagnostic terminé</h2>";
echo "<p><a href='index.php'>← Retour au dashboard</a></p>";
?>
