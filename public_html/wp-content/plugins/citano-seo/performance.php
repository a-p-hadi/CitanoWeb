<?php
defined('ABSPATH')||exit;
// Only public display reads are eligible. Booking/availability, account data,
// authenticated requests, cookies and unrecognised headers bypass this layer.
function ctperf_policy($args,$url){
 if(($args['method']??'GET')!=='GET'||!empty($args['body'])||!empty($args['cookies']))return null;
 $h=array_change_key_case((array)($args['headers']??[]));
 if(($h['x-client-app']??'')!=='citano'||($h['x-client-platform']??'')!=='web')return null;
 if(array_diff(array_keys($h),['accept','accept-language','x-client-app','x-client-platform','x-client-build']))return null;
 $p=wp_parse_url($url);if(($p['scheme']??'')!=='https'||($p['host']??'')!=='api.citano.ir'||isset($p['user'])||isset($p['pass'])||(isset($p['port'])&&$p['port']!==443))return null;
 $path=$p['path']??'';$uuid='[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}';$ttl=null;
 if(preg_match('~^/api/v1/(salons|stylists)/$~D',$path))$ttl=10;
 elseif(preg_match('~^/api/v1/(salons|stylists)/'.$uuid.'/$~D',$path))$ttl=15;
 elseif(preg_match('~^/api/v1/salons/'.$uuid.'/(services|amenities|opening-hours|reviews|certificates|stylists)/$~D',$path))$ttl=30;
 elseif(preg_match('~^/api/v1/stylists/'.$uuid.'/(portfolio|models|salons)/$~D',$path))$ttl=30;
 elseif(preg_match('~^/api/v1/(service-definitions|service-categories)/$~D',$path))$ttl=300;
 // Prices may be reused inside one render only, never persisted here.
 elseif(preg_match('~^/api/v1/salons/'.$uuid.'/stylists/'.$uuid.'/offerings/$~D',$path))$ttl=0;
 if($ttl===null)return null;
 return ['key'=>'ctperf_v1_'.hash('sha256',$url.'|'.wp_json_encode($h)),'ttl'=>$ttl];
}
function ctperf_state(){
 if(!isset($GLOBALS['ctperf']))$GLOBALS['ctperf']=['started'=>null,'memo'=>[],'pending'=>[],'hits'=>0,'misses'=>0,'errors'=>0,'network_ms'=>0];
 return $GLOBALS['ctperf'];
}
function ctperf_before($pre,$args,$url){
 $policy=ctperf_policy($args,$url);if(!$policy)return $pre;
 // Supersede only the known older 120-second directory cache, preserving
 // short-circuits from security filters and unrelated integrations.
 if($pre!==false){
  $legacy=function_exists('citano_pp_directory_cache_key')?citano_pp_directory_cache_key($args,$url):'';
  if(!$legacy||get_transient($legacy)!==$pre)return $pre;
 }
 ctperf_state();$state=&$GLOBALS['ctperf'];$key=$policy['key'];
 if(array_key_exists($key,$state['memo'])){$state['hits']++;return $state['memo'][$key];}
 $saved=$policy['ttl']?get_transient($key):false;
 if(is_array($saved)&&isset($saved['expires'],$saved['response'])&&$saved['expires']>microtime(true)){$state['hits']++;return $state['memo'][$key]=$saved['response'];}
 if($state['started']===null)$state['started']=microtime(true);
 if(microtime(true)-$state['started']>=7.8){$state['errors']++;return $state['memo'][$key]=new WP_Error('ctperf_budget','دریافت اطلاعات موقتاً طول کشید. لطفاً دوباره تلاش کنید.');}
 $state['misses']++;$state['pending'][$key]=microtime(true);return false;
}
add_filter('pre_http_request','ctperf_before',20,3);
function ctperf_store($response,$args,$url){
 $policy=ctperf_policy($args,$url);if(!$policy)return $response;
 ctperf_state();$key=$policy['key'];$GLOBALS['ctperf']['memo'][$key]=$response;
 $data=is_wp_error($response)?null:json_decode(wp_remote_retrieve_body($response),true);
 if(!is_wp_error($response)&&wp_remote_retrieve_response_code($response)===200&&is_array($data)&&empty($response['cookies'])&&!wp_remote_retrieve_header($response,'set-cookie')){
  // Store no response cookies, Set-Cookie headers or unrelated transport state.
  $public=['headers'=>['content-type'=>'application/json'],'body'=>wp_remote_retrieve_body($response),'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[]];
  $GLOBALS['ctperf']['memo'][$key]=$public;
  if($policy['ttl'])set_transient($key,['expires'=>microtime(true)+$policy['ttl'],'response'=>$public],$policy['ttl']);
 }else{delete_transient($key);if(!is_wp_error($response)&&wp_remote_retrieve_response_code($response)===200&&!is_array($data))$GLOBALS['ctperf']['errors']++;}
 return $response;
}
add_filter('http_response','ctperf_store',90,3);
add_action('http_api_debug',function($response,$context,$class,$args,$url){
 if($context!=='response'||!($policy=ctperf_policy($args,$url)))return;
 ctperf_state();$state=&$GLOBALS['ctperf'];$key=$policy['key'];
 if(isset($state['pending'][$key])){$state['network_ms']+=(microtime(true)-$state['pending'][$key])*1000;unset($state['pending'][$key]);}
 if(is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200){$state['errors']++;$state['memo'][$key]=$response;delete_transient($key);}
},10,5);
add_filter('http_request_args',function($args,$url){
 if(!ctperf_policy($args,$url))return $args;
 $s=ctperf_state();$remaining=$s['started']===null?8:8-(microtime(true)-$s['started']);
 $args['timeout']=min($args['timeout']??4,4,max(0.2,$remaining));return $args;
},200,2);
add_action('template_redirect',function(){
 if(is_admin()||is_feed())return;
 ob_start(function($html){
  if(!isset($GLOBALS['ctperf'])||!str_contains($html,'</head>'))return $html;
  $s=$GLOBALS['ctperf'];
  if(!headers_sent()){
   header('Server-Timing: citano_api;dur='.round($s['network_ms'],1).', citano_cache;desc="hits='.$s['hits'].' misses='.$s['misses'].' errors='.$s['errors'].'"',false);
   if(ctseo_directory()&&$s['errors']&&str_contains($html,'<div class="sd-empty" role="status">')){status_header(503);header('Retry-After: 30');}
  }
  return $html;
 });
},-10);
add_filter('wp_resource_hints',function($urls,$relation){
 if($relation==='preconnect'&&(ctseo_directory()||ctseo_profile_data()))$urls[]='https://api.citano.ir';return $urls;
},10,2);
