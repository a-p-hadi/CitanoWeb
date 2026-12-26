<?php
defined('ABSPATH') || exit;

const CITANO_TV_PATH = '/download/citanotv';
const CITANO_TV_APK_VERSION = '1.26.0';
const CITANO_TV_LINKS = ['apk'=>'دانلود مستقیم APK', 'bazaar'=>'بازار', 'myket'=>'مایکت', 'web'=>'نسخهٔ وب'];
const CITANO_TV_DEFAULTS = ['bazaar'=>'https://cafebazaar.ir/app/com.citano.tv', 'web'=>'https://tv.citano.ir/', 'web_enabled'=>1];

add_action('admin_init', static function () {
    register_setting('citano_download_settings', 'citano_tv_links', [
        'type'=>'array', 'default'=>CITANO_TV_DEFAULTS,
        'sanitize_callback'=>static function ($input) {
            $links = ['apk_version'=>sanitize_text_field($input['apk_version'] ?? CITANO_TV_APK_VERSION)];
            foreach (CITANO_TV_LINKS as $key=>$label) {
                $url = trim((string)($input[$key] ?? ''));
                if ($url === '') continue;
                if (wp_parse_url($url, PHP_URL_SCHEME) !== 'https' || !wp_parse_url($url, PHP_URL_HOST)) {
                    add_settings_error('citano_tv_links', 'tv_'.$key, 'نشانی معتبر HTTPS برای '.$label.' وارد کنید.');
                    return get_option('citano_tv_links', CITANO_TV_DEFAULTS);
                }
                $links[$key] = esc_url_raw($url, ['https']);
                if ($key !== 'apk' && !empty($input[$key.'_enabled'])) $links[$key.'_enabled'] = 1;
            }
            return $links;
        },
    ]);
});

function citano_tv_link_fields() {
    $values = get_option('citano_tv_links', CITANO_TV_DEFAULTS);
    echo '<h2>سیتانو تی‌وی</h2><p>اگر نشانی دانلود مستقیم خالی باشد، فایل <bdi>downloads/CitanoTV.apk</bdi> در صورت وجود استفاده می‌شود.</p><table class="form-table">';
    foreach (CITANO_TV_LINKS as $key=>$label) {
        printf('<tr><th><label for="tv-%1$s">%2$s</label></th><td><input id="tv-%1$s" type="url" class="regular-text" dir="ltr" name="citano_tv_links[%1$s]" value="%3$s" placeholder="https://">',
            esc_attr($key), esc_html($label), esc_attr($values[$key] ?? ''));
        if ($key === 'apk') {
            printf(' <label>نسخهٔ برنامه <input type="text" dir="ltr" name="citano_tv_links[apk_version]" value="%s" size="10" required></label>',
                esc_attr($values['apk_version'] ?? CITANO_TV_APK_VERSION));
        } else {
            printf(' <label><input type="checkbox" name="citano_tv_links[%s_enabled]" value="1" %s> فعال روی سایت</label>',
                esc_attr($key), checked(!empty($values[$key.'_enabled']), true, false));
        }
        echo '</td></tr>';
    }
    echo '</table>';
}

function citano_tv_request() {
    return untrailingslashit((string)wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH))
        === wp_parse_url(home_url(CITANO_TV_PATH), PHP_URL_PATH);
}

add_filter('render_block', static function ($html) {
    if (!str_contains($html, 'cv8-submenu') || !str_contains($html, 'id="primary-menu"') || str_contains($html, 'data-tv-download')) return $html;
    $active = citano_tv_request();
    if ($active) {
        $html = str_replace(['class="cv2-current" href="/"','class="cv8-download"'], ['href="/"','class="cv8-download dl-nav-current"'], $html);
    }
    $link = '<a data-tv-download href="'.esc_url(home_url(CITANO_TV_PATH)).'"'.($active?' aria-current="page"':'').'>تلویزیون</a>';
    return preg_replace_callback('~<div class="cv8-submenu"[^>]*>.*?(?=</div>)~s', static fn($match)=>$match[0].$link, $html, 1) ?? $html;
}, 120);

add_action('template_redirect', static function () {
    if (!citano_tv_request()) return;
    global $wp_query;
    $wp_query->is_404 = $wp_query->is_home = false;
    status_header(200);
    remove_action('template_redirect','redirect_canonical');
    add_filter('pre_get_document_title', static fn()=>'دانلود سیتانو تی‌وی | سیتانو', 100);
    add_filter('template_include', static fn()=>__DIR__.'/tv-page.php', 4000);
    add_action('wp_enqueue_scripts', static function () {
        wp_enqueue_style('citano-tv-download',plugins_url('tv.css',__FILE__),['citano','dashicons'],'1.2.2');
    });
}, 0);
