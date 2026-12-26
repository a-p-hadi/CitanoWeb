<?php
/**
 * Plugin Name: Citano OTP CAPTCHA Bridge Loader Fix
 * Description: Serves the corrected explicit Turnstile loader for the existing Citano OTP CAPTCHA bridge.
 * Version: 1.0.2
 */

defined('ABSPATH') || exit;

add_action('plugins_loaded', static function () {
    $request_method = $_SERVER['REQUEST_METHOD'] ?? '';
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($path !== '/index.php' || !in_array($request_method, ['GET', 'HEAD'], true) || ($_GET['citano_otp_captcha'] ?? null) !== 'script') {
        return;
    }
    $script = __DIR__ . '/bridge.js';
    if (!is_readable($script)) {
        return;
    }
    status_header(200);
    nocache_headers();
    header('Content-Type: application/javascript; charset=UTF-8');
    header('Content-Security-Policy: frame-ancestors https://app.citano.ir https://barber.citano.ir');
    header('X-Content-Type-Options: nosniff');
    if ($request_method === 'GET') {
        readfile($script);
    }
    exit;
}, PHP_INT_MIN);
