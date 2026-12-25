<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireRole('seeker');

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Format a database datetime as a Persian (Jalali) date and 24-hour time. */
function request_jalali_datetime(string $value): string
{
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $value;
    }

    $gy = (int) date('Y', $timestamp);
    $gm = (int) date('n', $timestamp);
    $gd = (int) date('j', $timestamp);
    $gDaysInMonth = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy)
        + intdiv($gy2 + 3, 4)
        - intdiv($gy2 + 99, 100)
        + intdiv($gy2 + 399, 400)
        + $gd + $gDaysInMonth[$gm - 1];

    $jy = -1595 + (33 * intdiv($days, 12053));
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + (($days - 186) % 30);
    }

    $formatted = sprintf('%04d/%02d/%02d %s', $jy, $jm, $jd, date('H:i', $timestamp));
    return strtr($formatted, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
}

$uid = (int) Auth::id();
$pdo = Database::connection();
$csrf = Csrf::token();

$requestQuery = $pdo->prepare(
    'SELECT r.id AS request_id, r.request_code, r.created_at AS request_created_at, r.notes,
            m.id AS movement_id, m.direction, m.origin_label, m.destination_label,
            m.departure_at, m.people_count, m.status, m.expires_at
     FROM accompaniment_requests r
     JOIN accompaniment_movements m ON m.request_id = r.id
     WHERE r.requester_id = ?
     ORDER BY r.created_at DESC, m.departure_at ASC'
);
$requestQuery->execute([$uid]);
$movements = $requestQuery->fetchAll();

$requests = [];
foreach ($movements as $movement) {
    $requestId = (int) $movement['request_id'];
    if (!isset($requests[$requestId])) {
        $requests[$requestId] = [
            'request_code' => (string) $movement['request_code'],
            'created_at' => (string) $movement['request_created_at'],
            'notes' => (string) ($movement['notes'] ?? ''),
            'movements' => [],
        ];
    }
    $requests[$requestId]['movements'][] = $movement;
}

$summary = [
    'total' => count($movements),
    'open' => 0,
    'active' => 0,
    'completed' => 0,
];
foreach ($movements as $movement) {
    if ($movement['status'] === 'open') {
        $summary['open']++;
    } elseif (in_array($movement['status'], ['agreed', 'in_progress', 'awaiting_confirmation'], true)) {
        $summary['active']++;
    } elseif ($movement['status'] === 'completed') {
        $summary['completed']++;
    }
}

$interestQuery = $pdo->prepare(
    "SELECT i.id, i.status, i.message, u.first_name, u.last_name,
            v.manufacturer, v.model, v.color, v.plate_part_1, v.plate_part_2,
            v.plate_part_3, v.plate_region, v.seat_capacity
     FROM movement_interests i
     JOIN users u ON u.id = i.helper_id
     JOIN user_vehicles v ON v.id = i.vehicle_id
     WHERE i.movement_id = ?
     ORDER BY i.created_at"
);
$agreementQuery = $pdo->prepare(
    "SELECT a.*, u.first_name, u.last_name, u.mobile,
            v.manufacturer, v.model, v.color, v.plate_part_1,
            v.plate_part_2, v.plate_part_3, v.plate_region
     FROM accompaniment_agreements a
     JOIN users u ON u.id = a.helper_id
     JOIN movement_interests i ON i.id = a.interest_id
     JOIN user_vehicles v ON v.id = i.vehicle_id
     WHERE a.movement_id = ? AND a.requester_id = ?
     ORDER BY a.id DESC LIMIT 1"
);

$statusLabels = [
    'open' => 'در انتظار همراه‌یار',
    'awaiting_confirmation' => 'در انتظار تأیید',
    'agreed' => 'توافق‌شده',
    'in_progress' => 'در حال همراهی',
    'completed' => 'پایان‌یافته',
    'cancelled' => 'لغوشده',
    'expired' => 'مهلت پاسخ پایان‌یافته',
];
$agreementLabels = [
    'agreed' => 'توافق ثبت شده',
    'in_progress' => 'همراهی در جریان است',
    'completed' => 'همراهی پایان یافته',
    'cancelled' => 'توافق لغو شده',
];

$flash = $_SESSION['action_flash'] ?? null;
unset($_SESSION['action_flash']);
$noticeQuery = $pdo->prepare('SELECT title, body, created_at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 10');
$noticeQuery->execute([$uid]);
$notices = $noticeQuery->fetchAll();

