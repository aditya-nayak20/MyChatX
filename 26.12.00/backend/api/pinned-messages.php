<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();$me=api_user();$method=$_SERVER['REQUEST_METHOD']??'';
try{
 $db=mychatx_db();
 if($method==='POST'){
  $d=api_json();api_rate('pin_write',30,60);
  $id=filter_var($d['message_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  $action=$d['action']??null;
  if(!$id||!in_array($action,['pin','unpin'],true))api_reply(422,['ok'=>false,'message'=>'Invalid pin action']);
  $q=$db->prepare("SELECT m.conversation_id FROM messages m JOIN conversation_members cm ON cm.conversation_id=m.conversation_id AND cm.user_id=? JOIN users u ON u.id=cm.user_id AND u.status='active' LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE m.id=? AND m.deleted_for_everyone_at IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) AND h.message_id IS NULL");
  $q->execute([$me,$me,$id]);$conversation=$q->fetchColumn();if(!$conversation)api_reply(404,['ok'=>false,'message'=>'Message not available']);
  $db->beginTransaction();
  // Lock the conversation row to serialize the maximum-three check across concurrent requests.
  $lock=$db->prepare('SELECT id FROM conversations WHERE id=? FOR UPDATE');$lock->execute([$conversation]);
  if(!$lock->fetchColumn()){ $db->rollBack();api_reply(404,['ok'=>false,'message'=>'Conversation not found']); }
  if($action==='pin'){
   $q=$db->prepare('SELECT COUNT(*) FROM pinned_messages WHERE conversation_id=?');$q->execute([$conversation]);$count=(int)$q->fetchColumn();
   $q=$db->prepare('SELECT 1 FROM pinned_messages WHERE conversation_id=? AND message_id=?');$q->execute([$conversation,$id]);
   if(!$q->fetchColumn()){
    if($count>=3){$db->rollBack();api_reply(409,['ok'=>false,'message'=>'Maximum three pinned messages per chat']);}
    $q=$db->prepare('INSERT INTO pinned_messages(conversation_id,message_id,pinned_by) VALUES(?,?,?)');$q->execute([$conversation,$id,$me]);
   }
  }else{
   $q=$db->prepare('DELETE FROM pinned_messages WHERE conversation_id=? AND message_id=?');$q->execute([$conversation,$id]);
  }
  $db->commit();api_reply(200,['ok'=>true,'message_id'=>$id,'pinned'=>$action==='pin']);
 }
 api_method('GET');api_rate('pin_read',60,60);
 $conversation=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if(!$conversation)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id required']);
 $q=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $q->execute([$conversation,$me]);if(!$q->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 $q=$db->prepare("SELECT p.message_id,m.body,p.pinned_at FROM pinned_messages p JOIN messages m ON m.id=p.message_id LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE p.conversation_id=? AND m.deleted_for_everyone_at IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) AND h.message_id IS NULL ORDER BY p.pinned_at DESC,p.message_id DESC LIMIT 3");
 $q->execute([$me,$conversation]);api_reply(200,['ok'=>true,'pins'=>$q->fetchAll()]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();api_error($e);}
