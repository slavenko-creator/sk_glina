<?php
// kalendar.php

if (!isset($pdo)) {
    die("<div class='error'>Kalendar: PDO konekcija nije dostupna. Provjerite config/database.php</div>");
}

require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        || (!empty($_SERVER['HTTP_X_FORWARDED_SSL'])   && $_SERVER['HTTP_X_FORWARDED_SSL']   === 'on')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
$protocol  = $isHttps ? 'https' : 'http';
$host      = $_SERVER['HTTP_HOST'];
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$baseUrl   = $protocol . '://' . $host . $scriptDir;

if (!function_exists('esc')) {
    function esc($v) {
        return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
    }
}

function fmtDate($d) {
    return date('d.m.Y.', strtotime($d));
}

// Dohvati sve godine s vidljivim natjecanjima
$stmt = $pdo->query("
    SELECT DISTINCT YEAR(datum_pocetka) AS godina
    FROM natjecanja
    WHERE vidljivo = 1 AND datum_pocetka IS NOT NULL
    ORDER BY godina DESC
");
$godine = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Dohvati natjecanja po godini
$natjecanjaByYear = [];
foreach ($godine as $g) {
    $stmt = $pdo->prepare("
        SELECT n.*, d.poziv, d.raspored, d.kvalifikacije, d.eliminacije, d.ekipe
        FROM natjecanja n
        LEFT JOIN dokumenti_natjecanja d ON d.natjecanje_id = n.id
        WHERE YEAR(n.datum_pocetka) = :g AND n.vidljivo = 1
        ORDER BY n.datum_pocetka ASC
    ");
    $stmt->execute(['g' => $g]);
    $natjecanjaByYear[$g] = $stmt->fetchAll();
}

// Dohvati sve rezultate članova, grupirano po natjecanje_id
$rezultatiByNatjecanje = [];
try {
    $stmtRez = $pdo->query("
        SELECT * FROM natjecanja_rezultati
        ORDER BY plasman ASC, prezime ASC, ime ASC
    ");
    foreach ($stmtRez->fetchAll() as $r) {
        $rezultatiByNatjecanje[$r['natjecanje_id']][] = $r;
    }
} catch (Exception $e) {
    // Tablica možda još nije kreirana
    $rezultatiByNatjecanje = [];
}

$danas          = date('Y-m-d');
$najblizaGodina = null;
$najbliziIndex  = null;

$minRazlikaFuture = INF;
foreach ($natjecanjaByYear as $godina => $natjecanja) {
    foreach ($natjecanja as $index => $natjecanje) {
        if (empty($natjecanje['datum_pocetka'])) continue;
        if ($natjecanje['datum_pocetka'] >= $danas) {
            $razlika = strtotime($natjecanje['datum_pocetka']) - strtotime($danas);
            if ($razlika < $minRazlikaFuture) {
                $minRazlikaFuture = $razlika;
                $najblizaGodina   = $godina;
                $najbliziIndex    = $index;
            }
        }
    }
}

if ($najblizaGodina === null) {
    $maxDatumPast = null;
    foreach ($natjecanjaByYear as $godina => $natjecanja) {
        foreach ($natjecanja as $index => $natjecanje) {
            if (empty($natjecanje['datum_pocetka'])) continue;
            if ($natjecanje['datum_pocetka'] < $danas) {
                if ($maxDatumPast === null || $natjecanje['datum_pocetka'] > $maxDatumPast) {
                    $maxDatumPast   = $natjecanje['datum_pocetka'];
                    $najblizaGodina = $godina;
                    $najbliziIndex  = $index;
                }
            }
        }
    }
}

if ($najblizaGodina === null && !empty($natjecanjaByYear)) {
    $najblizaGodina = array_key_first($natjecanjaByYear);
    $najbliziIndex  = 0;
}

$ukupno_natjecanja = 0;
foreach ($natjecanjaByYear as $natjecanja) {
    $ukupno_natjecanja += count($natjecanja);
}

$statusText = [
    'najavljeno'          => t('Najavljeno',          'Announced'),
    'otvorene_prijave'    => t('Otvorene prijave',    'Registration open'),
    'zatvorene_prijave'   => t('Zatvorene prijave',   'Registration closed'),
    'održano'             => t('Održano',              'Completed'),
];

$docs = [
    'poziv'         => ['fa-file-alt',    t('Poziv',         'Invitation')],
    'raspored'      => ['fa-calendar-day',t('Raspored',      'Schedule')],
    'kvalifikacije' => ['fa-crosshairs',  t('Kvalifikacije', 'Qualifications')],
    'eliminacije'   => ['fa-trophy',      t('Eliminacije',   'Eliminations')],
    'ekipe'         => ['fa-users',       t('Ekipe',         'Teams')],
];

$stilLabels = [
    'recurve'     => 'Recurve',
    'compound'    => 'Compound',
    'barebow'     => 'Barebow',
    'longbow'     => 'Longbow',
    'traditional' => 'Traditional',
];
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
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

* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: 'Rajdhani', sans-serif;
    background: var(--bg-light);
    color: var(--text-dark);
    line-height: 1.6;
    overflow-x: hidden;
}

::-webkit-scrollbar { width:8px; height:8px; }
::-webkit-scrollbar-track { background:var(--white); border-radius:10px; }
::-webkit-scrollbar-thumb { background:linear-gradient(135deg,var(--purple),var(--red)); border-radius:10px; }
::-webkit-scrollbar-thumb:hover { background:linear-gradient(135deg,var(--red),var(--yellow)); }

.kal-wrap { max-width:1200px; margin:40px auto; padding:0 24px; }

.kal-wrap .page-header {
    background: var(--bg-card);
    backdrop-filter: blur(12px);
    border-radius: 32px;
    padding: 40px 32px;
    margin-bottom: 40px;
    box-shadow: var(--glass-shadow);
    text-align: center;
    border: 1px solid var(--glass-border);
    animation: headerReveal 0.8s var(--transition-smooth) both;
}

@keyframes headerReveal {
    from { opacity:0; transform:translateY(-30px); }
    to   { opacity:1; transform:translateY(0); }
}

.kal-wrap .page-header h1 {
    font-family: 'Orbitron', monospace;
    font-size: clamp(28px, 5vw, 48px);
    margin-bottom: 8px;
    font-weight: 800;
    letter-spacing: -0.02em;
    background: linear-gradient(135deg, var(--black), var(--purple));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.kal-wrap .page-header p { font-size:1rem; color:var(--text-gray); font-weight:500; }

.kal-info-bar {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    padding: 20px 28px;
    margin-bottom: 32px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.kal-godina-selector { display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
.kal-godina-label { font-family:'Orbitron',monospace; font-size:0.85rem; font-weight:700; color:var(--purple); text-transform:uppercase; letter-spacing:0.05em; }
.kal-godina-buttons { display:flex; flex-wrap:wrap; gap:10px; }

.kal-godina-btn {
    padding: 8px 20px;
    border-radius: 40px;
    border: 1px solid var(--glass-border);
    background: rgba(255,255,255,0.5);
    font-family: 'Orbitron', monospace;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--text-gray);
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
}
.kal-godina-btn:hover { border-color:var(--purple); color:var(--purple); background:rgba(139,0,255,0.05); transform:translateY(-2px); }
.kal-godina-btn.active { background:linear-gradient(135deg,var(--purple),var(--red)); color:var(--white); border-color:transparent; box-shadow:0 4px 12px rgba(139,0,255,0.3); }

.kal-stats { display:flex; gap:24px; align-items:center; }
.kal-stat { text-align:center; }
.kal-stat-num { font-family:'Orbitron',monospace; font-size:1.6rem; font-weight:800; background:linear-gradient(135deg,var(--purple),var(--red)); -webkit-background-clip:text; background-clip:text; color:transparent; line-height:1; }
.kal-stat-lbl { font-size:0.7rem; color:var(--text-gray); text-transform:uppercase; letter-spacing:0.05em; margin-top:4px; }
.kal-stat-divider { width:1px; height:40px; background:linear-gradient(180deg,transparent,var(--purple),transparent); }

.kal-godina-blok { display:none; }

.kal-godina-title {
    font-family: 'Orbitron', monospace;
    font-size: 1.6rem;
    color: var(--black);
    font-weight: 800;
    margin: 0 0 24px;
    padding-bottom: 12px;
    border-bottom: 3px solid var(--purple);
    display: flex;
    align-items: center;
    gap: 12px;
    letter-spacing: -0.01em;
}
.kal-godina-title i { background:linear-gradient(135deg,var(--purple),var(--red)); -webkit-background-clip:text; background-clip:text; color:transparent; }

.kal-accordion {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    margin-bottom: 28px;
}

.kal-accordion-item { border-bottom:1px solid rgba(139,0,255,0.08); }
.kal-accordion-item:last-child { border-bottom:none; }

.kal-accordion-toggle {
    width: 100%;
    padding: 20px 28px;
    text-align: left;
    background: none;
    border: none;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    transition: all 0.3s var(--transition-smooth);
}
.kal-accordion-toggle:hover { background:rgba(139,0,255,0.04); }
.kal-accordion-item.active > .kal-accordion-toggle { background:linear-gradient(135deg,rgba(139,0,255,0.06),rgba(255,0,0,0.03)); }

.kal-accordion-title {
    flex-grow: 1;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    font-family: 'Orbitron', monospace;
    font-size: 1rem;
    font-weight: 700;
    color: var(--black);
    text-align: left;
}

.kal-datum-pill { font-size:0.75rem; font-weight:500; color:var(--text-gray); background:rgba(139,0,255,0.08); padding:4px 14px; border-radius:30px; white-space:nowrap; border:1px solid rgba(139,0,255,0.1); }

.kal-status-pill { font-size:0.7rem; font-weight:700; padding:4px 14px; border-radius:30px; display:inline-flex; align-items:center; gap:6px; white-space:nowrap; letter-spacing:0.03em; }
.kal-status-pill.otvorene  { background:rgba(22,163,74,0.12); color:#166534; border:1px solid rgba(22,163,74,0.2); }
.kal-status-pill.zatvorene { background:rgba(217,119,6,0.1); color:#854d0e; border:1px solid rgba(217,119,6,0.2); }
.kal-status-pill.odrzano   { background:rgba(100,116,139,0.08); color:#64748b; border:1px solid rgba(100,116,139,0.15); }
.kal-status-pill.najavljeno { background:rgba(30,64,175,0.08); color:#1e40af; border:1px solid rgba(30,64,175,0.15); }

.kal-accordion-icon {
    width: 32px; height: 32px; border-radius: 50%;
    background: rgba(139,0,255,0.08); color: var(--purple);
    display: flex; align-items: center; justify-content: center;
    font-size: 0.8rem; flex-shrink: 0;
    transition: all 0.3s var(--transition-smooth);
}
.kal-accordion-item.active .kal-accordion-icon { background:linear-gradient(135deg,var(--purple),var(--red)); color:var(--white); transform:rotate(180deg); }

.kal-accordion-content { max-height:0; overflow:hidden; transition:max-height 0.5s var(--transition-smooth); }
.kal-accordion-item.active .kal-accordion-content { max-height:2400px; }

.kal-turnir-body { padding:0 28px 28px; }

.kal-meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    background: rgba(139,0,255,0.03);
    border: 1px solid rgba(139,0,255,0.1);
    border-radius: 20px;
    padding: 20px;
    margin-bottom: 20px;
}
.kal-meta-item { display:flex; flex-direction:column; gap:6px; }
.kal-meta-label { font-size:0.7rem; font-weight:800; color:var(--purple); text-transform:uppercase; letter-spacing:0.08em; display:flex; align-items:center; gap:6px; }
.kal-meta-label i { color:var(--red); }
.kal-meta-value { font-size:0.9rem; color:var(--text-dark); font-weight:500; }

.kal-docs { display:flex; flex-wrap:wrap; gap:12px; margin-bottom:20px; }
.kal-doc-link {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 20px;
    background: rgba(139,0,255,0.06); color: var(--purple);
    border: 1px solid rgba(139,0,255,0.15); border-radius: 50px;
    text-decoration: none; font-size: 0.8rem; font-weight: 600;
    transition: all 0.3s var(--transition-smooth);
}
.kal-doc-link:hover { background:linear-gradient(135deg,var(--purple),var(--red)); color:var(--white); border-color:transparent; transform:translateY(-2px); box-shadow:0 6px 16px rgba(139,0,255,0.2); }
.kal-no-docs { font-size:0.85rem; color:var(--text-gray); font-style:italic; padding:8px 0; }

.kal-prijave-section {
    background: linear-gradient(135deg,rgba(22,163,74,0.08),rgba(22,163,74,0.03));
    backdrop-filter: blur(8px);
    border: 1px solid rgba(22,163,74,0.2);
    border-left: 4px solid #16a34a;
    border-radius: 20px;
    padding: 20px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 20px;
}
.kal-prijave-info { display:flex; align-items:center; gap:16px; }
.kal-prijave-icon { width:50px; height:50px; background:linear-gradient(135deg,#16a34a,#15803d); border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-size:1.2rem; flex-shrink:0; box-shadow:0 4px 12px rgba(22,163,74,0.3); }
.kal-prijave-text h4 { margin:0 0 4px; font-size:0.95rem; font-weight:800; color:#166534; font-family:'Orbitron',monospace; }
.kal-prijave-text p { margin:0; font-size:0.8rem; color:#15803d; }
.kal-btn-prijavi {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 12px 28px;
    background: linear-gradient(135deg,var(--purple),var(--red));
    color: var(--white); border: none; border-radius: 50px;
    font-family: 'Orbitron', monospace; font-size: 0.8rem; font-weight: 700;
    letter-spacing: 0.05em; cursor: pointer;
    transition: all 0.3s var(--transition-smooth); white-space: nowrap;
}
.kal-btn-prijavi:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(139,0,255,0.3); gap:14px; }

/* ── REZULTATI SEKCIJA ───────────────────────────────────── */
.kal-rezultati-section {
    margin-top: 8px;
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid rgba(139,0,255,0.15);
}

.kal-rezultati-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 20px;
    background: linear-gradient(135deg, rgba(139,0,255,0.08), rgba(255,215,0,0.06));
    border-bottom: 1px solid rgba(139,0,255,0.1);
}

.kal-rezultati-header-icon {
    width: 36px; height: 36px;
    background: linear-gradient(135deg, var(--purple), var(--red));
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: white; font-size: 0.85rem; flex-shrink: 0;
}

.kal-rezultati-header-text {
    flex: 1;
}

.kal-rezultati-header-text h4 {
    font-family: 'Orbitron', monospace;
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--purple);
    margin: 0 0 2px;
    letter-spacing: 0.03em;
}

.kal-rezultati-header-text span {
    font-size: 0.75rem;
    color: var(--text-gray);
    font-weight: 500;
}

.kal-rezultati-count {
    font-family: 'Orbitron', monospace;
    font-size: 0.75rem;
    font-weight: 700;
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: white;
    padding: 3px 12px;
    border-radius: 20px;
}

/* Tablica rezultata */
.kal-rez-table-wrap { overflow-x: auto; }

.kal-rez-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.85rem;
    min-width: 560px;
}

.kal-rez-table thead tr {
    background: rgba(139,0,255,0.05);
}

.kal-rez-table thead th {
    padding: 10px 14px;
    text-align: left;
    font-size: 0.7rem;
    font-weight: 800;
    color: var(--purple);
    text-transform: uppercase;
    letter-spacing: 0.06em;
    white-space: nowrap;
    border-bottom: 1px solid rgba(139,0,255,0.12);
}

.kal-rez-table tbody td {
    padding: 11px 14px;
    border-bottom: 1px solid rgba(139,0,255,0.06);
    color: var(--text-dark);
    vertical-align: middle;
}

.kal-rez-table tbody tr:last-child td { border-bottom: none; }
.kal-rez-table tbody tr:hover { background: rgba(139,0,255,0.03); }

/* Rank badge */
.kal-rank {
    display: inline-flex;
    align-items: center; justify-content: center;
    width: 30px; height: 30px;
    border-radius: 50%;
    font-weight: 800;
    font-size: 0.82rem;
    font-family: 'Orbitron', monospace;
}
.kal-rank-1 { background: linear-gradient(135deg, #ffd700, #f59e0b); color: #78350f; box-shadow: 0 2px 8px rgba(245,158,11,0.4); }
.kal-rank-2 { background: linear-gradient(135deg, #e2e8f0, #cbd5e1); color: #334155; }
.kal-rank-3 { background: linear-gradient(135deg, #fed7aa, #fb923c); color: #7c2d12; }
.kal-rank-n { background: rgba(139,0,255,0.08); color: var(--purple); }
.kal-rank-none { color: #94a3b8; font-size: 0.85rem; }

/* Spol pill */
.kal-spol { display:inline-flex; align-items:center; gap:4px; padding:2px 10px; border-radius:20px; font-size:0.72rem; font-weight:700; }
.kal-spol-m { background: rgba(59,130,246,0.1); color: #1e40af; }
.kal-spol-z { background: rgba(236,72,153,0.1); color: #9d174d; }

/* Stil tag */
.kal-stil { font-size:0.78rem; font-weight:600; color: var(--text-gray); background: rgba(139,0,255,0.06); padding: 2px 10px; border-radius: 20px; }

/* Rezultat broj */
.kal-rez-num { font-family:'Orbitron',monospace; font-size:0.9rem; font-weight:700; color: var(--purple); }
.kal-rez-unit { font-size:0.7rem; color: var(--text-gray); margin-left:2px; }

/* Nema nastupa */
.kal-nema-nastupa {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 20px 24px;
    background: rgba(248,250,252,0.8);
}

.kal-nema-nastupa i {
    font-size: 1.4rem;
    color: #cbd5e1;
    flex-shrink: 0;
}

.kal-nema-nastupa span {
    font-size: 0.875rem;
    color: #94a3b8;
    font-style: italic;
    font-weight: 500;
}

/* ── EMPTY STATE ───────────────────────────────────────── */
.kal-empty {
    text-align: center; padding: 60px 20px;
    background: var(--bg-card); backdrop-filter: blur(10px);
    border-radius: 28px; border: 1px solid var(--glass-border);
    color: var(--text-gray);
}
.kal-empty i { font-size:3rem; background:linear-gradient(135deg,var(--purple),var(--red)); -webkit-background-clip:text; background-clip:text; color:transparent; display:block; margin-bottom:16px; }
.kal-empty h3 { color:var(--black); margin-bottom:8px; font-family:'Orbitron',monospace; }

::selection { background:linear-gradient(135deg,var(--purple),var(--red)); color:var(--white); }

@media(max-width:768px) {
    .kal-wrap { padding:0 16px; margin:24px auto; }
    .kal-wrap .page-header { padding:28px 20px; margin-bottom:28px; }
    .kal-wrap .page-header h1 { font-size:1.6rem; }
    .kal-info-bar { flex-direction:column; align-items:flex-start; padding:18px 22px; }
    .kal-stats { align-self:center; }
    .kal-meta-grid { grid-template-columns:1fr 1fr; }
    .kal-accordion-toggle { padding:16px 20px; }
    .kal-accordion-title { font-size:0.9rem; }
    .kal-turnir-body { padding:0 16px 20px; }
    .kal-prijave-section { flex-direction:column; align-items:flex-start; }
    .kal-btn-prijavi { width:100%; justify-content:center; }
    .kal-rez-table thead th, .kal-rez-table tbody td { padding:9px 10px; }
}

@media(max-width:480px) {
    .kal-wrap .page-header h1 { font-size:1.4rem; }
    .kal-meta-grid { grid-template-columns:1fr; }
    .kal-godina-title { font-size:1.3rem; }
    .kal-doc-link { width:100%; justify-content:center; }
}
</style>

<div class="kal-wrap">

    <div class="page-header">
        <h1><?= t('Kalendar natjecanja', 'Competition calendar') ?></h1>
        <p><?= t('Hrvatski streličarski savez – raspored natjecanja', 'Croatian Archery Federation – competition schedule') ?></p>
    </div>

    <div class="kal-info-bar">
        <div class="kal-godina-selector">
            <span class="kal-godina-label">
                <i class="fas fa-calendar" style="margin-right:6px;"></i>
                <?= t('Godina', 'Year') ?>:
            </span>
            <div class="kal-godina-buttons">
                <?php foreach ($godine as $g): ?>
                    <button class="kal-godina-btn <?= ($g == $najblizaGodina) ? 'active' : '' ?>" data-godina="<?= $g ?>">
                        <?= $g ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="kal-stats">
            <div class="kal-stat">
                <div class="kal-stat-num"><?= count($godine) ?></div>
                <div class="kal-stat-lbl"><?= t('Godina', 'Years') ?></div>
            </div>
            <div class="kal-stat-divider"></div>
            <div class="kal-stat">
                <div class="kal-stat-num"><?= $ukupno_natjecanja ?></div>
                <div class="kal-stat-lbl"><?= t('Natjecanja', 'Competitions') ?></div>
            </div>
        </div>
    </div>

    <?php foreach ($natjecanjaByYear as $godina => $natjecanja): ?>
    <div class="kal-godina-blok" data-godina="<?= $godina ?>" style="<?= ($godina == $najblizaGodina) ? 'display:block;' : 'display:none;' ?>">

        <h2 class="kal-godina-title">
            <i class="fas fa-calendar-alt"></i>
            <?= t('Natjecanja', 'Competitions') ?> <?= $godina ?>
        </h2>

        <?php if (empty($natjecanja)): ?>
            <div class="kal-empty">
                <i class="fas fa-calendar-times"></i>
                <h3><?= t("Nema natjecanja u {$godina}. godini", "No competitions in {$godina}") ?></h3>
                <p><?= t('Posjetite nas uskoro.', 'Check back soon.') ?></p>
            </div>
        <?php else: ?>
            <div class="kal-accordion">
                <?php foreach ($natjecanja as $index => $n):
                    $jeAktivan = ($godina == $najblizaGodina && $index == $najbliziIndex);
                    $status    = $n['status'] ?? '';
                    $otvoreno  = $status === 'otvorene_prijave';

                    $statusPill = '';
                    if ($status === 'otvorene_prijave') {
                        $statusPill = '<span class="kal-status-pill otvorene"><i class="fas fa-circle" style="font-size:0.4rem;"></i> ' . t('Prijave otvorene', 'Registration open') . '</span>';
                    } elseif ($status === 'zatvorene_prijave') {
                        $statusPill = '<span class="kal-status-pill zatvorene"><i class="fas fa-lock" style="font-size:0.65rem;"></i> ' . t('Prijave zatvorene', 'Registration closed') . '</span>';
                    } elseif ($status === 'održano') {
                        $statusPill = '<span class="kal-status-pill odrzano"><i class="fas fa-flag-checkered" style="font-size:0.65rem;"></i> ' . t('Održano', 'Completed') . '</span>';
                    } elseif ($status === 'najavljeno') {
                        $statusPill = '<span class="kal-status-pill najavljeno"><i class="fas fa-bullhorn" style="font-size:0.65rem;"></i> ' . t('Najavljeno', 'Announced') . '</span>';
                    }

                    $hasDocs   = false;
                    $rezultati = $rezultatiByNatjecanje[$n['id']] ?? [];
                ?>
                <div class="kal-accordion-item <?= $jeAktivan ? 'active' : '' ?>">
                    <button class="kal-accordion-toggle">
                        <span class="kal-accordion-title">
                            <?= esc($n['naziv_turnira']) ?>
                            <span class="kal-datum-pill">
                                <i class="far fa-calendar-alt" style="margin-right:4px;"></i>
                                <?= fmtDate($n['datum_pocetka']) ?>
                            </span>
                            <?= $statusPill ?>
                        </span>
                        <span class="kal-accordion-icon"><i class="fas fa-chevron-down"></i></span>
                    </button>

                    <div class="kal-accordion-content">
                        <div class="kal-turnir-body">

                            <!-- META -->
                            <div class="kal-meta-grid">
                                <div class="kal-meta-item">
                                    <span class="kal-meta-label"><i class="fas fa-user-tie"></i> <?= t('Organizator', 'Organizer') ?></span>
                                    <span class="kal-meta-value"><?= esc($n['organizator'] ?: '–') ?></span>
                                </div>
                                <div class="kal-meta-item">
                                    <span class="kal-meta-label"><i class="fas fa-map-marker-alt"></i> <?= t('Mjesto', 'Location') ?></span>
                                    <span class="kal-meta-value"><?= esc($n['mjesto'] ?: '–') ?></span>
                                </div>
                                <div class="kal-meta-item">
                                    <span class="kal-meta-label"><i class="far fa-calendar-alt"></i> <?= t('Datum', 'Date') ?></span>
                                    <span class="kal-meta-value">
                                        <?= fmtDate($n['datum_pocetka']) ?>
                                        <?php if (!empty($n['datum_zavrsetka']) && $n['datum_zavrsetka'] != $n['datum_pocetka']): ?>
                                            – <?= fmtDate($n['datum_zavrsetka']) ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <?php if (!empty($n['format_natjecanja'])): ?>
                                <div class="kal-meta-item">
                                    <span class="kal-meta-label"><i class="fas fa-list-ul"></i> <?= t('Format', 'Format') ?></span>
                                    <span class="kal-meta-value"><?= esc($n['format_natjecanja']) ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($status): ?>
                                <div class="kal-meta-item">
                                    <span class="kal-meta-label"><i class="fas fa-info-circle"></i> <?= t('Status', 'Status') ?></span>
                                    <span class="kal-meta-value"><?= esc($statusText[$status] ?? $status) ?></span>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- DOKUMENTI -->
                            <div class="kal-docs">
                                <?php foreach ($docs as $f => [$icon, $label]): ?>
                                    <?php if (!empty($n[$f])): ?>
                                        <?php
                                        $filename = basename($n[$f]);
                                        $url      = $baseUrl . '/uploads/' . $filename;
                                        $hasDocs  = true;
                                        ?>
                                        <a href="<?= esc($url) ?>" target="_blank" class="kal-doc-link">
                                            <i class="fas <?= $icon ?>"></i> <?= $label ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <?php if (!$hasDocs): ?>
                                    <span class="kal-no-docs">
                                        <i class="fas fa-folder-open" style="margin-right:6px;"></i>
                                        <?= t('Nema dostupnih dokumenata', 'No documents available') ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- PRIJAVE -->
                            <?php if ($otvoreno): ?>
                            <div class="kal-prijave-section">
                                <div class="kal-prijave-info">
                                    <div class="kal-prijave-icon"><i class="fas fa-bullseye"></i></div>
                                    <div class="kal-prijave-text">
                                        <h4><?= t('Prijave su otvorene!', 'Registration is open!') ?></h4>
                                        <p><?= t('Prijavite natjecatelje za', 'Register competitors for') ?> <?= esc($n['naziv_turnira']) ?></p>
                                    </div>
                                </div>
                                <button class="kal-btn-prijavi" onclick="loadModule('prijava.php')">
                                    <i class="fas fa-arrow-right"></i> <?= t('Prijavi se', 'Register now') ?>
                                </button>
                            </div>
                            <?php endif; ?>

                            <!-- REZULTATI ČLANOVA SK GLINA -->
                            <div class="kal-rezultati-section">
                                <div class="kal-rezultati-header">
                                    <div class="kal-rezultati-header-icon">
                                        <i class="fas fa-trophy"></i>
                                    </div>
                                    <div class="kal-rezultati-header-text">
                                        <h4><?= t('Nastupi članova SK Glina', 'SK Glina member results') ?></h4>
                                        <span><?= t('Rezultati naših strijelaca na ovom natjecanju', 'Our archers\' results at this competition') ?></span>
                                    </div>
                                    <?php if (!empty($rezultati)): ?>
                                        <span class="kal-rezultati-count"><?= count($rezultati) ?> <?= t('nastupa', 'entries') ?></span>
                                    <?php endif; ?>
                                </div>

                                <?php if (empty($rezultati)): ?>
                                    <div class="kal-nema-nastupa">
                                        <i class="fas fa-user-slash"></i>
                                        <span><?= t('Nema nastupa članova SK Glina na ovom natjecanju.', 'No SK Glina members competed at this event.') ?></span>
                                    </div>
                                <?php else: ?>
                                    <div class="kal-rez-table-wrap">
                                        <table class="kal-rez-table">
                                            <thead>
                                                <tr>
                                                    <th><?= t('Plasman', 'Place') ?></th>
                                                    <th><?= t('Natjecatelj', 'Competitor') ?></th>
                                                    <th><?= t('Spol', 'Gender') ?></th>
                                                    <th><?= t('Kategorija', 'Category') ?></th>
                                                    <th><?= t('Stil', 'Style') ?></th>
                                                    <th><?= t('Klub', 'Club') ?></th>
                                                    <th><?= t('Rezultat', 'Score') ?></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($rezultati as $r): ?>
                                                    <tr>
                                                        <td>
                                                            <?php if ($r['plasman']): ?>
                                                                <?php
                                                                $rc = 'kal-rank-n';
                                                                if ($r['plasman'] == 1)     $rc = 'kal-rank-1';
                                                                elseif ($r['plasman'] == 2) $rc = 'kal-rank-2';
                                                                elseif ($r['plasman'] == 3) $rc = 'kal-rank-3';
                                                                ?>
                                                                <span class="kal-rank <?= $rc ?>"><?= (int)$r['plasman'] ?>.</span>
                                                            <?php else: ?>
                                                                <span class="kal-rank-none">—</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><strong><?= esc($r['ime'] . ' ' . $r['prezime']) ?></strong></td>
                                                        <td>
                                                            <span class="kal-spol <?= $r['spol'] === 'm' ? 'kal-spol-m' : 'kal-spol-z' ?>">
                                                                <i class="fas <?= $r['spol'] === 'm' ? 'fa-mars' : 'fa-venus' ?>"></i>
                                                                <?= $r['spol'] === 'm' ? 'M' : 'Ž' ?>
                                                            </span>
                                                        </td>
                                                        <td><strong><?= esc($r['kategorija']) ?></strong></td>
                                                        <td><span class="kal-stil"><?= esc($stilLabels[$r['stil']] ?? $r['stil']) ?></span></td>
                                                        <td><?= esc($r['klub']) ?></td>
                                                        <td>
                                                            <?php if ($r['ukupan_rezultat'] !== null): ?>
                                                                <span class="kal-rez-num"><?= (int)$r['ukupan_rezultat'] ?></span>
                                                                <span class="kal-rez-unit">bod.</span>
                                                            <?php else: ?>
                                                                <span style="color:#94a3b8;">—</span>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <!-- /REZULTATI -->

                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

</div>

<script>
(function() {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initKalendar);
    } else {
        initKalendar();
    }

    function initKalendar() {
        var godineBtns     = document.querySelectorAll('.kal-godina-btn');
        var godineBlokovi  = document.querySelectorAll('.kal-godina-blok');
        var accordionItems = document.querySelectorAll('.kal-accordion-item');

        godineBtns.forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var godina = this.dataset.godina;
                godineBtns.forEach(function(b) { b.classList.remove('active'); });
                this.classList.add('active');
                godineBlokovi.forEach(function(blok) {
                    blok.style.display = blok.dataset.godina === godina ? 'block' : 'none';
                });
            });
        });

        accordionItems.forEach(function(item) {
            var toggle = item.querySelector('.kal-accordion-toggle');
            if (!toggle) return;
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                var jeOtvoren = item.classList.contains('active');
                accordionItems.forEach(function(other) { other.classList.remove('active'); });
                if (!jeOtvoren) item.classList.add('active');
            });
        });

        if (!document.querySelector('.kal-godina-btn.active') && godineBtns.length > 0) {
            godineBtns[0].classList.add('active');
            var prvaGodina = godineBtns[0].dataset.godina;
            godineBlokovi.forEach(function(blok) {
                blok.style.display = blok.dataset.godina === prvaGodina ? 'block' : 'none';
            });
        }
    }
})();
</script>