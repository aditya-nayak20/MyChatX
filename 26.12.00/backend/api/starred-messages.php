<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();api_method('GET');$me=api_user();
try{
 $db=mychatx_db();
 $s=$db->prepare("SELECT m.id,m.conversation_id,m.sender_id,m.body,m.created_at,m.edited_at,m.deleted_for_everyone_at FROM message_stars ms JOIN messages m ON m.id=ms.message_id JOIN conversation_members cm ON cm.conversation_id=m.conversation_id AND cm.user_id=ms.user_id JOIN users u ON u.id=cm.user_id AND u.status='active' LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=ms.user_id WHERE ms.user_id=? AND h.message_id IS NULL AND m.deleted_for_everyone_at IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) ORDER BY ms.created_at DESC,m.id DESC LIMIT 100");
 $s->execute([$me]);api_reply(200,['ok'=>true,'messages'=>$s->fetchAll()]);
}catch(Throwable $e){api_error($e);}
