<?php
defined('ABSPATH')||exit;
function ctseo_badge_capture($response,$args,$url){
 if(($args['method']??'GET')!=='GET'||!empty($args['cookies'])||isset(array_change_key_case((array)($args['headers']??[]))['authorization']))return $response;
 if(!is_array($response)||wp_remote_retrieve_response_code($response)!==200||!preg_match('~^https://api\.citano\.ir/api/v1/(?:salons|stylists)/~',$url))return $response;
 $data=json_decode(wp_remote_retrieve_body($response),true);if(!is_array($data))return $response;
 foreach(isset($data['results'])&&is_array($data['results'])?$data['results']:[$data] as $r)if(is_array($r)&&preg_match('/^[a-f0-9-]{36}$/D',$r['id']??''))$GLOBALS['ctseo_badges'][$r['id']]=($r['has_blue_badge']??false)===true&&empty($r['is_demo']);
 return $response;
}
add_filter('http_response','ctseo_badge_capture',99,3);
add_filter('pre_http_request',function($r,$a,$u){return $r===false?$r:ctseo_badge_capture($r,$a,$u);},1001,3);
function ctseo_badge_status($id){
 if(array_key_exists($id,$GLOBALS['ctseo_badges']??[]))return $GLOBALS['ctseo_badges'][$id];
 $r=ctseo_lookup($id);return !empty($r['indexable'])&&($r['has_blue_badge']??false)===true;
}
function ctseo_badge_markup(){return '<span class="ctseo-blue-badge" role="img" aria-label="دارای تیک آبی سیتانو" title="دارای تیک آبی سیتانو"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="#087be6" d="m12 0 3 2 3.6.4 1 3.5 2.4 2.7-1.3 3.4.3 3.6-3.2 1.8-2 3-3.6-.6-3.5 1-2.3-2.8L3 16.5l.1-3.6L2 9.4l2.6-2.5L6 3.5l3.6-.1Z"/><path fill="none" stroke="white" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" d="m7.5 12 3 3 6-6"/></svg></span>';}
function ctseo_badge_link_id($url,$workplace=false){
 $url=html_entity_decode($url,ENT_QUOTES|ENT_HTML5,'UTF-8');$parts=wp_parse_url($url);if(!$parts||(!empty($parts['host'])&&$parts['host']!=='citano.ir'))return '';
 $q=[];parse_str($parts['query']??'',$q);
 foreach($workplace?['artist_salon']:['citano_salon','citano_artist'] as $k)if(is_string($q[$k]??null)&&preg_match('/^[a-f0-9-]{36}$/D',$q[$k]))return $q[$k];
 if($workplace)return '';
 foreach(ctseo_feed() as $r)if($r['url']===$url)return $r['id'];return '';
}
function ctseo_badge_html($html){
 $badge=ctseo_badge_markup();
 $html=preg_replace_callback('~(<h[23]\b[^>]*>\s*<a\b[^>]*href="([^"]+)"[^>]*>.*?</a>)(\s*</h[23]>)~s',function($m)use($badge){$id=ctseo_badge_link_id($m[2]);return $m[1].($id&&ctseo_badge_status($id)?$badge:'').$m[3];},$html);
 if($profile=ctseo_profile_data())if(ctseo_badge_status($profile['row']['id']))$html=preg_replace_callback('~(<h1\b[^>]*>)(.*?)(</h1>)~s',fn($m)=>$m[1].$m[2].(str_contains($m[2],'ctseo-blue-badge')?'':$badge).$m[3],$html,1);
 $html=preg_replace_callback('~<article\b[^>]*class="[^"]*\bsp-artist-card\b[^"]*"[^>]*>.*?</article>~s',function($m)use($badge){if(str_contains($m[0],'ctseo-blue-badge')||!preg_match('~href="([^"]+)"~',$m[0],$a))return $m[0];$id=ctseo_badge_link_id($a[1]);return $id&&ctseo_badge_status($id)?preg_replace('~</h3>~',$badge.'</h3>',$m[0],1):$m[0];},$html);
 $html=preg_replace_callback('~<a\b[^>]*class="ap-salon\b[^"]*"[^>]*href="([^"]+)"[^>]*>.*?</a>~s',function($m)use($badge){if(str_contains($m[0],'ctseo-blue-badge'))return $m[0];$id=ctseo_badge_link_id($m[1],true);return $id&&ctseo_badge_status($id)?preg_replace('~</strong>~',$badge.'</strong>',$m[0],1):$m[0];},$html);
 return $html;
}
add_action('template_redirect',function(){if(!is_admin()&&!is_feed())ob_start('ctseo_badge_html');},-6);
add_action('wp_enqueue_scripts',function(){wp_enqueue_style('ctseo-badges',plugins_url('badges.css',__FILE__),[],'1.8.0');},2004);
