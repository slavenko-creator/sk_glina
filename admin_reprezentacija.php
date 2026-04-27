<?php
// /var/www/html/hss-web/admin_reprezentacija.php
// Wrapper za reprezentacija admin panel

$modulePath = __DIR__ . '/src/modules/reprezentacija/index.php';

if (file_exists($modulePath)) {
    include $modulePath;
} else {
    echo '<div style="padding:20px; color:red; font-family: sans-serif;">';
    echo '<h3>Greška</h3>';
    echo 'Admin panel reprezentacije nije pronađen!';
    echo '</div>';
}
?>