<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();
$action=$_GET['action']??'';
if($action==='csrf'){api_method('GET');api_reply(200,['ok'=>true,'csrf_token'=>api_csrf()]);}
if($action==='me'){api_method('GET');$id=api_user();try{$s=mychatx_db()->prepare("SELECT id,full_name,email,status FROM users WHERE id=? AND status='active'");$s->execute([$id]);$u=$s->fetch();if(!$u){unset($_SESSION['user_id']);api_reply(401,['ok'=>false,'message'=>'Session expired']);}api_reply(200,['ok'=>true,'user'=>$u]);}catch(Throwable $e){api_error($e);}}
if($action==='login'){
 api_method('POST');$d=api_json();api_rate('login',8,900);
 $email=$d['email']??'';$password=$d['password']??'';
 if(!is_string($email)||!is_string($password)||strlen($email)>254||strlen($password)>1024)api_reply(422,['ok'=>false,'message'=>'Invalid credentials']);
 try{$s=mychatx_db()->prepare('SELECT id,password_hash,status FROM users WHERE email=? LIMIT 1');$s->execute([strtolower(trim($email))]);$u=$s->fetch();
 if(!$u||!password_verify($password,$u['password_hash'])||$u['status']!=='active')api_reply(401,['ok'=>false,'message'=>'Invalid credentials or account not verified']);
 session_regenerate_id(true);$_SESSION['user_id']=(int)$u['id'];$_SESSION['csrf']=bin2hex(random_bytes(32));api_reply(200,['ok'=>true,'message'=>'Signed in','csrf_token'=>$_SESSION['csrf']]);
 }catch(Throwable $e){api_error($e);}
}
if($action==='logout'){api_method('POST');api_json();$_SESSION=[];if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-3600,$p['path'],$p['domain'],$p['secure'],$p['httponly']);}session_destroy();api_reply(200,['ok'=>true]);}
api_reply(404,['ok'=>false,'message'=>'Unknown action']);
