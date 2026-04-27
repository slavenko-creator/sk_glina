<?php
// info.php

require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';

$js_lang = [
    'loading'          => t('Učitavanje obavijesti...', 'Loading notices...'),
    'error'            => t('Greška', 'Error'),
    'error_connect'    => t('Greška pri povezivanju', 'Connection error'),
    'error_check_net'  => t('Provjerite mrežnu vezu.', 'Check your network connection.'),
    'no_notices'       => t('Trenutno nema obavijesti', 'No notices at the moment'),
    'visit_soon'       => t('Posjetite nas uskoro.', 'Check back soon.'),
    'read_more'        => t('Pročitaj više', 'Read more'),
    'important'        => t('VAŽNA OBAVIJEST', 'IMPORTANT NOTICE'),
    'important_label'  => t('VAŽNO', 'IMPORTANT'),
    'images_label'     => t('Slike', 'Images'),
    'docs_label'       => t('Dokumenti', 'Documents'),
    'download'         => t('Preuzmi dokument', 'Download document'),
    'image_alt'        => t('Slika', 'Image'),
    'other'            => t('Ostalo', 'Other'),
    '1_image'          => t('1 slika', '1 image'),
    'n_images'         => t('slike', 'images'),
    '1_doc'            => t('1 dokument', '1 document'),
    'n_docs'           => t('dokumenta', 'documents'),
    'locale'           => $isEn ? 'en-GB' : 'hr-HR',

    // Filter kategorije
    'filter_label'     => t('Filtriraj po kategoriji:', 'Filter by category:'),
    'cat_all'          => t('Sve', 'All'),
    'cat_admin'        => t('Administrativno', 'Administrative'),
    'cat_natjecanja'   => t('Natjecanja', 'Competitions'),
    'cat_edukacije'    => t('Edukacije', 'Education'),
    'cat_tehnicko'     => t('Tehničko', 'Technical'),
    'cat_medunarodno'  => t('Međunarodno', 'International'),
    'cat_reprezentacija'=> t('Reprezentacija', 'National Team'),
    'cat_servisno'     => t('Servisno', 'Service'),
    'cat_formalno'     => t('Formalno', 'Formal'),
    'cat_ostalo'       => t('Ostalo', 'Other'),

    // Naslovi stranice
    'page_title'       => t('Info - oglasna ploča', 'Info - notice board'),
    'page_sub'         => t('Službene obavijesti, rokovi i informacije streličarskog kluba Glina', 'Official notices, deadlines and information from the Archery Club Glina'),
];
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ==============================================
   WORLD-CLASS CSS - INFO PAGE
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

.info-modul-container { 
    max-width: 1100px; 
    margin: 40px auto; 
    padding: 0 24px; 
}

/* Page Header - Glassmorphism */
.info-modul-container .page-header {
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

.info-modul-container .page-header h1 {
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

.info-modul-container .page-header p {
    font-size: 1rem;
    color: var(--text-gray);
    font-weight: 500;
}

/* Filter Section - Glass */
.info-filter-section {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    padding: 24px 28px;
    margin-bottom: 32px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
}

.info-filter-title {
    font-family: 'Orbitron', monospace;
    font-size: 0.85rem;
    color: var(--purple);
    margin-bottom: 16px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    display: flex;
    align-items: center;
    gap: 8px;
}

.info-filter-title i { 
    color: var(--red);
}

.info-filter-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.info-filter-btn {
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

.info-filter-btn:hover {
    background: rgba(139,0,255,0.08);
    color: var(--purple);
    border-color: var(--purple);
    transform: translateY(-2px);
}

.info-filter-btn.active {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    border-color: transparent;
    box-shadow: 0 4px 12px rgba(139,0,255,0.25);
}

.info-filter-btn i { 
    margin-right: 6px;
}

/* Info Grid */
.info-grid {
    display: flex;
    flex-direction: column;
    gap: 24px;
    margin-top: 8px;
}

/* Info Card - Glass */
.info-card {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    transition: all 0.4s var(--transition-smooth);
    border: 1px solid var(--glass-border);
    cursor: pointer;
    position: relative;
}

.info-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 20px 40px rgba(139,0,255,0.12);
    border-color: var(--purple);
}

.info-card.vazno {
    border-left: 4px solid var(--purple);
    background: linear-gradient(135deg, var(--bg-card), rgba(139,0,255,0.03));
}

.info-card-header {
    padding: 20px 24px;
    border-bottom: 1px solid rgba(139,0,255,0.08);
    background: rgba(139,0,255,0.02);
}

.info-card-title {
    font-family: 'Orbitron', monospace;
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--black);
    margin-bottom: 10px;
    padding-right: 80px;
}

.info-card-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.75rem;
    flex-wrap: wrap;
    gap: 8px;
}

