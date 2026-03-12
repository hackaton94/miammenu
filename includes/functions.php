<?php
/**
 * Fonctions utilitaires pour l'application MiamMenu
 * 
 * Ce fichier contient toutes les fonctions réutilisables
 * de l'application pour éviter la duplication de code.
 * 
 * @version 1.0
 * @author MiamMenu Team
 */

// Inclure la configuration si elle n'est pas déjà chargée
if (!defined('ROOT_PATH')) {
    require_once dirname(dirname(__FILE__)) . '/config/config.php';
}

// =====================================================
// FONCTIONS DE VALIDATION
// =====================================================

/**
 * Valider une adresse email
 * 
 * @param string $email Email à valider
 * @return bool True si valide, false sinon
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valider un mot de passe
 * 
 * @param string $password Mot de passe à valider
 * @param int $min_length Longueur minimale
 * @return array Résultat de validation avec erreurs
 */
function validate_password($password, $min_length = 6) {
    $errors = [];
    
    if (strlen($password) < $min_length) {
        $errors[] = "Le mot de passe doit contenir au moins $min_length caractères.";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une majuscule.";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une minuscule.";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins un chiffre.";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Valider un numéro de téléphone
 * 
 * @param string $phone Numéro à valider
 * @return bool True si valide, false sinon
 */
function validate_phone($phone) {
    // Supprimer tous les caractères non numériques sauf le +
    $cleaned = preg_replace('/[^+0-9]/', '', $phone);
    
    // Vérifier la longueur (entre 8 et 15 chiffres)
    $length = strlen(preg_replace('/[^0-9]/', '', $cleaned));
    return $length >= 8 && $length <= 15;
}

/**
 * Valider un prix
 * 
 * @param mixed $price Prix à valider
 * @return bool True si valide, false sinon
 */
function validate_price($price) {
    return is_numeric($price) && $price >= 0;
}

// =====================================================
// FONCTIONS DE SÉCURITÉ
// =====================================================

/**
 * Hasher un mot de passe de manière sécurisée
 * 
 * @param string $password Mot de passe en clair
 * @return string Mot de passe hashé
 */
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Vérifier un mot de passe
 * 
 * @param string $password Mot de passe en clair
 * @param string $hash Hash stocké en base
 * @return bool True si correct, false sinon
 */
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Nettoyer et sécuriser une chaîne de caractères
 * 
 * @param string $input Chaîne à nettoyer
 * @return string Chaîne nettoyée
 */
function sanitize_input($input) {
    return trim(htmlspecialchars(strip_tags($input), ENT_QUOTES, 'UTF-8'));
}

/**
 * Générer un token sécurisé
 * 
 * @param int $length Longueur du token
 * @return string Token généré
 */
function generate_secure_token($length = 32) {
    return bin2hex(random_bytes($length));
}

// =====================================================
// FONCTIONS DE GESTION DES FICHIERS
// =====================================================

/**
 * Valider un fichier uploadé
 * 
 * @param array $file Fichier $_FILES
 * @param array $allowed_types Types autorisés
 * @param int $max_size Taille maximale en octets
 * @return array Résultat de validation
 */
function validate_uploaded_file($file, $allowed_types = [], $max_size = MAX_FILE_SIZE) {
    $errors = [];
    
    // Vérifier qu'un fichier a été uploadé
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        $errors[] = "Aucun fichier sélectionné.";
        return ['valid' => false, 'errors' => $errors];
    }
    
    // Vérifier les erreurs d'upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errors[] = "Le fichier est trop volumineux.";
                break;
            case UPLOAD_ERR_PARTIAL:
                $errors[] = "Le fichier n'a été que partiellement uploadé.";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $errors[] = "Dossier temporaire manquant.";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $errors[] = "Impossible d'écrire le fichier.";
                break;
            default:
                $errors[] = "Erreur d'upload inconnue.";
        }
        return ['valid' => false, 'errors' => $errors];
    }
    
    // Vérifier la taille
    if ($file['size'] > $max_size) {
        $errors[] = "Le fichier est trop volumineux (max: " . format_file_size($max_size) . ").";
    }
    
    // Vérifier le type de fichier
    if (!empty($allowed_types)) {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowed_types)) {
            $errors[] = "Type de fichier non autorisé. Types acceptés : " . implode(', ', $allowed_types);
        }
    }
    
    // Vérifier que c'est bien un fichier uploadé
    if (!is_uploaded_file($file['tmp_name'])) {
        $errors[] = "Fichier invalide.";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'extension' => isset($extension) ? $extension : '',
        'size' => $file['size']
    ];
}

