<?php
/**
 * API pour la gestion des commandes
 * 
 * Cette API permet de créer, lire, mettre à jour et supprimer
 * les commandes des clients.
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
    
    // Analyser l'URL pour extraire l'ID si présent
    $path_parts = array_filter(explode('/', $path_info));
    $order_id = isset($path_parts[1]) ? (int)$path_parts[1] : null;
    
    switch ($method) {
        case 'GET':
            // Récupérer les commandes
            if ($order_id) {
                // Récupérer une commande spécifique
                get_single_order($db, $order_id);
            } else {
                // Récupérer toutes les commandes d'un restaurant
                get_orders($db);
            }
            break;
            
        case 'POST':
            // Créer une nouvelle commande
            create_order($db);
            break;
            
        case 'PUT':
            // Mettre à jour une commande
            if (!$order_id) {
                json_error('ID de commande requis pour la mise à jour');
            }
            update_order($db, $order_id);
            break;
            
        case 'DELETE':
            // Supprimer une commande
            if (!$order_id) {
                json_error('ID de commande requis pour la suppression');
            }
            delete_order($db, $order_id);
            break;
            
        default:
            json_error('Méthode non supportée', 405);
    }
    
} catch (Exception $e) {
    error_log("Erreur API Orders: " . $e->getMessage());
    json_error('Erreur serveur interne', 500);
}

/**
 * Récupérer les commandes d'un restaurant
 */
function get_orders($db) {
    $restaurant_id = $_GET['restaurant_id'] ?? null;
    $status = $_GET['status'] ?? null;
    $date = $_GET['date'] ?? date('Y-m-d');
    $limit = min((int)($_GET['limit'] ?? 50), 100); // Max 100 commandes
    $offset = max((int)($_GET['offset'] ?? 0), 0);
    
    if (!$restaurant_id) {
        json_error('ID du restaurant requis');
    }
    
    // Construire la requête
    $where_conditions = ['o.restaurant_id = ?'];
    $params = [$restaurant_id];
    
    if ($status) {
        $where_conditions[] = 'o.status = ?';
        $params[] = $status;
    }
    
    if ($date) {
        $where_conditions[] = 'DATE(o.created_at) = ?';
        $params[] = $date;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Requête principale
    $query = "
        SELECT 
            o.*,
            DATE_FORMAT(o.created_at, '%H:%i') as order_time,
            DATE_FORMAT(o.created_at, '%Y-%m-%d %H:%i:%s') as created_datetime,
            CASE 
                WHEN o.created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE) THEN 'new'
                WHEN o.created_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE) THEN 'recent'
                ELSE 'old'
            END as freshness
        FROM orders o
        WHERE $where_clause
        ORDER BY o.created_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $limit;
    $params[] = $offset;
    
    $orders = $db->select($query, $params);
    
    // Récupérer les articles pour chaque commande
    foreach ($orders as &$order) {
        $order_items = $db->select(
            "SELECT oi.*, d.name_fr, d.name_en, d.image
             FROM order_items oi
             LEFT JOIN dishes d ON oi.dish_id = d.id
             WHERE oi.order_id = ?
             ORDER BY oi.id",
            [$order['id']]
        );
        
        $order['items'] = $order_items;
        
        // Convertir les types numériques
        $order['id'] = (int)$order['id'];
        $order['restaurant_id'] = (int)$order['restaurant_id'];
        $order['subtotal'] = (float)$order['subtotal'];
        $order['tax_amount'] = (float)$order['tax_amount'];
        $order['total'] = (float)$order['total'];
    }
    
    // Compter le total pour la pagination
    $count_query = "SELECT COUNT(*) as total FROM orders o WHERE $where_clause";
    $count_params = array_slice($params, 0, -2); // Enlever limit et offset
    $total_result = $db->selectOne($count_query, $count_params);
    $total = (int)$total_result['total'];
    
    json_success([
        'orders' => $orders,
        'pagination' => [
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $total
        ]
    ]);
}

/**
 * Récupérer une commande spécifique
 */
