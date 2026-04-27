<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Niste prijavljeni']);
    exit;
}

// CSRF zaštita
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'message' => 'CSRF token nevažeći']);
    exit;
}

require_once 'db_connection.php'; // Povezivanje s bazom

try {
    $stmt = $pdo->prepare("
        UPDATE about_federation SET 
            naziv_saveza = ?,
            kratki_opis = ?,
            misija = ?,
            vizija = ?,
            povijest = ?,
            ciljevi = ?,
            kontakt_podaci = ?,
            updated_at = NOW()
        WHERE id = 1
    ");
    
    $stmt->execute([
        $_POST['naziv'] ?? '',
        $_POST['opis'] ?? '',
        $_POST['misija'] ?? '',
        $_POST['vizija'] ?? '',
        $_POST['povijest'] ?? '',
        $_POST['ciljevi'] ?? '',
        $_POST['kontakt'] ?? ''
    ]);
    
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>