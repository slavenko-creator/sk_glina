<?php
// dokumenti.php

require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';

$js_lang = [
    'loading'          => t('Učitavanje dokumenata...', 'Loading documents...'),
    'error_load'       => t('Greška pri učitavanju', 'Error loading'),
    'error_connect'    => t('Greška pri povezivanju', 'Connection error'),
    'error_check_net'  => t('Provjerite mrežnu vezu.', 'Check your network connection.'),
    'no_docs'          => t('Trenutno nema dokumenata', 'No documents at the moment'),
    'visit_soon'       => t('Posjetite nas uskoro.', 'Check back soon.'),
    'unknown'          => t('Nepoznato', 'Unknown'),
    'all_cats'         => t('Sve kategorije', 'All categories'),
    'filter_label'     => t('Filtriraj po kategoriji:', 'Filter by category:'),
    'other'            => t('Ostalo', 'Other'),
    'preview'          => t('Pregled', 'Preview'),
    'download'         => t('Preuzmi', 'Download'),
    'download_doc'     => t('Preuzmi dokument', 'Download document'),
    'close'            => t('Zatvori', 'Close'),
    'doc_type_hint'    => t('dokument – klikni na gumb za preuzimanje', 'document – click the button to download'),
    'download_hint'    => t('Klikom na "Preuzmi dokument" započinje preuzimanje', 'Clicking "Download document" will start the download'),
    'locale'           => $isEn ? 'en-GB' : 'hr-HR',

    // Nazivi kategorija
    'cat_pravilnici'   => t('Pravilnici', 'Rulebooks'),
    'cat_obrasci'      => t('Obrasci', 'Forms'),
    'cat_odluke'       => t('Odluke', 'Decisions'),
    'cat_financije'    => t('Financije', 'Finance'),
    'cat_opci_akti'    => t('Opći akti', 'General acts'),
    'cat_ostalo'       => t('Ostalo', 'Other'),

    // Naslovi
    'page_title'       => t('Dokumenti', 'Documents'),
    'page_sub'         => t('Pravilnici, obrasci, odluke i akti streličarskog kluba Glina', 'Rulebooks, forms, decisions and acts of the Archery Club Glina'),
];
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ==============================================
   WORLD-CLASS CSS - DOKUMENTI PAGE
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

.dok-wrap {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 24px;
}

