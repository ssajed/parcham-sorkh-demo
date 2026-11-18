<?php
declare(strict_types=1);

/*
 * Resolve the private Native PHP application root.
 *
 * Shared hosting layout:
 *   /home/ACCOUNT/native_app/app/bootstrap.php
 *   /home/ACCOUNT/domains/DOMAIN/public_html/_app-bootstrap.php
 *
 * Local development layout:
 *   REPOSITORY/php-native/app/bootstrap.php
 *   REPOSITORY/php-native/public/_app-bootstrap.php
 */
$candidates = [
    dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'native_app',
    dirname(__DIR__) . DIRECTORY_SEPARATOR,
];

$bootstrapFile = null;
foreach ($candidates as $candidate) {
    $candidate = rtrim($candidate, DIRECTORY_SEPARATOR);
    $file = $candidate . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';
    if (is_file($file) && is_readable($file)) {
        $bootstrapFile = $file;
        break;
    }
}

if ($bootstrapFile === null) {
    error_log('[Paracham Sorkh] Private Native PHP bootstrap was not found.');
    http_response_code(503);
    exit('سرویس در حال حاضر در دسترس نیست. تنظیمات استقرار را بررسی کنید.');
}

try {
    require_once $bootstrapFile;
} catch (Throwable $exception) {
    error_log('[Paracham Sorkh] Private Native PHP bootstrap failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('سرویس در حال حاضر در دسترس نیست. لطفاً کمی بعد دوباره تلاش کنید.');
}
