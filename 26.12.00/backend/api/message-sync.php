<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();api_method('GET');$user=api_user();api_rate('message_sync',40,60);
$conversation=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$raw=$_GET['ids']??'';
if(!$conversation||!is_string($raw)||strlen($raw)>2100||!preg_match('/^[0-9]+(?:,[0-9]+){0,99}$/D',$raw))api_reply(422,['ok'=>false,'message'=>'Valid conversation and up to 100 message IDs required']);
$ids=array_values(array_unique(array_map('intval',explode(',',$raw))));
if(in_array(0,$ids,true))api_reply(422,['ok'=>false,'message'=>'Invalid message ID']);
try{
 $db=mychatx_db();
 $s=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $s->execute([$conversation,$user]);if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 $slots=implode(',',array_fill(0,count($ids),'?'));
 $sql="SELECT m.id,m.sender_id,m.body,m.created_at,m.reply_to_message_id,m.edited_at,m.deleted_for_everyone_at,EXISTS(SELECT 1 FROM message_stars ms WHERE ms.message_id=m.id AND ms.user_id=?) AS is_starred FROM messages m LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE m.conversation_id=? AND m.id IN ($slots) AND h.message_id IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP())";
 $s=$db->prepare($sql);$s->execute(array_merge([$user,$user,$conversation],$ids));
 api_reply(200,['ok'=>true,'messages'=>$s->fetchAll()]);
}catch(Throwable $e){api_error($e);}
