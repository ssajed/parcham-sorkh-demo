<?php
declare(strict_types=1);

final class OtpService
{
    private const CODE_LENGTH = 6;
    private const CODE_TTL_MINUTES = 5;
    private const MAX_ATTEMPTS = 5;
    private const MAX_SENDS_PER_WINDOW = 3;
    private const WINDOW_MINUTES = 15;
    private const MAX_SENDS_PER_DAY = 8;

    public function __construct(private readonly SmsGateway $smsGateway)
    {
    }

    public function requestRegistrationCode(string $mobile): DateTimeImmutable
    {
        $mobile = MobileNumber::normalize($mobile);
        if (!MobileNumber::isValid($mobile)) {
            throw new InvalidArgumentException('شماره موبایل معتبر نیست.');
        }

        $pdo = Database::connection();
        $rateLimit = $pdo->prepare(
            "SELECT
                SUM(created_at >= DATE_SUB(NOW(), INTERVAL " . self::WINDOW_MINUTES . " MINUTE)) AS recent_count,
                COUNT(*) AS daily_count
             FROM sms_verification_codes
             WHERE mobile = :mobile
               AND purpose = 'registration'
               AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)"
        );
        $rateLimit->execute(['mobile' => $mobile]);
        $counts = $rateLimit->fetch() ?: [];
        if ((int) ($counts['recent_count'] ?? 0) >= self::MAX_SENDS_PER_WINDOW
            || (int) ($counts['daily_count'] ?? 0) >= self::MAX_SENDS_PER_DAY) {
            throw new RuntimeException('تعداد درخواست کد تأیید بیش از حد مجاز است. کمی بعد دوباره تلاش کن.');
        }

        $code = (string) random_int(100000, 999999);
        $expiresAt = new DateTimeImmutable('+' . self::CODE_TTL_MINUTES . ' minutes');
        $insert = $pdo->prepare(
            "INSERT INTO sms_verification_codes
                (mobile, purpose, code_hash, expires_at, attempts, created_at)
             VALUES
                (:mobile, 'registration', :code_hash, :expires_at, 0, NOW())"
        );
        $insert->execute([
            'mobile' => $mobile,
            'code_hash' => password_hash($code, PASSWORD_DEFAULT),
            'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
        ]);

        try {
            $this->smsGateway->sendVerificationCode($mobile, $code);
        } catch (Throwable $exception) {
            $invalidate = $pdo->prepare(
                "UPDATE sms_verification_codes
                 SET consumed_at = NOW()
                 WHERE id = :id AND consumed_at IS NULL"
            );
            $invalidate->execute(['id' => $pdo->lastInsertId()]);
            throw $exception;
        }

        return $expiresAt;
    }

    public function verifyRegistrationCode(string $mobile, string $code): bool
    {
        $mobile = MobileNumber::normalize($mobile);
        $code = NationalCode::normalize($code);
        if (!MobileNumber::isValid($mobile) || preg_match('/^[0-9]{6}$/', $code) !== 1) {
            return false;
        }

        return Database::transaction(static function (PDO $pdo) use ($mobile, $code): bool {
            $select = $pdo->prepare(
                "SELECT id, code_hash, expires_at, attempts
                 FROM sms_verification_codes
                 WHERE mobile = :mobile
                   AND purpose = 'registration'
                   AND consumed_at IS NULL
                 ORDER BY id DESC
                 LIMIT 1
                 FOR UPDATE"
            );
            $select->execute(['mobile' => $mobile]);
            $record = $select->fetch();

            if (!is_array($record)
                || (int) $record['attempts'] >= self::MAX_ATTEMPTS
                || strtotime((string) $record['expires_at']) < time()) {
                return false;
            }

            if (!password_verify($code, (string) $record['code_hash'])) {
                $updateAttempts = $pdo->prepare(
                    'UPDATE sms_verification_codes SET attempts = attempts + 1 WHERE id = :id'
                );
                $updateAttempts->execute(['id' => $record['id']]);
                return false;
            }

            $consume = $pdo->prepare(
                'UPDATE sms_verification_codes SET consumed_at = NOW() WHERE id = :id AND consumed_at IS NULL'
            );
            $consume->execute(['id' => $record['id']]);
            return $consume->rowCount() === 1;
        });
    }

    private function __construct()
    {
    }
}
