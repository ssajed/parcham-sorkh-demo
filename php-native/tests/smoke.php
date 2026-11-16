<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Core/NationalCode.php';
require_once __DIR__ . '/../app/Core/MobileNumber.php';

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

expect(NationalCode::isValid('1234567891'), 'A structurally valid national code was rejected.');
expect(NationalCode::isValid('۱۲۳۴۵۶۷۸۹۱'), 'Persian national-code digits were not normalized.');
expect(!NationalCode::isValid('1234567890'), 'An invalid national-code checksum was accepted.');
expect(!NationalCode::isValid('1111111111'), 'A repeated-digit national code was accepted.');

expect(MobileNumber::isValid('09123456789'), 'A valid Iranian mobile number was rejected.');
expect(MobileNumber::isValid('۰۹۱۲۳۴۵۶۷۸۹'), 'Persian mobile digits were not normalized.');
expect(MobileNumber::normalize('+989123456789') === '09123456789', 'International mobile format was not normalized.');
expect(MobileNumber::normalize('989123456789') === '09123456789', 'International mobile format without plus was not normalized.');
expect(!MobileNumber::isValid('02112345678'), 'A landline number was accepted as a mobile number.');

fwrite(STDOUT, "Native PHP smoke tests passed.\n");
