<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../../admin/login.php");
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$albumi = [];
try {
    $stmt = $pdo->query("
        SELECT a.*, 
               (SELECT COUNT(*) FROM galerija_slike WHERE album_id = a.id) as broj_slika
        FROM galerija_albumi a 
        ORDER BY a.created_at DESC
    ");
    $albumi = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Galerija - dohvat albuma: " . $e->getMessage());
}

$slike = [];
try {
    $stmt = $pdo->query("
        SELECT s.*, a.naziv as album_naziv 
        FROM galerija_slike s 
        LEFT JOIN galerija_albumi a ON s.album_id = a.id 
        ORDER BY s.created_at DESC 
        LIMIT 12
    ");
    $slike = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Galerija - dohvat slika: " . $e->getMessage());
}

$total_albumi = count($albumi);
$total_slike = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM galerija_slike");
    $total_slike = $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log("Galerija - broj slika: " . $e->getMessage());
}

// Privremeno hardcodirano
$BASE_URL = '/sk_glina';

function slika_url($putanja) {
    global $BASE_URL;
    if (empty($putanja)) return '';
    if (preg_match('/^https?:\/\//', $putanja)) return $putanja;
    $putanja = ltrim($putanja, '/');
    return $BASE_URL . '/' . $putanja;
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galerija - Admin | HSS-web</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding-bottom: 50px; }
        .module-header { background: white; color: #333; padding: 15px 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 1000; display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #3498db; }
        .module-header h1 { margin: 0; font-size: 1.8em; display: flex; align-items: center; gap: 12px; color: #2c3e50; }
        .module-header h1 i { color: #3498db; }
        .header-actions { display: flex; align-items: center; gap: 20px; }
        .user-info { display: flex; align-items: center; gap: 8px; font-weight: 600; color: #2c3e50; padding: 8px 15px; background: rgba(52,152,219,0.1); border-radius: 8px; border: 1px solid rgba(52,152,219,0.2); }
        .user-info i { color: #3498db; font-size: 1.2em; }
        .back-btn { background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all 0.3s ease; display: flex; align-items: center; gap: 8px; text-decoration: none; font-size: 0.95em; }
        .back-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(52,152,219,0.4); }
        .logout-btn { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all 0.3s ease; display: flex; align-items: center; gap: 8px; font-size: 0.9em; }
        .logout-btn:hover { transform: translateY(-2px); }
        .main-container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .content-card { background: white; border-radius: 15px; margin-bottom: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
        .card-header { background: linear-gradient(90deg, #3498db, #2ecc71); color: white; padding: 20px 25px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; }
        .card-header h2 { margin: 0; font-size: 1.4em; display: flex; align-items: center; gap: 10px; }
        .card-body { padding: 25px; }
        .counter-badge { background: rgba(255,255,255,0.2); color: white; padding: 4px 12px; border-radius: 20px; font-size: 0.9em; font-weight: 600; margin-left: 10px; }
        .add-btn { background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 1em; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .add-btn:hover { transform: translateY(-2px); }
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px; margin-top: 20px; }
        .gallery-item { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08); transition: all 0.3s ease; border: 1px solid #e0e0e0; }
        .gallery-item:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.15); }
        .gallery-image-wrap { width: 100%; height: 200px; overflow: hidden; background: #f0f0f0; display: flex; align-items: center; justify-content: center; }
        .gallery-image-wrap img { width: 100%; height: 100%; object-fit: cover; cursor: pointer; }
        .gallery-info { padding: 15px; }
        .gallery-title { font-weight: 600; color: #2c3e50; margin-bottom: 5px; }
        .gallery-meta { display: flex; gap: 15px; color: #7f8c8d; font-size: 0.9em; margin-bottom: 10px; }
        .gallery-meta i { margin-right: 5px; color: #3498db; }
        .gallery-actions { display: flex; gap: 10px; padding: 15px; border-top: 1px solid #e0e0e0; background: #f8f9fa; }
        .edit-btn, .delete-btn, .view-btn { flex: 1; padding: 8px; text-align: center; border-radius: 6px; text-decoration: none; font-weight: 500; font-size: 0.9em; transition: all 0.2s ease; display: flex; align-items: center; justify-content: center; gap: 5px; }
        .edit-btn { color: #3498db; background: rgba(52,152,219,0.1); }
        .edit-btn:hover { background: rgba(52,152,219,0.2); }
        .delete-btn { color: #e74c3c; background: rgba(231,76,60,0.1); }
        .delete-btn:hover { background: rgba(231,76,60,0.2); }
        .view-btn { color: #2ecc71; background: rgba(46,204,113,0.1); }
        .view-btn:hover { background: rgba(46,204,113,0.2); }
        .album-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; margin-top: 20px; }
        .album-card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08); transition: all 0.3s ease; border: 1px solid #e0e0e0; }
        .album-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.15); }
        .album-cover { height: 160px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 3em; }
        .album-cover.has-image { background-size: cover; background-position: center; }
        .album-info { padding: 20px; }
        .album-info h3 { margin: 0 0 10px 0; color: #2c3e50; font-size: 1.2em; display: flex; align-items: center; justify-content: space-between; }
        .album-stats { display: flex; gap: 15px; color: #7f8c8d; font-size: 0.9em; margin-bottom: 15px; }
        .album-stats i { color: #3498db; margin-right: 5px; }
        .album-description { color: #7f8c8d; font-size: 0.95em; margin-bottom: 15px; line-height: 1.5; max-height: 60px; overflow: hidden; }
        .album-actions { display: flex; gap: 10px; border-top: 1px solid #e0e0e0; padding-top: 15px; }
        .album-action-btn { flex: 1; padding: 8px; text-align: center; border-radius: 6px; text-decoration: none; font-weight: 500; font-size: 0.9em; transition: all 0.2s ease; display: flex; align-items: center; justify-content: center; gap: 5px; }
        .album-open { color: #3498db; background: rgba(52,152,219,0.1); }
        .album-open:hover { background: rgba(52,152,219,0.2); }
        .album-edit { color: #f39c12; background: rgba(243,156,18,0.1); }
        .album-edit:hover { background: rgba(243,156,18,0.2); }
        .album-delete { color: #e74c3c; background: rgba(231,76,60,0.1); }
        .album-delete:hover { background: rgba(231,76,60,0.2); }
        .status-badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 0.7em; font-weight: 600; margin-left: 10px; }
        .status-vidljivo { background: #d4edda; color: #155724; }
        .status-skriveno { background: #f8d7da; color: #721c24; }
        .tabs { display: flex; gap: 10px; margin-bottom: 30px; border-bottom: 2px solid #e0e0e0; padding-bottom: 10px; flex-wrap: wrap; }
        .tab { padding: 12px 25px; border-radius: 8px 8px 0 0; cursor: pointer; font-weight: 600; color: #7f8c8d; transition: all 0.3s ease; display: flex; align-items: center; gap: 8px; background: white; border: 1px solid #e0e0e0; border-bottom: none; }
        .tab:hover { color: #3498db; background: #f8f9fa; }
        .tab.active { color: #3498db; border-bottom: 3px solid #3498db; background: white; margin-bottom: -2px; }
        .tab-content { display: none; }
        .tab-content.active { display: block; animation: fadeIn 0.5s ease; }
        .upload-area { border: 2px dashed #3498db; border-radius: 12px; padding: 40px; text-align: center; background: rgba(52,152,219,0.05); cursor: pointer; transition: all 0.3s ease; margin-bottom: 25px; }
        .upload-area:hover { background: rgba(52,152,219,0.1); }
        .upload-area i { font-size: 3em; color: #3498db; margin-bottom: 15px; }
        .upload-area h3 { color: #2c3e50; margin-bottom: 10px; }
        .upload-area p { color: #7f8c8d; margin-bottom: 20px; }
        .empty-state { text-align: center; padding: 60px 20px; color: #6c757d; }
        .empty-state i { font-size: 4em; color: #e0e0e0; margin-bottom: 20px; }
        .empty-state h3 { font-size: 1.5em; margin-bottom: 10px; color: #2c3e50; }
        .alert { padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

<header class="module-header">
    <h1><i class="fas fa-images"></i> Galerija slika</h1>
    <div class="header-actions">
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
        </div>
        <a href="../../admin/dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Povratak na Dashboard
        </a>
        <button class="logout-btn" onclick="confirmLogout()">
            <i class="fas fa-sign-out-alt"></i> Odjava
        </button>
    </div>
</header>

<div class="main-container">

    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']) ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($_SESSION['error']) ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="tabs">
        <div class="tab <?= (!isset($_GET['tab']) || $_GET['tab'] == 'slike') ? 'active' : '' ?>" onclick="switchTab('slike', this)">
            <i class="fas fa-images"></i> Sve slike
            <?php if ($total_slike > 0): ?><span class="counter-badge" style="background:#3498db;"><?= $total_slike ?></span><?php endif; ?>
        </div>
        <div class="tab <?= (isset($_GET['tab']) && $_GET['tab'] == 'albumi') ? 'active' : '' ?>" onclick="switchTab('albumi', this)">
            <i class="fas fa-folder"></i> Albumi
            <?php if ($total_albumi > 0): ?><span class="counter-badge" style="background:#3498db;"><?= $total_albumi ?></span><?php endif; ?>
        </div>
        <div class="tab <?= (isset($_GET['tab']) && $_GET['tab'] == 'upload') ? 'active' : '' ?>" onclick="switchTab('upload', this)">
            <i class="fas fa-upload"></i> Upload
        </div>
    </div>

    <!-- TAB: SLIKE -->
    <div id="tab-slike" class="tab-content <?= (!isset($_GET['tab']) || $_GET['tab'] == 'slike') ? 'active' : '' ?>">
        <div class="content-card">
            <div class="card-header">
                <h2><i class="fas fa-images"></i> Sve slike <span class="counter-badge"><?= $total_slike ?> slika</span></h2>
                <a href="upload.php" class="add-btn"><i class="fas fa-upload"></i> Upload novih slika</a>
            </div>
            <div class="card-body">
                <?php if (empty($slike)): ?>
                <div class="empty-state">
                    <i class="fas fa-images"></i>
                    <h3>Nema slika za prikaz</h3>
                    <p>Dodajte prvu sliku klikom na gumb "Upload novih slika"</p>
                    <a href="upload.php" class="add-btn"><i class="fas fa-upload"></i> Upload slika</a>
                </div>
                <?php else: ?>
                <div class="gallery-grid">
                    <?php foreach ($slike as $index => $slika): ?>
                    <div class="gallery-item">
                        <div class="gallery-image-wrap">
                            <?php $url = slika_url($slika['putanja']); ?>
                            <?php if ($url): ?>
                                <img src="<?= htmlspecialchars($url) ?>"
                                     alt="<?= htmlspecialchars($slika['naslov'] ?? 'Slika') ?>"
                                     onclick="window.open('<?= htmlspecialchars($url) ?>', '_blank')"
                                     onerror="this.parentElement.innerHTML='<div style=\'padding:20px;text-align:center;color:#e74c3c;\'><i class=\'fas fa-exclamation-triangle\' style=\'font-size:2em;\'></i><br>Slika nije dostupna</div>'">
                            <?php else: ?>
                                <div style="padding:20px;text-align:center;color:#999;"><i class="fas fa-image" style="font-size:2em;"></i><br>Nema slike</div>
                            <?php endif; ?>
                        </div>
                        <div class="gallery-info">
                            <div class="gallery-title"><?= htmlspecialchars($slika['naslov'] ?? 'Bez naslova') ?></div>
                            <div class="gallery-meta">
                                <span><i class="fas fa-folder"></i> <?= htmlspecialchars($slika['album_naziv'] ?? 'Bez albuma') ?></span>
                                <span><i class="fas fa-calendar"></i> <?= isset($slika['created_at']) ? date('d.m.Y', strtotime($slika['created_at'])) : '' ?></span>
                            </div>
                        </div>
                        <div class="gallery-actions">
                            <a href="uredi_sliku.php?id=<?= $slika['id'] ?>" class="edit-btn"><i class="fas fa-edit"></i> Uredi</a>
                            <a href="obrisi_sliku.php?id=<?= $slika['id'] ?>" class="delete-btn"
                               onclick="return confirm('Jeste li sigurni da želite obrisati ovu sliku?')">
                                <i class="fas fa-trash"></i> Obriši
                            </a>
                            <?php if ($url): ?>
                            <a href="<?= htmlspecialchars($url) ?>" class="view-btn" target="_blank"><i class="fas fa-eye"></i> Pogledaj</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- TAB: ALBUMI -->
    <div id="tab-albumi" class="tab-content <?= (isset($_GET['tab']) && $_GET['tab'] == 'albumi') ? 'active' : '' ?>">
        <div class="content-card">
            <div class="card-header">
                <h2><i class="fas fa-folder"></i> Albumi <span class="counter-badge"><?= $total_albumi ?> albuma</span></h2>
                <a href="album_edit.php" class="add-btn"><i class="fas fa-plus"></i> Novi album</a>
            </div>
            <div class="card-body">
                <?php if (empty($albumi)): ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open"></i>
                    <h3>Nema albuma za prikaz</h3>
                    <p>Kreirajte prvi album klikom na gumb "Novi album"</p>
                    <a href="album_edit.php" class="add-btn"><i class="fas fa-plus"></i> Novi album</a>
                </div>
                <?php else: ?>
                <div class="album-grid">
                    <?php foreach ($albumi as $album): ?>
                    <div class="album-card">
                        <?php $cover = slika_url($album['cover_putanja'] ?? ''); ?>
                        <div class="album-cover <?= $cover ? 'has-image' : '' ?>"
                             <?= $cover ? 'style="background-image:url(\'' . htmlspecialchars($cover) . '\');background-size:cover;background-position:center;"' : '' ?>>
                            <?php if (!$cover): ?><i class="fas fa-folder-open"></i><?php endif; ?>
                        </div>
                        <div class="album-info">
                            <h3>
                                <?= htmlspecialchars($album['naziv']) ?>
                                <span class="status-badge status-<?= $album['status'] ?>">
                                    <?= $album['status'] == 'vidljivo' ? 'Vidljivo' : 'Skriveno' ?>
                                </span>
                            </h3>
                            <div class="album-stats">
                                <span><i class="fas fa-images"></i> <?= $album['broj_slika'] ?? 0 ?> slika</span>
                                <span><i class="fas fa-calendar"></i> <?= date('d.m.Y', strtotime($album['created_at'])) ?></span>
                            </div>
                            <?php if (!empty($album['opis'])): ?>
                            <div class="album-description"><?= htmlspecialchars(substr($album['opis'], 0, 100)) ?><?= strlen($album['opis']) > 100 ? '...' : '' ?></div>
                            <?php endif; ?>
                            <div class="album-actions">
                                <a href="album.php?id=<?= $album['id'] ?>" class="album-action-btn album-open"><i class="fas fa-eye"></i> Otvori</a>
                                <a href="album_edit.php?id=<?= $album['id'] ?>" class="album-action-btn album-edit"><i class="fas fa-edit"></i> Uredi</a>
                                <a href="obrisi_album.php?id=<?= $album['id'] ?>"
                                   class="album-action-btn album-delete"
                                   onclick="return confirm('Jeste li sigurni da želite obrisati album <?= addslashes(htmlspecialchars($album['naziv'])) ?>? Sve slike u albumu će također biti obrisane.')">
                                    <i class="fas fa-trash"></i> Obriši
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- TAB: UPLOAD -->
    <div id="tab-upload" class="tab-content <?= (isset($_GET['tab']) && $_GET['tab'] == 'upload') ? 'active' : '' ?>">
        <div class="content-card">
            <div class="card-header">
                <h2><i class="fas fa-upload"></i> Upload slika</h2>
            </div>
            <div class="card-body">
                <a href="upload.php" style="text-decoration:none;">
                    <div class="upload-area">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <h3>Kliknite za upload novih slika</h3>
                        <p>Podržani formati: JPG, PNG, GIF, WEBP (max. 10MB po slici)</p>
                    </div>
                </a>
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
function switchTab(tabName, element) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + tabName).classList.add('active');
    if (element) element.classList.add('active');
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.pushState({}, '', url);
}
</script>
</body>
</html>