<?php
/**
 * Interface client - Menu accessible via QR code
 * 
 * Cette page affiche le menu du restaurant aux clients
 * et permet de passer commande sans inscription.
 * 
 * @version 1.0
 * @author MiamMenu Team
 */

// Inclure la configuration
require_once dirname(__DIR__) . '/config/config.php';

// Récupérer l'ID public du restaurant
$public_id = $_GET['id'] ?? '';
$table_number = $_GET['table'] ?? '';

if (empty($public_id)) {
    die("Restaurant non trouvé.");
}

// Récupérer les informations du restaurant
$db = getDatabase();
$restaurant = $db->selectOne(
    "SELECT * FROM restaurants WHERE public_id = ? AND is_active = 1",
    [$public_id]
);

if (!$restaurant) {
    die("Restaurant non trouvé ou inactif.");
}

// Gérer la langue
$language = $_GET['lang'] ?? $_SESSION['language'] ?? $restaurant['default_language'] ?? 'fr';
$_SESSION['language'] = $language;

// Récupérer le menu complet
$categories = $db->select(
    "SELECT * FROM categories 
     WHERE restaurant_id = ? AND is_active = 1 
     ORDER BY position ASC",
    [$restaurant['id']]
);

$dishes = [];
foreach ($categories as $category) {
    $category_dishes = $db->select(
        "SELECT * FROM dishes 
         WHERE category_id = ? AND is_active = 1 AND is_available = 1 
         ORDER BY position ASC",
        [$category['id']]
    );
    $dishes[$category['id']] = $category_dishes;
}

// Titre de la page
$page_title = $restaurant['name'] . " - Menu";
?>
<!DOCTYPE html>
<html lang="<?php echo $language; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($page_title); ?></title>
    
    <!-- Styles CSS -->
    <link rel="stylesheet" href="<?php echo asset('css/variables.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset('css/main.css'); ?>">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo asset('images/favicon.ico'); ?>">
    
    <!-- Meta tags pour PWA -->
    <meta name="theme-color" content="#e67e22">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="<?php echo escape($restaurant['name']); ?>">
