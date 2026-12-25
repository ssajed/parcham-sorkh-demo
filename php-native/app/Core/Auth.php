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

        $roles = array_values(array_filter(
            $statement->fetchAll(PDO::FETCH_COLUMN),
            static fn ($role): bool => is_string($role) && $role !== ''
        ));

        // The helper capability is withheld until this account signs the helper contract.
        if (in_array('helper', $roles, true) && !self::hasAcceptedHelperContract($userId)) {
            $roles = array_values(array_diff($roles, ['helper']));
        }

        return $roles;
    }

    /** Check whether a role is assigned in the database, regardless of activation gates. */
    public static function hasAssignedRole(string $roleKey): bool
    {
        $userId = self::id();
        if ($userId === null || $roleKey === '') {
            return false;
        }

        $statement = Database::connection()->prepare(
            'SELECT 1 FROM user_roles ur INNER JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = :user_id AND r.role_key = :role_key LIMIT 1'
        );
        $statement->execute(['user_id' => $userId, 'role_key' => $roleKey]);
        return (bool) $statement->fetchColumn();
    }

    private static function hasAcceptedHelperContract(int $userId): bool
    {
        $statement = Database::connection()->prepare(
            "SELECT 1 FROM user_legal_acceptances a
             INNER JOIN legal_documents d ON d.id = a.legal_document_id
             WHERE a.user_id = :user_id AND d.document_key = 'helper_contract' AND d.is_active = 1
             LIMIT 1"
        );
        $statement->execute(['user_id' => $userId]);
        return (bool) $statement->fetchColumn();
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
