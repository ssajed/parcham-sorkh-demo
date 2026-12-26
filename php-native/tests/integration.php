<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

if ((getenv('APP_ENV') ?: '') !== 'testing') {
    throw new RuntimeException('Integration tests may only run with APP_ENV=testing.');
}

$pdo = Database::connection();

/*
 * Ensure the testing database has the gender-preference columns.
 * Check information_schema first because MySQL does not support
 * ADD COLUMN IF NOT EXISTS in the ALTER TABLE syntax used by the migration.
 */
$requiredColumns = [
    'users' => [
        'gender' => "ENUM('male','female') NULL AFTER last_name",
        'helper_companion_gender_preference' =>
            "ENUM('male','female','any') NOT NULL DEFAULT 'any' AFTER gender",
    ],
    'accompaniment_movements' => [
        'desired_companion_gender' =>
            "ENUM('male','female','any') NOT NULL DEFAULT 'any' AFTER people_count",
    ],
];

$columnExists = $pdo->prepare(
    'SELECT COUNT(*)
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = :table_name
       AND COLUMN_NAME = :column_name'
);

foreach ($requiredColumns as $tableName => $tableColumns) {
    foreach ($tableColumns as $columnName => $definition) {
        $columnExists->execute([
            'table_name' => $tableName,
            'column_name' => $columnName,
        ]);

        if ((int) $columnExists->fetchColumn() === 0) {
            $pdo->exec(
                "ALTER TABLE `{$tableName}` ADD COLUMN `{$columnName}` {$definition}"
            );
        }
    }
}

