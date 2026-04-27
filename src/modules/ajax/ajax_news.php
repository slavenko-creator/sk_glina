<?php
session_start();
require_once __DIR__.'/../includes/config.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['csrf_token']) || $data['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'message' => 'CSRF token nevaljan']);
    exit;
}

$action = $data['action'] ?? '';
$id = isset($data['id']) ? (int)$data['id'] : 0;

if (!$id && $action !== 'delete_image') {
    echo json_encode(['success' => false, 'message' => 'Neispravan ID']);
    exit;
}

try {
    switch ($action) {
        case 'archive':
            $stmt = $pdo->prepare("UPDATE news SET status='archived' WHERE id=:id");
            $stmt->execute([':id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Vijest arhivirana']);
            break;

        case 'delete':
            // Dohvati ime slike prije brisanja vijesti
            $stmt = $pdo->prepare("SELECT featured_image FROM news WHERE id=:id");
            $stmt->execute([':id' => $id]);
            $image = $stmt->fetchColumn();
            
            // Obriši vijest iz baze
            $stmt = $pdo->prepare("DELETE FROM news WHERE id=:id");
            $stmt->execute([':id' => $id]);

            // Obriši slike ako postoje
            if ($image) {
                $uploadDir = UPLOAD_DIR;
                $mainImage = $uploadDir . $image;
                $thumbImage = $uploadDir . 'thumb_' . $image;
                
                if (file_exists($mainImage)) unlink($mainImage);
                if (file_exists($thumbImage)) unlink($thumbImage);
            }

            echo json_encode(['success' => true, 'message' => 'Vijest obrisana']);
            break;

        case 'delete_image':
            if (!isset($data['id'])) {
                echo json_encode(['success' => false, 'message' => 'Neispravan ID slike']);
                exit;
            }

            $id = (int)$data['id'];
            
            // Dohvati ime fajla iz baze
            $stmt = $pdo->prepare("SELECT featured_image FROM news WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $fileName = $stmt->fetchColumn();
            
            if ($fileName) {
                $uploadDir = UPLOAD_DIR;
                $mainImage = $uploadDir . $fileName;
                $thumbImage = $uploadDir . 'thumb_' . $fileName;
                
                // Obriši obje verzije
                if (file_exists($mainImage)) unlink($mainImage);
                if (file_exists($thumbImage)) unlink($thumbImage);
                
                // Update baze
                $stmt = $pdo->prepare("UPDATE news SET image = 0, featured_image = NULL WHERE id = :id");
                $stmt->execute([':id' => $id]);
                
                echo json_encode(['success' => true, 'message' => 'Slika obrisana']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Nema slike za brisanje']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Nepoznata akcija']);
            break;
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>