<?php
/** Public, on-demand artist pages. No duplicated WordPress accounts or private API calls. */
defined('ABSPATH') || exit;
/** API profiles are virtual pages, not singular WordPress posts. */
function citano_pp_artist_prepare_virtual_query(){
 global $wp_query;
 if($wp_query instanceof WP_Query && $wp_query->is_singular && !($wp_query->get_queried_object() instanceof WP_Post)){
  $wp_query->is_singular=false;$wp_query->is_single=false;$wp_query->is_page=false;$wp_query->is_attachment=false;
 }
}
function citano_pp_artist_id(){return strtolower((string)(get_query_var('citano_artist')?:citano_sd_request('citano_artist')));}
function citano_pp_artist_url($id,$args=[]){
 $context=$GLOBALS['citano_address_context']??[];$url=$GLOBALS['citano_pp_artist_urls'][$id]??null;
 if(!empty($context['canonical']))foreach($context['profiles']??[] as $profile)if(($profile['kind']??'')==='stylist'&&($profile['id']??'')===$id)$url=$context['canonical'];
 return $url?add_query_arg($args,$url):add_query_arg(array_merge(['citano_artist'=>$id],$args),home_url('/index.php'));
}
function citano_pp_artist_request(){return citano_pp_artist_id()!=='';}
add_filter('query_vars',function($vars){$vars[]='citano_artist';return $vars;});
add_action('init',function(){add_rewrite_rule('^artists/([a-f0-9-]{36})/?$','index.php?citano_artist=$matches[1]','top');},40);
add_action('admin_init',function(){if(current_user_can('manage_options')&&!get_option('citano_pp_artist_routes_v111')){flush_rewrite_rules(false);update_option('citano_pp_artist_routes_v111',1,false);}});
add_filter('pre_handle_404',function($handled){return citano_pp_artist_request()?true:$handled;},30);
add_filter('redirect_canonical',function($url){return citano_pp_artist_request()?false:$url;},30);
add_action('template_redirect',function(){if(!citano_pp_artist_request()&&citano_directory_is_request()&&citano_sd_request('salon_kind')==='artist'&&citano_sd_request('citano_salon')){wp_safe_redirect(citano_pp_artist_url(citano_sd_request('citano_salon')),301);exit;}});
add_filter('template_include',function($file){if(citano_pp_artist_request())return CITANO_PP_DIR.'artist-profile.php';return $file;},1200);
add_filter('render_block',function($html){if(citano_pp_artist_request()&&str_contains($html,'id="primary-menu"')){$html=str_replace('class="cv2-current" href="/"','href="/"',$html);$url=esc_url(citano_directory_url_live());$html=str_replace('<a href="'.$url.'">','<a class="cv2-current" aria-current="page" href="'.$url.'">',$html);}return $html;},100);
add_action('wp_enqueue_scripts',function(){if(citano_pp_artist_request()){
 wp_enqueue_style('citano-public-profiles',plugins_url('assets/artist.css',CITANO_PP_FILE), ['citano'],'1.12.0');
 wp_enqueue_script('citano-public-profiles',plugins_url('assets/artist.js',CITANO_PP_FILE),[],'1.12.0',true);
}},40);
function citano_pp_artist_api($path,$args=[]){
 static $started=null;if($started===null)$started=microtime(true);$remaining=24-(microtime(true)-$started);
 if($remaining<1)return new WP_Error('artist_timeout','دریافت اطلاعات کامل نشد. لطفاً دوباره تلاش کنید.',['status'=>503]);
 $uuid='[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}';
 if(!preg_match('#^/stylists/'.$uuid.'/(salons/|portfolio/|models/)?$#D',$path)&&!preg_match('#^/salons/'.$uuid.'/(stylists/'.$uuid.'/offerings/|services/|amenities/|opening-hours/|reviews/|certificates/|stylists/)?$#D',$path)&&!in_array($path,['/service-definitions/','/service-categories/'],true)&&!preg_match('#^/profiles/resolve/[a-z][a-z0-9_-]{2,31}/$#D',$path)&&!preg_match('#^/doctors/[1-9][0-9]*/$#D',$path))return new WP_Error('artist_path','مسیر نامعتبر است.');
 $url=add_query_arg($args,citano_api_origin().'/api/v1'.$path);
 $r=wp_safe_remote_get($url,['timeout'=>min(8,$remaining),'redirection'=>0,'limit_response_size'=>4*1024*1024,'headers'=>['Accept'=>'application/json','X-Client-App'=>'citano','X-Client-Platform'=>'web','X-Client-Build'=>(string)max(1,(int)get_option('citano_directory_web_build',2))]]);
 if(is_wp_error($r))return new WP_Error('artist_unavailable','ارتباط با سرور سیتانو برقرار نشد. لطفاً دوباره تلاش کنید.',['status'=>503]);
 $status=wp_remote_retrieve_response_code($r);
 if($status!==200)return new WP_Error('artist_http','دریافت اطلاعات از سرور سیتانو انجام نشد.',['status'=>$status===404?404:503]);
 $data=json_decode(wp_remote_retrieve_body($r),true);
 return is_array($data)?$data:new WP_Error('artist_response','پاسخ سرور معتبر نیست.',['status'=>503]);
}
function citano_pp_artist_list($path,$args=[]){
 $data=citano_pp_artist_api($path,array_merge(['limit'=>100,'offset'=>0],$args));
 if(is_wp_error($data))return $data;
 if(!isset($data['results'],$data['count'])||!is_array($data['results'])||!is_numeric($data['count']))return new WP_Error('artist_list','فهرست کامل دریافت نشد.');
 return $data;
}

