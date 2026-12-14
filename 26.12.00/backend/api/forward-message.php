<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();api_method('POST');$user=api_user();$data=api_json();api_rate('forward_message',30,60);
$source=filter_var($data['message_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$target=filter_var($data['target_conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$key=$data['client_message_id']??null;
if(!$source||!$target||!is_string($key)||!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D',$key))api_reply(422,['ok'=>false,'message'=>'Valid message, target and UUIDv4 required']);
try{
 $db=mychatx_db();
 $s=$db->prepare("SELECT m.body,m.id FROM messages m JOIN conversation_members cm ON cm.conversation_id=m.conversation_id AND cm.user_id=? JOIN users u ON u.id=cm.user_id AND u.status='active' LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE m.id=? AND m.deleted_for_everyone_at IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) AND h.message_id IS NULL LIMIT 1");
 $s->execute([$user,$user,$source]);$m=$s->fetch();if(!$m)api_reply(404,['ok'=>false,'message'=>'Source message not available']);
 $s=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $s->execute([$target,$user]);if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Target conversation not found']);
 try{
  $s=$db->prepare('INSERT INTO messages(conversation_id,sender_id,body,client_message_id,expires_at) SELECT ?,?,?,?,CASE WHEN COALESCE(ds.duration_seconds,0)=0 THEN NULL ELSE UTC_TIMESTAMP()+INTERVAL ds.duration_seconds SECOND END FROM (SELECT 1) x LEFT JOIN conversation_disappearing_settings ds ON ds.conversation_id=?');
  $s->execute([$target,$user,$m['body'],$key,$target]);
  api_reply(201,['ok'=>true,'message_id'=>(int)$db->lastInsertId(),'duplicate'=>false]);
 }catch(PDOException $e){
  if((int)($e->errorInfo[1]??0)!==1062)throw $e;
  $s=$db->prepare('SELECT id,body,deleted_for_everyone_at FROM messages WHERE conversation_id=? AND sender_id=? AND client_message_id=?');
  $s->execute([$target,$user,$key]);$existing=$s->fetch();if(!$existing)throw $e;
  if($existing['deleted_for_everyone_at']!==null||!hash_equals(hash('sha256',$existing['body']),hash('sha256',$m['body'])))api_reply(409,['ok'=>false,'message'=>'Forward key conflict']);
  api_reply(200,['ok'=>true,'message_id'=>(int)$existing['id'],'duplicate'=>true]);
 }
}catch(Throwable $e){api_error($e);}
