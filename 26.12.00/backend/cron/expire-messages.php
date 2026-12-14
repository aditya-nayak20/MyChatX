<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once dirname(__DIR__).'/config/database.php';
try{
 $db=mychatx_db();$total=0;
 do{
  $db->beginTransaction();
  $q=$db->query('SELECT id FROM messages WHERE expires_at IS NOT NULL AND expires_at<=UTC_TIMESTAMP() ORDER BY expires_at LIMIT 200 FOR UPDATE');
  $ids=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
  if($ids){$marks=implode(',',array_fill(0,count($ids),'?'));$del=$db->prepare("DELETE FROM messages WHERE id IN ($marks)");$del->execute($ids);$total+=$del->rowCount();}
  $db->commit();
 }while(count($ids)===200);
 fwrite(STDOUT,"Expired messages removed: $total\n");
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();fwrite(STDERR,"Expiry job failed\n");exit(1);}
