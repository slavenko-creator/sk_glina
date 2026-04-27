<?php
// vijesti.php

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

// DOHVATI 6 OBJAVLJENIH VIJESTI
$stmt = $pdo->prepare("
    SELECT *
    FROM news
    WHERE status = 'published'
    ORDER BY created_at DESC
    LIMIT 6
");
$stmt->execute();
$newsList = $stmt->fetchAll();

// DOHVATI 3 VIJESTI ZA "PROČITAJTE JOŠ"
$moreNews = [];
if (!empty($newsList)) {
    $ids = array_column($newsList, 'id');
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    $stmtMore = $pdo->prepare("
        SELECT *
        FROM news
        WHERE status = 'published'
          AND id NOT IN ($placeholders)
        ORDER BY created_at DESC
        LIMIT 3
    ");
    $stmtMore->execute($ids);
    $moreNews = $stmtMore->fetchAll();
}

$protocol  = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host      = $_SERVER['HTTP_HOST'];
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$baseUrl   = $protocol . '://' . $host . $scriptDir;
$uploadPath = $baseUrl . '/uploads/news/';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ==============================================
   WORLD-CLASS CSS - VIJESTI PAGE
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

.vijesti-wrap {
    max-width: 1280px;
    margin: 40px auto;
    padding: 0 24px;
}

/* Page Header - Glassmorphism */
.vijesti-wrap .page-header {
    background: var(--bg-card);
    backdrop-filter: blur(12px);
    border-radius: 32px;
    padding: 40px 32px;
    margin-bottom: 50px;
    box-shadow: var(--glass-shadow);
    text-align: center;
    border: 1px solid var(--glass-border);
    animation: headerReveal 0.8s var(--transition-smooth) both;
}

@keyframes headerReveal {
    from { opacity: 0; transform: translateY(-30px); }
    to { opacity: 1; transform: translateY(0); }
}

.vijesti-wrap .page-header h1 {
    font-family: 'Orbitron', monospace;
    font-size: clamp(28px, 5vw, 48px);
    margin-bottom: 6px;
    font-weight: 800;
    letter-spacing: -0.02em;
    background: linear-gradient(135deg, var(--black), var(--purple));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.vijesti-wrap .page-header h1 i {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin-right: 12px;
}

.vijesti-wrap .page-header p {
    font-size: 1rem;
    color: var(--text-gray);
    font-weight: 500;
}

/* News Grid */
.vijesti-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 28px;
    margin-bottom: 50px;
}

@media (max-width: 1024px) { 
    .vijesti-grid { grid-template-columns: repeat(2, 1fr); } 
}
@media (max-width: 640px)  { 
    .vijesti-grid { grid-template-columns: 1fr; } 
}

/* News Cards - Glass + Hover */
.vijesti-card {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    display: flex;
    flex-direction: column;
    cursor: pointer;
    transition: all 0.4s var(--transition-smooth);
    position: relative;
}

.vijesti-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--purple), var(--red), var(--yellow));
    transform: scaleX(0);
    transition: transform 0.4s var(--transition-smooth);
    transform-origin: left;
}

.vijesti-card:hover::before {
    transform: scaleX(1);
}

.vijesti-card:hover {
    transform: translateY(-8px);
    border-color: var(--purple);
    box-shadow: 0 20px 40px rgba(139,0,255,0.12);
}

.vijesti-card-img {
    width: 100%;
    height: 220px;
    overflow: hidden;
    background: linear-gradient(135deg, #f5f5f5, #e8e8e8);
    position: relative;
}

.vijesti-card-img::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(139,0,255,0.1), transparent);
    opacity: 0;
    transition: opacity 0.4s;
}

.vijesti-card:hover .vijesti-card-img::after {
    opacity: 1;
}

.vijesti-card-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.6s var(--transition-smooth);
}

.vijesti-card:hover .vijesti-card-img img {
    transform: scale(1.05);
}

.vijesti-card-body {
    padding: 22px;
    display: flex;
    flex-direction: column;
    flex-grow: 1;
}

.vijesti-card-body h3 {
    margin: 0 0 12px;
    font-size: 1.1rem;
    font-weight: 700;
    font-family: 'Orbitron', monospace;
    color: var(--black);
    line-height: 1.4;
    transition: color 0.2s;
}

.vijesti-card:hover .vijesti-card-body h3 {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.vijesti-card-summary {
    color: var(--text-gray);
    font-size: 0.875rem;
    line-height: 1.6;
    flex-grow: 1;
}

.vijesti-card-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid rgba(139,0,255,0.1);
}

.vijesti-card-date {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.75rem;
    color: var(--text-gray);
    background: rgba(139,0,255,0.05);
    padding: 4px 12px;
    border-radius: 30px;
    border: 1px solid rgba(139,0,255,0.1);
}

.vijesti-card-date i { 
    color: var(--red); 
    font-size: 0.7rem;
}

.vijesti-card-views {
    font-size: 0.75rem;
    color: var(--text-gray);
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: rgba(139,0,255,0.05);
    padding: 4px 12px;
    border-radius: 30px;
    border: 1px solid rgba(139,0,255,0.1);
}

.vijesti-card-views i { 
    color: var(--purple); 
    font-size: 0.7rem;
}

.vijesti-read-more {
    color: var(--purple);
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s var(--transition-smooth);
}

.vijesti-card:hover .vijesti-read-more {
    color: var(--red);
    gap: 10px;
}

