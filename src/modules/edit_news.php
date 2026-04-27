<?php
session_start();
include '../includes/db.php';

// Provjera da li je admin prijavljen
if(!isset($_SESSION['admin_logged_in'])) {
    header('Location: ../login.php');
    exit;
}

// Provjera ID vijesti
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Neispravan ID vijesti.");
}
$news_id = (int)$_GET['id'];

// Dohvati podatke vijesti
$stmt = $pdo->prepare("SELECT * FROM news WHERE id=?");
$stmt->execute([$news_id]);
$news = $stmt->fetch();
if(!$news) die("Vijest nije pronađena.");

// Dohvati slike vijesti
$stmt_img = $pdo->prepare("SELECT * FROM news_images WHERE news_id=? ORDER BY sort_order ASC");
$stmt_img->execute([$news_id]);
$news_images = $stmt_img->fetchAll();

// CSRF token
if(empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$success = false;

// Obrada forme
if($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF provjera
    if(!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Neispravan zahtjev.");
    }

    // Brisanje slika
    if(isset($_POST['delete_images'])) {
        foreach($_POST['delete_images'] as $img_id) {
            $stmt_check = $pdo->prepare("SELECT image_path FROM news_images WHERE id=? AND news_id=?");
            $stmt_check->execute([$img_id, $news_id]);
            $img = $stmt_check->fetch();
            if($img) {
                @unlink(__DIR__ . '/../../uploads/news/' . $img['image_path']);
                $stmt_del = $pdo->prepare("DELETE FROM news_images WHERE id=?");
                $stmt_del->execute([$img_id]);
            }
        }
    }

    // Dohvat podataka iz forme
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
    $category = trim($_POST['category'] ?? '');

    if($title === '') $errors[] = "Naslov je obavezan.";
    if($content === '') $errors[] = "Sadržaj vijesti je obavezan.";

    if(empty($errors)) {
        // Ažuriranje vijesti
        $stmt_update = $pdo->prepare("UPDATE news SET title=?, content=?, status=?, category=?, updated_at=NOW() WHERE id=?");
        $stmt_update->execute([$title, $content, $status, $category, $news_id]);

        // Upload novih slika
        if(!empty($_FILES['images']['name'][0])) {
            $uploadDir = __DIR__ . '/../../uploads/news/';
            foreach($_FILES['images']['name'] as $idx => $name) {
                $tmpName = $_FILES['images']['tmp_name'][$idx];
                $ext = pathinfo($name, PATHINFO_EXTENSION);
                $safeName = uniqid() . '.' . $ext;
                if(move_uploaded_file($tmpName, $uploadDir . $safeName)) {
                    $stmt_img_insert = $pdo->prepare("INSERT INTO news_images (news_id, image_path, sort_order, created_at) VALUES (?, ?, ?, NOW())");
                    $stmt_img_insert->execute([$news_id, $safeName, $idx]);
                }
            }
        }

        $success = true;

        // Ponovno dohvaćanje vijesti i slika
        $stmt->execute([$news_id]);
        $news = $stmt->fetch();
        $stmt_img->execute([$news_id]);
        $news_images = $stmt_img->fetchAll();
    }
}
?>

<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Uredi vijest - Admin Panel</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--primary:#1a2b4c;--secondary:#d32f2f;--light:#f8f9fa;--dark:#212529;--gray:#6c757d;}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Montserrat',sans-serif;background:#f5f5f5;color:var(--dark);min-height:100vh;}
.admin-header{background:var(--primary);color:white;padding:20px 0;position:sticky;top:0;z-index:100;box-shadow:0 2px 10px rgba(0,0,0,0.1);}
.admin-nav{display:flex;justify-content:space-between;align-items:center;max-width:1200px;margin:0 auto;padding:0 20px;}
.admin-nav h1{font-size:1.5rem;}
.admin-actions a{padding:10px 20px;border-radius:6px;text-decoration:none;font-weight:600;font-size:0.9rem;display:inline-flex;align-items:center;gap:8px;}
.btn-primary{background:var(--secondary);color:#fff;}
.btn-outline{background:transparent;border:2px solid var(--primary);color:var(--primary);}
.btn-outline:hover{background:var(--primary);color:#fff;}
.container{max-width:800px;margin:30px auto;padding:20px;background:#fff;border-radius:10px;box-shadow:0 5px 15px rgba(0,0,0,0.1);}
.form-group{margin-bottom:15px;}
.form-group label{display:block;margin-bottom:5px;font-weight:600;}
.form-group input[type="text"], .form-group textarea, .form-group select{width:100%;padding:10px;border:1px solid #ccc;border-radius:6px;font-size:0.9rem;}
.form-group input[type="file"]{border:none;}
.news-images {display:flex; gap:10px; margin-top:10px;}
.news-images img {height:60px; border-radius:4px; object-fit:cover;}
.error{color:red;margin-bottom:10px;}
.success{color:green;margin-bottom:10px;}
</style>
</head>
<body>

<header class="admin-header">
<nav class="admin-nav">
<h1>Hrvatski streličarski savez - <span>Admin Panel</span></h1>
<div class="admin-actions">
    <a href="vijesti.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Povratak</a>
    <a href="../logout.php" class="btn btn-primary"><i class="fas fa-sign-out-alt"></i> Odjava</a>
</div>
</nav>
</header>

<div class="container">
<h2>Uredi vijest</h2>

<?php if(!empty($errors)): ?>
<div class="error"><?php foreach($errors as $e) echo "<div>$e</div>"; ?></div>
<?php endif; ?>

<?php if($success): ?>
<div class="success">Vijest je uspješno ažurirana!</div>
<?php endif; ?>

<form action="" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

    <div class="form-group">
        <label for="title">Naslov</label>
        <input type="text" name="title" id="title" value="<?= htmlspecialchars($news['title']) ?>" required>
    </div>

    <div class="form-group">
        <label for="content">Sadržaj</label>
        <textarea name="content" id="content" rows="8" required><?= htmlspecialchars($news['content']) ?></textarea>
    </div>

    <div class="form-group">
        <label for="category">Kategorija</label>
        <input type="text" name="category" id="category" value="<?= htmlspecialchars($news['category']) ?>">
    </div>

    <div class="form-group">
        <label for="status">Status</label>
        <select name="status" id="status">
            <option value="draft" <?= $news['status'] === 'draft' ? 'selected' : '' ?>>Skica</option>
            <option value="published" <?= $news['status'] === 'published' ? 'selected' : '' ?>>Objavljeno</option>
        </select>
    </div>

    <div class="form-group">
        <label>Postojeće slike</label>
        <div class="news-images">
            <?php foreach($news_images as $img): ?>
            <div>
                <img src="../../uploads/news/<?= htmlspecialchars($img['image_path']) ?>" alt="Slika vijesti">
                <br>
                <label><input type="checkbox" name="delete_images[]" value="<?= $img['id'] ?>"> Obriši</label>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="form-group">
        <label for="images">Dodaj nove slike</label>
        <input type="file" name="images[]" id="images" multiple accept="image/*">
    </div>

    <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Spremi promjene</button>
</form>
</div>

</body>
</html>
