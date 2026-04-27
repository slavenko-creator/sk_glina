<?php
// sponzori.php

require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';

$js_lang = [
    'loading'          => t('Učitavanje sponzora...', 'Loading sponsors...'),
    'error_load'       => t('Greška pri učitavanju', 'Error loading'),
    'error_try_later'  => t('Molimo pokušajte kasnije.', 'Please try again later.'),
    'error_connect'    => t('Greška pri povezivanju', 'Connection error'),
    'error_check_net'  => t('Provjerite internetsku vezu.', 'Check your internet connection.'),
    'no_sponsors'      => t('Trenutno nema sponzora', 'No sponsors at the moment'),
    'visit_later'      => t('Molimo posjetite nas kasnije', 'Please visit us later'),

    // Filter gumbi
    'all'              => t('Svi sponzori', 'All sponsors'),
    'generalni'        => t('Generalni', 'General'),
    'zlatni'           => t('Zlatni', 'Gold'),
    'srebrni'          => t('Srebrni', 'Silver'),
    'broncani'         => t('Brončani', 'Bronze'),
    'prijatelji'       => t('Prijatelji', 'Friends'),

    // Badge labeli
    'badge_generalni'  => t('Generalni', 'General'),
    'badge_zlatni'     => t('Zlatni', 'Gold'),
    'badge_srebrni'    => t('Srebrni', 'Silver'),
    'badge_broncani'   => t('Brončani', 'Bronze'),
    'badge_prijatelj'  => t('Prijatelj', 'Friend'),

    // View toggle
    'grid_view'        => t('Grid prikaz', 'Grid view'),
    'list_view'        => t('Lista prikaz', 'List view'),

    // Lista zaglavlja
    'col_logo'         => t('Logo', 'Logo'),
    'col_naziv'        => t('Naziv', 'Name'),
    'col_razina'       => t('Razina', 'Level'),
    'col_kontakt'      => t('Kontakt', 'Contact'),
    'col_opis'         => t('Opis', 'Description'),

    // Modal
    'web'              => t('Web', 'Website'),
    'email_label'      => t('Email', 'Email'),
    'tel_label'        => t('Tel', 'Tel'),

    // Naslovi
    'page_title'       => t('Naši sponzori i partneri', 'Our sponsors & partners'),
    'page_sub'         => t('Zahvaljujemo svim sponzorima i partnerima koji podržavaju streličarski klub Glina', 'We thank all sponsors and partners who support the Archery Club Glina'),
];
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ==============================================
   WORLD-CLASS CSS - SPONZORI PAGE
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

.sponzori-modul-container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 24px;
}

/* Page Header - Glassmorphism */
.sponzori-modul-container .page-header {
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

.sponzori-modul-container .page-header h1 {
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

.sponzori-modul-container .page-header p {
    font-size: 1rem;
    color: var(--text-gray);
    font-weight: 500;
}

/* Filter Section - Glass */
.filter-section {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    padding: 20px 28px;
    margin-bottom: 32px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    align-items: center;
    justify-content: center;
}

.filter-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    justify-content: center;
}

.filter-btn {
    padding: 10px 24px;
    border-radius: 50px;
    border: 1px solid var(--glass-border);
    background: rgba(255,255,255,0.5);
    color: var(--text-gray);
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    font-size: 0.9rem;
    font-weight: 600;
}

.filter-btn:hover {
    background: rgba(139,0,255,0.08);
    color: var(--purple);
    border-color: var(--purple);
    transform: translateY(-2px);
}

.filter-btn.active {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    border-color: transparent;
    box-shadow: 0 4px 12px rgba(139,0,255,0.25);
}

.filter-btn i {
    margin-right: 8px;
}

/* View Toggle */
.view-toggle {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
    margin-bottom: 24px;
}

.toggle-btn {
    padding: 8px 20px;
    border: 1px solid var(--glass-border);
    background: rgba(255,255,255,0.5);
    color: var(--text-gray);
    border-radius: 40px;
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    font-size: 0.8rem;
    font-weight: 600;
}

.toggle-btn:hover {
    background: rgba(139,0,255,0.08);
    color: var(--purple);
    border-color: var(--purple);
}

.toggle-btn.active {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    border-color: transparent;
}

/* Grid View */
.sponzori-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 28px;
    margin: 0;
}

