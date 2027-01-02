<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/_app-bootstrap.php';

if (Http::method() !== 'POST') { header('Allow: POST'); http_response_code(405); exit('روش درخواست مجاز نیست.'); }
if (!Csrf::verify(Http::postString('_token',128))) { http_response_code(419); exit('درخواست معتبر نیست.'); }
Auth::requireLogin();
$action=Http::postString('action',30);
$service=new AccompanimentService();
$back=static function(string $message,string $type='error'):never{
 $_SESSION['action_flash']=['message'=>$message,'type'=>$type];
 $target=$_SERVER['HTTP_REFERER']??'/';
 $path=parse_url($target,PHP_URL_PATH);
 if(!is_string($path)||!str_starts_with($path,'/'))$path='/';
 Http::redirect($path);
};
try {
 $userId=(int)Auth::id();
 switch($action){
  case 'create':
   Auth::requireApproved();
   if(!Auth::hasRole('seeker'))throw new DomainException('برای ثبت درخواست باید نقش همراه‌جو داشته باشی.');
   $movements=[];
   foreach(['out','back'] as $direction){
    if(!isset($_POST['movement_types'])||!is_array($_POST['movement_types'])||!in_array($direction,$_POST['movement_types'],true))continue;
    $prefix=$direction;
    $date=Http::postString($prefix.'_date',10);$time=Http::postString($prefix.'_time',5);
    $origin=$direction==='out'?Http::postString('out_origin_label',255):Http::postString('back_origin',255);
    $destination=$direction==='out'?Http::postString('out_destination',255):Http::postString('back_destination_label',255);
    $fixedPlaces=[
     'مصلی امام خمینی اردبیل'=>['lat'=>38.24880258238383,'lng'=>48.295380452537444],
     'میدان شریعتی اردبیل'=>['lat'=>38.24130151035561,'lng'=>48.289710902607425],
    ];
    $fixed=$direction==='out'?$destination:$origin;
    if(!isset($fixedPlaces[$fixed]))throw new DomainException('مبدأ یا مقصد ثابت را از فهرست انتخاب کن.');
    $originLat=$direction==='out'?Http::postString('out_origin_lat',30):(string)$fixedPlaces[$fixed]['lat'];
    $originLng=$direction==='out'?Http::postString('out_origin_lng',30):(string)$fixedPlaces[$fixed]['lng'];
    $destinationLat=$direction==='out'?(string)$fixedPlaces[$fixed]['lat']:Http::postString('back_destination_lat',30);
    $destinationLng=$direction==='out'?(string)$fixedPlaces[$fixed]['lng']:Http::postString('back_destination_lng',30);
    $movements[]=['direction'=>$direction,'origin_label'=>$origin,'destination_label'=>$destination,'origin_lat'=>$originLat,'origin_lng'=>$originLng,'destination_lat'=>$destinationLat,'destination_lng'=>$destinationLng,'departure_date'=>$date,'departure_time'=>$time,'people_count'=>Http::postString($prefix.'_people',2),'desired_companion_gender'=>Http::postString('desired_companion_gender',10) ?: 'any'];
   }
   $id=$service->createRequest($userId,['movements'=>$movements,'notes'=>Http::postString('notes',500)]);
   try {
    $pdo = Database::connection();
    $requestQuery = $pdo->prepare('SELECT request_code FROM accompaniment_requests WHERE id=? LIMIT 1');
    $requestQuery->execute([$id]);
    $requestCode = (string) ($requestQuery->fetchColumn() ?: ('#' . $id));
    $movementQuery = $pdo->prepare('SELECT direction,origin_label,destination_label,departure_at FROM accompaniment_movements WHERE request_id=? ORDER BY id');
    $movementQuery->execute([$id]);
    $routeLines = [];
    foreach ($movementQuery->fetchAll(PDO::FETCH_ASSOC) as $movement) {
     $routeLines[] = (($movement['direction'] === 'back') ? 'برگشت: ' : 'رفت: ')
      . $movement['origin_label'] . ' به ' . $movement['destination_label']
      . ' | ' . $movement['departure_at'];
    }
    $message = "پرچم سرخ - سفر جدید ثبت شد\nکد درخواست: " . $requestCode . "\n" . implode("\n", $routeLines);
    $recipients = array_values(array_unique(array_filter([
     trim((string) app_env('SMS_ADMIN_MOBILE', '')),
     '09143578072',
    ], static fn(string $number): bool => MobileNumber::isValid(MobileNumber::normalize($number)))));
    if ($recipients !== []) {
     $gateway = SmsGatewayFactory::make();
     foreach ($recipients as $recipient) {
      try { $gateway->sendText(MobileNumber::normalize($recipient), $message); }
      catch (Throwable $smsError) { error_log('[Paracham Sorkh] New trip SMS failed for an administrator: ' . $smsError->getMessage()); }
     }
    }
   } catch (Throwable $smsError) {
    error_log('[Paracham Sorkh] New trip SMS preparation failed: ' . $smsError->getMessage());
   }
   $_SESSION['action_flash']=['message'=>'درخواست همراهی با موفقیت ثبت شد.','type'=>'success'];
   Http::redirect('/requests/index.php');
  case 'interest':
   Auth::requireApproved();
   if(!Auth::hasRole('helper'))throw new DomainException('برای اعلام آمادگی باید نقش همراه‌یار داشته باشی.');
   $id=$service->expressInterest($userId,(int)Http::postString('movement_id',20),(int)Http::postString('vehicle_id',20),Http::postString('message',500));
   $back('اعلام آمادگی تو ثبت شد و منتظر بررسی همراه‌جو است.','success');
  case 'accept_contract':
   Auth::requireApproved(); if(!Auth::hasAssignedRole('helper'))throw new DomainException('این عملیات فقط برای حساب دارای نقش همراه‌یار مجاز است.');
   $pdo=Database::connection();
   $doc=$pdo->prepare("SELECT id FROM legal_documents WHERE document_key='helper_contract' AND is_active=1 ORDER BY id DESC LIMIT 1");
   $doc->execute(); $documentId=(int)$doc->fetchColumn();
   if($documentId<1)throw new DomainException('متن توافق‌نامه در دسترس نیست؛ لطفاً با مدیریت تماس بگیر.');
   $accepted=$pdo->prepare("INSERT IGNORE INTO user_legal_acceptances(user_id,legal_document_id,ip_address,user_agent,accepted_at) VALUES(?,?,?,?,NOW())");
   $ip=$_SERVER['REMOTE_ADDR']??'';
   $ua=$_SERVER['HTTP_USER_AGENT']??'';
   $accepted->execute([$userId,$documentId,filter_var($ip,FILTER_VALIDATE_IP)?$ip:null,substr((string)$ua,0,255)]);
   $back('امضای توافق‌نامه همکاری با موفقیت ثبت شد. اکنون می‌توانی درخواست همراهی را بپذیری.','success');
  case 'accept':
   Auth::requireApproved(); if(!Auth::hasRole('helper'))throw new DomainException('این عملیات فقط برای همراه‌یار مجاز است.');
   $service->acceptRequest($userId,(int)Http::postString('movement_id',20),(int)Http::postString('vehicle_id',20));
   $back('درخواست را پذیرفتی؛ توافق و گفت‌وگوی دونفره فعال شد.','success');
  case 'confirm':
   Auth::requireApproved(); if(!Auth::hasRole('seeker'))throw new DomainException('این عملیات فقط برای همراه‌جو مجاز است.');
   $service->confirmInterest($userId,(int)Http::postString('interest_id',20));
   $back('توافق ثبت شد؛ اطلاعات تماس طرفین اکنون در دسترس است.','success');
  case 'cancel_request':
   Auth::requireApproved(); if(!Auth::hasRole('seeker'))throw new DomainException('لغو درخواست فقط توسط همراه‌جو مجاز است.');
   $service->cancelRequest($userId,(int)Http::postString('request_id',20));
   $back('درخواست و حرکت‌های فعال آن لغو شد؛ همراه‌یاران مربوط مطلع شدند.','success');
  case 'cancel_agreement':
   Auth::requireApproved(); if(!Auth::hasRole('helper'))throw new DomainException('لغو توافق فقط توسط همراه‌یار مجاز است.');
   $service->cancelAgreement($userId,(int)Http::postString('agreement_id',20));
   $back('توافق لغو شد و همراه‌جو از این موضوع مطلع شد.','success');
  case 'start':
   Auth::requireApproved(); if(!Auth::hasRole('helper'))throw new DomainException('شروع همراهی فقط توسط همراه‌یار مجاز است.'); $service->start($userId,(int)Http::postString('agreement_id',20));
   $back('شروع همراهی ثبت شد.','success');
  case 'complete':
   Auth::requireApproved(); if(!Auth::hasRole('helper'))throw new DomainException('پایان همراهی فقط توسط همراه‌یار مجاز است.'); $service->complete($userId,(int)Http::postString('agreement_id',20));
   $back('پایان همراهی ثبت شد. همراه‌جو می‌تواند مبلغ داوطلبانه و امتیاز را ثبت کند.','success');
  case 'payment_received':
   Auth::requireApproved(); if(!Auth::hasRole('helper'))throw new DomainException('تأیید دریافت مبلغ فقط توسط همراه‌یار مجاز است.');
   $service->respondToPayment($userId,(int)Http::postString('agreement_id',20),true);
   $back('دریافت مبلغ تأیید شد.','success');
  case 'payment_not_received':
   Auth::requireApproved(); if(!Auth::hasRole('helper'))throw new DomainException('گزارش عدم دریافت مبلغ فقط توسط همراه‌یار مجاز است.');
   $service->respondToPayment($userId,(int)Http::postString('agreement_id',20),false);
   $back('گزارش عدم دریافت مبلغ ثبت شد و همراه‌جو مطلع شد.','success');
  case 'chat_send':
   Auth::requireApproved();
   $agreementId=(int)Http::postString('agreement_id',20); $message=trim(Http::postString('message',1000));
   if($message==='') throw new DomainException('پیام خالی قابل ارسال نیست.');
   $check=Database::connection()->prepare("SELECT id,helper_id FROM accompaniment_agreements WHERE id=? AND (requester_id=? OR helper_id=?) AND status IN ('agreed','in_progress')");
   $check->execute([$agreementId,$userId,$userId]); $chatAgreement=$check->fetch();
   if(!$chatAgreement) throw new DomainException('گفت‌وگو فقط برای طرفین توافق فعال است.');
   if((int)$chatAgreement['helper_id']===$userId && !Auth::hasRole('helper')) throw new DomainException('برای ادامه فعالیت همراه‌یار، ابتدا توافق‌نامه جدید را امضا کن.');
   $insert=Database::connection()->prepare('INSERT INTO accompaniment_chat_messages (agreement_id,sender_id,message) VALUES (?,?,?)');
   $insert->execute([$agreementId,$userId,$message]); $back('پیام ارسال شد.','success');
  case 'review':
   Auth::requireApproved();
   $attributes = isset($_POST['attributes']) && is_array($_POST['attributes']) ? $_POST['attributes'] : [];
   $passengerAttributes = isset($_POST['passenger_attributes']) && is_array($_POST['passenger_attributes']) ? $_POST['passenger_attributes'] : [];
   $service->review($userId,(int)Http::postString('agreement_id',20),(int)Http::postString('rating',2),Http::postString('comment',1000),$attributes,Http::postString('payment_choice',20),Http::postString('amount',20),$passengerAttributes);
   $back('امتیاز تو ثبت شد.','success');
  default: http_response_code(400);exit('عملیات نامعتبر است.');
 }
} catch(InvalidArgumentException|DomainException $e){$back($e->getMessage());}
catch(PDOException $e){error_log('[Paracham Sorkh] Accompaniment database error: '.$e->getMessage());$back($action==='review'?'ثبت امتیاز انجام نشد؛ ساختار دیتابیس نیاز به به‌روزرسانی دارد. لطفاً پس از اجرای به‌روزرسانی دیتابیس دوباره تلاش کن.':'انجام عملیات ممکن نشد. لطفاً دوباره تلاش کن.');}
catch(Throwable $e){error_log('[Paracham Sorkh] Accompaniment action failed: '.$e->getMessage());$back('انجام عملیات ممکن نشد. لطفاً دوباره تلاش کن.');}
