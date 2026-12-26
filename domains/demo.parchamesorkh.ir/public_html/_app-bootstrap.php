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
    dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'native_app_demo',
    __DIR__,
    dirname(__DIR__),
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

// Block all signed-in areas until every completed trip has been reviewed.
if (Auth::check()) {
    $requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $requestPath = is_string($requestPath) ? $requestPath : '/';
    $isReviewPage = $requestPath === '/reviews/pending.php';
    $isReviewSubmission = $requestPath === '/actions/accompaniment.php'
        && strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST'
        && (($_POST['action'] ?? '') === 'review');
    $isLogout = $requestPath === '/auth/logout.php';

    if (!$isReviewPage && !$isReviewSubmission && !$isLogout && Auth::pendingReviews() !== []) {
        Http::redirect('/reviews/pending.php');
    }
}
