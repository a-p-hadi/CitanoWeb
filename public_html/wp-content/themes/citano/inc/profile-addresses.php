<?php
defined('ABSPATH') || exit;
function citano_public_handle(){return (string)(get_query_var('citano_handle')?:citano_sd_request('citano_handle'));}
function citano_handle_url($name){return home_url('/@'.$name);}
function citano_handle_canonical($row,$fallback){$url=$row['public_url']??'';return is_string($url)&&preg_match('#^https://citano\.ir/@[a-z][a-z0-9_-]{2,31}$#D',$url)?$url:$fallback;}
add_filter('query_vars',function($vars){$vars[]='citano_handle';$vars[]='citano_doctor';return $vars;});
add_action('init',function(){add_rewrite_rule('^@([A-Za-z][A-Za-z0-9_-]{2,31})/?$','index.php?citano_handle=$matches[1]','top');},50);
add_action('admin_init',function(){if(current_user_can('manage_options')&&!get_option('citano_handle_routes_v112')){flush_rewrite_rules(false);update_option('citano_handle_routes_v112',1,false);}});
// A narrowly scoped Apache/LiteSpeed rule also supports sites using plain WP permalinks.
// Other permalink rules, redirects, TLS and access controls remain outside this marker.
function citano_install_public_handle_rule(){
 if(get_option('citano_handle_apache_v112'))return;
 if(!function_exists('get_home_path'))require_once ABSPATH.'wp-admin/includes/file.php';
 if(!function_exists('insert_with_markers'))require_once ABSPATH.'wp-admin/includes/misc.php';
 $root=get_home_path();$file=$root.'.htaccess';$target=wp_parse_url(home_url('/index.php'),PHP_URL_PATH);
 if(!$target||preg_match('/[\r\n\s]/',$target)||(!file_exists($file)&&!is_writable($root))||(file_exists($file)&&!is_writable($file)))return;
 $rules=['<IfModule mod_rewrite.c>','RewriteEngine On','RewriteRule ^@([A-Za-z][A-Za-z0-9_-]{2,31})/?$ '.$target.'?citano_handle=$1 [QSA,L]','</IfModule>'];
 if(insert_with_markers($file,'Citano public profiles',$rules))update_option('citano_handle_apache_v112',1,false);
}
add_action('init','citano_install_public_handle_rule',90);
add_filter('pre_handle_404',function($handled){return citano_public_handle()!==''||get_query_var('citano_doctor')?true:$handled;},50);
add_filter('redirect_canonical',function($url){return citano_public_handle()!==''||get_query_var('citano_doctor')?false:$url;},50);
add_filter('template_include',function($file){
 $handle=citano_public_handle();
 if($handle!==''){
  if(!preg_match('/^[A-Za-z][A-Za-z0-9_-]{2,31}$/D',$handle))$resolved=new WP_Error('handle_missing','این نشانی پیدا نشد.',['status'=>404]);
  else $resolved=citano_artist_api('/profiles/resolve/'.strtolower($handle).'/');
  if(!is_wp_error($resolved)&&(!isset($resolved['handle'],$resolved['profiles'])||!preg_match('/^[a-z][a-z0-9_-]{2,31}$/D',$resolved['handle'])||!is_array($resolved['profiles'])||!$resolved['profiles']))$resolved=new WP_Error('handle_response','دریافت پروفایل کامل نشد.',['status'=>503]);
  if(is_wp_error($resolved)){$GLOBALS['citano_address_error']=$resolved;return get_template_directory().'/profile-address.php';}
  if($handle!==$resolved['handle']){nocache_headers();wp_safe_redirect(citano_handle_url($resolved['handle']),302);exit;}
  $GLOBALS['citano_address_context']=$resolved;
  $choice=citano_sd_request('profile_kind');$profiles=$resolved['profiles'];
  if(count($profiles)>1&&!$choice)return get_template_directory().'/profile-address.php';
  $profile=null;foreach($profiles as $candidate)if(!$choice||($candidate['kind']??'')===$choice){$profile=$candidate;break;}
  if(!$profile){$GLOBALS['citano_address_error']=new WP_Error('role_missing','این پروفایل در دسترس نیست.',['status'=>404]);return get_template_directory().'/profile-address.php';}
  $GLOBALS['citano_address_context']['canonical']=citano_handle_url($handle).(count($profiles)>1?'?profile_kind='.rawurlencode($choice):'');
  if(($profile['kind']??'')==='stylist'&&preg_match('/^[a-f0-9-]{36}$/D',(string)$profile['id'])){set_query_var('citano_artist',(string)$profile['id']);return get_template_directory().'/artist-profile.php';}
  if(($profile['kind']??'')==='doctor'&&ctype_digit((string)$profile['id'])){set_query_var('citano_doctor',(int)$profile['id']);return get_template_directory().'/doctor-profile.php';}
  $GLOBALS['citano_address_error']=new WP_Error('role_missing','این پروفایل در دسترس نیست.',['status'=>404]);return get_template_directory().'/profile-address.php';
 }
 return get_query_var('citano_doctor')?get_template_directory().'/doctor-profile.php':$file;
},1100);
add_action('wp_enqueue_scripts',function(){if(citano_public_handle()!==''||get_query_var('citano_doctor')){wp_enqueue_style('citano-artist',get_template_directory_uri().'/assets/artist.css',['citano'],'1.12.0');wp_enqueue_script('citano-artist',get_template_directory_uri().'/assets/artist.js',[],'1.12.0',true);}},45);
