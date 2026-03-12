<?php
/**
 * Système de gestion multilingue MiamMenu v2.0
 * Support Français/Anglais
 */

// Inclure la configuration pour accéder aux constantes
if (!defined('SUPPORTED_LANGUAGES')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

// Démarrer la session si pas déjà fait
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Obtenir la langue actuelle
 */
function getCurrentLanguage() {
    if (isset($_SESSION['language']) && in_array($_SESSION['language'], SUPPORTED_LANGUAGES)) {
        return $_SESSION['language'];
    }
    
    // Détecter la langue du navigateur
    if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
        $browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
        if (in_array($browserLang, SUPPORTED_LANGUAGES)) {
            return $browserLang;
        }
    }
    
    return DEFAULT_LANGUAGE;
}

/**
 * Définir la langue
 */
function setLanguage($lang) {
    if (in_array($lang, SUPPORTED_LANGUAGES)) {
        $_SESSION['language'] = $lang;
        return true;
    }
    return false;
}

/**
 * Traductions
 */
function getTranslations() {
    return [
        'fr' => [
            // Navigation
            'dashboard' => 'Tableau de bord',
            'menu' => 'Menu',
            'orders' => 'Commandes',
            'qr_code' => 'QR Code',
            'settings' => 'Paramètres',
            'logout' => 'Déconnexion',
            
            // Authentification
            'login' => 'Connexion',
            'register' => 'Inscription',
            'email' => 'Email',
            'password' => 'Mot de passe',
            'confirm_password' => 'Confirmer le mot de passe',
            'restaurant_name' => 'Nom du restaurant',
            'phone' => 'Téléphone',
            'address' => 'Adresse',
            'remember_me' => 'Se souvenir de moi',
            'forgot_password' => 'Mot de passe oublié ?',
            'create_account' => 'Créer un compte',
            'already_have_account' => 'Déjà un compte ?',
            'no_account' => 'Pas de compte ?',
            'please_fill_all_fields' => 'Veuillez remplir tous les champs.',
            'login_failed' => 'Email ou mot de passe incorrect.',
            'login_success' => 'Connexion réussie !',
            
            // Messages
            'welcome' => 'Bienvenue',
            'success' => 'Succès',
            'error' => 'Erreur',
            'warning' => 'Attention',
            'info' => 'Information',
            'loading' => 'Chargement...',
            'save' => 'Enregistrer',
            'cancel' => 'Annuler',
            'delete' => 'Supprimer',
            'edit' => 'Modifier',
            'add' => 'Ajouter',
            'close' => 'Fermer',
            'confirm' => 'Confirmer',
            
            // Menu
            'categories' => 'Catégories',
            'dishes' => 'Plats',
            'add_category' => 'Ajouter une catégorie',
            'add_dish' => 'Ajouter un plat',
            'category_name' => 'Nom de la catégorie',
            'category_description' => 'Description de la catégorie',
            'dish_name' => 'Nom du plat',
            'dish_description' => 'Description du plat',
            'price' => 'Prix',
            'available' => 'Disponible',
            'unavailable' => 'Indisponible',
            
            // QR Code
            'qr_statistics' => 'Statistiques QR',
            'total_scans' => 'Total des scans',
            'scans_today' => 'Scans aujourd\'hui',
            'scans_week' => 'Cette semaine',
            'scans_month' => 'Ce mois',
            'last_scan' => 'Dernier scan',
            'peak_hour' => 'Heure de pointe',
            'avg_daily' => 'Moyenne/jour',
            'download' => 'Télécharger',
            'print' => 'Imprimer',
            'copy_url' => 'Copier l\'URL',
            
            // Paramètres
            'general_settings' => 'Paramètres généraux',
            'restaurant_info' => 'Informations du restaurant',
            'appearance' => 'Apparence',
            'language' => 'Langue',
            'currency' => 'Devise',
            'timezone' => 'Fuseau horaire',
            'notifications' => 'Notifications',
            'security' => 'Sécurité',
            'change_password' => 'Changer le mot de passe',
            'current_password' => 'Mot de passe actuel',
            'new_password' => 'Nouveau mot de passe',
            'profile_updated' => 'Profil mis à jour avec succès',
            
            // Sélecteur de langue
            'choose_language' => 'Choisir la langue',
            'french' => 'Français',
            'english' => 'Anglais',
            'language_changed' => 'Langue changée avec succès'
        ],
        
        'en' => [
            // Navigation
            'dashboard' => 'Dashboard',
            'menu' => 'Menu',
            'orders' => 'Orders',
            'qr_code' => 'QR Code',
            'settings' => 'Settings',
            'logout' => 'Logout',
            
            // Authentication
            'login' => 'Login',
            'register' => 'Register',
            'email' => 'Email',
            'password' => 'Password',
            'confirm_password' => 'Confirm Password',
            'restaurant_name' => 'Restaurant Name',
            'phone' => 'Phone',
            'address' => 'Address',
            'remember_me' => 'Remember me',
            'forgot_password' => 'Forgot password?',
            'create_account' => 'Create account',
            'already_have_account' => 'Already have an account?',
            'no_account' => 'No account?',
            'please_fill_all_fields' => 'Please fill in all fields.',
            'login_failed' => 'Incorrect email or password.',
            'login_success' => 'Login successful!',
            
            // Messages
            'welcome' => 'Welcome',
            'success' => 'Success',
            'error' => 'Error',
            'warning' => 'Warning',
            'info' => 'Information',
            'loading' => 'Loading...',
            'save' => 'Save',
            'cancel' => 'Cancel',
            'delete' => 'Delete',
            'edit' => 'Edit',
            'add' => 'Add',
            'close' => 'Close',
            'confirm' => 'Confirm',
            
            // Menu
            'categories' => 'Categories',
            'dishes' => 'Dishes',
            'add_category' => 'Add Category',
            'add_dish' => 'Add Dish',
            'category_name' => 'Category Name',
            'category_description' => 'Category Description',
            'dish_name' => 'Dish Name',
            'dish_description' => 'Dish Description',
            'price' => 'Price',
            'available' => 'Available',
            'unavailable' => 'Unavailable',
            
            // QR Code
            'qr_statistics' => 'QR Statistics',
            'total_scans' => 'Total Scans',
            'scans_today' => 'Scans Today',
            'scans_week' => 'This Week',
            'scans_month' => 'This Month',
            'last_scan' => 'Last Scan',
            'peak_hour' => 'Peak Hour',
            'avg_daily' => 'Daily Average',
            'download' => 'Download',
            'print' => 'Print',
            'copy_url' => 'Copy URL',
            
            // Settings
            'general_settings' => 'General Settings',
            'restaurant_info' => 'Restaurant Information',
            'appearance' => 'Appearance',
            'language' => 'Language',
            'currency' => 'Currency',
            'timezone' => 'Timezone',
            'notifications' => 'Notifications',
            'security' => 'Security',
            'change_password' => 'Change Password',
            'current_password' => 'Current Password',
            'new_password' => 'New Password',
            'profile_updated' => 'Profile updated successfully',
            
            // Language selector
            'choose_language' => 'Choose Language',
            'french' => 'French',
            'english' => 'English',
            'language_changed' => 'Language changed successfully'
        ]
    ];
}

