<?php
// /api/arhiva_vijesti.php - PROŠIRENA VERZIJA

error_reporting(0);
ini_set('display_errors', 0);

require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$baseUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/hss-web';

try {
    // 1. DOHVATI ARHIVIRANE DOKUMENTE IZ MANAGER-A
    $dokumentiUrl = 'https://manager.archery.hr/api/dokumenti.php';
    $dokumentiJson = file_get_contents($dokumentiUrl);
    $dokumenti = json_decode($dokumentiJson, true);
    
    $arhiviraniDokumenti = [];
    if ($dokumenti && $dokumenti['status'] === 'success') {
        $arhiviraniDokumenti = array_filter($dokumenti['data'], function($doc) {
            return $doc['kategorija'] === 'arhiva';
        });
    }
    
    // 2. DOHVATI ARHIVIRANE VIJESTI (starije od 9)
    $stmtVijesti = $pdo->prepare("
        SELECT 
            id,
            title as naziv,
            content,
            created_at as datum,
            views,
            'vijest' as tip_sadrzaja
        FROM news
        WHERE status = 'published'
        ORDER BY created_at DESC
        LIMIT 999 OFFSET 9
    ");
    $stmtVijesti->execute();
    $vijesti = $stmtVijesti->fetchAll(PDO::FETCH_ASSOC);
    
    // Dohvati slike za vijesti
    foreach ($vijesti as &$vijest) {
        $imgStmt = $pdo->prepare("
            SELECT image_path 
            FROM news_images 
            WHERE news_id = ? 
            ORDER BY sort_order ASC
        ");
        $imgStmt->execute([$vijest['id']]);
        $slike = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
        
        $vijest['slike'] = array_map(function($slika) use ($baseUrl) {
            if (strpos($slika, 'http') === 0) return $slika;
            return $baseUrl . '/uploads/news/' . $slika;
        }, $slike);
    }
    
    // 3. KOMBINIRAJ U JEDAN NIZ
    $sveStavke = array_merge(
        $vijesti,
        array_map(function($doc) {
            return [
                'id' => $doc['id'],
                'naziv' => $doc['naziv'],
                'datum' => $doc['datum'],
                'tip_sadrzaja' => 'dokument',
                'tip' => $doc['tip'],
                'kategorija_naziv' => $doc['kategorija_naziv'] ?? 'Arhivirani dokument',
                'download_url' => $doc['download_url'] ?? null,
                'filename' => $doc['filename'] ?? null,
                'slike' => []
            ];
        }, $arhiviraniDokumenti)
    );
    
    // 4. GRUPIRAJ PO GODINAMA
    $godine = [];
    foreach ($sveStavke as $stavka) {
        $godina = date('Y', strtotime($stavka['datum']));
        $mjesec = date('n', strtotime($stavka['datum']));
        $mjesecIme = date('F', strtotime($stavka['datum']));
        
        if (!isset($godine[$godina])) {
            $godine[$godina] = [
                'godina' => $godina,
                'mjeseci' => []
            ];
        }
        
        if (!isset($godine[$godina]['mjeseci'][$mjesec])) {
            $godine[$godina]['mjeseci'][$mjesec] = [
                'mjesec' => $mjesec,
                'mjesec_ime' => $mjesecIme,
                'stavke' => []
            ];
        }
        
        $godine[$godina]['mjeseci'][$mjesec]['stavke'][] = $stavka;
    }
    
    // Sortiraj
    krsort($godine);
    foreach ($godine as &$godina) {
        krsort($godina['mjeseci']);
        $godina['mjeseci'] = array_values($godina['mjeseci']);
    }
    
    echo json_encode([
        'status' => 'success',
        'data' => array_values($godine)
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>