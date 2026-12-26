<?php
/**
 * Plugin Name: Citano Account
 * Description: Shared Citano app sign-in and personal profile for the public website.
 * Version: 1.4.0
 */
defined('ABSPATH') || exit;
require_once __DIR__.'/session.php';
function citano_account_asset($name) {
    $url = plugins_url($name, __FILE__);
    return wp_parse_url($url, PHP_URL_HOST) === 'citano.ir' ? set_url_scheme($url, 'https') : $url;
}
function citano_account_url() {
    return home_url('/login');
}
add_filter('request', static function ($vars) {
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (untrailingslashit((string) $path) !== wp_parse_url(citano_account_url(), PHP_URL_PATH)) return $vars;
    return ['citano_account' => '1'];
});
add_action('template_redirect', static function () {
    if (get_query_var('citano_account') !== '1' || !in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD'], true)) return;
    $path = wp_parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $login = wp_parse_url(citano_account_url(), PHP_URL_PATH);
    if ($path === $login || ($path !== $login.'/' && !empty($_GET['account_view']))) return;
    $args = wp_unslash($_GET);
    unset($args['citano_account']);
    if (wp_safe_redirect(add_query_arg(urlencode_deep($args), citano_account_url()), 302)) exit;
}, 0);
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
    wp_enqueue_script('citano-account-menu', citano_account_asset('menu.js'), ['citano'], '1.4.0', true);
}, 99);