/**
 * Obtenir une traduction
 */
if (!function_exists('t')) {
    function t($key, $default = null) {
    $translations = getTranslations();
    $currentLang = getCurrentLanguage();
    
    if (isset($translations[$currentLang][$key])) {
        return $translations[$currentLang][$key];
    }
    
    // Fallback vers français si traduction anglaise manquante
    if ($currentLang !== 'fr' && isset($translations['fr'][$key])) {
        return $translations['fr'][$key];
    }
    
    return $default ?? $key;
    }
}

/**
 * Obtenir les informations de langue
 */
function getLanguageInfo($lang = null) {
    $lang = $lang ?? getCurrentLanguage();
    
    $languages = [
        'fr' => [
            'name' => 'Français',
            'flag' => '🇫🇷',
            'code' => 'fr',
            'direction' => 'ltr'
        ],
        'en' => [
            'name' => 'English',
            'flag' => '🇺🇸',
            'code' => 'en',
            'direction' => 'ltr'
        ]
    ];
    
    return $languages[$lang] ?? $languages['fr'];
}

/**
 * Générer le sélecteur de langue HTML
 */
function generateLanguageSelector($currentPage = '') {
    $currentLang = getCurrentLanguage();
    $languages = [
        'fr' => ['name' => 'Français', 'flag' => '🇫🇷'],
        'en' => ['name' => 'English', 'flag' => '🇺🇸']
    ];
    
    $html = '<div class="language-selector">';
    $html .= '<button class="language-toggle" onclick="toggleLanguageDropdown()">';
    $html .= '<span class="current-lang">';
    $html .= $languages[$currentLang]['flag'] . ' ' . $languages[$currentLang]['name'];
    $html .= '</span>';
    $html .= '<i class="fas fa-chevron-down"></i>';
    $html .= '</button>';
    
    $html .= '<div class="language-dropdown" id="languageDropdown">';
    foreach ($languages as $code => $info) {
        $active = $code === $currentLang ? 'active' : '';
        $html .= '<a href="?lang=' . $code . ($currentPage ? '&page=' . $currentPage : '') . '" class="language-option ' . $active . '">';
        $html .= $info['flag'] . ' ' . $info['name'];
        $html .= '</a>';
    }
    $html .= '</div>';
    $html .= '</div>';
    
    return $html;
}

// Traitement du changement de langue via GET
if (isset($_GET['lang']) && in_array($_GET['lang'], SUPPORTED_LANGUAGES)) {
    setLanguage($_GET['lang']);
    
    // Redirection pour nettoyer l'URL
    $redirect_url = $_SERVER['PHP_SELF'];
    if (isset($_GET['page'])) {
        $redirect_url .= '?page=' . $_GET['page'];
    }
    header('Location: ' . $redirect_url);
    exit;
}
