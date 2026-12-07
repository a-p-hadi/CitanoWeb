<?php
/**
 * Plugin Name: Citano Reference Typography
 * Description: Self-hosted Persian typography matched to the approved visual reference.
 * Version: 1.0.0
 */
defined('ABSPATH') || exit;
add_action('wp_enqueue_scripts', function () {
    if (get_stylesheet() !== 'citano') return;
    wp_enqueue_style('citano-reference-typography', plugins_url('typography.css', __FILE__), array('citano'), '1.0.0');
}, 100);
