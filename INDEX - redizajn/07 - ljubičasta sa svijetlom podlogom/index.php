<?php
ob_start();

require_once __DIR__ . '/config/database.php';
require_once 'lang_helper.php';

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
$heroBg        = $projectPrefix . '/assets/amanda.jpg';

try {
    $stmtHero = $pdo->query("SELECT image_path FROM hero_image WHERE id = 1 LIMIT 1");
    $heroData = $stmtHero->fetch(PDO::FETCH_ASSOC);
    if ($heroData && !empty($heroData['image_path'])) {
        $heroBg = $heroData['image_path'];
    }
} catch (Exception $e) {
    error_log("Greška: " . $e->getMessage());
}

// 3 VIJESTI
$stmt = $pdo->prepare("SELECT id, title, summary, featured_image FROM news WHERE status = 'published' ORDER BY created_at DESC LIMIT 3");
$stmt->execute();
$homeNews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 6 NASLOVA ZA TRAKU
$stmtScroll = $pdo->prepare("SELECT id, title FROM news WHERE status = 'published' ORDER BY created_at DESC LIMIT 6");
$stmtScroll->execute();
$scrollNews = $stmtScroll->fetchAll(PDO::FETCH_ASSOC);

// BASE URL
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
$protocol   = $isHttps ? 'https' : 'http';
$host       = $_SERVER['HTTP_HOST'];
$scriptDir  = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$baseUrl    = $protocol . '://' . $host . $scriptDir;
$uploadPath = $baseUrl . '/uploads/news/';

// NATJECANJA
$today = date('Y-m-d');
$stmtPast = $pdo->prepare("SELECT * FROM natjecanja WHERE datum_zavrsetka < :today AND vidljivo = 1 ORDER BY datum_zavrsetka DESC LIMIT 1");
$stmtPast->execute(['today' => $today]);
$pastCompetition = $stmtPast->fetch(PDO::FETCH_ASSOC);

$stmtCurrent = $pdo->prepare("SELECT * FROM natjecanja WHERE datum_pocetka >= :today AND vidljivo = 1 ORDER BY datum_pocetka ASC LIMIT 1");
$stmtCurrent->execute(['today' => $today]);
$currentCompetition = $stmtCurrent->fetch(PDO::FETCH_ASSOC);

$currentStart = $currentCompetition ? $currentCompetition['datum_pocetka'] : $today;
$stmtNext = $pdo->prepare("SELECT * FROM natjecanja WHERE datum_pocetka > :currentStart AND vidljivo = 1 ORDER BY datum_pocetka ASC LIMIT 1");
$stmtNext->execute(['currentStart' => $currentStart]);
$nextCompetition = $stmtNext->fetch(PDO::FETCH_ASSOC);
$competitions = [$pastCompetition, $currentCompetition, $nextCompetition];

// OTVORENE PRIJAVE
$stmtOtvorene = $pdo->prepare("SELECT * FROM natjecanja WHERE status = 'otvorene_prijave' AND vidljivo = 1 ORDER BY datum_pocetka ASC");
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
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ==============================================
   KLUBSKE BOJE:
   CRNA #000000, BIJELA #FFFFFF, CRVENA #FF0000
   ŽUTA #FFD700, PLAVA #0055FF, LJUBIČASTA #8B00FF
   POZADINA: BIJELA, TEKST: CRNI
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
    --purple-glow: rgba(139,0,255,0.15);
    --red-glow: rgba(255,0,0,0.1);
    --bg-light: #FFFFFF;
    --bg-card: #FFFFFF;
    --text-dark: #000000;
    --text-gray: #444444;
    --border-light: rgba(0,0,0,0.1);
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
    width: 6px;
}
::-webkit-scrollbar-track {
    background: var(--white);
}
::-webkit-scrollbar-thumb {
    background: var(--purple);
    border-radius: 3px;
}
::-webkit-scrollbar-thumb:hover {
    background: var(--red);
}

/* ==============================================
   HERO - BIJELA POZADINA, CRNI TEKST
   ============================================== */
.hero {
    position: relative;
    min-height: 55vh;
    display: flex;
    align-items: center;
    overflow: hidden;
    background: var(--white);
}

.hero-bg {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    opacity: 0.25;
    transform: scale(1.02);
    animation: heroSlowZoom 20s ease-out infinite alternate;
}

@keyframes heroSlowZoom {
    0% { transform: scale(1.02); }
    100% { transform: scale(1.1); }
}

.hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(95deg, 
        rgba(255,255,255,0.95) 0%, 
        rgba(139,0,255,0.08) 50%, 
        rgba(255,255,255,0.9) 100%);
}

/* Neon grid background */
.hero-grid {
    position: absolute;
    inset: 0;
    background-image: 
        linear-gradient(rgba(139,0,255,0.05) 1px, transparent 1px),
        linear-gradient(90deg, rgba(139,0,255,0.05) 1px, transparent 1px);
    background-size: 50px 50px;
    z-index: 1;
    animation: gridMove 20s linear infinite;
}

@keyframes gridMove {
    0% { transform: translateY(0); }
    100% { transform: translateY(50px); }
}

/* Floating neon orbs */
.neon-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(60px);
    z-index: 1;
    animation: orbFloat 8s ease-in-out infinite;
}

.neon-orb-1 {
    width: 300px;
    height: 300px;
    background: var(--purple);
    top: -100px;
    right: -100px;
    opacity: 0.12;
    animation-delay: 0s;
}

.neon-orb-2 {
    width: 200px;
    height: 200px;
    background: var(--red);
    bottom: -50px;
    left: -50px;
    opacity: 0.1;
    animation-delay: 2s;
}

.neon-orb-3 {
    width: 150px;
    height: 150px;
    background: var(--blue);
    top: 50%;
    right: 20%;
    opacity: 0.08;
    animation-delay: 4s;
}

@keyframes orbFloat {
    0%, 100% { transform: translateY(0) translateX(0); }
    50% { transform: translateY(-20px) translateX(10px); }
}

.hero-content {
    position: relative;
    z-index: 3;
    padding: 50px clamp(24px, 7vw, 100px) 45px;
    max-width: 800px;
    animation: heroGlideIn 0.9s cubic-bezier(0.25, 0.46, 0.45, 0.94) both;
}

@keyframes heroGlideIn {
    from {
        opacity: 0;
        transform: translateX(-50px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.hero-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    color: var(--purple);
    margin-bottom: 20px;
    background: rgba(139,0,255,0.08);
    padding: 5px 14px;
    border-radius: 30px;
    border: 1px solid rgba(139,0,255,0.2);
    animation: borderPulse 2s ease-in-out infinite;
}

@keyframes borderPulse {
    0%, 100% { border-color: rgba(139,0,255,0.2); box-shadow: 0 0 0 0 rgba(139,0,255,0); }
    50% { border-color: rgba(139,0,255,0.5); box-shadow: 0 0 20px rgba(139,0,255,0.1); }
}

.hero-eyebrow::before {
    content: '';
    width: 25px;
    height: 2px;
    background: var(--red);
}

.hero-title {
    display: flex;
    flex-direction: column;
    line-height: 0.9;
    margin-bottom: 20px;
}

.hero-line {
    font-family: 'Orbitron', monospace;
    font-size: clamp(42px, 7vw, 90px);
    color: var(--black);
    letter-spacing: -0.02em;
    display: block;
    text-transform: uppercase;
    animation: titleReveal 0.6s ease-out backwards;
}

.hero-line:nth-child(1) { animation-delay: 0.1s; }
.hero-line:nth-child(2) { 
    animation-delay: 0.2s; 
    background: linear-gradient(135deg, var(--purple), var(--red), var(--yellow));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}
.hero-line:nth-child(3) { animation-delay: 0.3s; }

@keyframes titleReveal {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.hero-line-outline {
    color: transparent;
    -webkit-text-stroke: 1.5px var(--black);
}

.hero-desc {
    font-size: clamp(13px, 1.1vw, 15px);
    color: var(--text-gray);
    margin-bottom: 30px;
    max-width: 480px;
    line-height: 1.6;
    animation: fadeInUp 0.6s 0.4s both;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.hero-cta {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 32px;
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    font-weight: 700;
    font-size: 12px;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    text-decoration: none;
    border-radius: 40px;
    transition: all 0.3s ease;
    animation: fadeInUp 0.6s 0.5s both;
    position: relative;
    overflow: hidden;
    border: none;
}

.hero-cta::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s;
}

.hero-cta:hover::before {
    left: 100%;
}

.hero-cta:hover {
    transform: translateY(-2px);
    gap: 14px;
    box-shadow: 0 5px 20px rgba(139,0,255,0.3);
}

/* ==============================================
   NEWS TICKER - CYBER STYLE
   ============================================== */
.scrolling-news {
    background: linear-gradient(90deg, var(--white), rgba(139,0,255,0.05), var(--white));
    overflow: hidden;
    white-space: nowrap;
    position: relative;
    width: 100%;
    border-top: 1px solid var(--purple);
    border-bottom: 1px solid var(--purple);
    display: flex;
    align-items: stretch;
}

.ticker-label {
    flex-shrink: 0;
    background: var(--red);
    color: var(--white);
    font-family: 'Orbitron', monospace;
    font-size: 11px;
    letter-spacing: 0.15em;
    padding: 10px 24px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 800;
}

.ticker-wrapper-outer {
    overflow: hidden;
    flex: 1;
    padding: 9px 0;
}

.scrolling-wrapper {
    display: inline-block;
    white-space: nowrap;
    animation: scrollNews 40s linear infinite;
}

.scrolling-wrapper a {
    display: inline-flex;
    align-items: center;
    gap: 14px;
    padding: 0 28px;
    font-size: 13px;
    font-weight: 500;
    color: var(--black);
    text-decoration: none;
    transition: color 0.2s;
}

.scrolling-wrapper a::after {
    content: '◆';
    font-size: 8px;
    color: var(--yellow);
}

.scrolling-wrapper a:hover {
    color: var(--purple);
}

@keyframes scrollNews {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}

/* ==============================================
   MAIN CONTENT
   ============================================== */
main#content {
    width: 100%;
    max-width: 1280px;
    margin: 0 auto;
    padding: 50px clamp(20px, 5vw, 40px);
    display: flex;
    flex-direction: column;
    gap: 70px;
}

/* SECTION HEADERS */
.hp-section-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 35px;
    flex-wrap: wrap;
    gap: 20px;
}

.hp-section-title {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.hp-section-eyebrow {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    color: var(--purple);
    display: flex;
    align-items: center;
    gap: 8px;
}

.hp-section-eyebrow::before {
    content: '';
    width: 28px;
    height: 2px;
    background: var(--red);
}

.hp-section-h2 {
    font-family: 'Orbitron', monospace;
    font-size: clamp(22px, 2.8vw, 34px);
    font-weight: 700;
    color: var(--black);
    letter-spacing: -0.01em;
}

.hp-section-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--purple);
    text-decoration: none;
    padding: 10px 22px;
    border-radius: 40px;
    transition: all 0.3s;
    background: rgba(139,0,255,0.05);
    border: 1px solid var(--purple);
}

