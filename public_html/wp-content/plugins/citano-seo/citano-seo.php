<?php
/**
 * Plugin Name: Citano SEO Routes
 * Description: Canonical public routes and server-owned professional sitemap.
 * Version: 1.14.0
 */
defined('ABSPATH') || exit;
function ctseo_feed() {
 static $feed;
 if(isset($feed))return $feed;
 $feed=get_transient('ctseo_feed_v1');
 if(is_array($feed))return $feed;
 $r=wp_safe_remote_get('https://api.citano.ir/public-seo/profiles.json',['timeout'=>10,'redirection'=>0,'limit_response_size'=>4000000]);
 if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)return $feed=[];
 $d=json_decode(wp_remote_retrieve_body($r),true);
 if(!is_array($d)||!isset($d['profiles'],$d['generated_at'])||strtotime($d['generated_at'])<time()-900)return $feed=[];
 $feed=[];
 foreach($d['profiles'] as $p)if(in_array($p['kind']??'',['salon','stylist'],true)&&preg_match('~^https://citano\.ir/(?:barber/[a-z][a-z0-9_-]{2,31}|index\.php\?(?:citano_directory=1&citano_salon=|citano_artist=)[a-f0-9-]{36})$~D',$p['url']??''))$feed[]=$p;
 set_transient('ctseo_feed_v1',$feed,60);return $feed;
}
function ctseo_lookup($id){foreach(ctseo_feed() as $p)if($p['id']===$id)return $p;return null;}
function ctseo_profile_link($url,$args){
 foreach(['citano_directory','citano_salon','citano_artist','salon_kind','salon_city'] as $key)unset($args[$key]);
 return add_query_arg($args,$url);
}
function ctseo_install(){
 require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/misc.php';
 $target=wp_parse_url(home_url('/index.php'),PHP_URL_PATH);
 $rules=['<IfModule mod_rewrite.c>','RewriteEngine On',
 'RewriteRule ^barber/?$ '.$target.'?citano_directory=1 [QSA,L]',
 'RewriteRule ^salons/?$ '.$target.'?citano_directory=1 [QSA,L]',
 'RewriteRule ^robots\.txt$ '.$target.'?ctseo_robots=1 [QSA,L]',
 'RewriteRule ^wp-sitemap\.xml$ '.$target.'?sitemap=index [QSA,L]',
 'RewriteRule ^citano-profiles-sitemap\.xml$ '.$target.'?ctseo_sitemap=1 [QSA,L]','</IfModule>'];
 if(insert_with_markers(get_home_path().'.htaccess','Citano SEO routes',$rules))update_option('ctseo_routes_v2',1,false);
}
register_activation_hook(__FILE__,'ctseo_install');
register_deactivation_hook(__FILE__,function(){
 require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/misc.php';
 insert_with_markers(get_home_path().'.htaccess','Citano SEO routes',[]);delete_option('ctseo_routes_v1');delete_option('ctseo_routes_v2');
});
add_action('init',function(){if(!get_option('ctseo_routes_v2'))ctseo_install();});
add_filter('query_vars',function($v){return array_merge($v,['ctseo_robots','ctseo_sitemap']);});
add_filter('http_request_args',function($args,$url){
 if(str_starts_with($url,'https://api.citano.ir/api/v1/')&&empty($args['cookies'])){
  $headers=array_change_key_case((array)($args['headers']??[]));
  if(!isset($headers['authorization']))$args['timeout']=max(15,$args['timeout']??0);
 }return $args;
},100,2);
// A small public route feed avoids expensive resolver queries; profile detail still
// checks current public visibility through the existing API. Unknown/old names
// continue through the authoritative resolver (including alias handling).
add_filter('pre_http_request',function($pre,$args,$url){
 if(($args['method']??'GET')!=='GET'||!empty($args['cookies'])||isset(array_change_key_case((array)($args['headers']??[]))['authorization']))return $pre;
 if($pre!==false||!preg_match('~^https://api\.citano\.ir/api/v1/profiles/resolve/([a-z][a-z0-9_-]{2,31})/\?group=barber$~D',$url,$m))return $pre;
 foreach(ctseo_feed() as $p)if($p['handle']===$m[1])return ['headers'=>['content-type'=>'application/json'],'body'=>wp_json_encode(['handle'=>$p['handle'],'profiles'=>[['kind'=>$p['kind'],'id'=>$p['id'],'url'=>$p['url']]],'url'=>$p['url'],'is_alias'=>false]),'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[]];
 return $pre;
},5,3);
function ctseo_directory(){return function_exists('citano_directory_is_request')&&citano_directory_is_request()&&empty($_GET['citano_salon']);}
function ctseo_sitemap_rows(){
 $rows=array_merge([['url'=>home_url('/'),'indexable'=>true],['url'=>home_url('/barber/'),'indexable'=>true]],ctseo_feed());
 if(function_exists('ctseo_landings'))foreach(ctseo_landings() as $p)if(ctseo_landing_rows($p)&&get_post_status($p['id'])==='publish')$rows[]=['url'=>home_url($p['path']),'indexable'=>true];
 if(function_exists('ctseo_guides'))foreach(ctseo_guides() as $g)if(ctseo_guide_live($g))$rows[]=['url'=>home_url($g['path']),'indexable'=>true];
 return $rows;
}
add_action('template_redirect',function(){
 if(get_query_var('ctseo_robots')){header('Content-Type: text/plain; charset=UTF-8');echo "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nSitemap: ".home_url('/wp-sitemap.xml')."\n";exit;}
 if(get_query_var('ctseo_sitemap')){
  $feed=ctseo_feed();if(!$feed){status_header(503);header('Retry-After: 300');exit;}
  header('Content-Type: application/xml; charset=UTF-8');echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
  $feed=array_values(array_filter(ctseo_sitemap_rows(),fn($p)=>!empty($p['indexable'])));
  $page=max(1,absint($_GET['paged']??1));
  foreach(array_slice($feed,($page-1)*2000,2000) as $p)echo '<url><loc>'.esc_xml($p['url']).'</loc></url>';
  echo '</urlset>';exit;
 }
 $id=sanitize_text_field($_GET['citano_salon']??$_GET['citano_artist']??'');
 if($id&&($p=ctseo_lookup($id))&&!empty($p['handle'])){wp_safe_redirect(ctseo_profile_link($p['url'],wp_unslash($_GET)),301);exit;}
 $original_query=[];parse_str(wp_parse_url($_SERVER['REQUEST_URI'],PHP_URL_QUERY)??'',$original_query);
 if(ctseo_directory()&&(wp_parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)!=='/barber/'||array_key_exists('citano_directory',$original_query))){
  $args=wp_unslash($_GET);unset($args['citano_directory']);wp_safe_redirect(add_query_arg($args,home_url('/barber/')),301);exit;
 }
},1);
add_action('init',function(){
 if(!class_exists('WP_Sitemaps_Provider'))return;
 class CTSEO_Provider extends WP_Sitemaps_Provider{
  public function __construct(){$this->name='citano';$this->object_type='citano';}
  public function get_url_list($page_num,$object_subtype=''){return array_map(fn($p)=>['loc'=>$p['url']],array_slice(array_values(array_filter(ctseo_sitemap_rows(),fn($p)=>!empty($p['indexable']))),($page_num-1)*2000,2000));}
  public function get_max_num_pages($object_subtype=''){return max(1,(int)ceil(count(array_filter(ctseo_sitemap_rows(),fn($p)=>!empty($p['indexable'])))/2000));}
  public function get_sitemap_entries(){return array_map(fn($page)=>['loc'=>add_query_arg('paged',$page,home_url('/citano-profiles-sitemap.xml'))],range(1,$this->get_max_num_pages()));}
 }
 wp_register_sitemap_provider('citano',new CTSEO_Provider());
},100);
// Apply one canonical after existing theme/profile head callbacks have run.
add_action('template_redirect',function(){
 if(is_admin()||is_feed())return;
 ob_start(function($html){
  if(!str_contains($html,'</head>'))return $html;
  $canonical='';
  if(is_front_page()&&!ctseo_directory())$canonical=home_url('/');
  if(ctseo_directory()){
   $keep=[];foreach(['salon_kind','salon_city','location_country','location_province','location_city','paged'] as $k)if(isset($_GET[$k])&&is_string($_GET[$k]))$keep[$k]=sanitize_text_field(wp_unslash($_GET[$k]));
   if(($keep['salon_kind']??'')==='salon')unset($keep['salon_kind']);
   if(($keep['paged']??'')==='1')unset($keep['paged']);
   $canonical=add_query_arg($keep,home_url('/barber/'));
  }
  $path=wp_parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
  $id=sanitize_text_field($_GET['citano_salon']??$_GET['citano_artist']??'');
  if($id&&($p=ctseo_lookup($id)))$canonical=$p['url'];
  if(preg_match('~^/barber/([a-z][a-z0-9_-]{2,31})/?$~D',$path,$m))$canonical=home_url('/barber/'.$m[1]);
  if($canonical){$html=preg_replace('~<link\b(?=[^>]*\brel=[\'\"]canonical[\'\"])[^>]*>~i','',$html);$html=str_replace('</head>','<link rel="canonical" href="'.esc_url($canonical).'">'."\n</head>",$html);}
  // Replace directory links only; preserve unrelated page/profile query data.
  $tags=new WP_HTML_Tag_Processor($html);
  while($tags->next_tag('A')){
   $href=$tags->get_attribute('href');if(!is_string($href)||wp_parse_url($href,PHP_URL_HOST)!=='citano.ir')continue;
   $q=[];parse_str(wp_parse_url($href,PHP_URL_QUERY)??'',$q);
   if(in_array(wp_parse_url($href,PHP_URL_PATH),['/salons','/salons/'],true)&&empty($q['citano_salon'])){unset($q['citano_directory']);$tags->set_attribute('href',add_query_arg($q,home_url('/barber/')));continue;}
   if(($q['citano_directory']??'')!=='1')continue;
   if(!empty($q['citano_salon'])&&($p=ctseo_lookup($q['citano_salon'])))$tags->set_attribute('href',ctseo_profile_link($p['url'],$q));
   elseif(empty($q['citano_salon'])){unset($q['citano_directory']);$tags->set_attribute('href',add_query_arg($q,home_url('/barber/')));}
  }return $tags->get_updated_html();
 });
},0);

