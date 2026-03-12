-- ===============================================================================
-- MIAMMENU v2.0 - CRÉATION COMPTE DÉMO RESTAURATEUR
-- ===============================================================================
-- Ce script crée un compte démo complet avec menu d'exemple
-- À exécuter après l'importation de database.sql et database_v2_simple.sql

-- Insertion du restaurant démo
INSERT IGNORE INTO restaurants (
    name, 
    email, 
    password_hash, 
    phone, 
    address, 
    default_currency, 
    default_language, 
    is_active, 
    status, 
    approved_at,
    trial_start_date,
    trial_end_date,
    subscription_type,
    created_at
) VALUES (
    'Restaurant La Belle Époque',
    'demo@miammenu.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- Mot de passe: demo123
    '+33 1 23 45 67 89',
    '123 Rue de la Gastronomie, 75001 Paris, France',
    'EUR',
    'fr',
    1,
    'approved',
    NOW(),
    NOW(),
    DATE_ADD(NOW(), INTERVAL 30 DAY),
    'trial',
    NOW()
);

-- Récupérer l'ID du restaurant (sera 1 si c'est le premier)
SET @restaurant_id = LAST_INSERT_ID();
IF @restaurant_id = 0 THEN
    SET @restaurant_id = (SELECT id FROM restaurants WHERE email = 'demo@miammenu.com' LIMIT 1);
END IF;

-- Insertion des catégories de démonstration
INSERT IGNORE INTO categories (restaurant_id, name_fr, name_en, description_fr, description_en, position, is_active, created_at) VALUES
(@restaurant_id, 'Entrées', 'Starters', 'Nos délicieuses entrées pour commencer votre repas', 'Our delicious starters to begin your meal', 1, 1, NOW()),
(@restaurant_id, 'Plats Principaux', 'Main Courses', 'Nos spécialités de la maison', 'Our house specialties', 2, 1, NOW()),
(@restaurant_id, 'Desserts', 'Desserts', 'Nos desserts faits maison', 'Our homemade desserts', 3, 1, NOW()),
(@restaurant_id, 'Boissons', 'Beverages', 'Nos boissons rafraîchissantes', 'Our refreshing beverages', 4, 1, NOW());

-- Récupérer les IDs des catégories
SET @cat_entrees = (SELECT id FROM categories WHERE restaurant_id = @restaurant_id AND name_fr = 'Entrées' LIMIT 1);
SET @cat_plats = (SELECT id FROM categories WHERE restaurant_id = @restaurant_id AND name_fr = 'Plats Principaux' LIMIT 1);
SET @cat_desserts = (SELECT id FROM categories WHERE restaurant_id = @restaurant_id AND name_fr = 'Desserts' LIMIT 1);
SET @cat_boissons = (SELECT id FROM categories WHERE restaurant_id = @restaurant_id AND name_fr = 'Boissons' LIMIT 1);

-- Insertion des plats de démonstration

-- ENTRÉES
INSERT IGNORE INTO dishes (category_id, name_fr, name_en, description_fr, description_en, price, is_available, is_active, created_at) VALUES
(@cat_entrees, 'Salade César', 'Caesar Salad', 'Salade romaine, croûtons, parmesan, sauce César maison', 'Romaine lettuce, croutons, parmesan, homemade Caesar dressing', 12.50, 1, 1, NOW()),
(@cat_entrees, 'Soupe à l\'oignon', 'French Onion Soup', 'Soupe traditionnelle française gratinée au fromage', 'Traditional French soup with cheese gratin', 9.80, 1, 1, NOW());

-- PLATS PRINCIPAUX
INSERT IGNORE INTO dishes (category_id, name_fr, name_en, description_fr, description_en, price, is_available, is_active, created_at) VALUES
(@cat_plats, 'Bœuf Bourguignon', 'Beef Bourguignon', 'Bœuf mijoté au vin rouge avec légumes de saison', 'Beef braised in red wine with seasonal vegetables', 24.90, 1, 1, NOW()),
(@cat_plats, 'Saumon Grillé', 'Grilled Salmon', 'Filet de saumon grillé, sauce hollandaise, légumes verts', 'Grilled salmon fillet, hollandaise sauce, green vegetables', 22.50, 1, 1, NOW()),
(@cat_plats, 'Risotto aux Champignons', 'Mushroom Risotto', 'Risotto crémeux aux champignons de saison', 'Creamy risotto with seasonal mushrooms', 18.90, 0, 1, NOW());

-- DESSERTS
INSERT IGNORE INTO dishes (category_id, name_fr, name_en, description_fr, description_en, price, is_available, is_active, created_at) VALUES
(@cat_desserts, 'Tarte Tatin', 'Tarte Tatin', 'Tarte aux pommes caramélisées, crème fraîche', 'Caramelized apple tart with fresh cream', 8.50, 1, 1, NOW()),
(@cat_desserts, 'Mousse au Chocolat', 'Chocolate Mousse', 'Mousse au chocolat noir 70%, chantilly', '70% dark chocolate mousse with whipped cream', 7.90, 1, 1, NOW());

-- BOISSONS
INSERT IGNORE INTO dishes (category_id, name_fr, name_en, description_fr, description_en, price, is_available, is_active, created_at) VALUES
(@cat_boissons, 'Vin Rouge - Côtes du Rhône', 'Red Wine - Côtes du Rhône', 'Bouteille de vin rouge, millésime 2020', 'Red wine bottle, vintage 2020', 28.00, 1, 1, NOW()),
(@cat_boissons, 'Eau Pétillante', 'Sparkling Water', 'Bouteille d\'eau pétillante 50cl', 'Sparkling water bottle 50cl', 3.50, 1, 1, NOW());

-- Message de confirmation
SELECT 'Compte démo restaurateur créé avec succès!' AS 'RÉSULTAT';
SELECT 
    'demo@miammenu.com' AS 'EMAIL',
    'demo123' AS 'MOT_DE_PASSE',
    'Restaurant La Belle Époque' AS 'RESTAURANT';

-- Afficher le résumé du menu créé
SELECT 
    c.name_fr AS 'CATÉGORIE',
    COUNT(d.id) AS 'NOMBRE_PLATS',
    MIN(d.price) AS 'PRIX_MIN',
    MAX(d.price) AS 'PRIX_MAX'
FROM categories c
LEFT JOIN dishes d ON c.id = d.category_id AND d.is_active = 1
WHERE c.restaurant_id = @restaurant_id AND c.is_active = 1
GROUP BY c.id, c.name_fr
ORDER BY c.position;
