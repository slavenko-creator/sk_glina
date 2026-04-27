<?php
// ============================================
// API: /api/kalendar.php
// Javni API za kalendar natjecanja
// ============================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Učitaj config baze
require_once __DIR__ . '/../config/database.php';

// Provjera da je $pdo definiran
if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Greška pri spajanju na bazu - PDO nije definiran'
    ]);
    exit;
}

try {

    // ============================
    // Dohvati sva natjecanja
    // ============================

    $stmt = $pdo->query("
        SELECT 
            n.id,
            n.naziv_turnira,
            n.organizator,
            n.mjesto,
            n.datum_pocetka,
            n.datum_zavrsetka,
            n.format_natjecanja,
            n.status,
            YEAR(n.datum_pocetka) as godina,
            d.poziv,
            d.raspored,
            d.kvalifikacije,
            d.eliminacije,
            d.ekipe
        FROM natjecanja n
        LEFT JOIN dokumenti_natjecanja d 
            ON d.natjecanje_id = n.id
        WHERE n.vidljivo = 1
        ORDER BY n.datum_pocetka ASC
    ");

    $natjecanja = $stmt->fetchAll();

    $godine = [];
    $poGodinama = [];

    foreach ($natjecanja as $n) {

        $g = $n['godina'];

        if (!in_array($g,$godine)) {
            $godine[] = $g;
        }

        $poGodinama[$g][] = $n;
    }

    rsort($godine);

    echo json_encode([
        'status' => 'success',
        'godine' => $godine,
        'count' => count($natjecanja),
        'natjecanja' => $poGodinama
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'message' => 'Greška pri dohvatu natjecanja: ' . $e->getMessage()
    ]);
}
?>