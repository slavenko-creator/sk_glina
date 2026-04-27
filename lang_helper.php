<?php
// lang_helper.php - centralni helper za prijevode
// Uključi na početku svakog modula: require_once 'lang_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['lang']) && in_array($_GET['lang'], ['hr', 'en'])) {
    $_SESSION['lang'] = $_GET['lang'];
}

$lang = $_SESSION['lang'] ?? 'hr';
$isEn = $lang === 'en';

/**
 * Vraća hrvatski ili engleski tekst ovisno o aktivnom jeziku.
 * Primjer: t('Vijesti', 'News')
 */
function t(string $hr, string $en): string {
    global $isEn;
    return $isEn ? $en : $hr;
}