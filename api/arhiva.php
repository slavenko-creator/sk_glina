<?php
// ============================================
// API: /api/arhiva.php
// Univerzalni API za svu arhivu - SA SLIKAMA
// ============================================

error_reporting(0);
ini_set('display_errors', 0);

require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$host      = $_SERVER['HTTP_HOST'];
$scriptDir = dirname($_SERVER['SCRIPT_NAME']); // npr. /hss-web/api ili /api
$basePath  = rtrim(dirname($scriptDir), '/');   // jedan level gore od /api

// Pouzdana detekcija HTTPS-a — radi i iza reverse proxy-ja
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        || (!empty($_SERVER['HTTP_X_FORWARDED_SSL'])   && $_SERVER['HTTP_X_FORWARDED_SSL']   === 'on')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

$protocol = $isHttps ? 'https' : 'http';
$baseUrl  = $protocol . '://' . $host . $basePath;

try {
    $sveStavke = [];

    // ── 1. DOKUMENTI IZ MANAGER-A ──────────────────────────────────────────
    $dokumentiUrl  = 'https://manager.archery.hr/api/dokumenti.php';
    $dokumentiJson = @file_get_contents($dokumentiUrl);
    if ($dokumentiJson) {
        $dokumenti = json_decode($dokumentiJson, true);
        if ($dokumenti && $dokumenti['status'] === 'success') {
            foreach ($dokumenti['data'] as $doc) {
                if ($doc['kategorija'] === 'arhiva') {
                    $thumbnail = match($doc['tip'] ?? '') {
                        'pdf'         => 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="200" viewBox="0 0 300 200"><rect width="300" height="200" fill="#fef2f2"/><text x="50%" y="45%" font-size="48" font-family="Arial" fill="#fca5a5" text-anchor="middle" dy=".3em">📄</text><text x="50%" y="72%" font-size="14" font-family="Arial" fill="#f87171" text-anchor="middle">PDF</text></svg>'),
                        'doc', 'docx' => 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="200" viewBox="0 0 300 200"><rect width="300" height="200" fill="#eff6ff"/><text x="50%" y="45%" font-size="48" font-family="Arial" fill="#93c5fd" text-anchor="middle" dy=".3em">📝</text><text x="50%" y="72%" font-size="14" font-family="Arial" fill="#60a5fa" text-anchor="middle">DOC</text></svg>'),
                        default       => 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="200" viewBox="0 0 300 200"><rect width="300" height="200" fill="#f8fafc"/><text x="50%" y="45%" font-size="48" font-family="Arial" fill="#cbd5e1" text-anchor="middle" dy=".3em">📁</text><text x="50%" y="72%" font-size="14" font-family="Arial" fill="#94a3b8" text-anchor="middle">Datoteka</text></svg>'),
                    };

                    $sveStavke[] = [
                        'id'          => 'doc_' . $doc['id'],
                        'original_id' => $doc['id'],
                        'naziv'       => $doc['naziv'],
                        'datum'       => $doc['datum'],
                        'tip_sadrzaja'=> 'dokument',
                        'tip'         => $doc['tip'],
                        'kategorija'  => $doc['kategorija_naziv'] ?? 'Arhivirani dokument',
                        'opis'        => $doc['opis'] ?? '',
                        'thumbnail'   => $thumbnail,
                        'slike'       => [],
                        'url'         => $doc['download_url']
                                            ? 'https://manager.archery.hr' . $doc['download_url']
                                            : null,
                        'preview_url' => 'https://manager.archery.hr/api/pregled_dokument.php?id=' . $doc['id'],
                        'metadata'    => [
                            'velicina'      => $doc['velicina'] ?? null,
                            'original_name' => $doc['original_name'] ?? null,
                        ],
                    ];
                }
            }
        }
    }

    // ── 2. VIJESTI IZ BAZE — SA SLIKAMA ────────────────────────────────────
    // Dohvaćamo i featured_image iz news tablice
    $stmtVijesti = $pdo->query("
        SELECT
            id,
            title,
            content,
            featured_image,
            created_at,
            views
        FROM news
        WHERE status = 'published'
        ORDER BY created_at DESC
        LIMIT 999 OFFSET 9
    ");
    $vijesti = $stmtVijesti->fetchAll(PDO::FETCH_ASSOC);

    foreach ($vijesti as $v) {

        // Dohvati slike iz news_images (galerija vijesti)
        $imgStmt = $pdo->prepare("
            SELECT image_path
            FROM news_images
            WHERE news_id = ?
            ORDER BY sort_order ASC
        ");
        $imgStmt->execute([$v['id']]);
        $slike = $imgStmt->fetchAll(PDO::FETCH_COLUMN);

        // Pretvori u pune HTTPS URL-ove
        $slikeUrls = array_map(function ($slika) use ($baseUrl) {
            if (strpos($slika, 'http') === 0) {
                return str_replace('http://', 'https://', $slika);
            }
            if (strpos($slika, 'uploads/news/') !== false) {
                return $baseUrl . '/' . ltrim($slika, '/');
            }
            return $baseUrl . '/uploads/news/' . $slika;
        }, $slike);

        // Fallback: ako news_images nema slika, koristi featured_image iz news tablice
        if (empty($slikeUrls) && !empty($v['featured_image'])) {
            $fi = $v['featured_image'];
            if (strpos($fi, 'http') === 0) {
                $fi = str_replace('http://', 'https://', $fi);
            } elseif (strpos($fi, 'uploads/') !== false) {
                $fi = $baseUrl . '/' . ltrim($fi, '/');
            } else {
                $fi = $baseUrl . '/uploads/news/' . $fi;
            }
            $slikeUrls = [$fi];
        }

        // Thumbnail = prva dostupna slika, ili generička ikona
        $thumbnail = !empty($slikeUrls)
            ? $slikeUrls[0]
            : 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="200" viewBox="0 0 300 200"><rect width="300" height="200" fill="#f1f5f9"/><text x="50%" y="45%" font-size="48" font-family="Arial" fill="#cbd5e1" text-anchor="middle" dy=".3em">📰</text><text x="50%" y="72%" font-size="14" font-family="Arial" fill="#94a3b8" text-anchor="middle">Nema slike</text></svg>');

        $sveStavke[] = [
            'id'          => 'news_' . $v['id'],
            'original_id' => $v['id'],
            'naziv'       => $v['title'],
            'datum'       => $v['created_at'],
            'tip_sadrzaja'=> 'vijest',
            'tip'         => 'vijest',
            'kategorija'  => 'Arhivirane vijesti',
            'opis'        => substr(strip_tags($v['content']), 0, 200) . '...',
            'thumbnail'   => $thumbnail,
            'slike'       => $slikeUrls,       // slike iz news_images (ili featured_image)
            'featured_image' => $thumbnail,    // direktno dostupno na stavci
            'url'         => null,
            'preview_data'=> [
                'content'        => $v['content'],
                'views'          => $v['views'],
                'featured_image' => $thumbnail, // dostupno i unutar preview_data
            ],
        ];
    }

    // ── 3. NATJECANJA IZ ARHIVE ────────────────────────────────────────────
    // Pravilo: u arhivu idu sve sezone starije od 2 godine.
    // Dvoranska sezona traje dvije kalendarske godine (npr. 2024/2025),
    // pa je referentna godina ZAVRŠNA godina sezone (datum_zavrsetka).
    // Natjecanje ide u arhivu ako je završna godina < (trenutna godina - 1).
    //
    // Primjer (danas = 2026):
    //   datum_zavrsetka 2024-xx-xx → završna god. 2024 < 2025 → ARHIVA ✓
    //   datum_zavrsetka 2025-xx-xx → završna god. 2025 = 2025 → OSTAJE
    //   datum_zavrsetka 2026-xx-xx → završna god. 2026 > 2025 → OSTAJE

    $granicnaGodina = (int)date('Y') - 1; // 2025 ako je 2026.

    $stmtNat = $pdo->prepare("
        SELECT
            id,
            naziv_turnira,
            organizator,
            mjesto,
            datum_pocetka,
            datum_zavrsetka,
            format_natjecanja,
            status
        FROM natjecanja
        WHERE vidljivo = 1
          AND datum_zavrsetka IS NOT NULL
          AND YEAR(datum_zavrsetka) < :granica
        ORDER BY datum_zavrsetka DESC
    ");
    $stmtNat->execute(['granica' => $granicnaGodina]);
    $natjecanja = $stmtNat->fetchAll(PDO::FETCH_ASSOC);

    foreach ($natjecanja as $n) {
        // Odredi sezonu: ako datum_pocetka i datum_zavrsetka su u različitim godinama
        // → dvoranska sezona npr. "2024/2025", inače samo godina
        $godPoc = (int)date('Y', strtotime($n['datum_pocetka']));
        $godZav = (int)date('Y', strtotime($n['datum_zavrsetka']));
        $sezona = $godPoc !== $godZav
            ? $godPoc . '/' . $godZav   // dvorana: 2024/2025
            : (string)$godZav;          // vanjsko: 2024

        $opis = implode(' · ', array_filter([
            $n['organizator'] ?: null,
            $n['mjesto']      ?: null,
            $n['format_natjecanja'] ?: null,
        ]));

        $sveStavke[] = [
            'id'           => 'nat_' . $n['id'],
            'original_id'  => $n['id'],
            'naziv'        => $n['naziv_turnira'],
            'datum'        => $n['datum_zavrsetka'],
            'tip_sadrzaja' => 'natjecanje',
            'tip'          => 'natjecanje',
            'kategorija'   => 'Sezona ' . $sezona,
            'opis'         => $opis,
            'thumbnail'    => 'data:image/svg+xml,' . rawurlencode(
                '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="200" viewBox="0 0 300 200">'
                . '<rect width="300" height="200" fill="#fefce8"/>'
                . '<text x="50%" y="45%" font-size="48" font-family="Arial" fill="#fcd34d" text-anchor="middle" dy=".3em">🏆</text>'
                . '<text x="50%" y="72%" font-size="13" font-family="Arial" fill="#92400e" text-anchor="middle">Sezona ' . $sezona . '</text>'
                . '</svg>'
            ),
            'slike'        => [],
            'url'          => null,
            'preview_data' => [
                'datum_pocetka'  => $n['datum_pocetka'],
                'datum_zavrsetka'=> $n['datum_zavrsetka'],
                'organizator'    => $n['organizator'],
                'mjesto'         => $n['mjesto'],
                'format'         => $n['format_natjecanja'],
                'status'         => $n['status'],
                'sezona'         => $sezona,
            ],
        ];
    }

    // ── 4. SORTIRAJ PO DATUMU ──────────────────────────────────────────────
    usort($sveStavke, function ($a, $b) {
        return strtotime($b['datum']) - strtotime($a['datum']);
    });

    echo json_encode([
        'status' => 'success',
        'total'  => count($sveStavke),
        'data'   => $sveStavke,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Greška pri dohvatu arhive: ' . $e->getMessage(),
    ]);
}
?>