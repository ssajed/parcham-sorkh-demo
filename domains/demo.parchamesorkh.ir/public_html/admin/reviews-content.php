<section class="admin-page reviews-page">
    <div class="page-heading">
        <div>
            <span class="eyebrow">بررسی و تأیید</span>
            <h1>بررسی حساب‌ها و خودروها</h1>
            <p>درخواست‌های ثبت‌شده را بررسی و نتیجه را در سامانه ثبت کنید.</p>
        </div>
        <span class="page-state"><i></i> نیازمند اقدام مدیر</span>
    </div>

    <?php if (is_array($flash) && isset($flash['message'])): ?>
        <div class="admin-alert <?= ($flash['type'] ?? '') === 'success' ? 'is-success' : 'is-error' ?>" role="status">
            <?= admin_e((string) $flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="review-summary-grid">
        <article class="review-summary-card">
            <span class="review-summary-icon">♙</span>
            <div><span>حساب‌های در انتظار</span><strong><?= count($users) ?></strong></div>
        </article>
        <article class="review-summary-card">
            <span class="review-summary-icon is-car">▣</span>
            <div><span>خودروهای در انتظار</span><strong><?= count($drivers) ?></strong></div>
        </article>
    </div>

    <section class="admin-panel-section">
        <div class="section-title-row">
            <div><span class="panel-kicker">ثبت‌نام کاربران</span><h2>حساب‌های در انتظار بررسی</h2></div>
            <span class="count-pill"><?= count($users) ?> مورد</span>
        </div>
        <?php if ($users === []): ?>
            <div class="admin-empty-state"><span>✓</span><strong>درخواستی برای بررسی وجود ندارد</strong><p>در حال حاضر همه حساب‌های ثبت‌شده تعیین تکلیف شده‌اند.</p></div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-data-table">
                    <thead><tr><th>نام و نام خانوادگی</th><th>شماره همراه</th><th>تاریخ ثبت</th><th>یادداشت مدیر</th><th>عملیات</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td data-label="نام"><strong><?= admin_e((string) $user['first_name'] . ' ' . (string) $user['last_name']) ?></strong></td>
                            <td data-label="شماره همراه" dir="ltr" class="number-cell"><?= admin_e((string) $user['mobile']) ?></td>
                            <td data-label="تاریخ ثبت"><?= admin_e((string) $user['created_at']) ?></td>
                            <td data-label="یادداشت"><input class="admin-input" form="user-review-<?= (int) $user['id'] ?>" name="note" maxlength="500" placeholder="اختیاری"></td>
                            <td data-label="عملیات">
                                <form id="user-review-<?= (int) $user['id'] ?>" class="admin-action-form" method="post" action="/admin/review-action.php">
                                    <input type="hidden" name="_token" value="<?= admin_e($csrf) ?>">
                                    <input type="hidden" name="kind" value="user">
                                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                    <button class="admin-button is-primary" name="decision" value="approve">تأیید حساب</button>
                                    <button class="admin-button is-danger is-outline" name="decision" value="reject">رد</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-panel-section">
        <div class="section-title-row">
            <div><span class="panel-kicker">احراز همراه‌یار</span><h2>خودروهای در انتظار بررسی</h2></div>
            <span class="count-pill"><?= count($drivers) ?> مورد</span>
        </div>
        <div class="review-note">مدارک هویتی و خودرو خارج از سایت و از طریق بله بررسی می‌شوند؛ اطلاعات مدارک در این صفحه بارگذاری یا ذخیره نمی‌شود.</div>
        <?php if ($drivers === []): ?>
            <div class="admin-empty-state"><span>✓</span><strong>خودرویی در صف بررسی نیست</strong><p>درخواست جدیدی برای تأیید خودرو ثبت نشده است.</p></div>
        <?php else: ?>
            <div class="review-card-list">
                <?php foreach ($drivers as $driver): ?>
                    <article class="review-driver-card">
                        <div class="review-driver-main">
                            <div class="review-driver-heading">
                                <div><span class="panel-kicker">درخواست شماره <?= (int) $driver['id'] ?></span><h3><?= admin_e((string) $driver['first_name'] . ' ' . (string) $driver['last_name']) ?></h3></div>
                                <span class="status-pill is-pending">در انتظار بررسی</span>
                            </div>
                            <div class="review-driver-details">
                                <span><small>شماره همراه</small><b dir="ltr"><?= admin_e((string) $driver['mobile']) ?></b></span>
                                <span><small>خودرو</small><b><?= admin_e(trim((string) $driver['manufacturer'] . ' ' . (string) $driver['model'] . ' ' . (string) $driver['color'])) ?></b></span>
                                <span><small>ظرفیت صندلی</small><b><?= (int) $driver['seat_capacity'] ?> نفر</b></span>
                                <span><small>پلاک</small><b><?= admin_e(implode(' - ', array_map('strval', [$driver['plate_part_1'], $driver['plate_part_2'], $driver['plate_part_3'], $driver['plate_region']]))) ?></b></span>
                            </div>
                        </div>
                        <form class="review-driver-actions" method="post" action="/admin/review-action.php">
                            <input type="hidden" name="_token" value="<?= admin_e($csrf) ?>">
                            <input type="hidden" name="kind" value="driver">
                            <input type="hidden" name="id" value="<?= (int) $driver['id'] ?>">
                            <input class="admin-input" name="note" maxlength="500" placeholder="یادداشت بررسی (اختیاری)">
                            <div class="admin-action-form">
                                <button class="admin-button is-primary" name="decision" value="approve">تأیید خودرو</button>
                                <button class="admin-button is-danger is-outline" name="decision" value="reject">رد خودرو</button>
                            </div>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</section>
