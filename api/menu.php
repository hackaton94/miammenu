<?php
/**
 * API pour la gestion des menus
 * 
 * Cette API permet de récupérer les menus publics des restaurants
 * et de gérer les plats côté administration.
 * 
 * @version 1.0
 * @author MiamMenu Team
 */

// Inclure la configuration
require_once dirname(__DIR__) . '/config/config.php';

// Headers pour l'API REST
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Gérer les requêtes OPTIONS (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Fonction pour retourner une réponse JSON
function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Fonction pour retourner une erreur JSON
function json_error($message, $status_code = 400) {
    json_response(['success' => false, 'error' => $message], $status_code);
}

// Fonction pour retourner un succès JSON
function json_success($data = [], $message = '') {
    $response = ['success' => true];
    if (!empty($message)) {
        $response['message'] = $message;
    }
    if (!empty($data)) {
        $response = array_merge($response, $data);
    }
    json_response($response);
}

try {
    $db = getDatabase();
    $method = $_SERVER['REQUEST_METHOD'];
    $path_info = $_SERVER['PATH_INFO'] ?? '';
    
    // Analyser l'URL pour extraire les paramètres
    $path_parts = array_filter(explode('/', $path_info));
    $action = $path_parts[0] ?? '';
    $id = isset($path_parts[1]) ? (int)$path_parts[1] : null;
    
    switch ($method) {
        case 'GET':
            if ($action === 'public') {
                // Menu public pour les clients
                get_public_menu($db);
            } elseif ($action === 'categories') {
                // Récupérer les catégories
                get_categories($db);
            } elseif ($action === 'dishes') {
                // Récupérer les plats
                get_dishes($db);
            } else {
                // Menu complet pour l'administration
                get_admin_menu($db);
            }
            break;
            
        case 'POST':
            if ($action === 'dishes') {
                // Créer un nouveau plat
                create_dish($db);
            } elseif ($action === 'categories') {
                // Créer une nouvelle catégorie
                create_category($db);
            } else {
                json_error('Action non supportée');
            }
            break;
            
        case 'PUT':
            if ($action === 'dishes' && $id) {
                // Mettre à jour un plat
                update_dish($db, $id);
            } elseif ($action === 'categories' && $id) {
                // Mettre à jour une catégorie
                update_category($db, $id);
            } else {
                json_error('Action ou ID manquant');
            }
            break;
            
        case 'DELETE':
            if ($action === 'dishes' && $id) {
                // Supprimer un plat
                delete_dish($db, $id);
            } elseif ($action === 'categories' && $id) {
                // Supprimer une catégorie
                delete_category($db, $id);
            } else {
                json_error('Action ou ID manquant');
            }
            break;
            
        default:
            json_error('Méthode non supportée', 405);
    }
    
} catch (Exception $e) {
    error_log("Erreur API Menu: " . $e->getMessage());
    json_error('Erreur serveur interne', 500);
}

/**
 * Récupérer le menu public d'un restaurant
 */
function get_public_menu($db) {
    $restaurant_id = $_GET['restaurant_id'] ?? null;
    $language = $_GET['language'] ?? 'fr';
    
    if (!$restaurant_id) {
        json_error('ID du restaurant requis');
    }
    
    // Vérifier que le restaurant existe et est actif
    $restaurant = $db->selectOne(
        "SELECT * FROM restaurants WHERE id = ? AND is_active = 1",
        [$restaurant_id]
    );
    
    if (!$restaurant) {
        json_error('Restaurant non trouvé ou inactif', 404);
    }
    
    // Récupérer les catégories avec leurs plats
    $categories = $db->select(
        "SELECT 
            c.id,
            CASE WHEN ? = 'en' AND c.name_en IS NOT NULL AND c.name_en != '' 
                 THEN c.name_en 
                 ELSE c.name_fr 
            END as name,
            c.description_fr,
            c.description_en,
            c.display_order,
            c.icon
         FROM categories c
         WHERE c.restaurant_id = ? AND c.is_active = 1
         ORDER BY c.display_order, c.name_fr",
        [$language, $restaurant_id]
    );
    
    // Pour chaque catégorie, récupérer les plats disponibles
    foreach ($categories as &$category) {
        $dishes = $db->select(
            "SELECT 
                d.id,
                CASE WHEN ? = 'en' AND d.name_en IS NOT NULL AND d.name_en != '' 
                     THEN d.name_en 
                     ELSE d.name_fr 
                END as name,
                CASE WHEN ? = 'en' AND d.description_en IS NOT NULL AND d.description_en != '' 
                     THEN d.description_en 
                     ELSE d.description_fr 
                END as description,
                d.price,
                d.image,
                d.is_vegetarian,
                d.is_vegan,
                d.is_spicy,
                d.allergens,
                d.preparation_time,
                d.display_order
             FROM dishes d
             WHERE d.category_id = ? AND d.is_active = 1 AND d.is_available = 1
             ORDER BY d.display_order, d.name_fr",
            [$language, $language, $category['id']]
        );
        
        // Convertir les types et formater les données
        foreach ($dishes as &$dish) {
            $dish['id'] = (int)$dish['id'];
            $dish['price'] = (float)$dish['price'];
            $dish['is_vegetarian'] = (bool)$dish['is_vegetarian'];
            $dish['is_vegan'] = (bool)$dish['is_vegan'];
            $dish['is_spicy'] = (bool)$dish['is_spicy'];
            $dish['preparation_time'] = (int)$dish['preparation_time'];
            $dish['display_order'] = (int)$dish['display_order'];
            
            // Formater l'URL de l'image
            if ($dish['image']) {
                $dish['image_url'] = BASE_URL . '/uploads/dishes/' . $dish['image'];
            } else {
                $dish['image_url'] = BASE_URL . '/assets/images/no-image.jpg';
            }
            
            // Parser les allergènes
            $dish['allergens'] = $dish['allergens'] ? explode(',', $dish['allergens']) : [];
        }
        
        $category['dishes'] = $dishes;
        $category['dishes_count'] = count($dishes);
        
        // Convertir les types
        $category['id'] = (int)$category['id'];
        $category['display_order'] = (int)$category['display_order'];
    }
    
    // Informations du restaurant
    $restaurant_info = [
        'id' => (int)$restaurant['id'],
        'name' => $restaurant['name'],
        'description' => $restaurant['description'],
        'phone' => $restaurant['phone'],
        'address' => $restaurant['address'],
        'opening_hours' => json_decode($restaurant['opening_hours'], true),
        'tax_rate' => (float)$restaurant['tax_rate'],
        'currency' => $restaurant['currency'] ?: 'EUR',
        'logo' => $restaurant['logo'] ? BASE_URL . '/uploads/logos/' . $restaurant['logo'] : null
    ];
    
    json_success([
        'restaurant' => $restaurant_info,
        'categories' => $categories,
        'language' => $language,
        'generated_at' => date('Y-m-d H:i:s')
    ]);
}

/**
 * Récupérer le menu pour l'administration
 */
function get_admin_menu($db) {
    // Vérification de l'authentification (session)
    session_start();
    if (!isset($_SESSION['restaurant_id'])) {
        json_error('Authentification requise', 401);
    }
    
    $restaurant_id = $_SESSION['restaurant_id'];
    
    // Récupérer toutes les catégories (actives et inactives)
    $categories = $db->select(
        "SELECT 
            c.*,
            COUNT(d.id) as dishes_count,
            COUNT(CASE WHEN d.is_active = 1 THEN 1 END) as active_dishes_count
         FROM categories c
         LEFT JOIN dishes d ON c.id = d.category_id
         WHERE c.restaurant_id = ?
         GROUP BY c.id
         ORDER BY c.display_order, c.name_fr",
        [$restaurant_id]
    );
    
    // Pour chaque catégorie, récupérer tous les plats
    foreach ($categories as &$category) {
        $dishes = $db->select(
            "SELECT * FROM dishes 
             WHERE category_id = ? 
             ORDER BY display_order, name_fr",
            [$category['id']]
        );
        
        // Convertir les types
        foreach ($dishes as &$dish) {
            $dish['id'] = (int)$dish['id'];
            $dish['category_id'] = (int)$dish['category_id'];
            $dish['price'] = (float)$dish['price'];
            $dish['is_active'] = (bool)$dish['is_active'];
            $dish['is_available'] = (bool)$dish['is_available'];
            $dish['is_vegetarian'] = (bool)$dish['is_vegetarian'];
            $dish['is_vegan'] = (bool)$dish['is_vegan'];
            $dish['is_spicy'] = (bool)$dish['is_spicy'];
            $dish['preparation_time'] = (int)$dish['preparation_time'];
            $dish['display_order'] = (int)$dish['display_order'];
            
            if ($dish['image']) {
                $dish['image_url'] = BASE_URL . '/uploads/dishes/' . $dish['image'];
            }
        }
        
        $category['dishes'] = $dishes;
        
        // Convertir les types pour la catégorie
        $category['id'] = (int)$category['id'];
        $category['restaurant_id'] = (int)$category['restaurant_id'];
        $category['is_active'] = (bool)$category['is_active'];
        $category['display_order'] = (int)$category['display_order'];
        $category['dishes_count'] = (int)$category['dishes_count'];
        $category['active_dishes_count'] = (int)$category['active_dishes_count'];
    }
    
    json_success([
        'categories' => $categories,
        'total_categories' => count($categories),
        'total_dishes' => array_sum(array_column($categories, 'dishes_count'))
    ]);
}

/**
 * Récupérer les catégories
 */
function get_categories($db) {
    session_start();
    if (!isset($_SESSION['restaurant_id'])) {
        json_error('Authentification requise', 401);
    }
    
    $restaurant_id = $_SESSION['restaurant_id'];
    
    $categories = $db->select(
        "SELECT * FROM categories 
         WHERE restaurant_id = ? 
         ORDER BY display_order, name_fr",
        [$restaurant_id]
    );
    
    foreach ($categories as &$category) {
        $category['id'] = (int)$category['id'];
        $category['restaurant_id'] = (int)$category['restaurant_id'];
        $category['is_active'] = (bool)$category['is_active'];
        $category['display_order'] = (int)$category['display_order'];
    }
    
    json_success(['categories' => $categories]);
}

/**
 * Récupérer les plats
 */
function get_dishes($db) {
    session_start();
    if (!isset($_SESSION['restaurant_id'])) {
        json_error('Authentification requise', 401);
    }
    
    $restaurant_id = $_SESSION['restaurant_id'];
    $category_id = $_GET['category_id'] ?? null;
    
    $query = "SELECT d.*, c.name_fr as category_name 
              FROM dishes d 
              JOIN categories c ON d.category_id = c.id 
              WHERE c.restaurant_id = ?";
    $params = [$restaurant_id];
    
    if ($category_id) {
        $query .= " AND d.category_id = ?";
        $params[] = $category_id;
    }
    
    $query .= " ORDER BY d.display_order, d.name_fr";
    
    $dishes = $db->select($query, $params);
    
    foreach ($dishes as &$dish) {
        $dish['id'] = (int)$dish['id'];
        $dish['category_id'] = (int)$dish['category_id'];
        $dish['price'] = (float)$dish['price'];
        $dish['is_active'] = (bool)$dish['is_active'];
        $dish['is_available'] = (bool)$dish['is_available'];
        $dish['is_vegetarian'] = (bool)$dish['is_vegetarian'];
        $dish['is_vegan'] = (bool)$dish['is_vegan'];
        $dish['is_spicy'] = (bool)$dish['is_spicy'];
        $dish['preparation_time'] = (int)$dish['preparation_time'];
        $dish['display_order'] = (int)$dish['display_order'];
        
        if ($dish['image']) {
            $dish['image_url'] = BASE_URL . '/uploads/dishes/' . $dish['image'];
        }
    }
    
    json_success(['dishes' => $dishes]);
}

/**
 * Créer un nouveau plat
 */
function create_dish($db) {
    session_start();
    if (!isset($_SESSION['restaurant_id'])) {
        json_error('Authentification requise', 401);
    }
    
    $restaurant_id = $_SESSION['restaurant_id'];
    
    // Récupérer les données JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        json_error('Données JSON invalides');
    }
    
    // Validation des données requises
    $required_fields = ['category_id', 'name_fr', 'price'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            json_error("Le champ '$field' est requis");
        }
    }
    
    // Vérifier que la catégorie appartient au restaurant
    $category = $db->selectOne(
        "SELECT * FROM categories WHERE id = ? AND restaurant_id = ?",
        [$input['category_id'], $restaurant_id]
    );
    
    if (!$category) {
        json_error('Catégorie non trouvée');
    }
    
    // Validation du prix
    if (!is_numeric($input['price']) || $input['price'] < 0) {
        json_error('Prix invalide');
    }
    
    // Préparer les données
    $data = [
        'category_id' => (int)$input['category_id'],
        'name_fr' => sanitize_input($input['name_fr']),
        'name_en' => sanitize_input($input['name_en'] ?? ''),
        'description_fr' => sanitize_input($input['description_fr'] ?? ''),
        'description_en' => sanitize_input($input['description_en'] ?? ''),
        'price' => (float)$input['price'],
        'is_vegetarian' => (bool)($input['is_vegetarian'] ?? false),
        'is_vegan' => (bool)($input['is_vegan'] ?? false),
        'is_spicy' => (bool)($input['is_spicy'] ?? false),
        'allergens' => sanitize_input($input['allergens'] ?? ''),
        'preparation_time' => (int)($input['preparation_time'] ?? 0),
        'display_order' => (int)($input['display_order'] ?? 0),
        'is_active' => (bool)($input['is_active'] ?? true),
        'is_available' => (bool)($input['is_available'] ?? true)
    ];
    
    // Insérer le plat
    $dish_id = $db->insert(
        "INSERT INTO dishes (
            category_id, name_fr, name_en, description_fr, description_en, 
            price, is_vegetarian, is_vegan, is_spicy, allergens, 
            preparation_time, display_order, is_active, is_available, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
        array_values($data)
    );
    
    if (!$dish_id) {
        json_error('Erreur lors de la création du plat');
    }
    
    // Logger l'activité
    log_activity($restaurant_id, 'RESTAURANT', 'DISH_CREATED', 
        "Nouveau plat créé: {$data['name_fr']}", [
            'dish_id' => $dish_id,
            'category_id' => $data['category_id']
        ]
    );
    
    json_success(['dish_id' => $dish_id], 'Plat créé avec succès');
}

