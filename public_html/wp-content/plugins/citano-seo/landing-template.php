<?php
defined('ABSPATH')||exit;

$service_layout = ['service-hair-color' => 'hair-color', 'service-facial' => 'facial', 'service-beard-trim' => 'beard-trim', 'service-keratin' => 'keratin', 'service-kids-haircut' => 'kids-haircut'][ctseo_landing_current()['key'] ?? ''] ?? null;
if ($service_layout) {
    wp_enqueue_style('ctseo-shared-guides', plugins_url('shared-guides.css', __FILE__), ['citano'], '1.11.19');
    wp_enqueue_style('citano-hair-color', plugins_url('hair-color.css', __FILE__), [], (string) filemtime(__DIR__ . '/hair-color.css'));
    if ($service_layout === 'kids-haircut') {
        wp_enqueue_style('citano-service-carousel', plugins_url('beard-trim.css', __FILE__), ['citano-hair-color'], (string) filemtime(__DIR__ . '/beard-trim.css'));
    }
    if ($service_layout !== 'hair-color') {
        $style = $service_layout . '.css';
        wp_enqueue_style('citano-' . $service_layout, plugins_url($style, __FILE__), ['citano-hair-color'], (string) filemtime(__DIR__ . '/' . $style));
    }
    if (in_array($service_layout, ['beard-trim', 'keratin', 'kids-haircut'], true)) {
        wp_enqueue_style('citano-beard-service-links', plugins_url('directory-design.css', __FILE__), ['ctseo-landings'], (string) filemtime(__DIR__ . '/directory-design.css'));
    }
    if (in_array($service_layout, ['beard-trim', 'kids-haircut'], true)) {
        wp_enqueue_script('citano-beard-trim', plugins_url('beard-trim.js', __FILE__), [], (string) filemtime(__DIR__ . '/beard-trim.js'), true);
    }
    ?>
    <!doctype html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo('charset'); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <?php wp_head(); ?>
    </head>
    <body <?php body_class('citano-hair-color-page'); ?> dir="rtl">
    <?php wp_body_open(); ?>
    <a class="skip-link screen-reader-text" href="#main">رفتن به محتوای اصلی</a>
    <?php block_template_part('header'); ?>
    <?php require __DIR__ . '/' . $service_layout . '.php'; ?>
    <?php block_template_part('footer-about'); ?>
    <?php wp_footer(); ?>
    </body>
    </html>
    <?php
    return;
}

// The shared mobile-menu script expects direct navigation links, while the
// classic PHP header wraps them in ul/li. Flatten only this page's header.
ob_start();get_header();$header=ob_get_clean();
$header=preg_replace_callback('~(<nav\b[^>]*id="primary-menu"[^>]*>)(.*?)</nav>~s',function($m){return $m[1].strip_tags($m[2],'<a>').'</nav>';},$header);
echo $header;

?>
<main id="main" class="container section ctseo-landing-page">
<?php while(have_posts()){the_post(); ?><article><p><a href="<?php echo esc_url(home_url('/')); ?>">سیتانو</a> / <a href="<?php echo esc_url(home_url('/barber/')); ?>">آرایشگاه‌ها</a></p><h1><?php the_title(); ?></h1><?php the_content(); ?></article><?php } ?>
</main>
<?php get_footer(); ?>
