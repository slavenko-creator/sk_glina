<?php
session_start();
ini_set('display_errors', 0);
error_reporting(0);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['username'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config.php';

// ISPRAVNA PUTANJA ZA UPLOAD
// __DIR__ = /var/www/html/sk_glina/src/admin/clanovi
// idemo 3 razine gore: /var/www/html/sk_glina/
// pa u uploads/clanovi/
$uploadDir = '/var/www/html/sk_glina/uploads/clanovi/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Obrada forme za dodavanje/uređivanje
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF zaštita
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('CSRF token validation failed');
    }

    $action = $_POST['action'] ?? '';
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    $ime = trim($_POST['ime'] ?? '');
    $prezime = trim($_POST['prezime'] ?? '');
    $datum_rodjenja = !empty($_POST['datum_rodjenja']) ? $_POST['datum_rodjenja'] : null;
    $spol = $_POST['spol'] ?? null;
    $informacije = trim($_POST['informacije'] ?? '');
    $biografija = trim($_POST['biografija'] ?? '');
    $sort_order = isset($_POST['sort_order']) ? (int)$_POST['sort_order'] : 0;
    $aktivan = isset($_POST['aktivan']) ? 1 : 0;

    // Obrada uploada fotografije
    $fotografija = $_POST['existing_fotografija'] ?? null;
    if (isset($_FILES['fotografija']) && $_FILES['fotografija']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['fotografija']['tmp_name'];
        $originalName = basename($_FILES['fotografija']['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($extension, $allowedExtensions)) {
            $newFileName = uniqid('clan_') . '_' . time() . '.' . $extension;
            $destination = $uploadDir . $newFileName;
            
            if (move_uploaded_file($tmpName, $destination)) {
                // Briši staru fotografiju ako postoji
                if ($action === 'edit' && $fotografija && file_exists($uploadDir . $fotografija)) {
                    @unlink($uploadDir . $fotografija);
                }
                $fotografija = $newFileName;
            }
        }
    }

    try {
        if ($action === 'add') {
            $stmt = $pdo->prepare("
                INSERT INTO clanovi (ime, prezime, datum_rodjenja, spol, fotografija, informacije, biografija, sort_order, aktivan) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$ime, $prezime, $datum_rodjenja, $spol, $fotografija, $informacije, $biografija, $sort_order, $aktivan]);
            $message = ['type' => 'success', 'text' => 'Član uspješno dodan!'];
        } elseif ($action === 'edit' && $id > 0) {
            $stmt = $pdo->prepare("
                UPDATE clanovi SET 
                    ime = ?, prezime = ?, datum_rodjenja = ?, spol = ?, 
                    fotografija = ?, informacije = ?, biografija = ?, 
                    sort_order = ?, aktivan = ?
                WHERE id = ?
            ");
            $stmt->execute([$ime, $prezime, $datum_rodjenja, $spol, $fotografija, $informacije, $biografija, $sort_order, $aktivan, $id]);
            $message = ['type' => 'success', 'text' => 'Član uspješno ažuriran!'];
        } elseif ($action === 'delete' && $id > 0) {
            // Prvo dohvati fotografiju za brisanje
            $stmt = $pdo->prepare("SELECT fotografija FROM clanovi WHERE id = ?");
            $stmt->execute([$id]);
            $clan = $stmt->fetch();
            
            if ($clan && $clan['fotografija']) {
                @unlink($uploadDir . $clan['fotografija']);
            }
            
            $stmt = $pdo->prepare("DELETE FROM clanovi WHERE id = ?");
            $stmt->execute([$id]);
            $message = ['type' => 'success', 'text' => 'Član uspješno obrisan!'];
        }
    } catch (Exception $e) {
        $message = ['type' => 'error', 'text' => 'Greška: ' . $e->getMessage()];
    }
}

// Dohvati sve članove za prikaz
$clanovi = [];
try {
    $stmt = $pdo->query("SELECT * FROM clanovi ORDER BY sort_order ASC, prezime ASC, ime ASC");
    $clanovi = $stmt->fetchAll();
} catch (Exception $e) {
    $error = 'Greška pri dohvatu članova: ' . $e->getMessage();
}

