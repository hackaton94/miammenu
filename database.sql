-- =====================================================
-- Base de données MiamMenu - Application de Menu en Ligne
-- Version: 1.0
-- Date: Août 2025
-- Description: Script de création de la base de données MySQL
-- =====================================================

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS miammenu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE miammenu;

-- =====================================================
-- TABLE: restaurants
-- Description: Stockage des informations des restaurants
-- =====================================================
CREATE TABLE restaurants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL COMMENT 'Nom du restaurant',
    email VARCHAR(255) UNIQUE NOT NULL COMMENT 'Email de connexion',
    password_hash VARCHAR(255) NOT NULL COMMENT 'Mot de passe hashé',
    phone VARCHAR(20) COMMENT 'Numéro de téléphone',
    address TEXT COMMENT 'Adresse du restaurant',
    logo VARCHAR(255) COMMENT 'Chemin vers le logo',
    default_currency VARCHAR(10) DEFAULT 'XOF' COMMENT 'Devise par défaut',
    default_language VARCHAR(5) DEFAULT 'fr' COMMENT 'Langue par défaut',
    public_id VARCHAR(50) UNIQUE NOT NULL COMMENT 'ID public pour QR code',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Restaurant actif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_public_id (public_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB COMMENT='Table des restaurants inscrits';

-- =====================================================
-- TABLE: categories
-- Description: Catégories de plats (Entrées, Plats, Desserts, etc.)
-- =====================================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL COMMENT 'ID du restaurant propriétaire',
    name_fr VARCHAR(255) NOT NULL COMMENT 'Nom en français',
    name_en VARCHAR(255) COMMENT 'Nom en anglais',
    description_fr TEXT COMMENT 'Description en français',
    description_en TEXT COMMENT 'Description en anglais',
    image VARCHAR(255) COMMENT 'Image de la catégorie',
    position INT DEFAULT 0 COMMENT 'Ordre d\'affichage',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Catégorie active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE,
    INDEX idx_restaurant_active (restaurant_id, is_active),
    INDEX idx_position (position)
) ENGINE=InnoDB COMMENT='Catégories de plats par restaurant';

-- =====================================================
-- TABLE: dishes
-- Description: Plats du menu avec détails et prix
-- =====================================================
CREATE TABLE dishes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL COMMENT 'ID du restaurant propriétaire',
    category_id INT NOT NULL COMMENT 'ID de la catégorie',
    name_fr VARCHAR(255) NOT NULL COMMENT 'Nom du plat en français',
    name_en VARCHAR(255) COMMENT 'Nom du plat en anglais',
    description_fr TEXT COMMENT 'Description en français',
    description_en TEXT COMMENT 'Description en anglais',
    ingredients_fr TEXT COMMENT 'Ingrédients en français',
    ingredients_en TEXT COMMENT 'Ingrédients en anglais',
    price DECIMAL(10,2) NOT NULL COMMENT 'Prix du plat',
    image VARCHAR(255) COMMENT 'Image principale du plat',
    video_url VARCHAR(500) COMMENT 'URL de la vidéo (optionnel)',
    is_vegetarian BOOLEAN DEFAULT FALSE COMMENT 'Plat végétarien',
    is_vegan BOOLEAN DEFAULT FALSE COMMENT 'Plat vegan',
    is_spicy BOOLEAN DEFAULT FALSE COMMENT 'Plat épicé',
    allergens VARCHAR(255) COMMENT 'Allergènes (séparés par virgules)',
    preparation_time INT COMMENT 'Temps de préparation en minutes',
    position INT DEFAULT 0 COMMENT 'Ordre d\'affichage dans la catégorie',
    is_available BOOLEAN DEFAULT TRUE COMMENT 'Plat disponible',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Plat actif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_restaurant_category (restaurant_id, category_id),
    INDEX idx_available_active (is_available, is_active),
    INDEX idx_position (position),
    INDEX idx_price (price)
) ENGINE=InnoDB COMMENT='Plats du menu par restaurant';

