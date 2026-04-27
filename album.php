<?php
// /var/www/html/hss-web/album.php

try {
    // Učitaj konfiguraciju i dohvati PDO
    $pdo = require_once __DIR__ . '/config/database.php';
    if (!$pdo) {
        throw new Exception("Povezivanje s bazom nije uspjelo.");
    }
} catch (Exception $e) {
    echo "<div style='padding:20px; color:red; text-align:center;'>Greška pri učitavanju albuma: " . htmlspecialchars($e->getMessage()) . "</div>";
    exit;
}

// Dohvati hero sliku (isto kao u index.php)
$heroImage = null;
try {
    $stmtHero = $pdo->query("SELECT image_path FROM hero_image WHERE id = 1 LIMIT 1");
    $heroData = $stmtHero->fetch(PDO::FETCH_ASSOC);
    if ($heroData && !empty($heroData['image_path'])) {
        $heroImage = $heroData['image_path'];
    }
} catch (Exception $e) {
    $heroImage = null;
}

// Helper za siguran ispis
function esc($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

// Helper funkcija za URL slike (ista kao u galeriji)
function slika_url($putanja) {
    if (empty($putanja)) {
        return '/hss-web/assets/images/placeholder.jpg';
    }
    if (preg_match('/^https?:\/\//', $putanja)) {
        return $putanja;
    }
    $putanja = ltrim($putanja, '/');
    return '/hss-web/' . $putanja;
}

// Dohvati ID albuma iz URL-a
$album_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$album_id) {
    header("Location: galerija.php");
    exit;
}

// Dohvati podatke o albumu (samo vidljive)
$stmt = $pdo->prepare("SELECT * FROM galerija_albumi WHERE id = ? AND status = 'vidljivo'");
$stmt->execute([$album_id]);
$album = $stmt->fetch();

if (!$album) {
    // Ako album nije pronađen ili nije vidljiv, vrati na galeriju
    header("Location: galerija.php");
    exit;
}