$firstName = (string) ($pdo->query('SELECT first_name FROM users WHERE id = ' . $uid)->fetchColumn() ?: 'همراه‌جو');
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#8f1424">
<meta name="description" content="مدیریت درخواست‌های همراهی و بررسی اعلام آمادگی همراه‌یاران.">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="manifest" href="../manifest.webmanifest">
<title>درخواست‌های من | پرچم سرخ</title>
<link rel="icon" href="../assets/icons/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="../assets/css/requests-list.css">
<link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/icons/icon.svg"><meta name="theme-color" content="#a8172a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="stylesheet" href="/assets/css/app-shell.css">
</head>
<body data-app-auth="<?= (int) Auth::check() ?>" data-app-roles="<?= e(implode(',', Auth::roles())) ?>">
<div class="page-shell">
<header class="topbar">
    <a class="brand" href="../index.php" aria-label="صفحه اصلی پرچم سرخ">
        <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
        <span class="brand-copy"><strong>پرچم سرخ</strong><small>پنل همراه‌جو</small></span>
    </a>
    <div class="header-actions">
        <span class="role-chip"><span></span> <?= e($firstName) ?>، همراه‌جو</span>
        <a class="header-link" href="./create.php">＋ ثبت درخواست جدید</a>
        <a class="header-link" href="../profile/vehicle.php">＋ درخواست همراه‌یار</a>
        <button class="pwa-install-button" id="pwa-install-button" type="button" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v11m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/></svg><span>نصب اپ</span></button>
        <form method="post" action="../auth/logout.php">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <button class="logout-button" type="submit">خروج</button>
        </form>
    </div>
</header>

