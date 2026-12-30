<?php
/**
 * Plugin Name: Citano Public Profiles
 * Description: نشانی اختصاصی آرایشگران و پزشکان سیتانو، پروفایل عمومی متصل به سرور و دسته‌بندی خدمات.
 * Version: 1.6.1
 * Requires PHP: 8.0
 * Author: Citano
 */
defined('ABSPATH')||exit;
require_once __DIR__ . '/inc/content-access.php';
require_once __DIR__ . '/inc/contact-access.php';
define('CITANO_PP_FILE',__FILE__);define('CITANO_PP_DIR',plugin_dir_path(__FILE__));
function citano_pp_portrait($row) {
    $photo = citano_api_image($row['photo_url'] ?? '');
    if ($photo && !str_contains($photo, '/static/citano-defaults/')) return $photo;
    $gender = $row['website_booking_gender'] ?? '';
    $default = $photo ?: ($row['default_avatar_url'] ?? '');
    if (preg_match('~/citano-defaults/(female|male)-v2\.webp$~', $default, $matches)) $gender = $matches[1];
    if (!in_array($gender, ['female','male'], true)) $gender = 'neutral';
    return plugins_url('assets/'.$gender.'.webp', __FILE__);
}
function citano_pp_boot(){
 if(function_exists('citano_public_handle'))return;
 if(!function_exists('citano_api_origin')||!function_exists('citano_sd_request')){
  add_action('admin_notices',function(){echo '<div class="notice notice-warning"><p>افزونه پروفایل‌های سیتانو به قالب Citano نسخهٔ ۱.۱۱ یا جدیدتر نیاز دارد.</p></div>';});return;
 }
 require_once CITANO_PP_DIR.'inc/artist.php';require_once CITANO_PP_DIR.'inc/profile-addresses.php';
}
if(did_action('after_setup_theme'))citano_pp_boot();else add_action('after_setup_theme','citano_pp_boot',99);
add_action('wp_enqueue_scripts',function(){
 if(function_exists('citano_pp_public_handle')&&(citano_pp_artist_request()||citano_pp_public_handle()!==''||get_query_var('citano_doctor'))){wp_dequeue_style('citano-artist');wp_dequeue_script('citano-artist');}
},100);

add_action('wp_enqueue_scripts', function () {
 wp_add_inline_style('citano', '
.sd-page .sd-card:has(> .sd-card-content > .sd-card-action){position:relative}
.sd-page .sd-card > .sd-card-content > .sd-card-action::after{content:"";position:absolute;inset:0;z-index:1}
.sd-page .sd-card > .sd-card-content h2 a{position:relative;z-index:2}
.sd-page .sd-card > .sd-card-media > .sd-favorite{z-index:2}
');
}, 100);
