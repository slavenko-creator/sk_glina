<?php
// header.php - NEMA RAZMAKA ILI PRAZNIH REDAKA PRIJE OVOGA!

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Postavi jezik iz GET parametra ili sessiona, default HR
if (isset($_GET['lang']) && in_array($_GET['lang'], ['hr','en'])) {
    $_SESSION['lang'] = $_GET['lang'];
}
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'hr';
}
$lang = $_SESSION['lang'];
$isEn = $lang === 'en';

header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");

// Prijevodi navigacije
$nav_labels = [
    'about'         => $isEn ? 'About'          : 'O klubu',
    'vijesti'       => $isEn ? 'News'            : 'Vijesti',
    'kalendar'      => $isEn ? 'Results and Calendar'        : 'Rezultati i Kalendar',
    'rekordi'       => $isEn ? 'Records'         : 'Rekordi',
    'reprezentacija'=> $isEn ? 'National Team'   : 'Reprezentativci',
    'klubovi'       => $isEn ? 'Clubs'           : 'Klubovi',
    'licence'       => $isEn ? 'Licences'        : 'Licence',
    'galerija'      => $isEn ? 'Gallery'         : 'Galerija',
    'info'          => 'Info',
    'dokumenti'     => $isEn ? 'Documents'       : 'Dokumenti',
    'arhiva'        => $isEn ? 'Archive'         : 'Arhiva',
    'sponzori'      => $isEn ? 'Sponsors'        : 'Sponzori',
    'prijava'       => $isEn ? 'Entries'         : 'Prijava na natjecanja',
];
?>
<header>
    <div class="header-top">
        <a href="index.php" class="logo-link">
            <img src="assets/logoskglina.png" alt="">
        </a>

        <div style="display:flex; align-items:center; gap:15px;">

            <!-- IZBORNIK GUMB -->
            <div style="position:relative; display:inline-block;">
                <button class="menu-toggle" id="menu-toggle"><?= $isEn ? 'MENU' : 'IZBORNIK' ?></button>

                <nav id="main-nav">
                    <div class="nav-container">
                        <a onclick="loadModule('about.php')"><?= $nav_labels['about'] ?></a>
                        <a onclick="loadModule('vijesti.php')"><?= $nav_labels['vijesti'] ?></a>
                        <a onclick="loadModule('kalendar.php')"><?= $nav_labels['kalendar'] ?></a>
                        <a onclick="loadModule('rekordi.php')"><?= $nav_labels['rekordi'] ?></a>
                        <a onclick="loadModule('reprezentacija.php')"><?= $nav_labels['reprezentacija'] ?></a>
                        <a onclick="loadModule('klubovi.php')"><?= $nav_labels['klubovi'] ?></a>
                        <a onclick="loadModule('licence.php')"><?= $nav_labels['licence'] ?></a>
                        <a onclick="loadModule('galerija.php')"><?= $nav_labels['galerija'] ?></a>
                        <a onclick="loadModule('info.php')"><?= $nav_labels['info'] ?></a>
                        <a onclick="loadModule('dokumenti.php')"><?= $nav_labels['dokumenti'] ?></a>
                        <a onclick="loadModule('arhiva.php')"><?= $nav_labels['arhiva'] ?></a>
                        <a onclick="loadModule('sponzori.php')"><?= $nav_labels['sponzori'] ?></a>
                        
					
                    </div>
                </nav>
            </div>

            <!-- JEZIK SWITCHER -->
            <div class="lang-switcher">
                <button class="lang-btn <?= !$isEn ? 'lang-active' : '' ?>" onclick="setLang('hr')" title="Hrvatski">
                    <span class="lang-flag">🇭🇷</span> <span class="lang-txt">HR</span>
                </button>
                <button class="lang-btn <?= $isEn ? 'lang-active' : '' ?>" onclick="setLang('en')" title="English">
                    <span class="lang-flag">🇬🇧</span> <span class="lang-txt">EN</span>
                </button>
            </div>

        </div>
    </div>
</header>

<meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">
<meta name="page-lang" content="<?= $lang ?>">

