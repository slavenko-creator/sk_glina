<?php
// reprezentacija.php

ini_set('display_errors', 0);
error_reporting(0);

require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../../admin/config.php';
global $pdo;

$config     = include __DIR__ . '/config.php';
$discipline = $config['discipline'];
$kategorije = $config['kategorije'];
$stilovi    = $config['stilovi'];

$svi_sportasi = getSviSportasi($pdo);

$sportasi_po_kategorijama = [];
foreach ($kategorije as $kat) {
    $sportasi_po_kategorijama[$kat] = [];
}

$sportasi_po_disciplinama = [
    'WA720'    => [],
    'WA INDOOR'=> [],
    'FIELD'    => [],
    '3D'       => [],
];

foreach ($svi_sportasi as $s) {
    if (!empty($s['reprezentacija_podaci'])) {
        $podaci = explode('|', $s['reprezentacija_podaci']);
        $discipline_sportasa = [];
        foreach ($podaci as $p) {
            list($disc_id, $kategorija) = explode(':', $p);
            $naziv_discipline = $discipline[$disc_id] ?? $disc_id;
            $discipline_sportasa[] = $naziv_discipline;
            foreach (array_keys($sportasi_po_disciplinama) as $kljucna_disciplina) {
                if (stripos($naziv_discipline, $kljucna_disciplina) !== false ||
                    ($kljucna_disciplina == 'WA INDOOR' && stripos($naziv_discipline, 'Dvoransko') !== false)) {
                    if (!isset($sportasi_po_disciplinama[$kljucna_disciplina][$s['id']])) {
                        $s_copy = $s;
                        $s_copy['discipline_sportasa'] = array_unique($discipline_sportasa);
                        $sportasi_po_disciplinama[$kljucna_disciplina][$s['id']] = $s_copy;
                    }
                    break;
                }
            }
        }
        foreach ($podaci as $p) {
            list($disc_id, $kategorija) = explode(':', $p);
            if (isset($sportasi_po_kategorijama[$kategorija])) {
                $s_copy = $s;
                $s_copy['discipline_sportasa'] = array_unique($discipline_sportasa);
                $sportasi_po_kategorijama[$kategorija][] = $s_copy;
            }
        }
    }
}

foreach ($sportasi_po_kategorijama as &$kat) {
    $unique = []; $ids = [];
    foreach ($kat as $s) {
        if (!in_array($s['id'], $ids)) { $ids[] = $s['id']; $unique[] = $s; }
    }
    $kat = $unique;
    usort($kat, function($a, $b) use ($stilovi) {
        $pos_a = array_search($a['stil'], $stilovi);
        $pos_b = array_search($b['stil'], $stilovi);
        if ($pos_a === $pos_b) return strcmp($a['prezime'], $b['prezime']);
        return $pos_a - $pos_b;
    });
}

foreach ($sportasi_po_disciplinama as &$disciplina) {
    $disciplina = array_values($disciplina);
}

$uspjesi        = getUspjesi($pdo);
$dokumenti      = getDokumenti($pdo);
$obavijesti     = getObavijesti($pdo);
$strucni_stozer = getStrucniStozer($pdo);

$svi_uspjesi = [];
foreach ($svi_sportasi as $s) {
    $svi_uspjesi[$s['id']] = getUspjesiSportasa($pdo, $s['id']);
}

if (!function_exists('esc')) {
    function esc($v) {
        return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
    }
}

$kat_naslovi = [
    'Seniori M'          => t('SENIORI – MUŠKARCI',   'SENIORS – MEN'),
    'Seniori Ž'          => t('SENIORI – ŽENE',        'SENIORS – WOMEN'),
    'Juniori U21 M'      => t('JUNIORI U21 – MUŠKARCI','JUNIORS U21 – MEN'),
    'Juniori U21 Ž'      => t('JUNIORI U21 – ŽENE',    'JUNIORS U21 – WOMEN'),
    'Kadeti U18 M'       => t('KADETI U18 – MUŠKARCI', 'CADETS U18 – MEN'),
    'Kadeti U18 Ž'       => t('KADETI U18 – ŽENE',     'CADETS U18 – WOMEN'),
    'Mlađi kadeti U15 M' => t('MLAĐI KADETI U15 – M',  'YOUTH U15 – MEN'),
    'Mlađi kadeti U15 Ž' => t('MLAĐI KADETI U15 – Ž',  'YOUTH U15 – WOMEN'),
];

