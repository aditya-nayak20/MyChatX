<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();api_method('GET');$user=api_user();api_rate('message_context',40,60);
$conversation=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$message=filter_var($_GET['message_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$conversation||!$message)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id and message_id required']);
try{
 $db=mychatx_db();
 $s=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $s->execute([$conversation,$user]);if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 $s=$db->prepare('SELECT 1 FROM messages m LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE m.id=? AND m.conversation_id=? AND h.message_id IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP())');
 $s->execute([$user,$message,$conversation]);if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Message not available']);
 $s=$db->prepare('SELECT m.id,m.sender_id,m.body,m.created_at,m.reply_to_message_id,m.edited_at,m.deleted_for_everyone_at,EXISTS(SELECT 1 FROM message_stars ms WHERE ms.message_id=m.id AND ms.user_id=?) AS is_starred FROM messages m LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE m.conversation_id=? AND m.id BETWEEN ? AND ? AND h.message_id IS NULL ORDER BY m.id ASC LIMIT 51');
 $low=max(1,$message-25);$high=$message+25;$s->execute([$user,$user,$conversation,$low,$high]);
 api_reply(200,['ok'=>true,'messages'=>$s->fetchAll(),'target_message_id'=>$message]);
}catch(Throwable $e){api_error($e);}
