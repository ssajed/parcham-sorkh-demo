<section class="page-heading">
  <div><span class="eyebrow">گزارش و پیگیری</span><h1>گزارش سفرها و امور مالی</h1><p>سوابق حرکت‌ها، وضعیت پذیرش و وضعیت پرداخت داوطلبانه را بررسی کن.</p></div>
</section>
<section class="stats-grid" aria-label="خلاصه مالی">
  <?php foreach ([
    ['همراهی‌های پایان‌یافته', (int)($finance['completed_count'] ?? 0)],
    ['پرداخت اعلام‌شده', (int)($finance['paid_report_count'] ?? 0)],
    ['بدون پرداخت', (int)($finance['not_paid_count'] ?? 0)],
    ['مبلغ تأییدشده (تومان)', number_format((float)($finance['confirmed_amount'] ?? 0))],
    ['مبلغ در انتظار تأیید (تومان)', number_format((float)($finance['pending_amount'] ?? 0))],
    ['مبلغ دارای مغایرت (تومان)', number_format((float)($finance['disputed_amount'] ?? 0))]
  ] as [$label, $value]): ?>
    <article class="stat-card"><div><span class="stat-label"><?= admin_e((string)$label) ?></span><strong class="stat-value"><?= admin_e((string)$value) ?></strong></div></article>
  <?php endforeach; ?>
</section>
<section class="panel">
  <div class="panel-heading"><h2>فیلتر تاریخ ثبت درخواست</h2></div>
  <form method="get" class="field-grid">
    <label class="field"><span>از تاریخ (میلادی)</span><input type="date" name="from" value="<?= admin_e($from) ?>"></label>
    <label class="field"><span>تا تاریخ (میلادی)</span><input type="date" name="to" value="<?= admin_e($to) ?>"></label>
    <div><button class="button button-primary" type="submit">اعمال فیلتر</button> <a class="button button-quiet" href="/admin/trips.php">پاک‌کردن</a></div>
  </form>
</section>
<section class="panel">
  <div class="panel-heading"><h2>سوابق حرکت‌ها</h2><span><?= number_format(count($tripRows)) ?> مورد (حداکثر ۵۰۰ مورد اخیر)</span></div>
  <div class="admin-table-wrap">
  <table class="admin-data-table">
    <thead><tr><th>کد / زمان ثبت</th><th>مسیر / زمان حرکت</th><th>همراه‌جو</th><th>همراه‌یار</th><th>وضعیت حرکت</th><th>وضعیت پرداخت</th></tr></thead>
    <tbody>
    <?php foreach ($tripRows as $trip): ?>
      <?php
        $statusLabels = ['open'=>'در انتظار همراه‌یار','awaiting_confirmation'=>'در انتظار تأیید','agreed'=>'پذیرفته‌شده','in_progress'=>'در حال انجام','completed'=>'پایان‌یافته','cancelled'=>'لغوشده','expired'=>'منقضی‌شده'];
        $paymentLabels = ['paid'=>'پرداخت اعلام شده','not_paid'=>'پرداختی انجام نشده'];
        $paymentStatus = $trip['requester_payment_status'] ? ($paymentLabels[$trip['requester_payment_status']] ?? 'نامشخص') : 'ثبت نشده';
        if ($trip['payment_confirmation_status'] === 'confirmed') $paymentStatus .= ' / تأیید همراه‌یار';
        elseif ($trip['payment_confirmation_status'] === 'disputed') $paymentStatus .= ' / دارای مغایرت';
        elseif ($trip['payment_confirmation_status'] === 'pending') $paymentStatus .= ' / در انتظار تأیید';
      ?>
      <tr>
        <td><?= admin_e((string)$trip['request_code']) ?><small><?= admin_e((string)$trip['request_created_at']) ?></small></td>
        <td><?= admin_e((string)$trip['origin_label']) ?> ← <?= admin_e((string)$trip['destination_label']) ?><small><?= admin_e((string)$trip['departure_at']) ?></small></td>
        <td><?= admin_e(trim((string)$trip['requester_first'].' '.(string)$trip['requester_last'])) ?><small><?= admin_e((string)$trip['requester_mobile']) ?></small></td>
        <td><?= $trip['helper_mobile'] ? admin_e(trim((string)$trip['helper_first'].' '.(string)$trip['helper_last'])) . '<small>' . admin_e((string)$trip['helper_mobile']) . '</small>' : 'هنوز پذیرفته نشده' ?></td>
        <td><?= admin_e($statusLabels[$trip['movement_status']] ?? (string)$trip['movement_status']) ?>
          <?php if ($trip['cancelled_by_role']): ?><small>لغوکننده: <?= admin_e(['seeker'=>'همراه‌جو','helper'=>'همراه‌یار','system'=>'سامانه'][$trip['cancelled_by_role']] ?? 'نامشخص') ?></small><?php endif; ?>
          <?php if ($trip['cancellation_reason']): ?><small><?= admin_e((string)$trip['cancellation_reason']) ?></small><?php endif; ?>
        </td>
        <td><?= admin_e($paymentStatus) ?><?php if ((float)$trip['received_amount'] > 0): ?><small><?= number_format((float)$trip['received_amount']) ?> تومان</small><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$tripRows): ?><tr><td colspan="6">موردی برای نمایش پیدا نشد.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <p class="field-hint">وضعیت فعلی حرکت‌ها و پرداخت‌ها نمایش داده می‌شود. در نسخه بعدی، علت و شخص لغوکننده نیز به‌صورت مستقل در سوابق ثبت خواهد شد؛ سوابق قدیمی این جزئیات را ندارند.</p>
</section>
