<?php
/** Searchable directory presentation for the existing Citano Salons post type. */
defined('ABSPATH') || exit;
function citano_sd_request($key){return isset($_GET[$key])&&is_string($_GET[$key])?sanitize_text_field(wp_unslash($_GET[$key])):'';}
function citano_sd_icon($name){
 $paths=['search'=>'<circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/>','pin'=>'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>','star'=>'<path d="m12 2 3 6 7 1-5 5 1 8-6-4-6 4 1-8-5-5 7-1Z"/>','clock'=>'<circle cx="12" cy="12" r="10"/><path d="M12 6v7l4 2"/>','heart'=>'<path d="M12 21 3 12C-3 4 7-2 12 5c5-7 15-1 9 7Z"/>','sliders'=>'<path d="M3 5h18M3 12h18M3 19h18"/><circle cx="8" cy="5" r="2"/><circle cx="16" cy="12" r="2"/><circle cx="9" cy="19" r="2"/>','map'=>'<path d="m2 4 6-2 8 3 6-3v18l-6 2-8-3-6 3ZM8 2v17M16 5v17"/>','chat'=>'<path d="M21 11a9 9 0 0 1-9 9H3l2-4a9 9 0 1 1 16-5Z"/>','chevron'=>'<path d="m14 5-7 7 7 7"/>'];
 return '<svg class="sd-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.($paths[$name]??$paths['search']).'</svg>';
}