$spol_m = t('M', 'M');
$spol_z = t('Ž', 'F');
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ==============================================
   WORLD-CLASS CSS - REPREZENTACIJA PAGE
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

.reprezentacija-sadrzaj {
    display: block;
    background: var(--bg-light);
    font-family: 'Rajdhani', sans-serif;
}

.reprezentacija-sadrzaj .container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 24px;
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

/* Info Bar - Glass */
.reprezentacija-sadrzaj .info-bar {
    background: var(--bg-card);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    padding: 24px 28px;
    margin-bottom: 40px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    display: flex;
    justify-content: flex-end;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    animation: fadeInUp 0.6s var(--transition-smooth) both;
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.reprezentacija-sadrzaj .stats {
    display: flex;
    gap: 32px;
}

.reprezentacija-sadrzaj .stat-item {
    text-align: center;
}

.reprezentacija-sadrzaj .stat-number {
    font-family: 'Orbitron', monospace;
    font-size: 32px;
    font-weight: 800;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    line-height: 1;
}

.reprezentacija-sadrzaj .stat-label {
    font-size: 11px;
    color: var(--text-gray);
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-weight: 600;
    margin-top: 6px;
}

/* Discipline Cards */
.reprezentacija-sadrzaj .discipline-cards {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 20px;
    margin-bottom: 50px;
}

@media (max-width: 1024px) {
    .reprezentacija-sadrzaj .discipline-cards { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 768px) {
    .reprezentacija-sadrzaj .discipline-cards { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 480px) {
    .reprezentacija-sadrzaj .discipline-cards { grid-template-columns: 1fr; }
}

.reprezentacija-sadrzaj .discipline-card {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 18px 12px;
    text-align: center;
    box-shadow: var(--glass-shadow);
    cursor: pointer;
    transition: all 0.4s var(--transition-smooth);
    border: 2px solid transparent;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    min-height: 110px;
}

.reprezentacija-sadrzaj .discipline-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 20px 40px rgba(139,0,255,0.12);
    border-color: rgba(139,0,255,0.3);
}

.reprezentacija-sadrzaj .discipline-card.active {
    border-color: var(--purple);
    background: linear-gradient(135deg, rgba(139,0,255,0.08), rgba(255,0,0,0.04));
}

.reprezentacija-sadrzaj .discipline-card h3 {
    font-family: 'Orbitron', monospace;
    font-size: 15px;
    color: var(--black);
    margin-bottom: 10px;
    font-weight: 700;
    letter-spacing: 0.02em;
}

.reprezentacija-sadrzaj .discipline-card .broj-sportasa {
    font-size: 12px;
    color: var(--purple);
    background: rgba(139,0,255,0.08);
    padding: 5px 12px;
    border-radius: 30px;
    display: inline-block;
    font-weight: 600;
}

/* Kategorija Sections */
.reprezentacija-sadrzaj .kategorija {
    margin-bottom: 50px;
    display: none;
    animation: fadeInScale 0.5s var(--transition-smooth);
}

@keyframes fadeInScale {
    from { opacity: 0; transform: scale(0.98); }
    to { opacity: 1; transform: scale(1); }
}

.reprezentacija-sadrzaj .kategorija.active {
    display: block;
}

.reprezentacija-sadrzaj .kategorija h2 {
    font-family: 'Orbitron', monospace;
    font-size: clamp(24px, 4vw, 32px);
    color: var(--black);
    border-bottom: 3px solid var(--purple);
    padding-bottom: 12px;
    margin-bottom: 28px;
    position: relative;
    font-weight: 800;
    letter-spacing: -0.01em;
}

.reprezentacija-sadrzaj .kategorija h2::after {
    content: '';
    position: absolute;
    bottom: -3px;
    left: 0;
    width: 80px;
    height: 3px;
    background: linear-gradient(90deg, var(--red), var(--yellow));
}

/* Tables - Glass */
.reprezentacija-sadrzaj table {
    width: 100%;
    border-collapse: collapse;
    background: var(--bg-card);
    backdrop-filter: blur(8px);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    margin-bottom: 30px;
    border: 1px solid var(--glass-border);
}

.reprezentacija-sadrzaj th {
    background: linear-gradient(135deg, rgba(139,0,255,0.08), rgba(255,0,0,0.04));
    padding: 16px 18px;
    text-align: left;
    font-weight: 700;
    color: var(--purple);
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-family: 'Orbitron', monospace;
}

.reprezentacija-sadrzaj td {
    padding: 14px 18px;
    border-bottom: 1px solid rgba(139,0,255,0.08);
    color: var(--text-dark);
    font-weight: 500;
}

.reprezentacija-sadrzaj tr:last-child td {
    border-bottom: none;
}

.reprezentacija-sadrzaj tr:hover td {
    background: rgba(139,0,255,0.04);
    cursor: pointer;
}

/* Badges */
.reprezentacija-sadrzaj .stil-badge {
    display: inline-block;
    padding: 5px 14px;
    background: linear-gradient(135deg, rgba(139,0,255,0.12), rgba(255,0,0,0.06));
    color: var(--purple);
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
    border: 1px solid rgba(139,0,255,0.15);
}

.reprezentacija-sadrzaj .discipline-tag {
    display: inline-block;
    padding: 3px 10px;
    background: rgba(139,0,255,0.06);
    color: var(--text-gray);
    border-radius: 20px;
    font-size: 10px;
    margin: 2px;
    font-weight: 600;
}

/* Cards */
.reprezentacija-sadrzaj .grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-top: 50px;
}

@media (max-width: 768px) {
    .reprezentacija-sadrzaj .grid-2 {
        grid-template-columns: 1fr;
    }
}

.reprezentacija-sadrzaj .card {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    padding: 28px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    transition: all 0.3s var(--transition-smooth);
}

.reprezentacija-sadrzaj .card:hover {
    transform: translateY(-4px);
    border-color: var(--purple);
}

.reprezentacija-sadrzaj .card h3 {
    font-family: 'Orbitron', monospace;
    color: var(--black);
    font-size: 22px;
    margin-bottom: 20px;
    border-bottom: 2px solid var(--purple);
    padding-bottom: 12px;
    font-weight: 700;
    letter-spacing: -0.01em;
}

.reprezentacija-sadrzaj .card h4 {
    color: var(--purple);
    margin: 20px 0 12px;
    font-size: 16px;
    font-weight: 700;
}

/* Uspjesi Item */
.reprezentacija-sadrzaj .uspjeh-item {
    padding: 14px 0;
    border-bottom: 1px solid rgba(139,0,255,0.08);
}

.reprezentacija-sadrzaj .uspjeh-item:last-child {
    border-bottom: none;
}

.reprezentacija-sadrzaj .uspjeh-info h4 {
    color: var(--black);
    margin: 0 0 6px;
    font-size: 16px;
}

.reprezentacija-sadrzaj .uspjeh-info p {
    color: var(--text-gray);
    font-size: 13px;
}

/* Dokument Item */
.reprezentacija-sadrzaj .dokument-item {
    padding: 12px 0;
    border-bottom: 1px solid rgba(139,0,255,0.08);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
}

.reprezentacija-sadrzaj .dokument-item a {
    color: var(--purple);
    text-decoration: none;
    font-weight: 600;
    transition: color 0.2s;
}

.reprezentacija-sadrzaj .dokument-item a:hover {
    color: var(--red);
}

.reprezentacija-sadrzaj .rok {
    font-size: 11px;
    color: var(--red);
    font-weight: 600;
    white-space: nowrap;
}

.reprezentacija-sadrzaj .dokument-opis {
    font-size: 12px;
    color: var(--text-gray);
    width: 100%;
    margin-top: 8px;
    padding-left: 0;
}

/* Obavijest Item */
.reprezentacija-sadrzaj .obavijest-item {
    padding: 14px 0;
    border-bottom: 1px solid rgba(139,0,255,0.08);
}

.reprezentacija-sadrzaj .obavijest-item:last-child {
    border-bottom: none;
}

.reprezentacija-sadrzaj .obavijest-item h4 {
    color: var(--black);
    margin-bottom: 8px;
    font-size: 16px;
}

.reprezentacija-sadrzaj .obavijest-item p {
    color: var(--text-gray);
    line-height: 1.6;
    margin-bottom: 8px;
    font-size: 13px;
}

.reprezentacija-sadrzaj .obavijest-item small {
    color: var(--text-gray);
    font-size: 11px;
}

/* Stručni Stožer */
.reprezentacija-sadrzaj .stozer-lista {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.reprezentacija-sadrzaj .stozer-red {
    padding: 14px 18px;
    background: rgba(139,0,255,0.04);
    border-radius: 16px;
    border-left: 3px solid var(--purple);
    transition: all 0.2s;
}

.reprezentacija-sadrzaj .stozer-red:hover {
    background: rgba(139,0,255,0.08);
    transform: translateX(5px);
}

.reprezentacija-sadrzaj .stozer-pozicija {
    color: var(--purple);
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    margin-bottom: 4px;
}

.reprezentacija-sadrzaj .stozer-ime {
    color: var(--black);
    font-size: 15px;
    font-weight: 700;
}

/* Modal - Premium */
.reprezentacija-sadrzaj .modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.6);
    backdrop-filter: blur(8px);
    overflow-y: auto;
}

