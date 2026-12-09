<?php
/**
 * Plugin Name: Citano Account
 * Description: Shared Citano app sign-in and personal profile for the public website.
 * Version: 1.1.50
 */
defined('ABSPATH') || exit;
require_once __DIR__.'/session.php';
function citano_account_asset($name) {
    $url = plugins_url($name, __FILE__);
    return wp_parse_url($url, PHP_URL_HOST) === 'citano.ir' ? set_url_scheme($url, 'https') : $url;
}
function citano_account_url() {
    return add_query_arg('citano_account', '1', home_url('/index.php'));
}
add_filter('query_vars', function ($vars) {
    $vars[] = 'citano_account';
    return $vars;
});
add_filter('pre_handle_404', function ($handled) {
    return get_query_var('citano_account') === '1' ? true : $handled;
});
add_filter('redirect_canonical', function ($url) {
    return get_query_var('citano_account') === '1' ? false : $url;
});
add_filter('template_include', function ($template) {
    return get_query_var('citano_account') === '1' ? __DIR__.'/account.php' : $template;
}, 1400);
add_filter('render_block', function ($html, $block) {
    if (($block['blockName'] ?? '') !== 'core/buttons' ||
        !in_array('cv2-actions', explode(' ', $block['attrs']['className'] ?? ''), true)) {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor($html);
    while ($tags->next_tag('A')) {
        $href = $tags->get_attribute('href');
        if (is_string($href) && str_ends_with($href, '#owners')) {
            $tags->set_attribute('href', citano_account_url());
            $tags->set_attribute('data-citano-login', '1');
        }
    }
    return $tags->get_updated_html();
}, 90, 2);
add_filter('render_block_core/html', function ($html) {
    if (!str_contains($html, 'id="primary-menu"') || !str_contains($html, '</nav>')) return $html;
    $link = '<a class="citano-account-mobile" data-citano-login="1" href="'.esc_url(citano_account_url()).'">ورود/عضویت</a>';
    return str_replace('</nav>', $link.'</nav>', $html);
}, 90);
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('citano-account-menu', citano_account_asset('menu.css'), ['citano'], '1.1.8');
    wp_enqueue_script('citano-account-menu', citano_account_asset('menu.js'), ['citano'], '1.1.40', true);
}, 99);
