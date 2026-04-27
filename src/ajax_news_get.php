<?php
require 'db.php';
$stmt=$pdo->prepare("SELECT * FROM news WHERE id=?");
$stmt->execute([$_GET['id']]);
echo json_encode($stmt->fetch());