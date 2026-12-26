<?php
/**
 * Plugin Name: Citano Doctor Profile Layout
 * Description: Responsive layout for the public Citano doctor profiles.
 * Version: 1.1.0
 */

defined('ABSPATH') || exit;

function citano_medical_menu_visible(): bool {
    return (bool) get_option('citano_medical_menu_visible', false);
}

add_action('admin_init', static function () {
    register_setting('general', 'citano_medical_menu_visible', [
        'type' => 'boolean',
        'default' => false,
        'sanitize_callback' => 'rest_sanitize_boolean',
    ]);
    add_settings_field('citano_medical_menu_visible', 'منوی پزشکی سیتانو', static function () {
        ?>
        <input type="hidden" name="citano_medical_menu_visible" value="0">
        <label><input type="checkbox" name="citano_medical_menu_visible" value="1" <?php checked(citano_medical_menu_visible()); ?>>
            نمایش منوی پزشکی و همهٔ زیرمنوهای آن در هدر سایت
        </label>
        <p class="description">با برداشتن تیک، منو در موبایل و دسکتاپ مخفی می‌شود. نشانی مستقیم صفحات پزشکی همچنان در دسترس است.</p>
        <?php
    }, 'general');
});

// Remove the original theme button before the browser paints the shared navigation.
add_filter('render_block', static function ($html) {
    if (!str_contains($html, 'data-citano-info') || citano_medical_menu_visible()) return $html;
    return preg_replace('~<button\b[^>]*\bdata-citano-info=["\']doctors["\'][^>]*>.*?</button>~is', '', $html) ?? $html;
}, 100);

add_action('init', static function () {
    add_rewrite_rule('^dr/?$', 'index.php?citano_doctor_directory=1', 'top');
    if (!get_option('citano_doctor_directory_routes')) {
        flush_rewrite_rules(false);
        update_option('citano_doctor_directory_routes', 1);
    }
    register_post_type('citano_doctor_review', [
        'labels' => ['name' => 'نظرات پزشکان', 'singular_name' => 'نظر پزشک'],
        'public' => false,
        'show_ui' => true,
        'supports' => ['title', 'editor', 'custom-fields'],
    ]);
});

