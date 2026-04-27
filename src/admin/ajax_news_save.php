<?php
session_start();
header('Content-Type: application/json');

// ==============================
// SIGURNOST
// ==============================
if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Niste prijavljeni']);
    exit;
}

if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'message' => 'Nevažeći CSRF token']);
    exit;
}

// ==============================
// PDO
// ==============================
$host = 'localhost';
$db   = 'hss_web_admin';
$user = 'admin';
$pass = 'admin123';
$charset = 'utf8mb4';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=$charset",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Greška baze']);
    exit;
}

// ==============================
// HELPER: SLUG
// ==============================
function slugify(string $text): string
{
    $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
    $text = preg_replace('~[^a-zA-Z0-9]+~', '-', $text);
    $text = trim($text, '-');
    $text = strtolower($text);
    return $text ?: 'vijest';
}

try {

    // ==============================
    // VALIDACIJA
    // ==============================
    if (empty($_POST['title'])) {
        throw new Exception('Naslov je obavezan');
    }

    $id      = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $title   = trim($_POST['title']);
    $content = $_POST['content'] ?? '';
    $status  = $_POST['status'] ?? 'draft';
    $slug    = slugify($title);

    // ==============================
    // INSERT / UPDATE NEWS
    // ==============================
    if ($id > 0) {

        $stmt = $pdo->prepare("
            UPDATE news 
            SET title = ?, slug = ?, content = ?, status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$title, $slug, $content, $status, $id]);
        $news_id = $id;

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO news (title, slug, content, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([$title, $slug, $content, $status]);
        $news_id = (int)$pdo->lastInsertId();
    }

    // ==============================
    // UPLOAD SLIKA
    // ==============================
    if (!empty($_FILES['images']['name'][0])) {

        // APSOLUTNA PUTANJA NA SERVERU
        $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/news/';

        // WEB PUTANJA (za frontend)
        $webDir = '/uploads/news/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Obriši stare slike SAMO ako dolaze nove
        $pdo->prepare("DELETE FROM news_images WHERE news_id = ?")
            ->execute([$news_id]);

        $allowedExt = ['jpg', 'jpeg', 'png', 'gif'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        foreach ($_FILES['images']['name'] as $i => $name) {

            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }

            if ($_FILES['images']['size'][$i] > $maxSize) {
                continue;
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt)) {
                continue;
            }

            $fileName = time() . '_' . $i . '.' . $ext;
            $fsPath   = $uploadDir . $fileName;
            $webPath  = $webDir . $fileName;

            if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $fsPath)) {

                $stmt = $pdo->prepare("
                    INSERT INTO news_images (news_id, image_path, sort_order)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$news_id, $webPath, $i]);
            }
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Vijest uspješno spremljena',
        'id' => $news_id
    ]);

} catch (Exception $e) {

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
