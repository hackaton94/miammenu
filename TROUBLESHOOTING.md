# 🚨 Guide de Dépannage MiamMenu

## ❌ Erreur : `http://localhost/MiamMenu/admin/` ne fonctionne pas

### 🔍 **Étapes de Diagnostic**

#### 1. **Vérifier WampServer**
- ✅ WampServer est-il démarré ? (Icône verte dans la barre des tâches)
- ✅ Apache et MySQL sont-ils actifs ?
- ✅ `http://localhost` fonctionne-t-il ?

#### 2. **Vérifier l'emplacement des fichiers**
```
C:\wamp64\www\MiamMenu\
├── admin/
│   ├── index.php
│   ├── login.php
│   ├── register.php
│   └── diagnostic.php
├── config/
├── includes/
└── ...
```

#### 3. **Tester la page de diagnostic**
Allez sur : `http://localhost/MiamMenu/admin/diagnostic.php`

Cette page va identifier automatiquement les problèmes.

### 🛠️ **Solutions par Type d'Erreur**

#### **Erreur 1 : "Page non trouvée" (404)**

**Cause** : Fichiers mal placés ou WampServer non démarré

**Solutions** :
1. Vérifiez que WampServer est démarré (icône verte)
2. Vérifiez l'emplacement : `C:\wamp64\www\MiamMenu\`
3. Testez : `http://localhost/MiamMenu/admin/index_simple.php`

#### **Erreur 2 : "Fatal error: require_once"**

**Cause** : Chemins incorrects vers les fichiers de configuration

**Solutions** :
1. Vérifiez que ces fichiers existent :
   - `config/config.php`
   - `config/database.php`
   - `includes/auth.php`

2. Si manquants, recréez-les avec le contenu minimal :

**config/config.php minimal :**
```php
<?php
// Configuration de base
define('BASE_URL', 'http://localhost/MiamMenu');
define('APP_NAME', 'MiamMenu');

// Fonction de redirection simple
function redirect($url) {
    header('Location: ' . $url);
    exit();
}

// Fonction d'échappement HTML
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Fonction pour les assets
function asset_url($path) {
    return BASE_URL . '/assets/' . ltrim($path, '/');
}
?>
```

#### **Erreur 3 : "Database connection failed"**

**Cause** : Base de données non créée ou mal configurée

**Solutions** :
1. **Créer la base de données** :
   - Ouvrez phpMyAdmin : `http://localhost/phpmyadmin`
   - Créez la base : `CREATE DATABASE miammenu;`
   - Importez le fichier `database.sql`

2. **Vérifier la configuration** dans `config/database.php` :
```php
<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'miammenu');
define('DB_USER', 'root');
define('DB_PASS', ''); // Vide sur WampServer par défaut
?>
```

#### **Erreur 4 : "Session not started"**

**Cause** : Problème de sessions PHP

**Solutions** :
1. Vérifiez que le dossier `tmp` de PHP est accessible
2. Redémarrez WampServer
3. Testez avec la page simple : `index_simple.php`

### 🎯 **Test Étape par Étape**

#### **Étape 1 : Test de base**
```
http://localhost/MiamMenu/admin/diagnostic.php
```
➡️ Cette page doit s'afficher et montrer les erreurs

#### **Étape 2 : Test version simple**
```
http://localhost/MiamMenu/admin/index_simple.php
```
➡️ Version simplifiée sans base de données

#### **Étape 3 : Test inscription**
```
http://localhost/MiamMenu/admin/register.php
```
➡️ Créer votre premier compte restaurant

#### **Étape 4 : Test connexion**
```
http://localhost/MiamMenu/admin/login.php
```
➡️ Se connecter avec le compte créé

### 📋 **Checklist de Vérification**

- [ ] WampServer démarré (icône verte)
- [ ] Fichiers dans `C:\wamp64\www\MiamMenu\`
- [ ] Base de données `miammenu` créée
- [ ] Fichier `database.sql` importé
- [ ] Dossiers `uploads/` créés
- [ ] Configuration `config/config.php` correcte
- [ ] Page diagnostic accessible

### 🔧 **Commandes de Réparation Rapide**

Si tout est cassé, exécutez ces étapes :

1. **Recréer la structure** :
```cmd
cd C:\wamp64\www\MiamMenu
mkdir uploads
mkdir uploads\dishes
mkdir uploads\logos
mkdir uploads\qr-codes
```

2. **Tester la configuration** :
```
http://localhost/MiamMenu/admin/diagnostic.php
```

3. **Utiliser la version simple** :
```
http://localhost/MiamMenu/admin/index_simple.php
```

### 🆘 **En Cas d'Échec Total**

Si rien ne fonctionne :

1. **Vérifiez les logs d'erreur** :
   - WampServer → Apache → Logs → error.log
   - WampServer → PHP → Logs → php_error.log

2. **Redémarrez tout** :
   - Fermez WampServer
   - Redémarrez votre ordinateur
   - Relancez WampServer

3. **Testez avec un fichier minimal** :

Créez `C:\wamp64\www\MiamMenu\test.php` :
```php
<?php
echo "<h1>Test MiamMenu</h1>";
echo "PHP Version: " . PHP_VERSION . "<br>";
echo "Date: " . date('Y-m-d H:i:s') . "<br>";
echo "<a href='admin/diagnostic.php'>Diagnostic</a>";
?>
```

Puis testez : `http://localhost/MiamMenu/test.php`

### 📞 **Messages d'Erreur Courants**

| Erreur | Cause | Solution |
|--------|-------|----------|
| "Cannot connect to database" | MySQL non démarré | Redémarrer WampServer |
| "File not found" | Mauvais chemin | Vérifier l'emplacement des fichiers |
| "Session error" | Permissions | Redémarrer WampServer |
| "Undefined function" | Fichier non inclus | Vérifier les require_once |

### ✅ **Une fois que ça marche**

1. Allez sur `http://localhost/MiamMenu/admin/register.php`
2. Créez votre compte restaurant
3. Connectez-vous sur `http://localhost/MiamMenu/admin/login.php`
4. Accédez au dashboard : `http://localhost/MiamMenu/admin/`

**🎉 Votre application MiamMenu est maintenant fonctionnelle !**
