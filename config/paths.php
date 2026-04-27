<?php
// config/paths.php

function getBaseUrl() {
    // Detektiraj iz kojeg podfoldera se stranica izvršava
    $scriptName = $_SERVER['SCRIPT_NAME'];
    
    // Izbaci ime skripte (npr. /admin/galerija.php ili /api/galerija.php)
    $path = dirname($scriptName);
    
    // Izbaci /admin ili /api ako postoje
    $path = preg_replace('#/(admin|api)$#', '', $path);
    
    // Ako je prazno ili samo /, vrati prazan string
    if ($path === '/' || $path === '\\' || empty($path) || $path === '.') {
        return '';
    }
    
    return rtrim($path, '/');
}

// Base URL za slike (npr. /sk_glina ili prazan string)
define('BASE_URL', getBaseUrl());
?>