<?php
session_start();
header('Content-Type: application/json');
require_once 'config.php';

$stmt = $pdo->query("SELECT * FROM competitions ORDER BY date ASC");
$events = $stmt->fetchAll();

echo json_encode($events);