.info-card-date {
    color: var(--text-gray);
    background: rgba(139,0,255,0.06);
    padding: 4px 12px;
    border-radius: 30px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.info-card-date i { 
    color: var(--red);
}

.info-card-category {
    background: linear-gradient(135deg, rgba(139,0,255,0.12), rgba(255,0,0,0.06));
    color: var(--purple);
    padding: 4px 14px;
    border-radius: 30px;
    font-weight: 700;
    font-size: 0.7rem;
    letter-spacing: 0.03em;
}

.info-card-body {
    padding: 20px 24px;
}

.info-card-text {
    color: var(--text-gray);
    line-height: 1.6;
    font-size: 0.9rem;
    margin-bottom: 12px;
}

.info-card-attachments {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 12px;
}

.info-attachment-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 14px;
    background: rgba(139,0,255,0.06);
    border: 1px solid rgba(139,0,255,0.1);
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--purple);
}

.info-attachment-badge i { 
    color: var(--red);
}

.info-card-footer {
    padding: 14px 24px;
    border-top: 1px solid rgba(139,0,255,0.08);
    background: rgba(139,0,255,0.02);
    text-align: right;
}

.info-read-more {
    color: var(--purple);
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s var(--transition-smooth);
}

.info-card:hover .info-read-more {
    color: var(--red);
    gap: 10px;
}

/* Loading & Empty */
.info-loading {
    text-align: center;
    padding: 80px 20px;
    color: var(--text-gray);
}

.info-loading i {
    font-size: 2.5rem;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: block;
    margin-bottom: 16px;
}

.info-empty {
    text-align: center;
    padding: 80px 20px;
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 28px;
    border: 1px solid var(--glass-border);
    color: var(--text-gray);
}

.info-empty i {
    font-size: 3rem;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: block;
    margin-bottom: 16px;
}

.info-empty h3 {
    color: var(--black);
    margin-bottom: 8px;
    font-family: 'Orbitron', monospace;
}

