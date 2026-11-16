<?php
declare(strict_types=1);

interface SmsGateway
{
    public function sendVerificationCode(string $mobile, string $code): void;
}

final class DevelopmentSmsGateway implements SmsGateway
{
    public function sendVerificationCode(string $mobile, string $code): void
    {
        if (app_env('APP_ENV', 'production') === 'production') {
            throw new RuntimeException('Development SMS gateway is disabled in production.');
        }

        error_log(sprintf('[Paracham Sorkh DEV OTP] mobile=%s code=%s', $mobile, $code));
    }
}

final class SmsGatewayFactory
{
    public static function make(): SmsGateway
    {
        $driver = app_env('SMS_DRIVER', 'log');
        if ($driver === 'log' && app_env('APP_ENV', 'production') !== 'production') {
            return new DevelopmentSmsGateway();
        }

        throw new RuntimeException('A production SMS provider adapter has not been configured.');
    }

    private function __construct()
    {
    }
}
