<?php
declare(strict_types=1);

interface SmsGateway
{
    /**
     * Send a registration OTP and return the exact numeric code issued by the provider.
     */
    public function sendVerificationCode(string $mobile): string;

    /**
     * Send an approved shared-service pattern using ordered variable values.
     *
     * @param list<string> $variables
     */
    public function sendPattern(string $mobile, int $bodyId, array $variables): void;

    /** Send a plain transactional notification through the configured provider line. */
    public function sendText(string $mobile, string $message): void;
}

final class DevelopmentSmsGateway implements SmsGateway
{
    public function sendVerificationCode(string $mobile): string
    {
        if (app_env('APP_ENV', 'production') === 'production') {
            throw new RuntimeException('Development SMS gateway is disabled in production.');
        }

        $code = (string) random_int(100000, 999999);
        error_log(sprintf('[Paracham Sorkh DEV OTP] mobile=%s code=%s', $mobile, $code));

        return $code;
    }

    public function sendPattern(string $mobile, int $bodyId, array $variables): void
    {
        if (app_env('APP_ENV', 'production') === 'production') {
            throw new RuntimeException('Development SMS gateway is disabled in production.');
        }

        error_log(sprintf(
            '[Paracham Sorkh DEV SMS] body_id=%d recipient=%s variables_count=%d',
            $bodyId,
            preg_replace('/(?<=.{3}).(?=.{2})/', '*', $mobile) ?? 'hidden',
            count($variables)
        ));
    }

    public function sendText(string $mobile, string $message): void
    {
        if (app_env('APP_ENV', 'production') === 'production') {
            throw new RuntimeException('Development SMS gateway is disabled in production.');
        }
        error_log(sprintf('[Paracham Sorkh DEV SMS TEXT] recipient=%s chars=%d', preg_replace('/(?<=.{3}).(?=.{2})/', '*', $mobile) ?? 'hidden', mb_strlen($message)));
    }
}

final class MelipayamakSmsGateway implements SmsGateway
{
    private const DEFAULT_PATTERN_URL = 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber';

    public function sendVerificationCode(string $mobile): string
    {
        if (!function_exists('melipayamak_send_otp')) {
            throw new RuntimeException('The Melipayamak configuration is incomplete.');
        }

        $result = melipayamak_send_otp($mobile);
        $code = isset($result['code']) && is_string($result['code'])
            ? NationalCode::normalize($result['code'])
            : '';

        // Melipayamak owns OTP generation. Preserve its exact numeric value;
        // the provider's documented example returns a ten-digit code.
        if (preg_match('/^[0-9]{4,12}$/', $code) !== 1) {
            throw new RuntimeException('The SMS provider did not return a valid verification code.');
        }

        return $code;
    }

