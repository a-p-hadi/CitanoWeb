<?php
/**
 * Plugin Name: Citano OTP CAPTCHA Bridge
 * Version: 1.0.2
 */
defined('ABSPATH') || exit;
add_action('init', static function () {
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $files = [
        '/otp-captcha/' => ['index.html', 'text/html; charset=UTF-8'],
        '/otp-captcha/bridge.js' => ['bridge.js', 'application/javascript; charset=UTF-8'],
    ];
    if (in_array($path, ['/', '/index.php'], true)) {
        $asset = $_GET['citano_otp_captcha'] ?? null;
        if ($asset === 'page') {
            $path = '/otp-captcha/';
        } elseif ($asset === 'script') {
            $path = '/otp-captcha/bridge.js';
        }
    }
    if (!isset($files[$path])) {
        return;
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, ['GET', 'HEAD'], true)) {
        status_header(405);
        header('Allow: GET, HEAD');
        exit;
    }
    [$file, $type] = $files[$path];
    status_header(200);
    nocache_headers();
    header_remove('X-Frame-Options');
    header("Content-Security-Policy: frame-ancestors https://app.citano.ir https://barber.citano.ir");
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . $type);
    if ($method === 'GET') {
        if ($file === 'index.html') {
            echo str_replace('src="bridge.js"', 'src="/index.php?citano_otp_captcha=script"',
                file_get_contents(__DIR__ . '/index.html'));
        } else {
            readfile(__DIR__ . '/' . $file);
        }
    }
    exit;
}, 0);
