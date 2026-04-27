<?php
// /var/www/html/hss-web/src/modules/ajax/kalendar/kalendar.php
header('Content-Type: text/html; charset=utf-8');

// TEST: direktna PDO konekcija, izbjegavamo news.php
$host = 'localhost';
$db   = 'hss_web_admin';
$user = 'admin';
$pass = 'admin123';
$charset = 'utf8mb4';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=$charset",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Greška spajanja na bazu: ' . $e->getMessage());
}

function fmtDate($date) {
    return date('d.m.Y', strtotime($date));
}

$godina = $_GET['godina'] ?? null;
if (!$godina) {
    echo '<p>Neispravna godina.</p>';
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT n.*, d.poziv, d.raspored, d.kvalifikacije, d.eliminacije, d.ekipe
        FROM natjecanja n
        LEFT JOIN dokumenti_natjecanja d
            ON d.natjecanje_id = n.id
        WHERE YEAR(n.datum_pocetka) = :godina
          AND n.vidljivo = 1
        ORDER BY n.datum_pocetka ASC
    ");
    $stmt->execute(['godina' => $godina]);
    $natjecanja = $stmt->fetchAll();
} catch (Exception $e) {
    echo '<p>Greška pri učitavanju modula: '.htmlspecialchars($e->getMessage()).'</p>';
    exit;
}

if (empty($natjecanja)) {
    echo '<p>Nema natjecanja u '.htmlspecialchars($godina).'.</p>';
    exit;
}

// Ispis natjecanja
foreach ($natjecanja as $n) {
    echo '<div class="turnir-row">';
    echo htmlspecialchars($n['organizator']).' | ';
    echo htmlspecialchars($n['naziv_turnira']).' | ';
    echo fmtDate($n['datum_pocetka']).' | ';
    echo htmlspecialchars($n['mjesto']).'<br>';

    $docs = ['poziv'=>'Poziv','raspored'=>'Raspored','kvalifikacije'=>'Kvalifikacije','eliminacije'=>'Eliminacije','ekipe'=>'Ekipe'];
    foreach ($docs as $f => $label) {
        if (!empty($n[$f])) {
            $url = str_replace($_SERVER['DOCUMENT_ROOT'], '', $n[$f]);
            echo '<a href="' . htmlspecialchars($url) . '" target="_blank">['.$label.']</a> ';
        }
    }
    echo '</div><br>';
}
