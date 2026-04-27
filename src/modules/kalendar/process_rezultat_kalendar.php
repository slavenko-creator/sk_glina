<?php
session_start();
ini_set('display_errors', 0);
error_reporting(0);

if (!isset($_SESSION['username'])) {
    header('Location: ../../admin/login.php');
    exit;
}

require_once __DIR__ . '/db_connection.php';

// Samo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kalendar.php?year=' . date('Y'));
    exit;
}

// CSRF
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    $_SESSION['flash'] = ['type' => 'err', 'msg' => 'Nevažeći CSRF token. Pokušajte ponovo.'];
    header('Location: kalendar.php?year=' . date('Y'));
    exit;
}

$id            = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$natjecanje_id = isset($_POST['natjecanje_id']) ? (int)$_POST['natjecanje_id'] : 0;
$isEdit        = $id > 0;

if (!$natjecanje_id) {
    header('Location: kalendar.php?year=' . date('Y'));
    exit;
}

// Allowed vrijednosti
$allowedStil      = ['recurve','compound','barebow','longbow','traditional'];
$allowedKategorija = ['U11','U13','U15','U18','U21','M','W','U50+'];
$allowedSpol      = ['m','ž'];

// Sanitizacija
$ime             = trim($_POST['ime'] ?? '');
$prezime         = trim($_POST['prezime'] ?? '');
$spol            = trim($_POST['spol'] ?? '');
$stil            = trim($_POST['stil'] ?? '');
$kategorija      = trim($_POST['kategorija'] ?? '');
$klub            = trim($_POST['klub'] ?? '');
$ukupan_rezultat = $_POST['ukupan_rezultat'] !== '' ? (int)$_POST['ukupan_rezultat'] : null;
$plasman         = $_POST['plasman'] !== '' ? (int)$_POST['plasman'] : null;

// Validacija
$errors = [];

if ($ime === '')                           $errors['ime']      = 'Ime je obavezno.';
elseif (mb_strlen($ime) > 100)             $errors['ime']      = 'Ime može imati max 100 znakova.';

if ($prezime === '')                       $errors['prezime']  = 'Prezime je obavezno.';
elseif (mb_strlen($prezime) > 100)         $errors['prezime']  = 'Prezime može imati max 100 znakova.';

if (!in_array($spol, $allowedSpol, true)) $errors['spol']     = 'Odaberite spol.';
if (!in_array($stil, $allowedStil, true)) $errors['stil']     = 'Odaberite valjani stil.';
if (!in_array($kategorija, $allowedKategorija, true)) $errors['kategorija'] = 'Odaberite valjanu kategoriju.';

if ($klub === '')                          $errors['klub']     = 'Klub je obavezan.';
elseif (mb_strlen($klub) > 150)            $errors['klub']     = 'Klub može imati max 150 znakova.';

if ($ukupan_rezultat !== null && ($ukupan_rezultat < 0 || $ukupan_rezultat > 9999))
    $errors['ukupan_rezultat'] = 'Rezultat mora biti između 0 i 9999.';

if ($plasman !== null && ($plasman < 1 || $plasman > 9999))
    $errors['plasman'] = 'Plasman mora biti između 1 i 9999.';

// Ako ima grešaka – vrati nazad
if (!empty($errors)) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_old']    = [
        'ime'             => $ime,
        'prezime'         => $prezime,
        'spol'            => $spol,
        'stil'            => $stil,
        'kategorija'      => $kategorija,
        'klub'            => $klub,
        'ukupan_rezultat' => $ukupan_rezultat,
        'plasman'         => $plasman,
        'natjecanje_id'   => $natjecanje_id,
    ];
    if ($isEdit) {
        header("Location: edit_rezultat_kalendar.php?id={$id}&natjecanje_id={$natjecanje_id}");
    } else {
        header("Location: edit_rezultat_kalendar.php?natjecanje_id={$natjecanje_id}");
    }
    exit;
}

try {
    if ($isEdit) {
        // Provjeri da zapis postoji i pripada ispravnom natjecanju
        $check = $pdo->prepare("SELECT id FROM natjecanja_rezultati WHERE id = :id AND natjecanje_id = :nid");
        $check->execute(['id' => $id, 'nid' => $natjecanje_id]);
        if (!$check->fetch()) {
            $_SESSION['flash'] = ['type' => 'err', 'msg' => 'Zapis nije pronađen.'];
            header("Location: rezultati_kalendar.php?natjecanje_id={$natjecanje_id}");
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE natjecanja_rezultati SET
                ime             = :ime,
                prezime         = :prezime,
                spol            = :spol,
                stil            = :stil,
                kategorija      = :kategorija,
                klub            = :klub,
                ukupan_rezultat = :ukupan_rezultat,
                plasman         = :plasman
            WHERE id = :id
        ");
        $stmt->execute([
            'ime'             => $ime,
            'prezime'         => $prezime,
            'spol'            => $spol,
            'stil'            => $stil,
            'kategorija'      => $kategorija,
            'klub'            => $klub,
            'ukupan_rezultat' => $ukupan_rezultat,
            'plasman'         => $plasman,
            'id'              => $id,
        ]);

        $_SESSION['flash'] = ['type' => 'ok', 'msg' => "Rezultat za {$ime} {$prezime} je uspješno ažuriran."];
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO natjecanja_rezultati
                (natjecanje_id, ime, prezime, spol, stil, kategorija, klub, ukupan_rezultat, plasman)
            VALUES
                (:natjecanje_id, :ime, :prezime, :spol, :stil, :kategorija, :klub, :ukupan_rezultat, :plasman)
        ");
        $stmt->execute([
            'natjecanje_id'   => $natjecanje_id,
            'ime'             => $ime,
            'prezime'         => $prezime,
            'spol'            => $spol,
            'stil'            => $stil,
            'kategorija'      => $kategorija,
            'klub'            => $klub,
            'ukupan_rezultat' => $ukupan_rezultat,
            'plasman'         => $plasman,
        ]);

        $_SESSION['flash'] = ['type' => 'ok', 'msg' => "Rezultat za {$ime} {$prezime} je uspješno dodan."];
    }
} catch (PDOException $e) {
    $_SESSION['flash'] = ['type' => 'err', 'msg' => 'Greška pri pohrani: ' . $e->getMessage()];
}

header("Location: rezultati_kalendar.php?natjecanje_id={$natjecanje_id}");
exit;