function citano_sd_number($value,$precision=0){return strtr(number_format_i18n($value,$precision),['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹','.'=>'٫']);}
function citano_sd_sort(){ $v=citano_sd_request('salon_sort');return in_array($v,['rating','reviews','soonest','nearest','name'],true)?$v:'rating';}
function citano_directory_url_live($extra=[]){return add_query_arg(array_merge(['citano_directory'=>'1'],$extra),home_url('/index.php'));}
function citano_directory_is_request(){return (bool)get_query_var('citano_directory')||is_post_type_archive('citano_salon');}
add_filter('query_vars',function($vars){$vars[]='citano_directory';return $vars;});
add_action('init',function(){add_rewrite_rule('^salons/?$','index.php?citano_directory=1','top');},30);
add_action('admin_init',function(){if(current_user_can('manage_options')&&!get_option('citano_directory_rewrite_v191')){flush_rewrite_rules(true);update_option('citano_directory_rewrite_v191',1,false);}});
add_filter('template_include',function($file){if(citano_directory_is_request()){global $wp_query;$wp_query->is_404=false;status_header(200);nocache_headers();return get_template_directory().'/archive-citano_salon.php';}return $file;},999);
add_filter('pre_handle_404',function($handled,$query){if(get_query_var('citano_directory'))return true;return $handled;},10,2);
add_filter('redirect_canonical',function($redirect){return get_query_var('citano_directory')?false:$redirect;});
add_filter('render_block',function($html,$block){
 $url=esc_url(citano_directory_url_live());$html=str_replace(['href="/salons/"','href="'.esc_url(home_url('/salons/')).'"'], 'href="'.$url.'"',$html);
 $directory = citano_directory_is_request();
 $service = in_array(get_query_var('ctseo_landing'), ['service-hair-color', 'service-facial', 'service-beard-trim', 'service-keratin', 'service-kids-haircut'], true);
 if(($directory || $service)&&str_contains($html,'id="primary-menu"')){$html=str_replace('class="cv2-current" href="/"','href="/"',$html);$html=str_replace('<a href="'.$url.'">','<a class="cv2-current" aria-current="'.($directory?'page':'location').'" href="'.$url.'">',$html);}
 return $html;
},90,2);
add_filter('document_title_parts',function($parts){if(citano_directory_is_request())$parts['title']='آرایشگاه‌های سیتانو';return $parts;});
add_action('wp_enqueue_scripts',function(){if(citano_directory_is_request())wp_enqueue_script('citano-directory',get_template_directory_uri().'/assets/directory.js',[],'1.12.0',true);},30);
function citano_api_origin(){return 'https://api.citano.ir';}
function citano_api_json($path,$args=[]){
 if(!preg_match('#^/(salons|stylists)/([a-f0-9-]{36}/(services/)?)?$#',$path)&&!preg_match('#^/locations/(countries/([A-Z]{2}/provinces/)?|provinces/[a-f0-9-]{36}/cities/|cities/[a-f0-9-]{36}/)$#',$path))return new WP_Error('invalid_api_path','مسیر نامعتبر');
 $url=citano_api_origin().'/api/v1'. $path;if($args)$url=add_query_arg($args,$url);
 $response=wp_safe_remote_get($url,['timeout'=>12,'redirection'=>0,'limit_response_size'=>4*1024*1024,'headers'=>['Accept'=>'application/json','X-Client-App'=>'citano','X-Client-Platform'=>'web','X-Client-Build'=>(string)max(1,(int)get_option('citano_directory_web_build',2))]]);
 if(is_wp_error($response))return new WP_Error('server_unreachable','ارتباط با سرور سیتانو برقرار نشد. لطفاً دوباره تلاش کنید.');
 $status=wp_remote_retrieve_response_code($response);if($status!==200)return new WP_Error('server_http_'.$status,$status===426?'نسخهٔ اتصال سایت باید در تنظیمات سرور به‌روزرسانی شود.':'دریافت اطلاعات از سرور سیتانو ناموفق بود.');
 $data=json_decode(wp_remote_retrieve_body($response),true);if(!is_array($data))return new WP_Error('server_json','پاسخ سرور معتبر نبود.');return $data;
}
function citano_api_image($path){if(!is_string($path)||$path==='')return '';if(str_starts_with($path,'/api/v1/'))return citano_api_origin().$path;$url=esc_url_raw($path,['https']);return wp_parse_url($url,PHP_URL_HOST)==='api.citano.ir'?$url:'';}
function citano_server_directory(){
 $kind=citano_sd_request('salon_kind')==='artist'?'artist':'salon';$country=get_option('citano_directory_country','ایران');$city=citano_sd_request('salon_city')?:get_option('citano_directory_city','اصفهان');$rows=[];$services=[];$selection=['country'=>$country,'city'=>$city];$selected_city=citano_sd_request('location_city');$selected_province=citano_sd_request('location_province');$selected_country=citano_sd_request('location_country')?:'IR';if(citano_sd_request('location_filters')==='1'&&(!$selected_city||!preg_match('/^[a-f0-9-]{36}$/',$selected_city)||!preg_match('/^[a-f0-9-]{36}$/',$selected_province)||!preg_match('/^[A-Z]{2}$/',$selected_country)))return new WP_Error('city_required','برای نمایش نتایج، کشور، استان و شهر موردنظر را انتخاب کنید.');if($selected_city&&preg_match('/^[a-f0-9-]{36}$/',$selected_city)&&preg_match('/^[a-f0-9-]{36}$/',$selected_province)&&preg_match('/^[A-Z]{2}$/',$selected_country))$selection=['country_id'=>$selected_country,'province_id'=>$selected_province,'city_id'=>$selected_city];
 for($offset=0;$offset<2000;$offset+=100){$data=citano_api_json('/'.($kind==='artist'?'stylists':'salons').'/', array_merge($selection,['limit'=>100,'offset'=>$offset]));if(is_wp_error($data))return $data;
  if(!isset($data['results'],$data['count'])||!is_array($data['results']))return new WP_Error('invalid_list','پاسخ فهرست سرور معتبر نیست.');
  $rows=array_merge($rows,$data['results']);if(count($rows)>=$data['count'])break;if(!$data['results'])return new WP_Error('incomplete_list','دریافت فهرست کامل نشد.');
 }if(isset($data['count'])&&count($rows)<$data['count'])return new WP_Error('too_many_records','این محدوده بسیار بزرگ است؛ شهر دقیق‌تری انتخاب کنید.');
 $items=[];foreach($rows as $row){$id=$row['id']??'';if(!is_string($id)||!preg_match('/^[a-f0-9-]{36}$/',$id))continue;
  $names=[];$rating='';$reviews=0;
  if($kind==='salon'){
   $detail=citano_api_json('/salons/'.$id.'/');$catalog=citano_api_json('/salons/'.$id.'/services/',['limit'=>100,'offset'=>0]);
   if(is_wp_error($detail)||is_wp_error($catalog))return new WP_Error('incomplete_details','جزئیات سالن‌ها از سرور کامل دریافت نشد. لطفاً دوباره تلاش کنید.');
   $summary=$detail['review_summary']??[];$rating=$summary['average_rating']??'';$reviews=(int)($summary['count']??0);
   foreach(($catalog['results']??[]) as $entry)if(!empty($entry['name']))$names[]=sanitize_text_field($entry['name']);
  }else foreach(($row['skills']??[]) as $skill)if(!empty($skill['name']))$names[]=sanitize_text_field($skill['name']);
  $services=array_merge($services,$names);
  $items[]=['id'=>$id,'title'=>sanitize_text_field($row['name']??$row['display_name']??''),'city'=>sanitize_text_field($row['city']??$city),'area'=>sanitize_text_field($row['district']??''),'address'=>sanitize_text_field($row['address']??''),'description'=>sanitize_textarea_field($row['description']??$row['bio']??''),'services'=>$names,'rating'=>$rating,'reviews'=>$reviews,'slot'=>'','kind'=>$kind,'is_demo'=>!empty($row['is_demo']),'image'=>citano_api_image($row['card_image_url']??$row['photo_url']??$row['cover_url']??''),'latitude'=>$row['latitude']??null,'longitude'=>$row['longitude']??null];
 }
 $q=citano_sd_request('salon_q');$name=citano_sd_request('salon_name');$service=citano_sd_request('salon_service');
 $items=array_values(array_filter($items,function($i)use($q,$name,$service){return ($q===''||stripos($i['title'].' '.implode(' ',$i['services']),$q)!==false)&&($name===''||stripos($i['title'],$name)!==false)&&($service===''||in_array($service,$i['services'],true));}));
 $sort=citano_sd_sort();if(in_array($sort,['rating','reviews'],true))usort($items,fn($a,$b)=>(float)($b[$sort]?:-1)<=>(float)($a[$sort]?:-1));else usort($items,fn($a,$b)=>strcmp($a['title'],$b['title']));
 return ['all'=>$items,'services'=>array_values(array_unique($services)),'city'=>$city,'kind'=>$kind,'location'=>['country_id'=>$rows[0]['country_id']??'IR','country_name'=>$rows[0]['country']??$country,'province_id'=>$rows[0]['province_id']??'','province_name'=>$rows[0]['province']??'','city_id'=>$rows[0]['city_id']??'']];
}
function citano_sd_card($salon,$sample=false){
 $url=$salon['kind']==='artist'?citano_artist_url($salon['id']):citano_directory_url_live(['citano_salon'=>$salon['id'],'salon_kind'=>$salon['kind'],'salon_city'=>$salon['city']]);?>
 <article class="sd-card"><div class="sd-card-media"><?php if($salon['image']){?><img src="<?php echo esc_url($salon['image']); ?>" alt="<?php echo esc_attr('فضای '.$salon['title']); ?>" loading="lazy"><?php }else{?><div class="sd-no-photo">سیتانو</div><?php }?><button type="button" class="sd-favorite" data-salon-id="<?php echo esc_attr($salon['id']); ?>" aria-label="ذخیره <?php echo esc_attr($salon['title']); ?>" aria-pressed="false"><?php echo citano_sd_icon('heart'); ?></button></div>
 <div class="sd-card-content"><h2><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($salon['title']); ?></a></h2><?php if($salon['is_demo']){?><small class="sd-server-demo">نمونهٔ ثبت‌شده در سرور</small><?php }?><div class="sd-card-details"><p class="sd-location"><?php echo citano_sd_icon('pin');echo esc_html(implode('، ',array_filter([$salon['city'],$salon['area']]))); ?></p><?php if($salon['rating']!==''){?><span class="sd-rating"><?php echo citano_sd_icon('star');echo esc_html(citano_sd_number((float)$salon['rating'],1)); ?><small>(<?php echo esc_html(citano_sd_number($salon['reviews'])); ?>)</small></span><?php }?></div><div class="sd-services"><?php foreach(array_slice($salon['services'],0,3) as $s){?><span><?php echo esc_html($s); ?></span><?php }?></div><p class="sd-slot"><?php echo citano_sd_icon('clock'); ?>انتخاب نوبت در اپلیکیشن سیتانو</p><a class="sd-card-action" href="<?php echo esc_url($url); ?>">مشاهده <?php echo $salon['kind']==='artist'?'هنرمند':'آرایشگاه'; ?></a></div></article>
<?php }
add_action('admin_init',function(){foreach(['country'=>'ایران','city'=>'اصفهان'] as $key=>$default)register_setting('citano_server_settings','citano_directory_'.$key,['sanitize_callback'=>'sanitize_text_field','default'=>$default]);register_setting('citano_server_settings','citano_directory_web_build',['sanitize_callback'=>'absint','default'=>2]);});
add_action('admin_menu',function(){add_theme_page('اتصال سرور سیتانو','اتصال سرور سیتانو','manage_options','citano-server','citano_server_settings_page');});
function citano_server_settings_page(){if(!current_user_can('manage_options'))return;echo '<div class="wrap"><h1>اتصال سرور سیتانو</h1><p>منبع اطلاعات: https://api.citano.ir/api/v1/ — اطلاعات نمونه محلی نمایش داده نمی‌شود.</p><form method="post" action="options.php">';settings_fields('citano_server_settings');foreach(['country'=>['کشور پیش‌فرض','ایران'],'city'=>['شهر پیش‌فرض','اصفهان'],'web_build'=>['شماره ساخت وب تأییدشده سرور',2]] as $key=>$field){echo '<p><label>'.esc_html($field[0]).'<br><input name="citano_directory_'.esc_attr($key).'" value="'.esc_attr(get_option('citano_directory_'.$key,$field[1])).'"></label></p>';}submit_button();echo '</form></div>';}