<main class="content">
    <section class="page-heading">
        <div>
            <div class="eyebrow"><span></span> پنل همراه‌جو</div>
            <h1>درخواست‌های من</h1>
            <p>درخواست‌ها، اعلام آمادگی‌ها و توافق‌های خودت را از این بخش پیگیری کن.</p>
        </div>
        <a class="new-request" href="./create.php">＋ ثبت درخواست همراهی</a>
    </section>

    <aside class="pwa-ios-tip" id="pwa-ios-tip" hidden><span class="pwa-tip-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 16V3m0 0L8 7m4-4 4 4M5 13v7h14v-7"/></svg></span><p><strong>پرچم سرخ را به صفحه اصلی اضافه کن</strong><small>در منوی اشتراک‌گذاری مرورگر، گزینه «افزودن به صفحه اصلی» را انتخاب کن.</small></p></aside>

    <section class="summary-grid" aria-label="خلاصه درخواست‌ها">
        <article class="summary-card"><span class="summary-icon total">↔</span><div><strong><?= number_format($summary['total']) ?></strong><small>کل حرکت‌های ثبت‌شده</small></div></article>
        <article class="summary-card"><span class="summary-icon waiting">◷</span><div><strong><?= number_format($summary['open']) ?></strong><small>در انتظار همراه‌یار</small></div></article>
        <article class="summary-card"><span class="summary-icon response">◎</span><div><strong><?= number_format($summary['active']) ?></strong><small>در حال هماهنگی یا اجرا</small></div></article>
        <article class="summary-card"><span class="summary-icon done">✓</span><div><strong><?= number_format($summary['completed']) ?></strong><small>همراهی پایان‌یافته</small></div></article>
    </section>

    <?php if (is_array($flash) && isset($flash['message'])): ?>
        <div class="action-message <?= ($flash['type'] ?? '') === 'success' ? 'is-success' : 'is-error' ?>" role="status"><?= e((string) $flash['message']) ?></div>
    <?php endif; ?>

    <?php if ($notices !== []): ?>
        <section class="requests-section notification-section">
            <div class="section-top"><div><h2>اعلان‌ها</h2><p>آخرین پیام‌های مربوط به درخواست‌ها و همراهی‌ها</p></div></div>
            <div class="notification-list">
                <?php foreach ($notices as $notice): ?>
                    <article class="notification-item">
                        <span class="notification-icon">●</span>
                        <div><strong><?= e((string) $notice['title']) ?></strong><p><?= e((string) $notice['body']) ?></p><small><?= e(request_jalali_datetime((string) $notice['created_at'])) ?></small></div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="requests-section">
        <div class="section-top">
            <div><h2>فهرست درخواست‌ها</h2><p>هر حرکت رفت یا برگشت وضعیت و توافق مستقل دارد.</p></div>
            <span class="count-pill"><?= number_format(count($requests)) ?> درخواست</span>
        </div>

        <?php if ($requests === []): ?>
            <div class="empty-state">
                <span>↗</span>
                <strong>هنوز درخواستی ثبت نکرده‌ای</strong>
                <small>با ثبت مبدأ، مقصد و زمان حرکت، درخواستت را برای همراه‌یاران واجد شرایط ارسال کن.</small>
                <a class="new-request" href="./create.php">ثبت اولین درخواست</a>
            </div>
        <?php else: ?>
            <div class="request-list">
            <?php foreach ($requests as $request): ?>
                <article class="request-card">
                    <div class="request-card-head">
                        <div class="request-identity">
                            <span class="request-symbol">↗</span>
                            <div>
                                <strong><?= e($request['request_code']) ?></strong>
                                <small>ثبت‌شده در <?= e(request_jalali_datetime($request['created_at'])) ?></small>
                            </div>
                        </div>
                        <span class="request-kind-label"><?= count($request['movements']) === 2 ? 'رفت و برگشت' : 'یک حرکت' ?></span>
                    </div>

                    <div class="movement-list">
                    <?php foreach ($request['movements'] as $movement): ?>
                        <?php
                            $movementId = (int) $movement['movement_id'];
                            $status = (string) $movement['status'];
                            $directionLabel = $movement['direction'] === 'out' ? 'حرکت رفت' : 'حرکت برگشت';
                            $interestQuery->execute([$movementId]);
                            $interests = $interestQuery->fetchAll();
                            $agreementQuery->execute([$movementId, $uid]);
                            $agreement = $agreementQuery->fetch();
                        ?>
                        <section class="movement-row">
                            <div class="movement-top">
                                <div class="movement-name"><span class="direction-icon"><?= $movement['direction'] === 'out' ? '↗' : '↙' ?></span><strong><?= e($directionLabel) ?></strong></div>
                                <span class="status status-<?= e($status) ?>"><?= e($statusLabels[$status] ?? 'نامشخص') ?></span>
                            </div>
                            <div class="route">
                                <div><small>مبدأ</small><strong><?= e((string) $movement['origin_label']) ?></strong></div>
                                <span class="route-arrow">←</span>
                                <div><small>مقصد</small><strong><?= e((string) $movement['destination_label']) ?></strong></div>
                            </div>
                            <div class="movement-meta">
                                <span>زمان حرکت: <b><?= e(request_jalali_datetime((string) $movement['departure_at'])) ?></b></span>
                                <span>تعداد همراه‌جویان: <b><?= (int) $movement['people_count'] ?> نفر</b></span>
                            </div>

                            <?php if ($status === 'open'): ?>
                                <div class="interest-section">
                                    <div class="subsection-heading"><h3>اعلام آمادگی همراه‌یاران</h3><span><?= count($interests) ?> مورد</span></div>
                                    <?php if ($interests === []): ?>
                                        <p class="inline-empty">هنوز همراه‌یاری برای این حرکت اعلام آمادگی نکرده است.</p>
                                    <?php else: ?>
                                        <div class="interest-list">
                                        <?php foreach ($interests as $interest): ?>
                                            <article class="interest-card">
                                                <div class="interest-person">
                                                    <strong><?= e((string) $interest['first_name'] . ' ' . (string) $interest['last_name']) ?></strong>
                                                    <span><?= e(trim((string) $interest['manufacturer'] . ' ' . (string) $interest['model'] . ' ' . (string) $interest['color'])) ?></span>
                                                    <small>ظرفیت خودرو: <?= (int) $interest['seat_capacity'] ?> نفر</small>
                                                </div>
                                                <?php if (!empty($interest['message'])): ?><p class="interest-message"><?= e((string) $interest['message']) ?></p><?php endif; ?>
                                                <?php if ($interest['status'] === 'pending'): ?>
                                                    <form method="post" action="../actions/accompaniment.php" class="confirm-interest-form">
                                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                                        <input type="hidden" name="action" value="confirm">
                                                        <input type="hidden" name="interest_id" value="<?= (int) $interest['id'] ?>">
                                                        <button type="submit" class="confirm-button">تأیید همراه‌یار و ثبت توافق</button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="accepted-label">اعلام آمادگی تأیید شده</span>
                                                <?php endif; ?>
                                            </article>
                                        <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (is_array($agreement)): ?>
                                <section class="agreement-panel">
                                    <div class="subsection-heading"><h3>توافق همراهی</h3><span><?= e($agreementLabels[(string) $agreement['status']] ?? 'ثبت‌شده') ?></span></div>
                                    <div class="agreement-details">
                                        <p><small>همراه‌یار</small><strong><?= e((string) $agreement['first_name'] . ' ' . (string) $agreement['last_name']) ?></strong></p>
                                        <p><small>خودرو</small><strong><?= e(trim((string) $agreement['manufacturer'] . ' ' . (string) $agreement['model'] . ' ' . (string) $agreement['color'])) ?></strong></p>
                                        <p><small>پلاک</small><strong><?= e((string) $agreement['plate_part_1'] . '-' . (string) $agreement['plate_part_2'] . '-' . (string) $agreement['plate_part_3'] . '-' . (string) $agreement['plate_region']) ?></strong></p>
                                        <p><small>شماره تماس</small><strong><a href="tel:<?= e((string) $agreement['mobile']) ?>" dir="ltr"><?= e((string) $agreement['mobile']) ?></a></strong></p>
                                    </div>
                                    <?php if ($agreement['status'] === 'completed'): ?>
                                        <div class="agreement-actions">
                                            <form method="post" action="../actions/accompaniment.php" class="agreement-form">
                                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="action" value="amount">
                                                <input type="hidden" name="agreement_id" value="<?= (int) $agreement['id'] ?>">
                                                <label>مبلغ داوطلبانه پرداخت‌شده (تومان؛ صفر مجاز است)<input type="number" name="amount" min="0" step="1" value="<?= e((string) $agreement['received_amount']) ?>" required></label>
                                                <button type="submit">ثبت مبلغ</button>
                                            </form>
                                            <form method="post" action="../actions/accompaniment.php" class="agreement-form">
                                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="action" value="review">
                                                <input type="hidden" name="agreement_id" value="<?= (int) $agreement['id'] ?>">
                                                <label>امتیاز همراهی<select name="rating"><?php for ($rating = 5; $rating >= 1; $rating--): ?><option value="<?= $rating ?>"><?= $rating ?> از ۵</option><?php endfor; ?></select></label>
                                                <label>نظر اختیاری<input name="comment" maxlength="1000" placeholder="تجربه‌ات را بنویس"></label>
                                                <button type="submit">ثبت امتیاز</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </section>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                    </div>

                    <?php if ($request['notes'] !== ''): ?>
                        <p class="request-notes"><strong>توضیحات درخواست:</strong> <?= e($request['notes']) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="privacy-strip">
        <span>⌑</span>
        <p><strong>حریم خصوصی و توافق:</strong> اطلاعات تماس فقط پس از ثبت توافق در دسترس طرفین قرار می‌گیرد. همراهی داوطلبانه است و پرداخت مبلغ اجباری نیست.</p>
    </div>
