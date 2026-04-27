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

$naziv = $_POST['naziv'] ?? '';
if(empty($naziv)) exit(json_encode(['success'=>false,'message'=>'Naziv je obavezan']));

$stmt = $pdo->prepare("INSERT INTO federation_bodies (naziv) VALUES (?)");
$success = $stmt->execute([$naziv]);

echo json_encode(['success'=>$success]);