function citano_server_profile($id,$kind){
 if(!preg_match('/^[a-f0-9-]{36}$/',$id))return new WP_Error('invalid_id','شناسه نامعتبر است.');
 $row=citano_api_json('/'.($kind==='artist'?'stylists':'salons').'/'.$id.'/');if(is_wp_error($row))return $row;
 $names=[];$rating='';$reviews=0;
 if($kind==='salon'){$catalog=citano_api_json('/salons/'.$id.'/services/',['limit'=>100,'offset'=>0]);if(is_wp_error($catalog))return $catalog;foreach(($catalog['results']??[]) as $s)if(!empty($s['name']))$names[]=sanitize_text_field($s['name']);$summary=$row['review_summary']??[];$rating=$summary['average_rating']??'';$reviews=(int)($summary['count']??0);}
 else foreach(($row['skills']??[]) as $s)if(!empty($s['name']))$names[]=sanitize_text_field($s['name']);
 return ['id'=>$id,'title'=>sanitize_text_field($row['name']??$row['display_name']??''),'city'=>sanitize_text_field($row['city']??''),'area'=>sanitize_text_field($row['district']??''),'address'=>sanitize_text_field($row['address']??''),'description'=>sanitize_textarea_field($row['description']??$row['bio']??''),'services'=>$names,'rating'=>$rating,'reviews'=>$reviews,'slot'=>'','kind'=>$kind,'is_demo'=>!empty($row['is_demo']),'image'=>citano_api_image($row['card_image_url']??$row['photo_url']??$row['cover_url']??''),'latitude'=>$row['latitude']??null,'longitude'=>$row['longitude']??null];
}

