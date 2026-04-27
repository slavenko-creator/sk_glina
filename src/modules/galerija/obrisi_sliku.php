<?php
// /var/www/html/hss-web/src/modules/galerija/obrisi_sliku.php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$config_path = '../../../config/database.php';
require_once $config_path;

if (!isset($_SESSION['username'])) {
    header("Location: ../../admin/login.php");
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Provjeri da li je ID slike poslan
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'Neispravan ID slike.';
    header("Location: galerija.php");
    exit;
}

$slika_id = (int)$_GET['id'];

// Dohvati podatke o slici
$stmt = $pdo->prepare("SELECT * FROM galerija_slike WHERE id = ?");
$stmt->execute([$slika_id]);
$slika = $stmt->fetch();

if (!$slika) {
    $_SESSION['error'] = 'Slika nije pronađena.';
    header("Location: galerija.php");
    exit;
}

// Spremi album_id za preusmjeravanje
$album_id = $slika['album_id'];

// Obriši fizičku datoteku
$file_path = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($slika['putanja'], '/');
if (file_exists($file_path)) {
    unlink($file_path);
}

// Obriši iz baze
$stmt = $pdo->prepare("DELETE FROM galerija_slike WHERE id = ?");
$stmt->execute([$slika_id]);

// Postavi poruku
$_SESSION['success'] = 'Slika je uspješno obrisana.';

// Preusmjeri nazad na album ili galeriju
if ($album_id) {
    header("Location: album.php?id=" . $album_id);
} else {
    header("Location: galerija.php?tab=slike");
}
exit;
?>