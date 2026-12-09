<?php
defined('ABSPATH')||exit;
function ctseo_landings(){static $rows;if(!isset($rows))$rows=json_decode(file_get_contents(__DIR__.'/landings.json'),true)?:[];return $rows;}
function ctseo_landing($key=null){$key=$key??get_query_var('ctseo_landing');foreach(ctseo_landings() as $p)if($p['key']===$key)return $p;return null;}
function ctseo_landing_current(){if(is_404())return null;if($p=ctseo_landing())return $p;foreach(ctseo_landings() as $p)if(is_page($p['id']))return $p;return null;}
add_filter('query_vars',function($v){$v[]='ctseo_landing';return $v;});
add_filter('request',function($q){if(!empty($q['ctseo_landing'])){if($p=ctseo_landing($q['ctseo_landing']))return ['page_id'=>$p['id'],'ctseo_landing'=>$p['key']];return ['pagename'=>'ctseo-not-a-real-page'];}return $q;});
add_action('init',function(){
 if(get_option('ctseo_landing_routes')==='1')return;
 require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/misc.php';
 $rules=['<IfModule mod_rewrite.c>','RewriteEngine On','RewriteRule ^barber/(city|service)/([a-z0-9-]+)/?$ '.wp_parse_url(home_url('/index.php'),PHP_URL_PATH).'?ctseo_landing=$1-$2 [QSA,L]','</IfModule>'];
 if(insert_with_markers(get_home_path().'.htaccess','Citano city service routes',$rules))update_option('ctseo_landing_routes','1',false);
});
add_filter('page_link',function($url,$id){foreach(ctseo_landings() as $p)if((int)$p['id']===(int)$id)return home_url($p['path']);return $url;},20,2);
add_action('template_redirect',function(){
 if(!($p=ctseo_landing_current())||is_preview())return;
 $path=wp_parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
 if($path!==$p['path']){wp_safe_redirect(home_url($p['path']),301);exit;}
 if(!ctseo_feed()){status_header(503);header('Retry-After: 300');}
},3);
function ctseo_landing_matches($page,$row){
 if(empty($row['indexable'])||empty($row['name'])||empty($row['city']))return false;
 if($page['type']==='city')return $row['city']===$page['value'];
 return (bool)array_intersect($page['matches'],$row['services']??[]);
}
function ctseo_landing_rows($p){return array_values(array_filter(ctseo_feed(),fn($r)=>ctseo_landing_matches($p,$r)));}
function ctseo_landing_nav($type){$html='<ul class="ctseo-landing-links">';foreach(ctseo_landings() as $p)if($p['type']===$type&&ctseo_landing_rows($p)&&get_post_status($p['id'])==='publish')$html.='<li><a href="'.esc_url(home_url($p['path'])).'">'.esc_html($p['value']).'</a></li>';return $html.'</ul>';}
function ctseo_service_links_panel() {
    return '<section class="ctseo-local-nav service-directory-links"><h2>انتخاب خدمت آرایشگاهی</h2>'
        . ctseo_landing_nav('service') . '</section>';
}
add_action('wp_enqueue_scripts', static function () {
    $key = ctseo_landing_current()['key'] ?? '';
    if (in_array($key, ['service-hair-color', 'service-facial', 'service-mens-haircut'], true)) {
        wp_enqueue_style('citano-beard-service-links', plugins_url('directory-design.css', __FILE__), ['ctseo-landings'], (string) filemtime(__DIR__ . '/directory-design.css'));
    }
}, 2010);
add_shortcode('citano_landing',function($atts){
 $p=ctseo_landing((string)($atts['key']??''));if(!$p)return '';
 $rows=ctseo_landing_rows($p);if(!$rows)return '<p role="status">در حال حاضر گزینه قابل‌نمایشی دریافت نشد. <a href="'.esc_url(home_url('/barber/')).'">فهرست و جستجوی سالن‌ها</a> را بررسی کنید.</p>';
 $cities=[];foreach($rows as $r)$cities[$r['city']][]=$r;
 $html='<div class="ctseo-live-list">';foreach($cities as $city=>$profiles){
  if($p['type']==='service')$html.='<h3>'.esc_html($city).'</h3>';
  $html.='<ul class="ctseo-provider-list">';foreach($profiles as $r){
   $names=$p['type']==='service'?array_values(array_intersect($p['matches'],$r['services']??[])):array_slice($r['services']??[],0,6);
   $html.='<li><h3><a href="'.esc_url($r['url']).'">'.esc_html($r['name']).'</a></h3><p>'.esc_html(($r['kind']==='salon'?'سالن':'آرایشگر').' در '.$city).'</p>';
   if($names)$html.='<p>خدمات ثبت‌شده: '.esc_html(implode('، ',$names)).'</p>';
   $html.='<a class="ctseo-profile-cta" href="'.esc_url($r['url']).'">مشاهده پروفایل و مسیر دریافت نوبت '.esc_html($r['name']).'</a></li>';
  }$html.='</ul>';
 }$html.='</div>';
 if($p['type']==='city'){
  $html.='<h2>خدمات قابل بررسی در '.esc_html($p['value']).'</h2><ul class="ctseo-landing-links">';
  foreach(ctseo_landings() as $other)if($other['type']==='service'&&array_filter($rows,fn($r)=>ctseo_landing_matches($other,$r)))$html.='<li><a href="'.esc_url(home_url($other['path'])).'">'.esc_html($other['value']).'</a></li>';
  $html.='</ul>';
 }else $html.='<h2>مشاهده سالن‌ها بر اساس شهر</h2>'.ctseo_landing_nav('city');
 return $html;
});
add_filter('template_include',function($file){return ctseo_landing_current()?__DIR__.'/landing-template.php':$file;},3000);
add_filter('pre_get_document_title',function($title){$p=ctseo_landing_current();return $p ? ($p['seo_title'] ?? ($p['title'] . ' | سیتانو')) : $title;},2000);
add_action('template_redirect',function(){
 if(is_admin()||is_feed())return;
 ob_start(function($html){
  if(!str_contains($html,'</head>'))return $html;
  $p=ctseo_landing_current();
  if($p){
   $url=home_url($p['path']);$rows=ctseo_landing_rows($p);
   $html=preg_replace('~<(?:link\b(?=[^>]*\brel=[\'\"]canonical[\'\"])|meta\b(?=[^>]*\bname=[\'\"]description[\'\"]))[^>]*>~i','',$html);
   $head='<link rel="canonical" href="'.esc_url($url).'"><meta name="description" content="'.esc_attr($p['description']).'">';
   $graph=[['@type'=>'CollectionPage','@id'=>$url.'#page','url'=>$url,'name'=>$p['title'],'inLanguage'=>'fa-IR','mainEntity'=>['@id'=>$url.'#list']],['@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'سیتانو','item'=>home_url('/')],['@type'=>'ListItem','position'=>2,'name'=>'سالن‌ها و آرایشگرها','item'=>home_url('/barber/')],['@type'=>'ListItem','position'=>3,'name'=>$p['value'],'item'=>$url]]],['@type'=>'ItemList','@id'=>$url.'#list','numberOfItems'=>count($rows),'itemListElement'=>array_map(fn($r,$i)=>['@type'=>'ListItem','position'=>$i+1,'name'=>$r['name'],'url'=>$r['url']],$rows,array_keys($rows))]];
   $head.='<script type="application/ld+json">'.wp_json_encode(['@context'=>'https://schema.org','@graph'=>$graph],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>';
   $html=str_replace('</head>',$head.'</head>',$html);
   return $html;
  }
  if(ctseo_home()){
   $local='<section class="ctseo-local-nav cthome-explore" aria-labelledby="cthome-explore-title"><div class="cthome-explore-inner"><h2 id="cthome-explore-title" class="cthome-title">آرایشگاه و خدمت دلخواهت را پیدا کن</h2><p class="cthome-subtitle">بر اساس شهر یا نوع خدمت، جستجو را ادامه بده.</p>'.apply_filters('ctseo_home_city_section','<div class="cthome-choice-group"><h3><span class="cthome-icon cthome-icon-pin" aria-hidden="true"></span>نوبت آرایشگاه بر اساس شهر</h3>'.ctseo_landing_nav('city').'</div>').'<div class="cthome-choice-group"><h3><span class="cthome-icon cthome-icon-scissors" aria-hidden="true"></span>انتخاب خدمت آرایشگاهی</h3>'.ctseo_landing_nav('service').'</div></div></section>';
   $html=str_replace('</main>',$local.'</main>',$html);
  }
  elseif(ctseo_directory())$html=str_replace('</main>','<section class="ctseo-local-nav"><h2>نوبت آرایشگاه بر اساس شهر</h2>'.ctseo_landing_nav('city').'<h2>انتخاب خدمت آرایشگاهی</h2>'.ctseo_landing_nav('service').'</section></main>',$html);
  elseif($profile=ctseo_profile_data()){
   foreach(ctseo_landings() as $other)if($other['type']==='city'&&$other['value']===($profile['row']['city']??'')){$html=str_replace('</main>',(in_array($profile['kind'],['salon','stylist'],true)?ctseo_artist_profile_city($other,$other['value']):'<nav class="ctseo-local-nav" aria-label="آرایشگاه‌های شهر"><a href="'.esc_url(home_url($other['path'])).'">سالن‌ها و آرایشگرهای '.esc_html($other['value']).'</a></nav>').'</main>',$html);break;}
  }return $html;
 });
},-4);
add_action('wp_enqueue_scripts',function(){if(ctseo_landing_current()||ctseo_home()||ctseo_directory()||get_query_var('citano_handle'))wp_enqueue_style('ctseo-landings',plugins_url('landings.css',__FILE__),[],'1.6.1');},2002);
add_filter('wp_robots',function($robots){if(($p=ctseo_landing_current())&&!ctseo_landing_rows($p)){$robots['noindex']=true;unset($robots['index']);}return $robots;});
add_filter('wp_sitemaps_posts_query_args',function($args,$type){if($type==='page')foreach(ctseo_landings() as $p)if(!ctseo_landing_rows($p))$args['post__not_in'][]=$p['id'];return $args;},20,2);
