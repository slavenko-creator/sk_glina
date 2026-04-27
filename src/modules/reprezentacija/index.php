<?php
// src/modules/reprezentacija/index.php

session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['username'])) {
    header('Location: ../../admin/login.php');
    exit;
}

require_once __DIR__ . '/../../admin/config.php';

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/handlers.php';

$config          = include __DIR__ . '/config.php';
$discipline      = $config['discipline'];
$kategorije      = $config['kategorije'];
$stilovi         = $config['stilovi'];
$stozer_pozicije = $config['stozer_pozicije'] ?? [];

$poruka     = $_SESSION['poruka']     ?? '';
$error      = $_SESSION['error']      ?? '';
$open_modal = $_SESSION['open_modal'] ?? '';
unset($_SESSION['poruka'], $_SESSION['error'], $_SESSION['open_modal']);

// ── OBRADA POST ZAHTJEVA ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'nova_sezona':             handleNovaSezona($pdo);            break;
            case 'aktiviraj_sezonu':        handleAktivirajSezonu($pdo);       break;
            case 'dodaj_sportasa':          handleDodajSportasa($pdo);         break;
            case 'uredi_sportasa':          handleUrediSportasa($pdo);         break;
            case 'obrisi_sportasa':         handleObrisiSportasa($pdo);        break;
            case 'dodaj_u_reprezentaciju':  handleDodajUReprezentaciju($pdo);  break;
            case 'ukloni_iz_reprezentacije':handleUkloniIzReprezentacije($pdo);break;
            case 'uredi_kategoriju':        handleUrediKategoriju($pdo);       break;
            case 'dodaj_uspjeh':            handleDodajUspjeh($pdo);           break;
            case 'obrisi_uspjeh':           handleObrisiUspjeh($pdo);          break;
            case 'dodaj_dokument':          handleDodajDokument($pdo);         break;
            case 'obrisi_dokument':         handleObrisiDokument($pdo);        break;
            case 'dodaj_obavijest':         handleDodajObavijest($pdo);        break;
            case 'obrisi_obavijest':        handleObrisiObavijest($pdo);       break;
            case 'spremi_stozer':           handleSpremiStozer($pdo);          break;
            case 'dodaj_stozer_poziciju':   handleDodajStozerPoziciju($pdo);   break;
            case 'uredi_stozer_red':        handleUrediStozerRed($pdo);        break;
            case 'obrisi_stozer_red':       handleObrisiStozerRed($pdo);       break;
        }
    } catch (Throwable $e) {
        error_log('reprezentacija/index.php POST: ' . $e->getMessage());
        $_SESSION['error'] = 'Greška: ' . $e->getMessage();
    }
    header('Location: index.php' . (isset($_GET['tab']) ? '?tab=' . urlencode($_GET['tab']) : ''));
    exit;
}

// ── DOHVAT PODATAKA ──────────────────────────────────────────────────────────
$sezone         = getSezone($pdo);
$aktivna_sezona = getAktivnaSezona($pdo);

if (!($aktivna_sezona['id'] ?? 0)) {
    $pdo->prepare("INSERT INTO sezone (godina, aktivna) VALUES (?, 1)")->execute([date('Y')]);
    $sezone         = getSezone($pdo);
    $aktivna_sezona = getAktivnaSezona($pdo);
}

// Odabrana godina — GET param, fallback na aktivnu sezonu
$sezona_id     = (int)($aktivna_sezona['id']     ?? 0);
$sezona_godina = (int)($aktivna_sezona['godina'] ?? date('Y'));

if (isset($_GET['godina']) && (int)$_GET['godina'] > 0) {
    $sezona_godina = (int)$_GET['godina'];
    foreach ($sezone as $sz) {
        if ((int)$sz['godina'] === $sezona_godina) {
            $sezona_id = (int)$sz['id'];
            break;
        }
    }
}

// Filter po statusu sportaša
$status_filter = $_GET['status_filter'] ?? 'svi';
if (!in_array($status_filter, ['aktivan', 'neaktivan', 'svi'])) $status_filter = 'svi';

$svi_sportasi   = getSviSportasi($pdo, $sezona_godina, $status_filter);
$statistika     = getStatistika($pdo, $sezona_godina);
$uspjesi        = getUspjesi($pdo);
$dokumenti      = getDokumenti($pdo);
$obavijesti     = getObavijesti($pdo);
$strucni_stozer = getStrucniStozer($pdo, $sezona_godina);

$strucni_stozer_map = [];
foreach ($strucni_stozer as $clan) {
    $strucni_stozer_map[$clan['pozicija']] = $clan['ime_prezime'];
}

