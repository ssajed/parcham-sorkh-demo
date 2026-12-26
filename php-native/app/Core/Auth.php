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

    /** Return all completed agreements that this user has not reviewed yet. */
    public static function pendingReviews(): array
    {
        $userId = self::id();
        if ($userId === null) return [];

        $statement = Database::connection()->prepare(
            "SELECT a.id, a.requester_id, a.helper_id, a.completed_at,
                    m.origin_label, m.destination_label, r.request_code,
                    CASE WHEN a.requester_id = ? THEN 'seeker' ELSE 'helper' END AS reviewer_role,
                    CASE WHEN a.requester_id = ? THEN CONCAT(h.first_name, ' ', h.last_name)
                         ELSE CONCAT(s.first_name, ' ', s.last_name) END AS reviewee_name
             FROM accompaniment_agreements a
             INNER JOIN accompaniment_movements m ON m.id = a.movement_id
             INNER JOIN accompaniment_requests r ON r.id = m.request_id
             INNER JOIN users s ON s.id = a.requester_id
             INNER JOIN users h ON h.id = a.helper_id
             WHERE a.status = 'completed'
               AND ((a.requester_id = ? AND NOT EXISTS (
                        SELECT 1 FROM accompaniment_reviews ar WHERE ar.agreement_id = a.id AND ar.reviewer_id = ?
                    )) OR (a.helper_id = ? AND NOT EXISTS (
                        SELECT 1 FROM accompaniment_reviews ar WHERE ar.agreement_id = a.id AND ar.reviewer_id = ?
                    )))
             ORDER BY a.completed_at ASC, a.id ASC"
        );
        $statement->execute([$userId, $userId, $userId, $userId, $userId, $userId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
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

        if (is_array($user) && $user['account_status'] === 'suspended') {
            Http::redirect('/profile/index.php?suspended=1');
        }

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
