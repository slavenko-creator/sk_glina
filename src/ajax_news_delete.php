<?php
require 'db.php';
$pdo->prepare("DELETE FROM news WHERE id=?")->execute([$_POST['id']]);
echo json_encode(['success'=>true]);