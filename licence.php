<?php
// licence.php

require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';

$apiUrl = 'https://manager.archery.hr/api/clanovi_aktivni_public.php';
$clanoviJson = @file_get_contents($apiUrl);
$response = $clanoviJson ? json_decode($clanoviJson, true) : [];

if (isset($response['status']) && $response['status'] === 'error') {
    $error = $response['message'];
    $clanovi = [];
} else {
    $clanovi = isset($response['data']) ? $response['data'] : [];
}

$kluboviApiUrl = 'https://manager.archery.hr/api/klubovi_public.php?view=public';
$kluboviJson = @file_get_contents($kluboviApiUrl);
$kluboviResponse = $kluboviJson ? json_decode($kluboviJson, true) : [];

$logo_map = [];
if (isset($kluboviResponse['status']) && $kluboviResponse['status'] === 'success') {
    foreach ($kluboviResponse['data'] as $klub) {
        $logo_map[$klub['id']] = $klub['logo_url'] ?? null;
    }
}

$clanovi_po_klubovima = [];
foreach ($clanovi as $clan) {
    $klub_id    = $clan['klub_id'] ?? 0;
    $klub_naziv = $clan['klub_naziv'] ?? t('Nepoznati klub', 'Unknown club');

    if (!isset($clanovi_po_klubovima[$klub_id])) {
        $clanovi_po_klubovima[$klub_id] = [
            'naziv'    => $klub_naziv,
            'logo_url' => $logo_map[$klub_id] ?? null,
            'clanovi'  => []
        ];
    }
    $clanovi_po_klubovima[$klub_id]['clanovi'][] = $clan;
}

uasort($clanovi_po_klubovima, function($a, $b) {
    return strcmp($a['naziv'], $b['naziv']);
});

foreach ($clanovi_po_klubovima as &$klub) {
    usort($klub['clanovi'], function($a, $b) {
        $prezime = strcmp($a['prezime'] ?? '', $b['prezime'] ?? '');
        if ($prezime !== 0) return $prezime;
        return strcmp($a['ime'] ?? '', $b['ime'] ?? '');
    });
}
unset($klub);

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
   WORLD-CLASS CSS - LICENCE PAGE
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

.lic-container { 
    max-width: 1200px; 
    margin: 40px auto; 
    padding: 0 24px; 
}

/* Header - Glassmorphism */
.lic-header {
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

.lic-header h1 {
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

.lic-header p {
    font-size: 1rem;
    color: var(--text-gray);
    font-weight: 500;
    margin-bottom: 8px;
}

.header-count {
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--purple);
    background: rgba(139,0,255,0.08);
    padding: 8px 24px;
    border-radius: 50px;
    display: inline-block;
    margin-top: 8px;
    font-family: 'Orbitron', monospace;
    letter-spacing: 0.02em;
    border: 1px solid rgba(139,0,255,0.15);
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

/* Clubs Grid */
.clubs-grid { 
    display: flex; 
    flex-direction: column; 
    gap: 24px; 
}

/* Club Card - Glass */
.club-card {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    transition: all 0.4s var(--transition-smooth);
}

.club-card:hover {
    transform: translateY(-4px);
    border-color: var(--purple);
    box-shadow: 0 20px 40px rgba(139,0,255,0.12);
}

.club-header {
    padding: 22px 28px;
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    border-bottom: 1px solid transparent;
}

.club-header:hover { 
    background: rgba(139,0,255,0.04); 
}

.club-header:focus { 
    outline: 2px solid var(--purple); 
    outline-offset: -2px; 
    border-radius: 20px;
}

.club-row { 
    display: flex; 
    align-items: center; 
    gap: 20px;
}

.logo-container { 
    flex-shrink: 0; 
}

.club-logo {
    width: 75px;
    height: 75px;
    object-fit: contain;
    border-radius: 16px;
    background: rgba(139,0,255,0.04);
    padding: 10px;
    border: 1px solid var(--glass-border);
    transition: all 0.3s var(--transition-smooth);
}

.club-card:hover .club-logo {
    border-color: var(--purple);
    transform: scale(1.02);
}

.no-logo {
    width: 75px;
    height: 75px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, rgba(139,0,255,0.08), rgba(255,0,0,0.04));
    border-radius: 16px;
    color: var(--purple);
    font-size: 2rem;
    border: 1px solid var(--glass-border);
    transition: all 0.3s var(--transition-smooth);
}

.club-card:hover .no-logo {
    border-color: var(--purple);
    transform: scale(1.02);
}

.club-info { 
    flex: 1; 
    min-width: 0; 
}

.club-name {
    font-family: 'Orbitron', monospace;
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--black);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 6px;
    transition: color 0.2s;
}