.reprezentacija-sadrzaj .modal-content {
    background: var(--bg-card);
    backdrop-filter: blur(20px);
    margin: 50px auto;
    padding: 32px;
    border-radius: 32px;
    max-width: 600px;
    position: relative;
    box-shadow: 0 25px 50px rgba(0,0,0,0.2);
    border: 1px solid var(--glass-border);
    animation: modalFadeIn 0.3s var(--transition-smooth);
}

@keyframes modalFadeIn {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
}

.reprezentacija-sadrzaj .modal-close {
    position: absolute;
    top: 20px;
    right: 24px;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    color: var(--text-gray);
    transition: all 0.2s;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}

.reprezentacija-sadrzaj .modal-close:hover {
    color: var(--red);
    background: rgba(139,0,255,0.08);
}

.reprezentacija-sadrzaj .modal-avatar {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    margin: 0 auto 20px;
    display: block;
    border: 3px solid var(--purple);
    box-shadow: 0 8px 20px rgba(139,0,255,0.2);
}

.reprezentacija-sadrzaj .modal-info {
    text-align: center;
    margin-bottom: 25px;
}

.reprezentacija-sadrzaj .modal-info h2 {
    color: var(--black);
    margin-bottom: 6px;
    font-family: 'Orbitron', monospace;
    font-size: 24px;
}

