<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';require_once dirname(__DIR__).'/core/verification.php';
api_boot();api_method('POST');$d=api_json();api_rate('resend',3,3600);
$email=$d['email']??null;if(!is_string($email)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254)api_reply(422,['ok'=>false,'message'=>'Valid email required']);
try{
 $db=mychatx_db();$s=$db->prepare("SELECT u.id,v.sent_at FROM users u LEFT JOIN email_verifications v ON v.user_id=u.id WHERE u.email=? AND u.status='pending' LIMIT 1");$s->execute([strtolower(trim($email))]);$u=$s->fetch();
 if($u&&(!$u['sent_at']||strtotime($u['sent_at'].' UTC')<time()-120))verification_send($db,(int)$u['id'],strtolower(trim($email)));
 api_reply(200,['ok'=>true,'message'=>'If this email has a pending account, a code may be sent. Check your inbox.']);
}catch(Throwable $e){api_error($e);}
