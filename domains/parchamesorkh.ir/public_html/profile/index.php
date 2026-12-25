<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireLogin();

function profile_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$uid = (int) Auth::id();
$pdo = Database::connection();

$userQuery = $pdo->prepare(
    'SELECT first_name, last_name, mobile, national_code, avatar_path, account_status
     FROM users WHERE id = ? LIMIT 1'
);
$userQuery->execute([$uid]);
$user = $userQuery->fetch();

if (!is_array($user)) {
    Auth::logout();
    Http::redirect('/auth/login.php');
}

$roles = Auth::roles();

$roleLabels = [
    'seeker' => 'همراه‌جو (مسافر)',
    'helper' => 'همراه‌یار (راننده)',
    'admin' => 'مدیر سامانه',
];

$statusLabels = [
    'pending' => 'در انتظار بررسی',
    'approved' => 'تأییدشده و فعال',
    'rejected' => 'نیازمند اصلاح',
    'suspended' => 'تعلیق‌شده',
    'blocked' => 'مسدود',
];

$fullName = trim((string) $user['first_name'] . ' ' . (string) $user['last_name']);
$avatar = trim((string) ($user['avatar_path'] ?? ''));

$vehicles = [];

if (in_array('helper', $roles, true)) {
    $vehicleQuery = $pdo->prepare(
        "SELECT
            v.manufacturer,
            v.model,
            v.model_year,
            v.color,
            v.plate_part_1,
            v.plate_part_2,
            v.plate_part_3,
            v.plate_region,
            v.seat_capacity
         FROM user_vehicles v
         WHERE v.user_id = ?
           AND EXISTS (
               SELECT 1
               FROM driver_verifications d
               WHERE d.vehicle_id = v.id
                 AND d.user_id = v.user_id
                 AND d.status = 'approved'
           )
         ORDER BY v.id DESC"
    );

    $vehicleQuery->execute([$uid]);
    $vehicles = $vehicleQuery->fetchAll();
}

$activity = [
    'income' => 0,
    'trips' => 0,
];

$medalDefinitions = [
    'good_manner' => [
        'title' => 'خوش‌اخلاق',
        'icon' => '😊',
    ],
    'clean_vehicle' => [
        'title' => 'خودروی تمیز',
        'icon' => '🚘',
    ],
    'punctual' => [
        'title' => 'وقت‌شناس',
        'icon' => '⏰',
    ],
    'trustworthy' => [
        'title' => 'قابل اعتماد',
        'icon' => '🤝',
    ],
    'kind_companion' => [
        'title' => 'همراه نیکوکار',
        'icon' => '💚',
    ],
    'comfortable_temperature' => [
        'title' => 'ماشین خوش‌دما',
        'icon' => '🌡️',
    ],
];

$medalCounts = array_fill_keys(array_keys($medalDefinitions), 0);

$passengerMedalDefinitions = [
    'passenger_punctual' => [
        'title' => 'خوش‌قول و به‌موقع',
        'icon' => '⏰',
    ],
    'passenger_respectful' => [
        'title' => 'خوش‌برخورد و محترم',
        'icon' => '😊',
    ],
    'passenger_responsive' => [
        'title' => 'همراه و پاسخ‌گو',
        'icon' => '💬',
    ],
    'passenger_accurate_request' => [
        'title' => 'ثبت درخواست دقیق',
        'icon' => '📝',
    ],
    'passenger_grateful' => [
        'title' => 'قدردان همراه‌یار',
        'icon' => '💚',
    ],
];

$passengerMedalCounts = array_fill_keys(
    array_keys($passengerMedalDefinitions),
    0
);

if (in_array('seeker', $roles, true)) {
    $passengerMedalQuery = $pdo->prepare(
        'SELECT
            COALESCE(SUM(passenger_punctual), 0) passenger_punctual,
            COALESCE(SUM(passenger_respectful), 0) passenger_respectful,
            COALESCE(SUM(passenger_responsive), 0) passenger_responsive,
            COALESCE(SUM(passenger_accurate_request), 0) passenger_accurate_request,
            COALESCE(SUM(passenger_grateful), 0) passenger_grateful
         FROM accompaniment_reviews
         WHERE reviewee_id = ?'
    );

    $passengerMedalQuery->execute([$uid]);

    $passengerMedalCounts = array_map(
        'intval',
        $passengerMedalQuery->fetch() ?: $passengerMedalCounts
    );
}

