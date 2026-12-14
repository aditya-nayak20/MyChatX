<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();api_method('POST');$me=api_user();$d=api_json();api_rate('message_actions',50,60);
$id=filter_var($d['message_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$action=$d['action']??null;
if(!$id||!in_array($action,['edit','star','unstar'],true))api_reply(422,['ok'=>false,'message'=>'Invalid message or action']);
try{
 $db=mychatx_db();
 $s=$db->prepare("SELECT m.id,m.sender_id,m.created_at,m.deleted_for_everyone_at FROM messages m JOIN conversation_members cm ON cm.conversation_id=m.conversation_id AND cm.user_id=? JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE m.id=? AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) LIMIT 1");
 $s->execute([$me,$id]);$message=$s->fetch();if(!$message)api_reply(404,['ok'=>false,'message'=>'Message not found']);
 if($message['deleted_for_everyone_at']!==null)api_reply(409,['ok'=>false,'message'=>'Message deleted']);
 if($action==='edit'){
  if((int)$message['sender_id']!==$me)api_reply(403,['ok'=>false,'message'=>'Only the sender can edit']);
  $body=$d['body']??null;
  if(!is_string($body)||trim($body)===''||strlen($body)>8000)api_reply(422,['ok'=>false,'message'=>'Message must be 1-8000 bytes']);
  $s=$db->prepare("UPDATE messages SET body=?,edited_at=UTC_TIMESTAMP() WHERE id=? AND sender_id=? AND created_at>=UTC_TIMESTAMP()-INTERVAL 15 MINUTE AND (expires_at IS NULL OR expires_at>UTC_TIMESTAMP())");
  $s->execute([trim($body),$id,$me]);
  if($s->rowCount()===0)api_reply(409,['ok'=>false,'message'=>'Edit window expired or no update applied']);
  api_reply(200,['ok'=>true,'message_id'=>$id,'edited'=>true]);
 }
 if($action==='star'){
  $s=$db->prepare('INSERT IGNORE INTO message_stars(user_id,message_id) VALUES(?,?)');$s->execute([$me,$id]);
 }else{
  $s=$db->prepare('DELETE FROM message_stars WHERE user_id=? AND message_id=?');$s->execute([$me,$id]);
 }
 api_reply(200,['ok'=>true,'message_id'=>$id,'starred'=>$action==='star']);
}catch(Throwable $e){api_error($e);}
