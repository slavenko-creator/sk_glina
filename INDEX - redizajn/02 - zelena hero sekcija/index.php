<?php
ob_start();

require_once __DIR__ . '/config/database.php';
require_once 'lang_helper.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }

require_once 'news.php';
require_once 'functions.php';

// HERO SLIKA
$docRoot       = realpath($_SERVER['DOCUMENT_ROOT']);
$projectRoot   = realpath(__DIR__);
$projectPrefix = rtrim(str_replace('\\', '/', str_replace($docRoot, '', $projectRoot)), '/');
$heroBg        = $projectPrefix . '/assets/amanda.jpg';

try {
    $stmtHero = $pdo->query("SELECT image_path FROM hero_image WHERE id = 1 LIMIT 1");
    $heroData  = $stmtHero->fetch(PDO::FETCH_ASSOC);
    if ($heroData && !empty($heroData['image_path'])) $heroBg = $heroData['image_path'];
} catch (Exception $e) { error_log("Greska pri dohvatu hero slike: " . $e->getMessage()); }

$stmt = $pdo->prepare("SELECT id, title, summary, featured_image FROM news WHERE status = 'published' ORDER BY created_at DESC LIMIT 3");
$stmt->execute();
$homeNews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmtScroll = $pdo->prepare("SELECT id, title FROM news WHERE status = 'published' ORDER BY created_at DESC LIMIT 6");
$stmtScroll->execute();
$scrollNews = $stmtScroll->fetchAll(PDO::FETCH_ASSOC);

$isHttps    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
           || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
           || (!empty($_SERVER['HTTP_X_FORWARDED_SSL'])   && $_SERVER['HTTP_X_FORWARDED_SSL']   === 'on')
           || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
$protocol   = $isHttps ? 'https' : 'http';
$host       = $_SERVER['HTTP_HOST'];
$scriptDir  = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$baseUrl    = $protocol . '://' . $host . $scriptDir;
$uploadPath = $baseUrl . '/uploads/news/';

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

$stmtOtvorene = $pdo->prepare("SELECT * FROM natjecanja WHERE status = 'otvorene_prijave' AND vidljivo = 1 ORDER BY datum_pocetka ASC");
$stmtOtvorene->execute();
$otvorenaNatjecanja = $stmtOtvorene->fetchAll(PDO::FETCH_ASSOC);
?><!DOCTYPE html>
<html lang="<?= $isEn ? 'en' : 'hr' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('Strelicarski klub Glina', 'Archery Club Glina') ?></title>
<link rel="icon" type="image/png" href="assets/skglina.png">
<link rel="apple-touch-icon" href="assets/skglina.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;900&family=Barlow:ital,wght@0,300;0,400;0,500;0,600;1,300&family=Barlow+Condensed:wght@500;600;700&display=swap" rel="stylesheet">

<style>
/* ============================================================
   TOKENS — logo palette: forest dark + gold targets + CRO red
   ============================================================ */
:root {
    --forest:       #0e1a0d;
    --forest-mid:   #192b18;
    --forest-lift:  #223521;
    --bark:         #2e3d2c;
    --canopy:       #3d5c3a;
    --gold:         #e8c84a;
    --gold-bright:  #ffd700;
    --gold-dim:     rgba(232,200,74,0.14);
    --gold-border:  rgba(232,200,74,0.24);
    --red:          #c0171a;
    --red-dark:     #8b0e10;
    --red-dim:      rgba(192,23,26,0.15);
    --cream:        #f0ead8;
    --cream-muted:  rgba(240,234,216,0.54);
    --cream-faint:  rgba(240,234,216,0.16);
    --shadow:       0 4px 24px rgba(0,0,0,0.45);
    --shadow-lg:    0 18px 56px rgba(0,0,0,0.55);
    --ease:         cubic-bezier(.4,0,.2,1);
    --spring:       cubic-bezier(.34,1.56,.64,1);
}

*, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
html { scroll-behavior:smooth; }
body {
    font-family:'Barlow',sans-serif;
    font-weight:400;
    background:var(--forest);
    color:var(--cream);
    line-height:1.65;
    overflow-x:hidden;
    -webkit-font-smoothing:antialiased;
}