/**
 * Mettre à jour un plat
 */
function update_dish($db, $dish_id) {
    session_start();
    if (!isset($_SESSION['restaurant_id'])) {
        json_error('Authentification requise', 401);
    }
    
    $restaurant_id = $_SESSION['restaurant_id'];
    
    // Vérifier que le plat appartient au restaurant
    $dish = $db->selectOne(
        "SELECT d.* FROM dishes d 
         JOIN categories c ON d.category_id = c.id 
         WHERE d.id = ? AND c.restaurant_id = ?",
        [$dish_id, $restaurant_id]
    );
    
    if (!$dish) {
        json_error('Plat non trouvé', 404);
    }
    
    // Récupérer les données JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        json_error('Données JSON invalides');
    }
    
    // Champs modifiables
    $allowed_fields = [
        'category_id', 'name_fr', 'name_en', 'description_fr', 'description_en',
        'price', 'is_vegetarian', 'is_vegan', 'is_spicy', 'allergens',
        'preparation_time', 'display_order', 'is_active', 'is_available'
    ];
    
    $updates = [];
    $params = [];
    
    foreach ($allowed_fields as $field) {
        if (isset($input[$field])) {
            if ($field === 'category_id') {
                // Vérifier que la nouvelle catégorie appartient au restaurant
                $category = $db->selectOne(
                    "SELECT * FROM categories WHERE id = ? AND restaurant_id = ?",
                    [$input[$field], $restaurant_id]
                );
                if (!$category) {
                    json_error('Catégorie non trouvée');
                }
            }
            
            if ($field === 'price' && (!is_numeric($input[$field]) || $input[$field] < 0)) {
                json_error('Prix invalide');
            }
            
            $updates[] = "$field = ?";
            
            if (in_array($field, ['is_vegetarian', 'is_vegan', 'is_spicy', 'is_active', 'is_available'])) {
                $params[] = (bool)$input[$field];
            } elseif (in_array($field, ['category_id', 'preparation_time', 'display_order'])) {
                $params[] = (int)$input[$field];
            } elseif ($field === 'price') {
                $params[] = (float)$input[$field];
            } else {
                $params[] = sanitize_input($input[$field]);
            }
        }
    }
    
    if (empty($updates)) {
        json_error('Aucune donnée à mettre à jour');
    }
    
    // Ajouter la mise à jour du timestamp
    $updates[] = "updated_at = NOW()";
    $params[] = $dish_id;
    
    // Exécuter la mise à jour
    $result = $db->execute(
        "UPDATE dishes SET " . implode(', ', $updates) . " WHERE id = ?",
        $params
    );
    
    if ($result === false) {
        json_error('Erreur lors de la mise à jour');
    }
    
    // Logger l'activité
    log_activity($restaurant_id, 'RESTAURANT', 'DISH_UPDATED', 
        "Plat modifié: {$dish['name_fr']}", [
            'dish_id' => $dish_id
        ]
    );
    
    json_success([], 'Plat mis à jour avec succès');
}

