<?php
// config/db.php
function getPDO() {
    static $pdo = null;
    
    if ($pdo === null) {
        $host = 'localhost';
        $db   = 'hss_web_admin';
        $user = 'admin';
        $pass = 'admin123';
        $charset = 'utf8mb4';
        
        try {
            $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            die("<div class='error'>Ne mogu se spojiti na bazu: " . $e->getMessage() . "</div>");
        }
    }
    
    return $pdo;
}
?>