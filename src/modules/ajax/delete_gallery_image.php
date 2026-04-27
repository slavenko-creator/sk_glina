<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

// CSRF provjera
if (empty($data['csrf_token']) || $data['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'message' => 'CSRF token nevaljan']);
    exit;
}

$image_id = isset($data['image_id']) ? (int)$data['image_id'] : 0;

if ($image_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Neispravan ID slike']);
    exit;
}

try {
    // Dohvati podatke o slici prije brisanja
    $stmt = $pdo->prepare("SELECT image_path FROM news_images WHERE id = :id");
    $stmt->execute([':id' => $image_id]);
    $image = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$image) {
        echo json_encode(['success' => false, 'message' => 'Slika nije pronađena']);
        exit;
    }
    
    // Obriši iz baze
    $stmt = $pdo->prepare("DELETE FROM news_images WHERE id = :id");
    $stmt->execute([':id' => $image_id]);
    
    // Obriši fajlove
    $uploadDir = UPLOAD_DIR;
    $mainImage = $uploadDir . $image['image_path'];
    $thumbImage = $uploadDir . 'thumb_' . $image['image_path'];
    
    if (file_exists($mainImage)) unlink($mainImage);
    if (file_exists($thumbImage)) unlink($thumbImage);
    
    echo json_encode([
        'success' => true,
        'message' => 'Slika obrisana iz galerije'
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>