    public function sendText(string $mobile, string $message): void
    {
        $username = trim((string) app_env('SMS_USERNAME', ''));
        $apiKey = trim((string) app_env('SMS_API_KEY', ''));
        $sender = trim((string) app_env('SMS_SENDER', ''));
        if ($username === '' || $apiKey === '' || $sender === '') {
            throw new RuntimeException('Melipayamak text SMS credentials or sender line are not configured.');
        }
        if (!MobileNumber::isValid($mobile) || trim($message) === '' || mb_strlen($message) > 1000) {
            throw new InvalidArgumentException('Text SMS recipient or message is invalid.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is required for Melipayamak text SMS.');
        }
        $endpoint = 'https://rest.payamak-panel.com/api/SendSMS/SendSMS';
        $handle = curl_init($endpoint);
        if ($handle === false) throw new RuntimeException('Could not initialize the Melipayamak connection.');
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'username' => $username,
                'password' => $apiKey,
                'to' => $mobile,
                'from' => $sender,
                'text' => $message,
                'isFlash' => 'false',
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded; charset=utf-8'],
        ]);
        $response = curl_exec($handle);
        $curlError = curl_error($handle);
        $httpStatus = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);
        if ($response === false) throw new RuntimeException('Melipayamak text SMS request failed: ' . ($curlError !== '' ? $curlError : 'unknown cURL error'));
        if ($httpStatus < 200 || $httpStatus >= 300) throw new RuntimeException('Melipayamak returned HTTP status ' . $httpStatus . '.');
        $result = json_decode((string) $response, true);
        $retStatus = is_array($result) ? (int) ($result['RetStatus'] ?? 0) : 0;
        $value = is_array($result) ? trim((string) ($result['Value'] ?? '')) : trim((string) $response);
        if ($retStatus !== 1 && preg_match('/^[0-9]{16,}$/', $value) !== 1) {
            throw new RuntimeException('Melipayamak rejected the text SMS.');
        }
    }

    public function sendPattern(string $mobile, int $bodyId, array $variables): void
    {
        $username = trim((string) app_env('SMS_USERNAME', ''));
        $apiKey = trim((string) app_env('SMS_API_KEY', ''));
        $endpoint = trim((string) app_env('SMS_API_URL', ''));

        if ($username === '' || $apiKey === '') {
            throw new RuntimeException('Melipayamak pattern credentials are not configured.');
        }
        if ($bodyId <= 0 || $variables === []) {
            throw new InvalidArgumentException('A valid pattern ID and at least one variable are required.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is required for Melipayamak pattern SMS.');
        }

        $values = [];
        foreach (array_values($variables) as $value) {
            if (!is_scalar($value)) {
                throw new InvalidArgumentException('Pattern variables must be scalar values.');
            }
            $value = trim((string) $value);
            if ($value === '') {
                throw new InvalidArgumentException('Pattern variables cannot be empty.');
            }
            $values[] = $value;
        }

        $endpoint = $endpoint !== '' ? $endpoint : self::DEFAULT_PATTERN_URL;
        $urlParts = parse_url($endpoint);
        if (!is_array($urlParts) || ($urlParts['scheme'] ?? '') !== 'https' || empty($urlParts['host'])) {
            throw new RuntimeException('Melipayamak pattern endpoint must be a valid HTTPS URL.');
        }

        // Melipayamak REST BaseServiceNumber expects form-urlencoded fields.
        // Pattern variables are supplied in order, separated by semicolons.
        $payload = http_build_query([
            'username' => $username,
            'password' => $apiKey,
            'text' => implode(';', $values),
            'to' => $mobile,
            'bodyId' => $bodyId,
        ]);

        $handle = curl_init($endpoint);
        if ($handle === false) {
            throw new RuntimeException('Could not initialize the Melipayamak connection.');
        }

        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded; charset=utf-8'],
        ]);

        $response = curl_exec($handle);
        $curlError = curl_error($handle);
        $httpStatus = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if ($response === false) {
            throw new RuntimeException('Melipayamak request failed: ' . ($curlError !== '' ? $curlError : 'unknown cURL error'));
        }
        if ($httpStatus < 200 || $httpStatus >= 300) {
            throw new RuntimeException('Melipayamak returned HTTP status ' . $httpStatus . '.');
        }

        $result = json_decode((string) $response, true);
        $recordId = is_array($result) ? trim((string) ($result['Value'] ?? '')) : '';
        // The REST API returns the RecId in Value; numeric error codes are not successful IDs.
        if (preg_match('/^[0-9]{16,}$/', $recordId) !== 1) {
            $providerCode = $recordId !== '' ? $recordId : 'invalid-response';
            throw new RuntimeException('Melipayamak rejected the pattern SMS (response code: ' . substr($providerCode, 0, 40) . ').');
        }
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
                throw new RuntimeException('The Melipayamak SMS provider is not configured.');
            }

            require_once $configFile;

            if (!defined('MELIPAYAMAK_OTP_URL')
                || !function_exists('melipayamak_send_otp')
                || str_contains(MELIPAYAMAK_OTP_URL, 'PUT_NEW_TOKEN_HERE')) {
                throw new RuntimeException('The Melipayamak SMS provider configuration is incomplete.');
            }

            return new MelipayamakSmsGateway();
        }

        throw new RuntimeException('A supported production SMS provider has not been configured.');
    }

    private function __construct()
    {
    }
}
