<?php
declare(strict_types=1);

try {
    require_once dirname(__DIR__, 2) . '/_app-bootstrap.php';
} catch (Throwable $exception) {
    error_log('[Paracham Sorkh] Login bootstrap failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('ورود در حال حاضر امکان‌پذیر نیست. لطفاً کمی بعد دوباره تلاش کن.');
}

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$error = '';
$mobileValue = '';

if (Auth::check()) {
    try {
        $statement = Database::connection()->prepare(
            "SELECT 1
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE u.id = :user_id
               AND u.account_status = 'approved'
               AND u.blocked_at IS NULL
               AND r.role_key = 'admin'
             LIMIT 1"
        );
        $statement->execute(['user_id' => Auth::id()]);
        if ($statement->fetchColumn() !== false) {
            Http::redirect('/admin/');
        }
    } catch (Throwable $exception) {
        error_log('[Paracham Sorkh] Existing admin session check failed: ' . $exception->getMessage());
        $error = 'در حال حاضر امکان بررسی حساب وجود ندارد. کمی بعد دوباره تلاش کن.';
    }
}

if (Http::method() === 'POST') {
    $mobileValue = MobileNumber::normalize(Http::postString('mobile', 30));
    $password = isset($_POST['password']) && is_string($_POST['password'])
        ? $_POST['password']
        : '';

    if (!Csrf::verify(Http::postString('_token', 128))) {
        http_response_code(419);
        exit('درخواست معتبر نیست. صفحه را تازه‌سازی و دوباره تلاش کن.');
    }

    $now = time();
    $attempts = $_SESSION['admin_login_attempts'] ?? [];
    $attempts = is_array($attempts)
        ? array_values(array_filter($attempts, static fn ($time): bool => is_int($time) && $time > $now - 900))
        : [];

    if (count($attempts) >= 5) {
        $error = 'تعداد تلاش‌های ورود بیش از حد مجاز است. پانزده دقیقه دیگر دوباره تلاش کن.';
    } elseif (!MobileNumber::isValid($mobileValue) || $password === '' || strlen($password) > 4096) {
        $error = 'شماره موبایل یا رمز عبور صحیح نیست.';
        $attempts[] = $now;
    } else {
        try {
            $statement = Database::connection()->prepare(
                "SELECT u.id, u.password_hash, u.account_status, u.blocked_at
                 FROM users u
                 WHERE u.mobile = :mobile
                   AND EXISTS (
                       SELECT 1
                       FROM user_roles ur
                       INNER JOIN roles r ON r.id = ur.role_id
                       WHERE ur.user_id = u.id AND r.role_key = 'admin'
                   )
                 LIMIT 1"
            );
            $statement->execute(['mobile' => $mobileValue]);
            $user = $statement->fetch();

            $validPassword = is_array($user)
                && password_verify($password, (string) $user['password_hash']);

            if (
                !$validPassword
                || $user['account_status'] !== 'approved'
                || $user['blocked_at'] !== null
            ) {
                $error = 'شماره موبایل یا رمز عبور صحیح نیست، یا حساب مدیر فعال نیست.';
                $attempts[] = $now;
            } else {
                unset($_SESSION['admin_login_attempts']);
                Auth::login((int) $user['id']);
                Http::redirect('/admin/');
            }
        } catch (Throwable $exception) {
            error_log('[Paracham Sorkh] Admin login query failed: ' . $exception->getMessage());
            $error = 'ارتباط با سامانه ورود برقرار نشد. لطفاً کمی بعد دوباره تلاش کن.';
        }
    }

    $_SESSION['admin_login_attempts'] = $attempts;
}

$csrfToken = Csrf::token();
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#123c32">
    <title>ورود مدیریت | پرچم سرخ</title>
    <link rel="icon" href="../assets/icons/icon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>
<div class="auth-shell">
    <header class="auth-header">
        <a class="brand" href="../index.php">
            <span class="brand-mark"><i></i><i></i><i></i></span>
            <span><strong>پرچم سرخ</strong><small>پنل مدیریت سامانه</small></span>
        </a>
        <a class="back-link" href="../index.php">بازگشت به صفحه اصلی ←</a>
    </header>

    <main class="auth-main">
        <section class="auth-intro">
            <span class="eyebrow"><i></i> مدیریت سامانه</span>
            <h1>ورود به پنل<br><em>مدیریت پرچم سرخ</em></h1>
            <p>برای ورود، اطلاعات حساب تأییدشده مدیر سامانه را وارد کن.</p>
            <ul>
                <li>ورود با شماره موبایل و رمز عبور</li>
                <li>دسترسی فقط برای مدیر تأییدشده</li>
                <li>حفاظت از نشست و درخواست‌های ورود</li>
            </ul>
        </section>

        <section class="auth-card" aria-labelledby="form-title">
            <div class="card-heading">
                <span class="section-kicker">ورود امن</span>
                <h2 id="form-title">ورود به حساب مدیریت</h2>
                <p>این بخش فقط برای حساب دارای نقش مدیر فعال است.</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= $escape($error) ?></div>
            <?php endif; ?>

            <form method="post" action="./login.php" class="auth-form">
                <input type="hidden" name="_token" value="<?= $escape($csrfToken) ?>">
                <label class="field">
                    <span>شماره موبایل</span>
                    <input name="mobile" type="tel" inputmode="tel" autocomplete="username"
                           placeholder="09123456789" maxlength="20" required dir="ltr"
                           value="<?= $escape($mobileValue) ?>">
                </label>
                <label class="field">
                    <span>رمز عبور</span>
                    <input name="password" type="password" autocomplete="current-password"
                           maxlength="4096" required dir="ltr">
                </label>
                <button class="submit-button" type="submit">
                    ورود به پنل مدیریت <span>←</span>
                </button>
            </form>
        </section>
    </main>

    <footer class="auth-footer">
        <span>پرچم سرخ</span>
        <span>سامانه همراهی داوطلبانه</span>
    </footer>
</div>
</body>
</html>
