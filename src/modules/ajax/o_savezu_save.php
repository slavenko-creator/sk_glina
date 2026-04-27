<?php
// /var/www/html/hss-web/src/modules/ajax/o_savezu_save.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Niste prijavljeni']);
    exit;
}

// PDO konekcija
$host = 'localhost';
$db   = 'hss_web_admin';
$user = 'admin';
$pass = 'admin123';
$charset = 'utf8mb4';

try {
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Greška baze: ' . $e->getMessage()]);
    exit;
}

// Dobij JSON podatke
$input = json_decode(file_get_contents('php://input'), true);

if (isset($input['action'])) {
    $action = $input['action'];
    
    switch ($action) {
        case 'add_body':
            $stmt = $pdo->prepare("INSERT INTO federation_bodies (naziv, sort_order) VALUES (?, ?)");
            $stmt->execute([$input['naziv'], 999]);
            echo json_encode(['success' => true, 'message' => 'Tijelo dodano']);
            break;
            
        case 'edit_body':
            $stmt = $pdo->prepare("UPDATE federation_bodies SET naziv = ? WHERE id = ?");
            $stmt->execute([$input['naziv'], $input['id']]);
            echo json_encode(['success' => true, 'message' => 'Tijelo ažurirano']);
            break;
            
        case 'add_member':
            $stmt = $pdo->prepare("INSERT INTO federation_members (federation_body_id, ime_prezime, funkcija, email, telefon, aktivno) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $input['body_id'],
                $input['ime_prezime'],
                $input['funkcija'],
                $input['email'],
                $input['telefon'],
                $input['aktivno']
            ]);
            echo json_encode(['success' => true, 'message' => 'Član dodan']);
            break;
            
        case 'edit_member':
            $stmt = $pdo->prepare("UPDATE federation_members SET ime_prezime = ?, funkcija = ?, email = ?, telefon = ?, aktivno = ? WHERE id = ?");
            $stmt->execute([
                $input['ime_prezime'],
                $input['funkcija'],
                $input['email'],
                $input['telefon'],
                $input['aktivno'],
                $input['id']
            ]);
            echo json_encode(['success' => true, 'message' => 'Član ažuriran']);
            break;
            
        default:
            // Ažuriranje osnovnih podataka
            $stmt = $pdo->prepare("UPDATE about_federation SET 
                naziv_saveza = ?, 
                kratki_opis = ?, 
                misija = ?, 
                vizija = ?, 
                povijest = ?, 
                ciljevi = ?, 
                kontakt_podaci = ? 
                WHERE id = 1");
            $stmt->execute([
                $input['naziv_saveza'] ?? '',
                $input['kratki_opis'] ?? '',
                $input['misija'] ?? '',
                $input['vizija'] ?? '',
                $input['povijest'] ?? '',
                $input['ciljevi'] ?? '',
                $input['kontakt_podaci'] ?? ''
            ]);
            echo json_encode(['success' => true, 'message' => 'Podaci spremljeni']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Nedostaje akcija']);
}
?>