/* Modal - Premium */
.info-modal {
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

.info-modal.active {
    display: flex;
    animation: modalFadeIn 0.3s var(--transition-smooth);
}

@keyframes modalFadeIn {
    from { opacity: 0; transform: scale(0.98); }
    to { opacity: 1; transform: scale(1); }
}

.info-modal-content {
    background: var(--bg-card);
    backdrop-filter: blur(20px);
    border-radius: 32px;
    max-width: 850px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    padding: 36px 40px;
    border: 1px solid var(--glass-border);
    box-shadow: 0 25px 50px rgba(0,0,0,0.2);
}

.info-modal-close {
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

.info-modal-close:hover {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    transform: rotate(90deg);
}

.info-modal-header {
    margin-bottom: 28px;
    padding-bottom: 20px;
    border-bottom: 2px solid var(--purple);
}

.info-modal-badge {
    display: inline-block;
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    padding: 6px 16px;
    border-radius: 30px;
    font-weight: 700;
    font-size: 0.75rem;
    margin-bottom: 14px;
    letter-spacing: 0.05em;
}

.info-modal-title {
    font-family: 'Orbitron', monospace;
    font-size: clamp(1.3rem, 4vw, 1.8rem);
    color: var(--black);
    font-weight: 800;
    padding-right: 40px;
    margin-bottom: 14px;
}

.info-modal-meta {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
}

.info-modal-meta span {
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

.info-modal-meta i { 
    color: var(--red);
}

/* Modal Gallery */
.info-modal-gallery {
    margin-bottom: 24px;
}

.info-modal-gallery h4 {
    color: var(--purple);
    margin-bottom: 14px;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
}

.info-gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 12px;
}

.info-gallery-thumb {
    width: 100%;
    aspect-ratio: 1;
    object-fit: cover;
    border-radius: 16px;
    border: 2px solid rgba(139,0,255,0.15);
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
}

.info-gallery-thumb:hover {
    border-color: var(--purple);
    transform: scale(1.02);
    box-shadow: 0 8px 20px rgba(139,0,255,0.15);
}

/* Modal Attachments */
.info-modal-attachments {
    background: rgba(139,0,255,0.04);
    border-radius: 20px;
    padding: 18px 22px;
    margin-bottom: 24px;
    border: 1px solid rgba(139,0,255,0.1);
}

.info-modal-attachments h4 {
    color: var(--purple);
    margin-bottom: 14px;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
}

.info-modal-attachment {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 18px;
    background: rgba(255,255,255,0.6);
    border: 1px solid rgba(139,0,255,0.15);
    border-radius: 40px;
    text-decoration: none;
    color: var(--text-dark);
    margin-right: 8px;
    margin-bottom: 8px;
    font-size: 0.8rem;
    font-weight: 500;
    transition: all 0.3s var(--transition-smooth);
}

.info-modal-attachment:hover {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    transform: translateY(-2px);
    border-color: transparent;
}

.info-modal-attachment i { 
    color: var(--red);
}

.info-modal-attachment:hover i { 
    color: var(--white);
}

/* Modal Body */
.info-modal-body {
    font-size: 0.95rem;
    line-height: 1.8;
    color: var(--text-dark);
}

.info-modal-body p {
    margin-bottom: 16px;
}

/* Lightbox */
.info-lightbox {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.97);
    backdrop-filter: blur(20px);
    z-index: 20000;
    justify-content: center;
    align-items: center;
    padding: 24px;
}

.info-lightbox.active {
    display: flex;
    flex-direction: column;
    animation: lightboxFadeIn 0.3s var(--transition-smooth);
}

@keyframes lightboxFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.info-lightbox img {
    max-width: 90vw;
    max-height: 80vh;
    object-fit: contain;
    border-radius: 12px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
}

.info-lightbox-nav {
    display: flex;
    align-items: center;
    gap: 24px;
    margin-top: 20px;
}

.info-lightbox-btn {
    background: rgba(255,255,255,0.1);
    border: none;
    color: white;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s var(--transition-smooth);
}

.info-lightbox-btn:hover {
    background: linear-gradient(135deg, var(--purple), var(--red));
    transform: scale(1.1);
}

.info-lightbox-counter {
    color: rgba(255,255,255,0.8);
    font-size: 0.9rem;
    font-weight: 500;
}

.info-lightbox-close {
    position: absolute;
    top: 24px;
    right: 28px;
    background: rgba(255,255,255,0.1);
    border: none;
    color: white;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s var(--transition-smooth);
}

.info-lightbox-close:hover {
    background: linear-gradient(135deg, var(--purple), var(--red));
    transform: rotate(90deg);
}

/* Selection */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive */
@media (max-width: 768px) {
    .info-modul-container { 
        padding: 0 16px; 
        margin: 24px auto;
    }
    .info-modul-container .page-header { 
        padding: 28px 20px; 
        margin-bottom: 28px;
    }
    .info-modul-container .page-header h1 { 
        font-size: 1.6rem; 
    }
    .info-filter-section {
        padding: 18px 20px;
    }
    .info-filter-buttons {
        justify-content: center;
    }
    .info-modal-content { 
        padding: 24px 20px; 
    }
    .info-modal-title { 
        font-size: 1.3rem; 
    }
    .info-gallery-grid { 
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); 
    }
}

