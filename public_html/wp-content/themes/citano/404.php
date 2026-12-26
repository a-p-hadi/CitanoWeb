<?php
defined('ABSPATH') || exit;
$contact = (int) get_option('citano_contact_page_setup_v1');
$actions = [
    'home' => [home_url('/'), 'بازگشت به صفحه اصلی', 'M2 11 12 2l10 9M5 9v12h5v-7h4v7h5V9'],
    'support' => [($contact ? get_permalink($contact) : null) ?: home_url('/contact/'), 'ارتباط با پشتیبانی', 'M3 15v-4a9 9 0 0 1 18 0v5q0 6-9 6M3 11h3v6H3zM21 11h-3v6h3z'],
];
if (function_exists('citano_medical_menu_visible') && citano_medical_menu_visible()) {
    $actions['doctors'] = [home_url('/dr/'), 'مشاهده پزشکان', 'M6 3H4v6a5 5 0 0 0 10 0V3h-2M9 14v2a5 5 0 0 0 10 0v-4M19 8a2 2 0 1 0 .01 0'];
}
$actions['barbers'] = [home_url('/barber/'), 'مشاهده آرایشگران', 'M6 2a3 3 0 1 0 .01 0M6 16a3 3 0 1 0 .01 0M8 7l13 13M8 17 21 4'];
?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('citano-missing'); ?>>
<?php wp_body_open(); ?>
<div class="missing-screen">
<?php block_template_part('header'); ?>
<main id="main" class="missing-main" dir="rtl">
    <img class="missing-art" src="<?= esc_url(get_theme_file_uri('assets/404.png')) ?>" alt="خطای ۴۰۴" width="1920" height="810">
    <h1>اوه! این صفحه پیدا نشد</h1>
    <p>ممکن است آدرس را اشتباه وارد کرده باشید یا صفحه موردنظر جابه‌جا شده باشد.</p>
    <nav aria-label="مسیرهای پیشنهادی">
    <?php foreach ($actions as $key => [$url, $label, $path]): ?>
        <a class="missing-<?= esc_attr($key) ?>" href="<?= esc_url($url) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= esc_attr($path) ?>"/></svg>
            <?= esc_html($label) ?>
        </a>
    <?php endforeach; ?>
    </nav>
</main>
</div>
<?php block_template_part('footer-about'); wp_footer(); ?>
</body></html>