.club-card:hover .club-name {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.member-count {
    font-size: 0.85rem;
    color: var(--text-gray);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(139,0,255,0.06);
    padding: 5px 14px;
    border-radius: 30px;
    border: 1px solid rgba(139,0,255,0.1);
}

.member-count i {
    color: var(--red);
    font-size: 0.7rem;
}

.arrow-container { 
    flex-shrink: 0; 
    margin-left: 8px;
    display: flex; 
    align-items: center; 
    justify-content: center; 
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
    max-height: 3000px; 
}

.details-content { 
    padding: 24px 28px 28px;
    border-top: 1px solid rgba(139,0,255,0.08);
}

/* Members Table */
.members-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
    background: rgba(255,255,255,0.6);
    border-radius: 16px;
    overflow: hidden;
}

.members-table th {
    text-align: left;
    padding: 14px 18px;
    background: linear-gradient(135deg, var(--purple), var(--purple-dark));
    color: var(--white);
    font-weight: 700;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-family: 'Orbitron', monospace;
}

.members-table td { 
    padding: 14px 18px; 
    border-bottom: 1px solid rgba(139,0,255,0.08);
    color: var(--text-dark);
    font-weight: 500;
}

.members-table tbody tr:hover { 
    background: rgba(139,0,255,0.05); 
}

.members-table tbody tr:nth-child(even) { 
    background: rgba(139,0,255,0.02); 
}

/* Licence Badge */
.licence-badge {
    display: inline-block;
    background: linear-gradient(135deg, rgba(139,0,255,0.1), rgba(255,0,0,0.05));
    color: var(--purple);
    padding: 5px 14px;
    border-radius: 30px;
    font-weight: 700;
    font-size: 0.8rem;
    border: 1px solid rgba(139,0,255,0.2);
    font-family: 'Orbitron', monospace;
    letter-spacing: 0.02em;
    transition: all 0.2s;
}

.members-table tbody tr:hover .licence-badge {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    border-color: transparent;
}

/* Selection */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive */
@media (max-width: 768px) {
    .lic-container { 
        padding: 0 16px; 
        margin: 24px auto;
    }
    .lic-header { 
        padding: 28px 20px; 
        margin-bottom: 28px;
    }
    .lic-header h1 { 
        font-size: 1.6rem; 
    }
    .club-header { 
        padding: 18px 20px; 
    }
    .club-logo, .no-logo {
        width: 55px;
        height: 55px;
    }
    .club-name {
        font-size: 1rem;
        white-space: normal;
    }
    .details-content { 
        padding: 18px 20px 22px;
    }
    .members-table th, 
    .members-table td { 
        padding: 10px 14px; 
    }
    .members-table {
        display: block;
        overflow-x: auto;
    }
}

@media (max-width: 480px) {
    .lic-header h1 { 
        font-size: 1.4rem; 
    }
    .club-row {
        gap: 12px;
        flex-wrap: wrap;
    }
    .club-logo, .no-logo {
        width: 45px;
        height: 45px;
        font-size: 1.5rem;
    }
    .club-name {
        font-size: 0.9rem;
    }
    .member-count {
        font-size: 0.7rem;
        padding: 3px 10px;
    }
    .arrow {
        width: 28px;
        height: 28px;
    }
    .licence-badge {
        padding: 3px 10px;
        font-size: 0.7rem;
    }
}
</style>

