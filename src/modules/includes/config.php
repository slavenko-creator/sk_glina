<?php
declare(strict_types=1);

// ===== DEBUG (isključi na produkciji) =====
define('DEBUG', false);
if (DEBUG) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// ===== DINAMIČKI BASE_URL =====
// __DIR__ = /path/to/hss-web/src/modules/includes
// Korijenu projekta idemo 3 razine gore
$_projRoot = rtrim(realpath(__DIR__ . '/../../..'), '/'); // /home/archeryh/test.archery.hr
$_docRoot  = rtrim($_SERVER['DOCUMENT_ROOT'], '/');      // /home/archeryh/test.archery.hr
$_basePath = str_replace($_docRoot, '', $_projRoot);      // '' (prazno, jer si u rootu)

$_isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
         || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
         || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

define('BASE_URL', ($_isHttps ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_basePath);

// ===== DATABASE - ISPRAVLJENO! =====
define('DB_HOST',    'localhost');      // localhost, ne 127.0.0.1
define('DB_NAME',    'hss_web_admin');  // TVOJA PRAVA BAZA
define('DB_USER',    'slavenko');       // TVOJ PRAVI KORISNIK
define('DB_PASS',    'ilegalac42nea');            // TVOJA PRAVA LOZINKA
define('DB_CHARSET', 'utf8mb4');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log('DB konekcija greška: ' . $e->getMessage() . ' | DB: ' . DB_NAME . ' | User: ' . DB_USER);
    http_response_code(500);
    exit('Greška pri spajanju na bazu. Kontaktirajte administratora.');
}

// ===== UPLOAD PUTANJE =====
// Fizička putanja: /home/archeryh/test.archery.hr/uploads/news/
define('UPLOAD_DIR',      $_projRoot . '/uploads/news/');
define('WEB_UPLOAD_PATH', BASE_URL   . '/uploads/news/');

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// ===== SLIKE =====
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('IMG_SIZES', ['thumb' => 300, 'medium' => 800, 'large' => 1400]);

// ===== PAGINACIJA =====
define('NEWS_PER_PAGE', 12);
?>