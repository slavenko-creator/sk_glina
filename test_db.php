<?php
echo "<pre>";

// Test 1: Provjera sesije
session_start();
echo "1. SESSION: ";
print_r($_SESSION);
echo "\n";

// Test 2: Provjera putanje
$path1 = __DIR__ . '/src/admin/db_connection.php';
$path2 = __DIR__ . '/admin/db_connection.php';
echo "2. Path 1 exists: " . (file_exists($path1) ? 'YES' : 'NO') . "\n";
echo "3. Path 2 exists: " . (file_exists($path2) ? 'YES' : 'NO') . "\n";
echo "4. Current dir: " . __DIR__ . "\n";

// Test 3: Provjera baze
if (file_exists($path1)) {
    require_once $path1;
    echo "5. Database connection: SUCCESS\n";
    
    // Test query
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM news_images");
        $result = $stmt->fetch();
        echo "6. News images count: " . $result['count'] . "\n";
    } catch (Exception $e) {
        echo "6. Query error: " . $e->getMessage() . "\n";
    }
} else {
    echo "5. Database connection: FAILED\n";
}
?>