<style>
/* ==============================================
   WORLD-CLASS CSS - HEADER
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
    --bg-light: #FFFFFF;
    --text-dark: #000000;
    --text-gray: #444444;
    --transition-smooth: cubic-bezier(0.25, 0.46, 0.45, 0.94);
    --transition-bounce: cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

header {
    background: rgba(255,255,255,0.85);
    backdrop-filter: blur(12px);
    padding: 16px 28px;
    position: relative;
    z-index: 1000;
    border-bottom: 1px solid rgba(139,0,255,0.12);
    box-shadow: 0 4px 20px rgba(0,0,0,0.03);
    animation: headerSlideDown 0.6s var(--transition-smooth) both;
}

@keyframes headerSlideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.header-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo-link {
    display: flex;
    align-items: center;
    text-decoration: none;
    transition: transform 0.3s var(--transition-smooth);
}

.logo-link:hover {
    transform: scale(1.02);
}

.logo-link img {
    height: 55px;
    margin-right: 12px;
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.05));
}

/* JEZIK SWITCHER - Glass */
.lang-switcher {
    display: flex;
    align-items: center;
    background: rgba(139,0,255,0.06);
    border-radius: 50px;
    padding: 4px;
    gap: 4px;
    border: 1px solid rgba(139,0,255,0.12);
    backdrop-filter: blur(4px);
}

.lang-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border: none;
    border-radius: 40px;
    background: transparent;
    color: var(--text-gray);
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    white-space: nowrap;
    letter-spacing: 0.03em;
}

.lang-btn:hover {
    background: rgba(139,0,255,0.12);
    color: var(--purple);
    transform: translateY(-1px);
}

.lang-btn.lang-active {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    box-shadow: 0 2px 8px rgba(139,0,255,0.25);
}

.lang-flag { 
    font-size: 14px; 
}

.lang-txt { 
    font-size: 11px; 
    letter-spacing: 0.5px; 
    font-weight: 700;
}

/* MENU TOGGLE - Premium */
.menu-toggle {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    border: none;
    padding: 10px 24px;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 0.1em;
    border-radius: 50px;
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    box-shadow: 0 2px 8px rgba(139,0,255,0.2);
    font-family: 'Orbitron', monospace;
}

.menu-toggle:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 16px rgba(139,0,255,0.3);
    gap: 10px;
}

.menu-toggle:active {
    transform: translateY(0);
}

/* Navigation Menu - Glass */
nav {
    display: flex;
    flex-direction: column;
    position: absolute;
    top: 100%;
    right: 0;
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(16px);
    border-radius: 20px;
    box-shadow: 0 15px 35px rgba(139,0,255,0.12);
    opacity: 0;
    pointer-events: none;
    transition: all 0.35s var(--transition-smooth);
    z-index: 1000;
    padding: 8px 0;
    white-space: nowrap;
    margin-top: 12px;
    width: 240px;
    min-width: 240px;
    transform: translateX(50%) translateY(-15px);
    transform-origin: top center;
    border: 1px solid rgba(139,0,255,0.12);
}

nav.active {
    opacity: 1;
    transform: translateX(50%) translateY(0);
    pointer-events: auto;
}

.nav-container {
    display: flex;
    flex-direction: column;
    align-items: stretch;
}

nav a {
    display: block;
    padding: 12px 20px;
    text-decoration: none;
    color: var(--text-dark);
    font-weight: 700;
    font-size: 0.85rem;
    letter-spacing: 0.03em;
    border-radius: 12px;
    transition: all 0.3s var(--transition-smooth);
    text-align: left;
    width: calc(100% - 16px);
    margin: 4px 8px;
    box-sizing: border-box;
    cursor: pointer;
    position: relative;
}

nav a::before {
    content: '';
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    width: 0;
    height: 2px;
    background: linear-gradient(90deg, var(--purple), var(--red));
    transition: width 0.3s var(--transition-smooth);
}

nav a:hover::before {
    width: 20px;
}

nav a:hover {
    background: linear-gradient(135deg, rgba(139,0,255,0.08), rgba(255,0,0,0.04));
    color: var(--purple);
    transform: translateX(5px);
}

/* Selection */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive */
@media (max-width: 768px) {
    header {
        padding: 12px 20px;
    }
    
    .logo-link img {
        height: 45px;
    }
    
    .menu-toggle {
        padding: 8px 18px;
        font-size: 11px;
    }
    
    .lang-txt {
        display: none;
    }
    
    .lang-btn {
        padding: 6px 10px;
    }
    
    .lang-flag {
        font-size: 16px;
    }
}

@media (max-width: 600px) {
    .logo-link img {
        height: 40px;
    }
    
    .menu-toggle {
        padding: 7px 14px;
        font-size: 10px;
    }
}

