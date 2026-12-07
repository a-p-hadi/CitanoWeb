<?php
defined('ABSPATH')||exit;
function citano_pp_public_handle(){return (string)(get_query_var('citano_handle')?:citano_sd_request('citano_handle'));}

add_action('wp_enqueue_scripts', function () {
 if (!citano_directory_is_request() || citano_sd_request('citano_salon') !== '') return;
 wp_add_inline_style('citano', '.sd-kind a{flex:1;border:1px solid #dae5f1;border-radius:10px;background:#fff;text-decoration:none}.sd-kind a[aria-current="page"]{border-color:#00bfd0;background:#ccf8f7}');
}, 60);

// Reuse successful public directory lookups across visits and filter changes.
function citano_pp_directory_cache_key($args, $url) {
 if (($args['method'] ?? 'GET') !== 'GET' || !citano_directory_is_request() ||
     citano_sd_request('citano_salon') !== '' || citano_pp_public_handle() !== '') return '';
 $parts = wp_parse_url($url);
 if (($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'api.citano.ir' ||
     !preg_match('~^/api/v1/(?:stylists/|salons/(?:[a-f0-9-]{36}/(?:services/)?)?)$~D', $parts['path'] ?? '')) return '';
 $headers = $args['headers'] ?? [];
 if (!is_array($headers) || ($headers['X-Client-Platform'] ?? '') !== 'web' ||
     array_intersect(['authorization','cookie'], array_map('strtolower', array_keys($headers))) ||
     !empty($args['cookies'])) return '';
 return 'citano_directory_v1_'.hash('sha256', $url.'|'.($headers['X-Client-Build'] ?? ''));
}

add_filter('pre_http_request', function ($result, $args, $url) {
 if ($result !== false) return $result;
 $key = citano_pp_directory_cache_key($args, $url);
 return $key ? get_transient($key) : $result;
}, 10, 3);

add_filter('http_response', function ($response, $args, $url) {
 $key = citano_pp_directory_cache_key($args, $url);
 if ($key && wp_remote_retrieve_response_code($response) === 200 &&
     is_array(json_decode(wp_remote_retrieve_body($response), true))) {
  set_transient($key, [
   'headers'=>['content-type'=>'application/json'],
   'body'=>wp_remote_retrieve_body($response),
   'response'=>['code'=>200,'message'=>'OK'],
   'cookies'=>[],
  ], 2 * MINUTE_IN_SECONDS);
 }
 return $response;
}, 10, 3);
function citano_pp_profile_group(){return (string)(get_query_var('citano_group')?:citano_sd_request('citano_group'));}
function citano_pp_handle_url($name,$kind=null){if($kind===null)$kind=citano_pp_profile_group()==='med'?'doctor':'stylist';return home_url('/'.(in_array($kind,['doctor','med'],true)?'med':'barber').'/'.$name);}
function citano_pp_directory_salon_url($id) {
 if ($id !== '42c680fe-90d2-4a2a-a662-2769d3fc4fee') return '';
 static $url = null;
 if ($url !== null) return $url;
 $url = '';
 $resolved = citano_pp_artist_api('/profiles/resolve/citano-esf/', ['group'=>'barber']);
 if (is_wp_error($resolved) || !preg_match('/^[a-z][a-z0-9_-]{2,31}$/D', $resolved['handle'] ?? '')) return $url;
 foreach (($resolved['profiles'] ?? []) as $profile) {
  if (($profile['kind'] ?? '') === 'salon' && ($profile['id'] ?? '') === $id) {
   return $url = citano_pp_handle_url($resolved['handle'], 'salon');
  }
 }
 return $url;
}
add_action('template_redirect', function () {
 if (!citano_directory_is_request() || citano_pp_public_handle() !== '') return;
 $id = citano_sd_request('citano_salon');
 if ($id) return;
 $kind = citano_sd_request('salon_kind') === 'artist' ? 'artist' : 'salon';
 $filters = [];
 foreach (['salon_city','salon_q','salon_name','salon_service','salon_sort','search_open','location_filters','location_country','location_province','location_city'] as $key) {
  $value = citano_sd_request($key);
  if ($value !== '') $filters[$key] = $value;
 }
 $switch = '<nav class="sd-kind" aria-label="نوع ارائه‌دهنده">';
 foreach (['salon'=>'سالن','artist'=>'هنرمند'] as $value=>$label) {
  $url = citano_directory_url_live(array_merge($filters, ['salon_kind'=>$value]));
  $switch .= '<a href="'.esc_url($url).'"'.($kind === $value ? ' aria-current="page"' : '').'><span>'.esc_html($label).'</span></a>';
 }
 $switch .= '</nav><input type="hidden" name="salon_kind" value="'.esc_attr($kind).'">';
 ob_start(function ($html) use ($switch, $kind) {
  $html = preg_replace_callback('~<fieldset class="sd-kind">.*?</fieldset>~s', fn() => $switch, $html, 1);
  if ($kind === 'artist') return $html;
  $tags = new WP_HTML_Tag_Processor($html);
  while ($tags->next_tag('A')) {
   $href = $tags->get_attribute('href');
   if (!is_string($href)) continue;
   $query = [];
   parse_str(wp_parse_url($href, PHP_URL_QUERY) ?? '', $query);
   if (($query['citano_directory'] ?? '') !== '1' || ($query['salon_kind'] ?? '') === 'artist') continue;
   $url = citano_pp_directory_salon_url($query['citano_salon'] ?? '');
   if ($url) $tags->set_attribute('href', $url);
  }
  return $tags->get_updated_html();
 });
});
function citano_pp_handle_canonical($row,$fallback){$url=$row['public_url']??'';return is_string($url)&&preg_match('#^https://citano\.ir/(?:@|(?:barber|med)/)[a-z][a-z0-9_-]{2,31}$#D',$url)?$url:$fallback;}
add_filter('query_vars',function($vars){return array_merge($vars,['citano_handle','citano_group','citano_doctor','citano_salon_profile']);});
add_action('init',function(){add_rewrite_rule('^(barber|med)/([A-Za-z][A-Za-z0-9_-]{2,31})/?$','index.php?citano_group=$matches[1]&citano_handle=$matches[2]','top');add_rewrite_rule('^@([A-Za-z][A-Za-z0-9_-]{2,31})/?$','index.php?citano_handle=$matches[1]','top');},50);
add_action('admin_init',function(){if(current_user_can('manage_options')&&!get_option('citano_pp_handle_routes_v113')){flush_rewrite_rules(false);update_option('citano_pp_handle_routes_v113',1,false);}});
function citano_pp_install_public_handle_rule(){
 if(get_option('citano_pp_handle_apache_v113'))return;
 if(!function_exists('get_home_path'))require_once ABSPATH.'wp-admin/includes/file.php';
 if(!function_exists('insert_with_markers'))require_once ABSPATH.'wp-admin/includes/misc.php';
 $root=get_home_path();$file=$root.'.htaccess';$target=wp_parse_url(home_url('/index.php'),PHP_URL_PATH);
 if(!$target||preg_match('/[\r\n\s]/',$target)||(!file_exists($file)&&!is_writable($root))||(file_exists($file)&&!is_writable($file)))return;
 $rules=['<IfModule mod_rewrite.c>','RewriteEngine On','RewriteRule ^(barber|med)/([A-Za-z][A-Za-z0-9_-]{2,31})/?$ '.$target.'?citano_group=$1&citano_handle=$2 [QSA,L]','RewriteRule ^@([A-Za-z][A-Za-z0-9_-]{2,31})/?$ '.$target.'?citano_handle=$1 [QSA,L]','</IfModule>'];
 if(insert_with_markers($file,'Citano public profiles',$rules))update_option('citano_pp_handle_apache_v113',1,false);
}
add_action('init','citano_pp_install_public_handle_rule',90);
add_filter('pre_handle_404',function($handled){return citano_pp_public_handle()!==''||get_query_var('citano_doctor')||get_query_var('citano_salon_profile')?true:$handled;},50);
add_filter('redirect_canonical',function($url){return citano_pp_public_handle()!==''||get_query_var('citano_doctor')||get_query_var('citano_salon_profile')?false:$url;},50);
add_filter('template_include',function($file){
 $handle=citano_pp_public_handle();$group=citano_pp_profile_group();
 if($handle===''&&citano_directory_is_request()&&citano_sd_request('salon_kind')!=='artist'&&preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D',citano_sd_request('citano_salon'))){$id=citano_sd_request('citano_salon');set_query_var('citano_salon_profile',$id);$GLOBALS['citano_address_context']=['canonical'=>citano_directory_url_live(['citano_salon'=>$id])];return CITANO_PP_DIR.'salon-profile.php';}
 if($handle!==''){
  if(!preg_match('/^[A-Za-z][A-Za-z0-9_-]{2,31}$/D',$handle)||!in_array($group,['','barber','med'],true))$resolved=new WP_Error('handle_missing','این نشانی پیدا نشد.',['status'=>404]);
  else $resolved=citano_pp_artist_api('/profiles/resolve/'.strtolower($handle).'/', $group?['group'=>$group]:[]);
  if(!is_wp_error($resolved)&&(!isset($resolved['handle'],$resolved['profiles'])||!preg_match('/^[a-z][a-z0-9_-]{2,31}$/D',$resolved['handle'])||!is_array($resolved['profiles'])))$resolved=new WP_Error('handle_response','دریافت پروفایل کامل نشد.',['status'=>503]);
  if(!is_wp_error($resolved)&&$group)$resolved['profiles']=array_values(array_filter($resolved['profiles'],fn($p)=>in_array($p['kind']??'', $group==='med'?['doctor']:['stylist','salon'],true)));
  if(!is_wp_error($resolved)&&!$resolved['profiles'])$resolved=new WP_Error('handle_missing','این پروفایل در دسترس نیست.',['status'=>404]);
  if(is_wp_error($resolved)){$GLOBALS['citano_address_error']=$resolved;return CITANO_PP_DIR.'profile-address.php';}
  $GLOBALS['citano_address_context']=$resolved;$profiles=$resolved['profiles'];$choice=$group?'':citano_sd_request('profile_kind');
  if(count($profiles)>1&&!$choice)return CITANO_PP_DIR.'profile-address.php';
  $profile=null;foreach($profiles as $candidate)if(!$choice||($candidate['kind']??'')===$choice){$profile=$candidate;break;}
  if(!$profile){$GLOBALS['citano_address_error']=new WP_Error('role_missing','این پروفایل در دسترس نیست.',['status'=>404]);return CITANO_PP_DIR.'profile-address.php';}
  $canonical=citano_pp_handle_url($resolved['handle'],$profile['kind']);
  if(!$group||$handle!==$resolved['handle']){nocache_headers();wp_safe_redirect($canonical,302);exit;}
  $GLOBALS['citano_address_context']['canonical']=$canonical;
  if(($profile['kind']??'')==='stylist'&&preg_match('/^[a-f0-9-]{36}$/D',(string)$profile['id'])){set_query_var('citano_artist',(string)$profile['id']);return CITANO_PP_DIR.'artist-profile.php';}
  if(($profile['kind']??'')==='salon'&&preg_match('/^[a-f0-9-]{36}$/D',(string)$profile['id'])){set_query_var('citano_salon_profile',(string)$profile['id']);return CITANO_PP_DIR.'salon-profile.php';}
  if(($profile['kind']??'')==='doctor'&&ctype_digit((string)$profile['id'])){set_query_var('citano_doctor',(int)$profile['id']);return CITANO_PP_DIR.'doctor-profile.php';}
  $GLOBALS['citano_address_error']=new WP_Error('role_missing','این پروفایل در دسترس نیست.',['status'=>404]);return CITANO_PP_DIR.'profile-address.php';
 }
 return get_query_var('citano_doctor')?CITANO_PP_DIR.'doctor-profile.php':$file;
},1300);
add_action('wp_enqueue_scripts',function(){if(citano_pp_public_handle()!==''||get_query_var('citano_doctor')||get_query_var('citano_salon_profile')){wp_enqueue_style('citano-public-profiles',plugins_url('assets/artist.css',CITANO_PP_FILE),['citano'],'1.13.0');wp_enqueue_script('citano-public-profiles',plugins_url('assets/artist.js',CITANO_PP_FILE),[],'1.13.0',true);}},45);
