<?php
ob_start();

require_once __DIR__ . '/config/database.php';
require_once 'lang_helper.php'; // ← DODANO

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once 'news.php';
require_once 'functions.php';

// HERO SLIKA
$docRoot       = realpath($_SERVER['DOCUMENT_ROOT']);
$projectRoot   = realpath(__DIR__);
$projectPrefix = rtrim(str_replace('\\', '/', str_replace($docRoot, '', $projectRoot)), '/');
$heroBg        = $projectPrefix . '/assets/amanda.jpg'; // default

try {
    $stmtHero = $pdo->query("SELECT image_path FROM hero_image WHERE id = 1 LIMIT 1");
    $heroData = $stmtHero->fetch(PDO::FETCH_ASSOC);

    if ($heroData && !empty($heroData['image_path'])) {
        $heroBg = $heroData['image_path'];
    }
} catch (Exception $e) {
    error_log("Greška pri dohvatu hero slike: " . $e->getMessage());
}

// 3 VIJESTI ZA NASLOVNICU
$stmt = $pdo->prepare("
    SELECT id, title, summary, featured_image
    FROM news
    WHERE status = 'published'
    ORDER BY created_at DESC
    LIMIT 3
");
$stmt->execute();
$homeNews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 6 NASLOVA ZA KLIZEĆU TRAKU
$stmtScroll = $pdo->prepare("
    SELECT id, title
    FROM news
    WHERE status = 'published'
    ORDER BY created_at DESC
    LIMIT 6
");
$stmtScroll->execute();
$scrollNews = $stmtScroll->fetchAll(PDO::FETCH_ASSOC);

// BASE URL
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        || (!empty($_SERVER['HTTP_X_FORWARDED_SSL'])   && $_SERVER['HTTP_X_FORWARDED_SSL']   === 'on')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
$protocol   = $isHttps ? 'https' : 'http';
$host       = $_SERVER['HTTP_HOST'];
$scriptDir  = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$baseUrl    = $protocol . '://' . $host . $scriptDir;
$uploadPath = $baseUrl . '/uploads/news/';

// NATJECANJA
$today = date('Y-m-d');

$stmtPast = $pdo->prepare("
    SELECT * FROM natjecanja
    WHERE datum_zavrsetka < :today AND vidljivo = 1
    ORDER BY datum_zavrsetka DESC LIMIT 1
");
$stmtPast->execute(['today' => $today]);
$pastCompetition = $stmtPast->fetch(PDO::FETCH_ASSOC);

$stmtCurrent = $pdo->prepare("
    SELECT * FROM natjecanja
    WHERE datum_pocetka >= :today AND vidljivo = 1
    ORDER BY datum_pocetka ASC LIMIT 1
");
$stmtCurrent->execute(['today' => $today]);
$currentCompetition = $stmtCurrent->fetch(PDO::FETCH_ASSOC);

$currentStart = $currentCompetition ? $currentCompetition['datum_pocetka'] : $today;
$stmtNext = $pdo->prepare("
    SELECT * FROM natjecanja
    WHERE datum_pocetka > :currentStart AND vidljivo = 1
    ORDER BY datum_pocetka ASC LIMIT 1
");
$stmtNext->execute(['currentStart' => $currentStart]);
$nextCompetition = $stmtNext->fetch(PDO::FETCH_ASSOC);

$competitions = [$pastCompetition, $currentCompetition, $nextCompetition];

// OTVORENE PRIJAVE
$stmtOtvorene = $pdo->prepare("
    SELECT * FROM natjecanja
    WHERE status = 'otvorene_prijave' AND vidljivo = 1
    ORDER BY datum_pocetka ASC
");
$stmtOtvorene->execute();
$otvorenaNatjecanja = $stmtOtvorene->fetchAll(PDO::FETCH_ASSOC);

?><!DOCTYPE html>
<html lang="<?= $isEn ? 'en' : 'hr' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('Streličarski klub Glina', 'Archery Club Glina') ?></title>

<link rel="icon" type="image/png" href="assets/skglina.png">
<link rel="apple-touch-icon" href="assets/skglina.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Playfair+Display:ital,wght@0,700;1,400&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">

<style>
/* ============================================================
   CSS VARIABLES & RESET
   ============================================================ */
:root {
    --navy:        #001428;
    --navy-mid:    #002B5C;
    --navy-light:  #0a2447;
    --gold:        #FFD700;
    --gold-warm:   #e6c200;
    --gold-pale:   rgba(255,215,0,0.12);
    --cream:       #F7F4EE;
    --white:       #ffffff;
    --text:        #0f1923;
    --text-muted:  #6b7280;
    --border:      rgba(0,43,92,0.10);
    --shadow-sm:   0 2px 10px rgba(0,20,40,0.07);
    --shadow-md:   0 8px 32px rgba(0,20,40,0.12);
    --shadow-lg:   0 24px 64px rgba(0,20,40,0.18);
    --shadow-gold: 0 8px 32px rgba(255,215,0,0.20);
    --ease:        cubic-bezier(0.4, 0, 0.2, 1);
    --ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--cream);
    color: var(--text);
    line-height: 1.6;
    overflow-x: hidden;
    -webkit-font-smoothing: antialiased;
}

/* ============================================================
   HERO
   ============================================================ */
.hero {
    position: relative;
    min-height: 54svh;
    display: flex;
    align-items: center;
    overflow: hidden;
    background: var(--navy);
}

.hero-bg {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    opacity: 0.35;
    transform: scale(1.05);
    animation: heroBgDrift 20s ease-in-out infinite alternate;
}

@keyframes heroBgDrift {
    from { transform: scale(1.05) translateX(0); }
    to   { transform: scale(1.08) translateX(-1%); }
}

.hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(
        125deg,
        rgba(0,20,40,0.68) 0%,
        rgba(0,43,92,0.50) 45%,
        rgba(0,10,25,0.62) 100%
    );
}

/* Archery target decoration */
.hero-target {
    position: absolute;
    right: -5vw;
    top: 50%;
    transform: translateY(-50%);
    width: min(65vw, 640px);
    height: min(65vw, 640px);
    opacity: 0.07;
    animation: targetSpin 80s linear infinite;
}

@keyframes targetSpin {
    from { transform: translateY(-50%) rotate(0deg); }
    to   { transform: translateY(-50%) rotate(360deg); }
}

.hero-target-inner {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    border: 2px solid var(--gold);
    position: absolute;
    top: 50%;
    left: 50%;
}

/* Noise grain overlay */
.hero::after {
    content: '';
    position: absolute;
    inset: 0;
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E");
    pointer-events: none;
    opacity: 0.4;
}

.hero-content {
    position: relative;
    z-index: 2;
    padding: 100px clamp(24px, 7vw, 120px) 80px;
    max-width: 900px;
    animation: heroEntrance 1.1s var(--ease) both;
}

@keyframes heroEntrance {
    from { opacity: 0; transform: translateY(30px); }
    to   { opacity: 1; transform: translateY(0); }
}

.hero-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    font-family: 'DM Sans', sans-serif;
    font-size: clamp(11px, 1.2vw, 14px);
    font-weight: 500;
    letter-spacing: 0.25em;
    color: var(--gold);
    text-transform: uppercase;
    margin-bottom: 24px;
    animation: heroEntrance 0.9s 0.2s var(--ease) both;
}

.hero-eyebrow::before {
    content: '';
    width: 40px;
    height: 2px;
    background: var(--gold);
    display: block;
}

.hero-title {
    display: flex;
    flex-direction: column;
    line-height: 0.9;
    margin-bottom: 40px;
}

.hero-line {
    font-family: 'Bebas Neue', sans-serif;
    font-size: clamp(64px, 11vw, 148px);
    color: var(--white);
    letter-spacing: 0.02em;
    display: block;
}

.hero-line:nth-child(1) { animation: heroLine 0.9s 0.35s var(--ease) both; }
.hero-line:nth-child(2) { animation: heroLine 0.9s 0.5s  var(--ease) both; }
.hero-line:nth-child(3) { animation: heroLine 0.9s 0.65s var(--ease) both; }

@keyframes heroLine {
    from { opacity: 0; transform: translateX(-40px); }
    to   { opacity: 1; transform: translateX(0); }
}

.hero-line--outline {
    color: transparent;
    -webkit-text-stroke: 2px var(--gold);
}

.hero-desc {
    font-family: 'DM Sans', sans-serif;
    font-size: clamp(15px, 1.5vw, 18px);
    color: rgba(255,255,255,0.65);
    font-weight: 300;
    margin-bottom: 48px;
    max-width: 460px;
    letter-spacing: 0.01em;
    animation: heroEntrance 0.9s 0.8s var(--ease) both;
}

.hero-cta {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 16px 36px;
    background: var(--gold);
    color: var(--navy);
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    font-size: 14px;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    text-decoration: none;
    border-radius: 2px;
    transition: all 0.3s var(--ease-spring);
    animation: heroEntrance 0.9s 0.95s var(--ease) both;
    position: relative;
    overflow: hidden;
}

.hero-cta::before {
    content: '';
    position: absolute;
    inset: 0;
    background: var(--white);
    transform: translateX(-101%);
    transition: transform 0.4s var(--ease);
}

.hero-cta:hover::before { transform: translateX(0); }
.hero-cta:hover { color: var(--navy); transform: translateY(-2px); box-shadow: var(--shadow-gold); }
.hero-cta span { position: relative; z-index: 1; }

/* Scroll indicator */
.hero-scroll {
    position: absolute;
    bottom: 36px;
    left: clamp(24px, 7vw, 120px);
    z-index: 2;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    animation: heroEntrance 0.9s 1.2s var(--ease) both;
}

.hero-scroll span {
    font-size: 10px;
    letter-spacing: 0.3em;
    color: rgba(255,255,255,0.4);
    text-transform: uppercase;
    writing-mode: vertical-lr;
}

.hero-scroll-line {
    width: 1px;
    height: 60px;
    background: linear-gradient(to bottom, rgba(255,215,0,0.6), transparent);
    animation: scrollPulse 2s ease-in-out infinite;
}

@keyframes scrollPulse {
    0%,100% { opacity: 0.4; transform: scaleY(1); }
    50%      { opacity: 1;   transform: scaleY(0.7); }
}

/* Stats strip */
.hero-stats {
    position: absolute;
    bottom: 0;
    right: 0;
    z-index: 2;
    display: flex;
    animation: heroEntrance 0.9s 1.1s var(--ease) both;
}

.hero-stat {
    padding: 20px 32px;
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(20px);
    border-top: 1px solid rgba(255,215,0,0.3);
    border-left: 1px solid rgba(255,255,255,0.06);
    text-align: center;
}

.hero-stat-num {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 36px;
    color: var(--gold);
    line-height: 1;
    display: block;
}

.hero-stat-label {
    font-size: 11px;
    letter-spacing: 0.15em;
    color: rgba(255,255,255,0.5);
    text-transform: uppercase;
    display: block;
    margin-top: 4px;
}

/* ============================================================
   NEWS TICKER
   ============================================================ */
.scrolling-news {
    background: var(--navy);
    overflow: hidden;
    white-space: nowrap;
    padding: 0;
    position: relative;
    width: 100%;
    border-top: 1px solid rgba(255,215,0,0.3);
    border-bottom: 1px solid rgba(255,215,0,0.15);
    display: flex;
    align-items: stretch;
}

.ticker-label {
    flex-shrink: 0;
    background: var(--gold);
    color: var(--navy);
    font-family: 'Bebas Neue', sans-serif;
    font-size: 13px;
    letter-spacing: 0.15em;
    padding: 12px 20px;
    display: flex;
    align-items: center;
    gap: 8px;
    z-index: 2;
}

.ticker-label::after {
    content: '';
    position: absolute;
    right: -12px;
    top: 0;
    width: 0;
    height: 100%;
    border-left: 12px solid var(--gold);
    border-top: 100px solid transparent;
}

.ticker-wrapper-outer {
    overflow: hidden;
    flex: 1;
    padding: 11px 0;
}

.scrolling-wrapper {
    display: inline-block;
    white-space: nowrap;
    animation: scrollNews 55s linear infinite;
}

.scrolling-wrapper a {
    display: inline-flex;
    align-items: center;
    gap: 16px;
    padding: 0 32px;
    font-size: 13px;
    font-weight: 500;
    letter-spacing: 0.03em;
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    cursor: pointer;
    transition: color 0.2s;
}

.scrolling-wrapper a::after {
    content: '◆';
    font-size: 5px;
    color: var(--gold);
    opacity: 0.5;
}

.scrolling-wrapper a:hover { color: var(--gold); }

@keyframes scrollNews {
    0%   { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}

/* ============================================================
   SECTION DIVIDER
   ============================================================ */
.section-divider {
    width: 100%;
    height: 60px;
    background: var(--navy);
    clip-path: polygon(0 0, 100% 0, 100% 30%, 0 100%);
    margin-bottom: -2px;
}

/* ============================================================
   MAIN LAYOUT
   ============================================================ */
main#content {
    width: 100%;
    max-width: 1260px;
    margin: 0 auto;
    padding: clamp(32px, 5vw, 64px) clamp(16px, 4vw, 40px);
    display: flex;
    flex-direction: column;
    gap: 72px;
}

/* ============================================================
   SECTION COMPONENT
   ============================================================ */
.hp-section {}

.hp-section-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 36px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--border);
    position: relative;
    gap: 16px;
}



.hp-section-title {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.hp-section-eyebrow {
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 0.25em;
    text-transform: uppercase;
    color: var(--gold-warm);
    display: flex;
    align-items: center;
    gap: 8px;
}

.hp-section-eyebrow::before {
    content: '';
    width: 24px;
    height: 2px;
    background: var(--gold);
    display: block;
}

.hp-section-h2 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(22px, 3vw, 32px);
    font-weight: 700;
    color: var(--navy);
    line-height: 1.2;
}

.hp-section-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--navy-mid);
    cursor: pointer;
    text-decoration: none;
    padding: 10px 20px;
    border: 1.5px solid var(--border);
    border-radius: 2px;
    transition: all 0.25s var(--ease);
    white-space: nowrap;
    flex-shrink: 0;
}