function ctseo_home(){return get_query_var('citano_account')!=='1'&&is_front_page()&&!ctseo_directory()&&empty($_GET['citano_salon'])&&empty($_GET['citano_artist'])&&!get_query_var('citano_handle')&&!get_query_var('citano_doctor');}
function ctseo_meta(){
 if(ctseo_directory())return ['title'=>($_GET['salon_kind']??'')==='artist'?'آرایشگران و دریافت نوبت آرایشگاه | سیتانو':'نوبت آرایشگاه؛ فهرست سالن‌ها و آرایشگران | سیتانو','description'=>'برای نوبت آرایشگاه، سالن‌ها و آرایشگران سیتانو را بر اساس شهر و خدمت پیدا کنید؛ اطلاعات پروفایل را ببینید و نوبت خود را در اپلیکیشن ثبت کنید.'];
 if(ctseo_home())return ['title'=>'نوبت آنلاین آرایشگاه و سالن زیبایی | سیتانو','description'=>'با سیتانو برای نوبت آرایشگاه، سالن و آرایشگر شهرتان را پیدا کنید؛ خدمات و اطلاعات سالن را ببینید و زمان نوبت را در اپلیکیشن سیتانو انتخاب کنید.'];
 return [];
}
add_filter('pre_get_document_title',function($title){return ctseo_meta()['title']??$title;},999);
function ctseo_editable_section($slug){
 $template=function_exists('get_block_template')?get_block_template('citano//ctseo-'.$slug,'wp_template'):null;
 return do_blocks($template?$template->content:file_get_contents(__DIR__.'/'.$slug.'.html'));
}
add_action('template_redirect',function(){
 if(is_admin()||is_feed()||(!ctseo_home()&&!ctseo_directory()))return;
 $directory=ctseo_directory();$meta=ctseo_meta();
 ob_start(function($html)use($directory,$meta){
  if(!str_contains($html,'</head>'))return $html;
  $html=preg_replace('~<meta\b(?=[^>]*\bname=[\'\"]description[\'\"])[^>]*>~i','',$html);
  $html=str_replace('</head>','<meta name="description" content="'.esc_attr($meta['description']).'">'."\n</head>",$html);
  // Keep form submissions on the clean directory route (no redirect round trip).
  $html=preg_replace_callback('~<form\b[^>]*>.*?</form>~s',function($m){
   if(!str_contains($m[0],'name="citano_directory"'))return $m[0];
   $form=preg_replace('~\baction="[^"]*"~','action="'.esc_url(home_url('/barber/')).'"',$m[0],1);
   return preg_replace('~<input\b(?=[^>]*\bname="citano_directory")[^>]*>~','',$form);
  },$html);
  if($directory){
   $html=preg_replace('~<header class="sd-heading sd-heading-v2"[^>]*>.*?</header>~s',ctseo_editable_section('directory-intro'),$html,1);
   $html=preg_replace('~<h1 class="screen-reader-text">(.*?)</h1>~s','<h2 class="screen-reader-text">$1</h2>',$html);
   $html=str_replace('</main>',ctseo_editable_section('directory-guide').'</main>',$html);
  }return $html;
 });
},2);
add_action('wp_enqueue_scripts',function(){if(ctseo_directory())wp_enqueue_style('ctseo-content',plugins_url('content.css',__FILE__),[],'1.1.0');},100);
require_once __DIR__.'/profile-seo.php';
require_once __DIR__.'/performance.php';
require_once __DIR__.'/mobile.php';
require_once __DIR__.'/resilient-directory.php';

require_once __DIR__.'/rum.php';
require_once __DIR__.'/landings.php';
require_once __DIR__.'/guides.php';
require_once __DIR__.'/badges.php';

add_action('wp_enqueue_scripts',function(){
 $profile=ctseo_profile_data();
 if(ctseo_home()||ctseo_directory()||($profile&&in_array($profile['kind'],['salon','stylist'],true)))wp_enqueue_style('ctseo-shared-guides',plugins_url('shared-guides.css',__FILE__),['citano'],'1.11.19');
},2100);

require_once __DIR__.'/directory-design.php';

require_once __DIR__.'/artist-cards.php';
require_once __DIR__.'/directory-addresses.php';

require_once __DIR__.'/artist-profile-bottom.php';
