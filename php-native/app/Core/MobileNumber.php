<?php
declare(strict_types=1);

final class MobileNumber
{
    public static function normalize(string $value): string
    {
        $value = strtr(trim($value), [
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        ]);

        $value = preg_replace('/[\s()\-]/u', '', $value) ?? '';
        if (str_starts_with($value, '+98')) {
            $value = '0' . substr($value, 3);
        } elseif (str_starts_with($value, '98')) {
            $value = '0' . substr($value, 2);
        }

        return $value;
    }

    public static function isValid(string $value): bool
    {
        return preg_match('/^09[0-9]{9}$/', self::normalize($value)) === 1;
    }

    private function __construct()
    {
    }
}
