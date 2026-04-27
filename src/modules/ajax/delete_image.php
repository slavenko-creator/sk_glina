<?php
session_start();
require_once __DIR__.'/../includes/config.php';

header('Content-Type: application/json');

$data=json_decode(file_get_contents('php://input'),true);

if(empty($data['csrf_token']) || $data['csrf_token'] !== $_SESSION['csrf_token']){
    echo json_encode(['success'=>false,'message'=>'CSRF token nevaljan']); exit;
}

$id=isset($data['id'])?(int)$data['id']:0;
if(!$id){echo json_encode(['success'=>false,'message'=>'Neispravan ID']); exit;}

$dir=__DIR__.'/../uploads/news/'.$id;
$thumb=$dir.'/thumb.jpg';
$large=$dir.'/large.jpg';

try{
if(file_exists($thumb)) unlink($thumb);
if(file_exists($large)) unlink($large);

$stmt=$pdo->prepare("UPDATE news SET featured_image=0 WHERE id=:id");
$stmt->execute([':id'=>$id]);

echo json_encode(['success'=>true,'message'=>'Slika obrisana']);
}catch(PDOException $e){
echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
