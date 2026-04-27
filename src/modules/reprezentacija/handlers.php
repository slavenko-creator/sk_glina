<?php
// src/modules/reprezentacija/handlers.php
// __DIR__ = /hss-web/src/modules/reprezentacija

// Foto upload — src/uploads/reprezentacija/
// Ne koristimo realpath() jer direktorij možda još ne postoji
$_repu_foto_dir = __DIR__ . '/../../uploads/reprezentacija/';
if (!is_dir($_repu_foto_dir)) mkdir($_repu_foto_dir, 0755, true);
if (!defined('REPU_UPLOAD_DIR')) define('REPU_UPLOAD_DIR', $_repu_foto_dir);
if (!defined('REPU_UPLOAD_URL')) define('REPU_UPLOAD_URL', '/src/uploads/reprezentacija/');

// Dokument upload — src/uploads/documents/
$_repu_doc_dir = __DIR__ . '/../../uploads/documents/';
if (!is_dir($_repu_doc_dir)) mkdir($_repu_doc_dir, 0755, true);
if (!defined('REPU_DOC_DIR')) define('REPU_DOC_DIR', $_repu_doc_dir);
if (!defined('REPU_DOC_URL')) define('REPU_DOC_URL', '/src/uploads/documents/');

function handleNovaSezona($pdo) {
    $pdo->prepare("INSERT INTO sezone (godina, aktivna) VALUES (?, 0)")->execute([$_POST['godina']]);
    $_SESSION['poruka'] = 'Sezona dodana!';
}

function handleAktivirajSezonu($pdo) {
    $pdo->exec("UPDATE sezone SET aktivna = 0");
    $pdo->prepare("UPDATE sezone SET aktivna = 1 WHERE id = ?")->execute([$_POST['sezona_id']]);
    $_SESSION['poruka'] = 'Sezona aktivirana!';
}

function _uploadFoto($fileKey, $oldPath = null) {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) return null;

    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $_FILES[$fileKey]['tmp_name']);
    finfo_close($finfo);

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($mimeType, $allowed)) return null;
    if ($_FILES[$fileKey]['size'] > 2 * 1024 * 1024) return null; // max 2MB

    $ext      = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
    $filename = 'sportas_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $target   = REPU_UPLOAD_DIR . $filename;

    if (!move_uploaded_file($_FILES[$fileKey]['tmp_name'], $target)) return null;
    chmod($target, 0644);

    // Obriši staru fotografiju
    if ($oldPath) {
        $oldFile = REPU_UPLOAD_DIR . basename($oldPath);
        if (file_exists($oldFile)) unlink($oldFile);
    }

    return REPU_UPLOAD_URL . $filename;
}

