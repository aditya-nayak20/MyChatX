<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();api_method('POST');$me=api_user();$d=api_json();api_rate('mute_chat',30,60);
$id=filter_var($d['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$duration=$d['duration']??null;
if(!$id||!is_string($duration)||!in_array($duration,['off','8h','1w','always'],true))api_reply(422,['ok'=>false,'message'=>'Invalid conversation or mute duration']);
try{
 $db=mychatx_db();
 $q=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $q->execute([$id,$me]);if(!$q->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 if($duration==='off'){
  $q=$db->prepare('DELETE FROM conversation_mutes WHERE conversation_id=? AND user_id=?');$q->execute([$id,$me]);
 }else{
  $interval=$duration==='8h'?'8 HOUR':($duration==='1w'?'7 DAY':null);
  if($interval===null){$q=$db->prepare('INSERT INTO conversation_mutes(conversation_id,user_id,muted_until) VALUES(?,?,NULL) ON DUPLICATE KEY UPDATE muted_until=NULL');$q->execute([$id,$me]);}
  else{$q=$db->prepare("INSERT INTO conversation_mutes(conversation_id,user_id,muted_until) VALUES(?,?,UTC_TIMESTAMP()+INTERVAL $interval) ON DUPLICATE KEY UPDATE muted_until=UTC_TIMESTAMP()+INTERVAL $interval");$q->execute([$id,$me]);}
 }
 api_reply(200,['ok'=>true,'conversation_id'=>$id,'duration'=>$duration]);
}catch(Throwable $e){api_error($e);}
