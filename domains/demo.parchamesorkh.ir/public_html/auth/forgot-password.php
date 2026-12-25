<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/_app-bootstrap.php';
$e=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$error='';$success='';$stage=isset($_SESSION['password_reset_mobile'])?'reset':'mobile';$mobile=(string)($_SESSION['password_reset_mobile']??'');
if(Http::method()==='POST'){
 if(!Csrf::verify(Http::postString('_token',128))){http_response_code(419);exit('درخواست معتبر نیست.');}
 $action=Http::postString('action',20);
 try{
  if($action==='send_code'){$mobile=MobileNumber::normalize(Http::postString('mobile',30));(new OtpService(SmsGatewayFactory::make()))->requestPasswordResetCode($mobile);$_SESSION['password_reset_mobile']=$mobile;$stage='reset';$success='اگر حسابی با این شماره وجود داشته باشد، کد بازیابی ارسال می‌شود.';}
  elseif($action==='reset'){
   $mobile=(string)($_SESSION['password_reset_mobile']??'');$password=is_string($_POST['password']??null)?$_POST['password']:'';$confirm=is_string($_POST['password_confirmation']??null)?$_POST['password_confirmation']:'';
   if(strlen($password)<10||strlen($password)>72||!hash_equals($password,$confirm))throw new InvalidArgumentException('رمز باید حداقل ۱۰ کاراکتر باشد و تکرار آن یکسان باشد.');
   Database::transaction(function(PDO $pdo)use($mobile,$password):void{if(!(new OtpService(SmsGatewayFactory::make()))->verifyPasswordResetCode($mobile,Http::postString('verification_code',20)))throw new DomainException('کد بازیابی نادرست یا منقضی شده است.');$q=$pdo->prepare('UPDATE users SET password_hash=?,updated_at=NOW() WHERE mobile=?');$q->execute([password_hash($password,PASSWORD_DEFAULT),$mobile]);if($q->rowCount()!==1)throw new DomainException('حساب پیدا نشد.');});
   unset($_SESSION['password_reset_mobile']);Http::redirect('./login.php');
  }else throw new InvalidArgumentException('درخواست نامعتبر است.');
 }catch(InvalidArgumentException|DomainException $ex){$error=$ex->getMessage();}catch(Throwable $ex){error_log('[Paracham] password reset: '.$ex->getMessage());$error='بازیابی رمز در حال حاضر ممکن نیست.';}
}
$csrf=Csrf::token();
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>بازیابی رمز عبور | پرچم سرخ</title><link rel="stylesheet" href="../assets/css/auth.css"><link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/icons/icon.svg"><meta name="theme-color" content="#a8172a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="stylesheet" href="/assets/css/app-shell.css">
</head><body><div class="auth-shell"><header class="auth-header"><a class="brand" href="../index.php">پرچم سرخ</a><a href="./login.php">بازگشت به ورود</a></header><main class="auth-main"><section class="auth-card"><h1>بازیابی رمز عبور</h1><?php if($error):?><p class="alert alert-error"><?=$e($error)?></p><?php endif;?><?php if($success):?><p class="alert alert-success"><?=$e($success)?></p><?php endif;?><?php if($stage==='mobile'):?><form method="post"><input type="hidden" name="_token" value="<?=$e($csrf)?>"><input type="hidden" name="action" value="send_code"><label class="field">شماره موبایل<input name="mobile" type="tel" required dir="ltr"></label><button class="submit-button">ارسال کد بازیابی</button></form><?php else:?><form method="post"><input type="hidden" name="_token" value="<?=$e($csrf)?>"><input type="hidden" name="action" value="reset"><p>شماره تأییدشده: <?=$e($mobile)?></p><label class="field">کد پیامک‌شده<input name="verification_code" inputmode="numeric" required></label><label class="field">رمز جدید<input type="password" name="password" minlength="10" maxlength="72" required></label><label class="field">تکرار رمز جدید<input type="password" name="password_confirmation" minlength="10" maxlength="72" required></label><button class="submit-button">ثبت رمز جدید</button></form><?php endif;?></section></main></div><script src="/assets/js/app-shell.js" defer></script>
</body></html>