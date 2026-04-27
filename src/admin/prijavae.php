<?php
// /var/www/html/hss-web/src/admin/prijave.php
session_start();

// Učitaj config baze
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /admin/login.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Admin';

// Provjera da je $pdo definiran
if (!isset($pdo)) {
    die("Ne mogu se spojiti na bazu - PDO nije definiran");
}

// Statistika
try {
    $stmt = $pdo->query("SELECT 
        COUNT(*) as ukupno,
        SUM(CASE WHEN status = 'primljena' THEN 1 ELSE 0 END) as primljena,
        SUM(CASE WHEN status = 'obradjena' THEN 1 ELSE 0 END) as obradjena,
        SUM(CASE WHEN tip_prijave = 'domaci' THEN 1 ELSE 0 END) as domaci,
        SUM(CASE WHEN tip_prijave = 'strani' THEN 1 ELSE 0 END) as strani
        FROM prijave_natjecanja");
    $statistika = $stmt->fetch();
} catch (Exception $e) {
    $statistika = ['ukupno' => 0, 'primljena' => 0, 'obradjena' => 0, 'domaci' => 0, 'strani' => 0];
}

// Zadnjih 5 prijava
try {
    $zadnje_prijave = $pdo->query("SELECT id, natjecanje_naziv, datum_prijave, status, email_prijavitelja 
        FROM prijave_natjecanja ORDER BY datum_prijave DESC LIMIT 5")->fetchAll();
} catch (Exception $e) { $zadnje_prijave = []; }

// Lista natjecanja za filter + ukupan broj prijavljenih
try {
    $stmt_nat = $pdo->query("
        SELECT 
            natjecanje_id,
            natjecanje_naziv,
            COUNT(*) as broj_prijava
        FROM prijave_natjecanja
        GROUP BY natjecanje_id, natjecanje_naziv
        ORDER BY natjecanje_naziv ASC
    ");
    $natjecanja = $stmt_nat ? $stmt_nat->fetchAll(PDO::FETCH_ASSOC) : [];
    // Dodaj ukupno_natjecatelja ručno
    foreach ($natjecanja as &$nat) {
        $s = $pdo->prepare("SELECT podaci_natjecatelja FROM prijave_natjecanja WHERE natjecanje_id = ?");
        $s->execute([$nat['natjecanje_id']]);
        $ukupno = 0;
        while ($row = $s->fetch(PDO::FETCH_ASSOC)) {
            $arr = json_decode($row['podaci_natjecatelja'], true);
            $ukupno += is_array($arr) ? count($arr) : 0;
        }
        $nat['ukupno_natjecatelja'] = $ukupno;
    }
    unset($nat);
} catch (Exception $e) { 
    $natjecanja = [];
}

$api_url = '/api/admin/prijave.php';
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Upravljanje prijavama</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <style>
        /* sav CSS ostaje isti */
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; background:#f4f6f9; color:#333; }
        .admin-container { max-width:1600px; margin:0 auto; padding:20px; }
        .admin-header { background:white; padding:20px; border-radius:8px; margin-bottom:20px; box-shadow:0 2px 10px rgba(0,0,0,0.1); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px; border-top:4px solid #002B5C; }
        .admin-header h1 { color:#002B5C; font-size:24px; }
        .admin-header h1 i { color:#ffd700; margin-right:10px; }
        .user-info { display:flex; align-items:center; gap:15px; flex-wrap:wrap; }
        .user-info span { display:flex; align-items:center; gap:8px; color:#666; }
        .user-info i { color:#ffd700; }
        .btn { padding:10px 20px; border:none; border-radius:5px; cursor:pointer; font-size:14px; transition:all 0.3s ease; display:inline-flex; align-items:center; gap:8px; text-decoration:none; font-weight:600; }
        .btn-primary { background:#002B5C; color:white; }
        .btn-primary:hover { background:#ffd700; color:#002B5C; }
        .btn-success { background:#28a745; color:white; }
        .btn-success:hover { background:#218838; }
        .btn-danger { background:#dc3545; color:white; }
        .btn-danger:hover { background:#c82333; }
        .btn-warning { background:#ffc107; color:#333; }
        .btn-warning:hover { background:#e0a800; }
        .btn-info { background:#17a2b8; color:white; }
        .btn-info:hover { background:#138496; }
        .btn-pdf { background:#e74c3c; color:white; }
        .btn-pdf:hover { background:#c0392b; }
        .btn-sm { padding:5px 10px; font-size:12px; }

        .stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:20px; margin-bottom:25px; }
        .stat-card { background:white; border-radius:8px; padding:20px; box-shadow:0 2px 10px rgba(0,0,0,0.1); display:flex; align-items:center; gap:15px; border-top:3px solid #ffd700; }
        .stat-icon { width:50px; height:50px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:24px; }
        .stat-icon.blue { background:#e3f2fd; color:#1976d2; }
        .stat-icon.yellow { background:#fff3e0; color:#f57c00; }
        .stat-icon.green { background:#e8f5e8; color:#388e3c; }
        .stat-icon.purple { background:#f3e5f5; color:#7b1fa2; }
        .stat-info h3 { font-size:14px; color:#666; margin-bottom:5px; }
        .stat-info .number { font-size:28px; font-weight:600; color:#002B5C; }

        .natjecanja-panel { background:white; border-radius:8px; padding:20px; margin-bottom:25px; box-shadow:0 2px 10px rgba(0,0,0,0.1); border-top:3px solid #002B5C; }
        .panel-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:15px; flex-wrap:wrap; gap:10px; }
        .panel-header h3 { color:#002B5C; display:flex; align-items:center; gap:10px; font-size:1.1rem; }
        .panel-header h3 i { color:#ffd700; }
        .natjecanja-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(320px,1fr)); gap:12px; }
        .natjecanje-card { background:#f8fafc; border-radius:8px; padding:14px 16px; border-left:4px solid #002B5C; display:flex; justify-content:space-between; align-items:center; gap:10px; transition:all 0.2s; cursor:pointer; }
        .natjecanje-card:hover { background:#eff6ff; border-left-color:#ffd700; transform:translateX(3px); }
        .natjecanje-card.active { background:#dbeafe; border-left-color:#ffd700; }
        .natjecanje-naziv { font-weight:700; color:#002B5C; font-size:0.9rem; }
        .natjecanje-stats { display:flex; gap:10px; align-items:center; flex-shrink:0; }
        .natjecanje-badge { padding:3px 10px; border-radius:20px; font-size:0.78rem; font-weight:700; }
        .badge-prijave { background:#dbeafe; color:#1e40af; }
        .badge-natjecatelji { background:#dcfce7; color:#166534; }
        .natjecanje-actions { display:flex; gap:6px; margin-top:8px; }

        .recent-panel { background:white; border-radius:8px; padding:20px; margin-bottom:25px; box-shadow:0 2px 10px rgba(0,0,0,0.1); }
        .recent-header { display:flex; align-items:center; gap:10px; margin-bottom:15px; color:#002B5C; }
        .recent-header i { color:#ffd700; font-size:20px; }
        .recent-list { display:flex; flex-direction:column; gap:10px; }
        .recent-item { display:flex; align-items:center; justify-content:space-between; padding:10px; background:#f8f9fa; border-radius:5px; border-left:3px solid #ffd700; }
        .recent-item-info { display:flex; align-items:center; gap:15px; flex-wrap:wrap; }
        .recent-item-info strong { color:#002B5C; }
        .recent-item-info small { color:#666; }

        .filter-section { background:white; padding:20px; border-radius:8px; margin-bottom:20px; box-shadow:0 2px 10px rgba(0,0,0,0.1); }
        .filter-title { font-weight:700; color:#002B5C; margin-bottom:14px; display:flex; align-items:center; gap:8px; font-size:0.95rem; }
        .filter-title i { color:#ffd700; }
        .filter-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:15px; margin-bottom:15px; }
        .filter-group { display:flex; flex-direction:column; gap:5px; }
        .filter-group label { font-size:12px; font-weight:600; color:#555; }
        .filter-group input, .filter-group select { padding:8px; border:1px solid #ddd; border-radius:4px; font-size:13px; }
        .filter-group input:focus, .filter-group select:focus { outline:none; border-color:#002B5C; }
        .filter-actions { display:flex; gap:10px; justify-content:flex-end; flex-wrap:wrap; }
        .search-box { flex:1; min-width:250px; display:flex; gap:10px; }
        .search-box input { flex:1; padding:10px; border:1px solid #ddd; border-radius:4px; font-size:14px; }
        .search-box button { padding:10px 20px; background:#002B5C; color:white; border:none; border-radius:4px; cursor:pointer; font-weight:600; }
        .search-box button:hover { background:#ffd700; color:#002B5C; }
        .active-filter-tag { display:inline-flex; align-items:center; gap:6px; background:#dbeafe; color:#1e40af; padding:4px 10px; border-radius:20px; font-size:0.8rem; font-weight:600; margin-right:6px; }
        .active-filter-tag button { background:none; border:none; cursor:pointer; color:#1e40af; font-size:0.9rem; line-height:1; padding:0; }
        #activeFilters { margin-bottom:12px; min-height:26px; }

        .table-header { display:flex; justify-content:space-between; align-items:center; padding:12px 16px; background:#002B5C; border-radius:8px 8px 0 0; flex-wrap:wrap; gap:10px; }
        .table-header span { color:white; font-weight:600; font-size:0.9rem; }
        .table-header-actions { display:flex; gap:8px; }
        .table-responsive { background:white; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.1); margin-bottom:20px; overflow:hidden; }
        table { width:100%; border-collapse:collapse; font-size:14px; }
        th { background:#002B5C; color:white; padding:12px; text-align:left; font-weight:600; white-space:nowrap; }
        td { padding:12px; border-bottom:1px solid #eee; vertical-align:middle; }
        tr:hover td { background:#f8f9fa; }
        .status-badge { padding:4px 8px; border-radius:4px; font-size:12px; font-weight:600; display:inline-block; }
        .status-primljena { background:#fff3cd; color:#856404; }
        .status-obradjena { background:#d4edda; color:#155724; }
        .status-odbijena { background:#f8d7da; color:#721c24; }
        .status-badge-small { padding:3px 8px; border-radius:4px; font-size:11px; font-weight:600; }
        .tip-badge { padding:4px 8px; border-radius:4px; font-size:11px; font-weight:600; background:#e2e3e5; color:#383d41; }
        .tip-domaci { background:#cce5ff; color:#004085; }
        .tip-strani { background:#d1ecf1; color:#0c5460; }
        .natjecatelji-count { font-weight:600; color:#002B5C; cursor:help; }
        .nevaljani-badge { background:#f8d7da; color:#721c24; padding:2px 6px; border-radius:4px; font-size:11px; margin-left:5px; }
        .actions { display:flex; gap:5px; flex-wrap:wrap; }

        .pagination { display:flex; justify-content:center; gap:5px; margin-top:20px; flex-wrap:wrap; }
        .page-btn { padding:8px 12px; border:1px solid #ddd; background:white; cursor:pointer; border-radius:4px; min-width:40px; }
        .page-btn:hover { background:#f0f0f0; }
        .page-btn.active { background:#002B5C; color:white; border-color:#002B5C; }
        .page-btn.disabled { opacity:0.5; cursor:not-allowed; }

        .modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; overflow-y:auto; padding:20px; }
        .modal.active { display:flex; align-items:flex-start; justify-content:center; padding-top:40px; }
        .modal-content { background:white; width:90%; max-width:1000px; border-radius:8px; padding:30px; position:relative; max-height:85vh; overflow-y:auto; border-top:4px solid #ffd700; }
        .modal-xl { max-width:1200px; }
        .modal-close { position:absolute; top:15px; right:15px; font-size:24px; cursor:pointer; color:#666; border:none; background:none; }
        .modal-close:hover { color:#000; }
        .prijava-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; padding-bottom:15px; border-bottom:2px solid #ffd700; flex-wrap:wrap; gap:10px; }
        .prijava-status { display:flex; align-items:center; gap:10px; }
        .prijava-status select { padding:5px; border:1px solid #ddd; border-radius:4px; }
        .info-grid-detailed { display:grid; grid-template-columns:repeat(2,1fr); gap:15px; margin-bottom:25px; }
        .info-item { padding:12px; background:#f8f9fa; border-radius:5px; }
        .info-item strong { display:block; color:#002B5C; margin-bottom:5px; font-size:13px; }
        .info-item span { font-size:15px; }
        .natjecatelji-section { margin:25px 0; }
        .natjecatelji-section h3 { color:#002B5C; margin-bottom:15px; display:flex; align-items:center; gap:10px; }
        .natjecatelji-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:15px; }
        .natjecatelj-card { background:#f8f9fa; border-radius:5px; padding:15px; border-left:3px solid #ffd700; }
        .natjecatelj-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; padding-bottom:5px; border-bottom:1px dashed #ccc; }
        .natjecatelj-ime { font-weight:600; color:#002B5C; }
        .natjecatelj-spol { padding:2px 6px; background:#e9ecef; border-radius:4px; font-size:11px; }
        .natjecatelj-detalji { display:grid; grid-template-columns:1fr 1fr; gap:8px; font-size:13px; }
        .natjecatelj-detalji div { color:#666; }
        .lijecnicki-status { grid-column:span 2; padding:5px; border-radius:4px; text-align:center; font-weight:600; margin-top:5px; }
        .lijecnicki-istekla { background:#f8d7da; color:#721c24; }
        .lijecnicki-vazeca { background:#d4edda; color:#155724; }
        .lijecnicki-nepoznato { background:#fff3cd; color:#856404; }
        .biljeske-section { margin-top:25px; }
        .biljeske-section h3 { color:#002B5C; margin-bottom:10px; }
        .biljeske-section textarea { width:100%; padding:10px; border:1px solid #ddd; border-radius:4px; min-height:100px; font-family:inherit; }
        .loading { text-align:center; padding:40px; color:#666; }

        .pdf-modal-content { max-width:600px; }
        .pdf-options { display:flex; flex-direction:column; gap:14px; margin:20px 0; }
        .pdf-option { display:flex; align-items:center; gap:12px; padding:14px; border:2px solid #e2e8f0; border-radius:8px; cursor:pointer; transition:all 0.2s; }
        .pdf-option:hover { border-color:#002B5C; background:#f8fafc; }
        .pdf-option input[type=radio] { accent-color:#002B5C; width:18px; height:18px; }
        .pdf-option label { cursor:pointer; font-weight:600; color:#002B5C; }
        .pdf-option small { display:block; color:#64748b; font-weight:400; }

        @media(max-width:768px) {
            .admin-header { flex-direction:column; text-align:center; }
            .user-info { justify-content:center; }
            .filter-grid { grid-template-columns:1fr; }
            .filter-actions { flex-direction:column; }
            .search-box { width:100%; }
            .info-grid-detailed { grid-template-columns:1fr; }
            .natjecatelji-grid { grid-template-columns:1fr; }
            .natjecanja-grid { grid-template-columns:1fr; }
        }
    </style>
</head>
<body>
<div class="admin-container">

    <div class="admin-header">
        <h1><i class="fas fa-file-signature"></i> Upravljanje prijavama na natjecanja</h1>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?= htmlspecialchars($username) ?></span>
            <a href="dashboard.php" class="btn btn-warning">
                <i class="fas fa-arrow-left"></i> Povratak
            </a>
        </div>
    </div>

    <!-- STATISTIKA -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-file-alt"></i></div>
            <div class="stat-info"><h3>Ukupno prijava</h3><div class="number"><?= $statistika['ukupno'] ?></div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
            <div class="stat-info"><h3>Nepročitano</h3><div class="number"><?= $statistika['primljena'] ?></div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info"><h3>Obrađeno</h3><div class="number"><?= $statistika['obradjena'] ?></div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-flag"></i></div>
            <div class="stat-info"><h3>Domaći / Strani</h3><div class="number"><?= $statistika['domaci'] ?> / <?= $statistika['strani'] ?></div></div>
        </div>
    </div>

    <!-- PREGLED PO NATJECANJIMA -->
    <?php if (!empty($natjecanja)): ?>
    <div class="natjecanja-panel">
        <div class="panel-header">
            <h3><i class="fas fa-trophy"></i> Pregled po natjecanjima</h3>
            <button class="btn btn-pdf btn-sm" onclick="otvoriPdfModal()">
                <i class="fas fa-file-pdf"></i> Generiraj PDF
            </button>
        </div>
        <div class="natjecanja-grid">
            <?php foreach ($natjecanja as $n): ?>
            <div class="natjecanje-card" onclick="filtrirajPoNatjecanju('<?= htmlspecialchars((string)$n['natjecanje_id'], ENT_QUOTES) ?>', '<?= htmlspecialchars($n['natjecanje_naziv'], ENT_QUOTES) ?>')" 
                 id="natjecanje-card-<?= (int)$n['natjecanje_id'] ?>">
                <div style="flex:1;min-width:0;">
                    <div class="natjecanje-naziv"><?= htmlspecialchars($n['natjecanje_naziv']) ?></div>
                    <div class="natjecanje-stats" style="margin-top:6px;">
                        <span class="natjecanje-badge badge-prijave">
                            <i class="fas fa-file-alt" style="font-size:0.7rem;"></i> <?= (int)$n['broj_prijava'] ?> prijava
                        </span>
                        <span class="natjecanje-badge badge-natjecatelji">
                            <i class="fas fa-users" style="font-size:0.7rem;"></i> <?= (int)$n['ukupno_natjecatelja'] ?> natjecatelja
                        </span>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;gap:5px;flex-shrink:0;">
                    <button class="btn btn-pdf btn-sm" onclick="event.stopPropagation(); generiraiPdfZaNatjecanje('<?= htmlspecialchars((string)$n['natjecanje_id'], ENT_QUOTES) ?>', '<?= htmlspecialchars($n['natjecanje_naziv'], ENT_QUOTES) ?>')" title="PDF za ovo natjecanje">
                        <i class="fas fa-file-pdf"></i>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ZADNJE PRIJAVE -->
    <?php if (!empty($zadnje_prijave)): ?>
    <div class="recent-panel">
        <div class="recent-header">
            <i class="fas fa-history"></i>
            <h3>Zadnjih 5 prijava</h3>
        </div>
        <div class="recent-list">
            <?php foreach ($zadnje_prijave as $z): ?>
            <div class="recent-item">
                <div class="recent-item-info">
                    <i class="fas fa-calendar-alt" style="color:#666;"></i>
                    <span><?= date('d.m.Y H:i', strtotime($z['datum_prijave'])) ?></span>
                    <strong><?= htmlspecialchars($z['natjecanje_naziv']) ?></strong>
                    <small><?= htmlspecialchars($z['email_prijavitelja']) ?></small>
                </div>
                <span class="status-badge-small status-<?= $z['status'] ?>"><?= $z['status'] ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- FILTERI -->
    <div class="filter-section">
        <div class="filter-title"><i class="fas fa-filter"></i> Filteri i pretraga</div>
        <div id="activeFilters"></div>
        <div class="filter-grid">
            <div class="filter-group">
                <label>Natjecanje</label>
                <select id="filterNatjecanje">
                    <option value="">Sva natjecanja</option>
                    <?php foreach ($natjecanja as $n): ?>
                        <option value="<?= htmlspecialchars((string)$n['natjecanje_id']) ?>">
                            <?= htmlspecialchars($n['natjecanje_naziv']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Status</label>
                <select id="filterStatus">
                    <option value="">Svi statusi</option>
                    <option value="primljena">Primljena</option>
                    <option value="obradjena">Obrađena</option>
                    <option value="odbijena">Odbijena</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Tip prijave</label>
                <select id="filterTip">
                    <option value="">Svi tipovi</option>
                    <option value="domaci">Domaći</option>
                    <option value="strani">Strani</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Datum od</label>
                <input type="date" id="filterDatumOd">
            </div>
            <div class="filter-group">
                <label>Datum do</label>
                <input type="date" id="filterDatumDo">
            </div>
            <div class="filter-group">
                <label>Po stranici</label>
                <select id="perPage">
                    <option value="10">10</option>
                    <option value="20" selected>20</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>
        <div class="filter-actions">
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Pretraži po natjecanju, emailu, imenu...">
                <button onclick="pretrazi()"><i class="fas fa-search"></i> Traži</button>
            </div>
            <button class="btn btn-primary" onclick="resetFilteri()"><i class="fas fa-undo"></i> Reset</button>
            <button class="btn btn-success" onclick="osvjezi()"><i class="fas fa-sync-alt"></i> Osvježi</button>
        </div>
    </div>

    <!-- TABLICA PRIJAVA -->
    <div class="table-responsive">
        <div class="table-header">
            <span id="tableTitle"><i class="fas fa-list"></i> Sve prijave</span>
            <div class="table-header-actions">
                <button class="btn btn-pdf btn-sm" onclick="izvezTablePdf()">
                    <i class="fas fa-file-pdf"></i> PDF tablice
                </button>
            </div>
        </div>
         <table>
            <thead>
                 <tr>
                    <th>ID</th><th>Datum</th><th>Natjecanje</th><th>Tip</th>
                    <th>Prijavitelj</th><th>Email</th><th>Br. natj.</th>
                    <th>Nevalj.</th><th>Status</th><th>Akcije</th>
                 </tr>
            </thead>
            <tbody id="prijaveList">
                <tr><td colspan="10" class="loading">Učitavanje...</td></tr>
            </tbody>
         </table>
    </div>
    <div id="pagination" class="pagination"></div>

</div>

<!-- MODAL DETALJI -->
<div id="prijavaModal" class="modal">
    <div class="modal-content modal-xl">
        <button class="modal-close" onclick="zatvoriModal()">&times;</button>
        <div id="prijavaDetalji"></div>
    </div>
</div>

<!-- MODAL PDF -->
<div id="pdfModal" class="modal">
    <div class="modal-content pdf-modal-content">
        <button class="modal-close" onclick="zatvoriPdfModal()">&times;</button>
        <h2 style="color:#002B5C;margin-bottom:5px;"><i class="fas fa-file-pdf" style="color:#e74c3c;"></i> Generiraj PDF</h2>
        <p style="color:#64748b;font-size:0.9rem;margin-bottom:16px;">Odaberi natjecanje i sadržaj PDF-a</p>
        <div class="filter-group" style="margin-bottom:16px;">
            <label>Natjecanje</label>
            <select id="pdfNatjecanje">
                <option value="">— Odaberi natjecanje —</option>
                <?php foreach ($natjecanja as $n): ?>
                    <option value="<?= htmlspecialchars((string)$n['natjecanje_id']) ?>" data-naziv="<?= htmlspecialchars($n['natjecanje_naziv']) ?>">
                        <?= htmlspecialchars($n['natjecanje_naziv']) ?> (<?= (int)$n['broj_prijava'] ?> prijava, <?= (int)$n['ukupno_natjecatelja'] ?> natjecatelja)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="pdf-options">
            <div class="pdf-option">
                <input type="radio" name="pdfTip" id="pdfTipPrijave" value="prijave" checked>
                <label for="pdfTipPrijave">
                    <i class="fas fa-list" style="color:#002B5C;"></i> Lista prijava
                    <small>Tablica svih prijava za odabrano natjecanje</small>
                </label>
            </div>
            <div class="pdf-option">
                <input type="radio" name="pdfTip" id="pdfTipNatjecatelji" value="natjecatelji">
                <label for="pdfTipNatjecatelji">
                    <i class="fas fa-users" style="color:#002B5C;"></i> Lista natjecatelja
                    <small>Svi prijavljeni natjecatelji s detaljima</small>
                </label>
            </div>
        </div>
        <div style="display:flex;gap:10px;justify-content:flex-end;">
            <button class="btn btn-warning" onclick="zatvoriPdfModal()">Odustani</button>
            <button class="btn btn-pdf" onclick="generiraiPdfIzModala()"><i class="fas fa-file-pdf"></i> Generiraj PDF</button>
        </div>
    </div>
</div>

<script>
const API_URL = '<?= $api_url ?>';
let currentPage = 1;
let currentLimit = 20;
let currentSearch = '';
let currentFilter = { status: '', tip: '', datum_od: '', datum_do: '', natjecanje_id: '' };
let totalPages = 1;

// ============================================
// UČITAVANJE PRIJAVA
// ============================================
async function ucitajPrijave(page = 1) {
    currentPage = page;
    let url = `${API_URL}?page=${currentPage}&limit=${currentLimit}`;
    if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;
    if (currentFilter.status) url += `&status=${encodeURIComponent(currentFilter.status)}`;
    if (currentFilter.tip) url += `&tip=${encodeURIComponent(currentFilter.tip)}`;
    if (currentFilter.datum_od) url += `&datum_od=${encodeURIComponent(currentFilter.datum_od)}`;
    if (currentFilter.datum_do) url += `&datum_do=${encodeURIComponent(currentFilter.datum_do)}`;
    if (currentFilter.natjecanje_id) url += `&natjecanje_id=${encodeURIComponent(currentFilter.natjecanje_id)}`;

    try {
        const res = await fetch(url, { credentials: 'same-origin' });
        const data = await res.json();
        if (data.status === 'success') {
            prikaziPrijave(data.data);
            prikaziPaginaciju(data.pagination);
            azurirajTableTitle();
        } else {
            document.getElementById('prijaveList').innerHTML = '<tr><td colspan="10" class="loading">Greška pri učitavanju</td></tr>';
        }
    } catch (e) {
        console.error('Greška:', e);
        document.getElementById('prijaveList').innerHTML = '<tr><td colspan="10" class="loading">Greška pri učitavanju</td></tr>';
    }
}

function prikaziPrijave(prijave) {
    const tbody = document.getElementById('prijaveList');
    if (!prijave || prijave.length === 0) {
        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:40px;">Nema prijava</td></tr>';
        return;
    }
    let html = '';
    prijave.forEach(p => {
        const datum = new Date(p.datum_prijave).toLocaleString('hr-HR');
        const tipText = p.tip_prijave === 'domaci' ? 'Domaći' : 'Strani';
        const nev = p.nevaljani_lijecnicki ? p.nevaljani_lijecnicki.length : 0;
        html += ` 
            <tr>
                <td>${p.id}</td>
                <td style="font-size:0.82rem;">${datum}</td>
                <td><strong>${p.natjecanje_naziv}</strong></td>
                <td><span class="tip-badge ${p.tip_prijave === 'domaci' ? 'tip-domaci' : 'tip-strani'}">${tipText}</span></td>
                <td>${p.ime_prijavitelja || '—'}</td>
                <td style="font-size:0.82rem;">${p.email_prijavitelja}</td>
                <td class="natjecatelji-count" title="${p.broj_natjecatelja} natjecatelja">${p.broj_natjecatelja}</td>
                <td>${nev > 0 ? `<span class="nevaljani-badge">⚠️ ${nev}</span>` : '—'}</td>
                <td><span class="status-badge status-${p.status}">${p.status}</span></td>
                <td class="actions">
                    <button class="btn btn-info btn-sm" onclick="otvoriDetalje(${p.id})" title="Detalji"><i class="fas fa-eye"></i></button>
                    <button class="btn btn-primary btn-sm" onclick="urediStatus(${p.id},'${p.status}')" title="Uredi status"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-danger btn-sm" onclick="obrisiPrijavu(${p.id})" title="Obriši"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `;
    });
    tbody.innerHTML = html;
}

function prikaziPaginaciju(pagination) {
    if (!pagination) return;
    totalPages = pagination.total_pages;
    const div = document.getElementById('pagination');
    let html = '';
    html += `<button class="page-btn ${currentPage===1?'disabled':''}" onclick="promijeniStranicu(${currentPage-1})" ${currentPage===1?'disabled':''}><i class="fas fa-chevron-left"></i></button>`;
    for (let i = 1; i <= totalPages; i++) {
        if (i === 1 || i === totalPages || (i >= currentPage-2 && i <= currentPage+2)) {
            html += `<button class="page-btn ${i===currentPage?'active':''}" onclick="promijeniStranicu(${i})">${i}</button>`;
        } else if (i === currentPage-3 || i === currentPage+3) {
            html += `<button class="page-btn disabled">...</button>`;
        }
    }
    html += `<button class="page-btn ${currentPage===totalPages?'disabled':''}" onclick="promijeniStranicu(${currentPage+1})" ${currentPage===totalPages?'disabled':''}><i class="fas fa-chevron-right"></i></button>`;
    div.innerHTML = html;
}

function promijeniStranicu(page) {
    if (page < 1 || page > totalPages) return;
    ucitajPrijave(page);
}

function promijeniLimit() {
    currentLimit = parseInt(document.getElementById('perPage').value);
    currentPage = 1;
    ucitajPrijave();
}

function pretrazi() {
    currentSearch = document.getElementById('searchInput').value;
    currentFilter = {
        natjecanje_id: document.getElementById('filterNatjecanje').value,
        status: document.getElementById('filterStatus').value,
        tip: document.getElementById('filterTip').value,
        datum_od: document.getElementById('filterDatumOd').value,
        datum_do: document.getElementById('filterDatumDo').value
    };
    document.querySelectorAll('.natjecanje-card').forEach(c => c.classList.remove('active'));
    if (currentFilter.natjecanje_id) {
        document.getElementById('natjecanje-card-' + currentFilter.natjecanje_id)?.classList.add('active');
    }
    currentPage = 1;
    azurirajActiveFilters();
    ucitajPrijave();
}

function resetFilteri() {
    document.getElementById('searchInput').value = '';
    document.getElementById('filterNatjecanje').value = '';
    document.getElementById('filterStatus').value = '';
    document.getElementById('filterTip').value = '';
    document.getElementById('filterDatumOd').value = '';
    document.getElementById('filterDatumDo').value = '';
    document.querySelectorAll('.natjecanje-card').forEach(c => c.classList.remove('active'));
    currentSearch = '';
    currentFilter = { status: '', tip: '', datum_od: '', datum_do: '', natjecanje_id: '' };
    currentPage = 1;
    azurirajActiveFilters();
    ucitajPrijave();
}

function osvjezi() {
    ucitajPrijave(currentPage);
}

function azurirajActiveFilters() {
    const div = document.getElementById('activeFilters');
    let tags = '';
    if (currentFilter.natjecanje_id) {
        const sel = document.getElementById('filterNatjecanje');
        const txt = sel.options[sel.selectedIndex]?.text || currentFilter.natjecanje_id;
        tags += `<span class="active-filter-tag"><i class="fas fa-trophy"></i> ${txt} <button onclick="resetSingleFilter('natjecanje_id')">×</button></span>`;
    }
    if (currentFilter.status) tags += `<span class="active-filter-tag"><i class="fas fa-circle"></i> ${currentFilter.status} <button onclick="resetSingleFilter('status')">×</button></span>`;
    if (currentFilter.tip) tags += `<span class="active-filter-tag"><i class="fas fa-tag"></i> ${currentFilter.tip} <button onclick="resetSingleFilter('tip')">×</button></span>`;
    if (currentFilter.datum_od) tags += `<span class="active-filter-tag"><i class="fas fa-calendar"></i> od ${currentFilter.datum_od} <button onclick="resetSingleFilter('datum_od')">×</button></span>`;
    if (currentFilter.datum_do) tags += `<span class="active-filter-tag"><i class="fas fa-calendar"></i> do ${currentFilter.datum_do} <button onclick="resetSingleFilter('datum_do')">×</button></span>`;
    if (currentSearch) tags += `<span class="active-filter-tag"><i class="fas fa-search"></i> "${currentSearch}" <button onclick="resetSingleFilter('search')">×</button></span>`;
    div.innerHTML = tags;
}

function resetSingleFilter(key) {
    if (key === 'search') { currentSearch = ''; document.getElementById('searchInput').value = ''; }
    else if (key === 'natjecanje_id') {
        currentFilter.natjecanje_id = '';
        document.getElementById('filterNatjecanje').value = '';
        document.querySelectorAll('.natjecanje-card').forEach(c => c.classList.remove('active'));
    } else {
        currentFilter[key] = '';
        const elMap = { status: 'filterStatus', tip: 'filterTip', datum_od: 'filterDatumOd', datum_do: 'filterDatumDo' };
        if (elMap[key]) document.getElementById(elMap[key]).value = '';
    }
    currentPage = 1;
    azurirajActiveFilters();
    ucitajPrijave();
}

function azurirajTableTitle() {
    const titleEl = document.getElementById('tableTitle');
    if (currentFilter.natjecanje_id) {
        const sel = document.getElementById('filterNatjecanje');
        const txt = sel.options[sel.selectedIndex]?.text?.split('(')[0]?.trim() || '';
        titleEl.innerHTML = `<i class="fas fa-trophy"></i> ${txt}`;
    } else {
        titleEl.innerHTML = `<i class="fas fa-list"></i> Sve prijave`;
    }
}

function filtrirajPoNatjecanju(id, naziv) {
    if (currentFilter.natjecanje_id === id) {
        currentFilter.natjecanje_id = '';
        document.getElementById('filterNatjecanje').value = '';
        document.querySelectorAll('.natjecanje-card').forEach(c => c.classList.remove('active'));
    } else {
        currentFilter.natjecanje_id = id;
        document.getElementById('filterNatjecanje').value = id;
        document.querySelectorAll('.natjecanje-card').forEach(c => c.classList.remove('active'));
        document.getElementById('natjecanje-card-' + id)?.classList.add('active');
    }
    currentPage = 1;
    azurirajActiveFilters();
    ucitajPrijave();
}

// ============================================
// DETALJI PRIJAVE
// ============================================
async function otvoriDetalje(id) {
    try {
        const res = await fetch(`${API_URL}?id=${id}`, { credentials: 'same-origin' });
        const data = await res.json();
        if (data.status === 'success' && data.data) {
            prikaziDetalje(data.data);
            document.getElementById('prijavaModal').classList.add('active');
        }
    } catch (e) {
        alert('Greška pri učitavanju detalja');
    }
}

function prikaziDetalje(p) {
    const div = document.getElementById('prijavaDetalji');
    const datumPrijave = new Date(p.datum_prijave).toLocaleString('hr-HR');
    let natjecateljiHtml = '';
    p.podaci_natjecatelja.forEach(n => {
        const lClass = n.status_lijecnickog === 'ISTEKLA' ? 'lijecnicki-istekla' : 
                       (n.status_lijecnickog === 'VAŽEĆA' ? 'lijecnicki-vazeca' : 'lijecnicki-nepoznato');
        natjecateljiHtml += `<div class="natjecatelj-card">
            <div class="natjecatelj-header">
                <span class="natjecatelj-ime">${n.ime} ${n.prezime}</span>
                <span class="natjecatelj-spol">${n.spol === 'M' ? '♂' : '♀'} ${n.spol}</span>
            </div>
            <div class="natjecatelj-detalji">
                <div><strong>Stil:</strong> ${n.stil}</div>
                <div><strong>Kategorija:</strong> ${n.kategorija}</div>
                <div><strong>Licenca:</strong> ${n.licenca || '—'}</div>
                ${n.datum_rodjenja ? `<div><strong>Datum rođ.:</strong> ${n.datum_rodjenja}</div>` : ''}
                ${n.klub ? `<div><strong>Klub:</strong> ${n.klub}</div>` : ''}
                ${n.drzava ? `<div><strong>Država:</strong> ${n.drzava}</div>` : ''}
                <div class="lijecnicki-status ${lClass}">
                    <strong>Liječnički:</strong> ${n.status_lijecnickog}
                    ${n.rok_lijecnickog ? `(do ${new Date(n.rok_lijecnickog).toLocaleDateString('hr-HR')})` : ''}
                </div>
            </div>
        </div>`;
    });

    let nevaljanHtml = '';
    if (p.nevaljani_lijecnicki && p.nevaljani_lijecnicki.length > 0) {
        nevaljanHtml = `<div class="natjecatelji-section">
            <h3 style="color:#dc3545;"><i class="fas fa-exclamation-triangle"></i> Istekli liječnički (${p.nevaljani_lijecnicki.length})</h3>
            <div class="natjecatelji-grid">${p.nevaljani_lijecnicki.map(n => `
                <div class="natjecatelj-card" style="border-left-color:#dc3545;">
                    <div class="natjecatelj-header"><span class="natjecatelj-ime">${n.ime} ${n.prezime}</span></div>
                    <div><strong>Istekao:</strong> ${new Date(n.rok_lijecnickog).toLocaleDateString('hr-HR')}</div>
                </div>`).join('')}
            </div>
        </div>`;
    }

    div.innerHTML = `
        <div class="prijava-header">
            <h2>Detalji prijave #${p.id}</h2>
            <div class="prijava-status">
                <span class="status-badge status-${p.status}">${p.status}</span>
                <select id="modalStatus" onchange="promijeniStatusIzModala(${p.id})">
                    <option value="primljena" ${p.status==='primljena'?'selected':''}>Primljena</option>
                    <option value="obradjena" ${p.status==='obradjena'?'selected':''}>Obrađena</option>
                    <option value="odbijena" ${p.status==='odbijena'?'selected':''}>Odbijena</option>
                </select>
                <button class="btn btn-pdf btn-sm" onclick="generiraiPdfPrijave(${p.id})">
                    <i class="fas fa-file-pdf"></i> PDF
                </button>
            </div>
        </div>
        <div class="info-grid-detailed">
            <div class="info-item"><strong>Natjecanje</strong><span>${p.natjecanje_naziv}</span></div>
            <div class="info-item"><strong>Datum prijave</strong><span>${datumPrijave}</span></div>
            <div class="info-item"><strong>Tip prijave</strong><span>${p.tip_prijave === 'domaci' ? 'Domaća' : 'Strana'}</span></div>
            <div class="info-item"><strong>Klub</strong><span>${p.klub_naziv || '—'}</span></div>
            <div class="info-item"><strong>Email prijavitelja</strong><span>${p.email_prijavitelja}</span></div>
            ${p.ime_prijavitelja ? `<div class="info-item"><strong>Ime prijavitelja</strong><span>${p.ime_prijavitelja}</span></div>` : ''}
            ${p.drzava_prijavitelja ? `<div class="info-item"><strong>Država</strong><span>${p.drzava_prijavitelja}</span></div>` : ''}
        </div>
        <div class="natjecatelji-section">
            <h3><i class="fas fa-users"></i> Prijavljeni natjecatelji (${p.podaci_natjecatelja.length})</h3>
            <div class="natjecatelji-grid">${natjecateljiHtml}</div>
        </div>
        ${nevaljanHtml}
        <div class="biljeske-section">
            <h3><i class="fas fa-sticky-note"></i> Administratorske bilješke</h3>
            <textarea id="adminBiljeske" placeholder="Dodaj bilješke...">${p.admin_biljeske || ''}</textarea>
            <div style="margin-top:10px;">
                <button class="btn btn-success" onclick="spremiBiljeske(${p.id})"><i class="fas fa-save"></i> Spremi bilješke</button>
            </div>
        </div>`;
}

// ============================================
// STATUS, BILJEŠKE, BRISANJE
// ============================================
async function promijeniStatusIzModala(id) {
    await azurirajStatus(id, document.getElementById('modalStatus').value);
}

async function urediStatus(id, trenutni) {
    const novi = prompt('Status (primljena, obradjena, odbijena):', trenutni);
    if (novi && ['primljena','obradjena','odbijena'].includes(novi)) {
        await azurirajStatus(id, novi);
    } else if (novi) {
        alert('Neispravan status!');
    }
}

async function azurirajStatus(id, status) {
    try {
        const res = await fetch(API_URL, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, status })
        });
        const data = await res.json();
        if (data.status === 'success') {
            ucitajPrijave(currentPage);
            if (document.getElementById('prijavaModal').classList.contains('active')) {
                otvoriDetalje(id);
            }
        } else {
            alert('Greška: ' + data.error);
        }
    } catch (e) {
        alert('Greška pri ažuriranju');
    }
}

async function spremiBiljeske(id) {
    const biljeske = document.getElementById('adminBiljeske').value;
    try {
        const res = await fetch(API_URL, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, admin_biljeske: biljeske })
        });
        const data = await res.json();
        if (data.status === 'success') {
            alert('Bilješke spremljene');
        } else {
            alert('Greška: ' + data.error);
        }
    } catch (e) {
        alert('Greška pri spremanju');
    }
}

async function obrisiPrijavu(id) {
    if (!confirm('Obrisati ovu prijavu? Radnja je nepovratna!')) return;
    try {
        const res = await fetch(`${API_URL}?id=${id}`, { method: 'DELETE', credentials: 'same-origin' });
        const data = await res.json();
        if (data.status === 'success') {
            ucitajPrijave(currentPage);
            zatvoriModal();
        } else {
            alert('Greška: ' + (data.error || 'Nepoznata greška'));
        }
    } catch (e) {
        alert('Greška pri brisanju');
    }
}

// ============================================
// MODAL FUNKCIJE
// ============================================
function zatvoriModal() {
    document.getElementById('prijavaModal').classList.remove('active');
}

function otvoriPdfModal() {
    document.getElementById('pdfModal').classList.add('active');
}

function zatvoriPdfModal() {
    document.getElementById('pdfModal').classList.remove('active');
}

// ============================================
// PDF GENERIRANJE
// ============================================
async function dohvatiSvePrijaveZaNatjecanje(natjecanjeId) {
    let url = `${API_URL}?limit=1000&page=1`;
    if (natjecanjeId) url += `&natjecanje_id=${encodeURIComponent(natjecanjeId)}`;
    const res = await fetch(url, { credentials: 'same-origin' });
    const data = await res.json();
    return data.status === 'success' ? data.data : [];
}

async function generiraiPdfZaNatjecanje(natjecanjeId, natjecanjeNaziv) {
    const prijave = await dohvatiSvePrijaveZaNatjecanje(natjecanjeId);
    if (!prijave.length) {
        alert('Nema prijava za ovo natjecanje.');
        return;
    }
    generirajPdfListaPrijava(prijave, natjecanjeNaziv);
}

function generiraiPdfIzModala() {
    const natjecanjeId = document.getElementById('pdfNatjecanje').value;
    if (!natjecanjeId) {
        alert('Odaberi natjecanje!');
        return;
    }
    const sel = document.getElementById('pdfNatjecanje');
    const naziv = sel.options[sel.selectedIndex].dataset.naziv || '';
    const tip = document.querySelector('input[name="pdfTip"]:checked').value;
    zatvoriPdfModal();
    if (tip === 'prijave') {
        generiraiPdfZaNatjecanje(natjecanjeId, naziv);
    } else {
        generiraiPdfNatjecateljiZaNatjecanje(natjecanjeId, naziv);
    }
}

async function generiraiPdfNatjecateljiZaNatjecanje(natjecanjeId, naziv) {
    const prijave = await dohvatiSvePrijaveZaNatjecanje(natjecanjeId);
    if (!prijave.length) {
        alert('Nema prijava za ovo natjecanje.');
        return;
    }
    
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    const danas = new Date().toLocaleDateString('hr-HR');

    doc.setFontSize(16);
    doc.setTextColor(0, 43, 92);
    doc.text('Hrvatska streličarska savez', 14, 15);
    doc.setFontSize(12);
    doc.setTextColor(80, 80, 80);
    doc.text(`Natjecanje: ${naziv}`, 14, 23);
    doc.text(`Datum ispisa: ${danas}`, 14, 29);

    let rows = [];
    let rbr = 1;
    prijave.forEach(p => {
        if (p.podaci_natjecatelja && p.podaci_natjecatelja.length) {
            p.podaci_natjecatelja.forEach(n => {
                rows.push([
                    rbr++,
                    `${n.ime} ${n.prezime}`,
                    n.spol || '—',
                    n.kategorija || '—',
                    n.stil || '—',
                    n.licenca || '—',
                    p.klub_naziv || '—',
                    p.tip_prijave === 'domaci' ? 'DOM' : 'STR',
                    n.status_lijecnickog || '—'
                ]);
            });
        }
    });

    doc.autoTable({
        startY: 35,
        head: [['#', 'Ime i prezime', 'Spol', 'Kategorija', 'Stil', 'Licenca', 'Klub', 'Tip', 'Liječnički']],
        body: rows,
        headStyles: { fillColor: [0, 43, 92], textColor: 255, fontStyle: 'bold', fontSize: 9 },
        bodyStyles: { fontSize: 8 },
        alternateRowStyles: { fillColor: [245, 248, 255] },
        styles: { cellPadding: 3 },
        columnStyles: { 0: { cellWidth: 10 }, 7: { cellWidth: 12 }, 8: { cellWidth: 22 } },
        didDrawPage: (d) => {
            doc.setFontSize(8);
            doc.setTextColor(150);
            doc.text(`Stranica ${d.pageNumber}`, doc.internal.pageSize.width - 20, doc.internal.pageSize.height - 8);
        }
    });

    const y = doc.lastAutoTable.finalY + 8;
    doc.setFontSize(10);
    doc.setTextColor(0, 43, 92);
    doc.text(`Ukupno natjecatelja: ${rows.length}`, 14, y);

    doc.save(`natjecatelji_${naziv.replace(/[^a-zA-Z0-9]/g,'_')}_${danas.replace(/\./g,'')}.pdf`);
}

function generirajPdfListaPrijava(prijave, naziv) {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    const danas = new Date().toLocaleDateString('hr-HR');

    // Grupiranje po klubu - zbrajamo natjecatelje po klubu
    const klubMap = {};
    prijave.forEach(p => {
        const klub = p.klub_naziv || p.ime_prijavitelja || '—';
        const email = p.email_prijavitelja || '—';
        const tip = p.tip_prijave === 'domaci' ? 'Domaći' : 'Strani';
        const brNatj = Array.isArray(p.podaci_natjecatelja)
            ? p.podaci_natjecatelja.length
            : (parseInt(p.broj_natjecatelja) || 0);

        const key = klub + '|' + tip;
        if (!klubMap[key]) {
            klubMap[key] = { klub, email, tip, brPrijava: 0, ukupnoNatjecatelja: 0 };
        }
        klubMap[key].brPrijava += 1;
        klubMap[key].ukupnoNatjecatelja += brNatj;
    });

    const grupirano = Object.values(klubMap).sort((a, b) => a.klub.localeCompare(b.klub));
    const ukupnoNatjecatelja = grupirano.reduce((s, r) => s + r.ukupnoNatjecatelja, 0);
    const ukupnoPrijava = prijave.length;

    doc.setFontSize(16);
    doc.setTextColor(0, 43, 92);
    doc.text('Hrvatska streličarska savez', 14, 15);
    doc.setFontSize(12);
    doc.setTextColor(80, 80, 80);
    doc.text(`Natjecanje: ${naziv}`, 14, 23);
    doc.text(`Datum ispisa: ${danas}  |  Ukupno prijava: ${ukupnoPrijava}  |  Ukupno natjecatelja: ${ukupnoNatjecatelja}`, 14, 29);

    const rows = grupirano.map((r, i) => [
        i + 1,
        r.klub,
        r.email,
        r.tip,
        r.brPrijava,
        r.ukupnoNatjecatelja
    ]);

    doc.autoTable({
        startY: 35,
        head: [['#', 'Klub / Prijavitelj', 'Email', 'Tip', 'Br. prijava', 'Ukupno natjecatelja']],
        body: rows,
        headStyles: { fillColor: [0, 43, 92], textColor: 255, fontStyle: 'bold', fontSize: 10 },
        bodyStyles: { fontSize: 9 },
        alternateRowStyles: { fillColor: [245, 248, 255] },
        styles: { cellPadding: 3 },
        columnStyles: {
            0: { cellWidth: 10 },
            4: { cellWidth: 25, halign: 'center' },
            5: { cellWidth: 35, halign: 'center' }
        },
        didDrawPage: (d) => {
            doc.setFontSize(8);
            doc.setTextColor(150);
            doc.text(`Stranica ${d.pageNumber}`, doc.internal.pageSize.width - 20, doc.internal.pageSize.height - 8);
        }
    });

    const y = doc.lastAutoTable.finalY + 8;
    doc.setFontSize(10);
    doc.setTextColor(0, 43, 92);
    doc.text(`Ukupno klubova: ${grupirano.length}  |  Ukupno prijava: ${ukupnoPrijava}  |  Ukupno natjecatelja: ${ukupnoNatjecatelja}`, 14, y);

    doc.save(`prijave_${naziv.replace(/[^a-zA-Z0-9]/g,'_')}_${danas.replace(/\./g,'')}.pdf`);
}

async function izvezTablePdf() {
    let naziv = currentFilter.natjecanje_id
        ? (document.getElementById('filterNatjecanje').options[document.getElementById('filterNatjecanje').selectedIndex]?.text?.split('(')[0]?.trim() || 'Sve prijave')
        : 'Sve prijave';
    const prijave = await dohvatiSvePrijaveZaNatjecanje(currentFilter.natjecanje_id);
    generirajPdfListaPrijava(prijave, naziv);
}

async function generiraiPdfPrijave(id) {
    const res = await fetch(`${API_URL}?id=${id}`, { credentials: 'same-origin' });
    const data = await res.json();
    if (data.status === 'success' && data.data) {
        const p = data.data;
        generirajPdfListaPrijava([p], p.natjecanje_naziv);
    }
}

// ============================================
// INIT
// ============================================
document.addEventListener('DOMContentLoaded', () => {
    ucitajPrijave();
    
    document.getElementById('prijavaModal').addEventListener('click', (e) => {
        if (e.target === e.currentTarget) zatvoriModal();
    });
    
    document.getElementById('pdfModal').addEventListener('click', (e) => {
        if (e.target === e.currentTarget) zatvoriPdfModal();
    });
    
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            zatvoriModal();
            zatvoriPdfModal();
        }
    });
    
    document.getElementById('searchInput').addEventListener('keypress', (e) => {
        if (e.key === 'Enter') pretrazi();
    });
    
    document.getElementById('filterNatjecanje').addEventListener('change', pretrazi);
    document.getElementById('filterStatus').addEventListener('change', pretrazi);
    document.getElementById('filterTip').addEventListener('change', pretrazi);
    document.getElementById('filterDatumOd').addEventListener('change', pretrazi);
    document.getElementById('filterDatumDo').addEventListener('change', pretrazi);
    document.getElementById('perPage').addEventListener('change', promijeniLimit);
});
</script>
</body>
</html>