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

// Redirect na trenutnu godinu ako year nije postavljen u URL-u
if (!isset($_GET['year'])) {
    header('Location: kalendar.php?year=' . date('Y'));
    exit;
}

$page       = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage    = 20;
$yearFilter = (int)$_GET['year']; // 0 = sve godine (value="" iz selecta)

// Ukupan broj
$sqlCount = "SELECT COUNT(*) FROM natjecanja" . ($yearFilter ? " WHERE YEAR(datum_pocetka) = :year" : "");
$stmt = $pdo->prepare($sqlCount);
if ($yearFilter) $stmt->execute(['year' => $yearFilter]);
else $stmt->execute();
$total      = $stmt->fetchColumn();
$totalPages = (int)ceil($total / $perPage);

// Dohvat natjecanja
$sql = "SELECT * FROM natjecanja" . ($yearFilter ? " WHERE YEAR(datum_pocetka) = :year" : "")
     . " ORDER BY datum_pocetka ASC, MONTH(datum_pocetka) ASC LIMIT :offset, :perPage";
$stmt = $pdo->prepare($sql);
if ($yearFilter) $stmt->bindValue(':year', $yearFilter, PDO::PARAM_INT);
$stmt->bindValue(':offset', $perPage * ($page - 1), PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$natjecanja = $stmt->fetchAll();

// Godine za filter
$years = $pdo->query("SELECT DISTINCT YEAR(datum_pocetka) as y FROM natjecanja ORDER BY y DESC")->fetchAll(PDO::FETCH_COLUMN);

function formatDate($date) {
    return $date ? date('d.m.Y', strtotime($date)) : '—';
}

$statusMap = [
    'najavljeno'          => ['label' => 'Najavljeno',         'cls' => 'badge-info'],
    'otvorene_prijave'    => ['label' => 'Prijave otvorene',   'cls' => 'badge-ok'],
    'zatvorene_prijave'   => ['label' => 'Prijave zatvorene',  'cls' => 'badge-warn'],
    'održano'             => ['label' => 'Održano',            'cls' => 'badge-gray'],
    'otkazano'            => ['label' => 'Otkazano',           'cls' => 'badge-err'],
];
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kalendar natjecanja – Admin | HSS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*, *::before, *::after { box-sizing: border-box; }
body { margin:0; font-family:'Segoe UI',Arial,sans-serif; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); min-height:100vh; padding-bottom:40px; }