add_filter('post_type_archive_link',function($url,$type){return $type==='citano_salon'?citano_directory_url_live():$url;},10,2);

function citano_directory_locations($level,$parent=''){
 if($level==='countries')$path='/locations/countries/';
 elseif($level==='provinces'&&preg_match('/^[A-Z]{2}$/',$parent))$path='/locations/countries/'.$parent.'/provinces/';
 elseif($level==='cities'&&preg_match('/^[a-f0-9-]{36}$/',$parent))$path='/locations/provinces/'.$parent.'/cities/';
 else return new WP_Error('invalid_location','محدوده انتخاب‌شده معتبر نیست.',['status'=>400]);
 $cache_key='citano_loc_v1_'.md5($path);$saved=get_transient($cache_key);if(is_array($saved))return $saved;
 $all=[];for($offset=0;$offset<10000;$offset+=500){$data=citano_api_json($path,['limit'=>500,'offset'=>$offset]);if(is_wp_error($data))return $data;if(!isset($data['results'],$data['count'])||!is_array($data['results']))return new WP_Error('invalid_location_response','فهرست مناطق دریافت نشد.');
 foreach($data['results'] as $row)if(isset($row['id'],$row['name']))$all[]=['id'=>(string)$row['id'],'name'=>sanitize_text_field($row['name'])];if(count($all)>=(int)$data['count'])break;if(!$data['results'])return new WP_Error('incomplete_location','فهرست مناطق کامل دریافت نشد.');}
 if(isset($data['count'])&&count($all)<(int)$data['count'])return new WP_Error('incomplete_location','فهرست مناطق کامل دریافت نشد.');
 set_transient($cache_key,$all,HOUR_IN_SECONDS);return $all;
}
add_action('rest_api_init',function(){register_rest_route('citano/v1','/directory-locations',['methods'=>'GET','permission_callback'=>'__return_true','callback'=>function($request){$level=sanitize_key($request->get_param('level')??'');$parent=sanitize_text_field($request->get_param('parent')??'');$result=citano_directory_locations($level,$parent);if(is_wp_error($result))return $result;return rest_ensure_response(['results'=>$result]);}]);});
