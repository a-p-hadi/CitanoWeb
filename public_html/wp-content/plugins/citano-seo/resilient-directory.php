<?php
defined('ABSPATH')||exit;
function ctseo_resilient_directory(){
 $GLOBALS["ctseo_directory_partial"]=false;
 $kind=citano_sd_request('salon_kind')==='artist'?'artist':'salon';$country=get_option('citano_directory_country','ایران');$city=citano_sd_request('salon_city')?:get_option('citano_directory_city','اصفهان');$rows=[];$services=[];$selection=['country'=>$country,'city'=>$city];$selected_city=citano_sd_request('location_city');$selected_province=citano_sd_request('location_province');$selected_country=citano_sd_request('location_country')?:'IR';if(citano_sd_request('location_filters')==='1'&&(!$selected_city||!preg_match('/^[a-f0-9-]{36}$/',$selected_city)||!preg_match('/^[a-f0-9-]{36}$/',$selected_province)||!preg_match('/^[A-Z]{2}$/',$selected_country)))return new WP_Error('city_required','برای نمایش نتایج، کشور، استان و شهر موردنظر را انتخاب کنید.');if($selected_city&&preg_match('/^[a-f0-9-]{36}$/',$selected_city)&&preg_match('/^[a-f0-9-]{36}$/',$selected_province)&&preg_match('/^[A-Z]{2}$/',$selected_country))$selection=['country_id'=>$selected_country,'province_id'=>$selected_province,'city_id'=>$selected_city];
 $paged=false;
 // Both directory tabs use the same server-side pagination.
  $page=max(1,absint(citano_sd_request('paged')));
  $args=$selection+['location_order'=>'ranked','directory_view'=>'website','limit'=>12,'salon_sort'=>citano_sd_sort()];
  foreach(['salon_q','salon_name','salon_service'] as $key){
   $value=citano_sd_request($key);
   if($value!=='')$args[$key]=rawurlencode($value);
  }
  for($attempt=0;$attempt<2;$attempt++){
   $data=citano_api_json($kind==='artist'?'/stylists/':'/salons/',$args+['offset'=>($page-1)*12]);
   if(is_wp_error($data)&&$data->get_error_code()==='server_http_400')break;
   if(is_wp_error($data))return $data;
   if(($data['directory_view']??'')!=='website')break; // Older API, keep the city-only loader.
   if(!is_array($data['results']??null)||!isset($data['count']))return new WP_Error('invalid_list','پاسخ فهرست سرور معتبر نیست.');
   $paged=true;
   $rows=$data['results'];
   $last=max(1,(int)ceil($data['count']/12));
   if($page<=$last)break;
   $page=$last;
  }
 if(!$paged)for($offset=0;$offset<2000;$offset+=100){$data=citano_api_json('/'.($kind==='artist'?'stylists':'salons').'/', array_merge($selection,['limit'=>100,'offset'=>$offset]));if(is_wp_error($data))return $data;
  if(!isset($data['results'],$data['count'])||!is_array($data['results']))return new WP_Error('invalid_list','پاسخ فهرست سرور معتبر نیست.');
  $rows=array_merge($rows,$data['results']);if(count($rows)>=$data['count'])break;if(!$data['results'])return new WP_Error('incomplete_list','دریافت فهرست کامل نشد.');
 }if(!$paged&&isset($data['count'])&&count($rows)<$data['count'])return new WP_Error('too_many_records','این محدوده بسیار بزرگ است؛ شهر دقیق‌تری انتخاب کنید.');
 $items=[];foreach($rows as $row){$id=$row['id']??'';if(!is_string($id)||!preg_match('/^[a-f0-9-]{36}$/',$id))continue;
  $names=[];$rating='';$reviews=0;
  $secondary=$paged&&($row['source']??'')==='secondary';
  if($secondary)$GLOBALS['ctseo_directory_urls'][$id]=$row['public_url']??'';
  if($paged&&!$secondary&&$kind==='salon'){
   $names=array_map('sanitize_text_field',$row['service_names']??[]);
   $rating=$row['review_summary']['average_rating']??'';
   $reviews=(int)($row['review_summary']['count']??0);
  }elseif($kind==='salon'&&!$secondary){
   $detail=citano_api_json('/salons/'.$id.'/');$catalog=citano_api_json('/salons/'.$id.'/services/',['limit'=>100,'offset'=>0]);
   if(is_wp_error($detail)){$detail=[];$GLOBALS["ctseo_directory_partial"]=true;}if(is_wp_error($catalog)){$catalog=[];$GLOBALS["ctseo_directory_partial"]=true;}
   $summary=$detail['review_summary']??[];$rating=$summary['average_rating']??'';$reviews=(int)($summary['count']??0);
   foreach(($catalog['results']??[]) as $entry)if(!empty($entry['name']))$names[]=sanitize_text_field($entry['name']);
  }else foreach(($row['skills']??[]) as $skill)if(!empty($skill['name']))$names[]=sanitize_text_field($skill['name']);
  if($kind==='artist')$GLOBALS['ctseo_artist_card_rows'][$id]=$row;
  $services=array_merge($services,$names);
  $items[]=['secondary'=>$secondary,'id'=>$id,'title'=>sanitize_text_field($row['name']??$row['display_name']??''),'city'=>sanitize_text_field($row['city']??$city),'area'=>sanitize_text_field($row['district']??''),'address'=>sanitize_text_field($row['address']??''),'description'=>sanitize_textarea_field($row['description']??$row['bio']??''),'services'=>$names,'rating'=>$rating,'reviews'=>$reviews,'slot'=>'','kind'=>$kind,'is_demo'=>!empty($row['is_demo']),'image'=>citano_api_image($row['card_image_url']??$row['photo_url']??$row['cover_url']??''),'latitude'=>$row['latitude']??null,'longitude'=>$row['longitude']??null];
 }
 if($paged)return [
  'all'=>$items,'total'=>(int)$data['count'],'has_rating'=>!empty($data['has_rating']),
  'services'=>array_map('sanitize_text_field',$data['services']??[]),'city'=>$city,'kind'=>$kind,
  'location'=>['country_id'=>$selection['country_id']??'IR','country_name'=>$country,
               'province_id'=>$selection['province_id']??'','city_id'=>$selection['city_id']??'']
 ];
 $q=citano_sd_request('salon_q');$name=citano_sd_request('salon_name');$service=citano_sd_request('salon_service');
 $items=array_values(array_filter($items,function($i)use($q,$name,$service){return ($q===''||stripos($i['title'].' '.implode(' ',$i['services']),$q)!==false)&&($name===''||stripos($i['title'],$name)!==false)&&($service===''||in_array($service,$i['services'],true));}));
 $sort=citano_sd_sort();if(in_array($sort,['rating','reviews'],true))usort($items,fn($a,$b)=>(float)($b[$sort]?:-1)<=>(float)($a[$sort]?:-1));else usort($items,fn($a,$b)=>strcmp($a['title'],$b['title']));
 return ['all'=>$items,'services'=>array_values(array_unique($services)),'city'=>$city,'kind'=>$kind,'location'=>['country_id'=>$rows[0]['country_id']??'IR','country_name'=>$rows[0]['country']??$country,'province_id'=>$rows[0]['province_id']??'','province_name'=>$rows[0]['province']??'','city_id'=>$rows[0]['city_id']??'']];
}

