<?php
/**
 * Fonctions d'authentification et de sécurité
 * 
 * Ce fichier contient toutes les fonctions liées à l'authentification
 * des restaurateurs et à la sécurité de l'application.
 * 
 * @version 1.0
 * @author MiamMenu Team
 */

// Inclure la configuration si elle n'est pas déjà chargée
if (!defined('ROOT_PATH')) {
    require_once dirname(dirname(__FILE__)) . '/config/config.php';
}

// =====================================================
// FONCTIONS D'AUTHENTIFICATION
// =====================================================

/**
 * Inscrire un nouveau restaurant
 * 
 * @param array $data Données d'inscription
 * @return array Résultat de l'inscription
 */
function register_restaurant($data) {
    $db = getDatabase();
    
    // Validation des données
    $errors = [];
    
    if (empty($data['name'])) {
        $errors[] = "Le nom du restaurant est obligatoire.";
    }
    
    if (empty($data['email']) || !validate_email($data['email'])) {
        $errors[] = "Une adresse email valide est obligatoire.";
    }
    
    if (empty($data['password'])) {
        $errors[] = "Le mot de passe est obligatoire.";
    } else {
        $password_validation = validate_password($data['password']);
        if (!$password_validation['valid']) {
            $errors = array_merge($errors, $password_validation['errors']);
        }
    }
    
    if (!empty($data['phone']) && !validate_phone($data['phone'])) {
        $errors[] = "Le numéro de téléphone n'est pas valide.";
    }
    
    // Vérifier si l'email existe déjà
    if (empty($errors)) {
        $existing_restaurant = $db->selectOne(
            "SELECT id FROM restaurants WHERE email = ?",
            [$data['email']]
        );
        
        if ($existing_restaurant) {
            $errors[] = "Cette adresse email est déjà utilisée.";
        }
    }
    
    if (!empty($errors)) {
        return [
            'success' => false,
            'errors' => $errors
        ];
    }
    
    // Générer un ID public unique
    do {
        $public_id = strtolower(sanitize_input($data['name'])) . '-' . generate_unique_id(8);
        $public_id = preg_replace('/[^a-z0-9\-]/', '', $public_id);
        $existing_public_id = $db->selectOne(
            "SELECT id FROM restaurants WHERE public_id = ?",
            [$public_id]
        );
    } while ($existing_public_id);
    
    // Hasher le mot de passe
    $password_hash = hash_password($data['password']);
    
    // Insérer le restaurant
    $restaurant_id = $db->insert(
        "INSERT INTO restaurants (name, email, password_hash, phone, address, public_id, created_at, updated_at) 
         VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())",
        [
            $data['name'],
            $data['email'],
            $password_hash,
            $data['phone'] ?? null,
            $data['address'] ?? null,
            $public_id
        ]
    );
    
    if ($restaurant_id) {
        // Créer des catégories par défaut
        create_default_categories($restaurant_id);
        
        // Logger l'activité
        log_activity($restaurant_id, 'RESTAURANT', 'REGISTRATION', 'Inscription du restaurant');
        
        return [
            'success' => true,
            'restaurant_id' => $restaurant_id,
            'public_id' => $public_id
        ];
    } else {
        return [
            'success' => false,
            'errors' => ['Erreur lors de l\'inscription. Veuillez réessayer.']
        ];
    }
}

/**
 * Connecter un restaurant
 * 
 * @param string $email Email de connexion
 * @param string $password Mot de passe
 * @return array Résultat de la connexion
 */
