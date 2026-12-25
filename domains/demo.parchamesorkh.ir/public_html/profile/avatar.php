<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireLogin();

function avatar_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$userId = (int) Auth::id();
$pdo = Database::connection();
$flash = '';
$error = '';
$stmt = $pdo->prepare('SELECT avatar_path FROM users WHERE id=? LIMIT 1');
$stmt->execute([$userId]);
$currentAvatar = (string) ($stmt->fetchColumn() ?: '');

if (Http::method() === 'POST') {
    if (!Csrf::verify(Http::postString('_token', 128))) {
        http_response_code(419);
        exit('درخواست معتبر نیست. صفحه را تازه‌سازی و دوباره تلاش کن.');
    }

    $file = $_FILES['avatar'] ?? null;
    if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'یک تصویر معتبر انتخاب کن.';
    } elseif ((int) ($file['size'] ?? 0) > 4 * 1024 * 1024) {
        $error = 'حجم تصویر نباید بیشتر از ۴ مگابایت باشد.';
    } else {
        $tmp = (string) ($file['tmp_name'] ?? '');
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $tmp !== '' && is_uploaded_file($tmp) ? $finfo->file($tmp) : false;
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $imageInfo = $tmp !== '' && is_uploaded_file($tmp) ? @getimagesize($tmp) : false;

        if (!is_string($mime) || !isset($extensions[$mime]) || $imageInfo === false) {
            $error = 'فقط تصویر JPG، PNG یا WebP قابل قبول است.';
        } else {
            $directory = dirname(__DIR__) . '/uploads/avatars';
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                $error = 'فضای ذخیره تصویر در دسترس نیست.';
            } else {
                $filename = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
                $destination = $directory . '/' . $filename;
                if (!move_uploaded_file($tmp, $destination)) {
                    $error = 'ذخیره تصویر انجام نشد. دوباره تلاش کن.';
                } else {
                    $newPath = '/uploads/avatars/' . $filename;
                    $update = $pdo->prepare('UPDATE users SET avatar_path=?,updated_at=NOW() WHERE id=?');
                    $update->execute([$newPath, $userId]);
                    if (str_starts_with($currentAvatar, '/uploads/avatars/')) {
                        $oldFile = dirname(__DIR__) . $currentAvatar;
                        if (is_file($oldFile)) @unlink($oldFile);
                    }
                    $currentAvatar = $newPath;
                    $flash = 'عکس پروفایل با موفقیت ذخیره شد.';
                }
            }
        }
    }
}

$csrf = Csrf::token();
$helperRole = Auth::hasRole('helper');
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#176b43">
<title>عکس پروفایل | پرچم سرخ</title>
<link rel="manifest" href="/manifest.webmanifest">
<link rel="stylesheet" href="/assets/css/app-shell.css">
<style>
body{font-family:Vazirmatn,Tahoma,sans-serif;background:#f5f8f6;color:#26382d;margin:0}.avatar-page{width:min(92%,560px);margin:38px auto;padding:24px;border:1px solid #e1ebe4;border-radius:18px;background:#fff;box-shadow:0 12px 35px #173d2910}.avatar-page h1{font-size:21px;color:#176b43}.avatar-page p{font-size:13px;line-height:2;color:#69786e}.avatar-preview{width:132px;height:132px;margin:20px auto;border-radius:50%;overflow:hidden;background:#eaf3ed;display:grid;place-items:center;color:#43835c;font-size:42px;border:4px solid #dcebe1}.avatar-preview img{width:100%;height:100%;object-fit:cover}.avatar-page input[type=file]{width:100%;padding:14px;border:1px dashed #b8d2c1;border-radius:10px;background:#f8fbf9}.avatar-page button,.avatar-page a.back{display:inline-flex;align-items:center;justify-content:center;min-height:44px;margin-top:14px;padding:0 18px;border:0;border-radius:10px;background:#176b43;color:white;text-decoration:none;font:inherit;cursor:pointer}.avatar-page .message{padding:10px 12px;border-radius:9px;background:#eef8f1;color:#216b43}.avatar-page .error{background:#fff1f1;color:#a8172a}.avatar-page .hint{font-size:11px;color:#87938b}
</style>
</head>
<body>
<main class="avatar-page">
<h1>عکس پروفایل</h1>
<p>برای اعتماد و شناسایی بهتر، عکس واضح و واقعی از چهره خودت ثبت کن. عکس همراه‌یار برای پذیرش درخواست الزامی است.</p>
<div class="avatar-preview"><?php if ($currentAvatar !== ''): ?><img src="<?= avatar_e($currentAvatar) ?>" alt="عکس پروفایل"><?php else: ?>👤<?php endif; ?></div>
<?php if ($flash !== ''): ?><p class="message" role="status"><?= avatar_e($flash) ?></p><?php endif; ?>
<?php if ($error !== ''): ?><p class="message error" role="alert"><?= avatar_e($error) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="_token" value="<?= avatar_e($csrf) ?>">
<label for="avatar">انتخاب عکس (حداکثر ۴ مگابایت)</label>
<input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
<p class="hint">فرمت‌های مجاز: JPG، PNG و WebP</p>
<button type="submit">ذخیره عکس پروفایل</button>
</form>
<a class="back" href="<?= $helperRole ? '/helper/requests.php' : '/requests/index.php' ?>">بازگشت به پنل</a>
</main>
</body>
</html>
