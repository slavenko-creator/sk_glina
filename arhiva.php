<?php
// arhiva.php

require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';

$js_lang = [
    'loading'          => t('Učitavanje arhive...', 'Loading archive...'),
    'error_load'       => t('Greška pri učitavanju', 'Error loading'),
    'error_connect'    => t('Greška pri povezivanju', 'Connection error'),
    'error_check_net'  => t('Provjerite mrežnu vezu.', 'Check your network connection.'),
    'no_results'       => t('Nema rezultata', 'No results'),
    'no_results_sub'   => t('Za odabrane filtere nema arhiviranog sadržaja.', 'No archived content for the selected filters.'),
    'unknown'          => t('Nepoznato', 'Unknown'),
    'no_content'       => t('Nema sadržaja', 'No content'),
    'views'            => t('pregleda', 'views'),
    'download_doc'     => t('Preuzmi dokument', 'Download document'),
    'doc_type'         => t('Dokument tipa', 'Document of type'),

    // Tip badgevi
    'badge_dokument'   => t('Dokument', 'Document'),
    'badge_vijest'     => t('Vijest', 'News'),
    'badge_galerija'   => t('Galerija', 'Gallery'),
    'badge_link'       => t('Link', 'Link'),
    'badge_natjecanje' => t('Natjecanje', 'Competition'),

    // Filter labeli
    'filter_type'      => t('Tip sadržaja', 'Content type'),
    'filter_year'      => t('Godina', 'Year'),
    'all'              => t('Sve', 'All'),
    'all_years'        => t('Sve godine', 'All years'),
    'type_dokumenti'   => t('Dokumenti', 'Documents'),
    'type_vijesti'     => t('Vijesti', 'News'),
    'type_galerije'    => t('Galerije', 'Galleries'),
    'type_linkovi'     => t('Linkovi', 'Links'),
    'type_natjecanja'  => t('Natjecanja', 'Competitions'),

    // Tablica zaglavlja
    'col_naziv'        => t('Naziv', 'Title'),
    'col_kategorija'   => t('Kategorija', 'Category'),
    'col_datum'        => t('Datum', 'Date'),
    'col_tip'          => t('Tip', 'Type'),

    // Natjecanje detalji
    'nat_pocetak'      => t('Datum početka', 'Start date'),
    'nat_zavrsetak'    => t('Datum završetka', 'End date'),
    'nat_organizator'  => t('Organizator', 'Organizer'),
    'nat_mjesto'       => t('Mjesto', 'Location'),
    'nat_format'       => t('Format', 'Format'),
    'nat_sezona'       => t('Sezona', 'Season'),

    // Stara stranica
    'old_site'         => t('Stara stranica saveza', 'Old federation website'),

    'locale'           => $isEn ? 'en-GB' : 'hr-HR',
];
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ==============================================
   WORLD-CLASS CSS - ARHIVA PAGE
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

.arhiva-modul-container {
    max-width: 1400px;
    margin: 40px auto;
    padding: 0 24px;
}

