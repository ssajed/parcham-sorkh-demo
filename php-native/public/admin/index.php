<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_app-bootstrap.php';

/*
 * پنل مدیریت فقط برای حساب تأییدشده دارای نقش admin در دسترس است.
 * کنترل دسترسی در سمت سرور انجام می‌شود.
 */
Auth::requireRole('admin');

if (!function_exists('admin_e')) {
    function admin_e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

$currentPage = 'dashboard';
$pageTitle = 'داشبورد مدیریت';
$adminName = 'مدیریت سامانه';

require __DIR__ . '/layout.php';
