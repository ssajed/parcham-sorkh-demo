<section class="admin-page users-page">
    <div class="page-heading">
        <div>
            <span class="eyebrow">مدیریت اعضا</span>
            <h1>مدیریت کاربران و دسترسی‌ها</h1>
            <p>نقش هر حساب را تغییر بده؛ کاربر می‌تواند همراه‌جو، همراه‌یار یا مدیر باشد.</p>
        </div>
        <span class="page-state"><i></i> حداکثر ۳۰۰ کاربر اخیر</span>
    </div>
    <section class="admin-panel-section users-toolbar-panel">
        <form class="users-search-form" method="get" action="/admin/users.php">
            <label for="user-search">جست‌وجوی کاربر</label>
            <div class="users-search-controls">
                <input id="user-search" class="admin-input" type="search" name="q" value="<?= admin_e($search) ?>" maxlength="100" placeholder="نام، نام خانوادگی یا شماره همراه">
                <button class="admin-button is-primary" type="submit">جست‌وجو</button>
                <?php if ($search !== ''): ?><a class="admin-button is-light" href="/admin/users.php">پاک‌کردن</a><?php endif; ?>
            </div>
        </form>
        <div class="users-result-count"><strong><?= count($rows) ?></strong><span>کاربر پیدا شد</span></div>
    </section>
    <?php if (is_array($flash ?? null) && isset($flash['message'])): ?>
        <div class="admin-alert <?= ($flash['type'] ?? '') === 'success' ? 'is-success' : 'is-error' ?>" role="status"><?= admin_e((string) $flash['message']) ?></div>
    <?php endif; ?>
    <section class="admin-panel-section">
        <div class="section-title-row">
            <div><span class="panel-kicker">فهرست اعضا</span><h2>حساب‌های سامانه</h2></div>
            <span class="count-pill"><?= count($rows) ?> مورد</span>
        </div>
        <?php if ($rows === []): ?>
            <div class="admin-empty-state"><span>⌕</span><strong>کاربری پیدا نشد</strong><p>عبارت جست‌وجو را تغییر بده یا جست‌وجو را پاک کن.</p></div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-data-table users-data-table">
                    <thead><tr><th>کاربر</th><th>شماره همراه</th><th>نقش‌های فعلی</th><th>وضعیت حساب</th><th>وضعیت دسترسی</th><th>تغییر دسترسی و عملیات</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $user): ?>
                        <?php $userRoles = explode(',', (string) ($user['role_keys'] ?? '')); ?>
                        <tr>
                            <td data-label="کاربر"><strong><?= admin_e((string) $user['first_name'] . ' ' . (string) $user['last_name']) ?></strong><small class="table-subline">شناسه: <?= (int) $user['id'] ?></small></td>
                            <td data-label="شماره همراه" dir="ltr" class="number-cell"><?= admin_e((string) $user['mobile']) ?></td>
                            <td data-label="نقش‌های فعلی"><?= admin_e((string) ($user['roles'] ?: 'بدون نقش')) ?></td>
                            <td data-label="وضعیت حساب"><span class="status-pill <?= $user['account_status'] === 'approved' ? 'is-approved' : ($user['account_status'] === 'pending' ? 'is-pending' : 'is-rejected') ?>"><?= admin_e(match ((string) $user['account_status']) { 'approved' => 'تأیید شده', 'pending' => 'در انتظار بررسی', 'rejected' => 'رد شده', default => 'نامشخص' }) ?></span></td>
                            <td data-label="دسترسی">
                                <?php if ($user['blocked_at']): ?>
                                    <span class="status-pill is-blocked">مسدود</span>
                                    <?php if (!empty($user['blocked_reason'])): ?><small class="table-subline"><?= admin_e((string) $user['blocked_reason']) ?></small><?php endif; ?>
                                <?php else: ?>
                                    <span class="status-pill is-approved">فعال</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="تغییر دسترسی و عملیات">
                                <?php if ((int) $user['id'] === (int) Auth::id()): ?>
                                    <span class="self-account-note">برای جلوگیری از قطع دسترسی، نقش حساب مدیر واردشده از این صفحه قابل تغییر نیست.</span>
                                <?php else: ?>
                                    <form class="user-roles-form" method="post" action="/admin/review-action.php">
                                        <input type="hidden" name="_token" value="<?= admin_e($csrf) ?>">
                                        <input type="hidden" name="kind" value="roles">
                                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                        <fieldset class="user-role-options">
                                            <legend>نقش‌های کاربر</legend>
                                            <label><input type="checkbox" name="roles[]" value="seeker" <?= in_array('seeker', $userRoles, true) ? 'checked' : '' ?>> همراه‌جو (مسافر)</label>
                                            <label><input type="checkbox" name="roles[]" value="helper" <?= in_array('helper', $userRoles, true) ? 'checked' : '' ?>> همراه‌یار (راننده)</label>
                                            <label><input type="checkbox" name="roles[]" value="admin" <?= in_array('admin', $userRoles, true) ? 'checked' : '' ?>> مدیر سامانه</label>
                                        </fieldset>
                                        <button class="admin-button is-primary" type="submit">ذخیره تغییر دسترسی</button>
                                    </form>
                                    <form class="user-access-form" method="post" action="/admin/review-action.php">
                                        <input type="hidden" name="_token" value="<?= admin_e($csrf) ?>">
                                        <input type="hidden" name="kind" value="block">
                                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                        <input class="admin-input" name="note" maxlength="500" placeholder="علت مسدودی (اختیاری)" <?= $user['blocked_at'] ? 'disabled' : '' ?>>
                                        <button class="admin-button <?= $user['blocked_at'] ? 'is-primary' : 'is-danger is-outline' ?>" name="decision" value="<?= $user['blocked_at'] ? 'unblock' : 'block' ?>">
                                            <?= $user['blocked_at'] ? 'رفع مسدودی' : 'مسدود کردن' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</section>