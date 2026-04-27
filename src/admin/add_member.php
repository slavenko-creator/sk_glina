<?php
session_start();
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

if (!isset($_SESSION['username'])) header("Location: login.php");

$body_id = $_GET['body_id'] ?? 0;
if (!$body_id) die("Tijelo nije definirano.");

$host = 'localhost';
$db   = 'hss_web_admin';
$user = 'admin';
$pass = 'admin123';
$charset = 'utf8mb4';

$pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset",$user,$pass,[
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ime_prezime = $_POST['ime_prezime'] ?? '';
    $email = $_POST['email'] ?? '';
    $uloga = $_POST['uloga'] ?? '';
    $mandat = $_POST['mandat'] ?? '';
    $aktivno = isset($_POST['aktivno']) ? 1 : 0;

    if(empty($ime_prezime)) {
        $error = "Ime i prezime su obavezni.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO federation_members (body_id, ime_prezime, email, uloga, mandat, aktivno)
                               VALUES (?,?,?,?,?,?)");
        $stmt->execute([$body_id,$ime_prezime,$email,$uloga,$mandat,$aktivno]);
        $success = "Član dodan.";
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head><meta charset="UTF-8"><title>Dodaj člana</title></head>
<body>
<h2>Dodaj člana tijela</h2>
<?php if($error) echo "<p style='color:red;'>$error</p>"; ?>
<?php if($success) echo "<p style='color:green;'>$success</p>"; ?>
<form method="POST">
    <label>Ime i prezime:</label><br>
    <input type="text" name="ime_prezime" required><br>
    <label>Email:</label><br>
    <input type="email" name="email"><br>
    <label>Uloga:</label><br>
    <input type="text" name="uloga"><br>
    <label>Mandat (npr. 2024-2028):</label><br>
    <input type="text" name="mandat"><br>
    <label>Aktivno:</label>
    <input type="checkbox" name="aktivno" checked><br><br>
    <button type="submit">Dodaj člana</button>
</form>
<a href="dashboard.php">Nazad na Dashboard</a>
</body>
</html>
