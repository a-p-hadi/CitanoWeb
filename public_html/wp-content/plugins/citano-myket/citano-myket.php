<?php
/**
 * Plugin Name: Citano Myket Downloads
 * Version: 1.0.5
 */
defined('ABSPATH') || exit;

function citano_myket_products() {
    return ['download-citano'=>'سیتانو','download-barber'=>'سیتانوباربر','download-med'=>'سیتانومد'];
}

function citano_myket_url($value) {
    if (!is_string($value)) return '';
    $parts = wp_parse_url(trim($value));
    if (($parts['scheme'] ?? '') !== 'https' ||
        !in_array($parts['host'] ?? '', ['myket.ir','www.myket.ir'], true) ||
        !preg_match('~^/app/[a-zA-Z0-9_.]+/?$~D', $parts['path'] ?? '') ||
        isset($parts['user']) || isset($parts['port'])) return '';
    return esc_url_raw(trim($value), ['https']);
}

add_filter('render_block_core/group', function ($html, $block) {
    $classes = preg_split('/\s+/', $block['attrs']['className'] ?? '');
    if (in_array('dl-apk', $classes, true)) {
        $tags = new WP_HTML_Tag_Processor($html);
        while ($tags->next_tag('A')) {
            $href = $tags->get_attribute('href');
            if (!is_string($href)) continue;
            $path = wp_parse_url($href, PHP_URL_PATH);
            $filename = rawurldecode(basename($path ?? ''));
            if (!preg_match('/-(\d+\.\d+\.\d+)(?:\+\d+)?\.apk$/iD', $filename, $match)) continue;
            return preg_replace('~</p>~i', ' <small>· نسخه <bdi dir="ltr">'.esc_html($match[1]).'</bdi></small></p>', $html, 1);
        }
        return $html;
    }
    if (!in_array('dl-bazaar', $classes, true)) return $html;
    $page = get_queried_object();
    if (!($page instanceof WP_Post) || $page->post_type !== 'page' || !isset(citano_myket_products()[$page->post_name])) return $html;
    $links = get_option('citano_myket_links', []);
    $url = citano_myket_url($links[$page->post_name] ?? '');
    $action = $url
        ? '<a class="dl-unavailable" href="'.esc_url($url).'">دریافت از مایکت</a>'
        : '<p class="dl-unavailable">به‌زودی</p>';
    return $html.'<div class="wp-block-group dl-method dl-myket"><div class="wp-block-group dl-method-copy"><h3 class="wp-block-heading">مایکت</h3><p>دریافت از فروشگاه مایکت</p></div>'.$action.'</div>';
}, 80, 2);

add_action('wp_enqueue_scripts', function () {
    if (!is_page(array_keys(citano_myket_products()))) return;
    $icon = esc_url(set_url_scheme(plugins_url('myket-icon.png', __FILE__), 'https'));
    foreach (['bazaar','sibche'] as $store) {
        $asset = esc_url(set_url_scheme(plugins_url($store.'-icon.png', __FILE__), 'https'));
        wp_add_inline_style('citano', '.dl-page .dl-'.$store.':before{background-image:url("'.$asset.'?ver=1.0.2")}');
    }
    wp_add_inline_style('citano', '.dl-myket:before{background-color:#e5f5ff;background-image:url("'.$icon.'?ver=1.0.2")} .dl-page .dl-myket a.dl-unavailable{background:#092b49;color:#fff}');

}, 99);

function citano_myket_sanitize_links($input) {
    $output = [];
    foreach (citano_myket_products() as $slug => $title) {
        $output[$slug] = citano_myket_url($input[$slug] ?? '');
    }
    return $output;
}

add_action('admin_init', function () {
    $args = ['type'=>'array', 'sanitize_callback'=>'citano_myket_sanitize_links'];
    register_setting('citano_myket', 'citano_myket_links', $args);
    register_setting('citano_download_settings', 'citano_myket_links', $args);
});

function citano_myket_link_input($slug, $value) {
    return '<input class="regular-text" dir="ltr" type="url" id="citano-myket-'.esc_attr($slug).'" name="citano_myket_links['.esc_attr($slug).']" value="'.esc_attr($value).'" placeholder="https://myket.ir/app/">';
}

add_action('citano_download_settings_product_fields', function ($product) {
    $slug = 'download-'.$product;
    if (!isset(citano_myket_products()[$slug])) return;

    $links = get_option('citano_myket_links', []);
    echo '<tr><th scope="row"><label for="citano-myket-'.esc_attr($slug).'">مایکت</label></th><td>'.citano_myket_link_input($slug, $links[$slug] ?? '').'</td></tr>';
});

add_action('admin_menu', function () {
    add_options_page('دانلود از مایکت','دانلود از مایکت','manage_options','citano-myket',function () {
        $links = get_option('citano_myket_links', []);
        echo '<div class="wrap"><h1>لینک‌های رسمی مایکت</h1><form method="post" action="options.php">';
        settings_fields('citano_myket');
        foreach (citano_myket_products() as $slug => $title) {
            echo '<p><label>'.esc_html($title).' '.citano_myket_link_input($slug, $links[$slug] ?? '').'</label></p>';
        }
        submit_button();
        echo '</form></div>';
    });
});
