<?php
// src/modules/kalendar/process_kalendar.php
session_start();
ini_set('display_errors', 0);
error_reporting(0);

if (!isset($_SESSION['username'])) {
    header('Location: ../../admin/login.php');
    exit;
}

// CSRF provjera
if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    header('Location: kalendar.php');
    exit;
}

require_once __DIR__ . '/db_connection.php';

$id                 = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$naziv              = trim($_POST['naziv_turnira']   ?? '');
$organizator        = trim($_POST['organizator']     ?? '');
$organizator_email  = trim($_POST['organizator_email'] ?? '');
$mjesto             = trim($_POST['mjesto']          ?? '');
$format             = trim($_POST['format_natjecanja'] ?? '');
$datumP             = $_POST['datum_pocetka']        ?? '';
$datumZ             = $_POST['datum_zavrsetka']      ?? '';
$status             = $_POST['status']               ?? 'najavljeno';
$vidljivo           = isset($_POST['vidljivo']) ? 1 : 0;

// Validacija obaveznih polja
if (!$naziv || !$organizator || !$mjesto || !$datumP) {
    header('Location: edit_kalendar.php?id=' . $id . '&error=1&message=' . urlencode('Sva obavezna polja moraju biti ispunjena.'));
    exit;
}

// Dokumenti su u uploads/ na korijenu projekta: /hss-web/uploads/
$uploadDir = rtrim(realpath(__DIR__ . '/../../../uploads'), '/') . '/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$docTypes = ['poziv', 'raspored', 'kvalifikacije', 'eliminacije', 'ekipe'];

try {
    // ── SPREMI / AŽURIRAJ NATJECANJE ─────────────────────────────────────────
    if ($id) {
        $stmt = $pdo->prepare("
            UPDATE natjecanja SET
                naziv_turnira     = ?,
                organizator       = ?,
                organizator_email = ?,
                mjesto            = ?,
                format_natjecanja = ?,
                datum_pocetka     = ?,
                datum_zavrsetka   = ?,
                status            = ?,
                vidljivo          = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $naziv, $organizator, $organizator_email ?: null,
            $mjesto, $format, $datumP, $datumZ ?: null,
            $status, $vidljivo, $id
        ]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO natjecanja
                (naziv_turnira, organizator, organizator_email, mjesto, format_natjecanja,
                 datum_pocetka, datum_zavrsetka, status, vidljivo)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $naziv, $organizator, $organizator_email ?: null,
            $mjesto, $format, $datumP, $datumZ ?: null,
            $status, $vidljivo
        ]);
        $id = (int)$pdo->lastInsertId();
    }

    // ── PROVJERI POSTOJI LI RED U DOKUMENTI_NATJECANJA ───────────────────────
    $existStmt = $pdo->prepare("SELECT id FROM dokumenti_natjecanja WHERE natjecanje_id = ? LIMIT 1");
    $existStmt->execute([$id]);
    $docExists = (bool)$existStmt->fetchColumn();

    // ── BRISANJE OZNAČENIH DOKUMENATA ────────────────────────────────────────
    if (!empty($_POST['delete_docs'])) {
        foreach ($_POST['delete_docs'] as $field) {
            if (!in_array($field, $docTypes, true)) continue;
            $docStmt = $pdo->prepare("SELECT `$field` FROM dokumenti_natjecanja WHERE natjecanje_id = ? LIMIT 1");
            $docStmt->execute([$id]);
            $doc = $docStmt->fetch(PDO::FETCH_ASSOC);
            if ($doc && !empty($doc[$field])) {
                $filePath = $uploadDir . basename($doc[$field]);
                if (file_exists($filePath)) unlink($filePath);
                $pdo->prepare("UPDATE dokumenti_natjecanja SET `$field` = NULL WHERE natjecanje_id = ?")->execute([$id]);
            }
        }
    }

    // ── UPLOAD NOVIH DOKUMENATA ───────────────────────────────────────────────
    foreach ($docTypes as $field) {
        $fileErr  = $_FILES['dokumenti']['error'][$field]    ?? UPLOAD_ERR_NO_FILE;
        $fileName = $_FILES['dokumenti']['name'][$field]     ?? '';
        $tmpName  = $_FILES['dokumenti']['tmp_name'][$field] ?? '';
        $fileSize = $_FILES['dokumenti']['size'][$field]     ?? 0;

        if ($fileErr !== UPLOAD_ERR_OK || empty($fileName)) continue;

        // MIME provjera
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $tmpName);
        finfo_close($finfo);

        if ($mimeType !== 'application/pdf') continue;
        if ($fileSize > 10 * 1024 * 1024) continue; // max 10 MB

        // Sigurno ime — format: {safeName}_{timestamp}_{random}.pdf
        $safeName    = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($fileName, PATHINFO_FILENAME));
        $newFileName = $safeName . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $targetPath  = $uploadDir . $newFileName;

        // Obriši stari fajl ako postoji
        if ($docExists) {
            $oldStmt = $pdo->prepare("SELECT `$field` FROM dokumenti_natjecanja WHERE natjecanje_id = ? LIMIT 1");
            $oldStmt->execute([$id]);
            $oldDoc = $oldStmt->fetch(PDO::FETCH_ASSOC);
            if ($oldDoc && !empty($oldDoc[$field])) {
                $oldPath = $uploadDir . basename($oldDoc[$field]);
                if (file_exists($oldPath)) unlink($oldPath);
            }
        }

        if (!move_uploaded_file($tmpName, $targetPath)) continue;
        chmod($targetPath, 0644);

        if ($docExists) {
            $pdo->prepare("UPDATE dokumenti_natjecanja SET `$field` = ? WHERE natjecanje_id = ?")->execute([$newFileName, $id]);
        } else {
            $pdo->prepare("INSERT INTO dokumenti_natjecanja (natjecanje_id, `$field`, uploaded_at) VALUES (?, ?, NOW())")->execute([$id, $newFileName]);
            $docExists = true;
        }
    }

    header('Location: edit_kalendar.php?id=' . $id . '&success=1');
    exit;

} catch (Exception $e) {
    error_log('process_kalendar.php greška [ID: ' . $id . ']: ' . $e->getMessage());
    header('Location: edit_kalendar.php?id=' . $id . '&error=1&message=' . urlencode('Greška pri spremanju. Pokušajte ponovo.'));
    exit;
}