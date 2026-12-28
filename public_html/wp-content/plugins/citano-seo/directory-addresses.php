<?php
defined('ABSPATH') || exit;

function ctseo_directory_url($url) {
    if (!is_string($url) || !preg_match('~^https://citano\.ir/barber/([a-z][a-z0-9-]{0,25}-(?:salon|artist))$~D', $url, $parts)
        || strlen($parts[1]) > 32) return '';
    return home_url('/barber/'.$parts[1]);
}

// Validate the resolution once and pass the listing to the normal profile template.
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
    $GLOBALS['ctseo_directory_entries'][$profile['kind']][$profile['id']] = $row;
    return $template;
}, 3100);

function ctseo_directory_artist_data($id) {
    $row = $GLOBALS['ctseo_directory_entries']['stylist'][$id] ?? null;
    if (!$row) return null;
    $tab = citano_sd_request('artist_tab');
    if (!in_array($tab, ['portfolio','models','education'], true)) $tab = 'portfolio';
    $empty = ['count'=>0, 'results'=>[]];
    $salons = $empty;
    $selected = null;
    $workplace = $row['directory_workplace']['uid'] ?? '';
    if (wp_is_uuid($workplace)) {
        $salon = citano_api_json('/salons/'.$workplace.'/');
        if (!is_wp_error($salon) && ($salon['source']??'')==='secondary'
            && ($salon['id']??'')===$workplace && ctseo_directory_url($salon['public_url']??'')) {
            $selected = $salon;
            $salons = ['count'=>1,'results'=>[$salon]];
        }
    }
    // Keep the API's notice when a workplace was inferred from the salon name.
    if (empty($row['directory_workplace'])) $row['bio'] = '';
    return [
        'row'=>$row, 'tab'=>$tab, 'page'=>1, 'salons'=>$salons, 'selected'=>$selected,
        'portfolio_count'=>(int)($row['post_count']??0), 'content'=>$empty, 'offerings'=>$empty,
        'group_error'=>false, 'selection_error'=>false, 'service_groups'=>[],
        'content_access'=>function_exists('citano_pp_content_access') ? citano_pp_content_access($row) : 'unavailable',
    ];
}