function login_restaurant($email, $password) {
    $db = getDatabase();
    
    // Vérifier les tentatives de connexion
    if (is_login_blocked($email)) {
        return [
            'success' => false,
            'error' => 'Trop de tentatives de connexion. Réessayez dans ' . LOGIN_BLOCK_DURATION . ' minutes.'
        ];
    }
    
    // Récupérer le restaurant
    $restaurant = $db->selectOne(
        "SELECT id, name, email, password_hash, is_active, public_id 
         FROM restaurants 
         WHERE email = ?",
        [$email]
    );
    
    if (!$restaurant) {
        record_login_attempt($email, false);
        return [
            'success' => false,
            'error' => 'Email ou mot de passe incorrect.'
        ];
    }
    
    // Vérifier si le restaurant est actif
    if (!$restaurant['is_active']) {
        return [
            'success' => false,
            'error' => 'Compte désactivé. Contactez l\'administrateur.'
        ];
    }
    
    // Vérifier le mot de passe
    if (!verify_password($password, $restaurant['password_hash'])) {
        record_login_attempt($email, false);
        return [
            'success' => false,
            'error' => 'Email ou mot de passe incorrect.'
        ];
    }
    
    // Connexion réussie
    record_login_attempt($email, true);
    
    // Créer la session
    $_SESSION['restaurant_id'] = $restaurant['id'];
    $_SESSION['restaurant_name'] = $restaurant['name'];
    $_SESSION['restaurant_email'] = $restaurant['email'];
    $_SESSION['public_id'] = $restaurant['public_id'];
    $_SESSION['logged_in_at'] = time();
    
    // Régénérer l'ID de session pour la sécurité
    session_regenerate_id(true);
    
    // Logger l'activité
    log_activity($restaurant['id'], 'RESTAURANT', 'LOGIN', 'Connexion réussie');
    
    return [
        'success' => true,
        'restaurant' => [
            'id' => $restaurant['id'],
            'name' => $restaurant['name'],
            'email' => $restaurant['email'],
            'public_id' => $restaurant['public_id']
        ]
    ];
}

/**
 * Déconnecter un utilisateur
 */
function logout_user() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    // Logger la déconnexion si un utilisateur est connecté
    if (isset($_SESSION['restaurant_id'])) {
        log_activity($_SESSION['restaurant_id'], 'RESTAURANT', 'LOGOUT', 'Déconnexion');
    }
    
    // Détruire toutes les données de session
    $_SESSION = array();
    
    // Détruire le cookie de session si il existe
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Détruire la session
    session_destroy();
}

/**
 * Alias pour logout_user (compatibilité)
 */
function logout() {
    logout_user();
}

/**
 * Vérifier si un restaurant est connecté
 * 
 * @return bool True si connecté, false sinon
 */
function is_restaurant_logged_in() {
    return isset($_SESSION['restaurant_id']) && 
           isset($_SESSION['logged_in_at']) && 
           (time() - $_SESSION['logged_in_at']) < SESSION_LIFETIME;
}

/**
 * Obtenir les informations du restaurant connecté
 * 
 * @return array|null Informations du restaurant ou null
 */
function get_current_restaurant() {
    if (!is_restaurant_logged_in()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['restaurant_id'],
        'name' => $_SESSION['restaurant_name'],
        'email' => $_SESSION['restaurant_email'],
        'public_id' => $_SESSION['public_id']
    ];
}

/**
 * Rediriger vers la page de connexion si non connecté
 * 
 * @param string $redirect_url URL de redirection après connexion
 */
function require_login($redirect_url = null) {
    if (!is_restaurant_logged_in()) {
        if ($redirect_url) {
            $_SESSION['redirect_after_login'] = $redirect_url;
        }
        redirect(ADMIN_URL . '/login.php');
    }
}

// =====================================================
// FONCTIONS DE SÉCURITÉ AVANCÉES
// =====================================================

/**
 * Enregistrer une tentative de connexion
 * 
 * @param string $email Email utilisé
 * @param bool $success Succès de la tentative
 */
function record_login_attempt($email, $success) {
    $db = getDatabase();
    
    // Nettoyer les anciennes tentatives (plus de 24h)
    $db->execute(
        "DELETE FROM activity_logs 
         WHERE action = 'LOGIN_ATTEMPT' AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
    );
    
    // Enregistrer la tentative
    $db->insert(
        "INSERT INTO activity_logs (user_type, action, description, ip_address, metadata, created_at) 
         VALUES ('RESTAURANT', 'LOGIN_ATTEMPT', ?, ?, ?, NOW())",
        [
            $success ? 'Connexion réussie' : 'Échec de connexion',
            $_SERVER['REMOTE_ADDR'] ?? '',
            json_encode([
                'email' => $email,
                'success' => $success,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ])
        ]
    );
}

/**
 * Vérifier si les connexions sont bloquées pour un email
 * 
 * @param string $email Email à vérifier
 * @return bool True si bloqué, false sinon
 */
