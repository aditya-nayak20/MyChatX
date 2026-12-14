<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();api_method('POST');$me=api_user();$d=api_json();api_rate('chat_unread',30,60);
$id=filter_var($d['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$action=$d['action']??null;
if(!$id||!in_array($action,['unread','read'],true))api_reply(422,['ok'=>false,'message'=>'Invalid conversation or action']);
try{
 $db=mychatx_db();
 $q=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $q->execute([$id,$me]);if(!$q->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 if($action==='unread'){
  $q=$db->prepare('INSERT INTO conversation_manual_unread(conversation_id,user_id) VALUES(?,?) ON DUPLICATE KEY UPDATE marked_at=CURRENT_TIMESTAMP');
  $q->execute([$id,$me]);
 }else{
  $db->beginTransaction();
  $q=$db->prepare('DELETE FROM conversation_manual_unread WHERE conversation_id=? AND user_id=?');$q->execute([$id,$me]);
  $q=$db->prepare('SELECT COALESCE(MAX(id),0) FROM messages WHERE conversation_id=?');$q->execute([$id]);$latest=(int)$q->fetchColumn();
  $q=$db->prepare('UPDATE conversation_members SET last_read_message_id=GREATEST(last_read_message_id,?) WHERE conversation_id=? AND user_id=?');$q->execute([$latest,$id,$me]);
  $db->commit();
 }
 api_reply(200,['ok'=>true,'conversation_id'=>$id,'marked_unread'=>$action==='unread']);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();api_error($e);}
