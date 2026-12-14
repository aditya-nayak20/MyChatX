<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();$me=api_user();$method=$_SERVER['REQUEST_METHOD']??'';
$allowed=['👍','❤️','😂','😮','😢','🙏'];
try{
 $db=mychatx_db();
 if($method==='POST'){
  $d=api_json();api_rate('reactions_write',45,60);
  $id=filter_var($d['message_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  $emoji=$d['emoji']??null;
  if(!$id||!is_string($emoji)||($emoji!==''&&!in_array($emoji,$allowed,true)))api_reply(422,['ok'=>false,'message'=>'Invalid message or emoji']);
  $q=$db->prepare("SELECT 1 FROM messages m JOIN conversation_members cm ON cm.conversation_id=m.conversation_id AND cm.user_id=? JOIN users u ON u.id=cm.user_id AND u.status='active' LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE m.id=? AND m.deleted_for_everyone_at IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) AND h.message_id IS NULL");
  $q->execute([$me,$me,$id]);if(!$q->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Message not found']);
  if($emoji===''){$q=$db->prepare('DELETE FROM message_reactions WHERE message_id=? AND user_id=?');$q->execute([$id,$me]);}
  else{$q=$db->prepare('INSERT INTO message_reactions(message_id,user_id,emoji) VALUES(?,?,?) ON DUPLICATE KEY UPDATE emoji=VALUES(emoji)');$q->execute([$id,$me,$emoji]);}
  api_reply(200,['ok'=>true,'message_id'=>$id,'emoji'=>$emoji]);
 }
 api_method('GET');api_rate('reactions_read',60,60);
 $conversation=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $raw=(string)($_GET['ids']??'');
 if(!$conversation||strlen($raw)>2000||!preg_match('/^[1-9][0-9]*(,[1-9][0-9]*){0,99}$/D',$raw))api_reply(422,['ok'=>false,'message'=>'Valid conversation and up to 100 IDs required']);
 $q=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $q->execute([$conversation,$me]);if(!$q->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 $ids=array_values(array_unique(array_map('intval',explode(',',$raw))));
 $placeholders=implode(',',array_fill(0,count($ids),'?'));
 $sql="SELECT r.message_id,r.emoji,COUNT(*) AS total,MAX(CASE WHEN r.user_id=? THEN 1 ELSE 0 END) AS mine FROM message_reactions r JOIN messages m ON m.id=r.message_id LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE m.conversation_id=? AND m.deleted_for_everyone_at IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) AND h.message_id IS NULL AND r.message_id IN ($placeholders) GROUP BY r.message_id,r.emoji ORDER BY r.message_id";
 $q=$db->prepare($sql);$q->execute(array_merge([$me,$me,$conversation],$ids));
 api_reply(200,['ok'=>true,'reactions'=>$q->fetchAll()]);
}catch(Throwable $e){api_error($e);}
