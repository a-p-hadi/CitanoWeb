<?php defined('ABSPATH') || exit; ?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?> dir="rtl"><?php wp_body_open(); ?>
<a class="skip-link" href="#main">رفتن به محتوای اصلی</a>
<header class="site-header"><div class="container header-inner">
<div class="brand"><?php if(has_custom_logo()) { the_custom_logo(); } else { ?><a href="<?php echo esc_url(home_url('/')); ?>" aria-label="سیتانو، صفحه اصلی"><span class="brand-mark" aria-hidden="true">S</span><span>سیتانو<small>C I T A N O</small></span></a><?php } ?></div>
<button class="menu-toggle" aria-expanded="false" aria-controls="primary-menu">منو <span aria-hidden="true">☰</span></button>
<nav id="primary-menu" aria-label="منوی اصلی"><?php wp_nav_menu(array('theme_location'=>'primary','container'=>false,'menu_class'=>'nav-links','fallback_cb'=>'citano_menu_fallback')); ?></nav>
<a class="button outline header-cta" href="<?php echo esc_url(citano_text('owners_url')?:home_url('/#owners')); ?>">ویژه آرایشگاه‌ها</a>
</div></header>
