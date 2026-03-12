# 🚀 Guide d'Installation MiamMenu avec WampServer

## 📋 Prérequis

- **WampServer** (dernière version) - [Télécharger ici](https://www.wampserver.com/)
- **Navigateur web moderne** (Chrome, Firefox, Edge)
- **Éditeur de code** (VS Code recommandé)

## 🔧 Installation WampServer

### 1. Télécharger et installer WampServer
1. Téléchargez WampServer depuis le site officiel
2. Exécutez l'installateur en tant qu'administrateur
3. Suivez les instructions d'installation
4. Démarrez WampServer (icône verte dans la barre des tâches)

### 2. Vérifier l'installation
- Ouvrez votre navigateur et allez sur `http://localhost`
- Vous devriez voir la page d'accueil de WampServer

## 🗄️ Configuration de la Base de Données MySQL

### 1. Accéder à phpMyAdmin
1. Cliquez sur l'icône WampServer dans la barre des tâches
2. Sélectionnez **phpMyAdmin**
3. Ou allez directement sur `http://localhost/phpmyadmin`

### 2. Créer la base de données
```sql
-- Dans phpMyAdmin, exécutez cette commande :
CREATE DATABASE miammenu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Importer le schéma de base de données
1. Sélectionnez la base de données `miammenu`
2. Cliquez sur l'onglet **Importer**
3. Sélectionnez le fichier `database.sql` du projet
4. Cliquez sur **Exécuter**

**OU** copiez-collez le contenu du fichier `database.sql` dans l'onglet **SQL** de phpMyAdmin.

### 4. Vérifier la création des tables
Après l'import, vous devriez voir ces tables :
- `restaurants`
- `categories` 
- `dishes`
- `orders`
- `order_items`
- `qr_codes`
- `activity_logs`
- `settings`

## 📁 Installation du Projet

### 1. Placer les fichiers
1. Copiez le dossier `MiamMenu` dans le répertoire `www` de WampServer
   - Généralement : `C:\wamp64\www\MiamMenu`

### 2. Configuration de la base de données
Modifiez le fichier `config/database.php` :

```php
<?php
// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'miammenu');
define('DB_USER', 'root');
define('DB_PASS', ''); // Mot de passe vide par défaut sur WampServer
define('DB_CHARSET', 'utf8mb4');
```

### 3. Configuration générale
Modifiez le fichier `config/config.php` :

```php
// URL de base de l'application
define('BASE_URL', 'http://localhost/MiamMenu');

// Autres configurations selon vos besoins
```

### 4. Créer les dossiers d'upload
Créez ces dossiers avec les permissions d'écriture :
```
MiamMenu/
├── uploads/
│   ├── dishes/
│   ├── logos/
│   └── qr-codes/
```

## 🎯 Test de l'Installation

### 1. Accéder à l'application
- **Page d'accueil admin** : `http://localhost/MiamMenu/admin/`
- **Page d'inscription** : `http://localhost/MiamMenu/admin/register.php`
- **Menu public** : `http://localhost/MiamMenu/public/menu.php?restaurant_id=1`

### 2. Créer votre premier restaurant
1. Allez sur `http://localhost/MiamMenu/admin/register.php`
2. Remplissez le formulaire d'inscription
3. Connectez-vous avec vos identifiants

### 3. Tester les fonctionnalités
- ✅ Inscription/Connexion restaurant
- ✅ Dashboard avec statistiques
- ✅ Gestion du menu (catégories et plats)
- ✅ Génération QR code
- ✅ Interface client (menu public)
- ✅ Prise de commande
- ✅ Gestion des commandes

## 🔧 Dépannage

### Problème : "Access denied for user 'root'"
**Solution** : Vérifiez les identifiants MySQL dans `config/database.php`

### Problème : "Table doesn't exist"
**Solution** : Réimportez le fichier `database.sql` dans phpMyAdmin

### Problème : "Permission denied" pour les uploads
**Solution** : 
1. Vérifiez que le dossier `uploads/` existe
2. Donnez les permissions d'écriture au dossier

### Problème : CSS/JS ne se chargent pas
**Solution** : Vérifiez que `BASE_URL` est correctement configuré dans `config/config.php`

## 📱 Utilisation Mobile

L'application est optimisée pour mobile. Pour tester sur mobile :

1. **Trouver l'IP de votre PC** :
   ```cmd
   ipconfig
   ```

2. **Accéder depuis mobile** :
   - Remplacez `localhost` par l'IP de votre PC
   - Exemple : `http://192.168.1.100/MiamMenu/public/menu.php?restaurant_id=1`

3. **Configurer le pare-feu** :
   - Autorisez les connexions sur le port 80
   - Ou désactivez temporairement le pare-feu pour les tests

## 🚀 Mise en Production

### Pour héberger sur un serveur web :

1. **Transférer les fichiers** via FTP
2. **Créer la base de données** sur l'hébergeur
3. **Importer le schéma** `database.sql`
4. **Modifier la configuration** :
   ```php
   define('BASE_URL', 'https://votre-domaine.com');
   define('DB_HOST', 'localhost'); // ou l'IP du serveur MySQL
   define('DB_NAME', 'votre_base');
   define('DB_USER', 'votre_utilisateur');
   define('DB_PASS', 'votre_mot_de_passe');
   ```

## 📞 Support

Si vous rencontrez des problèmes :

1. Vérifiez que WampServer fonctionne (icône verte)
2. Consultez les logs d'erreur PHP dans WampServer
3. Vérifiez la configuration de la base de données
4. Testez étape par étape selon ce guide

## 🎉 Félicitations !

Votre application MiamMenu est maintenant installée et prête à l'emploi !

**Prochaines étapes recommandées :**
- Créer votre premier restaurant
- Ajouter des catégories et plats
- Générer votre QR code
- Tester une commande complète
- Personnaliser le design selon vos besoins