-- =====================================================
-- TABLE: dish_options
-- Description: Options et accompagnements pour les plats
-- =====================================================
CREATE TABLE dish_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dish_id INT NOT NULL COMMENT 'ID du plat',
    name_fr VARCHAR(255) NOT NULL COMMENT 'Nom de l\'option en français',
    name_en VARCHAR(255) COMMENT 'Nom de l\'option en anglais',
    price DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Prix supplémentaire',
    is_required BOOLEAN DEFAULT FALSE COMMENT 'Option obligatoire',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Option active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (dish_id) REFERENCES dishes(id) ON DELETE CASCADE,
    INDEX idx_dish_active (dish_id, is_active)
) ENGINE=InnoDB COMMENT='Options et accompagnements des plats';

-- =====================================================
-- TABLE: orders
-- Description: Commandes passées par les clients
-- =====================================================
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL COMMENT 'ID du restaurant',
    order_number VARCHAR(20) UNIQUE NOT NULL COMMENT 'Numéro de commande unique',
    table_number VARCHAR(10) NOT NULL COMMENT 'Numéro de table',
    customer_name VARCHAR(255) COMMENT 'Nom du client (optionnel)',
    customer_phone VARCHAR(20) COMMENT 'Téléphone du client (optionnel)',
    language VARCHAR(5) DEFAULT 'fr' COMMENT 'Langue de la commande',
    subtotal DECIMAL(10,2) NOT NULL COMMENT 'Sous-total',
    tax_amount DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Montant de la taxe',
    total DECIMAL(10,2) NOT NULL COMMENT 'Total de la commande',
    status ENUM('NEW', 'CONFIRMED', 'PREPARING', 'READY', 'SERVED', 'CANCELLED') DEFAULT 'NEW' COMMENT 'Statut de la commande',
    notes TEXT COMMENT 'Notes spéciales du client',
    estimated_time INT COMMENT 'Temps estimé en minutes',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE,
    INDEX idx_restaurant_status (restaurant_id, status),
    INDEX idx_table_date (table_number, created_at),
    INDEX idx_order_number (order_number),
    INDEX idx_status_date (status, created_at)
) ENGINE=InnoDB COMMENT='Commandes des clients';

-- =====================================================
-- TABLE: order_items
-- Description: Détails des articles commandés
-- =====================================================
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL COMMENT 'ID de la commande',
    dish_id INT NOT NULL COMMENT 'ID du plat commandé',
    dish_name VARCHAR(255) NOT NULL COMMENT 'Nom du plat (copie pour historique)',
    quantity INT NOT NULL DEFAULT 1 COMMENT 'Quantité commandée',
    unit_price DECIMAL(10,2) NOT NULL COMMENT 'Prix unitaire',
    total_price DECIMAL(10,2) NOT NULL COMMENT 'Prix total pour cet article',
    options TEXT COMMENT 'Options sélectionnées (JSON)',
    special_instructions TEXT COMMENT 'Instructions spéciales',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (dish_id) REFERENCES dishes(id) ON DELETE RESTRICT,
    INDEX idx_order_dish (order_id, dish_id)
) ENGINE=InnoDB COMMENT='Articles détaillés des commandes';

-- =====================================================
-- TABLE: qr_codes
-- Description: QR codes générés pour les restaurants
-- =====================================================
CREATE TABLE qr_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL COMMENT 'ID du restaurant',
    code_type ENUM('RESTAURANT', 'TABLE') DEFAULT 'RESTAURANT' COMMENT 'Type de QR code',
    table_number VARCHAR(10) COMMENT 'Numéro de table (si type TABLE)',
    qr_data TEXT NOT NULL COMMENT 'Données du QR code',
    qr_image VARCHAR(255) COMMENT 'Chemin vers l\'image QR',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'QR code actif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE,
    INDEX idx_restaurant_type (restaurant_id, code_type),
    INDEX idx_active (is_active)
) ENGINE=InnoDB COMMENT='QR codes générés pour les restaurants';