/**
 * Supprimer un plat (soft delete)
 */
function delete_dish($db, $dish_id) {
    session_start();
    if (!isset($_SESSION['restaurant_id'])) {
        json_error('Authentification requise', 401);
    }
    
    $restaurant_id = $_SESSION['restaurant_id'];
    
    // Vérifier que le plat appartient au restaurant
    $dish = $db->selectOne(
        "SELECT d.* FROM dishes d 
         JOIN categories c ON d.category_id = c.id 
         WHERE d.id = ? AND c.restaurant_id = ?",
        [$dish_id, $restaurant_id]
    );
    
    if (!$dish) {
        json_error('Plat non trouvé', 404);
    }
    
    // Soft delete
    $result = $db->execute(
        "UPDATE dishes SET is_active = 0, updated_at = NOW() WHERE id = ?",
        [$dish_id]
    );
    
    if ($result === false) {
        json_error('Erreur lors de la suppression');
    }
    
    // Logger l'activité
    log_activity($restaurant_id, 'RESTAURANT', 'DISH_DELETED', 
        "Plat supprimé: {$dish['name_fr']}", [
            'dish_id' => $dish_id
        ]
    );
    
    json_success([], 'Plat supprimé avec succès');
}

/**
 * Créer une nouvelle catégorie
 */
