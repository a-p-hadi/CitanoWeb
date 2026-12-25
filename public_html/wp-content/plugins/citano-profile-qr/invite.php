<?php
defined('ABSPATH') || exit;
$discount = !empty($row['invitee_discount_percent']) ? $number($row['invitee_discount_percent']).'٪'
    : (!empty($row['invitee_discount_amount_toman']) ? $number($row['invitee_discount_amount_toman']).' تومان' : '');
$reward = $row['discount_percent'] == 100 ? 'رایگان' : 'با '.$number($row['discount_percent']).'٪ تخفیف';
?>
<dialog id="citano-invite" dir="rtl" aria-labelledby="invite-heading" data-id="<?= esc_attr($row['id']) ?>">
    <a class="invite-close" href="<?= esc_url(home_url($profile)) ?>" aria-label="بستن و بازگشت به پروفایل">
        <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M3 21L21 3" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="3"/></svg>
    </a>
    <img src="<?= esc_url(plugins_url('gift.svg', __FILE__)) ?>" width="236" height="164" alt="">
    <h1 id="invite-heading" tabindex="-1" autofocus><?= esc_html($title) ?></h1>
    <p class="invite-reward">با <?= $number($row['threshold']) ?> معرفی موفق، <?= esc_html($row['reward_service_name'].' '.$reward) ?> بگیرید</p>
    <?php if ($discount): ?>
    <div class="invite-ticket"><strong><?= esc_html($discount) ?></strong><span>تخفیف برای اولین<br>نوبت دوستانتان</span></div>
    <?php endif ?>
    <h2>معرفی موفق چیست؟</h2>
    <p>دوستانتان با لینک شما نوبت بگیرند و به آرایشگاه مراجعه کنند.</p>
    <p role="status" hidden></p>
    <input type="text" dir="ltr" aria-label="لینک دعوت شخصی" readonly hidden>
    <button type="button">شرکت در کمپین</button>
</dialog>
