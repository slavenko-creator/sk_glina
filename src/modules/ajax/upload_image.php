<?php
session_start();
require_once __DIR__ . '/../../admin/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Niste prijavljeni']);
    exit;
}

if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'message' => 'CSRF token invalid']);
    exit;
}

$news_id = $_POST['news_id'] ?? 0;
$uploaded_images = [];

try {
    $uploadDir = '/var/www/html/hss-web/src/uploads/gallery/';
    
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
        for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
            if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                // Validacija
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $fileType = mime_content_type($_FILES['images']['tmp_name'][$i]);
                
                if (!in_array($fileType, $allowedTypes)) {
                    continue;
                }
                
                // Generiraj ime
                $fileName = time() . '_' . $i . '_' . preg_replace('/[^a-zA-Z0-9\.\-]/', '_', $_FILES['images']['name'][$i]);
                $targetPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $targetPath)) {
                    $webPath = '/hss-web/src/uploads/gallery/' . $fileName;
                    
                    // Spremi u bazu
                    $stmt = $pdo->prepare("INSERT INTO news_images 
                        (news_id, image_path, sort_order, created_at) 
                        VALUES (?, ?, (SELECT COALESCE(MAX(sort_order), 0) + 1 FROM (SELECT * FROM news_images) AS temp WHERE news_id = ?), NOW())");
                    $stmt->execute([$news_id, $webPath, $news_id]);
                    
                    $image_id = $pdo->lastInsertId();
                    
                    $uploaded_images[] = [
                        'id' => $image_id,
                        'image_path' => $webPath,
                        'is_featured' => 0,
                        'sort_order' => 0
                    ];
                }
            }
        }
    }
    
    echo json_encode([
        'success' => true, 
        'images' => $uploaded_images,
        'message' => 'Slike uspješno učitane'
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Greška baze podataka']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>