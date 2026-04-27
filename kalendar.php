<?php
// /var/www/html/hss-web/kalendar.php
// Wrapper za kalendar modul

// Osiguraj da je session pokrenut (za CSRF)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Učitaj zajedničku PDO konekciju
require_once __DIR__ . '/config/database.php';

// Učitaj funkcije (ako postoje)
if (file_exists(__DIR__ . '/functions.php')) {
    require_once __DIR__ . '/functions.php';
}

// Definiraj putanju do modula
$modulePath = __DIR__ . '/modules/kalendar/kalendar.php';

// Provjeri postoji li modul
if (!file_exists($modulePath)) {
    die('<div style="padding:20px;color:red;background:#fee;border:1px solid #f00;border-radius:5px;">
         <strong>Greška:</strong> Kalendar modul nije pronađen na putanji: ' . htmlspecialchars($modulePath) . '
         <br><br>Molimo kontaktirajte administratora.
         </div>');
}

// Učitaj modul (on će koristiti $pdo iz configa)
include $modulePath;
?>