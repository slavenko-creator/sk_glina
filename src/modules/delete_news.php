<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) exit;

// 1️⃣ dohvat slika
$stmt = $pdo->prepare("SELECT image_path FROM news_images WHERE news_id = ?");
$stmt->execute([$id]);

$images = $stmt->fetchAll(PDO::FETCH_COLUMN);

// 2️⃣ briši fizičke fajlove
$dir = __DIR__ . '/../../uploads/news/';
foreach ($images as $img) {
    $file = $dir . $img;
    if (is_file($file)) {
        unlink($file);
    }
}

// 3️⃣ briši vijest (cascade briše news_images)
$pdo->prepare("DELETE FROM news WHERE id = ?")->execute([$id]);

header('Location: vijesti.php');
exit;
