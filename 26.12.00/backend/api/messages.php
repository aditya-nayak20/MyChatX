<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();$user=api_user();
$id=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if($id===false||$id===null)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id required']);
try{
 $db=mychatx_db();$s=$db->prepare('SELECT 1 FROM conversation_members cm INNER JOIN users u ON u.id=cm.user_id WHERE cm.conversation_id=? AND cm.user_id=? AND u.status=?');$s->execute([$id,$user,'active']);
 if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 if(($_SERVER['REQUEST_METHOD']??'')==='GET'){
  $beforeRaw=$_GET['before_id']??null;$afterRaw=$_GET['after_id']??null;
  if($beforeRaw!==null&&$afterRaw!==null)api_reply(422,['ok'=>false,'message'=>'Use before_id or after_id, not both']);
  $before=$beforeRaw===null?null:filter_var($beforeRaw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  $after=$afterRaw===null?null:filter_var($afterRaw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  if($before===false||$after===false)api_reply(422,['ok'=>false,'message'=>'Invalid message cursor']);
  if($after!==null){
   $s=$db->prepare('SELECT m.id,m.sender_id,m.body,m.created_at,m.expires_at,m.reply_to_message_id,m.edited_at,m.deleted_for_everyone_at,EXISTS(SELECT 1 FROM message_stars ms WHERE ms.message_id=m.id AND ms.user_id=?) AS is_starred FROM messages m LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE h.message_id IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) AND m.conversation_id=? AND m.id>? ORDER BY m.id ASC LIMIT 51');
   $s->execute([$user,$user,$id,$after]);$rows=$s->fetchAll();$more=count($rows)>50;$rows=array_slice($rows,0,50);
   api_reply(200,['ok'=>true,'messages'=>$rows,'has_more'=>$more,'direction'=>'after']);
  }
  $s=$db->prepare('SELECT m.id,m.sender_id,m.body,m.created_at,m.expires_at,m.reply_to_message_id,m.edited_at,m.deleted_for_everyone_at,EXISTS(SELECT 1 FROM message_stars ms WHERE ms.message_id=m.id AND ms.user_id=?) AS is_starred FROM messages m LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE h.message_id IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) AND m.conversation_id=? AND m.id<? ORDER BY m.id DESC LIMIT 51');
  $s->execute([$user,$user,$id,$before?:PHP_INT_MAX]);$rows=$s->fetchAll();$more=count($rows)>50;$rows=array_reverse(array_slice($rows,0,50));
  api_reply(200,['ok'=>true,'messages'=>$rows,'has_more'=>$more,'direction'=>'before']);
 }
 api_method('POST');$d=api_json();api_rate('messages',60,60);$body=$d['body']??null;
 if(!is_string($body)||trim($body)===''||strlen($body)>8000)api_reply(422,['ok'=>false,'message'=>'Message must be 1-8000 bytes']);
 $key=$d['client_message_id']??null;
 if(!is_string($key)||!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D',$key))api_reply(422,['ok'=>false,'message'=>'Valid UUIDv4 client_message_id required']);
 $body=trim($body);
 $reply=null;
 if(array_key_exists('reply_to_message_id',$d)&&$d['reply_to_message_id']!==null){
  $reply=filter_var($d['reply_to_message_id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  if(!$reply)api_reply(422,['ok'=>false,'message'=>'Invalid reply target']);
  $check=$db->prepare('SELECT 1 FROM messages WHERE id=? AND conversation_id=? AND deleted_for_everyone_at IS NULL AND (expires_at IS NULL OR expires_at>UTC_TIMESTAMP())');$check->execute([$reply,$id]);
  if(!$check->fetchColumn())api_reply(422,['ok'=>false,'message'=>'Reply target must be in the same conversation']);
 }
 try{
  $s=$db->prepare('INSERT INTO messages(conversation_id,sender_id,body,client_message_id,reply_to_message_id,expires_at) SELECT ?,?,?,?,?,CASE WHEN COALESCE(ds.duration_seconds,0)=0 THEN NULL ELSE UTC_TIMESTAMP()+INTERVAL ds.duration_seconds SECOND END FROM (SELECT 1) x LEFT JOIN conversation_disappearing_settings ds ON ds.conversation_id=?');
  $s->execute([$id,$user,$body,$key,$reply,$id]);api_reply(201,['ok'=>true,'message_id'=>(int)$db->lastInsertId(),'duplicate'=>false]);
 }catch(PDOException $e){
  if(($e->errorInfo[1]??null)!==1062)throw $e;
  $s=$db->prepare('SELECT id,body,reply_to_message_id,deleted_for_everyone_at FROM messages WHERE conversation_id=? AND sender_id=? AND client_message_id=? LIMIT 1');
  $s->execute([$id,$user,$key]);$existing=$s->fetch();
  if(!$existing)throw $e;
  if($existing['deleted_for_everyone_at']!==null)api_reply(409,['ok'=>false,'message'=>'Message was deleted']);
  if(!hash_equals(hash('sha256',$existing['body']),hash('sha256',$body)))api_reply(409,['ok'=>false,'message'=>'Idempotency key reused with different content']);
  if(($existing['reply_to_message_id']===null?null:(int)$existing['reply_to_message_id'])!==$reply)api_reply(409,['ok'=>false,'message'=>'Idempotency key reused with different reply target']);
  api_reply(200,['ok'=>true,'message_id'=>(int)$existing['id'],'duplicate'=>true]);
 }
}catch(Throwable $e){api_error($e);}
