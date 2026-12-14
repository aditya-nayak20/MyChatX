<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();api_method('POST');$user=api_user();$data=api_json();api_rate('delete_message',30,60);
$id=filter_var($data['message_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$scope=$data['scope']??null;
if(!$id||!in_array($scope,['me','everyone'],true))api_reply(422,['ok'=>false,'message'=>'Invalid message or deletion scope']);
try{
 $db=mychatx_db();
 $s=$db->prepare("SELECT m.sender_id,m.deleted_for_everyone_at FROM messages m JOIN conversation_members cm ON cm.conversation_id=m.conversation_id AND cm.user_id=? JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE m.id=? AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) LIMIT 1");
 $s->execute([$user,$id]);$m=$s->fetch();
 if(!$m)api_reply(404,['ok'=>false,'message'=>'Message not found']);
 if($scope==='me'){
  $s=$db->prepare('INSERT IGNORE INTO message_hidden_for_users(user_id,message_id) VALUES(?,?)');$s->execute([$user,$id]);
  api_reply(200,['ok'=>true,'scope'=>'me','message_id'=>$id]);
 }
 if((int)$m['sender_id']!==$user)api_reply(403,['ok'=>false,'message'=>'Only sender can delete for everyone']);
 // Atomic conditional UPDATE ensures expired messages cannot be deleted, even with concurrent requests.
 $s=$db->prepare("UPDATE messages SET body='',deleted_for_everyone_at=UTC_TIMESTAMP(),edited_at=NULL WHERE id=? AND sender_id=? AND deleted_for_everyone_at IS NULL AND created_at>=UTC_TIMESTAMP()-INTERVAL 60 MINUTE AND (expires_at IS NULL OR expires_at>UTC_TIMESTAMP())");
 $s->execute([$id,$user]);
 if(!$s->rowCount()&&$m['deleted_for_everyone_at']===null)api_reply(409,['ok'=>false,'message'=>'Delete-for-everyone window expired']);
 api_reply(200,['ok'=>true,'scope'=>'everyone','message_id'=>$id]);
}catch(Throwable $e){api_error($e);}