.hp-section-link:hover {
    background: var(--navy-mid);
    border-color: var(--navy-mid);
    color: var(--gold);
    transform: translateX(4px);
}

.hp-section-link i { font-size: 11px; transition: transform 0.25s; }
.hp-section-link:hover i { transform: translateX(4px); }

/* ============================================================
   NEWS CARDS
   ============================================================ */
.news-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr));
    gap: 24px;
}

.news-card {
    background: var(--white);
    border-radius: 4px;
    overflow: hidden;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--border);
    transition: transform 0.35s var(--ease), box-shadow 0.35s var(--ease), border-color 0.35s;
    position: relative;
}

.news-card::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 0;
    height: 3px;
    background: var(--gold);
    transition: width 0.4s var(--ease);
}

.news-card:hover {
    transform: translateY(-6px);
    box-shadow: var(--shadow-lg);
    border-color: transparent;
}

.news-card:hover::after { width: 100%; }

.news-card-img {
    width: 100%;
    aspect-ratio: 16/9;
    overflow: hidden;
    background: var(--navy);
    position: relative;
}

.news-card-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.6s var(--ease), filter 0.4s;
    filter: brightness(0.95) saturate(0.9);
}

.news-card:hover .news-card-img img {
    transform: scale(1.06);
    filter: brightness(1) saturate(1.1);
}

