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
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= t('Streličarski klub Glina', 'Archery Club Glina') ?></title>

<link rel="icon" type="image/png" href="assets/skglina.png">
<link rel="apple-touch-icon" href="assets/skglina.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ==============================================
   WORLD-CLASS CSS - NAPREDNE ANIMACIJE
   Glassmorphism | Parallax | Micro-interactions
   ============================================== */

/* ---------- VARIJABLE ---------- */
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
    --bg-card: rgba(255,255,255,0.85);
    --text-dark: #000000;
    --text-gray: #444444;
    --border-light: rgba(0,0,0,0.1);
    
    /* Glassmorphism */
    --glass-bg: rgba(255,255,255,0.25);
    --glass-border: rgba(255,255,255,0.3);
    --glass-shadow: 0 8px 32px rgba(0,0,0,0.05);
    
    /* Animacije */
    --transition-smooth: cubic-bezier(0.25, 0.46, 0.45, 0.94);
    --transition-bounce: cubic-bezier(0.68, -0.55, 0.265, 1.55);
    --ease-spring: cubic-bezier(0.25, 1.5, 0.5, 1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

/* ---------- SMOOTH SCROLL ---------- */
html {
    scroll-behavior: smooth;
}

body {
    font-family: 'Rajdhani', sans-serif;
    background: var(--bg-light);
    color: var(--text-dark);
    line-height: 1.6;
    overflow-x: hidden;
}

/* ---------- CUSTOM SCROLLBAR (napredni) ---------- */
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
    transition: all 0.3s;
}
::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, var(--red), var(--yellow));
    transform: scale(1.1);
}

/* ==============================================
   HERO - SMANJENA VISINA (40% manje) + BEZ MUTNIH KRUŽIĆA
   ============================================== */
.hero {
    position: relative;
    min-height: 39vh;
    display: flex;
    align-items: center;
    overflow: hidden;
    background: var(--white);
    isolation: isolate;
}

/* Parallax pozadina */
.hero-bg {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center 30%;
    transform: scale(1.05);
    will-change: transform;
    transition: transform 0.1s linear;
}

.hero-overlay {
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 20% 50%, rgba(255,255,255,0.95) 0%, rgba(139,0,255,0.03) 70%, rgba(255,255,255,0.9) 100%);
}

/* Neon grid - parallax efekat */
.hero-grid {
    position: absolute;
    inset: 0;
    background-image: 
        linear-gradient(rgba(139,0,255,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(139,0,255,0.04) 1px, transparent 1px);
    background-size: 60px 60px;
    z-index: 1;
    animation: gridMove 20s linear infinite;
    will-change: transform;
    pointer-events: none;
}

@keyframes gridMove {
    0% { transform: translateY(0) translateX(0); }
    100% { transform: translateY(60px) translateX(60px); }
}

/* Floating neon orbs (samo svjetleći, bez mutnoće) */
.neon-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(50px);
    z-index: 1;
    animation: orbFloat3D 10s ease-in-out infinite;
    will-change: transform;
    pointer-events: none;
}

.neon-orb-1 {
    width: 250px;
    height: 250px;
    background: radial-gradient(circle, var(--purple), transparent);
    top: -80px;
    right: -80px;
    opacity: 0.1;
    animation-delay: 0s;
}

.neon-orb-2 {
    width: 180px;
    height: 180px;
    background: radial-gradient(circle, var(--red), transparent);
    bottom: -60px;
    left: -60px;
    opacity: 0.08;
    animation-delay: 2s;
}

.neon-orb-3 {
    width: 120px;
    height: 120px;
    background: radial-gradient(circle, var(--blue), transparent);
    top: 50%;
    right: 15%;
    opacity: 0.06;
    animation-delay: 4s;
}

@keyframes orbFloat3D {
    0%, 100% { transform: translateY(0) translateX(0) scale(1); }
    33% { transform: translateY(-20px) translateX(15px) scale(1.03); }
    66% { transform: translateY(15px) translateX(-10px) scale(0.98); }
}