/**
 * Sauvegarder un fichier uploadé
 * 
 * @param array $file Fichier $_FILES
 * @param string $destination_dir Dossier de destination
 * @param string $new_name Nouveau nom (optionnel)
 * @return array Résultat de la sauvegarde
 */
function save_uploaded_file($file, $destination_dir, $new_name = null) {
    // Créer le dossier s'il n'existe pas
    if (!is_dir($destination_dir)) {
        mkdir($destination_dir, 0755, true);
    }
    
    // Générer un nom unique si pas spécifié
    if ($new_name === null) {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $new_name = uniqid() . '_' . time() . '.' . $extension;
    }
    
    $destination_path = $destination_dir . '/' . $new_name;
    
    // Déplacer le fichier
    if (move_uploaded_file($file['tmp_name'], $destination_path)) {
        return [
            'success' => true,
            'filename' => $new_name,
            'path' => $destination_path,
            'url' => str_replace(ROOT_PATH, BASE_URL, $destination_path)
        ];
    } else {
        return [
            'success' => false,
            'error' => 'Impossible de sauvegarder le fichier.'
        ];
    }
}

/**
 * Formater la taille d'un fichier
 * 
 * @param int $size Taille en octets
 * @return string Taille formatée
 */
function format_file_size($size) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $power = $size > 0 ? floor(log($size, 1024)) : 0;
    return number_format($size / pow(1024, $power), 2, '.', '') . ' ' . $units[$power];
}

// =====================================================
// FONCTIONS DE TRADUCTION ET LOCALISATION
// =====================================================

/**
 * Obtenir les traductions pour une langue
 * 
 * @param string $lang Code de langue (fr, en)
 * @return array Traductions
 */
function get_translations($lang = 'fr') {
    $translations = [
        'fr' => [
            // Navigation
            'home' => 'Accueil',
            'menu' => 'Menu',
            'orders' => 'Commandes',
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
            
            // Menu
            'categories' => 'Catégories',
            'dishes' => 'Plats',
            'add_category' => 'Ajouter une catégorie',
            'add_dish' => 'Ajouter un plat',
            'edit' => 'Modifier',
            'delete' => 'Supprimer',
            'name' => 'Nom',
            'description' => 'Description',
            'price' => 'Prix',
            'image' => 'Image',
            'ingredients' => 'Ingrédients',
            'vegetarian' => 'Végétarien',
            'vegan' => 'Vegan',
            'spicy' => 'Épicé',
            
            // Commandes
            'new_orders' => 'Nouvelles commandes',
            'order_number' => 'N° Commande',
            'table_number' => 'N° Table',
            'customer_name' => 'Nom du client',
            'total' => 'Total',
            'status' => 'Statut',
            'items' => 'Articles',
            'quantity' => 'Quantité',
            
            // Statuts de commande
            'status_new' => 'Nouvelle',
            'status_confirmed' => 'Confirmée',
            'status_preparing' => 'En préparation',
            'status_ready' => 'Prête',
            'status_served' => 'Servie',
            'status_cancelled' => 'Annulée',
            
            // Actions
            'save' => 'Enregistrer',
            'cancel' => 'Annuler',
            'confirm' => 'Confirmer',
            'add_to_cart' => 'Ajouter au panier',
            'view_cart' => 'Voir le panier',
            'place_order' => 'Passer commande',
            'select_language' => 'Choisir la langue',
            
            // Messages
            'welcome' => 'Bienvenue',
            'no_items' => 'Aucun élément trouvé',
            'loading' => 'Chargement...',
            'success' => 'Succès',
            'error' => 'Erreur',
            'required_field' => 'Champ obligatoire',
            
            // Client
            'scan_qr_code' => 'Scannez le QR code',
            'select_table' => 'Sélectionnez votre table',
            'enter_name' => 'Votre nom (optionnel)',
            'cart_empty' => 'Votre panier est vide',
            'order_placed' => 'Commande passée avec succès',
            'order_confirmation' => 'Confirmation de commande'
        ],
        
        'en' => [
            // Navigation
            'home' => 'Home',
            'menu' => 'Menu',
            'orders' => 'Orders',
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
            
            // Menu
            'categories' => 'Categories',
            'dishes' => 'Dishes',
            'add_category' => 'Add Category',
            'add_dish' => 'Add Dish',
            'edit' => 'Edit',
            'delete' => 'Delete',
            'name' => 'Name',
            'description' => 'Description',
            'price' => 'Price',
            'image' => 'Image',
            'ingredients' => 'Ingredients',
            'vegetarian' => 'Vegetarian',
            'vegan' => 'Vegan',
            'spicy' => 'Spicy',
            
            // Orders
            'new_orders' => 'New Orders',
            'order_number' => 'Order #',
            'table_number' => 'Table #',
            'customer_name' => 'Customer Name',
            'total' => 'Total',
            'status' => 'Status',
            'items' => 'Items',
            'quantity' => 'Quantity',
            
            // Order statuses
            'status_new' => 'New',
            'status_confirmed' => 'Confirmed',
            'status_preparing' => 'Preparing',
            'status_ready' => 'Ready',
            'status_served' => 'Served',
            'status_cancelled' => 'Cancelled',
            
            // Actions
            'save' => 'Save',
            'cancel' => 'Cancel',
            'confirm' => 'Confirm',
            'add_to_cart' => 'Add to Cart',
            'view_cart' => 'View Cart',
            'place_order' => 'Place Order',
            'select_language' => 'Select Language',
            
            // Messages
            'welcome' => 'Welcome',
            'no_items' => 'No items found',
            'loading' => 'Loading...',
            'success' => 'Success',
            'error' => 'Error',
            'required_field' => 'Required field',
            
            // Client
            'scan_qr_code' => 'Scan QR Code',
            'select_table' => 'Select your table',
            'enter_name' => 'Your name (optional)',
            'cart_empty' => 'Your cart is empty',
            'order_placed' => 'Order placed successfully',
            'order_confirmation' => 'Order Confirmation'
        ]
    ];
    
    return isset($translations[$lang]) ? $translations[$lang] : $translations['fr'];
}

