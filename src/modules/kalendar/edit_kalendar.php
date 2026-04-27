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

$id          = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$natjecanje  = null;
$dokumenti   = [];

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM natjecanja WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $id]);
    $natjecanje = $stmt->fetch();
    if (!$natjecanje) {
        header('Location: kalendar.php');
        exit;
    }

    $dokStmt = $pdo->prepare("SELECT * FROM dokumenti_natjecanja WHERE natjecanje_id = :id LIMIT 1");
    $dokStmt->execute(['id' => $id]);
    $dokumenti = $dokStmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

function formatDate($date) {
    return $date ? date('Y-m-d', strtotime($date)) : '';
}

$docTypes = [
    'poziv'         => 'Poziv',
    'raspored'      => 'Raspored',
    'kvalifikacije' => 'Kvalifikacije',
    'eliminacije'   => 'Eliminacije',
    'ekipe'         => 'Ekipe',
];

// Dokumenti su u uploads/ na korijenu projekta: /hss-web/uploads/
$uploadDir = rtrim(realpath(__DIR__ . '/../../../uploads'), '/') . '/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$success      = isset($_GET['success']);
$error        = isset($_GET['error']);
$errorMessage = isset($_GET['message']) ? urldecode($_GET['message']) : '';
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $id ? 'Uredi natjecanje' : 'Dodaj natjecanje' ?> – Admin | HSS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*, *::before, *::after { box-sizing: border-box; }
body { margin:0; font-family:'Segoe UI',Arial,sans-serif; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); min-height:100vh; padding-bottom:40px; }

