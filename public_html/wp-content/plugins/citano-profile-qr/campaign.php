<?php
defined('ABSPATH') || exit;
nocache_headers();
$response = wp_remote_get('https://api.citano.ir/api/v1/referral-campaigns/public/'.$token.'/', [
    'timeout' => 6, 'redirection' => 0, 'headers' => ['Accept' => 'application/json'],
]);
$status = (int) wp_remote_retrieve_response_code($response);
$row = json_decode(wp_remote_retrieve_body($response), true);
if ($status === 200 && (!is_array($row) || ($row['is_active'] ?? null) !== true ||
    !preg_match('~^'.CITANO_QR_UUID.'$~D', (string)($row['stylist_id'] ?? '')) ||
    !preg_match('~^'.CITANO_QR_UUID.'$~D', (string)($row['id'] ?? '')) ||
    !isset($row['stylist_name'], $row['salon_name'], $row['threshold'], $row['reward_service_name'], $row['discount_percent']))) {
    $status = 503;
}
if (!in_array($status, [200, 404, 410], true)) $status = 503;
if (in_array($status, [200, 410], true)) {
    $canonical = (string)($row['public_url'] ?? '');
    if (!preg_match('~^https://citano\.ir(/barber/(?:[a-z][a-z0-9_-]{2,31}/)?campaign/'.$token.')$~D', $canonical, $route)) {
        $status = 503;
    } elseif ($path !== $route[1]) {
        wp_safe_redirect(home_url($route[1]), 302, 'Citano Campaign');
        exit;
    }
}
global $wp_query;
$wp_query->is_404 = $status === 404;
$wp_query->is_home = false;
status_header($status);
$title = $status === 200 ? (trim($row['name'] ?? '') ?: 'دعوت از دوستان') : 'دعوت از دوستان';
add_filter('pre_get_document_title', static fn() => esc_html($title).' | سیتانو', 100);
add_filter('wp_robots', static fn($robots) => ['noindex' => true] + $robots);
$number = static fn($n) => strtr(number_format((int)$n), ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹',','=>'٬']);
if ($status === 200) {
    set_query_var('citano_artist', $row['stylist_id']);
    add_filter('redirect_canonical', '__return_false', 100);
    $profile = dirname(dirname($route[1]));
    if ($profile === '/barber') $profile = '/artists/'.$row['stylist_id'].'/';
    add_action('wp_enqueue_scripts', static function () {
        wp_enqueue_style('citano-invite', plugins_url('invite.css', __FILE__), [], '1.7.1');
        wp_enqueue_script('citano-invite', plugins_url('invite.js', __FILE__), [], '1.7.0', true);
    });
    add_action('wp_footer', static function () use ($row, $title, $number, $profile) {
        require __DIR__.'/invite.php';
    }, 5);
    return;
}
get_header();
?>
<style>
.citano-campaign{margin:2rem auto 4rem;line-height:2;overflow-wrap:anywhere;color:#192f4c}
.citano-shared-layout .citano-campaign{width:var(--citano-interior-width)}
.citano-campaign h1{font-size:clamp(1.4rem,4vw,2rem);margin:.5rem 0}
.citano-campaign section{background:#edfafa;border-radius:20px;padding:clamp(1rem,3vw,2rem);margin:1rem 0}
.citano-campaign a{display:inline-block;background:#096675;color:white;padding:.6rem 1.3rem;border-radius:14px;text-decoration:none}
</style>
<main class="container citano-campaign" dir="rtl">
<h1><?= esc_html($title) ?></h1>
<?php if ($status === 410): ?><p>این کمپین به پایان رسیده است.</p>
<?php elseif ($status === 404): ?><p>کمپین پیدا نشد.</p>
<?php else: ?><p>اطلاعات کمپین در دسترس نیست. لطفاً کمی بعد دوباره تلاش کنید.</p>
<?php endif ?>
</main>
<?php get_footer(); exit;
