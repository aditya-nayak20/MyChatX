<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';require_once dirname(__DIR__).'/core/verification.php';
api_boot();api_method('POST');$d=api_json();api_rate('verify',12,3600);
$email=$d['email']??null;$code=$d['code']??null;
if(!is_string($email)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||!is_string($code)||!preg_match('/^[0-9]{6}$/D',$code))api_reply(422,['ok'=>false,'message'=>'Valid email and six-digit code required']);
$key=getenv('MYCHATX_OTP_PEPPER');if(!$key||strlen($key)<32)api_reply(503,['ok'=>false,'message'=>'Verification unavailable']);
try{
 $db=mychatx_db();$db->beginTransaction();
 $s=$db->prepare("SELECT id FROM users WHERE email=? AND status='pending' FOR UPDATE");$s->execute([strtolower(trim($email))]);$user=$s->fetch();
 if(!$user){$db->rollBack();api_reply(400,['ok'=>false,'message'=>'Invalid or expired verification code']);}
 $id=(int)$user['id'];$s=$db->prepare('SELECT code_hash,attempts,expires_at FROM email_verifications WHERE user_id=? FOR UPDATE');$s->execute([$id]);$v=$s->fetch();
 if(!$v||$v['attempts']>=5||strtotime($v['expires_at'].' UTC')<=time()){$db->rollBack();api_reply(400,['ok'=>false,'message'=>'Invalid or expired verification code']);}
 $hash=hash_hmac('sha256',$id.':'.$code,$key);
 if(!hash_equals($v['code_hash'],$hash)){$s=$db->prepare('UPDATE email_verifications SET attempts=attempts+1 WHERE user_id=?');$s->execute([$id]);$db->commit();api_reply(400,['ok'=>false,'message'=>'Invalid or expired verification code']);}
 $s=$db->prepare("UPDATE users SET status='active',email_verified_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'");$s->execute([$id]);$s=$db->prepare('DELETE FROM email_verifications WHERE user_id=?');$s->execute([$id]);$db->commit();api_reply(200,['ok'=>true,'message'=>'Email verified. You may now sign in.']);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();api_error($e);}
