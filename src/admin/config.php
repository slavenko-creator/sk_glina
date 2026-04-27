<?php
// config.php - baza i globalne postavke admin panela

// ===== DB KONEKCIJA =====
$host    = 'localhost';
$db      = 'hss_web_admin';  // TOČNO IME BAZE
$user    = 'slavenko';       // TVOJ KORISNIK
$pass    = 'ilegalac42nea';            // TVOJA LOZINKA
$charset = 'utf8mb4';

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    PDO::MYSQL_ATTR_FOUND_ROWS   => true,
];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset", $user, $pass, $options);
} catch (\PDOException $e) {
    error_log('Admin DB greška: ' . $e->getMessage() . ' | IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'nepoznat'));
    http_response_code(500);
    die("Greška pri spajanju na bazu. Kontaktirajte administratora.");
}

// ===== DINAMIČKE PUTANJE =====
// Izračunaj root projekta dinamički — radi i na /hss-web i na root domeni
// config.php se nalazi u: /hss-web/config/config.php
// PROJECT_ROOT = /hss-web/ (fizička putanja na disku)
define('PROJECT_ROOT', rtrim(__DIR__ . '/..', '/') . '/');

// Web putanja do roota projekta (npr. /hss-web ili '' na root domeni)
// Koristi SCRIPT_NAME da se odredi base path
$_scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
// Tražimo zajednički prefiks — config je uvijek u /config/ poddirektoriju
// pa je PROJECT_WEB_ROOT jedan level iznad direktorija skripte koja je uključuje
// Sigurnije: koristimo realpath usporedbu
$_docRoot   = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/');
$_projAbs   = rtrim(realpath(__DIR__ . '/..'), '/');
$_webRoot   = str_replace($_docRoot, '', $_projAbs); // npr. /hss-web ili ''
define('PROJECT_WEB_ROOT', $_webRoot); // bez trailing slash

// ===== UPLOAD PUTANJE =====
// Vijesti
define('UPLOAD_DIR',     PROJECT_ROOT . 'uploads/news/');
define('UPLOAD_URL',     PROJECT_WEB_ROOT . '/uploads/news/');

// Hero slika
define('HERO_UPLOAD_DIR', PROJECT_ROOT . 'uploads/');
define('HERO_UPLOAD_URL', PROJECT_WEB_ROOT . '/uploads/');

// Sponzori
define('SPONZORI_UPLOAD_DIR', PROJECT_ROOT . 'uploads/sponzori/');
define('SPONZORI_UPLOAD_URL', PROJECT_WEB_ROOT . '/uploads/sponzori/');

// Galerija
define('GALERIJA_UPLOAD_DIR', PROJECT_ROOT . 'uploads/galerija/');
define('GALERIJA_UPLOAD_URL', PROJECT_WEB_ROOT . '/uploads/galerija/');

// ===== SIGURNOSNE KONSTANTE =====
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 15 * 60); // 15 minuta u sekundama
define('SESSION_TIMEOUT', 1800); // 30 minuta
define('HASH_COST', 12); // Za password_hash()
define('BCRYPT_ROUNDS', 12); // Alternativa za HASH_COST

// ===== SESSION POSTAVKE =====
// VAŽNO: Ovo mora biti PRIJE session_start() u ostalim fajlovima
// Provjeri je li session već pokrenut
if (session_status() === PHP_SESSION_NONE) {
    // Postavi session cookie parametre
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // 0 = radi i na HTTP-u, 1 = samo HTTPS
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.cookie_path', '/');
    ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);
    ini_set('session.use_strict_mode', 1);
}

// ===== POMOĆNE FUNKCIJE =====
/**
 * Provjeri je li sesija istekla
 */
function checkSessionTimeout() {
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
        header('Location: login.php?timeout=1');
        exit;
    }
    $_SESSION['login_time'] = time(); // Resetiraj timer
}

/**
 * Siguran output za HTML
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Generiraj CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Provjeri CSRF token
 */
function verifyCSRFToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Dohvati IP adresu klijenta (radi kroz proxy)
 */
function getClientIP() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    
    // Ako postoji proxy, uzmi pravu IP
    $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if (!empty($forwarded)) {
        // X-Forwarded-For može sadržavati više IP adresa, uzmi prvu
        $ips = explode(',', $forwarded);
        $ip = trim($ips[0]);
    }
    
    // Alternativni headeri
    if ($ip === '' || $ip === '127.0.0.1' || $ip === '::1') {
        $ip = $_SERVER['HTTP_CLIENT_IP'] ?? $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    // Filtriraj IPv6 lokalne adrese
    if ($ip === '::1') {
        $ip = '127.0.0.1';
    }
    
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/**
 * Logiraj događaje u bazu (opcionalno)
 */
function logActivity($pdo, $user_id, $action, $details = '') {
    try {
        // Ako imaš tablicu za logove
        if (isset($pdo)) {
            $stmt = $pdo->prepare("
                INSERT INTO activity_log (user_id, action, details, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $user_id,
                $action,
                $details,
                getClientIP(),
                $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
        }
    } catch (Exception $e) {
        error_log('Activity log greška: ' . $e->getMessage());
    }
}

// NE pokreći session automatski - prepusti to pojedinačnim fajlovima
// session_start() se poziva u login.php, dashboard.php itd.
?>