<?php
// src/modules/reprezentacija/ajax_get_sezone_sportasa.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Nije autoriziran']);
    exit;
}

require_once __DIR__ . '/../../admin/config.php';

$sportas_id = isset($_GET['sportas_id']) ? (int)$_GET['sportas_id'] : 0;

if (!$sportas_id) {
    echo json_encode(['success' => false, 'message' => 'Nedostaje sportas_id']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT
            r.id as reprezentacija_id,
            r.sezona_id,
            r.disciplina_id,
            r.kategorija,
            sz.godina,
            CASE r.disciplina_id
                WHEN 4 THEN 'WA720'
                WHEN 1 THEN 'WA INDOOR'
                WHEN 7 THEN 'FIELD'
                WHEN 6 THEN '3D'
                ELSE CONCAT('Disciplina ', r.disciplina_id)
            END as disciplina
        FROM reprezentacija r
        INNER JOIN sezone sz ON r.sezona_id = sz.id
        WHERE r.sportas_id = ?
        ORDER BY sz.godina DESC, r.disciplina_id ASC
    ");
    $stmt->execute([$sportas_id]);
    $sezone = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'sezone' => $sezone]);
} catch (Exception $e) {
    error_log('ajax_get_sezone_sportasa: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Greška baze']);
}