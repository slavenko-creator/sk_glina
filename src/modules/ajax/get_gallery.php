<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Niste prijavljeni']);
    exit;
}

$news_id = isset($_GET['news_id']) ? (int)$_GET['news_id'] : 0;

if ($news_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Neispravan ID vijesti']);
    exit;
}

try {
    // Dohvati sve slike za ovu vijest
    $stmt = $pdo->prepare("
        SELECT id, image_path, sort_order, created_at, is_featured 
        FROM news_images 
        WHERE news_id = :news_id 
        ORDER BY sort_order ASC, created_at ASC
    ");
    $stmt->execute([':news_id' => $news_id]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Dodaj punu putanju
    foreach ($images as &$image) {
        $image['image_url'] = WEB_UPLOAD_PATH . $image['image_path'];
        $image['thumb_url'] = WEB_UPLOAD_PATH . 'thumb_' . $image['image_path'];
    }
    
    echo json_encode([
        'success' => true,
        'images' => $images
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>