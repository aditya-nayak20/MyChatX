<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once dirname(__DIR__).'/config/database.php';
try{
 $db=mychatx_db();$total=0;$filesDeleted=0;$filesFailed=0;
 do{
  $db->beginTransaction();
  $q=$db->query('SELECT id FROM messages WHERE expires_at IS NOT NULL AND expires_at<=UTC_TIMESTAMP() ORDER BY expires_at LIMIT 200 FOR UPDATE');
  $ids=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
  $files=[];
  if($ids){
   $marks=implode(',',array_fill(0,count($ids),'?'));
   $attachments=$db->prepare("SELECT storage_name FROM message_attachments WHERE message_id IN ($marks)");
   $attachments->execute($ids);$files=$attachments->fetchAll(PDO::FETCH_COLUMN);
   $del=$db->prepare("DELETE FROM messages WHERE id IN ($marks)");$del->execute($ids);$total+=$del->rowCount();
  }
  $db->commit();
  // Only unlink after commit, so rolled-back deletions cannot lose files.
  foreach($files as $name){
   if(!is_string($name)||!preg_match('/^[a-f0-9]{64}$/D',$name)){$filesFailed++;continue;}
   $path=dirname(__DIR__).'/private_uploads/'.$name;
   if(!is_file($path)||@unlink($path))$filesDeleted++;else $filesFailed++;
  }
 }while(count($ids)===200);
 fwrite(STDOUT,"Expired messages removed: $total; attachment files cleaned: $filesDeleted; file cleanup failures: $filesFailed\n");
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();fwrite(STDERR,"Expiry job failed\n");exit(1);}