/* ============================================================ HERO */
.hero {
    position:relative;
    min-height:54svh;
    display:flex;
    align-items:center;
    overflow:hidden;
    background:var(--forest);
}
.hero-bg {
    position:absolute;
    inset:0;
    background-size:cover;
    background-position:center 30%;
    opacity:.42;
    transform:scale(1.04);
    animation:bgDrift 22s ease-in-out infinite alternate;
}
@keyframes bgDrift {
    from { transform:scale(1.04) translateX(0); }
    to   { transform:scale(1.07) translateX(-1.5%); }
}
.hero-overlay {
    position:absolute;
    inset:0;
    background:
        radial-gradient(ellipse at 70% 50%, transparent 30%, rgba(0,0,0,.5) 100%),
        linear-gradient(to right, rgba(14,26,13,.82) 0%, rgba(14,26,13,.38) 55%, rgba(14,26,13,.55) 100%),
        linear-gradient(to top,   rgba(14,26,13,.7)  0%, transparent 50%);
}
.hero::after {
    content:'';
    position:absolute;
    inset:0;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.75' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='300' height='300' filter='url(%23n)' opacity='0.035'/%3E%3C/svg%3E");
    pointer-events:none;
    opacity:.6;
    mix-blend-mode:overlay;
}
.hero-rings {
    position:absolute;
    right:5vw;
    top:50%;
    transform:translateY(-50%);
    width:clamp(260px,38vw,500px);
    height:clamp(260px,38vw,500px);
    pointer-events:none;
    opacity:.08;
}
.hero-content {
    position:relative;
    z-index:2;
    padding:clamp(60px,8vw,100px) clamp(24px,7vw,100px) clamp(50px,6vw,80px);
    max-width:820px;
    animation:fadeUp 1s var(--ease) both;
}
@keyframes fadeUp {
    from { opacity:0; transform:translateY(28px); }
    to   { opacity:1; transform:translateY(0); }
}
.hero-badge {
    display:inline-flex;
    align-items:center;
    gap:14px;
    margin-bottom:28px;
    animation:fadeUp .9s .1s var(--ease) both;
}
.hero-badge img {
    width:56px;
    height:56px;
    object-fit:contain;
    filter:drop-shadow(0 2px 8px rgba(0,0,0,.6));
}
.hero-badge-text { display:flex; flex-direction:column; }
.hero-badge-top {
    font-family:'Barlow Condensed',sans-serif;
    font-size:11px;
    font-weight:600;
    letter-spacing:.28em;
    color:var(--gold);
    text-transform:uppercase;
    line-height:1;
}
.hero-badge-sub {
    font-family:'Barlow',sans-serif;
    font-size:12px;
    font-weight:300;
    letter-spacing:.14em;
    color:var(--cream-muted);
    text-transform:uppercase;
    line-height:1.4;
    margin-top:3px;
}
.hero-title {
    display:flex;
    flex-direction:column;
    line-height:.88;
    margin-bottom:30px;
    animation:fadeUp .9s .25s var(--ease) both;
}
.hero-line {
    font-family:'Cinzel',serif;
    font-weight:900;
    font-size:clamp(52px,9vw,120px);
    color:var(--cream);
    letter-spacing:.04em;
    display:block;
}
.hero-line--gold    { color:var(--gold); text-shadow:0 0 60px rgba(232,200,74,.3); }
.hero-line--outline { color:transparent; -webkit-text-stroke:1.5px var(--gold); opacity:.7; }

.hero-disciplines {
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    margin-bottom:34px;
    animation:fadeUp .9s .4s var(--ease) both;
}
.hero-tag {
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:6px 14px;
    border:1px solid var(--gold-border);
    background:var(--gold-dim);
    border-radius:2px;
    font-family:'Barlow Condensed',sans-serif;
    font-size:11px;
    font-weight:600;
    letter-spacing:.18em;
    text-transform:uppercase;
    color:var(--gold);
}
.hero-tag i { font-size:9px; }

.hero-cta {
    display:inline-flex;
    align-items:center;
    gap:12px;
    padding:15px 34px;
    background:var(--gold);
    color:var(--forest);
    font-family:'Barlow Condensed',sans-serif;
    font-size:13px;
    font-weight:700;
    letter-spacing:.16em;
    text-transform:uppercase;
    text-decoration:none;
    border-radius:1px;
    position:relative;
    overflow:hidden;
    transition:all .3s var(--spring);
    animation:fadeUp .9s .55s var(--ease) both;
}
.hero-cta::before {
    content:'';
    position:absolute;
    inset:0;
    background:var(--red);
    transform:translateX(-101%);
    transition:transform .4s var(--ease);
}
.hero-cta:hover::before { transform:translateX(0); }
.hero-cta:hover { color:var(--cream); transform:translateY(-2px); box-shadow:0 8px 28px rgba(192,23,26,.4); }
.hero-cta span, .hero-cta i { position:relative; z-index:1; }
.hero-cta i { transition:transform .25s; }
.hero-cta:hover i { transform:translateX(4px); }

.hero-scroll {
    position:absolute;
    bottom:28px;
    left:clamp(24px,7vw,100px);
    z-index:2;
    display:flex;
    align-items:center;
    gap:12px;
    animation:fadeUp .9s .8s var(--ease) both;
}
.hero-scroll-line {
    width:48px;
    height:1px;
    background:linear-gradient(to right,var(--gold),transparent);
    animation:scrollPulse 2.4s ease-in-out infinite;
}
@keyframes scrollPulse {
    0%,100% { opacity:.4; transform:scaleX(1); }
    50%      { opacity:1;  transform:scaleX(1.2); }
}
.hero-scroll span {
    font-size:10px;
    letter-spacing:.25em;
    color:var(--cream-muted);
    text-transform:uppercase;
}

