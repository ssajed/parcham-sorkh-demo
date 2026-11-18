<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_app-bootstrap.php';

function auth_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (Auth::check()) {
    Http::redirect('../index.php');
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
                'password' => $password,
                'verification_code' => Http::postString('verification_code', 20),
                'roles' => $old['roles'],
            ]);

            unset(
                $_SESSION['registration_mobile'],
                $_SESSION['registration_expires_at'],
                $_SESSION['registration_old']
            );
            $_SESSION['registration_success'] = true;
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
unset($_SESSION['registration_success']);
$selectedRoles = is_array($old['roles'] ?? null) ? $old['roles'] : ['seeker'];
$csrfToken = Csrf::token();
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#123c32">
<meta name="robots" content="noindex,nofollow">
<title>ثبت‌نام | پرچم سرخ</title>
<link rel="icon" href="../assets/icons/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="../assets/css/auth.css">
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
      <p class="success-copy">حساب تو با وضعیت «در انتظار بررسی» ساخته شد. پس از بررسی و تأیید مدیریت، دسترسی امکانات حساب فعال می‌شود.</p>
      <a class="submit-button link-button" href="../index.php">بازگشت به صفحه اصلی</a>
    <?php else: ?>
      <div class="card-heading">
        <span class="section-kicker">ساخت حساب کاربری</span>
        <h2 id="form-title"><?= $stage === 'mobile' ? 'شماره موبایلت را وارد کن' : 'اطلاعات حساب را تکمیل کن' ?></h2>
        <p><?= $stage === 'mobile' ? 'کد تأیید برای شماره موبایل ارسال می‌شود.' : 'کد ارسال‌شده را وارد کن و مشخصاتت را تکمیل کن.' ?></p>
      </div>

      <?php if (is_array($flash) && isset($flash['message'])): ?>
        <div class="alert <?= ($flash['type'] ?? '') === 'success' ? 'alert-success' : 'alert-error' ?>" role="status"><?= auth_e((string) $flash['message']) ?></div>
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
          <label class="field"><span>کد ملی</span><input name="national_code" type="text" inputmode="numeric" autocomplete="off" maxlength="20" value="<?= auth_e((string) ($old['national_code'] ?? '')) ?>" placeholder="کد ملی ده‌رقمی" required dir="ltr"></label>
          <fieldset class="role-options"><legend>نقش موردنظر</legend>
            <label><input type="checkbox" name="roles[]" value="seeker" <?= in_array('seeker', $selectedRoles, true) ? 'checked' : '' ?>><span><strong>همراه‌جو</strong><small>برای درخواست همراهی</small></span></label>
            <label><input type="checkbox" name="roles[]" value="helper" <?= in_array('helper', $selectedRoles, true) ? 'checked' : '' ?>><span><strong>همراه‌یار</strong><small>برای اعلام آمادگی داوطلبانه</small></span></label>
          </fieldset>
          <div class="field-grid">
            <label class="field"><span>رمز عبور</span><input name="password" type="password" autocomplete="new-password" minlength="10" maxlength="72" required></label>
            <label class="field"><span>تکرار رمز عبور</span><input name="password_confirmation" type="password" autocomplete="new-password" minlength="10" maxlength="72" required></label>
          </div>
          <p class="form-hint">رمز عبور باید حداقل ۱۰ کاراکتر داشته باشد. تصاویر مدارک هویتی در این فرم بارگذاری نمی‌شوند.</p>
          <button class="submit-button" type="submit">ساخت حساب کاربری <span>←</span></button>
        </form>
        <form method="post" action="./register.php" class="resend-form"><input type="hidden" name="_token" value="<?= auth_e($csrfToken) ?>"><input type="hidden" name="action" value="send_code"><input type="hidden" name="mobile" value="<?= auth_e($mobile) ?>"><button type="submit">ارسال دوباره کد</button><span>اعتبار هر کد پنج دقیقه است؛ محدودیت ارسال اعمال می‌شود.</span></form>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</main>
<footer class="auth-footer"><span>پرچم سرخ</span><span>همراهی داوطلبانه، با احترام و اعتماد</span></footer>
</div>
</body>
</html>
