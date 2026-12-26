<?php
defined('ABSPATH') || exit;
$code = (int) http_response_code();
if (!isset(citano_error_catalog()[$code])) $code = 404;
$contact = (int) get_option('citano_contact_page_setup_v1');
$urls = [
    'home'=>home_url('/'),
    'support'=>($contact ? get_permalink($contact) : null) ?: home_url('/contact/'),
    'barbers'=>home_url('/barber/'),
];
if (function_exists('citano_medical_menu_visible') && citano_medical_menu_visible()) {
    $urls['doctors'] = home_url('/dr/');
}
$wait = 30;
if ($code === 429) {
    foreach (headers_list() as $header) {
        if (stripos($header, 'Retry-After:') !== 0) continue;
        $value = trim(substr($header, 12));
        if (ctype_digit($value)) $wait = (int)$value;
        elseif (($date = strtotime($value)) !== false) $wait = max(0, $date - time());
    }
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('citano-missing'); ?>>
<?php wp_body_open(); ?>
<div class="missing-screen">
<?php block_template_part('header'); ?>
<?php citano_error_main($code, get_theme_file_uri('assets/'.$code.'.png'), $urls, $wait); ?>
</div>
<?php block_template_part('footer-about'); wp_footer(); ?>
</body></html>