add_action('init', static function () {
    if (get_option('citano_doctor_directory_apache_v1')) {
        return;
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/misc.php';
    $target = wp_parse_url(home_url('/index.php'), PHP_URL_PATH);
    if (!is_string($target) || !preg_match('#^/[a-zA-Z0-9_./-]+$#D', $target)) {
        return;
    }
    $root = get_home_path();
    $file = $root . '.htaccess';
    if (file_exists($file) ? !is_writable($file) : !is_writable($root)) {
        return;
    }
    $rules = [
        '<IfModule mod_rewrite.c>',
        'RewriteEngine On',
        'RewriteRule ^dr/?$ ' . $target . '?citano_doctor_directory=1 [QSA,L]',
        '</IfModule>',
    ];
    if (insert_with_markers($file, 'Citano doctor directory', $rules)) {
        update_option('citano_doctor_directory_apache_v1', 1, false);
    }
}, 90);

register_deactivation_hook(__FILE__, static function () {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/misc.php';
    $file = get_home_path() . '.htaccess';
    if (is_file($file) && is_writable($file)) {
        insert_with_markers($file, 'Citano doctor directory', []);
    }
    delete_option('citano_doctor_directory_apache_v1');
    delete_option('citano_doctor_directory_routes');
});

add_filter('query_vars', static function ($vars) {
    $vars[] = 'citano_doctor_directory';
    return $vars;
});
add_filter('pre_handle_404', static function ($handled) {
    return get_query_var('citano_doctor_directory') ? true : $handled;
});
add_filter('redirect_canonical', static function ($redirect) {
    return get_query_var('citano_doctor_directory') ? false : $redirect;
});
add_filter('pre_get_document_title', static function ($title) {
    return get_query_var('citano_doctor_directory') ? 'جست‌وجوی پزشکان | سیتانو' : $title;
}, PHP_INT_MAX);
add_filter('document_title_parts', static function ($parts) {
    if (get_query_var('citano_doctor_directory')) {
        $parts['title'] = 'جست‌وجوی پزشکان';
    }
    return $parts;
});

function citano_doctor_review_account() {
    static $result = null;
    if ($result !== null) {
        return $result;
    }
    $result = [];
    if (!function_exists('citano_web_session_locked') || !function_exists('citano_web_api') || !defined('CITANO_WEB_SESSION_COOKIE')) {
        return $result;
    }
    $cookie = $_COOKIE[CITANO_WEB_SESSION_COOKIE] ?? '';
    if (!is_string($cookie) || !preg_match('/^[a-f0-9]{64}$/D', $cookie)) {
        return $result;
    }
    global $wpdb;
    $key = 'citano_web_' . hash('sha256', $cookie);
    $lock = substr($key, 0, 64);
    if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 4)', $lock)) !== '1') {
        return $result;
    }
    try {
        [$status, $session] = citano_web_session_locked($key, 'access');
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
    $account_id = $session['me']['personal_account_id'] ?? '';
    if ($status !== 200 || !$account_id || empty($session['access_token'])) {
        return $result;
    }
    $result = ['name' => '', 'complete' => ($session['me']['profile_complete'] ?? false) === true];
    if (!$result['complete']) {
        return $result;
    }
    [$status, $account] = citano_web_api('accounts/' . rawurlencode((string) $account_id) . '/', 'GET', null, $session['access_token']);
    $first = trim(sanitize_text_field($account['first_name'] ?? ''));
    $last = trim(sanitize_text_field($account['last_name'] ?? ''));
    if ($status === 200 && $first !== '' && preg_match('/^\X/u', $last, $initial)) {
        $result['name'] = $first . ' ' . $initial[0] . '.';
        $result['full_name'] = $first . ' ' . $last;
    }
    return $result;
}

function citano_doctor_review_nonce_action($id) {
    $cookie = defined('CITANO_WEB_SESSION_COOKIE') ? ($_COOKIE[CITANO_WEB_SESSION_COOKIE] ?? '') : '';
    return 'citano_doctor_review_' . $id . '_' . hash('sha256', is_string($cookie) ? $cookie : '');
}

function citano_doctor_submit_review() {
    $id = absint($_POST['doctor_id'] ?? 0);
    $account = citano_doctor_review_account();
    $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
    $submitted = $_POST['review_text'] ?? '';
    $review = is_string($submitted) ? trim(sanitize_textarea_field(wp_unslash($submitted))) : '';
    $status = $account ? 'invalid' : 'login';
    if ($account && $account['name'] === '') {
        $status = 'profile';
    }
    if (!empty($account['name'])) {
        check_admin_referer(citano_doctor_review_nonce_action($id));
    }
    if (!empty($account['name']) && $id && $rating >= 1 && $rating <= 5 && $review !== '' && strlen($review) <= 8000 && empty($_POST['review_website']) && (function_exists('citano_pp_artist_api') || function_exists('citano_artist_api'))) {
        $doctor_api = function_exists('citano_pp_artist_api') ? 'citano_pp_artist_api' : 'citano_artist_api';
        $doctor = $doctor_api('/doctors/' . $id . '/');
        if (!is_wp_error($doctor)) {
            $user = wp_get_current_user();
            $author = $user->ID;
            if (!$author) {
                $administrators = get_users(['role' => 'administrator', 'fields' => 'ID', 'number' => 1, 'orderby' => 'ID']);
                $author = (int) ($administrators[0] ?? 0);
            }
            $post_id = wp_insert_post([
                'post_type' => 'citano_doctor_review',
                'post_author' => $author,
                'post_status' => 'publish',
                'post_title' => sprintf('نظر برای %s', sanitize_text_field($doctor['full_name'] ?? (string) $id)),
                'post_content' => wp_slash($review),
                'meta_input' => [
                    '_citano_doctor_id' => $id,
                    '_citano_rating' => $rating,
                    '_citano_review_name' => $account['name'],
                ],
            ], true);
            $status = is_wp_error($post_id) || !$post_id ? 'error' : 'published';
            if (is_wp_error($post_id)) {
                error_log('Citano review storage: ' . $post_id->get_error_code());
            }
        } else {
            error_log('Citano review profile lookup: ' . $doctor->get_error_code());
            $status = 'error';
        }
    }
    wp_safe_redirect(add_query_arg(['citano_doctor' => $id, 'review_status' => $status], home_url('/index.php')) . '#cdp-review-title', 303);
    exit;
}
add_action('admin_post_citano_doctor_review', 'citano_doctor_submit_review');
add_action('admin_post_nopriv_citano_doctor_review', 'citano_doctor_submit_review');

