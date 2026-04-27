<?php
session_start();
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit(json_encode(['success'=>false,'message'=>'Neispravan zahtjev']));
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    exit(json_encode(['success'=>false,'message'=>'Neispravan CSRF token']));
}

$name = trim($_POST['name'] ?? '');
$date = $_POST['date'] ?? '';

if (!$name || !$date) exit(json_encode(['success'=>false,'message'=>'Ime i datum natjecanja su obavezni']));

try {
    $stmt = $pdo->prepare("INSERT INTO competitions (name, date) VALUES (?, ?)");
    $stmt->execute([$name, $date]);
    echo json_encode(['success'=>true]);
} catch (PDOException $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
