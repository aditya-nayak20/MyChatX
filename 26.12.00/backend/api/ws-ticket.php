<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();api_method('POST');$me=api_user();$d=api_json();api_rate('ws_ticket',12,60);
$secret=getenv('MYCHATX_WS_SECRET');if(!is_string($secret)||strlen($secret)<32)api_reply(503,['ok'=>false,'message'=>'Realtime service not configured']);
try{
 $db=mychatx_db();$s=$db->prepare("SELECT 1 FROM users WHERE id=? AND status='active'");$s->execute([$me]);if(!$s->fetchColumn())api_reply(401,['ok'=>false,'message'=>'Inactive user']);
 $expires=time()+60;$nonce=bin2hex(random_bytes(16));$payload=$me.':'.$expires.':'.$nonce;
 $sig=hash_hmac('sha256',$payload,$secret);api_reply(200,['ok'=>true,'ticket'=>rtrim(strtr(base64_encode($payload.':'.$sig),'+/','-_'),'='),'expires_in'=>60]);
}catch(Throwable $e){api_error($e);}
