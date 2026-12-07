<?php
defined('ABSPATH') || exit;
$zoom = 16;
$tile_count = 1 << $zoom;
$latitude = max(-85.0511, min(85.0511, (float) $lat));
$x = (((float) $lon + 180) / 360) * $tile_count;
$y = (1 - asinh(tan(deg2rad($latitude))) / M_PI) / 2 * $tile_count;
$tile_x = (int) floor($x);
$tile_y = (int) floor($y);
$offset_x = (int) round(256 * (1 + $x - $tile_x));
$offset_y = (int) round(256 * (1 + $y - $tile_y));
$osm_url = 'https://www.openstreetmap.org/?mlat=' . rawurlencode($lat) . '&mlon=' . rawurlencode($lon) . '#map=16/' . $lat . '/' . $lon;
?>
<div class="citano-salon-map">
    <a class="citano-map-viewport" href="<?php echo esc_url($osm_url); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr('نمایش موقعیت ' . $title . ' روی نقشه'); ?>">
        <span class="citano-map-tiles" aria-hidden="true" style="<?php echo esc_attr('--map-x:' . $offset_x . 'px;--map-y:' . $offset_y . 'px'); ?>">
        <?php for ($dy = -1; $dy <= 1; $dy++) :
            for ($dx = -1; $dx <= 1; $dx++) :
                $column = ($tile_x + $dx + $tile_count) % $tile_count;
                $row_index = max(0, min($tile_count - 1, $tile_y + $dy));
                $src = 'https://tile.openstreetmap.org/' . $zoom . '/' . $column . '/' . $row_index . '.png';
                ?>
                <img src="<?php echo esc_url($src); ?>" width="256" height="256" loading="lazy" decoding="async" alt="">
            <?php endfor;
        endfor; ?>
        </span>
        <span class="citano-map-pin" aria-hidden="true"><?php echo citano_artist_icon('pin'); ?></span>
        <span class="citano-map-open">نمایش روی نقشه</span>
    </a>
    <a class="citano-map-attribution" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" lang="en" dir="ltr">© OpenStreetMap contributors</a>
</div>
