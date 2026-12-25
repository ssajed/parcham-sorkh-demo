<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';

if (!Auth::check()) {
    http_response_code(401);
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, private');

$token = htmlspecialchars(Csrf::token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<form method="post" action="/auth/logout.php">
    <input type="hidden" name="_token" value="<?= $token ?>">
    <button type="submit" class="dock-logout-button" aria-label="خروج از حساب">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
        <span class="app-dock-label">خروج</span>
    </button>
</form>
