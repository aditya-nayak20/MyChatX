<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();api_method('POST');$me=api_user();$d=api_json();api_rate('archive_chat',30,60);
$id=filter_var($d['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$action=$d['action']??null;
if(!$id||!in_array($action,['archive','unarchive'],true))api_reply(422,['ok'=>false,'message'=>'Invalid conversation or action']);
try{
 $db=mychatx_db();
 $q=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $q->execute([$id,$me]);if(!$q->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 if($action==='archive'){$q=$db->prepare('INSERT INTO conversation_archives(conversation_id,user_id) VALUES(?,?) ON DUPLICATE KEY UPDATE archived_at=VALUES(archived_at)');}
 else{$q=$db->prepare('DELETE FROM conversation_archives WHERE conversation_id=? AND user_id=?');}
 $q->execute([$id,$me]);api_reply(200,['ok'=>true,'conversation_id'=>$id,'archived'=>$action==='archive']);
}catch(Throwable $e){api_error($e);}