@media (max-width: 480px) {
    header {
        padding: 10px 16px;
    }
    
    nav {
        right: auto;
        left: 50%;
        transform: translateX(-50%) translateY(-15px);
        max-width: calc(100vw - 30px);
        width: min(240px, calc(100vw - 40px));
    }
    
    nav.active {
        transform: translateX(-50%) translateY(0);
    }
    
    .menu-toggle {
        padding: 6px 14px;
        font-size: 10px;
    }
    
    nav a {
        padding: 10px 16px;
        font-size: 0.8rem;
    }
}
</style>

<script>
// ============================================
// JEZIK SWITCHER
// ============================================
window.setLang = function(lang) {
    // Spremi u localStorage
    localStorage.setItem('hss_lang', lang);

    // Pošalji na server (session) pa reload
    fetch('?lang=' + lang, { credentials: 'same-origin' })
        .then(function() {
            window.location.reload();
        })
        .catch(function() {
            window.location.href = '?lang=' + lang;
        });
};

// Provjeri localStorage pri učitavanju — ako se razlikuje od sessiona, postavi
(function() {
    var storedLang = localStorage.getItem('hss_lang');
    var currentLang = document.querySelector('meta[name="page-lang"]')?.getAttribute('content') || 'hr';
    if (storedLang && storedLang !== currentLang) {
        fetch('?lang=' + storedLang, { credentials: 'same-origin' })
            .then(function() { window.location.reload(); })
            .catch(function() {});
    }
})();

// ============================================
// MENU TOGGLE
// ============================================
document.addEventListener('DOMContentLoaded', function () {
    var menuToggle = document.getElementById('menu-toggle');
    var nav = document.getElementById('main-nav');
    var navLinks = nav.querySelectorAll('a');

    menuToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        nav.classList.toggle('active');
    });

    navLinks.forEach(function(link) {
        link.addEventListener('click', function() {
            nav.classList.remove('active');
        });
    });

    document.addEventListener('click', function(e) {
        if (nav.classList.contains('active') && !nav.contains(e.target) && e.target !== menuToggle) {
            nav.classList.remove('active');
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && nav.classList.contains('active')) {
            nav.classList.remove('active');
        }
    });

    window.addEventListener('scroll', function() {
        if (nav.classList.contains('active')) {
            nav.classList.remove('active');
        }
    });
});

// ============================================
// LOAD MODULE - s jezikom
// ============================================
(function() {
    var originalLoadModule = window.loadModule;

    window.loadModule = function(file) {
        var lang = localStorage.getItem('hss_lang') || 
                   document.querySelector('meta[name="page-lang"]')?.getAttribute('content') || 'hr';

        // Dodaj lang parametar u URL modula
        var separator = file.indexOf('?') !== -1 ? '&' : '?';
        var fileWithLang = file + separator + 'lang=' + lang;

        var token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        var contentDiv = document.getElementById('content');
        if (!contentDiv) return;

        contentDiv.innerHTML = '<div style="padding:60px 40px;text-align:center;color:var(--text-gray);">'
            + '<div class="loader" style="margin:0 auto 20px;"></div>'
            + (lang === 'en' ? 'Loading...' : 'Učitavam...')
            + '</div>';

        fetch(fileWithLang, { credentials: 'same-origin' })
            .then(function(r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.text();
            })
            .then(function(html) {
                contentDiv.innerHTML = html;

                // Izvrši skripte u učitanom sadržaju
                var scripts = Array.from(contentDiv.querySelectorAll('script'));
                scripts.forEach(function(oldScript) {
                    var newScript = document.createElement('script');
                    if (oldScript.src) {
                        newScript.src = oldScript.src;
                        document.body.appendChild(newScript);
                    } else {
                        newScript.textContent = oldScript.textContent;
                        document.body.appendChild(newScript);
                        document.body.removeChild(newScript);
                    }
                });

                if (typeof window.initModule === 'function') {
                    setTimeout(function() { window.initModule(); }, 100);
                }
            })
            .catch(function(err) {
                console.error('Greška pri učitavanju modula:', err);
                contentDiv.innerHTML = '<div style="background:rgba(255,0,0,0.08);color:var(--red);border-left:4px solid var(--red);padding:16px 20px;border-radius:12px;margin:20px;">Greška: ' + err.message + '</div>';
            });
    };
})();
</script>