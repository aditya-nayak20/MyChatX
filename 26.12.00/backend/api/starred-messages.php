<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();api_method('GET');$me=api_user();
try{
 $db=mychatx_db();
 $s=$db->prepare("SELECT m.id,m.conversation_id,m.sender_id,m.body,m.created_at,m.edited_at FROM message_stars ms JOIN messages m ON m.id=ms.message_id JOIN conversation_members cm ON cm.conversation_id=m.conversation_id AND cm.user_id=ms.user_id JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE ms.user_id=? ORDER BY ms.created_at DESC,m.id DESC LIMIT 100");
 $s->execute([$me]);api_reply(200,['ok'=>true,'messages'=>$s->fetchAll()]);
}catch(Throwable $e){api_error($e);}
