<?php
declare(strict_types=1);
$pageTitle = 'درخواست‌های من';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/*
 * Preview-only sample data. Replace with authenticated, server-side records
 * after the PHP backend and database layer are implemented.
 */
$sampleRequests = [
    [
        'code' => 'PS-1405-0182', 'created' => '۱۴۰۵/۰۸/۲۲', 'type' => 'رفت و برگشت',
        'movements' => [
            ['direction' => 'رفت', 'from' => 'تهران، میدان آزادی', 'to' => 'کرج، میدان شهدا', 'date' => '۱۴۰۵/۰۸/۲۸', 'time' => '۰۸:۳۰', 'people' => '۲ نفر', 'status' => 'open', 'status_label' => 'در انتظار همراه‌یار', 'responses' => 2],
            ['direction' => 'برگشت', 'from' => 'کرج، میدان شهدا', 'to' => 'تهران، میدان آزادی', 'date' => '۱۴۰۵/۰۸/۲۸', 'time' => '۱۸:۰۰', 'people' => '۲ نفر', 'status' => 'awaiting_confirmation', 'status_label' => 'دارای اعلام آمادگی', 'responses' => 1],
        ],
    ],
    [
        'code' => 'PS-1405-0167', 'created' => '۱۴۰۵/۰۸/۱۹', 'type' => 'فقط رفت',
        'movements' => [
            ['direction' => 'رفت', 'from' => 'تهران، ونک', 'to' => 'قزوین، مرکز شهر', 'date' => '۱۴۰۵/۰۸/۲۵', 'time' => '۰۷:۰۰', 'people' => '۱ نفر', 'status' => 'agreed', 'status_label' => 'توافق انجام شد', 'responses' => 1],
        ],
    ],
    [
        'code' => 'PS-1405-0114', 'created' => '۱۴۰۵/۰۸/۱۰', 'type' => 'فقط رفت',
        'movements' => [
            ['direction' => 'رفت', 'from' => 'کرج، گوهردشت', 'to' => 'تهران، انقلاب', 'date' => '۱۴۰۵/۰۸/۱۲', 'time' => '۰۹:۰۰', 'people' => '۳ نفر', 'status' => 'completed', 'status_label' => 'همراهی تکمیل شد', 'responses' => 2],
        ],
    ],
];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#123c32"><meta name="description" content="پیگیری درخواست‌های همراهی در پرچم سرخ">
<link rel="manifest" href="../manifest.webmanifest"><link rel="icon" href="../assets/icons/icon.svg" type="image/svg+xml">
<title><?= e($pageTitle) ?> | پرچم سرخ</title>
<link rel="stylesheet" href="../assets/css/requests-list.css"><script src="../assets/js/requests-list.js" defer></script>
</head>
<body>
<div class="page-shell">
<header class="topbar">
<a class="brand" href="./index.php" aria-label="پرچم سرخ"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span><span class="brand-copy"><strong>پرچم سرخ</strong><small>با هم، هم‌مسیر می‌شویم</small></span></a>
<div class="header-actions"><span class="role-chip"><span></span> همراه‌جو</span><a class="header-link" href="../helper/requests.php">نمای همراه‌یار <b>←</b></a><a class="header-link" href="./create.php">درخواست جدید <b>＋</b></a></div>
</header>
<main class="content">
<div class="page-heading"><div><div class="eyebrow"><span></span> پنل همراه‌جو</div><h1>درخواست‌های من</h1><p>وضعیت هر حرکت را جداگانه پیگیری کن؛ رفت و برگشت می‌توانند توافق‌های مستقل داشته باشند.</p></div><a class="new-request" href="./create.php"><span>＋</span> ثبت درخواست همراهی</a></div>
<section class="summary-grid" aria-label="خلاصه درخواست‌ها">
<div class="summary-card"><span class="summary-icon total">▤</span><div><strong>۳</strong><small>کل درخواست‌ها</small></div></div>
<div class="summary-card"><span class="summary-icon waiting">◷</span><div><strong>۱</strong><small>در انتظار همراه‌یار</small></div></div>
<div class="summary-card"><span class="summary-icon response">◎</span><div><strong>۱</strong><small>دارای اعلام آمادگی</small></div></div>
<div class="summary-card"><span class="summary-icon done">✓</span><div><strong>۱</strong><small>تکمیل‌شده</small></div></div>
</section>
<section class="requests-section">
<div class="section-top"><div><h2>فهرست درخواست‌ها</h2><p>جدیدترین درخواست‌ها در ابتدا نمایش داده می‌شوند.</p></div><span class="sample-tag">داده‌های نمونه</span></div>
<div class="filters" role="group" aria-label="فیلتر درخواست‌ها">
<button type="button" class="filter active" data-filter="all" aria-pressed="true">همه <span>۳</span></button>
<button type="button" class="filter" data-filter="open" aria-pressed="false">در انتظار همراه‌یار</button>
<button type="button" class="filter" data-filter="awaiting_confirmation" aria-pressed="false">اعلام آمادگی</button>
<button type="button" class="filter" data-filter="agreed" aria-pressed="false">توافق‌شده</button>
<button type="button" class="filter" data-filter="completed" aria-pressed="false">تکمیل‌شده</button>
</div>
<div class="request-list" id="request-list">
<?php foreach ($sampleRequests as $request): ?>
<article class="request-card" data-request-card data-statuses="<?= e(implode(' ', array_column($request['movements'], 'status'))) ?>">
<div class="request-card-head"><div class="request-identity"><span class="request-symbol">⌁</span><div><strong>درخواست <?= e($request['code']) ?></strong><small>ثبت‌شده در <?= e($request['created']) ?> <i>·</i> <?= e($request['type']) ?></small></div></div><button type="button" class="details-toggle" aria-expanded="false">جزئیات حرکت‌ها <span>⌄</span></button></div>
<div class="movement-list">
<?php foreach ($request['movements'] as $movement): ?>
<div class="movement-row">
<div class="movement-top"><div class="movement-name"><span class="direction-icon"><?= $movement['direction'] === 'رفت' ? '↗' : '↙' ?></span><strong>حرکت <?= e($movement['direction']) ?></strong></div><span class="status status-<?= e($movement['status']) ?>"><?= e($movement['status_label']) ?></span></div>
<div class="route"><div><small>مبدأ</small><strong><?= e($movement['from']) ?></strong></div><span class="route-arrow">←</span><div><small>مقصد</small><strong><?= e($movement['to']) ?></strong></div></div>
<div class="movement-meta"><span>◷ <?= e($movement['date']) ?>، <?= e($movement['time']) ?></span><span>♙ <?= e($movement['people']) ?></span><span>◉ <?= e((string) $movement['responses']) ?> اعلام آمادگی</span></div>
</div>
<?php endforeach; ?>
</div>
<div class="request-card-foot"><span>شناسه فقط برای نمایش نمونه است</span><a href="./create.php">ثبت درخواست تازه <b>←</b></a></div>
</article>
<?php endforeach; ?>
</div>
<div class="empty-state" id="empty-state" hidden><span>⌕</span><strong>درخواستی با این وضعیت پیدا نشد</strong><small>فیلتر دیگری را انتخاب کن یا درخواست جدیدی ثبت کن.</small></div>
</section>
<div class="privacy-strip"><span>⌑</span><p><strong>حریم خصوصی محفوظ است.</strong> اطلاعات تماس و جزئیات حساس فقط پس از توافق همان حرکت در اختیار طرفین قرار می‌گیرد.</p></div>
<p class="preview-note">این صفحه پیش‌نمایش رابط کاربری است؛ اطلاعات بالا ساختگی‌اند و از حساب کاربری یا پایگاه داده خوانده نمی‌شوند.</p>
</main>
<footer class="footer"><span>پرچم سرخ</span><span>همراهی داوطلبانه، با احترام و اعتماد</span><span>نسخه پیش‌نمایش</span></footer>
</div>
<script>
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) navigator.serviceWorker.register('../sw.js').catch(() => {});
</script>
</body></html>