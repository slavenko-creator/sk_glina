<?php
// about.php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/functions.php';
require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';

// Prijevodi
$t = [
    'page_title'       => $isEn ? 'About the club'            : 'O klubu',
    'page_subtitle'    => $isEn ? 'Structure and organisation'       : 'Struktura i organizacija ',
    'no_bodies'        => $isEn ? 'No information about club bodies available at the moment.' : 'Trenutno nema dostupnih informacija o tijelima kluba.',
    'about_title'      => $isEn ? 'About the club'            : 'O klubu',
    'naziv'            => $isEn ? 'Federation name'                  : 'Naziv kluba',
    'kratki_opis'      => $isEn ? 'Short description'                : 'Kratki opis',
    'misija'           => $isEn ? 'Mission'                          : 'Misija',
    'vizija'           => $isEn ? 'Vision'                           : 'Vizija',
    'povijest'         => $isEn ? 'History'                          : 'Povijest',
    'ciljevi'          => $isEn ? 'Goals'                            : 'Ciljevi',
    'kontakt'          => $isEn ? 'Contact'                          : 'Kontakt',
    'member_default'   => $isEn ? 'Member'                           : 'Član',
];

function getFederationBasicInfo($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM about_federation WHERE id = 1");
    $stmt->execute();
    return $stmt->fetch() ?: [];
}

function getFederationBodies($pdo) {
    $stmt = $pdo->query("SELECT * FROM federation_bodies ORDER BY sort_order ASC");
    return $stmt->fetchAll();
}

function getBodyMembers($pdo, $bodyId) {
    $stmt = $pdo->prepare("
        SELECT * FROM federation_members 
        WHERE federation_body_id = :id
          AND aktivno = 1
          AND ime_prezime IS NOT NULL 
          AND ime_prezime != ''
        ORDER BY id ASC
    ");
    $stmt->execute(['id' => $bodyId]);
    return $stmt->fetchAll();
}

// Rječnik funkcija HR -> EN
function prevediFunkciju($funkcija, $isEn) {
    if (!$isEn) return $funkcija;
    $rjecnik = [
        'PREDSJEDNIK'               => 'PRESIDENT',
        'Predsjednik'               => 'President',
        'predsjednik'               => 'President',
        'POTPREDSJEDNIK'            => 'VICE PRESIDENT',
        'Potpredsjednik'            => 'Vice President',
        'potpredsjednik'            => 'Vice President',
        'TAJNIK'                    => 'SECRETARY',
        'Tajnik'                    => 'Secretary',
        'tajnik'                    => 'Secretary',
        'GLAVNI TAJNIK'             => 'SECRETARY GENERAL',
        'Glavni tajnik'             => 'Secretary General',
        'BLAGAJNIK'                 => 'TREASURER',
        'Blagajnik'                 => 'Treasurer',
        'blagajnik'                 => 'Treasurer',
        'ČLAN'                      => 'MEMBER',
        'Član'                      => 'Member',
        'član'                      => 'Member',
        'PREDSJEDNICA'              => 'PRESIDENT',
        'Predsjednica'              => 'President',
        'POTPREDSJEDNICA'           => 'VICE PRESIDENT',
        'Potpredsjednica'           => 'Vice President',
        'TAJNICA'                   => 'SECRETARY',
        'Tajnica'                   => 'Secretary',
        'BLAGAJNICA'                => 'TREASURER',
        'Blagajnica'                => 'Treasurer',
        'ČLANICA'                   => 'MEMBER',
        'Članica'                   => 'Member',
        'DOPREDSJEDNIK'             => 'DEPUTY PRESIDENT',
        'Dopredsjednik'             => 'Deputy President',
        'DOPREDSJEDNICA'            => 'DEPUTY PRESIDENT',
        'Dopredsjednica'            => 'Deputy President',
        'VODITELJ'                  => 'HEAD',
        'Voditelj'                  => 'Head',
        'VODITELJICA'               => 'HEAD',
        'Voditeljica'               => 'Head',
        'IZBORNIK'                  => 'HEAD COACH',
        'Izbornik'                  => 'Head Coach',
        'IZBORNICA'                 => 'HEAD COACH',
        'Izbornica'                 => 'Head Coach',
        'TRENER'                    => 'COACH',
        'Trener'                    => 'Coach',
        'SUDAC'                     => 'JUDGE',
        'Sudac'                     => 'Judge',
        'PREDSJEDNIK KOMISIJE'      => 'COMMISSION PRESIDENT',
        'Predsjednik komisije'      => 'Commission President',
        'PREDSJEDNICA KOMISIJE'     => 'COMMISSION PRESIDENT',
        'Predsjednica komisije'     => 'Commission President',
        'DIREKTOR'                  => 'DIRECTOR',
        'Direktor'                  => 'Director',
        'DIREKTORICA'               => 'DIRECTOR',
        'Direktorica'               => 'Director',
        'IZVRŠNI DIREKTOR'          => 'EXECUTIVE DIRECTOR',
        'Izvršni direktor'          => 'Executive Director',
    ];
    return $rjecnik[$funkcija] ?? $funkcija;
}

function esc($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

$basicInfo = getFederationBasicInfo($pdo);
$bodies    = getFederationBodies($pdo);

// Naziv saveza — engleski naziv ako postoji, inače hrvatski
$naziv_saveza = $isEn
    ? ($basicInfo['naziv_saveza_en'] ?? $basicInfo['naziv_saveza'] ?? 'Croatian Archery Federation')
    : ($basicInfo['naziv_saveza']    ?? 'Hrvatski Streličarski Savez');
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $t['page_title'] ?> - <?= esc($naziv_saveza) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Rajdhani:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
/* ==============================================
   WORLD-CLASS CSS - SAMO STILOVI
   Sva originalna funkcionalnost ostaje NETAKNUTA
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
    --glass-border: rgba(139,0,255,0.12);
    --glass-shadow: 0 8px 32px rgba(0,0,0,0.05);
    --transition-smooth: cubic-bezier(0.25, 0.46, 0.45, 0.94);
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Rajdhani', sans-serif;
    background: var(--bg-light);
    color: var(--text-dark);
    line-height: 1.6;
}

/* Custom Scrollbar */
::-webkit-scrollbar {
    width: 8px;
}
::-webkit-scrollbar-track {
    background: var(--white);
    border-radius: 10px;
}
::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--purple), var(--red));
    border-radius: 10px;
}