.reprezentacija-sadrzaj .modal-info p {
    color: var(--text-gray);
    margin-bottom: 0;
}

.reprezentacija-sadrzaj .modal-section {
    margin-bottom: 25px;
}

.reprezentacija-sadrzaj .modal-section h3 {
    color: var(--purple);
    border-bottom: 2px solid var(--purple);
    padding-bottom: 8px;
    margin-bottom: 15px;
    font-size: 18px;
    font-weight: 700;
}

.reprezentacija-sadrzaj .modal-details {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-bottom: 20px;
}

.reprezentacija-sadrzaj .detail-item {
    padding: 10px 12px;
    background: rgba(139,0,255,0.04);
    border-radius: 12px;
}

.reprezentacija-sadrzaj .detail-label {
    font-size: 10px;
    color: var(--purple);
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-weight: 700;
}

.reprezentacija-sadrzaj .detail-value {
    font-weight: 700;
    color: var(--black);
    font-size: 14px;
    margin-top: 4px;
}

.reprezentacija-sadrzaj .modal-uspjesi {
    list-style: none;
}

.reprezentacija-sadrzaj .modal-uspjesi li {
    padding: 10px 0;
    border-bottom: 1px solid rgba(139,0,255,0.08);
    color: var(--text-dark);
}

/* Selection */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive */
@media (max-width: 768px) {
    .reprezentacija-sadrzaj .container {
        padding: 0 16px;
        margin: 24px auto;
    }
    .reprezentacija-sadrzaj .info-bar {
        justify-content: center;
        padding: 18px 20px;
    }
    .reprezentacija-sadrzaj .stats {
        justify-content: center;
        gap: 20px;
    }
    .reprezentacija-sadrzaj .stat-number {
        font-size: 24px;
    }
    .reprezentacija-sadrzaj table {
        font-size: 13px;
    }
    .reprezentacija-sadrzaj td,
    .reprezentacija-sadrzaj th {
        padding: 10px 12px;
    }
    .reprezentacija-sadrzaj .modal-content {
        margin: 20px;
        padding: 24px;
    }
}

