<?php
/**
 * Plugin Name: Citano Jahangiri Salon QR
 * Description: Sends the Jahangiri salon QR to its public profile when opened in a browser.
 * Version: 1.0.0
 */
defined('ABSPATH') || exit;

// Run before Citano Profile QR renders its download page.
add_action('init', function () {
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $salon_id = '93b04fd1-741c-4563-9d2f-7357d2addac9';
    if ($path !== '/go/barber/salon/'.$salon_id.'/') {
        return;
    }

    $profile_url = add_query_arg([
        'citano_directory' => '1',
        'citano_salon' => $salon_id,
    ], home_url('/index.php', 'https'));

    nocache_headers();
    if (wp_safe_redirect($profile_url, 302, 'Citano Jahangiri Salon QR')) {
        exit;
    }
}, -1);
