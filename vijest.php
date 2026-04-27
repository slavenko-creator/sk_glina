<?php
// vijest.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/news.php';
require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';

if (!function_exists('esc')) {
    function esc($v) {
        return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// PROVJERA ID-a
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<div class="vijest-error"><i class="fas fa-exclamation-triangle"></i> '
        . t('Nevažeća vijest.', 'Invalid article.') . '</div>';
    exit;
}

$newsId = (int) $_GET['id'];

// POVEĆAJ BROJ PREGLEDA
try {
    $pdo->prepare("UPDATE news SET views = views + 1 WHERE id = ? AND status = 'published'")->execute([$newsId]);
} catch (Exception $e) {
    error_log('Greška pri povećanju pregleda: ' . $e->getMessage());
}

// DOHVAT VIJESTI
$stmt = $pdo->prepare("SELECT * FROM news WHERE id = ? AND status = 'published' LIMIT 1");
$stmt->execute([$newsId]);
$news = $stmt->fetch();

if (!$news) {
    echo '<div class="vijest-error"><i class="fas fa-exclamation-triangle"></i> '
        . t('Vijest nije pronađena.', 'Article not found.') . '</div>';
    exit;
}

// DOHVAT SLIKA
$stmtImg = $pdo->prepare("SELECT image_path FROM news_images WHERE news_id = ? ORDER BY sort_order ASC");
$stmtImg->execute([$newsId]);
$images = $stmtImg->fetchAll();

// PROČITAJTE JOŠ
$stmtMore = $pdo->prepare("SELECT * FROM news WHERE status = 'published' AND id != ? ORDER BY created_at DESC LIMIT 3");
$stmtMore->execute([$newsId]);
$moreNews = $stmtMore->fetchAll();

$protocol   = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host       = $_SERVER['HTTP_HOST'];
$scriptDir  = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$baseUrl    = $protocol . '://' . $host . $scriptDir;
$uploadPath = $baseUrl . '/uploads/news/';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ==============================================
   WORLD-CLASS CSS - VIJEST PAGE
   Glassmorphism | Animations | Micro-interactions
   ============================================== */

:root {
    --black: #000000;
    --white: #FFFFFF;
    --red: #FF0000;
    --yellow: #FFD700;
    --blue: #0055FF;
    --purple: #8B00FF;
    --purple-dark: #6B00CC;
    --purple-light: #A855F7;
    --bg-light: #FFFFFF;
    --bg-card: rgba(255,255,255,0.85);
    --text-dark: #000000;
    --text-gray: #444444;
    --glass-border: rgba(139,0,255,0.12);
    --glass-shadow: 0 8px 32px rgba(0,0,0,0.05);
    --transition-smooth: cubic-bezier(0.25, 0.46, 0.45, 0.94);
    --transition-bounce: cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Rajdhani', sans-serif;
    background: var(--bg-light);
    color: var(--text-dark);
    line-height: 1.6;
    overflow-x: hidden;
}

/* Custom Scrollbar */
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}
::-webkit-scrollbar-track {
    background: var(--white);
    border-radius: 10px;
}
::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--purple), var(--red));
    border-radius: 10px;
}
::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, var(--red), var(--yellow));
}

/* Error Message */
.vijest-error {
    background: rgba(255,0,0,0.08);
    backdrop-filter: blur(8px);
    color: var(--red);
    border-left: 4px solid var(--red);
    padding: 20px 28px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    gap: 12px;
    max-width: 960px;
    margin: 40px auto;
    font-family: 'Orbitron', monospace;
    font-size: 0.9rem;
    font-weight: 500;
}

.vijest-error i {
    font-size: 1.5rem;
}

.vijest-wrap {
    max-width: 1100px;
    margin: 40px auto;
    padding: 0 24px;
}

