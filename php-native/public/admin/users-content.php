<section class="admin-page users-page">
    <div class="page-heading">
        <div>
            <span class="eyebrow">مدیریت اعضا</span>
            <h1>مدیریت کاربران</h1>
            <p>برای هر کاربر از آیکون‌های ویرایش، حذف یا مسدودسازی استفاده کن.</p>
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
                    <thead><tr><th>کاربر</th><th>نقش کاربر</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $user): ?>
                        <?php $isBlocked = !empty($user['blocked_at']) && (empty($user['blocked_until']) || strtotime((string) $user['blocked_until']) > time()); ?>
                        <tr>
                            <td data-label="کاربر">
                                <div class="user-list-row">
                                    <div class="user-list-identity">
                                    <?php if (!empty($user['avatar_path'])): ?><img src="<?= admin_e((string) $user['avatar_path']) ?>" alt=""><?php else: ?><span class="user-list-avatar-placeholder">?</span><?php endif; ?>
                                    <span><strong><?= admin_e((string) $user['first_name'] . ' ' . (string) $user['last_name']) ?></strong><small class="table-subline" dir="ltr"><?= admin_e((string) $user['mobile']) ?></small></span>
                                </div>
                                    <div class="user-icon-actions">
                                    <a class="user-icon-action is-edit" href="/admin/user-edit.php?id=<?= (int) $user['id'] ?>" title="ویرایش" aria-label="ویرایش کاربر"><span aria-hidden="true">✎</span></a>
                                    <?php if ((int) $user['id'] !== (int) Auth::id()): ?>
                                        <form method="post" action="/admin/review-action.php" onsubmit="return confirm('حذف دائمی فقط در صورت نداشتن سوابق وابسته انجام می‌شود. ادامه می‌دهی؟');">
                                            <input type="hidden" name="_token" value="<?= admin_e($csrf) ?>">
                                            <input type="hidden" name="kind" value="delete_user">
                                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                            <button class="user-icon-action is-delete" type="submit" title="حذف" aria-label="حذف کاربر"><span aria-hidden="true">🗑</span></button>
                                        </form>
                                        <button class="user-icon-action is-block <?= $isBlocked ? 'is-currently-blocked' : '' ?>" type="button"
                                            data-user-id="<?= (int) $user['id'] ?>"
                                            data-user-name="<?= admin_e((string) $user['first_name'] . ' ' . (string) $user['last_name']) ?>"
                                            data-blocked="<?= $isBlocked ? '1' : '0' ?>"
                                            data-block-reason="<?= admin_e((string) ($user['blocked_reason'] ?? '')) ?>"
                                            data-block-until="<?= admin_e((string) ($user['blocked_until'] ?? '')) ?>"
                                            title="<?= $isBlocked ? 'مدیریت مسدودی / رفع مسدودی' : 'مسدودسازی' ?>"
                                            aria-label="<?= $isBlocked ? 'مدیریت مسدودی کاربر' : 'مسدودسازی کاربر' ?>"><span aria-hidden="true">⛔</span></button>
                                    <?php else: ?>
                                        <span class="user-icon-action is-disabled" title="حذف حساب مدیر واردشده مجاز نیست" aria-hidden="true">🗑</span>
                                        <span class="user-icon-action is-disabled" title="مسدودسازی حساب مدیر واردشده مجاز نیست" aria-hidden="true">⛔</span>
                                    <?php endif; ?>
                                </div>
                                </div>
                            </td>
                            <td data-label="نقش کاربر">
                                <span class="user-role-list"><?= admin_e((string) ($user['roles'] ?? '')) ?: 'بدون نقش' ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</section>

