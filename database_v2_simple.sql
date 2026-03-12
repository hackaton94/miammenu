-- ========================================
-- MiamMenu v2.0 - Sécurité Avancée (Version Simplifiée)
-- Sans système de codes restaurateur
-- ========================================

-- Table des superadmins
CREATE TABLE IF NOT EXISTS superadmins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(191) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Modification de la table restaurants pour la validation
-- Ajout des colonnes pour la gestion superadmin

-- Ajout de la colonne status si elle n'existe pas
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'restaurants' AND COLUMN_NAME = 'status') = 0,
    'ALTER TABLE restaurants ADD COLUMN status ENUM(\'pending\', \'approved\', \'rejected\', \'suspended\') DEFAULT \'approved\'',
    'SELECT "Colonne status existe déjà" AS message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Ajout de la colonne approved_by si elle n'existe pas
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'restaurants' AND COLUMN_NAME = 'approved_by') = 0,
    'ALTER TABLE restaurants ADD COLUMN approved_by INT NULL',
    'SELECT "Colonne approved_by existe déjà" AS message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Ajout de la colonne approved_at si elle n'existe pas
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'restaurants' AND COLUMN_NAME = 'approved_at') = 0,
    'ALTER TABLE restaurants ADD COLUMN approved_at TIMESTAMP NULL',
    'SELECT "Colonne approved_at existe déjà" AS message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Ajout de la colonne trial_start_date si elle n'existe pas
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'restaurants' AND COLUMN_NAME = 'trial_start_date') = 0,
    'ALTER TABLE restaurants ADD COLUMN trial_start_date TIMESTAMP NULL',
    'SELECT "Colonne trial_start_date existe déjà" AS message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Ajout de la colonne trial_end_date si elle n'existe pas
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'restaurants' AND COLUMN_NAME = 'trial_end_date') = 0,
    'ALTER TABLE restaurants ADD COLUMN trial_end_date TIMESTAMP NULL',
    'SELECT "Colonne trial_end_date existe déjà" AS message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Ajout de la colonne subscription_type si elle n'existe pas
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'restaurants' AND COLUMN_NAME = 'subscription_type') = 0,
    'ALTER TABLE restaurants ADD COLUMN subscription_type ENUM(\'trial\', \'basic\', \'premium\') DEFAULT \'trial\'',
    'SELECT "Colonne subscription_type existe déjà" AS message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Table des logs d'activité
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('superadmin', 'restaurant') NOT NULL,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des notifications
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('superadmin', 'restaurant') NOT NULL,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(191) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des paramètres système
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'integer', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    is_public BOOLEAN DEFAULT FALSE,
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES superadmins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion du superadmin par défaut (mot de passe: password)
INSERT IGNORE INTO superadmins (username, email, password_hash, full_name, phone) VALUES
('superadmin', 'admin@miammenu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Super Administrateur', '+225 00 00 00 00');

-- Paramètres système par défaut
INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_type, description, is_public) VALUES
('trial_duration_days', '30', 'integer', 'Durée de la période d\'essai en jours', FALSE),
('email_notifications_enabled', 'true', 'boolean', 'Activer les notifications par email', FALSE),
('maintenance_mode', 'false', 'boolean', 'Mode maintenance du système', TRUE),
('app_version', '2.0.0', 'string', 'Version de l\'application', TRUE),
('support_email', 'support@miammenu.com', 'string', 'Email de support', TRUE);

-- Mise à jour des restaurants existants pour compatibilité v2
UPDATE restaurants 
SET status = 'approved', 
    approved_at = NOW(),
    trial_start_date = NOW(),
    trial_end_date = DATE_ADD(NOW(), INTERVAL 30 DAY),
    subscription_type = 'trial'
WHERE status IS NULL OR status = '';

-- Message de confirmation
SELECT 'MiamMenu v2.0 - Version simplifiée installée avec succès !' AS 'RÉSULTAT';
SELECT 'Connexion superadmin: superadmin / password' AS 'IDENTIFIANTS';
SELECT 'Inscription restaurateur: directement approuvée' AS 'INSCRIPTION';