function is_login_blocked($email) {
    $db = getDatabase();
    
    // Compter les échecs dans la période de blocage
    $failed_attempts = $db->selectOne(
        "SELECT COUNT(*) as count 
         FROM activity_logs 
         WHERE action = 'LOGIN_ATTEMPT' 
           AND JSON_EXTRACT(metadata, '$.email') = ? 
           AND JSON_EXTRACT(metadata, '$.success') = false 
           AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)",
        [$email, LOGIN_BLOCK_DURATION]
    );
    
    return ($failed_attempts['count'] ?? 0) >= MAX_LOGIN_ATTEMPTS;
}

/**
 * Créer des catégories par défaut pour un nouveau restaurant
 * 
 * @param int $restaurant_id ID du restaurant
 */
function create_default_categories($restaurant_id) {
    $db = getDatabase();
    
    $default_categories = [
        ['name_fr' => 'Entrées', 'name_en' => 'Starters', 'position' => 1],
        ['name_fr' => 'Plats Principaux', 'name_en' => 'Main Courses', 'position' => 2],
        ['name_fr' => 'Desserts', 'name_en' => 'Desserts', 'position' => 3],
        ['name_fr' => 'Boissons', 'name_en' => 'Beverages', 'position' => 4]
    ];
    
    foreach ($default_categories as $category) {
        $db->insert(
            "INSERT INTO categories (restaurant_id, name_fr, name_en, position, created_at, updated_at) 
             VALUES (?, ?, ?, ?, NOW(), NOW())",
            [
                $restaurant_id,
                $category['name_fr'],
                $category['name_en'],
                $category['position']
            ]
        );
    }
}

/**
 * Logger une activité
 * 
 * @param int $restaurant_id ID du restaurant (optionnel)
 * @param string $user_type Type d'utilisateur
 * @param string $action Action effectuée
 * @param string $description Description de l'action
 * @param array $metadata Données supplémentaires
 */
function log_activity($restaurant_id, $user_type, $action, $description, $metadata = []) {
    $db = getDatabase();
    
    $db->insert(
        "INSERT INTO activity_logs (restaurant_id, user_type, action, description, ip_address, user_agent, metadata, created_at) 
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
        [
            $restaurant_id,
            $user_type,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            json_encode($metadata)
        ]
    );
}

// =====================================================
// FONCTIONS DE GESTION DES PERMISSIONS
// =====================================================

/**
 * Vérifier si un restaurant peut accéder à une ressource
 * 
 * @param int $resource_restaurant_id ID du restaurant propriétaire de la ressource
 * @param int $current_restaurant_id ID du restaurant connecté
 * @return bool True si autorisé, false sinon
 */
function can_access_resource($resource_restaurant_id, $current_restaurant_id = null) {
    if ($current_restaurant_id === null) {
        $current_restaurant_id = get_current_restaurant_id();
    }
    
    return $current_restaurant_id && $current_restaurant_id == $resource_restaurant_id;
}

/**
 * Vérifier et valider l'accès à une ressource
 * 
 * @param int $resource_restaurant_id ID du restaurant propriétaire
 * @throws Exception Si l'accès est refusé
 */
function validate_resource_access($resource_restaurant_id) {
    $current_restaurant_id = get_current_restaurant_id();
    
    if (!$current_restaurant_id) {
        throw new Exception("Authentification requise.");
    }
    
    if (!can_access_resource($resource_restaurant_id, $current_restaurant_id)) {
        throw new Exception("Accès refusé à cette ressource.");
    }
}

// =====================================================
// FONCTIONS DE RÉINITIALISATION DE MOT DE PASSE
// =====================================================

/**
 * Générer un token de réinitialisation de mot de passe
 * 
 * @param string $email Email du restaurant
 * @return array Résultat de la génération
 */
