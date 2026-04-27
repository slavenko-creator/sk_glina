<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['username'])) exit(json_encode(['success'=>false,'message'=>'Niste prijavljeni']));

$host = 'localhost';
$db   = 'hss_web_admin';
$user = 'admin';
$pass = 'admin123';
$charset = 'utf8mb4';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    exit(json_encode(['success'=>false,'message'=>$e->getMessage()]));
}

$id = $_POST['id'] ?? 0;
$naziv = $_POST['naziv'] ?? '';

if(!$id || empty($naziv)) exit(json_encode(['success'=>false,'message'=>'Neispravni podaci']));

$stmt = $pdo->prepare("UPDATE federation_bodies SET naziv=? WHERE id=?");
$success = $stmt->execute([$naziv,$id]);

echo json_encode(['success'=>$success]);
