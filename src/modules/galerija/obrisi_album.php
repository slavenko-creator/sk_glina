<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../../../config/database.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../../admin/login.php");
    exit;
}

$album_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$album_id) {
    header("Location: galerija.php?tab=albumi");
    exit;
}

// Dohvati sve slike albuma
$stmt = $pdo->prepare("SELECT putanja FROM galerija_slike WHERE album_id = ?");
$stmt->execute([$album_id]);
$slike = $stmt->fetchAll();

// Obriši fizičke datoteke
foreach ($slike as $slika) {
    $file = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($slika['putanja'], '/');
    if (file_exists($file)) {
        unlink($file);
    }
}

// Obriši slike iz baze
$pdo->prepare("DELETE FROM galerija_slike WHERE album_id = ?")->execute([$album_id]);

// Obriši album iz baze
$pdo->prepare("DELETE FROM galerija_albumi WHERE id = ?")->execute([$album_id]);

// Pokušaj obrisati mapu albuma
$dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/galerija/albumi/' . $album_id;
if (is_dir($dir)) {
    // Obriši sadržaj mape prije brisanja
    $files = glob($dir . '/*');
    foreach ($files as $f) {
        if (is_file($f)) unlink($f);
    }
    @rmdir($dir);
}

$_SESSION['success'] = 'Album je uspješno obrisan.';
header("Location: galerija.php?tab=albumi");
exit;