function generate_password_reset_token($email) {
    $db = getDatabase();
    
    // Vérifier que l'email existe
    $restaurant = $db->selectOne(
        "SELECT id, name FROM restaurants WHERE email = ? AND is_active = 1",
        [$email]
    );
    
    if (!$restaurant) {
        return [
            'success' => false,
            'error' => 'Aucun compte trouvé avec cette adresse email.'
        ];
    }
    
    // Générer un token unique
    $token = generate_secure_token(32);
    $expires_at = date('Y-m-d H:i:s', time() + 3600); // 1 heure
    
    // Supprimer les anciens tokens
    $db->execute(
        "DELETE FROM password_reset_tokens WHERE restaurant_id = ?",
        [$restaurant['id']]
    );
    
    // Créer la table si elle n'existe pas
    $db->execute("
        CREATE TABLE IF NOT EXISTS password_reset_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            restaurant_id INT NOT NULL,
            token VARCHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            used BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE,
            INDEX idx_token (token),
            INDEX idx_expires (expires_at)
        ) ENGINE=InnoDB
    ");
    
    // Insérer le nouveau token
    $db->insert(
        "INSERT INTO password_reset_tokens (restaurant_id, token, expires_at) VALUES (?, ?, ?)",
        [$restaurant['id'], $token, $expires_at]
    );
    
    // Logger l'activité
    log_activity($restaurant['id'], 'RESTAURANT', 'PASSWORD_RESET_REQUEST', 'Demande de réinitialisation de mot de passe');
    
    return [
        'success' => true,
        'token' => $token,
        'restaurant_name' => $restaurant['name']
    ];
}

/**
 * Réinitialiser un mot de passe avec un token
 * 
 * @param string $token Token de réinitialisation
 * @param string $new_password Nouveau mot de passe
 * @return array Résultat de la réinitialisation
 */
function reset_password_with_token($token, $new_password) {
    $db = getDatabase();
    
    // Valider le nouveau mot de passe
    $password_validation = validate_password($new_password);
    if (!$password_validation['valid']) {
        return [
            'success' => false,
            'errors' => $password_validation['errors']
        ];
    }
    
    // Vérifier le token
    $reset_token = $db->selectOne(
        "SELECT prt.*, r.id as restaurant_id, r.name 
         FROM password_reset_tokens prt
         JOIN restaurants r ON prt.restaurant_id = r.id
         WHERE prt.token = ? AND prt.expires_at > NOW() AND prt.used = FALSE",
        [$token]
    );
    
    if (!$reset_token) {
        return [
            'success' => false,
            'error' => 'Token invalide ou expiré.'
        ];
    }
    
    // Hasher le nouveau mot de passe
    $password_hash = hash_password($new_password);
    
    // Commencer une transaction
    $db->beginTransaction();
    
    try {
        // Mettre à jour le mot de passe
        $db->execute(
            "UPDATE restaurants SET password_hash = ?, updated_at = NOW() WHERE id = ?",
            [$password_hash, $reset_token['restaurant_id']]
        );
        
        // Marquer le token comme utilisé
        $db->execute(
            "UPDATE password_reset_tokens SET used = TRUE WHERE id = ?",
            [$reset_token['id']]
        );
        
        // Logger l'activité
        log_activity($reset_token['restaurant_id'], 'RESTAURANT', 'PASSWORD_RESET', 'Mot de passe réinitialisé');
        
        $db->commit();
        
        return [
            'success' => true,
            'message' => 'Mot de passe réinitialisé avec succès.'
        ];
        
    } catch (Exception $e) {
        $db->rollback();
        return [
            'success' => false,
            'error' => 'Erreur lors de la réinitialisation du mot de passe.'
        ];
    }
}

// =====================================================
// FONCTIONS DE MAINTENANCE DE SÉCURITÉ
// =====================================================

/**
 * Nettoyer les données de sécurité expirées
 */
function cleanup_security_data() {
    $db = getDatabase();
    
    // Nettoyer les tokens de réinitialisation expirés
    $db->execute("DELETE FROM password_reset_tokens WHERE expires_at < NOW()");
    
    // Nettoyer les logs d'activité anciens (plus de 90 jours)
    $db->execute("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
    
    // Nettoyer les tentatives de connexion anciennes (plus de 24h)
    $db->execute(
        "DELETE FROM activity_logs 
         WHERE action = 'LOGIN_ATTEMPT' AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
    );
}

// Exécuter le nettoyage automatiquement (1% de chance à chaque chargement)
if (rand(1, 100) === 1) {
    cleanup_security_data();
}
?>
