<?php
// ============================================
// API: /api/sponzori.php
// Javni API za frontend prikaz - BEZ AUTENTIFIKACIJE
// ============================================
require_once dirname(__DIR__) . '/config/database.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Normalizira putanju slike na relativnu bez vodećeg /
// Radi i sa starim podacima koji imaju /uploads/logos/... i novima uploads/logos/...
function slika_url($putanja) {
    if (empty($putanja)) return null;
    if (preg_match('/^https?:\/\//', $putanja)) return $putanja;
    return ltrim($putanja, '/'); // "uploads/logos/filename.png"
}

try {
    $stmt = $pdo->query("
        SELECT 
            id,
            naziv,
            razina,
            logo,
            opis,
            web,
            facebook,
            instagram,
            kontakt,
            tel,
            poredak,
            status
        FROM sponzori 
        WHERE status = 'aktivan'
        ORDER BY 
            CASE razina
                WHEN 'generalni' THEN 1
                WHEN 'zlatni' THEN 2
                WHEN 'srebrni' THEN 3
                WHEN 'broncani' THEN 4
                ELSE 5
            END,
            poredak ASC
    ");
    
    $sponzori = $stmt->fetchAll();
    
    foreach ($sponzori as &$sponzor) {
        $sponzor['logo'] = slika_url($sponzor['logo']);
        
        $sponzor['icon'] = match($sponzor['razina']) {
            'generalni' => 'crown',
            'zlatni', 'srebrni', 'broncani' => 'medal',
            default => 'handshake'
        };
        
        $sponzor['boja'] = match($sponzor['razina']) {
            'generalni' => '#002B5C',
            'zlatni'    => '#ffd700',
            'srebrni'   => '#c0c0c0',
            'broncani'  => '#cd7f32',
            default     => '#64748b'
        };
    }
    
    echo json_encode([
        'status' => 'success',
        'count'  => count($sponzori),
        'data'   => $sponzori
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error', 
        'message' => 'Greška pri dohvatu podataka: ' . $e->getMessage()
    ]);
}