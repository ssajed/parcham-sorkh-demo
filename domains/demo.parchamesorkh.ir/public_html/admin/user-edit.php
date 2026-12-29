<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireRole('admin');

function user_edit_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function user_edit_normalize_digits(string $value): string
{
    return strtr($value, [
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
    ]);
}

$pdo = Database::connection();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('شناسه کاربر معتبر نیست.');
}
$userQuery = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$userQuery->execute([$id]);
$user = $userQuery->fetch();
if (!$user) {
    http_response_code(404);
    exit('کاربر پیدا نشد.');
}
$roleQuery = $pdo->prepare('SELECT r.role_key FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ?');
$roleQuery->execute([$id]);
$selectedRoles = $roleQuery->fetchAll(PDO::FETCH_COLUMN);
$vehicleQuery = $pdo->prepare('SELECT * FROM user_vehicles WHERE user_id = ? ORDER BY is_active DESC, id DESC LIMIT 1');
$vehicleQuery->execute([$id]);
$vehicle = $vehicleQuery->fetch() ?: [];
$error = '';
$success = '';
$csrf = Csrf::token();

if (Http::method() === 'POST') {
    if (!Csrf::verify(Http::postString('_token', 128))) {
        http_response_code(419);
        exit('درخواست معتبر نیست.');
    }

    $firstName = Http::postString('first_name', 80);
    $lastName = Http::postString('last_name', 100);
    $mobile = MobileNumber::normalize(Http::postString('mobile', 30));
    $nationalCode = Http::postString('national_code', 20);
    $accountStatus = Http::postString('account_status', 20);
    $password = isset($_POST['new_password']) && is_string($_POST['new_password']) ? $_POST['new_password'] : '';
    $roles = isset($_POST['roles']) && is_array($_POST['roles'])
        ? array_values(array_unique(array_filter($_POST['roles'], 'is_string')))
        : [];
    $vehicleId = (int) Http::postString('vehicle_id', 20);
    $vehicleType = Http::postString('vehicle_type', 40);
    $manufacturer = Http::postString('manufacturer', 80);
    $model = Http::postString('model', 100);
    $modelYear = Http::postString('model_year', 4);
    $color = Http::postString('color', 50);
    $plate1 = user_edit_normalize_digits(Http::postString('plate_part_1', 8));
    $plate2 = strtr(trim(Http::postString('plate_part_2', 4)), ['ي' => 'ی', 'ك' => 'ک']);
    $plate3 = user_edit_normalize_digits(Http::postString('plate_part_3', 5));
    $plateRegion = user_edit_normalize_digits(Http::postString('plate_region', 4));
    $seatCapacity = (int) Http::postString('seat_capacity', 2);
    $newAvatarPath = null;
    $oldAvatarPath = (string) ($user['avatar_path'] ?? '');

    try {
        if ($firstName === '' || $lastName === '' || !MobileNumber::isValid($mobile)) {
            throw new InvalidArgumentException('نام، نام خانوادگی و شماره موبایل معتبر الزامی است.');
        }
        if (!preg_match('/^\d{10}$/', $nationalCode)) {
            throw new InvalidArgumentException('کد ملی باید دقیقاً ۱۰ رقم باشد.');
        }
        if (!in_array($accountStatus, ['pending', 'approved', 'rejected'], true)) {
            throw new InvalidArgumentException('وضعیت حساب معتبر نیست.');
        }
        $allowedRoles = ['seeker', 'helper', 'admin'];
        if ($roles === [] || array_diff($roles, $allowedRoles) !== []) {
            throw new InvalidArgumentException('حداقل یک نقش معتبر انتخاب کن.');
        }
        if ($password !== '' && (strlen($password) < 10 || strlen($password) > 72)) {
            throw new InvalidArgumentException('رمز جدید باید بین ۱۰ تا ۷۲ کاراکتر باشد.');
        }
        $hasExistingVehicle = !empty($vehicle['id']);
        $submittedVehicle = [
            'vehicle_type' => $vehicleType,
            'manufacturer' => $manufacturer,
            'model' => $model,
            'model_year' => $modelYear,
            'color' => $color,
            'plate_part_1' => $plate1,
            'plate_part_2' => $plate2,
            'plate_part_3' => $plate3,
            'plate_region' => $plateRegion,
            'seat_capacity' => $seatCapacity,
        ];
        $storedVehicle = [
            'vehicle_type' => (string) ($vehicle['vehicle_type'] ?? 'car'),
            'manufacturer' => (string) ($vehicle['manufacturer'] ?? ''),
            'model' => (string) ($vehicle['model'] ?? ''),
            'model_year' => (string) ($vehicle['model_year'] ?? ''),
            'color' => (string) ($vehicle['color'] ?? ''),
            'plate_part_1' => (string) ($vehicle['plate_part_1'] ?? ''),
            'plate_part_2' => (string) ($vehicle['plate_part_2'] ?? ''),
            'plate_part_3' => (string) ($vehicle['plate_part_3'] ?? ''),
            'plate_region' => (string) ($vehicle['plate_region'] ?? ''),
            'seat_capacity' => (int) ($vehicle['seat_capacity'] ?? 0),
        ];
        $vehicleChanged = $hasExistingVehicle
            ? $submittedVehicle !== $storedVehicle
            : ($manufacturer !== '' || $model !== '' || $modelYear !== '' || $color !== ''
                || $plate1 !== '' || $plate2 !== '' || $plate3 !== '' || $plateRegion !== '');

        if ($vehicleChanged && ($manufacturer === '' || $model === '' || $color === ''
                || !preg_match('/^\d{2}$/', $plate1)
                || !preg_match('/^(?:الف|[ابپتثجددزژسشصطعفقکگلمنوهی])$/u', $plate2)
                || !preg_match('/^\d{3}$/', $plate3)
                || !preg_match('/^\d{2}$/', $plateRegion) || $seatCapacity < 1 || $seatCapacity > 4
                || !in_array($vehicleType, ['car', 'motorcycle'], true))){
            throw new InvalidArgumentException('مشخصات خودرو یا پلاک کامل و معتبر نیست.');
        }
        if (in_array('helper', $roles, true) && !$hasExistingVehicle && !$vehicleChanged) {
            throw new InvalidArgumentException('برای فعال‌سازی نقش همراه‌یار، ابتدا مشخصات کامل خودرو و پلاک را ثبت کن.');
        }

        if (isset($_FILES['avatar']) && is_array($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK || (int) $_FILES['avatar']['size'] > 3 * 1024 * 1024) {
                throw new InvalidArgumentException('تصویر باید حداکثر ۳ مگابایت باشد.');
            }
            $tmp = (string) $_FILES['avatar']['tmp_name'];
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!is_string($mime) || !isset($extensions[$mime]) || @getimagesize($tmp) === false) {
                throw new InvalidArgumentException('فقط تصویر معتبر JPG، PNG یا WEBP پذیرفته می‌شود.');
            }
            $uploadDir = dirname(__DIR__) . '/uploads/avatars';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                throw new RuntimeException('ساخت مسیر ذخیره تصویر ممکن نشد.');
            }
            $fileName = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
            if (!move_uploaded_file($tmp, $uploadDir . '/' . $fileName)) {
                throw new RuntimeException('ذخیره تصویر انجام نشد.');
            }
            $newAvatarPath = '/uploads/avatars/' . $fileName;
        }

        Database::transaction(function (PDO $db) use (
            $id, $firstName, $lastName, $mobile, $nationalCode, $accountStatus, $password,
            $roles, $newAvatarPath, $vehicleId, $vehicleType, $manufacturer, $model, $modelYear,
            $color, $plate1, $plate2, $plate3, $plateRegion, $seatCapacity, $vehicleChanged
        ): void {
            $lock = $db->prepare('SELECT id, account_status FROM users WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            if (!$lock->fetch()) {
                throw new DomainException('کاربر پیدا نشد.');
            }
            if ($id === (int) Auth::id() && $roles !== []) {
                $current = $db->prepare('SELECT r.role_key FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=?');
                $current->execute([$id]);
                $currentRoles = $current->fetchAll(PDO::FETCH_COLUMN);
                sort($currentRoles);
                $requested = $roles;
                sort($requested);
                if ($currentRoles !== $requested) {
                    throw new DomainException('تغییر نقش حساب مدیر واردشده مجاز نیست.');
                }
            }
            if (in_array('admin', $roles, true) && $accountStatus !== 'approved') {
                throw new DomainException('برای داشتن نقش مدیر، وضعیت حساب باید تأیید شده باشد.');
            }
            $current = $db->prepare('SELECT r.role_key FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? FOR UPDATE');
            $current->execute([$id]);
            $currentRoles = $current->fetchAll(PDO::FETCH_COLUMN);
            if (in_array('admin', $currentRoles, true) && !in_array('admin', $roles, true)) {
                $admins = $db->query("SELECT COUNT(*) FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE r.role_key='admin'")->fetchColumn();
                if ((int) $admins <= 1) {
                    throw new DomainException('امکان حذف آخرین مدیر سامانه وجود ندارد.');
                }
            }
            $sql = 'UPDATE users SET first_name=?, last_name=?, mobile=?, national_code=?, account_status=?, updated_at=NOW()';
            $params = [$firstName, $lastName, $mobile, $nationalCode, $accountStatus];
            if ($newAvatarPath !== null) {
                $sql .= ', avatar_path=?';
                $params[] = $newAvatarPath;
            }
            if ($password !== '') {
                $sql .= ', password_hash=?';
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE id=?';
            $params[] = $id;
            $db->prepare($sql)->execute($params);

            $db->prepare('DELETE FROM user_roles WHERE user_id=?')->execute([$id]);
            $roleStmt = $db->prepare('SELECT id FROM roles WHERE role_key=?');
            $insert = $db->prepare('INSERT INTO user_roles(user_id,role_id,assigned_by) VALUES(?,?,?)');
            foreach ($roles as $role) {
                $roleStmt->execute([$role]);
                $roleId = $roleStmt->fetchColumn();
                if (!$roleId) {
                    throw new RuntimeException('تعریف نقش در پایگاه داده پیدا نشد.');
                }
                $insert->execute([$id, (int) $roleId, (int) Auth::id()]);
            }

            if ($vehicleChanged && $manufacturer !== '') {
                $vehicleValues = [$vehicleType, $manufacturer, $model, $modelYear !== '' ? (int) $modelYear : null, $color, $plate1, $plate2, $plate3, $plateRegion, $seatCapacity];
                if ($vehicleId > 0) {
                    $vehicleValues[] = $id;
                    $vehicleValues[] = $vehicleId;
                    $db->prepare('UPDATE user_vehicles SET vehicle_type=?,manufacturer=?,model=?,model_year=?,color=?,plate_part_1=?,plate_part_2=?,plate_part_3=?,plate_region=?,seat_capacity=?,updated_at=NOW() WHERE user_id=? AND id=?')->execute($vehicleValues);
                } else {
                    array_unshift($vehicleValues, $id);
                    $db->prepare('INSERT INTO user_vehicles(user_id,vehicle_type,manufacturer,model,model_year,color,plate_part_1,plate_part_2,plate_part_3,plate_region,seat_capacity) VALUES(?,?,?,?,?,?,?,?,?,?,?)')->execute($vehicleValues);
                }
            }

            $audit = $db->prepare('INSERT INTO admin_audit_logs(admin_id,action_key,target_type,target_id,description) VALUES(?,?,?,?,?)');
            $audit->execute([(int) Auth::id(), 'user_profile_updated', 'user', $id, 'Admin updated user profile, roles, account status and optional vehicle/photo details.']);
        });

        if ($newAvatarPath !== null && $oldAvatarPath !== '' && str_starts_with($oldAvatarPath, '/uploads/avatars/')) {
            $oldFile = dirname(__DIR__) . $oldAvatarPath;
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }
        $_SESSION['action_flash'] = ['type' => 'success', 'message' => 'مشخصات کاربر با موفقیت به‌روزرسانی شد.'];
        Http::redirect('/admin/users.php');
    } catch (Throwable $exception) {
        if ($newAvatarPath !== null) {
            $newFile = dirname(__DIR__) . $newAvatarPath;
            if (is_file($newFile)) {
                @unlink($newFile);
            }
        }
        error_log('[Paracham] admin user edit: ' . $exception->getMessage());
        $error = $exception instanceof InvalidArgumentException || $exception instanceof DomainException
            ? $exception->getMessage()
            : 'ذخیره تغییرات انجام نشد؛ شماره موبایل، کد ملی یا پلاک ممکن است تکراری باشد.';
    }
}

$roleQuery->execute([$id]);
$selectedRoles = $roleQuery->fetchAll(PDO::FETCH_COLUMN);
$vehicleQuery->execute([$id]);
$vehicle = $vehicleQuery->fetch() ?: [];
$adminName = (string) ($pdo->query('SELECT first_name FROM users WHERE id=' . (int) Auth::id())->fetchColumn() ?: 'مدیر سامانه');
$pageTitle = 'ویرایش کاربر';
$currentPage = 'users';
$contentFile = 'user-edit-content.php';
require __DIR__ . '/layout.php';
