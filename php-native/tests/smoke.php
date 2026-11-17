<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Core/NationalCode.php';
require_once __DIR__ . '/../app/Core/MobileNumber.php';
require_once __DIR__ . '/../app/Core/SmsGateway.php';
require_once __DIR__ . '/../app/Core/OtpService.php';
require_once __DIR__ . '/../app/Core/RegistrationService.php';

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectInvalidInput(callable $callback, string $message): void
{
    try {
        $callback();
    } catch (InvalidArgumentException $exception) {
        return;
    }

    throw new RuntimeException($message);
}

final class SmokeTestSmsGateway implements SmsGateway
{
    public function sendVerificationCode(string $mobile): string
    {
        return '123456';
    }
}


$GLOBALS['smoke_provider_code'] = '۱۲۳۴۵۶';

function melipayamak_send_otp(string $mobile): array
{
    if (!MobileNumber::isValid($mobile)) {
        throw new InvalidArgumentException('Invalid test mobile.');
    }

    return ['code' => $GLOBALS['smoke_provider_code']];
}

function expectRuntimeFailure(callable $callback, string $message): void
{
    try {
        $callback();
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException($message);
}

$providerGateway = new MelipayamakSmsGateway();
expect(
    $providerGateway->sendVerificationCode('09123456789') === '123456',
    'Melipayamak OTP digits were not normalized.'
);
$GLOBALS['smoke_provider_code'] = '12345';
expectRuntimeFailure(
    static fn () => $providerGateway->sendVerificationCode('09123456789'),
    'The Melipayamak adapter accepted a non-six-digit code.'
);

expect(NationalCode::isValid('1234567891'), 'A structurally valid national code was rejected.');
expect(NationalCode::isValid('۱۲۳۴۵۶۷۸۹۱'), 'Persian national-code digits were not normalized.');
expect(!NationalCode::isValid('1234567890'), 'An invalid national-code checksum was accepted.');
expect(!NationalCode::isValid('1111111111'), 'A repeated-digit national code was accepted.');

expect(MobileNumber::isValid('09123456789'), 'A valid Iranian mobile number was rejected.');
expect(MobileNumber::isValid('۰۹۱۲۳۴۵۶۷۸۹'), 'Persian mobile digits were not normalized.');
expect(MobileNumber::normalize('+989123456789') === '09123456789', 'International mobile format was not normalized.');
expect(MobileNumber::normalize('989123456789') === '09123456789', 'International mobile format without plus was not normalized.');
expect(!MobileNumber::isValid('02112345678'), 'A landline number was accepted as a mobile number.');

$registration = new RegistrationService(new OtpService(new SmokeTestSmsGateway()));
$validBase = [
    'mobile' => '09123456789',
    'national_code' => '1234567891',
    'first_name' => 'ساجد',
    'last_name' => 'محمدی',
    'password' => 'a-secure-password',
    'verification_code' => '123456',
    'roles' => ['seeker'],
];

expectInvalidInput(
    static fn () => $registration->register(array_replace($validBase, ['mobile' => '02112345678'])),
    'Registration accepted an invalid mobile number.'
);
expectInvalidInput(
    static fn () => $registration->register(array_replace($validBase, ['national_code' => '1234567890'])),
    'Registration accepted an invalid national-code checksum.'
);
expectInvalidInput(
    static fn () => $registration->register(array_replace($validBase, ['roles' => ['admin']])),
    'Public registration accepted the admin role.'
);
expectInvalidInput(
    static fn () => $registration->register(array_replace($validBase, ['password' => 'short'])),
    'Registration accepted a password shorter than ten bytes.'
);

fwrite(STDOUT, "Native PHP smoke tests passed.\n");
