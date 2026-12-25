<?php
declare(strict_types=1);

require_once __DIR__ . '/_app-bootstrap.php';

function contact_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$isAuthenticated = Auth::check();
$roles = $isAuthenticated ? Auth::roles() : [];
$phone = '09147486236';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#a8172a">
<meta name="description" content="راه‌های ارتباط با پشتیبانی پرچم سرخ">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/css/app-shell.css?v=20261205-support">
<title>تماس با پشتیبان | پرچم سرخ</title>
<style>
.support-card{max-width:680px;margin:48px auto;padding:28px;border-radius:22px;background:#fff;box-shadow:0 12px 40px rgba(20,30,25,.08);text-align:center}
.support-card h1{margin-top:0}.support-phone{display:inline-flex;align-items:center;justify-content:center;margin:16px 0;padding:14px 24px;border-radius:14px;background:#176b43;color:#fff;text-decoration:none;font-size:1.35rem;font-weight:700;direction:ltr}
.support-note{color:#667085;line-height:2}.support-back{display:inline-block;margin-top:12px;color:#176b43}
</style>
</head>
<body data-app-auth="<?= (int) $isAuthenticated ?>" data-app-roles="<?= contact_e(implode(',', $roles)) ?>">
<div class="page-shell">
<header class="topbar">
  <a class="brand" href="/index.php"><span class="brand-mark"><i></i><i></i><i></i></span><span class="brand-copy"><strong>پرچم سرخ</strong><small>همراهی داوطلبانه</small></span></a>
</header>
<main class="content">
  <section class="support-card">
    <div class="eyebrow">پشتیبانی پرچم سرخ</div>
    <h1>چطور می‌توانیم کمکت کنیم؟</h1>
    <p class="support-note">برای راهنمایی، پیگیری درخواست یا گزارش مشکل، با شماره پشتیبانی تماس بگیر.</p>
    <a class="support-phone" href="tel:<?= contact_e($phone) ?>" dir="ltr"><?= contact_e($phone) ?></a>
    <p class="support-note">تماس با پشتیبانی از طریق شماره بالا انجام می‌شود. لطفاً اطلاعات حساس مانند رمز عبور یا کد تأیید پیامکی را در اختیار هیچ‌کس قرار نده.</p>
    <a class="support-back" href="/index.php">بازگشت به صفحه اصلی</a>
  </section>
</main>
</div>
<script src="/assets/js/app-shell.js?v=20261205-support" defer></script>
</body>
</html>