.sponzor-card {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    transition: all 0.4s var(--transition-smooth);
    border: 1px solid var(--glass-border);
    cursor: pointer;
    position: relative;
    display: flex;
    flex-direction: column;
}

.sponzor-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(139,0,255,0.12);
    border-color: var(--purple);
}

.sponzor-badge {
    position: absolute;
    top: 16px;
    right: 16px;
    padding: 6px 14px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.05em;
    z-index: 1;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.badge-generalni { background: linear-gradient(135deg, var(--purple), var(--purple-dark)); color: var(--white); }
.badge-zlatni    { background: linear-gradient(135deg, #FFD700, #DAA520); color: var(--black); }
.badge-srebrni   { background: linear-gradient(135deg, #C0C0C0, #A8A8A8); color: var(--black); }
.badge-broncani  { background: linear-gradient(135deg, #CD7F32, #A0522D); color: var(--white); }
.badge-ostalo    { background: linear-gradient(135deg, #64748b, #475569); color: var(--white); }

.sponzor-logo {
    height: 180px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 30px;
    background: rgba(139,0,255,0.03);
    border-bottom: 1px solid rgba(139,0,255,0.08);
}

.sponzor-logo img {
    max-width: 100%;
    max-height: 120px;
    width: auto;
    height: auto;
    object-fit: contain;
    transition: transform 0.4s var(--transition-smooth);
}

.sponzor-card:hover .sponzor-logo img {
    transform: scale(1.05);
}

.sponzor-info {
    padding: 20px;
    flex: 1;
    display: flex;
    flex-direction: column;
}

.sponzor-info h3 {
    font-family: 'Orbitron', monospace;
    margin: 0 0 8px;
    font-size: 1.2rem;
    color: var(--black);
    font-weight: 700;
}

.sponzor-razina {
    display: inline-block;
    padding: 4px 12px;
    background: rgba(139,0,255,0.08);
    color: var(--purple);
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 700;
    margin-bottom: 12px;
    letter-spacing: 0.03em;
}

.sponzor-opis {
    color: var(--text-gray);
    font-size: 0.85rem;
    line-height: 1.6;
    margin-bottom: 16px;
    flex: 1;
}

.sponzor-linkovi {
    display: flex;
    gap: 10px;
    margin-top: auto;
    flex-wrap: wrap;
}

.sponzor-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 30px;
    font-size: 0.75rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s var(--transition-smooth);
}

.link-web { background: rgba(139,0,255,0.1); color: var(--purple); }
.link-web:hover { background: linear-gradient(135deg, var(--purple), var(--red)); color: var(--white); transform: translateY(-2px); }

.link-facebook { background: rgba(24,119,242,0.1); color: #1877f2; }
.link-facebook:hover { background: #1877f2; color: white; transform: translateY(-2px); }

.link-instagram { background: rgba(228,64,95,0.1); color: #e4405f; }
.link-instagram:hover { background: #e4405f; color: white; transform: translateY(-2px); }

/* List View */
.sponzori-list {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    margin: 0;
}

.list-header {
    display: grid;
    grid-template-columns: 80px 2fr 1fr 1fr 1.5fr 80px;
    background: rgba(139,0,255,0.06);
    padding: 16px 24px;
    font-weight: 800;
    font-size: 0.75rem;
    color: var(--purple);
    border-bottom: 2px solid var(--purple);
    gap: 12px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-family: 'Orbitron', monospace;
}

.list-row {
    display: grid;
    grid-template-columns: 80px 2fr 1fr 1fr 1.5fr 80px;
    padding: 16px 24px;
    border-bottom: 1px solid rgba(139,0,255,0.08);
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    gap: 12px;
    align-items: center;
}

.list-row:hover {
    background: rgba(139,0,255,0.05);
    transform: translateX(5px);
}

.list-row:last-child {
    border-bottom: none;
}

.list-logo {
    width: 55px;
    height: 55px;
    object-fit: contain;
    background: rgba(139,0,255,0.04);
    border-radius: 12px;
    padding: 6px;
    border: 1px solid rgba(139,0,255,0.1);
}

.list-razina {
    padding: 5px 12px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 700;
    text-align: center;
    display: inline-block;
}

/* Modal - Premium */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.85);
    backdrop-filter: blur(12px);
    z-index: 10000;
    justify-content: center;
    align-items: center;
    padding: 24px;
}

.modal.active {
    display: flex;
    animation: modalFadeIn 0.3s var(--transition-smooth);
}

@keyframes modalFadeIn {
    from { opacity: 0; transform: scale(0.98); }
    to { opacity: 1; transform: scale(1); }
}

.modal-content {
    background: var(--bg-card);
    backdrop-filter: blur(20px);
    border-radius: 32px;
    max-width: 900px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    padding: 40px;
    border: 1px solid var(--glass-border);
    box-shadow: 0 25px 50px rgba(0,0,0,0.2);
}

.modal-close {
    position: absolute;
    top: 20px;
    right: 24px;
    width: 40px;
    height: 40px;
    background: rgba(139,0,255,0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: var(--purple);
    font-size: 1.2rem;
    transition: all 0.3s var(--transition-smooth);
}

.modal-close:hover {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    transform: rotate(90deg);
}

.modal-sponzor {
    display: flex;
    gap: 40px;
    flex-wrap: wrap;
}

.modal-logo {
    flex: 1;
    min-width: 250px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: rgba(139,0,255,0.04);
    border-radius: 20px;
    padding: 40px;
}

.modal-logo img {
    max-width: 100%;
    max-height: 200px;
    object-fit: contain;
}

.modal-info {
    flex: 2;
    min-width: 280px;
}

.modal-info h2 {
    font-family: 'Orbitron', monospace;
    font-size: 1.8rem;
    color: var(--black);
    margin-bottom: 16px;
    font-weight: 800;
}

.modal-opis {
    color: var(--text-gray);
    font-size: 0.95rem;
    line-height: 1.7;
    margin-bottom: 24px;
}

.modal-linkovi {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 16px;
}

.modal-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.85rem;
    transition: all 0.3s var(--transition-smooth);
}

/* Loading & Empty */
.loading-state {
    text-align: center;
    padding: 80px 20px;
    color: var(--text-gray);
}

.loading-state i {
    font-size: 2.5rem;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: block;
    margin-bottom: 16px;
}

.empty-state {
    text-align: center;
    padding: 80px 20px;
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 28px;
    border: 1px solid var(--glass-border);
    color: var(--text-gray);
}

.empty-state i {
    font-size: 3rem;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: block;
    margin-bottom: 16px;
}

.empty-state h3 {
    color: var(--black);
    margin-bottom: 8px;
    font-family: 'Orbitron', monospace;
}

/* Selection */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive */
@media (max-width: 768px) {
    .sponzori-modul-container {
        padding: 0 16px;
        margin: 24px auto;
    }
    .sponzori-modul-container .page-header {
        padding: 28px 20px;
        margin-bottom: 28px;
    }
    .sponzori-modul-container .page-header h1 {
        font-size: 1.6rem;
    }
    .filter-section {
        padding: 16px 20px;
    }
    .sponzori-grid {
        grid-template-columns: 1fr;
    }
    .list-header {
        display: none;
    }
    .list-row {
        display: flex;
        flex-direction: column;
        padding: 20px;
        gap: 12px;
        text-align: center;
    }
    .modal-content {
        padding: 28px 20px;
    }
    .modal-sponzor {
        flex-direction: column;
    }
    .modal-logo {
        padding: 20px;
    }
    .modal-info h2 {
        font-size: 1.5rem;
    }
}

@media (max-width: 480px) {
    .sponzori-modul-container .page-header h1 {
        font-size: 1.4rem;
    }
    .filter-btn {
        padding: 6px 16px;
        font-size: 0.8rem;
    }
}
</style>

<div id="sponzorModal" class="modal">
    <div class="modal-content">
        <span class="modal-close" id="modalCloseBtn"><i class="fas fa-times"></i></span>
        <div id="modalContent"></div>
    </div>
</div>

<div class="sponzori-modul-container">
    <div class="page-header">
        <h1><?= t('Naši sponzori i partneri', 'Our sponsors &amp; partners') ?></h1>
        <p><?= t('Zahvaljujemo svim sponzorima i partnerima koji podržavaju streličarski klub Glina', 'We thank all sponsors and partners who support the Archery Club Glina') ?></p>
    </div>

    <div class="filter-section">
        <div class="filter-buttons" id="razinaFilter">
            <button class="filter-btn active" data-razina="all"><i class="fas fa-star"></i> <?= t('Svi sponzori', 'All sponsors') ?></button>
            <button class="filter-btn" data-razina="generalni"><i class="fas fa-crown"></i> <?= t('Generalni', 'General') ?></button>
            <button class="filter-btn" data-razina="zlatni"><i class="fas fa-medal"></i> <?= t('Zlatni', 'Gold') ?></button>
            <button class="filter-btn" data-razina="srebrni"><i class="fas fa-medal"></i> <?= t('Srebrni', 'Silver') ?></button>
            <button class="filter-btn" data-razina="broncani"><i class="fas fa-medal"></i> <?= t('Brončani', 'Bronze') ?></button>
            <button class="filter-btn" data-razina="ostalo"><i class="fas fa-handshake"></i> <?= t('Prijatelji', 'Friends') ?></button>
        </div>
    </div>

    <div class="view-toggle">
        <button class="toggle-btn active" id="gridViewBtn"><i class="fas fa-th-large"></i> <?= t('Grid prikaz', 'Grid view') ?></button>
        <button class="toggle-btn" id="listViewBtn"><i class="fas fa-list"></i> <?= t('Lista prikaz', 'List view') ?></button>
    </div>

    <div id="sponzoriGrid" class="sponzori-grid">
        <div class="loading-state">
            <i class="fas fa-circle-notch fa-spin"></i>
            <p><?= t('Učitavanje sponzora...', 'Loading sponsors...') ?></p>
        </div>
    </div>

    <div id="sponzoriList" class="sponzori-list" style="display:none;">
        <div class="list-header">
            <div><?= t('Logo', 'Logo') ?></div>
            <div><?= t('Naziv', 'Name') ?></div>
            <div><?= t('Razina', 'Level') ?></div>
            <div><?= t('Kontakt', 'Contact') ?></div>
            <div><?= t('Opis', 'Description') ?></div>
            <div></div>
        </div>
        <div id="listContainer"></div>
    </div>
</div>

<script>
var _sLang = <?= json_encode($js_lang) ?>;

(function() {
    var sviSponzori   = [];
    var aktivnaRazina = 'all';
    var trenutniPrikaz = 'grid';

    function getRazinaBadge(razina) {
        var labels = {
            'generalni': _sLang.badge_generalni,
            'zlatni':    _sLang.badge_zlatni,
            'srebrni':   _sLang.badge_srebrni,
            'broncani':  _sLang.badge_broncani,
            'ostalo':    _sLang.badge_prijatelj,
        };
        var icons = {
            'generalni': 'fa-crown',
            'zlatni':    'fa-medal',
            'srebrni':   'fa-medal',
            'broncani':  'fa-medal',
            'ostalo':    'fa-handshake',
        };
        var label = labels[razina] || razina;
        var icon  = icons[razina]  || 'fa-tag';
        return '<span class="sponzor-badge badge-' + razina + '"><i class="fas ' + icon + '"></i> ' + label + '</span>';
    }

    function getRazinaClass(razina) {
        var classes = { 'generalni':'badge-generalni','zlatni':'badge-zlatni','srebrni':'badge-srebrni','broncani':'badge-broncani','ostalo':'badge-ostalo' };
        return classes[razina] || '';
    }

    function getRazinaLabel(razina) {
        var labels = { 'generalni':_sLang.badge_generalni,'zlatni':_sLang.badge_zlatni,'srebrni':_sLang.badge_srebrni,'broncani':_sLang.badge_broncani,'ostalo':_sLang.badge_prijatelj };
        return labels[razina] || razina;
    }

    function getLinkButtons(sponzor) {
        var buttons = '';
        if (sponzor.web)       buttons += '<a href="' + sponzor.web       + '" target="_blank" class="sponzor-link link-web"><i class="fas fa-globe"></i> ' + _sLang.web + '</a>';
        if (sponzor.facebook)  buttons += '<a href="' + sponzor.facebook  + '" target="_blank" class="sponzor-link link-facebook"><i class="fab fa-facebook"></i></a>';
        if (sponzor.instagram) buttons += '<a href="' + sponzor.instagram + '" target="_blank" class="sponzor-link link-instagram"><i class="fab fa-instagram"></i></a>';
        return buttons;
    }

    function placeholder(inicijal, w, h) {
        return "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='" + w + "' height='" + h + "' viewBox='0 0 " + w + " " + h + "'%3E%3Crect width='" + w + "' height='" + h + "' fill='%23f1f5f9'/%3E%3Ctext x='50%25' y='50%25' font-size='" + Math.floor(h*0.35) + "' font-family='Arial' fill='%2394a3b8' text-anchor='middle' dy='.3em'%3E" + inicijal + "%3C/text%3E%3C/svg%3E";
    }

    fetch('api/sponzori.php')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.status === 'success') {
                sviSponzori = data.data;
                sviSponzori.forEach(function(s) { if (!s.logo) s.logo = null; });
                azurirajPrikaz();
            } else {
                document.getElementById('sponzoriGrid').innerHTML =
                    '<div class="empty-state" style="grid-column:1/-1;">'
                    + '<i class="fas fa-exclamation-triangle"></i>'
                    + '<h3>' + _sLang.error_load + '</h3>'
                    + '<p>' + _sLang.error_try_later + '</p></div>';
            }
        })
        .catch(function() {
            document.getElementById('sponzoriGrid').innerHTML =
                '<div class="empty-state" style="grid-column:1/-1;">'
                + '<i class="fas fa-exclamation-triangle"></i>'
                + '<h3>' + _sLang.error_connect + '</h3>'
                + '<p>' + _sLang.error_check_net + '</p></div>';
        });

    function filtrirajSponzore() {
        if (aktivnaRazina === 'all') return sviSponzori;
        return sviSponzori.filter(function(s) { return s.razina === aktivnaRazina; });
    }

    function prikaziGrid(sponzori) {
        var html = '';
        sponzori.forEach(function(s) {
            var ini = s.naziv.charAt(0).toUpperCase();
            var ph  = placeholder(ini, 200, 100);
            var src = s.logo || ph;
            html += '<div class="sponzor-card" onclick="otvoriDetalje(' + s.id + ')">'
                + getRazinaBadge(s.razina)
                + '<div class="sponzor-logo"><img src="' + src + '" alt="' + s.naziv + '" onerror="this.onerror=null;this.src=\'' + ph + '\';"></div>'
                + '<div class="sponzor-info">'
                + '<h3>' + s.naziv + '</h3>'
                + '<span class="sponzor-razina"><i class="fas fa-tag"></i> ' + getRazinaLabel(s.razina) + '</span>'
                + '<p class="sponzor-opis">' + (s.opis ? s.opis.substring(0,100) + (s.opis.length>100?'...':'') : '') + '</p>'
                + '<div class="sponzor-linkovi">' + getLinkButtons(s) + '</div>'
                + '</div></div>';
        });
        return html;
    }

    function prikaziList(sponzori) {
        var html = '';
        sponzori.forEach(function(s) {
            var ini = s.naziv.charAt(0).toUpperCase();
            var ph  = placeholder(ini, 60, 60);
            var src = s.logo || ph;
            html += '<div class="list-row" onclick="otvoriDetalje(' + s.id + ')">'
                + '<img src="' + src + '" alt="' + s.naziv + '" class="list-logo" onerror="this.onerror=null;this.src=\'' + ph + '\';"> '
                + '<div><strong>' + s.naziv + '</strong></div>'
                + '<div><span class="list-razina ' + getRazinaClass(s.razina) + '">' + getRazinaLabel(s.razina) + '</span></div>'
                + '<div><small>' + (s.kontakt || '') + '</small></div>'
                + '<div><small>' + (s.opis ? s.opis.substring(0,60) + (s.opis.length>60?'...':'') : '') + '</small></div>'
                + '<div><i class="fas fa-eye" style="color:var(--purple);"></i></div>'
                + '</div>';
        });
        return html;
    }

    function azurirajPrikaz() {
        var filtrirani = filtrirajSponzore();
        if (trenutniPrikaz === 'grid') {
            document.getElementById('sponzoriGrid').style.display = 'grid';
            document.getElementById('sponzoriList').style.display = 'none';
            document.getElementById('sponzoriGrid').innerHTML = filtrirani.length ? prikaziGrid(filtrirani)
                : '<div class="empty-state" style="grid-column:1/-1;"><i class="fas fa-handshake"></i><h3>' + _sLang.no_sponsors + '</h3><p>' + _sLang.visit_later + '</p></div>';
        } else {
            document.getElementById('sponzoriGrid').style.display = 'none';
            document.getElementById('sponzoriList').style.display = 'block';
            document.getElementById('listContainer').innerHTML = prikaziList(filtrirani);
        }
    }

    document.querySelectorAll('#razinaFilter .filter-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('#razinaFilter .filter-btn').forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');
            aktivnaRazina = this.dataset.razina;
            azurirajPrikaz();
        });
    });

    document.getElementById('gridViewBtn').addEventListener('click', function() {
        document.getElementById('gridViewBtn').classList.add('active');
        document.getElementById('listViewBtn').classList.remove('active');
        trenutniPrikaz = 'grid';
        azurirajPrikaz();
    });
    document.getElementById('listViewBtn').addEventListener('click', function() {
        document.getElementById('listViewBtn').classList.add('active');
        document.getElementById('gridViewBtn').classList.remove('active');
        trenutniPrikaz = 'list';
        azurirajPrikaz();
    });

    window.otvoriDetalje = function(id) {
        var sponzor = sviSponzori.find(function(s) { return parseInt(s.id) === parseInt(id); });
        if (!sponzor) return;

        var ini = sponzor.naziv.charAt(0).toUpperCase();
        var ph  = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='250' height='250' viewBox='0 0 250 250'%3E%3Crect width='250' height='250' fill='%23f1f5f9'/%3E%3Ctext x='50%25' y='50%25' font-size='80' font-family='Arial' fill='%2394a3b8' text-anchor='middle' dy='.3em'%3E" + ini + "%3C/text%3E%3C/svg%3E";
        var src = sponzor.logo || ph;

        var links = '';
        if (sponzor.web)       links += '<a href="' + sponzor.web       + '" target="_blank" class="modal-link link-web"><i class="fas fa-globe"></i> ' + _sLang.web + '</a>';
        if (sponzor.facebook)  links += '<a href="' + sponzor.facebook  + '" target="_blank" class="modal-link link-facebook"><i class="fab fa-facebook"></i> Facebook</a>';
        if (sponzor.instagram) links += '<a href="' + sponzor.instagram + '" target="_blank" class="modal-link link-instagram"><i class="fab fa-instagram"></i> Instagram</a>';

        var kontakt = '';
        if (sponzor.kontakt) kontakt += '<div style="margin-bottom:8px;"><strong><i class="fas fa-envelope"></i> ' + _sLang.email_label + ':</strong> ' + sponzor.kontakt + '</div>';
        if (sponzor.tel)     kontakt += '<div><strong><i class="fas fa-phone"></i> ' + _sLang.tel_label   + ':</strong> ' + sponzor.tel     + '</div>';

        document.getElementById('modalContent').innerHTML =
            '<div class="modal-sponzor">'
            + '<div class="modal-logo"><img src="' + src + '" alt="' + sponzor.naziv + '" onerror="this.onerror=null;this.src=\'' + ph + '\';"></div>'
            + '<div class="modal-info">'
            + '<h2>' + sponzor.naziv + '</h2>'
            + '<div class="modal-opis">' + (sponzor.opis || '') + '</div>'
            + kontakt
            + '<div class="modal-linkovi">' + links + '</div>'
            + '</div></div>';

        document.getElementById('sponzorModal').classList.add('active');
    };

    document.getElementById('modalCloseBtn').addEventListener('click', function() {
        document.getElementById('sponzorModal').classList.remove('active');
    });
    document.getElementById('sponzorModal').addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('active');
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && document.getElementById('sponzorModal').classList.contains('active')) {
            document.getElementById('sponzorModal').classList.remove('active');
        }
    });

})();
</script>