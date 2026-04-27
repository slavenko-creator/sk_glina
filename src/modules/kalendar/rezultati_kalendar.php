<?php
session_start();
ini_set('display_errors', 0);
error_reporting(0);

if (!isset($_SESSION['username'])) {
    header('Location: ../../admin/login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/db_connection.php';

$natjecanje_id = isset($_GET['natjecanje_id']) ? (int)$_GET['natjecanje_id'] : 0;
if (!$natjecanje_id) {
    header('Location: kalendar.php?year=' . date('Y'));
    exit;
}

// Dohvati natjecanje
$stmtN = $pdo->prepare("SELECT id, naziv_turnira, datum_pocetka FROM natjecanja WHERE id = :id");
$stmtN->execute(['id' => $natjecanje_id]);
$natjecanje = $stmtN->fetch();
if (!$natjecanje) {
    header('Location: kalendar.php?year=' . date('Y'));
    exit;
}

// Dohvati rezultate
$rezultati = $pdo->prepare("SELECT * FROM natjecanja_rezultati WHERE natjecanje_id = :nid ORDER BY plasman ASC, prezime ASC, ime ASC");
$rezultati->execute(['nid' => $natjecanje_id]);
$rezultati = $rezultati->fetchAll();

$stilLabels = [
    'recurve'     => 'Recurve',
    'compound'    => 'Compound',
    'barebow'     => 'Barebow',
    'longbow'     => 'Longbow',
    'traditional' => 'Traditional',
];

// Flash poruka
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rezultati – <?= htmlspecialchars($natjecanje['naziv_turnira']) ?> | HSS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*, *::before, *::after { box-sizing: border-box; }
body { margin:0; font-family:'Segoe UI',Arial,sans-serif; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); min-height:100vh; padding-bottom:40px; }

.mod-header { background:rgba(255,255,255,0.97); padding:14px 24px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 4px 16px rgba(0,0,0,0.1); border-bottom:3px solid #002B5C; flex-wrap:wrap; gap:12px; }
.mod-header-brand { display:flex; align-items:center; gap:14px; }
.mod-brand-icon { width:46px; height:46px; background:#002B5C; border-radius:10px; display:flex; align-items:center; justify-content:center; color:#ffd700; font-size:1.3rem; }
.mod-header-brand h1 { margin:0; font-size:1.1rem; color:#002B5C; font-weight:700; }
.mod-header-brand p  { margin:0; font-size:0.78rem; color:#64748b; }
.mod-header-actions { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.mod-user { font-size:0.85rem; color:#475569; font-weight:600; display:flex; align-items:center; gap:6px; }
.mod-user i { color:#ffd700; }

.btn { display:inline-flex; align-items:center; gap:7px; padding:8px 16px; border-radius:8px; font-weight:600; font-size:0.875rem; border:none; cursor:pointer; text-decoration:none; transition:all 0.2s; }
.btn-back   { background:#002B5C; color:white; }
.btn-back:hover { background:#ffd700; color:#002B5C; }
.btn-logout { background:#fee2e2; color:#991b1b; }
.btn-logout:hover { background:#ef4444; color:white; }
.btn-add    { background:#16a34a; color:white; }
.btn-add:hover { background:#15803d; transform:translateY(-1px); }

.main-container { max-width:1300px; margin:24px auto; padding:0 20px; }

/* BREADCRUMB */
.breadcrumb { display:flex; align-items:center; gap:8px; font-size:0.82rem; color:#94a3b8; margin-bottom:16px; }
.breadcrumb a { color:#002B5C; text-decoration:none; font-weight:600; }
.breadcrumb a:hover { color:#ffd700; }
.breadcrumb i { font-size:0.7rem; }

.panel { background:rgba(255,255,255,0.97); border-radius:12px; overflow:hidden; box-shadow:0 8px 24px rgba(0,0,0,0.08); margin-bottom:20px; }
.panel-header { background:#f8fafc; padding:16px 22px; border-bottom:2px solid #ffd700; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
.panel-header h2 { margin:0; font-size:1.05rem; color:#002B5C; font-weight:700; display:flex; align-items:center; gap:8px; }
.panel-header h2 i { color:#ffd700; }
.panel-body { padding:22px; }

/* INFO BOX */
.info-box { background:#eff6ff; border:1px solid #bfdbfe; border-radius:9px; padding:12px 18px; margin-bottom:20px; display:flex; align-items:center; gap:10px; font-size:0.875rem; color:#1e40af; }
.info-box i { color:#3b82f6; font-size:1.1rem; }

/* FLASH */
.flash { padding:12px 18px; border-radius:8px; margin-bottom:16px; font-size:0.875rem; font-weight:600; display:flex; align-items:center; gap:8px; }
.flash-ok  { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
.flash-err { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }

.tbl-wrap { overflow-x:auto; border-radius:10px; border:1px solid #e2e8f0; }
table { width:100%; border-collapse:collapse; min-width:800px; }
thead tr { background:#f8fafc; }
thead th { padding:11px 13px; text-align:left; font-weight:700; font-size:0.78rem; color:#002B5C; text-transform:uppercase; letter-spacing:0.4px; border-bottom:2px solid #ffd700; white-space:nowrap; }
tbody td { padding:11px 13px; border-bottom:1px solid #f1f5f9; font-size:0.875rem; color:#1e293b; vertical-align:middle; }
tbody tr:hover { background:#f0f6ff; }
tbody tr:last-child td { border-bottom:none; }

.badge { display:inline-flex; align-items:center; padding:3px 10px; border-radius:20px; font-size:0.75rem; font-weight:600; }
.badge-m { background:#dbeafe; color:#1e40af; }
.badge-z { background:#fce7f3; color:#9d174d; }

.rank-badge { display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px; border-radius:50%; font-weight:700; font-size:0.82rem; }
.rank-1 { background:#ffd700; color:#92400e; }
.rank-2 { background:#e2e8f0; color:#334155; }
.rank-3 { background:#fed7aa; color:#92400e; }
.rank-n { background:#f1f5f9; color:#64748b; }

.act-btn { display:inline-flex; align-items:center; gap:4px; padding:5px 10px; border-radius:6px; font-size:0.78rem; font-weight:600; text-decoration:none; transition:all 0.2s; border:none; cursor:pointer; }
.act-edit   { background:#eff6ff; color:#002B5C; }
.act-edit:hover { background:#002B5C; color:white; }
.act-delete { background:#fee2e2; color:#991b1b; }
.act-delete:hover { background:#ef4444; color:white; }

.empty-state { text-align:center; padding:50px 20px; color:#94a3b8; }
.empty-state i { font-size:3rem; color:#ffd700; display:block; margin-bottom:14px; }
.empty-state h3 { color:#002B5C; margin-bottom:6px; }

@media(max-width:768px) {
    .mod-header { flex-direction:column; padding:12px 16px; }
    .main-container { padding:0 12px; }
    .panel-body { padding:14px; }
}
</style>
</head>
<body>

<header class="mod-header">
    <div class="mod-header-brand">
        <div class="mod-brand-icon"><i class="fas fa-trophy"></i></div>
        <div>
            <h1>Rezultati natjecanja</h1>
            <p><?= htmlspecialchars($natjecanje['naziv_turnira']) ?> &mdash; <?= date('d.m.Y', strtotime($natjecanje['datum_pocetka'])) ?></p>
        </div>
    </div>
    <div class="mod-header-actions">
        <span class="mod-user"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="kalendar.php?year=<?= date('Y', strtotime($natjecanje['datum_pocetka'])) ?>" class="btn btn-back"><i class="fas fa-arrow-left"></i> Kalendar</a>
        <button class="btn btn-logout" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Odjava</button>
    </div>
</header>

<div class="main-container">

    <div class="breadcrumb">
        <a href="kalendar.php?year=<?= date('Y', strtotime($natjecanje['datum_pocetka'])) ?>"><i class="fas fa-calendar-alt"></i> Kalendar</a>
        <i class="fas fa-chevron-right"></i>
        <span><?= htmlspecialchars($natjecanje['naziv_turnira']) ?></span>
        <i class="fas fa-chevron-right"></i>
        <span>Rezultati</span>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2>
                <i class="fas fa-medal"></i> Popis rezultata
                <span style="background:#ffd700;color:#002B5C;padding:2px 10px;border-radius:20px;font-size:0.8rem;margin-left:8px;"><?= count($rezultati) ?></span>
            </h2>
            <a href="edit_rezultat_kalendar.php?natjecanje_id=<?= $natjecanje_id ?>" class="btn btn-add">
                <i class="fas fa-plus"></i> Unesi rezultat
            </a>
        </div>

        <div class="panel-body">

            <?php if ($flash): ?>
                <div class="flash flash-<?= $flash['type'] ?>">
                    <i class="fas <?= $flash['type'] === 'ok' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                    <?= htmlspecialchars($flash['msg']) ?>
                </div>
            <?php endif; ?>

            <div class="info-box">
                <i class="fas fa-info-circle"></i>
                Unos rezultata članova kluba za natjecanje: <strong>&nbsp;<?= htmlspecialchars($natjecanje['naziv_turnira']) ?></strong>
            </div>

            <div class="tbl-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Plasman</th>
                            <th>Ime i prezime</th>
                            <th>Spol</th>
                            <th>Stil</th>
                            <th>Kategorija</th>
                            <th>Klub</th>
                            <th>Rezultat</th>
                            <th>Akcije</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rezultati)): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="far fa-chart-bar"></i>
                                        <h3>Nema unesenih rezultata</h3>
                                        <p>Kliknite "Unesi rezultat" za dodavanje prvog unosa.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rezultati as $r): ?>
                                <tr>
                                    <td>
                                        <?php if ($r['plasman']): ?>
                                            <?php
                                            $rc = 'rank-n';
                                            if ($r['plasman'] == 1) $rc = 'rank-1';
                                            elseif ($r['plasman'] == 2) $rc = 'rank-2';
                                            elseif ($r['plasman'] == 3) $rc = 'rank-3';
                                            ?>
                                            <span class="rank-badge <?= $rc ?>"><?= (int)$r['plasman'] ?>.</span>
                                        <?php else: ?>
                                            <span style="color:#94a3b8;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong style="color:#002B5C;"><?= htmlspecialchars($r['prezime']) ?>, <?= htmlspecialchars($r['ime']) ?></strong></td>
                                    <td>
                                        <span class="badge <?= $r['spol'] === 'm' ? 'badge-m' : 'badge-z' ?>">
                                            <i class="fas <?= $r['spol'] === 'm' ? 'fa-mars' : 'fa-venus' ?>" style="margin-right:4px;"></i>
                                            <?= $r['spol'] === 'm' ? 'M' : 'Ž' ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($stilLabels[$r['stil']] ?? $r['stil']) ?></td>
                                    <td><strong><?= htmlspecialchars($r['kategorija']) ?></strong></td>
                                    <td><?= htmlspecialchars($r['klub']) ?></td>
                                    <td>
                                        <?php if ($r['ukupan_rezultat'] !== null): ?>
                                            <strong style="color:#002B5C;"><?= (int)$r['ukupan_rezultat'] ?></strong>
                                            <span style="color:#94a3b8;font-size:0.78rem;"> bod.</span>
                                        <?php else: ?>
                                            <span style="color:#94a3b8;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <a href="edit_rezultat_kalendar.php?id=<?= (int)$r['id'] ?>&natjecanje_id=<?= $natjecanje_id ?>" class="act-btn act-edit">
                                            <i class="fas fa-edit"></i> Uredi
                                        </a>
                                        <a href="delete_rezultat_kalendar.php?id=<?= (int)$r['id'] ?>&natjecanje_id=<?= $natjecanje_id ?>&csrf_token=<?= urlencode($_SESSION['csrf_token']) ?>"
                                           class="act-btn act-delete"
                                           onclick="return confirm('Obrisati rezultat za:\n<?= addslashes(htmlspecialchars($r['ime'] . ' ' . $r['prezime'])) ?>?')">
                                            <i class="fas fa-trash"></i> Obriši
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<script>
function confirmLogout() {
    if (confirm('Jeste li sigurni da se želite odjaviti?')) {
        window.location.href = '../../admin/logout.php';
    }
}
</script>
</body>
</html>