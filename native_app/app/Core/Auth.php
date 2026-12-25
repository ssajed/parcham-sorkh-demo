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

    public static function roles(): array
    {
        $userId = self::id();
        if ($userId === null) {
            return [];
        }

        $statement = Database::connection()->prepare(
            'SELECT r.role_key FROM user_roles ur INNER JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = :user_id ORDER BY r.role_key'
        );
        $statement->execute(['user_id' => $userId]);

        return array_values(array_filter(
            $statement->fetchAll(PDO::FETCH_COLUMN),
            static fn ($role): bool => is_string($role) && $role !== ''
        ));
    }

    public static function hasRole(string $roleKey): bool
    {
        return $roleKey !== '' && in_array($roleKey, self::roles(), true);
    }

    public static function requireApproved(): void
    {
        $userId = self::id();
        if ($userId === null) {
            Http::redirect('/auth/login.php');
        }

        $statement = Database::connection()->prepare(
            'SELECT account_status, (blocked_at IS NOT NULL AND (blocked_until IS NULL OR blocked_until > NOW())) AS is_blocked FROM users WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch();

        if (!is_array($user) || (bool) $user['is_blocked'] || $user['account_status'] !== 'approved') {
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
