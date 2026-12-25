<?php
declare(strict_types=1);

interface SmsGateway
{
    /**
     * Send a registration OTP and return the exact numeric code issued by the provider.
     */
    public function sendVerificationCode(string $mobile): string;
}

final class DevelopmentSmsGateway implements SmsGateway
{
    public function sendVerificationCode(string $mobile): string
    {
        if (app_env('APP_ENV', 'production') === 'production') {
            throw new RuntimeException('Development SMS gateway is disabled in production.');
        }

        $code = (string) random_int(100000, 999999);

        error_log(sprintf(
            '[Paracham Sorkh DEV OTP] mobile=%s code=%s',
            $mobile,
            $code
        ));

        return $code;
    }
}

final class MelipayamakSmsGateway implements SmsGateway
{
    public function sendVerificationCode(string $mobile): string
    {
        if (!function_exists('melipayamak_send_otp')) {
            throw new RuntimeException(
                'The Melipayamak configuration is incomplete.'
            );
        }

        $result = melipayamak_send_otp($mobile);

        $code = isset($result['code']) && is_string($result['code'])
            ? trim($result['code'])
            : '';

        if (preg_match('/^[0-9]{4,12}$/', $code) !== 1) {
            throw new RuntimeException(
                'The SMS provider did not return a valid verification code.'
            );
        }

        return $code;
    }
}

final class SmsGatewayFactory
{
    public static function make(): SmsGateway
    {
        $driver = app_env('SMS_DRIVER', 'log');
        $environment = app_env('APP_ENV', 'production');

        if ($driver === 'log' && $environment !== 'production') {
            return new DevelopmentSmsGateway();
        }

        if ($driver === 'melipayamak') {
            $configFile = APP_ROOT . '/config/melipayamak.php';

            if (!is_file($configFile) || !is_readable($configFile)) {
                throw new RuntimeException(
                    'The Melipayamak SMS provider is not configured.'
                );
            }

            require_once $configFile;

            if (
                !defined('MELIPAYAMAK_USERNAME')
                || !defined('MELIPAYAMAK_API_KEY')
                || !defined('MELIPAYAMAK_BODY_ID')
                || !defined('MELIPAYAMAK_PATTERN_URL')
                || !function_exists('melipayamak_send_otp')
            ) {
                throw new RuntimeException(
                    'The Melipayamak SMS provider configuration is incomplete.'
                );
            }

            return new MelipayamakSmsGateway();
        }

        throw new RuntimeException(
            'A supported production SMS provider has not been configured.'
        );
    }

    private function __construct()
    {
    }
}
