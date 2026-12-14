<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();$user=api_user();
try{
 $db=mychatx_db();
 if(($_SERVER['REQUEST_METHOD']??'')==='GET'){
  $s=$db->prepare("SELECT c.id,c.type,COALESCE(NULLIF(c.title,''),CASE WHEN c.type='direct' THEN (SELECT u.full_name FROM conversation_members peer JOIN users u ON u.id=peer.user_id WHERE peer.conversation_id=c.id AND peer.user_id<>? LIMIT 1) ELSE 'Group conversation' END) AS title,c.created_at,CASE WHEN ca.conversation_id IS NULL THEN 0 ELSE 1 END AS is_archived,CASE WHEN cp.conversation_id IS NULL THEN 0 ELSE 1 END AS is_pinned,CASE WHEN ur.conversation_id IS NULL THEN 0 ELSE 1 END AS is_marked_unread,CASE WHEN mu.conversation_id IS NOT NULL AND (mu.muted_until IS NULL OR mu.muted_until>UTC_TIMESTAMP()) THEN 1 ELSE 0 END AS is_muted,CASE WHEN mu.muted_until>UTC_TIMESTAMP() THEN mu.muted_until ELSE NULL END AS muted_until,(SELECT COUNT(*) FROM messages unread LEFT JOIN message_hidden_for_users h ON h.message_id=unread.id AND h.user_id=cm.user_id WHERE unread.conversation_id=c.id AND unread.id>cm.last_read_message_id AND unread.sender_id<>? AND h.message_id IS NULL AND unread.deleted_for_everyone_at IS NULL) AS unread_count,(SELECT CASE WHEN m.deleted_for_everyone_at IS NOT NULL THEN '[Message deleted]' ELSE m.body END FROM messages m LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=cm.user_id WHERE m.conversation_id=c.id AND h.message_id IS NULL ORDER BY m.id DESC LIMIT 1) AS last_message,(SELECT m.created_at FROM messages m LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=cm.user_id WHERE m.conversation_id=c.id AND h.message_id IS NULL ORDER BY m.id DESC LIMIT 1) AS last_message_at FROM conversations c INNER JOIN conversation_members cm ON cm.conversation_id=c.id LEFT JOIN conversation_archives ca ON ca.conversation_id=c.id AND ca.user_id=cm.user_id LEFT JOIN conversation_mutes mu ON mu.conversation_id=c.id AND mu.user_id=cm.user_id LEFT JOIN conversation_pins cp ON cp.conversation_id=c.id AND cp.user_id=cm.user_id LEFT JOIN conversation_manual_unread ur ON ur.conversation_id=c.id AND ur.user_id=cm.user_id WHERE cm.user_id=? ORDER BY CASE WHEN cp.conversation_id IS NULL THEN 1 ELSE 0 END ASC, COALESCE((SELECT MAX(m.id) FROM messages m WHERE m.conversation_id=c.id),0) DESC,c.id DESC LIMIT 100");$s->execute([$user,$user,$user]);api_reply(200,['ok'=>true,'conversations'=>$s->fetchAll()]);
 }
 api_method('POST');$d=api_json();api_rate('conversations',15,3600);
 $type=$d['type']??'direct';$members=$d['member_ids']??[];$title=$d['title']??null;
 if(!in_array($type,['direct','group'],true)||!is_array($members)||count($members)>99||!is_null($title)&&(!is_string($title)||strlen($title)>360))api_reply(422,['ok'=>false,'message'=>'Invalid conversation']);
 $ids=[$user];foreach($members as $id){if(!is_int($id)||$id<1)api_reply(422,['ok'=>false,'message'=>'Invalid member ID']);$ids[]=$id;}$ids=array_values(array_unique($ids));
 if($type==='direct'&&count($ids)!==2||$type==='group'&&count($ids)<3)api_reply(422,['ok'=>false,'message'=>'Invalid member count']);
 $db->beginTransaction();
 $placeholders=implode(',',array_fill(0,count($ids),'?'));$q=$db->prepare("SELECT id FROM users WHERE status='active' AND id IN ($placeholders)");$q->execute($ids);
 if(count($q->fetchAll())!==count($ids)){$db->rollBack();api_reply(422,['ok'=>false,'message'=>'One or more members are not active']);}
 $s=$db->prepare('INSERT INTO conversations(type,title,created_by) VALUES(?,?,?)');$s->execute([$type,$type==='group'?trim((string)$title):null,$user]);$id=(int)$db->lastInsertId();
 $s=$db->prepare('INSERT INTO conversation_members(conversation_id,user_id,role) VALUES(?,?,?)');
 foreach($ids as $member)$s->execute([$id,$member,$member===$user?'admin':'member']);$db->commit();api_reply(201,['ok'=>true,'conversation_id'=>$id]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();api_error($e);}
