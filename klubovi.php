<?php
// klubovi.php

require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';

$apiUrl = 'https://manager.archery.hr/api/klubovi_public.php?view=full';
$kluboviJson = @file_get_contents($apiUrl);
$response = $kluboviJson ? json_decode($kluboviJson, true) : [];

if (isset($response['status']) && $response['status'] === 'error') {
    $error = $response['message'];
    $klubovi = [];
} else {
    $klubovi = isset($response['data']) ? $response['data'] : [];
}

$uniqueKlubovi = [];
foreach ($klubovi as $klub) {
    if (isset($klub['id']) && !isset($uniqueKlubovi[$klub['id']])) {
        $uniqueKlubovi[$klub['id']] = $klub;
    }
}
$klubovi = array_values($uniqueKlubovi);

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
   WORLD-CLASS CSS - KLUBOVI PAGE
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

.klb-container { 
    max-width: 1200px; 
    margin: 40px auto; 
    padding: 0 24px; 
}

/* Header - Glassmorphism */
.klb-header {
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

.klb-header h1 {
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

.klb-header p {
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

.info-container { 
    flex: 1; 
}

.club-name {
    font-family: 'Orbitron', monospace;
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--black);
    margin-bottom: 4px;
    transition: color 0.2s;
}

.club-card:hover .club-name {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.club-location {
    font-size: 0.9rem;
    color: var(--text-gray);
    display: flex;
    align-items: center;
    gap: 6px;
}

.club-location i {
    color: var(--red);
    font-size: 0.75rem;
}

/* Details Panel */
.details-panel { 
    max-height: 0; 
    overflow: hidden; 
    transition: max-height 0.5s var(--transition-smooth); 
}

.details-panel.open { 
    max-height: 800px; 
}

.details-content { 
    padding: 24px 28px 28px;
    border-top: 1px solid rgba(139,0,255,0.08);
    background: rgba(139,0,255,0.02);
}

.info-item { 
    padding: 12px 0;
    border-bottom: 1px solid rgba(139,0,255,0.06);
}

.info-item:last-child {
    border-bottom: none;
}

.info-label {
    font-size: 0.7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--purple);
    margin-bottom: 6px;
}

.info-value {
    font-weight: 600;
    color: var(--black);
    font-size: 0.95rem;
    margin-bottom: 4px;
}

.info-item a {
    color: var(--purple);
    text-decoration: none;
    transition: color 0.2s;
    font-size: 0.85rem;
}

.info-item a:hover {
    color: var(--red);
    text-decoration: underline;
}

/* Selection */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive */
@media (max-width: 768px) {
    .klb-container { 
        padding: 0 16px; 
        margin: 24px auto;
    }
    .klb-header { 
        padding: 28px 20px; 
        margin-bottom: 28px;
    }
    .klb-header h1 { 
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
    }
    .details-content { 
        padding: 18px 20px 22px;
    }
}

@media (max-width: 480px) {
    .klb-header h1 { 
        font-size: 1.4rem; 
    }
    .club-row {
        gap: 12px;
    }
    .club-logo, .no-logo {
        width: 45px;
        height: 45px;
        font-size: 1.5rem;
    }
    .club-name {
        font-size: 0.9rem;
    }
    .club-location {
        font-size: 0.75rem;
    }
}
</style>

<div class="klb-container">

    <div class="klb-header">
        <h1><?= t('Klubovi HSS', 'HSS Clubs') ?></h1>
        <p><?= t('Hrvatski streličarski savez', 'Croatian Archery Federation') ?></p>
    </div>

    <?php if (isset($error)): ?>
        <div class="error-message"><i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i> <?= t('Greška', 'Error') ?>: <?= esc($error) ?></div>
    <?php elseif (empty($klubovi)): ?>
        <div class="empty-message"><i class="fas fa-users" style="font-size: 2rem; display: block; margin-bottom: 12px; color: var(--purple);"></i> <?= t('Nema aktivnih klubova', 'No active clubs') ?></div>
    <?php else: ?>

    <div class="clubs-grid">
    <?php foreach ($klubovi as $klub): ?>
        <div class="club-card">

            <div class="club-header" onclick="window.toggleClub(this)">
                <div class="club-row">
                    <div class="logo-container">
                        <?php if (!empty($klub['logo_url'])): ?>
                            <img src="<?= esc($klub['logo_url']) ?>" class="club-logo" alt="<?= esc($klub['naziv']) ?>">
                        <?php else: ?>
                            <div class="no-logo"><i class="fas fa-bullseye"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="info-container">
                        <div class="club-name"><?= esc($klub['naziv']) ?></div>
                        <div class="club-location"><i class="fas fa-map-marker-alt"></i> <?= esc($klub['mjesto']) ?></div>
                    </div>
                </div>
            </div>

            <div class="details-panel">
                <div class="details-content">

                    <?php if (!empty($klub['ulica'])): ?>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-location-dot"></i> <?= t('Ulica', 'Street') ?></div>
                        <div class="info-value"><?= esc($klub['ulica']) ?><?= !empty($klub['kucni_broj']) ? ' ' . esc($klub['kucni_broj']) : '' ?></div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($klub['predsjednik']) || !empty($klub['predsjednik_email']) || !empty($klub['predsjednik_telefon'])): ?>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-user-tie"></i> <?= t('Predsjednik', 'President') ?></div>
                        <?php if (!empty($klub['predsjednik'])): ?>
                            <div class="info-value"><?= esc($klub['predsjednik']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($klub['predsjednik_telefon'])): ?>
                            <div class="info-value"><i class="fas fa-phone"></i> <?= esc($klub['predsjednik_telefon']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($klub['predsjednik_email'])): ?>
                            <div class="info-value"><i class="fas fa-envelope"></i> <a href="mailto:<?= esc($klub['predsjednik_email']) ?>"><?= esc($klub['predsjednik_email']) ?></a></div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($klub['tajnik']) || !empty($klub['tajnik_email']) || !empty($klub['tajnik_telefon'])): ?>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-user-graduate"></i> <?= t('Tajnik', 'Secretary') ?></div>
                        <?php if (!empty($klub['tajnik'])): ?>
                            <div class="info-value"><?= esc($klub['tajnik']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($klub['tajnik_telefon'])): ?>
                            <div class="info-value"><i class="fas fa-phone"></i> <?= esc($klub['tajnik_telefon']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($klub['tajnik_email'])): ?>
                            <div class="info-value"><i class="fas fa-envelope"></i> <a href="mailto:<?= esc($klub['tajnik_email']) ?>"><?= esc($klub['tajnik_email']) ?></a></div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                </div>
            </div>

        </div>
    <?php endforeach; ?>
    </div>

    <?php endif; ?>

</div>

<script>
window.toggleClub = function(header) {
    const panel = header.nextElementSibling;
    document.querySelectorAll('.details-panel').forEach(p => {
        if (p !== panel) p.classList.remove('open');
    });
    panel.classList.toggle('open');
};
</script>