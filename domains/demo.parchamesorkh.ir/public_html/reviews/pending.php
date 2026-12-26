<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireLogin();

function pending_review_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$pendingReviews = Auth::pendingReviews();
$csrfToken = Csrf::token();
$flash = $_SESSION['action_flash'] ?? null;
unset($_SESSION['action_flash']);
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#8f1424">
<title>ثبت امتیاز همراهی | پرچم سرخ</title>
<link rel="stylesheet" href="/assets/css/app-shell.css">
<style>
*{box-sizing:border-box}body{margin:0;font-family:Tahoma,Arial,sans-serif;background:#f3f4f2;color:#26332c}.review-lock{position:fixed;inset:0;z-index:99999;background:rgba(15,24,19,.78);display:flex;align-items:center;justify-content:center;padding:16px;overflow:auto}.review-dialog{width:min(720px,100%);max-height:94vh;overflow:auto;background:#fff;border-radius:20px;padding:24px;box-shadow:0 24px 80px rgba(0,0,0,.32)}h1{font-size:23px;margin:0 0 8px;color:#8f1424}.lead{line-height:2;color:#5e6b63;margin:0 0 18px}.review-card{border:1px solid #e4e9e5;border-radius:14px;padding:18px;margin:14px 0}.review-card h2{font-size:17px;margin:0 0 8px}.trip-meta{font-size:13px;line-height:2;color:#647168;margin:0 0 14px}.field{display:block;margin:12px 0}.field span,.review-card legend{display:block;font-weight:700;margin-bottom:7px}.field input,.field select,.field textarea{width:100%;padding:11px;border:1px solid #cfd8d1;border-radius:9px;font:inherit;background:#fff}.field textarea{min-height:70px}.traits{display:flex;gap:12px;flex-wrap:wrap;border:1px solid #e5e9e6;border-radius:10px;padding:12px;margin:12px 0}.traits label{font-size:13px}.submit{background:#176b43;color:#fff;border:0;border-radius:10px;padding:12px 20px;font:inherit;font-weight:700;cursor:pointer}.warning{background:#fff4e5;color:#8a4b12;padding:11px 14px;border-radius:10px;line-height:1.9}.logout{display:inline-block;margin-top:12px;color:#7a3434}.empty{padding:24px;text-align:center;line-height:2}
</style>
</head>
<body>
<div class="review-lock">
 <main class="review-dialog" role="dialog" aria-modal="true" aria-labelledby="review-title">
  <h1 id="review-title">امتیازدهی همراهی قبلی الزامی است</h1>
  <p class="lead">برای ادامه استفاده از پرچم سرخ، لطفاً امتیاز تمام همراهی‌های پایان‌یافته را ثبت کن. پس از ثبت همه موارد، دسترسی به بخش‌های سامانه خودکار آزاد می‌شود.</p>
  <?php if (is_array($flash) && !empty($flash['message'])): ?><p class="warning"><?=pending_review_e((string)$flash['message'])?></p><?php endif; ?>
  <?php if ($pendingReviews === []): ?>
   <div class="empty"><strong>همه امتیازها ثبت شده‌اند.</strong><p>اکنون می‌توانی به سامانه برگردی.</p><a class="submit" href="/index.php">ادامه</a></div>
  <?php else: ?>
   <?php foreach ($pendingReviews as $review): ?>
    <section class="review-card">
     <h2><?=pending_review_e((string)$review['reviewee_name'])?></h2>
     <p class="trip-meta">درخواست <?=pending_review_e((string)$review['request_code'])?> · <?=pending_review_e((string)$review['origin_label'])?> ← <?=pending_review_e((string)$review['destination_label'])?> · <?=pending_review_e((string)$review['completed_at'])?></p>
     <form method="post" action="/actions/accompaniment.php">
      <input type="hidden" name="_token" value="<?=pending_review_e($csrfToken)?>">
      <input type="hidden" name="action" value="review">
      <input type="hidden" name="agreement_id" value="<?=(int)$review['id']?>">
      <label class="field"><span>امتیاز کلی از ۱ تا ۵</span>
       <select name="rating" required><option value="" selected disabled>انتخاب ستاره</option><?php for($star=5;$star>=1;$star--):?><option value="<?=$star?>"><?=str_repeat('★',$star)?> (<?=$star?>)</option><?php endfor;?></select>
      </label>
      <?php if ($review['reviewer_role'] === 'seeker'): ?>
       <label class="field"><span>وضعیت پرداخت داوطلبانه</span><select name="payment_choice" required><option value="" selected disabled>انتخاب کن</option><option value="not_paid">پرداختی انجام ندادم</option><option value="paid">مبلغی پرداخت کردم</option></select></label>
       <label class="field"><span>مبلغ پرداخت‌شده به تومان (در صورت انتخاب پرداخت کردم)</span><input type="text" name="amount" inputmode="numeric" maxlength="10" placeholder="مثلاً ۵۰۰۰۰"></label>
       <fieldset class="traits"><legend>ویژگی‌های همراه‌یار</legend>
        <?php foreach(['good_manner'=>'خوش‌اخلاق','clean_vehicle'=>'خودروی تمیز','punctual'=>'وقت‌شناس','trustworthy'=>'قابل اعتماد','kind_companion'=>'همراه نیکوکار','comfortable_temperature'=>'ماشین خوش‌دما'] as $key=>$label):?><label><input type="checkbox" name="attributes[<?=$key?>]" value="1"> <?=$label?></label><?php endforeach;?>
       </fieldset>
      <?php else: ?>
       <fieldset class="traits"><legend>ویژگی‌های همراه‌جو</legend>
        <?php foreach(['passenger_punctual'=>'خوش‌قول و به‌موقع','passenger_respectful'=>'خوش‌برخورد و محترم','passenger_responsive'=>'هماهنگ و پاسخ‌گو','passenger_accurate_request'=>'ثبت درخواست دقیق','passenger_grateful'=>'قدردان همراه‌یار'] as $key=>$label):?><label><input type="checkbox" name="passenger_attributes[<?=$key?>]" value="1"> <?=$label?></label><?php endforeach;?>
       </fieldset>
      <?php endif; ?>
      <label class="field"><span>توضیح (اختیاری)</span><textarea name="comment" maxlength="1000"></textarea></label>
      <button class="submit" type="submit">ثبت امتیاز این همراهی</button>
     </form>
    </section>
   <?php endforeach; ?>
  <?php endif; ?>
  <a class="logout" href="/auth/logout.php">خروج از حساب</a>
 </main>
</div>
<script>
document.querySelectorAll('form').forEach(function(form){
 const choice=form.querySelector('[name="payment_choice"]');
 const amount=form.querySelector('[name="amount"]');
 if(!choice||!amount)return;
 const sync=function(){amount.required=choice.value==='paid';};
 choice.addEventListener('change',sync);sync();
});
</script>
</body>
</html>
