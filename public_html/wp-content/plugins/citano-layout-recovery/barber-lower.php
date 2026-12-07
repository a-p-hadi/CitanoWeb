<?php
defined('ABSPATH') || exit;
$steps = [
    ['search', '۱. جست‌وجوی سالن یا آرایشگر', 'شهر و خدمت موردنظرت را انتخاب کن و نتایج را ببین.'],
    ['clipboard', '۲. بررسی پروفایل و خدمات', 'اطلاعات، خدمات و راه‌های دسترسی سالن یا آرایشگر را مشاهده کن.'],
    ['calendar-alt', '۳. انتخاب زمان در اپلیکیشن', 'برای انتخاب خدمت، مشاهده زمان‌های آزاد و ثبت نهایی نوبت، وارد اپلیکیشن سیتانو شو.'],
];
$guides = [
    ['book-alt', 'راهنماهای دریافت نوبت آرایشگاه', 'آشنایی با جست‌وجو، انتخاب سالن و استفاده از خدمات سیتانو.', '/barber/guide/all/', 'مشاهده راهنماها'],
    ['calendar-alt', 'چطور در سیتانو نوبت آرایشگاه بگیریم؟', 'مراحل جست‌وجو، انتخاب خدمت و ثبت نوبت در اپلیکیشن سیتانو را ببین.', '/barber/guide/how-to-book/', 'مطالعه راهنما'],
];
?>
<div class="citano-barber-lower">
    <section class="citano-booking-guide" aria-labelledby="citano-booking-guide-title">
        <div class="citano-booking-guide-content">
            <h2 id="citano-booking-guide-title">راهنمای دریافت نوبت آرایشگاه در سیتانو</h2>
            <p>محدودهٔ جست‌وجو را روی شهر موردنظرت تنظیم کن و با نام سالن، نام آرایشگر یا نوع خدمت جست‌وجو کن. اطلاعات و خدمات ثبت‌شده را در پروفایل بررسی کن و برای ثبت نوبت وارد اپلیکیشن سیتانو شو.</p>
            <ol>
                <?php foreach ($steps as [$icon, $title, $description]) : ?>
                    <li><span class="dashicons dashicons-<?php echo esc_attr($icon); ?>" aria-hidden="true"></span><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($description); ?></p></li>
                <?php endforeach; ?>
            </ol>
        </div>
        <img src="<?php echo esc_url(plugins_url('salon-booking-guide.jpg', __FILE__)); ?>" alt="" width="190" height="135" loading="lazy">
    </section>
    <?php if ($faq_rows) : ?><div class="citano-booking-faq"><?php echo implode('', $faq_rows); ?></div><?php endif; ?>
    <section class="citano-booking-app" aria-labelledby="citano-booking-app-title">
        <svg class="citano-lower-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9 5 4h14l2 5v2a2 2 0 0 1-4 0 2 2 0 0 1-5 0 2 2 0 0 1-5 0 2 2 0 0 1-4 0zM5 13v8h14v-8M10 21v-6h4v6M3 9h18"/></svg>
        <div><h2 id="citano-booking-app-title">صاحب سالن یا آرایشگر هستی؟</h2><p>برای شروع ثبت اطلاعات و مدیریت نوبت‌ها اقدام کن.</p></div>
        <a href="<?php echo esc_url(home_url('/download/citanobarber')); ?>">دریافت سیتانوباربر <span aria-hidden="true">←</span></a>
    </section>
    <section class="citano-booking-next" aria-labelledby="citano-booking-next-title">
        <h2 id="citano-booking-next-title">راهنمای قدم بعدی</h2>
        <div>
            <?php foreach ($guides as [$icon, $title, $description, $path, $label]) : ?>
                <article>
                    <svg class="citano-lower-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <?php if ($icon === 'book-alt') : ?><path d="M12 6v15M12 6C9 3 5 3 2 4v15c3-1 7-1 10 2 3-3 7-3 10-2V4c-3-1-7-1-10 2z"/>
                        <?php else : ?><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18M8 14h1m6 0h1m-8 3h1m6 0h1"/><?php endif; ?>
                    </svg>
                    <h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($description); ?></p><a href="<?php echo esc_url(home_url($path)); ?>"><?php echo esc_html($label); ?> <span aria-hidden="true">←</span></a></article>
            <?php endforeach; ?>
        </div>
    </section>
</div>

