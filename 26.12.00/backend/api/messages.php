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
   $s=$db->prepare('SELECT id,sender_id,body,created_at FROM messages WHERE conversation_id=? AND id>? ORDER BY id ASC LIMIT 51');
   $s->execute([$id,$after]);$rows=$s->fetchAll();$more=count($rows)>50;$rows=array_slice($rows,0,50);
   api_reply(200,['ok'=>true,'messages'=>$rows,'has_more'=>$more,'direction'=>'after']);
  }
  $s=$db->prepare('SELECT id,sender_id,body,created_at FROM messages WHERE conversation_id=? AND id<? ORDER BY id DESC LIMIT 51');
  $s->execute([$id,$before?:PHP_INT_MAX]);$rows=$s->fetchAll();$more=count($rows)>50;$rows=array_reverse(array_slice($rows,0,50));
  api_reply(200,['ok'=>true,'messages'=>$rows,'has_more'=>$more,'direction'=>'before']);
 }
 api_method('POST');$d=api_json();api_rate('messages',60,60);$body=$d['body']??null;
 if(!is_string($body)||trim($body)===''||strlen($body)>8000)api_reply(422,['ok'=>false,'message'=>'Message must be 1-8000 bytes']);
 $s=$db->prepare('INSERT INTO messages(conversation_id,sender_id,body) VALUES(?,?,?)');$s->execute([$id,$user,trim($body)]);api_reply(201,['ok'=>true,'message_id'=>(int)$db->lastInsertId()]);
}catch(Throwable $e){api_error($e);}
