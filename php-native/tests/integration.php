<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';

function check(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$pdo=Database::connection();
$insertUser=$pdo->prepare("INSERT INTO users(mobile,national_code,first_name,last_name,password_hash,account_status,avatar_path,mobile_verified_at,approved_at) VALUES(?,?,?,?,?,'approved','/test-avatar.png',NOW(),NOW())");
$users=[];
foreach([['09120000001','1111111111','همراه','جو'],['09120000002','2222222222','همراه','یار']] as $row){$insertUser->execute([$row[0],$row[1],$row[2],$row[3],password_hash('integration-password',PASSWORD_DEFAULT)]);$users[]=(int)$pdo->lastInsertId();}
$role=$pdo->prepare('INSERT INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE role_key=?');
$role->execute([$users[0],'seeker']);$role->execute([$users[1],'helper']);
$vehicle=$pdo->prepare("INSERT INTO user_vehicles(user_id,vehicle_type,manufacturer,model,color,plate_part_1,plate_part_2,plate_part_3,plate_region,seat_capacity) VALUES(?,'car','Test','Sedan','سفید','12','الف','345','99',4)");
$vehicle->execute([$users[1]]);$vehicleId=(int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO driver_verifications(user_id,vehicle_id,status,documents_sent_via) VALUES(?,?,'approved','bale')")->execute([$users[1],$vehicleId]);

$service=new AccompanimentService();
$departure=(new DateTimeImmutable('+2 days'))->format('Y-m-d');
$requestId=$service->createRequest($users[0],['notes'=>'integration','movements'=>[[
 'direction'=>'out','origin_label'=>'شورابیل','destination_label'=>'میدان شریعتی','origin_lat'=>38.25,'origin_lng'=>48.30,'destination_lat'=>38.2413,'destination_lng'=>48.2897,'departure_date'=>$departure,'departure_time'=>'10:00','people_count'=>2
]]]);
$q=$pdo->prepare('SELECT id FROM accompaniment_movements WHERE request_id=?');$q->execute([$requestId]);$movementId=(int)$q->fetchColumn();
$interestId=$service->expressInterest($users[1],$movementId,$vehicleId,'در خدمت همراهی هستم');
$agreementId=$service->confirmInterest($users[0],$interestId);
$contact=$service->contactDetails($users[0],$agreementId);
check($contact['mobile']==='09120000002','Contact access after agreement failed.');
$service->start($users[1],$agreementId);
$service->complete($users[1],$agreementId);
$blocked=false;
try {
 $service->createRequest($users[0],['notes'=>'must wait for review','movements'=>[[
  'direction'=>'out','origin_label'=>'شورابیل','destination_label'=>'میدان شریعتی','origin_lat'=>38.25,'origin_lng'=>48.30,'destination_lat'=>38.2413,'destination_lng'=>48.2897,'departure_date'=>$departure,'departure_time'=>'11:00','people_count'=>1
 ]]]);
} catch (DomainException $e) { $blocked=true; }
check($blocked,'A new request was allowed before the passenger submitted the previous review.');
$service->review($users[0],$agreementId,5,'ممنون',[],'not_paid');
$service->review($users[1],$agreementId,5,'همراهی خوب بود',[], '', '', ['passenger_punctual'=>1,'passenger_respectful'=>1,'passenger_responsive'=>1]);
$passengerMedals=$pdo->prepare('SELECT passenger_punctual,passenger_respectful,passenger_responsive FROM accompaniment_reviews WHERE agreement_id=? AND reviewee_id=?');
$passengerMedals->execute([$agreementId,$users[0]]);$passengerMedalRow=$passengerMedals->fetch();
check((int)$passengerMedalRow['passenger_punctual']===1 && (int)$passengerMedalRow['passenger_respectful']===1 && (int)$passengerMedalRow['passenger_responsive']===1,'Helper passenger medal ratings were not saved.');
$agreement=$pdo->prepare('SELECT status,received_amount,amount_currency,requester_payment_status FROM accompaniment_agreements WHERE id=?');$agreement->execute([$agreementId]);$row=$agreement->fetch();
check($row['status']==='completed','Agreement lifecycle did not complete.');
check((float)$row['received_amount']===0.0,'Zero voluntary payment was not accepted.');
check($row['amount_currency']==='IRT','Voluntary amount currency is not toman.');
check($row['requester_payment_status']==='not_paid','Passenger payment choice was not saved.');
$nextRequestId=$service->createRequest($users[0],['notes'=>'after review','movements'=>[[
 'direction'=>'out','origin_label'=>'شورابیل','destination_label'=>'میدان شریعتی','origin_lat'=>38.25,'origin_lng'=>48.30,'destination_lat'=>38.2413,'destination_lng'=>48.2897,'departure_date'=>$departure,'departure_time'=>'12:00','people_count'=>1
]]]);
check($nextRequestId>$requestId,'A new request was not allowed after review submission.');
$notice=$pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND related_id=?');$notice->execute([$users[0],$agreementId]);
check((int)$notice->fetchColumn()===2,'Requester did not receive start and completion notifications.');
$stats=$service->dashboardStats();check($stats['users']>=2,'Admin dashboard stats failed.');
fwrite(STDOUT,"Native PHP database integration tests passed.\n");
