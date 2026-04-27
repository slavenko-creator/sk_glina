<?php
// ============================================
// API: /api/admin/sponzori.php
// CRUD operacije za sponzore
// ============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Pokreni session PRIJE svega
session_start();

header('Content-Type: application/json');

// Provjera autentifikacije - točno prema login.php
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'status' => 'error', 
        'message' => 'Neautoriziran pristup',
        'debug' => [
            'session' => $_SESSION,
            'session_id' => session_id()
        ]
    ]);
    exit;
}

// Učitaj config baze umjesto hardkodiranih podataka
require_once __DIR__ . '/../../config/database.php';

// Provjera da je $pdo definiran
if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Greška pri spajanju na bazu - PDO nije definiran']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// ============================================
// GET - dohvati sponzore
// ============================================
if ($method === 'GET') {
    try {
        if (isset($_GET['id'])) {
            // Dohvati jednog sponzora
            $stmt = $pdo->prepare("SELECT * FROM sponzori WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $sponzor = $stmt->fetch();
            
            if ($sponzor) {
                echo json_encode(['status' => 'success', 'data' => $sponzor]);
            } else {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'Sponzor nije pronađen']);
            }
        } else {
            // Dohvati sve sponzore s paginacijom
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $offset = ($page - 1) * $limit;
            
            $sql = "SELECT * FROM sponzori WHERE 1=1";
            $params = [];
            
            if ($search) {
                $sql .= " AND (naziv LIKE ? OR opis LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            
            $sql .= " ORDER BY 
                CASE razina
                    WHEN 'generalni' THEN 1
                    WHEN 'zlatni' THEN 2
                    WHEN 'srebrni' THEN 3
                    WHEN 'broncani' THEN 4
                    ELSE 5
                END,
                poredak ASC
                LIMIT ? OFFSET ?";
            
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $sponzori = $stmt->fetchAll();
            
            // Ukupan broj za paginaciju
            $countSql = "SELECT COUNT(*) FROM sponzori WHERE 1=1";
            if ($search) {
                $countSql .= " AND (naziv LIKE ? OR opis LIKE ?)";
                $countStmt = $pdo->prepare($countSql);
                $countStmt->execute(["%$search%", "%$search%"]);
            } else {
                $countStmt = $pdo->prepare($countSql);
                $countStmt->execute();
            }
            $total = $countStmt->fetchColumn();
            
            // Statistika
            $statsStmt = $pdo->query("
                SELECT 
                    COUNT(*) as ukupno,
                    SUM(CASE WHEN razina = 'generalni' THEN 1 ELSE 0 END) as generalni,
                    SUM(CASE WHEN razina = 'zlatni' THEN 1 ELSE 0 END) as zlatni,
                    SUM(CASE WHEN razina = 'srebrni' THEN 1 ELSE 0 END) as srebrni,
                    SUM(CASE WHEN razina = 'broncani' THEN 1 ELSE 0 END) as broncani,
                    SUM(CASE WHEN status = 'aktivan' THEN 1 ELSE 0 END) as aktivni
                FROM sponzori
            ");
            $stats = $statsStmt->fetch();
            
            echo json_encode([
                'status' => 'success',
                'data' => $sponzori,
                'statistika' => $stats,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Greška u upitu: ' . $e->getMessage()]);
    }
}

// ============================================
// POST - dodaj novog sponzora
// ============================================
else if ($method === 'POST' && !isset($_POST['_method'])) {
    try {
        $naziv = $_POST['naziv'] ?? '';
        $razina = $_POST['razina'] ?? 'ostalo';
        $poredak = (int)($_POST['poredak'] ?? 0);
        $status = $_POST['status'] ?? 'aktivan';
        $logo = $_POST['logo'] ?? '';
        $opis = $_POST['opis'] ?? '';
        $web = $_POST['web'] ?? '';
        $facebook = $_POST['facebook'] ?? '';
        $instagram = $_POST['instagram'] ?? '';
        $kontakt = $_POST['kontakt'] ?? '';
        $tel = $_POST['tel'] ?? '';
        
        if (empty($naziv)) {
            echo json_encode(['status' => 'error', 'error' => 'Naziv je obavezan']);
            exit;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO sponzori (naziv, razina, poredak, status, logo, opis, web, facebook, instagram, kontakt, tel)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$naziv, $razina, $poredak, $status, $logo, $opis, $web, $facebook, $instagram, $kontakt, $tel])) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Sponzor uspješno dodan',
                'id' => $pdo->lastInsertId()
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'error' => 'Greška pri dodavanju sponzora']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Greška: ' . $e->getMessage()]);
    }
}

// ============================================
// PUT - ažuriraj sponzora (preko POST s _method)
// ============================================
else if ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT') {
    try {
        if (!isset($_GET['id'])) {
            echo json_encode(['status' => 'error', 'error' => 'ID nije naveden']);
            exit;
        }
        
        $id = $_GET['id'];
        $naziv = $_POST['naziv'] ?? '';
        $razina = $_POST['razina'] ?? 'ostalo';
        $poredak = (int)($_POST['poredak'] ?? 0);
        $status = $_POST['status'] ?? 'aktivan';
        $logo = $_POST['logo'] ?? '';
        $opis = $_POST['opis'] ?? '';
        $web = $_POST['web'] ?? '';
        $facebook = $_POST['facebook'] ?? '';
        $instagram = $_POST['instagram'] ?? '';
        $kontakt = $_POST['kontakt'] ?? '';
        $tel = $_POST['tel'] ?? '';
        
        if (empty($naziv)) {
            echo json_encode(['status' => 'error', 'error' => 'Naziv je obavezan']);
            exit;
        }
        
        $stmt = $pdo->prepare("
            UPDATE sponzori SET 
                naziv = ?, razina = ?, poredak = ?, status = ?, logo = ?, opis = ?,
                web = ?, facebook = ?, instagram = ?, kontakt = ?, tel = ?
            WHERE id = ?
        ");
        
        if ($stmt->execute([$naziv, $razina, $poredak, $status, $logo, $opis, $web, $facebook, $instagram, $kontakt, $tel, $id])) {
            echo json_encode(['status' => 'success', 'message' => 'Sponzor uspješno ažuriran']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'error' => 'Greška pri ažuriranju sponzora']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Greška: ' . $e->getMessage()]);
    }
}

// ============================================
// DELETE - obriši sponzora
// ============================================
else if ($method === 'DELETE') {
    try {
        if (!isset($_GET['id'])) {
            echo json_encode(['status' => 'error', 'error' => 'ID nije naveden']);
            exit;
        }
        
        $stmt = $pdo->prepare("DELETE FROM sponzori WHERE id = ?");
        
        if ($stmt->execute([$_GET['id']])) {
            echo json_encode(['status' => 'success', 'message' => 'Sponzor uspješno obrisan']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'error' => 'Greška pri brisanju sponzora']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Greška: ' . $e->getMessage()]);
    }
}

else {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metoda nije dozvoljena']);
}
?>