/* ============================================================ TICKER */
.scrolling-news {
    background:#080e08;
    overflow:hidden;
    white-space:nowrap;
    display:flex;
    align-items:stretch;
    border-top:2px solid var(--red);
    border-bottom:1px solid var(--bark);
}
.ticker-label {
    flex-shrink:0;
    background:var(--red);
    color:var(--cream);
    font-family:'Barlow Condensed',sans-serif;
    font-size:11px;
    font-weight:700;
    letter-spacing:.22em;
    text-transform:uppercase;
    padding:11px 26px 11px 18px;
    display:flex;
    align-items:center;
    gap:8px;
    clip-path:polygon(0 0, calc(100% - 10px) 0, 100% 50%, calc(100% - 10px) 100%, 0 100%);
}
.ticker-wrapper-outer { overflow:hidden; flex:1; padding:10px 0; }
.scrolling-wrapper {
    display:inline-block;
    white-space:nowrap;
    animation:scrollNews 55s linear infinite;
}
.scrolling-wrapper a {
    display:inline-flex;
    align-items:center;
    gap:12px;
    padding:0 28px;
    font-size:13px;
    font-weight:400;
    letter-spacing:.02em;
    color:var(--cream-muted);
    text-decoration:none;
    cursor:pointer;
    transition:color .2s;
}
.scrolling-wrapper a::after { content:'◆'; font-size:5px; color:var(--gold); opacity:.6; }
.scrolling-wrapper a:hover  { color:var(--gold); }
@keyframes scrollNews {
    0%   { transform:translateX(0); }
    100% { transform:translateX(-50%); }
}

/* ============================================================ MAIN */
main#content {
    width:100%;
    max-width:1280px;
    margin:0 auto;
    padding:clamp(40px,6vw,72px) clamp(16px,4vw,44px);
    display:flex;
    flex-direction:column;
    gap:80px;
}

/* ============================================================ SECTION HEADER */
.hp-section-header {
    display:flex;
    align-items:flex-end;
    justify-content:space-between;
    margin-bottom:32px;
    padding-bottom:20px;
    border-bottom:1px solid var(--bark);
    gap:16px;
}
.hp-section-title { display:flex; flex-direction:column; gap:5px; }
.hp-section-eyebrow {
    font-family:'Barlow Condensed',sans-serif;
    font-size:11px;
    font-weight:600;
    letter-spacing:.28em;
    text-transform:uppercase;
    color:var(--gold);
    display:flex;
    align-items:center;
    gap:10px;
}
.hp-section-eyebrow::before { content:''; width:28px; height:1px; background:var(--gold); display:block; }
.hp-section-h2 {
    font-family:'Cinzel',serif;
    font-size:clamp(20px,2.8vw,28px);
    font-weight:700;
    color:var(--cream);
    line-height:1.2;
    letter-spacing:.04em;
}
.hp-section-link {
    display:inline-flex;
    align-items:center;
    gap:8px;
    font-family:'Barlow Condensed',sans-serif;
    font-size:11px;
    font-weight:600;
    letter-spacing:.2em;
    text-transform:uppercase;
    color:var(--cream-muted);
    cursor:pointer;
    text-decoration:none;
    padding:9px 18px;
    border:1px solid var(--bark);
    border-radius:1px;
    transition:all .25s var(--ease);
    white-space:nowrap;
    flex-shrink:0;
}
.hp-section-link:hover { background:var(--gold); border-color:var(--gold); color:var(--forest); }
.hp-section-link i { font-size:10px; transition:transform .25s; }
.hp-section-link:hover i { transform:translateX(4px); }

/* ============================================================ NEWS */
.news-grid {
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(min(100%,320px), 1fr));
    gap:20px;
}
.news-card {
    background:var(--forest-mid);
    border:1px solid var(--bark);
    border-radius:2px;
    overflow:hidden;
    cursor:pointer;
    display:flex;
    flex-direction:column;
    transition:transform .35s var(--ease), box-shadow .35s var(--ease), border-color .35s;
    position:relative;
}
.news-card::after {
    content:'';
    position:absolute;
    bottom:0; left:0;
    width:0; height:2px;
    background:var(--gold);
    transition:width .45s var(--ease);
}
.news-card:hover { transform:translateY(-5px); box-shadow:var(--shadow-lg); }
.news-card:hover::after { width:100%; }
.news-card-img {
    width:100%;
    aspect-ratio:16/9;
    overflow:hidden;
    background:var(--forest);
    position:relative;
}
.news-card-img img {
    width:100%; height:100%;
    object-fit:cover;
    display:block;
    transition:transform .6s var(--ease), filter .4s;
    filter:brightness(.85) saturate(.75);
}
.news-card:hover .news-card-img img { transform:scale(1.07); filter:brightness(.95) saturate(1); }
.news-card-tag {
    position:absolute;
    top:12px; left:12px;
    background:var(--gold);
    color:var(--forest);
    font-family:'Barlow Condensed',sans-serif;
    font-size:10px;
    font-weight:700;
    letter-spacing:.15em;
    text-transform:uppercase;
    padding:3px 10px;
    border-radius:1px;
}
.news-body { padding:20px 20px 22px; display:flex; flex-direction:column; flex-grow:1; }
.news-body h3 {
    font-family:'Cinzel',serif;
    font-size:clamp(14px,1.4vw,17px);
    font-weight:700;
    color:var(--cream);
    line-height:1.4;
    margin-bottom:10px;
    letter-spacing:.02em;
}
.news-body p {
    font-size:13.5px;
    color:var(--cream-muted);
    line-height:1.65;
    flex-grow:1;
    display:-webkit-box;
    -webkit-line-clamp:3;
    -webkit-box-orient:vertical;
    overflow:hidden;
}
.news-card-foot {
    display:flex;
    justify-content:flex-end;
    margin-top:16px;
    padding-top:12px;
    border-top:1px solid var(--bark);
}
.news-read-more {
    font-family:'Barlow Condensed',sans-serif;
    font-size:11px;
    font-weight:600;
    letter-spacing:.18em;
    text-transform:uppercase;
    color:var(--gold);
    display:inline-flex;
    align-items:center;
    gap:6px;
    transition:gap .25s;
}
.news-card:hover .news-read-more { gap:10px; }

