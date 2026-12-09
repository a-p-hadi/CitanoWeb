<?php
defined('ABSPATH')||exit;
function ctseo_public_image_path($value){
 if(!is_string($value)||strlen($value)>300)return '';
 if(str_starts_with($value,'https://api.citano.ir/'))$value=substr($value,strlen('https://api.citano.ir'));
 $u='[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}';
 return preg_match('~^/api/v1/(?:salons/'.$u.'/(?:photo|logo|card-image|cover-images/'.$u.'/image)|stylists/'.$u.'/(?:photo|(?:portfolio|models)/[1-9][0-9]*/images/[1-9][0-9]*))/$~D',$value)?$value:'';
}
function ctseo_image_url($src,$width){$path=ctseo_public_image_path($src);return $path?add_query_arg(['ctseo_image'=>'1','image_path'=>$path,'image_width'=>$width],home_url('/index.php')):$src;}
add_action('template_redirect',function(){
 if(($_GET['ctseo_image']??'')!=='1')return;
 $path=ctseo_public_image_path(wp_unslash($_GET['image_path']??''));$width=(int)($_GET['image_width']??0);
 if(!$path||!in_array($width,[160,480,960],true)){status_header(400);exit;}
 $private=false;
 if(preg_match('~^/api/v1/stylists/([a-f0-9-]{36})/(portfolio|models)/~',$path,$match)){
  nocache_headers();header('Cache-Control: private, no-store',true);
  $profile=function_exists('citano_pp_artist_api')?citano_pp_artist_api('/stylists/'.$match[1].'/'):null;
  if(!is_array($profile)||($profile['id']??'')!==$match[1]||citano_pp_content_access($profile)!=='allowed'){status_header(403);exit;}
  $private=citano_pp_content_audience($profile)!=='public';
 }
 $key='ctseo_img_v1_'.hash('sha256',$path.'|'.$width);$cached=get_transient($key);$bytes='';$mime='image/webp';
 if(is_array($cached)){$bytes=base64_decode($cached['body'],true);$mime=$cached['mime'];}
 if(!$bytes){
  $r=wp_safe_remote_get('https://api.citano.ir'.$path,['timeout'=>4,'redirection'=>0,'limit_response_size'=>6*1024*1024,'headers'=>['X-Client-App'=>'citano','X-Client-Platform'=>'web','X-Client-Build'=>(string)max(1,(int)get_option('citano_directory_web_build',2))]]);
  if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200){status_header(!is_wp_error($r)&&wp_remote_retrieve_response_code($r)===404?404:503);header('Cache-Control: no-store');exit;}
  $original=wp_remote_retrieve_body($r);$info=@getimagesizefromstring($original);
  if(!$info||$info[0]*$info[1]>24000000||!in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)){status_header(415);exit;}
  if(!function_exists('wp_tempnam'))require_once ABSPATH.'wp-admin/includes/file.php';
  $bytes=$original;$mime=$info['mime'];$temp=wp_tempnam('ctseo-preview');
  if($temp){
   file_put_contents($temp,$original);$editor=wp_get_image_editor($temp);$saved=null;
   if(!is_wp_error($editor)){
    $editor->set_quality(78);$resized=$info[0]<=$width?true:$editor->resize($width,null,false);
    if(!is_wp_error($resized))$saved=$editor->save($temp.'.webp','image/webp');
    if(is_array($saved)&&is_file($saved['path'])){$candidate=file_get_contents($saved['path']);if(strlen($candidate)<strlen($bytes)){$bytes=$candidate;$mime='image/webp';}wp_delete_file($saved['path']);}
   }
   wp_delete_file($temp);
  }
  if(strlen($bytes)<600000)set_transient($key,['body'=>base64_encode($bytes),'mime'=>$mime],30);
 }
 $etag='"'.hash('sha256',$bytes).'"';header('Content-Type: '.$mime);header('X-Content-Type-Options: nosniff');header($private?'Cache-Control: private, no-store':'Cache-Control: public, max-age=30');header('ETag: '.$etag);
 if(($_SERVER['HTTP_IF_NONE_MATCH']??'')===$etag){status_header(304);exit;}
 header('Content-Length: '.strlen($bytes));echo $bytes;exit;
},-50);
function ctseo_mobile_html($html){
 if(!str_contains($html,'</head>'))return $html;
 $base=plugins_url('optimized/',__FILE__);$tags=new WP_HTML_Tag_Processor($html);$portfolio=0;
 while($tags->next_tag()){
  $tag=$tags->get_tag();$class=(string)$tags->get_attribute('class');
  if($tag==='SMALL'&&str_contains($class,'cv6-english')){$tags->set_attribute('role','img');$tags->set_attribute('aria-label','CITANO');}
  if($tag==='A'&&str_contains($class,'cv2-logo'))$tags->set_attribute('aria-label','سیتانو CITANO، صفحه اصلی');
  if($tag==='BUTTON'&&str_contains($class,'sp-main-photo'))$tags->set_attribute('aria-label','نمایش تصویر سالن');
  if($tag==='A'&&$tags->get_attribute('download')==='citano-profile-qr.svg'&&!$tags->get_attribute('href'))$tags->set_attribute('href','#citano-profile-qr');
  if($tag==='SOURCE'&&str_contains((string)$tags->get_attribute('srcset'),'assets/mobile-salon.webp')){
   $tags->set_attribute('srcset',$base.'mobile-480.webp 480w, '.$base.'mobile-960.webp 960w');$tags->set_attribute('sizes','(max-width: 768px) calc(100vw - 28px), 960px');
  }
  if($tag!=='IMG')continue;
  $src=(string)$tags->get_attribute('src');if(!$src)continue;$tags->set_attribute('decoding','async');
  if(str_contains($src,'/assets/citano-brand-logo.png')){$tags->set_attribute('src',$base.'logo-360.webp');$tags->set_attribute('width',360);$tags->set_attribute('height',173);}
  elseif(str_contains($src,'/assets/mobile-salon.webp')){$tags->set_attribute('src',$base.'mobile-960.webp');$tags->set_attribute('srcset',$base.'mobile-480.webp 480w, '.$base.'mobile-960.webp 960w');$tags->set_attribute('sizes','(max-width: 768px) calc(100vw - 28px), 960px');}
  elseif(str_contains($src,'/assets/hero-reference-hq.webp')){$tags->set_attribute('src',$base.'hero-1280.webp');$tags->set_attribute('fetchpriority','high');}
  elseif(str_contains($src,'/assets/owners-wide.webp')){$tags->set_attribute('src',$base.'owners-1600.webp');$tags->set_attribute('srcset',$base.'owners-960.webp 960w, '.$base.'owners-1600.webp 1600w');$tags->set_attribute('sizes','(max-width: 780px) calc(100vw - 28px), 800px');}
  elseif(str_contains($src,'/assets/features-reference-hq.webp'))$tags->set_attribute('src',$base.'features-1200.webp');
  elseif($path=ctseo_public_image_path($src)){
   $width=480;if(str_contains($path,'/logo/')||str_contains($class,'ap-portrait')||str_contains($class,'ctdir-artist-portrait'))$width=160;
   if(str_contains($path,'/cover-images/'))$width=$tags->get_attribute('id')==='sp-main-image'?960:(str_contains($class,'ctdir-workplace-photo')?480:160);
   $tags->set_attribute('src',ctseo_image_url($src,$width));
   if(str_contains($class,'ap-portrait')){$tags->set_attribute('loading','eager');$tags->set_attribute('fetchpriority','high');}
   if(str_contains($path,'/portfolio/')&&$portfolio++<2){$tags->set_attribute('loading','eager');$tags->set_attribute('fetchpriority','high');}
  }
 }
 $html=$tags->get_updated_html();
 if(!empty($GLOBALS['ctseo_directory_partial']))$html=preg_replace('~(<form\b[^>]*\bid="sd-search"[^>]*>)~','<p class="ctseo-partial" role="status">بخشی از جزئیات سالن‌ها موقتاً دریافت نشد؛ نتایج خدمات ممکن است کامل نباشد. برای بررسی اطلاعات، صفحه سالن را باز کنید یا دوباره تلاش کنید.</p>$1',$html,1);
 return $html;
}
add_action('template_redirect',function(){if(!is_admin()&&!is_feed()&&(ctseo_home()||ctseo_directory()||in_array(ctseo_landing_current()['key']??'',['service-hair-color','service-facial','service-beard-trim','service-keratin','service-kids-haircut'],true)||get_query_var('citano_handle')||get_query_var('citano_artist')||get_query_var('citano_salon_profile')||!empty($_GET['citano_artist'])||!empty($_GET['citano_salon'])))ob_start('ctseo_mobile_html');},-5);
add_action('wp_enqueue_scripts',function(){if(ctseo_home()||ctseo_directory()||ctseo_profile_data()||in_array(ctseo_landing_current()['key']??'',['service-hair-color','service-facial','service-beard-trim','service-keratin','service-kids-haircut'],true))wp_enqueue_style('ctseo-mobile',plugins_url('mobile.css',__FILE__),[],'1.4.0');},2000);
add_action('wp_head',function(){
 if(ctseo_home()||ctseo_directory()||ctseo_profile_data()||in_array(ctseo_landing_current()['key']??'',['service-hair-color','service-facial','service-beard-trim','service-keratin','service-kids-haircut'],true))echo '<link rel="preload" href="'.esc_url(get_template_directory_uri().'/assets/vazirmatn.woff2').'" as="font" type="font/woff2" crossorigin>';
},1);
add_action('wp_enqueue_scripts',function(){
 if(!ctseo_home()&&!ctseo_directory()&&!ctseo_profile_data())return;
 wp_enqueue_script('ctseo-web-vitals',plugins_url('lib/web-vitals-6.2.3.js',__FILE__),[],'6.2.3',true);
 // Local Performance Timeline only: no beacon, user identifier or external sink.
 wp_add_inline_script('ctseo-web-vitals',"(()=>{const audit=new URLSearchParams(location.search).get('ctseo_audit')==='1';const record=m=>{try{performance.clearMarks('citano:'+m.name);performance.mark('citano:'+m.name,{detail:{value:m.value,rating:m.rating}});if(audit)console.info('Citano CWV '+JSON.stringify({name:m.name,value:m.value,rating:m.rating}));}catch{}};webVitals.onCLS(record,{reportAllChanges:true});webVitals.onLCP(record,{reportAllChanges:true});webVitals.onINP(record,{reportAllChanges:true});})();",'after');
},2001);