.news-card-tag {
    position: absolute;
    top: 14px;
    left: 14px;
    background: var(--gold);
    color: var(--navy);
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    padding: 4px 10px;
    border-radius: 2px;
}

.news-body {
    padding: 22px 22px 24px;
    display: flex;
    flex-direction: column;
    flex-grow: 1;
}

.news-body h3 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(16px, 1.5vw, 19px);
    font-weight: 700;
    color: var(--navy);
    line-height: 1.35;
    margin-bottom: 10px;
    transition: color 0.2s;
}

.news-card:hover .news-body h3 { color: var(--navy-mid); }

.news-body p {
    font-size: 14px;
    color: var(--text-muted);
    line-height: 1.65;
    flex-grow: 1;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.news-card-foot {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid var(--border);
}

.news-read-more {
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--navy-mid);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: gap 0.25s, color 0.25s;
}

.news-card:hover .news-read-more {
    color: var(--gold-warm);
    gap: 10px;
}

/* ============================================================
   COMPETITION CARDS
   ============================================================ */
.competition-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr));
    gap: 20px;
}

.card-competition {
    background: var(--white);
    border-radius: 4px;
    border: 1px solid var(--border);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    cursor: pointer;
    transition: transform 0.35s var(--ease), box-shadow 0.35s var(--ease);
    position: relative;
}

