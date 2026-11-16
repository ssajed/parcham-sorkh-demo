<?php
declare(strict_types=1);
$pageTitle = 'درخواست‌های قابل همراهی';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/* Preview-only movement records. No database, user profile, or live request is queried. */
$sampleMovements = [
    ['id'=>'MV-0182-A','request'=>'PS-1405-0182','direction'=>'رفت','from_city'=>'اردبیل','from_area'=>'محدوده شورابیل','to_city'=>'اردبیل','to_area'=>'میدان شریعتی','date'=>'2026-11-19','date_label'=>'۲۸ آبان ۱۴۰۵','time'=>'۰۸:۳۰','people'=>2,'seats'=>3,'note'=>'مبدأ روی نقشه انتخاب شده است؛ مقصد میدان شریعتی است.','created'=>'۲ ساعت پیش','kind'=>'رفت و برگشت'],
    ['id'=>'MV-0182-B','request'=>'PS-1405-0182','direction'=>'برگشت','from_city'=>'اردبیل','from_area'=>'مصلا','to_city'=>'اردبیل','to_area'=>'محدوده شورابیل','date'=>'1405-08-28','date_label'=>'۲۸ آبان ۱۴۰۵','time'=>'۱۸:۰۰','people'=>2,'seats'=>2,'note'=>'مبدأ مصلا است و مقصد روی نقشه انتخاب شده است.','created'=>'۲ ساعت پیش','kind'=>'رفت و برگشت'],
    ['id'=>'MV-0191-A','request'=>'PS-1405-0191','direction'=>'رفت','from_city'=>'اردبیل','from_area'=>'خیابان دانشگاه','to_city'=>'اردبیل','to_area'=>'مصلا','date'=>'2026-11-20','date_label'=>'۲۹ آبان ۱۴۰۵','time'=>'۰۷:۱۵','people'=>1,'seats'=>1,'note'=>'یک نفر همراه‌جو؛ زمان حرکت تا حدی قابل هماهنگی است.','created'=>'۴ ساعت پیش','kind'=>'فقط رفت'],
    ['id'=>'MV-0196-A','request'=>'PS-1405-0196','direction'=>'رفت','from_city'=>'اردبیل','from_area'=>'شهرک کارشناسان','to_city'=>'اردبیل','to_area'=>'میدان شریعتی','date'=>'2026-11-21','date_label'=>'۳۰ آبان ۱۴۰۵','time'=>'۰۹:۰۰','people'=>3,'seats'=>3,'note'=>'سه نفر در این حرکت حضور دارند؛ لطفاً ظرفیت خودرو را در نظر بگیر.','created'=>'دیروز','kind'=>'فقط رفت'],
    ['id'=>'MV-0203-A','request'=>'PS-1405-0203','direction'=>'برگشت','from_city'=>'اردبیل','from_area'=>'میدان شریعتی','to_city'=>'اردبیل','to_area'=>'محله عالی‌قاپو','date'=>'2026-11-22','date_label'=>'۱ آذر ۱۴۰۵','time'=>'۱۰:۳۰','people'=>2,'seats'=>2,'note'=>'مبدأ میدان شریعتی است؛ مقصد نقطه انتخاب‌شده روی نقشه است.','created'=>'دیروز','kind'=>'فقط برگشت'],
];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#123c32"><meta name="description" content="مشاهده درخواست‌های همراهی برای همراه‌یاران در پرچم سرخ">
<link rel="manifest" href="../manifest.webmanifest"><link rel="icon" href="../assets/icons/icon.svg" type="image/svg+xml">
<title><?= e($pageTitle) ?> | پرچم سرخ</title>
<link rel="stylesheet" href="../assets/css/helper-requests.css"><script src="../assets/js/fa-date-time.js" defer></script><script src="../assets/js/helper-requests.js" defer></script>
</head>
<body>
<div class="page-shell">
<header class="topbar">
<a class="brand" href="../requests/index.php" aria-label="پرچم سرخ"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span><span class="brand-copy"><strong>پرچم سرخ</strong><small>با هم، هم‌مسیر می‌شویم</small></span></a>
<div class="header-actions"><span class="role-chip"><span></span> همراه‌یار</span><a class="header-link" href="../requests/index.php">نمای همراه‌جو <b>←</b></a></div>
</header>
<main class="content">
<section class="hero">
<div class="hero-copy"><div class="eyebrow"><span></span> پنل همراه‌یار</div><h1>هم‌مسیر کسی شو.</h1><p>درخواست‌های همراهی داخل اردبیل را ببین. هر حرکت رفت یا برگشت، جداگانه قابل بررسی است.</p><div class="hero-points"><span><b>✓</b> انتخاب مستقل هر حرکت</span><span><b>✓</b> بدون تعهد مالی اجباری</span></div></div>
<div class="hero-art" aria-hidden="true"><div class="art-circle circle-one"></div><div class="art-circle circle-two"></div><div class="route-line"><i></i><i></i><i></i></div><div class="art-pin pin-start">مبدأ</div><div class="art-pin pin-end">مقصد</div><div class="art-caption">یک مسیر، همراهی تازه</div></div>
</section>
<section class="stats" aria-label="خلاصه درخواست‌ها"><div class="stat-card"><span class="stat-icon">⌖</span><div><strong><?= count($sampleMovements) ?></strong><small>حرکت نمونه</small></div></div><div class="stat-card"><span class="stat-icon date-icon">◷</span><div><strong>۵</strong><small>تاریخ متفاوت</small></div></div><div class="stat-card"><span class="stat-icon people-icon">♙</span><div><strong>۱ تا ۳</strong><small>تعداد همراه‌جو</small></div></div><span class="sample-tag">داده‌های نمایشی</span></section>
<section class="browse-section">
<div class="section-heading"><div><h2>حرکت‌های قابل همراهی</h2><p>برای پیدا کردن مسیر مناسب، از فیلترها استفاده کن.</p></div><span class="result-count" id="result-count"><?= count($sampleMovements) ?> حرکت</span></div>
<div class="filter-panel">
<label class="filter-field search-field"><span>جست‌وجوی مسیر</span><input id="route-search" type="search" placeholder="مثلاً شورابیل، خیابان دانشگاه یا مصلا" autocomplete="off"></label>
<label class="filter-field"><span>تاریخ حرکت</span><input id="date-filter" type="text" inputmode="numeric" autocomplete="off" placeholder="۱۴۰۵/۰۸/۲۵" aria-label="تاریخ شمسی به قالب سال/ماه/روز"></label>
<label class="filter-field"><span>تعداد همراه‌جو</span><select id="people-filter"><option value="">همه تعدادها</option><option value="1">۱ نفر</option><option value="2">۲ نفر</option><option value="3">۳ نفر</option><option value="4">۴ نفر</option></select></label>
<label class="filter-field"><span>نوع حرکت</span><select id="direction-filter"><option value="">همه حرکت‌ها</option><option value="رفت">فقط رفت</option><option value="برگشت">فقط برگشت</option></select></label>
<button class="reset-filters" id="reset-filters" type="button">پاک‌کردن فیلترها</button>
</div>
<div class="movement-list" id="movement-list">
<?php foreach ($sampleMovements as $movement): ?>
<article class="movement-card" data-movement-card data-search="<?= e($movement['from_area'].' '.$movement['to_area']) ?>" data-date="<?= e($movement['date']) ?>" data-people="<?= e((string)$movement['people']) ?>" data-direction="<?= e($movement['direction']) ?>">
<div class="card-top"><div class="movement-badge"><span class="direction-mark"><?= $movement['direction'] === 'رفت' ? '↗' : '↙' ?></span><div><strong>حرکت <?= e($movement['direction']) ?></strong><small><?= e($movement['kind']) ?> <i>·</i> <?= e($movement['request']) ?></small></div></div><span class="availability"><i></i> در انتظار همراه‌یار</span></div>
<div class="route-display"><div class="route-point"><small>مبدأ</small><strong><?= e($movement['from_area']) ?></strong></div><div class="route-connector"><span></span><b>←</b></div><div class="route-point"><small>مقصد</small><strong><?= e($movement['to_area']) ?></strong></div></div>
<div class="movement-facts"><span><b>◷</b><?= e($movement['date_label']) ?>، <?= e($movement['time']) ?></span><span><b>♙</b><?= e((string)$movement['people']) ?> نفر همراه‌جو</span><span><b>⌂</b>ظرفیت موردنیاز: <?= e((string)$movement['seats']) ?> صندلی</span></div>
<?php if ($movement['note'] !== ''): ?><p class="movement-note"><?= e($movement['note']) ?></p><?php endif; ?>
<div class="card-bottom"><span class="posted-time">ثبت درخواست: <?= e($movement['created']) ?></span><div class="card-actions"><a class="route-nav-link" href="geo:0,0?q=<?= rawurlencode($movement['from_area'] . '، اردبیل') ?>">مسیریابی تا مبدأ</a><button type="button" class="interest-button" data-interest="<?= e($movement['id']) ?>">اعلام آمادگی <b>←</b></button></div></div>
</article>
<?php endforeach; ?>
</div>
<div class="empty-state" id="empty-state" hidden><span>⌕</span><strong>حرکتی با این مشخصات پیدا نشد</strong><small>فیلترها را تغییر بده تا گزینه‌های بیشتری ببینی.</small></div>
</section>
<aside class="safety-note"><span class="safety-icon">⌑</span><div><strong>اعلام آمادگی، رزرو نهایی نیست.</strong><p>در نسخه عملیاتی، ظرفیت حرکت هنگام ثبت اعلام آمادگی به‌صورت موقت و امن بررسی و رزرو می‌شود. پذیرش نهایی پس از طی مراحل توافق انجام خواهد شد. اطلاعات تماس و مشخصات حساس نیز پیش از توافق نمایش داده نمی‌شوند.</p></div></aside>
<p class="preview-note">این صفحه پیش‌نمایش رابط کاربری است؛ درخواست‌ها ساختگی‌اند و از حساب کاربری یا پایگاه داده خوانده نمی‌شوند. دکمه‌های اعلام آمادگی در این نسخه هیچ رزرو یا ثبت واقعی انجام نمی‌دهند.</p>
</main>
<footer class="footer"><span>پرچم سرخ</span><span>همراهی داوطلبانه، با احترام و اعتماد</span><span>نسخه پیش‌نمایش</span></footer>
</div>
<div class="demo-toast" id="demo-toast" role="status" aria-live="polite" hidden><span>ⓘ</span><p>این قابلیت در پیش‌نمایش غیرفعال است. ثبت اعلام آمادگی پس از پیاده‌سازی Backend فعال می‌شود.</p><button type="button" id="toast-close" aria-label="بستن پیام">×</button></div>
<script>
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) navigator.serviceWorker.register('../sw.js').catch(() => {});
</script>
</body></html>