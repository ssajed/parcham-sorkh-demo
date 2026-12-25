<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireRole('admin');

if (Http::method() !== 'POST') {
    http_response_code(405);
    exit;
}
if (!Csrf::verify(Http::postString('_token', 128))) {
    http_response_code(419);
    exit;
}

$kind = Http::postString('kind', 20);
$id = (int) Http::postString('id', 20);
$decision = Http::postString('decision', 20);
$note = Http::postString('note', 500);
$roles = isset($_POST['roles']) && is_array($_POST['roles'])
    ? array_values(array_unique(array_filter($_POST['roles'], 'is_string')))
    : [];
$admin = (int) Auth::id();

try {
    Database::transaction(function (PDO $pdo) use ($kind, $id, $decision, $note, $roles, $admin): void {
        if ($id < 1) {
            throw new InvalidArgumentException('شناسه معتبر نیست.');
        }

        if ($kind === 'block') {
            if (!in_array($decision, ['block', 'unblock'], true)) {
                throw new InvalidArgumentException('عملیات مسدودی معتبر نیست.');
            }
            if ($id === $admin) {
                throw new DomainException('امکان مسدود کردن حساب مدیر واردشده وجود ندارد.');
            }
            if ($decision === 'block') {
                $reason = trim($note);
                if ($reason === '') {
                    throw new InvalidArgumentException('ثبت علت مسدودی الزامی است.');
                }
                $duration = isset($_POST['block_duration']) && is_string($_POST['block_duration'])
                    ? $_POST['block_duration'] : 'permanent';
                $blockedUntil = null;
                $timezone = new DateTimeZone('Asia/Tehran');
                $now = new DateTimeImmutable('now', $timezone);
                if ($duration === 'days') {
                    $daysRaw = isset($_POST['block_days']) && is_string($_POST['block_days']) ? $_POST['block_days'] : '';
                    $days = filter_var($daysRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3650]]);
                    if ($days === false) {
                        throw new InvalidArgumentException('تعداد روز مسدودی معتبر نیست.');
                    }
                    $blockedUntil = $now->modify('+' . $days . ' days')->format('Y-m-d H:i:s');
                } elseif ($duration === 'date') {
                    $dateRaw = isset($_POST['block_until_date']) && is_string($_POST['block_until_date']) ? $_POST['block_until_date'] : '';
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateRaw, $timezone);
                    $errors = DateTimeImmutable::getLastErrors();
                    if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $dateRaw || $date->format('Y-m-d') < $now->format('Y-m-d')) {
                        throw new InvalidArgumentException('تاریخ پایان مسدودی معتبر نیست.');
                    }
                    $blockedUntil = $date->setTime(23, 59, 59)->format('Y-m-d H:i:s');
                } elseif ($duration !== 'permanent') {
                    throw new InvalidArgumentException('مدت مسدودی معتبر نیست.');
                }
                $stmt = $pdo->prepare('UPDATE users SET blocked_at = NOW(), blocked_until = ?, blocked_reason = ?, blocked_by = ?, updated_at = NOW() WHERE id = ?');
                $stmt->execute([$blockedUntil, $reason, $admin, $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET blocked_at = NULL, blocked_until = NULL, blocked_reason = NULL, blocked_by = NULL, updated_at = NOW() WHERE id = ?');
                $stmt->execute([$id]);
            }
            if ($stmt->rowCount() < 1) {
                $exists = $pdo->prepare('SELECT id FROM users WHERE id = ?');
                $exists->execute([$id]);
                if (!$exists->fetchColumn()) {
                    throw new DomainException('کاربر موردنظر پیدا نشد.');
                }
            }
            $target = 'user';
            $description = $decision === 'block'
                ? 'Account blocked: ' . $reason . '; until=' . ($blockedUntil ?? 'permanent')
                : 'Account unblocked by administrator.';
        } elseif ($kind === 'roles') {
            if ($id === $admin) {
                throw new DomainException('نقش حساب مدیر واردشده از این صفحه قابل تغییر نیست.');
            }
            $allowedRoles = ['seeker', 'helper', 'admin'];
            $roles = array_values(array_unique($roles));
            if ($roles === [] || array_diff($roles, $allowedRoles) !== []) {
                throw new InvalidArgumentException('حداقل یک نقش معتبر انتخاب کن.');
            }

            $userQuery = $pdo->prepare('SELECT id, account_status FROM users WHERE id = ? FOR UPDATE');
            $userQuery->execute([$id]);
            $targetUser = $userQuery->fetch();
            if (!$targetUser) {
                throw new DomainException('کاربر موردنظر پیدا نشد.');
            }
            if (in_array('admin', $roles, true) && $targetUser['account_status'] !== 'approved') {
                throw new DomainException('برای اعطای نقش مدیر، ابتدا باید حساب کاربر تأیید شده باشد.');
            }

            $roleQuery = $pdo->prepare(
                'SELECT id, role_key FROM roles WHERE role_key IN (' . implode(',', array_fill(0, count($roles), '?')) . ')'
            );
            $roleQuery->execute($roles);
            $roleRows = $roleQuery->fetchAll();
            if (count($roleRows) !== count($roles)) {
                throw new RuntimeException('Role definitions are incomplete.');
            }

            $currentRoleQuery = $pdo->prepare(
                'SELECT r.role_key FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? FOR UPDATE'
            );
            $currentRoleQuery->execute([$id]);
            $currentRoles = $currentRoleQuery->fetchAll(PDO::FETCH_COLUMN);

            if (in_array('admin', $currentRoles, true) && !in_array('admin', $roles, true)) {
                $adminRows = $pdo->query(
                    "SELECT ur.user_id FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE r.role_key = 'admin' FOR UPDATE"
                )->fetchAll(PDO::FETCH_COLUMN);
                if (count($adminRows) <= 1) {
                    throw new DomainException('امکان حذف آخرین مدیر سامانه وجود ندارد.');
                }
            }

            $pdo->prepare('DELETE FROM user_roles WHERE user_id = ?')->execute([$id]);
            $insertRole = $pdo->prepare('INSERT INTO user_roles (user_id, role_id, assigned_by) VALUES (?, ?, ?)');
            foreach ($roleRows as $roleRow) {
                $insertRole->execute([$id, (int) $roleRow['id'], $admin]);
            }

            $target = 'user';
            $decision = 'roles_updated';
            $description = 'User roles updated: ' . implode(',', $roles);
        } elseif ($kind === 'delete_user') {
            if ($id === $admin) {
                throw new DomainException('حذف حساب مدیر واردشده مجاز نیست.');
            }
            $lock = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            if (!$lock->fetchColumn()) {
                throw new DomainException('کاربر موردنظر پیدا نشد.');
            }
            $dependencies = [
                ['accompaniment_requests', 'requester_id'],
                ['movement_interests', 'helper_id'],
                ['accompaniment_agreements', 'requester_id'],
                ['accompaniment_agreements', 'helper_id'],
                ['accompaniment_reviews', 'reviewer_id'],
                ['accompaniment_reviews', 'reviewee_id'],
                ['driver_verifications', 'user_id'],
                ['driver_verifications', 'reviewed_by'],
                ['user_vehicles', 'user_id'],
                ['admin_audit_logs', 'admin_id'],
                ['users', 'approved_by'],
                ['users', 'blocked_by'],
                ['user_roles', 'assigned_by'],
            ];
            foreach ($dependencies as [$table, $column]) {
                $check = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = ?");
                $check->execute([$id]);
                if ((int) $check->fetchColumn() > 0) {
                    throw new DomainException('این حساب سوابق یا وابستگی ثبت‌شده دارد؛ برای حفظ سوابق، حذف دائمی آن مجاز نیست. می‌توانی حساب را مسدود کنی.');
                }
            }
            $pdo->prepare('DELETE FROM user_roles WHERE user_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM user_legal_acceptances WHERE user_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            $target = 'user';
            $decision = 'user_deleted';
            $description = 'User permanently deleted by administrator after dependency checks.';
        } elseif ($kind === 'user' || $kind === 'driver') {
            if (!in_array($decision, ['approve', 'reject'], true)) {
                throw new InvalidArgumentException('نتیجه بررسی معتبر نیست.');
            }
            $status = $decision === 'approve' ? 'approved' : 'rejected';

            if ($kind === 'user') {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND account_status = 'pending' FOR UPDATE");
                $stmt->execute([$id]);
                if (!$stmt->fetchColumn()) {
                    throw new DomainException('حساب در انتظار بررسی پیدا نشد.');
                }
                $update = $pdo->prepare("UPDATE users SET account_status = ?, approved_at = IF(? = 'approved', NOW(), NULL), approved_by = ?, updated_at = NOW() WHERE id = ?");
                $update->execute([$status, $status, $admin, $id]);
                $target = 'user';
                $description = 'Account ' . $status . ': ' . $note;
            } else {
                $stmt = $pdo->prepare("SELECT id, user_id FROM driver_verifications WHERE id = ? AND status = 'pending' FOR UPDATE");
                $stmt->execute([$id]);
                $verification = $stmt->fetch();
                if (!$verification) {
                    throw new DomainException('درخواست بررسی خودرو پیدا نشد.');
                }
                $driverUserId = (int) $verification['user_id'];
                $update = $pdo->prepare('UPDATE driver_verifications SET status = ?, reviewed_at = NOW(), reviewed_by = ?, review_note = ? WHERE id = ?');
                $update->execute([$status, $admin, $note, $id]);

                if ($status === 'approved') {
                    $roleQuery = $pdo->prepare("SELECT id FROM roles WHERE role_key = 'helper' LIMIT 1");
                    $roleQuery->execute();
                    $helperRoleId = $roleQuery->fetchColumn();
                    if (!$helperRoleId) {
                        throw new RuntimeException('Helper role definition is missing.');
                    }
                    $grantRole = $pdo->prepare('INSERT IGNORE INTO user_roles (user_id, role_id, assigned_by) VALUES (?, ?, ?)');
                    $grantRole->execute([$driverUserId, (int) $helperRoleId, $admin]);
                }

                $target = 'driver_verification';
                $description = 'Driver verification ' . $status . ': ' . $note
                    . ($status === 'approved' ? '; helper role granted to user ' . $driverUserId : '');
            }
        } else {
            throw new InvalidArgumentException('نوع عملیات نامعتبر است.');
        }

        $audit = $pdo->prepare('INSERT INTO admin_audit_logs (admin_id, action_key, target_type, target_id, description) VALUES (?, ?, ?, ?, ?)');
        $audit->execute([$admin, $decision, $target, $id, $description]);
    });

    $_SESSION['action_flash'] = ['type' => 'success', 'message' => 'عملیات با موفقیت ثبت شد.'];
} catch (Throwable $exception) {
    error_log('[Paracham] admin action: ' . $exception->getMessage());
    $_SESSION['action_flash'] = ['type' => 'error', 'message' => 'ثبت عملیات انجام نشد. لطفاً وضعیت کاربر را دوباره بررسی کنید.'];
}

Http::redirect(in_array($kind, ['block', 'roles', 'delete_user'], true) ? '/admin/users.php' : '/admin/reviews.php');