if (in_array('helper', $roles, true)) {
    $activityQuery = $pdo->prepare(
        "SELECT
            COALESCE(SUM(received_amount), 0) AS total_income,
            COUNT(*) AS successful_trips
         FROM accompaniment_agreements
         WHERE helper_id = ?
           AND status = 'completed'"
    );

    $activityQuery->execute([$uid]);
    $activityRow = $activityQuery->fetch() ?: [];

    $activity = [
        'income' => (int) ($activityRow['total_income'] ?? 0),
        'trips' => (int) ($activityRow['successful_trips'] ?? 0),
    ];

    $medalQuery = $pdo->prepare(
        'SELECT
            COALESCE(SUM(good_manner), 0) good_manner,
            COALESCE(SUM(clean_vehicle), 0) clean_vehicle,
            COALESCE(SUM(punctual), 0) punctual,
            COALESCE(SUM(trustworthy), 0) trustworthy,
            COALESCE(SUM(kind_companion), 0) kind_companion,
            COALESCE(SUM(comfortable_temperature), 0) comfortable_temperature
         FROM accompaniment_reviews
         WHERE reviewee_id = ?'
    );

    $medalQuery->execute([$uid]);

    $medalCounts = array_map(
        'intval',
        $medalQuery->fetch() ?: $medalCounts
    );
}

$csrf = Csrf::token();
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#a8172a">
<title>پروفایل من | پرچم سرخ</title>
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/css/app-shell.css?v=20261202-medal-images-r1">

<style>
body {
    margin: 0;
    background: #f5f7f5;
    color: #26382d;
    font-family: Vazirmatn, Tahoma, sans-serif;
}

.profile-page {
    width: min(920px, calc(100% - 30px));
    margin: 28px auto 110px;
}

.profile-heading {
    margin-bottom: 18px;
}

.profile-heading h1 {
    margin: 0 0 7px;
    font-size: 23px;
    color: #243b2c;
}

.profile-heading p {
    margin: 0;
    color: #748078;
    font-size: 12px;
    line-height: 1.9;
}

.profile-card {
    background: #fff;
    border: 1px solid #e4ebe5;
    border-radius: 18px;
    padding: 22px;
    margin-bottom: 15px;
    box-shadow: 0 8px 26px #1c3b2710;
}

.profile-identity {
    display: flex;
    align-items: center;
    gap: 18px;
}

.profile-avatar {
    width: 112px;
    height: 112px;
    flex: 0 0 112px;
    border-radius: 50%;
    overflow: hidden;
    display: grid;
    place-items: center;
    background: #edf3ee;
    border: 4px solid #e0ebe3;
    color: #4e8260;
    font-size: 42px;
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.profile-identity h2 {
    margin: 0 0 8px;
    font-size: 20px;
}

.profile-identity p {
    margin: 0 0 10px;
    color: #7a877e;
    font-size: 11px;
}

.profile-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.profile-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 38px;
    padding: 0 13px;
    border-radius: 10px;
    text-decoration: none;
    background: #176b43;
    color: white;
    font-size: 11px;
    font-weight: 700;
}

.profile-button.secondary {
    background: #f0f5f1;
    color: #176b43;
}

.profile-section-title {
    margin: 0 0 14px;
    font-size: 14px;
    color: #243b2c;
}

.profile-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.profile-field {
    padding: 12px;
    border-radius: 11px;
    background: #f7f9f7;
    min-width: 0;
}

.profile-field small {
    display: block;
    color: #87938a;
    font-size: 10px;
    margin-bottom: 6px;
}

.profile-field strong {
    display: block;
    color: #314338;
    font-size: 12px;
    overflow-wrap: anywhere;
}

.profile-tags {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}

.profile-tag {
    padding: 7px 11px;
    border-radius: 20px;
    background: #f0f6f1;
    color: #236b43;
    font-size: 11px;
    font-weight: 700;
}

.profile-vehicle {
    padding: 14px;
    border: 1px solid #e7eee8;
    border-radius: 12px;
    margin-top: 10px;
}

