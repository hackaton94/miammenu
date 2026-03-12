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
// Langue française par défaut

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
<body>
    <div class="admin-layout">
        <!-- Sidebar Navigation -->
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-top">
                    <div class="header-title">
                        <div class="icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div>
                            <h1><?php echo t('menu_management', 'Gestion du Menu'); ?></h1>
                            <p class="text-muted"><?php echo t('manage_categories_dishes', 'Gérez vos catégories et plats'); ?></p>
                        </div>
                    </div>
                    <div class="header-actions">
                        <button class="btn-secondary btn-sm" onclick="window.location.href='qrcode.php'">
                            <i class="fas fa-qrcode"></i>
                            <?php echo t('view_qr_code', 'Voir QR Code'); ?>
                        </button>
                        <button class="btn-primary" onclick="openCategoryModal()">
                            <i class="fas fa-plus"></i>
                            <?php echo t('add_category', 'Ajouter Catégorie'); ?>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Notifications -->
            <div id="notifications"></div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon primary">
                            <i class="fas fa-layer-group"></i>
                        </div>
                    </div>
                    <h3 class="stat-value"><?php echo count($categories); ?></h3>
                    <p class="stat-label"><?php echo t('categories', 'Catégories'); ?></p>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon success">
                            <i class="fas fa-utensils"></i>
                        </div>
                    </div>
                    <h3 class="stat-value"><?php echo array_sum(array_map('count', $dishes)); ?></h3>
                    <p class="stat-label"><?php echo t('total_dishes', 'Total Plats'); ?></p>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon warning">
                            <i class="fas fa-eye"></i>
                        </div>
                    </div>
                    <h3 class="stat-value"><?php 
                        $available_count = 0;
                        foreach ($dishes as $category_dishes) {
                            foreach ($category_dishes as $dish) {
                                if ($dish['is_available']) $available_count++;
                            }
                        }
                        echo $available_count; ?></h3>
                    <p class="stat-label"><?php echo t('available_dishes', 'Plats Disponibles'); ?></p>
                </div>
            </div>
            
            <!-- Menu Sections -->
            <div class="menu-sections">
                <?php if (empty($categories)): ?>
                    <div class="section-card">
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-utensils"></i>
                            </div>
                            <h3 class="empty-title"><?php echo t('no_categories_found', 'Aucune catégorie trouvée'); ?></h3>
                            <p class="empty-description"><?php echo t('create_first_category', 'Commencez par créer votre première catégorie de menu pour organiser vos plats.'); ?></p>
                            <button class="btn-primary" onclick="openCategoryModal()">
                                <i class="fas fa-plus"></i>
                                <?php echo t('create_category', 'Créer une catégorie'); ?>
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="section-card">
                        <div class="section-header">
                            <div class="section-title">
                                <h2><?php echo t('menu_categories', 'Catégories du Menu'); ?></h2>
                                <span class="section-badge"><?php echo count($categories); ?></span>
                            </div>
                        </div>
                        
                        <div class="categories-grid">
                            <?php foreach ($categories as $category): ?>
                                <div class="category-card" data-category-id="<?php echo $category['id']; ?>">
                                    <div class="category-header">
                                        <h3 class="category-title"><?php echo escape($category['name_fr'] ?? $category['name'] ?? ''); ?></h3>
                                        <?php if (!empty($category['description_fr'] ?? $category['description'] ?? '')): ?>
                                            <p class="category-description"><?php echo escape($category['description_fr'] ?? $category['description'] ?? ''); ?></p>
                                        <?php endif; ?>
                                        
                                        <div class="category-actions">
                                            <button class="btn-sm btn-secondary" onclick="editCategory(<?php echo $category['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                                <?php echo t('edit', 'Éditer'); ?>
                                            </button>
                                            <button class="btn-sm btn-primary" onclick="openDishModal(<?php echo $category['id']; ?>)">
                                                <i class="fas fa-plus"></i>
                                                <?php echo t('add_dish', 'Ajouter Plat'); ?>
                                            </button>
                                            <button class="btn-sm btn-danger" onclick="deleteCategory(<?php echo $category['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="dishes-list">
                                        <?php if (empty($dishes[$category['id']])): ?>
                                            <div class="empty-state">
                                                <div class="empty-icon">
                                                    <i class="fas fa-plate-wheat"></i>
                                                </div>
                                                <p class="empty-description"><?php echo t('no_dishes_in_category', 'Aucun plat dans cette catégorie'); ?></p>
                                                <button class="btn-sm btn-primary" onclick="openDishModal(<?php echo $category['id']; ?>)">
                                                    <i class="fas fa-plus"></i>
                                                    <?php echo t('add_first_dish', 'Ajouter le premier plat'); ?>
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($dishes[$category['id']] as $dish): ?>
                                                <div class="dish-item" data-dish-id="<?php echo $dish['id']; ?>">
                                                    <div class="dish-image">
                                                        <?php if (!empty($dish['image_url'])): ?>
                                                            <img src="<?php echo escape($dish['image_url']); ?>" alt="<?php echo escape($dish['name_fr']); ?>">
                                                        <?php else: ?>
                                                            <i class="fas fa-utensils"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <div class="dish-info">
                                                        <h4 class="dish-name"><?php echo escape($dish['name_fr']); ?></h4>
                                                        <p class="dish-price"><?php echo format_price($dish['price']); ?></p>
                                                        <?php if (!empty($dish['description_fr'])): ?>
                                                            <p class="dish-description"><?php echo escape($dish['description_fr']); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <div class="dish-actions">
                                                        <div class="availability-toggle">
                                                            <label class="switch">
                                                                <input type="checkbox" <?php echo $dish['is_available'] ? 'checked' : ''; ?> 
                                                                       onchange="toggleDishAvailability(<?php echo $dish['id']; ?>, this.checked)">
                                                                <span class="slider"></span>
                                                            </label>
                                                            <span class="availability-label">
                                                                <?php echo $dish['is_available'] ? t('available', 'Disponible') : t('unavailable', 'Indisponible'); ?>
                                                            </span>
                                                        </div>
                                                        
                                                        <button class="btn-sm btn-secondary" onclick="editDish(<?php echo $dish['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn-sm btn-danger" onclick="deleteDish(<?php echo $dish['id']; ?>)">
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
            </div>
        </div>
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
                <form id="categoryForm">
                    <div class="form-group">
                        <label for="categoryName"><?php echo t('category_name', 'Nom de la catégorie'); ?></label>
                        <input type="text" id="categoryName" name="name" class="form-input" 
                               placeholder="<?php echo t('category_name_placeholder', 'Ex: Entrées, Plats principaux, Desserts...'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="categoryDescription"><?php echo t('description_optional', 'Description (optionnelle)'); ?></label>
                        <textarea id="categoryDescription" name="description" class="form-input" 
                                  placeholder="<?php echo t('category_description_placeholder', 'Décrivez cette catégorie de plats...'); ?>"></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" onclick="closeCategoryModal()">
                            <i class="fas fa-times"></i>
                            <?php echo t('cancel', 'Annuler'); ?>
                        </button>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i>
                            <?php echo t('save', 'Enregistrer'); ?>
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
                <h3 id="dishModalTitle">Ajouter un plat</h3>
            </div>
            <div class="modal-body">
                <form id="dishForm">
                    <input type="hidden" id="dishCategoryId" name="category_id">
                    <div class="form-group">
                        <label for="dishName">
                            <i class="fas fa-utensils"></i>
                            Nom du plat
                        </label>
                        <input type="text" id="dishName" name="name" placeholder="Ex: Salade César, Steak grillé..." required>
                    </div>
                    <div class="form-group">
                        <label for="dishDescription">
                            <i class="fas fa-align-left"></i>
                            Description
                        </label>
                        <textarea id="dishDescription" name="description" placeholder="Décrivez les ingrédients, la préparation, les allergènes..."></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="dishPrice">
                                <i class="fas fa-money-bill-wave"></i>
                                Prix (FCFA)
                            </label>
                            <input type="number" id="dishPrice" name="price" step="100" min="0" placeholder="2500" required>
                        </div>
                        <div class="form-group">
                            <label for="dishAvailable">
                                <i class="fas fa-toggle-on"></i>
                                Disponibilité
                            </label>
                            <select id="dishAvailable" name="is_available">
                                <option value="1">✅ Disponible</option>
                                <option value="0">❌ Non disponible</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-outline" onclick="closeDishModal()">
                            <i class="fas fa-times"></i>
                            Annuler
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Variables globales
        let currentCategoryId = null;
        let currentDishId = null;

        // Gestion des modales
        function openCategoryModal(categoryId = null) {
            const modal = document.getElementById('categoryModal');
            const title = document.getElementById('categoryModalTitle');
            const form = document.getElementById('categoryForm');
            
            if (categoryId) {
                title.textContent = 'Modifier la catégorie';
                currentCategoryId = categoryId;
            } else {
                title.textContent = 'Ajouter une catégorie';
                form.reset();
                currentCategoryId = null;
            }
            
            modal.classList.add('active');
        }

        function closeCategoryModal() {
            document.getElementById('categoryModal').classList.remove('active');
            document.getElementById('categoryForm').reset();
            currentCategoryId = null;
        }

        function openDishModal(categoryId, dishId = null) {
            const modal = document.getElementById('dishModal');
            const title = document.getElementById('dishModalTitle');
            const form = document.getElementById('dishForm');
            
            document.getElementById('dishCategoryId').value = categoryId;
            
            if (dishId) {
                title.textContent = 'Modifier le plat';
                currentDishId = dishId;
            } else {
                title.textContent = 'Ajouter un plat';
                form.reset();
                document.getElementById('dishCategoryId').value = categoryId;
                document.getElementById('dishAvailable').checked = true;
                currentDishId = null;
            }
            
            modal.classList.add('active');
        }

        function closeDishModal() {
            document.getElementById('dishModal').classList.remove('active');
            document.getElementById('dishForm').reset();
            currentDishId = null;
        }

        // Gestion des formulaires
        document.getElementById('categoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', currentCategoryId ? 'update_category' : 'add_category');
            
            if (currentCategoryId) {
                formData.append('category_id', currentCategoryId);
            }
            
            fetch('menu.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    closeCategoryModal();
                    location.reload();
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                showNotification('Erreur de communication', 'error');
            });
        });

        document.getElementById('dishForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', currentDishId ? 'update_dish' : 'add_dish');
            
            if (currentDishId) {
                formData.append('dish_id', currentDishId);
            }
            
            fetch('menu.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    closeDishModal();
                    location.reload();
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                showNotification('Erreur de communication', 'error');
            });
        });

        // Fonctions d'édition
        function editCategory(id, name, description, orderIndex) {
            currentCategoryId = id;
            document.getElementById('categoryId').value = id;
            document.getElementById('categoryName').value = name;
            document.getElementById('categoryDescription').value = description;
            document.getElementById('categoryOrder').value = orderIndex;
            openCategoryModal(id);
        }

        function editDish(id, categoryId, name, description, price, isAvailable) {
            currentDishId = id;
            document.getElementById('dishId').value = id;
            document.getElementById('dishCategoryId').value = categoryId;
            document.getElementById('dishName').value = name;
            document.getElementById('dishDescription').value = description;
            document.getElementById('dishPrice').value = price;
            document.getElementById('dishAvailable').checked = isAvailable == 1;
            openDishModal(categoryId, id);
        }

        // Fonctions de suppression
        function deleteCategory(categoryId) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ?')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'delete_category');
            formData.append('category_id', categoryId);
            
            fetch('menu.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    location.reload();
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                showNotification('Erreur de communication', 'error');
            });
        }

        function deleteDish(dishId) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer ce plat ?')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'delete_dish');
            formData.append('dish_id', dishId);
            
            fetch('menu.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    location.reload();
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                showNotification('Erreur de communication', 'error');
            });
        }

        // Toggle disponibilité
        function toggleAvailability(dishId, isAvailable) {
            const formData = new FormData();
            formData.append('action', 'toggle_availability');
            formData.append('dish_id', dishId);
            formData.append('is_available', isAvailable ? 1 : 0);
            
            fetch('menu.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                } else {
                    showNotification(data.message, 'error');
                    // Remettre le toggle dans l'état précédent
                    event.target.checked = !isAvailable;
                }
            })
            .catch(error => {
                showNotification('Erreur de communication', 'error');
                event.target.checked = !isAvailable;
            });
        }

        // Système de notifications
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                ${message}
            `;
            
            document.body.appendChild(notification);
            setTimeout(() => notification.classList.add('show'), 100);
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
        
        // Fermer les modals en cliquant à l'extérieur ou avec Escape
        window.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('active');
            }
        });
        
        // Fermer les modals avec la touche Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.active').forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });
    </script>
</body>
</html>
