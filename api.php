<?php
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
header('Content-Type: application/json; charset=utf-8');
$file=__DIR__.'/data.php';
$db=is_file($file)?json_decode(substr(file_get_contents($file),15),true):['user'=>'admin','hash'=>password_hash('n362uqxaxm',PASSWORD_DEFAULT),'site'=>null];
function out($a,$c=200){http_response_code($c);echo json_encode($a,JSON_UNESCAPED_UNICODE);exit;}
function save(){global $file,$db;if(file_put_contents($file,"<?php exit; ?>\n".json_encode($db,JSON_UNESCAPED_UNICODE),LOCK_EX)===false)out(['error'=>'پوشه‌ی هاست اجازه‌ی نوشتن ندارد'],500);}
$a=$_GET['a']??'get';
if($a==='get')out(['site'=>$db['site']]);
if($a==='me')out(['ok'=>!empty($_SESSION['ok'])]);
if($_SERVER['REQUEST_METHOD']!=='POST'||($_SERVER['HTTP_X_PANEL']??'')!=='1')out(['error'=>'درخواست نامعتبر'],400);
$in=json_decode(file_get_contents('php://input'),true)?:[];
if($a==='login'){
  if(($in['user']??'')===$db['user']&&password_verify($in['pass']??'',$db['hash'])){session_regenerate_id(true);$_SESSION['ok']=1;out(['ok'=>1]);}
  sleep(2);out(['error'=>'کاربر گرامی، نام کاربری یا رمز عبور وارد‌شده صحیح نمی‌باشد.'],401);
}
if(empty($_SESSION['ok']))out(['error'=>'دوباره وارد شوید'],401);
if($a==='logout'){session_destroy();out(['ok'=>1]);}
if($a==='save'){$db['site']=$in['site'];save();out(['ok'=>1]);}
if($a==='account'){
  if(!password_verify($in['old']??'',$db['hash']))out(['error'=>'رمز فعلی اشتباه است'],403);
  if(strlen($in['pass']??'')<8||trim($in['user']??'')==='')out(['error'=>'نام کاربری خالی نباشد و رمز حداقل ۸ حرف باشد'],400);
  $db['user']=trim($in['user']);$db['hash']=password_hash($in['pass'],PASSWORD_DEFAULT);save();out(['ok'=>1]);
}
if($a==='upload'){
  $f=$_FILES['img']??null;
  if(!$f||$f['error']||$f['size']>5*1024*1024)out(['error'=>'آپلود نشد (حداکثر ۵ مگابایت)'],400);
  $types=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp',IMAGETYPE_GIF=>'gif'];
  $info=getimagesize($f['tmp_name']);
  if(!$info||!isset($types[$info[2]]))out(['error'=>'فقط عکس مجاز است'],400);
  $name='works/'.bin2hex(random_bytes(8)).'.'.$types[$info[2]];
  if(!move_uploaded_file($f['tmp_name'],__DIR__.'/'.$name))out(['error'=>'ذخیره نشد'],500);
  out(['path'=>$name]);
}
out(['error'=>'ناشناخته'],404);