<dialog class="user-block-dialog" id="user-block-dialog" aria-labelledby="user-block-title">
    <form method="post" action="/admin/review-action.php" id="user-block-form">
        <input type="hidden" name="_token" value="<?= admin_e($csrf) ?>">
        <input type="hidden" name="kind" value="block">
        <input type="hidden" name="id" id="block-user-id">
        <input type="hidden" name="decision" id="block-decision" value="block">
        <div class="user-block-dialog-heading">
            <div><span class="panel-kicker">مدیریت دسترسی</span><h2 id="user-block-title">مسدودسازی کاربر</h2><p id="block-user-name"></p></div>
            <button type="button" class="user-dialog-close" data-close-block-dialog aria-label="بستن">×</button>
        </div>
        <div id="block-create-fields">
            <label class="admin-field">علت مسدودی
                <textarea class="admin-input" name="note" id="block-reason" maxlength="500" rows="3" required placeholder="علت مسدودسازی را بنویس"></textarea>
            </label>
            <label class="admin-field">مدت مسدودی
                <select class="admin-input" name="block_duration" id="block-duration">
                    <option value="permanent">دائمی</option>
                    <option value="days">تعداد روز مشخص</option>
                    <option value="date">تا تاریخ مشخص</option>
                </select>
            </label>
            <label class="admin-field" id="block-days-field" hidden>تعداد روز
                <input class="admin-input" type="number" name="block_days" id="block-days" min="1" max="3650" value="1">
            </label>
            <label class="admin-field" id="block-date-field" hidden>تاریخ پایان مسدودی
                <input class="admin-input" type="date" name="block_until_date" id="block-until-date" min="<?= date('Y-m-d') ?>">
            </label>
        </div>
        <div class="user-block-current" id="block-current-info" hidden></div>
        <div class="user-block-dialog-actions">
            <button type="button" class="admin-button is-light" data-close-block-dialog>انصراف</button>
            <button type="submit" class="admin-button is-danger" id="block-submit">ثبت مسدودی</button>
            <button type="submit" class="admin-button is-primary" id="unblock-submit" hidden>رفع مسدودی</button>
        </div>
    </form>
</dialog>
<script>
(() => {
    const dialog = document.getElementById('user-block-dialog');
    if (!dialog) return;
    const form = document.getElementById('user-block-form');
    const duration = document.getElementById('block-duration');
    const daysField = document.getElementById('block-days-field');
    const dateField = document.getElementById('block-date-field');
    const createFields = document.getElementById('block-create-fields');
    const currentInfo = document.getElementById('block-current-info');
    const submit = document.getElementById('block-submit');
    const unblock = document.getElementById('unblock-submit');
    const decision = document.getElementById('block-decision');
    const refreshDuration = () => {
        daysField.hidden = duration.value !== 'days';
        dateField.hidden = duration.value !== 'date';
    };
    duration.addEventListener('change', refreshDuration);
    document.querySelectorAll('[data-user-id][data-blocked]').forEach(button => {
        button.addEventListener('click', () => {
            const blocked = button.dataset.blocked === '1';
            form.reset();
            document.getElementById('block-user-id').value = button.dataset.userId;
            document.getElementById('block-user-name').textContent = button.dataset.userName || '';
            document.getElementById('user-block-title').textContent = blocked ? 'مدیریت مسدودی کاربر' : 'مسدودسازی کاربر';
            decision.value = 'block';
            createFields.hidden = blocked;
            currentInfo.hidden = !blocked;
            currentInfo.textContent = blocked
                ? 'علت ثبت‌شده: ' + (button.dataset.blockReason || 'ذکر نشده') + ' | پایان: ' + (button.dataset.blockUntil || 'دائمی')
                : '';
            submit.hidden = blocked;
            unblock.hidden = !blocked;
            refreshDuration();
            dialog.showModal();
        });
    });
    dialog.querySelectorAll('[data-close-block-dialog]').forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    unblock.addEventListener('click', () => { decision.value = 'unblock'; });
    form.addEventListener('submit', event => {
        if (decision.value === 'block' && !document.getElementById('block-reason').value.trim()) {
            event.preventDefault();
            document.getElementById('block-reason').focus();
        }
    });
})();
</script>
