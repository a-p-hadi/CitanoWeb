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
    <div class="invite-ticket">
        <svg aria-hidden="true" viewBox="0 0 570 114" preserveAspectRatio="none">
            <path vector-effect="non-scaling-stroke" d="M25 2 H545 Q551 2 553 7 Q556 14 564 17 Q568 18 568 23 V42
                C546 46 546 68 568 72 V91 Q568 96 564 97 Q556 100 553 107 Q551 112 545 112 H25
                Q19 112 17 107 Q14 100 6 97 Q2 96 2 91 V72 C24 68 24 46 2 42 V23
                Q2 18 6 17 Q14 14 17 7 Q19 2 25 2 Z"/>
        </svg>
        <?php if (!empty($row['invitee_discount_percent'])): ?>
            <strong class="invite-percent"><bdi><?= $number($row['invitee_discount_percent']) ?></bdi><bdi>٪</bdi></strong>
        <?php else: ?>
            <strong><?= esc_html($discount) ?></strong>
        <?php endif ?>
        <span>تخفیف برای اولین<br>نوبت دوستانتان</span>
    </div>
    <?php endif ?>
    <h2>معرفی موفق چیست؟</h2>
    <p>دوستانتان با لینک شما نوبت بگیرند و به آرایشگاه مراجعه کنند.</p>
    <p role="status" hidden></p>
    <input type="text" dir="ltr" aria-label="لینک دعوت شخصی" readonly hidden>
    <button type="button">شرکت در کمپین</button>
</dialog>
