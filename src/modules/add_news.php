<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ../login.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title   = trim($_POST['title']);
    $content = trim($_POST['content']);

    if ($title === '' || $content === '') {
        $error = 'Naslov i sadržaj su obavezni.';
    } else {

        $pdo->beginTransaction();

        try {
            // 1️⃣ spremi vijest
            $stmt = $pdo->prepare("
                INSERT INTO news (title, content, status, created_at)
                VALUES (?, ?, 'published', NOW())
            ");
            $stmt->execute([$title, $content]);

            $newsId = $pdo->lastInsertId();

            // 2️⃣ upload slike
            if (!empty($_FILES['image']['name'])) {

                $uploadDir = __DIR__ . '/../../uploads/news/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg','jpeg','png','webp'];

                if (!in_array($ext, $allowed)) {
                    throw new Exception('Nedozvoljen format slike.');
                }

                $filename = uniqid('news_', true) . '.' . $ext;
                $target   = $uploadDir . $filename;

                if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                    throw new Exception('Greška kod uploada slike.');
                }

                // 3️⃣ spremi ime slike u bazu
                $stmtImg = $pdo->prepare("
                    INSERT INTO news_images (news_id, image_path, sort_order)
                    VALUES (?, ?, 0)
                ");
                $stmtImg->execute([$newsId, $filename]);
            }

            $pdo->commit();
            header('Location: vijesti.php');
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<title>Dodaj vijest</title>
<style>
body{font-family:Arial;background:#f4f6f9}
.form{max-width:700px;margin:40px auto;background:#fff;padding:20px;border-radius:8px}
input,textarea{width:100%;padding:10px;margin-bottom:10px}
.preview img{max-height:150px;margin-top:10px;border-radius:6px}
button{padding:10px 20px}
.error{color:red;margin-bottom:10px}
</style>
</head>
<body>

<div class="form">
<h2>Dodaj vijest</h2>

<?php if ($error): ?>
<div class="error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">

<input type="text" name="title" placeholder="Naslov" required>

<textarea name="content" rows="6" placeholder="Sadržaj vijesti" required></textarea>

<input type="file" name="image" accept="image/*" onchange="previewImage(this)">

<div class="preview" id="preview"></div>

<button type="submit">Spremi vijest</button>

</form>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('preview');
    preview.innerHTML = '';

    if (input.files && input.files[0]) {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(input.files[0]);
        preview.appendChild(img);
    }
}
</script>

</body>
</html>