/* Back Button - Glass */
.vijest-back {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 28px;
    padding: 10px 22px;
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border: 1px solid var(--glass-border);
    border-radius: 50px;
    color: var(--purple);
    font-weight: 700;
    font-size: 0.85rem;
    letter-spacing: 0.05em;
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    box-shadow: var(--glass-shadow);
}

.vijest-back:hover {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    border-color: transparent;
    transform: translateX(-5px);
    box-shadow: 0 8px 20px rgba(139,0,255,0.2);
}

.vijest-back i { 
    transition: transform 0.2s;
}
.vijest-back:hover i { 
    transform: translateX(-3px);
}

/* Article Card - Glass */
.vijest-article {
    background: var(--bg-card);
    backdrop-filter: blur(12px);
    border-radius: 32px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    margin-bottom: 40px;
    transition: all 0.4s var(--transition-smooth);
}

.vijest-article-header {
    padding: 36px 40px 28px;
    border-bottom: 1px solid rgba(139,0,255,0.1);
}

.vijest-article-header h1 {
    font-family: 'Orbitron', monospace;
    font-size: clamp(1.5rem, 4vw, 2.2rem);
    font-weight: 800;
    color: var(--black);
    line-height: 1.3;
    margin: 0 0 20px;
    letter-spacing: -0.02em;
}

.vijest-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
}

.vijest-meta-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 16px;
    background: rgba(139,0,255,0.06);
    border: 1px solid rgba(139,0,255,0.1);
    border-radius: 50px;
    font-size: 0.8rem;
    font-weight: 500;
    color: var(--text-gray);
}

.vijest-meta-badge i { 
    color: var(--red); 
    font-size: 0.75rem;
}

/* Gallery */
.vijest-gallery { 
    padding: 0 40px 28px; 
}

.vijest-gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 16px;
}

.vijest-gallery-grid img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    border-radius: 16px;
    border: 1px solid var(--glass-border);
    cursor: pointer;
    transition: all 0.4s var(--transition-smooth);
}

.vijest-gallery-grid img:hover {
    transform: scale(1.02);
    box-shadow: 0 12px 28px rgba(139,0,255,0.15);
    border-color: var(--purple);
}

/* Featured Image */
.vijest-featured-img { 
    padding: 0 40px 28px; 
    text-align: center; 
}

.vijest-featured-img img {
    max-width: 100%;
    max-height: 480px;
    border-radius: 20px;
    border: 1px solid var(--glass-border);
    box-shadow: var(--glass-shadow);
}

/* Content */
.vijest-content {
    padding: 0 40px 40px;
    font-size: 1rem;
    line-height: 1.8;
    color: var(--text-gray);
}

.vijest-content p { 
    margin-bottom: 18px; 
}

/* More Section */
.vijest-more-section { 
    margin-top: 20px; 
}

.vijest-more-header {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 18px 26px;
    margin-bottom: 28px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    border-left: 4px solid var(--purple);
    display: flex;
    align-items: center;
    gap: 12px;
}

.vijest-more-header i {
    font-size: 1.2rem;
    color: var(--purple);
}

.vijest-more-header h2 {
    font-family: 'Orbitron', monospace;
    font-size: 1.1rem;
    color: var(--black);
    font-weight: 700;
    margin: 0;
    letter-spacing: -0.01em;
}

.vijest-more-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}

@media (max-width: 900px) { 
    .vijest-more-grid { grid-template-columns: repeat(2, 1fr); } 
}
@media (max-width: 600px) { 
    .vijest-more-grid { grid-template-columns: 1fr; } 
}

.vijest-more-card {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    cursor: pointer;
    transition: all 0.4s var(--transition-smooth);
    display: flex;
    flex-direction: column;
}

.vijest-more-card:hover {
    transform: translateY(-6px);
    border-color: var(--purple);
    box-shadow: 0 20px 40px rgba(139,0,255,0.12);
}