function create_category($db) {
    session_start();
    if (!isset($_SESSION['restaurant_id'])) {
        json_error('Authentification requise', 401);
    }
    
    $restaurant_id = $_SESSION['restaurant_id'];
    
    // Récupérer les données JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        json_error('Données JSON invalides');
    }
    
    // Validation des données requises
    if (!isset($input['name_fr']) || $input['name_fr'] === '') {
        json_error('Le nom français est requis');
    }
    
    // Préparer les données
    $data = [
        'restaurant_id' => $restaurant_id,
        'name_fr' => sanitize_input($input['name_fr']),
        'name_en' => sanitize_input($input['name_en'] ?? ''),
        'description_fr' => sanitize_input($input['description_fr'] ?? ''),
        'description_en' => sanitize_input($input['description_en'] ?? ''),
        'icon' => sanitize_input($input['icon'] ?? ''),
        'display_order' => (int)($input['display_order'] ?? 0),
        'is_active' => (bool)($input['is_active'] ?? true)
    ];
    
    // Insérer la catégorie
    $category_id = $db->insert(
        "INSERT INTO categories (
            restaurant_id, name_fr, name_en, description_fr, description_en, 
            icon, display_order, is_active, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())",
        array_values($data)
    );
    
    if (!$category_id) {
        json_error('Erreur lors de la création de la catégorie');
    }
    
    // Logger l'activité
    log_activity($restaurant_id, 'RESTAURANT', 'CATEGORY_CREATED', 
        "Nouvelle catégorie créée: {$data['name_fr']}", [
            'category_id' => $category_id
        ]
    );
    
    json_success(['category_id' => $category_id], 'Catégorie créée avec succès');
}

