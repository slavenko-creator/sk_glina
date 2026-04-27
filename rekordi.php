<?php
// rekordi.php

require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';

$apiUrl = 'https://manager.archery.hr/api/rekordi_public.php';
$rekordiJson = @file_get_contents($apiUrl);
$response = $rekordiJson ? json_decode($rekordiJson, true) : [];

if (isset($response['status']) && $response['status'] === 'error') {
    $error = $response['message'];
    $rekordi = [];
} else {
    $rekordi = isset($response['data']) ? $response['data'] : [];
}

// Mapa stilova — HR i EN
$stil_mapa = [
    'BB' => t('GOLI LUK - BAREBOW',               'BAREBOW'),
    'CU' => t('SLOŽENI LUK - COMPOUND BOW',        'COMPOUND BOW'),
    'LB' => t('DUGI LUK - LONGBOW',                'LONGBOW'),
    'RB' => t('ZAKRIVLJENI LUK - RECURVE BOW',     'RECURVE BOW'),
    'TB' => t('TRADICIONALNI LUK - TRADITIONAL BOW','TRADITIONAL BOW'),
];

// Grupiraj rekorde po stilovima i kategorijama
$rekordi_po_stilovima = [];
foreach ($rekordi as $rekord) {
    $stil_kod  = $rekord['stil'] ?? 'Nepoznati stil';
    $stil      = $stil_mapa[$stil_kod] ?? $stil_kod;
    $kategorija = $rekord['kategorija'] ?? t('Nepoznata kategorija', 'Unknown category');

    if (!isset($rekordi_po_stilovima[$stil])) {
        $rekordi_po_stilovima[$stil] = [
            'naziv'     => $stil,
            'kod'       => $stil_kod,
            'kategorije'=> []
        ];
    }
    if (!isset($rekordi_po_stilovima[$stil]['kategorije'][$kategorija])) {
        $rekordi_po_stilovima[$stil]['kategorije'][$kategorija] = [
            'naziv'   => $kategorija,
            'rekordi' => []
        ];
    }
    $rekordi_po_stilovima[$stil]['kategorije'][$kategorija]['rekordi'][] = $rekord;
}

ksort($rekordi_po_stilovima);
foreach ($rekordi_po_stilovima as &$stil) {
    ksort($stil['kategorije']);
    foreach ($stil['kategorije'] as &$kategorija) {
        usort($kategorija['rekordi'], function($a, $b) {
            return strcmp($a['udaljenost'] ?? '', $b['udaljenost'] ?? '');
        });
    }
}
unset($stil, $kategorija);

if (!function_exists('esc')) {
    function esc($v) {
        return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
    }
}
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ==============================================
   WORLD-CLASS CSS - REKORDI PAGE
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

.rek-container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 24px;
}

/* Header - Glassmorphism */
.rek-header {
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
    from { opacity: 0; transform: translateY(-30px); }
    to { opacity: 1; transform: translateY(0); }
}

.rek-header h1 {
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

.rek-header p {
    font-size: 1rem;
    color: var(--text-gray);
    font-weight: 500;
}

/* Error Message */
.error-message {
    background: rgba(255,0,0,0.08);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,0,0,0.2);
    color: var(--red);
    padding: 20px 24px;
    border-radius: 20px;
    margin-bottom: 24px;
    text-align: center;
    font-weight: 600;
    font-size: 0.9rem;
}

/* Empty Message */
.empty-message {
    text-align: center;
    padding: 60px 20px;
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 28px;
    color: var(--text-gray);
    font-size: 1rem;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
}

/* Stilovi Grid */
.stilovi-grid { 
    display: flex; 
    flex-direction: column; 
    gap: 24px; 
}

/* Stil Card - Glass */
.stil-card {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    transition: all 0.4s var(--transition-smooth);
}

.stil-card:hover {
    transform: translateY(-4px);
    border-color: var(--purple);
    box-shadow: 0 20px 40px rgba(139,0,255,0.12);
}

.stil-header {
    padding: 22px 28px;
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    border-bottom: 1px solid transparent;
}

.stil-header:hover { 
    background: rgba(139,0,255,0.04); 
}

.stil-header:focus { 
    outline: 2px solid var(--purple); 
    outline-offset: -2px; 
    border-radius: 20px;
}

.stil-row { 
    display: flex; 
    align-items: center; 
    justify-content: space-between; 
}

.stil-name {
    font-family: 'Orbitron', monospace;
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--black);
    transition: color 0.2s;
}