@media (max-width: 480px) {
    .reprezentacija-sadrzaj .discipline-card h3 {
        font-size: 13px;
    }
    .reprezentacija-sadrzaj .stil-badge {
        font-size: 9px;
        padding: 3px 10px;
    }
    .reprezentacija-sadrzaj .modal-details {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="reprezentacija-sadrzaj">
<div class="container">

    <!-- INFO BAR -->
    <div class="info-bar">
        <div class="stats">
            <div class="stat-item">
                <div class="stat-number"><?= count($svi_sportasi) ?></div>
                <div class="stat-label"><?= t('Sportaša', 'Athletes') ?></div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?= count($sportasi_po_kategorijama['Seniori M'] ?? []) + count($sportasi_po_kategorijama['Seniori Ž'] ?? []) ?></div>
                <div class="stat-label"><?= t('Seniori', 'Seniors') ?></div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?= count($sportasi_po_kategorijama['Juniori U21 M'] ?? []) + count($sportasi_po_kategorijama['Juniori U21 Ž'] ?? []) ?></div>
                <div class="stat-label"><?= t('Juniori', 'Juniors') ?></div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?= count($sportasi_po_kategorijama['Kadeti U18 M'] ?? []) + count($sportasi_po_kategorijama['Kadeti U18 Ž'] ?? []) ?></div>
                <div class="stat-label"><?= t('Kadeti', 'Cadets') ?></div>
            </div>
        </div>
    </div>

    <!-- DISCIPLINE KARTICE -->
    <div class="discipline-cards">
        <div class="discipline-card active" onclick="window.prikaziSveKategorije(this)">
            <h3><?= t('SVE DISCIPLINE', 'ALL DISCIPLINES') ?></h3>
            <span class="broj-sportasa"><?= count($svi_sportasi) ?> <?= t('sportaša', 'athletes') ?></span>
        </div>
        <div class="discipline-card" onclick="window.filtrirajPoDisciplini('WA720', this)">
            <h3>WA720</h3>
            <span class="broj-sportasa"><?= count($sportasi_po_disciplinama['WA720'] ?? []) ?> <?= t('sportaša', 'athletes') ?></span>
        </div>
        <div class="discipline-card" onclick="window.filtrirajPoDisciplini('WA INDOOR', this)">
            <h3>WA INDOOR</h3>
            <span class="broj-sportasa"><?= count($sportasi_po_disciplinama['WA INDOOR'] ?? []) ?> <?= t('sportaša', 'athletes') ?></span>
        </div>
        <div class="discipline-card" onclick="window.filtrirajPoDisciplini('FIELD', this)">
            <h3>FIELD</h3>
            <span class="broj-sportasa"><?= count($sportasi_po_disciplinama['FIELD'] ?? []) ?> <?= t('sportaša', 'athletes') ?></span>
        </div>
        <div class="discipline-card" onclick="window.filtrirajPoDisciplini('3D', this)">
            <h3>3D</h3>
            <span class="broj-sportasa"><?= count($sportasi_po_disciplinama['3D'] ?? []) ?> <?= t('sportaša', 'athletes') ?></span>
        </div>
    </div>

    <!-- SVE KATEGORIJE -->
    <div id="prikaz-sve" class="prikaz active">

        <?php if (!empty($sportasi_po_kategorijama['Seniori M'])): ?>
        <div class="kategorija active">
            <h2><?= $kat_naslovi['Seniori M'] ?></h2>
            <table>
            <thead><tr>
                <th><?= t('Stil', 'Style') ?></th>
                <th><?= t('Ime i prezime', 'Full name') ?></th>
                <th><?= t('Discipline', 'Disciplines') ?></th>
                <th><?= t('Klub', 'Club') ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($sportasi_po_kategorijama['Seniori M'] as $s): ?>
            <tr class="sportas-row"
                data-sportas='<?= json_encode($s, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>'
                data-uspjesi='<?= json_encode($svi_uspjesi[$s["id"]] ?? [], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>'>
                <td><span class="stil-badge"><?= esc($s['stil']) ?></span></td>
                <td><strong><?= esc($s['ime'] . ' ' . $s['prezime']) ?></strong></td>
                <td><?php foreach ($s['discipline_sportasa'] as $d) echo '<span class="discipline-tag">' . esc($d) . '</span>'; ?></td>
                <td><?= esc($s['klub'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <?php endif; ?>

        <?php if (!empty($sportasi_po_kategorijama['Seniori Ž'])): ?>
        <div class="kategorija active">
            <h2><?= $kat_naslovi['Seniori Ž'] ?></h2>
            <table>
            <thead><tr>
                <th><?= t('Stil', 'Style') ?></th>
                <th><?= t('Ime i prezime', 'Full name') ?></th>
                <th><?= t('Discipline', 'Disciplines') ?></th>
                <th><?= t('Klub', 'Club') ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($sportasi_po_kategorijama['Seniori Ž'] as $s): ?>
            <tr class="sportas-row"
                data-sportas='<?= json_encode($s, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>'
                data-uspjesi='<?= json_encode($svi_uspjesi[$s["id"]] ?? [], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>'>
                <td><span class="stil-badge"><?= esc($s['stil']) ?></span></td>
                <td><strong><?= esc($s['ime'] . ' ' . $s['prezime']) ?></strong></td>
                <td><?php foreach ($s['discipline_sportasa'] as $d) echo '<span class="discipline-tag">' . esc($d) . '</span>'; ?></td>
                <td><?= esc($s['klub'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <?php endif; ?>

        <?php
        $grupe = [
            t('JUNIORI U21', 'JUNIORS U21')   => ['Juniori U21 M', 'Juniori U21 Ž'],
            t('KADETI U18', 'CADETS U18')      => ['Kadeti U18 M', 'Kadeti U18 Ž'],
            t('MLAĐI KADETI U15', 'YOUTH U15') => ['Mlađi kadeti U15 M', 'Mlađi kadeti U15 Ž'],
        ];
        foreach ($grupe as $naslov => [$katM, $katZ]):
            $m = $sportasi_po_kategorijama[$katM] ?? [];
            $z = $sportasi_po_kategorijama[$katZ] ?? [];
            if (empty($m) && empty($z)) continue;
        ?>
        <div class="kategorija active">
            <h2><?= $naslov ?></h2>
            <table>
            <thead><tr>
                <th><?= t('Spol', 'Gender') ?></th>
                <th><?= t('Stil', 'Style') ?></th>
                <th><?= t('Ime i prezime', 'Full name') ?></th>
                <th><?= t('Discipline', 'Disciplines') ?></th>
                <th><?= t('Klub', 'Club') ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($m as $s): ?>
            <tr class="sportas-row"
                data-sportas='<?= json_encode($s, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>'
                data-uspjesi='<?= json_encode($svi_uspjesi[$s["id"]] ?? [], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>'>
                <td><?= $spol_m ?></td>
                <td><span class="stil-badge"><?= esc($s['stil']) ?></span></td>
                <td><strong><?= esc($s['ime'] . ' ' . $s['prezime']) ?></strong></td>
                <td><?php foreach ($s['discipline_sportasa'] as $d) echo '<span class="discipline-tag">' . esc($d) . '</span>'; ?></td>
                <td><?= esc($s['klub'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php foreach ($z as $s): ?>
            <tr class="sportas-row"
                data-sportas='<?= json_encode($s, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>'
                data-uspjesi='<?= json_encode($svi_uspjesi[$s["id"]] ?? [], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>'>
                <td><?= $spol_z ?></td>
                <td><span class="stil-badge"><?= esc($s['stil']) ?></span></td>
                <td><strong><?= esc($s['ime'] . ' ' . $s['prezime']) ?></strong></td>
                <td><?php foreach ($s['discipline_sportasa'] as $d) echo '<span class="discipline-tag">' . esc($d) . '</span>'; ?></td>
                <td><?= esc($s['klub'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- PRIKAZ PO DISCIPLINAMA -->
    <?php foreach ($sportasi_po_disciplinama as $naziv => $sportasi): ?>
    <div id="prikaz-<?= str_replace(' ', '-', strtolower($naziv)) ?>" class="prikaz" style="display:none;">
        <div class="kategorija active">
            <h2><?= esc($naziv) ?> <?= t('DISCIPLINA', 'DISCIPLINE') ?></h2>
            <?php if (empty($sportasi)): ?>
                <p style="text-align:center;padding:40px;color:var(--text-gray);">
                    <?= t('Nema sportaša u ovoj disciplini.', 'No athletes in this discipline.') ?>
                </p>
            <?php else: ?>
            <table>
            <thead><tr>
                <th><?= t('Stil', 'Style') ?></th>
                <th><?= t('Ime i prezime', 'Full name') ?></th>
                <th><?= t('Kategorija', 'Category') ?></th>
                <th><?= t('Klub', 'Club') ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($sportasi as $s):
                $kat_s = t('Nepoznato', 'Unknown');
                if (!empty($s['reprezentacija_podaci'])) {
                    foreach (explode('|', $s['reprezentacija_podaci']) as $p) {
                        $d = explode(':', $p);
                        if (isset($d[1])) { $kat_s = $d[1]; break; }
                    }
                }
            ?>
            <tr class="sportas-row"
                data-sportas='<?= json_encode($s, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>'
                data-uspjesi='<?= json_encode($svi_uspjesi[$s["id"]] ?? [], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>'>
                <td><span class="stil-badge"><?= esc($s['stil']) ?></span></td>
                <td><strong><?= esc($s['ime'] . ' ' . $s['prezime']) ?></strong></td>
                <td><span class="discipline-tag"><?= esc($kat_s) ?></span></td>
                <td><?= esc($s['klub'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- USPJESI + DOKUMENTI -->
    <div class="grid-2">
        <div class="card">
            <h3><i class="fas fa-trophy" style="margin-right: 10px; color: var(--purple);"></i> <?= t('POSLJEDNJI USPJESI', 'RECENT ACHIEVEMENTS') ?></h3>
            <?php if (empty($uspjesi)): ?>
                <p style="color:var(--text-gray);"><?= t('Još nema zabilježenih uspjeha', 'No achievements recorded yet') ?></p>
            <?php else: ?>
                <?php foreach ($uspjesi as $u): ?>
                <div class="uspjeh-item"><div class="uspjeh-info">
                    <h4><?= esc($u['natjecanje']) ?></h4>
                    <p><?= esc($u['ime'] . ' ' . $u['prezime']) ?> &bull; <?= esc($u['medalja'] ?? '') ?></p>
                </div></div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3><i class="fas fa-file-alt" style="margin-right: 10px; color: var(--purple);"></i> <?= t('DOKUMENTI I OBAVIJESTI', 'DOCUMENTS & NOTICES') ?></h3>
            <?php if (!empty($dokumenti)): ?>
                <h4><i class="fas fa-folder-open" style="margin-right: 6px;"></i> <?= t('Dokumenti', 'Documents') ?></h4>
                <?php foreach ($dokumenti as $d): ?>
                <div class="dokument-item">
                    <div style="display:flex;justify-content:space-between;align-items:center;width:100%;">
                        <?php if (!empty($d['pdf_path'])): ?>
                            <a href="<?= esc($d['pdf_path']) ?>" target="_blank"><i class="fas fa-file-pdf"></i> <?= esc($d['naziv']) ?></a>
                        <?php else: ?>
                            <span><i class="fas fa-file"></i> <?= esc($d['naziv']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($d['datum_isteka'])): ?>
                            <span class="rok"><i class="fas fa-hourglass-half"></i> <?= t('Rok', 'Deadline') ?>: <?= date('d.m.Y.', strtotime($d['datum_isteka'])) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($d['opis'])): ?>
                        <div class="dokument-opis"><?= esc($d['opis']) ?></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if (!empty($obavijesti)): ?>
                <h4 style="margin-top: 20px;"><i class="fas fa-bell" style="margin-right: 6px;"></i> <?= t('Obavijesti', 'Notices') ?></h4>
                <?php foreach ($obavijesti as $o): ?>
                <div class="obavijest-item">
                    <h4><?= esc($o['naslov']) ?></h4>
                    <p><?= nl2br(esc($o['sadrzaj'])) ?></p>
                    <small><i class="far fa-calendar-alt"></i> <?= t('Objavljeno', 'Published') ?>: <?= date('d.m.Y.', strtotime($o['datum_objave'])) ?></small>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if (empty($dokumenti) && empty($obavijesti)): ?>
                <p style="color:var(--text-gray);"><?= t('Nema dostupnih dokumenata ni obavijesti', 'No documents or notices available') ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- STRUČNI STOŽER -->
    <?php if (!empty($strucni_stozer)): ?>
    <div class="card" style="margin-top:30px;">
        <h3><i class="fas fa-chalkboard-user" style="margin-right: 10px; color: var(--purple);"></i> <?= t('STRUČNI STOŽER', 'COACHING STAFF') ?></h3>
        <div class="stozer-lista">
            <?php foreach ($strucni_stozer as $clan): ?>
            <div class="stozer-red">
                <div class="stozer-pozicija"><?= esc($clan['pozicija']) ?></div>
                <div class="stozer-ime"><?= esc($clan['ime_prezime']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- MODAL -->
<div id="sportasModal" class="modal">
    <div class="modal-content">
        <span class="modal-close">&times;</span>
        <div id="modal-sadrzaj"></div>
    </div>
</div>
</div>

<script>
var _repLang = '<?= $lang ?>';

window.prikaziSveKategorije = function(element) {
    document.querySelectorAll('.prikaz').forEach(function(p){ p.style.display = 'none'; });
    document.getElementById('prikaz-sve').style.display = 'block';
    document.querySelectorAll('.discipline-card').forEach(function(c){ c.classList.remove('active'); });
    if (element) element.classList.add('active');
};

window.filtrirajPoDisciplini = function(disciplina, element) {
    document.querySelectorAll('.prikaz').forEach(function(p){ p.style.display = 'none'; });
    var prikaz = document.getElementById('prikaz-' + disciplina.toLowerCase().replace(/ /g, '-'));
    if (prikaz) prikaz.style.display = 'block';
    document.querySelectorAll('.discipline-card').forEach(function(c){ c.classList.remove('active'); });
    if (element) element.classList.add('active');
};

document.addEventListener('click', function(e) {
    var row = e.target.closest('.sportas-row');
    if (row) {
        try {
            var sportas = JSON.parse(row.dataset.sportas);
            var uspjesi = JSON.parse(row.dataset.uspjesi || '[]');
            var modal   = document.getElementById('sportasModal');
            var content = document.getElementById('modal-sadrzaj');

            var imgHtml = sportas.fotografija
                ? '<img src="' + sportas.fotografija + '" class="modal-avatar" onerror="this.style.display=\'none\'">'
                : '<div class="modal-avatar" style="background:linear-gradient(135deg, rgba(139,0,255,0.1), rgba(255,0,0,0.05));display:flex;align-items:center;justify-content:center;font-size:40px;color:var(--purple);"><i class="fas fa-user"></i></div>';

            var uspjesiLabel   = _repLang === 'en' ? 'Achievements'   : 'Uspjesi';
            var bioLabel       = _repLang === 'en' ? 'Biography'      : 'Biografija';
            var bornLabel      = _repLang === 'en' ? 'Date of birth'  : 'Datum rođenja';
            var spolLabel      = _repLang === 'en' ? 'Gender'         : 'Spol';
            var unknownLabel   = _repLang === 'en' ? 'Unknown'        : 'Nepoznato';
            var maleLabel      = _repLang === 'en' ? 'Male'           : 'Muški';
            var femaleLabel    = _repLang === 'en' ? 'Female'         : 'Ženski';

            var uspjesiHtml = '';
            if (uspjesi && uspjesi.length) {
                uspjesiHtml = '<div class="modal-section"><h3>' + uspjesiLabel + '</h3><ul class="modal-uspjesi">';
                uspjesi.forEach(function(u) {
                    uspjesiHtml += '<li><strong>' + (u.natjecanje||'') + '</strong> — ' + (u.medalja||'') + '</li>';
                });
                uspjesiHtml += '</ul></div>';
            }

            var bio = sportas.biografija
                ? '<div class="modal-section"><h3>' + bioLabel + '</h3><p>' + sportas.biografija + '</p></div>'
                : '';

            var spolTekst = sportas.spol == 'M' ? maleLabel : (sportas.spol == 'Ž' ? femaleLabel : unknownLabel);
            var datumRod  = sportas.datum_rodenja
                ? new Date(sportas.datum_rodenja).toLocaleDateString(_repLang === 'en' ? 'en-GB' : 'hr-HR')
                : unknownLabel;

            content.innerHTML = imgHtml
                + '<div class="modal-info"><h2>' + (sportas.ime||'') + ' ' + (sportas.prezime||'') + '</h2>'
                + '<p><i class="fas fa-tag"></i> ' + (sportas.klub||'—') + ' &bull; <i class="fas fa-bullseye"></i> ' + (sportas.stil||'—') + '</p></div>'
                + '<div class="modal-details">'
                + '<div class="detail-item"><div class="detail-label"><i class="far fa-calendar-alt"></i> ' + bornLabel + '</div><div class="detail-value">' + datumRod + '</div></div>'
                + '<div class="detail-item"><div class="detail-label"><i class="fas fa-venus-mars"></i> ' + spolLabel + '</div><div class="detail-value">' + spolTekst + '</div></div>'
                + '</div>' + bio + uspjesiHtml;

            modal.style.display = 'block';
        } catch(err) { console.error('Modal greška:', err); }
    }
    if (e.target.classList.contains('modal-close') || e.target.id === 'sportasModal') {
        document.getElementById('sportasModal').style.display = 'none';
    }
});

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('prikaz-sve').style.display = 'block';
    var first = document.querySelector('.discipline-card');
    if (first) first.classList.add('active');
});
</script>