.card-competition::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: var(--border);
    transition: background 0.3s;
}

.card-competition:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
}

.card-competition.is-past::before   { background: #94a3b8; }
.card-competition.is-current::before { background: #22c55e; }
.card-competition.is-next::before   { background: var(--gold); }

.card-competition-header {
    padding: 18px 18px 14px 22px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}

.card-competition h4 {
    font-family: 'Playfair Display', serif;
    font-size: 15px;
    font-weight: 700;
    color: var(--navy);
    line-height: 1.35;
}

.card-competition-status {
    flex-shrink: 0;
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    padding: 4px 10px;
    border-radius: 2px;
}

.status-past    { background: #f1f5f9; color: #64748b; }
.status-current { background: #dcfce7; color: #15803d; }
.status-next    { background: #fefce8; color: #a16207; }
.status-open    { background: #dcfce7; color: #15803d; }

.card-competition-body { padding: 14px 18px 18px 22px; }

.card-competition-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 8px;
    line-height: 1.4;
}

.card-competition-row:last-child { margin-bottom: 0; }

.card-competition-row i {
    color: var(--gold-warm);
    width: 14px;
    flex-shrink: 0;
    margin-top: 2px;
}

.card-competition-row strong { color: var(--navy-mid); font-weight: 600; }

/* ============================================================
   OPEN REGISTRATIONS
   ============================================================ */
.open-reg-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr));
    gap: 20px;
}

.card-open-reg {
    background: var(--navy);
    border-radius: 4px;
    overflow: hidden;
    cursor: pointer;
    transition: transform 0.35s var(--ease), box-shadow 0.35s var(--ease);
    position: relative;
}

.card-open-reg::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: var(--gold);
}

.card-open-reg:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 48px rgba(0,20,40,0.35);
}

.card-open-reg-header {
    padding: 20px 20px 14px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}

.card-open-reg h4 {
    font-family: 'Playfair Display', serif;
    font-size: 15px;
    font-weight: 700;
    color: var(--white);
    line-height: 1.35;
}

.card-open-reg-body { padding: 14px 20px 20px; }

.card-open-reg-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 13px;
    color: rgba(255,255,255,0.6);
    margin-bottom: 8px;
    line-height: 1.4;
}

.card-open-reg-row:last-child { margin-bottom: 0; }
.card-open-reg-row i { color: var(--gold); width: 14px; flex-shrink: 0; margin-top: 2px; }
.card-open-reg-row strong { color: rgba(255,255,255,0.9); }

/* ============================================================
   SPONSORS
   ============================================================ */
.sponzori-preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 16px;
    align-items: center;
}

.sponzor-preview-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 4px;
    padding: 24px 16px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    cursor: pointer;
    transition: all 0.35s var(--ease);
    min-height: 110px;
}

.sponzor-preview-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-md);
    border-color: var(--gold);
}

.sponzor-preview-card img {
    max-width: 100%;
    max-height: 56px;
    width: auto;
    height: auto;
    object-fit: contain;
    filter: grayscale(40%) opacity(0.8);
    transition: filter 0.35s;
}

.sponzor-preview-card:hover img { filter: grayscale(0%) opacity(1); }

.sponzor-preview-name {
    font-size: 12px;
    font-weight: 600;
    color: var(--text-muted);
    text-align: center;
    line-height: 1.3;
}

.sponzor-preview-badge {
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 3px 10px;
    border-radius: 2px;
}

