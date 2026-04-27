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

$body_id = $_POST['body_id'] ?? 0;
$ime_prezime = $_POST['ime_prezime'] ?? '';
$funkcija = $_POST['funkcija'] ?? '';
$email = $_POST['email'] ?? '';
$telefon = $_POST['telefon'] ?? '';
$aktivno = $_POST['aktivno'] ?? 0;

if(!$body_id || empty($ime_prezime)) exit(json_encode(['success'=>false,'message'=>'Ime i prezime su obavezni']));

$stmt = $pdo->prepare("INSERT INTO federation_members (federation_body_id, ime_prezime, funkcija, email, telefon, aktivno) VALUES (?,?,?,?,?,?)");
$success = $stmt->execute([$body_id,$ime_prezime,$funkcija,$email,$telefon,$aktivno]);

echo json_encode(['success'=>$success]);
