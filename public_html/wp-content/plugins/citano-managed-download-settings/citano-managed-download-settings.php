<?php
/**
 * Plugin Name: Citano Managed Download Settings
 * Description: Removes manual APK inputs for the CI/CD-managed Citano and CitanoBarber releases.
 * Version: 1.4.0
 * Requires PHP: 7.4
 * Author: Citano
 */
defined('ABSPATH') || exit;
require_once __DIR__.'/tv.php';

function citano_managed_download_settings_page() {
    if (!current_user_can('manage_options') || !function_exists('citano_download_products')) return;
    $values = get_option('citano_download_links', []);
    if (!is_array($values)) $values = [];
    $sibapp_links = get_option('citano_sibapp_links', []);
    $kinds = ['apk'=>'فایل APK', 'bazaar'=>'کافه‌بازار', 'web'=>'وب‌اپلیکیشن', 'sibche'=>'سیبچه'];
    echo '<div class="wrap"><h1>لینک‌های دانلود سیتانو</h1><p>دانلود مستقیم سیتانو و سیتانوباربر به‌صورت خودکار از فرایند انتشار برنامه‌ها مدیریت می‌شود و ورودی دستی ندارد. لینک‌های فروشگاه‌ها و وب‌اپ را می‌توانید در این صفحه تغییر دهید.</p><form method="post" action="options.php">';
    settings_fields('citano_download_settings');
    foreach (citano_download_products() as $key=>$label) {
        echo '<h2>'.esc_html($label).'</h2>';
        if (in_array($key, ['citano','barber'], true)) {
            echo '<p class="description">دانلود مستقیم: مدیریت خودکار از طریق انتشار CI/CD.</p>';
        }
        echo '<table class="form-table">';
        foreach ($kinds as $kind=>$title) {
            if ($kind === 'sibche') {
                echo '<tr><th scope="row"><label for="citano-sibapp-'.esc_attr($key).'">سیب‌اپ</label></th><td><input class="regular-text" type="url" dir="ltr" id="citano-sibapp-'.esc_attr($key).'" name="citano_sibapp_links['.esc_attr($key).']" value="'.esc_attr($sibapp_links[$key] ?? '').'" placeholder="https://"></td></tr>';
            }
            if ($kind === 'apk' && in_array($key, ['citano','barber'], true)) continue;
            $name = $key.'_'.$kind;
            echo '<tr><th><label for="dl-'.esc_attr($name).'">'.esc_html($title).'</label></th><td><input class="regular-text" type="url" dir="ltr" id="dl-'.esc_attr($name).'" name="citano_download_links['.esc_attr($name).']" value="'.esc_attr($values[$name] ?? '').'" placeholder="https://"></td></tr>';
        }
        do_action('citano_download_settings_product_fields', $key);
        echo '</table>';
    }
    citano_tv_link_fields();
    submit_button('ذخیره لینک‌ها');
    echo '</form></div>';
}

add_action('admin_menu', function () {
    // Replace this form only; retain its existing menu, permission, nonce and option schema.
    if (!function_exists('citano_download_settings_page')) return;
    $hook = 'appearance_page_citano-download-links';
    remove_action($hook, 'citano_download_settings_page');
    add_action($hook, 'citano_managed_download_settings_page');
}, 100);

function citano_preserve_managed_apk_settings($value, $old_value) {
    // The theme sanitizer fills missing inputs with empty strings. Preserve the
    // historical fallback values when this settings form is saved. Release
    // manifests and programmatic publication remain entirely unchanged.
    if (!is_admin() || !current_user_can('manage_options') ||
        !isset($_POST['option_page']) || $_POST['option_page'] !== 'citano_download_settings') return $value;
    if (!is_array($value)) return $value;
    $old_value = is_array($old_value) ? $old_value : [];
    foreach (['citano_apk','barber_apk'] as $key) {
        if (array_key_exists($key, $old_value)) $value[$key] = $old_value[$key];
        else unset($value[$key]);
    }
    return $value;
}
add_filter('pre_update_option_citano_download_links', 'citano_preserve_managed_apk_settings', 99, 2);


add_action('admin_init', function () {
    register_setting('citano_download_settings', 'citano_sibapp_links', [
        'type' => 'array',
        'default' => [],
        'sanitize_callback' => function ($input) {
            $links = [];
            foreach (array_keys(citano_download_products()) as $key) {
                $url = $input[$key] ?? '';
                $links[$key] = is_string($url) ? esc_url_raw(trim($url), ['https', 'http']) : '';
            }
            return $links;
        },
    ]);
});

function citano_sibapp_download_product() {
    $page = get_queried_object();
    if (!($page instanceof WP_Post) || $page->post_type !== 'page' ||
        !preg_match('/^download-(citano|barber|med)$/D', $page->post_name, $match)) {
        return null;
    }
    return $match[1];
}

add_filter('render_block_core/group', function ($html, $block) {
    $classes = preg_split('/\s+/', $block['attrs']['className'] ?? '');
    if (!in_array('dl-sibche', $classes, true) || !($key = citano_sibapp_download_product())) {
        return $html;
    }

    $links = get_option('citano_sibapp_links', []);
    $url = esc_url($links[$key] ?? '', ['https', 'http']);
    $action = $url
        ? '<a class="dl-unavailable" href="'.$url.'">دریافت از سیب‌اپ</a>'
        : '<p class="dl-unavailable">به‌زودی</p>';
    return '<div class="wp-block-group dl-method dl-sibapp"><div class="wp-block-group dl-method-copy"><h3 class="wp-block-heading">سیب‌اپ</h3><p>دریافت از فروشگاه iOS</p></div>'.$action.'</div>'.$html;
}, 80, 2);

add_filter('render_block_core/image', static function ($html, $block) {
    $product = citano_sibapp_download_product();
    if (!in_array($product, ['citano', 'barber'], true)) return $html;
    $classes = preg_split('/\s+/', $block['attrs']['className'] ?? '');
    $assets = [
        'dl-phone-'.$product => $product === 'barber' ? 'barber-phone.png' : 'phone.png',
        'dl-app-icon' => $product === 'barber' ? 'barber-icon.png' : 'customer-icon.png',
    ];
    foreach ($assets as $class=>$file) {
        if (!in_array($class, $classes, true)) continue;
        $image = new WP_HTML_Tag_Processor($html);
        if ($image->next_tag('IMG')) {
            $image->set_attribute('src', plugins_url($file, __FILE__));
            $image->remove_attribute('srcset');
            $image->remove_attribute('sizes');
            return $image->get_updated_html();
        }
    }
    return $html;
}, 20, 2);

add_action('wp_enqueue_scripts', function () {
    if (!citano_sibapp_download_product()) return;
    if (in_array(citano_sibapp_download_product(), ['citano', 'barber'], true)) {
        wp_enqueue_style('citano-customer-download', plugins_url('customer.css', __FILE__), ['citano','dashicons'], '1.4.0');
    }

    $icon = esc_url(plugins_url('sibapp-icon.png', __FILE__));
    wp_add_inline_style('citano', '.dl-sibapp:before{background-color:#e5f5ff;background-image:url("'.$icon.'")}');
}, 99);
