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

    private function __construct()
    {
    }
}