.stil-card:hover .stil-name {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.arrow-container { 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    margin-left: 15px; 
}

.arrow {
    width: 32px;
    height: 32px;
    color: var(--purple);
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(139,0,255,0.08);
    border-radius: 50%;
    transition: all 0.3s var(--transition-smooth);
}

.arrow i {
    font-size: 0.8rem;
    transition: transform 0.3s var(--transition-smooth);
}

.arrow.rotated { 
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

.arrow.rotated i {
    transform: rotate(180deg);
}

/* Details Panel */
.details-panel { 
    max-height: 0; 
    overflow: hidden; 
    transition: max-height 0.5s var(--transition-smooth); 
    background: rgba(139,0,255,0.02);
}

.details-panel.open { 
    max-height: 5000px; 
}

.details-content { 
    padding: 24px 28px 28px;
    border-top: 1px solid rgba(139,0,255,0.08);
}

/* Kategorije Grid */
.kategorije-grid { 
    display: flex; 
    flex-direction: column; 
    gap: 16px; 
}

.kategorija-card {
    background: rgba(255,255,255,0.6);
    backdrop-filter: blur(8px);
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid rgba(139,0,255,0.1);
    transition: all 0.3s var(--transition-smooth);
}

.kategorija-card:hover {
    border-color: rgba(139,0,255,0.2);
}

.kategorija-header { 
    padding: 16px 22px; 
    cursor: pointer; 
    transition: all 0.3s var(--transition-smooth); 
    background: rgba(255,255,255,0.5);
}

.kategorija-header:hover { 
    background: rgba(139,0,255,0.04); 
}

.kategorija-row { 
    display: flex; 
    align-items: center; 
    justify-content: space-between; 
}

.kategorija-name { 
    font-size: 1rem; 
    font-weight: 700; 
    color: var(--purple);
    letter-spacing: 0.02em;
}

.kategorija-arrow-container { 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    margin-left: 10px; 
}

.kategorija-arrow {
    width: 28px;
    height: 28px;
    color: var(--purple);
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(139,0,255,0.08);
    border-radius: 50%;
    transition: all 0.3s var(--transition-smooth);
}

.kategorija-arrow i {
    font-size: 0.7rem;
    transition: transform 0.3s var(--transition-smooth);
}

.kategorija-arrow.rotated { 
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

.kategorija-arrow.rotated i {
    transform: rotate(180deg);
}

/* Rekordi Panel */
.rekordi-panel { 
    max-height: 0; 
    overflow: hidden; 
    transition: max-height 0.4s var(--transition-smooth); 
    background: rgba(139,0,255,0.02);
}

.rekordi-panel.open { 
    max-height: 2000px; 
}

.rekordi-content { 
    padding: 20px 24px 24px;
    border-top: 1px solid rgba(139,0,255,0.08);
}

/* Records Table */
.records-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.85rem;
    background: rgba(255,255,255,0.6);
    border-radius: 16px;
    overflow: hidden;
}

.records-table th {
    text-align: left;
    padding: 14px 16px;
    background: linear-gradient(135deg, var(--purple), var(--purple-dark));
    color: var(--white);
    font-weight: 700;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-family: 'Orbitron', monospace;
}

.records-table td { 
    padding: 12px 16px; 
    border-bottom: 1px solid rgba(139,0,255,0.08);
    color: var(--text-dark);
    font-weight: 500;
}

.records-table tbody tr:hover { 
    background: rgba(139,0,255,0.05); 
}

/* Badges */
.record-badge { 
    background: linear-gradient(135deg, var(--red), var(--purple));
    color: var(--white); 
    padding: 5px 12px; 
    border-radius: 30px; 
    font-weight: 700; 
    font-size: 0.8rem; 
    display: inline-block;
    font-family: 'Orbitron', monospace;
    letter-spacing: 0.02em;
}

.club-badge { 
    background: rgba(139,0,255,0.1); 
    color: var(--purple); 
    padding: 5px 12px; 
    border-radius: 30px; 
    font-size: 0.8rem; 
    font-weight: 600;
    display: inline-block; 
    border: 1px solid rgba(139,0,255,0.2);
}

.date-badge { 
    background: rgba(100,116,139,0.1); 
    color: var(--text-gray); 
    padding: 5px 12px; 
    border-radius: 30px; 
    font-size: 0.8rem; 
    font-weight: 500;
    display: inline-block; 
}

/* Selection */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive */
@media (max-width: 768px) {
    .rek-container { 
        padding: 0 16px; 
        margin: 24px auto;
    }
    .rek-header { 
        padding: 28px 20px; 
        margin-bottom: 28px;
    }
    .rek-header h1 { 
        font-size: 1.6rem; 
    }
    .stil-header { 
        padding: 18px 20px; 
    }
    .stil-name {
        font-size: 1rem;
    }
    .details-content { 
        padding: 18px 20px 22px;
    }
    .kategorija-header {
        padding: 14px 18px;
    }
    .kategorija-name {
        font-size: 0.9rem;
    }
    .records-table { 
        font-size: 0.75rem; 
    }
    .records-table th, 
    .records-table td { 
        padding: 10px 12px; 
    }
    .records-table {
        display: block;
        overflow-x: auto;
    }
}

@media (max-width: 480px) {
    .rek-header h1 { 
        font-size: 1.4rem; 
    }
    .stil-name {
        font-size: 0.9rem;
    }
    .arrow {
        width: 28px;
        height: 28px;
    }
    .kategorija-name {
        font-size: 0.8rem;
    }
    .record-badge, .club-badge, .date-badge {
        padding: 3px 8px;
        font-size: 0.7rem;
    }
}
</style>

<div class="rek-container">

    <div class="rek-header">
        <h1><?= t('Rekordi HSS', 'HSS Records') ?></h1>
        <p><?= t('Hrvatski streličarski savez', 'Croatian Archery Federation') ?></p>
    </div>

    <?php if (isset($error)): ?>
        <div class="error-message"><i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i> <?= t('Greška', 'Error') ?>: <?= esc($error) ?></div>
    <?php elseif (empty($rekordi_po_stilovima)): ?>
        <div class="empty-message"><i class="fas fa-trophy" style="font-size: 2rem; display: block; margin-bottom: 12px; color: var(--purple);"></i> <?= t('Nema dostupnih rekorda', 'No records available') ?></div>
    <?php else: ?>
        <div class="stilovi-grid">
            <?php foreach ($rekordi_po_stilovima as $stil => $stilData): ?>
                <div class="stil-card">
                    <div class="stil-header" onclick="window.toggleStil(this); event.stopPropagation();">
                        <div class="stil-row">
                            <div class="stil-name"><?= esc($stilData['naziv']) ?></div>
                            <div class="arrow-container">
                                <div class="arrow">
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="details-panel">
                        <div class="details-content">
                            <div class="kategorije-grid">
                                <?php foreach ($stilData['kategorije'] as $kategorija => $katData): ?>
                                    <div class="kategorija-card">
                                        <div class="kategorija-header" onclick="window.toggleKategorija(this); event.stopPropagation();">
                                            <div class="kategorija-row">
                                                <div class="kategorija-name"><?= esc(ucfirst($kategorija)) ?></div>
                                                <div class="kategorija-arrow-container">
                                                    <div class="kategorija-arrow">
                                                        <i class="fas fa-chevron-down"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="rekordi-panel">
                                            <div class="rekordi-content">
                                                <table class="records-table">
                                                    <thead>
                                                        <tr>
                                                            <th><?= t('Udalj.', 'Dist.') ?></th>
                                                            <th><?= t('Natjecatelj', 'Athlete') ?></th>
                                                            <th><?= t('Rekord', 'Record') ?></th>
                                                            <th><?= t('Klub', 'Club') ?></th>
                                                            <th><?= t('Datum', 'Date') ?></th>
                                                            <th><?= t('Mjesto', 'Location') ?></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($katData['rekordi'] as $rekord): ?>
                                                            <tr>
                                                                <td><?= esc($rekord['udaljenost'] ?? '') ?></td>
                                                                <td><?= esc($rekord['natjecatelj'] ?? '') ?></td>
                                                                <td><span class="record-badge"><?= esc($rekord['rekord'] ?? '') ?></span></td>
                                                                <td><span class="club-badge"><?= esc($rekord['klub'] ?? '') ?></span></td>
                                                                <td><span class="date-badge"><?= esc($rekord['datum'] ?? '') ?></span></td>
                                                                <td><?= esc($rekord['mjesto'] ?? '') ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<script>
window.toggleStil = function(header) {
    const card = header.closest('.stil-card');
    if (!card) return;
    const panel = card.querySelector('.details-panel');
    const arrow = header.querySelector('.arrow');
    if (!panel || !arrow) return;

    document.querySelectorAll('.stil-card').forEach(c => {
        if (c !== card) {
            c.querySelector('.details-panel')?.classList.remove('open');
            c.querySelector('.stil-header .arrow')?.classList.remove('rotated');
            c.querySelectorAll('.rekordi-panel').forEach(p => p.classList.remove('open'));
            c.querySelectorAll('.kategorija-arrow').forEach(a => a.classList.remove('rotated'));
        }
    });

    panel.classList.toggle('open');
    arrow.classList.toggle('rotated');
};

window.toggleKategorija = function(header) {
    const card = header.closest('.kategorija-card');
    if (!card) return;
    const panel = card.querySelector('.rekordi-panel');
    const arrow = header.querySelector('.kategorija-arrow');
    if (!panel || !arrow) return;

    const parentStil = card.closest('.stil-card');
    parentStil.querySelectorAll('.kategorija-card').forEach(c => {
        if (c !== card) {
            c.querySelector('.rekordi-panel')?.classList.remove('open');
            c.querySelector('.kategorija-arrow')?.classList.remove('rotated');
        }
    });

    panel.classList.toggle('open');
    arrow.classList.toggle('rotated');
};
</script>