.hp-section-link:hover {
    background: var(--purple);
    color: var(--white);
    gap: 12px;
    transform: translateX(3px);
    border-color: var(--red);
}

/* NEWS CARDS */
.news-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 28px;
}

.news-card {
    background: var(--bg-card);
    border-radius: 16px;
    overflow: hidden;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    border: 1px solid rgba(139,0,255,0.15);
    position: relative;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.news-card::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--purple), var(--red), var(--yellow));
    transform: scaleX(0);
    transition: transform 0.4s;
}

.news-card:hover::after {
    transform: scaleX(1);
}

.news-card:hover {
    transform: translateY(-8px);
    border-color: var(--purple);
    box-shadow: 0 10px 30px rgba(139,0,255,0.1);
}

.news-card-img {
    width: 100%;
    aspect-ratio: 16/10;
    overflow: hidden;
    position: relative;
}

.news-card-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s ease;
}

.news-card:hover .news-card-img img {
    transform: scale(1.05);
}

.news-card-tag {
    position: absolute;
    top: 14px;
    left: 14px;
    background: var(--red);
    color: var(--white);
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    padding: 4px 12px;
    border-radius: 20px;
}

.news-body {
    padding: 22px;
}

.news-body h3 {
    font-family: 'Orbitron', monospace;
    font-size: 18px;
    font-weight: 700;
    color: var(--black);
    margin-bottom: 10px;
    line-height: 1.4;
}

.news-body p {
    font-size: 13px;
    color: var(--text-gray);
    line-height: 1.6;
}

.news-card-foot {
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid rgba(0,0,0,0.08);
    display: flex;
    justify-content: flex-end;
}

.news-read-more {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--yellow);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: gap 0.3s;
}

.news-read-more {
    color: var(--purple);
}

.news-card:hover .news-read-more {
    gap: 10px;
    color: var(--red);
}

/* COMPETITION CARDS */
.competition-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 24px;
}

.card-competition {
    background: var(--bg-card);
    border-radius: 16px;
    border: 1px solid rgba(139,0,255,0.15);
    overflow: hidden;
    cursor: pointer;
    transition: all 0.3s;
    position: relative;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.card-competition::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    transition: width 0.3s;
}