.sponzor-preview-badge.generalni { background: var(--navy);    color: var(--gold); }
.sponzor-preview-badge.zlatni    { background: var(--gold);    color: var(--navy); }
.sponzor-preview-badge.srebrni   { background: #e2e8f0;        color: #475569; }
.sponzor-preview-badge.broncani  { background: #fed7aa;        color: #9a3412; }
.sponzor-preview-badge.ostalo    { background: #f1f5f9;        color: #64748b; }

.sponzori-loading {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-muted);
    font-size: 14px;
    grid-column: 1 / -1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.sponzori-loading i { color: var(--gold); font-size: 1.2rem; }

/* ============================================================
   FOOTER
   ============================================================ */
footer {
    background: var(--navy);
    color: rgba(255,255,255,0.55);
    padding: 48px clamp(24px, 7vw, 80px) 36px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    position: relative;
    overflow: hidden;
}

footer::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(to right, transparent, var(--gold), transparent);
}

.footer-brand {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 28px;
    letter-spacing: 0.15em;
    color: var(--white);
}

.footer-brand span { color: var(--gold); }

footer p { font-size: 13px; letter-spacing: 0.02em; }

footer a {
    color: var(--gold);
    text-decoration: none;
    font-size: 12px;
    font-weight: 500;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 6px 16px;
    border: 1px solid rgba(255,215,0,0.3);
    border-radius: 2px;
    transition: all 0.25s;
}

footer a:hover {
    background: var(--gold);
    color: var(--navy);
}

/* ============================================================
   SCROLL ANIMATIONS
   ============================================================ */
.reveal {
    opacity: 0;
    transform: translateY(24px);
    transition: opacity 0.65s var(--ease), transform 0.65s var(--ease);
}

.reveal.revealed {
    opacity: 1;
    transform: translateY(0);
}

.reveal-stagger .news-card,
.reveal-stagger .card-competition,
.reveal-stagger .card-open-reg,
.reveal-stagger .sponzor-preview-card {
    opacity: 0;
    transform: translateY(20px);
    transition: opacity 0.5s var(--ease), transform 0.5s var(--ease);
}

.reveal-stagger.revealed .news-card:nth-child(1) { transition-delay: 0s;    opacity:1; transform:none; }
.reveal-stagger.revealed .news-card:nth-child(2) { transition-delay: 0.1s;  opacity:1; transform:none; }
.reveal-stagger.revealed .news-card:nth-child(3) { transition-delay: 0.2s;  opacity:1; transform:none; }
.reveal-stagger.revealed .card-competition:nth-child(1) { transition-delay: 0s;    opacity:1; transform:none; }
.reveal-stagger.revealed .card-competition:nth-child(2) { transition-delay: 0.1s;  opacity:1; transform:none; }
.reveal-stagger.revealed .card-competition:nth-child(3) { transition-delay: 0.2s;  opacity:1; transform:none; }
.reveal-stagger.revealed .card-open-reg:nth-child(n)    { opacity:1; transform:none; }
.reveal-stagger.revealed .sponzor-preview-card:nth-child(n){ opacity:1; transform:none; }

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 640px) {
    .hero-stats { display: none; }
    .hero-stat  { padding: 14px 20px; }
    .hero-scroll { display: none; }
    .hp-section-header { flex-direction: column; align-items: flex-start; }
    .hp-section-header::before { display: none; }
    .ticker-label { font-size: 11px; padding: 10px 14px; }
}

@media (min-width: 640px) and (max-width: 1024px) {
    .hero-stats { bottom: 0; }
}

@media (min-width: 1024px) {
    .news-grid { grid-template-columns: repeat(3, 1fr); }
    .competition-grid { grid-template-columns: repeat(3, 1fr); }
}

/* ============================================================
   PRINT
   ============================================================ */
@media print {
    .hero, .scrolling-news, .section-divider, footer { display: none; }
    body { background: white; }
}

@supports (-webkit-touch-callout: none) {
    .hero-bg { background-attachment: scroll; }
}
</style>

<script>
/* ============================================================
   GLOBALNE FUNKCIJE ZA SVE MODULE — NE DIRATI
   ============================================================ */

window.toggleClub = function(headerElement) {
    var card = headerElement.closest('.club-card');
    if (!card) return;
    var panel = card.querySelector('.details-panel');
    var arrow = card.querySelector('.arrow');
    if (!panel || !arrow) return;
    document.querySelectorAll('.club-card').forEach(function(otherCard) {
        if (otherCard !== card) {
            var otherPanel = otherCard.querySelector('.details-panel');
            var otherArrow = otherCard.querySelector('.arrow');
            if (otherPanel) otherPanel.classList.remove('open');
            if (otherArrow) otherArrow.classList.remove('rotated');
        }
    });
    panel.classList.toggle('open');
    arrow.classList.toggle('rotated');
};

window.initModule = function() {
    setTimeout(function() {
        document.querySelectorAll('.club-card, .details-panel, .arrow').forEach(function(el) {
            el.style.transform = 'translateZ(0)';
            setTimeout(function() { el.style.transform = ''; }, 10);
        });
    }, 50);
};

function _executeScripts(container) {
    var scripts = Array.from(container.querySelectorAll('script'));
    scripts.forEach(function(oldScript) {
        var newScript = document.createElement('script');
        if (oldScript.src) {
            newScript.src = oldScript.src;
            document.body.appendChild(newScript);
        } else {
            newScript.textContent = oldScript.textContent;
            document.body.appendChild(newScript);
            document.body.removeChild(newScript);
        }
    });
    if (typeof window.initModule === 'function') {
        setTimeout(function() { window.initModule(); }, 100);
    }
}

window.loadModule = function(file) {
    console.log('Učitavam modul:', file);
    var lang = localStorage.getItem('hss_lang') ||
               document.querySelector('meta[name="page-lang"]')?.getAttribute('content') || 'hr';
    var separator = file.indexOf('?') !== -1 ? '&' : '?';
    var fileWithLang = file + separator + 'lang=' + lang;

    var contentDiv = document.getElementById('content');
    contentDiv.innerHTML = '<div style="padding:80px 40px;text-align:center;color:#64748b;">'
        + '<i class="fas fa-circle-notch fa-spin" style="font-size:2.5rem;color:#FFD700;display:block;margin-bottom:16px;"></i>'
        + (lang === 'en' ? 'Loading...' : 'Učitavam...')
        + '</div>';

    fetch(fileWithLang)
        .then(function(response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.text();
        })
        .then(function(html) {
            contentDiv.innerHTML = html;
            _executeScripts(contentDiv);
        })
        .catch(function(err) {
            console.error('Greška pri učitavanju modula:', err);
            contentDiv.innerHTML = '<div style="background:#fee2e2;color:#991b1b;border-left:4px solid #ef4444;padding:20px 24px;border-radius:4px;margin:24px;">'
                + (lang === 'en' ? 'Error loading: ' : 'Greška pri učitavanju: ') + err.message + '</div>';
        });
};

function loadModule(file) {
    window.loadModule(file);
}

document.addEventListener('submit', function(e) {
    var form = e.target;
    var contentDiv = document.getElementById('content');
    if (!contentDiv || !contentDiv.contains(form)) return;
    e.preventDefault();
    var url = form.getAttribute('action') || window.location.href;
    var formData = new FormData(form);
    var lang = localStorage.getItem('hss_lang') || 'hr';
    contentDiv.innerHTML = '<div style="padding:80px 40px;text-align:center;color:#64748b;">'
        + '<i class="fas fa-circle-notch fa-spin" style="font-size:2.5rem;color:#FFD700;display:block;margin-bottom:16px;"></i>'
        + (lang === 'en' ? 'Loading...' : 'Učitavam...')
        + '</div>';
    fetch(url, { method: 'POST', body: formData, credentials: 'same-origin' })
        .then(function(response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.text();
        })
        .then(function(html) {
            contentDiv.innerHTML = html;
            _executeScripts(contentDiv);
        })
        .catch(function(err) {
            console.error('Form submit greška:', err);
            contentDiv.innerHTML = '<div style="background:#fee2e2;color:#991b1b;border-left:4px solid #ef4444;padding:20px 24px;border-radius:4px;margin:24px;">Greška: ' + err.message + '</div>';
        });
}, true);

document.addEventListener('DOMContentLoaded', function() {
    // Scrolling news pause on hover
    var scrollingNews    = document.querySelector('.scrolling-news');
    var scrollingWrapper = document.querySelector('.scrolling-wrapper');
    if (scrollingNews && scrollingWrapper) {
        scrollingNews.addEventListener('mouseenter', function() { scrollingWrapper.style.animationPlayState = 'paused'; });
        scrollingNews.addEventListener('mouseleave', function() { scrollingWrapper.style.animationPlayState = 'running'; });
        scrollingNews.addEventListener('touchstart', function() { scrollingWrapper.style.animationPlayState = 'paused'; });
        scrollingNews.addEventListener('touchend',   function() {
            setTimeout(function() { scrollingWrapper.style.animationPlayState = 'running'; }, 2000);
        });
    }

    // Intersection Observer — scroll reveal
    var revealEls = document.querySelectorAll('.reveal, .reveal-stagger');
    if ('IntersectionObserver' in window && revealEls.length) {
        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });
        revealEls.forEach(function(el) { observer.observe(el); });
    } else {
        revealEls.forEach(function(el) { el.classList.add('revealed'); });
    }

    // Archery target rings
    var targetEl = document.querySelector('.hero-target');
    if (targetEl) {
        var sizes = [100, 80, 60, 42, 26, 12];
        sizes.forEach(function(s) {
            var ring = document.createElement('div');
            ring.className = 'hero-target-inner';
            ring.style.cssText = 'width:'+s+'%;height:'+s+'%;transform:translate(-50%,-50%);';
            targetEl.appendChild(ring);
        });
        // Crosshairs
        ['horizontal','vertical'].forEach(function(dir) {
            var line = document.createElement('div');
            line.style.cssText = 'position:absolute;background:rgba(255,215,0,0.6);'
                + (dir === 'horizontal'
                    ? 'width:100%;height:1px;top:50%;left:0;transform:translateY(-50%);'
                    : 'width:1px;height:100%;left:50%;top:0;transform:translateX(-50%);');
            targetEl.appendChild(line);
        });
    }

    var resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            var nav = document.querySelector('nav');
            if (nav) { nav.style.display = 'none'; nav.offsetHeight; nav.style.display = ''; }
        }, 250);
    });
});

