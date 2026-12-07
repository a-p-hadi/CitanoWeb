<?php
defined('ABSPATH') || exit;
$page = citcity_page();
$city = $page['value'];

$profiles = ctseo_landing_rows($page);
?>
<!doctype html><html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><?php wp_head(); ?></head><body <?php body_class(); ?> dir="rtl"><?php wp_body_open(); block_template_part('header');
?>
<main id="main" class="cc-city" dir="rtl">
<nav class="cc-crumb" aria-label="مسیر صفحه"><a href="/">خانه</a> / <a href="/barber/">آرایشگاه‌ها</a> / <?php echo esc_html($city); ?></nav>
<div class="cc-hero"><div><h1>نوبت آرایشگاه در <?php echo esc_html($city); ?></h1><p>سالن‌ها و آرایشگران دارای پروفایل عمومی در سیتانو را بررسی کنید و با خدمات و راه‌های دسترسی آن‌ها آشنا شوید.</p></div><?php if ($page['key']==='city-isfahan') { ?><img src="<?php echo esc_url(plugins_url('bridge.png',__FILE__)); ?>" width="467" height="170" alt="نمای سی‌وسه‌پل اصفهان"><?php } ?></div>
<p class="cc-notice">انتخاب خدمت، زمان آزاد و ثبت نوبت در اپلیکیشن سیتانو انجام می‌شود.</p>
<section><h2>سالن‌ها و آرایشگران <?php echo esc_html($city); ?></h2>
<div class="cc-tools" hidden><div role="group" aria-label="نوع پروفایل"><?php foreach (['all'=>'همه','salon'=>'سالن‌ها','stylist'=>'آرایشگران'] as $key=>$label) { ?><button type="button" data-kind="<?php echo esc_attr($key); ?>" aria-pressed="<?php echo $key==='all'?'true':'false'; ?>"><?php echo esc_html($label); ?></button><?php } ?></div><form role="search"><input type="search" aria-label="جست‌وجوی نام یا خدمت" placeholder="جست‌وجوی نام یا خدمت در <?php echo esc_attr($city); ?>"><button>جست‌وجو</button></form></div>
<div class="cc-cards"><?php foreach ($profiles as $row) { $salon=$row['kind']==='salon'; $services=$row['services']??[];
$detail = citano_api_json('/'.($salon?'salons':'stylists').'/'.rawurlencode($row['id']).'/');
$image = '';
$portrait = '';
if (is_array($detail) && ($detail['id'] ?? '') === $row['id']) {
    if (!$salon) {
        $workplace = ctseo_artist_card_workplace($detail);
        $image = $workplace['image'];
        $portrait = citano_api_image($detail['photo_url'] ?? '');
    } else foreach (['card_image_url', 'cover_url'] as $field) {
        $image = citano_api_image($detail[$field] ?? '');
        if ($image) break;
    }
} ?>
<article data-kind="<?php echo esc_attr($row['kind']); ?>" data-search="<?php echo esc_attr(implode(' ',array_merge([$row['name']],$services))); ?>"><?php if (!$salon) { ?>
<span class="cc-stylist-media">
<?php if ($image) { ?><img class="cc-workplace" src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($workplace['name']); ?>" loading="lazy"><?php } ?>
<span class="cc-portrait"><?php if ($portrait) { ?><img src="<?php echo esc_url($portrait); ?>" alt="<?php echo esc_attr($row['name']); ?>" loading="lazy"><?php } else { ?><svg role="img" aria-label="عکس پروفایل ثبت نشده" viewBox="0 0 64 64"><circle cx="32" cy="23" r="12"/><path d="M10 58c0-15 9-23 22-23s22 8 22 23"/></svg><?php } ?></span>
</span>
<?php } elseif ($image) { ?><img class="cc-cover" src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($row['name']); ?>" loading="lazy"><?php } else { ?><div class="cc-cover cc-no-photo">بدون تصویر</div><?php } ?><div><h3><?php echo esc_html($row['name']); ?> <?php if (!empty($row['has_blue_badge'])) { ?><span aria-label="تأییدشده" title="تأییدشده"></span><?php } ?></h3><small><b><?php echo $salon?'سالن':'آرایشگر'; ?></b> <i aria-hidden="true">📍</i> <?php echo esc_html($city); ?></small><p><?php foreach(array_slice($services,0,count($services)>3?2:3) as $service) { ?><em><?php echo esc_html($service); ?></em><?php } if(count($services)>3){ ?><em>+ خدمات بیشتر</em><?php } elseif(!$services){ ?><em>جزئیات در پروفایل</em><?php } ?></p><a href="<?php echo esc_url($row['url']); ?>">مشاهده پروفایل　←</a></div></article><?php } ?></div>
<p class="cc-empty" role="status" <?php if($profiles) echo 'hidden'; ?>>پروفایلی برای نمایش پیدا نشد.</p><small>فهرست با تغییر اطلاعات پروفایل‌ها به‌روز می‌شود.</small></section>
<?php $services=array_filter(ctseo_landings(),fn($item)=>$item['type']==='service' && get_post_status($item['id'])==='publish' && array_filter($profiles,fn($r)=>ctseo_landing_matches($item,$r))); if ($services) { ?>
<section class="cc-services"><h2>خدمات قابل بررسی در <?php echo esc_html($city); ?></h2><div><?php foreach($services as $item) { ?><a href="<?php echo esc_url(home_url($item['path'])); ?>"><?php $icon=substr($item['key'],8); if(file_exists(__DIR__.'/'.$icon.'.png')) { ?><img alt="" width="38" height="32" src="<?php echo esc_url(plugins_url($icon.'.png',__FILE__)); ?>"><?php } ?><?php echo esc_html($item['value']); ?></a><?php } ?></div></section><?php } ?>
<div class="cc-info"><section><h3>قبل از انتخاب نوبت چه چیزهایی را بررسی کنیم؟</h3><p>پروفایل ارائه‌دهنده، خدمات، تصاویر و محل سالن را بررسی کنید. اگر نشانی کامل نیست، پیش از مراجعه با سالن هماهنگ کنید.</p><a href="/barber/">جست‌وجو در فهرست سالن‌ها و آرایشگران ←</a></section>
<section><h3>قیمت و زمان خالی چگونه مشخص می‌شود؟</h3><p>داشتن پروفایل فعال به معنی وجود نوبت خالی در همین لحظه نیست. هزینه و مدت خدمت به انتخاب شما و تنظیمات ارائه‌دهنده بستگی دارد. اطلاعات نهایی را در مسیر رزرو بررسی کنید.</p><a href="/download/citano">دریافت اپلیکیشن سیتانو برای مشتریان ←</a></section></div>
<h2>راهنمای قدم بعدی</h2><div class="cc-info"><section><h3>چطور در سیتانو نوبت آرایشگاه بگیریم؟</h3><a href="/barber/guide/how-to-book/">مطالعه راهنما ←</a></section><section><h3>راهنماهای کاربردی دریافت نوبت آرایشگاه</h3><a href="/barber/guide/all/">مشاهده راهنماها ←</a></section></div>
</main><?php wp_enqueue_script('citcity-filter',plugins_url('filter.js',__FILE__),[],'1.0.0',true); block_template_part('footer-about'); wp_footer(); ?></body></html>