/**
 * Traduire un texte
 * 
 * @param string $key Clé de traduction
 * @param string $lang Langue (optionnel, utilise la session)
 * @return string Texte traduit
 */
function t($key, $lang = null) {
    if ($lang === null) {
        $lang = isset($_SESSION['language']) ? $_SESSION['language'] : DEFAULT_LANGUAGE;
    }
    
    $translations = get_translations($lang);
    return isset($translations[$key]) ? $translations[$key] : $key;
}

/**
 * Obtenir le texte multilingue d'un champ
 * 
 * @param array $data Données avec champs _fr et _en
 * @param string $field Nom du champ
 * @param string $lang Langue
 * @return string Texte dans la langue demandée
 */
function get_multilingual_field($data, $field, $lang = null) {
    if ($lang === null) {
        $lang = isset($_SESSION['language']) ? $_SESSION['language'] : DEFAULT_LANGUAGE;
    }
    
    $field_lang = $field . '_' . $lang;
    $field_default = $field . '_fr';
    
    if (isset($data[$field_lang]) && !empty($data[$field_lang])) {
        return $data[$field_lang];
    } elseif (isset($data[$field_default]) && !empty($data[$field_default])) {
        return $data[$field_default];
    }
    
    return '';
}

// =====================================================
// FONCTIONS DE GÉNÉRATION QR CODE
// =====================================================

/**
 * Générer un QR code
 * 
 * @param string $data Données à encoder
 * @param string $filename Nom du fichier (optionnel)
 * @return array Résultat de la génération
 */
function generate_qr_code($data, $filename = null) {
    // Pour cette version simple, on utilise une API externe
    // En production, vous pourriez utiliser une librairie PHP comme endroid/qr-code
    
    if ($filename === null) {
        $filename = 'qr_' . uniqid() . '.png';
    }
    
    $qr_api_url = "https://api.qrserver.com/v1/create-qr-code/?size=" . QR_CODE_SIZE . "x" . QR_CODE_SIZE . "&data=" . urlencode($data);
    
    $qr_dir = UPLOADS_PATH . '/qrcodes';
    if (!is_dir($qr_dir)) {
        mkdir($qr_dir, 0755, true);
    }
    
    $qr_path = $qr_dir . '/' . $filename;
    
    // Télécharger l'image QR
    $qr_data = file_get_contents($qr_api_url);
    
    if ($qr_data !== false && file_put_contents($qr_path, $qr_data)) {
        return [
            'success' => true,
            'filename' => $filename,
            'path' => $qr_path,
            'url' => UPLOADS_URL . '/qrcodes/' . $filename
        ];
    } else {
        return [
            'success' => false,
            'error' => 'Impossible de générer le QR code.'
        ];
    }
}

// =====================================================
// FONCTIONS DE STATISTIQUES
// =====================================================