.hero-content {
    position: relative;
    z-index: 3;
    padding: 30px clamp(24px, 8vw, 100px) 25px;
    max-width: 750px;
    animation: heroReveal 0.8s var(--transition-smooth) both;
}

@keyframes heroReveal {
    from {
        opacity: 0;
        transform: translateX(-40px) scale(0.96);
    }
    to {
        opacity: 1;
        transform: translateX(0) scale(1);
    }
}

.hero-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.25em;
    text-transform: uppercase;
    color: var(--purple);
    margin-bottom: 16px;
    background: rgba(139,0,255,0.08);
    padding: 4px 14px;
    border-radius: 40px;
    border: 1px solid rgba(139,0,255,0.2);
    animation: borderPulseGlow 2.5s ease-in-out infinite;
    backdrop-filter: blur(4px);
}

@keyframes borderPulseGlow {
    0%, 100% { 
        border-color: rgba(139,0,255,0.2); 
        box-shadow: 0 0 0 0 rgba(139,0,255,0);
    }
    50% { 
        border-color: rgba(139,0,255,0.5); 
        box-shadow: 0 0 15px rgba(139,0,255,0.1);
    }
}

.hero-eyebrow::before {
    content: '';
    width: 25px;
    height: 2px;
    background: linear-gradient(90deg, var(--red), var(--yellow));
}

.hero-title {
    display: flex;
    flex-direction: column;
    line-height: 0.95;
    margin-bottom: 16px;
}

.hero-line {
    font-family: 'Orbitron', monospace;
    font-size: clamp(36px, 6vw, 80px);
    color: var(--black);
    letter-spacing: -0.02em;
    display: block;
    text-transform: uppercase;
    animation: titleGlideIn 0.6s var(--transition-bounce) backwards;
}

.hero-line:nth-child(1) { animation-delay: 0.05s; }
.hero-line:nth-child(2) { 
    animation-delay: 0.12s;
    background: linear-gradient(135deg, var(--purple), var(--red), var(--yellow));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    background-size: 200% auto;
    animation: gradientShift 3s ease infinite, titleGlideIn 0.6s var(--transition-bounce) 0.12s backwards;
}

@keyframes gradientShift {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}

.hero-line:nth-child(3) { animation-delay: 0.19s; }

@keyframes titleGlideIn {
    from {
        opacity: 0;
        transform: translateY(30px) rotateX(-10deg);
    }
    to {
        opacity: 1;
        transform: translateY(0) rotateX(0);
    }
}

.hero-line-outline {
    color: transparent;
    -webkit-text-stroke: 1.5px var(--black);
    text-stroke: 1.5px var(--black);
}

.hero-desc {
    font-size: clamp(12px, 1vw, 14px);
    color: var(--text-gray);
    margin-bottom: 24px;
    max-width: 480px;
    line-height: 1.6;
    animation: fadeSlideUp 0.5s 0.25s both;
}

@keyframes fadeSlideUp {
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
    padding: 10px 30px;
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    font-weight: 800;
    font-size: 11px;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    text-decoration: none;
    border-radius: 50px;
    transition: all 0.35s var(--transition-smooth);
    animation: fadeSlideUp 0.5s 0.35s both;
    position: relative;
    overflow: hidden;
    border: none;
    cursor: pointer;
    z-index: 1;
}

.hero-cta::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s var(--transition-smooth);
    z-index: -1;
}

.hero-cta:hover::before {
    left: 100%;
}

.hero-cta:hover {
    transform: translateY(-2px) scale(1.01);
    gap: 13px;
    box-shadow: 0 6px 20px rgba(139,0,255,0.3);
}

.hero-cta:active {
    transform: translateY(1px);
}

/* ==============================================
   NEWS TICKER - PREMIUM ANIMIRANA TRAKA
   ============================================== */