/* HEADER */
.mod-header { background:rgba(255,255,255,0.97); padding:14px 24px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 4px 16px rgba(0,0,0,0.1); border-bottom:3px solid #002B5C; flex-wrap:wrap; gap:12px; }
.mod-header-brand { display:flex; align-items:center; gap:14px; }
.mod-brand-icon { width:46px; height:46px; background:#002B5C; border-radius:10px; display:flex; align-items:center; justify-content:center; color:#ffd700; font-size:1.3rem; }
.mod-header-brand h1 { margin:0; font-size:1.2rem; color:#002B5C; font-weight:700; }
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

/* CONTAINER */
.main-container { max-width:1300px; margin:24px auto; padding:0 20px; }

/* PANEL */
.panel { background:rgba(255,255,255,0.97); border-radius:12px; overflow:hidden; box-shadow:0 8px 24px rgba(0,0,0,0.08); margin-bottom:20px; }
.panel-header { background:#f8fafc; padding:16px 22px; border-bottom:2px solid #ffd700; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
.panel-header h2 { margin:0; font-size:1.05rem; color:#002B5C; font-weight:700; display:flex; align-items:center; gap:8px; }
.panel-header h2 i { color:#ffd700; }
.panel-body { padding:22px; }

/* FILTER */
.filter-row { display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap; margin-bottom:20px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px 18px; }
.filter-group { display:flex; flex-direction:column; gap:4px; }
.filter-group label { font-size:0.75rem; font-weight:700; color:#002B5C; text-transform:uppercase; letter-spacing:0.4px; }
.filter-group select { padding:7px 11px; border:1px solid #cbd5e1; border-radius:7px; font-size:0.875rem; color:#1e293b; background:white; min-width:160px; }
.filter-group select:focus { outline:none; border-color:#002B5C; }

/* TABLE */
.tbl-wrap { overflow-x:auto; border-radius:10px; border:1px solid #e2e8f0; }
table { width:100%; border-collapse:collapse; min-width:960px; }
thead tr { background:#f8fafc; }
thead th { padding:11px 13px; text-align:left; font-weight:700; font-size:0.78rem; color:#002B5C; text-transform:uppercase; letter-spacing:0.4px; border-bottom:2px solid #ffd700; white-space:nowrap; }
tbody td { padding:11px 13px; border-bottom:1px solid #f1f5f9; font-size:0.875rem; color:#1e293b; vertical-align:middle; }
tbody tr:hover { background:#f0f6ff; }
tbody tr:last-child td { border-bottom:none; }

/* BADGES */
.badge { display:inline-flex; align-items:center; padding:3px 10px; border-radius:20px; font-size:0.75rem; font-weight:600; }
.badge-ok   { background:#dcfce7; color:#166534; }
.badge-warn { background:#fef9c3; color:#854d0e; }
.badge-err  { background:#fee2e2; color:#991b1b; }
.badge-info { background:#dbeafe; color:#1e40af; }
.badge-gray { background:#f1f5f9; color:#64748b; }

/* VISIBILITY DOT */
.vis-dot { width:10px; height:10px; border-radius:50%; display:inline-block; margin-right:5px; }
.vis-yes { background:#16a34a; }
.vis-no  { background:#dc2626; }

/* ACTION BUTTONS */
.act-btn { display:inline-flex; align-items:center; gap:4px; padding:5px 10px; border-radius:6px; font-size:0.78rem; font-weight:600; text-decoration:none; transition:all 0.2s; border:none; cursor:pointer; }
.act-edit    { background:#eff6ff; color:#002B5C; }
.act-edit:hover { background:#002B5C; color:white; }
.act-delete  { background:#fee2e2; color:#991b1b; }
.act-delete:hover { background:#ef4444; color:white; }
.act-results { background:#fef9c3; color:#854d0e; }
.act-results:hover { background:#ffd700; color:#002B5C; }

/* PAGINATION */
.pagination { display:flex; justify-content:center; gap:6px; margin-top:20px; flex-wrap:wrap; }
.pagination a { display:inline-flex; align-items:center; justify-content:center; min-width:36px; padding:6px 12px; border-radius:7px; border:1px solid #e2e8f0; color:#002B5C; text-decoration:none; font-size:0.875rem; font-weight:500; background:white; transition:all 0.2s; }
.pagination a.active { background:#002B5C; color:white; border-color:#002B5C; }
.pagination a:hover:not(.active) { background:#ffd700; color:#002B5C; border-color:#ffd700; }

/* EMPTY */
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
        <div class="mod-brand-icon"><i class="fas fa-calendar-alt"></i></div>
        <div>
            <h1>Kalendar natjecanja</h1>
            <p>Upravljanje natjecanjima – HSS Admin</p>
        </div>
    </div>
    <div class="mod-header-actions">
        <span class="mod-user"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="../../admin/dashboard.php" class="btn btn-back"><i class="fas fa-arrow-left"></i> Dashboard</a>
        <button class="btn btn-logout" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Odjava</button>
    </div>
</header>

<div class="main-container">
    <div class="panel">
        <div class="panel-header">
            <h2><i class="fas fa-list"></i> Popis natjecanja
                <span style="background:#ffd700;color:#002B5C;padding:2px 10px;border-radius:20px;font-size:0.8rem;margin-left:8px;"><?= $total ?></span>
            </h2>
            <a href="edit_kalendar.php" class="btn btn-add"><i class="fas fa-plus"></i> Dodaj natjecanje</a>
        </div>

        <div class="panel-body">
            <!-- Filter -->
            <form method="GET" class="filter-row">
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> Godina</label>
                    <select name="year" onchange="this.form.submit()">
                        <option value="">Sve godine</option>
                        <?php foreach ($years as $y): ?>
                            <option value="<?= $y ?>" <?= $yearFilter == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($yearFilter): ?>
                    <div class="filter-group" style="justify-content:flex-end;">
                        <label>&nbsp;</label>
                        <a href="?" class="btn" style="background:#fee2e2;color:#991b1b;">
                            <i class="fas fa-times"></i> Ukloni filter
                        </a>
                    </div>
                <?php endif; ?>
            </form>

            <!-- Tablica -->
            <div class="tbl-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Naziv</th>
                            <th>Organizator</th>
                            <th>Mjesto</th>
                            <th>Datum</th>
                            <th>Format</th>
                            <th>Status</th>
                            <th>Vidljivo</th>
                            <th>Akcije</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($natjecanja)): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="far fa-calendar-times"></i>
                                        <h3>Nema natjecanja za prikaz</h3>
                                        <p>Dodajte novo natjecanje klikom na gumb iznad.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($natjecanja as $n): ?>
                                <tr>
                                    <td><strong style="color:#002B5C;"><?= htmlspecialchars($n['naziv_turnira']) ?></strong></td>
                                    <td><?= htmlspecialchars($n['organizator']) ?></td>
                                    <td><?= htmlspecialchars($n['mjesto']) ?></td>
                                    <td style="white-space:nowrap;font-size:0.82rem;">
                                        <?= formatDate($n['datum_pocetka']) ?>
                                        <?php if (!empty($n['datum_zavrsetka']) && $n['datum_zavrsetka'] !== $n['datum_pocetka']): ?>
                                            <br><span style="color:#94a3b8;">do <?= formatDate($n['datum_zavrsetka']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($n['format_natjecanja'] ?? '—') ?></td>
                                    <td>
                                        <?php $s = $statusMap[$n['status']] ?? ['label' => htmlspecialchars($n['status']), 'cls' => 'badge-gray']; ?>
                                        <span class="badge <?= $s['cls'] ?>"><?= $s['label'] ?></span>
                                    </td>
                                    <td>
                                        <span class="vis-dot <?= $n['vidljivo'] ? 'vis-yes' : 'vis-no' ?>"></span>
                                        <?= $n['vidljivo'] ? 'Da' : 'Ne' ?>
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <a href="rezultati_kalendar.php?natjecanje_id=<?= (int)$n['id'] ?>" class="act-btn act-results">
                                            <i class="fas fa-trophy"></i> Rezultati
                                        </a>
                                        <a href="edit_kalendar.php?id=<?= (int)$n['id'] ?>" class="act-btn act-edit">
                                            <i class="fas fa-edit"></i> Uredi
                                        </a>
                                        <a href="delete_kalendar.php?id=<?= (int)$n['id'] ?>&csrf_token=<?= urlencode($_SESSION['csrf_token']) ?>"
                                           class="act-btn act-delete"
                                           onclick="return confirm('Obrisati natjecanje:\n<?= addslashes(htmlspecialchars($n['naziv_turnira'])) ?>?')">
                                            <i class="fas fa-trash"></i> Obriši
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Paginacija -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++):
                        $params = array_merge($_GET, ['page' => $i]);
                        $url = '?' . http_build_query($params);
                    ?>
                        <a href="<?= htmlspecialchars($url) ?>" class="<?= $page == $i ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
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