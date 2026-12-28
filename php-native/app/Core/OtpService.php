<?php
declare(strict_types=1);

final class OtpService
{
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

        // Do not send a registration OTP to a mobile number that already owns an account.
        $existingAccount = $pdo->prepare('SELECT id FROM users WHERE mobile = :mobile LIMIT 1');
        $existingAccount->execute(['mobile' => $mobile]);
        if ($existingAccount->fetchColumn() !== false) {
            throw new DomainException('این شماره موبایل قبلاً در پرچم سرخ ثبت‌نام کرده است. وارد حساب خود شوید؛ اگر رمزتان را فراموش کرده‌اید، از گزینه «فراموشی رمز عبور» استفاده کنید.');
        }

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

        // The provider owns OTP generation; store a hash of the exact code it issued.
        // If persistence fails after delivery, the user must request a fresh code.
        $code = NationalCode::normalize($this->smsGateway->sendVerificationCode($mobile));
        if (preg_match('/^[0-9]{4,12}$/', $code) !== 1) {
            throw new RuntimeException('درگاه پیامک کد تأیید معتبری برنگرداند.');
        }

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

        return $expiresAt;
    }

    public function requestPasswordResetCode(string $mobile): DateTimeImmutable
    {
        $mobile = MobileNumber::normalize($mobile);
        if (!MobileNumber::isValid($mobile)) throw new InvalidArgumentException('شماره موبایل معتبر نیست.');
        $pdo = Database::connection();
        $exists = $pdo->prepare('SELECT id FROM users WHERE mobile = ? LIMIT 1');
        $exists->execute([$mobile]);
        if (!$exists->fetchColumn()) return new DateTimeImmutable('+5 minutes');
        $rate = $pdo->prepare("SELECT SUM(created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)) recent_count, COUNT(*) daily_count FROM sms_verification_codes WHERE mobile=? AND purpose='password_reset' AND created_at>=DATE_SUB(NOW(), INTERVAL 1 DAY)");
        $rate->execute([$mobile]); $counts=$rate->fetch()?:[];
        if ((int)($counts['recent_count']??0)>=3 || (int)($counts['daily_count']??0)>=8) throw new RuntimeException('تعداد درخواست کد بیش از حد مجاز است.');
        $code=NationalCode::normalize($this->smsGateway->sendVerificationCode($mobile));
        if(preg_match('/^[0-9]{4,12}$/',$code)!==1) throw new RuntimeException('درگاه پیامک کد معتبر برنگرداند.');
        $expires=new DateTimeImmutable('+5 minutes');
        $insert=$pdo->prepare("INSERT INTO sms_verification_codes(mobile,purpose,code_hash,expires_at,attempts,created_at) VALUES(?,'password_reset',?,?,0,NOW())");
        $insert->execute([$mobile,password_hash($code,PASSWORD_DEFAULT),$expires->format('Y-m-d H:i:s')]);
        return $expires;
    }

    public function verifyPasswordResetCode(string $mobile,string $code): bool
    {
        $mobile=MobileNumber::normalize($mobile);$code=NationalCode::normalize($code);
        if(!MobileNumber::isValid($mobile)||preg_match('/^[0-9]{4,12}$/',$code)!==1)return false;
        return Database::transaction(static function(PDO $pdo)use($mobile,$code):bool{
            $q=$pdo->prepare("SELECT id,code_hash,expires_at,attempts FROM sms_verification_codes WHERE mobile=? AND purpose='password_reset' AND consumed_at IS NULL ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $q->execute([$mobile]);$row=$q->fetch();
            if(!$row||(int)$row['attempts']>=5||strtotime((string)$row['expires_at'])<time())return false;
            if(!password_verify($code,(string)$row['code_hash'])){$pdo->prepare('UPDATE sms_verification_codes SET attempts=attempts+1 WHERE id=?')->execute([$row['id']]);return false;}
            $u=$pdo->prepare('UPDATE sms_verification_codes SET consumed_at=NOW() WHERE id=? AND consumed_at IS NULL');$u->execute([$row['id']]);return $u->rowCount()===1;
        });
    }

    public function verifyRegistrationCode(string $mobile, string $code): bool
    {
        $mobile = MobileNumber::normalize($mobile);
        $code = NationalCode::normalize($code);
        if (!MobileNumber::isValid($mobile) || preg_match('/^[0-9]{4,12}$/', $code) !== 1) {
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
}
