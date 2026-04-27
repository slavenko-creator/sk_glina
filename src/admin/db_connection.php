<?php
// /var/www/html/hss-web/src/admin/db_connection.php

class Database {
    private static $instance = null;
    private $pdo;
    
    private function __construct() {
        $host = 'localhost';
        $db   = 'hss_web_admin';
        $user = 'admin';
        $pass = 'admin123';
        $charset = 'utf8mb4';
        
        $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        
        try {
            $this->pdo = new PDO($dsn, $user, $pass, $options);
        } catch (\PDOException $e) {
            error_log("Database connection error: " . $e->getMessage());
            die(json_encode([
                'success' => false,
                'message' => 'Greška pri spajanju na bazu podataka'
            ]));
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance->pdo;
    }
    
    // Helper metode
    public static function prepare($sql) {
        return self::getInstance()->prepare($sql);
    }
    
    public static function lastInsertId() {
        return self::getInstance()->lastInsertId();
    }
    
    public static function beginTransaction() {
        return self::getInstance()->beginTransaction();
    }
    
    public static function commit() {
        return self::getInstance()->commit();
    }
    
    public static function rollBack() {
        return self::getInstance()->rollBack();
    }
    
    public static function query($sql) {
        return self::getInstance()->query($sql);
    }
}

// Alias za jednostavniji pristup
function getDB() {
    return Database::getInstance();
}

// Inicijalizirajte $pdo varijablu za backward compatibility
$pdo = Database::getInstance();
?>