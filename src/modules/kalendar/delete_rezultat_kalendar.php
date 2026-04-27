<?php
session_start();
ini_set('display_errors', 0);
error_reporting(0);

if (!isset($_SESSION['username'])) {
    header('Location: ../../admin/login.php');
    exit;
}

require_once __DIR__ . '/db_connection.php';

$id            = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$natjecanje_id = isset($_GET['natjecanje_id']) ? (int)$_GET['natjecanje_id'] : 0;

// CSRF
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_GET['csrf_token'] ?? '')) {
    $_SESSION['flash'] = ['type' => 'err', 'msg' => 'Nevažeći CSRF token.'];
    header('Location: kalendar.php?year=' . date('Y'));
    exit;
}

if (!$id || !$natjecanje_id) {
    header('Location: kalendar.php?year=' . date('Y'));
    exit;
}

try {
    // Dohvati ime za poruku (i provjeri da natjecanje_id odgovara)
    $stmt = $pdo->prepare("SELECT ime, prezime FROM natjecanja_rezultati WHERE id = :id AND natjecanje_id = :nid");
    $stmt->execute(['id' => $id, 'nid' => $natjecanje_id]);
    $rec = $stmt->fetch();

    if (!$rec) {
        $_SESSION['flash'] = ['type' => 'err', 'msg' => 'Zapis nije pronađen.'];
        header("Location: rezultati_kalendar.php?natjecanje_id={$natjecanje_id}");
        exit;
    }

    $del = $pdo->prepare("DELETE FROM natjecanja_rezultati WHERE id = :id");
    $del->execute(['id' => $id]);

    $_SESSION['flash'] = ['type' => 'ok', 'msg' => "Rezultat za {$rec['ime']} {$rec['prezime']} je obrisan."];
} catch (PDOException $e) {
    $_SESSION['flash'] = ['type' => 'err', 'msg' => 'Greška pri brisanju: ' . $e->getMessage()];
}

header("Location: rezultati_kalendar.php?natjecanje_id={$natjecanje_id}");
exit;