// Dohvati sve vidljive slike iz ovog albuma
$stmt = $pdo->prepare("SELECT * FROM galerija_slike WHERE album_id = ? AND status = 'vidljivo' ORDER BY created_at DESC");
$stmt->execute([$album_id]);
$slike = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($album['naziv']) ?> - HSS Galerija</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background: #f8fafc;
            font-family: 'Segoe UI', Roboto, sans-serif;
            color: #1e293b;
            line-height: 1.6;
        }

        /* Hero sekcija - isti stil kao u index.php */
        .hero {
            position: relative;
            background: url('assets/amanda.jpg') center center / cover no-repeat;
            background-color: #000;
            min-height: 300px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-end;
            text-align: right;
            padding: 20px;
            font-family: 'Cuprum', sans-serif;
            color: #0a1368;
        }

        .hero-content {
            max-width: 80%;
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        .hero-content h1 {
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.8);
            -webkit-text-stroke: 0.4px #ffd700;
        }

        .hero h1, .hero h2, .hero p {
            text-shadow: 1px 1px 2px rgba(255,255,255,0.6);
            max-width: 100%;
            margin: 0;
            text-align: right;
        }

        .hero h1 {
            font-size: 32px;
            font-weight: 700;
            line-height: 1.3;
        }

        .hero h2 {
            font-size: 28px;
            font-weight: 400;
            margin-top: 10px;
            line-height: 1.2;
        }

        .hero p {
            font-size: 18px;
            margin-top: 15px;
            font-weight: 400;
            -webkit-text-stroke: 0.1px #ffd700;
        }

        .hero a {
            display: inline-block;
            margin-top: 40px;
            padding: 12px 25px;
            background: #FFD700;
            color: #000;
            text-decoration: none;
            font-weight: bold;
            border-radius: 5px;
            box-shadow: 0 3px 6px rgba(0,0,0,0.2);
            font-size: 14px;
            align-self: center;
            text-align: center;
            cursor: pointer;
        }

        .hero a:hover {
            background: #FFC107;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-header {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border-bottom: 3px solid #ffd700;
            position: relative;
        }

        .page-header h1 {
            font-size: 2.2rem;
            color: #002B5C;
            margin-bottom: 0.5rem;
            font-weight: 700;
            padding-right: 120px;
        }

        .page-header p {
            font-size: 1.1rem;
            color: #64748b;
        }

        .back-link {
            position: absolute;
            top: 30px;
            right: 30px;
            background: #002B5C;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            background: #ffd700;
            color: #002B5C;
            transform: translateY(-2px);
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
        }

        .card h2 {
            color: #002B5C;
            margin-bottom: 25px;
            font-size: 1.8rem;
            font-weight: 600;
            border-bottom: 2px solid #ffd700;
            padding-bottom: 10px;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }

        .gallery-item {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
            cursor: pointer;
            display: flex;
            flex-direction: column;
        }

        .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            border-color: #002B5C;
        }

        .gallery-image {
            width: 100%;
            height: 200px;
            object-fit: contain;
            background-color: #f0f0f0;
            border-bottom: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .gallery-item:hover .gallery-image {
            transform: scale(1.05);
        }

        .gallery-info {
            padding: 15px;
            background: white;
            flex-shrink: 0;
        }

        .gallery-title {
            font-weight: 600;
            color: #002B5C;
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .gallery-meta {
            display: flex;
            gap: 15px;
            color: #64748b;
            font-size: 0.85rem;
        }

        .gallery-meta i {
            color: #ffd700;
            margin-right: 5px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #64748b;
        }

        .empty-state i {
            font-size: 4em;
            color: #ffd700;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
            color: #002B5C;
        }

        /* Modal za slike */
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

        /* Footer */
        footer {
            background: #222;
            color: #fff;
            padding: 20px;
            text-align: center;
            font-size: 14px;
            margin-top: 40px;
        }

        footer a {
            color: #FFD700;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
        }

        @media (min-width: 768px) {
            .hero {
                height: 400px;
                padding: 20px 60px;
                align-items: flex-end;
            }
            
            .hero-content {
                text-align: right;
                align-items: flex-end;
            }
            
            .hero h1 {
                font-size: 40px;
                text-align: right;
            }
            
            .hero h2 {
                font-size: 36px;
                text-align: right;
            }
            
            .hero p {
                font-size: 20px;
                text-align: right;
            }
            
            .hero a {
                font-size: 16px;
                margin-top: 50px;
                align-self: center;
            }
        }

        @media (min-width: 1024px) {
            .hero {
                height: 450px;
                padding: 20px 100px;
                align-items: flex-end;
            }
            
            .hero-content {
                max-width: 60%;
                text-align: right;
                align-items: flex-end;
            }
            
            .hero h1 {
                font-size: 50px;
                text-align: right;
            }
            
            .hero h2 {
                font-size: 42px;
                text-align: right;
            }
            
            .hero p {
                font-size: 22px;
                text-align: right;
            }
            
            .hero a {
                margin-top: 60px;
                align-self: center;
            }
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 1.8rem;
                padding-right: 0;
            }
            
            .back-link {
                position: static;
                display: inline-block;
                margin-top: 15px;
            }
            
            .card {
                padding: 20px;
            }
            
            .card h2 {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .hero {
                min-height: 250px;
                padding: 15px;
                align-items: flex-end;
                text-align: right;
            }
            
            .hero-content {
                text-align: right;
                align-items: flex-end;
            }
            
            .hero h1 {
                font-size: 24px;
                text-align: right;
            }
            
            .hero h2 {
                font-size: 22px;
                text-align: right;
            }
            
            .hero p {
                font-size: 14px;
                text-align: right;
            }
            
            .hero a {
                padding: 10px 20px;
                font-size: 13px;
                margin-top: 30px;
                align-self: center;
            }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/header.php'; ?>

<!-- Hero sekcija -->
<div class="hero" style="<?= $heroImage ? 'background: url(\'' . htmlspecialchars($heroImage) . '\') center center / cover no-repeat, #000;' : 'background: url(\'assets/amanda.jpg\') center center / cover no-repeat, #000;' ?>">
    <div class="hero-content">
        <h1>PRECIZNOST JE MOĆ,</h1>
        <h1>STRPLJENJE JE POBJEDA</h1>
        
        <p>HRVATSKI STRELIČARSKI SAVEZ</p>

        <a onclick="window.location.href='index.php'">Povratak na naslovnicu</a>
    </div>
</div>

<!-- Modal za prikaz slike -->
<div id="imageModal" class="modal" onclick="if(event.target===this) zatvoriModal()">
    <span class="modal-close" onclick="zatvoriModal()">&times;</span>
    <img id="modalImage" src="" alt="" onclick="event.stopPropagation()">
</div>

<div class="container">
    <div class="page-header">
        <h1><i class="fas fa-folder-open"></i> <?= esc($album['naziv']) ?></h1>
        <?php if (!empty($album['opis'])): ?>
            <p><?= esc($album['opis']) ?></p>
        <?php endif; ?>
        <a href="galerija.php?tab=albumi" class="back-link">
            <i class="fas fa-arrow-left"></i> Povratak na albume
        </a>
    </div>

    <div class="card">
        <h2><i class="fas fa-images"></i> Fotografije u albumu</h2>
        
        <?php if (empty($slike)): ?>
            <div class="empty-state">
                <i class="fas fa-images"></i>
                <h3>Album trenutno nema slika</h3>
                <p>Posjetite nas uskoro za nove fotografije.</p>
            </div>
        <?php else: ?>
            <div class="gallery-grid">
                <?php foreach ($slike as $slika): ?>
                    <div class="gallery-item" onclick="otvoriModal('<?= slika_url($slika['putanja']) ?>')">
                        <img src="<?= slika_url($slika['putanja']) ?>" 
                             alt="<?= esc($slika['naslov'] ?? $album['naziv']) ?>" 
                             class="gallery-image"
                             onerror="this.src='/hss-web/assets/images/placeholder.jpg'">
                        <div class="gallery-info">
                            <div class="gallery-title">
                                <?= esc($slika['naslov'] ?? 'Fotografija') ?>
                            </div>
                            <div class="gallery-meta">
                                <span><i class="fas fa-calendar"></i> <?= date('d.m.Y', strtotime($slika['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<footer>
    &copy; <?= date('Y') ?> Hrvatski streličarski savez. Sva prava pridržana.
    <br>
    <a href="#">Politika privatnosti</a>
</footer>

<script>
    // Globalne funkcije za modal
    window.otvoriModal = function(src) {
        document.getElementById('modalImage').src = src;
        document.getElementById('imageModal').classList.add('active');
        document.body.style.overflow = 'hidden';
    };
    
    window.zatvoriModal = function() {
        document.getElementById('imageModal').classList.remove('active');
        document.body.style.overflow = '';
    };

    // Zatvaranje modala s ESC tipkom
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            var modal = document.getElementById('imageModal');
            if (modal && modal.classList.contains('active')) {
                zatvoriModal();
            }
        }
    });

    // Animacije pri učitavanju
    document.addEventListener('DOMContentLoaded', function() {
        var items = document.querySelectorAll('.gallery-item');
        for (var i = 0; i < items.length; i++) {
            items[i].style.animation = 'fadeIn 0.5s ease ' + (i * 0.05) + 's forwards';
            items[i].style.opacity = '0';
        }
    });

    // Mala keyframe animacija
    var style = document.createElement('style');
    style.textContent = `
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    `;
    document.head.appendChild(style);
</script>

</body>
</html>