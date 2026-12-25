<?php
declare(strict_types=1);
require_once __DIR__ . '/_app-bootstrap.php';
$isAuthenticated = Auth::check();
$appRoles = $isAuthenticated ? Auth::roles() : [];
$accountName = '';
if ($isAuthenticated) {
    $userStatement = Database::connection()->prepare('SELECT first_name, last_name FROM users WHERE id = :id LIMIT 1');
    $userStatement->execute(['id' => Auth::id()]);
    $account = $userStatement->fetch();
    if (is_array($account)) {
        $accountName = trim((string) ($account['first_name'] ?? '') . ' ' . (string) ($account['last_name'] ?? ''));
    }
}
$pageTitle = 'همراهی داوطلبانه';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#8f1424">
<meta name="description" content="پرچم سرخ؛ سامانه همراهی داوطلبانه برای همراه‌جویان و همراه‌یاران.">
<link rel="manifest" href="./manifest.webmanifest">
<link rel="icon" href="./assets/icons/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="./assets/css/home.css">
<title><?= e($pageTitle) ?> | پرچم سرخ</title>
<link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/icons/icon.svg"><meta name="theme-color" content="#a8172a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="stylesheet" href="/assets/css/app-shell.css">
</head>
<body data-app-auth="<?= (int) $isAuthenticated ?>" data-app-roles="<?= e(implode(',', $appRoles)) ?>">
<div class="site-shell">
<header class="topbar">
  <a class="brand" href="./index.php" aria-label="صفحه اصلی پرچم سرخ">
    <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
    <span class="brand-copy"><strong>پرچم سرخ</strong><small>سامانه همراهی داوطلبانه</small></span>
  </a>
  <?php if (!$isAuthenticated): ?>
  <nav class="top-nav" aria-label="دسترسی سریع">
    <a href="./auth/register.php?role=seeker">ثبت درخواست همراهی</a>
    <a href="./auth/login.php">ورود کاربران</a>
  </nav>
  <a class="top-action" href="./auth/register.php">ثبت‌نام <span aria-hidden="true">←</span></a>
  <?php else: ?>
  <nav class="top-nav" aria-label="دسترسی سریع"></nav>
  <a class="top-action" href="<?= in_array('admin', $appRoles, true) ? '/admin/' : (in_array('seeker', $appRoles, true) ? '/requests/index.php' : '/helper/requests.php') ?>"><?= e($accountName !== '' ? $accountName : 'حساب کاربری') ?></a>
  <?php endif; ?>
</header>
<main>
  <section class="hero">
    <div class="hero-copy">
      <span class="eyebrow"><i></i> همراهی، با احترام و اعتماد</span>
      <h1>با پرچم سرخ<br><em>به خیابان بیایید</em></h1>
      <p>اگر برای بخشی از مسیر به همراه نیاز داری، یا می‌توانی داوطلبانه هم‌مسیر فرد دیگری شوی، پرچم سرخ راهی برای ثبت درخواست و هماهنگی دوطرفه فراهم می‌کند.</p>
      <div class="hero-actions">
        <a class="button button-primary" href="./auth/register.php?role=seeker">ساخت حساب کاربری <span>←</span></a>
        <a class="button button-light" href="#how-it-works">آشنایی با روند همراهی</a>
      </div>
      <div class="hero-footnote"><span class="status-dot"></span> همراهی داوطلبانه؛ بدون پرداخت اجباری</div>
    </div>
    <div class="hero-art" aria-hidden="true">
      <div class="art-orbit orbit-a"></div><div class="art-orbit orbit-b"></div>
      <div class="route-path"><i></i><i></i><i></i></div>
      <span class="map-label label-a">مبدأ</span><span class="map-label label-b">مقصد</span>
      <div class="art-card"><span class="art-card-icon">↗</span><span><strong>یک مسیر مشترک</strong><small>با توافق دوطرفه</small></span><b>✓</b></div>
    </div>
  </section>
  <section class="entry-section" id="how-it-works" aria-labelledby="entry-title">
    <div class="section-heading">
      <div><span class="section-kicker">شروع استفاده از سامانه</span><h2 id="entry-title">نقش خودت را انتخاب کن</h2></div>
      <p>پس از ساخت حساب و تأیید اطلاعات، می‌توانی از امکانات متناسب با نقش خودت استفاده کنی.</p>
    </div>
    <div class="entry-grid">
      <a class="entry-card seeker-card" href="./auth/register.php?role=seeker">
        <span class="entry-icon">＋</span>
        <span class="entry-content"><strong>همراه‌جو (مسافر)</strong><small>درخواست همراهی ثبت کن، مسیر و زمان را مشخص کن و اعلام آمادگی‌ها را بررسی کن.</small><b>ثبت‌نام همراه‌جو <span>←</span></b></span>
      </a>
      <a class="entry-card helper-card" href="./auth/register.php?role=helper">
        <span class="entry-icon">↗</span>
        <span class="entry-content"><strong>همراه‌یار (راننده)</strong><small>مشخصات خودرو را ثبت کن، مدارک را برای بررسی مدیریت بفرست و برای درخواست‌ها اعلام آمادگی کن.</small><b>ثبت‌نام همراه‌یار <span>←</span></b></span>
      </a>
    </div>
  </section>
  <section class="principles" aria-label="اصول همراهی">
    <div class="principle"><span>⌑</span><div><strong>حریم خصوصی</strong><small>اطلاعات تماس پس از ثبت توافق در دسترس طرفین قرار می‌گیرد.</small></div></div>
    <div class="principle"><span>♡</span><div><strong>همراهی داوطلبانه</strong><small>پرچم سرخ آژانس یا سرویس حمل‌ونقل نیست و پرداخت اجباری ندارد.</small></div></div>
    <div class="principle"><span>◎</span><div><strong>توافق دوطرفه</strong><small>هر حرکت جداگانه بررسی می‌شود و انتخاب همراه‌یار با همراه‌جو است.</small></div></div>
  </section>
</main>
<footer class="footer">
  <a class="footer-brand" href="./index.php">پرچم سرخ</a>
  <span>با هم، هم‌مسیر می‌شویم.</span>
  <span class="footer-note">همراهی داوطلبانه، با احترام و اعتماد</span>
</footer>
</div>
<script src="/assets/js/app-shell.js" defer></script>
</body>
</html>