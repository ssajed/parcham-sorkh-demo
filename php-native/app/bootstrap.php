<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$envFile = APP_ROOT . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim(trim($value), "\"");

        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

function app_env(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

date_default_timezone_set(app_env('APP_TIMEZONE', 'Asia/Tehran') ?? 'Asia/Tehran');

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    // Never mark local HTTP development cookies as Secure; production remains Secure by default.
    $secure = $https || (
        app_env('APP_ENV', 'production') === 'production'
        && app_env('SESSION_SECURE', 'true') === 'true'
    );

    session_name(app_env('SESSION_NAME', 'parcham_sorkh_session') ?? 'parcham_sorkh_session');

    // Keep approved users signed in across browser restarts for up to 10 years.
    // The session is still terminated immediately when the user explicitly logs out.
    $sessionLifetime = 315360000;
    ini_set('session.gc_maxlifetime', (string) $sessionLifetime);
    session_set_cookie_params([
        'lifetime' => $sessionLifetime,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => app_env('SESSION_SAME_SITE', 'Lax') ?? 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY');
    header('Cache-Control: no-store, private');
}

require_once APP_ROOT . '/app/Core/Database.php';
require_once APP_ROOT . '/app/Core/Csrf.php';
require_once APP_ROOT . '/app/Core/Http.php';
require_once APP_ROOT . '/app/Core/Auth.php';
require_once APP_ROOT . '/app/Core/NationalCode.php';
require_once APP_ROOT . '/app/Core/MobileNumber.php';
require_once APP_ROOT . '/app/Core/SmsGateway.php';
require_once APP_ROOT . '/app/Core/OtpService.php';
require_once APP_ROOT . '/app/Core/RegistrationService.php';
require_once APP_ROOT . '/app/Core/AccompanimentService.php';
