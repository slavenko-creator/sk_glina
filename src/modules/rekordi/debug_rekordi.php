<?php
session_start();

// Direktna PDO konekcija na hss_website bazu
$host = 'localhost';
$db   = 'hss_website';
$user = 'admin';
$pass = 'admin123';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

echo "<h1>DEBUG - PDF Rekordi</h1>";
echo "<h3>Provjera baze: $db</h3>";

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    echo "<p style='color:green'>✓ PDO konekcija uspješna</p>";
    
    // 1. Provjeri da li tablica postoji
    $stmt = $pdo->query("SHOW TABLES LIKE 'rekordi_pdf'");
    $table_exists = $stmt->rowCount() > 0;
    
    if ($table_exists) {
        echo "<p style='color:green'>✓ Tablica 'rekordi_pdf' postoji</p>";
        
        // 2. Prikaži sve zapise u tablici
        $sql = "SELECT * FROM rekordi_pdf ORDER BY uploaded_at DESC";
        $stmt = $pdo->query($sql);
        $all_records = $stmt->fetchAll();
        
        echo "<h3>Svi zapisi u tablici (" . count($all_records) . "):</h3>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Disciplina</th><th>Filename</th><th>Original Name</th><th>File Path</th><th>is_active</th><th>Uploaded At</th><th>File Exists</th></tr>";
        
        foreach ($all_records as $record) {
            $file_exists = file_exists(__DIR__ . '/' . $record['file_path']) ? 'DA' : 'NE';
            $is_active = isset($record['is_active']) ? $record['is_active'] : 'N/A';
            
            echo "<tr>";
            echo "<td>{$record['id']}</td>";
            echo "<td>{$record['discipline']}</td>";
            echo "<td>{$record['filename']}</td>";
            echo "<td>{$record['original_name']}</td>";
            echo "<td>{$record['file_path']}</td>";
            echo "<td>{$is_active}</td>";
            echo "<td>{$record['uploaded_at']}</td>";
            echo "<td style='color:" . ($file_exists == 'DA' ? 'green' : 'red') . "'>{$file_exists}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // 3. Prikaži SQL query koji koristimo u frontendu
        echo "<h3>SQL Query koji koristimo:</h3>";
        $sql = "SELECT r1.* FROM rekordi_pdf r1 
                INNER JOIN (
                    SELECT discipline, MAX(uploaded_at) as latest_date 
                    FROM rekordi_pdf 
                    WHERE is_active = 1
                    GROUP BY discipline
                ) r2 ON r1.discipline = r2.discipline AND r1.uploaded_at = r2.latest_date
                WHERE r1.is_active = 1
                ORDER BY FIELD(r1.discipline, 'COMPOUND_BOW', 'RECURVE_BOW', 'BAREBOW', 'TRADITIONAL', 'LONGBOW')";
        
        echo "<pre>" . htmlspecialchars($sql) . "</pre>";
        
        // 4. Izvrši ovaj query
        echo "<h3>Rezultati query-ja:</h3>";
        try {
            $stmt = $pdo->query($sql);
            $results = $stmt->fetchAll();
            
            if (count($results) > 0) {
                echo "<p style='color:green'>✓ Query vraća " . count($results) . " rezultata</p>";
                echo "<pre>" . print_r($results, true) . "</pre>";
            } else {
                echo "<p style='color:orange'>✗ Query ne vraća rezultate. Mogući razlozi:</p>";
                echo "<ul>";
                echo "<li>1. Nema zapisa s is_active = 1</li>";
                echo "<li>2. Kolona is_active ne postoji u tablici</li>";
                echo "<li>3. Nema zapisa u tablici</li>";
                echo "</ul>";
            }
            
        } catch (Exception $e) {
            echo "<p style='color:red'>✗ Greška pri query-ju: " . $e->getMessage() . "</p>";
            
            // Probajte jednostavniji query
            echo "<h3>Probajte jednostavniji query:</h3>";
            $simple_sql = "SELECT * FROM rekordi_pdf ORDER BY discipline, uploaded_at DESC";
            try {
                $stmt = $pdo->query($simple_sql);
                $simple_results = $stmt->fetchAll();
                echo "<p>Simple query vraća: " . count($simple_results) . " rezultata</p>";
                echo "<pre>" . print_r($simple_results, true) . "</pre>";
            } catch (Exception $e2) {
                echo "<p>Simple query također ne radi: " . $e2->getMessage() . "</p>";
            }
        }
        
    } else {
        echo "<p style='color:red'>✗ Tablica 'rekordi_pdf' ne postoji u bazi $db</p>";
    }
    
} catch (\PDOException $e) {
    echo "<p style='color:red'>✗ PDO greška: " . $e->getMessage() . "</p>";
}

// 5. Provjeri direktorij
echo "<h3>Provjera direktorija:</h3>";
$upload_dir = __DIR__ . '/PDF_rekordi/';
echo "<p>Put do direktorija: " . $upload_dir . "</p>";
echo "<p>Direktorij postoji: " . (is_dir($upload_dir) ? 'DA' : 'NE') . "</p>";

if (is_dir($upload_dir)) {
    echo "<p>Sadržaj direktorija:</p>";
    $files = scandir($upload_dir);
    echo "<ul>";
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $full_path = $upload_dir . $file;
            echo "<li>$file - " . filesize($full_path) . " bytes - " . 
                 date('d.m.Y H:i:s', filemtime($full_path)) . "</li>";
        }
    }
    echo "</ul>";
}

// 6. Provjeri strukturu tablice
echo "<h3>Struktura tablice rekordi_pdf:</h3>";
try {
    $stmt = $pdo->query("DESCRIBE rekordi_pdf");
    $structure = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($structure as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "<td>{$column['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "<p>Ne mogu dohvatiti strukturu tablice: " . $e->getMessage() . "</p>";
}
?>