.container {
    max-width: 1280px;
    margin: 40px auto;
    padding: 0 24px;
}

/* Page Header - Glassmorphism */
.page-header {
    background: rgba(255,255,255,0.85);
    backdrop-filter: blur(12px);
    border-radius: 32px;
    padding: 40px 32px;
    margin-bottom: 50px;
    box-shadow: var(--glass-shadow);
    text-align: center;
    border: 1px solid var(--glass-border);
    animation: headerReveal 0.8s var(--transition-smooth) both;
}

@keyframes headerReveal {
    from { opacity: 0; transform: translateY(-30px); }
    to { opacity: 1; transform: translateY(0); }
}

.page-header h1 {
    font-family: 'Orbitron', monospace;
    font-size: clamp(28px, 5vw, 48px);
    margin-bottom: 16px;
    font-weight: 800;
    letter-spacing: -0.02em;
    background: linear-gradient(135deg, var(--black), var(--purple));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.page-header p {
    font-size: 1.1rem;
    color: var(--text-gray);
    font-weight: 500;
}

/* Body Cards - Glass + Hover */
.body-card {
    background: rgba(255,255,255,0.85);
    backdrop-filter: blur(10px);
    border-radius: 28px;
    padding: 32px;
    margin-bottom: 36px;
    box-shadow: var(--glass-shadow);
    border: 1px solid var(--glass-border);
    transition: all 0.4s var(--transition-smooth);
}

.body-card:hover {
    transform: translateY(-6px);
    border-color: var(--purple);
    box-shadow: 0 20px 40px rgba(139,0,255,0.12);
}

.body-card h2 {
    font-family: 'Orbitron', monospace;
    color: var(--black);
    margin-bottom: 28px;
    font-size: clamp(22px, 3vw, 32px);
    font-weight: 700;
    letter-spacing: -0.01em;
    position: relative;
    display: inline-block;
}

.body-card h2::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 0;
    width: 60px;
    height: 3px;
    background: linear-gradient(90deg, var(--purple), var(--red));
    transition: width 0.4s var(--transition-smooth);
}

.body-card:hover h2::after {
    width: 100%;
}

.members-container {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

/* Member Cards */
.member-card {
    background: rgba(255,255,255,0.95);
    padding: 24px;
    border-radius: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    border: 1px solid rgba(139,0,255,0.1);
    transition: all 0.35s var(--transition-smooth);
    position: relative;
    overflow: hidden;
}

.member-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(180deg, var(--purple), var(--red));
    transform: scaleY(0);
    transition: transform 0.3s var(--transition-smooth);
}

.member-card:hover::before {
    transform: scaleY(1);
}

.member-card:hover {
    transform: translateX(8px) translateY(-3px);
    box-shadow: 0 12px 24px rgba(139,0,255,0.1);
    border-color: var(--purple);
}

.member-name {
    font-weight: 700;
    color: var(--black);
    margin-bottom: 8px;
    font-size: 1.15rem;
    font-family: 'Orbitron', monospace;
    letter-spacing: -0.01em;
}

.member-role {
    font-weight: 600;
    margin-bottom: 14px;
    font-size: 0.85rem;
    background: linear-gradient(135deg, var(--purple), var(--purple-dark));
    display: inline-block;
    padding: 5px 14px;
    border-radius: 30px;
    color: white;
    letter-spacing: 0.05em;
}

.member-email, .member-phone {
    font-size: 0.9rem;
    color: var(--text-gray);
    word-break: break-word;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.member-email i, .member-phone i {
    width: 20px;
    color: var(--red);
}

/* Basic Info Card */
.basic-info-card {
    background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(139,0,255,0.03));
    backdrop-filter: blur(10px);
    border-radius: 32px;
    padding: 48px 40px;
    margin-top: 60px;
    box-shadow: var(--glass-shadow);
    border: 1px solid rgba(139,0,255,0.15);
    transition: all 0.4s var(--transition-smooth);
}