// SPONZORI PREVIEW
(function() {
    var lang = localStorage.getItem('hss_lang') || '<?= $lang ?>';
    fetch('api/sponzori.php')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            var container = document.getElementById('sponzori-preview');
            if (!container) return;

            if (!data.status || data.status !== 'success' || !data.data || data.data.length === 0) {
                container.innerHTML = '<div class="sponzori-loading">'
                    + (lang === 'en' ? 'No sponsors at the moment.' : 'Trenutno nema sponzora.')
                    + '</div>';
                return;
            }

            var redoslijed = { generalni: 1, zlatni: 2, srebrni: 3, broncani: 4, ostalo: 5 };
            var sponzori = data.data.sort(function(a, b) {
                return (redoslijed[a.razina] || 9) - (redoslijed[b.razina] || 9);
            });

            var razinaLabels = {
                generalni: lang === 'en' ? 'General'  : 'Generalni',
                zlatni:    lang === 'en' ? 'Gold'     : 'Zlatni',
                srebrni:   lang === 'en' ? 'Silver'   : 'Srebrni',
                broncani:  lang === 'en' ? 'Bronze'   : 'Brončani',
                ostalo:    lang === 'en' ? 'Other'    : 'Ostalo',
            };

            var html = '';
            sponzori.forEach(function(s) {
                var inicijal = (s.naziv || '?').charAt(0).toUpperCase();
                var placeholder = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='60' viewBox='0 0 120 60'%3E%3Crect width='120' height='60' fill='%23f1f5f9'/%3E%3Ctext x='50%25' y='50%25' font-size='22' font-family='Arial' fill='%2394a3b8' text-anchor='middle' dy='.3em'%3E" + inicijal + "%3C/text%3E%3C/svg%3E";
                var logoSrc = s.logo || placeholder;
                var razina  = s.razina || 'ostalo';
                var naziv   = s.naziv  || '';
                var razinaLabel = razinaLabels[razina] || razina;

                html += '<div class="sponzor-preview-card" onclick="loadModule(\'sponzori.php\')" title="' + naziv + '">';
                html += '<img src="' + logoSrc + '" alt="' + naziv + '" onerror="this.onerror=null;this.src=\'' + placeholder + '\'">';
                html += '<div class="sponzor-preview-name">' + naziv + '</div>';
                html += '<span class="sponzor-preview-badge ' + razina + '">' + razinaLabel + '</span>';
                html += '</div>';
            });

            container.innerHTML = html;

            // Re-trigger stagger for newly injected cards
            var grid = container.closest('.reveal-stagger');
            if (grid && !grid.classList.contains('revealed')) {
                grid.classList.add('revealed');
            }
        })
        .catch(function() {
            var container = document.getElementById('sponzori-preview');
            if (container) container.innerHTML = '<div class="sponzori-loading">'
                + (lang === 'en' ? 'Error loading sponsors.' : 'Greška pri učitavanju sponzora.')
                + '</div>';
        });
})();

