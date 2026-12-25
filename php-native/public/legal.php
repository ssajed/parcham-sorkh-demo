<?php
declare(strict_types=1);
require_once __DIR__.'/_app-bootstrap.php';
$key=isset($_GET['document'])&&is_string($_GET['document'])?$_GET['document']:'';
if(!in_array($key,['seeker_terms','helper_contract'],true)){http_response_code(404);exit('سند پیدا نشد.');}
$q=Database::connection()->prepare('SELECT title,version,body FROM legal_documents WHERE document_key=? AND is_active=1 ORDER BY id DESC LIMIT 1');$q->execute([$key]);$doc=$q->fetch();
if(!$doc){http_response_code(404);exit('سند در دسترس نیست.');}
$e=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $e($doc['title'])?> | پرچم سرخ</title><link rel="stylesheet" href="./assets/css/auth.css"><link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/icons/icon.svg"><meta name="theme-color" content="#a8172a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="stylesheet" href="/assets/css/app-shell.css">
</head><body><main class="auth-shell"><article class="auth-card"><small>نسخه <?= $e($doc['version'])?></small><h1><?= $e($doc['title'])?></h1><p><?=nl2br($e($doc['body']))?></p><a class="submit-button link-button" href="./auth/register.php">بازگشت به ثبت‌نام</a></article></main><script src="/assets/js/app-shell.js" defer></script>
</body></html>