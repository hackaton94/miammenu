<?php
/**
 * Fonctions d'authentification SuperAdmin - Version Sans Conflits
 * MiamMenu v2.0 - Sécurité Avancée
 * 
 * Version nettoyée sans conflits de fonctions
 */

require_once 'functions.php';

/**
 * Générer un ID public unique pour un restaurant
 */
function generate_unique_restaurant_id($restaurant_name) {
    $base = strtolower(trim($restaurant_name));
    $base = preg_replace('/[^a-z0-9]/', '-', $base);
    $base = preg_replace('/-+/', '-', $base);
    $base = trim($base, '-');
    $base = substr($base, 0, 20);
    
    $database = getDatabase();
    /** @var PDO $db */
    $db = $database->getConnection();
    $counter = 0;
    $id = $base;
    
    do {
        if ($counter > 0) {
            $id = $base . '-' . $counter;
        }
        
        $stmt = $db->prepare("SELECT id FROM restaurants WHERE public_id = ?");
        $stmt->execute([$id]);
        $exists = $stmt->fetch();
        
        $counter++;
    } while ($exists && $counter < 100);
    
    return $id;
}

/**
 * Vérifier la validité d'une session superadmin
 */
function verify_superadmin_session($superadmin_id) {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        $stmt = $db->prepare("SELECT id, is_active FROM superadmins WHERE id = ?");
        $stmt->execute([$superadmin_id]);
        $superadmin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $superadmin && $superadmin['is_active'];
    } catch (Exception $e) {
        error_log("Erreur vérification session superadmin: " . $e->getMessage());
        return false;
    }
}

/**
 * Connexion superadmin
 */
function login_superadmin($username, $password) {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        $stmt = $db->prepare("SELECT * FROM superadmins WHERE username = ? AND is_active = TRUE");
        $stmt->execute([$username]);
        $superadmin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($superadmin && password_verify($password, $superadmin['password_hash'])) {
            // Mettre à jour la dernière connexion
            $update_stmt = $db->prepare("UPDATE superadmins SET last_login = NOW() WHERE id = ?");
            $update_stmt->execute([$superadmin['id']]);
            
            // Créer la session
            $_SESSION['superadmin_id'] = $superadmin['id'];
            $_SESSION['superadmin_username'] = $superadmin['username'];
            $_SESSION['superadmin_email'] = $superadmin['email'];
            $_SESSION['superadmin_last_login'] = date('Y-m-d H:i:s');
            
            // Logger l'activité (utilise la fonction existante)
            if (function_exists('log_activity')) {
                log_activity('superadmin', $superadmin['id'], 'login', 'Connexion réussie', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
            }
            
            return [
                'success' => true,
                'user' => $superadmin,
                'message' => 'Connexion réussie'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Nom d\'utilisateur ou mot de passe incorrect'
        ];
    } catch (Exception $e) {
        error_log("Erreur connexion superadmin: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Erreur de connexion. Veuillez réessayer.'
        ];
    }
}

/**
 * Valider un code restaurateur
 */
function validate_restaurant_code($code) {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        $stmt = $db->prepare("SELECT * FROM restaurant_codes WHERE code = ? AND is_active = TRUE AND uses_remaining > 0");
        $stmt->execute([$code]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            return [
                'valid' => true,
                'message' => 'Code valide',
                'data' => $result
            ];
        } else {
            return [
                'valid' => false,
                'message' => 'Code invalide, expiré ou déjà utilisé.'
            ];
        }
    } catch (Exception $e) {
        error_log("Erreur validation code: " . $e->getMessage());
        return [
            'valid' => false,
            'message' => 'Erreur technique lors de la validation.'
        ];
    }
}

/**
 * Utiliser un code restaurateur
 */
function use_restaurant_code($code_id) {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        $stmt = $db->prepare("UPDATE restaurant_codes SET uses_remaining = uses_remaining - 1, last_used = NOW() WHERE id = ?");
        return $stmt->execute([$code_id]);
    } catch (Exception $e) {
        error_log("Erreur utilisation code: " . $e->getMessage());
        return false;
    }
}

/**
 * Créer un nouveau code restaurateur
 */
