<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireRole('admin');

$rawSearch = $_GET['q'] ?? '';
$search = '';
if (is_string($rawSearch)) {
    $search = trim(implode('', array_slice(preg_split('//u', $rawSearch, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 100)));
}

$pdo = Database::connection();
$sql = "SELECT u.id, u.mobile, u.first_name, u.last_name, u.account_status,
               u.blocked_at, u.blocked_until, u.blocked_reason, u.avatar_path,
               GROUP_CONCAT(DISTINCT r.title ORDER BY r.title SEPARATOR '، ') AS roles,
               GROUP_CONCAT(DISTINCT r.role_key ORDER BY r.role_key SEPARATOR ',') AS role_keys
        FROM users u
        LEFT JOIN user_roles ur ON ur.user_id = u.id
        LEFT JOIN roles r ON r.id = ur.role_id";
$params = [];
if ($search !== '') {
    $sql .= " WHERE u.mobile LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?
              OR CONCAT_WS(' ', u.first_name, u.last_name) LIKE ?";
    $term = '%' . $search . '%';
    $params = [$term, $term, $term, $term];
}
$sql .= " GROUP BY u.id ORDER BY u.created_at DESC LIMIT 300";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$csrf = Csrf::token();
$flash = $_SESSION['action_flash'] ?? null;
unset($_SESSION['action_flash']);
$pageTitle = 'مدیریت کاربران';
$currentPage = 'users';
$adminName = (string) (Database::connection()->query(
    'SELECT first_name FROM users WHERE id = ' . (int) Auth::id()
)->fetchColumn() ?: 'مدیر سامانه');
$contentFile = 'users-content.php';

require __DIR__ . '/layout.php';
