<?php
defined('ABSPATH') || exit;
$salon_id = $data['selected']['id'] ?? '';
if (!preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D', $salon_id)) {
    return;
}
$salon = citano_recovered_salon_api('/salons/' . $salon_id . '/');
if (is_wp_error($salon)) {
    return;
}
$address = trim($salon['address'] ?? '');
$lat = $salon['latitude'] ?? null;
$lon = $salon['longitude'] ?? null;
$coords = is_numeric($lat) && is_numeric($lon) && abs((float) $lat) <= 90 && abs((float) $lon) <= 180;
if (!$address && !$coords) {
    return;
}
$directions_url = $coords ? 'https://www.openstreetmap.org/directions?to=' . rawurlencode($lat . ',' . $lon) : '';
?>
<section class="ap-card ap-salon-contact<?php echo $coords ? ' has-map' : ''; ?>" aria-labelledby="ap-salon-contact-heading">
    <div>
        <h2 id="ap-salon-contact-heading"><?php echo citano_artist_icon('pin'); ?> تماس و مسیر دسترسی</h2>
        <?php if (!empty($salon['name'])) : ?><p><strong><?php echo esc_html($salon['name']); ?></strong></p><?php endif; ?>
        <?php if ($address) : ?><p><?php echo esc_html($address); ?></p><?php endif; ?>
        <?php if ($directions_url) : ?>
            <a class="ap-button" href="<?php echo esc_url($directions_url); ?>" target="_blank" rel="noopener noreferrer">مسیریابی</a>
        <?php endif; ?>
    </div>
    <?php if ($coords) : ?>
        <div class="sp-map"><?php require __DIR__ . '/salon-map.php'; ?></div>
    <?php endif; ?>
</section>
