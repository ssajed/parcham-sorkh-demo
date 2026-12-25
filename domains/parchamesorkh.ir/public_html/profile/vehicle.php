<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireApproved();

$isHelper = Auth::hasRole('helper');
$isSeeker = Auth::hasRole('seeker');
if (!$isHelper && !$isSeeker) {
    http_response_code(403);
    exit('این بخش فقط برای کاربران همراه‌جو و همراه‌یار است.');
}

function vehicle_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function vehicle_normalize_digits(string $value): string
{
    return strtr($value, [
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
    ]);
}

$uid = (int) Auth::id();
$pdo = Database::connection();
$error = '';
$success = '';
$pendingQuery = $pdo->prepare("SELECT id, submitted_at FROM driver_verifications WHERE user_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1");
$pendingQuery->execute([$uid]);
$pending = $pendingQuery->fetch() ?: null;

if (Http::method() === 'POST' && Http::postString('form_action', 30) === 'save_preferences') {
    if (!Csrf::verify(Http::postString('_token', 128))) {
        http_response_code(419);
        exit('درخواست معتبر نیست.');
    }
    try {
        $gender = Http::postString('gender', 10);
        $preference = Http::postString('helper_companion_gender_preference', 10);
        if (!in_array($gender, ['male', 'female'], true) || !in_array($preference, ['male', 'female', 'any'], true)) {
            throw new InvalidArgumentException('جنسیت خودت و ترجیح همراه را انتخاب کن.');
        }
        $save = $pdo->prepare('UPDATE users SET gender=?, helper_companion_gender_preference=?, updated_at=NOW() WHERE id=?');
        $save->execute([$gender, $preference, $uid]);
        $success = 'تنظیمات جنسیت و ترجیح همراه ذخیره شد.';
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    }
} elseif (Http::method() === 'POST') {
    if (!Csrf::verify(Http::postString('_token', 128))) {
        http_response_code(419);
        exit('درخواست معتبر نیست.');
    }

    try {
        if ($pending !== null) {
            throw new DomainException('درخواست همراه‌یار تو هنوز در انتظار بررسی مدیریت است.');
        }

        $type = Http::postString('vehicle_type', 40);
        $make = Http::postString('manufacturer', 80);
        $model = Http::postString('model', 100);
        $year = Http::postString('model_year', 4);
        $color = Http::postString('color', 50);
        $p1 = vehicle_normalize_digits(Http::postString('plate_part_1', 8));
        $p2 = strtr(trim(Http::postString('plate_part_2', 4)), ['ي' => 'ی', 'ك' => 'ک']);
        $p3 = vehicle_normalize_digits(Http::postString('plate_part_3', 5));
        $region = vehicle_normalize_digits(Http::postString('plate_region', 4));
        $capacity = (int) Http::postString('seat_capacity', 1);

        if (!in_array($type, ['car', 'motorcycle'], true) || $make === '' || $model === '' || $color === ''
            || !preg_match('/^\d{2}$/', $p1) || !preg_match('/^(?:الف|[ابپتثجددزژسشصطعفقکگلمنوهی])$/u', $p2)
            || !preg_match('/^\d{3}$/', $p3) || !preg_match('/^\d{2}$/', $region)
            || $capacity < 1 || $capacity > 4) {
            throw new InvalidArgumentException('اطلاعات وسیله نقلیه یا پلاک معتبر نیست.');
        }

        $acceptContract = Http::postString('accept_helper_contract', 1);
        if ($acceptContract !== '1') {
            throw new DomainException('برای ثبت درخواست، باید قرارداد همراه‌یار را مطالعه و بپذیری.');
        }

        Database::transaction(function (PDO $db) use ($uid, $type, $make, $model, $year, $color, $p1, $p2, $p3, $region, $capacity): void {
            $lock = $db->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
            $lock->execute([$uid]);
            if (!$lock->fetchColumn()) {
                throw new DomainException('حساب کاربری پیدا نشد.');
            }

            $pendingCheck = $db->prepare("SELECT id FROM driver_verifications WHERE user_id = ? AND status = 'pending' LIMIT 1 FOR UPDATE");
            $pendingCheck->execute([$uid]);
            if ($pendingCheck->fetchColumn()) {
                throw new DomainException('یک درخواست همراه‌یار در انتظار بررسی داری.');
            }

            $legal = $db->prepare("SELECT id FROM legal_documents WHERE document_key = 'helper_contract' AND is_active = 1 ORDER BY id DESC LIMIT 1");
            $legal->execute();
            $legalId = $legal->fetchColumn();
            if (!$legalId) {
                throw new RuntimeException('متن قرارداد فعال همراه‌یار پیدا نشد.');
            }

            $vehicle = $db->prepare('INSERT INTO user_vehicles (user_id, vehicle_type, manufacturer, model, model_year, color, plate_part_1, plate_part_2, plate_part_3, plate_region, seat_capacity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $vehicle->execute([$uid, $type, $make, $model, $year !== '' ? (int) $year : null, $color, $p1, $p2, $p3, $region, $capacity]);
            $vehicleId = (int) $db->lastInsertId();

            $verification = $db->prepare("INSERT INTO driver_verifications (user_id, vehicle_id, status, documents_sent_via, submitted_at) VALUES (?, ?, 'pending', 'bale', NOW())");
            $verification->execute([$uid, $vehicleId]);

            $acceptance = $db->prepare('INSERT IGNORE INTO user_legal_acceptances (user_id, legal_document_id, accepted_at, ip_address, user_agent) VALUES (?, ?, NOW(), ?, ?)');
            $acceptance->execute([
                $uid,
                (int) $legalId,
                substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        });

        $success = $isHelper
            ? 'خودروی جدید ثبت شد و برای بررسی مدیریت ارسال گردید. خودرو پس از تأیید قابل انتخاب در حرکت‌ها خواهد بود.'
            : 'درخواست همراه‌یار ثبت شد. تا زمان تأیید مدیریت، نقش همراه‌یار فعال نمی‌شود. لطفاً تصاویر مدارک را از طریق بله برای مدیریت ارسال کن.';
        $pendingQuery->execute([$uid]);
        $pending = $pendingQuery->fetch() ?: null;
    } catch (InvalidArgumentException | DomainException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log('[Paracham] helper activation request: ' . $exception->getMessage());
        $error = 'ثبت درخواست انجام نشد؛ لطفاً اطلاعات پلاک را بررسی کن یا کمی بعد دوباره تلاش کن.';
    }
}

$preferenceQuery = $pdo->prepare('SELECT gender, helper_companion_gender_preference FROM users WHERE id=?');
$preferenceQuery->execute([$uid]);
$userPreferences = $preferenceQuery->fetch(PDO::FETCH_ASSOC) ?: ['gender' => '', 'helper_companion_gender_preference' => 'any'];

$vehicleQuery = $pdo->prepare(
    'SELECT v.*, d.status AS verification_status, d.review_note, d.submitted_at
     FROM user_vehicles v
     LEFT JOIN driver_verifications d ON d.vehicle_id = v.id AND d.user_id = v.user_id
     WHERE v.user_id = ?
     ORDER BY v.id DESC'
);
$vehicleQuery->execute([$uid]);
$vehicles = $vehicleQuery->fetchAll();
$csrf = Csrf::token();
$requestedPanel = isset($_GET['panel']) && is_string($_GET['panel']) ? $_GET['panel'] : '';
$activePanel = in_array($requestedPanel, ['helper', 'seeker'], true) ? $requestedPanel : ($isHelper && !$isSeeker ? 'helper' : 'seeker');
$backUrl = $activePanel === 'helper' ? '/helper/requests.php' : '/requests/index.php';
$pageHeading = $isHelper ? 'خودروهای من' : 'درخواست فعال‌سازی همراه‌یار';
$vehicleStatusLabels = ['pending' => 'در انتظار بررسی', 'approved' => 'تأییدشده', 'rejected' => 'نیازمند اصلاح'];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= vehicle_e($pageHeading) ?> | پرچم سرخ</title>
<link rel="stylesheet" href="/assets/css/auth.css?v=vehicle-fullwidth-r4">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/icons/icon.svg">
<meta name="theme-color" content="<?= $activePanel === 'helper' ? '#176b43' : '#a8172a' ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="stylesheet" href="/assets/css/app-shell.css?v=20261129-helper-green-r1">
</head>
<body data-app-auth="<?= (int) Auth::check() ?>" data-app-roles="<?= vehicle_e(implode(',', Auth::roles())) ?>">
<div class="auth-shell">
<header class="auth-header">
    <a class="brand" href="/index.php"><strong>پرچم سرخ</strong></a>
    <a href="<?= vehicle_e($backUrl) ?>">بازگشت به پنل</a>
</header>
<main class="auth-main vehicle-main">
<section class="auth-card">
    <h1><?= vehicle_e($pageHeading) ?></h1>
    <?php if (!$isHelper): ?>
        <p>مشخصات وسیله نقلیه را ثبت کن تا درخواست فعال‌سازی همراه‌یار برای بررسی مدیریت ارسال شود.</p>
    <?php else: ?>
        <p>خودروهای ثبت‌شده، وضعیت تأیید و ظرفیت هر خودرو را ببین. می‌توانی خودروی دیگری هم اضافه کنی.</p>
        <?php if ($pending === null): ?><div class="vehicle-management-actions"><button class="submit-button link-button" id="toggle-vehicle-form" type="button" aria-expanded="false" aria-controls="add-vehicle-form">＋ افزودن خودروی جدید</button></div><?php endif; ?>
    <?php endif; ?>
    <?php if ($error !== ''): ?><p class="alert alert-error"><?= vehicle_e($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p class="alert alert-success"><?= vehicle_e($success) ?></p><?php endif; ?>
    <section class="vehicle-list-section">
        <h2>جنسیت و ترجیح همراه</h2>
        <form method="post" class="auth-form">
            <input type="hidden" name="_token" value="<?= vehicle_e($csrf) ?>">
            <input type="hidden" name="form_action" value="save_preferences">
            <label class="field">جنسیت خودت
                <select name="gender" required>
                    <option value="">انتخاب جنسیت</option>
                    <option value="female" <?= ($userPreferences['gender'] ?? '') === 'female' ? 'selected' : '' ?>>خانم</option>
                    <option value="male" <?= ($userPreferences['gender'] ?? '') === 'male' ? 'selected' : '' ?>>آقا</option>
                </select>
            </label>
            <label class="field">به‌عنوان همراه‌یار، چه جنسیتی از همراه‌جو می‌پذیری؟
                <select name="helper_companion_gender_preference" required>
                    <option value="any" <?= ($userPreferences['helper_companion_gender_preference'] ?? 'any') === 'any' ? 'selected' : '' ?>>فرقی نمی‌کند</option>
                    <option value="female" <?= ($userPreferences['helper_companion_gender_preference'] ?? '') === 'female' ? 'selected' : '' ?>>فقط خانم</option>
                    <option value="male" <?= ($userPreferences['helper_companion_gender_preference'] ?? '') === 'male' ? 'selected' : '' ?>>فقط آقا</option>
                </select>
            </label>
            <button class="submit-button" type="submit">ذخیره تنظیمات</button>
        </form>
    </section>


    <?php if ($vehicles !== []): ?>
        <section class="vehicle-list-section">
            <h2><?= $isHelper ? 'خودروهای ثبت‌شده من' : 'سوابق وسایل نقلیه' ?></h2>
            <div class="vehicle-list-grid">
            <?php foreach ($vehicles as $vehicle): ?>
                <?php
                    $vehicleStatus = (string) ($vehicle['verification_status'] ?? 'registered');
                    $plate = (string) $vehicle['plate_part_1'] . ' ' . (string) $vehicle['plate_part_2'] . ' ' . (string) $vehicle['plate_part_3'] . ' — ' . (string) $vehicle['plate_region'];
                ?>
                <article class="vehicle-item-card">
                    <div class="vehicle-item-heading">
                        <strong><?= vehicle_e((string) $vehicle['manufacturer'] . ' ' . (string) $vehicle['model']) ?></strong>
                        <span class="vehicle-status vehicle-status-<?= vehicle_e($vehicleStatus) ?>"><?= vehicle_e($vehicleStatusLabels[$vehicleStatus] ?? 'ثبت‌شده') ?></span>
                    </div>
                    <div class="vehicle-item-details">
                        <span>نوع: <?= ($vehicle['vehicle_type'] ?? 'car') === 'motorcycle' ? 'موتورسیکلت' : 'خودرو' ?></span>
                        <span>رنگ: <?= vehicle_e((string) $vehicle['color']) ?></span>
                        <?php if (!empty($vehicle['model_year'])): ?><span>سال ساخت: <?= vehicle_e((string) $vehicle['model_year']) ?></span><?php endif; ?>
                        <span>ظرفیت: <?= (int) $vehicle['seat_capacity'] ?> نفر</span>
                        <span>پلاک: <?= vehicle_e($plate) ?></span>
                    </div>
                    <?php if (!empty($vehicle['review_note'])): ?><p class="vehicle-review-note">توضیح مدیریت: <?= vehicle_e((string) $vehicle['review_note']) ?></p><?php endif; ?>
                </article>
            <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>
        <p class="vehicle-empty-state">هنوز خودرویی برای این حساب ثبت نشده است.</p>
    <?php endif; ?>
    <?php if ($isHelper): ?><p><a href="/helper/requests.php">بازگشت به حرکت‌های قابل همراهی ←</a></p><?php endif; ?>

    <?php if ($pending !== null): ?>
        <div class="alert alert-success">
            یک درخواست خودرو در انتظار بررسی مدیریت است. تا زمان بررسی، امکان ثبت خودروی دیگری وجود ندارد؛ خودروهای تأییدشده قبلی همچنان قابل استفاده‌اند.
        </div>
    <?php else: ?>
        <form method="post" id="add-vehicle-form" <?= $error === "" ? "hidden" : "" ?>>
            <input type="hidden" name="_token" value="<?= vehicle_e($csrf) ?>">
            <label class="field">نوع وسیله نقلیه
                <select name="vehicle_type" required><option value="car">خودرو</option><option value="motorcycle">موتورسیکلت</option></select>
            </label>
            <label class="field">سازنده<input name="manufacturer" required maxlength="80" placeholder="مثلاً ایران‌خودرو"></label>
            <label class="field">مدل<input name="model" required maxlength="100" placeholder="مثلاً پژو ۲۰۶"></label>
            <label class="field">سال ساخت<input name="model_year" inputmode="numeric" maxlength="4"></label>
            <label class="field">رنگ<input name="color" required maxlength="50"></label>
            <div class="plate-entry">
                <div class="vehicle-heading">
                    <strong>پلاک وسیله نقلیه</strong>
                    <span>قسمت‌های خالی را دقیقاً مطابق پلاک خودرو تکمیل کن.</span>
                </div>
                <div class="iran-national-plate" dir="ltr" aria-label="پلاک ملی ایران">
                    <div class="inp-country" aria-label="ایران">
                        <span class="inp-flag" aria-hidden="true"><i></i><i></i><i></i></span>
                        <span class="inp-country-code">IR<br>IRAN</span>
                    </div>
                    <label class="inp-cell inp-two">
                        <input name="plate_part_1" inputmode="numeric" maxlength="2" pattern="[0-9۰-۹٠-٩]{2}" placeholder="ــ" aria-label="دو رقم پلاک" required>
                    </label>
                    <label class="inp-cell inp-letter">
                        <select name="plate_part_2" aria-label="حرف پلاک" required>
                            <option value="">حرف</option>
                            <option value="الف">الف</option><option value="ب">ب</option><option value="پ">پ</option>
                            <option value="ت">ت</option><option value="ث">ث</option><option value="ج">ج</option>
                            <option value="د">د</option><option value="ز">ز</option><option value="ژ">ژ</option>
                            <option value="س">س</option><option value="ش">ش</option><option value="ص">ص</option>
                            <option value="ط">ط</option><option value="ع">ع</option><option value="ف">ف</option>
                            <option value="ق">ق</option><option value="ک">ک</option><option value="گ">گ</option>
                            <option value="ل">ل</option><option value="م">م</option><option value="ن">ن</option>
                            <option value="و">و</option><option value="ه">ه</option><option value="ی">ی</option>
                        </select>
                    </label>
                    <label class="inp-cell inp-three">
                        <input name="plate_part_3" inputmode="numeric" maxlength="3" pattern="[0-9۰-۹٠-٩]{3}" placeholder="_ _ _" aria-label="سه رقم پلاک" required>
                    </label>
                    <span class="inp-divider" aria-hidden="true"></span>
                    <label class="inp-cell inp-region">
                        <input name="plate_region" inputmode="numeric" maxlength="2" pattern="[0-9۰-۹٠-٩]{2}" placeholder="_ _" aria-label="کد دو رقمی منطقه" required>
                        <small>ایران</small>
                    </label>
                </div>
                <p class="plate-hint">چیدمان پلاک: دو رقم، حرف، سه رقم و کد دو رقمی منطقه</p>
            </div>
            <label class="field">ظرفیت صندلی قابل ارائه (حداکثر ۴)
                <select name="seat_capacity" required><?php for ($i = 1; $i <= 4; $i++): ?><option value="<?= $i ?>"><?= $i ?> نفر</option><?php endfor; ?></select>
            </label>
            <label class="legal-acceptance">
                <input type="checkbox" name="accept_helper_contract" value="1" required>
                <span><a href="/legal.php?document=helper_contract" target="_blank" rel="noopener">قرارداد همکاری همراه‌یار</a> را مطالعه کردم و می‌پذیرم.</span>
            </label>
            <p class="form-hint">تصاویر مدارک هویتی و خودرو در سایت بارگذاری نمی‌شوند؛ آن‌ها را پس از ثبت درخواست از طریق بله برای مدیریت ارسال کن.</p>
            <button class="submit-button" type="submit"><?= $isHelper ? 'ثبت خودرو و ارسال برای بررسی' : 'ارسال درخواست فعال‌سازی همراه‌یار' ?></button>
        </form>
    <?php endif; ?>
</section>
</main>
</div>
<script>
(() => {
    const toggle = document.getElementById('toggle-vehicle-form');
    const form = document.getElementById('add-vehicle-form');
    if (!toggle || !form) return;
    const setOpen = open => {
        form.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.textContent = open ? '− بستن فرم ثبت خودرو' : '＋ افزودن خودروی جدید';
        if (open) form.scrollIntoView({behavior: 'smooth', block: 'start'});
    };
    toggle.addEventListener('click', () => setOpen(form.hidden));
    if (!form.hidden) toggle.setAttribute('aria-expanded', 'true');
})();
</script>
<script src="/assets/js/app-shell.js?v=20261202-user-profile-r2" defer></script>
</body>
</html>