</main>
<nav class="mobile-app-nav" aria-label="دسترسی سریع موبایل">
    <a class="is-current" href="./index.php" aria-current="page"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg></span><small>درخواست‌ها</small></a>
    <a href="./create.php"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></span><small>درخواست جدید</small></a>
    <a href="../profile/vehicle.php"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 13l2-6h14l2 6v6h-3v-3H6v3H3zM5 13h14M7 7l1-3h8l1 3"/></svg></span><small>همراه‌یار شو</small></a>
    <a href="../index.php"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg></span><small>صفحه اصلی</small></a>
</nav>
<footer class="footer"><span>پرچم سرخ</span><span>همراهی داوطلبانه، با احترام و اعتماد</span></footer>
</div>
<script>
const pwaInstallButton = document.getElementById('pwa-install-button');
const iosInstallTip = document.getElementById('pwa-ios-tip');
let deferredInstallPrompt = null;
const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
const isIosDevice = /iphone|ipad|ipod/i.test(window.navigator.userAgent);

if (isIosDevice && !isStandalone && iosInstallTip) iosInstallTip.hidden = false;
window.addEventListener('beforeinstallprompt', event => {
    event.preventDefault();
    deferredInstallPrompt = event;
    if (pwaInstallButton) pwaInstallButton.hidden = false;
});
pwaInstallButton?.addEventListener('click', async () => {
    if (!deferredInstallPrompt) return;
    deferredInstallPrompt.prompt();
    await deferredInstallPrompt.userChoice;
    deferredInstallPrompt = null;
    pwaInstallButton.hidden = true;
});
window.addEventListener('appinstalled', () => {
    if (pwaInstallButton) pwaInstallButton.hidden = true;
});

if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
    window.addEventListener('load', () => navigator.serviceWorker.register('../sw.js').catch(() => {}));
}
</script>
<script src="/assets/js/app-shell.js" defer></script>
</body>
</html>