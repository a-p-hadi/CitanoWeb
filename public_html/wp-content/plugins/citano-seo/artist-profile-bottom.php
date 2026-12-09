<?php
defined('ABSPATH')||exit;
function ctseo_artist_profile_guides($keys){
 $copy=[
  'how-to-book'=>['چطور در سیتانو نوبت آرایشگاه بگیریم؟','مراحل انتخاب آرایشگر، خدمت و زمان نوبت را ببینید.','مطالعه راهنما','calendar'],
  'no-available-times'=>['چرا ساعت آزاد نمی‌بینم و چطور نوبتم را پیگیری کنم؟','پاسخ پرسش‌های مربوط به زمان‌های آزاد و پیگیری نوبت را بخوانید.','مشاهده راهنما','followup']
 ];$cards='';
 foreach(array_unique($keys) as $key){
  if(!isset($copy[$key])||!ctseo_guide_live($g=ctseo_guide($key)))continue;
  [$title,$text,$cta,$icon]=$copy[$key];
  $cards.='<li class="ctartist-next-card"><span class="ctartist-next-icon ctartist-icon-'.esc_attr($icon).'" aria-hidden="true"></span><h3>'.esc_html($title).'</h3><p>'.esc_html($text).'</p><a href="'.esc_url(home_url($g['path'])).'">'.esc_html($cta).'<span aria-hidden="true">←</span></a></li>';
 }
 return $cards?'<nav class="ctseo-guide-related ctartist-next" aria-labelledby="ctartist-next-title"><h2 id="ctartist-next-title">راهنمای قدم بعدی</h2><p class="ctartist-next-intro">برای رزرو و پیگیری نوبت، از این راهنماها کمک بگیرید.</p><ul>'.$cards.'</ul></nav>':'';
}
function ctseo_artist_profile_city($page,$city){
 return '<nav class="ctseo-local-nav ctartist-city" aria-label="آرایشگاه‌های شهر"><span class="ctartist-city-icon" aria-hidden="true"></span><div><h2>سالن‌ها و آرایشگران '.esc_html($city).'</h2><p>برای دیدن گزینه‌های دیگر در این شهر، فهرست را بررسی کنید.</p></div><a href="'.esc_url(home_url($page['path'])).'">مشاهده فهرست '.esc_html($city).'<span aria-hidden="true">←</span></a></nav>';
}
add_action('wp_enqueue_scripts',function(){
 $profile=ctseo_profile_data();
 if(($profile&&in_array($profile['kind'],['salon','stylist'],true))||(function_exists('citano_artist_request')&&citano_artist_request()))wp_enqueue_style('ctseo-artist-profile-bottom',plugins_url('artist-profile-bottom.css',__FILE__),[],'1.11.7');
},2205);

add_action('wp_enqueue_scripts',function(){ $profile=ctseo_profile_data();if($profile&&$profile['kind']==='salon'){
    wp_enqueue_style('ctseo-salon-title',plugins_url('salon-title.css',__FILE__),[],'1.11.8');
    wp_enqueue_script('ctseo-salon-artist-navigation',plugins_url('salon-artist-navigation.js',__FILE__),[],'1.11.9',true);
   } },2210);

add_action('wp_enqueue_scripts',function(){if(function_exists('citano_artist_request')&&citano_artist_request()){wp_enqueue_style('ctseo-artist-service-scroll',plugins_url('artist-services-scroll.css',__FILE__),[],'1.11.4');wp_enqueue_script('ctseo-artist-service-scroll',plugins_url('artist-services-scroll.js',__FILE__),[],'1.11.4',true);}},2215);

// The workplace card opens the salon; keep service selection as a separate link.
add_action('template_redirect',function(){
 if(is_admin()||is_feed())return;
 ob_start(function($html){
  $profile=ctseo_profile_data();if(!$profile||$profile['kind']!=='stylist')return $html;
  $row=$profile['row'];$rating=$row['average_rating']??null;$count=$row['rating_count']??null;
  $score=is_numeric($rating)&&(float)$rating>=1&&(float)$rating<=5&&is_numeric($count)&&(int)$count>0;
  $persian=['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹','.'=>'٫'];
  $formatted=$score?strtr(number_format((float)$rating,2,'.',''),$persian):'';
  $label=$score?$formatted.' از ۵، بر اساس '.strtr((string)(int)$count,$persian).' امتیاز':
   (($count!==null&&is_numeric($count)&&(int)$count===0)?'هنوز امتیازی ثبت نشده است':'امتیاز در دسترس نیست');
  $value=$score?'<span>'.esc_html($formatted).'</span><span class="ctartist-rating-star" aria-hidden="true">★</span>':'—';
  $html=preg_replace_callback('~<dt>امتیاز</dt><dd\b[^>]*>\s*—\s*</dd>~u',static function()use($label,$value){
   return '<dt>امتیاز</dt><dd title="'.esc_attr($label).'" aria-label="'.esc_attr($label).'">'.$value.'</dd>';
  },$html,1);
  return preg_replace_callback('~<a\b[^>]*class="ap-salon\b[^"]*"[^>]*href="([^"]+)"[^>]*>.*?</a>~s',function($m){
   $id=ctseo_badge_link_id($m[1],true);if(!$id)return $m[0];
   $record=ctseo_lookup($id);
   $url=($record&&$record['kind']==='salon')?$record['url']:add_query_arg(['citano_directory'=>1,'citano_salon'=>$id],home_url('/index.php'));
   $card=preg_replace('~href="[^"]+"~','href="'.esc_url($url).'"',$m[0],1);
   return $card.'<a class="ctartist-workplace-services" href="'.esc_url(html_entity_decode($m[1],ENT_QUOTES|ENT_HTML5,'UTF-8')).'">خدمات این آرایشگر در سالن</a>';
  },$html);
 });
},-11);

// Make the body of each salon artist card open its public profile.
add_action('template_redirect',function(){
 if(is_admin()||is_feed()||($_GET['salon_tab']??'')!=='artists')return;
 ob_start(function($html){
  $profile=ctseo_profile_data();
  if(!$profile||$profile['kind']!=='salon'||!function_exists('citano_pp_artist_url'))return $html;
  return preg_replace_callback('~<article\b[^>]*class="[^"]*\bsp-artist-card\b[^"]*"[^>]*>.*?</article>~s',static function($match)use($profile){
   $card=$match[0];
   if(!preg_match('~<a\b[^>]*class="sp-book-artist"[^>]*href="([^"]+)"~',$card,$link))return $card;
   $query=wp_parse_url(html_entity_decode($link[1],ENT_QUOTES|ENT_HTML5,'UTF-8'),PHP_URL_QUERY);
   parse_str((string)$query,$args);
   $id=$args['citano_booking']??'';
   if(!is_string($id)||!preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D',$id))return $card;
   $url=citano_pp_artist_url($id,['artist_salon'=>$profile['row']['id']]);
   preg_match('~data-sp-person="([^"]*)"~',$card,$person);
   $name=html_entity_decode($person[1]??'',ENT_QUOTES|ENT_HTML5,'UTF-8');
   $label=$name!==''?'مشاهده پروفایل '.$name:'مشاهده پروفایل هنرور';
   return substr($card,0,-10).'<a class="ctseo-stylist-card-link" href="'.esc_url($url).'" aria-label="'.esc_attr($label).'"></a></article>';
  },$html);
 });
},-12);
