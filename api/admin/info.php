<?php
// /var/www/html/hss-web/api/admin/info.php
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Provjera autentifikacije
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'error' => 'Neautoriziran pristup']);
    exit;
}

try {
    require_once __DIR__ . '/../../config/database.php';
    
    if (!isset($pdo)) {
        throw new Exception("Database connection failed - PDO not defined");
    }

    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'POST' && isset($_POST['_method'])) {
        $method = strtoupper($_POST['_method']);
    }

    // ============================================
    // HELPER: dekodiraj sliku/dokument JSON ili string
    // ============================================
    function decodeFileField($value) {
        if (empty($value)) return [];
        $decoded = json_decode($value, true);
        if (is_array($decoded)) return $decoded;
        // Stari format - jedan string
        return [['path' => $value, 'naziv' => basename($value)]];
    }

    // ============================================
    // HELPER: upload više fileova
    // ============================================
    function uploadFiles($filesKey, $subdir, $allowedExts) {
        $uploaded = [];
        if (!isset($_FILES[$filesKey])) return $uploaded;

        $files = $_FILES[$filesKey];
        
        // Normalize za single i multiple file input
        if (!is_array($files['name'])) {
            $files = [
                'name'     => [$files['name']],
                'tmp_name' => [$files['tmp_name']],
                'error'    => [$files['error']],
                'size'     => [$files['size']],
            ];
        }

        $godina = date('Y');
        $mjesec = date('m');
        $uploadDir = __DIR__ . "/../../uploads/info/{$subdir}/{$godina}/{$mjesec}/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        foreach ($files['name'] as $i => $originalName) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;

            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts)) continue;

            $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $originalName);
            $uploadPath = $uploadDir . $filename;

            if (move_uploaded_file($files['tmp_name'][$i], $uploadPath)) {
                $uploaded[] = [
                    'path'  => "/uploads/info/{$subdir}/{$godina}/{$mjesec}/{$filename}",
                    'naziv' => $originalName
                ];
            }
        }

        return $uploaded;
    }

    // ============================================
    // HELPER: obriši fileove
    // ============================================
    function deleteFiles($jsonValue) {
        $files = decodeFileField($jsonValue);
        foreach ($files as $f) {
            if (!empty($f['path'])) {
                $fullPath = __DIR__ . '/../..' . $f['path'];
                if (file_exists($fullPath)) {
                    unlink($fullPath);
                }
            }
        }
    }

    // ============================================
    // GET
    // ============================================
    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM info_obavijesti WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $o = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($o) {
                $o['slike']     = decodeFileField($o['slika']);
                $o['dokumenti'] = decodeFileField($o['dokument']);
                unset($o['slika'], $o['dokument'], $o['dokument_naziv']);
                echo json_encode(['status' => 'success', 'data' => $o]);
            } else {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'error' => 'Obavijest nije pronađena']);
            }
            exit;
        }

        $page   = isset($_GET['page'])   ? (int)$_GET['page']   : 1;
        $limit  = isset($_GET['limit'])  ? (int)$_GET['limit']  : 20;
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $offset = ($page - 1) * $limit;

        $sql      = "SELECT * FROM info_obavijesti";
        $countSql = "SELECT COUNT(*) as total FROM info_obavijesti";
        $params   = [];

        if (!empty($search)) {
            $sql      .= " WHERE naslov LIKE ? OR tekst LIKE ?";
            $countSql .= " WHERE naslov LIKE ? OR tekst LIKE ?";
            $params    = ["%$search%", "%$search%"];
        }

        $sql .= " ORDER BY created_at DESC LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $obavijesti = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Dekodiraj fileove za svaki zapis
        foreach ($obavijesti as &$o) {
            $o['slike']     = decodeFileField($o['slika']);
            $o['dokumenti'] = decodeFileField($o['dokument']);
            unset($o['slika'], $o['dokument'], $o['dokument_naziv']);
        }
        unset($o);

        echo json_encode([
            'status' => 'success',
            'data'   => $obavijesti,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $limit,
                'total'        => (int)$total,
                'total_pages'  => (int)ceil($total / $limit)
            ]
        ]);
    }

    // ============================================
    // POST - nova obavijest
    // ============================================
    else if ($method === 'POST' && (!isset($_POST['_method']) || $_POST['_method'] !== 'PUT')) {

        $naslov       = trim($_POST['naslov']       ?? '');
        $tekst        = trim($_POST['tekst']        ?? '');
        $kategorija   = trim($_POST['kategorija']   ?? '');
        $vazno        = isset($_POST['vazno']) && $_POST['vazno'] == '1' ? 1 : 0;
        $datum_isteka = !empty($_POST['datum_isteka']) ? $_POST['datum_isteka'] : null;
        $status       = $_POST['status'] ?? 'vidljivo';

        $slike     = uploadFiles('slike',     'slike',     ['jpg','jpeg','png','gif','webp']);
        $dokumenti = uploadFiles('dokumenti', 'dokumenti', ['pdf','doc','docx','xls','xlsx']);

        $stmt = $pdo->prepare("INSERT INTO info_obavijesti 
            (naslov, tekst, slika, dokument, dokument_naziv, kategorija, vazno, datum_isteka, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $naslov,
            $tekst,
            json_encode($slike),
            json_encode($dokumenti),
            json_encode(array_column($dokumenti, 'naziv')),
            $kategorija,
            $vazno,
            $datum_isteka,
            $status
        ]);

        echo json_encode([
            'status'  => 'success',
            'message' => 'Obavijest dodana',
            'id'      => $pdo->lastInsertId()
        ]);
    }

    // ============================================
    // PUT - ažuriranje
    // ============================================
    else if ($method === 'PUT' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT')) {

        $id = $_GET['id'] ?? null;
        if (!$id) throw new Exception('ID nije proslijeđen');

        $naslov       = trim($_POST['naslov']       ?? '');
        $tekst        = trim($_POST['tekst']        ?? '');
        $kategorija   = trim($_POST['kategorija']   ?? '');
        $vazno        = isset($_POST['vazno']) && $_POST['vazno'] == '1' ? 1 : 0;
        $datum_isteka = !empty($_POST['datum_isteka']) ? $_POST['datum_isteka'] : null;
        $status       = $_POST['status'] ?? 'vidljivo';

        // Dohvati stare fileove
        $stmt = $pdo->prepare("SELECT slika, dokument FROM info_obavijesti WHERE id = ?");
        $stmt->execute([$id]);
        $stara = $stmt->fetch(PDO::FETCH_ASSOC);

        $postojeceSlike     = decodeFileField($stara['slika']);
        $postojeciDokumenti = decodeFileField($stara['dokument']);

        // Fileovi koje treba zadržati (šalje frontend kao JSON)
        $zadrzatiSlike     = json_decode($_POST['zadrzati_slike']     ?? '[]', true) ?: [];
        $zadrzatiDokumente = json_decode($_POST['zadrzati_dokumente'] ?? '[]', true) ?: [];

        // Obriši fileove koji su uklonjeni
        foreach ($postojeceSlike as $f) {
            $zadrzi = false;
            foreach ($zadrzatiSlike as $z) {
                if ($z['path'] === $f['path']) { $zadrzi = true; break; }
            }
            if (!$zadrzi && !empty($f['path'])) {
                $fullPath = __DIR__ . '/../..' . $f['path'];
                if (file_exists($fullPath)) unlink($fullPath);
            }
        }

        foreach ($postojeciDokumenti as $f) {
            $zadrzi = false;
            foreach ($zadrzatiDokumente as $z) {
                if ($z['path'] === $f['path']) { $zadrzi = true; break; }
            }
            if (!$zadrzi && !empty($f['path'])) {
                $fullPath = __DIR__ . '/../..' . $f['path'];
                if (file_exists($fullPath)) unlink($fullPath);
            }
        }

        // Upload novih fileova
        $noveSlike     = uploadFiles('slike',     'slike',     ['jpg','jpeg','png','gif','webp']);
        $noviDokumenti = uploadFiles('dokumenti', 'dokumenti', ['pdf','doc','docx','xls','xlsx']);

        // Spoji zadržane + nove
        $sveSlike     = array_merge($zadrzatiSlike,     $noveSlike);
        $sviDokumenti = array_merge($zadrzatiDokumente, $noviDokumenti);

        $stmt = $pdo->prepare("UPDATE info_obavijesti 
            SET naslov=?, tekst=?, slika=?, dokument=?, dokument_naziv=?, 
                kategorija=?, vazno=?, datum_isteka=?, status=?, updated_at=NOW()
            WHERE id=?");

        $stmt->execute([
            $naslov,
            $tekst,
            json_encode($sveSlike),
            json_encode($sviDokumenti),
            json_encode(array_column($sviDokumenti, 'naziv')),
            $kategorija,
            $vazno,
            $datum_isteka,
            $status,
            $id
        ]);

        echo json_encode([
            'status'  => 'success',
            'message' => 'Obavijest ažurirana',
            'id'      => $id
        ]);
    }

    // ============================================
    // DELETE
    // ============================================
    else if ($method === 'DELETE') {
        $id = $_GET['id'] ?? null;
        if (!$id) throw new Exception('ID nije proslijeđen');

        $stmt = $pdo->prepare("SELECT slika, dokument FROM info_obavijesti WHERE id = ?");
        $stmt->execute([$id]);
        $o = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($o) {
            deleteFiles($o['slika']);
            deleteFiles($o['dokument']);
        }

        $stmt = $pdo->prepare("DELETE FROM info_obavijesti WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(['status' => 'success', 'message' => 'Obavijest obrisana']);
    }

    else {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'error' => 'Metoda nije dozvoljena']);
    }

} catch (Exception $e) {
    http_response_code(500);
    error_log("ERROR u info.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
}
?>