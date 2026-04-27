<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$upload_dir = dirname(__DIR__, 2) . '/uploads/logos/';

echo "<h2>TEST UPLOADA</h2>";

// Kreiraj folder ako ne postoji
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
    echo "Kreiran folder: " . $upload_dir . "<br>";
}

echo "Folder: " . $upload_dir . "<br>";
echo "Folder postoji: " . (is_dir($upload_dir) ? 'DA' : 'NE') . "<br>";
echo "Folder je zapisiv: " . (is_writable($upload_dir) ? 'DA' : 'NE') . "<br>";
echo "<hr>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>REZULTAT UPLOADA:</h3>";
    
    echo "<pre>";
    print_r($_FILES);
    echo "</pre>";
    
    if (isset($_FILES['test_file']) && $_FILES['test_file']['error'] === UPLOAD_ERR_OK) {
        $filename = time() . '_' . $_FILES['test_file']['name'];
        $target = $upload_dir . $filename;
        
        echo "Cilj: " . $target . "<br>";
        
        if (move_uploaded_file($_FILES['test_file']['tmp_name'], $target)) {
            echo "<span style='color:green'>USPJEH! File spremljen: " . $target . "</span><br>";
            echo "<img src='/uploads/logos/" . $filename . "' style='max-width:200px;'><br>";
        } else {
            echo "<span style='color:red'>GRESKA! move_uploaded_file ne radi!</span><br>";
            echo "Zadnja PHP greška: " . print_r(error_get_last(), true) . "<br>";
        }
    } else {
        $error_code = $_FILES['test_file']['error'] ?? 'Nema file-a';
        echo "<span style='color:red'>Greška pri uploadu. Kod: " . $error_code . "</span><br>";
    }
}
?>

<form method="post" enctype="multipart/form-data">
    <input type="file" name="test_file" required>
    <button type="submit">TEST UPLOAD</button>
</form>

<?php
// Listaj postojeće fajlove
echo "<h3>Postojeći fajlovi u folderu:</h3>";
if (is_dir($upload_dir)) {
    $files = scandir($upload_dir);
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            echo "- " . $file . "<br>";
        }
    }
}
?>