.card-competition.is-past::before { background: #999; }
.card-competition.is-current::before { background: var(--yellow); }
.card-competition.is-next::before { background: var(--purple); }

.card-competition:hover {
    transform: translateY(-5px);
    border-color: var(--purple);
    box-shadow: 0 5px 20px rgba(139,0,255,0.1);
}

.card-competition-header {
    padding: 18px 18px 14px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}

.card-competition h4 {
    font-family: 'Orbitron', monospace;
    font-size: 16px;
    font-weight: 700;
    color: var(--black);
}

.card-competition-status {
    flex-shrink: 0;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 4px 12px;
    border-radius: 20px;
}

.status-past { background: #f0f0f0; color: #666; }
.status-current { background: rgba(255,215,0,0.15); color: #B8860B; }
.status-next { background: rgba(139,0,255,0.1); color: var(--purple); }
.status-open { background: rgba(255,215,0,0.15); color: #B8860B; }

.card-competition-body {
    padding: 0 18px 18px;
}

.card-competition-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 12px;
    color: var(--text-gray);
    margin-bottom: 8px;
}

.card-competition-row i {
    color: var(--red);
    width: 14px;
    margin-top: 2px;
    font-size: 11px;
}

.card-competition-row strong {
    color: var(--black);
    font-weight: 600;
}

/* OPEN REGISTRATIONS */
.open-reg-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 24px;
}

.card-open-reg {
    background: linear-gradient(135deg, var(--white), rgba(139,0,255,0.03));
    border-radius: 16px;
    overflow: hidden;
    cursor: pointer;
    transition: all 0.3s;
    position: relative;
    border: 1px solid rgba(139,0,255,0.2);
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.card-open-reg::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--purple), var(--red));
    transform: scaleX(0);
    transition: transform 0.3s;
}

.card-open-reg:hover::before {
    transform: scaleX(1);
}

.card-open-reg:hover {
    transform: translateY(-5px);
    border-color: var(--purple);
    box-shadow: 0 10px 30px rgba(139,0,255,0.1);
}

.card-open-reg-header {
    padding: 20px 20px 14px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}

.card-open-reg h4 {
    font-family: 'Orbitron', monospace;
    font-size: 17px;
    font-weight: 700;
    color: var(--black);
}

.card-open-reg-body {
    padding: 0 20px 20px;
}

.card-open-reg-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 12px;
    color: var(--text-gray);
    margin-bottom: 8px;
}

.card-open-reg-row i {
    color: var(--yellow);
    width: 14px;
    font-size: 11px;
}

.card-open-reg-row strong {
    color: var(--black);
}

/* SPONSORS */
.sponzori-preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 20px;
}

