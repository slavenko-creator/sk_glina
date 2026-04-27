<?php
session_start();
ini_set('display_errors', 0);
error_reporting(0);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config.php';

// Dohvati 2FA status za trenutnog korisnika
$twofaStatus = false;
try {
    $stmt = $pdo->prepare("SELECT twofa_enabled FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    $twofaStatus = $user && $user['twofa_enabled'] == 1;
} catch (Exception $e) {
    error_log('Dashboard 2FA status error: ' . $e->getMessage());
}

$stats = [];
try {
    $stats['vijesti']    = $pdo->query("SELECT COUNT(*) FROM news WHERE status='published'")->fetchColumn();
    $stats['natjecanja'] = $pdo->query("SELECT COUNT(*) FROM natjecanja WHERE vidljivo=1")->fetchColumn();
    $stats['sponzori']   = $pdo->query("SELECT COUNT(*) FROM sponzori")->fetchColumn();
    $stats['prijave']    = $pdo->query("SELECT COUNT(*) FROM prijave_natjecanja")->fetchColumn();
} catch (Exception $e) {
    error_log('dashboard.php stats: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard – SK GLINA</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*, *::before, *::after { box-sizing: border-box; }
body { margin:0; font-family:'Segoe UI',Arial,sans-serif; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); min-height:100vh; }
.dash-container { max-width:1300px; margin:0 auto; padding:24px 20px 40px; }
.dash-welcome { text-align:center; color:white; margin-bottom:28px; }
.dash-welcome h1 { font-size:2rem; margin:0 0 6px; text-shadow:1px 1px 4px rgba(0,0,0,0.2); }
.dash-welcome p { margin:0; opacity:0.9; font-size:1rem; }
.dash-header { background:rgba(255,255,255,0.97); border-radius:12px; padding:16px 24px; margin-bottom:28px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 8px 24px rgba(0,0,0,0.1); border-top:4px solid #002B5C; }
.dash-header h1 { margin:0; font-size:1.4rem; color:#002B5C; display:flex; align-items:center; gap:10px; }
.dash-header h1 i { color:#ffd700; }
.dash-header-right { display:flex; align-items:center; gap:14px; flex-wrap:wrap; }
.dash-user { font-size:0.875rem; color:#64748b; display:flex; align-items:center; gap:6px; }
.dash-user i { color:#ffd700; }
.btn { padding:9px 18px; border:none; border-radius:8px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:7px; font-size:0.875rem; transition:all 0.2s; text-decoration:none; }
.btn-logout { background:#fee2e2; color:#991b1b; }
.btn-logout:hover { background:#ef4444; color:white; }
.btn-2fa { background: <?= $twofaStatus ? '#22c55e' : '#ffd700' ?>; color: <?= $twofaStatus ? 'white' : '#002B5C' ?>; }
.btn-2fa:hover { background: <?= $twofaStatus ? '#16a34a' : '#e6c200' ?>; transform:translateY(-2px); }
.dash-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:20px; margin-bottom:24px; }
.dash-card { background:rgba(255,255,255,0.97); border-radius:12px; overflow:hidden; box-shadow:0 8px 20px rgba(0,0,0,0.07); transition:all 0.3s; border-top:4px solid var(--clr); }
.dash-card:hover { transform:translateY(-4px); box-shadow:0 14px 30px rgba(0,0,0,0.12); }
.dash-card-header { padding:18px 20px 10px; display:flex; align-items:center; gap:10px; }
.dash-card-header h2 { margin:0; font-size:1rem; color:#002B5C; font-weight:700; }
.dash-card-header i { color:var(--clr); font-size:1.2rem; }
.dash-stat { font-size:2.2rem; font-weight:700; color:var(--clr); text-align:center; padding:6px 0 12px; }
.dash-card-body { padding:0 20px 14px; color:#64748b; font-size:0.875rem; line-height:1.5; }
.dash-card-links { padding:12px 20px 18px; display:flex; flex-wrap:wrap; gap:8px; border-top:1px solid #f1f5f9; }
.dash-link { flex:1; min-width:110px; padding:8px 14px; background:var(--clr); color:white; border-radius:6px; text-decoration:none; font-weight:600; font-size:0.82rem; display:flex; align-items:center; justify-content:center; gap:6px; transition:all 0.2s; cursor:pointer; border:none; }
.dash-link:hover { filter:brightness(1.15); transform:translateY(-2px); }
.clr-blue   { --clr: #3b82f6; }
.clr-green  { --clr: #16a34a; }
.clr-yellow { --clr: #d97706; }
.clr-red    { --clr: #dc2626; }
.clr-purple { --clr: #7c3aed; }
.clr-teal   { --clr: #0891b2; }
.clr-gold   { --clr: #ffd700; }
.dash-panel { background:rgba(255,255,255,0.97); border-radius:12px; padding:22px 24px; box-shadow:0 8px 20px rgba(0,0,0,0.07); margin-bottom:20px; }
.dash-panel h2 { margin:0 0 16px; color:#002B5C; font-size:1rem; font-weight:700; display:flex; align-items:center; gap:8px; }
.dash-panel h2 i { color:#ffd700; }
.quick-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(180px,1fr)); gap:12px; }
.quick-btn { padding:13px 16px; background:white; border:2px solid #e2e8f0; color:#002B5C; border-radius:8px; font-weight:600; font-size:0.875rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; transition:all 0.2s; text-decoration:none; }
.quick-btn:hover { background:#002B5C; color:white; border-color:#002B5C; transform:translateY(-2px); }
.quick-btn i { color:#ffd700; }
.activity-list { list-style:none; padding:0; margin:0; }
.activity-item { display:flex; align-items:center; gap:14px; padding:12px 0; border-bottom:1px solid #f1f5f9; }
.activity-item:last-child { border-bottom:none; }
.activity-icon { width:38px; height:38px; border-radius:50%; background:#002B5C; color:#ffd700; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.activity-title { font-weight:600; color:#002B5C; font-size:0.875rem; margin-bottom:2px; }
.activity-time { font-size:0.78rem; color:#94a3b8; }
.dash-footer { text-align:center; color:rgba(255,255,255,0.75); font-size:0.82rem; margin-top:30px; }
.tooltip {
    position: relative;
    display: inline-block;
}
.tooltip .tooltiptext {
    visibility: hidden;
    width: 200px;
    background-color: #002B5C;
    color: #fff;
    text-align: center;
    border-radius: 6px;
    padding: 5px;
    position: absolute;
    z-index: 1;
    bottom: 125%;
    left: 50%;
    margin-left: -100px;
    opacity: 0;
    transition: opacity 0.3s;
    font-size: 0.8rem;
}
.tooltip:hover .tooltiptext {
    visibility: visible;
    opacity: 1;
}
@media(max-width:768px) {
    .dash-header { flex-direction:column; gap:12px; padding:14px 16px; }
    .dash-header-right { flex-wrap:wrap; justify-content:center; }
    .dash-grid { grid-template-columns:1fr; }
    .quick-grid { grid-template-columns:1fr 1fr; }
}
</style>
</head>
<body>
<div class="dash-container">

    <div class="dash-welcome">
        <h1><i class="fas fa-bullseye"></i> Dobrodošli, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>
        <p>Upravljajte sadržajem streličarskog kluba Glina</p>
    </div>

    <header class="dash-header">
        <h1><i class="fas fa-cogs"></i> Admin Dashboard</h1>
        <div class="dash-header-right">
            <!-- 2FA STATUS I LINK -->
            <?php if ($twofaStatus): ?>
                <span class="tooltip">
                    <span class="dash-user" style="color: #22c55e;">
                        <i class="fas fa-shield-halved"></i> 2FA aktivno
                    </span>
                    <span class="tooltiptext">Dvofaktorska autentifikacija je uključena</span>
                </span>
            <?php else: ?>
                <a href="2fa_setup.php" class="btn btn-2fa">
                    <i class="fas fa-shield-halved"></i> Uključi 2FA
                </a>
            <?php endif; ?>
            
            <span class="dash-user"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
            <span class="dash-user"><i class="far fa-clock"></i> <?= date('d.m.Y H:i') ?></span>
            <button class="btn btn-logout" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt"></i> Odjava
            </button>
        </div>
    </header>

    <div class="dash-grid">

        <!-- 1. O SAVEZU -->
        <div class="dash-card clr-purple">
            <div class="dash-card-header"><i class="fas fa-info-circle"></i><h2>O klubu</h2></div>
            <div class="dash-card-body">Tijela kluba, misija, vizija, kontakt.</div>
            <div class="dash-card-links">
                <a href="../modules/o_savezu.php" class="dash-link"><i class="fas fa-edit"></i> Uredi</a>
            </div>
        </div>

        <!-- 2. VIJESTI -->
        <div class="dash-card clr-green">
            <div class="dash-card-header"><i class="fas fa-newspaper"></i><h2>Vijesti</h2></div>
            <div class="dash-stat"><?= (int)($stats['vijesti'] ?? 0) ?></div>
            <div class="dash-card-body">Objavljene vijesti, članci i obavijesti.</div>
            <div class="dash-card-links">
                <a href="../modules/vijesti.php" class="dash-link"><i class="fas fa-plus"></i> Nova vijest</a>
                <a href="../modules/vijesti.php?action=list" class="dash-link"><i class="fas fa-list"></i> Pregled</a>
            </div>
        </div>

        <!-- 3. KALENDAR -->
        <div class="dash-card clr-yellow">
            <div class="dash-card-header"><i class="fas fa-calendar-alt"></i><h2>Kalendar</h2></div>
            <div class="dash-stat"><?= (int)($stats['natjecanja'] ?? 0) ?></div>
            <div class="dash-card-body">Natjecanja — dodavanje, uređivanje, status.</div>
            <div class="dash-card-links">
                <a href="../modules/kalendar/kalendar.php" class="dash-link"><i class="fas fa-trophy"></i> Kalendar</a>
            </div>
        </div>

        <!-- 5. REPREZENTACIJA -->
        <div class="dash-card clr-purple">
            <div class="dash-card-header"><i class="fas fa-flag"></i><h2>Članovi kluba</h2></div>
            <div class="dash-card-body">Reprezentativni timovi i rezultati.</div>
            <div class="dash-card-links">
                <a href="../modules/reprezentacija/index.php" class="dash-link"><i class="fas fa-user"></i> Upravljanje</a>
            </div>
        </div>

        <!-- 8. GALERIJA -->
        <div class="dash-card clr-blue">
            <div class="dash-card-header"><i class="fas fa-images"></i><h2>Galerija</h2></div>
            <div class="dash-card-body">Fotografije, albumi i multimedijalni sadržaj.</div>
            <div class="dash-card-links">
                <a href="../modules/galerija/galerija.php" class="dash-link"><i class="fas fa-upload"></i> Galerija</a>
            </div>
        </div>

        <!-- 9. INFO -->
        <div class="dash-card clr-teal">
            <div class="dash-card-header"><i class="fas fa-bullhorn"></i><h2>Info – oglasna ploča</h2></div>
            <div class="dash-card-body">Obavijesti, rokovi i informacije kluba.</div>
            <div class="dash-card-links">
                <a href="info/info.php" class="dash-link"><i class="fas fa-edit"></i> Upravljanje</a>
            </div>
        </div>

        <!-- 12. SPONZORI -->
        <div class="dash-card clr-yellow">
            <div class="dash-card-header"><i class="fas fa-handshake"></i><h2>Sponzori</h2></div>
            <div class="dash-stat"><?= (int)($stats['sponzori'] ?? 0) ?></div>
            <div class="dash-card-body">Sponzori i partneri kluba.</div>
            <div class="dash-card-links">
                <a href="sponzori.php" class="dash-link"><i class="fas fa-edit"></i> Upravljanje</a>
            </div>
        </div>

        <!-- 13. PRIJAVE -->
        <div class="dash-card clr-red">
            <div class="dash-card-header"><i class="fas fa-file-signature"></i><h2>Prijave</h2></div>
            <div class="dash-stat"><?= (int)($stats['prijave'] ?? 0) ?></div>
            <div class="dash-card-body">Prijave na natjecanja.</div>
            <div class="dash-card-links">
                <a href="prijavae.php" class="dash-link"><i class="fas fa-inbox"></i> Pregled prijava</a>
            </div>
        </div>

        <!-- HERO -->
        <div class="dash-card clr-blue">
            <div class="dash-card-header"><i class="fas fa-image"></i><h2>Hero slika</h2></div>
            <div class="dash-card-body">Naslovnica — upload i zamjena hero slike.</div>
            <div class="dash-card-links">
                <a href="hero.php" class="dash-link"><i class="fas fa-upload"></i> Upload</a>
            </div>
        </div>

        <!-- BACKUP -->
        <div class="dash-card clr-teal">
            <div class="dash-card-header"><i class="fas fa-database"></i><h2>Backup</h2></div>
            <div class="dash-card-body">Sigurnosno kopiranje baze podataka.</div>
            <div class="dash-card-links">
                <a href="../modules/backup.php" class="dash-link"><i class="fas fa-save"></i> Kreiraj backup</a>
            </div>
        </div>

    </div>

    <!-- BRZE AKCIJE -->
    <div class="dash-panel">
        <h2><i class="fas fa-bolt"></i> Brze akcije</h2>
        <div class="quick-grid">
            <a href="../modules/vijesti.php" class="quick-btn"><i class="fas fa-plus"></i> Nova vijest</a>
            <a href="../modules/kalendar/kalendar.php" class="quick-btn"><i class="fas fa-calendar-plus"></i> Novo natjecanje</a>
            <a href="https:manager.archery.hr" target="_blank" class="quick-btn"><i class="fas fa-cogs"></i> HSS Manager</a>
            <?php if (!$twofaStatus): ?>
                <a href="2fa_setup.php" class="quick-btn" style="background: #ffd700; color: #002B5C;">
                    <i class="fas fa-shield-halved"></i> Uključi 2FA
                </a>
            <?php endif; ?>
            <button class="quick-btn" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Odjava</button>
        </div>
    </div>

    <!-- NEDAVNE AKTIVNOSTI -->
    <div class="dash-panel">
        <h2><i class="fas fa-history"></i> Nedavne aktivnosti</h2>
        <ul class="activity-list">
            <li class="activity-item">
                <div class="activity-icon"><i class="fas fa-user-check"></i></div>
                <div>
                    <div class="activity-title">Uspješna prijava u sustav</div>
                    <div class="activity-time"><?= date('d.m.Y H:i') ?></div>
                </div>
            </li>
            <li class="activity-item">
                <div class="activity-icon"><i class="fas fa-chart-line"></i></div>
                <div>
                    <div class="activity-title">Statistike ažurirane</div>
                    <div class="activity-time">
                        <?= (int)($stats['vijesti'] ?? 0) ?> vijesti ·
                        <?= (int)($stats['natjecanja'] ?? 0) ?> natjecanja ·
                        <?= (int)($stats['prijave'] ?? 0) ?> prijava
                    </div>
                </div>
            </li>
            <li class="activity-item">
                <div class="activity-icon"><i class="fas fa-shield-alt"></i></div>
                <div>
                    <div class="activity-title">CSRF zaštita aktivna</div>
                    <div class="activity-time">Token generiran za ovu sesiju</div>
                </div>
            </li>
            <?php if ($twofaStatus): ?>
            <li class="activity-item">
                <div class="activity-icon"><i class="fas fa-shield-halved"></i></div>
                <div>
                    <div class="activity-title">2FA zaštita aktivna</div>
                    <div class="activity-time">Dvofaktorska autentifikacija uključena</div>
                </div>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <footer class="dash-footer">
        Streličarski klub Glina &copy; <?= date('Y') ?> &nbsp;|&nbsp; Admin Dashboard
    </footer>

</div>

<script>
function confirmLogout() {
    if (confirm('Jeste li sigurni da se želite odjaviti?')) {
        window.location.href = 'logout.php';
    }
}
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'q') { e.preventDefault(); confirmLogout(); }
});
</script>
</body>
</html>