.profile-vehicle strong {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
}

.profile-vehicle p {
    margin: 5px 0;
    color: #68766d;
    font-size: 11px;
    line-height: 1.8;
}

.profile-empty {
    font-size: 11px;
    color: #839087;
    line-height: 1.9;
}

.profile-medals {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.profile-medal {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
    padding: 12px;
    border: 1px solid #e6ece7;
    border-radius: 13px;
    background: #fafcfa;
}

.profile-medal.is-locked {
    filter: saturate(.55);
    background: #f7f8f7;
}

.profile-medal.is-earned {
    border-color: #cfe3d4;
    background: #f4faf5;
}

.profile-medal-image {
    width: 68px;
    height: 68px;
    flex: 0 0 68px;
    object-fit: contain;
    display: block;
}

.profile-medal-info {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
    flex: 1;
}

.profile-medal-info strong {
    font-size: 11px;
    color: #31483a;
}

.profile-medal-stars {
    color: #d39a35;
    letter-spacing: 1px;
    font-size: 13px;
    white-space: nowrap;
}

.profile-medal-info small {
    color: #829087;
    font-size: 9px;
}

.profile-medal-progress {
    height: 5px;
    border-radius: 8px;
    background: #e8eee9;
    overflow: hidden;
}

.profile-medal-progress i {
    display: block;
    height: 100%;
    border-radius: 8px;
    background: #4b9b68;
}

.profile-medal-count {
    font-size: 9px;
    color: #7a887e;
    white-space: nowrap;
}

.passenger-medal-symbol {
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: #f2f5fc;
    border: 1px solid #dfe5f5;
    color: #516caa;
    font-size: 34px;
    font-weight: 700;
}

.passenger-medal.is-earned .passenger-medal-symbol {
    background: #edf5ff;
    border-color: #cdddf6;
    color: #315b9d;
}

.passenger-medal.is-locked .passenger-medal-symbol {
    filter: grayscale(1);
    opacity: .55;
}

@media (max-width: 600px) {
    .profile-medals {
        grid-template-columns: 1fr;
    }

    .profile-medal {
        padding: 10px;
    }

    .profile-medal-image {
        width: 62px;
        height: 62px;
        flex-basis: 62px;
    }
}

@media (max-width: 560px) {
    .profile-page {
        margin-top: 20px;
    }

    .profile-card {
        padding: 15px;
    }

    .profile-identity {
        align-items: flex-start;
        gap: 12px;
    }

    .profile-avatar {
        width: 82px;
        height: 82px;
        flex-basis: 82px;
        font-size: 32px;
    }

    .profile-identity h2 {
        font-size: 16px;
    }

    .profile-fields {
        grid-template-columns: 1fr 1fr;
    }

    .profile-field {
        padding: 10px;
    }

    .profile-field strong {
        font-size: 11px;
    }
}
</style>
</head>

<body data-app-auth="1" data-app-roles="<?= profile_e(implode(',', $roles)) ?>">

<main class="profile-page">

    <header class="profile-heading">
        <h1>پروفایل من</h1>
        <p>مشخصات حساب و عکس پروفایلت را در این بخش مشاهده کن.</p>
    </header>

    <section class="profile-card profile-identity">
        <div class="profile-avatar">
            <?php if ($avatar !== ''): ?>
                <img
                    src="<?= profile_e($avatar) ?>"
                    alt="عکس پروفایل <?= profile_e($fullName) ?>"
                >
            <?php else: ?>
                <?= profile_e(mb_substr($fullName !== '' ? $fullName : 'کاربر', 0, 1, 'UTF-8')) ?>
            <?php endif; ?>
        </div>

        <div>
            <h2><?= profile_e($fullName !== '' ? $fullName : 'کاربر پرچم سرخ') ?></h2>

            <p>
                <?= profile_e($statusLabels[(string) $user['account_status']] ?? 'وضعیت نامشخص') ?>
            </p>

            <div class="profile-actions">
                <a class="profile-button" href="/profile/avatar.php">
                    مشاهده و تغییر عکس
                </a>

                <a class="profile-button secondary" href="/index.php">
                    بازگشت به خانه
                </a>
            </div>
        </div>
    </section>

    <section class="profile-card">
        <h2 class="profile-section-title">آدرس خانه</h2>

        <p class="profile-empty">
            آدرس خانه را یک‌بار ذخیره کن تا هنگام ثبت درخواست، محل خانه روی نقشه به‌صورت پیش‌فرض انتخاب شود.
            این نشانی عمومی نیست.
        </p>

        <div class="profile-actions">
            <a class="profile-button" href="/profile/home-address.php">
                ثبت یا ویرایش آدرس خانه
            </a>
        </div>
    </section>

    <section class="profile-card">
        <h2 class="profile-section-title">مشخصات حساب</h2>

        <div class="profile-fields">
            <div class="profile-field">
                <small>نام و نام خانوادگی</small>
                <strong>
                    <?= profile_e($fullName !== '' ? $fullName : 'ثبت نشده') ?>
                </strong>
            </div>

            <div class="profile-field">
                <small>شماره موبایل</small>
                <strong><?= profile_e((string) $user['mobile']) ?></strong>
            </div>

            <div class="profile-field">
                <small>کد ملی</small>
                <strong><?= profile_e((string) $user['national_code']) ?></strong>
            </div>

            <div class="profile-field">
                <small>وضعیت حساب</small>
                <strong>
                    <?= profile_e($statusLabels[(string) $user['account_status']] ?? 'نامشخص') ?>
                </strong>
            </div>
        </div>
    </section>

    <?php if (in_array('helper', $roles, true)): ?>

    <section class="profile-card">
        <h2 class="profile-section-title">فعالیت‌های من</h2>

        <div class="profile-fields">
            <div class="profile-field">
                <small>مجموع درآمد ثبت‌شده</small>
                <strong><?= number_format($activity['income']) ?> تومان</strong>
            </div>

            <div class="profile-field">
                <small>تعداد همراهی‌های موفق</small>
                <strong><?= number_format($activity['trips']) ?> سفر</strong>
            </div>
        </div>

        <p class="profile-empty">
            مبلغ درآمد بر اساس مبالغ داوطلبانه‌ای است که همراه‌جویان پس از هر همراهی ثبت کرده‌اند.
        </p>
    </section>

    <section class="profile-card">
        <h2 class="profile-section-title">مدال‌های همراه‌یار</h2>

        <p class="profile-empty">
            هر ۳۰ تأیید برای یک مدال، یک ستاره و هر ۳۰ تأیید بعدی یک ستاره دیگر به همراه‌یار اضافه می‌کند.
            حداکثر هر مدال پنج ستاره دارد.
        </p>

        <div class="profile-medals">
            <?php foreach ($medalDefinitions as $key => $medal): ?>
                <?php
                $count = (int) $medalCounts[$key];
                $stars = min(5, intdiv($count, 30));
                $remaining = $stars >= 5 ? 0 : 30 - ($count % 30);
                ?>

                <article class="profile-medal <?= $stars > 0 ? 'is-earned' : 'is-locked' ?>">
                    <img
                        class="profile-medal-image"
                        src="/assets/images/medals/<?= profile_e($key) ?>_<?= $stars > 0 ? 'on' : 'off' ?>.png"
                        alt="<?= profile_e($medal['title']) ?>"
                        loading="lazy"
                    >

                    <div class="profile-medal-info">
                        <strong><?= profile_e($medal['title']) ?></strong>

                        <span
                            class="profile-medal-stars"
                            aria-label="<?= $stars ?> از ۵ ستاره"
                        ><?= str_repeat('★', $stars) ?><?= str_repeat('☆', 5 - $stars) ?></span>

                        <small>
                            <?= $stars >= 5
                                ? 'مدال کامل با ۵ ستاره'
                                : number_format($remaining) . ' تأیید دیگر تا ستاره بعدی'
                            ?>
                        </small>

                        <div class="profile-medal-progress">
                            <i style="width:<?= $stars >= 5 ? 100 : ($count % 30) / 30 * 100 ?>%"></i>
                        </div>
                    </div>

                    <span class="profile-medal-count">
                        <?= number_format($count) ?> تأیید
                    </span>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <?php endif; ?>

    <?php if (in_array('seeker', $roles, true)): ?>

    <section class="profile-card passenger-medal-card">
        <h2 class="profile-section-title">مدال‌های همراه‌جو</h2>

        <p class="profile-empty">
            همراه‌یاران پس از پایان همراهی می‌توانند ویژگی‌های مثبت تو را تأیید کنند.
            هر ۳۰ تأیید یک ستاره و حداکثر ۵ ستاره برای هر مدال.
        </p>

        <div class="profile-medals">
            <?php foreach ($passengerMedalDefinitions as $key => $medal): ?>
                <?php
                $count = (int) $passengerMedalCounts[$key];
                $stars = min(5, intdiv($count, 30));
                $remaining = $stars >= 5 ? 0 : 30 - ($count % 30);
                ?>

                <article class="profile-medal passenger-medal <?= $stars > 0 ? 'is-earned' : 'is-locked' ?>">
                    <span class="profile-medal-image passenger-medal-symbol" aria-hidden="true">
                        <?= profile_e($medal['icon']) ?>
                    </span>

                    <div class="profile-medal-info">
                        <strong><?= profile_e($medal['title']) ?></strong>

                        <span
                            class="profile-medal-stars"
                            aria-label="<?= $stars ?> از ۵ ستاره"
                        ><?= str_repeat('★', $stars) ?><?= str_repeat('☆', 5 - $stars) ?></span>

                        <small>
                            <?= $stars >= 5
                                ? 'مدال کامل با ۵ ستاره'
                                : number_format($remaining) . ' تأیید دیگر تا ستاره بعدی'
                            ?>
                        </small>

                        <div class="profile-medal-progress">
                            <i style="width:<?= $stars >= 5 ? 100 : ($count % 30) / 30 * 100 ?>%"></i>
                        </div>
                    </div>

                    <span class="profile-medal-count">
                        <?= number_format($count) ?> تأیید
                    </span>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <?php endif; ?>

    <section class="profile-card">
        <h2 class="profile-section-title">دسترسی‌های من</h2>

        <div class="profile-tags">
            <?php foreach ($roles as $role): ?>
                <span class="profile-tag">
                    <?= profile_e($roleLabels[$role] ?? $role) ?>
                </span>
            <?php endforeach; ?>

            <?php if ($roles === []): ?>
                <span class="profile-empty">
                    نقشی برای این حساب ثبت نشده است.
                </span>
            <?php endif; ?>
        </div>
    </section>

    <?php if (in_array('helper', $roles, true)): ?>

    <section class="profile-card">
        <h2 class="profile-section-title">مشخصات خودروهای من</h2>

        <?php if ($vehicles === []): ?>

            <p class="profile-empty">
                هنوز خودروی تأییدشده‌ای برای این حساب ثبت نشده است.
            </p>

        <?php else: ?>

            <?php foreach ($vehicles as $vehicle): ?>

                <article class="profile-vehicle">
                    <strong>
                        <?= profile_e(trim((string) $vehicle['manufacturer'] . ' ' . (string) $vehicle['model'])) ?>
                    </strong>

                    <p>
                        رنگ:
                        <?= profile_e((string) $vehicle['color']) ?>

                        <?= !empty($vehicle['model_year'])
                            ? ' · سال ساخت: ' . (int) $vehicle['model_year']
                            : ''
                        ?>
                    </p>

                    <p>
                        پلاک:
                        <?= profile_e(
                            (string) $vehicle['plate_part_1'] . ' ' .
                            (string) $vehicle['plate_part_2'] . ' ' .
                            (string) $vehicle['plate_part_3'] . ' ایران ' .
                            (string) $vehicle['plate_region']
                        ) ?>
                    </p>

                    <p>
                        ظرفیت:
                        <?= (int) $vehicle['seat_capacity'] ?> نفر
                    </p>
                </article>

            <?php endforeach; ?>

        <?php endif; ?>

        <div class="profile-actions" style="margin-top:13px">
            <a class="profile-button secondary" href="/profile/vehicle.php?panel=helper">
                مدیریت خودروها
            </a>
        </div>
    </section>

    <?php endif; ?>

</main>

<script src="/assets/js/app-shell.js?v=20261202-medal-images-r1" defer></script>

</body>
</html>