function create_restaurant_code($code, $max_uses = 1, $description = '') {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        $stmt = $db->prepare("INSERT INTO restaurant_codes (code, max_uses, uses_remaining, description, created_at) VALUES (?, ?, ?, ?, NOW())");
        $result = $stmt->execute([$code, $max_uses, $max_uses, $description]);
        
        if ($result) {
            $code_id = $db->lastInsertId();
            // Logger l'activité (utilise la fonction existante)
            if (function_exists('log_activity')) {
                log_activity('superadmin', $_SESSION['superadmin_id'] ?? 0, 'create_code', "Code créé: $code", $_SERVER['REMOTE_ADDR'] ?? 'unknown');
            }
            return $code_id;
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Erreur création code: " . $e->getMessage());
        return false;
    }
}

/**
 * Enregistrer un nouveau restaurant avec code de validation
 */
function register_restaurant_with_code($data) {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        
        // Valider le code
        $code_validation = validate_restaurant_code($data['registration_code']);
        if (!$code_validation['valid']) {
            return [
                'success' => false,
                'message' => $code_validation['message']
            ];
        }
        
        // Vérifier si l'email existe déjà
        $stmt = $db->prepare("SELECT id FROM restaurants WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            return [
                'success' => false,
                'message' => 'Un restaurant avec cet email existe déjà.'
            ];
        }
        
        // Générer un ID unique pour le restaurant
        $public_id = generate_unique_restaurant_id($data['name']);
        
        // Hasher le mot de passe
        $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Insérer le nouveau restaurant
        $insert_stmt = $db->prepare("
            INSERT INTO restaurants (
                public_id, name, email, phone, address, city, country, 
                password_hash, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        
        $result = $insert_stmt->execute([
            $public_id,
            $data['name'],
            $data['email'],
            $data['phone'],
            $data['address'],
            $data['city'],
            $data['country'],
            $password_hash
        ]);
        
        if ($result) {
            // Utiliser le code (décrémenter uses_remaining)
            use_restaurant_code($code_validation['data']['id']);
            
            // Logger l'activité
            if (function_exists('log_activity')) {
                log_activity('restaurant', $db->lastInsertId(), 'register', "Nouveau restaurant inscrit: {$data['name']}", $_SERVER['REMOTE_ADDR'] ?? 'unknown');
            }
            
            return [
                'success' => true,
                'message' => 'Inscription réussie ! Votre compte est en attente d\'approbation par l\'administrateur.'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Erreur lors de l\'inscription. Veuillez réessayer.'
            ];
        }
        
    } catch (Exception $e) {
        error_log("Erreur inscription restaurant: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Erreur technique. Veuillez réessayer plus tard.'
        ];
    }
}

/**
 * Approuver un restaurateur
 */
function approve_restaurant($restaurant_id, $superadmin_id) {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        
        // Récupérer les infos du restaurant
        $stmt = $db->prepare("SELECT * FROM restaurants WHERE id = ?");
        $stmt->execute([$restaurant_id]);
        $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$restaurant) {
            return false;
        }
        
        // Mettre à jour le statut
        $update_stmt = $db->prepare("UPDATE restaurants SET status = 'approved', approved_at = NOW(), approved_by = ? WHERE id = ?");
        $result = $update_stmt->execute([$superadmin_id, $restaurant_id]);
        
        if ($result) {
            // Envoyer email d'approbation (utilise la fonction du système email)
            if (function_exists('send_approval_email')) {
                send_approval_email($restaurant['email'], $restaurant['name']);
            }
            
            // Logger l'activité (utilise la fonction existante)
            if (function_exists('log_activity')) {
                log_activity('superadmin', $superadmin_id, 'approve_restaurant', "Restaurant approuvé: {$restaurant['name']}", $_SERVER['REMOTE_ADDR'] ?? 'unknown');
            }
            
            return true;
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Erreur approbation restaurant: " . $e->getMessage());
        return false;
    }
}

/**
 * Rejeter un restaurateur
 */
