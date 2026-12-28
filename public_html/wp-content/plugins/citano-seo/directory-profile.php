<?php
defined('ABSPATH') || exit;
$listing = $GLOBALS['ctseo_directory_entry'];
$name = sanitize_text_field($listing['display_name']);
$url = ctseo_directory_url($listing['public_url']);
$place = implode('، ', array_filter([$listing['city']??'', $listing['district']??'', $listing['address']??'']));
$phone = trim((string)($listing['public_phone']??''));
$number = preg_replace('/[\s()-]/', '', $phone);
$salon = isset($listing['salon_name']);
status_header(200);
nocache_headers();
remove_action('wp_head', 'rel_canonical');
add_filter('pre_get_document_title', static fn()=> $name.' | سیتانو', 999);
add_action('wp_head', static function() use ($url) {
    echo '<link rel="canonical" href="'.esc_url($url).'">';
});
?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
<style>
.ct-directory-profile{width:var(--citano-interior-width,min(94%,1200px));max-width:100%;margin:clamp(20px,5vw,64px) auto;box-sizing:border-box;padding:clamp(20px,4vw,48px);border:1px solid #ace9eb;border-radius:24px;background:linear-gradient(150deg,#e1fafa,#fff 55%);color:#082d4b;box-shadow:0 12px 32px #005a7214;overflow-wrap:anywhere}
.ct-directory-profile h1{font-size:clamp(24px,3vw,40px);margin:12px 0}
.ct-directory-profile address{font-style:normal;line-height:2}
.ct-directory-profile nav{display:flex;flex-wrap:wrap;gap:12px;margin-top:24px}
.ct-directory-profile nav a{padding:10px 22px;border:1px solid #00556a;color:#00556a;border-radius:12px;text-decoration:none}
.ct-directory-profile a[href^="tel:"]{background:#004957;color:white}
</style></head>
<body <?php body_class('citano-directory-design'); ?> dir="rtl">
<?php wp_body_open(); block_template_part('header'); ?>
<main class="ct-directory-profile">
<span><?= $salon?'معرفی آرایشگاه':'معرفی آرایشگر' ?></span>
<h1><?= esc_html($name) ?></h1>
<?php if($place!==''): ?><address><?= esc_html($place) ?></address><?php endif; ?>
<p><?= esc_html($listing['description']??$listing['bio']??'') ?></p>
<nav aria-label="ارتباط و دسترسی">
<?php if(preg_match('/^\+?[0-9]{7,15}$/D',$number)): ?>
<a href="tel:<?= esc_attr($number) ?>">تماس با <?= $salon?'سالن':'آرایشگر' ?> <bdi><?= esc_html($phone) ?></bdi></a>
<?php endif; ?>
<a href="<?= esc_url(home_url('/barber/')) ?>">مشاهدهٔ آرایشگاه‌ها</a>
</nav>
</main>
<?php block_template_part('footer'); wp_footer(); ?>
</body></html>