-- =====================================================
-- TABLE: settings
-- Description: Paramètres globaux de l'application
-- =====================================================
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL COMMENT 'ID du restaurant',
    setting_key VARCHAR(100) NOT NULL COMMENT 'Clé du paramètre',
    setting_value TEXT COMMENT 'Valeur du paramètre',
    setting_type ENUM('STRING', 'INTEGER', 'BOOLEAN', 'JSON') DEFAULT 'STRING' COMMENT 'Type de données',
    description TEXT COMMENT 'Description du paramètre',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE,
    UNIQUE KEY unique_restaurant_setting (restaurant_id, setting_key),
    INDEX idx_restaurant_key (restaurant_id, setting_key)
) ENGINE=InnoDB COMMENT='Paramètres configurables par restaurant';

-- =====================================================
-- TABLE: activity_logs
-- Description: Journal des activités importantes
-- =====================================================
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT COMMENT 'ID du restaurant (si applicable)',
    user_type ENUM('RESTAURANT', 'CUSTOMER', 'SYSTEM') NOT NULL COMMENT 'Type d\'utilisateur',
    action VARCHAR(100) NOT NULL COMMENT 'Action effectuée',
    description TEXT COMMENT 'Description détaillée',
    ip_address VARCHAR(45) COMMENT 'Adresse IP',
    user_agent TEXT COMMENT 'User agent du navigateur',
    metadata JSON COMMENT 'Données supplémentaires',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE SET NULL,
    INDEX idx_restaurant_date (restaurant_id, created_at),
    INDEX idx_action_date (action, created_at),
    INDEX idx_user_type (user_type)
) ENGINE=InnoDB COMMENT='Journal des activités du système';

-- =====================================================
-- DONNÉES D'EXEMPLE ET CONFIGURATION INITIALE
-- =====================================================

-- Insertion d'un restaurant de démonstration
INSERT INTO restaurants (name, email, password_hash, phone, address, default_currency, default_language, public_id) 
VALUES (
    'Restaurant Demo',
    'demo@miammenu.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password
    '+225 01 02 03 04 05',
    '123 Rue de la Paix, Abidjan, Côte d\'Ivoire',
    'XOF',
    'fr',
    'demo-restaurant-2025'
);

-- Récupération de l'ID du restaurant demo
SET @demo_restaurant_id = LAST_INSERT_ID();

-- Insertion de catégories d'exemple
INSERT INTO categories (restaurant_id, name_fr, name_en, description_fr, description_en, position) VALUES
(@demo_restaurant_id, 'Entrées', 'Starters', 'Nos délicieuses entrées pour commencer votre repas', 'Our delicious starters to begin your meal', 1),
(@demo_restaurant_id, 'Plats Principaux', 'Main Courses', 'Nos spécialités ivoiriennes et internationales', 'Our Ivorian and international specialties', 2),
(@demo_restaurant_id, 'Desserts', 'Desserts', 'Nos desserts maison pour finir en beauté', 'Our homemade desserts for a sweet ending', 3),
(@demo_restaurant_id, 'Boissons', 'Beverages', 'Boissons fraîches et chaudes', 'Hot and cold beverages', 4);

-- Insertion de plats d'exemple
INSERT INTO dishes (restaurant_id, category_id, name_fr, name_en, description_fr, description_en, price, is_vegetarian, position) VALUES
(@demo_restaurant_id, 1, 'Salade d\'Avocat', 'Avocado Salad', 'Salade fraîche à l\'avocat et vinaigrette maison', 'Fresh avocado salad with house dressing', 2500.00, TRUE, 1),
(@demo_restaurant_id, 1, 'Accras de Morue', 'Cod Fritters', 'Beignets de morue épicés, spécialité antillaise', 'Spicy cod fritters, Caribbean specialty', 3000.00, FALSE, 2),
(@demo_restaurant_id, 2, 'Attiéké Poisson', 'Attiéké Fish', 'Attiéké avec poisson grillé et sauce tomate', 'Attiéké with grilled fish and tomato sauce', 4500.00, FALSE, 1),
(@demo_restaurant_id, 2, 'Riz au Gras', 'Jollof Rice', 'Riz parfumé aux légumes et épices', 'Fragrant rice with vegetables and spices', 3500.00, TRUE, 2),
(@demo_restaurant_id, 3, 'Tarte à la Banane', 'Banana Tart', 'Tarte maison aux bananes plantains', 'Homemade plantain banana tart', 2000.00, TRUE, 1),
(@demo_restaurant_id, 4, 'Bissap', 'Hibiscus Juice', 'Jus d\'hibiscus frais et naturel', 'Fresh and natural hibiscus juice', 1000.00, TRUE, 1);