function get_single_order($db, $order_id) {
    $order = $db->selectOne(
        "SELECT 
            o.*,
            r.name as restaurant_name,
            DATE_FORMAT(o.created_at, '%d/%m/%Y à %H:%i') as formatted_date
         FROM orders o
         JOIN restaurants r ON o.restaurant_id = r.id
         WHERE o.id = ?",
        [$order_id]
    );
    
    if (!$order) {
        json_error('Commande non trouvée', 404);
    }
    
    // Récupérer les articles
    $order_items = $db->select(
        "SELECT oi.*, d.name_fr, d.name_en, d.image
         FROM order_items oi
         LEFT JOIN dishes d ON oi.dish_id = d.id
         WHERE oi.order_id = ?
         ORDER BY oi.id",
        [$order_id]
    );
    
    $order['items'] = $order_items;
    
    // Convertir les types numériques
    $order['id'] = (int)$order['id'];
    $order['restaurant_id'] = (int)$order['restaurant_id'];
    $order['subtotal'] = (float)$order['subtotal'];
    $order['tax_amount'] = (float)$order['tax_amount'];
    $order['total'] = (float)$order['total'];
    
    json_success(['order' => $order]);
}

/**
 * Créer une nouvelle commande
 */
function create_order($db) {
    // Récupérer les données JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        json_error('Données JSON invalides');
    }
    
    // Validation des données requises
    $required_fields = ['restaurant_id', 'table_number', 'items'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            json_error("Le champ '$field' est requis");
        }
    }
    
    $restaurant_id = (int)$input['restaurant_id'];
    $table_number = sanitize_input($input['table_number']);
    $customer_name = sanitize_input($input['customer_name'] ?? '');
    $customer_phone = sanitize_input($input['customer_phone'] ?? '');
    $language = sanitize_input($input['language'] ?? 'fr');
    $notes = sanitize_input($input['notes'] ?? '');
    $items = $input['items'];
    
    // Validation des articles
    if (!is_array($items) || empty($items)) {
        json_error('Au moins un article est requis');
    }
    
    // Vérifier que le restaurant existe
    $restaurant = $db->selectOne(
        "SELECT * FROM restaurants WHERE id = ? AND is_active = 1",
        [$restaurant_id]
    );
    
    if (!$restaurant) {
        json_error('Restaurant non trouvé ou inactif');
    }
    
    // Calculer le total
    $subtotal = 0;
    $validated_items = [];
    
    foreach ($items as $item) {
        if (!isset($item['dish_id']) || !isset($item['quantity'])) {
            json_error('Chaque article doit avoir un dish_id et une quantity');
        }
        
        $dish_id = (int)$item['dish_id'];
        $quantity = (int)$item['quantity'];
        
        if ($quantity <= 0) {
            json_error('La quantité doit être positive');
        }
        
        // Récupérer les informations du plat
        $dish = $db->selectOne(
            "SELECT * FROM dishes 
             WHERE id = ? AND restaurant_id = ? AND is_active = 1 AND is_available = 1",
            [$dish_id, $restaurant_id]
        );
        
        if (!$dish) {
            json_error("Plat non trouvé ou indisponible (ID: $dish_id)");
        }
        
        $unit_price = (float)$dish['price'];
        $total_price = $unit_price * $quantity;
        $subtotal += $total_price;
        
        $validated_items[] = [
            'dish_id' => $dish_id,
            'dish_name' => $dish['name_fr'] ?: $dish['name_en'],
            'quantity' => $quantity,
            'unit_price' => $unit_price,
            'total_price' => $total_price,
            'options' => json_encode($item['options'] ?? []),
            'special_instructions' => sanitize_input($item['special_instructions'] ?? '')
        ];
    }
    
    // Calculer la taxe (si configurée)
    $tax_rate = (float)($restaurant['tax_rate'] ?? DEFAULT_TAX_RATE);
    $tax_amount = $subtotal * ($tax_rate / 100);
    $total = $subtotal + $tax_amount;
    
    // Commencer une transaction
    $db->beginTransaction();
    
    try {
        // Insérer la commande
        $order_id = $db->insert(
            "INSERT INTO orders (
                restaurant_id, table_number, customer_name, customer_phone, 
                language, subtotal, tax_amount, total, notes, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'NEW', NOW())",
            [
                $restaurant_id, $table_number, $customer_name, $customer_phone,
                $language, $subtotal, $tax_amount, $total, $notes
            ]
        );
        
        if (!$order_id) {
            throw new Exception('Erreur lors de la création de la commande');
        }
        
        // Insérer les articles de la commande
        foreach ($validated_items as $item) {
            $db->insert(
                "INSERT INTO order_items (
                    order_id, dish_id, dish_name, quantity, unit_price, 
                    total_price, options, special_instructions
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $order_id, $item['dish_id'], $item['dish_name'], $item['quantity'],
                    $item['unit_price'], $item['total_price'], $item['options'], 
                    $item['special_instructions']
                ]
            );
        }
        
        // Récupérer le numéro de commande généré par le trigger
        $order = $db->selectOne(
            "SELECT order_number FROM orders WHERE id = ?",
            [$order_id]
        );
        
        // Logger l'activité
        log_activity($restaurant_id, 'CUSTOMER', 'ORDER_CREATED', 
            "Nouvelle commande table $table_number", [
                'order_id' => $order_id,
                'order_number' => $order['order_number'],
                'total' => $total,
                'items_count' => count($validated_items)
            ]
        );
        
        // Valider la transaction
        $db->commit();
        
        // Envoyer une notification au restaurant (placeholder)
        send_notification($restaurant_id, 'NEW_ORDER', [
            'order_id' => $order_id,
            'order_number' => $order['order_number'],
            'table_number' => $table_number,
            'total' => $total
        ]);
        
        json_success([
            'order_id' => $order_id,
            'order_number' => $order['order_number'],
            'total' => $total,
            'estimated_time' => 20 // minutes (placeholder)
        ], 'Commande créée avec succès');
        
    } catch (Exception $e) {
        $db->rollback();
        error_log("Erreur création commande: " . $e->getMessage());
        json_error('Erreur lors de la création de la commande');
    }
}

