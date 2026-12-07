<?php
defined('ABSPATH')||exit;
// Reuse the detail response already fetched for rendering; never request private
// account data or add another network dependency to a profile page.
function ctseo_capture_profile($response,$args,$url){
 if(($args['method']??'GET')!=='GET'||!empty($args['cookies'])||isset(array_change_key_case((array)($args['headers']??[]))['authorization']))return $response;
 if(!is_array($response)||wp_remote_retrieve_response_code($response)!==200||!preg_match('~^https://api\.citano\.ir/api/v1/(salons|stylists)/([a-f0-9-]{36})/(?:\?.*)?$~D',$url,$m))return $response;
 $row=json_decode(wp_remote_retrieve_body($response),true);
 if(is_array($row)&&($row['id']??'')===$m[2])$GLOBALS['ctseo_profile_rows'][$m[2]]=['kind'=>$m[1]==='salons'?'salon':'stylist','row'=>$row];
 return $response;
}
add_filter('http_response','ctseo_capture_profile',100,3);
add_filter('pre_http_request',function($r,$a,$u){return $r===false?$r:ctseo_capture_profile($r,$a,$u);},1000,3);
function ctseo_profile_data(){
 $id=(string)(get_query_var('citano_salon_profile')?:get_query_var('citano_artist')?:($_GET['citano_salon']??$_GET['citano_artist']??''));
 return $GLOBALS['ctseo_profile_rows'][$id]??null;
}
function ctseo_profile_text($value){return is_string($value)?trim(preg_replace('/\s+/u',' ',wp_strip_all_tags($value))):'';}
function ctseo_build_profile_seo($kind,$row,$url){
 $name=ctseo_profile_text($row[$kind==='salon'?'name':'display_name']??'');
 if(!$name||!empty($row['is_demo'])||(isset($row['is_active'])&&!$row['is_active']))return [];
 $city=ctseo_profile_text($row['city']??'');$district=ctseo_profile_text($row['district']??'');
 $place=implode('، ',array_unique(array_filter([$city,$district])));$located=$place?' در '.$place:'';
 $label=$kind==='salon'?$name:'آرایشگر '.$name;
 $title=$label.$located.'؛ خدمات و نوبت | سیتانو';
 $description=($kind==='salon'?'خدمات، آرایشگران و آدرس ':'خدمات و اطلاعات آرایشگر ').$name.$located.' را در سیتانو ببینید؛ برای انتخاب زمان و ثبت نوبت وارد اپلیکیشن شوید.';
 $entity=['@type'=>$kind==='salon'?'BeautySalon':'Person','@id'=>$url.'#profile','name'=>$name,'url'=>$url,'description'=>$description];
 $province=ctseo_profile_text($row['province']??'');$country=ctseo_profile_text($row['country']??'');
 $address=array_filter(['@type'=>'PostalAddress','addressLocality'=>$city,'addressRegion'=>$province,'addressCountry'=>$country]);
 if($kind==='salon'){
  $street=ctseo_profile_text($row['address']??'');if($street)$address['streetAddress']=$street;
  if(count($address)>1)$entity['address']=$address;
  $phone=ctseo_profile_text($row['public_phone']??'');if(!$phone)$phone=ctseo_profile_text($row['contact_phones'][0]['number']??'');if($phone)$entity['telephone']=$phone;
 }else{
  $entity['jobTitle']='آرایشگر';
  if($place)$entity['workLocation']=['@type'=>'Place','name'=>$place];
 }
 // Images are restricted to the same public media origin used by the templates.
 $image=$row[$kind==='salon'?'cover_url':'photo_url']??'';
 if(is_string($image)&&str_starts_with($image,'/api/v1/'))$image='https://api.citano.ir'.$image;
 if(is_string($image)&&str_starts_with($image,'https://api.citano.ir/'))$entity['image']=$image;
 $graph=[$entity,['@type'=>'WebPage','@id'=>$url.'#webpage','url'=>$url,'name'=>$title,'description'=>$description,'inLanguage'=>'fa-IR','mainEntity'=>['@id'=>$url.'#profile']],['@type'=>'BreadcrumbList','itemListElement'=>[
 ['@type'=>'ListItem','position'=>1,'name'=>'سیتانو','item'=>'https://citano.ir/'],
 ['@type'=>'ListItem','position'=>2,'name'=>'سالن‌ها و آرایشگران','item'=>'https://citano.ir/barber/'],
 ['@type'=>'ListItem','position'=>3,'name'=>$name,'item'=>$url]]]];
 return ['title'=>$title,'description'=>$description,'schema'=>['@context'=>'https://schema.org','@graph'=>$graph]];
}
function ctseo_current_profile_seo(){
 if(($code=http_response_code())&&$code>=400)return [];
 $data=ctseo_profile_data();if(!$data)return [];
 $id=$data['row']['id'];$profile=ctseo_lookup($id);
 $url=$profile['url']??($GLOBALS['citano_address_context']['canonical']??'');
 if(!$url||!str_starts_with($url,'https://citano.ir/'))return [];
 return ctseo_build_profile_seo($data['kind'],$data['row'],$url);
}
add_filter('pre_get_document_title',function($title){return ctseo_current_profile_seo()['title']??$title;},1100);
add_action('template_redirect',function(){
 if(is_admin()||is_feed())return;
 ob_start(function($html){
  $seo=ctseo_current_profile_seo();if(!$seo||!str_contains($html,'</head>'))return $html;
  $html=preg_replace('~<meta\b(?=[^>]*\bname=[\'\"]description[\'\"])[^>]*>~i','',$html);
  $html=preg_replace('~<meta\b(?=[^>]*\bproperty=[\'\"]og:(?:title|description)[\'\"])[^>]*>~i','',$html);
  $head='<meta name="description" content="'.esc_attr($seo['description']).'">'."\n";
  $head.='<meta property="og:title" content="'.esc_attr($seo['title']).'"><meta property="og:description" content="'.esc_attr($seo['description']).'">'."\n";
  $head.='<script type="application/ld+json" id="ctseo-profile-schema">'.wp_json_encode($seo['schema'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>';
  return str_replace('</head>',$head."\n</head>",$html);
 });
},0);