/* ============================================================ COMPETITIONS */
.competition-grid {
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(min(100%,290px),1fr));
    gap:18px;
}
.card-competition {
    background:var(--forest-mid);
    border:1px solid var(--bark);
    border-radius:2px;
    overflow:hidden;
    cursor:pointer;
    transition:transform .35s var(--ease), box-shadow .35s var(--ease);
    position:relative;
}
.card-competition::before {
    content:'';
    position:absolute;
    top:0; left:0;
    width:100%; height:3px;
}
.card-competition.is-past::before    { background:var(--bark); }
.card-competition.is-current::before { background:linear-gradient(90deg,var(--gold),var(--gold-bright)); }
.card-competition.is-next::before    { background:var(--red); }
.card-competition:hover { transform:translateY(-4px); box-shadow:var(--shadow-lg); border-color:var(--canopy); }
.card-competition-header {
    padding:16px 16px 12px;
    border-bottom:1px solid var(--bark);
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:12px;
}
.card-competition h4 {
    font-family:'Cinzel',serif;
    font-size:14px;
    font-weight:700;
    color:var(--cream);
    line-height:1.4;
    letter-spacing:.02em;
}
.card-competition-status {
    flex-shrink:0;
    font-family:'Barlow Condensed',sans-serif;
    font-size:10px;
    font-weight:700;
    letter-spacing:.14em;
    text-transform:uppercase;
    padding:3px 10px;
    border-radius:1px;
}
.status-past    { background:rgba(255,255,255,.06); color:rgba(240,234,216,.45); }
.status-current { background:var(--gold-dim);       color:var(--gold); }
.status-next    { background:var(--red-dim);        color:#f87171; }
.status-open    { background:var(--gold-dim);       color:var(--gold); }
.card-competition-body { padding:12px 16px 16px; }
.card-competition-row {
    display:flex;
    align-items:flex-start;
    gap:10px;
    font-size:13px;
    color:var(--cream-muted);
    margin-bottom:8px;
    line-height:1.4;
}
.card-competition-row:last-child { margin-bottom:0; }
.card-competition-row i { color:var(--gold); width:14px; flex-shrink:0; margin-top:2px; font-size:11px; }
.card-competition-row strong { color:var(--cream); font-weight:500; }

/* ============================================================ OPEN REG */
.open-reg-grid {
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(min(100%,320px),1fr));
    gap:18px;
}
.card-open-reg {
    background:var(--forest-mid);
    border:1px solid var(--bark);
    border-radius:2px;
    overflow:hidden;
    cursor:pointer;
    position:relative;
    transition:transform .35s var(--ease), box-shadow .35s var(--ease), border-color .3s;
}
.card-open-reg::before {
    content:'';
    position:absolute;
    top:0; left:0; right:0;
    height:3px;
    background:var(--red);
}
.card-open-reg:hover { transform:translateY(-4px); box-shadow:0 20px 48px rgba(0,0,0,.5); border-color:var(--red-dark); }
.card-open-reg-header {
    padding:18px 18px 14px;
    border-bottom:1px solid var(--bark);
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:12px;
}
.card-open-reg h4 {
    font-family:'Cinzel',serif;
    font-size:14px;
    font-weight:700;
    color:var(--cream);
    line-height:1.4;
    letter-spacing:.02em;
}
.card-open-reg-body { padding:14px 18px 18px; }
.card-open-reg-row {
    display:flex;
    align-items:flex-start;
    gap:10px;
    font-size:13px;
    color:var(--cream-muted);
    margin-bottom:8px;
    line-height:1.4;
}
.card-open-reg-row:last-child { margin-bottom:0; }
.card-open-reg-row i { color:var(--red); width:14px; flex-shrink:0; margin-top:2px; font-size:11px; }
.card-open-reg-row strong { color:var(--cream); font-weight:500; }