function handleDodajSportasa($pdo) {
    $fotografija = _uploadFoto('fotografija_file') ?? ($_POST['fotografija_text'] ?: null);

    $pdo->prepare("INSERT INTO sportasi
        (ime, prezime, datum_rodenja, spol, klub, stil, fotografija, biografija, status, sezona, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())")
    ->execute([
        $_POST['ime'], $_POST['prezime'],
        $_POST['datum_rodenja'] ?: null, $_POST['spol'],
        $_POST['klub'] ?: null, $_POST['stil'] ?: null,
        $fotografija, $_POST['biografija'] ?: null,
        $_POST['status'] ?? 'aktivan',
        $_POST['sezona'] ?: null
    ]);
    $_SESSION['poruka'] = 'Sportaš dodan!';
}

function handleUrediSportasa($pdo) {
    $old = $_POST['fotografija_postojeca'] ?? null;
    $fotografija = _uploadFoto('fotografija_file', $old)
                ?? (!empty($_POST['fotografija_text']) ? $_POST['fotografija_text'] : $old);

    $pdo->prepare("UPDATE sportasi SET
        ime=?, prezime=?, datum_rodenja=?, spol=?, klub=?, stil=?,
        fotografija=?, biografija=?, status=?, sezona=?, updated_at=NOW()
        WHERE id=?")
    ->execute([
        $_POST['ime'], $_POST['prezime'],
        $_POST['datum_rodenja'] ?: null, $_POST['spol'],
        $_POST['klub'] ?: null, $_POST['stil'] ?: null,
        $fotografija, $_POST['biografija'] ?: null,
        $_POST['status'] ?? 'aktivan',
        $_POST['sezona'] ?: null,
        $_POST['sportas_id']
    ]);
    $_SESSION['poruka'] = 'Sportaš uređen!';
}

function handleObrisiSportasa($pdo) {
    $stmt = $pdo->prepare("SELECT fotografija FROM sportasi WHERE id = ?");
    $stmt->execute([$_POST['sportas_id']]);
    $s = $stmt->fetch();
    if ($s && !empty($s['fotografija'])) {
        $f = REPU_UPLOAD_DIR . basename($s['fotografija']);
        if (file_exists($f)) unlink($f);
    }
    $pdo->prepare("DELETE FROM reprezentacija WHERE sportas_id = ?")->execute([$_POST['sportas_id']]);
    $pdo->prepare("DELETE FROM uspjesi WHERE sportas_id = ?")->execute([$_POST['sportas_id']]);
    $pdo->prepare("DELETE FROM sportasi WHERE id = ?")->execute([$_POST['sportas_id']]);
    $_SESSION['poruka'] = 'Sportaš i svi povezani podaci obrisani!';
}

function handleDodajUReprezentaciju($pdo) {
    $sportas_id     = (int)($_POST['sportas_id'] ?? 0);
    $godina         = (int)($_POST['godina'] ?? 0);
    $kategorija     = $_POST['kategorija'] ?? '';
    $discipline_ids = $_POST['discipline_ids'] ?? [];

    if (!$sportas_id || !$godina) {
        $_SESSION['error'] = 'Nedostaju podaci (sportaš ili godina).';
        return;
    }
    if (empty($discipline_ids) || $discipline_ids === ['']) {
        $_SESSION['error'] = 'Odaberi barem jednu disciplinu!';
        return;
    }

    $dodano = 0;
    foreach ($discipline_ids as $disc_id) {
        if ($disc_id === '' || $disc_id === null) continue;
        $stmt = $pdo->prepare("SELECT id FROM reprezentacija WHERE sportas_id=? AND godina=? AND disciplina_id=?");
        $stmt->execute([$sportas_id, $godina, (int)$disc_id]);
        if (!$stmt->fetch()) {
            $pdo->prepare("INSERT INTO reprezentacija (sportas_id, godina, disciplina_id, kategorija) VALUES (?,?,?,?)")
                ->execute([$sportas_id, $godina, (int)$disc_id, $kategorija]);
            $dodano++;
        }
    }
    $_SESSION['poruka'] = $dodano > 0
        ? "Sportaš dodan u reprezentaciju ($dodano disciplina)!"
        : 'Sportaš je već u svim odabranim disciplinama za tu godinu!';
}

function handleUkloniIzReprezentacije($pdo) {
    $pdo->prepare("DELETE FROM reprezentacija WHERE id=?")->execute([$_POST['reprezentacija_id']]);
    $_SESSION['poruka'] = 'Sportaš uklonjen iz reprezentacije!';
}

function handleUrediKategoriju($pdo) {
    $pdo->prepare("UPDATE reprezentacija SET kategorija=? WHERE id=?")
        ->execute([$_POST['kategorija'], $_POST['reprezentacija_id']]);
    $_SESSION['poruka'] = 'Kategorija promijenjena!';
}

function handleDodajUspjeh($pdo) {
    if (empty($_POST['sportas_id']) || empty($_POST['natjecanje']) || empty($_POST['datum'])) {
        $_SESSION['error'] = 'Popunite sva obavezna polja!';
        return;
    }
    $pdo->prepare("INSERT INTO uspjesi (sportas_id, natjecanje, medalja, datum) VALUES (?,?,?,?)")
        ->execute([$_POST['sportas_id'], $_POST['natjecanje'], $_POST['medalja'] ?: null, $_POST['datum']]);
    $_SESSION['poruka'] = 'Uspjeh dodan!';
}

function handleUrediUspjeh($pdo) {
    if (empty($_POST['uspjeh_id']) || empty($_POST['natjecanje']) || empty($_POST['datum'])) {
        $_SESSION['error'] = 'Popunite sva obavezna polja!';
        return;
    }
    $pdo->prepare("UPDATE uspjesi SET natjecanje=?, medalja=?, datum=? WHERE id=?")
        ->execute([$_POST['natjecanje'], $_POST['medalja_edit'] ?: null, $_POST['datum'], $_POST['uspjeh_id']]);
    $_SESSION['poruka'] = 'Uspjeh uređen!';
}

function handleObrisiUspjeh($pdo) {
    $pdo->prepare("DELETE FROM uspjesi WHERE id=?")->execute([$_POST['uspjeh_id']]);
    $_SESSION['poruka'] = 'Uspjeh obrisan!';
}

function handleDodajDokument($pdo) {
    $aktivna = getAktivnaSezona($pdo);
    $sezona_id = $aktivna['id'] ?? null;
    if (!$sezona_id) { $_SESSION['error'] = 'Nema aktivne sezone!'; return; }

    $pdf_path = null;
    if (isset($_FILES['dokument_file']) && $_FILES['dokument_file']['error'] === UPLOAD_ERR_OK) {
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['dokument_file']['tmp_name']);
        finfo_close($finfo);

        if ($mimeType === 'application/pdf' && $_FILES['dokument_file']['size'] <= 10 * 1024 * 1024) {
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($_FILES['dokument_file']['name'], PATHINFO_FILENAME));
            $filename = 'dokument_' . time() . '_' . $safeName . '.pdf';
            $target   = REPU_DOC_DIR . $filename;
            if (move_uploaded_file($_FILES['dokument_file']['tmp_name'], $target)) {
                chmod($target, 0644);
                $pdf_path = REPU_DOC_URL . $filename;
            }
        }
    } else {
        $pdf_path = $_POST['pdf_path'] ?: null;
    }

    $pdo->prepare("INSERT INTO dokumenti (naziv, pdf_path, datum_isteka, sezona_id, opis, tip) VALUES (?,?,?,?,?,'global')")
        ->execute([$_POST['naziv'], $pdf_path, $_POST['datum_isteka'] ?: null, $sezona_id, $_POST['opis'] ?? null]);
    $_SESSION['poruka'] = 'Dokument dodan!';
}

