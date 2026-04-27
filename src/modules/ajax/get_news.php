<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/debug.log');

session_start();
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/news_functions.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Neispravan ID']);
    exit;
}

$id = (int)$_GET['id'];
$news = getNewsById($pdo, $id);

if (!$news) {
    echo json_encode(['success' => false, 'message' => 'Vijest nije pronađena']);
    exit;
}

// Dodaj punu putanju za sliku i minijaturu
if (!empty($news['featured_image'])) {
    $news['image_url'] = WEB_UPLOAD_PATH . $news['featured_image'];
    $news['thumb_url'] = WEB_UPLOAD_PATH . 'thumb_' . $news['featured_image'];
} else {
    $news['image_url'] = null;
    $news['thumb_url'] = null;
}

// Dodaj flag za postojanje slike
$news['has_image'] = (!empty($news['featured_image']) || $news['image'] == 1);

echo json_encode([
    'success' => true,
    'data' => $news
]);
?>