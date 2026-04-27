<?php
// /var/www/html/hss-web/reprezentacija.php
// WRAPPER ZA REPREZENTACIJA MODUL

// Osiguraj da je session pokrenut (za CSRF)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Učitaj zajedničku PDO konekciju
require_once __DIR__ . '/config/database.php';

// Definiraj putanju do modula
$modulePath = __DIR__ . '/src/modules/reprezentacija/reprezentacija.php';

// Provjeri postoji li modul
if (!file_exists($modulePath)) {
    die('<div style="padding:20px;color:red;background:#fee;border:1px solid #f00;border-radius:5px;">
         <strong>Greška:</strong> Reprezentacija modul nije pronađen na putanji: ' . htmlspecialchars($modulePath) . '
         </div>');
}

// Učitaj modul (on će koristiti $pdo iz configa)
include $modulePath;
?>