.scrolling-news {
    background: linear-gradient(90deg, var(--white), rgba(139,0,255,0.08), var(--white));
    overflow: hidden;
    white-space: nowrap;
    position: relative;
    width: 100%;
    border-top: 1px solid var(--purple);
    border-bottom: 1px solid var(--purple);
    display: flex;
    align-items: stretch;
    backdrop-filter: blur(5px);
}

.ticker-label {
    flex-shrink: 0;
    background: linear-gradient(135deg, var(--red), var(--purple));
    color: var(--white);
    font-family: 'Orbitron', monospace;
    font-size: 11px;
    letter-spacing: 0.2em;
    padding: 12px 28px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 900;
    position: relative;
    overflow: hidden;
}

.ticker-label::after {
    content: '';
    position: absolute;
    top: 0;
    right: -20px;
    width: 40px;
    height: 100%;
    background: inherit;
    transform: skewX(-15deg);
}

.ticker-wrapper-outer {
    overflow: hidden;
    flex: 1;
    padding: 10px 0;
}

.scrolling-wrapper {
    display: inline-block;
    white-space: nowrap;
    animation: scrollNews 45s linear infinite;
    will-change: transform;
}

.scrolling-wrapper a {
    display: inline-flex;
    align-items: center;
    gap: 16px;
    padding: 0 32px;
    font-size: 20px;        /* Povećano sa 13px na 18px */
    font-weight: 600;
    color: var(--black);
    text-decoration: none;
    transition: all 0.3s var(--transition-smooth);
    position: relative;
}

.scrolling-wrapper a::after {
    content: '◆';
    font-size: 8px;
    color: var(--yellow);
    transition: transform 0.2s;
}

.scrolling-wrapper a:hover {
    color: var(--purple);
    transform: translateX(3px);
}

.scrolling-wrapper a:hover::after {
    transform: rotate(180deg);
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
    max-width: 1400px;
    margin: 0 auto;
    padding: 60px clamp(20px, 6vw, 50px);
    display: flex;
    flex-direction: column;
    gap: 80px;
}

/* ---------- SECTION HEADERS (mikro-interakcije) ---------- */
.hp-section-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 40px;
    flex-wrap: wrap;
    gap: 20px;
}

.hp-section-title {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.hp-section-eyebrow {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.25em;
    text-transform: uppercase;
    color: var(--purple);
    display: flex;
    align-items: center;
    gap: 10px;
}

.hp-section-eyebrow i {
    transition: transform 0.3s var(--transition-smooth);
}

.hp-section:hover .hp-section-eyebrow i {
    transform: translateX(3px);
}

.hp-section-eyebrow::before {
    content: '';
    width: 32px;
    height: 2px;
    background: linear-gradient(90deg, var(--red), var(--yellow));
}

.hp-section-h2 {
    font-family: 'Orbitron', monospace;
    font-size: clamp(24px, 3vw, 38px);
    font-weight: 800;
    color: var(--black);
    letter-spacing: -0.01em;
    position: relative;
    display: inline-block;
}

.hp-section-h2::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--purple), var(--red));
    transition: width 0.4s var(--transition-smooth);
}

.hp-section:hover .hp-section-h2::after {
    width: 60%;
}

.hp-section-link {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--purple);
    text-decoration: none;
    padding: 12px 26px;
    border-radius: 50px;
    transition: all 0.35s var(--transition-smooth);
    background: rgba(139,0,255,0.05);
    border: 1px solid var(--purple);
    cursor: pointer;
    position: relative;
    overflow: hidden;
    z-index: 1;
}

.hp-section-link::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 0;
    height: 100%;
    background: linear-gradient(135deg, var(--purple), var(--red));
    transition: width 0.4s var(--transition-smooth);
    z-index: -1;
}

.hp-section-link:hover::before {
    width: 100%;
}

.hp-section-link:hover {
    color: var(--white);
    gap: 14px;
    transform: translateX(5px);
    border-color: transparent;
}