/**
 * Mettre à jour une commande (statut principalement)
 */
function update_order($db, $order_id) {
    // Récupérer les données JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        json_error('Données JSON invalides');
    }
    
    // Vérifier que la commande existe
    $order = $db->selectOne(
        "SELECT * FROM orders WHERE id = ?",
        [$order_id]
    );
    
    if (!$order) {
        json_error('Commande non trouvée', 404);
    }
    
    // Champs modifiables
    $allowed_fields = ['status', 'estimated_time', 'notes'];
    $updates = [];
    $params = [];
    
    foreach ($allowed_fields as $field) {
        if (isset($input[$field])) {
            if ($field === 'status') {
                $valid_statuses = ['NEW', 'CONFIRMED', 'PREPARING', 'READY', 'SERVED', 'CANCELLED'];
                if (!in_array($input[$field], $valid_statuses)) {
                    json_error('Statut invalide');
                }
            }
            
            $updates[] = "$field = ?";
            $params[] = $input[$field];
        }
    }
    
    if (empty($updates)) {
        json_error('Aucune donnée à mettre à jour');
    }
    
    // Ajouter la mise à jour du timestamp
    $updates[] = "updated_at = NOW()";
    $params[] = $order_id;
    
    // Exécuter la mise à jour
    $result = $db->execute(
        "UPDATE orders SET " . implode(', ', $updates) . " WHERE id = ?",
        $params
    );
    
    if ($result === false) {
        json_error('Erreur lors de la mise à jour');
    }
    
    // Logger l'activité
    if (isset($input['status'])) {
        log_activity($order['restaurant_id'], 'RESTAURANT', 'ORDER_STATUS_CHANGED', 
            "Statut commande #{$order['order_number']} changé vers {$input['status']}", [
                'order_id' => $order_id,
                'old_status' => $order['status'],
                'new_status' => $input['status']
            ]
        );
    }
    
    json_success([], 'Commande mise à jour avec succès');
}

/**
 * Supprimer une commande (soft delete en changeant le statut)
 */
function delete_order($db, $order_id) {
    // Vérifier que la commande existe
    $order = $db->selectOne(
        "SELECT * FROM orders WHERE id = ?",
        [$order_id]
    );
    
    if (!$order) {
        json_error('Commande non trouvée', 404);
    }
    
    // Soft delete en changeant le statut
    $result = $db->execute(
        "UPDATE orders SET status = 'CANCELLED', updated_at = NOW() WHERE id = ?",
        [$order_id]
    );
    
    if ($result === false) {
        json_error('Erreur lors de la suppression');
    }
    
    // Logger l'activité
    log_activity($order['restaurant_id'], 'RESTAURANT', 'ORDER_CANCELLED', 
        "Commande #{$order['order_number']} annulée", [
            'order_id' => $order_id
        ]
    );
    
    json_success([], 'Commande annulée avec succès');
}
?>
