<?php
// ============================================
// ADMIN PANEL: /src/admin/sponzori.php
// ============================================

session_start();
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../admin/login.php");
    exit;
}

if (!isset($pdo)) {
    die("Greška pri spajanju na bazu - PDO nije definiran");
}

// ============================================
// PUTANJE
// ============================================

// Fizička putanja za upload
$upload_dir = __DIR__ . '/../../uploads/logos/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Sprema relativnu putanju bez vodećeg / → "uploads/logos/filename.png"
function getWebPath($filename) {
    return 'uploads/logos/' . $filename;
}

// Za prikaz u admin HTML-u: admin je 2 razine duboko (/src/admin/)
// pa prefiks "../../" dovodi do roota projekta
function adminImgUrl($path) {
    if (empty($path)) return '';
    return '../../' . ltrim($path, '/');
}

// ============================================
// DODAVANJE
// ============================================
if (isset($_POST['dodaj'])) {
    $naziv   = $_POST['naziv']   ?? '';
    $razina  = $_POST['razina']  ?? 'ostalo';
    $poredak = (int)($_POST['poredak'] ?? 0);
    $status  = $_POST['status']  ?? 'aktivan';
    $opis    = $_POST['opis']    ?? '';
    $web     = $_POST['web']     ?? '';
    $facebook  = $_POST['facebook']  ?? '';
    $instagram = $_POST['instagram'] ?? '';
    $kontakt = $_POST['kontakt'] ?? '';
    $tel     = $_POST['tel']     ?? '';
    $logo    = null;
    
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
            $new_filename = uniqid() . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_dir . $new_filename)) {
                $logo = getWebPath($new_filename);
            }
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO sponzori (naziv, razina, poredak, status, logo, opis, web, facebook, instagram, kontakt, tel) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$naziv, $razina, $poredak, $status, $logo, $opis, $web, $facebook, $instagram, $kontakt, $tel]);
    header("Location: sponzori.php");
    exit;
}

// ============================================
// AŽURIRANJE
// ============================================
if (isset($_POST['uredi'])) {
    $id      = $_POST['id'];
    $naziv   = $_POST['naziv']   ?? '';
    $razina  = $_POST['razina']  ?? 'ostalo';
    $poredak = (int)($_POST['poredak'] ?? 0);
    $status  = $_POST['status']  ?? 'aktivan';
    $opis    = $_POST['opis']    ?? '';
    $web     = $_POST['web']     ?? '';
    $facebook  = $_POST['facebook']  ?? '';
    $instagram = $_POST['instagram'] ?? '';
    $kontakt = $_POST['kontakt'] ?? '';
    $tel     = $_POST['tel']     ?? '';
    
    $stmt = $pdo->prepare("SELECT logo FROM sponzori WHERE id = ?");
    $stmt->execute([$id]);
    $stari = $stmt->fetch();
    $logo  = $stari['logo'] ?? null;
    
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
            $new_filename = uniqid() . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_dir . $new_filename)) {
                // Obriši stari logo
                if (!empty($stari['logo'])) {
                    $old_file = $upload_dir . basename($stari['logo']);
                    if (file_exists($old_file)) unlink($old_file);
                }
                $logo = getWebPath($new_filename);
            }
        }
    }
    
    $stmt = $pdo->prepare("UPDATE sponzori SET naziv=?, razina=?, poredak=?, status=?, logo=?, opis=?, web=?, facebook=?, instagram=?, kontakt=?, tel=? WHERE id=?");
    $stmt->execute([$naziv, $razina, $poredak, $status, $logo, $opis, $web, $facebook, $instagram, $kontakt, $tel, $id]);
    header("Location: sponzori.php");
    exit;
}

// ============================================
// BRISANJE
// ============================================
if (isset($_GET['brisi'])) {
    $id = $_GET['brisi'];
    
    $stmt = $pdo->prepare("SELECT logo FROM sponzori WHERE id=?");
    $stmt->execute([$id]);
    $sponzor = $stmt->fetch();
    
    if ($sponzor && !empty($sponzor['logo'])) {
        $old_file = $upload_dir . basename($sponzor['logo']);
        if (file_exists($old_file)) unlink($old_file);
    }
    
    $stmt = $pdo->prepare("DELETE FROM sponzori WHERE id=?");
    $stmt->execute([$id]);
    header("Location: sponzori.php");
    exit;
}

