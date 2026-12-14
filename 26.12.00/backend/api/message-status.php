<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();api_method('GET');$me=api_user();
$id=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id required']);
try{
 $db=mychatx_db();
 $s=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $s->execute([$id,$me]);if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 $s=$db->prepare("SELECT cm.user_id,cm.last_delivered_message_id,cm.last_read_message_id FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? LIMIT 100");
 $s->execute([$id]);api_reply(200,['ok'=>true,'members'=>$s->fetchAll()]);
}catch(Throwable $e){api_error($e);}