@media (max-width: 480px) {
    .info-modul-container .page-header h1 { 
        font-size: 1.4rem; 
    }
    .info-card-title {
        font-size: 1rem;
        padding-right: 0;
    }
    .info-card-meta {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<div class="info-modul-container">
    <div class="page-header">
        <h1><?= t('Info - oglasna ploča', 'Info - notice board') ?></h1>
        <p><?= t('Službene obavijesti, rokovi i informacije streličarskog kluba Glina', 'Official notices, deadlines and information from the Archery Club Glina') ?></p>
    </div>

    <div class="info-filter-section">
        <div class="info-filter-title"><i class="fas fa-filter"></i> <?= t('Filtriraj po kategoriji:', 'Filter by category:') ?></div>
        <div class="info-filter-buttons" id="info-filterButtons">
            <button class="info-filter-btn active" data-category="all"><i class="fas fa-globe"></i> <?= t('Sve', 'All') ?></button>
            <button class="info-filter-btn" data-category="administrativno"><i class="fas fa-file-signature"></i> <?= t('Administrativno', 'Administrative') ?></button>
            <button class="info-filter-btn" data-category="natjecanja"><i class="fas fa-trophy"></i> <?= t('Natjecanja', 'Competitions') ?></button>
            <button class="info-filter-btn" data-category="edukacije"><i class="fas fa-chalkboard-user"></i> <?= t('Edukacije', 'Education') ?></button>
            <button class="info-filter-btn" data-category="tehnicko"><i class="fas fa-cog"></i> <?= t('Tehničko', 'Technical') ?></button>
            <button class="info-filter-btn" data-category="medunarodno"><i class="fas fa-globe-europe"></i> <?= t('Međunarodno', 'International') ?></button>
            <button class="info-filter-btn" data-category="reprezentacija"><i class="fas fa-flag"></i> <?= t('Reprezentacija', 'National Team') ?></button>
            <button class="info-filter-btn" data-category="servisno"><i class="fas fa-wrench"></i> <?= t('Servisno', 'Service') ?></button>
            <button class="info-filter-btn" data-category="formalno"><i class="fas fa-gavel"></i> <?= t('Formalno', 'Formal') ?></button>
            <button class="info-filter-btn" data-category="ostalo"><i class="fas fa-ellipsis-h"></i> <?= t('Ostalo', 'Other') ?></button>
        </div>
    </div>

    <div id="info-grid" class="info-grid">
        <div class="info-loading">
            <i class="fas fa-circle-notch fa-spin"></i>
            <p id="info-loading-text"><?= t('Učitavanje obavijesti...', 'Loading notices...') ?></p>
        </div>
    </div>
</div>

<!-- MODAL -->
<div id="info-modal" class="info-modal">
    <div class="info-modal-content">
        <button class="info-modal-close" id="info-modalClose"><i class="fas fa-times"></i></button>
        <div id="info-modalContent"></div>
    </div>
</div>

<!-- LIGHTBOX -->
<div id="info-lightbox" class="info-lightbox">
    <button class="info-lightbox-close" id="info-lightboxClose"><i class="fas fa-times"></i></button>
    <img id="info-lightboxImg" src="" alt="">
    <div class="info-lightbox-nav">
        <button class="info-lightbox-btn" id="info-lightboxPrev"><i class="fas fa-chevron-left"></i></button>
        <span class="info-lightbox-counter" id="info-lightboxCounter">1 / 1</span>
        <button class="info-lightbox-btn" id="info-lightboxNext"><i class="fas fa-chevron-right"></i></button>
    </div>
</div>

<script>
var _iLang = <?= json_encode($js_lang) ?>;

(function() {
    function getEl(id) { return document.getElementById(id); }

    var grid         = getEl('info-grid');
    var modal        = getEl('info-modal');
    var modalClose   = getEl('info-modalClose');
    var modalBody    = getEl('info-modalContent');
    var filterWrap   = getEl('info-filterButtons');
    var lightbox     = getEl('info-lightbox');
    var lightboxImg  = getEl('info-lightboxImg');
    var lightboxPrev = getEl('info-lightboxPrev');
    var lightboxNext = getEl('info-lightboxNext');
    var lightboxClose= getEl('info-lightboxClose');
    var lightboxCounter = getEl('info-lightboxCounter');

    var sveObavijesti = [];
    var lightboxSlike = [];
    var lightboxIdx   = 0;

    function normaliziraSlike(o) {
        if (o.slike && Array.isArray(o.slike) && o.slike.length > 0) return o.slike;
        if (o.slika) {
            try { var p = JSON.parse(o.slika); if (Array.isArray(p)) return p; } catch(e) {}
            return [{ path: o.slika, naziv: _iLang.image_alt }];
        }
        return [];
    }

    function normaliziraDokumente(o) {
        if (o.dokumenti && Array.isArray(o.dokumenti) && o.dokumenti.length > 0) return o.dokumenti;
        if (o.dokument) {
            try { var p = JSON.parse(o.dokument); if (Array.isArray(p)) return p; } catch(e) {}
            return [{ path: o.dokument, naziv: o.dokument_naziv || _iLang.download }];
        }
        return [];
    }

    function getFileIcon(filename) {
        if (!filename) return 'fa-file';
        var ext = filename.split('.').pop().toLowerCase();
        if (ext === 'pdf') return 'fa-file-pdf';
        if (['doc','docx'].indexOf(ext) !== -1) return 'fa-file-word';
        if (['xls','xlsx'].indexOf(ext) !== -1) return 'fa-file-excel';
        if (['jpg','jpeg','png','gif','webp'].indexOf(ext) !== -1) return 'fa-file-image';
        return 'fa-file';
    }

    function prevediKategoriju(kat) {
        var mapa = {
            'administrativno': _iLang.cat_admin,
            'natjecanja':      _iLang.cat_natjecanja,
            'edukacije':       _iLang.cat_edukacije,
            'tehnicko':        _iLang.cat_tehnicko,
            'medunarodno':     _iLang.cat_medunarodno,
            'reprezentacija':  _iLang.cat_reprezentacija,
            'servisno':        _iLang.cat_servisno,
            'formalno':        _iLang.cat_formalno,
            'ostalo':          _iLang.cat_ostalo,
        };
        return mapa[kat] || (kat ? kat.charAt(0).toUpperCase() + kat.slice(1) : _iLang.other);
    }

    // ── DOHVAT ──────────────────────────────────
    fetch('api/info.php')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.status === 'success') {
                sveObavijesti = data.data.sort(function(a, b) {
                    return new Date(b.created_at) - new Date(a.created_at);
                });
                prikaziFiltere(sveObavijesti);
                prikaziGrid(sveObavijesti);
            } else {
                grid.innerHTML = '<div class="info-empty"><i class="fas fa-exclamation-triangle"></i><h3>' + _iLang.error + '</h3><p>' + (data.error || '') + '</p></div>';
            }
        })
        .catch(function(e) {
            console.error('Info fetch greška:', e);
            grid.innerHTML = '<div class="info-empty"><i class="fas fa-exclamation-triangle"></i><h3>' + _iLang.error_connect + '</h3><p>' + _iLang.error_check_net + '</p></div>';
        });

    // ── FILTERI ──────────────────────────────────
    function prikaziFiltere(obavijesti) {
        var postojeceKat = {};
        obavijesti.forEach(function(o) { if (o.kategorija) postojeceKat[o.kategorija] = true; });
        filterWrap.querySelectorAll('.info-filter-btn').forEach(function(btn) {
            var kat = btn.dataset.category;
            if (kat === 'all') return;
            btn.style.display = postojeceKat[kat] ? '' : 'none';
        });
    }

    // ── PRIKAZ KARTICA ────────────────────────────
    function prikaziGrid(obavijesti) {
        if (!obavijesti || obavijesti.length === 0) {
            grid.innerHTML = '<div class="info-empty"><i class="fas fa-bullhorn"></i><h3>' + _iLang.no_notices + '</h3><p>' + _iLang.visit_soon + '</p></div>';
            return;
        }

        var html = '';
        obavijesti.forEach(function(o) {
            var datum       = new Date(o.created_at).toLocaleDateString(_iLang.locale);
            var vaznoClass  = o.vazno ? 'vazno' : '';
            var kategorija  = prevediKategoriju(o.kategorija);
            var kratkiTekst = o.tekst.length > 180 ? o.tekst.substring(0, 180) + '...' : o.tekst;

            var slike     = normaliziraSlike(o);
            var dokumenti = normaliziraDokumente(o);

            var vaznoTag = o.vazno
                ? '<div style="position:absolute;top:14px;right:18px;background:linear-gradient(135deg, var(--purple), var(--red));color:white;padding:4px 12px;border-radius:30px;font-size:0.7rem;font-weight:700;letter-spacing:0.05em;"><i class="fas fa-exclamation-triangle"></i> ' + _iLang.important_label + '</div>'
                : '';

            var prilozi = '';
            if (slike.length > 0) {
                var slikeLabel = slike.length === 1 ? _iLang['1_image'] : slike.length + ' ' + _iLang.n_images;
                prilozi += '<span class="info-attachment-badge"><i class="fas fa-images"></i> ' + slikeLabel + '</span>';
            }
            if (dokumenti.length > 0) {
                var docsLabel = dokumenti.length === 1 ? _iLang['1_doc'] : dokumenti.length + ' ' + _iLang.n_docs;
                prilozi += '<span class="info-attachment-badge"><i class="fas fa-paperclip"></i> ' + docsLabel + '</span>';
            }

            html += '<div class="info-card ' + vaznoClass + '" data-id="' + o.id + '">'
                + vaznoTag
                + '<div class="info-card-header">'
                + '<div class="info-card-title">' + o.naslov + '</div>'
                + '<div class="info-card-meta">'
                + '<span class="info-card-date"><i class="far fa-calendar-alt"></i> ' + datum + '</span>'
                + '<span class="info-card-category"><i class="fas fa-tag"></i> ' + kategorija + '</span>'
                + '</div></div>'
                + '<div class="info-card-body">'
                + '<div class="info-card-text">' + kratkiTekst + '</div>'
                + (prilozi ? '<div class="info-card-attachments">' + prilozi + '</div>' : '')
                + '</div>'
                + '<div class="info-card-footer"><span class="info-read-more">' + _iLang.read_more + ' <i class="fas fa-arrow-right"></i></span></div>'
                + '</div>';
        });

        grid.innerHTML = html;
        grid.querySelectorAll('.info-card').forEach(function(k) {
            k.addEventListener('click', function() {
                var id = this.dataset.id;
                var o  = sveObavijesti.find(function(x) { return x.id == id; });
                if (o) otvoriModal(o);
            });
        });
    }

    // ── MODAL ────────────────────────────────────
    function otvoriModal(o) {
        var datum      = new Date(o.created_at).toLocaleDateString(_iLang.locale);
        var kategorija = prevediKategoriju(o.kategorija);
        var vaznoBadge = o.vazno
            ? '<div class="info-modal-badge"><i class="fas fa-exclamation-triangle"></i> ' + _iLang.important + '</div>'
            : '';

        var slike     = normaliziraSlike(o);
        var dokumenti = normaliziraDokumente(o);

        var galerijaHtml = '';
        if (slike.length > 0) {
            galerijaHtml = '<div class="info-modal-gallery"><h4><i class="fas fa-images"></i> ' + _iLang.images_label + ' (' + slike.length + '):</h4><div class="info-gallery-grid">';
            slike.forEach(function(s, idx) {
                galerijaHtml += '<img src="' + s.path + '" class="info-gallery-thumb" '
                    + 'alt="' + (s.naziv || _iLang.image_alt) + '" '
                    + 'onclick="infoOtvoriLightbox(' + idx + ', \'' + o.id + '\')" '
                    + 'title="' + (s.naziv || _iLang.image_alt) + '">';
            });
            galerijaHtml += '</div></div>';
        }

        var dokumentiHtml = '';
        if (dokumenti.length > 0) {
            dokumentiHtml = '<div class="info-modal-attachments"><h4><i class="fas fa-paperclip"></i> ' + _iLang.docs_label + ' (' + dokumenti.length + '):</h4>';
            dokumenti.forEach(function(d) {
                var naziv = d.naziv || _iLang.download;
                var icon  = getFileIcon(naziv);
                dokumentiHtml += '<a href="' + d.path + '" target="_blank" class="info-modal-attachment" onclick="event.stopPropagation()">'
                    + '<i class="fas ' + icon + '"></i> ' + naziv + '</a>';
            });
            dokumentiHtml += '</div>';
        }

        modalBody.innerHTML = '<div class="info-modal-header">'
            + vaznoBadge
            + '<h2 class="info-modal-title">' + o.naslov + '</h2>'
            + '<div class="info-modal-meta">'
            + '<span><i class="far fa-calendar-alt"></i> ' + datum + '</span>'
            + '<span><i class="fas fa-tag"></i> ' + kategorija + '</span>'
            + '</div></div>'
            + galerijaHtml
            + dokumentiHtml
            + '<div class="info-modal-body">' + o.tekst.replace(/\n/g, '<br>') + '</div>';

        window._infoLightboxSlike = slike;
        modal.classList.add('active');
    }

    // ── LIGHTBOX ─────────────────────────────────
    window.infoOtvoriLightbox = function(idx) {
        var slike = window._infoLightboxSlike || [];
        if (!slike.length) return;
        lightboxSlike = slike;
        lightboxIdx   = idx;
        prikaziLightboxSliku();
        lightbox.classList.add('active');
    };

    function prikaziLightboxSliku() {
        if (!lightboxSlike.length) return;
        lightboxImg.src = lightboxSlike[lightboxIdx].path;
        lightboxCounter.textContent = (lightboxIdx + 1) + ' / ' + lightboxSlike.length;
        lightboxPrev.style.visibility = lightboxIdx > 0 ? 'visible' : 'hidden';
        lightboxNext.style.visibility = lightboxIdx < lightboxSlike.length - 1 ? 'visible' : 'hidden';
    }

    lightboxPrev.addEventListener('click', function(e) {
        e.stopPropagation();
        if (lightboxIdx > 0) { lightboxIdx--; prikaziLightboxSliku(); }
    });
    lightboxNext.addEventListener('click', function(e) {
        e.stopPropagation();
        if (lightboxIdx < lightboxSlike.length - 1) { lightboxIdx++; prikaziLightboxSliku(); }
    });
    lightboxClose.addEventListener('click', function() { lightbox.classList.remove('active'); });
    lightbox.addEventListener('click', function(e) { if (e.target === this) lightbox.classList.remove('active'); });

    // ── ZATVARANJE MODALA ─────────────────────────
    function zatvoriModal() {
        modal.classList.remove('active');
        lightbox.classList.remove('active');
    }

    modalClose.addEventListener('click', zatvoriModal);
    modal.addEventListener('click', function(e) { if (e.target === this) zatvoriModal(); });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (lightbox.classList.contains('active')) lightbox.classList.remove('active');
            else zatvoriModal();
        }
        if (lightbox.classList.contains('active')) {
            if (e.key === 'ArrowLeft' && lightboxIdx > 0) { lightboxIdx--; prikaziLightboxSliku(); }
            if (e.key === 'ArrowRight' && lightboxIdx < lightboxSlike.length - 1) { lightboxIdx++; prikaziLightboxSliku(); }
        }
    });

    // ── FILTERI KLIK ─────────────────────────────
    filterWrap.querySelectorAll('.info-filter-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            filterWrap.querySelectorAll('.info-filter-btn').forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');
            var kat = this.dataset.category;
            prikaziGrid(kat === 'all' ? sveObavijesti : sveObavijesti.filter(function(o) { return o.kategorija === kat; }));
        });
    });

})();
</script>