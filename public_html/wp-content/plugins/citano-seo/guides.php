<?php
defined('ABSPATH')||exit;
function ctseo_guides(){static $rows;if(!isset($rows))$rows=json_decode(file_get_contents(__DIR__.'/guides.json'),true)?:[];return $rows;}
function ctseo_guide($key){foreach(ctseo_guides() as $g)if($g['key']===$key)return $g;return null;}
function ctseo_guide_current(){if(is_404())return null;if($g=ctseo_guide(get_query_var('ctseo_guide')))return $g;foreach(ctseo_guides() as $g)if(is_page($g['id']))return $g;return null;}
function ctseo_guide_live($g){return $g&&get_post_status($g['id'])==='publish';}
add_filter('body_class',function($classes){if(ctseo_guide_current())$classes[]='ctseo-guide-page';return $classes;});
add_filter('query_vars',function($v){$v[]='ctseo_guide';return $v;});
add_filter('request',function($q){if(!empty($q['ctseo_guide'])){if($g=ctseo_guide($q['ctseo_guide']))return ['page_id'=>$g['id'],'ctseo_guide'=>$g['key']];return ['pagename'=>'ctseo-guide-not-found'];}return $q;});
add_action('init',function(){
 if(get_option('ctseo_guide_routes')==='1')return;
 require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/misc.php';
 $rules=['<IfModule mod_rewrite.c>','RewriteEngine On','RewriteRule ^barber/guide/([a-z][a-z0-9-]*)/?$ '.wp_parse_url(home_url('/index.php'),PHP_URL_PATH).'?ctseo_guide=$1 [QSA,L]','</IfModule>'];
 if(insert_with_markers(get_home_path().'.htaccess','Citano booking guide routes',$rules))update_option('ctseo_guide_routes','1',false);
});
add_filter('page_link',function($url,$id){foreach(ctseo_guides() as $g)if((int)$g['id']===(int)$id)return home_url($g['path']);return $url;},21,2);
add_action('template_redirect',function(){if(!($g=ctseo_guide_current())||is_preview())return;if(wp_parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)!==$g['path']){wp_safe_redirect(home_url($g['path']),301);exit;}},4);
add_filter('template_include',function($file){return ctseo_guide_current()?__DIR__.'/landing-template.php':$file;},4000);
add_filter('pre_get_document_title',function($title){$g=ctseo_guide_current();return $g?$g['title'].' | سیتانو':$title;},2500);
function ctseo_guide_choices($topic,$feed=null){
 $matches=null;if($topic!=='all'){foreach(ctseo_landings() as $p)if($p['type']==='service'&&$p['key']==='service-'.$topic)$matches=$p['matches'];if($matches===null)return [];}
 $rows=array_values(array_filter($feed??ctseo_feed(),fn($r)=>!empty($r['indexable'])&&!empty($r['name'])&&!empty($r['city'])&&($matches===null||array_intersect($matches,$r['services']??[]))));
 if($topic==='all')$rows=array_merge(array_filter($rows,fn($r)=>$r['kind']==='stylist'),array_filter($rows,fn($r)=>$r['kind']==='salon'));
 return array_slice(array_values($rows),0,3);
}
add_shortcode('citano_guide_options',function($atts){
 $topic=(string)($atts['topic']??'all');$rows=ctseo_guide_choices($topic);if(!$rows)return '<p>برای بررسی گزینه‌های فعلی، <a href="'.esc_url(home_url('/barber/')).'">فهرست سالن‌ها و آرایشگرها</a> را باز کنید.</p>';
 $html='<p>برای شروع، این پروفایل‌ها را بررسی کنید؛ خدمت و ساعت قابل رزرو را در مسیر دریافت نوبت ببینید.</p><ul class="ctseo-provider-list ctseo-guide-options">';
 foreach($rows as $r){$city_link='';foreach(ctseo_landings() as $p)if($p['type']==='city'&&$p['value']===$r['city']&&get_post_status($p['id'])==='publish'){$city_link='<a href="'.esc_url(home_url($p['path'])).'">گزینه‌های '.$p['value'].'</a>';break;}
  $html.='<li><h3><a href="'.esc_url($r['url']).'">'.esc_html($r['name']).'</a></h3><p>'.esc_html(($r['kind']==='salon'?'سالن در ':'آرایشگر در ').$r['city']).'</p><p><a href="'.esc_url($r['url']).'">بررسی پروفایل و دریافت نوبت</a></p>'.$city_link.'</li>';
 }return $html.'</ul>';
});
function ctseo_guide_links($keys,$as_cards=false,$directory_style=false){
 $profile=ctseo_profile_data();$public_profile=$profile&&in_array($profile['kind'],['salon','stylist'],true);
 if($as_cards||ctseo_home()||ctseo_directory()||$public_profile){
  $cards='';$copy=[
   'all'=>['راهنماهای دریافت نوبت آرایشگاه','پاسخ پرسش‌ها و نکته‌های کاربردی رزرو نوبت','مشاهده راهنماها','book'],
   'how-to-book'=>['چطور در سیتانو نوبت آرایشگاه بگیریم؟','مراحل انتخاب آرایشگاه، خدمت و زمان نوبت','مطالعه راهنما','calendar'],
   'no-available-times'=>['چرا ساعت آزاد نمی‌بینم و چطور نوبتم را پیگیری کنم؟','پاسخ پرسش‌های مربوط به زمان‌های آزاد و پیگیری نوبت','مشاهده راهنما','followup']
  ];
  foreach(array_unique($keys) as $key){
   if(!isset($copy[$key])||!ctseo_guide_live($g=ctseo_guide($key)))continue;
   [$title,$text,$cta,$icon]=$copy[$key];
   $cards.='<li class="cthome-guide-card"><span class="cthome-icon cthome-icon-'.esc_attr($icon).'" aria-hidden="true"></span><h3>'.esc_html($title).'</h3><p>'.esc_html($text).'</p><a class="cthome-guide-link" href="'.esc_url(home_url($g['path'])).'">'.esc_html($cta).'<span aria-hidden="true"> ←</span></a></li>';
  }
  return $cards?'<nav class="'.($directory_style?'cthome-directory-guide':'ctseo-guide-related').' cthome-guides'.(($directory_style||$public_profile||ctseo_directory())?' cthome-profile-guides':'').'" aria-labelledby="cthome-guides-title"><h2 id="cthome-guides-title" class="cthome-title">راهنمای قدم بعدی</h2><p class="cthome-subtitle">برای انتخاب و رزرو نوبت، از این راهنماها شروع کنید.</p><ul>'.$cards.'</ul></nav>':'';
 }
 $out='';foreach(array_unique($keys) as $key)if(ctseo_guide_live($g=ctseo_guide($key)))$out.='<li><a href="'.esc_url(home_url($g['path'])).'">'.esc_html($g['title']).'</a></li>';
 return $out?'<nav class="ctseo-guide-related" aria-label="راهنماهای مرتبط"><h2>راهنمای قدم بعدی</h2><ul>'.$out.'</ul></nav>':'';
}
add_filter('the_content',function($content){if(!is_main_query()||!in_the_loop()||!($g=ctseo_guide_current()))return $content;
 if($g['key']==='all')return $content;
 return '<p class="ctseo-guide-back"><a href="'.esc_url(home_url('/barber/guide/all/')).'">همه راهنماهای دریافت نوبت</a></p>'.$content.ctseo_guide_links(array_diff(['how-to-book','no-available-times','all'],[$g['key']]));
},30);
add_action('template_redirect',function(){if(is_admin()||is_feed())return;
 ob_start(function($html){if(!str_contains($html,'</head>'))return $html;
  if($g=ctseo_guide_current()){
   $url=home_url($g['path']);$hub=home_url('/barber/guide/all/');$is_hub=$g['key']==='all';
   $html=preg_replace('~<(?:link\b(?=[^>]*\brel=[\'\"]canonical[\'\"])|meta\b(?=[^>]*\bname=[\'\"]description[\'\"]))[^>]*>~i','',$html);
   $node=['@type'=>$is_hub?'CollectionPage':'Article','@id'=>$url.'#content','url'=>$url,'inLanguage'=>'fa-IR','name'=>$g['title'],'description'=>$g['description']];
   if(!$is_hub){$node['headline']=$g['title'];$node['author']=['@type'=>'Organization','name'=>'سیتانو','url'=>home_url('/')];$node['publisher']=$node['author'];$node['datePublished']=get_post_time('c',true,$g['id']);$node['dateModified']=get_post_modified_time('c',true,$g['id']);$node['mainEntityOfPage']=['@type'=>'WebPage','@id'=>$url];}
   $crumbs=[['@type'=>'ListItem','position'=>1,'name'=>'سیتانو','item'=>home_url('/')],['@type'=>'ListItem','position'=>2,'name'=>'آرایشگاه‌ها','item'=>home_url('/barber/')],['@type'=>'ListItem','position'=>3,'name'=>'راهنماهای دریافت نوبت','item'=>$hub]];
   if(!$is_hub)$crumbs[]=['@type'=>'ListItem','position'=>4,'name'=>$g['title'],'item'=>$url];
   $graph=[$node,['@type'=>'BreadcrumbList','itemListElement'=>$crumbs]];
   if($is_hub){$items=[];foreach(ctseo_guides() as $a)if($a['key']!=='all'&&ctseo_guide_live($a))$items[]=['@type'=>'ListItem','position'=>count($items)+1,'name'=>$a['title'],'url'=>home_url($a['path'])];$graph[]=['@type'=>'ItemList','numberOfItems'=>count($items),'itemListElement'=>$items];}
   $head='<link rel="canonical" href="'.esc_url($url).'"><meta name="description" content="'.esc_attr($g['description']).'"><script type="application/ld+json">'.wp_json_encode(['@context'=>'https://schema.org','@graph'=>$graph],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>';
   return str_replace('</head>',$head.'</head>',$html);
  }
  $keys=[];
  if(ctseo_home()||ctseo_directory())$keys=['all','how-to-book'];
  elseif($p=ctseo_landing_current()){if(in_array($p['key'],['service-hair-color','service-facial','service-beard-trim','service-keratin','service-kids-haircut'],true))return $html;$keys=['how-to-book'];if($p['type']==='service')$keys[]= ['mens-haircut'=>'haircut-model','kids-haircut'=>'kids-haircut','hair-color'=>'hair-color'][substr($p['key'],8)]??'no-available-times';else $keys[]='all';}
  elseif(ctseo_profile_data())$keys=['how-to-book','no-available-times'];
  $services = (ctseo_landing_current()['key'] ?? '') === 'service-mens-haircut' ? ctseo_service_links_panel() : '';
  if($keys || $services)$html=str_replace('</main>',ctseo_guide_links($keys).$services.'</main>',$html);return $html;
 });
},-3);
add_action('wp_enqueue_scripts',function(){if(!ctseo_guide_current()&&!ctseo_home()&&!ctseo_directory()&&!ctseo_landing_current()&&!get_query_var('citano_handle')&&!get_query_var('citano_artist'))return;
 wp_enqueue_style('ctseo-landings',plugins_url('landings.css',__FILE__),[],'1.6.1');wp_enqueue_style('ctseo-guides',plugins_url('guides.css',__FILE__),['ctseo-landings'],'1.7.0');
},2003);

// The layout recovery plugin adds an older guide at the bottom of the directory.
add_action('template_redirect',static function(){
 if(is_admin()||is_feed()||!ctseo_directory())return;
 ob_start(static function($html){
  $shared='~<nav\b[^>]*\bcthome-profile-guides\b[^>]*>.*?</nav>~s';
  $legacy='~<section\b[^>]*class="[^"]*\bcitano-booking-next\b[^"]*"[^>]*>.*?</section>~s';
  $booking_notice='~<p\b[^>]*>\s*انتخاب زمان و ثبت نوبت در\s*<a\b[^>]*href="(?:https://citano\.ir)?/download/citano/?"[^>]*>اپلیکیشن سیتانو</a>\s*انجام می‌شود\.\s*</p>~u';
  $html=preg_replace($booking_notice,'',$html,1)??$html;
  if(!preg_match($shared,$html,$guide)||!preg_match($legacy,$html))return $html;
  $without_shared=preg_replace($shared,'',$html,1);
  $directory_guide=str_replace('class="ctseo-guide-related ', 'class="cthome-directory-guide ', $guide[0]);
  $updated=preg_replace_callback($legacy,static fn()=>$directory_guide,$without_shared,1)??$html;
  $faq='<div class="citano-booking-faq">';
  $heading='<h2 class="cthome-title citano-directory-faq-title">پرسش‌های متداول</h2>';
  return str_replace($faq,$heading.$faq,$updated);
 });
},-1000);
