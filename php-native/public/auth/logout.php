<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_app-bootstrap.php';

if (Http::method() !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('روش درخواست مجاز نیست.');
}

if (!Csrf::verify(Http::postString('_token', 128))) {
    http_response_code(419);
    exit('درخواست معتبر نیست. صفحه را تازه‌سازی و دوباره تلاش کن.');
}

Auth::logout();
Http::redirect('/auth/login.php');
