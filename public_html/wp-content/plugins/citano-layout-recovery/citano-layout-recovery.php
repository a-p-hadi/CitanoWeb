<?php
/**
 * Plugin Name: Citano Layout Recovery
 * Description: Restores the previously published directory and home stylesheets.
 * Version: 1.0.20
 */
defined('ABSPATH') || exit;

add_filter('style_loader_src', static function ($src, $handle) {
    $assets = [
        'ctseo-directory-design' => 'directory-design.css',
        'ctseo-home-lower' => 'home-lower.css',
    ];
    if (isset($assets[$handle])) {
        return add_query_arg('ver', '1.0.0', plugins_url($assets[$handle], __FILE__));
    }
    return $src;
}, 20, 2);

add_action('wp_enqueue_scripts', static function () {
    if (is_front_page() && (wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '') === '/' && !get_query_var('citano_doctor_directory') && !get_query_var('citano_doctor')) {
        wp_enqueue_style('ctseo-home-lower', plugins_url('home-lower.css', __FILE__), ['citano'], '1.0.0');
    }
    if (!wp_style_is('ctseo-directory-design', 'enqueued') && preg_match('~^/barber/?$~', wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '')) {
        wp_enqueue_style('ctseo-directory-design', plugins_url('directory-design.css', __FILE__), ['citano'], '1.0.0');
    }
}, 999);


add_filter('template_include', static function ($template) {
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
    $group = (string) get_query_var('citano_group');
    $handle = (string) get_query_var('citano_handle');
    $directory = preg_match('~^/barber/?$~D', $path);
    if (preg_match('~^/barber/([a-z][a-z0-9_-]{2,31})/?$~iD', $path, $match)) {
        $group = 'barber';
        $handle = $match[1];
    }
    $uuid = '/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D';
    $id = $directory ? citano_sd_request('citano_salon') : '';
    $kind = $directory && citano_sd_request('salon_kind') === 'artist' ? 'stylist' : 'salon';
    $artist_id = (string) get_query_var('citano_artist');
    if ($id === '' && $group === '' && $handle === '' && preg_match($uuid, $artist_id)) {
        $id = $artist_id;
        $kind = 'stylist';
    }

    if ($group === 'barber' && preg_match('/^[a-z][a-z0-9_-]{2,31}$/iD', $handle)) {
        $handle = strtolower($handle);
        $url = 'https://api.citano.ir/api/v1/profiles/resolve/' . $handle . '/?group=barber';
        $response = wp_safe_remote_get($url, ['timeout' => 6, 'redirection' => 0, 'limit_response_size' => 65536]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return $template;
        }
        $resolved = json_decode(wp_remote_retrieve_body($response), true);
        $profiles = array_values(array_filter($resolved['profiles'] ?? [], static function ($row) use ($uuid) {
            return in_array($row['kind'] ?? '', ['salon', 'stylist'], true) && preg_match($uuid, $row['id'] ?? '');
        }));
        if (count($profiles) !== 1 || !preg_match('/^[a-z][a-z0-9_-]{2,31}$/D', $resolved['handle'] ?? '')) {
            return $template;
        }
        $id = $profiles[0]['id'];
        $kind = $profiles[0]['kind'];
        $GLOBALS['citano_address_context'] = array_merge($resolved, [
            'profiles' => $profiles,
            'canonical' => home_url('/barber/' . $resolved['handle']),
        ]);
    }

    if (!preg_match($uuid, $id)) {
        return $template;
    }
    $file = __DIR__ . ($kind === 'salon' ? '/salon-profile.php' : '/artist-profile.php');
    if (!is_file($file)) {
        return $template;
    }
    unset($GLOBALS['citano_address_error']);
    set_query_var($kind === 'salon' ? 'citano_salon_profile' : 'citano_artist', $id);
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    return $file;
}, 3000);



function citano_recovered_salon_api($path, $query = []) {
    if (!preg_match('~^/salons/[a-f0-9-]{36}/(?:services/|amenities/|opening-hours/|reviews/|certificates/|stylists/)?$~D', $path)) {
        return new WP_Error('salon_path', 'Invalid salon endpoint.');
    }
    $url = add_query_arg($query, 'https://api.citano.ir/api/v1' . $path);
    $response = wp_safe_remote_get($url, ['timeout' => 6, 'redirection' => 0, 'limit_response_size' => 4194304]);
    if (is_wp_error($response)) {
        return new WP_Error('salon_unavailable', 'ارتباط با سیتانو برقرار نشد.', ['status' => 503]);
    }
    $status = wp_remote_retrieve_response_code($response);
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if ($status !== 200 || !is_array($data)) {
        return new WP_Error('salon_response', 'اطلاعات سالن دریافت نشد.', ['status' => $status === 404 ? 404 : 503]);
    }
    return $data;
}

function citano_recovered_salon_list($path, $query) {
    $data = citano_recovered_salon_api($path, $query);
    if (is_wp_error($data)) {
        return $data;
    }
    return isset($data['count'], $data['results']) && is_array($data['results'])
        ? $data : new WP_Error('salon_list', 'فهرست سالن دریافت نشد.');
}


