<?php
// galerija.php

require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';

// PHP prijevodi koji se injektiraju u JS
$js_lang = [
    'loading_gallery' => t('Učitavanje galerije...', 'Loading gallery...'),
    'loading_images'  => t('Učitavanje slika...', 'Loading images...'),
    'loading_album'   => t('Učitavanje albuma...', 'Loading album...'),
    'no_images'       => t('Nema slika', 'No images'),
    'no_albums'       => t('Nema albuma', 'No albums'),
    'no_album_photos' => t('Album nema fotografija', 'Album has no photos'),
    'visit_soon'      => t('Posjetite nas uskoro.', 'Check back soon.'),
    'no_title'        => t('Bez naslova', 'Untitled'),
    'no_album'        => t('Bez albuma', 'No album'),
    'photo'           => t('Fotografija', 'Photo'),
    'photos_count'    => t('fotografija', 'photos'),
    'albums_count'    => t('albuma', 'albums'),
    'back_to_albums'  => t('Natrag na albume', 'Back to albums'),
    'gallery_title'   => t('Galerija', 'Gallery'),
    'gallery_sub_photos' => t('Najnovije fotografije s natjecanja i događanja', 'Latest photos from competitions and events'),
    'gallery_sub_albums' => t('Albumi s fotografijama natjecanja i događanja', 'Albums with photos from competitions and events'),
    'latest_images'   => t('Najnovije slike', 'Latest photos'),
    'albums'          => t('Albumi', 'Albums'),
    'photos'          => t('Fotografije', 'Photos'),
    'tab_images'      => t('Slike', 'Photos'),
    'tab_albums'      => t('Albumi', 'Albums'),
    'error_title'     => t('Greška', 'Error'),
    'error_load'      => t('Greška pri učitavanju', 'Loading error'),
    'locale'          => $isEn ? 'en-GB' : 'hr-HR',
];
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ==============================================
   WORLD-CLASS CSS - GALERIJA PAGE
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

.gal-wrap {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 24px;
}

/* Page Header - Glassmorphism */
.gal-page-header {
    background: var(--bg-card);
    backdrop-filter: blur(12px);
    border-radius: 32px;
    padding: 40px 32px;
    margin-bottom: 32px;
    box-shadow: var(--glass-shadow);
    text-align: center;
    border: 1px solid var(--glass-border);
    animation: headerReveal 0.8s var(--transition-smooth) both;
}

@keyframes headerReveal {
    from { opacity: 0; transform: translateY(-30px); }
    to { opacity: 1; transform: translateY(0); }
}

.gal-page-header h1 {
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

.gal-page-header h1 i {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin-right: 12px;
}

.gal-page-header p {
    font-size: 1rem;
    color: var(--text-gray);
    font-weight: 500;
}

/* Tabs - Glass */
.gal-tabs {
    display: flex;
    gap: 0;
    margin-bottom: 32px;
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    overflow: hidden;
}

.gal-tab {
    flex: 1;
    padding: 14px 20px;
    cursor: pointer;
    font-weight: 600;
    font-size: 0.9rem;
    color: var(--text-gray);
    transition: all 0.3s var(--transition-smooth);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: rgba(139,0,255,0.02);
    border-bottom: 3px solid transparent;
    border-right: 1px solid rgba(139,0,255,0.1);
}

.gal-tab:last-child { border-right: none; }

.gal-tab:hover { 
    color: var(--purple); 
    background: rgba(139,0,255,0.06);
}

.gal-tab.active { 
    color: var(--purple); 
    font-weight: 700; 
    background: rgba(139,0,255,0.08);
    border-bottom-color: var(--purple);
}

.gal-tab i { 
    color: var(--red);
}

.gal-counter { 
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white); 
    padding: 3px 12px; 
    border-radius: 30px; 
    font-size: 0.7rem; 
    font-weight: 700;
}

/* Card - Glass */
.gal-card { 
    background: var(--bg-card);
    backdrop-filter: blur(10px);
    border-radius: 28px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    overflow: hidden; 
    margin-bottom: 24px;
    transition: all 0.3s var(--transition-smooth);
}

