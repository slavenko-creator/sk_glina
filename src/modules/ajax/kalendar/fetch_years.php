<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/hss-web/src/modules/kalendar/db_connection.php';

$stmt = $pdo->query("
    SELECT DISTINCT YEAR(datum) AS godina
    FROM kalendar_natjecanja
    ORDER BY godina DESC
");

$years = $stmt->fetchAll(PDO::FETCH_COLUMN);

header('Content-Type: application/json');
echo json_encode($years);