function handleObrisiDokument($pdo) {
    $stmt = $pdo->prepare("SELECT pdf_path FROM dokumenti WHERE id=?");
    $stmt->execute([$_POST['dokument_id']]);
    $d = $stmt->fetch();
    if ($d && !empty($d['pdf_path'])) {
        $f = REPU_DOC_DIR . basename($d['pdf_path']);
        if (file_exists($f)) unlink($f);
    }
    $pdo->prepare("DELETE FROM dokumenti WHERE id=?")->execute([$_POST['dokument_id']]);
    $_SESSION['poruka'] = 'Dokument obrisan!';
}

function handleDodajObavijest($pdo) {
    $aktivna   = getAktivnaSezona($pdo);
    $sezona_id = $aktivna['id'] ?? null;
    $pdo->prepare("INSERT INTO obavijesti (naslov, sadrzaj, datum_objave, sezona_id) VALUES (?,?,NOW(),?)")
        ->execute([$_POST['naslov'], $_POST['sadrzaj'], $sezona_id]);
    $_SESSION['poruka'] = 'Obavijest dodana!';
}

function handleObrisiObavijest($pdo) {
    $pdo->prepare("DELETE FROM obavijesti WHERE id=?")->execute([$_POST['obavijest_id']]);
    $_SESSION['poruka'] = 'Obavijest obrisana!';
}

