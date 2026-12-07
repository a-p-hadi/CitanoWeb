<?php
defined('ABSPATH')||exit;
function citano_sp_rows($id,$section){return citano_recovered_salon_rows($id, $section);}
function citano_sp_url($args=[]){return add_query_arg($args,$GLOBALS['citano_address_context']['canonical']??home_url('/'));}
function citano_sp_groups($services){
 if(count($services)<=10)return ['خدمات'=>['icon'=>'scissors','items'=>$services]];
 $defs=citano_artist_catalog('/service-definitions/',true);$cats=citano_artist_catalog('/service-categories/',true);
 if(is_wp_error($defs)||is_wp_error($cats))return new WP_Error('categories_unavailable','دسته‌بندی دریافت نشد.');
 $rows=[];foreach($services as $s){$s['service_id']=$s['id'];$rows[]=$s;}return citano_artist_group_rows($rows,$services,$defs,$cats);
}
function citano_sp_time($m){return strtr(sprintf('%02d:%02d',intdiv((int)$m,60),(int)$m%60),array_combine(range(0,9),['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹']));}
function citano_sp_tab_rows($id,$tab,$salon){
 $section=['artists'=>'stylists','reviews'=>'reviews','certificates'=>'certificates'][$tab];
 $args=$tab==='artists'?['country'=>$salon['country'],'province'=>$salon['province'],'city'=>$salon['city']]:($tab==='reviews'?['include_unrated'=>'true']:[]);
 $rows=[];for($offset=0;$offset<2000;$offset+=100){$page=citano_recovered_salon_list('/salons/'.$id.'/'.$section.'/',array_merge($args,['limit'=>100,'offset'=>$offset]));if(is_wp_error($page))return $page;$rows=array_merge($rows,$page['results']);if(count($rows)>=(int)$page['count'])return $rows;if(!$page['results'])break;}
 return new WP_Error('salon_incomplete','اطلاعات کامل دریافت نشد. لطفاً دوباره تلاش کنید.');
}
function citano_sp_avatar(){return '<svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="49" fill="#c5f3f5"/><circle cx="50" cy="34" r="18" fill="#5bc7d1"/><path d="M17 91V79a33 33 0 0 1 66 0v12" fill="#5bc7d1"/></svg>';}
function citano_sp_stars($rating){$rating=max(0,min(5,(int)$rating));return '<span class="sp-stars" aria-label="'.esc_attr(citano_sd_number($rating).' از ۵').'">'.str_repeat('★',$rating).'<span>'.str_repeat('★',5-$rating).'</span></span>';}
function citano_sp_ago($stamp){$elapsed=max(0,time()-$stamp);foreach([[31536000,'سال'],[2592000,'ماه'],[604800,'هفته'],[86400,'روز'],[3600,'ساعت'],[60,'دقیقه']] as [$seconds,$unit])if($elapsed>=$seconds)return citano_sd_number((int)floor($elapsed/$seconds)).' '.$unit.' پیش';return 'لحظاتی پیش';}
function citano_sp_icon($name){
 $p=['chair'=>'<path d="M8 3h8v8H8zM6 12h12v5H6zm6 5v5m-5 0 5-2 5 2M3 11v5h3m15-5v5h-3"/>','phone'=>'<path d="m5 3 4 5-2 3a17 17 0 0 0 6 6l3-2 5 4-3 3C9 22 2 15 2 6Z"/>','wifi'=>'<path d="M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0m-11 4a6 6 0 0 1 8 0"/><circle cx="12" cy="21" r="1"/>','parking'=>'<path d="m3 10 2-6h14l2 6v10h-4v-3H7v3H3Zm0 0h18M6 13h2m8 0h2"/>','waiting-area'=>'<path d="M5 11V5h14v6M2 10h4v7h12v-7h4v10H2Zm3 10v2m14-2v2"/>','air-conditioning'=>'<path d="M2 8h13a3 3 0 1 0-3-3M2 12h18a3 3 0 1 1-3 3M2 16h6a3 3 0 1 1-3 3"/>'];
 $p += [
  'card-payment'=>'<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20m-6 5h3"/>',
  'refreshments'=>'<path d="M4 9h13v5a6.5 6.5 0 0 1-13 0Zm13 1h2a2.5 2.5 0 0 1 0 5h-2M3 21h17M7 6c-2-2 2-2 0-4m5 4c-2-2 2-2 0-4"/>',
  'accessible-entrance'=>'<circle cx="10" cy="4" r="2"/><path d="M10 6v8h7l4 6m-11-9h6m-9 1a5 5 0 1 0 8 6"/>',
  'washroom'=>'<circle cx="6" cy="4" r="2"/><circle cx="18" cy="4" r="2"/><path d="M12 2v20M3 15v-4a3 3 0 0 1 6 0v4H8l-1 7H5l-1-7Zm12 1 1-6a2 2 0 0 1 4 0l1 6h-2l-.5 6h-1l-.5-6Z"/>',
  'grid'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
 ];
 return isset($p[$name])?'<svg class="sd-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p[$name].'</svg>':citano_artist_icon($name);
}