function citano_pp_booking_location($row){
 $uuid='/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D';
 if(preg_match('/^[A-Z]{2}$/D',$row['country_id']??'')&&preg_match($uuid,$row['province_id']??'')&&preg_match($uuid,$row['city_id']??''))return array_intersect_key($row,array_flip(['country_id','province_id','city_id']));
 if(empty($row['country'])||empty($row['city']))return new WP_Error('artist_location','محدودهٔ فعالیت ثبت نشده است.');
 return array_filter(array_intersect_key($row,array_flip(['country','province','city'])),fn($v)=>is_string($v)&&trim($v)!=='');
}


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

function citano_pp_artist_load($id){
 if(!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D',$id))return new WP_Error('artist_id','آرایشگر پیدا نشد.',['status'=>404]);
 $row=citano_pp_artist_api('/stylists/'.$id.'/');if(is_wp_error($row))return $row;
 if(($row['id']??'')!==$id||empty($row['display_name'])||empty($row['is_active']))return new WP_Error('artist_hidden','این پروفایل عمومی در دسترس نیست.',['status'=>404]);
 if(!empty($row['public_url'])&&preg_match('#^https://citano\.ir/barber/[a-z][a-z0-9_-]{2,31}$#D',$row['public_url']))$GLOBALS['citano_pp_artist_urls'][$id]=$row['public_url'];
 $tab=citano_sd_request('artist_tab');if(!in_array($tab,['portfolio','models','education'],true))$tab='portfolio';
 $page=max(1,min(10000,absint(citano_sd_request('artist_page'))));
 // Anonymous workplace discovery is city-scoped by the server. Never label this as all workplaces.
 $location=citano_pp_booking_location($row);
 $salons=is_wp_error($location)?$location:citano_pp_artist_list('/stylists/'.$id.'/salons/',$location);
 $selected=null;$selection_error=false;$requested=citano_sd_request('artist_salon');
 if(!is_wp_error($salons))foreach($salons['results'] as $s)if((!$requested&&!$selected)||$s['id']===$requested){$selected=$s;if($s['id']===$requested)break;}
 if($requested&&!is_wp_error($salons)&&!$selected)$selection_error=true;
 $offerings=$selected?citano_pp_artist_list('/salons/'.$selected['id'].'/stylists/'.$id.'/offerings/'):null;
 $service_groups=[];$group_error=false;
 if(!is_wp_error($offerings)&&!empty($offerings['results'])){
  $grouped=citano_pp_artist_categorize($offerings['results'],$selected['id']);
  $group_error=is_wp_error($grouped);$service_groups=$group_error?['خدمات'=>['icon'=>'scissors','items'=>$offerings['results']]]:$grouped;
 }
 // Booking-critical reads precede optional portfolio/model reads.
 $content_access=function_exists('citano_pp_content_access')?citano_pp_content_access($row):'unavailable';
 $content=$content_access!=='allowed'||$tab==='education'?['count'=>0,'results'=>[]]:citano_pp_artist_list('/stylists/'.$id.'/'.$tab.'/', ['limit'=>12,'offset'=>($page-1)*12]);
 $portfolio_count=$tab==='portfolio'&&!is_wp_error($content)?(int)$content['count']:null;
 if($content_access==='allowed'&&$tab!=='portfolio'){$summary=citano_pp_artist_list('/stylists/'.$id.'/portfolio/',['limit'=>1,'offset'=>0]);if(!is_wp_error($summary))$portfolio_count=(int)$summary['count'];}
 return compact('row','tab','page','content','salons','selected','offerings','portfolio_count','service_groups','group_error','selection_error','content_access');
}
function citano_pp_artist_icon($name){
 $p=['calendar'=>'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 11h18m-13 4h2m4 0h2m-8 3h2"/>','user'=>'<circle cx="10" cy="7" r="4"/><path d="M2 21v-3a8 8 0 0 1 14-5m3 1v8m-4-4h8"/>','share'=>'<circle cx="5" cy="12" r="3"/><circle cx="19" cy="4" r="3"/><circle cx="19" cy="20" r="3"/><path d="m8 10 8-4m-8 8 8 4"/>','grid'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'];
 return isset($p[$name])?'<svg class="sd-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p[$name].'</svg>':citano_sd_icon($name);
}
function citano_pp_artist_money($irr){
 if(!is_numeric($irr)||$irr<0)return 'تعرفه ثبت نشده';
 return (int)$irr%10===0?citano_sd_number((int)$irr/10).' تومان':citano_sd_number((int)$irr).' ریال';
}
/** Match offerings to the authoritative catalog, never guess categories from service names. */
function citano_pp_artist_catalog($path,$cache=false){
 $key='citano_pp_artist_catalog_v1_'.md5($path);if($cache){$saved=get_transient($key);if(is_array($saved))return $saved;}
 $rows=[];for($offset=0;$offset<2000;$offset+=100){$data=citano_pp_artist_list($path,['limit'=>100,'offset'=>$offset]);if(is_wp_error($data))return $data;$rows=array_merge($rows,$data['results']);if(count($rows)>=(int)$data['count']){if($cache)set_transient($key,$rows,HOUR_IN_SECONDS);return $rows;}if(!$data['results'])break;}
 return new WP_Error('catalog_incomplete','دسته‌بندی خدمات کامل دریافت نشد.');
}
function citano_pp_artist_group_icon($name){
 if(preg_match('/رنگ|مش|لایت/u',$name))return 'color';if(preg_match('/پوست|صورت|میکاپ|آرایش/u',$name))return 'makeup';if(preg_match('/احیا|کراتین|مراقبت.*مو/u',$name))return 'hair';return 'scissors';
}
function citano_pp_artist_group_rows($offerings,$services,$definitions,$categories){
 $service_map=array_column($services,null,'id');$definition_map=array_column($definitions,null,'id');$category_map=array_column($categories,null,'id');$groups=[];
 foreach($offerings as $offering){
  $service=$service_map[$offering['service_id']??0]??[];$definition=$definition_map[$service['definition_id']??0]??[];
  $category=$category_map[$definition['category_id']??0]??[];
  $name=($offering['kind']??'')==='combination'?'خدمات ترکیبی':sanitize_text_field($category['name']??'سایر خدمات');
  if(!isset($groups[$name]))$groups[$name]=['icon'=>citano_pp_artist_group_icon($name),'items'=>[]];
  $offering['_icon']=citano_pp_artist_group_icon($offering['name']??'');$groups[$name]['items'][]=$offering;
 }
 return $groups;
}
function citano_pp_artist_categorize($offerings,$salon_id){
 if(count($offerings)<=10)return ['خدمات'=>['icon'=>'scissors','items'=>$offerings]];
 $services=citano_pp_artist_catalog('/salons/'.$salon_id.'/services/');if(is_wp_error($services))return $services;
 $definitions=citano_pp_artist_catalog('/service-definitions/',true);if(is_wp_error($definitions))return $definitions;
 $categories=citano_pp_artist_catalog('/service-categories/',true);if(is_wp_error($categories))return $categories;
 return citano_pp_artist_group_rows($offerings,$services,$definitions,$categories);
}
function citano_pp_artist_service_icon($name){
 $paths=[
 'scissors'=>'<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="m8 8 13 13M8 16 21 3m-7 9 3-3"/>',
 'color'=>'<path d="M3 14h18a9 9 0 0 1-18 0Zm5 0 9-12 4 3-7 9M6 21h12M6 10l1-4m3 4 1-3"/>',
 'makeup'=>'<path d="M3 4h6l-1 7H4L3 4Zm1 7h4v11H4V11Z"/><circle cx="17" cy="14" r="5"/><circle cx="17" cy="14" r="3"/><path d="M12 21h10M17 2v3m-4-1 2 2"/>',
 'hair'=>'<path d="M16 2c-5 5-8 9-7 14 1 6 9 7 10 2 1-4-6-5-3-16ZM4 3v6M1 6h6m-1 9v6m-3-3h6m14-14v5m-2-3h4"/>'
 ];
 return '<svg class="sd-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??$paths['scissors']).'</svg>';
}
function citano_pp_artist_service_row($o){ ?>
 <div class="ap-service"><span class="ap-service-icon"><?php echo citano_pp_artist_service_icon($o['_icon']??citano_pp_artist_group_icon($o['name']??'')); ?></span><div><h3><?php echo esc_html($o['name']??''); ?></h3><p><?php echo citano_pp_artist_icon('clock');echo esc_html(citano_sd_number((int)($o['duration_minutes']??0))); ?> دقیقه</p></div><strong><?php $price=citano_pp_artist_money($o['price_irr']??null);$unit=str_ends_with($price,'تومان')?'تومان':(str_ends_with($price,'ریال')?'ریال':'');echo esc_html($unit?trim(str_replace($unit,'',$price)):$price);if($unit)echo '<small>'.esc_html($unit).'</small>'; ?></strong></div>
<?php }
