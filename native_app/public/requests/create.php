<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireApproved();
if (!Auth::hasRole('seeker')) {
    http_response_code(403);
    exit('این صفحه فقط برای همراه‌جو است.');
}
$csrfToken = Csrf::token();
$pageTitle = 'ثبت درخواست همراهی';
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#8f1424">
<meta name="description" content="ثبت درخواست همراهی و مشخص کردن مسیر و زمان حرکت.">
<link rel="manifest" href="../manifest.webmanifest">
<link rel="icon" href="../assets/icons/icon.svg" type="image/svg+xml">
<title><?= e($pageTitle) ?> | پرچم سرخ</title>
<link rel="stylesheet" href="../assets/css/request-create.css">
<script src="../assets/js/fa-date-time.js" defer></script>
<script src="../assets/js/jalali-date-picker.js" defer></script>
<script src="../assets/js/time-picker.js" defer></script>
<script src="../assets/js/request-create.js" defer></script>
<link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/icons/icon.svg"><meta name="theme-color" content="#a8172a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="stylesheet" href="/assets/css/app-shell.css">
</head>
<body data-app-auth="<?= (int) Auth::check() ?>" data-app-roles="<?= e(implode(',', Auth::roles())) ?>">
<div class="app-shell">
<header class="topbar">
<a class="brand" href="../index.php" aria-label="پرچم سرخ">
    <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
    <span class="brand-copy"><strong>پرچم سرخ</strong><small>با هم، هم‌مسیر می‌شویم</small></span>
</a>
<div class="topbar-side">
    <span class="secure-note"><span class="secure-dot"></span> پنل همراه‌جو</span>
    <a class="back-link" href="./index.php">درخواست‌های من <span aria-hidden="true">←</span></a>
</div>
</header>
<main class="main-layout">
<section class="intro">
    <div class="eyebrow"><span></span> همراه‌جو <b>/</b> ثبت درخواست</div>
    <h1>برای مسیرت، <em>همراه</em> پیدا کن.</h1>
    <p>مبدأ، مقصد و زمان موردنظرت را وارد کن. درخواست تو برای همراه‌یاران واجد شرایط نمایش داده می‌شود تا در صورت تمایل اعلام آمادگی کنند.</p>
    <div class="intro-points">
        <span><b>✓</b> بدون پرداخت اجباری</span>
        <span><b>✓</b> اطلاعات تماس پس از توافق</span>
        <span><b>✓</b> رفت و برگشت مستقل</span>
    </div>
</section>
<section class="form-card" aria-labelledby="form-title">
<div class="form-card-head">
    <div><span class="section-kicker">فرم درخواست همراهی</span><h2 id="form-title">اطلاعات حرکت را وارد کن</h2></div>
    <span class="step-count" id="step-count">مرحله ۱ از ۳</span>
</div>
<nav class="stepper" aria-label="مراحل ثبت درخواست">
    <div class="step active" data-step-indicator="1"><span>۱</span><small>نوع حرکت</small></div>
    <div class="step-line"></div>
    <div class="step" data-step-indicator="2"><span>۲</span><small>مسیر و زمان</small></div>
    <div class="step-line"></div>
    <div class="step" data-step-indicator="3"><span>۳</span><small>بازبینی</small></div>
</nav>
<form id="request-form" method="post" action="../actions/accompaniment.php" novalidate>
<input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
<input type="hidden" name="action" value="create">
<section class="form-step active" data-step="1">
    <div class="step-heading">
        <span class="step-icon">↔</span>
        <div><h3>کدام حرکت را نیاز داری؟</h3><p>می‌توانی رفت، برگشت یا هر دو را جداگانه ثبت کنی.</p></div>
    </div>
    <div class="journey-options">
        <label class="journey-option selected">
            <input type="checkbox" name="movement_types[]" value="out" checked>
            <span class="option-icon">↗</span>
            <span class="option-text"><strong>رفت</strong><small>از مبدأ به مقصد</small></span>
            <span class="radio-mark"></span>
        </label>
        <label class="journey-option">
            <input type="checkbox" name="movement_types[]" value="back">
            <span class="option-icon round-icon">↙</span>
            <span class="option-text"><strong>برگشت</strong><small>مسیر بازگشت، با زمان مستقل</small></span>
            <span class="radio-mark"></span>
        </label>
    </div>
    <div class="privacy-note">
        <span class="privacy-icon">⌑</span>
        <p><strong>اطلاعات مکانی با حداقل جزئیات.</strong> نام مبدأ و مقصدی را وارد کن که برای هماهنگی کافی باشد؛ موقعیت زنده یا مسیر لحظه‌ای ردیابی نمی‌شود.</p>
    </div>
