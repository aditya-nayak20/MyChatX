<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();api_method('GET');$user=api_user();api_rate('list_attachments',60,60);
$id=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id required']);
try{
 $db=mychatx_db();
 $q=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $q->execute([$id,$user]);if(!$q->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 $q=$db->prepare('SELECT a.id AS attachment_id,a.message_id,a.original_name,a.mime_type,a.byte_size FROM message_attachments a JOIN messages m ON m.id=a.message_id LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE m.conversation_id=? AND h.message_id IS NULL AND m.deleted_for_everyone_at IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) ORDER BY m.id DESC LIMIT 100');
 $q->execute([$user,$id]);api_reply(200,['ok'=>true,'attachments'=>$q->fetchAll()]);
}catch(Throwable $e){api_error($e);}
