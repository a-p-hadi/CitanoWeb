<?php
defined('ABSPATH') || exit;

function ctseo_directory_url($url) {
    if (!is_string($url) || !preg_match('~^https://citano\.ir/barber/([a-z][a-z0-9-]{0,25}-(?:salon|artist))$~D', $url, $parts)
        || strlen($parts[1]) > 32) return '';
    return home_url('/barber/'.$parts[1]);
}

// Use the existing resolver and public visibility checks. A verified link resolves
// to the registered template, never to the read-only directory card.
add_filter('template_include', static function ($template) {
    $context = $GLOBALS['citano_address_context'] ?? [];
    $profile = $context['profiles'][0] ?? [];
    if (($profile['source'] ?? '') !== 'secondary' || !ctseo_directory_url($profile['url'] ?? '')) return $template;
    if (!in_array($profile['kind'] ?? '', ['salon','stylist'], true) ||
        !wp_is_uuid($profile['id'] ?? '') || $profile['id'][14] !== '5') return $template;
    $path = '/'.($profile['kind']==='salon'?'salons':'stylists').'/'.$profile['id'].'/';
    $row = citano_api_json($path);
    if (is_wp_error($row) || ($row['source']??'')!=='secondary' ||
        ($row['id']??'')!==$profile['id'] || ($row['public_url']??'')!==$profile['url']) {
        $status = is_wp_error($row) && $row->get_error_code() !== 'server_http_404' ? 503 : 404;
        status_header($status);
        nocache_headers();
        return get_404_template() ?: $template;
    }
    $GLOBALS['ctseo_directory_entry'] = $row;
    return __DIR__.'/directory-profile.php';
}, 3100);