$insertUser = $pdo->prepare("
    INSERT INTO users (
        mobile,
        national_code,
        first_name,
        last_name,
        password_hash,
        gender,
        helper_companion_gender_preference,
        account_status,
        avatar_path,
        mobile_verified_at,
        approved_at
    ) VALUES (?, ?, ?, ?, ?, 'male', 'any', 'approved', '/test-avatar.png', NOW(), NOW())
");

$users = [];

foreach (
    [
        ['09120000001', '1111111111', 'همراه', 'جو'],
        ['09120000002', '2222222222', 'همراه', 'یار'],
    ] as $row
) {
    $insertUser->execute([
        $row[0],
        $row[1],
        $row[2],
        $row[3],
        password_hash('integration-password', PASSWORD_DEFAULT),
    ]);

    $users[] = (int) $pdo->lastInsertId();
}

$role = $pdo->prepare(
    'INSERT INTO user_roles(user_id, role_id) SELECT ?, id FROM roles WHERE role_key = ?'
);
$role->execute([$users[0], 'seeker']);
$role->execute([$users[1], 'helper']);

$contract = $pdo->prepare("SELECT id FROM legal_documents WHERE document_key='helper_contract' AND is_active=1 ORDER BY id DESC LIMIT 1");
$contract->execute();
$contractId = (int) $contract->fetchColumn();
check($contractId > 0, 'The active helper contract fixture is missing.');
$pdo->prepare('INSERT IGNORE INTO user_legal_acceptances(user_id, legal_document_id, accepted_at) VALUES (?, ?, NOW())')
    ->execute([$users[1], $contractId]);

$vehicle = $pdo->prepare("
    INSERT INTO user_vehicles (
        user_id,
        vehicle_type,
        manufacturer,
        model,
        color,
        plate_part_1,
        plate_part_2,
        plate_part_3,
        plate_region,
        seat_capacity
    ) VALUES (?, 'car', 'Test', 'Sedan', 'سفید', '12', 'الف', '345', '99', 4)
");
$vehicle->execute([$users[1]]);
$vehicleId = (int) $pdo->lastInsertId();

$pdo->prepare("
    INSERT INTO driver_verifications(user_id, vehicle_id, status, documents_sent_via)
    VALUES (?, ?, 'approved', 'bale')
")->execute([$users[1], $vehicleId]);

$service = new AccompanimentService();
$departure = (new DateTimeImmutable('today'))->format('Y-m-d');
$earliestTestDeparture = new DateTimeImmutable('+40 minutes');
$testHour = (int) $earliestTestDeparture->format('H');
$testMinute = (int) ceil(((int) $earliestTestDeparture->format('i')) / 10) * 10;
if ($testMinute >= 60) { $testHour++; $testMinute = 0; }
if ($testHour > 22 || ($testHour === 22 && $testMinute > 0)) {
    fwrite(STDOUT, "Integration lifecycle tests skipped: no valid evening departure slot remains today.\n");
    exit(0);
}
$testDepartureTime = sprintf('%02d:%02d', $testHour, $testMinute);

$movement = [
    'direction' => 'out',
    'origin_label' => 'شورابیل',
    'destination_label' => 'میدان شریعتی',
    'origin_lat' => 38.25,
    'origin_lng' => 48.30,
    'destination_lat' => 38.2413,
    'destination_lng' => 48.2897,
    'departure_date' => $departure,
    'departure_time' => $testDepartureTime,
    'people_count' => 2,
    'desired_companion_gender' => 'any',
];

$requestId = $service->createRequest($users[0], [
    'notes' => 'integration',
    'movements' => [$movement],
]);

$q = $pdo->prepare('SELECT id FROM accompaniment_movements WHERE request_id = ?');
$q->execute([$requestId]);
$movementId = (int) $q->fetchColumn();

// A passenger who requests a female helper must not be matched with a male helper.
$pdo->prepare("UPDATE accompaniment_movements SET desired_companion_gender='female' WHERE id=?")
    ->execute([$movementId]);
$genderBlocked = false;
try {
    $service->acceptRequest($users[1], $movementId, $vehicleId);
} catch (DomainException $e) {
    $genderBlocked = true;
}
check($genderBlocked, 'A male helper was allowed to accept a female-only passenger request.');

// A helper who accepts only female passengers must not match with a male passenger.
$pdo->prepare("UPDATE accompaniment_movements SET desired_companion_gender='any' WHERE id=?")
    ->execute([$movementId]);
$pdo->prepare("UPDATE users SET helper_companion_gender_preference='female' WHERE id=?")
    ->execute([$users[1]]);
$genderBlocked = false;
try {
    $service->expressInterest($users[1], $movementId, $vehicleId, 'این مورد باید رد شود');
} catch (DomainException $e) {
    $genderBlocked = true;
}
check($genderBlocked, 'A helper who accepts only female passengers was allowed to match with a male passenger.');

// Restore neutral preferences and continue the existing successful lifecycle test.
$pdo->prepare("UPDATE users SET helper_companion_gender_preference='any' WHERE id=?")
    ->execute([$users[1]]);

$interestId = $service->expressInterest(
    $users[1],
    $movementId,
    $vehicleId,
    'در خدمت همراهی هستم'
);
$agreementId = $service->confirmInterest($users[0], $interestId);

$contact = $service->contactDetails($users[0], $agreementId);
check($contact['mobile'] === '09120000002', 'Contact access after agreement failed.');

$service->start($users[1], $agreementId);
$service->complete($users[1], $agreementId);

$blocked = false;

try {
    $blockedMovement = $movement;
    $blockedMovement['departure_time'] = $testDepartureTime;
    $blockedMovement['people_count'] = 1;

    $service->createRequest($users[0], [
        'notes' => 'must wait for review',
        'movements' => [$blockedMovement],
    ]);
} catch (DomainException $e) {
    $blocked = true;
}

check(
    $blocked,
    'A new request was allowed before the passenger submitted the previous review.'
);

$service->review($users[0], $agreementId, 5, 'ممنون', [], 'not_paid');
$service->review(
    $users[1],
    $agreementId,
    5,
    'همراهی خوب بود',
    [],
    '',
    '',
    [
        'passenger_punctual' => 1,
        'passenger_respectful' => 1,
        'passenger_responsive' => 1,
    ]
);

$passengerMedals = $pdo->prepare("
    SELECT passenger_punctual, passenger_respectful, passenger_responsive
    FROM accompaniment_reviews
    WHERE agreement_id = ? AND reviewee_id = ?
");
$passengerMedals->execute([$agreementId, $users[0]]);
$passengerMedalRow = $passengerMedals->fetch();

check(
    (int) $passengerMedalRow['passenger_punctual'] === 1
    && (int) $passengerMedalRow['passenger_respectful'] === 1
    && (int) $passengerMedalRow['passenger_responsive'] === 1,
    'Helper passenger medal ratings were not saved.'
);

$agreement = $pdo->prepare("
    SELECT status, received_amount, amount_currency, requester_payment_status
    FROM accompaniment_agreements
    WHERE id = ?
");
$agreement->execute([$agreementId]);
$row = $agreement->fetch();

check($row['status'] === 'completed', 'Agreement lifecycle did not complete.');
check((float) $row['received_amount'] === 0.0, 'Zero voluntary payment was not accepted.');
check($row['amount_currency'] === 'IRT', 'Voluntary amount currency is not toman.');
check(
    $row['requester_payment_status'] === 'not_paid',
    'Passenger payment choice was not saved.'
);

$nextMovement = $movement;
$nextMovement['departure_time'] = $testDepartureTime;
$nextMovement['people_count'] = 1;

$nextRequestId = $service->createRequest($users[0], [
    'notes' => 'after review',
    'movements' => [$nextMovement],
]);

check($nextRequestId > $requestId, 'A new request was not allowed after review submission.');

$notice = $pdo->prepare(
    'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND related_id = ?'
);
$notice->execute([$users[0], $agreementId]);

check(
    (int) $notice->fetchColumn() === 2,
    'Requester did not receive start and completion notifications.'
);

$stats = $service->dashboardStats();
check($stats['users'] >= 2, 'Admin dashboard stats failed.');

fwrite(STDOUT, "Native PHP database integration tests passed.\n");
