<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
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

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset",$user,$pass,[
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Ne mogu se spojiti na bazu: " . $e->getMessage());
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $naziv = $_POST['naziv'] ?? '';
    $opis  = $_POST['opis'] ?? '';
    $tip   = $_POST['tip'] ?? '';
    $aktivno = isset($_POST['aktivno']) ? 1 : 0;
    $sort_order = $_POST['sort_order'] ?? 0;

    if (empty($naziv)) {
        $error = "Naziv tijela je obavezan.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO federation_bodies (naziv, opis, tip, aktivno, sort_order)
                                   VALUES (?,?,?,?,?)");
            $stmt->execute([$naziv,$opis,$tip,$aktivno,$sort_order]);
            $success = "Novo tijelo dodano.";
        } catch (PDOException $e) {
            $error = "Greška pri dodavanju: ".$e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<title>Dodaj tijelo - Admin</title>
</head>
<body>
<h2>Dodaj novo tijelo</h2>
<?php if($error) echo "<p style='color:red;'>$error</p>"; ?>
<?php if($success) echo "<p style='color:green;'>$success</p>"; ?>
<form method="POST">
    <label>Naziv tijela:</label><br>
    <input type="text" name="naziv" required><br>
    <label>Opis:</label><br>
    <textarea name="opis"></textarea><br>
    <label>Tip tijela:</label><br>
    <input type="text" name="tip"><br>
    <label>Sort order (redoslijed prikaza):</label><br>
    <input type="number" name="sort_order" value="0"><br>
    <label>Aktivno:</label>
    <input type="checkbox" name="aktivno" checked><br><br>
    <button type="submit">Dodaj tijelo</button>
</form>
<a href="dashboard.php">Nazad na Dashboard</a>
</body>
</html>
