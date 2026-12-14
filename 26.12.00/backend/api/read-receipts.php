<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();$me=api_user();
$id=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id required']);
try {
 $db=mychatx_db();
 $s=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $s->execute([$id,$me]);if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 if(($_SERVER['REQUEST_METHOD']??'')==='GET'){
  $s=$db->prepare("SELECT cm.user_id,cm.last_read_message_id FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? LIMIT 100");
  $s->execute([$id]);api_reply(200,['ok'=>true,'receipts'=>$s->fetchAll()]);
 }
 api_method('POST');$d=api_json();api_rate('read',30,60);
 $messageId=filter_var($d['message_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if(!$messageId)api_reply(422,['ok'=>false,'message'=>'Valid message_id required']);
 $s=$db->prepare('SELECT 1 FROM messages WHERE conversation_id=? AND id=?');$s->execute([$id,$messageId]);
 if(!$s->fetchColumn())api_reply(422,['ok'=>false,'message'=>'Message not found']);
 $s=$db->prepare('UPDATE conversation_members SET last_read_message_id=GREATEST(last_read_message_id,?) WHERE conversation_id=? AND user_id=?');
 $s->execute([$messageId,$id,$me]);api_reply(200,['ok'=>true,'message'=>'Read cursor updated']);
}catch(Throwable $e){api_error($e);}
