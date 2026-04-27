<?php
session_start();
header('Content-Type: application/json');

// Omogući prikaz grešaka za debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Provjera prijave
if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Niste prijavljeni']);
    exit;
}

// Provjera CSRF tokena (ako koristite)
if (!isset($_POST['csrf_token']) || (isset($_SESSION['csrf_token']) && $_POST['csrf_token'] !== $_SESSION['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'CSRF token nevažeći']);
    exit;
}

if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'Nevažeći ID vijesti']);
    exit;
}

// Spajanje na bazu - KORISTIMO VAŠE PODATKE
$host = 'localhost';
$db   = 'hss_web_admin';  // Provjerite je li ovo točno ime baze
$user = 'admin';          // Vaš korisnik
$pass = 'admin123';       // Vaša lozinka
$charset = 'utf8mb4';

try {
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Greška pri spajanju na bazu: ' . $e->getMessage()]);
    exit;
}

try {
    $news_id = (int)$_POST['id'];
    
    // 1. Provjeri da li vijest postoji
    $stmt = $pdo->prepare("SELECT title FROM news WHERE id = ?");
    $stmt->execute([$news_id]);
    $news = $stmt->fetch();
    
    if (!$news) {
        echo json_encode(['success' => false, 'message' => 'Vijest nije pronađena']);
        exit;
    }
    
    // 2. Provjeri da li postoji tablica news_images
    $tableExists = $pdo->query("SHOW TABLES LIKE 'news_images'")->fetch();
    
    if ($tableExists) {
        // Prvo obriši povezane slike iz baze
        $stmt = $pdo->prepare("SELECT image_path FROM news_images WHERE news_id = ?");
        $stmt->execute([$news_id]);
        $images = $stmt->fetchAll();
        
        // Obriši fizičke datoteke
        foreach ($images as $image) {
            if (isset($image['image_path']) && file_exists($image['image_path'])) {
                @unlink($image['image_path']);
                
                // Pokušaj obrisati i thumbnail ako postoji
                $thumb_path = dirname($image['image_path']) . '/thumbs/' . basename($image['image_path']);
                if (file_exists($thumb_path)) {
                    @unlink($thumb_path);
                }
            }
        }
        
        // Obriši slike iz baze
        $stmt = $pdo->prepare("DELETE FROM news_images WHERE news_id = ?");
        $stmt->execute([$news_id]);
    }
    
    // 3. Obriši vijest
    $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
    $stmt->execute([$news_id]);
    
    // 4. Provjeri je li uspješno obrisano
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true, 
            'message' => 'Vijest "' . htmlspecialchars($news['title']) . '" uspješno obrisana'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Vijest nije obrisana']);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Greška pri brisanju: ' . $e->getMessage()
    ]);
}
?>