/* Page Header - Glassmorphism */
.arhiva-modul-container .page-header {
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

.arhiva-modul-container .page-header h1 {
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

.arhiva-modul-container .page-header p {
    font-size: 1rem;
    color: var(--text-gray);
    font-weight: 500;
    margin-bottom: 16px;
}

.page-header a {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 24px;
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    border-radius: 50px;
    font-weight: 700;
    font-size: 0.85rem;
    letter-spacing: 0.05em;
    text-decoration: none;
    transition: all 0.3s var(--transition-smooth);
    border: none;
}

.page-header a:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(139,0,255,0.3);
    gap: 14px;
}

.page-header a i { 
    color: var(--white);
}

/* Filter Section - Glass */
.arh-filter-section {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    padding: 24px 28px;
    margin-bottom: 32px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    display: flex;
    flex-wrap: wrap;
    gap: 28px;
    align-items: flex-start;
}

.arh-filter-group {
    flex: 1;
    min-width: 200px;
}

.arh-filter-label {
    font-family: 'Orbitron', monospace;
    font-size: 0.75rem;
    color: var(--purple);
    margin-bottom: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    display: flex;
    align-items: center;
    gap: 8px;
}

.arh-filter-label i {
    color: var(--red);
}

.arh-filter-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.arh-filter-btn {
    padding: 8px 18px;
    border-radius: 40px;
    border: 1px solid var(--glass-border);
    background: rgba(255,255,255,0.5);
    color: var(--text-gray);
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    font-size: 0.8rem;
    font-weight: 600;
}

.arh-filter-btn:hover {
    background: rgba(139,0,255,0.08);
    color: var(--purple);
    border-color: var(--purple);
    transform: translateY(-2px);
}

.arh-filter-btn.active {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    border-color: transparent;
    box-shadow: 0 4px 12px rgba(139,0,255,0.25);
}

.arh-filter-btn i {
    margin-right: 6px;
}

/* Pagination */
.arh-pagination {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin: 32px 0;
    flex-wrap: wrap;
}

.arh-page-btn {
    padding: 8px 16px;
    border-radius: 40px;
    border: 1px solid var(--glass-border);
    background: rgba(255,255,255,0.5);
    color: var(--text-gray);
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    min-width: 42px;
    font-size: 0.85rem;
    font-weight: 600;
}

.arh-page-btn:hover {
    background: rgba(139,0,255,0.08);
    color: var(--purple);
    border-color: var(--purple);
    transform: translateY(-2px);
}

.arh-page-btn.active {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    border-color: transparent;
}

.arh-page-btn.disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

/* Table View */
.arh-table-view {
    background: var(--bg-card);
    backdrop-filter: blur(8px);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    margin-bottom: 20px;
}

.arh-table-header {
    display: grid;
    grid-template-columns: 50px 3fr 1fr 1fr 1fr 40px;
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

.arh-table-row {
    display: grid;
    grid-template-columns: 50px 3fr 1fr 1fr 1fr 40px;
    padding: 14px 24px;
    border-bottom: 1px solid rgba(139,0,255,0.08);
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    gap: 12px;
    align-items: center;
}

.arh-table-row:hover {
    background: rgba(139,0,255,0.05);
    transform: translateX(5px);
}

.arh-table-row:last-child {
    border-bottom: none;
}

.arh-type-icon {
    font-size: 1.3rem;
    text-align: center;
}

.arh-item-title {
    font-weight: 600;
    color: var(--black);
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 0.9rem;
}

.arh-item-title small {
    font-size: 0.75rem;
    color: var(--text-gray);
    font-weight: normal;
}

.arh-item-category {
    background: rgba(139,0,255,0.08);
    color: var(--purple);
    padding: 4px 12px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 600;
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: inline-block;
}

.arh-item-date {
    color: var(--text-gray);
    font-size: 0.8rem;
    text-align: center;
    font-weight: 500;
}

/* Type Badges */
.arh-type-badge {
    padding: 5px 12px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 700;
    text-align: center;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    letter-spacing: 0.03em;
}

.arh-badge-dokument {
    background: linear-gradient(135deg, rgba(139,0,255,0.12), rgba(255,0,0,0.06));
    color: var(--purple);
}

.arh-badge-vijest {
    background: rgba(245,158,11,0.12);
    color: #b45309;
}

.arh-badge-galerija {
    background: rgba(139,0,255,0.1);
    color: var(--purple-dark);
}

.arh-badge-link {
    background: rgba(8,145,178,0.1);
    color: #0e7490;
}

/* Modal - Premium */
.arh-modal {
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

.arh-modal.active {
    display: flex;
    animation: modalFadeIn 0.3s var(--transition-smooth);
}

@keyframes modalFadeIn {
    from { opacity: 0; transform: scale(0.98); }
    to { opacity: 1; transform: scale(1); }
}

.arh-modal-content {
    background: var(--bg-card);
    backdrop-filter: blur(20px);
    border-radius: 32px;
    max-width: 1000px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    padding: 36px 40px;
    border: 1px solid var(--glass-border);
    box-shadow: 0 25px 50px rgba(0,0,0,0.2);
}

.arh-modal-close {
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
    font-size: 1rem;
    transition: all 0.3s var(--transition-smooth);
    border: none;
}

.arh-modal-close:hover {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    transform: rotate(90deg);
}

.arh-modal-header {
    margin-bottom: 24px;
    padding-bottom: 18px;
    border-bottom: 2px solid var(--purple);
}

.arh-modal-title {
    font-family: 'Orbitron', monospace;
    font-size: clamp(1.2rem, 4vw, 1.6rem);
    color: var(--black);
    font-weight: 800;
    padding-right: 40px;
    margin-bottom: 12px;
}

.arh-modal-meta {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.arh-modal-meta span {
    background: rgba(139,0,255,0.06);
    padding: 5px 14px;
    border-radius: 30px;
    border: 1px solid rgba(139,0,255,0.1);
    font-size: 0.75rem;
    color: var(--text-gray);
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.arh-modal-meta i {
    color: var(--red);
}

.arh-modal-actions {
    display: flex;
    gap: 16px;
    justify-content: center;
    margin-top: 24px;
    flex-wrap: wrap;
}

.arh-modal-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 28px;
    border-radius: 50px;
    font-weight: 700;
    font-size: 0.85rem;
    letter-spacing: 0.05em;
    text-decoration: none;
    transition: all 0.3s var(--transition-smooth);
    border: none;
    cursor: pointer;
}

.arh-modal-btn-p {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

.arh-modal-btn-p:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(139,0,255,0.3);
    gap: 14px;
}

.arh-modal-btn-s {
    background: rgba(139,0,255,0.08);
    color: var(--purple);
    border: 1px solid rgba(139,0,255,0.15);
}

.arh-modal-btn-s:hover {
    background: rgba(139,0,255,0.15);
    transform: translateY(-2px);
}

/* PDF/DOC Preview */
.arh-pdf-container {
    width: 100%;
    height: 65vh;
    margin: 16px 0;
    border: 1px solid rgba(139,0,255,0.15);
    border-radius: 16px;
    overflow: hidden;
    background: rgba(139,0,255,0.02);
}

.arh-pdf-viewer {
    width: 100%;
    height: 100%;
    border: none;
}

.arh-doc-container {
    width: 100%;
    height: 65vh;
    margin: 16px 0;
    border: 1px solid rgba(139,0,255,0.15);
    border-radius: 16px;
    overflow: hidden;
}

.arh-doc-viewer {
    width: 100%;
    height: 100%;
    border: none;
}

.arh-doc-preview {
    background: rgba(139,0,255,0.04);
    border-radius: 20px;
    padding: 40px 30px;
    margin: 16px 0;
    text-align: center;
    border: 2px dashed rgba(139,0,255,0.15);
}

/* Loading & Empty */
.arh-loading {
    text-align: center;
    padding: 80px 20px;
    color: var(--text-gray);
}

.arh-loading i {
    font-size: 2.5rem;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: block;
    margin-bottom: 16px;
}

.arh-empty {
    text-align: center;
    padding: 80px 20px;
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 28px;
    border: 1px solid var(--glass-border);
    color: var(--text-gray);
}

.arh-empty i {
    font-size: 3rem;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: block;
    margin-bottom: 16px;
}

.arh-empty h3 {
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
@media (max-width: 1024px) {
    .arh-table-header, .arh-table-row {
        grid-template-columns: 40px 2fr 1fr 1fr 1fr 30px;
        gap: 10px;
        padding: 12px 18px;
    }
}

@media (max-width: 768px) {
    .arhiva-modul-container {
        padding: 0 16px;
        margin: 24px auto;
    }
    .arhiva-modul-container .page-header {
        padding: 28px 20px;
        margin-bottom: 28px;
    }
    .arhiva-modul-container .page-header h1 {
        font-size: 1.6rem;
    }
    .arh-table-header {
        display: none;
    }
    .arh-table-row {
        display: flex;
        flex-direction: column;
        padding: 18px;
        gap: 10px;
        border: 1px solid var(--glass-border);
        border-radius: 20px;
        margin-bottom: 12px;
    }
    .arh-filter-section {
        flex-direction: column;
        padding: 18px 20px;
    }
    .arh-pagination {
        flex-wrap: wrap;
    }
    .arh-modal-content {
        padding: 24px 20px;
    }
    .arh-modal-title {
        font-size: 1.2rem;
    }
}

@media (max-width: 480px) {
    .arhiva-modul-container .page-header h1 {
        font-size: 1.4rem;
    }
    .arh-filter-group {
        min-width: 100%;
    }
    .arh-filter-buttons {
        justify-content: center;
    }
}
</style>

<!-- MODAL -->
<div id="arh-modal" class="arh-modal">
    <div class="arh-modal-content">
        <span class="arh-modal-close" id="arh-modalClose"><i class="fas fa-times"></i></span>
        <div id="arh-modalContent"></div>
    </div>
</div>

<!-- MODUL -->
<div class="arhiva-modul-container">
    <div class="page-header">
        <h1><?= t('Arhiva HSS', 'HSS Archive') ?></h1>
        <p><?= t('Sva arhivirana građa – dokumenti, vijesti, galerije, linkovi i više', 'All archived content – documents, news, galleries, links and more') ?></p>
        <a href="https://archery.hr" target="_blank" rel="noopener noreferrer">
            <i class="fas fa-globe"></i>
            <?= t('Stara stranica saveza', 'Old federation website') ?>
            <i class="fas fa-external-link-alt" style="font-size:0.7rem;"></i>
        </a>
    </div>

    <div class="arh-filter-section">
        <div class="arh-filter-group">
            <div class="arh-filter-label"><i class="fas fa-filter"></i> <?= t('Tip sadržaja', 'Content type') ?></div>
            <div class="arh-filter-buttons" id="arh-typeFilter">
                <button class="arh-filter-btn active" data-type="all"><i class="fas fa-globe"></i> <?= t('Sve', 'All') ?></button>
                <button class="arh-filter-btn" data-type="dokument"><i class="fas fa-file-alt"></i> <?= t('Dokumenti', 'Documents') ?></button>
                <button class="arh-filter-btn" data-type="vijest"><i class="fas fa-newspaper"></i> <?= t('Vijesti', 'News') ?></button>
                <button class="arh-filter-btn" data-type="galerija"><i class="fas fa-images"></i> <?= t('Galerije', 'Galleries') ?></button>
                <button class="arh-filter-btn" data-type="link"><i class="fas fa-link"></i> <?= t('Linkovi', 'Links') ?></button>
                <button class="arh-filter-btn" data-type="natjecanje"><i class="fas fa-trophy"></i> <?= t('Natjecanja', 'Competitions') ?></button>
            </div>
        </div>
        <div class="arh-filter-group">
            <div class="arh-filter-label"><i class="fas fa-calendar"></i> <?= t('Godina', 'Year') ?></div>
            <div class="arh-filter-buttons" id="arh-yearFilter">
                <button class="arh-filter-btn active" data-year="all"><?= t('Sve godine', 'All years') ?></button>
            </div>
        </div>
    </div>

    <div id="arh-grid">
        <div class="arh-loading">
            <i class="fas fa-circle-notch fa-spin"></i>
            <p><?= t('Učitavanje arhive...', 'Loading archive...') ?></p>
        </div>
    </div>

    <div id="arh-pagination" class="arh-pagination"></div>
</div>

<script>
var _aLang = <?= json_encode($js_lang) ?>;

(function() {
    function getEl(id) { return document.getElementById(id); }

    var grid       = getEl('arh-grid');
    var pagination = getEl('arh-pagination');
    var typeFilter = getEl('arh-typeFilter');
    var yearFilter = getEl('arh-yearFilter');
    var modal      = getEl('arh-modal');
    var modalClose = getEl('arh-modalClose');
    var modalBody  = getEl('arh-modalContent');

    if (!grid || !pagination || !typeFilter || !yearFilter || !modal || !modalClose || !modalBody) {
        console.error('Arhiva modul: elementi nisu pronađeni u DOM-u');
        return;
    }

    var sviPodaci        = [];
    var filtriraniPodaci = [];
    var aktivniTip       = 'all';
    var aktivnaGodina    = 'all';
    var itemsPerPage     = 20;
    var currentPage      = 1;

    function getTypeBadge(tip) {
        var badges = {
            'dokument':   '<span class="arh-type-badge arh-badge-dokument"><i class="fas fa-file-alt"></i> ' + _aLang.badge_dokument + '</span>',
            'vijest':     '<span class="arh-type-badge arh-badge-vijest"><i class="fas fa-newspaper"></i> ' + _aLang.badge_vijest + '</span>',
            'galerija':   '<span class="arh-type-badge arh-badge-galerija"><i class="fas fa-images"></i> ' + _aLang.badge_galerija + '</span>',
            'link':       '<span class="arh-type-badge arh-badge-link"><i class="fas fa-link"></i> ' + _aLang.badge_link + '</span>',
            'natjecanje': '<span class="arh-type-badge" style="background:rgba(217,119,6,0.12);color:#b45309;"><i class="fas fa-trophy"></i> ' + _aLang.badge_natjecanje + '</span>'
        };
        return badges[tip] || '<span class="arh-type-badge">' + tip + '</span>';
    }

    function getTypeIcon(tip, podtip) {
        if (tip === 'dokument') {
            if (podtip === 'pdf') return '<i class="fas fa-file-pdf" style="color:#dc2626;"></i>';
            if (podtip === 'doc' || podtip === 'docx') return '<i class="fas fa-file-word" style="color:#2563eb;"></i>';
            return '<i class="fas fa-file-alt" style="color:#64748b;"></i>';
        }
        if (tip === 'vijest')     return '<i class="fas fa-newspaper" style="color:#b45309;"></i>';
        if (tip === 'galerija')   return '<i class="fas fa-images" style="color:#9333ea;"></i>';
        if (tip === 'link')       return '<i class="fas fa-link" style="color:#0e7490;"></i>';
        if (tip === 'natjecanje') return '<i class="fas fa-trophy" style="color:#d97706;"></i>';
        return '<i class="fas fa-file" style="color:#64748b;"></i>';
    }

    function formatDatum(datum) {
        if (!datum) return _aLang.unknown;
        try {
            var d = new Date(datum);
            if (isNaN(d.getTime())) return datum;
            return d.toLocaleDateString(_aLang.locale, {day:'2-digit', month:'2-digit', year:'numeric'});
        } catch(e) { return datum; }
    }

    function metaLabel(icon, label) {
        return '<div style="font-size:0.7rem;font-weight:800;color:var(--purple);text-transform:uppercase;letter-spacing:0.08em;margin-bottom:4px;">'
            + '<i class="fas ' + icon + '" style="margin-right:5px;"></i>' + label
            + '</div>';
    }

    // ── DOHVAT ──────────────────────────────────
    fetch('api/arhiva.php')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.status === 'success') {
                sviPodaci = data.data;
                prikaziFilterTipove(sviPodaci);
                prikaziFilterGodine(sviPodaci);
                bindFilterEvents();
                filtrirajPrikaz();
            } else {
                grid.innerHTML = '<div class="arh-empty"><i class="fas fa-exclamation-triangle"></i><h3>' + _aLang.error_load + '</h3><p>' + (data.message || '') + '</p></div>';
            }
        })
        .catch(function(e) {
            console.error('Arhiva fetch greška:', e);
            grid.innerHTML = '<div class="arh-empty"><i class="fas fa-exclamation-triangle"></i><h3>' + _aLang.error_connect + '</h3><p>' + _aLang.error_check_net + '</p></div>';
        });

    // ── FILTERI ──────────────────────────────────
    function prikaziFilterTipove(podaci) {
        var postojeciTipovi = {};
        podaci.forEach(function(i) { if (i.tip_sadrzaja) postojeciTipovi[i.tip_sadrzaja] = true; });
        typeFilter.querySelectorAll('.arh-filter-btn').forEach(function(btn) {
            var tip = btn.dataset.type;
            if (tip === 'all') return;
            btn.style.display = postojeciTipovi[tip] ? '' : 'none';
        });
    }

    function prikaziFilterGodine(podaci) {
        var godineSet = {};
        podaci.forEach(function(i) {
            if (i.datum) {
                var g = new Date(i.datum).getFullYear();
                if (!isNaN(g)) godineSet[g] = true;
            }
        });
        var godine = Object.keys(godineSet).map(Number).sort(function(a,b) { return b - a; });

        var html = '<button class="arh-filter-btn active" data-year="all">' + _aLang.all_years + '</button>';
        godine.forEach(function(g) {
            html += '<button class="arh-filter-btn" data-year="' + g + '">' + g + '</button>';
        });
        yearFilter.innerHTML = html;
    }

    function bindFilterEvents() {
        typeFilter.querySelectorAll('.arh-filter-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                typeFilter.querySelectorAll('.arh-filter-btn').forEach(function(b) { b.classList.remove('active'); });
                this.classList.add('active');
                aktivniTip = this.dataset.type;
                currentPage = 1;
                filtrirajPrikaz();
            });
        });

        yearFilter.addEventListener('click', function(e) {
            var btn = e.target.closest('.arh-filter-btn');
            if (!btn) return;
            yearFilter.querySelectorAll('.arh-filter-btn').forEach(function(b) { b.classList.remove('active'); });
            btn.classList.add('active');
            aktivnaGodina = btn.dataset.year;
            currentPage = 1;
            filtrirajPrikaz();
        });
    }

    function filtrirajPrikaz() {
        filtriraniPodaci = sviPodaci.filter(function(item) {
            if (aktivniTip !== 'all' && item.tip_sadrzaja !== aktivniTip) return false;
            if (aktivnaGodina !== 'all') {
                var g = new Date(item.datum).getFullYear();
                if (g != aktivnaGodina) return false;
            }
            return true;
        });
        currentPage = 1;
        prikaziPaginaciju();
        prikaziStranicu(1);
    }

    function prikaziPaginaciju() {
        var totalPages = Math.ceil(filtriraniPodaci.length / itemsPerPage);
        if (totalPages <= 1) { pagination.innerHTML = ''; return; }

        var html = '';
        html += '<button class="arh-page-btn' + (currentPage===1?' disabled':'') + '" data-page="1">⏮</button>';
        html += '<button class="arh-page-btn' + (currentPage===1?' disabled':'') + '" data-page="' + (currentPage-1) + '">◀</button>';

        for (var i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= currentPage-2 && i <= currentPage+2)) {
                html += '<button class="arh-page-btn' + (i===currentPage?' active':'') + '" data-page="' + i + '">' + i + '</button>';
            } else if (i === currentPage-3 || i === currentPage+3) {
                html += '<span class="arh-page-btn disabled">…</span>';
            }
        }

        html += '<button class="arh-page-btn' + (currentPage===totalPages?' disabled':'') + '" data-page="' + (currentPage+1) + '">▶</button>';
        html += '<button class="arh-page-btn' + (currentPage===totalPages?' disabled':'') + '" data-page="' + totalPages + '">⏭</button>';

        pagination.innerHTML = html;

        pagination.querySelectorAll('.arh-page-btn:not(.disabled)').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var p = parseInt(this.dataset.page);
                if (!p || p < 1 || p > totalPages) return;
                currentPage = p;
                prikaziPaginaciju();
                prikaziStranicu(currentPage);
                grid.scrollIntoView({behavior:'smooth', block:'start'});
            });
        });
    }

    function prikaziStranicu(page) {
        var start    = (page-1) * itemsPerPage;
        var stranica = filtriraniPodaci.slice(start, start + itemsPerPage);

        if (stranica.length === 0) {
            grid.innerHTML = '<div class="arh-empty"><i class="fas fa-archive"></i><h3>' + _aLang.no_results + '</h3><p>' + _aLang.no_results_sub + '</p></div>';
            return;
        }

        var html = '<div class="arh-table-view">'
            + '<div class="arh-table-header"><div></div>'
            + '<div>' + _aLang.col_naziv + '</div>'
            + '<div>' + _aLang.col_kategorija + '</div>'
            + '<div>' + _aLang.col_datum + '</div>'
            + '<div>' + _aLang.col_tip + '</div>'
            + '<div></div></div>';

        stranica.forEach(function(item) {
            var opis = item.opis ? '<small>' + item.opis.substring(0,100) + (item.opis.length>100?'...':'') + '</small>' : '';
            html += '<div class="arh-table-row" data-id="' + item.id + '">'
                + '<div class="arh-type-icon">' + getTypeIcon(item.tip_sadrzaja, item.tip) + '</div>'
                + '<div class="arh-item-title">' + item.naziv + opis + '</div>'
                + '<div><span class="arh-item-category">' + (item.kategorija||'–') + '</span></div>'
                + '<div class="arh-item-date">' + formatDatum(item.datum) + '</div>'
                + '<div>' + getTypeBadge(item.tip_sadrzaja) + '</div>'
                + '<div><i class="fas fa-eye" style="color:var(--purple);opacity:0.5;"></i></div>'
                + '</div>';
        });

        html += '</div>';
        grid.innerHTML = html;

        grid.querySelectorAll('.arh-table-row').forEach(function(row) {
            row.addEventListener('click', function() {
                var id   = this.dataset.id;
                var item = sviPodaci.find(function(i) { return i.id === id; });
                if (item) otvoriPreview(item);
            });
        });
    }

    function otvoriPreview(item) {
        var previewHtml = '';

        if (item.tip_sadrzaja === 'natjecanje') {
            var p   = item.preview_data || {};
            var fmt = function(d) {
                if (!d) return '–';
                var dt = new Date(d);
                return dt.toLocaleDateString(_aLang.locale);
            };
            previewHtml = '<div style="background:rgba(139,0,255,0.04);border-radius:20px;padding:24px;border:1px solid rgba(139,0,255,0.1);">'
                + '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;">'
                + '<div>' + metaLabel('fa-calendar', _aLang.nat_pocetak) + '<div style="color:var(--black);font-weight:600;">' + fmt(p.datum_pocetka) + '</div></div>'
                + '<div>' + metaLabel('fa-calendar-check', _aLang.nat_zavrsetak) + '<div style="color:var(--black);font-weight:600;">' + fmt(p.datum_zavrsetka) + '</div></div>'
                + '<div>' + metaLabel('fa-user-tie', _aLang.nat_organizator) + '<div style="color:var(--black);font-weight:600;">' + (p.organizator || '–') + '</div></div>'
                + '<div>' + metaLabel('fa-map-marker-alt', _aLang.nat_mjesto) + '<div style="color:var(--black);font-weight:600;">' + (p.mjesto || '–') + '</div></div>'
                + '<div>' + metaLabel('fa-list-ul', _aLang.nat_format) + '<div style="color:var(--black);font-weight:600;">' + (p.format || '–') + '</div></div>'
                + '<div>' + metaLabel('fa-calendar-alt', _aLang.nat_sezona) + '<div style="color:var(--purple);font-weight:700;">' + (p.sezona || '–') + '</div></div>'
                + '</div></div>';

        } else if (item.tip_sadrzaja === 'dokument') {
            if (item.tip === 'pdf') {
                previewHtml = '<div class="arh-pdf-container"><iframe src="' + item.preview_url + '#toolbar=1&view=FitH" class="arh-pdf-viewer"></iframe></div>';
            } else if (item.tip === 'doc' || item.tip === 'docx') {
                previewHtml = '<div class="arh-doc-container"><iframe src="https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(item.url) + '" class="arh-doc-viewer"></iframe></div>';
            } else {
                previewHtml = '<div class="arh-doc-preview">' + getTypeIcon(item.tip_sadrzaja, item.tip)
                    + '<p style="margin:20px 0;">' + _aLang.doc_type + ' ' + (item.tip||_aLang.unknown).toUpperCase() + '</p>'
                    + (item.url ? '<a href="' + item.url + '" target="_blank" class="arh-modal-btn arh-modal-btn-p"><i class="fas fa-download"></i> ' + _aLang.download_doc + '</a>' : '')
                    + '</div>';
            }

        } else if (item.tip_sadrzaja === 'vijest') {
            var slikeHtml = '';
            var sveSlike  = [];

            if (item.slike && item.slike.length) {
                item.slike.forEach(function(s) { if (sveSlike.indexOf(s) === -1) sveSlike.push(s); });
            }
            if (item.preview_data && item.preview_data.featured_image) {
                var fi = item.preview_data.featured_image;
                if (sveSlike.indexOf(fi) === -1) sveSlike.push(fi);
            }
            if (item.featured_image && sveSlike.indexOf(item.featured_image) === -1) {
                sveSlike.push(item.featured_image);
            }

            if (sveSlike.length) {
                slikeHtml = '<div style="margin:16px 0;display:flex;flex-wrap:wrap;gap:12px;justify-content:center;">';
                sveSlike.forEach(function(s) {
                    slikeHtml += '<img src="' + s + '" style="max-width:100%;max-height:280px;border-radius:16px;box-shadow:0 4px 12px rgba(0,0,0,0.1);cursor:pointer;" onclick="window.open(\'' + s + '\',\'_blank\')" onerror="this.style.display=\'none\'">';
                });
                slikeHtml += '</div>';
            }

            previewHtml = '<div class="arh-doc-preview" style="text-align:left;">'
                + slikeHtml
                + '<div style="background:rgba(255,255,255,0.5);padding:20px;border-radius:16px;border:1px solid rgba(139,0,255,0.1);max-height:400px;overflow-y:auto;margin-top:16px;">'
                + (item.preview_data && item.preview_data.content ? item.preview_data.content.replace(/\n/g,'<br>') : _aLang.no_content)
                + '</div></div>';
        }

        var views = (item.tip_sadrzaja==='vijest' && item.preview_data && item.preview_data.views)
            ? '<span><i class="fas fa-eye"></i> ' + item.preview_data.views + ' ' + _aLang.views + '</span>' : '';

        modalBody.innerHTML = '<div class="arh-modal-header">'
            + '<h2 class="arh-modal-title">' + item.naziv + '</h2>'
            + '<div class="arh-modal-meta">'
            + '<span><i class="far fa-calendar-alt"></i> ' + formatDatum(item.datum) + '</span>'
            + '<span><i class="fas fa-tag"></i> ' + (item.kategorija||'–') + '</span>'
            + views
            + '</div></div>'
            + previewHtml
            + (item.url && item.tip_sadrzaja==='dokument'
                ? '<div class="arh-modal-actions"><a href="' + item.url + '" target="_blank" download class="arh-modal-btn arh-modal-btn-p"><i class="fas fa-download"></i> ' + _aLang.download_doc + '</a></div>'
                : '');

        modal.classList.add('active');
    }

    function zatvoriModal() { modal.classList.remove('active'); }

    modalClose.addEventListener('click', zatvoriModal);
    modal.addEventListener('click', function(e) { if (e.target === this) zatvoriModal(); });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('active')) zatvoriModal();
    });

})();
</script>