add_action('after_setup_theme', static function () {
    if (!function_exists('citano_pp_artist_id') && function_exists('citano_artist_id')) {
        function citano_pp_artist_id() {
            return citano_artist_id();
        }
    }

    if (!function_exists('ctseo_artist_card_workplace')) {
        function ctseo_artist_card_workplace($artist) {
            $name = '';
            if (is_array($artist)) {
                foreach (['workplace_name', 'salon_name', 'workplace', 'city'] as $field) {
                    if (isset($artist[$field]) && is_string($artist[$field]) && $artist[$field] !== '') {
                        $name = $artist[$field];
                        break;
                    }
                }
            }
            return ['name' => $name, 'label' => $name, 'title' => $name, 'url' => '', 'href' => ''];
        }
    }
}, 110);


function citano_recovered_salon_rows($id, $section) {
    $rows = [];
    for ($offset = 0; $offset < 2000; $offset += 100) {
        $page = citano_recovered_salon_list('/salons/' . $id . '/' . $section . '/', ['limit' => 100, 'offset' => $offset]);
        if (is_wp_error($page)) {
            return $page;
        }
        $rows = array_merge($rows, $page['results']);
        if (count($rows) >= (int) $page['count']) {
            return $rows;
        }
        if (!$page['results']) {
            break;
        }
    }
    return new WP_Error('salon_incomplete', 'اطلاعات کامل دریافت نشد.');
}


add_action('wp_enqueue_scripts', static function () {
    if (get_query_var('citano_salon_profile')) {
        wp_add_inline_style('citano-salon-profile',
            '.sp-certificate-preview>img{display:block;width:100%;height:125px;object-fit:contain}' .
            '.sp-certificate-dialog>img{display:block;max-width:100%;max-height:65vh;object-fit:contain;margin-inline:auto}'
        );
    }
    if (get_query_var('citano_artist') && defined('CITANO_PP_FILE')) {
        wp_dequeue_style('citano-artist');
        wp_dequeue_script('citano-artist');
        wp_enqueue_style('citano-restored-artist', plugins_url('assets/artist.css', CITANO_PP_FILE), ['citano'], '1.13.0');
        wp_enqueue_script('citano-restored-artist', plugins_url('assets/artist.js', CITANO_PP_FILE), [], '1.13.0', true);
    }
}, 1000);


add_action('wp_enqueue_scripts', static function () {
    if (get_query_var('citano_salon_profile') || get_query_var('citano_artist')) {
        wp_enqueue_style('citano-profile-repair', plugins_url('profile-repair.css', __FILE__), [], '1.0.10');
    }
}, 1010);


add_action('template_redirect', static function () {
    if (!function_exists('citano_sd_request') || !function_exists('citano_directory_is_request')
        || !citano_directory_is_request() || citano_sd_request('salon_kind') !== 'artist'
        || citano_sd_request('citano_salon') !== '') {
        return;
    }
    ob_start(static function ($html) {
        $tags = new WP_HTML_Tag_Processor($html);
        while ($tags->next_tag(['class_name' => 'sd-card-media'])) {
            $tags->add_class('ctdir-artist-banner');
            if (!$tags->next_tag()) {
                break;
            }
            if ($tags->get_tag() === 'IMG') {
                $tags->add_class('ctdir-artist-avatar');
            } elseif ($tags->has_class('sd-no-photo')) {
                $tags->remove_class('sd-no-photo');
                $tags->add_class('ctdir-artist-avatar');
                $tags->add_class('ctdir-artist-avatar-placeholder');
            }
        }
        return $tags->get_updated_html();
    });
}, 90);

add_action('wp_enqueue_scripts', static function () {
    if (function_exists('citano_sd_request') && function_exists('citano_directory_is_request')
        && citano_directory_is_request() && citano_sd_request('salon_kind') === 'artist') {
        wp_enqueue_style('citano-artist-card-recovery', plugins_url('artist-card.css', __FILE__), ['citano'], '1.0.9');
    }
}, 1010);




function citano_is_barber_search() {
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
    return preg_match('~^/barber/?$~D', $path) && function_exists('citano_sd_request')
        && citano_sd_request('citano_salon') === '';
}
add_action('wp_enqueue_scripts', static function () {
    if (citano_is_barber_search()) {
        wp_enqueue_style('citano-barber-lower', plugins_url('barber-lower.css', __FILE__), ['dashicons'], '1.0.20');
    }
}, 1010);
add_action('wp_footer', static function () {
    if (!citano_is_barber_search()) {
        return;
    }
    $faq_rows = ['<!--citano-faq-rows-->'];
    echo '<template id="citano-barber-lower-template">';
    require __DIR__ . '/barber-lower.php';
    echo '</template>';
    wp_enqueue_script('citano-barber-lower', plugins_url('barber-lower.js', __FILE__), [], '1.0.20', true);
}, 10);




