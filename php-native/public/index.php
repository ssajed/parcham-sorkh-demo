<?php
declare(strict_types=1);
require_once __DIR__ . '/_app-bootstrap.php';
$isAuthenticated = Auth::check();
$appRoles = $isAuthenticated ? Auth::roles() : [];
$hasAssignedHelperRole = $isAuthenticated && Auth::hasAssignedRole('helper');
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

<link rel="icon" href="./assets/icons/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/css/home.css?v=20261129-role-ui-r1">
<title><?= e($pageTitle) ?> | پرچم سرخ</title>
<link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/icons/icon.svg"><meta name="theme-color" content="#a8172a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="stylesheet" href="/assets/css/app-shell.css?v=20261129-nav-r1">
<style>
.helper-activation-prompt{display:flex;flex-direction:column;align-items:flex-start;gap:8px;margin-top:8px;padding:12px 14px;border:1px solid #dce9df;border-radius:12px;background:#f7fbf8;color:#52675a;max-width:390px}
.helper-activation-prompt span{font-size:11px;line-height:2}
.helper-activation-prompt a{display:inline-flex;align-items:center;gap:7px;padding:8px 11px;border-radius:9px;background:#e4f3e9;color:#176b43;font-size:11px;font-weight:800}
.helper-activation-prompt a i{font-style:normal;font-size:15px}
@media(max-width:700px){.helper-activation-prompt{padding:10px 11px}.helper-activation-prompt span,.helper-activation-prompt a{font-size:10px}}
</style>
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
  <?php if ($isAuthenticated): ?>
  <section class="role-dashboard" aria-labelledby="role-dashboard-title">
    <div class="role-dashboard-heading">
      <span class="section-kicker">پروفایل کاربری پرچم سرخ</span>
      <h1 id="role-dashboard-title">سلام<?= $accountName !== '' ? '، ' . e($accountName) : '' ?>؛ کدام نقش را انتخاب می‌کنی؟</h1>
      <p>برای ادامه، وارد پنل همراه‌جو یا همراه‌یار شو. رنگ هر پنل با نقش آن متفاوت است و فقط دسترسی‌های فعال حسابت قابل انتخاب هستند.</p>
    </div>
    <div class="role-dashboard-grid">
      <?php $canSeeker = in_array('seeker', $appRoles, true); ?>
      <?php if ($canSeeker): ?>
      <a class="role-dashboard-card role-seeker is-enabled" href="/requests/index.php">
      <?php else: ?>
      <div class="role-dashboard-card role-seeker is-disabled" aria-disabled="true">
      <?php endif; ?>
        <span class="role-card-symbol" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><path d="M24 5.5c-8.3 0-15 6.7-15 15 0 11 15 22 15 22s15-11 15-22c0-8.3-6.7-15-15-15Z" stroke="currentColor" stroke-width="2.8"/><circle cx="24" cy="20.5" r="5.5" stroke="currentColor" stroke-width="2.8"/></svg></span>
        <span class="role-card-copy">
          <strong>همراه‌جو (مسافر)</strong>
          <small>پنل مستقل همراه‌جو</small>
          <span>ثبت درخواست همراهی، مشاهده درخواست‌ها و پیگیری اعلام آمادگی همراه‌یاران</span>
          <b><?= $canSeeker ? 'ورود به پنل همراه‌جو' : 'دسترسی همراه‌جو فعال نیست' ?> <i>←</i></b>
        </span>
        <span class="role-card-status"><?= $canSeeker ? 'فعال' : 'غیرفعال' ?></span>
      <?php if ($canSeeker): ?></a><?php else: ?></div><?php endif; ?>

      <?php $canHelper = in_array('helper', $appRoles, true); ?>
      <?php if ($canHelper): ?>
      <a class="role-dashboard-card role-helper is-enabled" href="/helper/requests.php">
      <?php else: ?>
      <div class="role-dashboard-card role-helper is-disabled" aria-disabled="true">
      <?php endif; ?>
        <span class="role-card-symbol" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><path d="M7 31.5 11 20c.8-2.3 2.8-3.8 5.2-3.8h15.6c2.4 0 4.4 1.5 5.2 3.8l4 11.5v7H7v-7Z" stroke="currentColor" stroke-width="2.8" stroke-linejoin="round"/><path d="M12 27h24M15 16l2.5-6h13l2.5 6M14 38.5v3M34 38.5v3" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"/><circle cx="14" cy="32" r="2" fill="currentColor"/><circle cx="34" cy="32" r="2" fill="currentColor"/></svg></span>
        <span class="role-card-copy">
          <strong>همراه‌یار (راننده)</strong>
          <small>پنل مستقل همراه‌یار</small>
          <span>مشاهده درخواست‌ها، اعلام آمادگی و مدیریت همراهی‌های پذیرفته‌شده</span>
          <b><?= $canHelper ? 'ورود به پنل همراه‌یار' : 'دسترسی همراه‌یار فعال نیست' ?> <i>←</i></b>
          <?php if (!$canHelper): ?>
          <div class="helper-activation-prompt">
            <?php if ($hasAssignedHelperRole): ?>
            <span>نقش همراه‌یار برای حساب تو تأیید شده، اما تا امضای توافق‌نامه فعال نمی‌شود.</span>
            <a href="/helper/requests.php">مطالعه و امضای توافق‌نامه <i>←</i></a>
            <?php else: ?>
            <span>اگر می‌خواهی همراه‌یار شوی، خودروی خودت را ثبت کن و درخواستت را برای تأیید مدیریت بفرست.</span>
            <a href="/profile/vehicle.php?panel=helper">ثبت خودرو و درخواست همراه‌یار شدن <i>←</i></a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </span>
        <span class="role-card-status"><?= $canHelper ? 'فعال' : 'غیرفعال' ?></span>
      <?php if ($canHelper): ?></a><?php else: ?></div><?php endif; ?>
    </div>
    <p class="role-dashboard-note">پروفایل همراه‌جو و همراه‌یار مستقل هستند؛ فعال بودن هر نقش، دسترسی نقش دیگر را تغییر نمی‌دهد.</p>
  </section>
  <?php else: ?>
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
  <?php endif; ?>
</main>
<footer class="footer">
  <a class="footer-brand" href="./index.php">پرچم سرخ</a>
  <span>با هم، هم‌مسیر می‌شویم.</span>
  <span class="footer-note">همراهی داوطلبانه، با احترام و اعتماد</span>
  <a href="/contact.php">تماس با پشتیبان</a>
  <div class="enamad-seal" style="margin:12px auto;max-width:130px">
    <a referrerpolicy="origin" target="_blank" rel="noopener" href="https://trustseal.enamad.ir/?id=8757276&Code=183N8nqoRrW88Sok7VzVbFXGeFG795AU">
      <img referrerpolicy="origin" src="https://trustseal.enamad.ir/logo.aspx?id=8757276&Code=183N8nqoRrW88Sok7VzVbFXGeFG795AU" alt="نماد اعتماد الکترونیکی پرچم سرخ" style="cursor:pointer;max-width:100%;height:auto" code="183N8nqoRrW88Sok7VzVbFXGeFG795AU">
    </a>
  </div>
</footer>
</div>
<script src="/assets/js/app-shell.js?v=20261202-user-profile-r2" defer></script>
</body>
</html>