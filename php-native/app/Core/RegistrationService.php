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
     * Vehicle information is required and stored only for helper accounts.
     *
     * @param array<string,mixed> $input
     */
    public function register(array $input): int
    {
        $mobile = MobileNumber::normalize($this->stringInput($input, 'mobile'));
        $nationalCode = NationalCode::normalize($this->stringInput($input, 'national_code'));
        $firstName = trim($this->stringInput($input, 'first_name'));
        $lastName = trim($this->stringInput($input, 'last_name'));
        $gender = $this->stringInput($input, 'gender');
        $helperGenderPreference = $this->stringInput($input, 'helper_companion_gender_preference') ?: 'any';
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
        if (!in_array($gender, ['male', 'female'], true) || !in_array($helperGenderPreference, ['male', 'female', 'any'], true)) {
            throw new InvalidArgumentException('جنسیت و ترجیح جنسیت همراه را انتخاب کن.');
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

        $vehicle = $input['vehicle'] ?? [];
        if (!is_array($vehicle)) {
            throw new InvalidArgumentException('مشخصات خودرو معتبر نیست.');
        }
        $vehicleData = null;
        if (in_array('helper', $roles, true)) {
            $vehicleData = $this->validateVehicle($vehicle);
        }

        try {
            $userId = Database::transaction(function (PDO $pdo) use (
                $mobile,
                $nationalCode,
                $firstName,
                $lastName,
                $password,
                $verificationCode,
                $roles,
                $gender,
                $helperGenderPreference,
                $vehicleData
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

                // A failed-code attempt must commit its attempt counter.
                if (!$this->otpService->verifyRegistrationCode($mobile, $verificationCode)) {
                    return null;
                }

                $insertUser = $pdo->prepare(
                    "INSERT INTO users
                        (mobile, national_code, first_name, last_name, gender, helper_companion_gender_preference, password_hash,
                         account_status, mobile_verified_at, created_at, updated_at)
                     VALUES
                        (:mobile, :national_code, :first_name, :last_name, :gender, :helper_gender_preference, :password_hash,
                         'pending', NOW(), NOW(), NOW())"
                );
                $insertUser->execute([
                    'mobile' => $mobile,
                    'national_code' => $nationalCode,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'gender' => $gender,
                    'helper_gender_preference' => $helperGenderPreference,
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

                if ($vehicleData !== null) {
                    $insertVehicle = $pdo->prepare(
                        'INSERT INTO user_vehicles
                            (user_id, vehicle_type, manufacturer, model, model_year, color,
                             plate_part_1, plate_part_2, plate_part_3, plate_region,
                             seat_capacity, is_active, created_at, updated_at)
                         VALUES
                            (:user_id, :vehicle_type, :manufacturer, :model, :model_year, :color,
                             :plate_part_1, :plate_part_2, :plate_part_3, :plate_region,
                             :seat_capacity, 1, NOW(), NOW())'
                    );
                    $insertVehicle->execute([
                        'user_id' => $createdUserId,
                        'vehicle_type' => 'car',
                        'manufacturer' => $vehicleData['manufacturer'],
                        'model' => $vehicleData['model'],
                        'model_year' => $vehicleData['model_year'],
                        'color' => $vehicleData['color'],
                        'plate_part_1' => $vehicleData['plate_part_1'],
                        'plate_part_2' => $vehicleData['plate_part_2'],
                        'plate_part_3' => $vehicleData['plate_part_3'],
                        'plate_region' => $vehicleData['plate_region'],
                        'seat_capacity' => $vehicleData['seat_capacity'],
                    ]);
                    $vehicleId = (int) $pdo->lastInsertId();
                    $verification = $pdo->prepare("INSERT INTO driver_verifications (user_id, vehicle_id, status, documents_sent_via, submitted_at) VALUES (?, ?, 'pending', 'bale', NOW())");
                    $verification->execute([$createdUserId, $vehicleId]);
                }

                return $createdUserId;
            });

            if ($userId === null) {
                throw new DomainException('کد تأیید نادرست یا منقضی شده است.');
            }

            return $userId;
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new DomainException('شماره پلاک یا اطلاعات حساب قبلاً ثبت شده است.', 0, $exception);
            }
            throw $exception;
        }
    }

    /**
     * @param array<string,mixed> $vehicle
     * @return array<string,int|string|null>
     */
    private function validateVehicle(array $vehicle): array
    {
        $manufacturer = trim(is_string($vehicle['manufacturer'] ?? null) ? $vehicle['manufacturer'] : '');
        $model = trim(is_string($vehicle['model'] ?? null) ? $vehicle['model'] : '');
        $yearRaw = NationalCode::normalize(is_string($vehicle['model_year'] ?? null) ? $vehicle['model_year'] : '');
        $color = trim(is_string($vehicle['color'] ?? null) ? $vehicle['color'] : '');
        $part1 = NationalCode::normalize(is_string($vehicle['plate_part_1'] ?? null) ? $vehicle['plate_part_1'] : '');
        $part2 = trim(is_string($vehicle['plate_part_2'] ?? null) ? $vehicle['plate_part_2'] : '');
        $part3 = NationalCode::normalize(is_string($vehicle['plate_part_3'] ?? null) ? $vehicle['plate_part_3'] : '');
        $region = NationalCode::normalize(is_string($vehicle['plate_region'] ?? null) ? $vehicle['plate_region'] : '');
        $capacityRaw = NationalCode::normalize(is_string($vehicle['seat_capacity'] ?? null) ? $vehicle['seat_capacity'] : '');

        if ($manufacturer === '' || strlen($manufacturer) > 80 || $model === '' || strlen($model) > 100) {
            throw new InvalidArgumentException('سازنده و مدل خودرو را وارد کن.');
        }
        if ($color !== '' && strlen($color) > 50) {
            throw new InvalidArgumentException('رنگ خودرو معتبر نیست.');
        }
        $modelYear = null;
        if ($yearRaw !== '') {
            if (!preg_match('/^1[3-4][0-9]{2}$/', $yearRaw) || (int) $yearRaw > 1499) {
                throw new InvalidArgumentException('سال ساخت خودرو را به‌صورت شمسی و چهاررقمی وارد کن.');
            }
            $modelYear = (int) $yearRaw;
        }
        if (!preg_match('/^[0-9]{2}$/', $part1)
            || !preg_match('/^[\x{0600}-\x{06FF}]{1,4}$/u', $part2)
            || !preg_match('/^[0-9]{3}$/', $part3)
            || !preg_match('/^[0-9]{2}$/', $region)) {
            throw new InvalidArgumentException('شماره پلاک را در چهار بخش و مطابق پلاک خودرو وارد کن.');
        }
        if (!preg_match('/^[1-4]$/', $capacityRaw)) {
            throw new InvalidArgumentException('ظرفیت قابل همراهی باید بین ۱ تا ۴ نفر باشد.');
        }

        return [
            'manufacturer' => $manufacturer,
            'model' => $model,
            'model_year' => $modelYear,
            'color' => $color !== '' ? $color : null,
            'plate_part_1' => $part1,
            'plate_part_2' => $part2,
            'plate_part_3' => $part3,
            'plate_region' => $region,
            'seat_capacity' => (int) $capacityRaw,
        ];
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