-- Insertion de paramètres par défaut
INSERT INTO settings (restaurant_id, setting_key, setting_value, setting_type, description) VALUES
(@demo_restaurant_id, 'tax_rate', '18.0', 'STRING', 'Taux de TVA en pourcentage'),
(@demo_restaurant_id, 'currency_symbol', 'FCFA', 'STRING', 'Symbole de la devise'),
(@demo_restaurant_id, 'order_confirmation_required', 'false', 'BOOLEAN', 'Confirmation requise pour les commandes'),
(@demo_restaurant_id, 'max_orders_per_table', '10', 'INTEGER', 'Nombre maximum de commandes par table'),
(@demo_restaurant_id, 'restaurant_open_hours', '{"monday": "08:00-22:00", "tuesday": "08:00-22:00", "wednesday": "08:00-22:00", "thursday": "08:00-22:00", "friday": "08:00-23:00", "saturday": "08:00-23:00", "sunday": "10:00-21:00"}', 'JSON', 'Heures d\'ouverture du restaurant');

-- =====================================================
-- INDEX SUPPLÉMENTAIRES POUR LES PERFORMANCES
-- =====================================================

-- Index composites pour les requêtes fréquentes
CREATE INDEX idx_dishes_restaurant_category_active ON dishes(restaurant_id, category_id, is_active, is_available);
CREATE INDEX idx_orders_restaurant_status_date ON orders(restaurant_id, status, created_at DESC);
CREATE INDEX idx_categories_restaurant_position ON categories(restaurant_id, position, is_active);

-- =====================================================
-- VUES UTILES POUR LES REQUÊTES COMPLEXES
-- =====================================================

-- Vue pour le menu complet d'un restaurant
CREATE VIEW v_restaurant_menu AS
SELECT 
    r.id as restaurant_id,
    r.name as restaurant_name,
    r.public_id,
    c.id as category_id,
    c.name_fr as category_name_fr,
    c.name_en as category_name_en,
    c.position as category_position,
    d.id as dish_id,
    d.name_fr as dish_name_fr,
    d.name_en as dish_name_en,
    d.description_fr as dish_description_fr,
    d.description_en as dish_description_en,
    d.price,
    d.image as dish_image,
    d.is_vegetarian,
    d.is_vegan,
    d.is_spicy,
    d.position as dish_position
FROM restaurants r
JOIN categories c ON r.id = c.restaurant_id
JOIN dishes d ON c.id = d.category_id
WHERE r.is_active = TRUE 
  AND c.is_active = TRUE 
  AND d.is_active = TRUE 
  AND d.is_available = TRUE
ORDER BY c.position, d.position;

-- Vue pour les statistiques des commandes
CREATE VIEW v_order_stats AS
SELECT 
    r.id as restaurant_id,
    r.name as restaurant_name,
    DATE(o.created_at) as order_date,
    COUNT(o.id) as total_orders,
    SUM(o.total) as total_revenue,
    AVG(o.total) as average_order_value,
    COUNT(DISTINCT o.table_number) as unique_tables
FROM restaurants r
LEFT JOIN orders o ON r.id = o.restaurant_id
WHERE o.status != 'CANCELLED'
GROUP BY r.id, DATE(o.created_at)
ORDER BY order_date DESC;

-- =====================================================
-- TRIGGERS POUR LA COHÉRENCE DES DONNÉES
-- =====================================================

