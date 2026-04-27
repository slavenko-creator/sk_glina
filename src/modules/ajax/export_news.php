<?php
session_start();
require_once __DIR__ . '/../../admin/db_connection.php';

// Provjera sesije
if (!isset($_SESSION['username'])) {
    header('HTTP/1.0 403 Forbidden');
    exit;
}

// Dohvati filtere iz GET parametara
$where_conditions = [];
$params = [];

$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$category = $_GET['category'] ?? '';

if (!empty($search)) {
    $where_conditions[] = "(title LIKE ? OR content LIKE ? OR summary LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($status) && in_array($status, ['draft', 'published', 'archived'])) {
    $where_conditions[] = "status = ?";
    $params[] = $status;
}

if (!empty($category)) {
    $where_conditions[] = "category = ?";
    $params[] = $category;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

try {
    $sql = "SELECT * FROM news $where_clause ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $news_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generiraj CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="vijesti_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Header
    fputcsv($output, [
        'ID', 
        'Naslov', 
        'Sažetak', 
        'Status', 
        'Kategorija', 
        'Autor', 
        'Tagovi', 
        'Kreirano', 
        'Ažurirano'
    ]);
    
    // Podaci
    foreach ($news_list as $news) {
        fputcsv($output, [
            $news['id'],
            $news['title'],
            $news['summary'],
            $news['status'] == 'draft' ? 'Nacrt' : ($news['status'] == 'published' ? 'Objavljeno' : 'Arhivirano'),
            $news['category'],
            $news['author'],
            $news['tags'],
            date('d.m.Y. H:i', strtotime($news['created_at'])),
            $news['updated_at'] ? date('d.m.Y. H:i', strtotime($news['updated_at'])) : ''
        ]);
    }
    
    fclose($output);
    
} catch (PDOException $e) {
    echo "Greška pri izvozu: " . $e->getMessage();
}
?>