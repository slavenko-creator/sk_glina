<?php
header('Content-Type: application/json');

// Dinamičko određivanje base URL-a
function getBaseUrl() {
    $scriptName = $_SERVER['SCRIPT_NAME'];
    
    // Izbaci /api/galerija.php iz putanje
    $path = dirname($scriptName);
    
    // Izbaci /api ako postoji
    $path = str_replace('/api', '', $path);
    
    // Očisti
    $path = rtrim($path, '/');
    
    // Ako je prazno ili samo /, vrati prazan string
    if ($path === '/' || $path === '\\' || empty($path) || $path === '.') {
        return '';
    }
    
    return $path;
}

$BASE_URL = getBaseUrl();

function slika_url($putanja) {
    global $BASE_URL;
    
    if (empty($putanja)) return '';
    if (preg_match('/^https?:\/\//', $putanja)) return $putanja;
    
    $putanja = ltrim($putanja, '/');
    
    if (!empty($BASE_URL)) {
        return $BASE_URL . '/' . $putanja;
    }
    
    return '/' . $putanja;
}

try {
    require_once __DIR__ . '/../config/database.php';
    
    if (!isset($pdo) || !$pdo) {
        throw new Exception("Database connection failed");
    }

    $album_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $action   = $_GET['action'] ?? '';

    if ($album_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM galerija_albumi WHERE id = ? AND status = 'vidljivo'");
        $stmt->execute([$album_id]);
        $album = $stmt->fetch();

        if (!$album) {
            echo json_encode(['error' => 'Album not found']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM galerija_slike WHERE album_id = ? AND status = 'vidljivo' ORDER BY created_at DESC");
        $stmt->execute([$album_id]);
        $slike = $stmt->fetchAll();

        foreach ($slike as &$slika) {
            $slika['url'] = slika_url($slika['putanja']);
        }

        echo json_encode([
            'type'  => 'album',
            'album' => [
                'id'         => $album['id'],
                'naziv'      => $album['naziv'],
                'opis'       => $album['opis'],
                'created_at' => $album['created_at'],
            ],
            'slike' => $slike,
        ]);

    } elseif ($action === 'albumi') {
        $stmt = $pdo->query("
            SELECT a.*,
                   (SELECT COUNT(*) FROM galerija_slike WHERE album_id = a.id AND status = 'vidljivo') AS broj_slika,
                   (SELECT putanja FROM galerija_slike WHERE album_id = a.id AND status = 'vidljivo' ORDER BY created_at ASC LIMIT 1) AS prva_slika
            FROM galerija_albumi a
            WHERE a.status = 'vidljivo'
            ORDER BY a.created_at DESC
        ");
        $albumi = $stmt->fetchAll();

        foreach ($albumi as &$album) {
            $album['prva_slika_url'] = $album['prva_slika']
                ? slika_url($album['prva_slika'])
                : null;
        }

        echo json_encode(['type' => 'albumi', 'albumi' => $albumi]);

    } else {
        $stmt = $pdo->query("
            SELECT s.*, a.naziv AS album_naziv
            FROM galerija_slike s
            LEFT JOIN galerija_albumi a ON s.album_id = a.id
            WHERE s.status = 'vidljivo'
            ORDER BY s.created_at DESC
            LIMIT 12
        ");
        $slike = $stmt->fetchAll();

        foreach ($slike as &$slika) {
            $slika['url'] = slika_url($slika['putanja']);
        }

        echo json_encode(['type' => 'slike', 'slike' => $slike]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>