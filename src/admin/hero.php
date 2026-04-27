<?php
session_start();

// Admin zaštita
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// DB konekcija
require_once __DIR__ . '/../../config/database.php';

// ===== PUTANJE =====
$docRoot     = realpath($_SERVER['DOCUMENT_ROOT']);
$projectRoot = realpath(__DIR__ . '/../..');
$uploadDir   = $projectRoot . '/uploads/';
$webPath     = rtrim(str_replace('\\', '/', str_replace($docRoot, '', $uploadDir)), '/') . '/';

// Kreiraj upload direktorij ako ne postoji
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Dohvati trenutnu sliku iz baze
$currentHero = null;
try {
    $stmt = $pdo->query("SELECT image_path FROM hero_image WHERE id = 1");
    $currentHero = $stmt->fetch();
} catch (Exception $e) {
    // Ako tablica ne postoji, kreiraj je
    $pdo->exec("CREATE TABLE IF NOT EXISTS hero_image (
        id INT PRIMARY KEY,
        image_path VARCHAR(255) NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
}

$error = '';
$success = '';

// Upload obrada
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF provjera
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Nevažeći sigurnosni token.';
    } 
    // Provjeri file
    elseif (!isset($_FILES['hero_image']) || $_FILES['hero_image']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Greška pri uploadu. Odaberi sliku.';
    } 
    else {
        // Validacija tipa
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['hero_image']['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes)) {
            $error = 'Dozvoljeni formati: JPG, PNG, WEBP, GIF.';
        } else {
            
            // 1. Spremi novu sliku
            $ext = strtolower(pathinfo($_FILES['hero_image']['name'], PATHINFO_EXTENSION));
            $fileName = 'hero_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $target = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['hero_image']['tmp_name'], $target)) {
                
                // 2. Obriši STARU sliku ako postoji
                if ($currentHero && !empty($currentHero['image_path'])) {
                    $oldFileName = basename($currentHero['image_path']);
                    $oldPath = $uploadDir . $oldFileName;
                    if (file_exists($oldPath) && is_file($oldPath)) {
                        unlink($oldPath);
                    }
                }
                
                // 3. Spremi u bazu - POUZDANI NAČIN SA DVA UPITA
               $relativePath = rtrim(str_replace('\\', '/', str_replace($docRoot, '', $uploadDir)), '/') . '/' . $fileName;
                
                // Prvo pokušaj UPDATE
                $stmt = $pdo->prepare("UPDATE hero_image SET image_path = ? WHERE id = 1");
                $updateResult = $stmt->execute([$relativePath]);
                
                // Ako UPDATE nije promijenio nijedan red (nema zapisa), onda INSERT
                if ($stmt->rowCount() == 0) {
                    $stmt = $pdo->prepare("INSERT INTO hero_image (id, image_path) VALUES (1, ?)");
                    $insertResult = $stmt->execute([$relativePath]);
                }
                
                $success = 'Hero slika uspješno promijenjena!';
                
                // Osvježi $currentHero za prikaz
                $currentHero = ['image_path' => $relativePath];
                
                // Regeneriraj CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                
                // Redirect da se izbjegne ponovni POST
                header('Location: hero.php?success=1');
                exit;
                
            } else {
                $error = 'Greška pri spremanju datoteke. Provjeri dozvole direktorija.';
            }
        }
    }
}

