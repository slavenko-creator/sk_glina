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

$id            = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$natjecanje_id = isset($_GET['natjecanje_id']) ? (int)$_GET['natjecanje_id'] : 0;
$isEdit        = $id > 0;

// Ako je edit, dohvati zapis i iz njega izvuci natjecanje_id
if ($isEdit) {
    $stmtR = $pdo->prepare("SELECT * FROM natjecanja_rezultati WHERE id = :id");
    $stmtR->execute(['id' => $id]);
    $rec = $stmtR->fetch();
    if (!$rec) {
        header('Location: kalendar.php?year=' . date('Y'));
        exit;
    }
    $natjecanje_id = $rec['natjecanje_id'];
} else {
    $rec = [
        'ime' => '', 'prezime' => '', 'spol' => 'm',
        'stil' => '', 'kategorija' => '', 'klub' => '',
        'ukupan_rezultat' => '', 'plasman' => '',
    ];
}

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

// Flash errors
$errors = $_SESSION['form_errors'] ?? [];
$old    = $_SESSION['form_old'] ?? $rec;
unset($_SESSION['form_errors'], $_SESSION['form_old']);

$stilovi    = ['recurve','compound','barebow','longbow','traditional'];
$kategorije = ['U11','U13','U15','U18','U21','M','W','U50+'];
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $isEdit ? 'Uredi rezultat' : 'Novi rezultat' ?> – HSS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*, *::before, *::after { box-sizing: border-box; }
body { margin:0; font-family:'Segoe UI',Arial,sans-serif; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); min-height:100vh; padding-bottom:40px; }

