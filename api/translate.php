<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

define('DEEPL_API_KEY', 'TVOJ_DEEPL_API_KEY'); // deepl.com → besplatno 500k znakova/mj.
define('DEEPL_URL', 'https://api-free.deepl.com/v2/translate');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$texts = $input['texts'] ?? [];
$targetLang = $input['target_lang'] ?? 'EN';

if (empty($texts)) {
    echo json_encode(['translations' => []]);
    exit;
}

// Cache - izbjegni duplikate API poziva
$cacheDir = __DIR__ . '/../cache/translations/';
if (!is_dir($cacheDir)) mkdir($cacheDir, 0755, true);

$cacheKey = md5(implode('|', $texts) . $targetLang);
$cacheFile = $cacheDir . $cacheKey . '.json';

if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < 86400 * 7) {
    echo file_get_contents($cacheFile);
    exit;
}

// DeepL API poziv
$postData = http_build_query([
    'auth_key'    => DEEPL_API_KEY,
    'target_lang' => $targetLang,
    'source_lang' => 'HR',
    'tag_handling' => 'html', // čuva HTML tagove!
]);

foreach ($texts as $t) {
    $postData .= '&text=' . urlencode($t);
}

$ch = curl_init(DEEPL_URL);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $postData,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_TIMEOUT        => 10,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    http_response_code(500);
    echo json_encode(['error' => 'DeepL API error', 'code' => $httpCode]);
    exit;
}

// Spremi u cache
file_put_contents($cacheFile, $response);
echo $response;