console.log('Globalne funkcije učitane');
</script>
</head>
<body>

<?php require_once 'header.php'; ?>

<!-- ============================================================
     HERO
     ============================================================ -->
<div class="hero">

    <div class="hero-bg" style="background-image: url('<?= htmlspecialchars($heroBg) ?>');"></div>
    <div class="hero-overlay"></div>
    <div class="hero-target"></div>

    <div class="hero-content">
        <span class="hero-eyebrow"><?= t('STRELIČARSKI KLUB GLINA', 'ARCHERY CLUB GLINA') ?></span>
        <h1 class="hero-title">
            <span class="hero-line"><?= t('MALI KLUB', 'SMALL CLUB') ?></span>
            <span class="hero-line"><?= t('ZA VELIKE', 'FOR GREAT') ?></span>
            <span class="hero-line hero-line--outline"><?= t('USPJEHE', 'SUCCESS') ?></span>
        </h1>
        <p class="hero-desc"><?= t(
            'Preciznost, disciplina i strast — vrijednosti koje nas definiraju od prvog ispaljivanja.',
            'Precision, discipline and passion — the values that define us from the very first shot.'
        ) ?></p>
        <a href="index.php" class="hero-cta">
            <span><?= t('Povratak na naslovnicu', 'Back to homepage') ?></span>
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>

    <div class="hero-scroll">
        <div class="hero-scroll-line"></div>
        <span>scroll</span>
    </div>

</div>

<!-- ============================================================
     KLIZEĆA TRAKA VIJESTI
     ============================================================ -->
<div class="scrolling-news">
    <div class="ticker-label">
        <i class="fas fa-bolt"></i>
        <?= t('VIJESTI', 'NEWS') ?>
    </div>
    <div class="ticker-wrapper-outer">
        <div class="scrolling-wrapper">
            <?php for ($i = 0; $i < 2; $i++): foreach ($scrollNews as $sn): ?>
                <a onclick="loadModule('vijest.php?id=<?= (int)$sn['id'] ?>')"><?= htmlspecialchars($sn['title']) ?></a>
            <?php endforeach; endfor; ?>
        </div>
    </div>
</div>

<!-- ============================================================
     GLAVNI SADRŽAJ
     ============================================================ -->
