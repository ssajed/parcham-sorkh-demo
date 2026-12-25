<section class="admin-page user-edit-page">
    <div class="page-heading">
        <div><span class="eyebrow">مدیریت اعضا / ویرایش</span><h1>ویرایش کامل کاربر</h1><p>اطلاعات هویتی، تصویر پروفایل، وضعیت حساب، نقش‌ها و مشخصات خودرو را مدیریت کن.</p></div>
        <a class="admin-button is-light" href="/admin/users.php">بازگشت به فهرست کاربران</a>
    </div>
    <?php if ($error !== ''): ?><div class="admin-alert is-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>
    <form method="post" action="/admin/user-edit.php?id=<?= (int) $user['id'] ?>" enctype="multipart/form-data" class="admin-panel-section user-edit-form">
        <input type="hidden" name="_token" value="<?= admin_e($csrf) ?>">
        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
        <section class="user-edit-section">
            <div class="section-title-row"><div><span class="panel-kicker">پروفایل</span><h2>اطلاعات شخصی و تصویر</h2></div></div>
            <div class="user-avatar-editor">
                <?php if (!empty($user['avatar_path'])): ?><img src="<?= admin_e((string) $user['avatar_path']) ?>" alt="تصویر پروفایل کاربر"><?php else: ?><span class="user-avatar-placeholder">?</span><?php endif; ?>
                <label class="admin-field"><span>تصویر پروفایل جدید (JPG، PNG یا WEBP؛ حداکثر ۳ مگابایت)</span><input class="admin-input" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label>
            </div>
            <div class="user-edit-grid">
                <label class="admin-field"><span>نام</span><input class="admin-input" name="first_name" maxlength="80" required value="<?= admin_e((string) $user['first_name']) ?>"></label>
                <label class="admin-field"><span>نام خانوادگی</span><input class="admin-input" name="last_name" maxlength="100" required value="<?= admin_e((string) $user['last_name']) ?>"></label>
                <label class="admin-field"><span>شماره موبایل</span><input class="admin-input" name="mobile" inputmode="tel" dir="ltr" maxlength="20" required value="<?= admin_e((string) $user['mobile']) ?>"></label>
                <label class="admin-field"><span>کد ملی</span><input class="admin-input" name="national_code" inputmode="numeric" dir="ltr" maxlength="10" required value="<?= admin_e((string) $user['national_code']) ?>"></label>
                <label class="admin-field"><span>وضعیت حساب</span><select class="admin-input" name="account_status"><option value="pending" <?= $user['account_status'] === 'pending' ? 'selected' : '' ?>>در انتظار بررسی</option><option value="approved" <?= $user['account_status'] === 'approved' ? 'selected' : '' ?>>تأیید شده</option><option value="rejected" <?= $user['account_status'] === 'rejected' ? 'selected' : '' ?>>رد شده</option></select></label>
                <label class="admin-field"><span>رمز عبور جدید (اختیاری)</span><input class="admin-input" type="password" name="new_password" minlength="10" maxlength="72" autocomplete="new-password" placeholder="برای حفظ رمز فعلی خالی بگذار"></label>
            </div>
        </section>
        <section class="user-edit-section">
            <div class="section-title-row"><div><span class="panel-kicker">دسترسی‌ها</span><h2>نقش‌های کاربر</h2><p>می‌توانی یک، دو یا هر سه نقش را هم‌زمان فعال کنی.</p></div></div>
            <fieldset class="user-role-options user-edit-role-options">
                <label><input type="checkbox" name="roles[]" value="seeker" <?= in_array('seeker', $selectedRoles, true) ? 'checked' : '' ?>> همراه‌جو (مسافر)</label>
                <label><input type="checkbox" name="roles[]" value="helper" <?= in_array('helper', $selectedRoles, true) ? 'checked' : '' ?>> همراه‌یار (راننده)</label>
                <label><input type="checkbox" name="roles[]" value="admin" <?= in_array('admin', $selectedRoles, true) ? 'checked' : '' ?>> مدیر سامانه</label>
            </fieldset>
            <?php if ((int) $user['id'] === (int) Auth::id()): ?><p class="self-account-note">برای جلوگیری از قطع دسترسی، نقش‌های حساب مدیر واردشده قابل تغییر نیستند.</p><?php endif; ?>
        </section>
        <section class="user-edit-section">
            <div class="section-title-row"><div><span class="panel-kicker">اطلاعات همراه‌یار</span><h2>مشخصات خودرو</h2><p>در صورت نداشتن خودرو، این بخش را خالی بگذار.</p></div></div>
            <input type="hidden" name="vehicle_id" value="<?= (int) ($vehicle['id'] ?? 0) ?>">
            <div class="user-edit-grid">
                <label class="admin-field"><span>نوع وسیله</span><select class="admin-input" name="vehicle_type"><option value="car" <?= ($vehicle['vehicle_type'] ?? 'car') === 'car' ? 'selected' : '' ?>>خودرو</option><option value="motorcycle" <?= ($vehicle['vehicle_type'] ?? '') === 'motorcycle' ? 'selected' : '' ?>>موتورسیکلت</option></select></label>
                <label class="admin-field"><span>سازنده</span><input class="admin-input" name="manufacturer" maxlength="80" value="<?= admin_e((string) ($vehicle['manufacturer'] ?? '')) ?>"></label>
                <label class="admin-field"><span>مدل</span><input class="admin-input" name="model" maxlength="100" value="<?= admin_e((string) ($vehicle['model'] ?? '')) ?>"></label>
                <label class="admin-field"><span>سال ساخت</span><input class="admin-input" name="model_year" inputmode="numeric" maxlength="4" value="<?= admin_e((string) ($vehicle['model_year'] ?? '')) ?>"></label>
                <label class="admin-field"><span>رنگ</span><input class="admin-input" name="color" maxlength="50" value="<?= admin_e((string) ($vehicle['color'] ?? '')) ?>"></label>
                <label class="admin-field"><span>بخش اول پلاک</span><input class="admin-input" name="plate_part_1" maxlength="8" value="<?= admin_e((string) ($vehicle['plate_part_1'] ?? '')) ?>"></label>
                <label class="admin-field"><span>بخش دوم پلاک</span><input class="admin-input" name="plate_part_2" maxlength="4" value="<?= admin_e((string) ($vehicle['plate_part_2'] ?? '')) ?>"></label>
                <label class="admin-field"><span>بخش سوم پلاک</span><input class="admin-input" name="plate_part_3" maxlength="5" value="<?= admin_e((string) ($vehicle['plate_part_3'] ?? '')) ?>"></label>
                <label class="admin-field"><span>کد ایران</span><input class="admin-input" name="plate_region" maxlength="4" value="<?= admin_e((string) ($vehicle['plate_region'] ?? '')) ?>"></label>
                <label class="admin-field"><span>ظرفیت صندلی (۱ تا ۴)</span><select class="admin-input" name="seat_capacity"><?php for ($seat = 1; $seat <= 4; $seat++): ?><option value="<?= $seat ?>" <?= (int) ($vehicle['seat_capacity'] ?? 0) === $seat ? 'selected' : '' ?>><?= $seat ?> نفر</option><?php endfor; ?></select></label>
            </div>
        </section>
        <div class="user-edit-actions"><button class="admin-button is-primary" type="submit">ذخیره همه تغییرات</button><a class="admin-button is-light" href="/admin/users.php">انصراف</a></div>
    </form>
</section>