// Use the current theme markup verbatim; change only its directory data loader.
// The original template remains untouched, including later theme customisations.
add_filter('template_include',function($file){
 if(!ctseo_directory())return $file;
 $source=get_template_directory().'/archive-citano_salon.php';
 if(!is_readable($source))return $file;
 $text=file_get_contents($source);
 if(substr_count($text,'citano_server_directory()')!==1)return $file;
 $text=str_replace('citano_server_directory()','ctseo_resilient_directory()',$text);
 // Preserve the installed template; compact directory uses twelve real results per page.
 if(str_contains($text,'$pages=(int)ceil($total/8);$items=array_slice($all,($page-1)*8,8);')){
  $text=str_replace('$pages=(int)ceil($total/8);$items=array_slice($all,($page-1)*8,8);', '$pages=(int)ceil($total/12);$page=min($page,max(1,$pages));$items=array_slice($all,($page-1)*12,12);', $text);
 }
 $text=str_replace(['$total=count($all);','$items=array_slice($all,($page-1)*12,12);','$has_rating=(bool)array_filter'],
  ['$total=$server_error?0:($server["total"]??count($all));','$items=!$server_error&&isset($server["total"])?$all:array_slice($all,($page-1)*12,12);','$has_rating=!$server_error&&isset($server["has_rating"])?$server["has_rating"]:(bool)array_filter'],$text);
 $text=preg_replace('~\$search_open=citano_sd_request\([^;]+;~', '$search_open=false;', $text, 1);
 $text=str_replace('if($pages>1){?><nav class="sd-pagination"','if($pages>=1){?><nav class="sd-pagination"',$text);
 $text=preg_replace('~<\?php if\(\$pages>=1\).*?</nav><\?php \}\?>~s','<?php echo ctseo_directory_pagination($pages,$page); ?>',$text,1);
 $text=str_replace('citano_sd_card($item,$demo)','ctseo_directory_card($item,$demo)',$text);
 $target=__DIR__.'/directory-runtime.php';
 if(!is_file($target)||hash_file('sha256',$target)!==hash('sha256',$text)){
  $tmp=__DIR__.'/directory-runtime-'.wp_generate_password(12,false).'.tmp';
  if(file_put_contents($tmp,$text,LOCK_EX)===false)return $file;
  if(!rename($tmp,$target)){wp_delete_file($tmp);return $file;}
 }
 return $target;
},1050);
