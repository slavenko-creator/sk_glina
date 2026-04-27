<?php
// test_fb.php - Test Facebook objave

require_once __DIR__ . '/config/facebook.php';

// Postavi da prikazuje greške
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Test Facebook objave</h2>";

echo "<strong>FB_PAGE_ID:</strong> " . FB_PAGE_ID . "<br>";
echo "<strong>FB_PAGE_TOKEN (prvih 20 znakova):</strong> " . substr(FB_PAGE_TOKEN, 0, 20) . "...<br><br>";

// Test objava
$news_url = 'https://sk-glina.hr/vijest.php?id=1';
$message = '🏹 Testna objava - Streličarski klub Glina';

echo "<strong>Endpoint:</strong> https://graph.facebook.com/v19.0/" . FB_PAGE_ID . "/feed<br>";
echo "<strong>Poruka:</strong> " . htmlspecialchars($message) . "<br>";
echo "<strong>Link:</strong> " . htmlspecialchars($news_url) . "<br><br>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://graph.facebook.com/v19.0/' . FB_PAGE_ID . '/feed');
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'message' => $message,
    'link' => $news_url,
    'access_token' => FB_PAGE_TOKEN
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

echo "<h3>Rezultat:</h3>";
echo "<strong>HTTP Kod:</strong> " . $http_code . "<br><br>";

if ($curl_error) {
    echo "<strong style='color:red;'>cURL greška:</strong> " . htmlspecialchars($curl_error) . "<br>";
} else {
    $data = json_decode($response, true);
    if ($http_code == 200 && isset($data['id'])) {
        echo "<strong style='color:green;'>✅ USPJEH! Objava kreirana.</strong><br>";
        echo "<strong>Facebook Post ID:</strong> " . htmlspecialchars($data['id']) . "<br>";
    } else {
        echo "<strong style='color:red;'>❌ GREŠKA</strong><br>";
        echo "<strong>Odgovor:</strong><br>";
        echo "<pre style='background:#f5f5f5; padding:15px; border-radius:5px; overflow:auto;'>";
        echo htmlspecialchars(json_encode(json_decode($response), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo "</pre>";
    }
}

echo "<hr>";
echo "<p>Ako je HTTP kod 403 i piše da nedostaje 'pages_manage_posts', potrebno je regenerirati token s tom dozvolom.</p>";
?>