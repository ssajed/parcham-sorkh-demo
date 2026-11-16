<?php
declare(strict_types=1);
$pageTitle = 'درخواست همراهی جدید';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#123c32"><meta name="description" content="ثبت درخواست همراهی در اردبیل">
<link rel="manifest" href="../manifest.webmanifest"><link rel="icon" href="../assets/icons/icon.svg" type="image/svg+xml">
<title><?= e($pageTitle) ?> | پرچم سرخ</title>
<link rel="stylesheet" href="../assets/css/request-create.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="../assets/js/fa-date-time.js" defer></script><script src="../assets/js/jalali-date-picker.js" defer></script><script src="../assets/js/time-picker.js" defer></script><script src="../assets/js/request-create.js" defer></script>
</head>
<body>
<div class="app-shell">
<header class="topbar">
<a class="brand" href="./index.php" aria-label="پرچم سرخ"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span><span class="brand-copy"><strong>پرچم سرخ</strong><small>با هم، هم‌مسیر می‌شویم</small></span></a>
<div class="topbar-side"><span class="secure-note"><span class="secure-dot"></span> همراهی داوطلبانه</span><a class="back-link" href="./index.php">درخواست‌های من <span aria-hidden="true">←</span></a></div>
</header>
<main class="main-layout">
<section class="intro"><div class="eyebrow"><span></span> همراه‌جو <b>/</b> درخواست جدید</div><h1>برای مسیرت، <em>همراه</em> پیدا کن.</h1><p>این نسخه آزمایشی فقط برای اردبیل طراحی شده است. مبدأ یا مقصد دلخواهت را روی نقشه انتخاب کن و نقطه ثابت دیگر را مشخص کن.</p><div class="intro-points"><span><b>✓</b> بدون پرداخت اجباری</span><span><b>✓</b> اطلاعات تماس پس از توافق</span></div></section>
<section class="form-card" aria-labelledby="form-title">
<div class="form-card-head"><div><span class="section-kicker">فرم درخواست همراهی</span><h2 id="form-title">نوع حرکت را انتخاب کن</h2></div><span class="step-count" id="step-count">مرحله ۱ از ۳</span></div>
<nav class="stepper" aria-label="مراحل ثبت درخواست"><div class="step active" data-step-indicator="1"><span>۱</span><small>نوع حرکت</small></div><div class="step-line"></div><div class="step" data-step-indicator="2"><span>۲</span><small>مسیر و زمان</small></div><div class="step-line"></div><div class="step" data-step-indicator="3"><span>۳</span><small>بازبینی</small></div></nav>
<form id="request-form" novalidate>
<section class="form-step active" data-step="1">
<div class="step-heading"><span class="step-icon">↔</span><div><h3>کدام حرکت را نیاز داری؟</h3><p>می‌توانی رفت، برگشت یا هر دو را جداگانه انتخاب کنی.</p></div></div>
<div class="journey-options">
<label class="journey-option selected"><input type="checkbox" name="movement_types[]" value="out" checked><span class="option-icon">↗</span><span class="option-text"><strong>رفت</strong><small>مبدأ روی نقشه، مقصد ثابت</small></span><span class="radio-mark"></span></label>
<label class="journey-option"><input type="checkbox" name="movement_types[]" value="back"><span class="option-icon round-icon">↙</span><span class="option-text"><strong>برگشت</strong><small>مبدأ ثابت، مقصد روی نقشه</small></span><span class="radio-mark"></span></label>
</div>
<div class="privacy-note"><span class="privacy-icon">⌑</span><p><strong>حریم خصوصی تو مهم است.</strong> موقعیت دقیق فقط برای هماهنگی همان حرکت استفاده می‌شود و در این پیش‌نمایش چیزی در سرور ذخیره نمی‌شود.</p></div>
</section>
<section class="form-step" data-step="2">
<div class="movement-editor" id="out-editor">
<div class="step-heading"><span class="step-icon">↗</span><div><h3>حرکت رفت</h3><p>مبدأ را روی نقشه انتخاب کن و مقصد ثابت را مشخص کن.</p></div></div>
<div class="map-picker-block">
<label class="field"><span>مبدأ رفت <b>*</b></span><input name="out_origin_label" type="text" placeholder="مثلاً نام خیابان یا نشانه نزدیک" maxlength="120"></label>
<div class="map-hint">برای تعیین نقطه دقیق، روی نقشه اردبیل لمس یا کلیک کن؛ نشانی نزدیک به‌صورت خودکار در کادر بالا درج می‌شود. آدرس بر پایه داده‌های OpenStreetMap است و ممکن است پلاک دقیق ساختمان را مشخص نکند.</div>
<div id="out-map" class="route-map" role="application" aria-label="انتخاب مبدأ حرکت رفت روی نقشه"></div>
<input type="hidden" name="out_lat"><input type="hidden" name="out_lng">
<div class="selected-coordinates" id="out-coordinates">هنوز نقطه‌ای انتخاب نشده است.</div>
</div>
<div class="field-grid detail-grid">
<label class="field"><span>مقصد ثابت <b>*</b></span><select name="out_destination" required><option value="میدان شریعتی اردبیل">میدان شریعتی</option><option value="مصلا اردبیل">مصلا</option></select></label>
<label class="field"><span>تاریخ حرکت <b>*</b></span><div class="jalali-date-picker"><input name="out_date_display" type="text" placeholder="انتخاب از تقویم" data-jalali-date data-jalali-picker readonly required><button class="date-picker-trigger" type="button" data-calendar-trigger aria-label="باز کردن تقویم تاریخ رفت">▦</button></div><input name="out_date" type="hidden"></label>
<label class="field"><span>ساعت حرکت <b>*</b></span><div class="clock-time-picker"><input name="out_time_display" type="text" placeholder="انتخاب ساعت" data-24-hour-time data-clock-picker readonly required><button class="time-picker-trigger" type="button" data-clock-trigger aria-label="انتخاب ساعت حرکت رفت">◷</button></div><input name="out_time" type="hidden"></label>
<label class="field"><span>تعداد افراد <b>*</b></span><select name="out_people" required><option value="1">۱ نفر (فقط من)</option><option value="2">۲ نفر</option><option value="3">۳ نفر</option><option value="4">۴ نفر</option></select></label>
</div>
</div>
<div class="movement-editor" id="back-editor" hidden>
<div class="step-heading"><span class="step-icon">↙</span><div><h3>حرکت برگشت</h3><p>مبدأ ثابت را انتخاب کن و مقصد را روی نقشه مشخص کن.</p></div></div>
<div class="field-grid detail-grid fixed-origin">
<label class="field"><span>مبدأ ثابت <b>*</b></span><select name="back_origin" required><option value="میدان شریعتی اردبیل">میدان شریعتی</option><option value="مصلا اردبیل">مصلا</option></select></label>
<label class="field"><span>تاریخ حرکت <b>*</b></span><div class="jalali-date-picker"><input name="back_date_display" type="text" placeholder="انتخاب از تقویم" data-jalali-date data-jalali-picker readonly><button class="date-picker-trigger" type="button" data-calendar-trigger aria-label="باز کردن تقویم تاریخ برگشت">▦</button></div><input name="back_date" type="hidden"></label>
<label class="field"><span>ساعت حرکت <b>*</b></span><div class="clock-time-picker"><input name="back_time_display" type="text" placeholder="انتخاب ساعت" data-24-hour-time data-clock-picker readonly><button class="time-picker-trigger" type="button" data-clock-trigger aria-label="انتخاب ساعت حرکت برگشت">◷</button></div><input name="back_time" type="hidden"></label>
<label class="field"><span>تعداد افراد <b>*</b></span><select name="back_people"><option value="1">۱ نفر (فقط من)</option><option value="2">۲ نفر</option><option value="3">۳ نفر</option><option value="4">۴ نفر</option></select></label>
</div>
<div class="map-picker-block">
<label class="field"><span>مقصد برگشت <b>*</b></span><input name="back_destination_label" type="text" placeholder="مثلاً نام خیابان یا نشانه نزدیک" maxlength="120"></label>
<div class="map-hint">روی نقشه اردبیل نقطه مقصد را انتخاب کن؛ نشانی نزدیک به‌صورت خودکار در کادر بالا درج می‌شود. آدرس بر پایه داده‌های OpenStreetMap است و ممکن است پلاک دقیق ساختمان را مشخص نکند.</div>
<div id="back-map" class="route-map" role="application" aria-label="انتخاب مقصد حرکت برگشت روی نقشه"></div>
<input type="hidden" name="back_lat"><input type="hidden" name="back_lng">
<div class="selected-coordinates" id="back-coordinates">هنوز نقطه‌ای انتخاب نشده است.</div>
</div>
</div>
<label class="field notes-field"><span>توضیحات تکمیلی <small>اختیاری</small></span><textarea name="notes" rows="3" maxlength="500" placeholder="اگر نکته‌ای درباره همراهی وجود دارد، اینجا بنویس..."></textarea><small class="field-hint">لطفاً شماره تماس یا اطلاعات حساس را در این قسمت ننویس.</small></label>
</section>
<section class="form-step" data-step="3"><div class="step-heading"><span class="step-icon">✓</span><div><h3>یک بار همه‌چیز را مرور کن</h3><p>هر حرکت مستقل بررسی و برای آن اعلام آمادگی دریافت می‌شود.</p></div></div><div id="review-content" class="review-content"></div><div class="privacy-note review-privacy"><span class="privacy-icon">⌑</span><p><strong>یادآوری:</strong> ثبت درخواست به معنی تضمین یافتن همراه‌یار نیست. اطلاعات تماس پس از توافق همان حرکت نمایش داده می‌شود.</p></div></section>
<div class="form-alert" id="form-alert" role="alert" aria-live="polite" hidden></div>
<div class="form-actions"><button class="button button-quiet" type="button" id="previous-button" hidden>مرحله قبل</button><span class="action-spacer"></span><button class="button button-primary" type="button" id="next-button">ادامه <span>←</span></button><button class="button button-primary" type="submit" id="submit-button" hidden>ثبت درخواست همراهی <span>✓</span></button></div>
</form>
<p class="demo-disclaimer"><span>●</span> پیش‌نمایش طراحی — ثبت نهایی و اتصال به حساب کاربری در مرحله بعد فعال می‌شود.</p>
</section></main>
<footer class="footer"><span>پرچم سرخ</span><span>همراهی داوطلبانه، با احترام و اعتماد</span><span>نسخه پیش‌نمایش</span></footer>
</div><div class="toast" id="toast" role="status" aria-live="polite"></div>
</body></html>