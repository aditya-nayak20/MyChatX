<?php
declare(strict_types=1);
function verification_send(PDO $db,int $userId,string $email): bool {
 $from=getenv('MYCHATX_MAIL_FROM');
 $key=getenv('MYCHATX_OTP_PEPPER');
 if(!$from||!filter_var($from,FILTER_VALIDATE_EMAIL)||!$key||strlen($key)<32)return false;
 $code=(string)random_int(100000,999999);
 $hash=hash_hmac('sha256',(string)$userId.':'.$code,$key);
 $s=$db->prepare('INSERT INTO email_verifications(user_id,code_hash,expires_at,attempts,sent_at) VALUES(?, ?, DATE_ADD(UTC_TIMESTAMP(),INTERVAL 10 MINUTE),0,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE code_hash=VALUES(code_hash),expires_at=VALUES(expires_at),attempts=0,sent_at=VALUES(sent_at)');
 $s->execute([$userId,$hash]);
 $subject='MyChatX email verification code';
 $body="Your MyChatX verification code is: ".$code."\nExpires in 10 minutes. Never share this code.";
 $headers='From: '.$from."\r\n".'Content-Type: text/plain; charset=UTF-8';
 return mail($email,$subject,$body,$headers);
}