// Dohvati pojedinog člana za uređivanje
$editClan = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM clanovi WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editClan = $stmt->fetch();
}

// Definiraj URL za slike
$baseUrl = '/uploads/clanovi/';
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upravljanje članovima – Admin Panel</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*, *::before, *::after { box-sizing: border-box; }
body { margin:0; font-family:'Segoe UI',Arial,sans-serif; background:#f4f7fc; min-height:100vh; }
.admin-container { max-width:1400px; margin:0 auto; padding:24px 20px; }
.admin-header { background:linear-gradient(135deg,#1e3c2c 0%,#2d5a3b 100%); border-radius:12px; padding:20px 28px; margin-bottom:28px; display:flex; justify-content:space-between; align-items:center; color:white; box-shadow:0 4px 15px rgba(0,0,0,0.1); }
.admin-header h1 { margin:0; font-size:1.8rem; display:flex; align-items:center; gap:12px; }
.admin-header h1 i { color:#c5a03b; }
.back-btn { background:rgba(255,255,255,0.15); color:white; padding:10px 20px; border-radius:8px; text-decoration:none; display:flex; align-items:center; gap:8px; transition:all 0.2s; border:1px solid rgba(255,255,255,0.3); }
.back-btn:hover { background:rgba(255,255,255,0.25); transform:translateY(-2px); }
.message { padding:14px 20px; border-radius:8px; margin-bottom:24px; display:flex; align-items:center; gap:12px; }
.message.success { background:#d1fae5; color:#065f46; border-left:4px solid #059669; }
.message.error { background:#fee2e2; color:#991b1b; border-left:4px solid #dc2626; }
.panel { background:white; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.05); margin-bottom:28px; overflow:hidden; }
.panel-header { padding:18px 24px; background:#fafbfc; border-bottom:2px solid #e5e7eb; display:flex; align-items:center; gap:12px; }
.panel-header h2 { margin:0; font-size:1.2rem; color:#1e3c2c; }
.panel-header i { color:#c5a03b; font-size:1.3rem; }
.panel-body { padding:24px; }
.form-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:20px; }
.form-group { margin-bottom:0; }
.form-group.full-width { grid-column:1/-1; }
.form-group label { display:block; margin-bottom:6px; font-weight:600; color:#374151; font-size:0.9rem; }
.form-group input, .form-group select, .form-group textarea { width:100%; padding:10px 14px; border:2px solid #e5e7eb; border-radius:8px; font-size:0.95rem; transition:border 0.2s; font-family:inherit; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline:none; border-color:#c5a03b; }
.form-group textarea { resize:vertical; min-height:100px; }
.current-image { margin-top:10px; display:flex; align-items:center; gap:12px; }
.current-image img { max-width:120px; max-height:120px; border-radius:8px; border:2px solid #e5e7eb; object-fit:cover; }
.checkbox-group { display:flex; align-items:center; gap:10px; padding:10px 0; }
.checkbox-group input { width:auto; margin:0; }
.checkbox-group label { margin:0; font-weight:normal; cursor:pointer; }
.btn-group { display:flex; gap:12px; margin-top:24px; padding-top:20px; border-top:1px solid #e5e7eb; }
.btn { padding:11px 24px; border:none; border-radius:8px; font-weight:600; font-size:0.95rem; cursor:pointer; display:inline-flex; align-items:center; gap:8px; transition:all 0.2s; }
.btn-primary { background:#1e3c2c; color:white; }
.btn-primary:hover { background:#2d5a3b; transform:translateY(-2px); box-shadow:0 4px 12px rgba(30,60,44,0.3); }
.btn-secondary { background:#f3f4f6; color:#374151; }
.btn-secondary:hover { background:#e5e7eb; }
.btn-danger { background:#dc2626; color:white; }
.btn-danger:hover { background:#b91c1c; }
.clanovi-table { width:100%; border-collapse:collapse; }
.clanovi-table th { text-align:left; padding:14px 16px; background:#f9fafb; color:#4b5563; font-weight:600; font-size:0.85rem; text-transform:uppercase; letter-spacing:0.5px; border-bottom:2px solid #e5e7eb; }
.clanovi-table td { padding:16px; border-bottom:1px solid #e5e7eb; vertical-align:middle; }
.clanovi-table tr:hover { background:#fafbfc; }
.clan-photo { width:50px; height:50px; border-radius:50%; object-fit:cover; background:#e5e7eb; }
.status-badge { padding:4px 10px; border-radius:20px; font-size:0.8rem; font-weight:600; display:inline-block; }
.status-badge.active { background:#d1fae5; color:#065f46; }
.status-badge.inactive { background:#f3f4f6; color:#6b7280; }
.action-btns { display:flex; gap:8px; }
.action-btn { width:36px; height:36px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; text-decoration:none; transition:all 0.2s; border:none; cursor:pointer; font-size:0.9rem; }
.action-btn.edit { background:#3b82f6; color:white; }
.action-btn.edit:hover { background:#2563eb; transform:scale(1.05); }
.action-btn.delete { background:#ef4444; color:white; }
.action-btn.delete:hover { background:#dc2626; transform:scale(1.05); }
.empty-state { text-align:center; padding:48px 24px; color:#9ca3af; }
.empty-state i { font-size:3rem; margin-bottom:16px; opacity:0.5; }
@media(max-width:768px) {
    .form-grid { grid-template-columns:1fr; }
    .admin-header { flex-direction:column; gap:16px; text-align:center; }
    .clanovi-table { display:block; overflow-x:auto; }
}
</style>
</head>
<body>
<div class="admin-container">
    
    <div class="admin-header">
        <h1><i class="fas fa-users"></i> Upravljanje članovima</h1>
        <a href="../dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <?php if (isset($message)): ?>
    <div class="message <?= $message['type'] ?>">
        <i class="fas fa-<?= $message['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message['text']) ?>
    </div>
    <?php endif; ?>

    <!-- Forma za dodavanje/uređivanje -->
    <div class="panel">
        <div class="panel-header">
            <i class="fas fa-<?= $editClan ? 'user-edit' : 'user-plus' ?>"></i>
            <h2><?= $editClan ? 'Uredi člana: ' . htmlspecialchars($editClan['ime'] . ' ' . $editClan['prezime']) : 'Dodaj novog člana' ?></h2>
        </div>
        <div class="panel-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="action" value="<?= $editClan ? 'edit' : 'add' ?>">
                <?php if ($editClan): ?>
                <input type="hidden" name="id" value="<?= $editClan['id'] ?>">
                <input type="hidden" name="existing_fotografija" value="<?= htmlspecialchars($editClan['fotografija'] ?? '') ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Ime *</label>
                        <input type="text" name="ime" value="<?= htmlspecialchars($editClan['ime'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Prezime *</label>
                        <input type="text" name="prezime" value="<?= htmlspecialchars($editClan['prezime'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Datum rođenja</label>
                        <input type="date" name="datum_rodjenja" value="<?= htmlspecialchars($editClan['datum_rodjenja'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-venus-mars"></i> Spol</label>
                        <select name="spol">
                            <option value="">-- Odaberi --</option>
                            <option value="M" <?= isset($editClan['spol']) && $editClan['spol'] === 'M' ? 'selected' : '' ?>>Muški</option>
                            <option value="Ž" <?= isset($editClan['spol']) && $editClan['spol'] === 'Ž' ? 'selected' : '' ?>>Ženski</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-sort"></i> Redoslijed</label>
                        <input type="number" name="sort_order" value="<?= $editClan['sort_order'] ?? 0 ?>" min="0">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-camera"></i> Fotografija</label>
                        <input type="file" name="fotografija" accept="image/jpeg,image/png,image/gif,image/webp">
                        <?php if ($editClan && !empty($editClan['fotografija'])): ?>
                        <div class="current-image">
                            <img src="<?= $baseUrl . htmlspecialchars($editClan['fotografija']) ?>" alt="Trenutna fotografija">
                            <span style="color:#6b7280; font-size:0.85rem;">Odaberi novu za zamjenu</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group full-width">
                        <label><i class="fas fa-info-circle"></i> Kratke informacije</label>
                        <textarea name="informacije" rows="2"><?= htmlspecialchars($editClan['informacije'] ?? '') ?></textarea>
                        <small style="color:#6b7280;">Kratki opis, zanimanje, disciplina ili pozicija u klubu</small>
                    </div>
                    <div class="form-group full-width">
                        <label><i class="fas fa-book"></i> Biografija</label>
                        <textarea name="biografija" rows="5"><?= htmlspecialchars($editClan['biografija'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group full-width">
                        <div class="checkbox-group">
                            <input type="checkbox" name="aktivan" id="aktivan" value="1" <?= !isset($editClan) || ($editClan['aktivan'] ?? 1) ? 'checked' : '' ?>>
                            <label for="aktivan"><i class="fas fa-check-circle"></i> Član je aktivan i vidljiv na stranici</label>
                        </div>
                    </div>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-<?= $editClan ? 'save' : 'plus-circle' ?>"></i>
                        <?= $editClan ? 'Spremi promjene' : 'Dodaj člana' ?>
                    </button>
                    <?php if ($editClan): ?>
                    <a href="clanovi.php" class="btn btn-secondary"><i class="fas fa-times"></i> Odustani</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista članova -->
    <div class="panel">
        <div class="panel-header">
            <i class="fas fa-list"></i>
            <h2>Popis članova (<?= count($clanovi) ?>)</h2>
        </div>
        <div class="panel-body" style="padding:0;">
            <?php if (empty($clanovi)): ?>
            <div class="empty-state">
                <i class="fas fa-users-slash"></i>
                <p>Nema dodanih članova. Dodajte prvog člana putem forme iznad.</p>
            </div>
            <?php else: ?>
            <table class="clanovi-table">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Ime i prezime</th>
                        <th>Datum rođenja</th>
                        <th>Spol</th>
                        <th>Informacije</th>
                        <th>Status</th>
                        <th>Red.</th>
                        <th style="text-align:center;">Akcije</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clanovi as $clan): ?>
                    <tr>
                        <td>
                            <?php if (!empty($clan['fotografija'])): ?>
                            <img src="<?= $baseUrl . htmlspecialchars($clan['fotografija']) ?>" alt="<?= htmlspecialchars($clan['ime']) ?>" class="clan-photo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div style="width:50px;height:50px;border-radius:50%;background:#e5e7eb;display:none;align-items:center;justify-content:center;color:#9ca3af;">
                                <i class="fas fa-user"></i>
                            </div>
                            <?php else: ?>
                            <div style="width:50px;height:50px;border-radius:50%;background:#e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;">
                                <i class="fas fa-user"></i>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= htmlspecialchars($clan['ime'] . ' ' . $clan['prezime']) ?></strong></td>
                        <td><?= $clan['datum_rodjenja'] ? date('d.m.Y', strtotime($clan['datum_rodjenja'])) : '-' ?></td>
                        <td><?= $clan['spol'] === 'M' ? 'Muški' : ($clan['spol'] === 'Ž' ? 'Ženski' : '-') ?></td>
                        <td style="max-width:200px;">
                            <span style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                <?= htmlspecialchars(mb_substr($clan['informacije'] ?? '', 0, 40)) ?><?= mb_strlen($clan['informacije'] ?? '') > 40 ? '...' : '' ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge <?= $clan['aktivan'] ? 'active' : 'inactive' ?>">
                                <?= $clan['aktivan'] ? 'Aktivan' : 'Neaktivan' ?>
                            </span>
                        </td>
                        <td><?= $clan['sort_order'] ?></td>
                        <td style="text-align:center;">
                            <div class="action-btns" style="justify-content:center;">
                                <a href="?edit=<?= $clan['id'] ?>" class="action-btn edit" title="Uredi">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Jeste li sigurni da želite obrisati člana <?= htmlspecialchars($clan['ime'] . ' ' . $clan['prezime']) ?>?');">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $clan['id'] ?>">
                                    <button type="submit" class="action-btn delete" title="Obriši">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

</div>
</body>
</html>