.gal-card:hover {
    border-color: var(--purple);
}

.gal-card-header { 
    padding: 20px 26px; 
    background: rgba(139,0,255,0.03);
    border-bottom: 1px solid rgba(139,0,255,0.08);
    display: flex; 
    align-items: center; 
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.gal-card-header h2 { 
    font-family: 'Orbitron', monospace;
    font-size: 1.1rem; 
    font-weight: 700; 
    color: var(--black); 
    margin: 0; 
    display: flex; 
    align-items: center; 
    gap: 10px;
}

.gal-card-header h2 i { 
    color: var(--purple);
}

.gal-card-body { 
    padding: 26px; 
}

/* Back Button */
.gal-back-btn {
    display: inline-flex; 
    align-items: center; 
    gap: 8px;
    padding: 10px 20px; 
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    border: none; 
    border-radius: 50px; 
    font-size: 0.8rem; 
    font-weight: 700;
    letter-spacing: 0.05em;
    cursor: pointer; 
    transition: all 0.3s var(--transition-smooth);
}

.gal-back-btn:hover { 
    transform: translateX(-3px);
    box-shadow: 0 6px 16px rgba(139,0,255,0.3);
    gap: 12px;
}

/* Photo Grid */
.gal-photo-grid { 
    display: grid; 
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); 
    gap: 24px; 
}

