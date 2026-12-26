<?php
/**
 * Plugin Name: Citano Profile QR
 * Description: Share salon and stylist profiles with a QR that opens Citano or the download page.
 * Version: 1.10.0
 */
defined('ABSPATH') || exit;

const CITANO_QR_UUID = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}';

add_action('template_redirect', function () {
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (!preg_match('~^/barber/(?:[a-z][a-z0-9_-]{2,31}/)?campaign/([A-Za-z0-9_-]{11})/?$~D', $path ?? '', $match)) return;
    $token = $match[1];
    require __DIR__.'/campaign.php';
}, -100);

function citano_qr_rewrites() {
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/misc.php';
    $rules = [
        '<IfModule mod_rewrite.c>',
        'RewriteEngine On',
        'RewriteRule ^login/?$ index.php [L]',
        'RewriteRule ^(about|contact)/?$ index.php [L]',
        'RewriteRule ^barber/([a-z][a-z0-9_-]{2,31}/)?campaign/[A-Za-z0-9_-]{11}/?$ index.php [L]',
        'RewriteRule ^go/barber/(salon|stylist)/'.CITANO_QR_UUID.'/?$ index.php [L]',
        'RewriteRule ^go/invite/'.CITANO_QR_UUID.'/?$ index.php [L]',
        'RewriteRule ^download/(citano|citanobarber|citanomed|citanotv)/?$ index.php [L]',
        'RewriteRule ^\.well-known/assetlinks\.json$ index.php [L]',
        '</IfModule>',
        'ErrorDocument 404 /index.php?citano_missing=1',
    ];
    foreach ([403,410,429,500,502,503,504] as $status) {
        $path = '/wp-content/themes/citano/errors/'.$status.'.html';
        if (!is_readable(ABSPATH.ltrim($path, '/'))) return false;
        $rules[] = 'ErrorDocument '.$status.' '.$path;
    }
    return insert_with_markers(get_home_path().'.htaccess','Citano profile QR',$rules);
}
register_activation_hook(__FILE__, 'citano_qr_rewrites');

const CITANO_DOWNLOAD_PATHS = [
    33 => '/download/citano',
    34 => '/download/citanobarber',
    35 => '/download/citanomed',
];
add_filter('page_link', function ($url, $id) {
    $path = CITANO_DOWNLOAD_PATHS[$id] ?? '';
    return $path ? home_url($path, 'https') : $url;
}, 10, 2);

add_filter('request', function ($query) {
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $id = array_search(rtrim($path ?? '', '/'), CITANO_DOWNLOAD_PATHS, true);
    if ($id !== false) return ['page_id' => $id];
        return $query;
});

add_action('template_redirect', function () {
    if (!is_page() || is_preview()) return;
    $path = CITANO_DOWNLOAD_PATHS[get_queried_object_id()] ?? '';
    if (!$path) return;
    remove_action('template_redirect', 'redirect_canonical');
    $request = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($request === $path) return;
    wp_safe_redirect(home_url($path, 'https'), 301, 'Citano Downloads');
    exit;
}, 1);

add_action('init', function () {
    if (get_option('citano_qr_rewrite_version') !== '1.10.0' && citano_qr_rewrites()) {
        update_option('citano_qr_rewrite_version', '1.10.0');
    }
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (preg_match('~^/go/invite/('.CITANO_QR_UUID.')/?$~D', $path ?? '', $invite)) {
        nocache_headers();
        wp_redirect(add_query_arg('invite', $invite[1], 'https://app.citano.ir/'), 302, 'Citano Invite');
        exit;
    }
    if ($path === '/.well-known/assetlinks.json') {
        $fingerprint = '85:1D:ED:8E:F6:A9:70:63:0F:E3:04:58:36:1B:14:A4:55:32:37:D8:FF:16:D9:96:17:B4:44:2D:BB:A7:08:0B';
        header('Cache-Control: public, max-age=300');
        wp_send_json([[
            'relation'=>['delegate_permission/common.handle_all_urls'],
            'target'=>['namespace'=>'android_app','package_name'=>'com.citano.app','sha256_cert_fingerprints'=>[$fingerprint]],
        ]]);
    }
    if (!preg_match('~^/go/barber/(salon|stylist)/('.CITANO_QR_UUID.')/?$~D', $path ?? '', $match)) return;
    $profile_path = '/go/barber/'.$match[1].'/'.$match[2];
    $download_url = home_url('/download/citano', 'https');
    $intent = 'intent://citano.ir'.$profile_path.'#Intent;scheme=https;package=com.citano.app;'
        .'action=android.intent.action.VIEW;category=android.intent.category.BROWSABLE;'
        .'S.browser_fallback_url='.rawurlencode($download_url).';end';
    nocache_headers();
    status_header(200);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8">'
        .'<meta name="viewport" content="width=device-width,initial-scale=1">'
        .'<title>باز کردن پروفایل در سیتانو</title>'
        .'<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f5faf9;'
        .'font-family:system-ui,sans-serif;color:#073c44}main{box-sizing:border-box;width:min(100%,440px);'
        .'padding:32px;text-align:center}h1{font-size:24px}p{line-height:1.9;color:#50636a}'
        .'a{display:block;margin:16px 0;padding:16px;border-radius:14px;text-decoration:none;'
        .'font-weight:700}.open{background:#004b53;color:white}.download{border:1px solid #004b53;color:#004b53}'
        .'</style></head><body><main><h1>پروفایل در سیتانو</h1>'
        .'<p>اگر سیتانو روی گوشی نصب است، پروفایل را در برنامه باز کنید.</p>'
        .'<a class="open" href="'.esc_attr($intent).'">باز کردن در سیتانو</a>'
        .'<a class="download" href="'.esc_url($download_url).'">دریافت سیتانو</a>'
        .'</main></body></html>';
    exit;
}, 0);

add_action('wp_enqueue_scripts', function () {
    $salon = get_query_var('citano_salon_profile');
    $artist = get_query_var('citano_artist');
    $kind = $salon ? 'salon' : 'stylist';
    $id = $salon ?: $artist;
    if (!is_string($id) || !preg_match('~^'.CITANO_QR_UUID.'$~D',$id)) return;
    $base = plugin_dir_url(__FILE__);
    wp_enqueue_script('citano-qr-library', $base.'qrcode.js', [], '1.4.4', true);
    wp_enqueue_script('citano-profile-qr', $base.'profile-qr.js', ['citano-qr-library'], '1.2.1', true);
    wp_enqueue_style('citano-profile-qr', $base.'profile-qr.css', [], '1.2.0');
    wp_add_inline_script('citano-profile-qr', 'window.citanoProfileQr = '.wp_json_encode('https://citano.ir/go/barber/'.$kind.'/'.$id).';', 'before');
});
