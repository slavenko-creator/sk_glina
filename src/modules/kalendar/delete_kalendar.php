<?php
// src/modules/kalendar/delete_kalendar.php
session_start();
ini_set('display_errors', 0);
error_reporting(0);

if (!isset($_SESSION['username'])) {
    header('Location: ../../admin/login.php');
    exit;
}

// CSRF provjera
if (empty($_GET['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_GET['csrf_token'])) {
    header('Location: kalendar.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header('Location: kalendar.php');
    exit;
}

require_once __DIR__ . '/db_connection.php';

// Dokumenti su u uploads/ na korijenu projekta: /hss-web/uploads/
$uploadDir = rtrim(realpath(__DIR__ . '/../../../uploads'), '/') . '/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

try {
    // Dohvati dokumente natjecanja (sve kolone koji su fajl nazivi)
    $docStmt = $pdo->prepare("SELECT * FROM dokumenti_natjecanja WHERE natjecanje_id = ?");
    $docStmt->execute([$id]);
    $dokumenti = $docStmt->fetch(PDO::FETCH_ASSOC);

    // Obriši fajlove s diska
    if ($dokumenti) {
        $docFields = ['poziv', 'raspored', 'kvalifikacije', 'eliminacije', 'ekipe'];
        foreach ($docFields as $field) {
            if (!empty($dokumenti[$field])) {
                $filePath = $uploadDir . basename($dokumenti[$field]);
                if (file_exists($filePath)) unlink($filePath);
            }
        }
    }

    // Obriši iz baze
    $pdo->prepare("DELETE FROM dokumenti_natjecanja WHERE natjecanje_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM natjecanja WHERE id = ?")->execute([$id]);

    header('Location: kalendar.php?deleted=1');
    exit;

} catch (Exception $e) {
    error_log('delete_kalendar.php greška [ID: ' . $id . ']: ' . $e->getMessage());
    header('Location: kalendar.php?error=1');
    exit;
}