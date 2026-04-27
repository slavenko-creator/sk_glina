<?php
session_start();
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

if (!isset($_SESSION['username'])) header("Location: login.php");

$member_id = $_GET['id'] ?? 0;
if(!$member_id) die("ID člana nije definiran.");

$host = 'localhost';
$db   = 'hss_web_admin';
$user = 'admin';
$pass = 'admin123';
$charset = 'utf8mb4';

$pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset",$user,$pass,[
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

$stmt = $pdo->prepare("SELECT * FROM federation_members WHERE id=?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();
if(!$member) die("Član ne postoji.");

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ime_prezime = $_POST['ime_prezime'] ?? '';
    $email = $_POST['email'] ?? '';
    $uloga = $_POST['uloga'] ?? '';
    $mandat = $_POST['mandat'] ?? '';
    $aktivno = isset($_POST['aktivno']) ? 1 : 0;

    if(empty($ime_prezime)) $error = "Ime i prezime obavezno.";
    else {
        $stmt = $pdo->prepare("UPDATE federation_members SET ime_prezime=?, email=?, uloga=?, mandat=?, aktivno=? WHERE id=?");
        $stmt->execute([$ime_prezime,$email,$uloga,$mandat,$aktivno,$member_id]);
        $success = "Član ažuriran.";
        $stmt = $pdo->prepare("SELECT * FROM federation_members WHERE id=?");
        $stmt->execute([$member_id]);
        $member = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head><meta charset="UTF-8"><title>Uredi člana</title></head>
<body>
<h2>Uredi člana</h2>
<?php if($error) echo "<p style='color:red;'>$error</p>"; ?>
<?php if($success) echo "<p style='color:green;'>$success</p>"; ?>
<form method="POST">
    <label>Ime i prezime:</label><br>
    <input type="text" name="ime_prezime" value="<?=htmlspecialchars($member['ime_prezime'])?>" required><br>
    <label>Email:</label><br>
    <input type="email" name="email" value="<?=htmlspecialchars($member['email'])?>"><br>
    <label>Uloga:</label><br>
    <input type="text" name="uloga" value="<?=htmlspecialchars($member['uloga'])?>"><br>
    <label>Mandat:</label><br>
    <input type="text" name="mandat" value="<?=htmlspecialchars($member['mandat'])?>"><br>
    <label>Aktivno:</label>
    <input type="checkbox" name="aktivno" <?= $member['aktivno'] ? 'checked' : '' ?>><br><br>
    <button type="submit">Spremi izmjene</button>
</form>
<a href="dashboard.php">Nazad na Dashboard</a>
</body>
</html>
