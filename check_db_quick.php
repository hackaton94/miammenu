<?php
// Vérification rapide de la base de données
require_once 'config/config.php';

echo "<h1>🔍 Vérification Rapide Base de Données</h1>";
echo "<style>body{font-family:Arial;margin:20px;} .error{color:red;background:#ffe6e6;padding:10px;border-radius:5px;margin:10px 0;} .success{color:green;background:#e6ffe6;padding:10px;border-radius:5px;margin:10px 0;} .warning{color:orange;background:#fff3cd;padding:10px;border-radius:5px;margin:10px 0;}</style>";

try {
    $database = getDatabase();
    $db = $database->getConnection();
    
    // Vérifier si la table superadmins existe
    $stmt = $db->query("SHOW TABLES LIKE 'superadmins'");
    
    if ($stmt->rowCount() == 0) {
        echo "<div class='error'>";
        echo "<h2>❌ PROBLÈME IDENTIFIÉ !</h2>";
        echo "<p><strong>La table 'superadmins' n'existe pas dans votre base de données.</strong></p>";
        echo "<p>C'est pourquoi la connexion superadmin échoue.</p>";
        echo "</div>";
        
        echo "<div class='warning'>";
        echo "<h2>🛠️ SOLUTION :</h2>";
        echo "<ol>";
        echo "<li><strong>Ouvrir phpMyAdmin :</strong> <a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a></li>";
        echo "<li><strong>Sélectionner la base 'miammenu'</strong> (ou la créer si elle n'existe pas)</li>";
        echo "<li><strong>Onglet 'Importer'</strong></li>";
        echo "<li><strong>Choisir le fichier :</strong> <code>C:\\wamp64\\www\\MiamMenu\\database_v2_security.sql</code></li>";
        echo "<li><strong>Cliquer 'Exécuter'</strong></li>";
        echo "</ol>";
        echo "</div>";
        
        // Lister les tables existantes
        echo "<h3>📋 Tables actuellement présentes :</h3>";
        $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        if (empty($tables)) {
            echo "<p>Aucune table trouvée. Vous devez importer la structure de base ET la v2.</p>";
        } else {
            echo "<ul>";
            foreach ($tables as $table) {
                echo "<li>$table</li>";
            }
            echo "</ul>";
        }
        
    } else {
        echo "<div class='success'>";
        echo "<h2>✅ Table superadmins existe !</h2>";
        echo "<p>Le problème est ailleurs. Vérifions les données...</p>";
        echo "</div>";
        
        // Vérifier les données
        $stmt = $db->query("SELECT COUNT(*) FROM superadmins");
        $count = $stmt->fetchColumn();
        
        if ($count == 0) {
            echo "<div class='error'>";
            echo "<h3>❌ Aucun superadmin trouvé !</h3>";
            echo "<p>La table existe mais est vide.</p>";
            echo "</div>";
            
            // Créer le superadmin
            echo "<div class='warning'>";
            echo "<h3>🛠️ Création du superadmin...</h3>";
            $hash = password_hash('password', PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO superadmins (username, email, password_hash, full_name, is_active) VALUES (?, ?, ?, ?, ?)");
            $result = $stmt->execute(['superadmin', 'admin@miammenu.com', $hash, 'Super Administrateur', 1]);
            
            if ($result) {
                echo "<p class='success'>✅ Superadmin créé avec succès !</p>";
                echo "<p><strong>Vous pouvez maintenant vous connecter avec :</strong></p>";
                echo "<ul><li>Username: superadmin</li><li>Password: password</li></ul>";
            } else {
                echo "<p class='error'>❌ Erreur lors de la création</p>";
            }
            echo "</div>";
        } else {
            echo "<div class='success'>";
            echo "<h3>✅ $count superadmin(s) trouvé(s)</h3>";
            
            // Vérifier le mot de passe
            $stmt = $db->prepare("SELECT password_hash FROM superadmins WHERE username = ?");
            $stmt->execute(['superadmin']);
            $hash = $stmt->fetchColumn();
            
            if ($hash && password_verify('password', $hash)) {
                echo "<p>✅ Mot de passe correct</p>";
                echo "<p class='error'>❌ Le problème est dans le code PHP. Vérifiez les logs d'erreur.</p>";
            } else {
                echo "<p class='error'>❌ Mot de passe incorrect. Correction...</p>";
                $new_hash = password_hash('password', PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE superadmins SET password_hash = ? WHERE username = ?");
                $stmt->execute([$new_hash, 'superadmin']);
                echo "<p class='success'>✅ Mot de passe corrigé !</p>";
            }
            echo "</div>";
        }
    }
    
} catch (Exception $e) {
    echo "<div class='error'>";
    echo "<h2>❌ ERREUR DE CONNEXION BASE DE DONNÉES</h2>";
    echo "<p><strong>Message :</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>Vérifiez que :</strong></p>";
    echo "<ul>";
    echo "<li>WampServer est démarré (icône verte)</li>";
    echo "<li>MySQL fonctionne</li>";
    echo "<li>La base 'miammenu' existe</li>";
    echo "</ul>";
    echo "</div>";
}
?>

<h2>🔗 Liens utiles :</h2>
<ul>
    <li><a href="http://localhost/phpmyadmin" target="_blank">phpMyAdmin</a></li>
    <li><a href="superadmin/login.php">Interface Superadmin</a></li>
    <li><a href="debug_superadmin_connection.php">Diagnostic Complet</a></li>
</ul>
