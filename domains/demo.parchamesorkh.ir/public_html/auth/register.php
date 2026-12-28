<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';

function auth_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (Auth::check()) {
    Http::redirect('../index.php');
}

$requestedRole = isset($_GET['role']) && is_string($_GET['role'])
    && in_array($_GET['role'], ['seeker', 'helper'], true)
    ? $_GET['role']
    : '';
if ($requestedRole !== '') {
    $_SESSION['registration_requested_role'] = $requestedRole;
}

if (Http::method() === 'POST') {
    if (!Csrf::verify(Http::postString('_token', 128))) {
        http_response_code(419);
        exit('درخواست معتبر نیست. صفحه را تازه‌سازی و دوباره تلاش کن.');
    }

    $action = Http::postString('action', 30);

    if ($action === 'change_mobile') {
        unset($_SESSION['registration_mobile'], $_SESSION['registration_expires_at'], $_SESSION['registration_old']);
        Http::redirect('./register.php');
    }

    if ($action === 'send_code') {
        $mobile = MobileNumber::normalize(Http::postString('mobile', 30));
        try {
            if (!MobileNumber::isValid($mobile)) {
                throw new InvalidArgumentException('شماره موبایل معتبر نیست.');
            }

            $expiresAt = (new OtpService(SmsGatewayFactory::make()))->requestRegistrationCode($mobile);
            $_SESSION['registration_mobile'] = $mobile;
            $_SESSION['registration_expires_at'] = $expiresAt->getTimestamp();
            $_SESSION['registration_flash'] = [
                'type' => 'success',
                'message' => 'کد تأیید ارسال شد. کد تا پنج دقیقه اعتبار دارد.',
            ];
        } catch (DomainException $exception) {
            $_SESSION['registration_flash'] = [
                'type' => 'member_exists',
                'message' => $exception->getMessage(),
            ];
        } catch (InvalidArgumentException $exception) {
            $_SESSION['registration_flash'] = [
                'type' => 'error',
                'message' => $exception->getMessage(),
            ];
        } catch (RuntimeException $exception) {
            $message = str_contains($exception->getMessage(), 'تعداد درخواست کد')
                ? $exception->getMessage()
                : 'در حال حاضر ارسال کد تأیید ممکن نیست. کمی بعد دوباره تلاش کن.';
            $_SESSION['registration_flash'] = ['type' => 'error', 'message' => $message];
        } catch (Throwable $exception) {
            error_log('[Paracham Sorkh] Registration OTP request failed: ' . $exception->getMessage());
            $_SESSION['registration_flash'] = [
                'type' => 'error',
                'message' => 'در حال حاضر ارسال کد تأیید ممکن نیست. کمی بعد دوباره تلاش کن.',
            ];
        }

        Http::redirect('./register.php');
    }

    if ($action === 'register') {
        $mobile = $_SESSION['registration_mobile'] ?? '';
        $old = [
            'first_name' => Http::postString('first_name', 160),
            'last_name' => Http::postString('last_name', 160),
            'gender' => Http::postString('gender', 10),
            'helper_companion_gender_preference' => Http::postString('helper_companion_gender_preference', 10) ?: 'any',
            'national_code' => Http::postString('national_code', 20),
            'roles' => isset($_POST['roles']) && is_array($_POST['roles'])
                ? array_values(array_filter($_POST['roles'], 'is_string'))
                : [],
        ];
        $_SESSION['registration_old'] = $old;

        try {
            if (!is_string($mobile) || !MobileNumber::isValid($mobile)) {
                throw new DomainException('برای ادامه، ابتدا شماره موبایل خود را تأیید کن.');
            }

            $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
            $passwordConfirmation = isset($_POST['password_confirmation']) && is_string($_POST['password_confirmation'])
                ? $_POST['password_confirmation']
                : '';
            if (!hash_equals($password, $passwordConfirmation)) {
                throw new InvalidArgumentException('تکرار رمز عبور با رمز اصلی یکسان نیست.');
            }

            $userId = (new RegistrationService(
                new OtpService(SmsGatewayFactory::make())
            ))->register([
                'mobile' => $mobile,
                'national_code' => $old['national_code'],
                'first_name' => $old['first_name'],
                'last_name' => $old['last_name'],
                'gender' => $old['gender'],
                'helper_companion_gender_preference' => $old['helper_companion_gender_preference'],
                'password' => $password,
                'verification_code' => Http::postString('verification_code', 20),
                'roles' => $old['roles'],
                'vehicle' => [
                    'manufacturer' => Http::postString('vehicle_manufacturer', 80),
                    'model' => Http::postString('vehicle_model', 100),
                    'model_year' => Http::postString('vehicle_model_year', 4),
                    'color' => Http::postString('vehicle_color', 50),
                    'plate_part_1' => Http::postString('plate_part_1', 8),
                    'plate_part_2' => Http::postString('plate_part_2', 4),
                    'plate_part_3' => Http::postString('plate_part_3', 5),
                    'plate_region' => Http::postString('plate_region', 4),
                    'seat_capacity' => Http::postString('seat_capacity', 2),
                ],
            ]);

            // Notify the administrator after the account is committed; SMS failure must not undo registration.
            $adminMobile = MobileNumber::normalize((string) app_env('SMS_ADMIN_MOBILE', ''));
            if (MobileNumber::isValid($adminMobile)) {
                try {
                    SmsGatewayFactory::make()->sendPattern($adminMobile, 624677, [$mobile]);
                } catch (Throwable $smsException) {
                    error_log('[Paracham Sorkh] Admin registration SMS failed: ' . $smsException->getMessage());
                }
            } else {
                error_log('[Paracham Sorkh] Admin registration SMS skipped: SMS_ADMIN_MOBILE is missing or invalid.');
            }

            unset(
                $_SESSION['registration_mobile'],
                $_SESSION['registration_expires_at'],
                $_SESSION['registration_old'],
                $_SESSION['registration_requested_role']
            );
            $_SESSION['registration_success'] = true;
            $_SESSION['registration_success_roles'] = $old['roles'];
            Http::redirect('./register.php');
        } catch (InvalidArgumentException|DomainException $exception) {
            $_SESSION['registration_flash'] = [
                'type' => 'error',
                'message' => $exception->getMessage(),
            ];
        } catch (RuntimeException $exception) {
            $_SESSION['registration_flash'] = [
                'type' => 'error',
                'message' => 'ثبت‌نام انجام نشد. لطفاً کمی بعد دوباره تلاش کن.',
            ];
            error_log('[Paracham Sorkh] Registration runtime error: ' . $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('[Paracham Sorkh] Registration failed: ' . $exception->getMessage());
            $_SESSION['registration_flash'] = [
                'type' => 'error',
                'message' => 'ثبت‌نام انجام نشد. لطفاً کمی بعد دوباره تلاش کن.',
            ];
        }

        Http::redirect('./register.php');
    }

    http_response_code(400);
    exit('درخواست نامعتبر است.');
}

$flash = $_SESSION['registration_flash'] ?? null;
unset($_SESSION['registration_flash']);
$old = $_SESSION['registration_old'] ?? [];
unset($_SESSION['registration_old']);
$mobile = $_SESSION['registration_mobile'] ?? '';
$stage = is_string($mobile) && MobileNumber::isValid($mobile) ? 'details' : 'mobile';
$success = ($_SESSION['registration_success'] ?? false) === true;
$successRoles = is_array($_SESSION['registration_success_roles'] ?? null) ? $_SESSION['registration_success_roles'] : [];
unset($_SESSION['registration_success'], $_SESSION['registration_success_roles']);
$defaultRole = ($_SESSION['registration_requested_role'] ?? '') === 'helper' ? 'helper' : 'seeker';
$selectedRoles = is_array($old['roles'] ?? null) ? $old['roles'] : [$defaultRole];
$csrfToken = Csrf::token();
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#8f1424">
<meta name="robots" content="noindex,nofollow">
<title>ثبت‌نام | پرچم سرخ</title>
<link rel="icon" href="../assets/icons/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="../assets/css/auth.css">
<link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/icons/icon.svg"><meta name="theme-color" content="#a8172a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="stylesheet" href="/assets/css/app-shell.css">
</head>
<body>
<div class="auth-shell">
<header class="auth-header">
  <a class="brand" href="../index.php"><span class="brand-mark"><i></i><i></i><i></i></span><span><strong>پرچم سرخ</strong><small>همراهی داوطلبانه</small></span></a>
  <a class="back-link" href="../index.php">بازگشت به صفحه اصلی <span>←</span></a>
</header>
<main class="auth-main">
  <section class="auth-intro">
    <span class="eyebrow"><i></i> با احترام و اعتماد، هم‌مسیر شو</span>
    <h1>برای همراهی،<br><em>از همین‌جا شروع کن.</em></h1>
    <p>یک حساب بساز تا بتوانی به‌عنوان همراه‌جو یا همراه‌یار در پرچم سرخ حضور داشته باشی.</p>
    <ul><li>تأیید شماره موبایل</li><li>حفاظت از اطلاعات شخصی</li><li>فعال‌سازی حساب پس از بررسی</li></ul>
  </section>

  <section class="auth-card" aria-labelledby="form-title">
    <?php if ($success): ?>
      <div class="success-mark">✓</div>
      <span class="section-kicker">ثبت‌نام انجام شد</span>
      <h2 id="form-title">به پرچم سرخ خوش آمدی.</h2>
      <p class="success-copy">حساب تو با وضعیت «در انتظار بررسی» ساخته شد. برای تکمیل بررسی، مدارک لازم را در گفت‌وگوی خصوصی مدیریت در بله ارسال کن. پس از بررسی و تأیید مدیریت، دسترسی امکانات حساب فعال می‌شود.</p>
      <div class="alert alert-success" role="note"><strong>ارسال مدارک در بله</strong><p><?= in_array('seeker', $successRoles, true) ? 'همراه‌جو: تصویر کارت ملی را ارسال کن.' : '' ?> <?= in_array('helper', $successRoles, true) ? 'همراه‌یار: تصویر کارت ملی و مدارک خودرو را ارسال کن.' : '' ?></p><a href="https://ble.ir/alimohammadiasl62" target="_blank" rel="noopener">گفت‌وگوی خصوصی با مدیریت در بله ←</a></div>
      <a class="submit-button link-button" href="../index.php">بازگشت به صفحه اصلی</a>
    <?php else: ?>
      <div class="card-heading">
        <span class="section-kicker">ساخت حساب کاربری</span>
        <h2 id="form-title"><?= $stage === 'mobile' ? 'شماره موبایلت را وارد کن' : 'اطلاعات حساب را تکمیل کن' ?></h2>
        <p><?= $stage === 'mobile' ? 'کد تأیید برای شماره موبایل ارسال می‌شود.' : 'کد ارسال‌شده را وارد کن و مشخصاتت را تکمیل کن.' ?></p>
      </div>

      <?php if (is_array($flash) && isset($flash['message'])): ?>
        <div class="alert <?= ($flash['type'] ?? '') === 'success' ? 'alert-success' : 'alert-error' ?>" role="status">
          <?= auth_e((string) $flash['message']) ?>
          <?php if (($flash['type'] ?? '') === 'member_exists'): ?>
            <p><a href="./login.php">ورود به حساب کاربری</a></p>
            <p><a href="./forgot-password.php">فراموشی رمز عبور</a></p>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($stage === 'mobile'): ?>
        <form method="post" action="./register.php" class="auth-form">
          <input type="hidden" name="_token" value="<?= auth_e($csrfToken) ?>">
          <input type="hidden" name="action" value="send_code">
          <label class="field"><span>شماره موبایل</span><input name="mobile" type="tel" inputmode="tel" autocomplete="tel-national" placeholder="09123456789" maxlength="20" required dir="ltr"></label>
          <button class="submit-button" type="submit">ارسال کد تأیید <span>←</span></button>
        </form>
      <?php else: ?>
        <div class="verified-mobile"><span>شماره تأییدشده</span><strong dir="ltr"><?= auth_e($mobile) ?></strong><form method="post" action="./register.php"><input type="hidden" name="_token" value="<?= auth_e($csrfToken) ?>"><input type="hidden" name="action" value="change_mobile"><button type="submit">تغییر شماره</button></form></div>
        <form method="post" action="./register.php" class="auth-form">
          <input type="hidden" name="_token" value="<?= auth_e($csrfToken) ?>">
          <input type="hidden" name="action" value="register">
          <label class="field"><span>کد تأیید پیامک‌شده</span><input name="verification_code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9۰-۹٠-٩]{4,12}" minlength="4" maxlength="12" placeholder="کد تأیید" required dir="ltr"></label>
          <div class="field-grid">
            <label class="field"><span>نام</span><input name="first_name" type="text" autocomplete="given-name" maxlength="160" value="<?= auth_e((string) ($old['first_name'] ?? '')) ?>" required></label>
            <label class="field"><span>نام خانوادگی</span><input name="last_name" type="text" autocomplete="family-name" maxlength="160" value="<?= auth_e((string) ($old['last_name'] ?? '')) ?>" required></label>
          </div>
          <label class="field"><span>جنسیت خودت</span>
            <select name="gender" required>
              <option value="">انتخاب جنسیت</option>
              <option value="female" <?= ($old['gender'] ?? '') === 'female' ? 'selected' : '' ?>>خانم</option>
              <option value="male" <?= ($old['gender'] ?? '') === 'male' ? 'selected' : '' ?>>آقا</option>
            </select>
          </label>
          <label class="field"><span>اگر همراه‌یار هستی، چه جنسیتی از همراه‌جو می‌پذیری؟</span>
            <select name="helper_companion_gender_preference">
              <option value="any" <?= ($old['helper_companion_gender_preference'] ?? 'any') === 'any' ? 'selected' : '' ?>>فرقی نمی‌کند</option>
              <option value="female" <?= ($old['helper_companion_gender_preference'] ?? '') === 'female' ? 'selected' : '' ?>>فقط خانم</option>
              <option value="male" <?= ($old['helper_companion_gender_preference'] ?? '') === 'male' ? 'selected' : '' ?>>فقط آقا</option>
            </select>
          </label>
          <label class="field"><span>کد ملی</span><input name="national_code" type="text" inputmode="numeric" autocomplete="off" maxlength="20" value="<?= auth_e((string) ($old['national_code'] ?? '')) ?>" placeholder="کد ملی ده‌رقمی" required dir="ltr"></label>
          <fieldset class="role-options"><legend>نقش موردنظر</legend>
            <label><input type="checkbox" name="roles[]" value="seeker" <?= in_array('seeker', $selectedRoles, true) ? 'checked' : '' ?>><span><strong>همراه‌جو (مسافر)</strong><small>برای ثبت درخواست همراهی</small></span></label>
            <label><input type="checkbox" id="helper-role" name="roles[]" value="helper" <?= in_array('helper', $selectedRoles, true) ? 'checked' : '' ?>><span><strong>همراه‌یار (راننده)</strong><small>برای اعلام آمادگی داوطلبانه</small></span></label>
          </fieldset>
          <section class="vehicle-fields" id="vehicle-fields" <?= in_array('helper', $selectedRoles, true) ? '' : 'hidden' ?> aria-labelledby="vehicle-title">
            <div class="vehicle-heading"><strong id="vehicle-title">مشخصات خودرو</strong><span>برای ثبت‌نام به‌عنوان همراه‌یار تکمیل این بخش الزامی است.</span></div>
            <div class="field-grid">
              <label class="field"><span>سازنده خودرو</span><input name="vehicle_manufacturer" type="text" maxlength="80" placeholder="مثلاً ایران‌خودرو"></label>
              <label class="field"><span>مدل خودرو</span><input name="vehicle_model" type="text" maxlength="100" placeholder="مثلاً پژو ۲۰۶"></label>
            </div>
            <div class="field-grid">
              <label class="field"><span>سال ساخت</span><input name="vehicle_model_year" type="text" inputmode="numeric" maxlength="4" placeholder="مثلاً ۱۳۹۸"></label>
              <label class="field"><span>رنگ خودرو</span><input name="vehicle_color" type="text" maxlength="50" placeholder="مثلاً سفید"></label>
            </div>
            <div class="field">
              <span>شماره پلاک</span>
              <div class="plate-fields" dir="rtl">
                <input name="plate_part_1" type="text" inputmode="numeric" maxlength="2" placeholder="۱۲" aria-label="دو رقم اول پلاک">
                <input name="plate_part_2" type="text" maxlength="4" placeholder="الف" aria-label="حرف پلاک">
                <input name="plate_part_3" type="text" inputmode="numeric" maxlength="3" placeholder="۳۴۵" aria-label="سه رقم پلاک">
                <span class="plate-iran"><small>ایران</small><input name="plate_region" type="text" inputmode="numeric" maxlength="2" placeholder="۶۷" aria-label="کد ایران"></span>
              </div>
            </div>
            <label class="field"><span>تعداد صندلی قابل اختصاص به همراه‌جو (۱ تا ۴ نفر)</span>
              <select name="seat_capacity"><option value="">انتخاب ظرفیت</option><option value="1">۱ نفر</option><option value="2">۲ نفر</option><option value="3">۳ نفر</option><option value="4">۴ نفر</option></select>
            </label>
          </section>
          <div class="field-grid">
            <label class="field"><span>رمز عبور</span><input name="password" type="password" autocomplete="new-password" minlength="10" maxlength="72" required></label>
            <label class="field"><span>تکرار رمز عبور</span><input name="password_confirmation" type="password" autocomplete="new-password" minlength="10" maxlength="72" required></label>
          </div>
          <?php if (in_array('seeker', $selectedRoles, true)): ?><label class="legal-acceptance"><input type="checkbox" name="accept_seeker_terms" value="1" required><span><a href="../legal.php?document=seeker_terms" target="_blank" rel="noopener">متن شرایط استفاده همراه‌جو</a> را خواندم و می‌پذیرم؛ پذیرش من ثبت می‌شود.</span></label><?php endif; ?>
          <?php if (in_array('helper', $selectedRoles, true)): ?><label class="legal-acceptance"><input type="checkbox" name="accept_helper_contract" value="1" required><span><a href="../legal.php?document=helper_contract" target="_blank" rel="noopener">متن قرارداد همکاری همراه‌یار</a> را خواندم و می‌پذیرم؛ پذیرش من ثبت می‌شود.</span></label><?php endif; ?>
          <p class="form-hint">رمز عبور باید حداقل ۱۰ کاراکتر داشته باشد. تصاویر مدارک هویتی در این فرم بارگذاری نمی‌شوند.</p>
          <button class="submit-button" type="submit">ساخت حساب کاربری <span>←</span></button>
        </form>
        <form method="post" action="./register.php" class="resend-form"><input type="hidden" name="_token" value="<?= auth_e($csrfToken) ?>"><input type="hidden" name="action" value="send_code"><input type="hidden" name="mobile" value="<?= auth_e($mobile) ?>"><button type="submit">ارسال دوباره کد</button><span>اعتبار هر کد پنج دقیقه است؛ محدودیت ارسال اعمال می‌شود.</span></form>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</main>
<footer class="auth-footer"><span>پرچم سرخ</span><span>همراهی داوطلبانه، با احترام و اعتماد</span></footer>
<script>
(() => {
  const helperRole = document.getElementById('helper-role');
  const vehicleFields = document.getElementById('vehicle-fields');
  if (!helperRole || !vehicleFields) return;
  const requiredNames = ['vehicle_manufacturer','vehicle_model','plate_part_1','plate_part_2','plate_part_3','plate_region','seat_capacity'];
  const syncVehicleFields = () => {
    const enabled = helperRole.checked;
    vehicleFields.hidden = !enabled;
    vehicleFields.querySelectorAll('input,select').forEach((field) => {
      field.disabled = !enabled;
      field.required = enabled && requiredNames.includes(field.name);
    });
  };
  helperRole.addEventListener('change', syncVehicleFields);
  syncVehicleFields();
})();
</script>
</div>
<script src="/assets/js/app-shell.js" defer></script>
</body>
</html>