/* ============================================================ SPONSORS */
.sponzori-preview-grid {
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(160px,1fr));
    gap:14px;
    align-items:center;
}
.sponzor-preview-card {
    background:var(--forest-mid);
    border:1px solid var(--bark);
    border-radius:2px;
    padding:24px 16px;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:12px;
    cursor:pointer;
    min-height:110px;
    transition:all .3s var(--ease);
}
.sponzor-preview-card:hover { transform:translateY(-4px); box-shadow:var(--shadow); border-color:var(--gold-border); background:var(--forest-lift); }
.sponzor-preview-card img {
    max-width:100%; max-height:52px; width:auto; height:auto;
    object-fit:contain;
    filter:grayscale(60%) brightness(1.3) opacity(.7);
    transition:filter .35s;
}
.sponzor-preview-card:hover img { filter:grayscale(0%) brightness(1) opacity(1); }
.sponzor-preview-name { font-size:11px; font-weight:500; color:var(--cream-muted); text-align:center; line-height:1.3; letter-spacing:.03em; }
.sponzor-preview-badge {
    font-family:'Barlow Condensed',sans-serif;
    font-size:9px; font-weight:700;
    letter-spacing:.12em; text-transform:uppercase;
    padding:2px 9px; border-radius:1px;
}
.sponzor-preview-badge.generalni { background:var(--gold); color:var(--forest); }
.sponzor-preview-badge.zlatni    { background:rgba(232,200,74,.2); color:var(--gold); border:1px solid var(--gold-border); }
.sponzor-preview-badge.srebrni   { background:rgba(255,255,255,.08); color:rgba(240,234,216,.6); border:1px solid var(--bark); }
.sponzor-preview-badge.broncani  { background:rgba(180,100,50,.2); color:#cd9264; }
.sponzor-preview-badge.ostalo    { background:rgba(255,255,255,.06); color:var(--cream-muted); }
.sponzori-loading { text-align:center; padding:40px; color:var(--cream-muted); font-size:14px; grid-column:1/-1; display:flex; align-items:center; justify-content:center; gap:10px; }
.sponzori-loading i { color:var(--gold); }

/* ============================================================ FOOTER */
footer {
    background:#070d07;
    color:var(--cream-muted);
    padding:52px clamp(24px,7vw,80px) 40px;
    position:relative;
    overflow:hidden;
    display:flex;
    flex-direction:column;
    align-items:center;
    gap:18px;
    text-align:center;
}
footer::before {
    content:'';
    position:absolute;
    top:0; left:0; right:0; height:3px;
    background:linear-gradient(90deg, transparent, var(--gold) 40%, var(--red) 60%, transparent);
}
footer::after {
    content:'';
    position:absolute;
    left:50%; top:50%;
    transform:translate(-50%,-50%);
    width:400px; height:400px;
    border-radius:50%;
    border:1px solid rgba(232,200,74,.04);
    box-shadow:0 0 0 50px rgba(232,200,74,.03),0 0 0 100px rgba(232,200,74,.02),0 0 0 160px rgba(232,200,74,.01);
    pointer-events:none;
}
.footer-logo-row { display:flex; align-items:center; gap:16px; position:relative; z-index:1; }
.footer-logo-row img { width:48px; height:48px; object-fit:contain; opacity:.8; filter:drop-shadow(0 2px 6px rgba(0,0,0,.5)); }
.footer-brand { font-family:'Cinzel',serif; font-size:20px; font-weight:700; letter-spacing:.12em; color:var(--cream); }
.footer-brand span { color:var(--gold); }
footer p { font-size:12.5px; letter-spacing:.03em; position:relative; z-index:1; }
.footer-divider { width:60px; height:1px; background:var(--bark); position:relative; z-index:1; }
footer a { color:var(--gold); text-decoration:none; font-family:'Barlow Condensed',sans-serif; font-size:11px; font-weight:600; letter-spacing:.2em; text-transform:uppercase; padding:6px 18px; border:1px solid var(--bark); border-radius:1px; transition:all .25s; position:relative; z-index:1; }
footer a:hover { background:var(--gold); border-color:var(--gold); color:var(--forest); }

/* ============================================================ REVEAL */
.reveal { opacity:0; transform:translateY(20px); transition:opacity .6s var(--ease),transform .6s var(--ease); }
.reveal.in { opacity:1; transform:none; }
.stagger > * { opacity:0; transform:translateY(18px); transition:opacity .5s var(--ease),transform .5s var(--ease); }
.stagger.in > *:nth-child(1) { transition-delay:0s;    opacity:1; transform:none; }
.stagger.in > *:nth-child(2) { transition-delay:.08s;  opacity:1; transform:none; }
.stagger.in > *:nth-child(3) { transition-delay:.16s;  opacity:1; transform:none; }
.stagger.in > *:nth-child(n+4){ transition-delay:.22s; opacity:1; transform:none; }

/* ============================================================ RESPONSIVE */
@media (max-width:640px) {
    .hero-rings  { display:none; }
    .hero-scroll { display:none; }
    .hero-badge img { width:44px; height:44px; }
    .hp-section-header { flex-direction:column; align-items:flex-start; }
    .ticker-label { font-size:10px; padding:10px 20px 10px 14px; }
}
@media (min-width:1024px) {
    .news-grid        { grid-template-columns:repeat(3,1fr); }
    .competition-grid { grid-template-columns:repeat(3,1fr); }
}
@media print {
    .hero,.scrolling-news,footer { display:none; }
    body { background:white; color:black; }
}
@supports (-webkit-touch-callout:none) { .hero-bg { background-attachment:scroll; } }
</style>

<script>
/* ============================================================
   GLOBALNE FUNKCIJE — NE DIRATI
   ============================================================ */
window.toggleClub = function(headerElement) {
    var card = headerElement.closest('.club-card');
    if (!card) return;
    var panel = card.querySelector('.details-panel');
    var arrow = card.querySelector('.arrow');
    if (!panel || !arrow) return;
    document.querySelectorAll('.club-card').forEach(function(otherCard) {
        if (otherCard !== card) {
            var op = otherCard.querySelector('.details-panel');
            var oa = otherCard.querySelector('.arrow');
            if (op) op.classList.remove('open');
            if (oa) oa.classList.remove('rotated');
        }
    });
    panel.classList.toggle('open');
    arrow.classList.toggle('rotated');
};

window.initModule = function() {
    setTimeout(function() {
        document.querySelectorAll('.club-card,.details-panel,.arrow').forEach(function(el) {
            el.style.transform = 'translateZ(0)';
            setTimeout(function() { el.style.transform = ''; }, 10);
        });
    }, 50);
};

function _executeScripts(container) {
    Array.from(container.querySelectorAll('script')).forEach(function(old) {
        var s = document.createElement('script');
        if (old.src) { s.src = old.src; document.body.appendChild(s); }
        else { s.textContent = old.textContent; document.body.appendChild(s); document.body.removeChild(s); }
    });
    if (typeof window.initModule === 'function') setTimeout(window.initModule, 100);
}

window.loadModule = function(file) {
    console.log('Ucitavam modul:', file);
    var lang = localStorage.getItem('hss_lang') ||
               document.querySelector('meta[name="page-lang"]')?.getAttribute('content') || 'hr';
    var sep = file.indexOf('?') !== -1 ? '&' : '?';
    var contentDiv = document.getElementById('content');
    contentDiv.innerHTML = '<div style="padding:80px 40px;text-align:center;color:rgba(240,234,216,.4);">'
        + '<i class="fas fa-circle-notch fa-spin" style="font-size:2rem;color:#e8c84a;display:block;margin-bottom:14px;"></i>'
        + (lang === 'en' ? 'Loading...' : 'Ucitavam...') + '</div>';
    fetch(file + sep + 'lang=' + lang)
        .then(function(r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
        .then(function(html) { contentDiv.innerHTML = html; _executeScripts(contentDiv); })
        .catch(function(err) {
            contentDiv.innerHTML = '<div style="background:rgba(192,23,26,.15);color:#fca5a5;border-left:3px solid #c0171a;padding:18px 22px;border-radius:2px;margin:24px;">'
                + (lang === 'en' ? 'Error loading: ' : 'Greska pri ucitavanju: ') + err.message + '</div>';
        });
};

function loadModule(file) { window.loadModule(file); }

document.addEventListener('submit', function(e) {
    var form = e.target;
    var contentDiv = document.getElementById('content');
    if (!contentDiv || !contentDiv.contains(form)) return;
    e.preventDefault();
    var url = form.getAttribute('action') || window.location.href;
    var lang = localStorage.getItem('hss_lang') || 'hr';
    contentDiv.innerHTML = '<div style="padding:80px 40px;text-align:center;color:rgba(240,234,216,.4);">'
        + '<i class="fas fa-circle-notch fa-spin" style="font-size:2rem;color:#e8c84a;display:block;margin-bottom:14px;"></i>'
        + (lang === 'en' ? 'Loading...' : 'Ucitavam...') + '</div>';
    fetch(url, { method:'POST', body:new FormData(form), credentials:'same-origin' })
        .then(function(r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
        .then(function(html) { contentDiv.innerHTML = html; _executeScripts(contentDiv); })
        .catch(function(err) {
            contentDiv.innerHTML = '<div style="background:rgba(192,23,26,.15);color:#fca5a5;border-left:3px solid #c0171a;padding:18px 22px;border-radius:2px;margin:24px;">Greska: ' + err.message + '</div>';
        });
}, true);

document.addEventListener('DOMContentLoaded', function() {
    // Ticker pause
    var sn = document.querySelector('.scrolling-news');
    var sw = document.querySelector('.scrolling-wrapper');
    if (sn && sw) {
        sn.addEventListener('mouseenter', function() { sw.style.animationPlayState='paused'; });
        sn.addEventListener('mouseleave', function() { sw.style.animationPlayState='running'; });
        sn.addEventListener('touchstart', function() { sw.style.animationPlayState='paused'; });
        sn.addEventListener('touchend',   function() { setTimeout(function() { sw.style.animationPlayState='running'; }, 2000); });
    }

    // Scroll reveal
    var els = document.querySelectorAll('.reveal,.stagger');
    if ('IntersectionObserver' in window && els.length) {
        var obs = new IntersectionObserver(function(entries) {
            entries.forEach(function(e) {
                if (e.isIntersecting) { e.target.classList.add('in'); obs.unobserve(e.target); }
            });
        }, { threshold: 0.06 });
        els.forEach(function(el) { obs.observe(el); });
    } else {
        els.forEach(function(el) { el.classList.add('in'); });
    }

    // Archery target rings — SVG drawn via JS
    var ringsEl = document.getElementById('hero-rings-svg');
    if (ringsEl) {
        var cx = 250, cy = 250;
        var radii = [230, 190, 150, 108, 68, 36, 14];
        var html = '';
        radii.forEach(function(r, i) {
            var op = 0.38 + i * 0.09;
            html += '<circle cx="'+cx+'" cy="'+cy+'" r="'+r+'" fill="none" stroke="#e8c84a" stroke-width="1.5" stroke-opacity="'+op.toFixed(2)+'"/>';
        });
        html += '<line x1="'+(cx-230)+'" y1="'+cy+'" x2="'+(cx+230)+'" y2="'+cy+'" stroke="#e8c84a" stroke-width="0.8" stroke-opacity="0.5"/>';
        html += '<line x1="'+cx+'" y1="'+(cy-230)+'" x2="'+cx+'" y2="'+(cy+230)+'" stroke="#e8c84a" stroke-width="0.8" stroke-opacity="0.5"/>';
        ringsEl.innerHTML = html;
    }

    var resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            var nav = document.querySelector('nav');
            if (nav) { nav.style.display='none'; nav.offsetHeight; nav.style.display=''; }
        }, 250);
    });
});

// SPONZORI
(function() {
    var lang = localStorage.getItem('hss_lang') || '<?= $lang ?>';
    fetch('api/sponzori.php')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            var container = document.getElementById('sponzori-preview');
            if (!container) return;
            if (!data.status || data.status !== 'success' || !data.data || !data.data.length) {
                container.innerHTML = '<div class="sponzori-loading">'+(lang==='en'?'No sponsors.':'Nema sponzora.')+'</div>';
                return;
            }
            var ord = {generalni:1,zlatni:2,srebrni:3,broncani:4,ostalo:5};
            var sp  = data.data.sort(function(a,b){ return (ord[a.razina]||9)-(ord[b.razina]||9); });
            var lbl = {generalni:lang==='en'?'General':'Generalni',zlatni:lang==='en'?'Gold':'Zlatni',srebrni:lang==='en'?'Silver':'Srebrni',broncani:lang==='en'?'Bronze':'Broncani',ostalo:lang==='en'?'Other':'Ostalo'};
            var html = '';
            sp.forEach(function(s) {
                var ini = (s.naziv||'?').charAt(0).toUpperCase();
                var ph  = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='60'%3E%3Crect width='120' height='60' fill='%23192b18'/%3E%3Ctext x='50%25' y='50%25' font-size='22' font-family='serif' fill='%23e8c84a' text-anchor='middle' dy='.3em'%3E"+ini+"%3C/text%3E%3C/svg%3E";
                html += '<div class="sponzor-preview-card" onclick="loadModule(\'sponzori.php\')" title="'+(s.naziv||'')+'">'
                     + '<img src="'+(s.logo||ph)+'" alt="'+(s.naziv||'')+'" onerror="this.onerror=null;this.src=\''+ph+'\'">'
                     + '<div class="sponzor-preview-name">'+(s.naziv||'')+'</div>'
                     + '<span class="sponzor-preview-badge '+(s.razina||'ostalo')+'">'+(lbl[s.razina]||s.razina)+'</span>'
                     + '</div>';
            });
            container.innerHTML = html;
        })
        .catch(function() {
            var c = document.getElementById('sponzori-preview');
            if (c) c.innerHTML = '<div class="sponzori-loading"><i class="fas fa-exclamation-triangle"></i> '+(localStorage.getItem('hss_lang')==='en'?'Error loading sponsors.':'Greska pri ucitavanju sponzora.')+'</div>';
        });
})();

