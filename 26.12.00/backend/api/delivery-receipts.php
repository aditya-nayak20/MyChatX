<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();api_method('POST');$me=api_user();
$id=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id required']);
$d=api_json();api_rate('delivery',60,60);
$mid=filter_var($d['message_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$mid)api_reply(422,['ok'=>false,'message'=>'Valid message_id required']);
try{
 $db=mychatx_db();
 $s=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $s->execute([$id,$me]);if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 $s=$db->prepare('SELECT 1 FROM messages WHERE conversation_id=? AND id=?');$s->execute([$id,$mid]);
 if(!$s->fetchColumn())api_reply(422,['ok'=>false,'message'=>'Message not found']);
 $s=$db->prepare('UPDATE conversation_members SET last_delivered_message_id=GREATEST(last_delivered_message_id,?) WHERE conversation_id=? AND user_id=?');
 $s->execute([$mid,$id,$me]);api_reply(200,['ok'=>true]);
}catch(Throwable $e){api_error($e);}