function reject_restaurant($restaurant_id, $superadmin_id, $reason = '') {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        
        // Récupérer les infos du restaurant
        $stmt = $db->prepare("SELECT * FROM restaurants WHERE id = ?");
        $stmt->execute([$restaurant_id]);
        $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$restaurant) {
            return false;
        }
        
        // Mettre à jour le statut
        $update_stmt = $db->prepare("UPDATE restaurants SET status = 'rejected', rejected_at = NOW(), rejected_by = ?, rejection_reason = ? WHERE id = ?");
        $result = $update_stmt->execute([$superadmin_id, $reason, $restaurant_id]);
        
        if ($result) {
            // Envoyer email de rejet (utilise la fonction du système email)
            if (function_exists('send_rejection_email')) {
                send_rejection_email($restaurant['email'], $restaurant['name'], $reason);
            }
            
            // Logger l'activité (utilise la fonction existante)
            if (function_exists('log_activity')) {
                log_activity('superadmin', $superadmin_id, 'reject_restaurant', "Restaurant rejeté: {$restaurant['name']} - Raison: $reason", $_SERVER['REMOTE_ADDR'] ?? 'unknown');
            }
            
            return true;
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Erreur rejet restaurant: " . $e->getMessage());
        return false;
    }
}

/**
 * Suspendre un restaurateur
 */
function suspend_restaurant($restaurant_id, $superadmin_id, $reason = '') {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        
        // Récupérer les infos du restaurant
        $stmt = $db->prepare("SELECT * FROM restaurants WHERE id = ?");
        $stmt->execute([$restaurant_id]);
        $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$restaurant) {
            return false;
        }
        
        // Mettre à jour le statut
        $update_stmt = $db->prepare("UPDATE restaurants SET status = 'suspended', suspended_at = NOW(), suspended_by = ?, suspension_reason = ? WHERE id = ?");
        $result = $update_stmt->execute([$superadmin_id, $reason, $restaurant_id]);
        
        if ($result) {
            // Logger l'activité (utilise la fonction existante)
            if (function_exists('log_activity')) {
                log_activity('superadmin', $superadmin_id, 'suspend_restaurant', "Restaurant suspendu: {$restaurant['name']} - Raison: $reason", $_SERVER['REMOTE_ADDR'] ?? 'unknown');
            }
            
            return true;
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Erreur suspension restaurant: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtenir les statistiques du dashboard
 */
function get_dashboard_stats() {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        
        $stats = [];
        
        // Total restaurants
        $stmt = $db->query("SELECT COUNT(*) as total FROM restaurants");
        $stats['total_restaurants'] = $stmt->fetchColumn();
        
        // Restaurants en attente
        $stmt = $db->query("SELECT COUNT(*) as pending FROM restaurants WHERE status = 'pending'");
        $stats['pending_restaurants'] = $stmt->fetchColumn();
        
        // Restaurants approuvés
        $stmt = $db->query("SELECT COUNT(*) as approved FROM restaurants WHERE status = 'approved'");
        $stats['approved_restaurants'] = $stmt->fetchColumn();
        
        // Restaurants rejetés
        $stmt = $db->query("SELECT COUNT(*) as rejected FROM restaurants WHERE status = 'rejected'");
        $stats['rejected_restaurants'] = $stmt->fetchColumn();
        
        // Restaurants en ligne (approximation - ceux actifs récemment)
        $stmt = $db->query("SELECT COUNT(*) as online FROM restaurants WHERE status = 'approved' AND is_active = TRUE");
        $stats['online_restaurants'] = $stmt->fetchColumn();
        
        return $stats;
    } catch (Exception $e) {
        error_log("Erreur récupération statistiques: " . $e->getMessage());
        return [
            'total_restaurants' => 0,
            'pending_restaurants' => 0,
            'approved_restaurants' => 0,
            'rejected_restaurants' => 0
        ];
    }
}

/**
 * Obtenir les restaurants en attente
 */
function get_pending_restaurants() {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        $stmt = $db->query("SELECT * FROM restaurants WHERE status = 'pending' ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Erreur récupération restaurants en attente: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtenir les logs d'activité récents
 */
function get_recent_activity_logs($limit = 10) {
    try {
        $database = getDatabase();
        /** @var PDO $db */
        $db = $database->getConnection();
        $stmt = $db->prepare("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Erreur récupération logs: " . $e->getMessage());
        return [];
    }
}

/**
 * Alias pour get_recent_activity_logs (compatibilité)
 */
function get_recent_activities($limit = 10) {
    return get_recent_activity_logs($limit);
}
?>
