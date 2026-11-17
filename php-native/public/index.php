<?php
declare(strict_types=1);
$pageTitle = 'همراهی داوطلبانه';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#123c32">
<meta name="description" content="پرچم سرخ؛ همراهی داوطلبانه در مسیرهای شهری اردبیل.">
<link rel="manifest" href="./manifest.webmanifest">
<link rel="icon" href="./assets/icons/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="./assets/css/home.css">
<title><?= e($pageTitle) ?> | پرچم سرخ</title>
</head>
<body>
<div class="site-shell">
<header class="topbar">
  <a class="brand" href="./index.php" aria-label="صفحه اصلی پرچم سرخ">
    <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
    <span class="brand-copy"><strong>پرچم سرخ</strong><small>همراهی داوطلبانه</small></span>
  </a>
  <nav class="top-nav" aria-label="دسترسی سریع">
    <a href="./requests/index.php">درخواست‌های من</a>
    <a href="./helper/requests.php">همراه‌یار شو</a>
  </nav>
  <a class="top-action" href="./requests/create.php">ثبت درخواست <span aria-hidden="true">←</span></a>
</header>

<main>
  <section class="hero">
    <div class="hero-copy">
      <span class="eyebrow"><i></i> همراهی، با احترام و اعتماد</span>
      <h1>با پرچم سرخ<br><em>به خیابان بیایید</em></h1>
      <p>گاهی یک مسیر، با همراهی هم ساده‌تر می‌شود. درخواستت را ثبت کن یا اگر هم‌مسیر کسی هستی، برای همراهی داوطلبانه اعلام آمادگی کن.</p>
      <div class="hero-actions">
        <a class="button button-primary" href="./requests/create.php">درخواست همراهی <span>←</span></a>
        <a class="button button-light" href="./helper/requests.php">دیدن درخواست‌ها</a>
      </div>
      <div class="hero-footnote"><span class="status-dot"></span> نسخه آزمایشی در اردبیل</div>
    </div>
    <div class="hero-art" aria-hidden="true">
      <div class="art-orbit orbit-a"></div><div class="art-orbit orbit-b"></div>
      <div class="route-path"><i></i><i></i><i></i></div>
      <span class="map-label label-a">مبدأ</span><span class="map-label label-b">هم‌مسیر</span>
      <div class="art-card"><span class="art-card-icon">↗</span><span><strong>یک مسیر مشترک</strong><small>یک همراهی تازه</small></span><b>✓</b></div>
    </div>
  </section>

  <section class="entry-section" aria-labelledby="entry-title">
    <div class="section-heading">
      <div><span class="section-kicker">از کجا شروع کنیم؟</span><h2 id="entry-title">یک قدم ساده برای هم‌مسیر شدن</h2></div>
      <p>نقش خودت را انتخاب کن؛ هر دو مسیر از همین‌جا شروع می‌شوند.</p>
    </div>
    <div class="entry-grid">
      <a class="entry-card seeker-card" href="./requests/create.php">
        <span class="entry-icon">＋</span>
        <span class="entry-content"><strong>به همراه نیاز دارم</strong><small>درخواست همراهی ثبت کن و مسیر و زمانت را مشخص کن.</small><b>ثبت درخواست <span>←</span></b></span>
      </a>
      <a class="entry-card helper-card" href="./helper/requests.php">
        <span class="entry-icon">↗</span>
        <span class="entry-content"><strong>می‌توانم همراهی کنم</strong><small>درخواست‌های ثبت‌شده را ببین و مسیرهای هم‌جهت را پیدا کن.</small><b>مشاهده درخواست‌ها <span>←</span></b></span>
      </a>
    </div>
  </section>

  <section class="principles" aria-label="اصول همراهی">
    <div class="principle"><span>⌑</span><div><strong>حریم خصوصی</strong><small>اطلاعات تماس پس از توافق آشکار می‌شود.</small></div></div>
    <div class="principle"><span>♡</span><div><strong>همراهی داوطلبانه</strong><small>این سامانه آژانس یا سرویس حمل‌ونقل نیست.</small></div></div>
    <div class="principle"><span>◎</span><div><strong>انتخاب آگاهانه</strong><small>جزئیات هر حرکت جداگانه بررسی و توافق می‌شود.</small></div></div>
  </section>
</main>

<footer class="footer">
  <a class="footer-brand" href="./index.php">پرچم سرخ</a>
  <span>با هم، هم‌مسیر می‌شویم.</span>
  <span class="footer-note">نسخه آزمایشی · اردبیل</span>
</footer>
</div>
<script>
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
  window.addEventListener('load', () => navigator.serviceWorker.register('./sw.js').catch(() => {}));
}
</script>
</body>
</html>
