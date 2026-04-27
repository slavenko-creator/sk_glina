<?php
session_start();
header('Content-Type: application/json');

// Provjera prijave
if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Niste prijavljeni']);
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Nevažeći ID vijesti']);
    exit;
}

// Spajanje na bazu
$host = 'localhost';
$db   = 'hss_web_admin';
$user = 'admin';
$pass = 'admin123';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Greška baze: ' . $e->getMessage()]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $news = $stmt->fetch();
    
    if (!$news) {
        echo json_encode(['success' => false, 'message' => 'Vijest nije pronađena']);
        exit;
    }
    
    $response = [
        'success' => true,
        'id' => $news['id'],
        'title' => $news['title'] ?? '',
        'content' => $news['content'] ?? '',
        'created_at' => $news['created_at'] ?? date('Y-m-d H:i:s')
    ];
    
    // Dodaj status samo ako postoji
    if (isset($news['status'])) {
        $response['status'] = $news['status'];
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>