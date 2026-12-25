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
                $stmt = $pdo->prepare('UPDATE users SET blocked_at = NOW(), blocked_reason = ?, blocked_by = ?, updated_at = NOW() WHERE id = ?');
                $stmt->execute([$note, $admin, $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET blocked_at = NULL, blocked_reason = NULL, blocked_by = NULL, updated_at = NOW() WHERE id = ?');
                $stmt->execute([$id]);
            }
            if ($stmt->rowCount() < 1) {
                throw new DomainException('کاربر پیدا نشد یا وضعیت او تغییری نکرد.');
            }
            $target = 'user';
            $description = 'Account ' . $decision . ': ' . $note;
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
                $stmt = $pdo->prepare("SELECT id FROM driver_verifications WHERE id = ? AND status = 'pending' FOR UPDATE");
                $stmt->execute([$id]);
                if (!$stmt->fetchColumn()) {
                    throw new DomainException('درخواست بررسی خودرو پیدا نشد.');
                }
                $update = $pdo->prepare('UPDATE driver_verifications SET status = ?, reviewed_at = NOW(), reviewed_by = ?, review_note = ? WHERE id = ?');
                $update->execute([$status, $admin, $note, $id]);
                $target = 'driver_verification';
                $description = 'Driver verification ' . $status . ': ' . $note;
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

Http::redirect(in_array($kind, ['block', 'roles'], true) ? '/admin/users.php' : '/admin/reviews.php');