.gal-photo-item { 
    background: rgba(255,255,255,0.6);
    border-radius: 20px; 
    overflow: hidden; 
    border: 1px solid var(--glass-border); 
    cursor: pointer; 
    transition: all 0.4s var(--transition-smooth); 
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.gal-photo-item:hover { 
    transform: translateY(-8px); 
    box-shadow: 0 20px 35px rgba(139,0,255,0.12); 
    border-color: var(--purple);
}

.gal-photo-img-wrap { 
    width: 100%; 
    aspect-ratio: 4/3; 
    overflow: hidden; 
    background: linear-gradient(135deg, #f5f5f5, #e8e8e8);
    display: flex; 
    align-items: center; 
    justify-content: center;
}

.gal-photo-img-wrap img { 
    max-width: 100%; 
    max-height: 100%; 
    object-fit: contain; 
    display: block; 
    transition: transform 0.5s var(--transition-smooth);
}

.gal-photo-item:hover .gal-photo-img-wrap img { 
    transform: scale(1.05); 
}

.gal-photo-info { 
    padding: 14px 16px; 
    border-top: 1px solid rgba(139,0,255,0.08);
}

.gal-photo-title { 
    font-size: 0.9rem; 
    font-weight: 700; 
    color: var(--black); 
    margin-bottom: 8px; 
    white-space: nowrap; 
    overflow: hidden; 
    text-overflow: ellipsis;
}

.gal-photo-meta { 
    display: flex; 
    gap: 16px; 
    font-size: 0.7rem; 
    color: var(--text-gray);
}

.gal-photo-meta i { 
    color: var(--red); 
    margin-right: 5px; 
}

/* Album Grid */
.gal-album-grid { 
    display: grid; 
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); 
    gap: 24px; 
}

.gal-album-card { 
    background: rgba(255,255,255,0.6);
    border-radius: 24px; 
    overflow: hidden; 
    border: 1px solid var(--glass-border); 
    cursor: pointer; 
    transition: all 0.4s var(--transition-smooth); 
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.gal-album-card:hover { 
    transform: translateY(-8px); 
    box-shadow: 0 20px 35px rgba(139,0,255,0.12); 
    border-color: var(--purple);
}

.gal-album-cover { 
    width: 100%; 
    aspect-ratio: 4/3; 
    background: linear-gradient(135deg, rgba(139,0,255,0.15), rgba(255,0,0,0.08));
    display: flex; 
    align-items: center; 
    justify-content: center; 
    overflow: hidden; 
    position: relative;
}

.gal-album-cover.has-image { 
    background-size: cover; 
    background-position: center; 
    background-repeat: no-repeat; 
}

.gal-album-cover-icon { 
    width: 60px; 
    height: 60px; 
    background: rgba(139,0,255,0.15); 
    border-radius: 50%; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    color: var(--purple); 
    font-size: 1.6rem; 
    backdrop-filter: blur(8px);
}

.gal-album-info { 
    padding: 16px 18px; 
    border-top: 1px solid rgba(139,0,255,0.08);
}

.gal-album-info h3 { 
    margin: 0 0 10px; 
    color: var(--black); 
    font-size: 1rem; 
    font-weight: 700; 
    font-family: 'Orbitron', monospace;
    white-space: nowrap; 
    overflow: hidden; 
    text-overflow: ellipsis;
}

.gal-album-stats { 
    display: flex; 
    gap: 16px; 
    font-size: 0.75rem; 
    color: var(--text-gray);
}

.gal-album-stats i { 
    color: var(--red); 
    margin-right: 5px;
}

.gal-album-desc { 
    color: var(--text-gray); 
    font-size: 0.8rem; 
    margin-top: 10px; 
    line-height: 1.5; 
    display: -webkit-box; 
    -webkit-line-clamp: 2; 
    -webkit-box-orient: vertical; 
    overflow: hidden;
}

/* Loading & Empty */
.gal-loading { 
    text-align: center; 
    padding: 80px 20px; 
    color: var(--text-gray);
}

.gal-loading i { 
    font-size: 2.5rem; 
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: block; 
    margin-bottom: 16px;
}

.gal-empty { 
    text-align: center; 
    padding: 60px 20px; 
    color: var(--text-gray); 
    grid-column: 1/-1;
}

.gal-empty i { 
    font-size: 3rem; 
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: block; 
    margin-bottom: 16px;
}

.gal-empty h3 { 
    color: var(--black); 
    margin-bottom: 8px;
    font-family: 'Orbitron', monospace;
}

/* Modal - Premium */
.gal-modal { 
    display: none; 
    position: fixed; 
    top:0; 
    left:0; 
    right:0; 
    bottom:0; 
    background: rgba(0,0,0,0.96);
    backdrop-filter: blur(20px);
    z-index: 10000; 
    justify-content: center; 
    align-items: center; 
}

.gal-modal.active { 
    display: flex; 
    animation: modalFadeIn 0.3s var(--transition-smooth);
}

@keyframes modalFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.gal-modal-content { 
    position: relative; 
    max-width: 90vw; 
    max-height: 90vh; 
    display: flex; 
    flex-direction: column; 
    align-items: center; 
}

.gal-modal-content img { 
    max-width: 100%; 
    max-height: calc(90vh - 90px); 
    object-fit: contain; 
    display: block; 
    border-radius: 12px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
}

.gal-modal-close { 
    position: absolute; 
    top: -50px; 
    right: -50px; 
    width: 44px; 
    height: 44px; 
    background: rgba(255,255,255,0.1); 
    border-radius: 50%; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    color: white; 
    font-size: 1.2rem; 
    cursor: pointer; 
    transition: all 0.3s var(--transition-smooth);
    backdrop-filter: blur(8px);
}

.gal-modal-close:hover { 
    background: linear-gradient(135deg, var(--purple), var(--red));
    transform: rotate(90deg);
}

.gal-modal-nav { 
    position: absolute; 
    top: 50%; 
    transform: translateY(-50%); 
    width: 50px; 
    height: 50px; 
    background: rgba(255,255,255,0.1); 
    border-radius: 50%; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    color: white; 
    font-size: 1.1rem; 
    cursor: pointer; 
    transition: all 0.3s var(--transition-smooth);
    backdrop-filter: blur(8px);
}

.gal-modal-nav:hover { 
    background: linear-gradient(135deg, var(--purple), var(--red));
    transform: translateY(-50%) scale(1.1);
}

.gal-modal-nav.prev { left: -70px; }
.gal-modal-nav.next { right: -70px; }

.gal-modal-desc { 
    color: white; 
    text-align: center; 
    padding: 14px 24px; 
    background: rgba(0,0,0,0.65); 
    border: 1px solid rgba(139,0,255,0.3);
    border-radius: 50px; 
    margin-top: 16px; 
    max-width: 80%; 
    font-size: 0.9rem; 
    backdrop-filter: blur(8px);
}

.gal-modal-desc i { 
    color: var(--purple); 
    margin-right: 8px;
}

.gal-modal-counter { 
    position: absolute; 
    bottom: -42px; 
    left: 50%; 
    transform: translateX(-50%); 
    background: rgba(0,0,0,0.6); 
    color: white; 
    padding: 5px 18px; 
    border-radius: 30px; 
    font-size: 0.8rem; 
    font-weight: 600;
    white-space: nowrap;
    backdrop-filter: blur(4px);
}

/* Selection */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive */
@media (max-width: 768px) {
    .gal-wrap { 
        padding: 0 16px; 
        margin: 24px auto;
    }
    .gal-page-header { 
        padding: 28px 20px; 
        margin-bottom: 24px;
    }
    .gal-page-header h1 { 
        font-size: 1.6rem; 
    }
    .gal-tabs { 
        flex-direction: column; 
        border-radius: 20px;
    }
    .gal-tab { 
        border-right: none; 
        border-bottom: 1px solid rgba(139,0,255,0.1);
    }
    .gal-tab:last-child { border-bottom: none; }
    .gal-photo-grid, 
    .gal-album-grid { 
        grid-template-columns: repeat(2, 1fr); 
        gap: 16px;
    }
    .gal-card-body { 
        padding: 18px; 
    }
    .gal-modal-nav.prev { left: -45px; }
    .gal-modal-nav.next { right: -45px; }
    .gal-modal-close { 
        top: -45px; 
        right: 0;
    }
}

@media (max-width: 480px) {
    .gal-page-header h1 { 
        font-size: 1.4rem; 
    }
    .gal-photo-grid, 
    .gal-album-grid { 
        grid-template-columns: 1fr; 
    }
    .gal-card-header {
        flex-direction: column;
        text-align: center;
    }
    .gal-modal-nav.prev { left: -35px; }
    .gal-modal-nav.next { right: -35px; }
    .gal-modal-nav {
        width: 40px;
        height: 40px;
    }
}
</style>

<div id="galerija-modul"></div>

<div id="imageModal" class="gal-modal">
    <div class="gal-modal-content">
        <span class="gal-modal-close" onclick="zatvoriModal()"><i class="fas fa-times"></i></span>
        <span class="gal-modal-nav prev" onclick="promijeniSliku(-1)"><i class="fas fa-chevron-left"></i></span>
        <img id="modalImage" src="" alt="">
        <div id="modalDescription" class="gal-modal-desc"></div>
        <span class="gal-modal-nav next" onclick="promijeniSliku(1)"><i class="fas fa-chevron-right"></i></span>
        <div class="gal-modal-counter" id="imageCounter"></div>
    </div>
</div>

<script>
// Prijevodi iz PHP-a
var _gLang = <?= json_encode($js_lang) ?>;

// BASE URL za slike - dodaj ako treba
var BASE_URL = window.location.origin + '/';

// ===== MODAL =====
var modalSlike = [];
var modalTrenutniIndex = 0;

window.otvoriModal = function(index) {
    if (!window.trenutneSlike || !window.trenutneSlike.length) return;
    modalSlike = window.trenutneSlike;
    modalTrenutniIndex = parseInt(index);
    var modal = document.getElementById('imageModal');
    var imgUrl = modalSlike[modalTrenutniIndex].url;
    document.getElementById('modalImage').src = imgUrl;
    var opis = modalSlike[modalTrenutniIndex].opis || modalSlike[modalTrenutniIndex].naslov || '';
    document.getElementById('modalDescription').innerHTML = opis ? '<i class="fas fa-info-circle"></i> ' + opis : '';
    document.getElementById('modalDescription').style.display = opis ? 'block' : 'none';
    document.getElementById('imageCounter').textContent = (modalTrenutniIndex + 1) + ' / ' + modalSlike.length;
    modal.classList.add('active');
};

window.zatvoriModal = function() {
    document.getElementById('imageModal').classList.remove('active');
    modalSlike = [];
};

window.promijeniSliku = function(dir) {
    if (!modalSlike.length) return;
    modalTrenutniIndex = (modalTrenutniIndex + dir + modalSlike.length) % modalSlike.length;
    var imgUrl = modalSlike[modalTrenutniIndex].url;
    document.getElementById('modalImage').src = imgUrl;
    var opis = modalSlike[modalTrenutniIndex].opis || modalSlike[modalTrenutniIndex].naslov || '';
    var desc = document.getElementById('modalDescription');
    desc.innerHTML = opis ? '<i class="fas fa-info-circle"></i> ' + opis : '';
    desc.style.display = opis ? 'block' : 'none';
    document.getElementById('imageCounter').textContent = (modalTrenutniIndex + 1) + ' / ' + modalSlike.length;
};

document.getElementById('imageModal').addEventListener('click', function(e) {
    if (e.target === this) zatvoriModal();
});
document.getElementById('modalImage').addEventListener('click', function(e) { e.stopPropagation(); });
document.addEventListener('keydown', function(e) {
    var modal = document.getElementById('imageModal');
    if (!modal || !modal.classList.contains('active')) return;
    if (e.key === 'Escape') zatvoriModal();
    else if (e.key === 'ArrowLeft')  { e.preventDefault(); promijeniSliku(-1); }
    else if (e.key === 'ArrowRight') { e.preventDefault(); promijeniSliku(1); }
});

// ===== GALERIJA MODUL =====
window.galerijaModul = {

    init: function() {
        document.getElementById('galerija-modul').innerHTML =
            '<div class="gal-wrap"><div class="gal-loading"><i class="fas fa-circle-notch fa-spin"></i><p>' + _gLang.loading_gallery + '</p></div></div>';
        var self = this;
        setTimeout(function() {
            var params = new URLSearchParams(window.location.search);
            var albumId = params.get('id');
            var tab     = params.get('tab');
            if (albumId)               self.ucitajAlbum(albumId);
            else if (tab === 'albumi') self.ucitajAlbume();
            else                       self.ucitajSlike();
        }, 50);
    },

    fetchAPI: function(params) {
        var qs = new URLSearchParams(params).toString();
        return fetch('/api/galerija.php?' + qs)
            .then(function(r) { return r.json(); })
            .catch(function(err) { console.error('API greška:', err); return { error: _gLang.error_load }; });
    },

    setHTML: function(html) {
        document.getElementById('galerija-modul').innerHTML = '<div class="gal-wrap">' + html + '</div>';
    },

    // ── SLIKE ───────────────────────────────────
    ucitajSlike: function() {
        var self = this;
        this.setHTML('<div class="gal-loading"><i class="fas fa-circle-notch fa-spin"></i><p>' + _gLang.loading_images + '</p></div>');
        this.fetchAPI({}).then(function(data) {
            if (data.error) { self.prikaziGresku(data.error); return; }
            self.prikaziSlike(data.slike || []);
        });
    },

    prikaziSlike: function(slike) {
        // ISPRAVAK: Filtriranje samo vidljivih slika i normalizacija URL-a
        var validneSlike = slike.filter(function(s) {
            return s.url && s.status === 'vidljivo';
        });
        
        window.trenutneSlike = validneSlike.map(function(s) {
            return { 
                url: s.url, 
                naslov: s.naslov || _gLang.no_title, 
                opis: s.opis 
            };
        });

        var items = '';
        if (!validneSlike.length) {
            items = '<div class="gal-empty"><i class="fas fa-images"></i><h3>' + _gLang.no_images + '</h3><p>' + _gLang.visit_soon + '</p></div>';
        } else {
            validneSlike.forEach(function(s, i) {
                items += '<div class="gal-photo-item" onclick="otvoriModal(' + i + ')">'
                    + '<div class="gal-photo-img-wrap"><img src="' + s.url + '" alt="' + (s.naslov || _gLang.photo) + '" loading="lazy" onerror="this.onerror=null; this.src=\'/assets/images/placeholder.jpg\'"></div>'
                    + '<div class="gal-photo-info">'
                    + '<div class="gal-photo-title">' + (s.naslov || _gLang.no_title) + '</div>'
                    + '<div class="gal-photo-meta">'
                    + '<span><i class="fas fa-folder"></i>' + (s.album_naziv || _gLang.no_album) + '</span>';
                
                if (s.created_at) {
                    items += '<span><i class="far fa-calendar-alt"></i>' + new Date(s.created_at).toLocaleDateString(_gLang.locale) + '</span>';
                }
                
                items += '</div></div></div>';
            });
        }

        this.setHTML(
            this._header(_gLang.gallery_title, _gLang.gallery_sub_photos)
            + this._tabs('slike', validneSlike.length, null)
            + '<div class="gal-card"><div class="gal-card-header"><h2><i class="fas fa-images"></i> ' + _gLang.latest_images + '</h2>'
            + '<span style="font-size:0.8rem;color:var(--text-gray);">' + validneSlike.length + ' ' + _gLang.photos_count + '</span></div>'
            + '<div class="gal-card-body"><div class="gal-photo-grid">' + items + '</div></div></div>'
        );
    },

    // ── ALBUMI ──────────────────────────────────
    ucitajAlbume: function() {
        var self = this;
        this.setHTML('<div class="gal-loading"><i class="fas fa-circle-notch fa-spin"></i><p>' + _gLang.loading_album + '</p></div>');
        this.fetchAPI({ action: 'albumi' }).then(function(data) {
            if (data.error) { self.prikaziGresku(data.error); return; }
            self.prikaziAlbume(data.albumi || []);
        });
    },

    prikaziAlbume: function(albumi) {
        var items = '';
        if (!albumi || !albumi.length) {
            items = '<div class="gal-empty"><i class="fas fa-folder-open"></i><h3>' + _gLang.no_albums + '</h3><p>' + _gLang.visit_soon + '</p></div>';
        } else {
            albumi.forEach(function(a) {
                var coverUrl = a.prva_slika_url || '';
                var coverStyle = coverUrl ? 'background-image:url(\'' + coverUrl + '\');background-size:cover;background-position:center;' : '';
                var icon = coverUrl ? '' : '<div class="gal-album-cover-icon"><i class="fas fa-folder-open"></i></div>';
                var opis = a.opis ? '<div class="gal-album-desc">' + a.opis.substring(0, 100) + (a.opis.length > 100 ? '...' : '') + '</div>' : '';
                items += '<div class="gal-album-card" onclick="window.galerijaModul.ucitajAlbum(' + a.id + ')">'
                    + '<div class="gal-album-cover ' + (coverUrl ? 'has-image' : '') + '" style="' + coverStyle + '">' + icon + '</div>'
                    + '<div class="gal-album-info"><h3>' + (a.naziv || _gLang.no_title) + '</h3>'
                    + '<div class="gal-album-stats">'
                    + '<span><i class="fas fa-images"></i>' + (a.broj_slika || 0) + ' ' + _gLang.photos_count + '</span>';
                
                if (a.created_at) {
                    items += '<span><i class="far fa-calendar-alt"></i>' + new Date(a.created_at).toLocaleDateString(_gLang.locale) + '</span>';
                }
                
                items += '</div>' + opis + '</div></div>';
            });
        }

        this.setHTML(
            this._header(_gLang.gallery_title, _gLang.gallery_sub_albums)
            + this._tabs('albumi', null, albumi ? albumi.length : 0)
            + '<div class="gal-card"><div class="gal-card-header"><h2><i class="fas fa-folder"></i> ' + _gLang.albums + '</h2>'
            + '<span style="font-size:0.8rem;color:var(--text-gray);">' + (albumi ? albumi.length : 0) + ' ' + _gLang.albums_count + '</span></div>'
            + '<div class="gal-card-body"><div class="gal-album-grid">' + items + '</div></div></div>'
        );
    },

    // ── JEDAN ALBUM ─────────────────────────────
    ucitajAlbum: function(id) {
        var self = this;
        this.setHTML('<div class="gal-loading"><i class="fas fa-circle-notch fa-spin"></i><p>' + _gLang.loading_album + '</p></div>');
        this.fetchAPI({ id: id }).then(function(data) {
            if (data.error) { self.prikaziGresku(data.error); return; }
            self.prikaziAlbum(data.album, data.slike || []);
        });
    },

    prikaziAlbum: function(album, slike) {
        // Filtriranje samo vidljivih slika
        var validneSlike = slike.filter(function(s) {
            return s.url && s.status === 'vidljivo';
        });
        
        window.trenutneSlike = validneSlike.map(function(s) {
            return { 
                url: s.url, 
                naslov: s.naslov || _gLang.photo, 
                opis: s.opis 
            };
        });

        var items = '';
        if (!validneSlike.length) {
            items = '<div class="gal-empty"><i class="fas fa-images"></i><h3>' + _gLang.no_album_photos + '</h3><p>' + _gLang.visit_soon + '</p></div>';
        } else {
            validneSlike.forEach(function(s, i) {
                items += '<div class="gal-photo-item" onclick="otvoriModal(' + i + ')">'
                    + '<div class="gal-photo-img-wrap"><img src="' + s.url + '" alt="' + (s.naslov || album.naziv) + '" loading="lazy" onerror="this.onerror=null; this.src=\'/assets/images/placeholder.jpg\'"></div>'
                    + '<div class="gal-photo-info">'
                    + '<div class="gal-photo-title">' + (s.naslov || _gLang.photo) + '</div>'
                    + '<div class="gal-photo-meta">';
                
                if (s.created_at) {
                    items += '<span><i class="far fa-calendar-alt"></i>' + new Date(s.created_at).toLocaleDateString(_gLang.locale) + '</span>';
                }
                
                items += '</div></div></div>';
            });
        }

        this.setHTML(
            '<div class="gal-page-header">'
            + '<h1><i class="fas fa-folder-open"></i> ' + (album.naziv || _gLang.no_title) + '</h1>'
            + (album.opis ? '<p>' + album.opis + '</p>' : '')
            + '</div>'
            + '<div class="gal-card"><div class="gal-card-header">'
            + '<h2><i class="fas fa-images"></i> ' + _gLang.photos + '</h2>'
            + '<button onclick="window.galerijaModul.ucitajAlbume()" class="gal-back-btn"><i class="fas fa-arrow-left"></i> ' + _gLang.back_to_albums + '</button>'
            + '</div>'
            + '<div class="gal-card-body"><div class="gal-photo-grid">' + items + '</div></div></div>'
        );
    },

    // ── GREŠKA ──────────────────────────────────
    prikaziGresku: function(msg) {
        this.setHTML(
            '<div class="gal-card"><div class="gal-card-body">'
            + '<div class="gal-empty"><i class="fas fa-exclamation-triangle"></i><h3>' + _gLang.error_title + '</h3><p>' + msg + '</p></div>'
            + '</div></div>'
        );
    },

    // ── HELPERI ─────────────────────────────────
    _header: function(title, subtitle) {
        return '<div class="gal-page-header"><h1>' + title + '</h1><p>' + subtitle + '</p></div>';
    },

    _tabs: function(active, brSlikaNaslov, brAlbumaNaslov) {
        var slikeActive  = active === 'slike'  ? ' active' : '';
        var albuniActive = active === 'albumi' ? ' active' : '';
        var counterSlike  = brSlikaNaslov  !== null ? '<span class="gal-counter">' + brSlikaNaslov  + '</span>' : '';
        var counterAlbumi = brAlbumaNaslov !== null ? '<span class="gal-counter">' + brAlbumaNaslov + '</span>' : '';
        return '<div class="gal-tabs">'
            + '<div class="gal-tab' + slikeActive  + '" onclick="window.galerijaModul.ucitajSlike()"><i class="fas fa-images"></i> ' + _gLang.tab_images + counterSlike + '</div>'
            + '<div class="gal-tab' + albuniActive + '" onclick="window.galerijaModul.ucitajAlbume()"><i class="fas fa-folder"></i> ' + _gLang.tab_albums + counterAlbumi + '</div>'
            + '</div>';
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() { window.galerijaModul.init(); });
} else {
    setTimeout(function() { window.galerijaModul.init(); }, 50);
}
</script>