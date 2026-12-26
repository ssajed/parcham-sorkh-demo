<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/_app-bootstrap.php';
$e=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$error='';$mobileValue='';
if(Auth::check()){
 if(Auth::hasRole('admin'))Http::redirect('/admin/');
 Http::redirect('/index.php');
}
if(Http::method()==='POST'){
 if(!Csrf::verify(Http::postString('_token',128))){http_response_code(419);exit('درخواست معتبر نیست.');}
 $mobile=MobileNumber::normalize(Http::postString('mobile',30));$mobileValue=$mobile;$password=is_string($_POST['password']??null)?$_POST['password']:'';
 $now=time();$attempts=$_SESSION['login_attempts']??[];$attempts=is_array($attempts)?array_values(array_filter($attempts,fn($t)=>is_int($t)&&$t>$now-900)):[];
 if(count($attempts)>=8)$error='تعداد تلاش‌ها بیش از حد مجاز است. پانزده دقیقه دیگر تلاش کن.';
 elseif(!MobileNumber::isValid($mobile)||$password===''||strlen($password)>4096){$error='شماره موبایل یا رمز عبور صحیح نیست.';$attempts[]=$now;}
 else{try{$q=Database::connection()->prepare('SELECT id,password_hash,account_status,blocked_at FROM users WHERE mobile=? LIMIT 1');$q->execute([$mobile]);$u=$q->fetch();
 if(!$u||!password_verify($password,(string)$u['password_hash'])){$error='شماره موبایل یا رمز عبور صحیح نیست.';$attempts[]=$now;}
 elseif($u['blocked_at']!==null)$error='دسترسی این حساب مسدود شده است.';
 elseif($u['account_status']==='suspended'){Auth::login((int)$u['id']);unset($_SESSION['login_attempts']);Http::redirect('/profile/index.php?suspended=1');}
 elseif($u['account_status']!=='approved')$error='حساب هنوز توسط مدیریت تأیید نشده است.';
 else{Auth::login((int)$u['id']);unset($_SESSION['login_attempts']);if(Auth::hasRole('admin'))Http::redirect('/admin/');if(Auth::hasRole('helper')||Auth::hasRole('seeker'))Http::redirect('/index.php');Auth::logout();$error='برای حساب تو نقشی فعال نیست.';}
 }catch(Throwable $ex){error_log('[Paracham] login failed: '.$ex->getMessage());$error='ورود در حال حاضر ممکن نیست.';}}
 $_SESSION['login_attempts']=$attempts;
}
$csrf=Csrf::token();
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>ورود | پرچم سرخ</title><link rel="stylesheet" href="../assets/css/auth.css"><link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/icons/icon.svg"><meta name="theme-color" content="#a8172a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="stylesheet" href="/assets/css/app-shell.css">
</head><body><div class="auth-shell"><header class="auth-header"><a class="brand" href="../index.php"><strong>پرچم سرخ</strong><small>همراهی داوطلبانه</small></a><a href="../index.php">صفحه اصلی</a></header><main class="auth-main"><section class="auth-intro"><h1>خوش آمدی؛<br><em>هم‌مسیر شو.</em></h1><p>با شماره موبایل و رمز عبورت وارد حساب شو.</p></section><section class="auth-card"><h2>ورود به حساب</h2><?php if($error):?><p class="alert alert-error" role="alert"><?=$e($error)?></p><?php endif;?><form method="post"><input type="hidden" name="_token" value="<?=$e($csrf)?>"><label class="field">شماره موبایل<input name="mobile" type="tel" inputmode="tel" autocomplete="username" value="<?=$e($mobileValue)?>" required dir="ltr"></label><label class="field">رمز عبور<input name="password" type="password" autocomplete="current-password" required></label><button class="submit-button">ورود</button></form><p><a href="./forgot-password.php">فراموشی رمز عبور</a> | <a href="./register.php">ثبت‌نام</a></p></section></main></div><script src="/assets/js/app-shell.js" defer></script>
</body></html>