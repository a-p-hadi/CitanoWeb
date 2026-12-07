<?php
defined('ABSPATH')||exit;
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
