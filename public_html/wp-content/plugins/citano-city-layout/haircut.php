<?php
defined('ABSPATH') || exit;
$page = citcity_page();
$groups = [];
foreach (ctseo_landing_rows($page) as $row) $groups[$row['city']][] = $row;
?>
<!doctype html><html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><?php wp_head(); ?></head><body <?php body_class(); ?> dir="rtl"><?php wp_body_open(); block_template_part('header'); ?>
<main id="main" class="hc-page">
<nav aria-label="مسیر صفحه"><a href="<?php echo esc_url(home_url('/barber/')); ?>">آرایشگاه‌ها</a> / خدمات / <span aria-current="page">کوتاهی موی مردانه</span></nav>
<?php require __DIR__ . '/haircut-intro.php'; ?>
<header class="hc-hero hc-booking-panel">
    <div class="hc-booking-copy">
        <span class="hc-booking-calendar" aria-hidden="true"><img src="<?php echo esc_url(plugins_url('calendar.png', __FILE__)); ?>" alt="" width="20" height="20"></span>
        <h1>نوبت کوتاهی موی مردانه</h1>
        <h2>انتخاب سالن و آرایشگر در شهر شما</h2>
        <p>ابتدا شهر و ارائه‌دهندهٔ مناسب را انتخاب کنید. این فهرست بر اساس خدمات ثبت‌شده در سیتانو ساخته می‌شود.</p>
    </div>
    <div class="hc-booking-actions">
        <a class="hc-booking-search" href="<?php echo esc_url(home_url('/barber/')); ?>"><span>جست‌وجو در فهرست سالن‌ها و آرایشگرها</span><span class="hc-booking-search-icon" aria-hidden="true"></span></a>
        <a class="hc-booking-download" href="<?php echo esc_url(home_url('/download/citano')); ?>"><span>دریافت اپلیکیشن سیتانو</span><span class="hc-booking-download-icon" aria-hidden="true">↓</span></a>
        <p class="hc-booking-app-note"><span class="hc-booking-phone" aria-hidden="true"></span>انتخاب زمان و ثبت نوبت نهایی در اپلیکیشن سیتانو انجام می‌شود.</p>
    </div>
</header>
<section class="hc-bottom" aria-labelledby="hc-booking-steps">
    <h2 id="hc-booking-steps">مراحل رزرو</h2>
    <div class="hc-bottom-grid">
        <article class="hc-bottom-card">
            <span class="hc-bottom-icon" aria-hidden="true">✂</span>
            <div><h3>پیش از رزرو کوتاهی موی مردانه</h3><p>نمونه‌کارهای کوتاهی، مدل دلخواه و خدمات همراه را در پروفایل بررسی کنید. کوتاهی با ماشین یا خدمات ترکیبی ممکن است عنوان جداگانه‌ای داشته باشند.</p></div>
        </article>
        <article class="hc-bottom-card">
            <span class="hc-bottom-icon" aria-hidden="true"><img src="<?php echo esc_url(plugins_url('calendar.png', __FILE__)); ?>" alt="" width="18" height="18"></span>
            <div><h3>چگونه نوبت را نهایی کنیم؟</h3><p>پروفایل گزینهٔ موردنظرتان را باز کنید. در اپلیکیشن سیتانو خدمت و زمان در دسترس را انتخاب و جزئیات را پیش از تأیید بررسی کنید.</p></div>
        </article>
    </div>
    <p class="hc-bottom-note"><span aria-hidden="true">ⓘ</span> نمایش نام در این صفحه، تضمین نوبت خالی یا رتبه‌بندی کیفیت نیست.</p>
</section>
<section class="hc-bottom hc-bottom-guides" aria-labelledby="hc-next-guides">
    <h2 id="hc-next-guides">راهنمای قدم بعدی</h2>
    <div class="hc-bottom-grid">
    <?php foreach (['how-to-book'=>'▤','haircut-model'=>'▱'] as $key=>$icon) {
        $guide=ctseo_guide($key);
        if (ctseo_guide_live($guide)) { ?>
        <a class="hc-bottom-card hc-bottom-guide" href="<?php echo esc_url(home_url($guide['path'])); ?>">
            <span class="hc-bottom-icon" aria-hidden="true"><?php echo esc_html($icon); ?></span>
            <span><strong><?php echo esc_html($guide['title']); ?></strong><small>مطالعهٔ راهنما</small></span>
        </a>
    <?php }} ?>
    </div>
</section>
</main>
<?php block_template_part('footer-about'); wp_footer(); ?></body></html>
