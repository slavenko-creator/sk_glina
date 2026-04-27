<?php
session_start();
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$host = 'localhost';
$db   = 'hss_web_admin';
$user = 'admin';
$pass = 'admin123';
$charset = 'utf8mb4';

$body_id = $_GET['id'] ?? 0;
if (!$body_id) die("ID tijela nije definiran.");

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset",$user,$pass,[
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Ne mogu se spojiti: ".$e->getMessage());
}

$error = '';
$success = '';

// Dohvati postojeće podatke
$stmt = $pdo->prepare("SELECT * FROM federation_bodies WHERE id=?");
$stmt->execute([$body_id]);
$body = $stmt->fetch();
if (!$body) die("Tijelo ne postoji.");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $naziv = $_POST['naziv'] ?? '';
    $opis  = $_POST['opis'] ?? '';
    $tip   = $_POST['tip'] ?? '';
    $aktivno = isset($_POST['aktivno']) ? 1 : 0;
    $sort_order = $_POST['sort_order'] ?? 0;

    if (empty($naziv)) {
        $error = "Naziv je obavezan.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE federation_bodies SET naziv=?, opis=?, tip=?, aktivno=?, sort_order=? WHERE id=?");
            $stmt->execute([$naziv,$opis,$tip,$aktivno,$sort_order,$body_id]);
            $success = "Tijelo ažurirano.";
            // ponovno dohvaćamo podatke
            $stmt = $pdo->prepare("SELECT * FROM federation_bodies WHERE id=?");
            $stmt->execute([$body_id]);
            $body = $stmt->fetch();
        } catch (PDOException $e) {
            $error = "Greška: ".$e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<title>Uredi tijelo - Admin</title>
</head>
<body>
<h2>Uredi tijelo</h2>
<?php if($error) echo "<p style='color:red;'>$error</p>"; ?>
<?php if($success) echo "<p style='color:green;'>$success</p>"; ?>
<form method="POST">
    <label>Naziv:</label><br>
    <input type="text" name="naziv" value="<?=htmlspecialchars($body['naziv'])?>" required><br>
    <label>Opis:</label><br>
    <textarea name="opis"><?=htmlspecialchars($body['opis'])?></textarea><br>
    <label>Tip:</label><br>
    <input type="text" name="tip" value="<?=htmlspecialchars($body['tip'])?>"><br>
    <label>Sort order:</label><br>
    <input type="number" name="sort_order" value="<?=htmlspecialchars($body['sort_order'])?>"><br>
    <label>Aktivno:</label>
    <input type="checkbox" name="aktivno" <?= $body['aktivno'] ? 'checked' : '' ?>><br><br>
    <button type="submit">Spremi izmjene</button>
</form>
<a href="dashboard.php">Nazad na Dashboard</a>
</body>
</html>
