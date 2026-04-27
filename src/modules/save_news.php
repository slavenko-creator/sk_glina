<?php
session_start();
require_once '../admin/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'message' => 'CSRF token invalid']);
    exit;
}

$id = $_POST['id'] ?? null;
$title = $_POST['title'];
$content = $_POST['content'];
$status = $_POST['status'] ?? 'draft';
$category = $_POST['category'] ?? null;
$author = $_POST['author'] ?? $_SESSION['username'];
$summary = $_POST['summary'] ?? null;
$tags = $_POST['tags'] ?? null;

try {
    if ($id) {
        // Update existing news
        $stmt = $pdo->prepare("UPDATE news SET title = ?, content = ?, status = ?, category = ?, author = ?, summary = ?, tags = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$title, $content, $status, $category, $author, $summary, $tags, $id]);
    } else {
        // Insert new news
        $slug = generateSlug($title);
        $stmt = $pdo->prepare("INSERT INTO news (title, slug, content, status, category, author, summary, tags, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$title, $slug, $content, $status, $category, $author, $summary, $tags]);
        $id = $pdo->lastInsertId();
    }
    
    // Handle featured image upload
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '/var/www/html/hss-web/src/uploads/gallery/';
        $fileName = time() . '_' . basename($_FILES['featured_image']['name']);
        $targetPath = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $targetPath)) {
            $webPath = '/hss-web/src/uploads/gallery/' . $fileName;
            $stmt = $pdo->prepare("UPDATE news SET featured_image = ? WHERE id = ?");
            $stmt->execute([$webPath, $id]);
        }
    }
    
    echo json_encode(['success' => true, 'id' => $id]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function generateSlug($string) {
    $string = strtolower($string);
    $string = preg_replace('/[^a-z0-9\-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    $string = trim($string, '-');
    return $string;
}
?>