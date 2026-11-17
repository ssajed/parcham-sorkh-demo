<?php
declare(strict_types=1);

final class RegistrationService
{
    private const ALLOWED_ROLES = ['seeker', 'helper'];

    public function __construct(private readonly OtpService $otpService)
    {
    }

    /**
     * Create a pending account after successful mobile verification.
     *
     * Uploaded identity documents are intentionally not accepted or stored here.
     *
     * @param array{mobile:string,national_code:string,first_name:string,last_name:string,password:string,verification_code:string,roles?:array<int,string>} $input
     */
    public function register(array $input): int
    {
        $mobile = MobileNumber::normalize($this->stringInput($input, 'mobile'));
        $nationalCode = NationalCode::normalize($this->stringInput($input, 'national_code'));
        $firstName = trim($this->stringInput($input, 'first_name'));
        $lastName = trim($this->stringInput($input, 'last_name'));
        $password = $this->stringInput($input, 'password');
        $verificationCode = NationalCode::normalize($this->stringInput($input, 'verification_code'));
        $requestedRoles = $input['roles'] ?? ['seeker'];

        if (!is_array($requestedRoles)) {
            throw new InvalidArgumentException('نوع حساب انتخاب‌شده معتبر نیست.');
        }
        foreach ($requestedRoles as $requestedRole) {
            if (!is_string($requestedRole)) {
                throw new InvalidArgumentException('نوع حساب انتخاب‌شده معتبر نیست.');
            }
        }
        $roles = array_values(array_unique($requestedRoles));

        if (!MobileNumber::isValid($mobile)) {
            throw new InvalidArgumentException('شماره موبایل معتبر نیست.');
        }
        if (!NationalCode::isValid($nationalCode)) {
            throw new InvalidArgumentException('کد ملی معتبر نیست.');
        }
        if (!$this->isValidName($firstName) || !$this->isValidName($lastName)) {
            throw new InvalidArgumentException('نام و نام خانوادگی را به‌درستی وارد کن.');
        }
        if (strlen($password) < 10 || strlen($password) > 72) {
            throw new InvalidArgumentException('رمز عبور باید حداقل ۱۰ و حداکثر ۷۲ بایت باشد.');
        }
        if (preg_match('/^[0-9]{4,12}$/', $verificationCode) !== 1) {
            throw new InvalidArgumentException('کد تأیید معتبر نیست.');
        }
        if ($roles === [] || array_diff($roles, self::ALLOWED_ROLES) !== []) {
            throw new InvalidArgumentException('نوع حساب انتخاب‌شده معتبر نیست.');
        }

        try {
            $userId = Database::transaction(function (PDO $pdo) use (
                $mobile,
                $nationalCode,
                $firstName,
                $lastName,
                $password,
                $verificationCode,
                $roles
            ): ?int {
                $duplicate = $pdo->prepare(
                    'SELECT id FROM users WHERE mobile = :mobile OR national_code = :national_code LIMIT 1'
                );
                $duplicate->execute([
                    'mobile' => $mobile,
                    'national_code' => $nationalCode,
                ]);
                if ($duplicate->fetchColumn() !== false) {
                    throw new DomainException('برای این شماره موبایل یا کد ملی قبلاً حسابی ثبت شده است.');
                }

                // Return null (rather than throwing) so a failed-code attempt is committed.
                // Successful OTP consumption and account creation remain atomic.
                if (!$this->otpService->verifyRegistrationCode($mobile, $verificationCode)) {
                    return null;
                }

                $insertUser = $pdo->prepare(
                    "INSERT INTO users
                        (mobile, national_code, first_name, last_name, password_hash,
                         account_status, mobile_verified_at, created_at, updated_at)
                     VALUES
                        (:mobile, :national_code, :first_name, :last_name, :password_hash,
                         'pending', NOW(), NOW(), NOW())"
                );
                $insertUser->execute([
                    'mobile' => $mobile,
                    'national_code' => $nationalCode,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $createdUserId = (int) $pdo->lastInsertId();

                $assignRole = $pdo->prepare(
                    'INSERT INTO user_roles (user_id, role_id, assigned_at)
                     SELECT :user_id, id, NOW() FROM roles WHERE role_key = :role_key'
                );

                foreach ($roles as $role) {
                    $assignRole->execute([
                        'user_id' => $createdUserId,
                        'role_key' => $role,
                    ]);
                    if ($assignRole->rowCount() !== 1) {
                        throw new RuntimeException('نقش حساب در پایگاه داده تعریف نشده است.');
                    }
                }

                return $createdUserId;
            });

            if ($userId === null) {
                throw new DomainException('کد تأیید نادرست یا منقضی شده است.');
            }

            return $userId;
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new DomainException('برای این شماره موبایل یا کد ملی قبلاً حسابی ثبت شده است.', 0, $exception);
            }
            throw $exception;
        }
    }

    private function stringInput(array $input, string $key): string
    {
        $value = $input[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    private function isValidName(string $value): bool
    {
        if ($value === '' || preg_match_all('/./us', $value, $matches) === false) {
            return false;
        }

        $length = count($matches[0]);
        return $length >= 2 && $length <= 80;
    }
}
