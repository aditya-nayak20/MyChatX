<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();api_method('POST');$me=api_user();$d=api_json();api_rate('chat_pin',30,60);
$id=filter_var($d['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$action=$d['action']??null;
if(!$id||!in_array($action,['pin','unpin'],true))api_reply(422,['ok'=>false,'message'=>'Invalid conversation or action']);
try{
 $db=mychatx_db();$db->beginTransaction();
 // Serialize pin-count checks for this user to enforce the 3-chat limit.
 $q=$db->prepare("SELECT id FROM users WHERE id=? AND status='active' FOR UPDATE");$q->execute([$me]);
 if(!$q->fetchColumn()){$db->rollBack();api_reply(401,['ok'=>false,'message'=>'Account unavailable']);}
 $q=$db->prepare('SELECT 1 FROM conversation_members WHERE conversation_id=? AND user_id=?');$q->execute([$id,$me]);
 if(!$q->fetchColumn()){$db->rollBack();api_reply(404,['ok'=>false,'message'=>'Conversation not found']);}
 if($action==='pin'){
  $q=$db->prepare('SELECT 1 FROM conversation_pins WHERE conversation_id=? AND user_id=?');$q->execute([$id,$me]);
  if(!$q->fetchColumn()){
   $q=$db->prepare('SELECT COUNT(*) FROM conversation_pins WHERE user_id=?');$q->execute([$me]);
   if((int)$q->fetchColumn()>=3){$db->rollBack();api_reply(409,['ok'=>false,'message'=>'Maximum three pinned chats']);}
   $q=$db->prepare('INSERT INTO conversation_pins(conversation_id,user_id) VALUES(?,?)');$q->execute([$id,$me]);
  }
 }else{$q=$db->prepare('DELETE FROM conversation_pins WHERE conversation_id=? AND user_id=?');$q->execute([$id,$me]);}
 $db->commit();api_reply(200,['ok'=>true,'conversation_id'=>$id,'pinned'=>$action==='pin']);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();api_error($e);}
