# MiamMenu - Application de Menu en Ligne pour Restaurants

## 📱 Description du Projet

MiamMenu est une application web responsive qui permet aux restaurants de créer des menus numériques accessibles via QR code. Les clients peuvent consulter le menu et passer commande sans inscription, tandis que les restaurateurs gèrent leur menu et reçoivent les commandes en temps réel.

## 🌟 Fonctionnalités Principales

### Pour les Restaurateurs (Interface d'Administration)
- ✅ Inscription et authentification sécurisée
- ✅ Dashboard de gestion des commandes en temps réel
- ✅ Création et gestion de menus (catégories, plats, prix)
- ✅ Upload d'images pour les plats
- ✅ Support multilingue (Français/Anglais)
- ✅ Génération de QR codes uniques
- ✅ Gestion des statuts de commandes
- ✅ Statistiques basiques

### Pour les Clients (Interface Publique)
- ✅ Accès via QR code sans inscription
- ✅ Interface mobile responsive
- ✅ Sélection de langue
- ✅ Navigation par catégories
- ✅ Panier avec calcul automatique
- ✅ Saisie du numéro de table
- ✅ Confirmation de commande

## 🏗️ Structure du Projet

```
MiamMenu/
├── 📁 admin/                    # Interface restaurateur
│   ├── index.php               # Dashboard principal
│   ├── login.php               # Connexion
│   ├── register.php            # Inscription
│   ├── menu-management.php     # Gestion des menus
│   ├── orders.php              # Gestion des commandes
│   └── settings.php            # Paramètres
├── 📁 public/                   # Interface client (QR code)
│   ├── menu.php                # Affichage du menu
│   └── order.php               # Processus de commande
├── 📁 api/                      # API Backend
│   ├── auth.php                # Authentification
│   ├── menu.php                # Gestion des menus
│   ├── orders.php              # Gestion des commandes
│   └── upload.php              # Upload d'images
├── 📁 assets/                   # Ressources statiques
│   ├── css/                    # Styles CSS
│   ├── js/                     # Scripts JavaScript
│   ├── images/                 # Images du système
│   └── uploads/                # Images uploadées
├── 📁 config/                   # Configuration
│   ├── database.php            # Configuration BDD
│   └── config.php              # Configuration générale
├── 📁 includes/                 # Fichiers PHP partagés
│   ├── functions.php           # Fonctions utilitaires
│   └── auth.php                # Gestion authentification
├── database.sql                # Script de création BDD
└── README.md                   # Documentation
```

## 🛠️ Installation et Configuration

### Prérequis
- WampServer installé et fonctionnel
- PHP 7.4+ 
- MySQL 5.7+
- Navigateur web moderne

### Étapes d'Installation

1. **Cloner/Copier le projet**
   ```bash
   # Copier tous les fichiers dans votre dossier www de WampServer
   # Exemple : C:\wamp64\www\MiamMenu\
   ```

2. **Configuration de la base de données**
   - Démarrer WampServer
   - Accéder à phpMyAdmin (http://localhost/phpmyadmin)
   - Créer une nouvelle base de données nommée `miammenu`
   - Importer le fichier `database.sql`

3. **Configuration du projet**
   - Modifier le fichier `config/database.php` avec vos paramètres MySQL
   - Vérifier les permissions d'écriture sur le dossier `assets/uploads/`

4. **Accès à l'application**
   - Interface admin : `http://localhost/MiamMenu/admin/`
   - Interface client : `http://localhost/MiamMenu/public/menu.php?id=RESTAURANT_ID`

## 🎨 Design et Responsive

L'application utilise un design mobile-first avec :
- Interface adaptative (mobile, tablette, desktop)
- Design moderne et épuré
- Navigation intuitive
- Couleurs et typographie optimisées pour la restauration

## 🌍 Multilingue

Support de 2 langues :
- Français (par défaut)
- Anglais
- Système extensible pour ajouter d'autres langues

## 🔧 Comment Modifier le Projet

### Ajouter une Nouvelle Langue
1. Modifier `includes/functions.php` - fonction `getTranslations()`
2. Ajouter les traductions dans la base de données
3. Mettre à jour les formulaires d'administration

### Personnaliser le Design
1. Modifier les fichiers CSS dans `assets/css/`
2. Adapter les couleurs dans `assets/css/variables.css`
3. Modifier les templates HTML dans les fichiers PHP

### Ajouter de Nouvelles Fonctionnalités
1. Créer les nouvelles tables dans `database.sql`
2. Ajouter les API dans le dossier `api/`
3. Créer les interfaces dans `admin/` ou `public/`
4. Mettre à jour les fonctions dans `includes/functions.php`

## 🚀 Hébergement (sans Replit)

### Option 1 : Hébergement Web Classique
1. Choisir un hébergeur supportant PHP/MySQL (OVH, 1&1, Hostinger...)
2. Uploader tous les fichiers via FTP
3. Créer la base de données MySQL
4. Importer `database.sql`
5. Modifier `config/database.php` avec les nouveaux paramètres

### Option 2 : VPS/Serveur Dédié
1. Installer LAMP (Linux, Apache, MySQL, PHP)
2. Configurer Apache avec un virtual host
3. Uploader les fichiers
4. Configurer la base de données

### Option 3 : Services Cloud
- **Heroku** : Avec ClearDB pour MySQL
- **DigitalOcean** : App Platform avec base MySQL
- **AWS** : EC2 + RDS MySQL

## 📊 Base de Données

La base de données comprend les tables principales :
- `restaurants` : Informations des restaurants
- `categories` : Catégories de plats
- `dishes` : Plats du menu
- `orders` : Commandes clients
- `order_items` : Détails des commandes

## 🔐 Sécurité

- Mots de passe hashés avec `password_hash()`
- Protection contre les injections SQL avec requêtes préparées
- Validation et échappement des données utilisateur
- Sessions sécurisées
- Upload d'images sécurisé

## 🐛 Dépannage

### Problèmes Courants
1. **Erreur de connexion BDD** : Vérifier `config/database.php`
2. **Images ne s'affichent pas** : Vérifier les permissions du dossier `uploads/`
3. **QR code ne fonctionne pas** : Vérifier l'URL de base dans la configuration

### Support
Pour toute question ou problème, consulter les commentaires dans le code source.

## 📝 Licence

Ce projet est développé pour un usage personnel/commercial selon les besoins du client.

---

**Version :** 1.0  
**Dernière mise à jour :** Août 2025  
**Développé par :** Assistant IA selon cahier des charges Angenor Blami
