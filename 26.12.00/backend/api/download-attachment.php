<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();api_method('GET');$user=api_user();api_rate('download_attachment',120,60);
$id=filter_var($_GET['attachment_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id)api_reply(422,['ok'=>false,'message'=>'Valid attachment_id required']);
try{
 $db=mychatx_db();
 $q=$db->prepare("SELECT a.storage_name,a.original_name,a.mime_type,a.byte_size FROM message_attachments a JOIN messages m ON m.id=a.message_id JOIN conversation_members cm ON cm.conversation_id=m.conversation_id AND cm.user_id=? JOIN users u ON u.id=cm.user_id AND u.status='active' LEFT JOIN message_hidden_for_users h ON h.message_id=m.id AND h.user_id=? WHERE a.id=? AND h.message_id IS NULL AND m.deleted_for_everyone_at IS NULL AND (m.expires_at IS NULL OR m.expires_at>UTC_TIMESTAMP()) LIMIT 1");
 $q->execute([$user,$user,$id]);$a=$q->fetch();if(!$a)api_reply(404,['ok'=>false,'message'=>'Attachment not found']);
 $path=dirname(__DIR__).'/private_uploads/'.$a['storage_name'];
 if(!is_file($path))api_reply(404,['ok'=>false,'message'=>'Attachment unavailable']);
 $mime=$a['mime_type'];$safeName=str_replace(['"',"\r","\n"],'_', $a['original_name']);
 header('Content-Type: '.$mime);
 header('Content-Disposition: attachment; filename="'.$safeName.'"; filename*=UTF-8\'\''.rawurlencode($a['original_name']));
 header('X-Content-Type-Options: nosniff');header('Content-Security-Policy: sandbox');
 header('Content-Length: '.filesize($path));readfile($path);exit;
}catch(Throwable $e){api_error($e);}
