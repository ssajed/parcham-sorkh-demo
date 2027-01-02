<?php
declare(strict_types=1);

if (!function_exists('admin_e')) {
    function admin_e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

$pageTitle = isset($pageTitle) ? (string) $pageTitle : 'مدیریت سامانه';
$currentPage = isset($currentPage) ? (string) $currentPage : '';
$adminName = isset($adminName) ? (string) $adminName : 'مدیر سامانه';
$contentFile = isset($contentFile) && is_string($contentFile) ? basename($contentFile) : 'dashboard.php';
$allowedContentFiles = ['dashboard.php', 'reviews-content.php', 'users-content.php', 'user-edit-content.php', 'trips-content.php'];
if (!in_array($contentFile, $allowedContentFiles, true)) {
    http_response_code(500);
    exit('صفحه مدیریت معتبر نیست.');
}
$csrfToken = Csrf::token();

$navigation = [
    ['key' => 'dashboard', 'label' => 'داشبورد', 'href' => '/admin/', 'icon' => '⌂'],
    ['key' => 'reviews', 'label' => 'بررسی حساب‌ها و خودروها', 'href' => '/admin/reviews.php', 'icon' => '✓'],
    ['key' => 'users', 'label' => 'مدیریت کاربران', 'href' => '/admin/users.php', 'icon' => '♙'],
    ['key' => 'trips', 'label' => 'گزارش سفرها و مالی', 'href' => '/admin/trips.php', 'icon' => '▤'],
];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= admin_e($pageTitle) ?> | پرچم سرخ</title>
    <link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/admin.css">
    <script src="/assets/js/admin.js" defer></script>
<link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/icons/icon.svg"><meta name="theme-color" content="#a8172a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="stylesheet" href="/assets/css/app-shell.css">
</head>
<body class="admin-body" data-app-auth="<?= (int) Auth::check() ?>" data-app-roles="<?= admin_e(implode(',', Auth::roles())) ?>">
<div class="admin-shell">
    <button class="sidebar-backdrop" type="button" data-sidebar-close aria-label="بستن منو"></button>
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="منوی مدیریت">
        <div class="sidebar-heading">
            <a class="admin-brand" href="/admin/" aria-label="داشبورد پرچم سرخ">
                <span class="brand-symbol" aria-hidden="true"><i></i><i></i><i></i></span>
                <span><strong>پرچم سرخ</strong><small>پنل مدیریت سامانه</small></span>
            </a>
            <button class="sidebar-close" type="button" data-sidebar-close aria-label="بستن منو">×</button>
        </div>
        <div class="sidebar-section-label">مدیریت سامانه</div>
        <nav class="sidebar-nav">
            <?php foreach ($navigation as $item): ?>
                <a class="nav-item<?= $currentPage === $item['key'] ? ' is-active' : '' ?>"
                   href="<?= admin_e($item['href']) ?>"
                   <?= $currentPage === $item['key'] ? 'aria-current="page"' : '' ?>>
                    <span class="nav-icon" aria-hidden="true"><?= admin_e($item['icon']) ?></span>
                    <span><?= admin_e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom">
            <span class="sidebar-status-dot"></span>
            <span>نسخه PHP Native</span>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div class="topbar-leading">
                <button class="menu-toggle" type="button" data-sidebar-open aria-controls="admin-sidebar" aria-expanded="false" aria-label="باز کردن منو">☰</button>
                <div class="breadcrumb"><span>مدیریت سامانه</span><b>/</b><strong><?= admin_e($pageTitle) ?></strong></div>
            </div>
            <div class="topbar-trailing">
                <div class="admin-identity">
                    <span class="identity-avatar">م</span>
                    <span><strong><?= admin_e($adminName) ?></strong><small>مدیر سامانه</small></span>
                </div>
                <form method="post" action="/auth/logout.php" class="admin-logout-form">
                    <input type="hidden" name="_token" value="<?= admin_e($csrfToken) ?>">
                    <button type="submit" class="admin-logout-button">خروج</button>
                </form>
            </div>
        </header>
        <div class="admin-content">
            <?php require __DIR__ . '/' . $contentFile; ?>
        </div>
        <footer class="admin-footer">
            <span>پرچم سرخ</span>
            <span>سامانه همراهی داوطلبانه</span>
        </footer>
    </main>
</div>
<script src="/assets/js/app-shell.js" defer></script>
</body>
</html>