</section>
<section class="form-step" data-step="2">
    <div class="movement-editor" id="out-editor">
        <div class="step-heading">
            <span class="step-icon">↗</span>
            <div><h3>جزئیات حرکت رفت</h3><p>مبدأ و مقصد را با نام محل، خیابان یا نشانه شناخته‌شده بنویس.</p></div>
        </div>
        <div class="field-grid detail-grid">
            <label class="field"><span>مبدأ <b>*</b></span><input name="out_origin_label" type="text" maxlength="255" placeholder="مثلاً نام محله یا میدان" autocomplete="off"></label>
            <label class="field"><span>مقصد <b>*</b></span><input name="out_destination" type="text" maxlength="255" placeholder="مثلاً نام خیابان یا مرکز درمانی" autocomplete="off"></label>
            <label class="field"><span>تاریخ حرکت <b>*</b></span><div class="jalali-date-picker"><input name="out_date_display" type="text" placeholder="انتخاب از تقویم" data-jalali-date data-jalali-picker readonly><button class="date-picker-trigger" type="button" data-calendar-trigger aria-label="باز کردن تقویم تاریخ رفت">▦</button></div><input name="out_date" type="hidden"></label>
            <label class="field"><span>ساعت حرکت <b>*</b></span><div class="clock-time-picker"><input name="out_time_display" type="text" placeholder="انتخاب ساعت" data-24-hour-time data-clock-picker readonly><button class="time-picker-trigger" type="button" data-clock-trigger aria-label="انتخاب ساعت حرکت رفت">◷</button></div><input name="out_time" type="hidden"></label>
            <label class="field"><span>تعداد همراه‌جویان <b>*</b></span><select name="out_people"><option value="1">۱ نفر</option><option value="2">۲ نفر</option><option value="3">۳ نفر</option><option value="4">۴ نفر</option></select></label>
        </div>
    </div>
    <div class="movement-editor" id="back-editor" hidden>
        <div class="step-heading">
            <span class="step-icon">↙</span>
            <div><h3>جزئیات حرکت برگشت</h3><p>اطلاعات این حرکت مستقل از رفت ثبت می‌شود.</p></div>
        </div>
        <div class="field-grid detail-grid">
            <label class="field"><span>مبدأ <b>*</b></span><input name="back_origin" type="text" maxlength="255" placeholder="نام محل شروع برگشت" autocomplete="off"></label>
            <label class="field"><span>مقصد <b>*</b></span><input name="back_destination_label" type="text" maxlength="255" placeholder="نام محل پایان برگشت" autocomplete="off"></label>
            <label class="field"><span>تاریخ حرکت <b>*</b></span><div class="jalali-date-picker"><input name="back_date_display" type="text" placeholder="انتخاب از تقویم" data-jalali-date data-jalali-picker readonly><button class="date-picker-trigger" type="button" data-calendar-trigger aria-label="باز کردن تقویم تاریخ برگشت">▦</button></div><input name="back_date" type="hidden"></label>
            <label class="field"><span>ساعت حرکت <b>*</b></span><div class="clock-time-picker"><input name="back_time_display" type="text" placeholder="انتخاب ساعت" data-24-hour-time data-clock-picker readonly><button class="time-picker-trigger" type="button" data-clock-trigger aria-label="انتخاب ساعت حرکت برگشت">◷</button></div><input name="back_time" type="hidden"></label>
            <label class="field"><span>تعداد همراه‌جویان <b>*</b></span><select name="back_people"><option value="1">۱ نفر</option><option value="2">۲ نفر</option><option value="3">۳ نفر</option><option value="4">۴ نفر</option></select></label>
        </div>
    </div>
    <label class="field notes-field">
        <span>توضیحات تکمیلی <small>اختیاری</small></span>
        <textarea name="notes" rows="3" maxlength="500" placeholder="اگر نکته‌ای برای هماهنگی وجود دارد، اینجا بنویس..."></textarea>
        <small class="field-hint">شماره تماس یا اطلاعات حساس را در توضیحات ننویس.</small>
    </label>
</section>
<section class="form-step" data-step="3">
    <div class="step-heading">
        <span class="step-icon">✓</span>
        <div><h3>اطلاعات درخواست را بازبینی کن</h3><p>پس از ثبت، می‌توانی اعلام آمادگی همراه‌یاران را در بخش «درخواست‌های من» بررسی کنی.</p></div>
    </div>
    <div id="review-content" class="review-content"></div>
    <div class="privacy-note review-privacy">
        <span class="privacy-icon">⌑</span>
        <p><strong>پیش از ثبت:</strong> ثبت درخواست تضمین‌کننده یافتن همراه‌یار نیست. اطلاعات تماس فقط پس از توافق همان حرکت در اختیار طرفین قرار می‌گیرد.</p>
    </div>
</section>
<div class="form-alert" id="form-alert" role="alert" aria-live="polite" hidden></div>
<div class="form-actions">
    <button class="button button-quiet" type="button" id="previous-button" hidden>مرحله قبل</button>
    <span class="action-spacer"></span>
    <button class="button button-primary" type="button" id="next-button">ادامه <span>←</span></button>
    <button class="button button-primary" type="submit" id="submit-button" hidden>ثبت درخواست همراهی <span>✓</span></button>
</div>
</form>
<p class="demo-disclaimer"><span>●</span> درخواست پس از ثبت در حساب تو ذخیره می‌شود؛ اعلام آمادگی همراه‌یار به‌تنهایی توافق نهایی نیست.</p>
</section>
</main>
<footer class="footer"><span>پرچم سرخ</span><span>همراهی داوطلبانه، با احترام و اعتماد</span></footer>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="/assets/js/app-shell.js" defer></script>
</body>
</html>