function citano_public_account_label() {
    nocache_headers();
    $account = citano_doctor_review_account();
    wp_send_json(['full_name' => $account['full_name'] ?? '']);
}
add_action('wp_ajax_citano_public_account_label', 'citano_public_account_label');
add_action('wp_ajax_nopriv_citano_public_account_label', 'citano_public_account_label');

add_action('wp_enqueue_scripts', static function () {
    wp_enqueue_style('citano-medical-menu', plugins_url('medical-menu.css', __FILE__), [], '1.0.74');
    if (citano_medical_menu_visible()) {
        wp_enqueue_script('citano-medical-menu', plugins_url('medical-menu.js', __FILE__), [], '1.0.61', true);
    }
    if (get_query_var('citano_doctor_directory')) {
        wp_enqueue_style('ctseo-directory-design', plugins_url('citano-seo/directory-design.css'), [], '1.10.0');
        wp_enqueue_style('citano-haircut', plugins_url('citano-city-layout/haircut.css'), [], '1.2.19');
        wp_enqueue_script('citano-haircut', plugins_url('citano-city-layout/haircut.js'), [], '1.2.14', true);
        wp_enqueue_style('citano-doctor-directory', plugins_url('doctor-directory.css', __FILE__), ['citano', 'dashicons'], '1.0.61');
        wp_enqueue_script('citano-doctor-locations', plugins_url('doctor-locations.js', __FILE__), [], '1.0.34', true);
    }
    if (wp_script_is('citano-account-menu', 'enqueued')) {
        wp_enqueue_script('citano-profile-completion', plugins_url('profile-completion.js', __FILE__), ['citano-account-menu'], '1.0.27', true);
        wp_add_inline_style('citano-account-menu', '.citano-profile-incomplete .citano-user-menu{display:none!important}');
    }
}, 100);

add_filter('template_include', static function ($template) {
    if (get_query_var('citano_doctor_directory')) {
        return __DIR__ . '/doctor-directory.php';
    }
    if (!defined('CITANO_PP_DIR') || !get_query_var('citano_doctor')) {
        return $template;
    }
    $doctor_templates = [
        realpath(CITANO_PP_DIR . 'doctor-profile.php'),
        realpath(get_template_directory() . '/doctor-profile.php'),
    ];
    $resolved_template = realpath($template);
    if (!$resolved_template || !in_array($resolved_template, $doctor_templates, true)) {
        return $template;
    }

    add_action('wp_enqueue_scripts', static function () {
        wp_enqueue_style('citano-doctor-layout', plugins_url('doctor.css', __FILE__), ['citano', 'dashicons'], '1.0.73');
        wp_enqueue_script('citano-doctor-layout', plugins_url('doctor.js', __FILE__), [], '1.0.73', true);
    }, 60);

    return __DIR__ . '/profile.php';
}, 2000);
















