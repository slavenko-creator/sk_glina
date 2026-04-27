<?php
// ============================================
// API: /api/pregled_dokument.php
// Pregled PDF i DOC/DOCX dokumenata u browseru
// ============================================

error_reporting(0);
ini_set('display_errors', 0);

require_once dirname(__DIR__) . '/config_loader.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    http_response_code(400);
    die('Nedostaje ID dokumenta');
}

try {
    // Dohvati podatke o dokumentu
    $stmt = $mysqli->prepare("SELECT filename, original_name, tip_datoteke FROM dokumenti WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $doc = $result->fetch_assoc();
    $stmt->close();
    
    if (!$doc) {
        http_response_code(404);
        die('Dokument nije pronađen');
    }
    
    // Putanja do datoteke
    $filepath = $_SERVER['DOCUMENT_ROOT'] . '/uploads/dokumenti/' . $doc['filename'];
    
    if (!file_exists($filepath)) {
        http_response_code(404);
        die('Datoteka nije pronađena na serveru');
    }
    
    // Ako je PDF, prikaži u browseru
    if ($doc['tip_datoteke'] === 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $doc['original_name'] . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: public, max-age=3600');
        header('Accept-Ranges: bytes');
        
        ob_clean();
        flush();
        readfile($filepath);
        exit;
    } 
    // Ako je DOC/DOCX, vrati JSON s URL-om za Google Docs Viewer
    elseif (in_array($doc['tip_datoteke'], ['doc', 'docx'])) {
        // Generiraj javni URL datoteke
        $file_url = 'https://' . $_SERVER['HTTP_HOST'] . '/uploads/dokumenti/' . $doc['filename'];
        
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'type' => 'doc',
            'file_url' => $file_url,
            'original_name' => $doc['original_name'],
            'viewer_url' => 'https://docs.google.com/viewer?url=' . urlencode($file_url) . '&embedded=true'
        ]);
        exit;
    } else {
        // Za ostale tipove, preusmjeri na download
        header('Location: /api/download_dokument.php?id=' . $id);
        exit;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    die('Greška pri pregledu dokumenta');
}
?>