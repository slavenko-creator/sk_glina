<?php
// src/modules/prijava/config/session.php

// Postavi session putanju
$sessionPath = __DIR__ . '/../../../../sessions';
if (!file_exists($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}
session_save_path($sessionPath);
session_start();

// Inicijalizacija session varijabli
if (!isset($_SESSION['korak'])) {
    $_SESSION['korak'] = 1;
}

if (!isset($_SESSION['jezik'])) {
    $_SESSION['jezik'] = 'hr';
}

// Auto-detekcija URL-a za API
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];

// Definiraj API putanje - OVO JE KLJUČNO!
define('API_KALENDAR', $protocol . $host . '/api/kalendar_public.php');
define('API_KLUBOVI', 'https://manager.archery.hr/api/klubovi_public.php?view=public');
define('API_CLANOVI', 'https://manager.archery.hr/api/clanovi_aktivni_public.php');

// Debug - možeš uključiti po potrebi
error_log("API_KALENDAR: " . API_KALENDAR);
error_log("API_KLUBOVI: " . API_KLUBOVI);
error_log("API_CLANOVI: " . API_CLANOVI);