.vijest-more-card-img {
    width: 100%;
    height: 170px;
    overflow: hidden;
    background: linear-gradient(135deg, #f5f5f5, #e8e8e8);
    position: relative;
}

.vijest-more-card-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s var(--transition-smooth);
}

.vijest-more-card:hover .vijest-more-card-img img { 
    transform: scale(1.05); 
}

.vijest-more-card-body { 
    padding: 18px; 
    flex-grow: 1; 
    display: flex; 
    flex-direction: column; 
}

.vijest-more-card-body h3 { 
    font-size: 0.95rem; 
    font-weight: 700;
    font-family: 'Orbitron', monospace;
    color: var(--black); 
    line-height: 1.4; 
    margin: 0 0 12px; 
    flex-grow: 1;
    transition: color 0.2s;
}

.vijest-more-card:hover .vijest-more-card-body h3 {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.vijest-more-card-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 12px;
    border-top: 1px solid rgba(139,0,255,0.1);
}

.vijest-more-date {
    font-size: 0.75rem;
    color: var(--text-gray);
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.vijest-more-date i { 
    color: var(--red); 
    font-size: 0.7rem;
}

.vijest-more-link {
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--purple);
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.3s var(--transition-smooth);
}

.vijest-more-card:hover .vijest-more-link { 
    color: var(--red); 
    gap: 8px;
}

/* Modal - Premium */
.vijest-modal {
    display: none;
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.96);
    backdrop-filter: blur(20px);
    z-index: 10000;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.vijest-modal.active { 
    display: flex; 
    animation: modalFadeIn 0.3s var(--transition-smooth);
}

@keyframes modalFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.vijest-modal img {
    max-width: 90vw;
    max-height: 90vh;
    object-fit: contain;
    border-radius: 12px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.3);
}

.vijest-modal-close {
    position: absolute;
    top: 24px; right: 24px;
    width: 48px; height: 48px;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(8px);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: white;
    font-size: 1.3rem;
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    border: 1px solid rgba(255,255,255,0.2);
}

.vijest-modal-close:hover { 
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    transform: rotate(90deg);
}

/* Selection */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive */
@media (max-width: 768px) {
    .vijest-wrap { 
        padding: 0 16px; 
        margin: 24px auto;
    }
    .vijest-article-header { 
        padding: 24px 20px 20px; 
    }
    .vijest-article-header h1 { 
        font-size: 1.4rem; 
    }
    .vijest-gallery { 
        padding: 0 20px 20px; 
    }
    .vijest-featured-img { 
        padding: 0 20px 20px; 
    }
    .vijest-content { 
        padding: 0 20px 28px; 
    }
    .vijest-more-header {
        padding: 14px 18px;
    }
    .vijest-more-header h2 {
        font-size: 0.95rem;
    }
    .vijest-modal-close {
        top: 16px;
        right: 16px;
        width: 40px;
        height: 40px;
    }
}

@media (max-width: 480px) {
    .vijest-back {
        padding: 8px 16px;
        font-size: 0.75rem;
    }
    .vijest-meta-badge {
        font-size: 0.7rem;
        padding: 3px 12px;
    }
}
</style>

<!-- MODAL -->
<div id="vijestModal" class="vijest-modal" onclick="if(event.target===this) zatvoriVijestModal()">
    <span class="vijest-modal-close" onclick="zatvoriVijestModal()"><i class="fas fa-times"></i></span>
    <img id="vijestModalImg" src="" alt="">
</div>