// Provjeri success query parametar
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success = 'Hero slika uspješno promijenjena!';
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hero Slika – Admin | HSS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 70px 0 40px;
        }
        .back-btn {
            position: fixed; top: 16px; left: 16px; z-index: 1000;
            background: rgba(52,152,219,0.9); color: white;
            border: none; padding: 9px 18px; border-radius: 8px;
            cursor: pointer; font-weight: 600; text-decoration: none;
            display: inline-flex; align-items: center; gap: 8px;
            transition: all 0.2s; box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            font-size: 0.9rem;
        }
        .back-btn:hover { background: #2980b9; transform: translateY(-2px); }
        .container { max-width: 960px; margin: 0 auto; padding: 20px; }
        .mod-header {
            background: rgba(255,255,255,0.97);
            padding: 22px 28px; border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
            margin-bottom: 24px;
            display: flex; justify-content: space-between; align-items: center;
            border-top: 4px solid #002B5C;
        }
        .mod-header h1 { margin: 0; color: #002B5C; font-size: 1.5rem; display: flex; align-items: center; gap: 10px; }
        .mod-header h1 i { color: #ffd700; }
        .mod-meta { font-size: 0.85rem; color: #64748b; display: flex; gap: 16px; }
        .mod-meta i { color: #ffd700; margin-right: 4px; }
        .alert {
            padding: 13px 18px; border-radius: 8px; margin-bottom: 18px;
            display: flex; align-items: center; gap: 10px; font-weight: 500; font-size: 0.9rem;
        }
        .alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #ef4444; }
        .alert-success { background: #dcfce7; color: #166534; border-left: 4px solid #16a34a; }
        .panel {
            background: rgba(255,255,255,0.97);
            padding: 26px 28px; border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            margin-bottom: 22px;
        }
        .panel h2 { margin: 0 0 18px; color: #002B5C; font-size: 1.1rem; display: flex; align-items: center; gap: 8px; }
        .panel h2 i { color: #ffd700; }
        .hero-preview { text-align: center; margin: 10px 0 16px; }
        .hero-image {
            max-width: 100%; max-height: 320px; border-radius: 10px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.15); border: 1px solid #e2e8f0;
        }
        .hero-meta {
            margin-top: 12px; background: #f8fafc; border: 1px solid #e2e8f0;
            border-radius: 8px; padding: 12px 16px; font-size: 0.85rem; color: #475569;
        }
        .hero-meta strong { color: #002B5C; }
        .hero-none {
            text-align: center; padding: 36px; color: #94a3b8;
        }
        .hero-none i { font-size: 3rem; display: block; margin-bottom: 12px; opacity: 0.4; }
        .upload-zone {
            border: 2px dashed #cbd5e1; border-radius: 10px;
            padding: 36px 20px; text-align: center;
            background: #f8fafc; transition: all 0.2s; cursor: pointer;
            margin-bottom: 18px;
        }
        .upload-zone:hover, .upload-zone.drag-over { background: #eff6ff; border-color: #002B5C; }
        .upload-zone label {
            display: flex; flex-direction: column; align-items: center; gap: 10px;
            cursor: pointer; color: #002B5C; font-weight: 600;
        }
        .upload-zone label i { font-size: 2.5rem; color: #ffd700; }
        .upload-zone small { font-size: 0.82rem; color: #94a3b8; font-weight: normal; }
        .upload-zone input[type="file"] { display: none; }
        #previewWrap {
            display: none; margin-top: 14px; padding: 16px;
            background: #f1f5f9; border-radius: 8px; text-align: center;
        }
        #previewWrap img { max-width: 280px; max-height: 180px; border-radius: 6px; border: 1px solid #e2e8f0; }
        #previewWrap p { font-size: 0.82rem; color: #64748b; margin: 6px 0 0; }
        .btn-group { display: flex; gap: 12px; margin-top: 20px; flex-wrap: wrap; }
        .btn {
            padding: 10px 24px; border: none; border-radius: 8px; font-weight: 600;
            cursor: pointer; display: inline-flex; align-items: center; gap: 7px;
            font-size: 0.9rem; text-decoration: none; transition: all 0.2s;
        }
        .btn-primary { background: #002B5C; color: white; }
        .btn-primary:hover { background: #ffd700; color: #002B5C; transform: translateY(-2px); }
        .btn-secondary { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
        .btn-secondary:hover { background: #e2e8f0; }
        .info-list { margin: 0; padding: 0 0 0 20px; }
        .info-list li { margin-bottom: 6px; color: #475569; font-size: 0.9rem; line-height: 1.6; }
        .info-list li strong { color: #002B5C; }
        @media(max-width:640px) {
            .mod-header { flex-direction: column; gap: 10px; }
            .btn-group { flex-direction: column; }
            .back-btn { padding: 7px 13px; font-size: 0.83rem; }
        }
    </style>
</head>
<body>

<a href="dashboard.php" class="back-btn">
    <i class="fas fa-arrow-left"></i> Natrag na dashboard
</a>

<div class="container">

    <div class="mod-header">
        <h1><i class="fas fa-image"></i> Upravljanje hero slikom</h1>
        <div class="mod-meta">
            <span><i class="fas fa-user"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
            <span><i class="far fa-calendar"></i> <?= date('d.m.Y') ?></span>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- TRENUTNA SLIKA -->
    <div class="panel">
        <h2><i class="fas fa-eye"></i> Trenutna hero slika</h2>
        <?php if ($currentHero && !empty($currentHero['image_path'])): ?>
            <div class="hero-preview">
                <img src="<?= htmlspecialchars($currentHero['image_path']) ?>"
                     class="hero-image"
                     alt="Trenutna hero slika"
                     onerror="this.outerHTML='<div style=\'color:#ef4444;padding:20px;\'>Slika nije pronađena na disku.</div>'">
            </div>
            <div class="hero-meta">
                <strong>Putanja:</strong> <?= htmlspecialchars($currentHero['image_path']) ?><br>
                <strong>Fizička putanja:</strong> <?= $uploadDir . basename($currentHero['image_path']) ?><br>
                <strong>Status:</strong> 
                <?php if (file_exists($uploadDir . basename($currentHero['image_path']))): ?>
                    <span style="color:#16a34a;font-weight:600;">Datoteka postoji ✓</span>
                <?php else: ?>
                    <span style="color:#ef4444;font-weight:600;">Datoteka ne postoji na disku ✗</span>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="hero-none">
                <i class="fas fa-image"></i>
                <p>Nema aktivne hero slike.</p>
                <small>Uploadaj sliku ispod kako bi se prikazala na naslovnoj stranici.</small>
            </div>
        <?php endif; ?>
    </div>

    <!-- UPLOAD -->
    <div class="panel">
        <h2><i class="fas fa-upload"></i> Upload nove hero slike</h2>

        <form method="post" enctype="multipart/form-data" id="uploadForm">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="upload-zone" id="uploadZone">
                <label for="heroFileInput">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <span>Klikni za odabir slike ili povuci ovdje</span>
                    <small>JPG, PNG, WEBP, GIF — max. 5 MB</small>
                </label>
                <input type="file" id="heroFileInput" name="hero_image" accept="image/jpeg,image/png,image/webp,image/gif" required>

                <div id="previewWrap">
                    <img id="imgPreview" src="" alt="Preview">
                    <p id="fileInfo"></p>
                </div>
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                    <i class="fas fa-save"></i> Spremi hero sliku
                </button>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Odustani
                </a>
            </div>
        </form>
    </div>

    <!-- UPUTE -->
    <div class="panel">
        <h2><i class="fas fa-info-circle"></i> Upute</h2>
        <ul class="info-list">
            <li><strong>Preporučena rezolucija:</strong> 1920×1080 px (Full HD)</li>
            <li><strong>Dozvoljeni formati:</strong> JPG, PNG, WEBP, GIF</li>
            <li><strong>Maksimalna veličina:</strong> 5 MB</li>
            <li><strong>Aspektni omjer:</strong> 16:9 (široki ekran)</li>
            <li>Nova slika automatski zamjenjuje staru verziju.</li>
            <li>Hero slika prikazuje se na naslovnici kao pozadinska slika.</li>
        </ul>
    </div>

</div>

<script>
(function() {
    var fileInput   = document.getElementById('heroFileInput');
    var previewWrap = document.getElementById('previewWrap');
    var imgPreview  = document.getElementById('imgPreview');
    var fileInfo    = document.getElementById('fileInfo');
    var submitBtn   = document.getElementById('submitBtn');
    var uploadZone  = document.getElementById('uploadZone');
    var uploadForm  = document.getElementById('uploadForm');
    var hasChanges  = false;

    fileInput.addEventListener('change', function() {
        if (!this.files || !this.files[0]) {
            previewWrap.style.display = 'none';
            submitBtn.disabled = true;
            return;
        }
        var file = this.files[0];
        var reader = new FileReader();
        reader.onload = function(e) {
            imgPreview.src = e.target.result;
            fileInfo.textContent = file.name + ' — ' + (file.size / (1024*1024)).toFixed(2) + ' MB';
            previewWrap.style.display = 'block';
            submitBtn.disabled = false;
            hasChanges = true;
        };
        reader.readAsDataURL(file);
    });

    // Drag & drop
    ['dragenter','dragover'].forEach(function(ev) {
        uploadZone.addEventListener(ev, function(e) {
            e.preventDefault(); e.stopPropagation();
            uploadZone.classList.add('drag-over');
        });
    });
    ['dragleave','drop'].forEach(function(ev) {
        uploadZone.addEventListener(ev, function(e) {
            e.preventDefault(); e.stopPropagation();
            uploadZone.classList.remove('drag-over');
        });
    });
    uploadZone.addEventListener('drop', function(e) {
        var files = e.dataTransfer.files;
        if (files.length) {
            fileInput.files = files;
            fileInput.dispatchEvent(new Event('change'));
        }
    });

    // Upozorenje pri napuštanju s nespremljenim promjenama
    window.addEventListener('beforeunload', function(e) {
        if (hasChanges) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
    uploadForm.addEventListener('submit', function() { hasChanges = false; });

    // Auto-reload nakon uspjeha
    var successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(function() { window.location.reload(); }, 2500);
    }
})();
</script>

</body>
</html>