<?php
// Script de test pour vérifier la connexion superadmin
require_once 'config/config.php';
require_once 'includes/superadmin_auth.php';

echo "<h2>Test de connexion superadmin</h2>";

// Test 1: Vérifier la connexion à la base de données
echo "<h3>1. Test connexion base de données</h3>";
try {
    $database = getDatabase();
    $db = $database->getConnection();
    echo "✅ Connexion base de données OK<br>";
} catch (Exception $e) {
    echo "❌ Erreur connexion DB: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Vérifier l'existence de la table superadmins
echo "<h3>2. Test table superadmins</h3>";
try {
    $stmt = $db->query("SHOW TABLES LIKE 'superadmins'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Table superadmins existe<br>";
    } else {
        echo "❌ Table superadmins n'existe pas<br>";
        exit;
    }
} catch (Exception $e) {
    echo "❌ Erreur vérification table: " . $e->getMessage() . "<br>";
}

// Test 3: Vérifier l'existence du superadmin
echo "<h3>3. Test données superadmin</h3>";
try {
    $stmt = $db->prepare("SELECT * FROM superadmins WHERE username = ?");
    $stmt->execute(['superadmin']);
    $superadmin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($superadmin) {
        echo "✅ Superadmin trouvé<br>";
        echo "- ID: " . $superadmin['id'] . "<br>";
        echo "- Username: " . $superadmin['username'] . "<br>";
        echo "- Email: " . $superadmin['email'] . "<br>";
        echo "- Hash actuel: " . substr($superadmin['password_hash'], 0, 20) . "...<br>";
        echo "- Actif: " . ($superadmin['is_active'] ? 'Oui' : 'Non') . "<br>";
    } else {
        echo "❌ Superadmin non trouvé<br>";
        
        // Créer le superadmin avec le bon hash
        echo "<h4>Création du superadmin...</h4>";
        $correct_hash = password_hash('password', PASSWORD_DEFAULT);
        $insert_stmt = $db->prepare("INSERT INTO superadmins (username, email, password_hash, full_name, is_active) VALUES (?, ?, ?, ?, ?)");
        $result = $insert_stmt->execute(['superadmin', 'admin@miammenu.com', $correct_hash, 'Super Administrateur', 1]);
        
        if ($result) {
            echo "✅ Superadmin créé avec succès<br>";
        } else {
            echo "❌ Erreur création superadmin<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Erreur vérification superadmin: " . $e->getMessage() . "<br>";
}

// Test 4: Test de la fonction login_superadmin
echo "<h3>4. Test fonction login_superadmin</h3>";
try {
    $result = login_superadmin('superadmin', 'password');
    
    if ($result && is_array($result)) {
        echo "✅ Fonction login_superadmin retourne un tableau<br>";
        echo "- Success: " . ($result['success'] ? 'true' : 'false') . "<br>";
        echo "- Message: " . ($result['message'] ?? 'N/A') . "<br>";
        
        if ($result['success']) {
            echo "✅ Connexion réussie !<br>";
            echo "- User ID: " . $result['user']['id'] . "<br>";
            echo "- Username: " . $result['user']['username'] . "<br>";
        } else {
            echo "❌ Connexion échouée: " . $result['message'] . "<br>";
        }
    } else {
        echo "❌ Fonction login_superadmin retourne: " . var_export($result, true) . "<br>";
    }
} catch (Exception $e) {
    echo "❌ Erreur test login: " . $e->getMessage() . "<br>";
}

// Test 5: Vérifier le hash du mot de passe
echo "<h3>5. Test vérification mot de passe</h3>";
try {
    $stmt = $db->prepare("SELECT password_hash FROM superadmins WHERE username = ?");
    $stmt->execute(['superadmin']);
    $hash = $stmt->fetchColumn();
    
    if ($hash) {
        $verify_result = password_verify('password', $hash);
        echo "Hash: " . substr($hash, 0, 30) . "...<br>";
        echo "Vérification 'password': " . ($verify_result ? '✅ OK' : '❌ ERREUR') . "<br>";
        
        if (!$verify_result) {
            echo "<h4>Correction du hash...</h4>";
            $correct_hash = password_hash('password', PASSWORD_DEFAULT);
            $update_stmt = $db->prepare("UPDATE superadmins SET password_hash = ? WHERE username = ?");
            $update_result = $update_stmt->execute([$correct_hash, 'superadmin']);
            
            if ($update_result) {
                echo "✅ Hash corrigé avec succès<br>";
                echo "Nouveau hash: " . substr($correct_hash, 0, 30) . "...<br>";
            } else {
                echo "❌ Erreur correction hash<br>";
            }
        }
    }
} catch (Exception $e) {
    echo "❌ Erreur test hash: " . $e->getMessage() . "<br>";
}

echo "<h3>🎯 Résumé</h3>";
echo "Si tous les tests sont ✅, la connexion superadmin devrait fonctionner.<br>";
echo "Testez maintenant: <a href='superadmin/login.php'>superadmin/login.php</a><br>";
echo "Identifiants: superadmin / password<br>";
?>
