<?php
/**
 * Plugin Name: CitanoBarber Release Downloads
 * Description: Connects the existing barber download page to the verified APK release manifest.
 * Version: 1.1.0
 * Requires PHP: 7.4
 * Author: Citano
 */
defined('ABSPATH') || exit;

/** Read local publication metadata; never follow manifest-provided URLs. */
function citano_barber_published_release() {
    $directory = realpath(ABSPATH . 'downloads');
    if ($directory === false) return null;
    $manifest = $directory . DIRECTORY_SEPARATOR . 'CitanoBarber-release.json';
    if (!is_readable($manifest) || filesize($manifest) > 8192) return null;
    $raw = file_get_contents($manifest, false, null, 0, 8193);
    if ($raw === false || strlen($raw) > 8192) return null;
    $data = json_decode($raw, true);
    if (!is_array($data) || ($data['app'] ?? '') !== 'citano_barber') return null;
    $version = $data['version'] ?? null;
    $build = $data['build'] ?? null;
    if (!is_string($version) || !preg_match('/^\d+\.\d+\.\d+$/D', $version) ||
        !is_int($build) || $build < 1) return null;
    // Accept the previous manifest format during the one-time migration, while
    // always serving the fixed APK and reading its version only from metadata.
    if (!in_array($data['filename'] ?? '', ['CitanoBarber.apk', 'CitanoBarber-' . $version . '+' . $build . '.apk'], true)) return null;
    if (($data['tag'] ?? '') !== 'v' . $version . '+' . $build ||
        !is_string($data['sha256'] ?? null) ||
        !preg_match('/^[a-f0-9]{64}$/D', $data['sha256']) ||
        !is_int($data['bytes'] ?? null) || $data['bytes'] < 1) return null;
    $apk = realpath($directory . DIRECTORY_SEPARATOR . 'CitanoBarber.apk');
    if ($apk === false || dirname($apk) !== $directory || !is_file($apk) ||
        filesize($apk) !== $data['bytes']) return null;
    // The deployment pipeline verifies the signed APK and full public SHA-256.
    // Do not rehash a large APK on every public page request.
    return ['filename' => 'CitanoBarber.apk', 'version' => $version, 'build' => $build];
}

function citano_barber_release_download_links($links) {
    $release = citano_barber_published_release();
    if ($release === null) return $links;
    if (!is_array($links)) $links = [];
    // Query identity avoids stale browser downloads without keeping extra APKs.
    $links['barber_apk'] = set_url_scheme(home_url('/downloads/CitanoBarber.apk'), 'https')
        . '?release=' . rawurlencode($release['version'] . '-' . $release['build']);
    return $links;
}

add_filter('option_citano_download_links', 'citano_barber_release_download_links', 90);
add_filter('default_option_citano_download_links', 'citano_barber_release_download_links', 90);

function citano_barber_release_version_label($html, $block) {
    if (!is_page('download-barber') ||
        !in_array('dl-apk', preg_split('/\s+/', $block['attrs']['className'] ?? ''), true)) return $html;
    $release = citano_barber_published_release();
    if ($release === null || strpos($html, 'citano-release-version') !== false) return $html;
    $label = ' <small class="citano-release-version">· نسخه <bdi dir="ltr">'
        . esc_html($release['version']) . '</bdi></small></p>';
    return preg_replace('~</p>~i', $label, $html, 1);
}
add_filter('render_block_core/group', 'citano_barber_release_version_label', 95, 2);

add_action('template_redirect', function () {
    if (!is_page('download-barber')) return;
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    nocache_headers();
}, 1);
