<?php
session_start();
require_once '../admin/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'message' => 'CSRF token invalid']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'archive':
            $stmt = $pdo->prepare("UPDATE news SET status = 'archived', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            echo json_encode(['success' => true]);
            break;
            
        case 'delete':
            // Prvo obriši slike
            $stmt = $pdo->prepare("SELECT image_path FROM news_images WHERE news_id = ?");
            $stmt->execute([$_POST['id']]);
            $images = $stmt->fetchAll();
            
            foreach ($images as $image) {
                if (file_exists('/var/www/html/hss-web/' . $image['image_path'])) {
                    unlink('/var/www/html/hss-web/' . $image['image_path']);
                }
            }
            
            // Onda obriši slike iz baze
            $stmt = $pdo->prepare("DELETE FROM news_images WHERE news_id = ?");
            $stmt->execute([$_POST['id']]);
            
            // Na kraju obriši vijest
            $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            
            echo json_encode(['success' => true]);
            break;
            
        case 'bulk_publish':
            $ids = $_POST['ids'];
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            $stmt = $pdo->prepare("UPDATE news SET status = 'published', updated_at = NOW() WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            echo json_encode(['success' => true]);
            break;
            
        case 'bulk_delete':
            $ids = $_POST['ids'];
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            
            // Dohvati sve slike
            $stmt = $pdo->prepare("SELECT image_path FROM news_images WHERE news_id IN ($placeholders)");
            $stmt->execute($ids);
            $images = $stmt->fetchAll();
            
            foreach ($images as $image) {
                if (file_exists('/var/www/html/hss-web/' . $image['image_path'])) {
                    unlink('/var/www/html/hss-web/' . $image['image_path']);
                }
            }
            
            // Obriši slike iz baze
            $stmt = $pdo->prepare("DELETE FROM news_images WHERE news_id IN ($placeholders)");
            $stmt->execute($ids);
            
            // Obriši vijesti
            $stmt = $pdo->prepare("DELETE FROM news WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            
            echo json_encode(['success' => true]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>