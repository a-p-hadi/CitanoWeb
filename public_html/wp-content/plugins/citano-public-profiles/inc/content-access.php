<?php
defined('ABSPATH') || exit;

function citano_pp_content_audience(array $row): string {
 $country=strtoupper(trim((string)($row['country_id']??'')));
 if($country!==''&&$country!=='IR')return 'public';
 if($country===''&&!in_array(trim((string)($row['country']??'')),['ایران','Iran','IR'],true))return 'unavailable';
 $audience=$row['website_content_audience']??'';
 if(in_array($audience,['public','women'],true))return $audience;
 return match($row['photo_url']??''){
  'https://api.citano.ir/static/citano-defaults/male-v2.webp'=>'public',
  'https://api.citano.ir/static/citano-defaults/female-v2.webp'=>'women',
  default=>'unavailable',
 };
}
function citano_pp_content_access(array $row): string {
 $audience=citano_pp_content_audience($row);
 if($audience==='public')return 'allowed';
 nocache_headers();
 header('Cache-Control: private, no-store',true);
 if($audience!=='women')return 'unavailable';
 $viewer=function_exists('citano_web_content_viewer')?citano_web_content_viewer():'guest';
 return match($viewer){'female'=>'allowed','male'=>'restricted',default=>$viewer};
}
function citano_pp_gallery_style(): void {
 wp_enqueue_style('citano-profile-gallery', plugins_url('assets/profile-gallery.css', dirname(__DIR__).'/citano-public-profiles.php'), [], (string) filemtime(dirname(__DIR__).'/assets/profile-gallery.css'));
}
function citano_pp_content_notice(string $access, string $tab): void {
 if($access==='guest'){
  $url=function_exists('citano_account_url')?citano_account_url():wp_login_url();
  $label=['portfolio'=>'نمونه‌کارها','models'=>'مدل‌ها','education'=>'آموزش‌ها'][$tab]??'محتوا';
  echo '<div class="ap-gallery-notice"><span class="ap-gallery-lock" aria-hidden="true"></span><div class="ap-gallery-notice-copy"><strong>'
   .esc_html('برای دیدن '.$label.' وارد شوید').'</strong><p>'
   .esc_html('پس از ورود به سیتانو، '.$label.' در این پروفایل را ببینید.').'</p></div><a class="ap-gallery-login" href="'
   .esc_url($url).'">ورود یا ثبت‌نام</a></div>';
 }elseif($access==='restricted'){
  $label=['portfolio'=>'نمونه‌کارها','models'=>'مدل‌ها','education'=>'آموزش‌ها'][$tab]??'محتوا';
  echo '<div class="ap-gallery-notice"><span class="ap-gallery-lock" aria-hidden="true"></span><div class="ap-gallery-notice-copy"><strong>'
   .esc_html('مشاهدهٔ این '.$label.' ویژهٔ خانم‌هاست').'</strong><p>'
   .esc_html('برای رزرو نوبت باید پروفایل آرایشگران و سالنهای زیبایی آقایان را جستجو کنید.').'</p></div></div>';
 }else{
  echo '<div class="ap-empty">امکان بررسی دسترسی به این محتوا موقتاً فراهم نیست.</div>';
 }
}

/** Booking access is separate from permission to view gallery content. */
function citano_pp_booking_blocked(array $row, bool $salon): bool {
 $gender=$salon?($row['service_gender']??''):($row['website_booking_gender']??'');
 if(!$salon&&$gender===''&&in_array($row['country_id']??$row['country']??'', ['IR','ایران','Iran'],true)){
  $gender=match(citano_pp_content_audience($row)){'women'=>'female','public'=>'male',default=>''};
 }
 if(!in_array($gender,['female','male'],true))return false;
 if(!headers_sent()){
  nocache_headers();
  header('Cache-Control: private, no-store',true);
 }
 $viewer=function_exists('citano_web_content_viewer')?citano_web_content_viewer():'guest';
 return in_array($viewer,['female','male'],true)&&$viewer!==$gender;
}