console.log('Globalne funkcije ucitane');
</script>
</head>
<body>

<?php require_once 'header.php'; ?>

<!-- HERO -->
<div class="hero">
    <div class="hero-bg" style="background-image:url('<?= htmlspecialchars($heroBg) ?>');"></div>
    <div class="hero-overlay"></div>

    <svg class="hero-rings" viewBox="0 0 500 500" xmlns="http://www.w3.org/2000/svg"
         id="hero-rings-svg" aria-hidden="true"></svg>

    <div class="hero-content">
        <div class="hero-badge">
            <img src="assets/skglina.png" alt="SK Glina logo">
            <div class="hero-badge-text">
                <span class="hero-badge-top"><?= t('Strelicarski klub', 'Archery Club') ?></span>
                <span class="hero-badge-sub"><?= t('Glina · Hrvatska', 'Glina · Croatia') ?></span>
            </div>
        </div>

        <h1 class="hero-title">
            <span class="hero-line"><?= t('MALI KLUB', 'SMALL CLUB') ?></span>
            <span class="hero-line hero-line--gold"><?= t('ZA VELIKE', 'FOR GREAT') ?></span>
            <span class="hero-line hero-line--outline"><?= t('USPJEHE', 'SUCCESS') ?></span>
        </h1>

        <div class="hero-disciplines">
            <span class="hero-tag"><i class="fas fa-tree"></i> <?= t('Terensko', 'Field') ?></span>
            <span class="hero-tag"><i class="fas fa-paw"></i> <?= t('3D', '3D') ?></span>
            <span class="hero-tag"><i class="fas fa-bullseye"></i> <?= t('Metno', 'Target') ?></span>
        </div>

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

