<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
function api_reply(int $status,array $data): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function api_boot(): void {
 header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');
 $https=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off');
 if(PHP_SAPI!=='cli'&&!$https&&!in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true))api_reply(403,['ok'=>false,'message'=>'HTTPS required']);
 session_name('mychatx_auth');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Strict']);session_start();
}
function api_method(string $method): void {if(($_SERVER['REQUEST_METHOD']??'')!==$method){header('Allow: '.$method);api_reply(405,['ok'=>false,'message'=>'Method not allowed']);}}
function api_csrf(): string {if(!isset($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function api_origin(): void {
 $origin=$_SERVER['HTTP_ORIGIN']??'';if($origin==='')return;
 $parts=parse_url($origin);$host=$_SERVER['HTTP_HOST']??'';
 if(!$parts||!in_array($parts['scheme']??'',['http','https'],true)||strcasecmp($parts['host']??'',parse_url('http://'.$host,PHP_URL_HOST)??'')!==0||isset($parts['user'])||isset($parts['pass'])||isset($parts['fragment']))api_reply(403,['ok'=>false,'message'=>'Invalid origin']);
 $originPort=$parts['port']??(($parts['scheme']==='https')?443:80);$serverPort=(int)($_SERVER['SERVER_PORT']??80);
 if((int)$originPort!==$serverPort)api_reply(403,['ok'=>false,'message'=>'Invalid origin port']);
}
function api_json(): array {
 api_origin();if(stripos($_SERVER['CONTENT_TYPE']??'','application/json')!==0)api_reply(415,['ok'=>false,'message'=>'JSON required']);
 $raw=file_get_contents('php://input',false,null,0,16385);if($raw===false||strlen($raw)>16384)api_reply(413,['ok'=>false,'message'=>'Request too large']);
 $data=json_decode($raw,true);if(!is_array($data)||array_is_list($data))api_reply(400,['ok'=>false,'message'=>'JSON object required']);
 $token=$_SERVER['HTTP_X_CSRF_TOKEN']??($data['csrf_token']??'');
 if(!is_string($token)||!hash_equals(api_csrf(),$token))api_reply(403,['ok'=>false,'message'=>'Invalid CSRF token']);
 return $data;
}
function api_user(): int {$id=$_SESSION['user_id']??0;if(!is_int($id)||$id<1)api_reply(401,['ok'=>false,'message'=>'Authentication required']);return $id;}
function api_rate(string $name,int $limit,int $window): void {
 $now=time();$arr=array_values(array_filter($_SESSION['rate_'.$name]??[],static fn($x)=>is_int($x)&&$x>$now-$window));
 if(count($arr)>=$limit)api_reply(429,['ok'=>false,'message'=>'Too many requests']);$arr[]=$now;$_SESSION['rate_'.$name]=$arr;
}
function api_error(Throwable $e): void {error_log('MyChatX API '.get_class($e).': '.$e->getMessage());api_reply(503,['ok'=>false,'message'=>'Service temporarily unavailable']);}