</head>
<body class="menu-body">
    <!-- Header du menu -->
    <header class="menu-header">
        <div class="menu-header-content">
            <div class="restaurant-info">
                <h1 class="restaurant-name"><?php echo escape($restaurant['name']); ?></h1>
                <?php if (!empty($restaurant['address'])): ?>
                    <p class="restaurant-address"><?php echo escape($restaurant['address']); ?></p>
                <?php endif; ?>
                <?php if (!empty($restaurant['phone'])): ?>
                    <p class="restaurant-phone">📞 <?php echo escape($restaurant['phone']); ?></p>
                <?php endif; ?>
            </div>
            
            <div class="menu-controls">
                <!-- Sélecteur de langue -->
                <div class="language-selector">
                    <select id="languageSelect" onchange="changeLanguage(this.value)">
                        <option value="fr" <?php echo $language === 'fr' ? 'selected' : ''; ?>>🇫🇷 Français</option>
                        <option value="en" <?php echo $language === 'en' ? 'selected' : ''; ?>>🇬🇧 English</option>
                    </select>
                </div>
                
                <!-- Bouton panier -->
                <button class="cart-toggle" onclick="toggleCart()">
                    <span class="cart-icon">🛒</span>
                    <span class="cart-count" id="cartCount">0</span>
                </button>
            </div>
        </div>
    </header>
    
    <!-- Navigation des catégories -->
    <nav class="category-nav">
        <div class="category-nav-content">
            <?php foreach ($categories as $category): ?>
                <a href="#category-<?php echo $category['id']; ?>" class="category-nav-item">
                    <?php echo escape(get_multilingual_field($category, 'name', $language)); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>
    
    <!-- Contenu principal du menu -->
    <main class="menu-main">
        <div class="container">
            <?php if (empty($categories)): ?>
                <div class="empty-menu">
                    <div class="empty-icon">📋</div>
                    <h3><?php echo t('no_items', $language); ?></h3>
                    <p class="text-muted">Le menu sera bientôt disponible.</p>
                </div>
            <?php else: ?>
                <?php foreach ($categories as $category): ?>
                    <section id="category-<?php echo $category['id']; ?>" class="menu-category">
                        <div class="category-header">
                            <h2 class="category-title">
                                <?php echo escape(get_multilingual_field($category, 'name', $language)); ?>
                            </h2>
                            <?php if (!empty($category['description_' . $language])): ?>
                                <p class="category-description">
                                    <?php echo escape(get_multilingual_field($category, 'description', $language)); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="dishes-grid">
                            <?php if (isset($dishes[$category['id']]) && !empty($dishes[$category['id']])): ?>
                                <?php foreach ($dishes[$category['id']] as $dish): ?>
                                    <div class="dish-card" data-dish-id="<?php echo $dish['id']; ?>">
                                        <?php if (!empty($dish['image'])): ?>
                                            <div class="dish-image">
                                                <img src="<?php echo upload_url($dish['image']); ?>" 
                                                     alt="<?php echo escape(get_multilingual_field($dish, 'name', $language)); ?>"
                                                     loading="lazy">
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="dish-content">
                                            <div class="dish-header">
                                                <h3 class="dish-name">
                                                    <?php echo escape(get_multilingual_field($dish, 'name', $language)); ?>
                                                </h3>
                                                <div class="dish-badges">
                                                    <?php if ($dish['is_vegetarian']): ?>
                                                        <span class="badge badge-vegetarian" title="Végétarien">🌱</span>
                                                    <?php endif; ?>
                                                    <?php if ($dish['is_vegan']): ?>
                                                        <span class="badge badge-vegan" title="Vegan">🌿</span>
                                                    <?php endif; ?>
                                                    <?php if ($dish['is_spicy']): ?>
                                                        <span class="badge badge-spicy" title="Épicé">🌶️</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <?php if (!empty($dish['description_' . $language])): ?>
                                                <p class="dish-description">
                                                    <?php echo escape(get_multilingual_field($dish, 'description', $language)); ?>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <div class="dish-footer">
                                                <div class="dish-price">
                                                    <?php echo format_price($dish['price'], $restaurant['default_currency']); ?>
                                                </div>
                                                <button class="btn btn-primary add-to-cart-btn" 
                                                        onclick="addToCart(<?php echo $dish['id']; ?>)">
                                                    <?php echo t('add_to_cart', $language); ?>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-category">
                                    <p class="text-muted">Aucun plat disponible dans cette catégorie.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Panier flottant -->
    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-header">
            <h3><?php echo t('view_cart', $language); ?></h3>
            <button class="cart-close" onclick="toggleCart()">&times;</button>
        </div>
        
        <div class="cart-content">
            <div class="cart-items" id="cartItems">
                <div class="cart-empty">
                    <div class="empty-icon">🛒</div>
                    <p><?php echo t('cart_empty', $language); ?></p>
                </div>
            </div>
            
            <div class="cart-footer" id="cartFooter" style="display: none;">
                <div class="cart-total">
                    <div class="total-line">
                        <span>Total :</span>
                        <span id="cartTotal">0 FCFA</span>
                    </div>
                </div>
                
                <button class="btn btn-primary btn-block" onclick="proceedToOrder()">
                    <?php echo t('place_order', $language); ?>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Overlay pour le panier -->
    <div class="cart-overlay" id="cartOverlay" onclick="toggleCart()"></div>
    
    <!-- Modal de commande -->
    <div class="modal" id="orderModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title"><?php echo t('place_order', $language); ?></h3>
                <button type="button" class="modal-close" onclick="closeOrderModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="orderForm">
                    <div class="form-group">
                        <label for="tableNumber" class="form-label required">
                            <?php echo t('table_number', $language); ?>
                        </label>
                        <input type="text" 
                               id="tableNumber" 
                               name="table_number" 
                               class="form-input" 
                               value="<?php echo escape($table_number); ?>"
                               placeholder="Ex: 5" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="customerName" class="form-label">
                            <?php echo t('customer_name', $language); ?>
                        </label>
                        <input type="text" 
                               id="customerName" 
                               name="customer_name" 
                               class="form-input" 
                               placeholder="Votre nom (optionnel)">
                    </div>
                    
                    <div class="form-group">
                        <label for="orderNotes" class="form-label">Notes spéciales</label>
                        <textarea id="orderNotes" 
                                  name="notes" 
                                  class="form-textarea" 
                                  rows="3" 
                                  placeholder="Allergies, préférences de cuisson, etc."></textarea>
                    </div>
                </form>
                
                <div class="order-summary">
                    <h4>Résumé de la commande</h4>
                    <div id="orderSummary"></div>
                    <div class="order-total">
                        <strong>Total : <span id="orderTotal">0 FCFA</span></strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeOrderModal()">
                    <?php echo t('cancel', $language); ?>
                </button>
                <button type="button" class="btn btn-primary" onclick="submitOrder()">
                    <?php echo t('confirm', $language); ?>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Scripts JavaScript -->
    <script>
        // Variables globales
        let cart = [];
        let dishes = <?php echo json_encode(array_merge(...array_values($dishes))); ?>;
        let restaurant = <?php echo json_encode($restaurant); ?>;
        let language = '<?php echo $language; ?>';
        
        /**
         * Changer la langue
         */
        function changeLanguage(lang) {
            const url = new URL(window.location);
            url.searchParams.set('lang', lang);
            window.location.href = url.toString();
        }
        
        /**
         * Ajouter un plat au panier
         */
        function addToCart(dishId) {
            const dish = dishes.find(d => d.id == dishId);
            if (!dish) return;
            
            const existingItem = cart.find(item => item.dish_id == dishId);
            
            if (existingItem) {
                existingItem.quantity++;
            } else {
                cart.push({
                    dish_id: dishId,
                    name: dish.name_fr || dish.name_en,
                    price: parseFloat(dish.price),
                    quantity: 1
                });
            }
            
            updateCartDisplay();
            showCartAnimation();
        }
        
        /**
         * Mettre à jour l'affichage du panier
         */
        function updateCartDisplay() {
            const cartCount = document.getElementById('cartCount');
            const cartItems = document.getElementById('cartItems');
            const cartFooter = document.getElementById('cartFooter');
            const cartTotal = document.getElementById('cartTotal');
            
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            const totalPrice = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            
            cartCount.textContent = totalItems;
            cartTotal.textContent = formatPrice(totalPrice);
            
            if (cart.length === 0) {
                cartItems.innerHTML = `
                    <div class="cart-empty">
                        <div class="empty-icon">🛒</div>
                        <p>Votre panier est vide</p>
                    </div>
                `;
                cartFooter.style.display = 'none';
            } else {
                cartItems.innerHTML = cart.map(item => `
                    <div class="cart-item">
                        <div class="cart-item-info">
                            <h4>${item.name}</h4>
                            <p class="cart-item-price">${formatPrice(item.price)}</p>
                        </div>
                        <div class="cart-item-controls">
                            <button onclick="updateQuantity(${item.dish_id}, ${item.quantity - 1})" class="quantity-btn">-</button>
                            <span class="quantity">${item.quantity}</span>
                            <button onclick="updateQuantity(${item.dish_id}, ${item.quantity + 1})" class="quantity-btn">+</button>
                        </div>
                        <button onclick="removeFromCart(${item.dish_id})" class="remove-btn">&times;</button>
                    </div>
                `).join('');
                cartFooter.style.display = 'block';
            }
        }
        
        /**
         * Modifier la quantité d'un plat
         */
        function updateQuantity(dishId, quantity) {
            const item = cart.find(item => item.dish_id == dishId);
            if (item) {
                if (quantity <= 0) {
                    cart = cart.filter(item => item.dish_id != dishId);
                } else {
                    item.quantity = quantity;
                }
                updateCartDisplay();
            }
        }
        
        /**
         * Supprimer un plat du panier
         */
        function removeFromCart(dishId) {
            cart = cart.filter(item => item.dish_id != dishId);
            updateCartDisplay();
        }
        
        /**
         * Basculer l'affichage du panier
         */
        function toggleCart() {
            const sidebar = document.getElementById('cartSidebar');
            const overlay = document.getElementById('cartOverlay');
            
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }
        
        /**
         * Animation d'ajout au panier
         */
        function showCartAnimation() {
            const cartToggle = document.querySelector('.cart-toggle');
            cartToggle.style.animation = 'pulse 0.3s ease-out';
            setTimeout(() => {
                cartToggle.style.animation = '';
            }, 300);
        }
        
        /**
         * Procéder à la commande
         */
        function proceedToOrder() {
            if (cart.length === 0) return;
            
            toggleCart();
            document.getElementById('orderModal').classList.add('active');
            updateOrderSummary();
        }
        
        /**
         * Mettre à jour le résumé de commande
         */
        function updateOrderSummary() {
            const orderSummary = document.getElementById('orderSummary');
            const orderTotal = document.getElementById('orderTotal');
            
            const totalPrice = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            
            orderSummary.innerHTML = cart.map(item => `
                <div class="summary-item">
                    <span>${item.name} x${item.quantity}</span>
                    <span>${formatPrice(item.price * item.quantity)}</span>
                </div>
            `).join('');
            
            orderTotal.textContent = formatPrice(totalPrice);
        }
        
        /**
         * Fermer la modal de commande
         */
        function closeOrderModal() {
            document.getElementById('orderModal').classList.remove('active');
        }
        
        /**
         * Soumettre la commande
         */
        function submitOrder() {
            const form = document.getElementById('orderForm');
            const formData = new FormData(form);
            
            if (!formData.get('table_number')) {
                alert('Veuillez indiquer votre numéro de table.');
                return;
            }
            
            const orderData = {
                restaurant_id: restaurant.id,
                table_number: formData.get('table_number'),
                customer_name: formData.get('customer_name'),
                notes: formData.get('notes'),
                language: language,
                items: cart
            };
            
            // Envoyer la commande
            fetch('../api/orders.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(orderData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Commande réussie
                    cart = [];
                    updateCartDisplay();
                    closeOrderModal();
                    showOrderConfirmation(data.order_number);
                } else {
                    alert('Erreur : ' + data.error);
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors de l\'envoi de la commande.');
            });
        }
        
        /**
         * Afficher la confirmation de commande
         */
        function showOrderConfirmation(orderNumber) {
            alert(`Commande passée avec succès !\nNuméro de commande : ${orderNumber}\n\nVotre commande sera préparée dans les plus brefs délais.`);
        }
        
        /**
         * Formater un prix
         */
        function formatPrice(price) {
            return new Intl.NumberFormat('fr-FR', {
                style: 'decimal',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(price) + ' FCFA';
        }
        
        // Navigation fluide vers les catégories
        document.querySelectorAll('.category-nav-item').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href').substring(1);
                const targetElement = document.getElementById(targetId);
                
                if (targetElement) {
                    const headerHeight = document.querySelector('.menu-header').offsetHeight;
                    const navHeight = document.querySelector('.category-nav').offsetHeight;
                    const offsetTop = targetElement.offsetTop - headerHeight - navHeight - 20;
                    
                    window.scrollTo({
                        top: offsetTop,
                        behavior: 'smooth'
                    });
                }
            });
        });
        
        // Fermer les modals en cliquant à l'extérieur
        window.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('active');
            }
        });
    </script>
    
    <!-- Styles CSS intégrés -->
    <style>
        .menu-body { background: var(--bg-primary); }
        .menu-header { background: var(--white); box-shadow: var(--shadow-sm); position: sticky; top: 0; z-index: var(--z-sticky); padding: var(--spacing-4) 0; }
        .menu-header-content { display: flex; justify-content: space-between; align-items: center; max-width: 1200px; margin: 0 auto; padding: 0 var(--spacing-4); }
        .restaurant-name { font-size: var(--font-size-2xl); font-weight: var(--font-weight-bold); color: var(--primary-color); margin: 0; }
        .restaurant-address, .restaurant-phone { font-size: var(--font-size-sm); color: var(--text-muted); margin: var(--spacing-1) 0 0; }
        .menu-controls { display: flex; align-items: center; gap: var(--spacing-4); }
        .language-selector select { padding: var(--spacing-2) var(--spacing-3); border: 1px solid var(--border-color); border-radius: var(--border-radius-md); }
        .cart-toggle { display: flex; align-items: center; gap: var(--spacing-2); background: var(--primary-color); color: var(--white); border: none; padding: var(--spacing-2) var(--spacing-4); border-radius: var(--border-radius-full); cursor: pointer; position: relative; }
        .cart-count { background: var(--white); color: var(--primary-color); border-radius: var(--border-radius-full); min-width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: var(--font-size-xs); font-weight: var(--font-weight-bold); }
        .category-nav { background: var(--gray-50); border-bottom: 1px solid var(--border-color); position: sticky; top: 80px; z-index: 100; }
        .category-nav-content { display: flex; gap: var(--spacing-2); padding: var(--spacing-3) var(--spacing-4); max-width: 1200px; margin: 0 auto; overflow-x: auto; }
        .category-nav-item { padding: var(--spacing-2) var(--spacing-4); background: var(--white); border-radius: var(--border-radius-full); text-decoration: none; color: var(--text-primary); font-weight: var(--font-weight-medium); white-space: nowrap; transition: var(--transition-colors); }
        .category-nav-item:hover { background: var(--primary-color); color: var(--white); }
        .menu-main { padding: var(--spacing-6) 0; }
        .menu-category { margin-bottom: var(--spacing-10); }
        .category-header { text-align: center; margin-bottom: var(--spacing-6); }
        .category-title { font-size: var(--font-size-3xl); color: var(--primary-color); margin-bottom: var(--spacing-2); }
        .dishes-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: var(--spacing-6); }
        .dish-card { background: var(--white); border-radius: var(--border-radius-xl); box-shadow: var(--shadow-base); overflow: hidden; transition: var(--transition-all); }
        .dish-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); }
        .dish-image { height: 200px; overflow: hidden; }
        .dish-image img { width: 100%; height: 100%; object-fit: cover; }
        .dish-content { padding: var(--spacing-4); }
        .dish-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: var(--spacing-3); }
        .dish-name { font-size: var(--font-size-lg); font-weight: var(--font-weight-semibold); margin: 0; }
        .dish-badges { display: flex; gap: var(--spacing-1); }
        .badge { font-size: var(--font-size-sm); }
        .dish-description { color: var(--text-secondary); margin-bottom: var(--spacing-3); }
        .dish-footer { display: flex; justify-content: space-between; align-items: center; }
        .dish-price { font-size: var(--font-size-xl); font-weight: var(--font-weight-bold); color: var(--primary-color); }
        .cart-sidebar { position: fixed; top: 0; right: -400px; width: 400px; height: 100vh; background: var(--white); box-shadow: var(--shadow-2xl); z-index: var(--z-modal); transition: right var(--transition-base); display: flex; flex-direction: column; }
        .cart-sidebar.active { right: 0; }
        .cart-header { display: flex; justify-content: space-between; align-items: center; padding: var(--spacing-4); border-bottom: 1px solid var(--border-color); }
        .cart-close { background: none; border: none; font-size: var(--font-size-xl); cursor: pointer; }
        .cart-content { flex: 1; display: flex; flex-direction: column; }
        .cart-items { flex: 1; padding: var(--spacing-4); overflow-y: auto; }
        .cart-empty { text-align: center; padding: var(--spacing-8); }
        .cart-item { display: flex; align-items: center; gap: var(--spacing-3); padding: var(--spacing-3); border-bottom: 1px solid var(--border-color-light); }
        .cart-item-info { flex: 1; }
        .cart-item-info h4 { margin: 0 0 var(--spacing-1); }
        .cart-item-controls { display: flex; align-items: center; gap: var(--spacing-2); }
        .quantity-btn { width: 30px; height: 30px; border: 1px solid var(--border-color); background: var(--white); cursor: pointer; border-radius: var(--border-radius-base); }
        .quantity { min-width: 30px; text-align: center; }
        .remove-btn { background: var(--error-color); color: var(--white); border: none; width: 30px; height: 30px; border-radius: var(--border-radius-base); cursor: pointer; }
        .cart-footer { padding: var(--spacing-4); border-top: 1px solid var(--border-color); }
        .cart-total { margin-bottom: var(--spacing-4); }
        .total-line { display: flex; justify-content: space-between; font-size: var(--font-size-lg); font-weight: var(--font-weight-bold); }
        .cart-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: var(--bg-overlay); z-index: var(--z-modal-backdrop); opacity: 0; visibility: hidden; transition: all var(--transition-base); }
        .cart-overlay.active { opacity: 1; visibility: visible; }
        .order-summary { margin-top: var(--spacing-4); padding: var(--spacing-4); background: var(--gray-50); border-radius: var(--border-radius-md); }
        .summary-item { display: flex; justify-content: space-between; margin-bottom: var(--spacing-2); }
        .order-total { margin-top: var(--spacing-3); padding-top: var(--spacing-3); border-top: 1px solid var(--border-color); text-align: right; }
        @media (max-width: 768px) {
            .menu-header-content { flex-direction: column; gap: var(--spacing-3); }
            .dishes-grid { grid-template-columns: 1fr; }
            .cart-sidebar { width: 100vw; right: -100vw; }
        }
    </style>
</body>
</html>
