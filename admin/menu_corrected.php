<?php
/**
 * Page de gestion du menu - Administration v2.0
 * 
 * Interface moderne pour la gestion complète du menu :
 * - Gestion des catégories avec drag & drop
 * - Ajout/modification de plats avec photos
 * - Gestion de la disponibilité en temps réel
 * - Interface responsive et multilingue
 * 
 * @version 2.0
 * @author MiamMenu Team
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/language.php';

if (!is_restaurant_logged_in()) {
    redirect(ADMIN_URL . '/login.php');
}

$restaurant_id = $_SESSION['restaurant_id'];
$restaurant_name = $_SESSION['restaurant_name'];

// Initialiser la variable current_restaurant pour l'affichage
$current_restaurant = [
    'name' => $restaurant_name ?? 'Restaurant',
    'id' => $restaurant_id
];

// Traitement des actions AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        $db = getDatabase();
        $action = $_POST['action'];
        
        switch ($action) {
            case 'add_category':
                $name = trim($_POST['name']);
                $description = trim($_POST['description'] ?? '');
                $position = intval($_POST['position'] ?? 0);
                
                if (empty($name)) {
                    throw new Exception('Le nom de la catégorie est requis');
                }
                
                $category_id = $db->insert(
                    "INSERT INTO categories (restaurant_id, name_fr, description_fr, position, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())",
                    [$restaurant_id, $name, $description, $position]
                );
                
                echo json_encode(['success' => true, 'category_id' => $category_id, 'message' => 'Catégorie ajoutée avec succès']);
                exit;
                
            case 'update_category':
                $category_id = intval($_POST['category_id']);
                $name = trim($_POST['name']);
                $description = trim($_POST['description'] ?? '');
                $position = intval($_POST['position'] ?? 0);
                
                if (empty($name)) {
                    throw new Exception('Le nom de la catégorie est requis');
                }
                
                $db->execute(
                    "UPDATE categories SET name_fr = ?, description_fr = ?, position = ? WHERE id = ? AND restaurant_id = ?",
                    [$name, $description, $position, $category_id, $restaurant_id]
                );
                
                echo json_encode(['success' => true, 'message' => 'Catégorie mise à jour avec succès']);
                exit;
                
            case 'delete_category':
                $category_id = intval($_POST['category_id']);
                
                // Vérifier s'il y a des plats dans cette catégorie
                $dish_count = $db->selectOne(
                    "SELECT COUNT(*) as count FROM dishes WHERE category_id = ? AND is_active = 1",
                    [$category_id]
                )['count'];
                
                if ($dish_count > 0) {
                    throw new Exception('Impossible de supprimer une catégorie contenant des plats');
                }
                
                $db->execute(
                    "UPDATE categories SET is_active = 0 WHERE id = ? AND restaurant_id = ?",
                    [$category_id, $restaurant_id]
                );
                
                echo json_encode(['success' => true, 'message' => 'Catégorie supprimée avec succès']);
                exit;
                
            case 'add_dish':
                $category_id = intval($_POST['category_id']);
                $name = trim($_POST['name']);
                $description = trim($_POST['description'] ?? '');
                $price = floatval($_POST['price']);
                $is_available = isset($_POST['is_available']) ? 1 : 0;
                
                if (empty($name) || $price <= 0) {
                    throw new Exception('Le nom et le prix sont requis');
                }
                
                $dish_id = $db->insert(
                    "INSERT INTO dishes (category_id, name, description, price, is_available, is_active, created_at) VALUES (?, ?, ?, ?, ?, 1, NOW())",
                    [$category_id, $name, $description, $price, $is_available]
                );
                
                echo json_encode(['success' => true, 'dish_id' => $dish_id, 'message' => 'Plat ajouté avec succès']);
                exit;
                
            case 'update_dish':
                $dish_id = intval($_POST['dish_id']);
                $name = trim($_POST['name']);
                $description = trim($_POST['description'] ?? '');
                $price = floatval($_POST['price']);
                $is_available = isset($_POST['is_available']) ? 1 : 0;
                
                if (empty($name) || $price <= 0) {
                    throw new Exception('Le nom et le prix sont requis');
                }
                
                $db->execute(
                    "UPDATE dishes SET name = ?, description = ?, price = ?, is_available = ? WHERE id = ? AND category_id IN (SELECT id FROM categories WHERE restaurant_id = ?)",
                    [$name, $description, $price, $is_available, $dish_id, $restaurant_id]
                );
                
                echo json_encode(['success' => true, 'message' => 'Plat mis à jour avec succès']);
                exit;
                
            case 'delete_dish':
                $dish_id = intval($_POST['dish_id']);
                
                $db->execute(
                    "UPDATE dishes SET is_active = 0 WHERE id = ? AND category_id IN (SELECT id FROM categories WHERE restaurant_id = ?)",
                    [$dish_id, $restaurant_id]
                );
                
                echo json_encode(['success' => true, 'message' => 'Plat supprimé avec succès']);
                exit;
                
            case 'toggle_availability':
                $dish_id = intval($_POST['dish_id']);
                $is_available = intval($_POST['is_available']);
                
                $db->execute(
                    "UPDATE dishes SET is_available = ? WHERE id = ? AND category_id IN (SELECT id FROM categories WHERE restaurant_id = ?)",
                    [$is_available, $dish_id, $restaurant_id]
                );
                
                echo json_encode(['success' => true, 'message' => 'Disponibilité mise à jour']);
                exit;
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Récupérer les catégories et plats
try {
    $db = getDatabase();
    
    // Récupérer les catégories
    $categories = $db->select(
        "SELECT id, name_fr as name, description_fr as description, position, is_active FROM categories WHERE restaurant_id = ? AND is_active = 1 ORDER BY position ASC, name_fr ASC",
        [$restaurant_id]
    );
    
    // S'assurer que $categories est toujours un tableau
    if (!is_array($categories)) {
        $categories = [];
    }
    
    $dishes = [];
    foreach ($categories as $category) {
        $category_dishes = $db->select(
            "SELECT * FROM dishes WHERE category_id = ? AND is_active = 1 ORDER BY name ASC",
            [$category['id']]
        );
        // S'assurer que $category_dishes est toujours un tableau
        if (!is_array($category_dishes)) {
            $category_dishes = [];
        }
        $dishes[$category['id']] = $category_dishes;
    }
    
} catch (Exception $e) {
    error_log("Erreur menu: " . $e->getMessage());
    set_flash_message('Erreur lors du chargement du menu', 'error');
    $categories = [];
    $dishes = [];
}

$page_title = "Gestion du Menu";
?>

<!DOCTYPE html>
<html lang="<?php echo getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('menu_management', 'Gestion du Menu'); ?> - <?php echo escape($current_restaurant['name']); ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo asset_url('images/favicon.ico'); ?>">
    
    <!-- CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo asset_url('css/variables.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/components.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/admin.css'); ?>">
</head>
<body class="admin-layout">
    <div class="admin-container">
        <!-- Sidebar Navigation -->
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="admin-main">
            <!-- Page Header -->
            <header class="page-header">
                <div class="page-header-content">
                    <div class="page-title-section">
                        <div class="page-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div class="page-title-content">
                            <h1 class="page-title"><?php echo t('menu_management', 'Gestion du Menu'); ?></h1>
                            <p class="page-subtitle"><?php echo t('manage_categories_dishes', 'Gérez vos catégories et plats'); ?></p>
                        </div>
                    </div>
                    <div class="page-actions">
                        <a href="qrcode.php" class="btn btn-secondary">
                            <i class="fas fa-qrcode"></i>
                            <span><?php echo t('view_qr_code', 'Voir QR Code'); ?></span>
                        </a>
                        <button type="button" class="btn btn-primary" onclick="openCategoryModal()">
                            <i class="fas fa-plus"></i>
                            <span><?php echo t('add_category', 'Ajouter Catégorie'); ?></span>
                        </button>
                    </div>
                </div>
            </header>
            
            <!-- Notifications -->
            <div id="notifications" class="notifications-container"></div>
            
            <!-- Statistics Cards -->
            <section class="stats-section">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon primary">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo count($categories); ?></div>
                            <div class="stat-label"><?php echo t('categories', 'Catégories'); ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon success">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo array_sum(array_map('count', $dishes)); ?></div>
                            <div class="stat-label"><?php echo t('total_dishes', 'Total Plats'); ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon warning">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php 
                                $available_count = 0;
                                foreach ($dishes as $category_dishes) {
                                    foreach ($category_dishes as $dish) {
                                        if ($dish['is_available']) $available_count++;
                                    }
                                }
                                echo $available_count; ?></div>
                            <div class="stat-label"><?php echo t('available_dishes', 'Plats Disponibles'); ?></div>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Menu Content -->
            <section class="content-section">
                <?php if (empty($categories)): ?>
                    <div class="empty-state-card">
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-utensils"></i>
                            </div>
                            <h3 class="empty-title"><?php echo t('no_categories_found', 'Aucune catégorie trouvée'); ?></h3>
                            <p class="empty-description"><?php echo t('create_first_category', 'Commencez par créer votre première catégorie de menu pour organiser vos plats.'); ?></p>
                            <button class="btn btn-primary" onclick="openCategoryModal()">
                                <i class="fas fa-plus"></i>
                                <span><?php echo t('create_category', 'Créer une catégorie'); ?></span>
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="categories-container">
                        <div class="section-header">
                            <h2 class="section-title">
                                <?php echo t('menu_categories', 'Catégories du Menu'); ?>
                                <span class="section-badge"><?php echo count($categories); ?></span>
                            </h2>
                        </div>
                        
                        <div class="categories-grid">
                            <?php foreach ($categories as $category): ?>
                                <div class="category-card" data-category-id="<?php echo $category['id']; ?>">
                                    <div class="category-header">
                                        <div class="category-info">
                                            <h3 class="category-title"><?php echo escape($category['name'] ?? ''); ?></h3>
                                            <?php if (!empty($category['description'] ?? '')): ?>
                                                <p class="category-description"><?php echo escape($category['description'] ?? ''); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="category-actions">
                                            <button class="btn btn-sm btn-secondary" onclick="editCategory(<?php echo $category['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                                <span><?php echo t('edit', 'Éditer'); ?></span>
                                            </button>
                                            <button class="btn btn-sm btn-primary" onclick="openDishModal(<?php echo $category['id']; ?>)">
                                                <i class="fas fa-plus"></i>
                                                <span><?php echo t('add_dish', 'Ajouter Plat'); ?></span>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteCategory(<?php echo $category['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="dishes-list">
                                        <?php if (empty($dishes[$category['id']])): ?>
                                            <div class="empty-dishes">
                                                <div class="empty-icon">
                                                    <i class="fas fa-plate-wheat"></i>
                                                </div>
                                                <p class="empty-text"><?php echo t('no_dishes_in_category', 'Aucun plat dans cette catégorie'); ?></p>
                                                <button class="btn btn-sm btn-primary" onclick="openDishModal(<?php echo $category['id']; ?>)">
                                                    <i class="fas fa-plus"></i>
                                                    <span><?php echo t('add_first_dish', 'Ajouter le premier plat'); ?></span>
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($dishes[$category['id']] as $dish): ?>
                                                <div class="dish-item" data-dish-id="<?php echo $dish['id']; ?>">
                                                    <div class="dish-image">
                                                        <?php if (!empty($dish['image_url'])): ?>
                                                            <img src="<?php echo escape($dish['image_url']); ?>" alt="<?php echo escape($dish['name']); ?>">
                                                        <?php else: ?>
                                                            <i class="fas fa-utensils"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <div class="dish-info">
                                                        <h4 class="dish-name"><?php echo escape($dish['name']); ?></h4>
                                                        <div class="dish-price"><?php echo format_price($dish['price']); ?></div>
                                                        <?php if (!empty($dish['description'])): ?>
                                                            <p class="dish-description"><?php echo escape($dish['description']); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <div class="dish-actions">
                                                        <div class="availability-toggle">
                                                            <label class="toggle-switch">
                                                                <input type="checkbox" <?php echo $dish['is_available'] ? 'checked' : ''; ?> 
                                                                       onchange="toggleDishAvailability(<?php echo $dish['id']; ?>, this.checked)">
                                                                <span class="toggle-slider"></span>
                                                            </label>
                                                            <span class="availability-label">
                                                                <?php echo $dish['is_available'] ? t('available', 'Disponible') : t('unavailable', 'Indisponible'); ?>
                                                            </span>
                                                        </div>
                                                        
                                                        <button class="btn btn-sm btn-secondary" onclick="editDish(<?php echo $dish['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" onclick="deleteDish(<?php echo $dish['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <!-- Modal Catégorie -->
    <div id="categoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="categoryModalTitle"><?php echo t('add_category', 'Ajouter une catégorie'); ?></h3>
                <button type="button" class="modal-close" onclick="closeCategoryModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="categoryForm" class="form">
                    <div class="form-group">
                        <label for="categoryName" class="form-label">
                            <i class="fas fa-tag"></i>
                            <?php echo t('category_name', 'Nom de la catégorie'); ?>
                        </label>
                        <input type="text" id="categoryName" name="name" class="form-input" 
                               placeholder="<?php echo t('category_name_placeholder', 'Ex: Entrées, Plats principaux, Desserts...'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="categoryDescription" class="form-label">
                            <i class="fas fa-align-left"></i>
                            <?php echo t('description_optional', 'Description (optionnelle)'); ?>
                        </label>
                        <textarea id="categoryDescription" name="description" class="form-input" 
                                  placeholder="<?php echo t('category_description_placeholder', 'Décrivez cette catégorie de plats...'); ?>"></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeCategoryModal()">
                            <i class="fas fa-times"></i>
                            <span><?php echo t('cancel', 'Annuler'); ?></span>
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            <span><?php echo t('save', 'Enregistrer'); ?></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Plat -->
    <div id="dishModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="dishModalTitle">Ajouter un plat</h3>
                <button type="button" class="modal-close" onclick="closeDishModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="dishForm" class="form">
                    <input type="hidden" id="dishCategoryId" name="category_id">
                    <div class="form-group">
                        <label for="dishName" class="form-label">
                            <i class="fas fa-utensils"></i>
                            Nom du plat
                        </label>
                        <input type="text" id="dishName" name="name" class="form-input" 
                               placeholder="Ex: Salade César, Steak grillé..." required>
                    </div>
                    <div class="form-group">
                        <label for="dishDescription" class="form-label">
                            <i class="fas fa-align-left"></i>
                            Description
                        </label>
                        <textarea id="dishDescription" name="description" class="form-input" 
                                  placeholder="Décrivez les ingrédients, la préparation, les allergènes..."></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="dishPrice" class="form-label">
                                <i class="fas fa-money-bill-wave"></i>
                                Prix (FCFA)
                            </label>
                            <input type="number" id="dishPrice" name="price" class="form-input" 
                                   step="100" min="0" placeholder="2500" required>
                        </div>
                        <div class="form-group">
                            <label for="dishAvailable" class="form-label">
                                <i class="fas fa-toggle-on"></i>
                                Disponibilité
                            </label>
                            <select id="dishAvailable" name="is_available" class="form-input">
                                <option value="1">✅ Disponible</option>
                                <option value="0">❌ Non disponible</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeDishModal()">
                            <i class="fas fa-times"></i>
                            <span>Annuler</span>
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            <span>Enregistrer</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="<?php echo asset_url('js/menu.js'); ?>"></script>
</body>
</html>
