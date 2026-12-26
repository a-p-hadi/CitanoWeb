<?php
/*
Plugin Name: Citano OTP Countdown
Version: 1.4.4
*/
defined('ABSPATH') || exit;
add_action('wp_footer', static function () {
    if (wp_script_is('citano-account-menu', 'enqueued') || wp_script_is('citano-account-menu', 'done')) {
        require __DIR__ . '/loader.php';
    }
    if (wp_script_is('citano-account', 'enqueued') || wp_script_is('citano-account', 'done')) {
        wp_enqueue_script('citano-otp-fields', plugins_url('fields.js', __FILE__), ['citano-account'], '1.4.2', true);
        wp_enqueue_script('citano-otp-countdown', plugins_url('countdown.js', __FILE__), ['citano-account'], '1.4.2', true);
    }
}, 10);
add_filter('script_loader_src', static function ($src, $handle) {
    if ($handle === 'citano-account' && wp_scripts()->registered[$handle]->ver === '1.1.50') {
        return plugins_url('account-resume.js', __FILE__) . '?ver=1.4.2';
    }
    if ($handle === 'citano-account-menu' && in_array(wp_scripts()->registered[$handle]->ver, ['1.1.40','1.4.0'], true)) {
        return plugins_url('account-menu.js', __FILE__) . '?ver=1.4.4';
    }
    return $src;
}, 20, 2);

add_action('wp_enqueue_scripts', static function () {
    wp_enqueue_style('citano-account-loader', plugins_url('loader.css', __FILE__), [], '1.4.2');
    if (get_query_var('citano_account') === '1') {
        wp_enqueue_style('citano-otp-fields', plugins_url('fields.css', __FILE__), [], '1.4.2');
    }
}, 100);









add_action('wp_enqueue_scripts', static function () {
    if (get_query_var('citano_account') === '1' && ($_GET['account_view'] ?? '') === 'profile') {
        wp_enqueue_style('citano-profile-editor', plugins_url('profile-editor.css', __FILE__), ['citano-account'], '1.4.3');
        wp_enqueue_script('citano-profile-editor', plugins_url('profile-editor.js', __FILE__), ['citano-account'], '1.4.3', true);
    }
}, 101);
