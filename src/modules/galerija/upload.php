<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once '../../../config/database.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../../admin/login.php");
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$albumi = [];
try {
    $stmt = $pdo->query("SELECT id, naziv FROM galerija_albumi ORDER BY naziv ASC");
    $albumi = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Greška: " . $e->getMessage());
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['files'])) {

    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = 'Nevažeći CSRF token.';
        $message_type = 'error';
    } else {
        $album_id = !empty($_POST['album_id']) ? (int)$_POST['album_id'] : null;
        $files = $_FILES['files'];

        $success_count = 0;
        $errors = [];

        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                $errors[] = "{$files['name'][$i]} - greška pri uploadu (kod: {$files['error'][$i]})";
                continue;
            }

            $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($files['type'][$i], $allowed)) {
                $errors[] = "{$files['name'][$i]} - nepodržan format";
                continue;
            }

            if ($files['size'][$i] > 10 * 1024 * 1024) {
                $errors[] = "{$files['name'][$i]} - prevelika (max 10MB)";
                continue;
            }

            // Apsolutna putanja do upload mape
            $upload_base = $_SERVER['DOCUMENT_ROOT'] . '/sk_glina/uploads/galerija/';
            $target_dir  = $album_id
                ? $upload_base . 'albumi/' . $album_id . '/'
                : $upload_base . 'temp/';

            if (!file_exists($target_dir)) {
                if (!mkdir($target_dir, 0775, true)) {
                    $errors[] = "{$files['name'][$i]} - ne mogu kreirati mapu";
                    continue;
                }
            }

            if (!is_writable($target_dir)) {
                $errors[] = "{$files['name'][$i]} - mapa nije writable: $target_dir";
                continue;
            }

            $extension    = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
            $new_filename = date('Y-m-d_H-i-s') . '_' . uniqid() . '.' . $extension;
            $target_file  = $target_dir . $new_filename;

            if (move_uploaded_file($files['tmp_name'][$i], $target_file)) {
                // Relativna putanja koja se sprema u bazu
                $putanja = 'uploads/galerija/' . ($album_id ? 'albumi/' . $album_id : 'temp') . '/' . $new_filename;

                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO galerija_slike (album_id, putanja, velicina, tip, created_at)
                        VALUES (?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $album_id,
                        $putanja,
                        $files['size'][$i],
                        $files['type'][$i],
                    ]);
                    $success_count++;
                } catch (PDOException $e) {
                    $errors[] = "{$files['name'][$i]} - greška pri spremanju u bazu: " . $e->getMessage();
                    unlink($target_file);
                }
            } else {
                $errors[] = "{$files['name'][$i]} - move_uploaded_file nije uspio (target: $target_file)";
            }
        }

        if ($success_count > 0) {
            $message = "Uspješno uploadano $success_count " . ($success_count === 1 ? 'slika' : 'slika') . ".";
            $message_type = 'success';
        }

        if (!empty($errors)) {
            $message .= ($message ? '<br>' : '') . "Greške:<br>" . implode('<br>', $errors);
            if (!$message_type) $message_type = 'error';
        }

        // Preusmjeri nazad na album ako je upload bio s albuma
        if ($message_type === 'success' && $album_id && isset($_GET['album_id'])) {
            header("Location: album.php?id=" . $album_id);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload slika - Galerija | HSS-web</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .header { background: white; padding: 15px 25px; border-radius: 12px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .header h1 { font-size: 1.5em; color: #2c3e50; display: flex; align-items: center; gap: 10px; }
        .header h1 i { color: #3498db; }
        .header-right { display: flex; align-items: center; gap: 20px; }
        .back-btn { background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none; display: flex; align-items: center; gap: 8px; font-size: 0.9em; transition: all 0.3s; }
        .back-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(52,152,219,0.4); }
        .container { max-width: 800px; margin: 0 auto; }
        .card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .card h2 { color: #2c3e50; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; }
        .card h2 i { color: #3498db; }
        .message { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #2c3e50; }
        .form-group label i { color: #3498db; margin-right: 5px; }
        .form-group select { width: 100%; padding: 10px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 1em; transition: border-color 0.3s; }
        .form-group select:focus { outline: none; border-color: #3498db; }
        .upload-area { border: 2px dashed #3498db; border-radius: 12px; padding: 40px; text-align: center; background: rgba(52,152,219,0.05); margin-bottom: 20px; transition: background 0.3s; }
        .upload-area:hover { background: rgba(52,152,219,0.1); }
        .upload-area i { font-size: 3em; color: #3498db; display: block; margin-bottom: 15px; }
        .upload-area h3 { color: #2c3e50; margin-bottom: 10px; }
        .upload-area p { color: #7f8c8d; margin-bottom: 20px; }
        .upload-area input[type="file"] { padding: 10px; }
        .submit-btn { background: linear-gradient(135deg, #2ecc71, #27ae60); color: white; border: none; padding: 15px 30px; border-radius: 8px; font-weight: 600; font-size: 1.1em; cursor: pointer; width: 100%; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .submit-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(46,204,113,0.4); }
        .info-box { background: #f8f9fa; border-radius: 8px; padding: 15px; margin-top: 20px; }
        .info-box h3 { color: #2c3e50; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
        .info-box ul { list-style: none; padding: 0; }
        .info-box li { margin-bottom: 8px; color: #7f8c8d; display: flex; align-items: center; gap: 8px; }
        .info-box li i { color: #2ecc71; }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-cloud-upload-alt"></i> Upload slika</h1>
        <div class="header-right">
            <span style="color:#2c3e50;"><i class="fas fa-user-circle" style="color:#3498db;"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
            <a href="galerija.php" class="back-btn"><i class="fas fa-arrow-left"></i> Povratak</a>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <h2><i class="fas fa-cloud-upload-alt"></i> Upload novih slika</h2>

            <?php if ($message): ?>
            <div class="message <?= $message_type ?>">
                <?= $message ?>
            </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <div class="form-group">
                    <label><i class="fas fa-folder"></i> Odaberi album</label>
                    <select name="album_id">
                        <option value="">-- Bez albuma (u temp) --</option>
                        <?php foreach ($albumi as $album): ?>
                        <option value="<?= $album['id'] ?>"
                            <?= (isset($_GET['album_id']) && $_GET['album_id'] == $album['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($album['naziv']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="upload-area">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <h3>Odaberite slike za upload</h3>
                    <p>Podržani formati: JPG, PNG, GIF, WEBP (max. 10MB po slici)</p>
                    <input type="file" name="files[]" multiple accept="image/*" required>
                </div>

                <button type="submit" class="submit-btn">
                    <i class="fas fa-upload"></i> Upload slika
                </button>
            </form>

            <div class="info-box">
                <h3><i class="fas fa-info-circle"></i> Informacije</h3>
                <ul>
                    <li><i class="fas fa-check-circle"></i> Slike se spremaju u originalnoj veličini</li>
                    <li><i class="fas fa-check-circle"></i> Maksimalna veličina: 10MB po slici</li>
                    <li><i class="fas fa-check-circle"></i> Dozvoljeni formati: JPG, PNG, GIF, WEBP</li>
                    <li><i class="fas fa-check-circle"></i> Moguće uploadati više slika odjednom</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>