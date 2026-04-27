<?php
// src/modules/prijava/includes/helpers.php

// API KONSTANTE - relativne putanje
define('API_KALENDAR', '/api/kalendar_public.php');
define('API_KLUBOVI', 'https://manager.archery.hr/api/klubovi_public.php?view=public');
define('API_CLANOVI', 'https://manager.archery.hr/api/clanovi_aktivni_public.php');

/**
 * Dohvat podataka s API-ja koristeći CURL
 */
function getData($url) {
    // Ako je relativna putanja, dodaj protokol i host
    if (strpos($url, 'http') !== 0) {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'];
        $full_url = $protocol . $host . $url;
    } else {
        $full_url = $url;
    }
    
    // CURL umjesto file_get_contents
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $full_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);  // Ako je HTTPS problem
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    // Dodaj header da izgleda kao browser
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    
    $response = curl_exec($ch);
    $error = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    
    if ($error) {
        error_log("CURL error for $full_url: " . $error);
        error_log("CURL info: " . print_r($info, true));
        return null;
    }
    
    $data = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("JSON error: " . json_last_error_msg());
        error_log("Response: " . substr($response, 0, 500));
        return null;
    }
    
    return $data;
}

// ... ostale funkcije