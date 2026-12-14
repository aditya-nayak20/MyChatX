<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/core/http.php';
api_boot();$me=api_user();$method=$_SERVER['REQUEST_METHOD']??'';
if($method==='GET'){$id=filter_var($_GET['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);}
else{api_method('POST');$d=api_json();api_rate('chat_appearance',30,60);$id=filter_var($d['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);}
if(!$id)api_reply(422,['ok'=>false,'message'=>'Valid conversation_id required']);
try{
 $db=mychatx_db();
 $q=$db->prepare("SELECT 1 FROM conversation_members cm JOIN users u ON u.id=cm.user_id AND u.status='active' WHERE cm.conversation_id=? AND cm.user_id=?");
 $q->execute([$id,$me]);if(!$q->fetchColumn())api_reply(404,['ok'=>false,'message'=>'Conversation not found']);
 if($method==='POST'){
  $theme=$d['theme']??null;$wallpaper=$d['wallpaper']??null;
  if(!is_string($theme)||!in_array($theme,['blue','green','purple','slate'],true)||!is_string($wallpaper)||!in_array($wallpaper,['dots','plain','grid','warm'],true))api_reply(422,['ok'=>false,'message'=>'Invalid theme or wallpaper']);
  $q=$db->prepare('INSERT INTO conversation_appearances(conversation_id,user_id,theme,wallpaper) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE theme=VALUES(theme),wallpaper=VALUES(wallpaper)');
  $q->execute([$id,$me,$theme,$wallpaper]);
 }else{
  $q=$db->prepare('SELECT theme,wallpaper FROM conversation_appearances WHERE conversation_id=? AND user_id=?');
  $q->execute([$id,$me]);$row=$q->fetch(PDO::FETCH_ASSOC);
  $theme=$row['theme']??'blue';$wallpaper=$row['wallpaper']??'dots';
 }
 api_reply(200,['ok'=>true,'conversation_id'=>$id,'theme'=>$theme,'wallpaper'=>$wallpaper]);
}catch(Throwable $e){api_error($e);}
