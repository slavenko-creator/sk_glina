<?php
require 'db.php'; // isti PDO kao dashboard


$id = $_POST['id'] ?? null;
$title = trim($_POST['title']);
$summary = $_POST['summary'] ?? '';
$content = $_POST['content'];
$status = $_POST['status'];
$slug = strtolower(preg_replace('/[^a-z0-9]+/i','-', $title));


if($id){
$stmt=$pdo->prepare("UPDATE news SET title=?, slug=?, summary=?, content=?, status=?, published_at=IF(?='published',NOW(),NULL) WHERE id=?");
$stmt->execute([$title,$slug,$summary,$content,$status,$status,$id]);
}else{
$stmt=$pdo->prepare("INSERT INTO news (title,slug,summary,content,status,published_at) VALUES (?,?,?,?,?,IF(?='published',NOW(),NULL))");
$stmt->execute([$title,$slug,$summary,$content,$status,$status]);
$id=$pdo->lastInsertId();
}


$uploadDir = __DIR__.'/uploads/news/'.$id.'/';
if(!is_dir($uploadDir)) mkdir($uploadDir,0777,true);


if(!empty($_FILES['images']['name'][0])){
foreach($_FILES['images']['tmp_name'] as $k=>$tmp){
$name = basename($_FILES['images']['name'][$k]);
move_uploaded_file($tmp, $uploadDir.$name);
$pdo->prepare("INSERT INTO news_images (news_id,file_path) VALUES (?,?)")
->execute([$id,'uploads/news/'.$id.'/'.$name]);
}
}


echo json_encode(['success'=>true]);