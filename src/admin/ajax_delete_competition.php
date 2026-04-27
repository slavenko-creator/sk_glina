<?php
session_start();
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit(json_encode(['success'=>false,'message'=>'Neispravan zahtjev']));
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    exit(json_encode(['success'=>false,'message'=>'Neispravan CSRF token']));
}

$id = (int)($_POST['id'] ?? 0);
if (!$id) exit(json_encode(['success'=>false,'message'=>'Neispravan ID']));

try {
    $stmt = $pdo->prepare("DELETE FROM competitions WHERE id=?");
    $stmt->execute([$id]);
    echo json_encode(['success'=>true]);
} catch (PDOException $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