<div class="lic-container">

    <div class="lic-header">
        <h1><?= t('Aktivne licence', 'Active licences') ?></h1>
        <p><?= t('Hrvatski streličarski savez', 'Croatian Archery Federation') ?></p>
        <span class="header-count">
            <i class="fas fa-id-card" style="margin-right: 8px;"></i>
            <?= t('Ukupno članova', 'Total members') ?>: <?= count($clanovi) ?>
        </span>
    </div>

    <?php if (isset($error)): ?>
        <div class="error-message"><i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i> <?= t('Greška', 'Error') ?>: <?= esc($error) ?></div>
    <?php elseif (empty($clanovi_po_klubovima)): ?>
        <div class="empty-message"><i class="fas fa-users" style="font-size: 2rem; display: block; margin-bottom: 12px; color: var(--purple);"></i> <?= t('Nema aktivnih članova', 'No active members') ?></div>
    <?php else: ?>
        <div class="clubs-grid">
            <?php foreach ($clanovi_po_klubovima as $klub_id => $klub): ?>
                <div class="club-card" data-club-id="<?= esc($klub_id) ?>">

                    <div class="club-header" onclick="window.toggleClub(this); event.stopPropagation();">
                        <div class="club-row">
                            <div class="logo-container">
                                <?php if (!empty($klub['logo_url'])): ?>
                                    <img src="<?= esc($klub['logo_url']) ?>"
                                         alt="Logo"
                                         class="club-logo"
                                         loading="lazy"
                                         onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'no-logo\'><i class=\'fas fa-bullseye\'></i></div>';">
                                <?php else: ?>
                                    <div class="no-logo"><i class="fas fa-bullseye"></i></div>
                                <?php endif; ?>
                            </div>

                            <div class="club-info">
                                <div class="club-name"><?= esc($klub['naziv']) ?></div>
                                <div class="member-count">
                                    <i class="fas fa-user-friends"></i>
                                    <span><?= count($klub['clanovi']) ?> <?= t('članova', 'members') ?></span>
                                </div>
                            </div>

                            <div class="arrow-container">
                                <div class="arrow">
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="details-panel">
                        <div class="details-content">
                            <table class="members-table">
                                <thead>
                                    <tr>
                                        <th><?= t('Prezime i ime', 'Last name, First name') ?></th>
                                        <th><?= t('Broj licence', 'Licence number') ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($klub['clanovi'] as $clan): ?>
                                        <tr>
                                            <td><?= esc($clan['prezime'] . ' ' . $clan['ime']) ?></td>
                                            <td>
                                                <span class="licence-badge">
                                                    <?= esc($clan['broj_licence'] ?? t('Nema', 'N/A')) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<script>
window.toggleClub = function(header) {
    const card = header.closest('.club-card');
    if (!card) return;
    const panel = card.querySelector('.details-panel');
    const arrow = header.querySelector('.arrow');
    if (!panel || !arrow) return;

    document.querySelectorAll('.club-card').forEach(c => {
        if (c !== card) {
            c.querySelector('.details-panel')?.classList.remove('open');
            c.querySelector('.club-header .arrow')?.classList.remove('rotated');
        }
    });

    panel.classList.toggle('open');
    arrow.classList.toggle('rotated');
};

console.log('Licence modul učitan -', <?= count($clanovi_po_klubovima) ?>, '<?= t('klubova', 'clubs') ?>');

setTimeout(function() {
    document.querySelectorAll('.club-card').forEach(card => {
        card.style.opacity = '0.99';
        setTimeout(() => { card.style.opacity = ''; }, 10);
    });
}, 200);
</script>