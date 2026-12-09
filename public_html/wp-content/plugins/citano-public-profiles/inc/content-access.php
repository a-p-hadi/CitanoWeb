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
 return $viewer==='female'?'allowed':$viewer;
}
function citano_pp_content_notice(string $access): void {
 if($access==='guest'){
  $url=function_exists('citano_account_url')?citano_account_url():wp_login_url();
  echo '<div class="ap-empty">برای دیدن این محتوا باید وارد حساب سیتانو شوید. <a href="'.esc_url($url).'">ورود به حساب</a></div>';
 }elseif($access==='restricted'){
  echo '<div class="ap-empty">دیدن این محتوا فقط برای خانم‌ها مجاز است.</div>';
 }else{
  echo '<div class="ap-empty">امکان بررسی دسترسی به این محتوا موقتاً فراهم نیست.</div>';
 }
}