<main id="content">

    <!-- VIJESTI -->
    <section class="hp-section">
        <div class="hp-section-header reveal" data-num="01">
            <div class="hp-section-title">
                <span class="hp-section-eyebrow"><i class="fas fa-newspaper"></i> <?= t('Najnovije', 'Latest') ?></span>
                <h2 class="hp-section-h2"><?= t('Vijesti i obavijesti', 'News & announcements') ?></h2>
            </div>
            <a class="hp-section-link" onclick="loadModule('vijesti.php')">
                <?= t('Sve vijesti', 'All news') ?> <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="news-grid reveal-stagger">
            <?php foreach ($homeNews as $n): ?>
                <?php
                $stmtImg = $pdo->prepare("SELECT image_path FROM news_images WHERE news_id = ? ORDER BY sort_order ASC LIMIT 1");
                $stmtImg->execute([$n['id']]);
                $img = $stmtImg->fetchColumn();
                if (!$img && !empty($n['featured_image'])) $img = $n['featured_image'];
                $imgSrc = $img ? $uploadPath . htmlspecialchars($img) : $baseUrl . '/assets/img/news-placeholder.jpg';
                ?>
                <article class="news-card" onclick="loadModule('vijest.php?id=<?= (int)$n['id'] ?>')">
                    <div class="news-card-img">
                        <img src="<?= $imgSrc ?>"
                             alt="<?= htmlspecialchars($n['title']) ?>"
                             loading="lazy"
                             onerror="this.src='<?= $baseUrl ?>/assets/img/news-placeholder.jpg'">
                        <span class="news-card-tag"><?= t('Vijest', 'News') ?></span>
                    </div>
                    <div class="news-body">
                        <h3><?= htmlspecialchars($n['title']) ?></h3>
                        <?php if (!empty($n['summary'])): ?>
                            <p><?= htmlspecialchars($n['summary']) ?></p>
                        <?php endif; ?>
                        <div class="news-card-foot">
                            <span class="news-read-more">
                                <?= t('Čitaj više', 'Read more') ?> <i class="fas fa-arrow-right"></i>
                            </span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- KALENDAR NATJECANJA -->
    <section class="hp-section">
        <div class="hp-section-header reveal" data-num="02">
            <div class="hp-section-title">
                <span class="hp-section-eyebrow"><i class="fas fa-trophy"></i> <?= t('Natjecanja', 'Competitions') ?></span>
                <h2 class="hp-section-h2"><?= t('Kalendar natjecanja', 'Competition calendar') ?></h2>
            </div>
            <a class="hp-section-link" onclick="loadModule('kalendar.php')">
                <?= t('Puni kalendar', 'Full calendar') ?> <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="competition-grid reveal-stagger">
            <?php
            $compMeta = [
                ['label' => t('Prethodno',  'Previous'), 'cls' => 'status-past',    'icon' => 'fa-flag-checkered', 'cardCls' => 'is-past'],
                ['label' => t('Nadolazeće', 'Upcoming'), 'cls' => 'status-current', 'icon' => 'fa-calendar-check', 'cardCls' => 'is-current'],
                ['label' => t('Sljedeće',   'Next'),     'cls' => 'status-next',    'icon' => 'fa-calendar-alt',   'cardCls' => 'is-next'],
            ];
            foreach ($competitions as $idx => $c):
                if (!$c) continue;
                $m = $compMeta[$idx];
            ?>
            <div class="card-competition <?= $m['cardCls'] ?>" onclick="loadModule('kalendar.php')">
                <div class="card-competition-header">
                    <h4><?= htmlspecialchars($c['naziv_turnira']) ?></h4>
                    <span class="card-competition-status <?= $m['cls'] ?>">
                        <i class="fas <?= $m['icon'] ?>"></i> <?= $m['label'] ?>
                    </span>
                </div>
                <div class="card-competition-body">
                    <div class="card-competition-row">
                        <i class="fas fa-user-tie"></i>
                        <span><strong><?= t('Organizator', 'Organizer') ?>:</strong> <?= htmlspecialchars($c['organizator']) ?></span>
                    </div>
                    <div class="card-competition-row">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><strong><?= t('Mjesto', 'Location') ?>:</strong> <?= htmlspecialchars($c['mjesto']) ?></span>
                    </div>
                    <div class="card-competition-row">
                        <i class="far fa-calendar"></i>
                        <span><strong><?= t('Datum', 'Date') ?>:</strong>
                            <?= date('d.m.Y', strtotime($c['datum_pocetka'])) ?> –
                            <?= date('d.m.Y', strtotime($c['datum_zavrsetka'])) ?>
                        </span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- OTVORENE PRIJAVE -->
    <?php if (!empty($otvorenaNatjecanja)): ?>
    <section class="hp-section">
        <div class="hp-section-header reveal" data-num="03">
            <div class="hp-section-title">
                <span class="hp-section-eyebrow"><i class="fas fa-bullseye"></i> <?= t('Aktivno', 'Active') ?></span>
                <h2 class="hp-section-h2"><?= t('Prijave otvorene', 'Registration open') ?></h2>
            </div>
            <a class="hp-section-link" onclick="loadModule('prijava.php')">
                <?= t('Prijavi se', 'Register now') ?> <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="open-reg-grid reveal-stagger">
            <?php foreach ($otvorenaNatjecanja as $c): ?>
            <div class="card-open-reg" onclick="loadModule('prijava.php')">
                <div class="card-open-reg-header">
                    <h4><?= htmlspecialchars($c['naziv_turnira']) ?></h4>
                    <span class="card-competition-status status-open">
                        <i class="fas fa-circle" style="font-size:0.4rem;"></i>
                        <?= t('Otvorene', 'Open') ?>
                    </span>
                </div>
                <div class="card-open-reg-body">
                    <div class="card-open-reg-row">
                        <i class="fas fa-user-tie"></i>
                        <span><strong><?= t('Organizator', 'Organizer') ?>:</strong> <?= htmlspecialchars($c['organizator']) ?></span>
                    </div>
                    <div class="card-open-reg-row">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><strong><?= t('Mjesto', 'Location') ?>:</strong> <?= htmlspecialchars($c['mjesto']) ?></span>
                    </div>
                    <div class="card-open-reg-row">
                        <i class="far fa-calendar"></i>
                        <span><strong><?= t('Datum', 'Date') ?>:</strong>
                            <?= date('d.m.Y', strtotime($c['datum_pocetka'])) ?>
                            <?php if ($c['datum_zavrsetka'] && $c['datum_zavrsetka'] !== $c['datum_pocetka']): ?>
                                – <?= date('d.m.Y', strtotime($c['datum_zavrsetka'])) ?>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php if (!empty($c['format_natjecanja'])): ?>
                    <div class="card-open-reg-row">
                        <i class="fas fa-tags"></i>
                        <span><strong><?= t('Format', 'Format') ?>:</strong> <?= htmlspecialchars($c['format_natjecanja']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- SPONZORI -->
    <section class="hp-section">
        <div class="hp-section-header reveal" data-num="<?= !empty($otvorenaNatjecanja) ? '04' : '03' ?>">
            <div class="hp-section-title">
                <span class="hp-section-eyebrow"><i class="fas fa-handshake"></i> <?= t('Partneri', 'Partners') ?></span>
                <h2 class="hp-section-h2"><?= t('Sponzori i partneri', 'Sponsors & partners') ?></h2>
            </div>
            <a class="hp-section-link" onclick="loadModule('sponzori.php')">
                <?= t('Svi sponzori', 'All sponsors') ?> <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="sponzori-preview-grid reveal-stagger" id="sponzori-preview">
            <div class="sponzori-loading">
                <i class="fas fa-circle-notch fa-spin"></i>
                <?= t('Učitavam sponzore...', 'Loading sponsors...') ?>
            </div>
        </div>
    </section>

</main>

<!-- ============================================================
     FOOTER
     ============================================================ -->
<footer>
    <div class="footer-brand">
        <?= t('SK', 'AC') ?> <span><?= t('GLINA', 'GLINA') ?>
    </div>
    <p>&copy; <?= date('Y') ?> <?= t('Streličarski klub Glina. Sva prava pridržana.', 'Archery Club Glina. All rights reserved.') ?></p>
    <a href="#"><?= t('Politika privatnosti', 'Privacy policy') ?></a>
</footer>

<script src="assets/js/header.js"></script>

<?php ob_end_flush(); ?>
</body>
</html>