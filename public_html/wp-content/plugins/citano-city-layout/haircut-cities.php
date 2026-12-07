<?php
defined('ABSPATH') || exit;
$city_paths = [];
foreach (ctseo_landings() as $landing) {
    if ($landing['type'] === 'city' && get_post_status($landing['id']) === 'publish') {
        $city_paths[$landing['value']] = $landing['path'];
    }
}
$slider_cities = array_intersect_key($city_paths, $groups);
if (!$slider_cities) return;
$landmarks = [
    'اصفهان' => [0, 0, 'سی‌وسه‌پل'],
    'تهران' => [48.02, 0, 'برج آزادی'],
    'شیراز' => [96.04, 0, 'حافظیه'],
    'مشهد' => [0, 50, 'حرم امام رضا'],
    'تبریز' => [48.02, 50, 'ائل‌گلی'],
    'اهواز' => [96.04, 50, 'پل سفید'],
    'ساری' => [0, 100, 'برج ساعت'],
    'کرج' => [48.02, 100, 'عمارت تاریخی'],
    'ارومیه' => [96.04, 100, 'بنای تاریخی'],
];
?>
<section class="hc-city-slider" aria-labelledby="hc-providers">
    <div class="hc-city-slider-head">
        <div><h2 id="hc-providers"><?php echo esc_html($slider_title ?? 'ارائه‌دهندگان کوتاهی موی مردانه به تفکیک شهر'); ?></h2><p>شهر خود را انتخاب کنید تا سالن‌ها و آرایشگرها را ببینید.</p></div>
    </div>
    <?php if ($groups) { ?>
    <div class="hc-city-slider-window">
        <div class="hc-city-viewport"><div class="hc-city-track">
            <?php foreach ($slider_cities as $city => $path) {
                $landmark = $landmarks[$city] ?? null;
                ?>
                <article class="hc-city-slide" data-city-name="<?php echo esc_attr($city); ?>">
                    <?php if ($landmark) { ?>
                        <div class="hc-city-art" style="<?php echo esc_attr('--hc-city-x:'.$landmark[0].'%;--hc-city-y:'.$landmark[1].'%;'); ?>"><span><?php echo esc_html($landmark[2]); ?></span></div>
                    <?php } ?>
                    <div class="hc-city-slide-body"><h3><?php echo esc_html($city); ?></h3><a href="<?php echo esc_url(home_url($path)); ?>">مشاهده سالن‌ها و آرایشگرها</a></div>
                </article>
            <?php } ?>
        </div></div>
        <button type="button" class="hc-city-arrow hc-city-prev" aria-label="شهر قبلی" hidden>›</button>
        <button type="button" class="hc-city-arrow hc-city-next" aria-label="شهر بعدی" hidden>‹</button>
    </div>
    <div class="hc-city-slider-foot">
        <div class="hc-city-dots" role="group" aria-label="انتخاب شهر"></div>
        <span class="hc-city-position"></span>
    </div>
    <?php } ?>
</section>
