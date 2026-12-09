<?php
/**
 * Plugin Name: Citano City Layout
 * Description: City and service directories.
 * Version: 1.2.21
 */
defined('ABSPATH') || exit;
function citcity_page() {
    return function_exists('ctseo_landing_current') ? ctseo_landing_current() : null;
}
function citcity_is_directory() {
    return function_exists('ctseo_directory') && ctseo_directory();
}
function citcity_city_slider($slider_title) {
    $groups = [];
    foreach (ctseo_feed() as $row) {
        if (!empty($row['city'])) $groups[$row['city']] = true;
    }
    ob_start();
    require __DIR__.'/haircut-cities.php';
    return ob_get_clean();
}
add_action('template_redirect', function () {
    if (is_admin() || is_feed()) return;
    if (function_exists('ctseo_home') && ctseo_home()) {
        $slider = citcity_city_slider('نوبت آرایشگاه بر اساس شهر');
        add_filter('ctseo_home_city_section', static fn($fallback) => $slider ?: $fallback);
        return;
    }
    if (!citcity_is_directory()) return;
    $slider = citcity_city_slider('آرایشگاه‌ها و آرایشگرها به تفکیک شهر');
    if (!$slider) return;
    // Run after the SEO plugin has assembled the directory's city and service links.
    ob_start(static function ($html) use ($slider) {
        $placed = preg_replace_callback(
            '~<section\b[^>]*class="[^"]*\bctseo-directory-guide\b[^"]*"[^>]*>.*?</section>~s',
            static fn($match) => $match[0].$slider,
            $html,
            1,
            $placements
        );
        return preg_replace_callback(
            '~(<section class="ctseo-local-nav">)\s*<h2>نوبت آرایشگاه بر اساس شهر</h2>\s*<ul class="ctseo-landing-links">.*?</ul>~s',
            static fn($match) => $match[1].($placements ? '' : $slider),
            $placed ?? $html,
            1
        ) ?? $html;
    });
}, -6);
add_filter('template_include', function ($template) {
    $page = citcity_page();
    if (($page['key'] ?? '') === 'service-mens-haircut') return __DIR__.'/haircut.php';
    return ($page['type'] ?? '') === 'city' ? __DIR__.'/city.php' : $template;
}, 9000);
add_action('wp_enqueue_scripts', function () {
    $page = citcity_page();
    if (in_array($page['key'] ?? '', ['service-mens-haircut', 'service-hair-color', 'service-facial', 'service-beard-trim', 'service-keratin', 'service-kids-haircut'], true) || citcity_is_directory() || (function_exists('ctseo_home') && ctseo_home())) {
        wp_enqueue_style('citano-haircut', plugins_url('haircut.css', __FILE__), [], '1.2.19');
        wp_enqueue_script('citano-haircut', plugins_url('haircut.js', __FILE__), [], '1.2.14',true);
    } elseif (($page['type'] ?? '') === 'city') {
        wp_enqueue_style('citcity-layout', plugins_url('city.css', __FILE__), [], '1.1.4');
    }
});
add_action('rest_api_init', function () {
    register_rest_route('citano-layout/v1', '/haircut-photo/(?P<id>[a-f0-9-]{36})', [
        'methods'=>'GET','permission_callback'=>'__return_true',
        'callback'=>function ($request) {
            $id=$request['id'];
            foreach (ctseo_landing_rows(ctseo_landing('service-mens-haircut')) as $row) {
                if ($row['id'] !== $id) continue;
                $key='hc_media_v1_'.$id;
                $cached=get_transient($key);
                if (is_array($cached)) return $cached;
                $salon=$row['kind']==='salon';
                $detail=citano_api_json('/'.($salon?'salons':'stylists').'/'.$id.'/');
                if (!is_array($detail) || ($detail['id']??'') !== $id) return new WP_Error('unavailable','تصویر در دسترس نیست',['status'=>503]);
                $media=['image'=>'','portrait'=>''];
                if ($salon) {
                    foreach (['card_image_url','cover_url','photo_url'] as $field) {
                        $media['image']=citano_api_image($detail[$field]??'');
                        if ($media['image']) break;
                    }
                } else {
                    $media['image']=ctseo_artist_card_workplace($detail)['image'];
                    $media['portrait']=citano_api_image($detail['photo_url']??'');
                }
                set_transient($key,$media,300);
                return $media;
            }
            return new WP_Error('not_found','پروفایل پیدا نشد',['status'=>404]);
        }
    ]);
});
