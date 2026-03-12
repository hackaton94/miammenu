<?php
/**
 * Script de création du compte démo restaurateur
 * MiamMenu v2.0
 */

require_once 'config/config.php';

try {
    $db = getDatabase();
    
    // Données du restaurant démo
    $demo_data = [
        'name' => 'Restaurant La Belle Époque',
        'email' => 'demo@miammenu.com',
        'password' => 'demo123',
        'phone' => '+33 1 23 45 67 89',
        'address' => '123 Rue de la Gastronomie, 75001 Paris, France',
        'default_currency' => 'EUR',
        'default_language' => 'fr'
    ];
    
    // Vérifier si le restaurant démo existe déjà
    $existing = $db->selectOne(
        "SELECT id FROM restaurants WHERE email = ?",
        [$demo_data['email']]
    );
    
    if ($existing) {
        echo "✅ Restaurant démo existe déjà (ID: " . $existing['id'] . ")\n";
        $restaurant_id = $existing['id'];
    } else {
        // Créer le restaurant démo
        $restaurant_id = $db->insert(
            "INSERT INTO restaurants (name, email, password_hash, phone, address, default_currency, default_language, is_active, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 'approved', NOW())",
            [
                $demo_data['name'],
                $demo_data['email'],
                password_hash($demo_data['password'], PASSWORD_DEFAULT),
                $demo_data['phone'],
                $demo_data['address'],
                $demo_data['default_currency'],
                $demo_data['default_language']
            ]
        );
        echo "✅ Restaurant démo créé avec succès (ID: $restaurant_id)\n";
    }
    
    // Créer des catégories de démonstration
    $categories = [
        [
            'name_fr' => 'Entrées',
            'name_en' => 'Starters',
            'description_fr' => 'Nos délicieuses entrées pour commencer votre repas',
            'description_en' => 'Our delicious starters to begin your meal',
            'position' => 1
        ],
        [
            'name_fr' => 'Plats Principaux',
            'name_en' => 'Main Courses',
            'description_fr' => 'Nos spécialités de la maison',
            'description_en' => 'Our house specialties',
            'position' => 2
        ],
        [
            'name_fr' => 'Desserts',
            'name_en' => 'Desserts',
            'description_fr' => 'Nos desserts faits maison',
            'description_en' => 'Our homemade desserts',
            'position' => 3
        ],
        [
            'name_fr' => 'Boissons',
            'name_en' => 'Beverages',
            'description_fr' => 'Nos boissons rafraîchissantes',
            'description_en' => 'Our refreshing beverages',
            'position' => 4
        ]
    ];
    
    $category_ids = [];
    foreach ($categories as $category) {
        // Vérifier si la catégorie existe déjà
        $existing_cat = $db->selectOne(
            "SELECT id FROM categories WHERE restaurant_id = ? AND name_fr = ?",
            [$restaurant_id, $category['name_fr']]
        );
        
        if ($existing_cat) {
            $category_ids[] = $existing_cat['id'];
            echo "✅ Catégorie '{$category['name_fr']}' existe déjà\n";
        } else {
            $cat_id = $db->insert(
                "INSERT INTO categories (restaurant_id, name_fr, name_en, description_fr, description_en, position, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())",
                [
                    $restaurant_id,
                    $category['name_fr'],
                    $category['name_en'],
                    $category['description_fr'],
                    $category['description_en'],
                    $category['position']
                ]
            );
            $category_ids[] = $cat_id;
            echo "✅ Catégorie '{$category['name_fr']}' créée\n";
        }
    }
    
    // Créer des plats de démonstration
    $dishes = [
        // Entrées
        [
            'category_index' => 0,
            'name_fr' => 'Salade César',
            'name_en' => 'Caesar Salad',
            'description_fr' => 'Salade romaine, croûtons, parmesan, sauce César maison',
            'description_en' => 'Romaine lettuce, croutons, parmesan, homemade Caesar dressing',
            'price' => 12.50,
            'is_available' => 1
        ],
        [
            'category_index' => 0,
            'name_fr' => 'Soupe à l\'oignon',
            'name_en' => 'French Onion Soup',
            'description_fr' => 'Soupe traditionnelle française gratinée au fromage',
            'description_en' => 'Traditional French soup with cheese gratin',
            'price' => 9.80,
            'is_available' => 1
        ],
        
        // Plats principaux
        [
            'category_index' => 1,
            'name_fr' => 'Bœuf Bourguignon',
            'name_en' => 'Beef Bourguignon',
            'description_fr' => 'Bœuf mijoté au vin rouge avec légumes de saison',
            'description_en' => 'Beef braised in red wine with seasonal vegetables',
            'price' => 24.90,
            'is_available' => 1
        ],
        [
            'category_index' => 1,
            'name_fr' => 'Saumon Grillé',
            'name_en' => 'Grilled Salmon',
            'description_fr' => 'Filet de saumon grillé, sauce hollandaise, légumes verts',
            'description_en' => 'Grilled salmon fillet, hollandaise sauce, green vegetables',
            'price' => 22.50,
            'is_available' => 1
        ],
        [
            'category_index' => 1,
            'name_fr' => 'Risotto aux Champignons',
            'name_en' => 'Mushroom Risotto',
            'description_fr' => 'Risotto crémeux aux champignons de saison',
            'description_en' => 'Creamy risotto with seasonal mushrooms',
            'price' => 18.90,
            'is_available' => 0
        ],
        
        // Desserts
        [
            'category_index' => 2,
            'name_fr' => 'Tarte Tatin',
            'name_en' => 'Tarte Tatin',
            'description_fr' => 'Tarte aux pommes caramélisées, crème fraîche',
            'description_en' => 'Caramelized apple tart with fresh cream',
            'price' => 8.50,
            'is_available' => 1
        ],
        [
            'category_index' => 2,
            'name_fr' => 'Mousse au Chocolat',
            'name_en' => 'Chocolate Mousse',
            'description_fr' => 'Mousse au chocolat noir 70%, chantilly',
            'description_en' => '70% dark chocolate mousse with whipped cream',
            'price' => 7.90,
            'is_available' => 1
        ],
        
        // Boissons
        [
            'category_index' => 3,
            'name_fr' => 'Vin Rouge - Côtes du Rhône',
            'name_en' => 'Red Wine - Côtes du Rhône',
            'description_fr' => 'Bouteille de vin rouge, millésime 2020',
            'description_en' => 'Red wine bottle, vintage 2020',
            'price' => 28.00,
            'is_available' => 1
        ],
        [
            'category_index' => 3,
            'name_fr' => 'Eau Pétillante',
            'name_en' => 'Sparkling Water',
            'description_fr' => 'Bouteille d\'eau pétillante 50cl',
            'description_en' => 'Sparkling water bottle 50cl',
            'price' => 3.50,
            'is_available' => 1
        ]
    ];
    
    foreach ($dishes as $dish) {
        $category_id = $category_ids[$dish['category_index']];
        
        // Vérifier si le plat existe déjà
        $existing_dish = $db->selectOne(
            "SELECT id FROM dishes WHERE category_id = ? AND name_fr = ?",
            [$category_id, $dish['name_fr']]
        );
        
        if (!$existing_dish) {
            $db->insert(
                "INSERT INTO dishes (category_id, name_fr, name_en, description_fr, description_en, price, is_available, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())",
                [
                    $category_id,
                    $dish['name_fr'],
                    $dish['name_en'],
                    $dish['description_fr'],
                    $dish['description_en'],
                    $dish['price'],
                    $dish['is_available']
                ]
            );
            echo "✅ Plat '{$dish['name_fr']}' créé\n";
        } else {
            echo "✅ Plat '{$dish['name_fr']}' existe déjà\n";
        }
    }
    
    echo "\n🎉 Compte démo restaurateur créé avec succès !\n";
    echo "📧 Email: " . $demo_data['email'] . "\n";
    echo "🔑 Mot de passe: " . $demo_data['password'] . "\n";
    echo "🏪 Restaurant: " . $demo_data['name'] . "\n";
    echo "📍 Adresse: " . $demo_data['address'] . "\n";
    
} catch (Exception $e) {
    echo "❌ Erreur lors de la création du compte démo: " . $e->getMessage() . "\n";
}
?>
