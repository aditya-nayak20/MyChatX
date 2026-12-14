<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();$user=api_user();
try{
 $db=mychatx_db();
 if(($_SERVER['REQUEST_METHOD']??'')==='GET'){
  $s=$db->prepare('SELECT c.id,c.type,c.title,c.created_at FROM conversations c INNER JOIN conversation_members cm ON cm.conversation_id=c.id WHERE cm.user_id=? ORDER BY c.id DESC LIMIT 100');$s->execute([$user]);api_reply(200,['ok'=>true,'conversations'=>$s->fetchAll()]);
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