/* More Section */
.vijesti-more-section { 
    margin-top: 20px; 
}

.vijesti-more-header {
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

.vijesti-more-header i {
    font-size: 1.2rem;
    color: var(--purple);
}

.vijesti-more-header h2 {
    font-family: 'Orbitron', monospace;
    font-size: 1.1rem;
    color: var(--black);
    font-weight: 700;
    margin: 0;
    letter-spacing: -0.01em;
}

/* Empty State */
.vijesti-empty {
    text-align: center;
    padding: 60px 20px;
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 28px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    grid-column: 1/-1;
}

.vijesti-empty i { 
    font-size: 3rem; 
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: block; 
    margin-bottom: 16px; 
}

.vijesti-empty h3 { 
    color: var(--black); 
    margin-bottom: 8px;
    font-family: 'Orbitron', monospace;
    font-size: 1.2rem;
}

.vijesti-empty p { 
    color: var(--text-gray); 
}

/* Selection */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive */
@media (max-width: 768px) {
    .vijesti-wrap { 
        padding: 0 16px; 
        margin: 24px auto;
    }
    .vijesti-wrap .page-header { 
        padding: 28px 20px; 
        margin-bottom: 32px;
    }
    .vijesti-wrap .page-header h1 { 
        font-size: 1.8rem; 
    }
    .vijesti-card-body { 
        padding: 18px; 
    }
    .vijesti-card-body h3 {
        font-size: 1rem;
    }
}

@media (max-width: 480px) {
    .vijesti-wrap .page-header h1 { 
        font-size: 1.5rem; 
    }
    .vijesti-more-header {
        padding: 14px 18px;
    }
    .vijesti-more-header h2 {
        font-size: 0.95rem;
    }
}
</style>

<div class="vijesti-wrap">

    <div class="page-header">
        <h1><i class="fas fa-newspaper"></i> <?= t('Vijesti', 'News') ?></h1>
    </div>

    <div class="vijesti-grid">
        <?php if (empty($newsList)): ?>
            <div class="vijesti-empty">
                <i class="fas fa-newspaper"></i>
                <h3><?= t('Nema objavljenih vijesti', 'No published news') ?></h3>
                <p><?= t('Posjetite nas uskoro.', 'Check back soon.') ?></p>
            </div>
        <?php endif; ?>

        <?php foreach ($newsList as $n): ?>
            <?php
            try {
                $stmtImg = $pdo->prepare("SELECT image_path FROM news_images WHERE news_id = ? ORDER BY sort_order ASC LIMIT 1");
                $stmtImg->execute([$n['id']]);
                $image = $stmtImg->fetchColumn();
            } catch (Exception $e) {
                error_log('Greška pri dohvatu slike: ' . $e->getMessage());
                $image = null;
            }
            if (!$image && !empty($n['featured_image'])) $image = $n['featured_image'];
            $imageSrc = $image ? $uploadPath . esc($image) : $baseUrl . '/assets/img/placeholder.jpg';
            ?>
            <article class="vijesti-card" onclick="loadModule('vijest.php?id=<?= (int)$n['id'] ?>')">
                <div class="vijesti-card-img">
                    <img src="<?= esc($imageSrc) ?>"
                         alt="<?= esc($n['title']) ?>"
                         loading="lazy"
                         onerror="this.src='<?= $baseUrl ?>/assets/img/news-placeholder.jpg'">
                </div>
                <div class="vijesti-card-body">
                    <h3><?= esc($n['title']) ?></h3>
                    <?php if (!empty($n['summary'])): ?>
                        <div class="vijesti-card-summary"><?= esc($n['summary']) ?></div>
                    <?php endif; ?>
                    <div class="vijesti-card-foot">
                        <span class="vijesti-card-date">
                            <i class="far fa-calendar-alt"></i>
                            <?= date('d.m.Y', strtotime($n['created_at'])) ?>
                        </span>
                        <?php if (!empty($n['views'])): ?>
                            <span class="vijesti-card-views">
                                <i class="fas fa-eye"></i> <?= (int)$n['views'] ?>
                            </span>
                        <?php endif; ?>
                        <span class="vijesti-read-more"><?= t('Čitaj više', 'Read more') ?> <i class="fas fa-arrow-right"></i></span>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($moreNews)): ?>
    <div class="vijesti-more-section">
        <div class="vijesti-more-header">
            <i class="fas fa-bookmark"></i>
            <h2><?= t('Pročitajte još', 'Read more') ?></h2>
        </div>
        <div class="vijesti-grid">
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
                <article class="vijesti-card" onclick="loadModule('vijest.php?id=<?= (int)$mn['id'] ?>')">
                    <div class="vijesti-card-img">
                        <img src="<?= esc($imgMoreSrc) ?>"
                             alt="<?= esc($mn['title']) ?>"
                             loading="lazy"
                             onerror="this.src='<?= $baseUrl ?>/assets/img/news-placeholder.jpg'">
                    </div>
                    <div class="vijesti-card-body">
                        <h3><?= esc($mn['title']) ?></h3>
                        <div class="vijesti-card-foot">
                            <span class="vijesti-card-date">
                                <i class="far fa-calendar-alt"></i>
                                <?= date('d.m.Y', strtotime($mn['created_at'])) ?>
                            </span>
                            <span class="vijesti-read-more"><?= t('Čitaj više', 'Read more') ?> <i class="fas fa-arrow-right"></i></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>