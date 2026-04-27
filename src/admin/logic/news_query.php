<?php
require_once __DIR__ . '/../db_connection.php';

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = min(100, max(10, (int)($_GET['limit'] ?? 20)));
$offset = ($page - 1) * $limit;

$search   = trim($_GET['search'] ?? '');
$status   = $_GET['status'] ?? '';
$category = $_GET['category'] ?? '';

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(title LIKE ? OR content LIKE ? OR summary LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (in_array($status, ['draft','published','archived'], true)) {
    $where[] = "status = ?";
    $params[] = $status;
}

if ($category !== '') {
    $where[] = "category = ?";
    $params[] = $category;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$count = $pdo->prepare("SELECT COUNT(*) FROM news $whereSql");
$count->execute($params);
$total_news = (int)$count->fetchColumn();
$total_pages = (int)ceil($total_news / $limit);

$stmt = $pdo->prepare("
    SELECT * FROM news
    $whereSql
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
");

$stmt->execute([...$params, $limit, $offset]);
$news_list = $stmt->fetchAll();

$categories = $pdo->query("
    SELECT DISTINCT category FROM news
    WHERE category IS NOT NULL AND category != ''
    ORDER BY category
")->fetchAll(PDO::FETCH_COLUMN);
