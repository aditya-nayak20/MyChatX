<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();api_method('POST');$user=api_user();api_origin();api_rate('upload_attachment',15,60);
$token=$_SERVER['HTTP_X_CSRF_TOKEN']??($_POST['csrf_token']??'');
if(!is_string($token)||!hash_equals(api_csrf(),$token))api_reply(403,['ok'=>false,'message'=>'Invalid CSRF token']);
$id=filter_var($_POST['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id||!isset($_FILES['file'])||!is_array($_FILES['file']))api_reply(422,['ok'=>false,'message'=>'Conversation and file required']);
$f=$_FILES['file'];
if(($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)api_reply(422,['ok'=>false,'message'=>'Upload failed or exceeded PHP limits']);
$size=(int)($f['size']??0);
if($size<1||$size>10485760||!is_uploaded_file($f['tmp_name']??''))api_reply(422,['ok'=>false,'message'=>'File must be 1 byte to 10 MB']);
$allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf','text/plain'=>'txt','audio/webm'=>'webm','video/webm'=>'webm','audio/ogg'=>'ogg','application/ogg'=>'ogg','audio/mp4'=>'m4a','audio/x-m4a'=>'m4a','video/mp4'=>'mp4'];
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
if(!isset($allowed[$mime]))api_reply(415,['ok'=>false,'message'=>'Unsupported file type']);
$voice=in_array($mime,['audio/webm','audio/ogg','application/ogg','audio/mp4','audio/x-m4a'],true);
$video=in_array($mime,['video/mp4','video/webm'],true);
if($voice&&$size>5242880)api_reply(422,['ok'=>false,'message'=>'Voice note exceeds 5 MB']);
$name=basename(str_replace('\\','/',(string)($f['name']??'file')));
$name=substr(preg_replace('/[\x00-\x1F\x7F]/','',$name),0,200);
if($name==='')$name='attachment.'.$allowed[$mime];
$storage=bin2hex(random_bytes(32));
$dir=dirname(__DIR__).'/private_uploads';
if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))api_reply(503,['ok'=>false,'message'=>'Upload storage unavailable']);
$path=$dir.'/'.$storage;
try{
 $db=mychatx_db();
 $q=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $q->execute([$id,$user]);if(!$q->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 if(!move_uploaded_file($f['tmp_name'],$path))api_reply(503,['ok'=>false,'message'=>'Unable to store file']);
 chmod($path,0600);
 $db->beginTransaction();
 $q=$db->prepare("INSERT INTO messages(conversation_id,sender_id,body,expires_at) SELECT ?,?, ?,CASE WHEN COALESCE(ds.duration_seconds,0)=0 THEN NULL ELSE UTC_TIMESTAMP()+INTERVAL ds.duration_seconds SECOND END FROM (SELECT 1) x LEFT JOIN conversation_disappearing_settings ds ON ds.conversation_id=?");
 $q->execute([$id,$user,$voice?'[Voice message]':($video?'[Video message]':'[Attachment]'),$id]);$message=(int)$db->lastInsertId();
 $q=$db->prepare('INSERT INTO message_attachments(message_id,storage_name,original_name,mime_type,byte_size) VALUES(?,?,?,?,?)');
 $q->execute([$message,$storage,$name,$mime,$size]);$db->commit();
 api_reply(201,['ok'=>true,'message_id'=>$message,'attachment_id'=>(int)$db->lastInsertId()]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if(is_file($path))unlink($path);api_error($e);}
