<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';api_boot();api_method('GET');$me=api_user();
$q=trim((string)($_GET['q']??''));if(strlen($q)>120)api_reply(422,['ok'=>false,'message'=>'Search too long']);
try{$db=mychatx_db();$s=$db->prepare("SELECT id,full_name FROM users WHERE status='active' AND id<>? AND (full_name LIKE ? OR email LIKE ?) ORDER BY full_name ASC LIMIT 30");$pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';$s->execute([$me,$pattern,$pattern]);api_reply(200,['ok'=>true,'users'=>$s->fetchAll()]);}catch(Throwable $e){api_error($e);}
