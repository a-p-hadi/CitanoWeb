<?php
/**
 * Plugin Name: Citano Website Analytics
 * Description: Sends public WordPress page views and download link clicks to Citano.
 * Version: 1.0.0
 * Requires PHP: 8.0
 * Author: Citano
 */
defined('ABSPATH') || exit;

function citano_website_analytics_download_product() {
    $page = get_queried_object();
    $products = ['download-citano' => 'citano', 'download-barber' => 'citano_barber',
                 'download-med' => 'citano_med'];
    return is_page() && $page instanceof WP_Post ? ($products[$page->post_name] ?? '') : '';
}

function citano_website_analytics_key($download) {
    if (is_404() || is_preview() || is_feed() || is_embed()) return '';

    $profiles = [
        'citano_artist' => 'stylist', 'citano_salon_profile' => 'salon', 'citano_doctor' => 'doctor',
    ];
    foreach ($profiles as $variable => $kind) {
        $id = (string) get_query_var($variable);
        if ($id === '') continue;
        $pattern = $kind === 'doctor' ? '/^[1-9][0-9]*$/D'
            : '/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/D';
        return preg_match($pattern, $id) ? 'profile.' . $kind . '.' . $id : '';
    }

    if (!empty($GLOBALS['citano_address_context'])) return '';
    if (is_front_page()) return 'home';
    if (function_exists('citano_directory_is_request') && function_exists('citano_sd_request')
        && citano_directory_is_request()) {
        return citano_sd_request('salon_kind') === 'artist' ? 'directory.stylists' : 'directory.salons';
    }
    $page = get_queried_object();
    if (!is_singular(['page', 'post']) || !($page instanceof WP_Post)
        || $page->post_status !== 'publish' || $page->post_password !== '') return '';
    if ($download !== '') return 'download.' . $download;

    $slug = $page->post_name;
    $path = preg_match('/^[a-z0-9][a-z0-9_-]{0,88}$/D', $slug) ? $slug : (string) $page->ID;
    return 'web.' . $page->post_type . '.' . $path;
}

function citano_website_analytics_script($name, $asset, $variable, $data) {
    wp_enqueue_script($name, plugins_url('assets/' . $asset, __FILE__), [], '1.0.0', true);
    wp_add_inline_script($name, 'window.' . $variable . ' = ' . wp_json_encode(
        $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) . ';', 'before');
}

add_action('wp_footer', function () {
    $status = http_response_code();
    if (($status !== false && $status !== 200) || !function_exists('citano_api_origin')) return;
    $download = citano_website_analytics_download_product();
    $key = citano_website_analytics_key($download);
    if ($key === '') return;
    $config = [
        'endpoint' => citano_api_origin() . '/api/v1/analytics/page-views/',
        'build' => (string) max(1, (int) get_option('citano_directory_web_build', 2)),
    ];
    citano_website_analytics_script('citano-website-page-view', 'profile-visit.js',
        'citanoPageView', ['key' => $key] + $config);
    if ($download !== '') {
        citano_website_analytics_script('citano-website-download-click', 'download-analytics.js',
            'citanoDownloadAnalytics', ['product' => $download] + $config);
    }
}, 5);
