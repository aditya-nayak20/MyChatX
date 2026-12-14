<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();$me=api_user();
$id=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id required']);
try{
 $db=mychatx_db();
 $s=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");$s->execute([$id,$me]);
 if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 if(($_SERVER['REQUEST_METHOD']??'')==='GET'){
  $s=$db->prepare("SELECT u.full_name FROM conversation_typing t JOIN users u ON u.id=t.user_id AND u.status='active' WHERE t.conversation_id=? AND t.user_id<>? AND t.expires_at>UTC_TIMESTAMP() LIMIT 10");
  $s->execute([$id,$me]);api_reply(200,['ok'=>true,'typing_users'=>array_column($s->fetchAll(),'full_name')]);
 }
 api_method('POST');$d=api_json();api_rate('typing',25,60);
 $typing=$d['typing']??null;if(!is_bool($typing))api_reply(422,['ok'=>false,'message'=>'typing must be boolean']);
 if($typing){$s=$db->prepare('INSERT INTO conversation_typing(conversation_id,user_id,expires_at) VALUES(?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 7 SECOND)) ON DUPLICATE KEY UPDATE expires_at=VALUES(expires_at)');$s->execute([$id,$me]);}
 else{$s=$db->prepare('DELETE FROM conversation_typing WHERE conversation_id=? AND user_id=?');$s->execute([$id,$me]);}
 api_reply(200,['ok'=>true]);
}catch(Throwable $e){api_error($e);}
