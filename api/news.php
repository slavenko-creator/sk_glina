<?php
// api/news.php - JEDAN JEDINI FAJL
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';

$action = $_GET['action'] ?? '';

switch($action) {
    case 'latest':
        // Zadnjih 5 vijesti za homepage
        $stmt = $pdo->prepare("
            SELECT id, title, summary, created_at,
                   (SELECT image_path FROM news_images WHERE news_id = news.id ORDER BY sort_order LIMIT 1) as image
            FROM news 
            WHERE status = 'published' 
            ORDER BY created_at DESC 
            LIMIT 5
        ");
        $stmt->execute();
        $news = $stmt->fetchAll();
        
        // Formatiraj slike
        foreach($news as &$n) {
            if($n['image']) {
                $n['image'] = '/uploads/news/' . $n['image'];
            }
        }
        
        echo json_encode(['success' => true, 'data' => $news]);
        break;
        
    case 'single':
        // Pojedinačna vijest
        $id = $_GET['id'] ?? 0;
        
        if(!$id) {
            echo json_encode(['success' => false, 'error' => 'ID nije zadan']);
            exit;
        }
        
        // Povećaj preglede
        $pdo->prepare("UPDATE news SET views = views + 1 WHERE id = ?")->execute([$id]);
        
        // Dohvati vijest
        $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ? AND status = 'published'");
        $stmt->execute([$id]);
        $news = $stmt->fetch();
        
        if(!$news) {
            echo json_encode(['success' => false, 'error' => 'Vijest nije pronađena']);
            exit;
        }
        
        // Dohvati slike
        $stmt = $pdo->prepare("SELECT image_path FROM news_images WHERE news_id = ? ORDER BY sort_order");
        $stmt->execute([$id]);
        $images = $stmt->fetchAll();
        
        // Formatiraj
        $news['images'] = array_map(function($img) {
            return '/uploads/news/' . $img['image_path'];
        }, $images);
        
        if($news['featured_image']) {
            $news['featured_image'] = '/uploads/news/' . $news['featured_image'];
        }
        
        echo json_encode(['success' => true, 'data' => $news]);
        break;
        
    default:
        echo json_encode(['success' => false, 'error' => 'Nepoznata akcija']);
}