.basic-info-card:hover {
    transform: translateY(-5px);
    border-color: var(--purple);
    box-shadow: 0 20px 45px rgba(139,0,255,0.12);
}

.basic-info-card h1 {
    font-family: 'Orbitron', monospace;
    color: var(--black);
    font-size: clamp(26px, 4vw, 42px);
    margin-bottom: 36px;
    text-align: center;
    font-weight: 800;
    letter-spacing: -0.02em;
    position: relative;
}

.basic-info-card h1::after {
    content: '';
    position: absolute;
    bottom: -12px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 3px;
    background: linear-gradient(90deg, var(--purple), var(--red));
    border-radius: 3px;
}

.basic-info-card p {
    line-height: 1.7;
    color: var(--text-gray);
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(139,0,255,0.08);
}

.basic-info-card p:last-child {
    border-bottom: none;
    padding-bottom: 0;
    margin-bottom: 0;
}

.basic-info-card strong {
    color: var(--purple);
    font-weight: 700;
    min-width: 160px;
    display: inline-block;
    font-family: 'Orbitron', monospace;
    font-size: 0.9rem;
}

/* Responsive */
@media (max-width: 768px) {
    .container { padding: 0 16px; margin: 24px auto; }
    .page-header { padding: 28px 20px; margin-bottom: 32px; }
    .page-header h1 { font-size: 1.8rem; }
    .body-card { padding: 24px 20px; margin-bottom: 28px; }
    .body-card h2 { font-size: 1.5rem; }
    .basic-info-card { padding: 32px 24px; margin-top: 40px; }
    .basic-info-card h1 { font-size: 1.8rem; }
    .basic-info-card strong { display: block; margin-bottom: 6px; }
}

@media (max-width: 480px) {
    .page-header h1 { font-size: 1.5rem; }
    .body-card h2 { font-size: 1.3rem; }
    .member-name { font-size: 1rem; }
    .member-role { font-size: 0.75rem; }
}

::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}
</style>
</head>
<body>

<div class="container">

    <!-- HEADER -->
    <div class="page-header">
        <h1><?= esc($naziv_saveza) ?></h1>
        <p><?= $t['page_subtitle'] ?></p>
    </div>

    <!-- TIJELA SAVEZA I ČLANOVI -->
    <?php
    $displayedEmails = [];
    $hasBodies = false;

    foreach ($bodies as $body):
        $members = getBodyMembers($pdo, $body['id']);
        if (empty($members)) continue;
        $hasBodies = true;

        // Naziv tijela — koristi engleski ako postoji
        $body_naziv = $isEn
            ? ($body['naziv_en'] ?? $body['naziv'])
            : $body['naziv'];
    ?>
    <div class="body-card">
        <h2><?= esc($body_naziv) ?></h2>
        <div class="members-container">
            <?php foreach ($members as $m):
                $funkcija_raw = $m['funkcija'] ?? $t['member_default'];
                $funkcija = $isEn
                    ? ($m['funkcija_en'] ?? prevediFunkciju($funkcija_raw, true))
                    : $funkcija_raw;
            ?>
            <div class="member-card">
                <div class="member-name"><?= esc($m['ime_prezime']) ?></div>
                <div class="member-role"><?= esc($funkcija) ?></div>
                <?php
                $email = trim($m['email'] ?? '');
                if ($email && !in_array($email, $displayedEmails)) {
                    echo "<div class='member-email'><i class='fas fa-envelope'></i> " . esc($email) . "</div>";
                    $displayedEmails[] = $email;
                }
                $telefon = trim($m['telefon'] ?? '');
                if ($telefon) {
                    echo "<div class='member-phone'><i class='fas fa-phone'></i> " . esc($telefon) . "</div>";
                }
                ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (!$hasBodies): ?>
    <div class="body-card" style="text-align:center;">
        <p style="color:var(--text-gray);padding:40px;"><i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 16px; display: block; color: var(--purple);"></i> <?= $t['no_bodies'] ?></p>
    </div>
    <?php endif; ?>

    <!-- OSNOVNI PODACI -->
    <div class="basic-info-card">
        <h1><?= $t['about_title'] ?></h1>

        <?php
        $polja = [
            'naziv_saveza'   => $t['naziv'],
            'kratki_opis'    => $t['kratki_opis'],
            'misija'         => $t['misija'],
            'vizija'         => $t['vizija'],
            'povijest'       => $t['povijest'],
            'ciljevi'        => $t['ciljevi'],
            'kontakt_podaci' => $t['kontakt'],
        ];

        foreach ($polja as $key => $label):
            $value = $isEn
                ? ($basicInfo[$key . '_en'] ?? $basicInfo[$key] ?? '-')
                : ($basicInfo[$key] ?? '-');
            if (empty(trim($value)) || $value === '-') continue;
        ?>
        <p>
            <strong><?= $label ?>:</strong>
            <?= nl2br(esc($value)) ?>
        </p>
        <?php endforeach; ?>
    </div>

</div>

</body>
</html>