<?php
// /var/www/html/hss-web/api/admin/prijave.php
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

// Učitaj config baze
require_once __DIR__ . '/../../config/database.php';

// Provjera da je $pdo definiran
if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => 'Greška pri spajanju na bazu - PDO nije definiran']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// ============================================
// GET - Dohvat prijava
// ============================================
if ($method === 'GET') {
    try {
        // Ako je zatražena jedna prijava
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM prijave_natjecanja WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $prijava = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($prijava) {
                $prijava['podaci_natjecatelja'] = json_decode($prijava['podaci_natjecatelja'], true);
                $prijava['nevaljani_lijecnicki'] = json_decode($prijava['nevaljani_lijecnicki'], true);
                $prijava['broj_natjecatelja'] = is_array($prijava['podaci_natjecatelja']) ? count($prijava['podaci_natjecatelja']) : 0;
                echo json_encode(['status' => 'success', 'data' => $prijava]);
            } else {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'error' => 'Prijava nije pronađena']);
            }
            exit;
        }
        
        // Parametri za paginaciju i filtriranje
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $offset = ($page - 1) * $limit;
        
        $search       = isset($_GET['search'])       ? trim($_GET['search'])       : '';
        $status       = isset($_GET['status'])       ? trim($_GET['status'])       : '';
        $tip          = isset($_GET['tip'])           ? trim($_GET['tip'])          : '';
        $natjecanje_id = isset($_GET['natjecanje_id']) ? (int)$_GET['natjecanje_id'] : 0;
        $datum_od     = isset($_GET['datum_od'])     ? trim($_GET['datum_od'])     : '';
        $datum_do     = isset($_GET['datum_do'])     ? trim($_GET['datum_do'])     : '';
        
        // Build WHERE clause
        $where = [];
        $params = [];
        
        if ($search) {
            $where[] = "(natjecanje_naziv LIKE :search OR email_prijavitelja LIKE :search OR ime_prijavitelja LIKE :search OR klub_naziv LIKE :search)";
            $params[':search'] = "%$search%";
        }
        
        if ($status) {
            $where[] = "status = :status";
            $params[':status'] = $status;
        }
        
        if ($tip) {
            $where[] = "tip_prijave = :tip";
            $params[':tip'] = $tip;
        }
        
        if ($natjecanje_id > 0) {
            $where[] = "natjecanje_id = :natjecanje_id";
            $params[':natjecanje_id'] = $natjecanje_id;
        }
        
        if ($datum_od) {
            $where[] = "DATE(datum_prijave) >= :datum_od";
            $params[':datum_od'] = $datum_od;
        }
        
        if ($datum_do) {
            $where[] = "DATE(datum_prijave) <= :datum_do";
            $params[':datum_do'] = $datum_do;
        }
        
        $where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";
        
        // Total count
        $count_sql = "SELECT COUNT(*) as total FROM prijave_natjecanja $where_clause";
        $count_stmt = $pdo->prepare($count_sql);
        $count_stmt->execute($params);
        $total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Data
        $sql = "SELECT * FROM prijave_natjecanja 
                $where_clause 
                ORDER BY datum_prijave DESC 
                LIMIT :offset, :limit";
        
        $stmt = $pdo->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        
        $stmt->execute();
        $prijave = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Parse JSON fields
        foreach ($prijave as &$p) {
            $p['podaci_natjecatelja']  = json_decode($p['podaci_natjecatelja'], true) ?? [];
            $p['nevaljani_lijecnicki'] = json_decode($p['nevaljani_lijecnicki'], true) ?? [];
            $p['broj_natjecatelja']    = count($p['podaci_natjecatelja']);
        }
        unset($p);
        
        echo json_encode([
            'status' => 'success',
            'data'   => $prijave,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $limit,
                'total'        => (int)$total,
                'total_pages'  => (int)ceil($total / $limit)
            ]
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
    }
}

// ============================================
// PUT - Ažuriranje statusa / bilješki
// ============================================
elseif ($method === 'PUT') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['id'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'error' => 'ID je obavezan']);
            exit;
        }
        
        $id = $input['id'];
        $updates = [];
        $params  = [];
        
        $dozvoljena_polja = ['status', 'admin_biljeske'];
        
        foreach ($dozvoljena_polja as $polje) {
            if (isset($input[$polje])) {
                $updates[] = "$polje = :$polje";
                $params[":$polje"] = $input[$polje];
            }
        }
        
        if (empty($updates)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'error' => 'Nema podataka za ažuriranje']);
            exit;
        }
        
        $params[':id'] = $id;
        $sql = "UPDATE prijave_natjecanja SET " . implode(', ', $updates) . " WHERE id = :id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        echo json_encode(['status' => 'success', 'message' => 'Prijava ažurirana']);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
    }
}

// ============================================
// DELETE - Brisanje prijave
// ============================================
elseif ($method === 'DELETE') {
    try {
        if (!isset($_GET['id'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'error' => 'ID je obavezan']);
            exit;
        }
        
        $id = (int)$_GET['id'];
        
        $stmt = $pdo->prepare("DELETE FROM prijave_natjecanja WHERE id = ?");
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['status' => 'success', 'message' => 'Prijava obrisana']);
        } else {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'error' => 'Prijava nije pronađena']);
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
    }
}

// ============================================
// POST - Nije dozvoljeno
// ============================================
elseif ($method === 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Metoda nije dozvoljena']);
}

// ============================================
// OSTALE METODE
// ============================================
else {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Metoda nije podržana']);
}
?>