<!-- TICKER -->
<div class="scrolling-news">
    <div class="ticker-label"><i class="fas fa-crosshairs"></i> <?= t('VIJESTI', 'NEWS') ?></div>
    <div class="ticker-wrapper-outer">
        <div class="scrolling-wrapper">
            <?php for ($i = 0; $i < 2; $i++): foreach ($scrollNews as $sn): ?>
                <a onclick="loadModule('vijest.php?id=<?= (int)$sn['id'] ?>')"><?= htmlspecialchars($sn['title']) ?></a>
            <?php endforeach; endfor; ?>
        </div>
    </div>
</div>

<!-- MAIN -->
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
        <div class="news-grid stagger">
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
                        <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($n['title']) ?>" loading="lazy"
                             onerror="this.src='<?= $baseUrl ?>/assets/img/news-placeholder.jpg'">
                        <span class="news-card-tag"><?= t('Vijest', 'News') ?></span>
                    </div>
                    <div class="news-body">
                        <h3><?= htmlspecialchars($n['title']) ?></h3>
                        <?php if (!empty($n['summary'])): ?><p><?= htmlspecialchars($n['summary']) ?></p><?php endif; ?>
                        <div class="news-card-foot">
                            <span class="news-read-more"><?= t('Citaj vise', 'Read more') ?> <i class="fas fa-arrow-right"></i></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- KALENDAR -->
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
        <div class="competition-grid stagger">
            <?php
            $cm = [
                ['label'=>t('Prethodno','Previous'),'cls'=>'status-past',   'icon'=>'fa-flag-checkered','card'=>'is-past'],
                ['label'=>t('Nadolazece','Upcoming'),'cls'=>'status-current','icon'=>'fa-calendar-check','card'=>'is-current'],
                ['label'=>t('Sljedece','Next'),      'cls'=>'status-next',   'icon'=>'fa-calendar-alt',  'card'=>'is-next'],
            ];
            foreach ($competitions as $idx => $c):
                if (!$c) continue;
                $m = $cm[$idx];
            ?>
            <div class="card-competition <?= $m['card'] ?>" onclick="loadModule('kalendar.php')">
                <div class="card-competition-header">
                    <h4><?= htmlspecialchars($c['naziv_turnira']) ?></h4>
                    <span class="card-competition-status <?= $m['cls'] ?>">
                        <i class="fas <?= $m['icon'] ?>"></i> <?= $m['label'] ?>
                    </span>
                </div>
                <div class="card-competition-body">
                    <div class="card-competition-row"><i class="fas fa-user-tie"></i><span><strong><?= t('Organizator','Organizer') ?>:</strong> <?= htmlspecialchars($c['organizator']) ?></span></div>
                    <div class="card-competition-row"><i class="fas fa-map-marker-alt"></i><span><strong><?= t('Mjesto','Location') ?>:</strong> <?= htmlspecialchars($c['mjesto']) ?></span></div>
                    <div class="card-competition-row"><i class="far fa-calendar"></i><span><strong><?= t('Datum','Date') ?>:</strong> <?= date('d.m.Y',strtotime($c['datum_pocetka'])) ?> – <?= date('d.m.Y',strtotime($c['datum_zavrsetka'])) ?></span></div>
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
                <span class="hp-section-eyebrow"><i class="fas fa-bullseye"></i> <?= t('Aktivno','Active') ?></span>
                <h2 class="hp-section-h2"><?= t('Prijave otvorene','Registration open') ?></h2>
            </div>
            <a class="hp-section-link" onclick="loadModule('prijava.php')">
                <?= t('Prijavi se','Register now') ?> <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        <div class="open-reg-grid stagger">
            <?php foreach ($otvorenaNatjecanja as $c): ?>
            <div class="card-open-reg" onclick="loadModule('prijava.php')">
                <div class="card-open-reg-header">
                    <h4><?= htmlspecialchars($c['naziv_turnira']) ?></h4>
                    <span class="card-competition-status status-open">
                        <i class="fas fa-circle" style="font-size:.4rem;"></i> <?= t('Otvorene','Open') ?>
                    </span>
                </div>
                <div class="card-open-reg-body">
                    <div class="card-open-reg-row"><i class="fas fa-user-tie"></i><span><strong><?= t('Organizator','Organizer') ?>:</strong> <?= htmlspecialchars($c['organizator']) ?></span></div>
                    <div class="card-open-reg-row"><i class="fas fa-map-marker-alt"></i><span><strong><?= t('Mjesto','Location') ?>:</strong> <?= htmlspecialchars($c['mjesto']) ?></span></div>
                    <div class="card-open-reg-row"><i class="far fa-calendar"></i><span><strong><?= t('Datum','Date') ?>:</strong> <?= date('d.m.Y',strtotime($c['datum_pocetka'])) ?><?php if ($c['datum_zavrsetka'] && $c['datum_zavrsetka']!==$c['datum_pocetka']): ?> – <?= date('d.m.Y',strtotime($c['datum_zavrsetka'])) ?><?php endif; ?></span></div>
                    <?php if (!empty($c['format_natjecanja'])): ?>
                    <div class="card-open-reg-row"><i class="fas fa-tags"></i><span><strong><?= t('Format','Format') ?>:</strong> <?= htmlspecialchars($c['format_natjecanja']) ?></span></div>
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
                <span class="hp-section-eyebrow"><i class="fas fa-handshake"></i> <?= t('Partneri','Partners') ?></span>
                <h2 class="hp-section-h2"><?= t('Sponzori i partneri','Sponsors & partners') ?></h2>
            </div>
            <a class="hp-section-link" onclick="loadModule('sponzori.php')">
                <?= t('Svi sponzori','All sponsors') ?> <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        <div class="sponzori-preview-grid stagger" id="sponzori-preview">
            <div class="sponzori-loading">
                <i class="fas fa-circle-notch fa-spin"></i> <?= t('Ucitavam sponzore...','Loading sponsors...') ?>
            </div>
        </div>
    </section>

</main>

<!-- FOOTER -->
<footer>
    <div class="footer-logo-row">
        <img src="assets/skglina.png" alt="SK Glina">
        <div class="footer-brand"><?= t('SK', 'AC') ?> <span><?= t('GLINA','GLINA') ?></span></div>
    </div>
    <div class="footer-divider"></div>
    <p>&copy; <?= date('Y') ?> <?= t('Hrvatski strelicarski savez &middot; Sva prava pridrzana','Croatian Archery Federation &middot; All rights reserved') ?></p>
    <a href="#"><?= t('Politika privatnosti','Privacy policy') ?></a>
</footer>

<script src="assets/js/header.js"></script>
<?php ob_end_flush(); ?>
</body>
</html>