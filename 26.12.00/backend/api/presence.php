<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();$me=api_user();
try {
 $db=mychatx_db();
 if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
  api_method('POST');api_json();api_rate('presence',40,60);
  $s=$db->prepare('INSERT INTO user_presence(user_id,last_seen_at) VALUES(?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE last_seen_at=UTC_TIMESTAMP()');$s->execute([$me]);
  api_reply(200,['ok'=>true]);
 }
 api_method('GET');
 $id=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if(!$id)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id required']);
 $s=$db->prepare('SELECT 1 FROM conversation_members WHERE conversation_id=? AND user_id=?');$s->execute([$id,$me]);
 if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 $s=$db->prepare("SELECT cm.user_id, (p.last_seen_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 45 SECOND)) AS is_online, p.last_seen_at FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' LEFT JOIN user_presence p ON p.user_id=cm.user_id WHERE cm.conversation_id=? AND cm.user_id<>? LIMIT 100");
 $s->execute([$id,$me]);api_reply(200,['ok'=>true,'participants'=>$s->fetchAll()]);
}catch(Throwable $e){api_error($e);}
