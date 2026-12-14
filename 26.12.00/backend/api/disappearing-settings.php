<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();$me=api_user();$method=$_SERVER['REQUEST_METHOD']??'';
if($method==='GET')$id=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
else{api_method('POST');$d=api_json();api_rate('disappearing_settings',20,60);$id=filter_var($d['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);}
if(!$id)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id required']);
try{
 $db=mychatx_db();$q=$db->prepare("SELECT cm.role,c.type FROM conversation_members cm JOIN conversations c ON c.id=cm.conversation_id JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $q->execute([$id,$me]);$member=$q->fetch(PDO::FETCH_ASSOC);if(!$member)api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 if($method==='POST'){
  $seconds=$d['duration_seconds']??null;
  if(!is_int($seconds)||!in_array($seconds,[0,86400,604800,7776000],true))api_reply(422,['ok'=>false,'message'=>'Choose off, 24 hours, 7 days or 90 days']);
  if($member['type']==='group'&&$member['role']!=='admin')api_reply(403,['ok'=>false,'message'=>'Group admin required']);
  $q=$db->prepare('INSERT INTO conversation_disappearing_settings(conversation_id,duration_seconds,updated_by) VALUES(?,?,?) ON DUPLICATE KEY UPDATE duration_seconds=VALUES(duration_seconds),updated_by=VALUES(updated_by)');
  $q->execute([$id,$seconds,$me]);
 }else{
  $q=$db->prepare('SELECT duration_seconds FROM conversation_disappearing_settings WHERE conversation_id=?');$q->execute([$id]);$seconds=(int)($q->fetchColumn()?:0);
 }
 api_reply(200,['ok'=>true,'conversation_id'=>$id,'duration_seconds'=>$seconds]);
}catch(Throwable $e){api_error($e);}
