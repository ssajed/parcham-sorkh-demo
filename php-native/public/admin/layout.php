<?php
declare(strict_types=1);

$pageTitle = isset($pageTitle) ? (string) $pageTitle : 'مدیریت سامانه';
$currentPage = isset($currentPage) ? (string) $currentPage : '';
$adminName = isset($adminName) ? (string) $adminName : 'مدیریت سامانه';
$csrfToken = Csrf::token();

$navigation = [
    ['key' => 'dashboard', 'label' => 'داشبورد', 'href' => '/admin/', 'icon' => '⌂', 'available' => true],
    ['key' => 'users', 'label' => 'همه کاربران', 'icon' => '♙'],
    ['key' => 'verification', 'label' => 'بررسی و تأیید حساب‌ها', 'icon' => '✓'],
    ['key' => 'seekers', 'label' => 'همراه‌جویان', 'icon' => '◎'],
    ['key' => 'helpers', 'label' => 'همراه‌یاران', 'icon' => '↗'],
    ['key' => 'admins', 'label' => 'مدیران سامانه', 'icon' => '♜'],
    ['key' => 'roles', 'label' => 'نقش‌ها و دسترسی‌ها', 'icon' => '⚙'],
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
</head>
<body class="admin-body">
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
                <?php if (!empty($item['available'])): ?>
                    <a class="nav-item<?= $currentPage === $item['key'] ? ' is-active' : '' ?>"
                       href="<?= admin_e($item['href']) ?>"
                       <?= $currentPage === $item['key'] ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true"><?= admin_e($item['icon']) ?></span>
                        <span><?= admin_e($item['label']) ?></span>
                    </a>
                <?php else: ?>
                    <span class="nav-item is-disabled" aria-disabled="true" title="این بخش هنوز پیاده‌سازی نشده است">
                        <span class="nav-icon" aria-hidden="true"><?= admin_e($item['icon']) ?></span>
                        <span><?= admin_e($item['label']) ?></span>
                        <small>به‌زودی</small>
                    </span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-bottom">
            <span class="sidebar-status-dot"></span>
            <span>نسخه PHP Native</span>
            <small>مرحله توسعه</small>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div class="topbar-leading">
                <button class="menu-toggle" type="button" data-sidebar-open aria-controls="admin-sidebar" aria-expanded="false" aria-label="باز کردن منو">☰</button>
                <div class="breadcrumb"><span>مدیریت سامانه</span><b>/</b><strong><?= admin_e($pageTitle) ?></strong></div>
            </div>
            <div class="topbar-trailing">
                <span class="environment-chip"><i></i> محیط توسعه</span>
                <div class="admin-identity"><span class="identity-avatar">م</span><span><strong><?= admin_e($adminName) ?></strong><small>مدیر سامانه</small></span></div>
                <form method="post" action="/auth/logout.php" class="admin-logout-form">
                    <input type="hidden" name="_token" value="<?= admin_e($csrfToken) ?>">
                    <button type="submit" class="admin-logout-button">خروج</button>
                </form>
            </div>
        </header>

        <div class="admin-content">
            <?php require __DIR__ . '/dashboard.php'; ?>
        </div>

        <footer class="admin-footer">
            <span>پرچم سرخ</span>
            <span>سامانه همراهی داوطلبانه</span>
        </footer>
    </main>
</div>
</body>
</html>
