<?php
// /var/www/html/hss-web/src/modules/galerija/album.php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$config_path = '../../../config/database.php';
require_once $config_path;

if (!isset($_SESSION['username'])) {
    header("Location: ../../admin/login.php");
    exit;
}

// Dohvati ID albuma iz URL-a
$album_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$album_id) {
    header("Location: galerija.php?tab=albumi");
    exit;
}

// Dohvati podatke o albumu
$stmt = $pdo->prepare("SELECT * FROM galerija_albumi WHERE id = ?");
$stmt->execute([$album_id]);
$album = $stmt->fetch();

if (!$album) {
    header("Location: galerija.php?tab=albumi");
    exit;
}

// Dohvati slike iz albuma
$stmt = $pdo->prepare("SELECT * FROM galerija_slike WHERE album_id = ? ORDER BY created_at DESC");
$stmt->execute([$album_id]);
$slike = $stmt->fetchAll();

if (!function_exists('slika_url')) {
    function slika_url($putanja) {
        if (empty($putanja)) return '';
        if (preg_match('/^https?:\/\//', $putanja)) return $putanja;
        return '/' . ltrim($putanja, '/');
    }
}
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($album['naziv']) ?> - Album | HSS-web</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* sav CSS ostaje isti */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .header {
            background: white;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid #3498db;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .header h1 {
            font-size: 1.5em;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header h1 i {
            color: #3498db;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info span {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #2c3e50;
        }

        .user-info i {
            color: #3498db;
        }

        .back-btn {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9em;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
        }

        .logout-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9em;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
        }

        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .album-header {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .album-header h2 {
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5em;
        }

        .album-header h2 i {
            color: #3498db;
        }

        .album-stats {
            color: #7f8c8d;
            font-size: 0.9em;
        }

        .upload-btn {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.3);
        }

        .upload-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 204, 113, 0.4);
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }

        .gallery-item {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid #e0e0e0;
        }

        .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .gallery-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            cursor: pointer;
            border-bottom: 1px solid #e0e0e0;
        }

        .gallery-info {
            padding: 15px;
        }

        .gallery-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 1em;
        }

        .gallery-meta {
            display: flex;
            gap: 15px;
            color: #7f8c8d;
            font-size: 0.85em;
        }

        .gallery-meta i {
            color: #3498db;
            margin-right: 3px;
        }

        .gallery-actions {
            display: flex;
            gap: 10px;
            padding: 15px;
            border-top: 1px solid #e0e0e0;
            background: #f8f9fa;
        }

        .action-btn {
            flex: 1;
            padding: 8px;
            text-align: center;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9em;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .edit-btn {
            color: #3498db;
            background: rgba(52, 152, 219, 0.1);
        }

        .edit-btn:hover {
            background: rgba(52, 152, 219, 0.2);
        }

        .delete-btn {
            color: #e74c3c;
            background: rgba(231, 76, 60, 0.1);
        }

        .delete-btn:hover {
            background: rgba(231, 76, 60, 0.2);
        }

        .view-btn {
            color: #2ecc71;
            background: rgba(46, 204, 113, 0.1);
        }

        .view-btn:hover {
            background: rgba(46, 204, 113, 0.2);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .empty-state i {
            font-size: 4em;
            color: #e0e0e0;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 1.5em;
        }

        .empty-state p {
            color: #7f8c8d;
            margin-bottom: 25px;
        }

        .empty-btn {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.9);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal img {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
        }

        .modal-close {
            position: absolute;
            top: 20px;
            right: 20px;
            color: white;
            font-size: 2em;
            cursor: pointer;
            background: rgba(0,0,0,0.5);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: rgba(0,0,0,0.8);
            transform: scale(1.1);
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .user-info {
                flex-direction: column;
                width: 100%;
            }
            
            .back-btn, .logout-btn {
                width: 100%;
                justify-content: center;
            }
            
            .album-header {
                flex-direction: column;
                text-align: center;
            }
            
            .upload-btn {
                width: 100%;
                justify-content: center;
            }
            
            .gallery-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 15px;
            }
            
            .gallery-actions {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .gallery-item {
            animation: fadeIn 0.5s ease forwards;
        }
    </style>
</head>
<body>
    <header class="header">
        <h1>
            <i class="fas fa-images"></i> 
            Galerija - <?= htmlspecialchars($album['naziv']) ?>
        </h1>
        <div class="user-info">
            <span>
                <i class="fas fa-user-circle"></i> 
                <?= htmlspecialchars($_SESSION['username']) ?>
            </span>
            <a href="galerija.php?tab=albumi" class="back-btn">
                <i class="fas fa-arrow-left"></i> Povratak
            </a>
            <button class="logout-btn" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt"></i> Odjava
            </button>
        </div>
    </header>

    <div class="container">
        <div class="album-header">
            <div>
                <h2>
                    <i class="fas fa-folder-open"></i>
                    <?= htmlspecialchars($album['naziv']) ?>
                </h2>
                <div class="album-stats">
                    <i class="fas fa-images"></i> <?= count($slike) ?> slika
                    <?php if ($album['opis']): ?>
                        <span style="margin-left: 15px;">
                            <i class="fas fa-align-left"></i> <?= htmlspecialchars($album['opis']) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <a href="upload.php?album_id=<?= $album_id ?>" class="upload-btn">
                <i class="fas fa-upload"></i> Upload slika u album
            </a>
        </div>

        <?php if (empty($slike)): ?>
            <div class="empty-state">
                <i class="fas fa-images"></i>
                <h3>Nema slika u albumu</h3>
                <p>Kliknite na gumb "Upload slika u album" za dodavanje prvih slika</p>
                <a href="upload.php?album_id=<?= $album_id ?>" class="empty-btn">
                    <i class="fas fa-upload"></i> Upload slika
                </a>
            </div>
        <?php else: ?>
            <div class="gallery-grid">
                <?php foreach ($slike as $index => $slika): ?>
                    <div class="gallery-item" style="animation-delay: <?= $index * 0.05 ?>s">
                        <img src="<?= slika_url($slika['putanja']) ?>" 
                             alt="<?= htmlspecialchars($slika['naslov'] ?? $album['naziv'] . ' - slika') ?>"
                             class="gallery-image"
                             onclick="openModal('<?= slika_url($slika['putanja']) ?>')"
                             onerror="this.style.display='none'; this.insertAdjacentHTML('afterend', '<div style=\'padding:40px; text-align:center; color:#e74c3c;\'><i class=\'fas fa-exclamation-triangle\' style=\'font-size:2em;\'></i><br>Slika nije dostupna</div>');">
                        
                        <div class="gallery-info">
                            <div class="gallery-title">
                                <?= htmlspecialchars($slika['naslov'] ?? 'Slika ' . date('d.m.Y', strtotime($slika['created_at']))) ?>
                            </div>
                            <div class="gallery-meta">
                                <span>
                                    <i class="fas fa-calendar"></i> 
                                    <?= date('d.m.Y', strtotime($slika['created_at'])) ?>
                                </span>
                                <span>
                                    <i class="fas fa-file-image"></i> 
                                    <?= round($slika['velicina'] / 1024 / 1024, 2) ?> MB
                                </span>
                            </div>
                        </div>
                        
                        <div class="gallery-actions">
                           <a href="uredi_sliku.php?id=<?= $slika['id'] ?>" class="edit-btn">
                                <i class="fas fa-edit"></i> Uredi
                            </a>
                            <a href="obrisi_sliku.php?id=<?= $slika['id'] ?>" class="delete-btn" 
                               onclick="return confirm('Jeste li sigurni da želite obrisati ovu sliku?')">
                                <i class="fas fa-trash"></i> Obriši
                            </a>
                            <a href="<?= slika_url($slika['putanja']) ?>" 
                               class="action-btn view-btn" 
                               target="_blank">
                                <i class="fas fa-eye"></i> Pogledaj
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal za prikaz slike -->
    <div id="imageModal" class="modal" onclick="closeModal()">
        <span class="modal-close" onclick="closeModal()">&times;</span>
        <img id="modalImage" src="" alt="">
    </div>

    <script>
        function confirmLogout() {
            if (confirm('Jeste li sigurni da se želite odjaviti?')) {
                window.location.href = '../../admin/logout.php';
            }
        }

        function openModal(src) {
            document.getElementById('modalImage').src = src;
            document.getElementById('imageModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('imageModal').classList.remove('active');
        }

        // Zatvori modal s ESC tipkom
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });

        // Spriječi zatvaranje modala kada se klikne na sliku
        document.getElementById('modalImage').addEventListener('click', function(e) {
            e.stopPropagation();
        });
    </script>
</body>
</html>