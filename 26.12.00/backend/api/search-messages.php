<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();api_method('GET');$user=api_user();api_rate('search_messages',30,60);
$conversationId=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$q=$_GET['q']??null;
if(!$conversationId||!is_string($q)||strlen($q)<2||strlen($q)>120||trim($q)==='')api_reply(422,['ok'=>false,'message'=>'Valid conversation_id and 2-120 byte query required']);
$q=trim($q);
try{
 $db=mychatx_db();
 $s=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $s->execute([$conversationId,$user]);if(!$s->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 // Escape LIKE wildcards so users search literal text; bound parameters prevent injection.
 $escaped=str_replace(['!','%','_'],['!!','!%','!_'],$q);
 $s=$db->prepare("SELECT m.id,m.sender_id,m.body,m.created_at FROM messages m LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE h.message_id IS NULL AND m.deleted_for_everyone_at IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) AND m.conversation_id=? AND m.body LIKE ? ESCAPE '!' ORDER BY m.id DESC LIMIT 50");
 $s->execute([$user,$conversationId,'%'.$escaped.'%']);
 api_reply(200,['ok'=>true,'results'=>$s->fetchAll(),'limit'=>50]);
}catch(Throwable $e){api_error($e);}
