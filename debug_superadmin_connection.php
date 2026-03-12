<?php
// Script de diagnostic pour la connexion superadmin
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 Diagnostic Connexion Superadmin</h1>";
echo "<style>body{font-family:Arial;margin:20px;} .success{color:green;} .error{color:red;} .info{color:blue;}</style>";

// Test 1: Inclusions de fichiers
echo "<h2>1. Test des inclusions</h2>";
try {
    require_once 'config/config.php';
    echo "<span class='success'>✅ config/config.php inclus</span><br>";
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur config/config.php: " . $e->getMessage() . "</span><br>";
    exit;
}

try {
    require_once 'includes/superadmin_auth.php';
    echo "<span class='success'>✅ includes/superadmin_auth.php inclus</span><br>";
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur superadmin_auth.php: " . $e->getMessage() . "</span><br>";
    exit;
}

// Test 2: Connexion base de données
echo "<h2>2. Test connexion base de données</h2>";
try {
    $database = getDatabase();
    $db = $database->getConnection();
    echo "<span class='success'>✅ Connexion DB réussie</span><br>";
    echo "<span class='info'>Type de connexion: " . get_class($db) . "</span><br>";
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur connexion DB: " . $e->getMessage() . "</span><br>";
    exit;
}

// Test 3: Vérification table superadmins
echo "<h2>3. Test table superadmins</h2>";
try {
    $stmt = $db->query("SHOW TABLES LIKE 'superadmins'");
    if ($stmt->rowCount() > 0) {
        echo "<span class='success'>✅ Table superadmins existe</span><br>";
    } else {
        echo "<span class='error'>❌ Table superadmins n'existe pas</span><br>";
        echo "<span class='info'>💡 Vous devez importer database_v2_security.sql</span><br>";
        exit;
    }
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur vérification table: " . $e->getMessage() . "</span><br>";
}

// Test 4: Vérification données superadmin
echo "<h2>4. Test données superadmin</h2>";
try {
    $stmt = $db->prepare("SELECT * FROM superadmins WHERE username = ?");
    $stmt->execute(['superadmin']);
    $superadmin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($superadmin) {
        echo "<span class='success'>✅ Superadmin trouvé</span><br>";
        echo "<span class='info'>ID: " . $superadmin['id'] . "</span><br>";
        echo "<span class='info'>Username: " . $superadmin['username'] . "</span><br>";
        echo "<span class='info'>Email: " . $superadmin['email'] . "</span><br>";
        echo "<span class='info'>Actif: " . ($superadmin['is_active'] ? 'Oui' : 'Non') . "</span><br>";
        echo "<span class='info'>Hash: " . substr($superadmin['password_hash'], 0, 20) . "...</span><br>";
    } else {
        echo "<span class='error'>❌ Superadmin 'superadmin' non trouvé</span><br>";
        echo "<span class='info'>💡 Création du superadmin...</span><br>";
        
        $correct_hash = password_hash('password', PASSWORD_DEFAULT);
        $insert_stmt = $db->prepare("INSERT INTO superadmins (username, email, password_hash, full_name, is_active) VALUES (?, ?, ?, ?, ?)");
        $result = $insert_stmt->execute(['superadmin', 'admin@miammenu.com', $correct_hash, 'Super Administrateur', 1]);
        
        if ($result) {
            echo "<span class='success'>✅ Superadmin créé avec succès</span><br>";
        } else {
            echo "<span class='error'>❌ Erreur création superadmin</span><br>";
        }
    }
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur données superadmin: " . $e->getMessage() . "</span><br>";
}

// Test 5: Vérification du hash du mot de passe
echo "<h2>5. Test hash mot de passe</h2>";
try {
    $stmt = $db->prepare("SELECT password_hash FROM superadmins WHERE username = ?");
    $stmt->execute(['superadmin']);
    $hash = $stmt->fetchColumn();
    
    if ($hash) {
        $verify_result = password_verify('password', $hash);
        echo "<span class='info'>Hash actuel: " . substr($hash, 0, 30) . "...</span><br>";
        echo "Vérification 'password': " . ($verify_result ? "<span class='success'>✅ OK</span>" : "<span class='error'>❌ ERREUR</span>") . "<br>";
        
        if (!$verify_result) {
            echo "<span class='info'>💡 Correction du hash...</span><br>";
            $correct_hash = password_hash('password', PASSWORD_DEFAULT);
            $update_stmt = $db->prepare("UPDATE superadmins SET password_hash = ? WHERE username = ?");
            $update_result = $update_stmt->execute([$correct_hash, 'superadmin']);
            
            if ($update_result) {
                echo "<span class='success'>✅ Hash corrigé</span><br>";
                echo "<span class='info'>Nouveau hash: " . substr($correct_hash, 0, 30) . "...</span><br>";
            } else {
                echo "<span class='error'>❌ Erreur correction hash</span><br>";
            }
        }
    } else {
        echo "<span class='error'>❌ Aucun hash trouvé</span><br>";
    }
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur test hash: " . $e->getMessage() . "</span><br>";
}

// Test 6: Test direct de la fonction login_superadmin
echo "<h2>6. Test fonction login_superadmin</h2>";
try {
    echo "<span class='info'>Test avec username='superadmin' et password='password'</span><br>";
    $result = login_superadmin('superadmin', 'password');
    
    echo "<span class='info'>Type de retour: " . gettype($result) . "</span><br>";
    echo "<span class='info'>Contenu: " . json_encode($result, JSON_PRETTY_PRINT) . "</span><br>";
    
    if ($result && is_array($result)) {
        if (isset($result['success']) && $result['success']) {
            echo "<span class='success'>✅ Connexion réussie !</span><br>";
        } else {
            echo "<span class='error'>❌ Connexion échouée: " . ($result['message'] ?? 'Raison inconnue') . "</span><br>";
        }
    } else {
        echo "<span class='error'>❌ Fonction retourne un format incorrect</span><br>";
    }
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur test login: " . $e->getMessage() . "</span><br>";
    echo "<span class='error'>Stack trace: " . $e->getTraceAsString() . "</span><br>";
}

// Test 7: Vérification session
echo "<h2>7. Test session</h2>";
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "<span class='success'>✅ Session active</span><br>";
    echo "<span class='info'>Session ID: " . session_id() . "</span><br>";
} else {
    echo "<span class='error'>❌ Session non active</span><br>";
}

echo "<h2>🎯 Résumé</h2>";
echo "<p>Si tous les tests sont ✅, la connexion devrait fonctionner.</p>";
echo "<p><a href='superadmin/login.php'>Tester la connexion superadmin</a></p>";
echo "<p>Identifiants: superadmin / password</p>";
?>
