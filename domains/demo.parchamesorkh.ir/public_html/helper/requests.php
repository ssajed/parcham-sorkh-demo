<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/_app-bootstrap.php';
Auth::requireApproved();
if (!Auth::hasAssignedRole('helper')) {
 http_response_code(403);
 exit('این بخش فقط برای حساب‌هایی است که نقش همراه‌یار برای آن‌ها تأیید شده است.');
}
function e(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$pdo=Database::connection();$uid=(int)Auth::id();$csrf=Csrf::token();
(new AccompanimentService())->expireOverdue();
$contractQ=$pdo->prepare("SELECT d.id,d.title,d.body,EXISTS(SELECT 1 FROM user_legal_acceptances a WHERE a.legal_document_id=d.id AND a.user_id=?) accepted FROM legal_documents d WHERE d.document_key='helper_contract' AND d.is_active=1 ORDER BY d.id DESC LIMIT 1");
$contractQ->execute([$uid]);$helperContract=$contractQ->fetch()?:null;$helperContractAccepted=$helperContract && (bool)$helperContract['accepted'];

// An assigned helper without a signature can access only this mandatory agreement screen.
if (!$helperContractAccepted) {
 ?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>تأیید توافق‌نامه همراه‌یار | پرچم سرخ</title><style>
 body{margin:0;background:#f3f6f3;color:#26382d;font-family:Tahoma,sans-serif}.contract-page{width:min(720px,calc(100% - 28px));margin:28px auto;background:#fff;border:1px solid #e1e9e2;border-radius:18px;padding:24px;box-sizing:border-box;box-shadow:0 12px 35px #173c2512}.contract-page h1{font-size:21px;margin:0 0 12px}.contract-page p{line-height:2}.contract-warning{color:#a33b2f;font-weight:700}.contract-body{white-space:normal;line-height:2.1;font-size:14px;border:1px solid #e3ebe6;border-radius:12px;padding:16px;margin:16px 0 20px;max-height:55vh;overflow:auto}.contract-page button{cursor:pointer;padding:13px 20px;border:0;border-radius:10px;background:#176b43;color:white;font-weight:700;font-size:14px}.contract-page form{margin-top:16px}.contract-page .logout{display:inline-block;margin-right:12px;color:#66756b}
 </style></head><body><main class="contract-page">
 <?php if ($helperContract): ?>
 <p class="contract-warning">برای فعال شدن نقش همراه‌یار، ابتدا باید توافق‌نامه را مطالعه و تأیید کنی.</p>
 <h1><?=e((string)$helperContract['title'])?></h1>
 <div class="contract-body"><?=nl2br(e((string)$helperContract['body']))?></div>
 <form method="post" action="../actions/accompaniment.php"><input type="hidden" name="_token" value="<?=e($csrf)?>"><input type="hidden" name="action" value="accept_contract"><button type="submit">امضا می‌کنم و نقش همراه‌یارم فعال شود</button></form>
 <?php else: ?>
 <h1>متن توافق‌نامه در دسترس نیست</h1><p>در حال حاضر توافق‌نامه فعال همراه‌یار ثبت نشده است. لطفاً با مدیریت سامانه تماس بگیر.</p>
 <?php endif; ?>
 <a class="logout" href="../auth/logout.php">خروج از حساب</a>
 </main><script src="/assets/js/fa-date-time.js?v=20261226-jalali-helper-r1"></script>
<script>
document.querySelectorAll('.departure-time, .jalali-date-time').forEach(function(node){
 const raw=node.dataset.value||'';
 const date=window.ParchamDateTime?.formatJalali(raw.slice(0,10));
 const time=window.ParchamDateTime?.formatTime(raw.slice(11,16));
 if(date) node.textContent=date+(time?' · ساعت '+time:'');
});
</script>
</body></html><?php
 exit;
}
$avatarStmt=$pdo->prepare('SELECT avatar_path FROM users WHERE id=?');$avatarStmt->execute([$uid]);$avatarPath=(string)($avatarStmt->fetchColumn()?:'');
$vehicles=$pdo->prepare("SELECT v.* FROM user_vehicles v JOIN driver_verifications d ON d.vehicle_id=v.id AND d.user_id=v.user_id WHERE v.user_id=? AND v.is_active=1 AND d.status='approved' ORDER BY v.id DESC");$vehicles->execute([$uid]);$vehicles=$vehicles->fetchAll();
$sql="SELECT m.*,r.request_code,r.notes,u.first_name requester_first,u.last_name requester_last,
(SELECT COUNT(*) FROM movement_interests i WHERE i.movement_id=m.id AND i.status IN ('pending','accepted')) interest_count
FROM accompaniment_movements m JOIN accompaniment_requests r ON r.id=m.request_id JOIN users u ON u.id=r.requester_id
WHERE m.status='open' AND m.expires_at>NOW() AND m.departure_at>NOW() AND r.requester_id<>?
AND (m.desired_companion_gender='any' OR m.desired_companion_gender=(SELECT gender FROM users WHERE id=?))
AND ((SELECT helper_companion_gender_preference FROM users WHERE id=?)='any' OR (SELECT helper_companion_gender_preference FROM users WHERE id=?)=u.gender)
ORDER BY m.departure_at ASC LIMIT 100";
$q=$pdo->prepare($sql);$q->execute([$uid,$uid,$uid,$uid]);$movements=$q->fetchAll();
$flash=$_SESSION['action_flash']??null;unset($_SESSION['action_flash']);
$noticeQ=$pdo->prepare("SELECT n.id,n.title,n.body,n.created_at,n.related_type,n.related_id,
CASE WHEN n.related_type='movement' THEN m.id WHEN n.related_type='agreement' THEN a.movement_id ELSE NULL END movement_id,
CASE WHEN n.related_type='agreement' THEN a.id ELSE NULL END agreement_id
FROM notifications n LEFT JOIN accompaniment_agreements a ON n.related_type='agreement' AND a.id=n.related_id
LEFT JOIN accompaniment_movements m ON m.id=CASE WHEN n.related_type='movement' THEN n.related_id WHEN n.related_type='agreement' THEN a.movement_id ELSE NULL END
WHERE n.user_id=? ORDER BY n.id DESC LIMIT 30");$noticeQ->execute([$uid]);$notices=$noticeQ->fetchAll();
$noticesByAgreement=[];$bellNotifications=[];
foreach($notices as $notice){$agreementId=(int)($notice['agreement_id']??0);if($agreementId>0)$noticesByAgreement[$agreementId][]=$notice;$bellNotifications[]=['title'=>(string)$notice['title'],'body'=>(string)$notice['body'],'date'=>(string)$notice['created_at'],'href'=>$agreementId>0?'/helper/requests.php#agreement-'.$agreementId:'/helper/requests.php'];}
?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>حرکت‌های قابل همراهی | پرچم سرخ</title><link rel="stylesheet" href="../assets/css/helper-requests.css?v=20261202-passenger-medals-r1"><link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/icons/icon.svg"><meta name="theme-color" content="#176b43"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="stylesheet" href="/assets/css/app-shell.css?v=20261202-notification-bell-r1">
</head><body data-app-auth="<?= (int) Auth::check() ?>" data-app-roles="<?= e(implode(',', Auth::roles())) ?>"><div class="page-shell">
<header class="topbar"><a class="brand" href="../index.php"><span class="brand-mark"><i></i><i></i><i></i></span><span class="brand-copy"><strong>پرچم سرخ</strong><small>همراهی داوطلبانه</small></span></a><div class="header-actions"><span class="role-chip">همراه‌یار</span><?php if (Auth::hasRole('seeker')): ?><a class="header-link" href="../requests/index.php">درخواست‌های من ←</a><?php endif; ?><form method="post" action="../auth/logout.php"><input type="hidden" name="_token" value="<?=e($csrf)?>"><button class="header-link" type="submit">خروج</button></form></div></header>
<main class="content"><section class="hero"><div class="hero-copy"><div class="eyebrow">پنل همراه‌یار</div><h1>هم‌مسیر کسی شو.</h1><p>درخواست‌های باز اردبیل را ببین؛ با پذیرش هر درخواست، توافق و گفت‌وگوی خصوصی فوراً فعال می‌شود.</p></div></section>
<?php if($avatarPath===''):?><section class="panel driver-avatar-required"><h2>عکس پروفایل همراه‌یار الزامی است</h2><p>برای پذیرش درخواست و نمایش عکس به همراه‌جو، ابتدا عکس واضح خودت را ثبت کن.</p><a href="../profile/avatar.php">ثبت عکس پروفایل</a></section><?php endif;?>
<?php if(is_array($flash)):?><p class="action-message <?=e((string)($flash['type']??'error'))?>"><?=e((string)($flash['message']??''))?></p><script>window.addEventListener('DOMContentLoaded',()=>window.alert(<?=json_encode((string)($flash['message']??''),JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>));</script><?php endif;?>

<?php if($helperContract && !$helperContractAccepted):?>
<div id="helper-contract-modal" class="contract-modal" hidden role="dialog" aria-modal="true" aria-labelledby="helper-contract-title">
 <div class="contract-modal-card">
  <button type="button" class="contract-modal-close" aria-label="بستن" data-contract-close>×</button>
  <p class="contract-warning">هنوز متن توافق‌نامه را امضا نکرده‌ای.</p>
  <h2 id="helper-contract-title"><?=e((string)$helperContract['title'])?></h2>
  <div class="contract-modal-body"><?=nl2br(e((string)$helperContract['body']))?></div>
  <form method="post" action="../actions/accompaniment.php">
   <input type="hidden" name="_token" value="<?=e($csrf)?>">
   <input type="hidden" name="action" value="accept_contract">
   <button type="submit" class="accept-request-button">امضا می‌کنم و می‌پذیرم</button>
   <button type="button" class="cancel-agreement-button" data-contract-close>فعلاً نه</button>
  </form>
 </div>
</div>
<style>
.contract-modal[hidden]{display:none}.contract-modal{position:fixed;inset:0;z-index:9999;background:rgba(12,25,20,.72);display:flex;align-items:center;justify-content:center;padding:16px}.contract-modal-card{position:relative;background:#fff;color:#20352b;width:min(680px,100%);max-height:90vh;overflow:auto;border-radius:18px;padding:24px;box-shadow:0 20px 70px rgba(0,0,0,.3)}.contract-modal-card h2{margin:8px 0 16px}.contract-modal-body{white-space:normal;line-height:2.1;font-size:14px;border:1px solid #e3ebe6;border-radius:12px;padding:16px;margin:12px 0 20px}.contract-warning{color:#a33b2f;font-weight:700}.contract-modal-close{position:absolute;left:14px;top:10px;border:0;background:#f1f4f2;border-radius:50%;width:36px;height:36px;font-size:24px;cursor:pointer}.contract-modal-card form{display:flex;gap:10px;flex-wrap:wrap}.contract-modal-card button{cursor:pointer;padding:12px 18px;border:0;border-radius:10px}.contract-modal-card .accept-request-button{background:#176b43;color:white}.contract-modal-card .cancel-agreement-button{background:#edf1ee;color:#34443a}
</style>
<script>
document.addEventListener('DOMContentLoaded',function(){
 const modal=document.getElementById('helper-contract-modal');
 if(!modal)return;
 const open=()=>{modal.hidden=false;document.body.style.overflow='hidden';};
 const close=()=>{modal.hidden=true;document.body.style.overflow='';};
 document.querySelectorAll('.interest-form input[name="action"][value="accept"]').forEach(function(input){
  input.form.addEventListener('submit',function(event){event.preventDefault();open();});
 });
 modal.querySelectorAll('[data-contract-close]').forEach(button=>button.addEventListener('click',close));
 modal.addEventListener('click',event=>{if(event.target===modal)close();});
});
</script>
<?php endif;?>
<?php if(!$vehicles):?><section class="panel"><h2>خودروی تأییدشده نداری</h2><p>برای اعلام آمادگی، ابتدا اطلاعات خودرو را ثبت کن و مدارک را از طریق بله برای مدیریت بفرست تا حساب رانندگی بررسی شود.</p><a href="../profile/vehicle.php?panel=helper">خودرو من و ثبت خودروی جدید</a></section><?php endif;?>
<section class="browse-section"><div class="section-heading"><div><h2>حرکت‌های قابل همراهی</h2><p><?=count($movements)?> حرکت باز</p></div></div><div class="movement-list">
<?php foreach($movements as $m):?><article class="movement-card"><div class="card-top"><div class="movement-badge"><strong><?= $m['direction']==='out'?'حرکت رفت':'حرکت برگشت'?></strong><small><?=e($m['request_code'])?></small></div><span class="availability">در انتظار همراه‌یار</span></div><div class="route-display"><div class="route-point"><small>مبدأ</small><strong><?=e($m['origin_label'])?></strong></div><div class="route-connector">←</div><div class="route-point"><small>مقصد</small><strong><?=e($m['destination_label'])?></strong></div></div><div class="movement-facts"><span><time class="departure-time" data-value="<?=e((string)$m['departure_at'])?>"><?=e((string)$m['departure_at'])?></time></span><span><?= (int)$m['people_count']?> نفر همراه‌جو</span></div><?php if($m['origin_latitude']!==null && $m['origin_longitude']!==null):?><div class="helper-route-actions"><a target="_blank" rel="noopener" href="https://nshn.ir/?destination=<?=rawurlencode($m['origin_latitude'].','.$m['origin_longitude'])?>">مسیریابی تا مبدأ / محل سوارشدن</a></div><?php endif;?><?php if($m['notes']):?><p><?=e($m['notes'])?></p><?php endif;?>
<?php if($vehicles && $avatarPath!==''):?><form method="post" action="../actions/accompaniment.php" class="interest-form"><input type="hidden" name="_token" value="<?=e($csrf)?>"><input type="hidden" name="action" value="accept"><input type="hidden" name="movement_id" value="<?=(int)$m['id']?>"><label>خودروی مورد استفاده <select name="vehicle_id" required><?php foreach($vehicles as $v):?><option value="<?=(int)$v['id']?>"><?=e($v['manufacturer'].' '.$v['model'].' — '.$v['color'])?> (ظرفیت <?=(int)$v['seat_capacity']?>)</option><?php endforeach;?></select></label> <button type="submit" class="accept-request-button">پذیرش درخواست و شروع هماهنگی</button></form><?php elseif($vehicles):?><p class="avatar-required-inline"><a href="../profile/avatar.php">برای پذیرش درخواست، ابتدا عکس پروفایل را ثبت کن.</a></p><?php endif;?></article><?php endforeach;?>
<?php if(!$movements):?><p class="empty-state">در حال حاضر حرکت باز و قابل همراهی وجود ندارد.</p><?php endif;?></div></section><?php
$activeQ=$pdo->prepare("SELECT a.id agreement_id,a.status,a.requester_id,m.id movement_id,m.origin_label,m.destination_label,m.origin_latitude,m.origin_longitude,m.destination_latitude,m.destination_longitude,m.departure_at,r.request_code,u.first_name,u.last_name,u.avatar_path requester_avatar FROM accompaniment_agreements a JOIN accompaniment_movements m ON m.id=a.movement_id JOIN accompaniment_requests r ON r.id=m.request_id JOIN users u ON u.id=a.requester_id WHERE a.helper_id=? AND a.status IN ('agreed','in_progress') ORDER BY a.id DESC");
$activeQ->execute([$uid]);$activeAgreements=$activeQ->fetchAll();
?>
<section class="browse-section"><div class="section-heading"><h2>همراهی‌های تأییدشده</h2></div>
<?php foreach($activeAgreements as $a):?>
<article class="active-agreement" id="agreement-<?=(int)$a['agreement_id']?>"><?php if(!empty($a['requester_avatar'])):?><div class="agreement-person-photo"><img src="<?=e((string)$a['requester_avatar'])?>" alt="عکس همراه‌جو"></div><?php endif;?><strong><?=e($a['request_code'])?> — <?=e($a['first_name'].' '.$a['last_name'])?></strong>
<p><?=e($a['origin_label'])?> ← <?=e($a['destination_label'])?> | <time class="departure-time" data-value="<?=e((string)$a['departure_at'])?>"><?=e((string)$a['departure_at'])?></time></p>
<div class="helper-route-actions">
<a target="_blank" rel="noopener" href="https://nshn.ir/?destination=<?=rawurlencode((string)$a['origin_latitude'].','.(string)$a['origin_longitude'])?>">مسیریابی تا همراه‌جو</a>
<?php if($a['destination_latitude']!==null && $a['destination_longitude']!==null):?>
<a target="_blank" rel="noopener" href="https://nshn.ir/?destination=<?=rawurlencode((string)$a['destination_latitude'].','.(string)$a['destination_longitude'])?>">مسیریابی تا مقصد این حرکت</a>
<?php endif;?>
</div>
<?php if($a['status']==='agreed'):?><form method="post" action="../actions/accompaniment.php"><input type="hidden" name="_token" value="<?=e($csrf)?>"><input type="hidden" name="action" value="start"><input type="hidden" name="agreement_id" value="<?=(int)$a['agreement_id']?>"><button type="submit" class="accept-request-button">تأیید سوارشدن و شروع همراهی</button></form><?php else:?><form method="post" action="../actions/accompaniment.php"><input type="hidden" name="_token" value="<?=e($csrf)?>"><input type="hidden" name="action" value="complete"><input type="hidden" name="agreement_id" value="<?=(int)$a['agreement_id']?>"><button type="submit" class="accept-request-button">تأیید پیاده‌شدن و پایان همراهی</button></form><?php endif;?>
<form method="post" action="../actions/accompaniment.php" onsubmit="return confirm('آیا از لغو این توافق مطمئنی؟ همراه‌جو مطلع خواهد شد.');"><input type="hidden" name="_token" value="<?=e($csrf)?>"><input type="hidden" name="action" value="cancel_agreement"><input type="hidden" name="agreement_id" value="<?=(int)$a['agreement_id']?>"><button type="submit" class="cancel-agreement-button">لغو توافق</button></form>
<?php $chatQ=$pdo->prepare("SELECT c.id,c.message,c.sender_id,c.created_at,u.first_name FROM accompaniment_chat_messages c JOIN users u ON u.id=c.sender_id WHERE c.agreement_id=? ORDER BY c.id ASC LIMIT 100");$chatQ->execute([(int)$a['agreement_id']]);$chatRows=$chatQ->fetchAll();$lastChatId=$chatRows?(int)end($chatRows)['id']:0;?>
<div class="chat-panel" data-agreement-id="<?=(int)$a['agreement_id']?>" data-csrf="<?=e($csrf)?>" data-user-id="<?=$uid?>" data-last-id="<?=$lastChatId?>"><h4>گفت‌وگوی هماهنگی با همراه‌جو</h4><div class="chat-quick-messages" aria-label="پیام‌های آماده"></div><div class="chat-messages">
<?php foreach($chatRows as $msg):?><div class="chat-message <?=((int)$msg['sender_id']===$uid?'mine':'')?>" data-message-id="<?=(int)$msg['id']?>"><?=e($msg['message'])?><small><?=e($msg['first_name'])?> · <time class="jalali-date-time" data-value="<?=e((string)$msg['created_at'])?>"><?=e((string)$msg['created_at'])?></time></small></div><?php endforeach;?>
</div><form class="chat-compose"><input name="message" maxlength="1000" required placeholder="پیام دلخواه برای همراه‌جو..."><button type="submit">ارسال</button></form></div>
<?php if(!empty($noticesByAgreement[(int)$a['agreement_id']])):?><section class="agreement-notifications"><h4>اعلان‌های این همراهی</h4><?php foreach($noticesByAgreement[(int)$a['agreement_id']] as $notice):?><article><strong><?=e((string)$notice['title'])?></strong><p><?=e((string)$notice['body'])?></p><small><time class="jalali-date-time" data-value="<?=e((string)$notice['created_at'])?>"><?=e((string)$notice['created_at'])?></time></small></article><?php endforeach;?></section><?php endif;?></article><?php endforeach;?>
<?php if(!$activeAgreements):?><p>هنوز همراهی تأییدشده‌ای نداری.</p><?php endif;?></section>
<?php
$completedQ=$pdo->prepare("SELECT a.id,a.completed_at,a.received_amount,a.requester_payment_status,a.payment_confirmation_status,m.origin_label,m.destination_label,m.departure_at,r.request_code,u.first_name,u.last_name,u.avatar_path requester_avatar,ar.rating AS submitted_rating,ar.comment AS submitted_comment FROM accompaniment_agreements a JOIN accompaniment_movements m ON m.id=a.movement_id JOIN accompaniment_requests r ON r.id=m.request_id JOIN users u ON u.id=a.requester_id LEFT JOIN accompaniment_reviews ar ON ar.agreement_id=a.id AND ar.reviewer_id=a.helper_id WHERE a.helper_id=? AND a.status='completed' ORDER BY a.completed_at DESC LIMIT 50");
$completedQ->execute([$uid]);$completedAgreements=$completedQ->fetchAll();
?>
<section class="browse-section"><div class="section-heading"><h2>همراهی‌های پایان‌یافته</h2></div>
<?php foreach($completedAgreements as $a):?><article class="movement-card"><?php if(!empty($a['requester_avatar'])):?><div class="agreement-person-photo"><img src="<?=e((string)$a['requester_avatar'])?>" alt="عکس همراه‌جو"></div><?php endif;?><strong><?=e($a['request_code'])?></strong><p><?=e($a['origin_label'])?> ← <?=e($a['destination_label'])?></p><p>همراه‌جو: <?=e($a['first_name'].' '.$a['last_name'])?> | پایان: <time class="jalali-date-time" data-value="<?=e((string)$a['completed_at'])?>"><?=e((string)$a['completed_at'])?></time></p><?php if($a['requester_payment_status']==='paid' && $a['payment_confirmation_status']==='pending'):?><div class="payment-confirm-panel"><strong>همراه‌جو مبلغ <?=number_format((int)$a['received_amount'])?> تومان را پرداخت‌شده اعلام کرده است.</strong><p>آیا این مبلغ را دریافت کردی؟</p><form method="post" action="../actions/accompaniment.php"><input type="hidden" name="_token" value="<?=e($csrf)?>"><input type="hidden" name="action" value="payment_received"><input type="hidden" name="agreement_id" value="<?=(int)$a['id']?>"><button type="submit" class="accept-request-button">تأیید دریافت مبلغ</button></form><form method="post" action="../actions/accompaniment.php" onsubmit="return confirm('گزارش می‌کنی که مبلغ را دریافت نکرده‌ای؟');"><input type="hidden" name="_token" value="<?=e($csrf)?>"><input type="hidden" name="action" value="payment_not_received"><input type="hidden" name="agreement_id" value="<?=(int)$a['id']?>"><button type="submit" class="cancel-agreement-button">گزارش عدم دریافت مبلغ</button></form></div><?php elseif($a['payment_confirmation_status']==='confirmed'):?><p class="payment-confirmed-note">دریافت مبلغ توسط همراه‌یار تأیید شده است.</p><?php elseif($a['payment_confirmation_status']==='disputed'):?><p class="payment-disputed-note">همراه‌یار اعلام کرده مبلغ را دریافت نکرده است.</p><?php endif;?><?php if($a['submitted_rating']!==null):?><div class="helper-review-saved"><strong>امتیاز ثبت‌شده شما</strong><p><?=str_repeat('★',(int)$a['submitted_rating'])?><?=str_repeat('☆',5-(int)$a['submitted_rating'])?></p><small>این امتیاز نهایی است و امکان ویرایش ندارد.</small></div><?php else:?><form method="post" action="../actions/accompaniment.php" class="passenger-review-form"><input type="hidden" name="_token" value="<?=e($csrf)?>"><input type="hidden" name="action" value="review"><input type="hidden" name="agreement_id" value="<?=(int)$a['id']?>"><label>امتیاز کلی همراه‌جو از ۱ تا ۵<select name="rating" required><option value="" selected disabled>انتخاب ستاره</option><?php for($n=5;$n>=1;$n--):?><option value="<?=$n?>"><?=str_repeat('★',$n)?> (<?=$n?>)</option><?php endfor;?></select></label><fieldset class="review-attributes passenger-review-attributes"><legend>ویژگی‌های همراه‌جو</legend>
<label class="review-attribute"><input type="checkbox" name="passenger_attributes[passenger_punctual]" value="1"><span>خوش‌قول و به‌موقع</span></label>
<label class="review-attribute"><input type="checkbox" name="passenger_attributes[passenger_respectful]" value="1"><span>خوش‌برخورد و محترم</span></label>
<label class="review-attribute"><input type="checkbox" name="passenger_attributes[passenger_responsive]" value="1"><span>هماهنگ و پاسخ‌گو</span></label>
<label class="review-attribute"><input type="checkbox" name="passenger_attributes[passenger_accurate_request]" value="1"><span>ثبت درخواست دقیق</span></label>
<label class="review-attribute"><input type="checkbox" name="passenger_attributes[passenger_grateful]" value="1"><span>قدردان همراه‌یار</span></label>
</fieldset><label>نظر اختیاری<input name="comment" maxlength="1000"></label><button type="submit">ثبت امتیاز همراه‌جو</button></form><?php endif;?></article><?php endforeach;?>
<?php if(!$completedAgreements):?><p>همراهی پایان‌یافته‌ای برای امتیازدهی باقی نمانده است.</p><?php endif;?></section>
<aside class="safety-note"><strong>یادآوری مهم</strong><p>با انتخاب «پذیرش درخواست»، توافق فوراً ثبت می‌شود و گفت‌وگوی خصوصی برای هماهنگی فعال خواهد شد. پرداخت اجباری ممنوع است.</p></aside></main></div><script type="application/json" id="app-notifications"><?=json_encode($bellNotifications,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?></script><script src="/assets/js/chat-live.js?v=20261202-live-chat-r1" defer></script><script src="/assets/js/app-shell.js?v=20261202-user-profile-r2" defer></script>
<script src="/assets/js/fa-date-time.js?v=20261226-jalali-helper-r1"></script>
<script>
document.querySelectorAll('.departure-time, .jalali-date-time').forEach(function(node){
 const raw=node.dataset.value||'';
 const date=window.ParchamDateTime?.formatJalali(raw.slice(0,10));
 const time=window.ParchamDateTime?.formatTime(raw.slice(11,16));
 if(date) node.textContent=date+(time?' · ساعت '+time:'');
});
</script>
</body></html>