.mod-header { background:rgba(255,255,255,0.97); padding:14px 24px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 4px 16px rgba(0,0,0,0.1); border-bottom:3px solid #002B5C; flex-wrap:wrap; gap:12px; }
.mod-header-brand { display:flex; align-items:center; gap:14px; }
.mod-brand-icon { width:46px; height:46px; background:#002B5C; border-radius:10px; display:flex; align-items:center; justify-content:center; color:#ffd700; font-size:1.3rem; }
.mod-header-brand h1 { margin:0; font-size:1.1rem; color:#002B5C; font-weight:700; }
.mod-header-brand p  { margin:0; font-size:0.78rem; color:#64748b; }
.mod-header-actions  { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.mod-user { font-size:0.85rem; color:#475569; font-weight:600; display:flex; align-items:center; gap:6px; }
.mod-user i { color:#ffd700; }

.btn { display:inline-flex; align-items:center; gap:7px; padding:8px 16px; border-radius:8px; font-weight:600; font-size:0.875rem; border:none; cursor:pointer; text-decoration:none; transition:all 0.2s; }
.btn-back   { background:#002B5C; color:white; }
.btn-back:hover { background:#ffd700; color:#002B5C; }
.btn-logout { background:#fee2e2; color:#991b1b; }
.btn-logout:hover { background:#ef4444; color:white; }
.btn-save   { background:#002B5C; color:white; font-size:0.95rem; padding:11px 28px; }
.btn-save:hover { background:#ffd700; color:#002B5C; }
.btn-cancel { background:#f1f5f9; color:#475569; }
.btn-cancel:hover { background:#e2e8f0; }

.main-container { max-width:780px; margin:24px auto; padding:0 20px; }

.breadcrumb { display:flex; align-items:center; gap:8px; font-size:0.82rem; color:#94a3b8; margin-bottom:16px; }
.breadcrumb a { color:#002B5C; text-decoration:none; font-weight:600; }
.breadcrumb a:hover { color:#ffd700; }
.breadcrumb i { font-size:0.7rem; }

.panel { background:rgba(255,255,255,0.97); border-radius:12px; overflow:hidden; box-shadow:0 8px 24px rgba(0,0,0,0.08); }
.panel-header { background:#f8fafc; padding:16px 22px; border-bottom:2px solid #ffd700; }
.panel-header h2 { margin:0; font-size:1.05rem; color:#002B5C; font-weight:700; display:flex; align-items:center; gap:8px; }
.panel-header h2 i { color:#ffd700; }
.panel-header p { margin:6px 0 0; font-size:0.82rem; color:#64748b; }
.panel-body { padding:28px; }

/* FORM */
.form-row { display:grid; gap:20px; grid-template-columns:1fr 1fr; margin-bottom:20px; }
.form-row.full { grid-template-columns:1fr; }
.form-row.three { grid-template-columns:1fr 1fr 1fr; }

.form-group { display:flex; flex-direction:column; gap:5px; }
.form-group label { font-size:0.78rem; font-weight:700; color:#002B5C; text-transform:uppercase; letter-spacing:0.4px; }
.form-group label .req { color:#dc2626; margin-left:2px; }
.form-group input,
.form-group select { padding:10px 12px; border:1.5px solid #cbd5e1; border-radius:8px; font-size:0.9rem; color:#1e293b; background:white; transition:border-color 0.2s; }
.form-group input:focus,
.form-group select:focus { outline:none; border-color:#002B5C; box-shadow:0 0 0 3px rgba(0,43,92,0.08); }
.form-group input.err,
.form-group select.err { border-color:#dc2626; }
.form-group .hint { font-size:0.75rem; color:#94a3b8; }
.form-group .err-msg { font-size:0.75rem; color:#dc2626; display:flex; align-items:center; gap:4px; }

/* SPOL TOGGLE */
.spol-group { display:flex; gap:10px; }
.spol-label { display:flex; align-items:center; gap:8px; padding:9px 18px; border:1.5px solid #cbd5e1; border-radius:8px; cursor:pointer; font-size:0.9rem; font-weight:600; color:#475569; transition:all 0.2s; flex:1; justify-content:center; }
.spol-label:hover { border-color:#002B5C; }
.spol-label input[type=radio] { display:none; }
.spol-label.active-m { border-color:#3b82f6; background:#eff6ff; color:#1e40af; }
.spol-label.active-z { border-color:#ec4899; background:#fdf2f8; color:#9d174d; }

/* DIVIDER */
.section-divider { display:flex; align-items:center; gap:12px; margin:24px 0 20px; }
.section-divider span { font-size:0.78rem; font-weight:700; color:#002B5C; text-transform:uppercase; letter-spacing:0.6px; white-space:nowrap; }
.section-divider::before, .section-divider::after { content:''; flex:1; height:1px; background:#e2e8f0; }

/* FORM ACTIONS */
.form-actions { display:flex; gap:12px; justify-content:flex-end; margin-top:28px; padding-top:20px; border-top:1px solid #f1f5f9; }

/* GLOBAL ERR */
.alert-err { background:#fee2e2; border:1px solid #fecaca; border-radius:8px; padding:12px 16px; margin-bottom:20px; color:#991b1b; font-size:0.875rem; display:flex; align-items:flex-start; gap:8px; }
.alert-err i { margin-top:2px; }

@media(max-width:600px) {
    .form-row { grid-template-columns:1fr; }
    .form-row.three { grid-template-columns:1fr 1fr; }
    .panel-body { padding:16px; }
}
</style>
</head>
<body>

<header class="mod-header">
    <div class="mod-header-brand">
        <div class="mod-brand-icon"><i class="fas fa-<?= $isEdit ? 'edit' : 'plus-circle' ?>"></i></div>
        <div>
            <h1><?= $isEdit ? 'Uredi rezultat' : 'Novi rezultat' ?></h1>
            <p><?= htmlspecialchars($natjecanje['naziv_turnira']) ?></p>
        </div>
    </div>
    <div class="mod-header-actions">
        <span class="mod-user"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="rezultati_kalendar.php?natjecanje_id=<?= $natjecanje_id ?>" class="btn btn-back"><i class="fas fa-arrow-left"></i> Rezultati</a>
        <button class="btn btn-logout" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Odjava</button>
    </div>
</header>

<div class="main-container">

    <div class="breadcrumb">
        <a href="kalendar.php?year=<?= date('Y', strtotime($natjecanje['datum_pocetka'])) ?>"><i class="fas fa-calendar-alt"></i> Kalendar</a>
        <i class="fas fa-chevron-right"></i>
        <a href="rezultati_kalendar.php?natjecanje_id=<?= $natjecanje_id ?>"><?= htmlspecialchars($natjecanje['naziv_turnira']) ?></a>
        <i class="fas fa-chevron-right"></i>
        <span><?= $isEdit ? 'Uredi' : 'Novi unos' ?></span>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2><i class="fas fa-medal"></i> <?= $isEdit ? 'Uređivanje rezultata' : 'Unos novog rezultata' ?></h2>
            <p>Natjecanje: <strong><?= htmlspecialchars($natjecanje['naziv_turnira']) ?></strong> — <?= date('d.m.Y', strtotime($natjecanje['datum_pocetka'])) ?></p>
        </div>
        <div class="panel-body">

            <?php if (!empty($errors)): ?>
                <div class="alert-err">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>Ispravite greške u formi prije pohrane.</div>
                </div>
            <?php endif; ?>

            <form method="POST" action="process_rezultat_kalendar.php" id="formRezultat">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="natjecanje_id" value="<?= $natjecanje_id ?>">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                <?php endif; ?>

                <!-- OSOBNI PODACI -->
                <div class="section-divider"><span><i class="fas fa-user"></i> Osobni podaci</span></div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Ime <span class="req">*</span></label>
                        <input type="text" name="ime" value="<?= htmlspecialchars($old['ime']) ?>"
                               class="<?= isset($errors['ime']) ? 'err' : '' ?>" placeholder="npr. Ivan" required maxlength="100">
                        <?php if (isset($errors['ime'])): ?><span class="err-msg"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($errors['ime']) ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Prezime <span class="req">*</span></label>
                        <input type="text" name="prezime" value="<?= htmlspecialchars($old['prezime']) ?>"
                               class="<?= isset($errors['prezime']) ? 'err' : '' ?>" placeholder="npr. Horvat" required maxlength="100">
                        <?php if (isset($errors['prezime'])): ?><span class="err-msg"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($errors['prezime']) ?></span><?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Spol <span class="req">*</span></label>
                        <div class="spol-group" id="spolGroup">
                            <label class="spol-label <?= ($old['spol'] ?? 'm') === 'm' ? 'active-m' : '' ?>" id="lbl-m">
                                <input type="radio" name="spol" value="m" <?= ($old['spol'] ?? 'm') === 'm' ? 'checked' : '' ?>>
                                <i class="fas fa-mars"></i> Muški
                            </label>
                            <label class="spol-label <?= ($old['spol'] ?? '') === 'ž' ? 'active-z' : '' ?>" id="lbl-z">
                                <input type="radio" name="spol" value="ž" <?= ($old['spol'] ?? '') === 'ž' ? 'checked' : '' ?>>
                                <i class="fas fa-venus"></i> Ženski
                            </label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Klub <span class="req">*</span></label>
                        <input type="text" name="klub" value="<?= htmlspecialchars($old['klub']) ?>"
                               class="<?= isset($errors['klub']) ? 'err' : '' ?>" placeholder="npr. AK Zagreb" required maxlength="150">
                        <?php if (isset($errors['klub'])): ?><span class="err-msg"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($errors['klub']) ?></span><?php endif; ?>
                    </div>
                </div>

                <!-- KATEGORIJA I STIL -->
                <div class="section-divider"><span><i class="fas fa-bullseye"></i> Kategorija i stil</span></div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Stil <span class="req">*</span></label>
                        <select name="stil" class="<?= isset($errors['stil']) ? 'err' : '' ?>" required>
                            <option value="">— odaberi stil —</option>
                            <?php foreach ($stilovi as $s): ?>
                                <option value="<?= $s ?>" <?= ($old['stil'] ?? '') === $s ? 'selected' : '' ?>>
                                    <?= ucfirst($s) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['stil'])): ?><span class="err-msg"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($errors['stil']) ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Kategorija <span class="req">*</span></label>
                        <select name="kategorija" class="<?= isset($errors['kategorija']) ? 'err' : '' ?>" required>
                            <option value="">— odaberi kategoriju —</option>
                            <?php foreach ($kategorije as $k): ?>
                                <option value="<?= $k ?>" <?= ($old['kategorija'] ?? '') === $k ? 'selected' : '' ?>><?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['kategorija'])): ?><span class="err-msg"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($errors['kategorija']) ?></span><?php endif; ?>
                    </div>
                </div>

                <!-- REZULTAT -->
                <div class="section-divider"><span><i class="fas fa-chart-bar"></i> Rezultat</span></div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Ukupan rezultat (bodovi)</label>
                        <input type="number" name="ukupan_rezultat" min="0" max="9999"
                               value="<?= htmlspecialchars($old['ukupan_rezultat'] ?? '') ?>"
                               class="<?= isset($errors['ukupan_rezultat']) ? 'err' : '' ?>"
                               placeholder="npr. 612">
                        <span class="hint">Ostavite prazno ako bodovi nisu poznati.</span>
                        <?php if (isset($errors['ukupan_rezultat'])): ?><span class="err-msg"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($errors['ukupan_rezultat']) ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Plasman (rank)</label>
                        <input type="number" name="plasman" min="1" max="9999"
                               value="<?= htmlspecialchars($old['plasman'] ?? '') ?>"
                               class="<?= isset($errors['plasman']) ? 'err' : '' ?>"
                               placeholder="npr. 1">
                        <span class="hint">Ostavite prazno ako plasman nije poznat.</span>
                        <?php if (isset($errors['plasman'])): ?><span class="err-msg"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($errors['plasman']) ?></span><?php endif; ?>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="rezultati_kalendar.php?natjecanje_id=<?= $natjecanje_id ?>" class="btn btn-cancel">
                        <i class="fas fa-times"></i> Odustani
                    </a>
                    <button type="submit" class="btn btn-save">
                        <i class="fas fa-save"></i> <?= $isEdit ? 'Spremi promjene' : 'Dodaj rezultat' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Spol toggle vizual
document.querySelectorAll('input[name="spol"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        document.getElementById('lbl-m').classList.remove('active-m');
        document.getElementById('lbl-z').classList.remove('active-z');
        if (this.value === 'm') document.getElementById('lbl-m').classList.add('active-m');
        else document.getElementById('lbl-z').classList.add('active-z');
    });
});

function confirmLogout() {
    if (confirm('Jeste li sigurni da se želite odjaviti?')) {
        window.location.href = '../../admin/logout.php';
    }
}
</script>
</body>
</html>