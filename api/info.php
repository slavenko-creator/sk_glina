<?php
// /var/www/html/hss-web/api/info.php
header('Content-Type: application/json');

try {
    $pdo = require_once __DIR__ . '/../config/database.php';
    if (!$pdo) throw new Exception("Database connection failed");

    // Dohvati parametre
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $kategorija = isset($_GET['kategorija']) ? $_GET['kategorija'] : '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;

    if ($id > 0) {
        // Pojedinačna obavijest
        $stmt = $pdo->prepare("
            SELECT * FROM info_obavijesti 
            WHERE id = ? AND status = 'vidljivo'
            AND (datum_isteka IS NULL OR datum_isteka >= CURDATE())
        ");
        $stmt->execute([$id]);
        $obavijest = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$obavijest) {
            echo json_encode(['error' => 'Obavijest nije pronađena']);
            exit;
        }

        // Dodaj pune URL-ove za sliku i dokument
        if ($obavijest['slika']) {
            $obavijest['slika_url'] = '/hss-web' . $obavijest['slika'];
        }
        if ($obavijest['dokument']) {
            $obavijest['dokument_url'] = '/hss-web' . $obavijest['dokument'];
        }

        echo json_encode([
            'status' => 'success',
            'data' => $obavijest
        ]);

    } else {
        // Lista obavijesti
        $sql = "
            SELECT * FROM info_obavijesti 
            WHERE status = 'vidljivo'
            AND (datum_isteka IS NULL OR datum_isteka >= CURDATE())
        ";
        
        $params = [];
        
        if (!empty($kategorija)) {
            $sql .= " AND kategorija = ?";
            $params[] = $kategorija;
        }
        
        $sql .= " ORDER BY vazno DESC, created_at DESC LIMIT " . (int)$limit;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $obavijesti = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Dodaj pune URL-ove za svaku obavijest
        foreach ($obavijesti as &$obavijest) {
            if ($obavijest['slika']) {
                $obavijest['slika_url'] = '/hss-web' . $obavijest['slika'];
            }
            if ($obavijest['dokument']) {
                $obavijest['dokument_url'] = '/hss-web' . $obavijest['dokument'];
            }
        }

        echo json_encode([
            'status' => 'success',
            'count' => count($obavijesti),
            'data' => $obavijesti
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>