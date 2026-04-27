<?php
require 'db.php';
$rows=$pdo->query("SELECT * FROM news ORDER BY created_at DESC")->fetchAll();
foreach($rows as $r){
echo "<div><strong>{$r['title']}</strong> ({$r['status']}) ";
echo "<button onclick=\"editNews({$r['id']})\">Uredi</button> ";
echo "<button onclick=\"deleteNews({$r['id']})\">Obriši</button></div>";
}