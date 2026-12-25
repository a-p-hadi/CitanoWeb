<?php
defined('ABSPATH') || exit;
$response = wp_safe_remote_get(citano_api_origin().'/api/v1/stylists/'.rawurlencode($id).'/referral-campaigns/public/', [
    'timeout' => 4, 'redirection' => 0, 'limit_response_size' => 262144,
    'headers' => ['Accept'=>'application/json', 'X-Client-App'=>'citano', 'X-Client-Platform'=>'web',
        'X-Client-Build'=>(string)max(1, (int)get_option('citano_directory_web_build', 2))],
]);
if (wp_remote_retrieve_response_code($response) !== 200) return;
$campaigns = json_decode(wp_remote_retrieve_body($response), true);
if (!is_array($campaigns) || !$campaigns) return;
$cards = [];
foreach ($campaigns as $campaign) {
    if (($campaign['is_active'] ?? false) !== true || ($campaign['stylist_id'] ?? '') !== $id) continue;
    if (!preg_match('~^https://citano\.ir(/barber/(?:[a-z][a-z0-9_-]{2,31}/)?campaign/[A-Za-z0-9_-]{11})$~D', $campaign['public_url'] ?? '', $route)) continue;
    $discount = (int) ($campaign['discount_percent'] ?? 0);
    $threshold = (int) ($campaign['threshold'] ?? 0);
    if ($discount < 1 || $discount > 100 || $threshold < 1) continue;
    $service = trim($campaign['reward_service_name'] ?? '') ?: 'خدمت';
    $reward = $discount === 100 ? $service.' رایگان' : citano_sd_number($discount).'٪ تخفیف '.$service;
    $cards[$route[1]] = [
        trim($campaign['name'] ?? '') ?: 'دعوت از دوستان',
        $reward.' با '.citano_sd_number($threshold).' معرفی موفق',
        $discount === 100,
    ];
}
if (!$cards) return;
?>
<section class="ap-card ap-campaigns" aria-labelledby="ap-campaign-title">
    <h2 id="ap-campaign-title">کمپین‌های فعال</h2>
    <?php if (count($cards) > 2): ?>
    <details><summary><span>مشاهده همه</span><span>نمایش کمتر</span></summary></details>
    <?php endif ?>
    <div class="ap-campaign-list">
    <?php foreach ($cards as $path => [$name, $description, $gift]): ?>
        <a href="<?= esc_url(home_url($path)) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
            <?php if ($gift): ?>
                <path d="M2 8h20v4H2zM4 12v10h16V12M12 8v14M12 8C1 8 5-4 12 8c7-12 11 0 0 0Z"/>
            <?php else: ?>
                <path d="M2 5h20v5a2 2 0 0 0 0 4v5H2v-5a2 2 0 0 0 0-4ZM9 15l6-6"/><circle cx="9" cy="10" r="1"/><circle cx="15" cy="14" r="1"/>
            <?php endif ?>
            </svg>
            <span><strong><?= esc_html($name) ?></strong><?= esc_html($description) ?></span>
        </a>
    <?php endforeach ?>
    </div>
</section>
