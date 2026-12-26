<?php
defined('ABSPATH') || exit;

add_action('admin_menu', static function () {
    add_theme_page('صفحات خطای سیتانو', 'صفحات خطا', 'edit_theme_options', 'citano-errors', static function () {
        echo '<div class="wrap"><h1>صفحات خطای سیتانو</h1><p>پیش‌نمایش وردپرس کد واقعی خطا را برمی‌گرداند. نسخهٔ مستقل بدون اجرای وردپرس نمایش داده می‌شود.</p>';
        echo '<table class="widefat striped"><thead><tr><th>کد</th><th>عنوان</th><th>وردپرس</th><th>نسخهٔ مستقل</th></tr></thead><tbody>';
        foreach (citano_error_catalog() as $code => [$title]) {
            $url = wp_nonce_url(add_query_arg('citano_error_preview', $code, home_url('/')), 'citano_error_'.$code);
            $file = 'errors/'.$code.'.html';
            $ready = is_readable(get_theme_file_path($file)) && is_readable(get_theme_file_path('assets/'.$code.'.png'));
            printf('<tr><td>%s</td><td>%s</td><td><a href="%s" target="_blank" rel="noopener">پیش‌نمایش</a></td><td>%s</td></tr>',
                citano_error_number($code), esc_html($title), esc_url($url),
                $ready ? '<a target="_blank" rel="noopener" href="'.esc_url(get_theme_file_uri($file)).'">مشاهده</a>' : 'فایل ناقص است');
        }
        echo '</tbody></table></div>';
    });
});

add_action('template_redirect', static function () {
    if (!isset($_GET['citano_error_preview']) || wp_is_json_request() || !current_user_can('edit_theme_options')) return;
    $code = absint($_GET['citano_error_preview']);
    if (!isset(citano_error_catalog()[$code]) || !wp_verify_nonce($_GET['_wpnonce'] ?? '', 'citano_error_'.$code)) return;
    remove_action('template_redirect', 'redirect_canonical');
    add_filter('template_include', static fn() => citano_error_template($code), 9100);
}, -110);