/**
 * Mettre à jour une catégorie
 */
function update_category($db, $category_id) {
    session_start();
    if (!isset($_SESSION['restaurant_id'])) {
        json_error('Authentification requise', 401);
    }
    
    $restaurant_id = $_SESSION['restaurant_id'];
    
    // Vérifier que la catégorie appartient au restaurant
    $category = $db->selectOne(
        "SELECT * FROM categories WHERE id = ? AND restaurant_id = ?",
        [$category_id, $restaurant_id]
    );
    
    if (!$category) {
        json_error('Catégorie non trouvée', 404);
    }
    
    // Récupérer les données JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        json_error('Données JSON invalides');
    }
    
    // Champs modifiables
    $allowed_fields = [
        'name_fr', 'name_en', 'description_fr', 'description_en',
        'icon', 'display_order', 'is_active'
    ];
    
    $updates = [];
    $params = [];
    
    foreach ($allowed_fields as $field) {
        if (isset($input[$field])) {
            $updates[] = "$field = ?";
            
            if ($field === 'is_active') {
                $params[] = (bool)$input[$field];
            } elseif ($field === 'display_order') {
                $params[] = (int)$input[$field];
            } else {
                $params[] = sanitize_input($input[$field]);
            }
        }
    }
    
    if (empty($updates)) {
        json_error('Aucune donnée à mettre à jour');
    }
    
    // Ajouter la mise à jour du timestamp
    $updates[] = "updated_at = NOW()";
    $params[] = $category_id;
    
    // Exécuter la mise à jour
    $result = $db->execute(
        "UPDATE categories SET " . implode(', ', $updates) . " WHERE id = ?",
        $params
    );
    
    if ($result === false) {
        json_error('Erreur lors de la mise à jour');
    }
    
    // Logger l'activité
    log_activity($restaurant_id, 'RESTAURANT', 'CATEGORY_UPDATED', 
        "Catégorie modifiée: {$category['name_fr']}", [
            'category_id' => $category_id
        ]
    );
    
    json_success([], 'Catégorie mise à jour avec succès');
}

