<?php
declare(strict_types=1);
$pageTitle = 'درخواست همراهی جدید';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#123c32"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><link rel="manifest" href="../manifest.webmanifest"><link rel="icon" href="../assets/icons/icon.svg" type="image/svg+xml"><meta name="description" content="ثبت درخواست همراهی در پرچم سرخ">
<title><?= e($pageTitle) ?> | پرچم سرخ</title>
<link rel="stylesheet" href="../assets/css/request-create.css"><script src="../assets/js/request-create.js" defer></script>
</head>
<body>
<div class="app-shell">
<header class="topbar">
<a class="brand" href="../../index.php" aria-label="پرچم سرخ"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span><span class="brand-copy"><strong>پرچم سرخ</strong><small>با هم، هم‌مسیر می‌شویم</small></span></a>
<div class="topbar-side"><span class="secure-note"><span class="secure-dot"></span> همراهی داوطلبانه</span><a class="back-link" href="../index.php">بازگشت به داشبورد <span aria-hidden="true">←</span></a></div>
</header>
<main class="main-layout">
<section class="intro"><div class="eyebrow"><span></span> همراه‌جو <b>/</b> درخواست جدید</div><h1>برای مسیرت، <em>همراه</em> پیدا کن.</h1><p>جزئیات مسیر و زمان را وارد کن. همراه‌یاران می‌توانند برای هر حرکت جداگانه اعلام آمادگی کنند.</p><div class="intro-points"><span><b>✓</b> بدون پرداخت اجباری</span><span><b>✓</b> اطلاعات تماس پس از توافق</span></div></section>
<section class="form-card" aria-labelledby="form-title">
<div class="form-card-head"><div><span class="section-kicker">فرم درخواست همراهی</span><h2 id="form-title">جزئیات همراهی را مشخص کن</h2></div><span class="step-count" id="step-count">مرحله ۱ از ۳</span></div>
<nav class="stepper" aria-label="مراحل ثبت درخواست"><div class="step active" data-step-indicator="1"><span>۱</span><small>نوع همراهی</small></div><div class="step-line"></div><div class="step" data-step-indicator="2"><span>۲</span><small>جزئیات مسیر</small></div><div class="step-line"></div><div class="step" data-step-indicator="3"><span>۳</span><small>بازبینی</small></div></nav>
<form id="request-form" novalidate>
<section class="form-step active" data-step="1">
<div class="step-heading"><span class="step-icon">↗</span><div><h3>چه نوع همراهی نیاز داری؟</h3><p>اگر برگشت هم داری، اطلاعات آن را جداگانه ثبت می‌کنی.</p></div></div>
<div class="journey-options">
<label class="journey-option selected"><input type="radio" name="journey_type" value="one_way" checked><span class="option-icon">↗</span><span class="option-text"><strong>فقط رفت</strong><small>یک مسیر از مبدأ تا مقصد</small></span><span class="radio-mark"></span></label>
<label class="journey-option"><input type="radio" name="journey_type" value="round_trip"><span class="option-icon round-icon">⇄</span><span class="option-text"><strong>رفت و برگشت</strong><small>دو حرکت مستقل با زمان‌بندی جدا</small></span><span class="radio-mark"></span></label>
</div>
<div class="privacy-note"><span class="privacy-icon">⌑</span><p><strong>حریم خصوصی تو مهم است.</strong> نشانی دقیق و اطلاعات تماس پیش از توافق در اختیار دیگران قرار نمی‌گیرد.</p></div>
</section>
<section class="form-step" data-step="2">
<div class="step-heading"><span class="step-icon">۱</span><div><h3>مسیر رفت</h3><p>اطلاعات حرکت رفت را وارد کن.</p></div></div>
<div class="field-grid route-grid">
<label class="field"><span>شهر مبدأ <b>*</b></span><input name="out_origin_city" type="text" autocomplete="address-level2" placeholder="مثلاً تهران" required maxlength="80"></label>
<label class="field"><span>محدوده مبدأ <small>اختیاری</small></span><input name="out_origin_area" type="text" placeholder="مثلاً میدان آزادی" maxlength="120"></label>
<label class="field"><span>شهر مقصد <b>*</b></span><input name="out_destination_city" type="text" placeholder="مثلاً کرج" required maxlength="80"></label>
<label class="field"><span>محدوده مقصد <small>اختیاری</small></span><input name="out_destination_area" type="text" placeholder="مثلاً میدان شهدا" maxlength="120"></label>
</div>
<div class="field-grid detail-grid">
<label class="field"><span>تاریخ حرکت <b>*</b></span><input name="out_date" type="date" required></label>
<label class="field"><span>ساعت حرکت <b>*</b></span><input name="out_time" type="time" required></label>
<label class="field"><span>تعداد افراد <b>*</b></span><select name="out_people" required><option value="1">۱ نفر (فقط من)</option><option value="2">۲ نفر</option><option value="3">۳ نفر</option><option value="4">۴ نفر</option></select></label>
</div>
<div class="return-panel" id="return-panel" hidden>
<div class="return-heading"><span class="return-symbol">⇄</span><div><h3>مسیر برگشت</h3><p>این حرکت مستقل است و می‌تواند همراه‌یار جداگانه داشته باشد.</p></div></div>
<div class="field-grid route-grid">
<label class="field"><span>شهر مبدأ برگشت <b>*</b></span><input name="back_origin_city" type="text" placeholder="شهر مبدأ برگشت" maxlength="80"></label>
<label class="field"><span>محدوده مبدأ <small>اختیاری</small></span><input name="back_origin_area" type="text" placeholder="محدوده تقریبی" maxlength="120"></label>
<label class="field"><span>شهر مقصد برگشت <b>*</b></span><input name="back_destination_city" type="text" placeholder="شهر مقصد برگشت" maxlength="80"></label>
<label class="field"><span>محدوده مقصد <small>اختیاری</small></span><input name="back_destination_area" type="text" placeholder="محدوده تقریبی" maxlength="120"></label>
</div>
<div class="field-grid detail-grid">
<label class="field"><span>تاریخ برگشت <b>*</b></span><input name="back_date" type="date"></label>
<label class="field"><span>ساعت برگشت <b>*</b></span><input name="back_time" type="time"></label>
<label class="field"><span>تعداد افراد برگشت <b>*</b></span><select name="back_people"><option value="1">۱ نفر</option><option value="2">۲ نفر</option><option value="3">۳ نفر</option><option value="4">۴ نفر</option></select></label>
</div></div>
<label class="field notes-field"><span>توضیحات تکمیلی <small>اختیاری</small></span><textarea name="notes" rows="3" maxlength="500" placeholder="اگر نکته‌ای درباره همراهی وجود دارد، اینجا بنویس..."></textarea><small class="field-hint">لطفاً شماره تماس یا اطلاعات حساس را در این قسمت ننویس.</small></label>
</section>
<section class="form-step" data-step="3"><div class="step-heading"><span class="step-icon">✓</span><div><h3>یک بار همه‌چیز را مرور کن</h3><p>هر حرکت جداگانه بررسی و برای آن اعلام آمادگی دریافت می‌شود.</p></div></div><div id="review-content" class="review-content"></div><div class="privacy-note review-privacy"><span class="privacy-icon">⌑</span><p><strong>یادآوری:</strong> ثبت درخواست به معنی تضمین یافتن همراه‌یار نیست. اطلاعات تماس پس از توافق همان حرکت نمایش داده می‌شود.</p></div></section>
<div class="form-alert" id="form-alert" role="alert" aria-live="polite" hidden></div>
<div class="form-actions"><button class="button button-quiet" type="button" id="previous-button" hidden>مرحله قبل</button><span class="action-spacer"></span><button class="button button-primary" type="button" id="next-button">ادامه <span>←</span></button><button class="button button-primary" type="submit" id="submit-button" hidden>ثبت درخواست همراهی <span>✓</span></button></div>
</form>
<p class="demo-disclaimer"><span>●</span> پیش‌نمایش طراحی — ثبت نهایی و اتصال به حساب کاربری در مرحله بعد فعال می‌شود.</p>
</section></main>
<footer class="footer"><span>پرچم سرخ</span><span>همراهی داوطلبانه، با احترام و اعتماد</span><span>نسخه پیش‌نمایش</span></footer>
</div><div class="toast" id="toast" role="status" aria-live="polite"></div>
</body></html>