// ============================================
// DOHVAT PODATAKA
// ============================================
$sponzori = $pdo->query("
    SELECT * FROM sponzori ORDER BY 
    CASE razina
        WHEN 'generalni' THEN 1
        WHEN 'zlatni' THEN 2
        WHEN 'srebrni' THEN 3
        WHEN 'broncani' THEN 4
        ELSE 5
    END, poredak ASC
")->fetchAll();

$editSponzor = null;
if (isset($_GET['uredi'])) {
    $stmt = $pdo->prepare("SELECT * FROM sponzori WHERE id=?");
    $stmt->execute([$_GET['uredi']]);
    $editSponzor = $stmt->fetch();
}

$stats = $pdo->query("
    SELECT 
        COUNT(*) as ukupno,
        SUM(CASE WHEN razina = 'generalni' THEN 1 ELSE 0 END) as generalni,
        SUM(CASE WHEN razina = 'zlatni'    THEN 1 ELSE 0 END) as zlatni,
        SUM(CASE WHEN razina = 'srebrni'   THEN 1 ELSE 0 END) as srebrni,
        SUM(CASE WHEN razina = 'broncani'  THEN 1 ELSE 0 END) as broncani,
        SUM(CASE WHEN status = 'aktivan'   THEN 1 ELSE 0 END) as aktivni
    FROM sponzori
")->fetch();

$username = $_SESSION['username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Sponzori</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            color: #333;
            padding: 20px;
        }
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 6px 25px rgba(0,0,0,0.1);
            padding: 30px;
        }
        h1 {
            color: #002B5C;
            font-size: 2rem;
            margin-bottom: 20px;
            border-bottom: 3px solid #ffd700;
            padding-bottom: 10px;
        }
        h1 i { color: #ffd700; margin-right: 10px; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #f8fafc;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            border: 1px solid #e2e8f0;
        }
        .stat-card i { font-size: 24px; color: #ffd700; margin-bottom: 8px; }
        .stat-number { font-size: 24px; font-weight: 700; color: #002B5C; }
        .stat-label { color: #64748b; font-size: 13px; }
        
        .form-section {
            background: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            border: 1px solid #e2e8f0;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
        }
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #002B5C;
        }
        .form-group input, 
        .form-group select, 
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .form-group textarea { min-height: 100px; }
        .form-row {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        .form-row .form-group { flex: 1; min-width: 200px; }
        
        .file-input {
            border: 2px dashed #ddd;
            padding: 20px;
            text-align: center;
            border-radius: 4px;
            background: white;
            cursor: pointer;
        }
        .file-input:hover { border-color: #ffd700; }
        .file-input i { font-size: 24px; color: #ffd700; margin-bottom: 10px; }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-primary { background: #002B5C; color: white; }
        .btn-primary:hover { background: #ffd700; color: #002B5C; }
        .btn-success { background: #28a745; color: white; }
        .btn-warning { background: #ffc107; color: #333; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        
        .table-responsive { overflow-x: auto; background: white; border-radius: 8px; border: 1px solid #e2e8f0; }
        table { width: 100%; border-collapse: collapse; }
        th {
            background: #002B5C;
            color: white;
            padding: 12px;
            text-align: left;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        tr:hover { background: #f8fafc; }
        
        .logo-thumb {
            width: 50px;
            height: 50px;
            object-fit: contain;
            border-radius: 4px;
        }
        .no-logo {
            width: 50px;
            height: 50px;
            background: #f1f5f9;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .no-logo i { color: #94a3b8; font-size: 20px; }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        .status-aktivan  { background: #d4edda; color: #155724; }
        .status-neaktivan { background: #f8d7da; color: #721c24; }
        
        .razina-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        .razina-generalni { background: #002B5C; color: #ffd700; }
        .razina-zlatni    { background: #ffd700; color: #002B5C; }
        .razina-srebrni   { background: #c0c0c0; color: #1e293b; }
        .razina-broncani  { background: #cd7f32; color: white; }
        .razina-ostalo    { background: #64748b; color: white; }
        
        .actions { display: flex; gap: 5px; flex-wrap: wrap; }
        
        @media (max-width: 768px) {
            .admin-container { padding: 15px; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="admin-container">
    <div class="admin-header">
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?= htmlspecialchars($username) ?></span>
            <a href="dashboard.php" class="btn btn-warning">
                <i class="fas fa-arrow-left"></i> Povratak
            </a>
        </div>
    </div>

    <h1><i class="fas fa-handshake"></i> Upravljanje sponzorima</h1>
    
    <!-- Statistika -->
    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-handshake"></i>
            <div class="stat-number"><?= $stats['ukupno'] ?? 0 ?></div>
            <div class="stat-label">Ukupno</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-crown"></i>
            <div class="stat-number"><?= $stats['generalni'] ?? 0 ?></div>
            <div class="stat-label">Generalni</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-medal" style="color: #ffd700;"></i>
            <div class="stat-number"><?= $stats['zlatni'] ?? 0 ?></div>
            <div class="stat-label">Zlatni</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-medal" style="color: #c0c0c0;"></i>
            <div class="stat-number"><?= $stats['srebrni'] ?? 0 ?></div>
            <div class="stat-label">Srebrni</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-medal" style="color: #cd7f32;"></i>
            <div class="stat-number"><?= $stats['broncani'] ?? 0 ?></div>
            <div class="stat-label">Brončani</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-check-circle" style="color: #28a745;"></i>
            <div class="stat-number"><?= $stats['aktivni'] ?? 0 ?></div>
            <div class="stat-label">Aktivni</div>
        </div>
    </div>
    
    <!-- Forma -->
    <div class="form-section">
        <h2 style="margin-bottom: 20px;">
            <i class="fas <?= $editSponzor ? 'fa-edit' : 'fa-plus-circle' ?>"></i>
            <?= $editSponzor ? 'Uredi sponzora' : 'Dodaj novog sponzora' ?>
        </h2>
        
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $editSponzor['id'] ?? '' ?>">
            
            <div class="form-grid">
                <div>
                    <div class="form-group">
                        <label>Naziv *</label>
                        <input type="text" name="naziv" required value="<?= htmlspecialchars($editSponzor['naziv'] ?? '') ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Razina</label>
                            <select name="razina">
                                <?php foreach (['generalni'=>'Generalni','zlatni'=>'Zlatni','srebrni'=>'Srebrni','broncani'=>'Brončani','ostalo'=>'Ostalo'] as $val => $label): ?>
                                    <option value="<?= $val ?>" <?= ($editSponzor['razina'] ?? '') == $val ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Poredak</label>
                            <input type="number" name="poredak" value="<?= $editSponzor['poredak'] ?? 0 ?>" min="0">
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="aktivan"   <?= ($editSponzor['status'] ?? '') == 'aktivan'   ? 'selected' : '' ?>>Aktivan</option>
                                <option value="neaktivan" <?= ($editSponzor['status'] ?? '') == 'neaktivan' ? 'selected' : '' ?>>Neaktivan</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Logo</label>
                        <div class="file-input" onclick="document.getElementById('logoInput').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>Klikni za upload loga</p>
                            <input type="file" id="logoInput" name="logo" accept="image/*" style="display: none;" onchange="prikaziIme(this)">
                        </div>
                        <div id="logoIme" style="margin-top: 5px; font-size: 12px; color: #666;"></div>
                        <?php if (!empty($editSponzor['logo'])): ?>
                            <div style="margin-top: 10px;">
                                <img src="<?= htmlspecialchars(adminImgUrl($editSponzor['logo'])) ?>" 
                                     style="max-width: 100px; max-height: 50px; border: 1px solid #ddd; padding: 5px;">
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label>Opis</label>
                        <textarea name="opis"><?= htmlspecialchars($editSponzor['opis'] ?? '') ?></textarea>
                    </div>
                </div>
                
                <div>
                    <div class="form-group">
                        <label>Web stranica</label>
                        <input type="url" name="web" value="<?= htmlspecialchars($editSponzor['web'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Facebook</label>
                        <input type="url" name="facebook" value="<?= htmlspecialchars($editSponzor['facebook'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Instagram</label>
                        <input type="url" name="instagram" value="<?= htmlspecialchars($editSponzor['instagram'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Kontakt email</label>
                        <input type="email" name="kontakt" value="<?= htmlspecialchars($editSponzor['kontakt'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Telefon</label>
                        <input type="text" name="tel" value="<?= htmlspecialchars($editSponzor['tel'] ?? '') ?>">
                    </div>
                </div>
            </div>
            
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" name="<?= $editSponzor ? 'uredi' : 'dodaj' ?>" class="btn btn-primary">
                    <i class="fas <?= $editSponzor ? 'fa-save' : 'fa-plus-circle' ?>"></i>
                    <?= $editSponzor ? 'Spremi izmjene' : 'Dodaj sponzora' ?>
                </button>
                <?php if ($editSponzor): ?>
                    <a href="sponzori.php" class="btn btn-warning">
                        <i class="fas fa-times"></i> Odustani
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <!-- Tablica -->
    <h2 style="margin: 30px 0 15px;"><i class="fas fa-list"></i> Popis sponzora</h2>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Logo</th>
                    <th>Naziv</th>
                    <th>Razina</th>
                    <th>Status</th>
                    <th>Poredak</th>
                    <th>Kontakt</th>
                    <th>Akcije</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sponzori as $s): ?>
                <tr>
                    <td>
                        <?php if (!empty($s['logo'])): ?>
                            <img src="<?= htmlspecialchars(adminImgUrl($s['logo'])) ?>" 
                                 alt="<?= htmlspecialchars($s['naziv']) ?>" 
                                 class="logo-thumb"
                                 onerror="this.style.display='none'; this.insertAdjacentHTML('afterend', '<div class=\'no-logo\'><i class=\'fas fa-image\'></i></div>');">
                        <?php else: ?>
                            <div class="no-logo"><i class="fas fa-image"></i></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($s['naziv']) ?></strong>
                        <?php if ($s['opis']): ?>
                            <br><small><?= htmlspecialchars(substr($s['opis'], 0, 50)) ?>...</small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="razina-badge razina-<?= $s['razina'] ?>">
                            <?php
                            $ikone = [
                                'generalni' => '<i class="fas fa-crown"></i>',
                                'zlatni'    => '<i class="fas fa-medal"></i>',
                                'srebrni'   => '<i class="fas fa-medal"></i>',
                                'broncani'  => '<i class="fas fa-medal"></i>',
                                'ostalo'    => '<i class="fas fa-handshake"></i>'
                            ];
                            echo ($ikone[$s['razina']] ?? '') . ' ' . ucfirst($s['razina']);
                            ?>
                        </span>
                    </td>
                    <td>
                        <span class="status-badge status-<?= $s['status'] ?>">
                            <i class="fas fa-circle"></i> <?= $s['status'] ?>
                        </span>
                    </td>
                    <td><?= $s['poredak'] ?></td>
                    <td>
                        <?php if ($s['kontakt']): ?>
                            <i class="fas fa-envelope" style="color:#64748b;" title="<?= htmlspecialchars($s['kontakt']) ?>"></i>
                        <?php endif; ?>
                        <?php if ($s['tel']): ?>
                            <i class="fas fa-phone" style="color:#64748b; margin-left:5px;" title="<?= htmlspecialchars($s['tel']) ?>"></i>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a href="?uredi=<?= $s['id'] ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="?brisi=<?= $s['id'] ?>" class="btn btn-danger btn-sm" 
                           onclick="return confirm('Jeste li sigurni da želite obrisati ovog sponzora?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($sponzori)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px;">
                        <i class="fas fa-handshake" style="font-size: 48px; color: #ffd700; margin-bottom: 15px;"></i>
                        <h3>Još nema sponzora</h3>
                        <p>Dodajte prvog sponzora koristeći formu iznad.</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function prikaziIme(input) {
    const div = document.getElementById('logoIme');
    div.innerHTML = input.files && input.files[0]
        ? '<i class="fas fa-check-circle" style="color:#28a745;"></i> ' + input.files[0].name
        : '';
}
</script>
</body>
</html>