<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();$user=api_user();
$id=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if($id===false||$id===null)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id required']);
try{
 $db=mychatx_db();$s=$db->prepare('SELECT 1 FROM conversation_members cm INNER JOIN users u ON u.id=cm.user_id WHERE cm.conversation_id=? AND cm.user_id=? AND u.status=?');$s->execute([$id,$user,'active']);
 if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 if(($_SERVER['REQUEST_METHOD']??'')==='GET'){
  $before=filter_var($_GET['before_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  if(isset($_GET['before_id'])&&$before===false)api_reply(422,['ok'=>false,'message'=>'Invalid cursor']);
  $s=$db->prepare('SELECT id,sender_id,body,created_at FROM messages WHERE conversation_id=? AND id<? ORDER BY id DESC LIMIT 50');$s->execute([$id,$before?:PHP_INT_MAX]);api_reply(200,['ok'=>true,'messages'=>array_reverse($s->fetchAll())]);
 }
 api_method('POST');$d=api_json();api_rate('messages',60,60);$body=$d['body']??null;
 if(!is_string($body)||trim($body)===''||strlen($body)>8000)api_reply(422,['ok'=>false,'message'=>'Message must be 1-8000 bytes']);
 $s=$db->prepare('INSERT INTO messages(conversation_id,sender_id,body) VALUES(?,?,?)');$s->execute([$id,$user,trim($body)]);api_reply(201,['ok'=>true,'message_id'=>(int)$db->lastInsertId()]);
}catch(Throwable $e){api_error($e);}
