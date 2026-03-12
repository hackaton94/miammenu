<?php
/**
 * Configuration de la base de données MySQL
 * 
 * Ce fichier contient les paramètres de connexion à la base de données MySQL.
 * Modifiez ces valeurs selon votre configuration WampServer.
 * 
 * @version 1.0
 * @author MiamMenu Team
 */

// Configuration de la base de données
define('DB_HOST', 'localhost');        // Adresse du serveur MySQL (généralement localhost avec WampServer)
define('DB_NAME', 'miammenu');         // Nom de la base de données
define('DB_USER', 'root');             // Nom d'utilisateur MySQL (par défaut 'root' avec WampServer)
define('DB_PASS', '');                 // Mot de passe MySQL (vide par défaut avec WampServer)
define('DB_CHARSET', 'utf8mb4');       // Jeu de caractères pour supporter les emojis et caractères spéciaux

// Configuration avancée
define('DB_PORT', 3306);               // Port MySQL (3306 par défaut)

/**
 * Classe de gestion de la base de données
 * Utilise PDO pour une connexion sécurisée avec requêtes préparées
 */
class Database {
    private static $instance = null;
    private $connection;
    
    /**
     * Constructeur privé pour implémenter le pattern Singleton
     * Établit la connexion à la base de données
     */
    private function __construct() {
        try {
            // Chaîne de connexion PDO
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            // Options PDO pour la sécurité et les performances
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,        // Activer les exceptions
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,   // Mode de récupération par défaut
                PDO::ATTR_EMULATE_PREPARES => false,                // Requêtes préparées natives
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET // Définir le charset
            ];
            
            // Création de la connexion PDO
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            
        } catch (PDOException $e) {
            // En cas d'erreur de connexion, afficher un message d'erreur et arrêter l'exécution
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }
    }
    
    /**
     * Méthode pour obtenir l'instance unique de la base de données (Singleton)
     * 
     * @return Database Instance unique de la classe Database
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Obtenir la connexion PDO
     * 
     * @return PDO Objet de connexion PDO
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Préparer et exécuter une requête SELECT
     * 
     * @param string $query Requête SQL
     * @param array $params Paramètres de la requête
     * @return array Résultats de la requête
     */
    public function select($query, $params = []) {
        try {
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur SELECT : " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Préparer et exécuter une requête SELECT pour un seul résultat
     * 
     * @param string $query Requête SQL
     * @param array $params Paramètres de la requête
     * @return array|false Résultat de la requête ou false
     */
    public function selectOne($query, $params = []) {
        try {
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur SELECT ONE : " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Préparer et exécuter une requête INSERT
     * 
     * @param string $query Requête SQL
     * @param array $params Paramètres de la requête
     * @return int|false ID du dernier enregistrement inséré ou false
     */
    public function insert($query, $params = []) {
        try {
            $stmt = $this->connection->prepare($query);
            $result = $stmt->execute($params);
            return $result ? $this->connection->lastInsertId() : false;
        } catch (PDOException $e) {
            error_log("Erreur INSERT : " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Préparer et exécuter une requête UPDATE ou DELETE
     * 
     * @param string $query Requête SQL
     * @param array $params Paramètres de la requête
     * @return int|false Nombre de lignes affectées ou false
     */
    public function execute($query, $params = []) {
        try {
            $stmt = $this->connection->prepare($query);
            $result = $stmt->execute($params);
            return $result ? $stmt->rowCount() : false;
        } catch (PDOException $e) {
            error_log("Erreur EXECUTE : " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Commencer une transaction
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    /**
     * Valider une transaction
     */
    public function commit() {
        return $this->connection->commit();
    }
    
    /**
     * Annuler une transaction
     */
    public function rollback() {
        return $this->connection->rollback();
    }
    
    /**
     * Vérifier si la base de données est accessible
     * 
     * @return bool True si la connexion est active, false sinon
     */
    public function isConnected() {
        try {
            $this->connection->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}

/**
 * Fonction utilitaire pour obtenir rapidement une connexion à la base de données
 * 
 * @return PDO Objet de connexion PDO
 */
function getDB() {
    return Database::getInstance()->getConnection();
}

/**
 * Fonction utilitaire pour obtenir l'instance de la classe Database
 * 
 * @return Database Instance de la classe Database
 */
function getDatabase() {
    return Database::getInstance();
}

// Test de connexion (uniquement en mode développement)
if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
    $db = Database::getInstance();
    if ($db->isConnected()) {
        echo "<!-- Connexion à la base de données réussie -->\n";
    } else {
        echo "<!-- Erreur de connexion à la base de données -->\n";
    }
}
?>