.sponzor-preview-card {
    background: var(--bg-card);
    border-radius: 16px;
    padding: 22px 16px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
    border: 1px solid rgba(139,0,255,0.15);
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.sponzor-preview-card:hover {
    transform: translateY(-5px);
    border-color: var(--purple);
    box-shadow: 0 5px 20px rgba(139,0,255,0.1);
}

.sponzor-preview-card img {
    max-width: 100%;
    max-height: 55px;
    object-fit: contain;
    filter: grayscale(0%);
    opacity: 0.8;
    transition: all 0.3s;
}

.sponzor-preview-card:hover img {
    opacity: 1;
}

.sponzor-preview-name {
    margin-top: 12px;
    font-size: 11px;
    font-weight: 600;
    color: var(--black);
}

.sponzor-preview-badge {
    display: inline-block;
    margin-top: 6px;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 8px;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
}

.sponzor-preview-badge.generalni { background: var(--purple); color: var(--white); }
.sponzor-preview-badge.zlatni { background: var(--yellow); color: var(--black); }
.sponzor-preview-badge.srebrni { background: #ccc; color: var(--black); }
.sponzor-preview-badge.broncani { background: #CD7F32; color: var(--white); }

/* FOOTER */
footer {
    background: var(--white);
    border-top: 2px solid var(--purple);
    padding: 40px clamp(24px, 7vw, 80px) 30px;
    text-align: center;
    margin-top: 30px;
}

.footer-brand {
    font-family: 'Orbitron', monospace;
    font-size: 26px;
    font-weight: 800;
    color: var(--black);
    margin-bottom: 14px;
}

.footer-brand span {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

footer p {
    font-size: 12px;
    color: var(--text-gray);
    margin-bottom: 16px;
}

footer a {
    display: inline-block;
    color: var(--purple);
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 7px 22px;
    border: 1px solid var(--purple);
    border-radius: 40px;
    transition: all 0.3s;
}

footer a:hover {
    background: var(--purple);
    color: var(--white);
    border-color: var(--red);
}

/* ANIMATIONS */
.reveal {
    opacity: 0;
    transform: translateY(25px);
    transition: all 0.7s cubic-bezier(0.25, 0.46, 0.45, 0.94);
}

.reveal.revealed {
    opacity: 1;
    transform: translateY(0);
}

.reveal-stagger > * {
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
}

.reveal-stagger.revealed > *:nth-child(1) { transition-delay: 0s; opacity: 1; transform: translateY(0); }
.reveal-stagger.revealed > *:nth-child(2) { transition-delay: 0.08s; opacity: 1; transform: translateY(0); }
.reveal-stagger.revealed > *:nth-child(3) { transition-delay: 0.16s; opacity: 1; transform: translateY(0); }
.reveal-stagger.revealed > *:nth-child(4) { transition-delay: 0.24s; opacity: 1; transform: translateY(0); }

.sponzori-loading {
    text-align: center;
    padding: 40px;
    color: var(--text-gray);
    grid-column: 1 / -1;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .hero {
        min-height: 45vh;
    }
    
    .hero-content {
        padding: 40px 24px 35px;
    }
    
    .neon-orb-1, .neon-orb-2, .neon-orb-3 {
        opacity: 0.05;
    }
    
    .hp-section-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .news-grid,
    .competition-grid,
    .open-reg-grid {
        grid-template-columns: 1fr;
    }
    
    .ticker-label {
        padding: 8px 16px;
        font-size: 9px;
    }
}

@media (min-width: 769px) and (max-width: 1024px) {
    .news-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

::selection {
    background: var(--purple);
    color: var(--white);
}

/* Loading animation */
.loader {
    width: 48px;
    height: 48px;
    border: 3px solid var(--purple);
    border-radius: 50%;
    display: inline-block;
    position: relative;
    box-sizing: border-box;
    animation: rotation 1s linear infinite;
}
.loader::after {
    content: '';  
    box-sizing: border-box;
    position: absolute;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
    width: 56px;
    height: 56px;
    border-radius: 50%;
    border: 3px solid transparent;
    border-bottom-color: var(--red);
}

@keyframes rotation {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<script>
/* ============================================================
   TVOJE ORIGINALNE FUNKCIJE - POTPUNO NETAKNUTE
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
    contentDiv.innerHTML = '<div style="padding:80px 40px;text-align:center;color:#666;">'
        + '<div class="loader" style="margin:0 auto 20px;"></div>'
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
            contentDiv.innerHTML = '<div style="background:rgba(255,0,0,0.1);color:#FF0000;border-left:4px solid #FF0000;padding:20px 24px;border-radius:8px;margin:24px;">'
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
    contentDiv.innerHTML = '<div style="padding:80px 40px;text-align:center;color:#666;">'
        + '<div class="loader" style="margin:0 auto 20px;"></div>'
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
            contentDiv.innerHTML = '<div style="background:rgba(255,0,0,0.1);color:#FF0000;border-left:4px solid #FF0000;padding:20px 24px;border-radius:8px;margin:24px;">Greška: ' + err.message + '</div>';
        });
}, true);

document.addEventListener('DOMContentLoaded', function() {
    // Pause scrolling news on hover
    var scrollingNews = document.querySelector('.scrolling-news');
    var scrollingWrapper = document.querySelector('.scrolling-wrapper');
    if (scrollingNews && scrollingWrapper) {
        scrollingNews.addEventListener('mouseenter', function() { scrollingWrapper.style.animationPlayState = 'paused'; });
        scrollingNews.addEventListener('mouseleave', function() { scrollingWrapper.style.animationPlayState = 'running'; });
    }

    // Scroll reveal
    var revealEls = document.querySelectorAll('.reveal, .reveal-stagger');
    if ('IntersectionObserver' in window && revealEls.length) {
        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        revealEls.forEach(function(el) { observer.observe(el); });
    } else {
        revealEls.forEach(function(el) { el.classList.add('revealed'); });
    }
    
    // Create neon orbs in hero
    var heroSection = document.querySelector('.hero');
    if (heroSection && !document.querySelector('.neon-orb-1')) {
        var orb1 = document.createElement('div');
        orb1.className = 'neon-orb neon-orb-1';
        var orb2 = document.createElement('div');
        orb2.className = 'neon-orb neon-orb-2';
        var orb3 = document.createElement('div');
        orb3.className = 'neon-orb neon-orb-3';
        heroSection.appendChild(orb1);
        heroSection.appendChild(orb2);
        heroSection.appendChild(orb3);
    }
    
    // Create grid overlay
    if (heroSection && !document.querySelector('.hero-grid')) {
        var grid = document.createElement('div');
        grid.className = 'hero-grid';
        heroSection.appendChild(grid);
    }
});

// SPONZORI PREVIEW - TVOJA ORIGINAL FUNKCIJA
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
                generalni: lang === 'en' ? 'General' : 'Generalni',
                zlatni: lang === 'en' ? 'Gold' : 'Zlatni',
                srebrni: lang === 'en' ? 'Silver' : 'Srebrni',
                broncani: lang === 'en' ? 'Bronze' : 'Brončani',
                ostalo: lang === 'en' ? 'Other' : 'Ostalo',
            };

            var html = '';
            sponzori.forEach(function(s) {
                var inicijal = (s.naziv || '?').charAt(0).toUpperCase();
                var placeholder = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='60' viewBox='0 0 120 60'%3E%3Crect width='120' height='60' fill='%23f5f5f5'/%3E%3Ctext x='50%25' y='50%25' font-size='22' font-family='Arial' fill='%23999' text-anchor='middle' dy='.3em'%3E" + inicijal + "%3C/text%3E%3C/svg%3E";
                var logoSrc = s.logo || placeholder;
                var razina = s.razina || 'ostalo';
                var naziv = s.naziv || '';
                var razinaLabel = razinaLabels[razina] || razina;

                html += '<div class="sponzor-preview-card" onclick="loadModule(\'sponzori.php\')">';
                html += '<img src="' + logoSrc + '" alt="' + naziv + '" onerror="this.onerror=null;this.src=\'' + placeholder + '\'">';
                html += '<div class="sponzor-preview-name">' + naziv + '</div>';
                html += '<span class="sponzor-preview-badge ' + razina + '">' + razinaLabel + '</span>';
                html += '</div>';
            });

            container.innerHTML = html;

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

console.log('Redizajn kompletan - Bijela pozadina, crni tekst, ljubičasti akcenti');
</script>
</head>
<body>

<?php require_once 'header.php'; ?>

<!-- ============================================================
     HERO - BIJELA POZADINA, CRNI TEKST
     ============================================================ -->
<div class="hero">
    <div class="hero-bg" style="background-image: url('<?= htmlspecialchars($heroBg) ?>');"></div>
    <div class="hero-overlay"></div>

    <div class="hero-content">
        <span class="hero-eyebrow"><?= t('STRELIČARSKI KLUB GLINA', 'ARCHERY CLUB GLINA') ?></span>
        <h1 class="hero-title">
            <span class="hero-line"><?= t('MALI KLUB', 'SMALL CLUB') ?></span>
            <span class="hero-line"><?= t('ZA VELIKE', 'FOR GREAT') ?></span>
            <span class="hero-line hero-line-outline"><?= t('USPJEHE', 'SUCCESS') ?></span>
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
        <div class="hp-section-header reveal">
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
        <div class="hp-section-header reveal">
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
                ['label' => t('Prethodno', 'Previous'), 'cls' => 'status-past', 'icon' => 'fa-flag-checkered', 'cardCls' => 'is-past'],
                ['label' => t('Nadolazeće', 'Upcoming'), 'cls' => 'status-current', 'icon' => 'fa-calendar-check', 'cardCls' => 'is-current'],
                ['label' => t('Sljedeće', 'Next'), 'cls' => 'status-next', 'icon' => 'fa-calendar-alt', 'cardCls' => 'is-next'],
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
        <div class="hp-section-header reveal">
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
        <div class="hp-section-header reveal">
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
        <?= t('SK', 'AC') ?> <span><?= t('GLINA', 'GLINA') ?></span>
    </div>
    <p>&copy; <?= date('Y') ?> <?= t('Streličarski klub Glina. Sva prava pridržana.', 'Archery Club Glina. All rights reserved.') ?></p>
    <a href="#"><?= t('Politika privatnosti', 'Privacy policy') ?></a>
</footer>

<script src="assets/js/header.js"></script>

<?php ob_end_flush(); ?>
</body>
</html>