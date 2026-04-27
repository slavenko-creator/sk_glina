<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

/* ===============================
   CSRF PROVJERA
================================ */
if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'CSRF token nevaljan']);
    exit;
}

/* ===============================
   PODACI IZ FORME
================================ */
$id       = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$title    = trim($_POST['title'] ?? '');
$summary  = trim($_POST['summary'] ?? '');
$status   = $_POST['status'] ?? 'draft';
$content  = trim($_POST['content'] ?? '');
$author   = $_SESSION['username'] ?? 'admin';
$authorId = $_SESSION['user_id'] ?? 1;

$category = '';
if (!empty($_POST['category_manual'])) {
    $category = trim($_POST['category_manual']);
} elseif (!empty($_POST['category'])) {
    $category = trim($_POST['category']);
}

if ($title === '' || $content === '') {
    echo json_encode(['success' => false, 'message' => 'Naslov i sadržaj su obavezni']);
    exit;
}

/* ===============================
   SPREMANJE VIJESTI
================================ */
try {
    if ($id > 0) {
        $stmt = $pdo->prepare("
            UPDATE news SET
                title = :title,
                summary = :summary,
                status = :status,
                category = :category,
                content = :content,
                author = :author,
                author_id = :author_id,
                updated_at = NOW()
            WHERE id = :id
        ");
        $stmt->execute([
            ':title'     => $title,
            ':summary'   => $summary,
            ':status'    => $status,
            ':category'  => $category,
            ':content'   => $content,
            ':author'    => $author,
            ':author_id' => $authorId,
            ':id'        => $id
        ]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO news
                (title, summary, status, category, content, author, author_id, created_at, updated_at)
            VALUES
                (:title, :summary, :status, :category, :content, :author, :author_id, NOW(), NOW())
        ");
        $stmt->execute([
            ':title'     => $title,
            ':summary'   => $summary,
            ':status'    => $status,
            ':category'  => $category,
            ':content'   => $content,
            ':author'    => $author,
            ':author_id' => $authorId
        ]);

        $id = (int)$pdo->lastInsertId();
    }

    /* ===============================
       UPLOAD I KREIRANJE MINIJATURE ZA NASLOVNU SLIKU
    ================================ */
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = UPLOAD_DIR;
        $tmpName   = $_FILES['image']['tmp_name'];
        $origName  = $_FILES['image']['name'];
        $ext       = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'message' => 'Nedozvoljen format slike (dozvoljeno: JPG, PNG, WebP)']);
            exit;
        }

        // Ime fajla: news_ID_random.EXT
        $fileName    = 'news_' . $id . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetPath  = $uploadDir . $fileName;
        $thumbPath   = $uploadDir . 'thumb_' . $fileName;

        // Pomakni original
        if (!move_uploaded_file($tmpName, $targetPath)) {
            echo json_encode(['success' => false, 'message' => 'Greška pri spremanju slike']);
            exit;
        }

        // Kreiraj minijaturu
        createImageThumbnail($targetPath, $thumbPath, 300, 200);

        // Obriši staru sliku ako postoji
        $stmt = $pdo->prepare("SELECT featured_image FROM news WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $oldImage = $stmt->fetchColumn();

        if ($oldImage) {
            $oldPath = $uploadDir . $oldImage;
            $oldThumb = $uploadDir . 'thumb_' . $oldImage;
            if (file_exists($oldPath)) unlink($oldPath);
            if (file_exists($oldThumb)) unlink($oldThumb);
        }

        // Update baze sa novim imenom fajla
        $stmt = $pdo->prepare("
            UPDATE news 
            SET 
                image = 1,
                featured_image = :file
            WHERE id = :id
        ");
        $stmt->execute([
            ':file' => $fileName,
            ':id'   => $id
        ]);
    }

    /* ===============================
       UPLOAD GALERIJSKIH SLIKA (više slika)
    ================================ */
    if (!empty($_FILES['gallery_images']) && is_array($_FILES['gallery_images']['name'])) {
        $uploadDir = UPLOAD_DIR;
        $uploadedGalleryImages = [];
        $sortOrder = 0;
        
        // Prvo dohvati trenutni maksimalni sort_order za ovu vijest
        $stmt = $pdo->prepare("SELECT MAX(sort_order) as max_sort FROM news_images WHERE news_id = :news_id");
        $stmt->execute([':news_id' => $id]);
        $maxSortResult = $stmt->fetch(PDO::FETCH_ASSOC);
        $sortOrder = $maxSortResult['max_sort'] !== null ? (int)$maxSortResult['max_sort'] + 1 : 0;
        
        // Prođi kroz sve odabrane galerijske slike
        for ($i = 0; $i < count($_FILES['gallery_images']['name']); $i++) {
            if ($_FILES['gallery_images']['error'][$i] === UPLOAD_ERR_OK) {
                $tmpName  = $_FILES['gallery_images']['tmp_name'][$i];
                $origName = $_FILES['gallery_images']['name'][$i];
                $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                if (!in_array($ext, $allowed)) {
                    continue; // Preskoči nedozvoljene formate
                }
                
                // Provjeri veličinu slike (max 10MB)
                $maxSize = 10 * 1024 * 1024; // 10MB
                $fileSize = $_FILES['gallery_images']['size'][$i];
                if ($fileSize > $maxSize) {
                    error_log("Slika prevelika: {$origName} ({$fileSize} bytes)");
                    continue;
                }
                
                // Generiši jedinstveno ime fajla
                $uniqueId = bin2hex(random_bytes(8));
                $fileName = 'gallery_' . $id . '_' . $uniqueId . '.' . $ext;
                $targetPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($tmpName, $targetPath)) {
                    // Kreiraj minijaturu
                    $thumbPath = $uploadDir . 'thumb_' . $fileName;
                    createImageThumbnail($targetPath, $thumbPath, 300, 200);
                    
                    // Spremi u bazu
                    $stmt = $pdo->prepare("
                        INSERT INTO news_images 
                            (news_id, image_path, sort_order, created_at, is_featured)
                        VALUES 
                            (:news_id, :image_path, :sort_order, NOW(), 0)
                    ");
                    $stmt->execute([
                        ':news_id'    => $id,
                        ':image_path' => $fileName,
                        ':sort_order' => $sortOrder
                    ]);
                    
                    $uploadedGalleryImages[] = [
                        'name' => $fileName,
                        'size' => $fileSize,
                        'sort' => $sortOrder
                    ];
                    
                    $sortOrder++; // Povećaj za sljedeću sliku
                } else {
                    error_log("Greška pri uploadu galerijske slike: {$origName}");
                }
            }
        }
        
        if (!empty($uploadedGalleryImages)) {
            error_log("Uploadano " . count($uploadedGalleryImages) . " galerijskih slika za vijest ID: $id");
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Vijest spremljena' . 
                    (isset($uploadedGalleryImages) ? ' (' . count($uploadedGalleryImages) . ' galerijskih slika dodano)' : ''),
        'id'      => $id
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/* ===============================
   FUNKCIJA ZA MINIJATURE (ISPRAVLJENA)
================================ */
function createImageThumbnail($source, $destination, $maxWidth, $maxHeight) {
    // Provjeri da li fajl postoji
    if (!file_exists($source)) {
        error_log("Source file does not exist: $source");
        return false;
    }
    
    $info = @getimagesize($source);
    if (!$info) {
        error_log("Cannot get image size: $source");
        return false;
    }
    
    list($origWidth, $origHeight, $type) = $info;
    
    // Učitaj sliku
    switch ($type) {
        case IMAGETYPE_JPEG: 
            $image = @imagecreatefromjpeg($source);
            break;
        case IMAGETYPE_PNG:  
            $image = @imagecreatefrompng($source);
            break;
        case IMAGETYPE_WEBP: 
            $image = @imagecreatefromwebp($source);
            break;
        default: 
            error_log("Unsupported image type: $type");
            return false;
    }
    
    if (!$image) {
        error_log("Failed to create image from source: $source");
        return false;
    }
    
    // Izračunaj nove dimenzije
    $ratio = $origWidth / $origHeight;
    
    if ($maxWidth / $maxHeight > $ratio) {
        $newWidth = $maxHeight * $ratio;
        $newHeight = $maxHeight;
    } else {
        $newWidth = $maxWidth;
        $newHeight = $maxWidth / $ratio;
    }
    
    // Kreiraj novu sliku
    $thumb = imagecreatetruecolor((int)$newWidth, (int)$newHeight);
    
    // Postavi pozadinu za PNG
    if ($type == IMAGETYPE_PNG) {
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
        imagefilledrectangle($thumb, 0, 0, (int)$newWidth, (int)$newHeight, $transparent);
    } else {
        // Bijela pozadina za JPG/WebP
        $white = imagecolorallocate($thumb, 255, 255, 255);
        imagefill($thumb, 0, 0, $white);
    }
    
    // Kopiraj i resize
    imagecopyresampled(
        $thumb, $image, 
        0, 0, 0, 0, 
        (int)$newWidth, (int)$newHeight, 
        $origWidth, $origHeight
    );
    
    // Spremi
    $success = false;
    switch ($type) {
        case IMAGETYPE_JPEG: 
            $success = imagejpeg($thumb, $destination, 85);
            break;
        case IMAGETYPE_PNG:  
            $success = imagepng($thumb, $destination, 8);
            break;
        case IMAGETYPE_WEBP: 
            $success = imagewebp($thumb, $destination, 85);
            break;
    }
    
    // Oslobodi memoriju
    imagedestroy($image);
    imagedestroy($thumb);
    
    if (!$success) {
        error_log("Failed to save thumbnail to: $destination");
        return false;
    }
    
    // Postavi dozvole
    chmod($destination, 0644);
    
    return true;
}
?>