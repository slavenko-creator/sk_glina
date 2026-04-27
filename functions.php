<?php
// /var/www/html/hss-web/functions.php

/**
 * Generira CSRF token za formu
 * @return string HTML input s tokenom
 */
function csrf_field() {
    // Provjeri jel token postoji (generirali smo ga u index.php)
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

/**
 * Provjerava CSRF token
 * @param string $token Token iz POST podataka
 * @return bool True ako je token valjan
 */
function verify_csrf($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
?>