.mod-header { background:rgba(255,255,255,0.97); padding:14px 24px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 4px 16px rgba(0,0,0,0.1); border-bottom:3px solid #002B5C; flex-wrap:wrap; gap:12px; }
.mod-header-brand { display:flex; align-items:center; gap:14px; }
.mod-brand-icon { width:46px; height:46px; background:#002B5C; border-radius:10px; display:flex; align-items:center; justify-content:center; color:#ffd700; font-size:1.3rem; }
.mod-header-brand h1 { margin:0; font-size:1.2rem; color:#002B5C; font-weight:700; }
.mod-header-brand p  { margin:0; font-size:0.78rem; color:#64748b; }
.mod-header-actions { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.mod-user { font-size:0.85rem; color:#475569; font-weight:600; display:flex; align-items:center; gap:6px; }
.mod-user i { color:#ffd700; }

.btn { display:inline-flex; align-items:center; gap:7px; padding:8px 16px; border-radius:8px; font-weight:600; font-size:0.875rem; border:none; cursor:pointer; text-decoration:none; transition:all 0.2s; }
.btn-back    { background:#002B5C; color:white; }
.btn-back:hover { background:#ffd700; color:#002B5C; }
.btn-logout  { background:#fee2e2; color:#991b1b; }
.btn-logout:hover { background:#ef4444; color:white; }
.btn-save    { background:#16a34a; color:white; padding:10px 24px; }
.btn-save:hover { background:#15803d; transform:translateY(-1px); }
.btn-cancel  { background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; }
.btn-cancel:hover { background:#e2e8f0; }
.btn-danger  { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
.btn-danger:hover { background:#ef4444; color:white; }

.main-container { max-width:1100px; margin:24px auto; padding:0 20px; }

.alert { padding:13px 18px; border-radius:8px; margin-bottom:18px; display:flex; align-items:center; gap:10px; font-size:0.875rem; font-weight:500; }
.alert-ok  { background:#dcfce7; color:#166534; border-left:4px solid #16a34a; }
.alert-err { background:#fee2e2; color:#991b1b; border-left:4px solid #ef4444; }

.panel { background:rgba(255,255,255,0.97); border-radius:12px; overflow:hidden; box-shadow:0 8px 24px rgba(0,0,0,0.08); }
.panel-header { background:#f8fafc; padding:16px 22px; border-bottom:2px solid #ffd700; }
.panel-header h2 { margin:0; font-size:1.05rem; color:#002B5C; font-weight:700; display:flex; align-items:center; gap:8px; }
.panel-header h2 i { color:#ffd700; }
.panel-body { padding:28px; }

.form-section { margin-bottom:28px; padding-bottom:24px; border-bottom:1px solid #f1f5f9; }
.form-section:last-of-type { border-bottom:none; margin-bottom:0; }
.form-section-title { font-size:0.95rem; font-weight:700; color:#002B5C; margin-bottom:16px; display:flex; align-items:center; gap:8px; padding-bottom:8px; border-bottom:2px solid #ffd700; }
.form-section-title i { color:#ffd700; }

.form-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:16px; }
.fg { display:flex; flex-direction:column; gap:5px; }
.fg label { font-weight:600; font-size:0.85rem; color:#002B5C; }
.fg label.req::after { content:" *"; color:#dc2626; }
.fc { padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.875rem; color:#1e293b; background:white; transition:border-color 0.2s; font-family:inherit; width:100%; }
.fc:focus { outline:none; border-color:#002B5C; box-shadow:0 0 0 3px rgba(0,43,92,0.08); }

.chk-wrap { display:flex; align-items:center; gap:8px; font-size:0.875rem; color:#475569; margin-top:18px; }
.chk-wrap input { width:18px; height:18px; cursor:pointer; accent-color:#002B5C; }

/* DOKUMENTI */
.doc-item { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px; margin-top:8px; display:flex; align-items:center; gap:12px; }
.doc-icon { color:#dc2626; font-size:1.3rem; }
.doc-info { flex:1; }
.doc-name { font-size:0.85rem; font-weight:500; color:#002B5C; word-break:break-all; }
.doc-meta { font-size:0.78rem; color:#64748b; margin-top:2px; }
.doc-meta.ok  { color:#16a34a; }
.doc-meta.err { color:#dc2626; }
.doc-del { display:flex; align-items:center; gap:6px; font-size:0.82rem; color:#991b1b; white-space:nowrap; }
.doc-del input { width:16px; height:16px; }

.file-input { width:100%; padding:8px; border:2px dashed #e2e8f0; border-radius:8px; background:#f8fafc; cursor:pointer; transition:all 0.2s; font-size:0.875rem; }
.file-input:hover { border-color:#002B5C; background:#eff6ff; }
.file-hint { font-size:0.75rem; color:#94a3b8; margin-top:4px; }

.form-actions { display:flex; justify-content:flex-end; gap:10px; flex-wrap:wrap; margin-top:24px; padding-top:20px; border-top:1px solid #f1f5f9; }

.err-msg { font-size:0.8rem; color:#dc2626; margin-top:3px; display:flex; align-items:center; gap:4px; }

@media(max-width:768px) {
    .mod-header { flex-direction:column; padding:12px 16px; }
    .panel-body { padding:16px; }
    .form-grid { grid-template-columns:1fr; }
    .form-actions { flex-direction:column; }
    .btn { justify-content:center; }
}
</style>
</head>
<body>

<header class="mod-header">
    <div class="mod-header-brand">
        <div class="mod-brand-icon"><i class="fas fa-calendar-alt"></i></div>
        <div>
            <h1><?= $id ? 'Uredi natjecanje' : 'Dodaj natjecanje' ?></h1>
            <p>Kalendar natjecanja – HSS Admin</p>
        </div>
    </div>
    <div class="mod-header-actions">
        <span class="mod-user"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="kalendar.php" class="btn btn-back"><i class="fas fa-arrow-left"></i> Na popis</a>
        <a href="../../admin/dashboard.php" class="btn btn-back" style="background:#475569;"><i class="fas fa-home"></i> Dashboard</a>
        <button class="btn btn-logout" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Odjava</button>
    </div>
</header>

<div class="main-container">

    <?php if ($success): ?>
        <div class="alert alert-ok"><i class="fas fa-check-circle"></i> Natjecanje je uspješno spremljeno!</div>
    <?php endif; ?>
    <?php if ($error && $errorMessage): ?>
        <div class="alert alert-err"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errorMessage) ?></div>
    <?php endif; ?>

    <div class="panel">
        <div class="panel-header">
            <h2><i class="fas fa-<?= $id ? 'edit' : 'plus-circle' ?>"></i>
                <?= $id ? 'Uređivanje natjecanja' : 'Dodavanje novog natjecanja' ?>
                <?php if ($id && $natjecanje): ?>
                    <span style="background:#ffd700;color:#002B5C;padding:2px 10px;border-radius:20px;font-size:0.78rem;margin-left:8px;">
                        <?= htmlspecialchars($natjecanje['status'] ?? '') ?>
                    </span>
                <?php endif; ?>
            </h2>
        </div>

        <div class="panel-body">
            <form action="process_kalendar.php" method="POST" enctype="multipart/form-data" id="natjecanjeForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">

                <!-- OSNOVNI PODACI -->
                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-info-circle"></i> Osnovni podaci</div>
                    <div class="form-grid">
                        <div class="fg">
                            <label class="req">Naziv turnira</label>
                            <input type="text" name="naziv_turnira" class="fc" required
                                   value="<?= htmlspecialchars($natjecanje['naziv_turnira'] ?? '') ?>"
                                   placeholder="Naziv turnira">
                        </div>
                        <div class="fg">
                            <label class="req">Organizator</label>
                            <input type="text" name="organizator" class="fc" required
                                   value="<?= htmlspecialchars($natjecanje['organizator'] ?? '') ?>"
                                   placeholder="Ime organizatora">
                        </div>
                        <div class="fg">
                            <label>E-mail organizatora</label>
                            <input type="email" name="organizator_email" class="fc"
                                   value="<?= htmlspecialchars($natjecanje['organizator_email'] ?? '') ?>"
                                   placeholder="email@primjer.com">
                        </div>
                        <div class="fg">
                            <label class="req">Mjesto</label>
                            <input type="text" name="mjesto" class="fc" required
                                   value="<?= htmlspecialchars($natjecanje['mjesto'] ?? '') ?>"
                                   placeholder="Grad, dvorana">
                        </div>
                        <div class="fg">
                            <label>Disciplina / format</label>
                            <input type="text" name="format_natjecanja" class="fc"
                                   value="<?= htmlspecialchars($natjecanje['format_natjecanja'] ?? '') ?>"
                                   placeholder="Npr. Pojedinačno, Ekipno">
                        </div>
                    </div>
                </div>

                <!-- DATUMI -->
                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-calendar-day"></i> Vremenski okvir</div>
                    <div class="form-grid">
                        <div class="fg">
                            <label class="req">Datum početka</label>
                            <input type="date" name="datum_pocetka" class="fc" required
                                   value="<?= formatDate($natjecanje['datum_pocetka'] ?? '') ?>">
                        </div>
                        <div class="fg">
                            <label>Datum završetka</label>
                            <input type="date" name="datum_zavrsetka" class="fc"
                                   value="<?= formatDate($natjecanje['datum_zavrsetka'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <!-- STATUS -->
                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-cog"></i> Status i postavke</div>
                    <div class="form-grid">
                        <div class="fg">
                            <label>Status natjecanja</label>
                            <select name="status" class="fc">
                                <?php foreach ([
                                    'najavljeno'          => 'Najavljeno',
                                    'otvorene_prijave'    => 'Otvorene prijave',
                                    'zatvorene_prijave'   => 'Zatvorene prijave',
                                    'održano'             => 'Održano',
                                    'otkazano'            => 'Otkazano',
                                ] as $val => $lbl): ?>
                                    <option value="<?= $val ?>" <?= ($natjecanje['status'] ?? '') === $val ? 'selected' : '' ?>>
                                        <?= $lbl ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="fg">
                            <label class="chk-wrap" style="margin-top:22px;">
                                <input type="checkbox" name="vidljivo" value="1"
                                       <?= ($natjecanje['vidljivo'] ?? 0) ? 'checked' : '' ?>>
                                <i class="fas fa-eye" style="color:#ffd700;"></i> Vidljivo na javnoj stranici
                            </label>
                        </div>
                    </div>
                </div>

                <!-- DOKUMENTI -->
                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-file-pdf"></i> Dokumenti natjecanja</div>
                    <div class="form-grid">
                        <?php foreach ($docTypes as $field => $label): ?>
                            <div class="fg">
                                <label><?= $label ?></label>
                                <input type="file" name="dokumenti[<?= $field ?>]" class="file-input" accept=".pdf">
                                <div class="file-hint"><i class="fas fa-info-circle"></i> Samo PDF, max 10 MB</div>
                                <?php if (!empty($dokumenti[$field])): ?>
                                    <?php
                                    $filename   = basename($dokumenti[$field]);
                                    $filePath   = $uploadDir . $filename;
                                    $fileExists = $uploadDir && file_exists($filePath);
                                    ?>
                                    <div class="doc-item">
                                        <div class="doc-icon"><i class="fas fa-file-pdf"></i></div>
                                        <div class="doc-info">
                                            <div class="doc-name"><?= htmlspecialchars($filename) ?></div>
                                            <div class="doc-meta <?= $fileExists ? 'ok' : 'err' ?>">
                                                <?php if ($fileExists): ?>
                                                    <i class="fas fa-check-circle"></i>
                                                    <?= round(filesize($filePath) / 1024) ?> KB &middot;
                                                    <?= date('d.m.Y H:i', filemtime($filePath)) ?>
                                                <?php else: ?>
                                                    <i class="fas fa-exclamation-triangle"></i> Fajl nije pronađen
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <label class="doc-del">
                                            <input type="checkbox" name="delete_docs[]" value="<?= $field ?>">
                                            <i class="fas fa-trash"></i> Obriši
                                        </label>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- AKCIJE -->
                <div class="form-actions">
                    <a href="kalendar.php" class="btn btn-cancel"><i class="fas fa-times"></i> Odustani</a>
                    <?php if ($id): ?>
                        <button type="button" class="btn btn-danger" onclick="confirmDelete()">
                            <i class="fas fa-trash"></i> Obriši natjecanje
                        </button>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-save">
                        <i class="fas fa-<?= $id ? 'save' : 'plus' ?>"></i>
                        <?= $id ? 'Spremi promjene' : 'Dodaj natjecanje' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function confirmLogout() {
    if (confirm('Jeste li sigurni da se želite odjaviti?')) {
        window.location.href = '../../admin/logout.php';
    }
}

function confirmDelete() {
    if (confirm('Trajno obrisati ovo natjecanje? Ova radnja je nepovratna.')) {
        window.location.href = 'delete_kalendar.php?id=<?= $id ?>&csrf_token=<?= urlencode($_SESSION['csrf_token']) ?>';
    }
}

// File input - prikaži naziv
document.querySelectorAll('.file-input').forEach(function(input) {
    input.addEventListener('change', function() {
        if (this.files.length > 0) {
            var hint = this.nextElementSibling;
            if (hint) hint.innerHTML = '<i class="fas fa-check-circle" style="color:#16a34a;"></i> ' + this.files[0].name;
        }
    });
});
</script>
</body>
</html>