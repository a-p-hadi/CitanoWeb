<?php
defined('ABSPATH')||exit;require_once __DIR__.'/inc/salon-page.php';
$id=(string)get_query_var('citano_salon_profile');$row=$GLOBALS['ctseo_directory_entries']['salon'][$id]??citano_pp_artist_api('/salons/'.$id.'/');$failed=is_wp_error($row);
nocache_headers();
$profile_contacts=!$failed&&function_exists('citano_pp_contacts')?citano_pp_contacts($row,'salons'):[];
$booking_blocked=!$failed&&function_exists('citano_pp_booking_blocked')&&citano_pp_booking_blocked($row,true);
$tabs=['services'=>'خدمات','artists'=>'هنروران','reviews'=>'نظرات','certificates'=>'گواهینامه‌ها'];$tab=sanitize_key(is_string($_GET['salon_tab']??null)?$_GET['salon_tab']:'services');if(!isset($tabs[$tab]))$tab='services';
if($tab==='artists'){nocache_headers();header('Cache-Control: private, no-store',true);}
$title=$failed?'سالن در دسترس نیست':sanitize_text_field($row['name']??'');$canonical=$GLOBALS['citano_address_context']['canonical']??home_url('/');
$directory_profile=!$failed && ($row['source']??'')==='secondary';
if ($directory_profile) {
 $canonical=(function_exists('ctseo_directory_url')?ctseo_directory_url($row['public_url']??''):'')?:add_query_arg('citano_salon',$id,home_url('/barber/'));
 $row['description']='';
 $GLOBALS['citano_address_context']['canonical']=$canonical;
 $booking_blocked=true;
}
if (!$failed && citano_pp_public_handle() === '') {
 $public_url = ($row['public_url'] ?? '') ?: citano_pp_directory_salon_url($id);
 if (is_string($public_url) && preg_match('#^https://citano\.ir/barber/[a-z][a-z0-9_-]{2,31}$#D', $public_url)) {
  nocache_headers();
  wp_safe_redirect($tab === 'services' ? $public_url : add_query_arg('salon_tab', $tab, $public_url), 302, 'Citano Public Profiles');
  exit;
 }
}
$download=get_page_by_path('download-citano',OBJECT,'page');$app=$download?get_permalink($download):home_url('/');$amenities=$hours=$content=[];$groups=[];
if($directory_profile){
 if($tab==='artists'&&!empty($row['has_directory_team'])){
  $content=citano_sp_tab_rows($id,$tab,$row);
  if(!is_wp_error($content)&&function_exists('ctseo_directory_url')){
   foreach($content as $member){
    $link=ctseo_directory_url($member['public_url']??'');
    if($link){
     $GLOBALS['citano_artist_urls'][$member['id']]=$link;
     $GLOBALS['citano_pp_artist_urls'][$member['id']]=$link;
    }
   }
  }
 }
}elseif(!$failed){
 $amenities=citano_sp_rows($id,'amenities');$hours=citano_sp_rows($id,'opening-hours');
 if($tab==='services'){$content=citano_sp_rows($id,'services');if(!is_wp_error($content))$groups=citano_sp_groups($content);}
 else{$content=citano_sp_tab_rows($id,$tab,$row);}
}
$base=defined('CITANO_PP_FILE')?plugins_url('assets/',CITANO_PP_FILE):get_template_directory_uri().'/assets/';wp_enqueue_style('citano-salon-profile',$base.'salon-profile.css',['citano'],'1.4.8');wp_enqueue_script('citano-salon-profile',$base.'salon-profile.js',[],'1.3.5',true);
citano_pp_artist_prepare_virtual_query();status_header($failed?(int)($row->get_error_data()['status']??503):200);nocache_headers();add_filter('document_title_parts',function($parts)use($title){$parts['title']=$title.' | سیتانو';return $parts;},99);remove_action('wp_head','rel_canonical');add_action('wp_head',function()use($canonical,$failed){echo '<link rel="canonical" href="'.esc_url($canonical).'">';if($failed)echo '<meta name="robots" content="noindex,follow">';});
?><!doctype html><html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><?php if(function_exists('citano_pp_gallery_style'))citano_pp_gallery_style();wp_head(); ?></head><body <?php body_class('citano-artist-design citano-salon-design citano-directory-design'); ?> dir="rtl"><?php wp_body_open();block_template_part('header'); ?>
<main class="sp-shell cv2-shell" id="main" data-sp-salon="<?php echo esc_attr($id); ?>"><div class="sp-overview"><nav class="sp-breadcrumb" aria-label="مسیر صفحه"><a href="<?php echo esc_url(home_url('/')); ?>">خانه</a> ‹ <a href="<?php echo esc_url(citano_directory_url_live()); ?>">آرایشگاه‌ها</a> ‹ <?php echo esc_html($title); ?></nav>
<?php if($failed){?><section class="sp-empty"><h1><?php echo esc_html($title); ?></h1><p><?php echo esc_html($row->get_error_message()); ?></p><a href="<?php echo esc_url($canonical); ?>">تلاش دوباره</a></section><?php }else{
$images=[];foreach(($row['gallery_images']??$row['cover_images']??[]) as $image){$src=citano_api_image($image['image_url']??'');if($src)$images[]=['url'=>$src,'caption'=>sanitize_text_field($image['caption']??$title)];}if(!$images){$src=citano_api_image($row['cover_url']??'')?:citano_api_image($row['photo_url']??'');$images[]=['url'=>$src?:'https://api.citano.ir/static/citano-defaults/salon-v2.webp','caption'=>$src?$title:'تصویر پیش‌فرض آرایشگاه'];}
$phones=$profile_contacts;$summary=$row['review_summary']??[];
?><section class="sp-hero"><div class="sp-intro"><div class="sp-salon-heading">
<?php $logo = citano_api_image($row['logo_url'] ?? ''); ?>
<span class="sp-salon-logo"><?php if ($logo) { ?><img src="<?php echo esc_url($logo); ?>" alt="" width="72" height="72"><?php } else { echo citano_pp_artist_icon('scissors'); } ?></span>
<h1><?php echo esc_html($title); ?></h1></div><div class="sp-meta"><span><?php echo citano_pp_artist_icon('pin');echo esc_html(implode('، ',array_filter([$row['city']??'',$row['district']??'']))); ?></span><?php $gender=['male'=>'ویژه آقایان','female'=>'ویژه بانوان','all'=>'بانوان و آقایان','unisex'=>'بانوان و آقایان'][$row['service_gender']??'']??'';if($gender){?><span class="sp-badge"><?php echo citano_pp_artist_icon('user');echo esc_html($gender); ?></span><?php }?></div>
<div class="sp-meta"><span><b class="sp-star">★</b> <?php echo isset($summary['average_rating'])?esc_html(citano_sd_number($summary['average_rating'],1).' ('.citano_sd_number($summary['count']??0).' نظر)'):'هنوز امتیازی ثبت نشده'; ?></span><?php if(!empty($row['chair_count'])){?><span><?php echo citano_sp_icon('chair');echo esc_html(citano_sd_number($row['chair_count']).' صندلی کاری'); ?></span><?php }?></div>
<?php if(!empty($row['is_demo']))echo '<p class="sp-badge">اطلاعات نمایشی</p>'; ?><p class="sp-description"><?php echo nl2br(esc_html($row['description']??'')); ?></p><div class="sp-actions"><?php if($booking_blocked): ?><button type="button" class="sp-button citano-booking-disabled" disabled aria-disabled="true" title="<?= $directory_profile?'رزرو آنلاین در حال حاضر فعال نیست':'رزرو این پروفایل برای حساب شما مجاز نیست' ?>">رزرو نوبت</button><?php else: ?><a class="sp-button" href="<?php echo esc_url(citano_sp_url(['salon_tab'=>'artists'])); ?>#sp-content"><?php echo citano_pp_artist_icon('calendar'); ?>رزرو نوبت</a><?php endif; ?><?php if($phones){?><a class="sp-button sp-outline" href="#sp-contact"><?php echo citano_sp_icon('phone'); ?>تماس با سالن</a><?php }?></div><div class="sp-actions sp-quiet"><button type="button" data-sp-share data-url="<?php echo esc_url($canonical); ?>"><?php echo citano_pp_artist_icon('share'); ?>اشتراک‌گذاری</button><a href="<?php echo esc_url($app); ?>"><?php echo citano_pp_artist_icon('heart'); ?>دنبال کردن در سیتانو</a></div></div>
<div class="sp-gallery"><?php if($images){?><button class="sp-main-photo" type="button" data-sp-zoom><img id="sp-main-image" src="<?php echo esc_url($images[0]['url']); ?>" alt="<?php echo esc_attr($images[0]['caption']); ?>" fetchpriority="high"></button><div class="sp-thumbnails"><button type="button" data-sp-prev aria-label="تصویر قبلی">‹</button><div><?php foreach($images as $i=>$image){?><button type="button" data-sp-image="<?php echo esc_url($image['url']); ?>" data-caption="<?php echo esc_attr($image['caption']); ?>" aria-label="<?php echo esc_attr('نمایش تصویر '.($i+1)); ?>" aria-pressed="<?php echo $i===0?'true':'false'; ?>"><img src="<?php echo esc_url($image['url']); ?>" alt="" loading="lazy"></button><?php }?></div><button type="button" data-sp-next aria-label="تصویر بعدی">›</button></div><p class="sp-image-count" aria-live="polite"><span data-sp-index>۱</span> از <?php echo esc_html(citano_sd_number(count($images))); ?></p><?php }else{?><div class="sp-no-photo">تصویری برای سالن ثبت نشده است</div><?php }?></div></section>
</div><div class="sp-details-card"><?php if(is_wp_error($amenities)){?><p class="sp-notice">امکانات سالن دریافت نشد.</p><?php }elseif($amenities){?><section class="sp-amenities" aria-labelledby="sp-amenities-title">
 <h2 id="sp-amenities-title">امکانات سالن</h2>
 <ul>
  <?php foreach ($amenities as $amenity) { ?>
   <li><?php echo citano_sp_icon($amenity['code'] ?? 'grid') ?: citano_sp_icon('grid'); ?><span><?php echo esc_html($amenity['name']); ?></span></li>
  <?php } ?>
 </ul>
</section><?php }?>
<nav class="sp-tabs" aria-label="بخش‌های سالن"><?php foreach($tabs as $key=>$label){?><a <?php if($tab===$key)echo 'aria-current="page"'; ?> href="<?php echo esc_url(citano_sp_url(['salon_tab'=>$key])); ?>#sp-content"><?php echo esc_html($label); ?></a><?php }?></nav><section id="sp-content" class="sp-content" data-sp-tab="<?php echo esc_attr($tab); ?>">
<?php if(is_wp_error($content)){?><p class="sp-empty">دریافت اطلاعات انجام نشد. <a href="<?php echo esc_url(citano_sp_url(['salon_tab'=>$tab])); ?>">تلاش دوباره</a></p><?php }elseif($tab==='services'){
if(is_wp_error($groups)){echo '<p class="sp-notice">دسته‌بندی دریافت نشد؛ همه خدمات نمایش داده می‌شوند.</p>';$groups=['خدمات'=>['icon'=>'scissors','items'=>$content]];}
?><div class="sp-service-layout"><?php if(count($groups)>1){?><aside class="sp-categories"><h2>دسته‌بندی خدمات</h2><?php foreach($groups as $name=>$group){?><button type="button" data-sp-category="<?php echo esc_attr($name); ?>" aria-pressed="false"><?php echo esc_html($name); ?><small>(<?php echo esc_html(citano_sd_number(count($group['items']))); ?>)</small></button><?php }?><button type="button" data-sp-category="" aria-pressed="true">همه خدمات</button></aside><?php }?><div class="sp-services"><div class="sp-service-heading"><h2 data-sp-heading>خدمات سالن</h2><label class="sp-search"><span class="screen-reader-text">جست‌وجوی خدمت</span><input type="search" data-sp-search placeholder="جست‌وجوی خدمت…"></label></div><div class="sp-service-grid"><?php foreach($groups as $name=>$group)foreach($group['items'] as $s){?><article class="sp-service" data-sp-group="<?php echo esc_attr($name); ?>" data-sp-name="<?php echo esc_attr($s['name']); ?>"><?php echo citano_pp_artist_service_icon(citano_pp_artist_group_icon($s['name'])); ?><h3><?php echo esc_html($s['name']); ?></h3><p>تعرفه و مدت با انتخاب هنرمند</p><a class="sp-small-button" href="<?php echo esc_url(citano_sp_url(['salon_tab'=>'artists'])); ?>#sp-content">انتخاب هنرمند</a></article><?php }?></div><p data-sp-no-results hidden>خدمتی با این جست‌وجو پیدا نشد.</p><?php if(!$content)echo '<p class="sp-empty">خدمتی ثبت نشده است.</p>'; ?></div></div>
<?php }else{include __DIR__.'/salon-tabs.php';}?></section>
</div>
<?php
$lat = $row['latitude'] ?? null;
$lon = $row['longitude'] ?? null;
$coords = is_numeric($lat) && is_numeric($lon) && abs((float)$lat)<=90 && abs((float)$lon)<=180;
$address = implode('، ', array_filter([$row['city']??'', $row['address']??'']));
$map = $coords ? 'https://www.openstreetmap.org/directions?to='.rawurlencode($lat.','.$lon) : '';
ob_start();
if ($map) {
 ?>
 <a class="sp-button sp-map-directions" href="<?php echo esc_url($map); ?>" target="_blank" rel="noopener noreferrer"><svg class="sd-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4z"/></svg>مسیریابی</a>
 <?php
}
$directions = ob_get_clean();
?>
<section id="sp-contact" class="sp-contact">
 <div class="sp-contact-info">
  <h2><?php echo citano_pp_artist_icon('pin'); ?>تماس و مسیر دسترسی</h2>
  <p class="sp-contact-address"><?php echo citano_pp_artist_icon('pin'); ?><?php echo esc_html($address); ?></p>
  <?php foreach ($phones as $phone) {
   $number = strtr($phone['number'], array_combine(
    preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
    array_merge(range(0, 9), range(0, 9))
   ));
   $dial = preg_replace('/[^+0-9]/', '', $number);
   $mobile = preg_match('/^(?:0|\+98|0098)?9[0-9]{9}$/D', $dial);
   ?>
   <p class="sp-contact-address">
    <?php if ($mobile) { ?>
     <svg class="sd-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
    <?php } else { echo citano_sp_icon('phone'); } ?>
    <?php citano_pp_phone_link($phone); ?>
   </p>
  <?php } ?>
  <details class="sp-weekly">
   <summary><?php echo citano_pp_artist_icon('calendar'); ?>برنامه هفتگی</summary>
   <?php if(is_wp_error($hours)){?><p>ساعات کاری دریافت نشد.</p><?php }elseif(!$hours){?><p>ساعات کاری ثبت نشده است.</p><?php }else{
    $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Tehran'));
    $weekday = (int)$today->format('N') - 1;
    $days = [5=>'شنبه',6=>'یکشنبه',0=>'دوشنبه',1=>'سه‌شنبه',2=>'چهارشنبه',3=>'پنجشنبه',4=>'جمعه'];
    ?>
    <div class="sp-weekly-table">
     <table aria-label="برنامه هفتگی سالن">
      <thead><tr><th scope="col">روز</th><th scope="col">ساعات کاری</th></tr></thead>
      <tbody>
       <?php foreach($days as $day=>$label){
        $date = $today->modify('+'.(($day-$weekday+7)%7).' days')->format('Y-m-d');
        $ranges = [];
        foreach($hours as $rule){
         if((int)$rule['weekday'] !== $day || ($rule['valid_from']??'') > $date || (!empty($rule['valid_to']) && $rule['valid_to'] <= $date)) continue;
         $ranges[(int)$rule['start_minute']][] = citano_sp_time($rule['start_minute']).' تا '.citano_sp_time($rule['end_minute']);
        }
        ksort($ranges);
        ?>
        <tr<?php if($day===$weekday)echo ' class="sp-weekly-today"'; ?>>
         <th scope="row"><?php echo esc_html($label); ?><?php if($day===$weekday){?><span>امروز</span><?php }?></th>
         <td><?php if(!$ranges){?><span class="sp-weekly-closed">تعطیل</span><?php }else foreach(array_unique(array_merge(...array_values($ranges))) as $range){?><div><?php echo esc_html($range); ?></div><?php }?></td>
        </tr>
       <?php }?>
      </tbody>
     </table>
     <?php if(!empty($row['is_demo'])){?><small>ساعات نمونه</small><?php }?>
    </div>
   <?php }?>
  </details>
  <div class="sp-directions-closed"><?php echo $directions; ?></div>
 </div>
 <div class="sp-map">
  <?php
  if($coords){
   $bbox=implode(',',[(float)$lon-.006,(float)$lat-.004,(float)$lon+.006,(float)$lat+.004]);
   ?>
   <iframe title="<?php echo esc_attr('موقعیت '.$title); ?>" loading="lazy" referrerpolicy="no-referrer" src="<?php echo esc_url('https://www.openstreetmap.org/export/embed.html?bbox='.rawurlencode($bbox).'&layer=mapnik&marker='.rawurlencode($lat.','.$lon)); ?>"></iframe>

  <?php }else{?><div class="sp-no-photo">موقعیت روی نقشه ثبت نشده است</div><?php }?>
  <div class="sp-directions-open"><?php echo $directions; ?></div>
 </div>
</section>
<dialog class="sp-lightbox"><button type="button" data-sp-close aria-label="بستن تصویر">×</button><img alt=""></dialog><p class="screen-reader-text" data-sp-live role="status"></p>
<?php }?></main><?php block_template_part('footer-about');wp_footer(); ?></body></html>




