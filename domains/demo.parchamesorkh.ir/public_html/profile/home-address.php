<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/_app-bootstrap.php';
header('Content-Type: text/html; charset=UTF-8');
Auth::requireApproved();
function home_e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$uid = (int) Auth::id();
$pdo = Database::connection();
$error = '';
$success = '';
$q = $pdo->prepare('SELECT home_address, home_lat, home_lng FROM users WHERE id=? LIMIT 1');
$q->execute([$uid]);
$home = $q->fetch(PDO::FETCH_ASSOC) ?: ['home_address'=>'','home_lat'=>null,'home_lng'=>null];
if (Http::method() === 'POST') {
    if (!Csrf::verify(Http::postString('_token', 128))) { http_response_code(419); exit('درخواست معتبر نیست.'); }
    try {
        $action = Http::postString('form_action', 20);
        if ($action === 'clear') {
            $pdo->prepare('UPDATE users SET home_address=NULL, home_lat=NULL, home_lng=NULL, updated_at=NOW() WHERE id=?')->execute([$uid]);
            $home = ['home_address'=>'','home_lat'=>null,'home_lng'=>null];
            $success = 'آدرس خانه حذف شد.';
        } else {
            $address = trim(Http::postString('home_address', 255));
            $lat = Http::postString('home_lat', 30);
            $lng = Http::postString('home_lng', 30);
            if ($address === '' || !is_numeric($lat) || !is_numeric($lng)) throw new InvalidArgumentException('نشانی و نقطه خانه را روی نقشه مشخص کن.');
            $latValue = (float)$lat; $lngValue = (float)$lng;
            if ($latValue < 38.13 || $latValue > 38.36 || $lngValue < 48.13 || $lngValue > 48.47) throw new InvalidArgumentException('نقطه انتخابی باید داخل محدوده اردبیل باشد.');
            $pdo->prepare('UPDATE users SET home_address=?, home_lat=?, home_lng=?, updated_at=NOW() WHERE id=?')->execute([mb_substr($address,0,255),$latValue,$lngValue,$uid]);
            $home = ['home_address'=>$address,'home_lat'=>$latValue,'home_lng'=>$lngValue];
            $success = 'آدرس خانه ذخیره شد.';
        }
    } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
}
$csrf = Csrf::token();
$hasHome = !empty($home['home_address']) && $home['home_lat'] !== null && $home['home_lng'] !== null;
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#176b43"><title>آدرس خانه | پرچم سرخ</title>
<link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg">
<link rel="stylesheet" href="/assets/css/app-shell.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
<style>
body{margin:0;background:#f5f7f5;color:#26382d;font-family:Tahoma,sans-serif}.home-address-page{width:min(760px,calc(100% - 28px));margin:28px auto 110px}.home-address-card{background:#fff;border:1px solid #e3ebe5;border-radius:18px;padding:22px;box-shadow:0 8px 26px #1c3b2710}.home-address-card h1{font-size:21px;margin:0 0 8px}.home-address-card p{font-size:12px;line-height:2;color:#718078}.home-address-card label{display:block;font-size:12px;font-weight:bold;margin:16px 0 8px}.home-address-card input{width:100%;box-sizing:border-box;border:1px solid #dce5de;border-radius:10px;padding:12px;font:inherit}.home-address-map{height:330px;border-radius:13px;overflow:hidden;margin:12px 0}.home-address-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}.home-address-actions button,.home-address-actions a{border:0;border-radius:10px;padding:11px 16px;background:#176b43;color:white;text-decoration:none;font:inherit;font-size:12px;cursor:pointer}.home-address-actions .secondary{background:#eef4ef;color:#176b43}.home-address-message{padding:10px;border-radius:9px;background:#eff8f0;color:#176b43;font-size:12px}.home-address-error{background:#fff1f1;color:#a8172a}@media(max-width:560px){.home-address-card{padding:15px}.home-address-map{height:280px}}
</style>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js" defer></script>
</head>
<body data-app-auth="1" data-app-roles="<?= home_e(implode(',', Auth::roles())) ?>">
<main class="home-address-page">
<section class="home-address-card">
<h1>آدرس خانه من</h1>
<p>نقطه خانه را روی نقشه انتخاب کن و نشانی را ذخیره کن. این آدرس فقط برای پیش‌فرض‌کردن مبدأ رفت یا مقصد برگشت استفاده می‌شود و برای دیگر کاربران نمایش داده نمی‌شود.</p>
<?php if ($success !== ''): ?><div class="home-address-message"><?= home_e($success) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="home-address-message home-address-error"><?= home_e($error) ?></div><?php endif; ?>
<form method="post" id="home-address-form">
<input type="hidden" name="_token" value="<?= home_e($csrf) ?>">
<input type="hidden" name="form_action" value="save">
<label for="home_address">نشانی خانه</label>
<input id="home_address" name="home_address" maxlength="255" required value="<?= home_e((string)($home['home_address'] ?? '')) ?>" placeholder="نشانی خانه یا توضیح محل">
<input type="hidden" id="home_lat" name="home_lat" value="<?= $hasHome ? home_e((string)$home['home_lat']) : '' ?>">
<input type="hidden" id="home_lng" name="home_lng" value="<?= $hasHome ? home_e((string)$home['home_lng']) : '' ?>">
<label>موقعیت خانه روی نقشه</label>
<div id="home-address-map" class="home-address-map"></div>
<p id="home-map-status">برای انتخاب موقعیت، روی نقشه بزن.</p>
<div class="home-address-actions"><button type="submit">ذخیره آدرس خانه</button><a class="secondary" href="/profile/index.php">بازگشت به پروفایل</a></div>
</form>
<?php if ($hasHome): ?><form method="post" onsubmit="return confirm('آدرس خانه حذف شود؟')"><input type="hidden" name="_token" value="<?= home_e($csrf) ?>"><input type="hidden" name="form_action" value="clear"><div class="home-address-actions"><button class="secondary" type="submit">حذف آدرس ذخیره‌شده</button></div></form><?php endif; ?>
</section>
</main>
<script src="/assets/js/app-shell.js" defer></script>
<script>
window.addEventListener('load',function(){
 if(!window.L)return;
 const start=[38.25384,48.30608], lat=document.getElementById('home_lat'),lng=document.getElementById('home_lng'),address=document.getElementById('home_address'),status=document.getElementById('home-map-status');
 const initial=lat.value&&lng.value?[Number(lat.value),Number(lng.value)]:start;
 const map=L.map('home-address-map',{scrollWheelZoom:false}).setView(initial,15);
 L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(map);
 let marker=L.marker(initial,{draggable:true}).addTo(map);
 const setPoint=async point=>{
  if(point.lat<38.13||point.lat>38.36||point.lng<48.13||point.lng>48.47){status.textContent='نقطه باید داخل محدوده اردبیل باشد.';return}
  lat.value=point.lat.toFixed(7);lng.value=point.lng.toFixed(7);marker.setLatLng(point);
  status.textContent='موقعیت خانه انتخاب شد: '+lat.value+'، '+lng.value;
  try{const response=await fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=fa&lat='+encodeURIComponent(lat.value)+'&lon='+encodeURIComponent(lng.value));if(response.ok){const data=await response.json();if(data.display_name)address.value=data.display_name.split(',').slice(0,4).join('،').trim().slice(0,255)}}catch(_){}
 };
 map.on('click',e=>setPoint(e.latlng));marker.on('dragend',e=>setPoint(e.target.getLatLng()));
 if(lat.value&&lng.value)status.textContent='موقعیت خانه ذخیره‌شده روی نقشه مشخص است.';
});
</script>
</body></html>