// Sportaši po disciplinama za odabranu godinu
$reprezentacija_po_disciplini = [];
foreach (array_keys($discipline) as $disc_id) {
    $stmt = $pdo->prepare("
        SELECT s.*, r.kategorija, r.id as reprezentacija_id
        FROM sportasi s
        INNER JOIN reprezentacija r ON s.id = r.sportas_id
            AND r.godina = ? AND r.disciplina_id = ?
        WHERE s.status = 'aktivan'
        ORDER BY s.prezime, s.ime
    ");
    $stmt->execute([$sezona_godina, $disc_id]);
    $reprezentacija_po_disciplini[$disc_id] = $stmt->fetchAll();
}

// Dohvati SVE sportaše u reprezentaciji (za sve discipline) - za tab "reprezentacija" kada je disc=0
$stmt = $pdo->prepare("
    SELECT DISTINCT s.*, 
           GROUP_CONCAT(CONCAT(r.disciplina_id, ':', r.kategorija) SEPARATOR '|') as reprezentacija_podaci,
           MIN(r.id) as reprezentacija_id
    FROM sportasi s
    INNER JOIN reprezentacija r ON s.id = r.sportas_id AND r.godina = ?
    WHERE s.status = 'aktivan'
    GROUP BY s.id
    ORDER BY s.prezime, s.ime
");
$stmt->execute([$sezona_godina]);
$svi_reprezentativci = $stmt->fetchAll();

$aktivna_disciplina_id = isset($_GET['disc']) ? (int)$_GET['disc'] : 0;
if ($aktivna_disciplina_id != 0 && !isset($discipline[$aktivna_disciplina_id])) $aktivna_disciplina_id = 0;

$aktivni_tab = $_GET['tab'] ?? 'sportasi';
$dozvoljeni_tabovi = ['sportasi', 'reprezentacija', 'kategorije', 'stozer', 'ostalo'];
if (!in_array($aktivni_tab, $dozvoljeni_tabovi)) $aktivni_tab = 'sportasi';

// Zajednički query string koji se prenosi kroz sve linkove
$qs = '?godina=' . $sezona_godina . '&status_filter=' . $status_filter;
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reprezentacija – Admin | HSS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
    /* DIZAJN IZ INFO MODULA - SAMO STILOVI */
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        background: #f1f5f9;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        margin: 0;
        padding: 0;
    }

    /* HEADER */
    .mod-header {
        background: #002B5C;
        color: white;
        padding: 20px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    .mod-header-brand {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .mod-brand-icon {
        background: #ffd700;
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.8rem;
        color: #002B5C;
    }

    .mod-header-brand h1 {
        font-size: 1.5rem;
        margin-bottom: 5px;
    }

    .mod-header-brand p {
        font-size: 0.85rem;
        color: #ffd700;
    }

    .mod-header-right {
        display: flex;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
    }

    .mod-user {
        background: rgba(255,255,255,0.1);
        padding: 8px 15px;
        border-radius: 25px;
        font-size: 0.9rem;
    }

    /* GUMBI */
    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 20px;
        cursor: pointer;
        font-size: 0.9rem;
        font-weight: 600;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }

    .btn-hss {
        background: #ffd700;
        color: #002B5C;
    }

    .btn-hss:hover {
        background: #e6c200;
        transform: translateY(-2px);
    }

    .btn-success {
        background: #22c55e;
        color: white;
    }

    .btn-success:hover {
        background: #16a34a;
        transform: translateY(-2px);
    }

    .btn-primary {
        background: #002B5C;
        color: white;
    }

    .btn-primary:hover {
        background: #ffd700;
        color: #002B5C;
        transform: translateY(-2px);
    }

    .btn-warning {
        background: #ffd700;
        color: #002B5C;
    }

    .btn-danger {
        background: #dc2626;
        color: white;
    }

    .btn-danger:hover {
        background: #b91c1c;
        transform: translateY(-2px);
    }

    .btn-back {
        background: #64748b;
        color: white;
    }

    .btn-back:hover {
        background: #475569;
    }

    .btn-logout {
        background: #dc2626;
        color: white;
    }

    .btn-logout:hover {
        background: #b91c1c;
    }

    .btn-small {
        padding: 5px 12px;
        font-size: 0.8rem;
    }

    /* KONTEJNER */
    .container {
        max-width: 1400px;
        margin: 30px auto;
        padding: 0 20px;
    }

    /* ALERTI */
    .alert {
        background: white;
        border-radius: 12px;
        padding: 15px 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        border-left: 4px solid;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .alert-ok {
        border-left-color: #22c55e;
        background: #f0fdf4;
        color: #166534;
    }

    .alert-err {
        border-left-color: #dc2626;
        background: #fef2f2;
        color: #991b1b;
    }

    /* TOOLBAR */
    .toolbar {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 30px;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: center;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
    }

    /* GRID KARTICE */
    .grid-4 {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }

    .card {
        background: white;
        border-radius: 12px;
        padding: 25px;
        text-align: center;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
        transition: all 0.3s ease;
    }

    .card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }

    .stat-number {
        font-size: 2.5rem;
        font-weight: 700;
        color: #002B5C;
    }

    /* TABOVI */
    .tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 25px;
        flex-wrap: wrap;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 10px;
    }

    .tab {
        padding: 10px 24px;
        background: #f1f5f9;
        border-radius: 25px;
        text-decoration: none;
        color: #475569;
        font-weight: 500;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .tab:hover {
        background: #e2e8f0;
        color: #002B5C;
    }

    .tab.active {
        background: #002B5C;
        color: white;
    }

    .tab.active i {
        color: #ffd700;
    }

    /* DISCIPLINE TABOVI */
    .disc-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .disc-tab {
        padding: 8px 20px;
        background: #f1f5f9;
        border-radius: 20px;
        text-decoration: none;
        color: #475569;
        font-size: 0.9rem;
        transition: all 0.3s ease;
    }

    .disc-tab:hover {
        background: #e2e8f0;
    }

    .disc-tab.active {
        background: #002B5C;
        color: white;
    }

    /* FILTER GUMBI */
    .filter-btns {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .filter-btn {
        padding: 6px 14px;
        background: #f1f5f9;
        border-radius: 20px;
        text-decoration: none;
        color: #475569;
        font-size: 0.85rem;
        transition: all 0.3s ease;
    }

    .filter-btn:hover {
        background: #e2e8f0;
    }

    .filter-btn.active {
        background: #002B5C;
        color: white;
    }

    /* TABLICA */
    table {
        width: 100%;
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
        margin-bottom: 20px;
    }

    th {
        background: #002B5C;
        color: white;
        padding: 14px 16px;
        text-align: left;
        font-weight: 600;
        font-size: 0.9rem;
    }

    th i {
        color: #ffd700;
        margin-right: 8px;
    }

    td {
        padding: 12px 16px;
        border-bottom: 1px solid #e2e8f0;
        color: #1f2937;
    }

    tr:hover {
        background: #f8fafc;
    }

    /* BADGE */
    .badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        background: #f1f5f9;
        color: #475569;
        margin: 2px;
    }

    .badge-ok {
        background: #dcfce7;
        color: #166534;
    }

    .badge-info {
        background: #dbeafe;
        color: #1e40af;
    }

    /* AVATAR */
    .avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #ffd700;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        color: #002B5C;
        overflow: hidden;
    }

    .avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* AKCIJE */
    .akcije-wrapper {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    /* STOŽER GRID */
    .stozer-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 15px;
    }

    .stozer-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        border: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s ease;
    }

    .stozer-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        border-color: #ffd700;
    }

    .stozer-card strong {
        color: #002B5C;
    }

    .stozer-card span {
        color: #64748b;
    }

    /* FOTO PREVIEW */
    .foto-preview {
        max-width: 80px;
        max-height: 80px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }

    /* RESPONSIVE */
    @media (max-width: 768px) {
        .grid-4 {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .mod-header {
            flex-direction: column;
            text-align: center;
        }
        
        .mod-header-brand {
            flex-direction: column;
        }
        
        table {
            font-size: 0.85rem;
        }
        
        th, td {
            padding: 8px 10px;
        }
        
        .container {
            padding: 0 15px;
        }
        
        .tabs {
            justify-content: center;
        }
        
        .stozer-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 480px) {
        .grid-4 {
            grid-template-columns: 1fr;
        }
        
        .toolbar {
            justify-content: center;
        }
        
        .akcije-wrapper {
            flex-direction: column;
        }
        
        .btn-small {
            width: 100%;
            text-align: center;
            justify-content: center;
        }
    }
</style>
</head>
<body>

<header class="mod-header">
    <div class="mod-header-brand">
        <div class="mod-brand-icon"><i class="fas fa-flag-checkered"></i></div>
        <div>
            <h1>Hrvatska streličarska reprezentacija</h1>
            <p>Admin panel – HSS</p>
        </div>
    </div>
    <div class="mod-header-right">
        <span class="mod-user"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="../../admin/dashboard.php" class="btn btn-back"><i class="fas fa-arrow-left"></i> Dashboard</a>
        <button class="btn btn-logout" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Odjava</button>
    </div>
</header>

<div class="container">

    <?php if ($poruka): ?>
        <div class="alert alert-ok"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($poruka) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-err"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="toolbar">
        <select onchange="promijeniGodinu(this.value)" style="padding:8px 12px;border:1px solid #cbd5e1;border-radius:8px;min-width:180px;">
            <?php foreach ($sezone as $sz): ?>
                <option value="<?= (int)$sz['godina'] ?>" <?= (int)$sz['godina'] === $sezona_godina ? 'selected' : '' ?>>
                    <?= (int)$sz['godina'] ?> <?= $sz['aktivna'] ? '✓ (aktivna)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-hss" onclick="otvoriModal('novaSezonaModal')"><i class="fas fa-plus"></i> Nova sezona</button>
        <button class="btn btn-success" onclick="otvoriModal('dodajSportasaModal')"><i class="fas fa-user-plus"></i> Dodaj sportaša</button>
        <button class="btn btn-hss" onclick="otvoriModal('dodajDokumentModal')"><i class="fas fa-file-alt"></i> Dokument</button>
        <button class="btn btn-hss" onclick="otvoriModal('dodajObavijestModal')"><i class="fas fa-bullhorn"></i> Obavijest</button>
        <a href="reprezentacija.php" target="_blank" class="btn btn-success"><i class="fas fa-eye"></i> Javni prikaz</a>
    </div>

    <div class="grid-4">
        <div class="card">
            <div class="stat-number"><?= $statistika['ukupno'] ?></div>
            <div style="color:#64748b;font-size:0.85rem;margin-top:4px;">Sportaša u <?= $sezona_godina ?></div>
        </div>
        <div class="card">
            <div class="stat-number"><?= array_sum(array_map('count', $reprezentacija_po_disciplini)) ?></div>
            <div style="color:#64748b;font-size:0.85rem;margin-top:4px;">Nastupa u disciplinama</div>
        </div>
        <div class="card">
            <div class="stat-number"><?= count($kategorije) ?></div>
            <div style="color:#64748b;font-size:0.85rem;margin-top:4px;">Kategorija</div>
        </div>
        <div class="card">
            <div class="stat-number"><?= count($sezone) ?></div>
            <div style="color:#64748b;font-size:0.85rem;margin-top:4px;">Sezona ukupno</div>
        </div>
    </div>

    <div class="tabs">
        <a href="<?= $qs ?>&tab=sportasi&disc=<?= $aktivna_disciplina_id ?>" class="tab <?= $aktivni_tab == 'sportasi' ? 'active' : '' ?>"><i class="fas fa-users"></i> Svi sportaši</a>
        <a href="<?= $qs ?>&tab=reprezentacija&disc=<?= $aktivna_disciplina_id ?>" class="tab <?= $aktivni_tab == 'reprezentacija' ? 'active' : '' ?>"><i class="fas fa-flag"></i> Po disciplinama</a>
        <a href="<?= $qs ?>&tab=kategorije&disc=<?= $aktivna_disciplina_id ?>" class="tab <?= $aktivni_tab == 'kategorije' ? 'active' : '' ?>"><i class="fas fa-layer-group"></i> Po kategorijama</a>
        <a href="<?= $qs ?>&tab=stozer&disc=<?= $aktivna_disciplina_id ?>" class="tab <?= $aktivni_tab == 'stozer' ? 'active' : '' ?>"><i class="fas fa-chalkboard-user"></i> Stručni stožer</a>
        <a href="<?= $qs ?>&tab=ostalo&disc=<?= $aktivna_disciplina_id ?>" class="tab <?= $aktivni_tab == 'ostalo' ? 'active' : '' ?>"><i class="fas fa-file-alt"></i> Dokumenti & Uspjesi</a>
    </div>

    <!-- TAB: Svi sportaši -->
    <?php if ($aktivni_tab == 'sportasi'): ?>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:20px;">
        <div style="color:#475569;font-size:0.9rem;display:flex;align-items:center;gap:8px;">
            <i class="fas fa-info-circle" style="color:#ffd700;"></i>
            Sportaši dodani u reprezentaciju za <strong><?= $sezona_godina ?></strong>
        </div>
        <div class="filter-btns">
            <a href="<?= $qs ?>&tab=sportasi&status_filter=svi" class="filter-btn <?= $status_filter == 'svi' ? 'active' : '' ?>">Svi</a>
            <a href="<?= $qs ?>&tab=sportasi&status_filter=aktivan" class="filter-btn <?= $status_filter == 'aktivan' ? 'active' : '' ?>">Aktivni</a>
            <a href="<?= $qs ?>&tab=sportasi&status_filter=neaktivan" class="filter-btn <?= $status_filter == 'neaktivan' ? 'active' : '' ?>">Neaktivni</a>
        </div>
    </div>
    <table>
        <thead>
            <tr>
                <th><i class="fas fa-image"></i> Foto</th><th><i class="fas fa-user"></i> Ime i prezime</th><th><i class="fas fa-calendar"></i> Datum rođ.</th><th><i class="fas fa-venus-mars"></i> Spol</th>
                <th><i class="fas fa-building"></i> Klub</th><th><i class="fas fa-bow-arrow"></i> Stil</th><th><i class="fas fa-circle"></i> Status</th>
                <th><i class="fas fa-flag"></i> Discipline <?= $sezona_godina ?></th><th><i class="fas fa-cog"></i> Akcije</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($svi_sportasi)): ?>
                <tr><td colspan="9" style="text-align:center;padding:40px;color:#94a3b8;"><i class="fas fa-user-slash"></i> Nema sportaša za sezonu <?= $sezona_godina ?></td></tr>
            <?php else: ?>
                <?php foreach ($svi_sportasi as $s):
                    $inicijali = strtoupper(substr($s['ime'] ?? '', 0, 1) . substr($s['prezime'] ?? '', 0, 1));
                    $discipline_sportasa = [];
                    if (!empty($s['reprezentacija_podaci'])) {
                        foreach (explode('|', $s['reprezentacija_podaci']) as $p) {
                            [$disc_id, $kat] = explode(':', $p);
                            $discipline_sportasa[$disc_id] = $discipline[$disc_id] ?? $disc_id;
                        }
                    }
                    $fotoSrc = !empty($s['fotografija']) ? '/' . ltrim($s['fotografija'], '/') : '';
                ?>
                <tr>
                    <td><div class="avatar"><?php if ($fotoSrc): ?><img src="<?= htmlspecialchars($fotoSrc) ?>" alt="foto"><?php else: ?><?= htmlspecialchars($inicijali ?: '?') ?><?php endif; ?></div></td>
                    <td><strong><?= htmlspecialchars(($s['ime'] ?? '') . ' ' . ($s['prezime'] ?? '')) ?></strong></td>
                    <td style="font-size:0.85rem;"><?= !empty($s['datum_rodenja']) ? date('d.m.Y', strtotime($s['datum_rodenja'])) : '—' ?></td>
                    <td><?= htmlspecialchars($s['spol'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($s['klub'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($s['stil'] ?? '—') ?></td>
                    <td><span class="badge <?= ($s['status'] ?? 'aktivan') == 'aktivan' ? 'badge-ok' : '' ?>"><?= ($s['status'] ?? 'aktivan') == 'aktivan' ? 'Aktivan' : 'Neaktivan' ?></span></td>
                    <td>
                        <?php foreach ($discipline_sportasa as $disc_naziv): ?>
                            <span class="badge badge-info"><?= htmlspecialchars($disc_naziv) ?></span>
                        <?php endforeach; ?>
                        <?php if (empty($discipline_sportasa)): ?><span class="badge">—</span><?php endif; ?>
                    </td>
                    <td>
                        <div class="akcije-wrapper">
                            <button class="btn btn-small btn-primary" onclick='otvoriUrediSportasa(<?= htmlspecialchars(json_encode($s)) ?>)'><i class="fas fa-edit"></i> Uredi</button>
                            <button class="btn btn-small btn-success" onclick="otvoriDodajURepu(<?= (int)$s['id'] ?>,'<?= addslashes(($s['ime'] ?? '') . ' ' . ($s['prezime'] ?? '')) ?>','<?= addslashes($s['stil'] ?? '') ?>')"><i class="fas fa-plus"></i> U reprezentaciju</button>
                            <button class="btn btn-small btn-warning" onclick="otvoriDodajUspjeh(<?= (int)$s['id'] ?>,'<?= addslashes(($s['ime'] ?? '') . ' ' . ($s['prezime'] ?? '')) ?>')"><i class="fas fa-trophy"></i> Uspjeh</button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Obrisati sportaša?')">
                                <input type="hidden" name="action" value="obrisi_sportasa">
                                <input type="hidden" name="sportas_id" value="<?= (int)$s['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- TAB: Po disciplinama - SVI SPORTAŠI -->
    <?php if ($aktivni_tab == 'reprezentacija'): ?>
    <div class="disc-tabs">
        <a href="<?= $qs ?>&tab=reprezentacija&disc=0" class="disc-tab <?= $aktivna_disciplina_id == 0 ? 'active' : '' ?>">Svi sportaši</a>
        <?php foreach ($discipline as $did => $dnaziv): ?>
            <a href="<?= $qs ?>&tab=reprezentacija&disc=<?= $did ?>" class="disc-tab <?= $did == $aktivna_disciplina_id ? 'active' : '' ?>"><?= htmlspecialchars($dnaziv) ?></a>
        <?php endforeach; ?>
    </div>

    <?php
    // Odaberi koje sportaše prikazati
    if ($aktivna_disciplina_id == 0) {
        $sportasi_za_prikaz = $svi_reprezentativci;
        $naslov_prikaza = "SVI SPORTAŠI U REPREZENTACIJI";
    } else {
        $sportasi_za_prikaz = $reprezentacija_po_disciplini[$aktivna_disciplina_id] ?? [];
        $naslov_prikaza = $discipline[$aktivna_disciplina_id];
    }
    $broj_za_prikaz = count($sportasi_za_prikaz);
    ?>

    <div style="margin-bottom:15px;color:#475569;display:flex;align-items:center;gap:8px;">
        <i class="fas fa-flag-checkered" style="color:#ffd700;"></i>
        <strong><?= htmlspecialchars($naslov_prikaza) ?></strong> — <?= $broj_za_prikaz ?> sportaša u <?= $sezona_godina ?>
    </div>

    <table>
        <thead>
            <tr>
                <th><i class="fas fa-user"></i> Sportaš</th>
                <th><i class="fas fa-bow-arrow"></i> Stil</th>
                <th><i class="fas fa-tag"></i> Kategorija</th>
                <th><i class="fas fa-flag"></i> Discipline</th>
                <th><i class="fas fa-cog"></i> Akcije</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($sportasi_za_prikaz)): ?>
                <tr>
                    <td colspan="5" style="text-align:center;padding:40px;color:#94a3b8;">
                        <i class="fas fa-user-slash"></i> Nema sportaša u reprezentaciji za <?= $sezona_godina ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($sportasi_za_prikaz as $s): 
                    // Dohvati sve discipline za ovog sportaša (ako je prikaz "Svi sportaši")
                    $sportaseve_discipline = [];
                    if ($aktivna_disciplina_id == 0 && !empty($s['reprezentacija_podaci'])) {
                        foreach (explode('|', $s['reprezentacija_podaci']) as $p) {
                            $parts = explode(':', $p);
                            if (count($parts) == 2) {
                                $disc_id = $parts[0];
                                $kat = $parts[1];
                                $sportaseve_discipline[] = [
                                    'naziv' => $discipline[$disc_id] ?? $disc_id,
                                    'kategorija' => $kat
                                ];
                            }
                        }
                    }
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars(($s['ime'] ?? '') . ' ' . ($s['prezime'] ?? '')) ?></strong></td>
                    <td><?= htmlspecialchars($s['stil'] ?? '—') ?></td>
                    <td>
                        <?php if ($aktivna_disciplina_id == 0): ?>
                            <?php if (!empty($sportaseve_discipline)): ?>
                                <?php 
                                $kategorije_prikaz = array_unique(array_column($sportaseve_discipline, 'kategorija'));
                                foreach ($kategorije_prikaz as $kat): ?>
                                    <span class="badge badge-info"><?= htmlspecialchars($kat) ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="badge">—</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if (!empty($s['kategorija'])): ?>
                                <span class="badge badge-info"><?= htmlspecialchars($s['kategorija']) ?></span>
                            <?php else: ?>
                                <span class="badge">—</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($aktivna_disciplina_id == 0): ?>
                            <?php if (!empty($sportaseve_discipline)): ?>
                                <?php foreach ($sportaseve_discipline as $disc_info): ?>
                                    <span class="badge badge-ok"><?= htmlspecialchars($disc_info['naziv']) ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="badge">—</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge badge-ok"><?= htmlspecialchars($discipline[$aktivna_disciplina_id]) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="akcije-wrapper">
                            <?php if ($aktivna_disciplina_id == 0): ?>
                                <button class="btn btn-small btn-primary" onclick="otvoriUrediKategorijuSaSportasem(<?= (int)$s['id'] ?>)" <?= empty($s['reprezentacija_id']) ? 'disabled' : '' ?>>
                                    <i class="fas fa-edit"></i> Uredi kategorije
                                </button>
                                <button class="btn btn-small btn-success" onclick="otvoriDodajURepu(<?= (int)$s['id'] ?>,'<?= addslashes(($s['ime'] ?? '') . ' ' . ($s['prezime'] ?? '')) ?>','<?= addslashes($s['stil'] ?? '') ?>')">
                                    <i class="fas fa-plus"></i> Dodaj disciplinu
                                </button>
                            <?php else: ?>
                                <button class="btn btn-small btn-primary" onclick="otvoriUrediKategoriju(<?= (int)$s['reprezentacija_id'] ?>,'<?= addslashes($s['kategorija'] ?? '') ?>')">
                                    <i class="fas fa-edit"></i> Kategorija
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Ukloniti sportaša iz ove discipline?')">
                                    <input type="hidden" name="action" value="ukloni_iz_reprezentacije">
                                    <input type="hidden" name="reprezentacija_id" value="<?= (int)$s['reprezentacija_id'] ?>">
                                    <button type="submit" class="btn btn-small btn-danger"><i class="fas fa-times"></i> Ukloni</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- TAB: Po kategorijama -->
    <?php if ($aktivni_tab == 'kategorije'): ?>
        <?php foreach ($kategorije as $kat):
            $sportasi_kat = getSportasiPoKategoriji($pdo, $sezona_godina, $kat);
        ?>
            <div style="color:#002B5C;font-weight:700;font-size:1rem;margin:25px 0 12px;padding-bottom:8px;border-bottom:2px solid #ffd700;"><?= htmlspecialchars($kat) ?></div>
            <table>
                <thead><tr><th><i class="fas fa-user"></i> Sportaš</th><th><i class="fas fa-bow-arrow"></i> Stil</th><th><i class="fas fa-flag"></i> Discipline</th></tr></thead>
                <tbody>
                    <?php if (empty($sportasi_kat)): ?>
                        <tr><td colspan="3" style="text-align:center;padding:30px;color:#94a3b8;">Nema sportaša</td></tr>
                    <?php else: ?>
                        <?php foreach ($sportasi_kat as $s): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars(($s['ime'] ?? '') . ' ' . ($s['prezime'] ?? '')) ?></strong></td>
                            <td><?= htmlspecialchars($s['stil'] ?? '—') ?></td>
                            <td><?php
                                if (!empty($s['reprezentacija_podaci'])) {
                                    foreach (explode('|', $s['reprezentacija_podaci']) as $p) {
                                        [$disc_id, $kategorija] = explode(':', $p);
                                        if ($kategorija == $kat) echo '<span class="badge badge-info">' . htmlspecialchars($discipline[$disc_id] ?? $disc_id) . '</span> ';
                                    }
                                }
                            ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- TAB: Stožer -->
    <?php if ($aktivni_tab == 'stozer'): ?>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
        <span style="color:#002B5C;font-weight:700;font-size:1.1rem;"><i class="fas fa-users"></i> Stručni stožer — <?= $sezona_godina ?></span>
        <button class="btn btn-hss" onclick="otvoriModal('urediStozerModal')"><i class="fas fa-edit"></i> Uredi stožer</button>
    </div>
    <?php if (empty($strucni_stozer)): ?>
        <div class="card" style="text-align:center;padding:40px;">
            <p style="color:#94a3b8;">Nije unesen stručni stožer za sezonu <?= $sezona_godina ?></p>
            <button class="btn btn-success" onclick="otvoriModal('urediStozerModal')" style="margin-top:14px;"><i class="fas fa-plus"></i> Dodaj stožer</button>
        </div>
    <?php else: ?>
        <div class="stozer-grid">
            <?php foreach ($strucni_stozer as $clan): ?>
                <div class="stozer-card">
                    <strong><?= htmlspecialchars($clan['pozicija'] ?? '') ?></strong>
                    <span><?= htmlspecialchars($clan['ime_prezime'] ?? '') ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- TAB: Ostalo -->
    <?php if ($aktivni_tab == 'ostalo'): ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                <strong style="color:#002B5C;"><i class="fas fa-file-alt"></i> Dokumenti</strong>
                <button class="btn btn-small btn-hss" onclick="otvoriModal('dodajDokumentModal')"><i class="fas fa-plus"></i></button>
            </div>
            <?php if (empty($dokumenti)): ?><p style="color:#94a3b8;text-align:center;padding:20px;">Nema dokumenata</p>
            <?php else: ?>
                <?php foreach ($dokumenti as $d): ?>
                <div style="padding:10px 0;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <strong style="font-size:0.875rem;"><?= htmlspecialchars($d['naziv'] ?? '') ?></strong>
                        <?php if (!empty($d['pdf_path'])): ?><br><a href="<?= htmlspecialchars($d['pdf_path']) ?>" target="_blank" style="color:#3b82f6;font-size:0.78rem;">Pogledaj</a><?php endif; ?>
                    </div>
                    <form method="POST" onsubmit="return confirm('Obrisati dokument?')">
                        <input type="hidden" name="action" value="obrisi_dokument">
                        <input type="hidden" name="dokument_id" value="<?= (int)$d['id'] ?>">
                        <button type="submit" class="btn btn-small btn-danger"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                <strong style="color:#002B5C;"><i class="fas fa-bullhorn"></i> Obavijesti</strong>
                <button class="btn btn-small btn-hss" onclick="otvoriModal('dodajObavijestModal')"><i class="fas fa-plus"></i></button>
            </div>
            <?php if (empty($obavijesti)): ?><p style="color:#94a3b8;text-align:center;padding:20px;">Nema obavijesti</p>
            <?php else: ?>
                <?php foreach ($obavijesti as $o): ?>
                <div style="padding:10px 0;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <strong style="font-size:0.875rem;"><?= htmlspecialchars($o['naslov'] ?? '') ?></strong>
                        <br><small style="color:#64748b;"><?= !empty($o['datum_objave']) ? date('d.m.Y', strtotime($o['datum_objave'])) : '' ?></small>
                    </div>
                    <form method="POST" onsubmit="return confirm('Obrisati obavijest?')">
                        <input type="hidden" name="action" value="obrisi_obavijest">
                        <input type="hidden" name="obavijest_id" value="<?= (int)$o['id'] ?>">
                        <button type="submit" class="btn btn-small btn-danger"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="card" style="grid-column:span 2;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                <strong style="color:#002B5C;"><i class="fas fa-trophy"></i> Uspjesi</strong>
                <button class="btn btn-small btn-success" onclick="otvoriModal('dodajUspjehModal')"><i class="fas fa-plus"></i></button>
            </div>
            <?php if (empty($uspjesi)): ?><p style="color:#94a3b8;text-align:center;padding:20px;">Nema uspjeha</p>
            <?php else: ?>
            <table style="margin:0;">
                <thead><tr><th><i class="fas fa-user"></i> Sportaš</th><th><i class="fas fa-trophy"></i> Natjecanje</th><th><i class="fas fa-medal"></i> Medalja</th><th><i class="fas fa-calendar"></i> Datum</th><th><i class="fas fa-cog"></i> Akcija</th></tr></thead>
                <tbody>
                    <?php foreach ($uspjesi as $u): ?>
                    <tr>
                        <td><?= htmlspecialchars(($u['ime'] ?? '') . ' ' . ($u['prezime'] ?? '')) ?></td>
                        <td><strong><?= htmlspecialchars($u['natjecanje'] ?? '') ?></strong></td>
                        <td><?= htmlspecialchars($u['medalja'] ?? '—') ?></td>
                        <td style="font-size:0.82rem;"><?= !empty($u['datum']) ? date('d.m.Y', strtotime($u['datum'])) : '—' ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Obrisati uspjeh?')">
                                <input type="hidden" name="action" value="obrisi_uspjeh">
                                <input type="hidden" name="uspjeh_id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/modali.php'; ?>

<script>
// Osnovne funkcije za modale
function otvoriModal(id) { 
    var m = document.getElementById(id); 
    if (m) m.style.display = 'block'; 
}
function zatvoriModal(id) { 
    var m = document.getElementById(id); 
    if (m) m.style.display = 'none'; 
}

function confirmLogout() {
    if (confirm('Jeste li sigurni da se želite odjaviti?')) {
        window.location.href = '../../admin/logout.php';
    }
}

function promijeniGodinu(godina) {
    var url = new URL(window.location.href);
    url.searchParams.set('godina', godina);
    window.location.href = url.toString();
}

function otvoriUrediSportasa(s) {
    document.getElementById('edit_sportas_id').value            = s.id || '';
    document.getElementById('edit_ime').value                   = s.ime || '';
    document.getElementById('edit_prezime').value               = s.prezime || '';
    document.getElementById('edit_datum_rodenja').value         = s.datum_rodenja || '';
    document.getElementById('edit_spol').value                  = s.spol || 'M';
    document.getElementById('edit_klub').value                  = s.klub || '';
    document.getElementById('edit_stil').value                  = s.stil || '';
    document.getElementById('edit_status').value                = s.status || 'aktivan';
    document.getElementById('edit_fotografija_text').value      = s.fotografija || '';
    document.getElementById('edit_fotografija_postojeca').value = s.fotografija || '';
    document.getElementById('edit_biografija').value            = s.biografija || '';
    var es = document.getElementById('edit_sezona');
    if (es) es.value = s.sezona || '';
    var prev = document.getElementById('edit_fotografija_preview');
    if (prev) {
        var fotoSrc = s.fotografija ? '/' + s.fotografija : '';
        prev.innerHTML = fotoSrc
            ? '<img src="' + fotoSrc + '" class="foto-preview" style="max-width:120px; max-height:120px; object-fit:cover; border-radius:8px;">'
            : '<span style="color:#94a3b8;font-size:0.85rem;">Nema fotografije</span>';
    }
    otvoriModal('urediSportasaModal');
}

function otvoriDodajURepu(id, ime, stil) {
    document.getElementById('rep_sportas_id').value  = id;
    document.getElementById('rep_sportas_ime').value = ime + ' (' + (stil || 'bez stila') + ')';
    document.querySelectorAll('input[name="discipline_ids[]"]').forEach(function(cb){ cb.checked = false; });
    var repGodina = document.getElementById('rep_godina');
    if (repGodina) repGodina.value = '<?= $sezona_godina ?>';
    otvoriModal('dodajUReprezentacijuModal');
}

function otvoriUrediKategoriju(id, kat) {
    document.getElementById('kat_reprezentacija_id').value = id;
    document.getElementById('kat_vrijednost').value = kat;
    otvoriModal('urediKategorijuModal');
}

function otvoriUrediKategorijuSaSportasem(sportasId) {
    // Ova funkcija bi trebala otvoriti modal za uređivanje kategorija za sve discipline sportaša
    alert('Funkcionalnost za uređivanje svih kategorija sportaša će biti dodana.');
}

function otvoriDodajUspjeh(id, ime) {
    document.getElementById('uspjeh_sportas_id').value  = id;
    document.getElementById('uspjeh_sportas_ime').value = ime;
    otvoriModal('dodajUspjehModal');
}

function previewFoto(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var prev = document.getElementById('foto_preview');
            if (prev) { 
                prev.src = e.target.result; 
                prev.style.display = 'block'; 
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Funkcije za uspjehe
function prikaziUspjehTab(tab, el) {
    document.getElementById('uspjeh-pregled-tab').style.display = tab === 'pregled' ? 'block' : 'none';
    document.getElementById('uspjeh-dodaj-tab').style.display   = tab === 'dodaj'   ? 'block' : 'none';
    document.querySelectorAll('.uspjeh-tab-btn').forEach(function(b) { 
        b.classList.remove('active'); 
    });
    if (el) el.classList.add('active');
}

function odaberiMedalju() {
    var sel    = document.getElementById('medalja_select');
    var grp    = document.getElementById('medalja_text_group');
    var hidden = document.getElementById('medalja_hidden');
    if (sel.value === 'OTHER') {
        grp.style.display = 'block';
        hidden.value = '';
    } else {
        grp.style.display = 'none';
        hidden.value = sel.value;
    }
}

function pripremiMedalju() {
    var sel    = document.getElementById('medalja_select');
    var txt    = document.getElementById('medalja_text');
    var hidden = document.getElementById('medalja_hidden');
    if (sel.value === 'OTHER') {
        if (!txt.value.trim()) { 
            alert('Unesite plasman!'); 
            return false; 
        }
        hidden.value = txt.value.trim();
    } else if (!sel.value) {
        alert('Odaberite plasman!'); 
        return false;
    } else {
        hidden.value = sel.value;
    }
    return true;
}

// FUNKCIJE ZA STOŽER
function prikaziStozerTab(tab, btn) {
    document.getElementById('stozer-pregled-tab').style.display = tab === 'pregled' ? 'block' : 'none';
    document.getElementById('stozer-dodaj-tab').style.display   = tab === 'dodaj'   ? 'block' : 'none';
    
    document.querySelectorAll('#urediStozerModal .uspjeh-tab-btn').forEach(function(b) {
        b.classList.remove('active');
    });
    if (btn) btn.classList.add('active');
}

function spremiStozerRed(id) {
    var pozicija = document.getElementById('stozer-pozicija-' + id);
    var ime      = document.getElementById('stozer-ime-' + id);
    
    if (!pozicija || !pozicija.value.trim()) {
        alert('Pozicija ne smije biti prazna.');
        return;
    }

    var form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    form.innerHTML = 
        '<input type="hidden" name="action" value="uredi_stozer_red">' +
        '<input type="hidden" name="stozer_id" value="' + id + '">' +
        '<input type="hidden" name="pozicija" value="' + escHtml(pozicija.value.trim()) + '">' +
        '<input type="hidden" name="ime_prezime" value="' + escHtml(ime ? ime.value.trim() : '') + '">';
    
    document.body.appendChild(form);
    form.submit();
}

function obrisiStozerRed(id) {
    if (!confirm('Jeste li sigurni da želite obrisati ovu osobu iz stožera?')) return;
    
    var form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    form.innerHTML = 
        '<input type="hidden" name="action" value="obrisi_stozer_red">' +
        '<input type="hidden" name="stozer_id" value="' + id + '">';
    
    document.body.appendChild(form);
    form.submit();
}

function escHtml(s) {
    if (!s) return '';
    return String(s)
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

// Automatsko otvaranje modala ako je postavljeno
<?php if ($open_modal): ?>
document.addEventListener('DOMContentLoaded', function() {
    otvoriModal('<?= addslashes($open_modal) ?>');
    
    if ('<?= addslashes($open_modal) ?>' === 'urediStozerModal') {
        var btn = document.querySelector('#urediStozerModal .uspjeh-tab-btn');
        if (btn) prikaziStozerTab('pregled', btn);
    }
});
<?php endif; ?>

// Zatvaranje modala klikom izvan
window.onclick = function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.style.display = 'none';
    }
};
</script>
</body>
</html>