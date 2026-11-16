<?php
declare(strict_types=1);

final class Auth
{
    public static function id(): ?int
    {
        $id = $_SESSION['user_id'] ?? null;
        return is_int($id) && $id > 0 ? $id : null;
    }

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Http::redirect('/auth/login.php');
        }
    }

    public static function login(int $userId): void
    {
        if ($userId < 1) {
            throw new InvalidArgumentException('Invalid user identifier.');
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        Csrf::rotate();
    }

    public static function logout(): void
    {
        unset($_SESSION['user_id']);
        Csrf::rotate();
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }
    }

    public static function hasRole(string $roleKey): bool
    {
        $userId = self::id();
        if ($userId === null || $roleKey === '') {
            return false;
        }

        $statement = Database::connection()->prepare(
            'SELECT 1 FROM user_roles ur INNER JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = :user_id AND r.role_key = :role_key LIMIT 1'
        );
        $statement->execute(['user_id' => $userId, 'role_key' => $roleKey]);
        return $statement->fetchColumn() !== false;
    }

    public static function requireApproved(): void
    {
        $userId = self::id();
        if ($userId === null) {
            Http::redirect('/auth/login.php');
        }

        $statement = Database::connection()->prepare(
            'SELECT account_status, blocked_at FROM users WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch();

        if (!is_array($user) || $user['blocked_at'] !== null || $user['account_status'] !== 'approved') {
            http_response_code(403);
            exit('دسترسی به این بخش برای حساب شما فعال نیست.');
        }
    }

    public static function requireRole(string $roleKey): void
    {
        self::requireApproved();
        if (!self::hasRole($roleKey)) {
            http_response_code(403);
            exit('شما مجوز دسترسی به این بخش را ندارید.');
        }
    }

    private function __construct()
    {
    }
}