/* Page Header - Glassmorphism */
.dok-wrap .page-header {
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

.dok-wrap .page-header h1 {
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

.dok-wrap .page-header p {
    font-size: 1rem;
    color: var(--text-gray);
    font-weight: 500;
}

/* Filter Section - Glass */
.dok-filter-section {
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    padding: 22px 28px;
    margin-bottom: 32px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
}

.dok-filter-title {
    font-family: 'Orbitron', monospace;
    font-size: 0.8rem;
    color: var(--purple);
    margin-bottom: 14px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    display: flex;
    align-items: center;
    gap: 8px;
}

.dok-filter-title i {
    color: var(--red);
}

.dok-filter-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.dok-filter-btn {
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

.dok-filter-btn:hover {
    background: rgba(139,0,255,0.08);
    color: var(--purple);
    border-color: var(--purple);
    transform: translateY(-2px);
}

.dok-filter-btn.active {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    border-color: transparent;
    box-shadow: 0 4px 12px rgba(139,0,255,0.25);
}

.dok-filter-btn i {
    margin-right: 6px;
}

/* Kategorija Section */
.dok-kategorija {
    margin-bottom: 48px;
}

.dok-kategorija-title {
    font-family: 'Orbitron', monospace;
    font-size: 1.3rem;
    color: var(--black);
    font-weight: 700;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 3px solid var(--purple);
    display: flex;
    align-items: center;
    gap: 10px;
    position: relative;
}

.dok-kategorija-title::after {
    content: '';
    position: absolute;
    bottom: -3px;
    left: 0;
    width: 80px;
    height: 3px;
    background: linear-gradient(90deg, var(--red), var(--yellow));
}

.dok-kategorija-title i {
    color: var(--purple);
}

/* Document Card - Glass */
.dok-card {
    background: var(--bg-card);
    backdrop-filter: blur(8px);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: var(--glass-shadow);
    transition: all 0.4s var(--transition-smooth);
    border: 1px solid var(--glass-border);
    margin-bottom: 16px;
}

.dok-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 20px 35px rgba(139,0,255,0.1);
    border-color: var(--purple);
}

.dok-card-header {
    padding: 18px 24px;
    background: rgba(139,0,255,0.03);
    border-bottom: 1px solid rgba(139,0,255,0.08);
    cursor: pointer;
    transition: background 0.3s var(--transition-smooth);
}

.dok-card-header:hover {
    background: rgba(139,0,255,0.06);
}

.dok-card-title {
    font-size: 1rem;
    font-weight: 700;
    color: var(--black);
    margin-bottom: 10px;
    transition: color 0.2s;
}

.dok-card-header:hover .dok-card-title {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.dok-card-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.dok-card-date {
    color: var(--text-gray);
    background: rgba(139,0,255,0.06);
    padding: 4px 12px;
    border-radius: 30px;
    font-size: 0.7rem;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.dok-card-date i {
    color: var(--red);
}

.dok-card-cat {
    background: linear-gradient(135deg, rgba(139,0,255,0.12), rgba(255,0,0,0.06));
    color: var(--purple);
    padding: 4px 14px;
    border-radius: 30px;
    font-weight: 700;
    font-size: 0.7rem;
    letter-spacing: 0.03em;
}

.dok-card-body {
    padding: 14px 24px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 12px;
}

.dok-card-body:hover {
    background: rgba(139,0,255,0.02);
}

.dok-type-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 14px;
    background: rgba(139,0,255,0.06);
    border-radius: 30px;
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--purple);
    border: 1px solid rgba(139,0,255,0.1);
}

.dok-type-badge i {
    font-size: 0.8rem;
}

.dok-card-footer {
    padding: 14px 24px;
    border-top: 1px solid rgba(139,0,255,0.08);
    background: rgba(139,0,255,0.02);
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.dok-btn-view {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 20px;
    border-radius: 40px;
    font-weight: 700;
    font-size: 0.75rem;
    letter-spacing: 0.05em;
    transition: all 0.3s var(--transition-smooth);
    border: none;
    cursor: pointer;
    background: rgba(139,0,255,0.1);
    color: var(--purple);
}

.dok-btn-view:hover {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    transform: translateY(-2px);
}

.dok-btn-dl {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 20px;
    border-radius: 40px;
    font-weight: 700;
    font-size: 0.75rem;
    letter-spacing: 0.05em;
    transition: all 0.3s var(--transition-smooth);
    text-decoration: none;
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

.dok-btn-dl:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(139,0,255,0.3);
    gap: 10px;
}

/* Loading & Empty */
.dok-loading {
    text-align: center;
    padding: 80px 20px;
    color: var(--text-gray);
}

.dok-loading i {
    font-size: 2.5rem;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: block;
    margin-bottom: 16px;
}

.dok-empty {
    text-align: center;
    padding: 80px 20px;
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 28px;
    border: 1px solid var(--glass-border);
    color: var(--text-gray);
}

.dok-empty i {
    font-size: 3rem;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: block;
    margin-bottom: 16px;
}

.dok-empty h3 {
    color: var(--black);
    margin-bottom: 8px;
    font-family: 'Orbitron', monospace;
}

/* Modal - Premium */
.dok-modal {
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

.dok-modal.active {
    display: flex;
    animation: modalFadeIn 0.3s var(--transition-smooth);
}

@keyframes modalFadeIn {
    from { opacity: 0; transform: scale(0.98); }
    to { opacity: 1; transform: scale(1); }
}

.dok-modal-content {
    background: var(--bg-card);
    backdrop-filter: blur(20px);
    border-radius: 32px;
    max-width: 800px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    padding: 36px 40px;
    border: 1px solid var(--glass-border);
    box-shadow: 0 25px 50px rgba(0,0,0,0.2);
}

.dok-modal-close {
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

.dok-modal-close:hover {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    transform: rotate(90deg);
}

.dok-modal-header {
    margin-bottom: 24px;
    padding-bottom: 18px;
    border-bottom: 2px solid var(--purple);
}

.dok-modal-title {
    font-family: 'Orbitron', monospace;
    font-size: clamp(1.2rem, 4vw, 1.6rem);
    color: var(--black);
    font-weight: 800;
    padding-right: 40px;
    margin-bottom: 12px;
}

.dok-modal-meta {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.dok-modal-meta span {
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

.dok-modal-meta i {
    color: var(--red);
}

.dok-modal-preview {
    background: rgba(139,0,255,0.04);
    border-radius: 24px;
    padding: 40px 30px;
    margin: 24px 0;
    text-align: center;
    border: 2px dashed rgba(139,0,255,0.2);
    min-height: 220px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 14px;
}

.dok-modal-preview i {
    font-size: 4rem;
}

.dok-modal-preview .dok-filename {
    font-size: 1rem;
    color: var(--black);
    font-weight: 700;
    font-family: 'Orbitron', monospace;
}

.dok-modal-preview p {
    color: var(--text-gray);
    font-size: 0.85rem;
    margin: 0;
}

.dok-modal-actions {
    display: flex;
    gap: 16px;
    justify-content: center;
    margin-top: 24px;
    flex-wrap: wrap;
}

.dok-modal-btn {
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

.dok-modal-btn-p {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

.dok-modal-btn-p:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(139,0,255,0.3);
    gap: 14px;
}

.dok-modal-btn-s {
    background: rgba(139,0,255,0.08);
    color: var(--purple);
    border: 1px solid rgba(139,0,255,0.15);
}

.dok-modal-btn-s:hover {
    background: rgba(139,0,255,0.15);
    transform: translateY(-2px);
}

.dok-modal-footer {
    margin-top: 20px;
    text-align: center;
    color: var(--text-gray);
    font-size: 0.75rem;
}

/* Selection */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive */
@media (max-width: 768px) {
    .dok-wrap {
        padding: 0 16px;
        margin: 24px auto;
    }
    .dok-wrap .page-header {
        padding: 28px 20px;
        margin-bottom: 28px;
    }
    .dok-wrap .page-header h1 {
        font-size: 1.6rem;
    }
    .dok-filter-section {
        padding: 18px 20px;
    }
    .dok-filter-buttons {
        justify-content: center;
    }
    .dok-kategorija-title {
        font-size: 1.1rem;
    }
    .dok-modal-content {
        padding: 24px 20px;
    }
    .dok-modal-title {
        font-size: 1.2rem;
    }
    .dok-modal-actions {
        flex-direction: column;
    }
    .dok-modal-btn {
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .dok-wrap .page-header h1 {
        font-size: 1.4rem;
    }
    .dok-card-title {
        font-size: 0.9rem;
    }
    .dok-card-meta {
        flex-direction: column;
        align-items: flex-start;
    }
    .dok-card-footer {
        flex-direction: column;
    }
    .dok-btn-view, .dok-btn-dl {
        justify-content: center;
    }
}
</style>

<!-- MODAL -->
<div id="dok-modal" class="dok-modal">
    <div class="dok-modal-content">
        <span class="dok-modal-close" id="dok-modalClose"><i class="fas fa-times"></i></span>
        <div id="dok-modalContent"></div>
    </div>
</div>

<!-- MODUL -->
<div class="dok-wrap">
    <div class="page-header">
        <h1><?= t('Dokumenti', 'Documents') ?></h1>
        <p><?= t('Pravilnici, obrasci, odluke i akti streličarskog kluba Glina', 'Rulebooks, forms, decisions and acts of the Archery Club Glina') ?></p>
    </div>

    <div class="dok-filter-section">
        <div class="dok-filter-title"><i class="fas fa-filter"></i> <?= t('Filtriraj po kategoriji:', 'Filter by category:') ?></div>
        <div class="dok-filter-buttons" id="dok-filterButtons">
            <button class="dok-filter-btn active" data-category="all">
                <i class="fas fa-globe"></i> <?= t('Sve kategorije', 'All categories') ?>
            </button>
        </div>
    </div>

    <div id="dok-grid" class="dok-grid">
        <div class="dok-loading">
            <i class="fas fa-circle-notch fa-spin"></i>
            <p><?= t('Učitavanje dokumenata...', 'Loading documents...') ?></p>
        </div>
    </div>
</div>

<script>
var _dLang = <?= json_encode($js_lang) ?>;

(function() {
    function getEl(id) { return document.getElementById(id); }

    var grid       = getEl('dok-grid');
    var filterWrap = getEl('dok-filterButtons');
    var modal      = getEl('dok-modal');
    var modalClose = getEl('dok-modalClose');
    var modalBody  = getEl('dok-modalContent');

    if (!grid || !filterWrap || !modal || !modalClose || !modalBody) {
        console.error('Dokumenti modul: elementi nisu pronađeni u DOM-u');
        return;
    }

    var sviDokumenti = [];

    function getFileIcon(tip) {
        tip = tip ? tip.toLowerCase() : '';
        if (tip === 'pdf') return 'fa-file-pdf';
        if (tip === 'doc' || tip === 'docx') return 'fa-file-word';
        return 'fa-file';
    }

    function getFileClass(tip) {
        tip = tip ? tip.toLowerCase() : '';
        if (tip === 'pdf') return 'pdf';
        if (tip === 'doc' || tip === 'docx') return 'doc';
        return '';
    }

    function getKatIcon(key) {
        var icons = {
            'pravilnici': 'fa-gavel',
            'obrasci':    'fa-file-signature',
            'odluke':     'fa-check-circle',
            'financije':  'fa-coins',
            'opci_akti':  'fa-file-contract',
            'ostalo':     'fa-archive'
        };
        return icons[key] || 'fa-folder';
    }

    function prevediKategoriju(key, naziv) {
        var mapa = {
            'pravilnici': _dLang.cat_pravilnici,
            'obrasci':    _dLang.cat_obrasci,
            'odluke':     _dLang.cat_odluke,
            'financije':  _dLang.cat_financije,
            'opci_akti':  _dLang.cat_opci_akti,
            'ostalo':     _dLang.cat_ostalo,
        };
        return mapa[key] || naziv || _dLang.other;
    }

    function formatDatum(datum) {
        if (!datum) return _dLang.unknown;
        var d = new Date(datum);
        if (_dLang.locale === 'en-GB') {
            return d.toLocaleDateString('en-GB');
        }
        return d.getDate().toString().padStart(2,'0') + '.'
            + (d.getMonth()+1).toString().padStart(2,'0') + '.'
            + d.getFullYear() + '.';
    }

    // ── DOHVAT ──────────────────────────────────
    fetch('https://manager.archery.hr/api/dokumenti.php')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.status === 'success') {
                sviDokumenti = data.data;

                sviDokumenti.forEach(function(d) {
                    if (!d.kategorija || !d.kategorija_naziv) {
                        d.kategorija = 'ostalo';
                        d.kategorija_naziv = _dLang.other;
                    }
                });

                prikaziFiltere(sviDokumenti);
                prikaziDokumente(sviDokumenti);

                filterWrap.addEventListener('click', function(e) {
                    var btn = e.target.closest('.dok-filter-btn');
                    if (!btn) return;
                    filterWrap.querySelectorAll('.dok-filter-btn').forEach(function(b) { b.classList.remove('active'); });
                    btn.classList.add('active');
                    var kat = btn.dataset.category;
                    prikaziDokumente(kat === 'all' ? sviDokumenti : sviDokumenti.filter(function(d) { return d.kategorija === kat; }));
                });

            } else {
                grid.innerHTML = '<div class="dok-empty"><i class="fas fa-exclamation-triangle"></i><h3>' + _dLang.error_load + '</h3><p>' + (data.message || '') + '</p></div>';
            }
        })
        .catch(function(e) {
            console.error('Dokumenti fetch greška:', e);
            grid.innerHTML = '<div class="dok-empty"><i class="fas fa-exclamation-triangle"></i><h3>' + _dLang.error_connect + '</h3><p>' + _dLang.error_check_net + '</p></div>';
        });

    // ── FILTERI ──────────────────────────────────
    function prikaziFiltere(dokumenti) {
        var katMap = {};
        dokumenti.forEach(function(d) {
            if (!katMap[d.kategorija]) katMap[d.kategorija] = d.kategorija_naziv;
        });

        var kategorije = Object.keys(katMap).map(function(k) {
            return { key: k, naziv: prevediKategoriju(k, katMap[k]) };
        }).sort(function(a,b) { return a.naziv.localeCompare(b.naziv); });

        var html = '<button class="dok-filter-btn active" data-category="all"><i class="fas fa-globe"></i> ' + _dLang.all_cats + '</button>';
        kategorije.forEach(function(k) {
            html += '<button class="dok-filter-btn" data-category="' + k.key + '"><i class="fas ' + getKatIcon(k.key) + '"></i> ' + k.naziv + '</button>';
        });
        filterWrap.innerHTML = html;
    }

    // ── PRIKAZ DOKUMENATA ─────────────────────────
    function prikaziDokumente(dokumenti) {
        if (!dokumenti || dokumenti.length === 0) {
            grid.innerHTML = '<div class="dok-empty"><i class="fas fa-file-alt"></i><h3>' + _dLang.no_docs + '</h3><p>' + _dLang.visit_soon + '</p></div>';
            return;
        }

        var poKat = {};
        dokumenti.forEach(function(doc) {
            if (!poKat[doc.kategorija]) poKat[doc.kategorija] = { naziv: prevediKategoriju(doc.kategorija, doc.kategorija_naziv), dokumenti: [] };
            poKat[doc.kategorija].dokumenti.push(doc);
        });

        var sortiraneKat = Object.keys(poKat).sort(function(a,b) {
            return poKat[a].naziv.localeCompare(poKat[b].naziv);
        });

        var html = '';
        sortiraneKat.forEach(function(katKey) {
            var kat = poKat[katKey];
            kat.dokumenti.sort(function(a,b) { return new Date(b.datum) - new Date(a.datum); });

            html += '<div class="dok-kategorija">'
                + '<h2 class="dok-kategorija-title"><i class="fas ' + getKatIcon(katKey) + '"></i> ' + kat.naziv + '</h2>';

            kat.dokumenti.forEach(function(doc) {
                var icon   = getFileIcon(doc.tip);
                var klass  = getFileClass(doc.tip);
                var tipTxt = doc.tip ? doc.tip.toUpperCase() : _dLang.unknown;
                var katNaziv = prevediKategoriju(doc.kategorija, doc.kategorija_naziv);

                html += '<div class="dok-card" data-id="' + doc.id + '">'
                    + '<div class="dok-card-header dok-open-preview">'
                    + '<div class="dok-card-title">' + doc.naziv + '</div>'
                    + '<div class="dok-card-meta">'
                    + '<span class="dok-card-date"><i class="far fa-calendar-alt"></i> ' + formatDatum(doc.datum) + '</span>'
                    + '<span class="dok-card-cat"><i class="fas fa-tag"></i> ' + katNaziv + '</span>'
                    + '</div></div>'
                    + '<div class="dok-card-body dok-open-preview">'
                    + '<span class="dok-type-badge ' + klass + '"><i class="fas ' + icon + '"></i> ' + tipTxt + '</span>'
                    + '</div>'
                    + '<div class="dok-card-footer">'
                    + '<button class="dok-btn-view dok-open-preview"><i class="fas fa-eye"></i> ' + _dLang.preview + '</button>'
                    + '<a href="https://manager.archery.hr' + doc.download_url + '" target="_blank" class="dok-btn-dl"><i class="fas fa-download"></i> ' + _dLang.download + '</a>'
                    + '</div></div>';
            });

            html += '</div>';
        });

        grid.innerHTML = html;

        grid.addEventListener('click', function(e) {
            var trigger = e.target.closest('.dok-open-preview');
            if (!trigger) return;
            var card = trigger.closest('.dok-card');
            if (!card) return;
            var id  = card.dataset.id;
            var doc = sviDokumenti.find(function(d) { return d.id == id; });
            if (doc) otvoriModal(doc);
        });
    }

    // ── MODAL ────────────────────────────────────
    function otvoriModal(doc) {
        var icon       = getFileIcon(doc.tip);
        var tipTxt     = doc.tip ? doc.tip.toUpperCase() : _dLang.unknown;
        var iconColor  = doc.tip === 'pdf' ? '#dc2626' : '#2563eb';
        var katNaziv   = prevediKategoriju(doc.kategorija, doc.kategorija_naziv);

        var previewHtml = '<div class="dok-modal-preview">'
            + '<i class="fas ' + icon + '" style="color:' + iconColor + ';"></i>'
            + '<div class="dok-filename">' + doc.naziv + '</div>'
            + '<p>' + tipTxt + ' ' + _dLang.doc_type_hint + '</p>'
            + '</div>';

        modalBody.innerHTML = '<div class="dok-modal-header">'
            + '<h2 class="dok-modal-title">' + doc.naziv + '</h2>'
            + '<div class="dok-modal-meta">'
            + '<span><i class="far fa-calendar-alt"></i> ' + formatDatum(doc.datum) + '</span>'
            + '<span><i class="fas fa-tag"></i> ' + katNaziv + '</span>'
            + '<span><i class="fas ' + icon + '"></i> ' + tipTxt + '</span>'
            + '</div></div>'
            + previewHtml
            + '<div class="dok-modal-actions">'
            + '<a href="https://manager.archery.hr' + doc.download_url + '" target="_blank" download class="dok-modal-btn dok-modal-btn-p"><i class="fas fa-download"></i> ' + _dLang.download_doc + '</a>'
            + '<button class="dok-modal-btn dok-modal-btn-s" id="dok-zatvoriBtn"><i class="fas fa-times"></i> ' + _dLang.close + '</button>'
            + '</div>'
            + '<div class="dok-modal-footer"><i class="fas fa-info-circle"></i> ' + _dLang.download_hint + '</div>';

        modal.classList.add('active');

        var zatvoriBtn = document.getElementById('dok-zatvoriBtn');
        if (zatvoriBtn) zatvoriBtn.addEventListener('click', zatvoriModal);
    }

    function zatvoriModal() { modal.classList.remove('active'); }

    modalClose.addEventListener('click', zatvoriModal);
    modal.addEventListener('click', function(e) { if (e.target === this) zatvoriModal(); });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('active')) zatvoriModal();
    });

})();
</script>