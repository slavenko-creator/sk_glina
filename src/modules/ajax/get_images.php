<?php
session_start();
require_once __DIR__ . '/../../admin/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Niste prijavljeni']);
    exit;
}

$news_id = $_GET['news_id'] ?? 0;

try {
    $stmt = $pdo->prepare("SELECT * FROM news_images WHERE news_id = ? ORDER BY is_featured DESC, sort_order, id");
    $stmt->execute([$news_id]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'images' => $images]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Greška baze podataka']);
}
?>