<div class="vijest-wrap">

    <!-- BACK -->
    <div class="vijest-back" onclick="loadModule('vijesti.php')">
        <i class="fas fa-arrow-left"></i> <?= t('Povratak na vijesti', 'Back to news') ?>
    </div>

    <!-- ČLANAK -->
    <article class="vijest-article">

        <div class="vijest-article-header">
            <h1><?= esc($news['title']) ?></h1>
            <div class="vijest-meta">
                <span class="vijest-meta-badge">
                    <i class="far fa-calendar-alt"></i>
                    <?= date('d.m.Y', strtotime($news['created_at'])) ?>
                </span>
                <?php if (!empty($news['views'])): ?>
                <span class="vijest-meta-badge">
                    <i class="fas fa-eye"></i>
                    <?= (int)$news['views'] + 1 ?> <?= t('pregleda', 'views') ?>
                </span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($images): ?>
            <div class="vijest-gallery">
                <div class="vijest-gallery-grid">
                    <?php foreach ($images as $img): ?>
                        <img src="<?= $uploadPath . esc($img['image_path']) ?>"
                             alt="<?= t('Slika galerije', 'Gallery image') ?>"
                             loading="lazy"
                             onclick="otvoriVijestModal(this.src)"
                             onerror="this.src='<?= $baseUrl ?>/assets/img/news-placeholder.jpg'">
                    <?php endforeach; ?>
                </div>
            </div>
        <?php elseif (!empty($news['featured_image'])): ?>
            <div class="vijest-featured-img">
                <img src="<?= $uploadPath . esc($news['featured_image']) ?>"
                     alt="<?= t('Naslovna slika', 'Featured image') ?>"
                     loading="lazy"
                     onerror="this.src='<?= $baseUrl ?>/assets/img/news-placeholder.jpg'">
            </div>
        <?php endif; ?>

        <div class="vijest-content">
            <?= nl2br(esc($news['content'])) ?>
        </div>

    </article>

    <!-- PROČITAJTE JOŠ -->
    <?php if (!empty($moreNews)): ?>
    <div class="vijest-more-section">
        <div class="vijest-more-header">
            <i class="fas fa-bookmark"></i>
            <h2><?= t('Pročitajte još', 'Read more') ?></h2>
        </div>
        <div class="vijest-more-grid">
            <?php foreach ($moreNews as $mn): ?>
                <?php
                try {
                    $stmtImg2 = $pdo->prepare("SELECT image_path FROM news_images WHERE news_id = ? ORDER BY sort_order ASC LIMIT 1");
                    $stmtImg2->execute([$mn['id']]);
                    $imgMore = $stmtImg2->fetchColumn();
                } catch (Exception $e) {
                    error_log('Greška pri dohvatu slike: ' . $e->getMessage());
                    $imgMore = null;
                }
                if (!$imgMore && !empty($mn['featured_image'])) $imgMore = $mn['featured_image'];
                $imgMoreSrc = $imgMore ? $uploadPath . esc($imgMore) : $baseUrl . '/assets/img/placeholder.jpg';
                ?>
                <article class="vijest-more-card" onclick="loadModule('vijest.php?id=<?= (int)$mn['id'] ?>')">
                    <div class="vijest-more-card-img">
                        <img src="<?= esc($imgMoreSrc) ?>"
                             alt="<?= esc($mn['title']) ?>"
                             loading="lazy"
                             onerror="this.src='<?= $baseUrl ?>/assets/img/news-placeholder.jpg'">
                    </div>
                    <div class="vijest-more-card-body">
                        <h3><?= esc($mn['title']) ?></h3>
                        <div class="vijest-more-card-foot">
                            <span class="vijest-more-date">
                                <i class="far fa-calendar-alt"></i>
                                <?= date('d.m.Y', strtotime($mn['created_at'])) ?>
                            </span>
                            <span class="vijest-more-link"><?= t('Čitaj više', 'Read more') ?> <i class="fas fa-arrow-right"></i></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
window.otvoriVijestModal = function(src) {
    document.getElementById('vijestModalImg').src = src;
    document.getElementById('vijestModal').classList.add('active');
    document.body.style.overflow = 'hidden';
};
window.zatvoriVijestModal = function() {
    document.getElementById('vijestModal').classList.remove('active');
    document.body.style.overflow = '';
};
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') zatvoriVijestModal();
});
</script>