/**
 * Obtenir les statistiques d'un restaurant
 * 
 * @param int $restaurant_id ID du restaurant
 * @param string $period Période (today, week, month, year)
 * @return array Statistiques
 */
function get_restaurant_stats($restaurant_id, $period = 'today') {
    $db = getDatabase();
    
    // Définir la période
    $date_condition = '';
    switch ($period) {
        case 'today':
            $date_condition = "DATE(created_at) = CURDATE()";
            break;
        case 'week':
            $date_condition = "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $date_condition = "created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
        case 'year':
            $date_condition = "created_at >= DATE_SUB(NOW(), INTERVAL 365 DAY)";
            break;
        default:
            $date_condition = "1=1";
    }
    
    // Statistiques des commandes
    $query = "
        SELECT 
            COUNT(*) as total_orders,
            SUM(total) as total_revenue,
            AVG(total) as average_order_value,
            COUNT(DISTINCT table_number) as unique_tables
        FROM orders 
        WHERE restaurant_id = ? AND status != 'CANCELLED' AND $date_condition
    ";
    
    $stats = $db->selectOne($query, [$restaurant_id]);
    
    // Plats les plus populaires
    $popular_dishes_query = "
        SELECT 
            d.name_fr as dish_name,
            SUM(oi.quantity) as total_quantity,
            SUM(oi.total_price) as total_revenue
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN dishes d ON oi.dish_id = d.id
        WHERE o.restaurant_id = ? AND o.status != 'CANCELLED' AND $date_condition
        GROUP BY oi.dish_id, d.name_fr
        ORDER BY total_quantity DESC
        LIMIT 5
    ";
    
    $popular_dishes = $db->select($popular_dishes_query, [$restaurant_id]);
    
    return [
        'total_orders' => (int)($stats['total_orders'] ?? 0),
        'total_revenue' => (float)($stats['total_revenue'] ?? 0),
        'average_order_value' => (float)($stats['average_order_value'] ?? 0),
        'unique_tables' => (int)($stats['unique_tables'] ?? 0),
        'popular_dishes' => $popular_dishes
    ];
}

// =====================================================
// FONCTIONS DE NOTIFICATION
// =====================================================

/**
 * Envoyer une notification (placeholder pour future implémentation)
 * 
 * @param int $restaurant_id ID du restaurant
 * @param string $type Type de notification
 * @param array $data Données de la notification
 * @return bool Succès de l'envoi
 */
function send_notification($restaurant_id, $type, $data = []) {
    // Pour cette version simple, on log juste la notification
    // En production, vous pourriez implémenter WebSockets, push notifications, etc.
    
    $log_message = "NOTIFICATION - Restaurant: $restaurant_id, Type: $type, Data: " . json_encode($data);
    error_log($log_message);
    
    return true;
}

// =====================================================
// FONCTIONS DE CACHE SIMPLE
// =====================================================

/**
 * Mettre en cache une valeur
 * 
 * @param string $key Clé du cache
 * @param mixed $value Valeur à cacher
 * @param int $ttl Durée de vie en secondes
 * @return bool Succès de la mise en cache
 */
function cache_set($key, $value, $ttl = 3600) {
    $cache_dir = ROOT_PATH . '/cache';
    if (!is_dir($cache_dir)) {
        mkdir($cache_dir, 0755, true);
    }
    
    $cache_file = $cache_dir . '/' . md5($key) . '.cache';
    $cache_data = [
        'value' => $value,
        'expires' => time() + $ttl
    ];
    
    return file_put_contents($cache_file, serialize($cache_data)) !== false;
}

/**
 * Récupérer une valeur du cache
 * 
 * @param string $key Clé du cache
 * @return mixed Valeur du cache ou false si expiré/inexistant
 */
function cache_get($key) {
    $cache_dir = ROOT_PATH . '/cache';
    $cache_file = $cache_dir . '/' . md5($key) . '.cache';
    
    if (!file_exists($cache_file)) {
        return false;
    }
    
    $cache_data = unserialize(file_get_contents($cache_file));
    
    if ($cache_data['expires'] < time()) {
        unlink($cache_file);
        return false;
    }
    
    return $cache_data['value'];
}

/**
 * Supprimer une entrée du cache
 * 
 * @param string $key Clé du cache
 * @return bool Succès de la suppression
 */
function cache_delete($key) {
    $cache_dir = ROOT_PATH . '/cache';
    $cache_file = $cache_dir . '/' . md5($key) . '.cache';
    
    if (file_exists($cache_file)) {
        return unlink($cache_file);
    }
    
    return true;
}
?>