/* ---------- NEWS CARDS (3D HOVER + GLASS) ---------- */
.news-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 32px;
}

.news-card {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    overflow: hidden;
    cursor: pointer;
    transition: all 0.5s var(--transition-smooth);
    border: 1px solid rgba(139,0,255,0.12);
    position: relative;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    transform-style: preserve-3d;
}

.news-card::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 30% 20%, rgba(139,0,255,0.05), transparent);
    opacity: 0;
    transition: opacity 0.4s;
    border-radius: 24px;
    pointer-events: none;
}

.news-card:hover::before {
    opacity: 1;
}

.news-card::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--purple), var(--red), var(--yellow));
    transform: scaleX(0);
    transition: transform 0.5s var(--transition-smooth);
    transform-origin: left;
}

.news-card:hover::after {
    transform: scaleX(1);
}

.news-card:hover {
    transform: translateY(-12px) scale(1.01);
    border-color: var(--purple);
    box-shadow: 0 20px 40px rgba(139,0,255,0.15);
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
    transition: transform 0.8s var(--transition-smooth);
}

.news-card:hover .news-card-img img {
    transform: scale(1.08);
}

.news-card-tag {
    position: absolute;
    top: 16px;
    left: 16px;
    background: linear-gradient(135deg, var(--red), var(--purple));
    color: var(--white);
    font-size: 10px;
    font-weight: 900;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    padding: 5px 14px;
    border-radius: 30px;
    backdrop-filter: blur(5px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: transform 0.2s;
}

.news-card:hover .news-card-tag {
    transform: translateX(3px);
}

.news-body {
    padding: 24px;
}

.news-body h3 {
    font-family: 'Orbitron', monospace;
    font-size: 19px;
    font-weight: 700;
    color: var(--black);
    margin-bottom: 12px;
    line-height: 1.4;
    transition: color 0.2s;
}

.news-card:hover .news-body h3 {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.news-body p {
    font-size: 14px;
    color: var(--text-gray);
    line-height: 1.6;
}

.news-card-foot {
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid rgba(0,0,0,0.08);
    display: flex;
    justify-content: flex-end;
}

.news-read-more {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s var(--transition-smooth);
}

.news-read-more {
    color: var(--purple);
}

.news-card:hover .news-read-more {
    gap: 14px;
    color: var(--red);
}

.news-read-more i {
    transition: transform 0.2s;
}

.news-card:hover .news-read-more i {
    transform: translateX(4px);
}

/* ---------- COMPETITION CARDS (GLASS EFFECT) ---------- */
.competition-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 28px;
}

.card-competition {
    background: var(--bg-card);
    backdrop-filter: blur(8px);
    border-radius: 24px;
    border: 1px solid rgba(139,0,255,0.12);
    overflow: hidden;
    cursor: pointer;
    transition: all 0.4s var(--transition-smooth);
    position: relative;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

.card-competition::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 5px;
    height: 100%;
    transition: width 0.3s var(--transition-smooth);
}

.card-competition.is-past::before { background: linear-gradient(180deg, #999, #666); }
.card-competition.is-current::before { background: linear-gradient(180deg, var(--yellow), #B8860B); }
.card-competition.is-next::before { background: linear-gradient(180deg, var(--purple), var(--purple-dark)); }

.card-competition:hover {
    transform: translateY(-8px);
    border-color: var(--purple);
    box-shadow: 0 15px 35px rgba(139,0,255,0.12);
}

.card-competition:hover::before {
    width: 8px;
}

.card-competition-header {
    padding: 20px 20px 16px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}

.card-competition h4 {
    font-family: 'Orbitron', monospace;
    font-size: 17px;
    font-weight: 700;
    color: var(--black);
    transition: color 0.2s;
}

.card-competition:hover h4 {
    color: var(--purple);
}

.card-competition-status {
    flex-shrink: 0;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    padding: 5px 14px;
    border-radius: 30px;
    backdrop-filter: blur(4px);
    transition: transform 0.2s;
}

.card-competition:hover .card-competition-status {
    transform: scale(1.02);
}

.status-past { background: rgba(153,153,153,0.15); color: #666; border: 1px solid rgba(102,102,102,0.2); }
.status-current { background: rgba(255,215,0,0.12); color: #B8860B; border: 1px solid rgba(184,134,11,0.2); }
.status-next { background: rgba(139,0,255,0.1); color: var(--purple); border: 1px solid rgba(139,0,255,0.2); }
.status-open { background: rgba(255,215,0,0.12); color: #B8860B; border: 1px solid rgba(184,134,11,0.2); }

.card-competition-body {
    padding: 0 20px 20px;
}

.card-competition-row {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    font-size: 13px;
    color: var(--text-gray);
    margin-bottom: 10px;
}

.card-competition-row i {
    color: var(--red);
    width: 16px;
    margin-top: 2px;
    font-size: 12px;
    transition: transform 0.2s;
}

.card-competition:hover .card-competition-row i {
    transform: translateX(2px);
}

.card-competition-row strong {
    color: var(--black);
    font-weight: 700;
}

/* ---------- OPEN REGISTRATIONS (GLASS + NEON) ---------- */
.open-reg-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 28px;
}

.card-open-reg {
    background: linear-gradient(135deg, var(--white), rgba(139,0,255,0.04));
    backdrop-filter: blur(10px);
    border-radius: 24px;
    overflow: hidden;
    cursor: pointer;
    transition: all 0.4s var(--transition-smooth);
    position: relative;
    border: 1px solid rgba(139,0,255,0.18);
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.card-open-reg::before {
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

.card-open-reg:hover::before {
    transform: scaleX(1);
}

.card-open-reg:hover {
    transform: translateY(-8px);
    border-color: var(--purple);
    box-shadow: 0 20px 40px rgba(139,0,255,0.12);
}

.card-open-reg-header {
    padding: 22px 22px 16px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}

.card-open-reg h4 {
    font-family: 'Orbitron', monospace;
    font-size: 18px;
    font-weight: 700;
    color: var(--black);
    transition: background 0.2s;
}

.card-open-reg:hover h4 {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.card-open-reg-body {
    padding: 0 22px 22px;
}

.card-open-reg-row {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    font-size: 13px;
    color: var(--text-gray);
    margin-bottom: 10px;
}

.card-open-reg-row i {
    color: var(--yellow);
    width: 16px;
    font-size: 12px;
    transition: transform 0.2s;
}

.card-open-reg:hover .card-open-reg-row i {
    transform: scale(1.1);
}

.card-open-reg-row strong {
    color: var(--black);
}

/* ---------- SPONSORS (INTERACTIVE GRID) ---------- */
.sponzori-preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 24px;
}

.sponzor-preview-card {
    background: var(--bg-card);
    backdrop-filter: blur(8px);
    border-radius: 20px;
    padding: 24px 16px;
    text-align: center;
    cursor: pointer;
    transition: all 0.4s var(--transition-smooth);
    border: 1px solid rgba(139,0,255,0.12);
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    position: relative;
    overflow: hidden;
}

.sponzor-preview-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(139,0,255,0.08), transparent);
    transition: left 0.6s;
}

.sponzor-preview-card:hover::before {
    left: 100%;
}

.sponzor-preview-card:hover {
    transform: translateY(-8px) scale(1.02);
    border-color: var(--purple);
    box-shadow: 0 12px 28px rgba(139,0,255,0.12);
}

.sponzor-preview-card img {
    max-width: 100%;
    max-height: 65px;
    object-fit: contain;
    filter: grayscale(20%);
    opacity: 0.85;
    transition: all 0.4s var(--transition-smooth);
}

.sponzor-preview-card:hover img {
    filter: grayscale(0%);
    opacity: 1;
    transform: scale(1.05);
}

.sponzor-preview-name {
    margin-top: 14px;
    font-size: 12px;
    font-weight: 700;
    color: var(--black);
    transition: color 0.2s;
}

.sponzor-preview-card:hover .sponzor-preview-name {
    color: var(--purple);
}

.sponzor-preview-badge {
    display: inline-block;
    margin-top: 8px;
    padding: 3px 10px;
    border-radius: 30px;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    transition: transform 0.2s;
}

.sponzor-preview-card:hover .sponzor-preview-badge {
    transform: scale(1.05);
}

.sponzor-preview-badge.generalni { background: linear-gradient(135deg, var(--purple), var(--purple-dark)); color: var(--white); }
.sponzor-preview-badge.zlatni { background: linear-gradient(135deg, var(--yellow), #DAA520); color: var(--black); }
.sponzor-preview-badge.srebrni { background: linear-gradient(135deg, #ccc, #aaa); color: var(--black); }
.sponzor-preview-badge.broncani { background: linear-gradient(135deg, #CD7F32, #A0522D); color: var(--white); }

/* ---------- FOOTER (GLASS) ---------- */
footer {
    background: var(--white);
    border-top: 2px solid var(--purple);
    padding: 50px clamp(24px, 8vw, 100px) 40px;
    text-align: center;
    margin-top: 40px;
    position: relative;
    overflow: hidden;
}

footer::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(139,0,255,0.03), transparent);
    animation: rotateBg 20s linear infinite;
    pointer-events: none;
}

@keyframes rotateBg {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.footer-brand {
    font-family: 'Orbitron', monospace;
    font-size: 30px;
    font-weight: 900;
    color: var(--black);
    margin-bottom: 16px;
    position: relative;
    z-index: 1;
}

.footer-brand span {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    animation: textShimmer 3s ease infinite;
}

@keyframes textShimmer {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}

footer p {
    font-size: 13px;
    color: var(--text-gray);
    margin-bottom: 20px;
    position: relative;
    z-index: 1;
}

footer a {
    display: inline-block;
    color: var(--purple);
    text-decoration: none;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    padding: 10px 28px;
    border: 1px solid var(--purple);
    border-radius: 50px;
    transition: all 0.35s var(--transition-smooth);
    position: relative;
    z-index: 1;
    overflow: hidden;
}

footer a::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 0;
    height: 100%;
    background: linear-gradient(135deg, var(--purple), var(--red));
    transition: width 0.35s var(--transition-smooth);
    z-index: -1;
}

footer a:hover::before {
    width: 100%;
}

footer a:hover {
    color: var(--white);
    border-color: transparent;
    transform: translateY(-2px);
}

/* ---------- SCROLL REVEAL ANIMATIONS ---------- */
.reveal {
    opacity: 0;
    transform: translateY(40px);
    transition: all 0.8s var(--transition-smooth);
}

.reveal.revealed {
    opacity: 1;
    transform: translateY(0);
}

.reveal-stagger > * {
    opacity: 0;
    transform: translateY(30px);
    transition: all 0.6s var(--transition-smooth);
}

.reveal-stagger.revealed > *:nth-child(1) { transition-delay: 0s; opacity: 1; transform: translateY(0); }
.reveal-stagger.revealed > *:nth-child(2) { transition-delay: 0.1s; opacity: 1; transform: translateY(0); }
.reveal-stagger.revealed > *:nth-child(3) { transition-delay: 0.2s; opacity: 1; transform: translateY(0); }
.reveal-stagger.revealed > *:nth-child(4) { transition-delay: 0.3s; opacity: 1; transform: translateY(0); }

/* ---------- LOADER (PREMIUM) ---------- */
.sponzori-loading {
    text-align: center;
    padding: 50px;
    color: var(--text-gray);
    grid-column: 1 / -1;
}

.loader {
    width: 50px;
    height: 50px;
    border: 3px solid transparent;
    border-top: 3px solid var(--purple);
    border-right: 3px solid var(--red);
    border-bottom: 3px solid var(--yellow);
    border-radius: 50%;
    display: inline-block;
    position: relative;
    box-sizing: border-box;
    animation: spinPremium 1s linear infinite;
}

.loader::before {
    content: '';
    position: absolute;
    top: -5px;
    left: -5px;
    right: -5px;
    bottom: -5px;
    border-radius: 50%;
    border: 2px solid rgba(139,0,255,0.2);
    animation: pulseRing 1.5s ease-out infinite;
}

@keyframes spinPremium {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

@keyframes pulseRing {
    0% { transform: scale(0.8); opacity: 0.5; }
    100% { transform: scale(1.2); opacity: 0; }
}

/* ---------- RESPONSIVE (FULLY OPTIMIZED) ---------- */
@media (max-width: 768px) {
    .hero {
        min-height: 45vh;
    }
    
    .hero-content {
        padding: 25px 20px 20px;
    }
    
    .neon-orb-1, .neon-orb-2, .neon-orb-3 {
        opacity: 0.06;
        transform: scale(0.7);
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
        padding: 10px 18px;
        font-size: 10px;
    }
    
    .scrolling-wrapper a {
        padding: 0 20px;
        font-size: 11px;
    }
    
    main#content {
        padding: 40px 20px;
        gap: 50px;
    }
}

@media (min-width: 769px) and (max-width: 1024px) {
    .news-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* ---------- TOUCH-FRIENDLY MIKRO INTERAKCIJE ---------- */
@media (hover: hover) {
    .news-card, .card-competition, .card-open-reg, .sponzor-preview-card {
        transition: all 0.4s var(--transition-smooth);
    }
}

/* ---------- SELEKCIJA ---------- */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* ---------- FOCUS STATE (ACCESSIBILITY) ---------- */
a:focus-visible, button:focus-visible, .hero-cta:focus-visible {
    outline: 3px solid var(--purple);
    outline-offset: 4px;
    border-radius: 50px;
}
</style>

<script>
/* ============================================================
   ORIGINALNE FUNKCIJE - POTPUNO NETAKNUTE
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

    // Scroll reveal with IntersectionObserver
    var revealEls = document.querySelectorAll('.reveal, .reveal-stagger');
    if ('IntersectionObserver' in window && revealEls.length) {
        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '20px' });
        revealEls.forEach(function(el) { observer.observe(el); });
    } else {
        revealEls.forEach(function(el) { el.classList.add('revealed'); });
    }
    
    // Create neon orbs in hero (Samo neon orbs, BEZ glass krugova)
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
    
    // Paralaks efekat na hero slici (mikro-interakcija)
    var heroBg = document.querySelector('.hero-bg');
    if (heroBg) {
        window.addEventListener('mousemove', function(e) {
            var mouseX = e.clientX / window.innerWidth;
            var mouseY = e.clientY / window.innerHeight;
            var moveX = (mouseX - 0.5) * 15;
            var moveY = (mouseY - 0.5) * 15;
            heroBg.style.transform = 'scale(1.05) translate(' + moveX + 'px, ' + moveY + 'px)';
        });
    }
});

// SPONZORI PREVIEW - ORIGINAL FUNKCIJA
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
                html += '<img src="' + logoSrc + '" alt="' + naziv + '" loading="lazy" onerror="this.onerror=null;this.src=\'' + placeholder + '\'">';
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

console.log('World-class CSS implementiran - Glassmorphism, Parallax, Micro-interactions');
</script>
</head>
<body>

<?php require_once 'header.php'; ?>

<!-- HERO -->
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

<!-- KLIZEĆA TRAKA VIJESTI -->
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

<!-- GLAVNI SADRŽAJ -->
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
                <div class="loader" style="margin:0 auto 20px;"></div>
                <?= t('Učitavam sponzore...', 'Loading sponsors...') ?>
            </div>
        </div>
    </section>

</main>

<!-- FOOTER -->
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