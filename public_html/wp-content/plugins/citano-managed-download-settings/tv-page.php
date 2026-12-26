<?php
defined('ABSPATH') || exit;
$links = get_option('citano_tv_links', CITANO_TV_DEFAULTS);
if (empty($links['apk']) && is_readable(ABSPATH.'downloads/CitanoTV.apk')) {
    $links['apk'] = home_url('/downloads/CitanoTV.apk');
}
$action = static function ($key, $label) use ($links) {
    if (empty($links[$key]) || ($key !== 'apk' && empty($links[$key.'_enabled']))) {
        echo '<span class="tv-action tv-soon">به‌زودی</span>';
        return;
    }
    printf('<a class="tv-action" href="%s"%s>%s</a>', esc_url($links[$key]), $key === 'apk' ? ' download' : '', esc_html($label));
};
$asset = static fn($name)=>esc_url(plugins_url($name, __FILE__));
?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('citano-tv-page'); ?> dir="rtl">
<?php wp_body_open(); block_template_part('header'); ?>
<main id="main" class="ctv-download">
 <section class="tv-brand">
    <img class="tv-icon" src="<?= $asset('tv-icon.png') ?>" width="120" height="120" alt="">
    <h1>سیتانو تی‌وی</h1>
    <div class="tv-english" dir="ltr">CITANO TV</div>
    <p>سیتانو را روی تلویزیون هوشمند خود تماشا کنید.</p>
    <img class="tv-device" src="<?= $asset('tv.png') ?>" width="1536" height="1024" fetchpriority="high" alt="تلویزیون و کنترل سیتانو تی‌وی">
 </section>
 <section class="tv-options" aria-labelledby="tv-heading">
    <h2 id="tv-heading">دریافت سیتانو تی‌وی</h2>
    <p>روش مناسب تلویزیون خود را انتخاب کنید.</p>
    <section class="tv-platform tv-android">
        <h3 dir="ltr"><i><svg viewBox="0 0 32 32" aria-hidden="true" fill="currentColor"><path d="M7 11a9 8 0 0 1 18 0ZM7 13h18v11H7Z"/><path d="M4 14v8m24-8v8M12 24v5m8-5v5" stroke="currentColor" stroke-width="4" stroke-linecap="round"/><path d="M12 6 9 1m11 5 3-5" stroke="currentColor"/><circle cx="12" cy="8" r="1" fill="white"/><circle cx="20" cy="8" r="1" fill="white"/></svg></i>Android TV &amp; Google TV</h3>
        <div class="tv-row">
            <i><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M3 16v4h18v-4"/></svg></i>
            <b>دانلود مستقیم<small>نسخهٔ <bdi dir="ltr"><?= esc_html($links['apk_version'] ?? CITANO_TV_APK_VERSION) ?></bdi></small></b><?php $action('apk','دانلود مستقیم'); ?>
        </div>
        <?php foreach (['bazaar'=>'بازار','myket'=>'مایکت'] as $key=>$label): ?>
        <div class="tv-row">
            <i><img alt="" src="<?= esc_url(plugins_url('citano-myket/'.$key.'-icon.png')) ?>"></i>
            <b><?= esc_html($label) ?></b><?php $action($key,'دریافت از '.$label); ?>
        </div>
        <?php endforeach ?>
    </section>
    <section class="tv-platform tv-stores">
        <h3 dir="ltr"><i><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M12 17v4m-5 0h10"/></svg></i><bdi>تلویزیون‌های ال‌جی و سامسونگ</bdi></h3>
        <?php foreach (['lg'=>['LG Content Store','LG','Home را روی کنترل بزنید و Apps یا LG Content Store را باز کنید.'], 'samsung'=>['Samsung Apps','SAMSUNG','Home را روی کنترل بزنید. در بخش Apps، جست‌وجو را انتخاب کنید.']] as $type=>[$store,$brand,$guide]): ?>
        <details>
          <summary class="tv-row"><img class="tv-store-logo" src="<?= $asset($type.'.svg') ?>" alt=""><b dir="ltr"><?= $store ?></b><span class="tv-action">راهنمای نصب</span></summary>
          <p><?= $guide ?> عبارت <bdi>Citano TV</bdi> را جست‌وجو کنید. اگر برنامه برای مدل و منطقهٔ تلویزیون شما در دسترس بود، «نصب» را بزنید.</p>
        </details>
        <?php endforeach ?>
    </section>
    <section class="tv-platform tv-web">
        <h3 dir="ltr"><i><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><ellipse cx="12" cy="12" rx="4" ry="10"/><path d="M2 12h20M4 6h16M4 18h16"/></svg></i><bdi>نسخهٔ وب</bdi></h3>
        <div class="tv-row"><i><span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span></i><b>وب‌اپلیکیشن (PWA)<small>بدون نیاز به نصب</small></b><?php $action('web','اجرای نسخهٔ وب'); ?></div>
    </section>
 </section>
</main>
<?php block_template_part('footer-about'); wp_footer(); ?>
</body></html>