-- Trigger pour générer automatiquement le numéro de commande
DELIMITER //
CREATE TRIGGER tr_generate_order_number 
BEFORE INSERT ON orders
FOR EACH ROW
BEGIN
    DECLARE order_count INT;
    DECLARE new_order_number VARCHAR(20);
    
    -- Compter les commandes du jour pour ce restaurant
    SELECT COUNT(*) INTO order_count 
    FROM orders 
    WHERE restaurant_id = NEW.restaurant_id 
      AND DATE(created_at) = CURDATE();
    
    -- Générer le numéro de commande
    SET new_order_number = CONCAT(
        DATE_FORMAT(NOW(), '%Y%m%d'),
        '-',
        LPAD(NEW.restaurant_id, 3, '0'),
        '-',
        LPAD(order_count + 1, 4, '0')
    );
    
    SET NEW.order_number = new_order_number;
END//
DELIMITER ;

-- Trigger pour mettre à jour le timestamp des restaurants
DELIMITER //
CREATE TRIGGER tr_update_restaurant_timestamp
AFTER UPDATE ON dishes
FOR EACH ROW
BEGIN
    UPDATE restaurants 
    SET updated_at = CURRENT_TIMESTAMP 
    WHERE id = NEW.restaurant_id;
END//
DELIMITER ;

-- =====================================================
-- PROCÉDURES STOCKÉES UTILES
-- =====================================================

-- Procédure pour obtenir le menu complet d'un restaurant
DELIMITER //
CREATE PROCEDURE sp_get_restaurant_menu(IN p_public_id VARCHAR(50), IN p_language VARCHAR(5))
BEGIN
    DECLARE v_restaurant_id INT;
    
    -- Récupérer l'ID du restaurant
    SELECT id INTO v_restaurant_id 
    FROM restaurants 
    WHERE public_id = p_public_id AND is_active = TRUE;
    
    IF v_restaurant_id IS NOT NULL THEN
        -- Retourner les informations du restaurant
        SELECT 
            id, name, phone, address, logo, default_currency
        FROM restaurants 
        WHERE id = v_restaurant_id;
        
        -- Retourner les catégories et plats
        SELECT 
            c.id as category_id,
            CASE WHEN p_language = 'en' AND c.name_en IS NOT NULL 
                 THEN c.name_en ELSE c.name_fr END as category_name,
            c.position as category_position,
            d.id as dish_id,
            CASE WHEN p_language = 'en' AND d.name_en IS NOT NULL 
                 THEN d.name_en ELSE d.name_fr END as dish_name,
            CASE WHEN p_language = 'en' AND d.description_en IS NOT NULL 
                 THEN d.description_en ELSE d.description_fr END as dish_description,
            d.price,
            d.image,
            d.is_vegetarian,
            d.is_vegan,
            d.is_spicy,
            d.position as dish_position
        FROM categories c
        JOIN dishes d ON c.id = d.category_id
        WHERE c.restaurant_id = v_restaurant_id
          AND c.is_active = TRUE
          AND d.is_active = TRUE
          AND d.is_available = TRUE
        ORDER BY c.position, d.position;
    END IF;
END//
DELIMITER ;

-- =====================================================
-- COMMENTAIRES FINAUX
-- =====================================================

/*
Cette base de données a été conçue pour être :
1. PERFORMANTE : Index optimisés pour les requêtes fréquentes
2. ÉVOLUTIVE : Structure modulaire permettant l'ajout de fonctionnalités
3. SÉCURISÉE : Contraintes d'intégrité et validation des données
4. MULTILINGUE : Support natif du français et anglais, extensible
5. COMPLÈTE : Toutes les fonctionnalités du cahier des charges couvertes

Pour la maintenance :
- Sauvegarder régulièrement avec mysqldump
- Surveiller les performances avec EXPLAIN sur les requêtes lentes
- Nettoyer périodiquement les logs d'activité anciens
- Optimiser les tables avec OPTIMIZE TABLE si nécessaire
*/