/**
 * Supprimer une catégorie (soft delete)
 */
function delete_category($db, $category_id) {
    session_start();
    if (!isset($_SESSION['restaurant_id'])) {
        json_error('Authentification requise', 401);
    }
    
    $restaurant_id = $_SESSION['restaurant_id'];
    
    // Vérifier que la catégorie appartient au restaurant
    $category = $db->selectOne(
        "SELECT * FROM categories WHERE id = ? AND restaurant_id = ?",
        [$category_id, $restaurant_id]
    );
    
    if (!$category) {
        json_error('Catégorie non trouvée', 404);
    }
    
    // Vérifier qu'il n'y a pas de plats actifs dans cette catégorie
    $active_dishes = $db->selectOne(
        "SELECT COUNT(*) as count FROM dishes WHERE category_id = ? AND is_active = 1",
        [$category_id]
    );
    
    if ($active_dishes['count'] > 0) {
        json_error('Impossible de supprimer une catégorie contenant des plats actifs');
    }
    
    // Soft delete
    $result = $db->execute(
        "UPDATE categories SET is_active = 0, updated_at = NOW() WHERE id = ?",
        [$category_id]
    );
    
    if ($result === false) {
        json_error('Erreur lors de la suppression');
    }
    
    // Logger l'activité
    log_activity($restaurant_id, 'RESTAURANT', 'CATEGORY_DELETED', 
        "Catégorie supprimée: {$category['name_fr']}", [
            'category_id' => $category_id
        ]
    );
    
    json_success([], 'Catégorie supprimée avec succès');
}
?>
