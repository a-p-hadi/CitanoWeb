<?php
/**
 * Plugin Name: Citano Shared Interior Layout
 * Description: Renders public interior pages with the active theme's shared header and footer.
 * Version: 1.1.5
 */
defined('ABSPATH') || exit;

function citano_inner_region($html, $tag) {
    // Match only site navigation regions. Articles may have their own headers.
    $class = $tag === 'header' ? '(?:site-header|cv2-header)' : '(?:site-footer|cv2-footer)';
    return '~<'.$tag.'\b[^>]*\bclass="[^"]*(?<![\w-])'.$class.'(?![\w-])[^"]*"[^>]*>.*?</'.$tag.'>~is';
}

add_filter('template_include', function ($template) {
    if (wp_is_json_request() || is_feed() || is_embed() || is_trackback() || is_robots()) return $template;
    $path = untrailingslashit(wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    $root = untrailingslashit((string) wp_parse_url(home_url('/'), PHP_URL_PATH));
    $routes = ['citano_directory','citano_salon','citano_artist','citano_account','citano_booking','citano_doctor','citano_handle'];
    if (is_front_page() && in_array($path, [$root, $root.'/index.php'], true) && !array_intersect($routes, array_keys($_GET))) return $template;

    add_filter('body_class', static function ($classes) {
        $bookings = ($_GET['citano_account'] ?? '') === '1' && ($_GET['account_view'] ?? '') === 'bookings';
        if ($bookings || isset($_GET['citano_booking'])) {
            $classes = array_values(array_diff($classes, ['home', 'blog']));
        }
        if ($bookings) {
            $classes = array_values(array_diff($classes, ['citano-account-page', 'citano-directory-design']));
        }
        $classes[] = 'citano-shared-layout';
        return $classes;
    });
    add_action('wp_enqueue_scripts', static function () {
        wp_enqueue_style('citano-shared-layout', plugins_url('interior.css', __FILE__), [], '1.1.5');
    }, PHP_INT_MAX);

    $parts = [];
    foreach (['header'=>'header','footer'=>'footer-about'] as $tag=>$slug) {
        ob_start();
        block_template_part($slug);
        $part = ob_get_clean();
        if (!preg_match(citano_inner_region($part, $tag), $part, $matches)) return $template;
        $parts[$tag] = $matches[0];
    }

    // Run inside the site's existing link and account-state filters.
    ob_start(static function ($html) use ($parts) {
        foreach ($parts as $tag=>$part) {
            $html = preg_replace_callback(citano_inner_region($html, $tag), static fn()=>$part, $html, 1) ?? $html;
        }
        return $html;
    });
    return $template;
}, PHP_INT_MAX);