function handleSpremiStozer($pdo) {
    $sezona_id = $_POST['sezona_id'];
    $pdo->prepare("DELETE FROM strucni_stozer WHERE sezona_id=?")->execute([$sezona_id]);
    $stmt = $pdo->prepare("INSERT INTO strucni_stozer (pozicija, ime_prezime, sezona_id, prioritet) VALUES (?,?,?,?)");
    $prioritet = 1;
    foreach ($_POST['stozer'] as $pozicija => $ime) {
        if (trim($ime) !== '') {
            $stmt->execute([$pozicija, trim($ime), $sezona_id, $prioritet++]);
        }
    }
    $_SESSION['poruka'] = 'Stručni stožer spremljen!';
}

// ── STOŽER CRUD ──────────────────────────────────────────────────────────────

function handleDodajStozerPoziciju($pdo) {
    $pozicija   = trim($_POST['pozicija']   ?? '');
    $ime        = trim($_POST['ime_prezime'] ?? '');
    $sezona_id  = (int)($_POST['sezona_id'] ?? 0);
    $prioritet  = (int)($_POST['prioritet'] ?? 99);

    if (!$pozicija || !$sezona_id) {
        $_SESSION['error'] = 'Pozicija i sezona su obavezni.';
        return;
    }

    $pdo->prepare("INSERT INTO strucni_stozer (pozicija, ime_prezime, sezona_id, prioritet)
                   VALUES (?, ?, ?, ?)")
        ->execute([$pozicija, $ime ?: null, $sezona_id, $prioritet]);

    $_SESSION['poruka'] = 'Pozicija dodana!';
    $_SESSION['open_modal'] = 'urediStozerModal';
}

function handleUrediStozerRed($pdo) {
    $id       = (int)($_POST['stozer_id']  ?? 0);
    $pozicija = trim($_POST['pozicija']    ?? '');
    $ime      = trim($_POST['ime_prezime'] ?? '');

    if (!$id || !$pozicija) {
        $_SESSION['error'] = 'Nedostaju podaci.';
        return;
    }

    $pdo->prepare("UPDATE strucni_stozer SET pozicija = ?, ime_prezime = ? WHERE id = ?")
        ->execute([$pozicija, $ime ?: null, $id]);

    $_SESSION['poruka'] = 'Stožer ažuriran!';
    $_SESSION['open_modal'] = 'urediStozerModal';
}

function handleObrisiStozerRed($pdo) {
    $id = (int)($_POST['stozer_id'] ?? 0);
    if (!$id) { $_SESSION['error'] = 'Nedostaje ID.'; return; }

    $pdo->prepare("DELETE FROM strucni_stozer WHERE id = ?")->execute([$id]);
    $_SESSION['poruka'] = 'Pozicija obrisana!';
    $_SESSION['open_modal'] = 'urediStozerModal';
}

function handleDodajSportasaUSezonu($pdo) {
    $sportas_id = (int)($_POST['sportas_id'] ?? 0);
    $sezona_id  = (int)($_POST['sezona_id']  ?? 0);
    $kategorija = trim($_POST['kategorija']  ?? '');

    if (!$sportas_id || !$sezona_id || !$kategorija) {
        $_SESSION['error'] = 'Nedostaju podaci.';
        $_SESSION['open_modal'] = 'urediStozerModal';
        return;
    }

    // Provjeri postoji li već u toj sezoni (bez obzira na disciplinu)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reprezentacija WHERE sportas_id=? AND sezona_id=?");
    $stmt->execute([$sportas_id, $sezona_id]);
    if ($stmt->fetchColumn() > 0) {
        $_SESSION['error'] = 'Sportaš je već u toj sezoni. Uredi ga kroz tab Po disciplinama.';
        $_SESSION['open_modal'] = 'urediStozerModal';
        return;
    }

    // INSERT s disciplina_id = 0 (neodređena) dok admin ne postavi disciplinu
    $pdo->prepare("INSERT INTO reprezentacija (sportas_id, sezona_id, disciplina_id, kategorija) VALUES (?,?,0,?)")
        ->execute([$sportas_id, $sezona_id, $kategorija]);

    $_SESSION['poruka'] = 'Sportaš dodan u sezonu! Postavi disciplinu u tabu Po disciplinama.';
}