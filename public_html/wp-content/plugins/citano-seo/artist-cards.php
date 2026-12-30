<?php
defined('ABSPATH')||exit;
function ctseo_artist_card_workplace($row){
 static $cache=[];
 $id=$row['id']??'';
 if(isset($cache[$id]))return $cache[$id];
 $empty=['image'=>'','name'=>'','id'=>''];
 if(!preg_match('/^[a-f0-9-]{36}$/D',$id)||empty($row['country'])||empty($row['city']))return $empty;
 $data=citano_artist_list('/stylists/'.$id.'/salons/',['country'=>$row['country'],'city'=>$row['city']]);
 if(is_wp_error($data))return $cache[$id]=$empty;
 $workplaces=$data['results'];
 usort($workplaces,fn($a,$b)=>strcmp((string)($a['id']??''),(string)($b['id']??'')));
 $fallback=$empty;
 foreach($workplaces as $workplace){
  if(($workplace['status']??'active')!=='active'||(!empty($workplace['is_demo'])&&empty($row['is_demo'])))continue;
  if(!preg_match('/^[a-f0-9-]{36}$/D',$workplace['id']??''))continue;
  $candidate=['image'=>'','name'=>sanitize_text_field($workplace['name']??''),'id'=>$workplace['id']];
  if(!$fallback['id'])$fallback=$candidate;
  $photos=$workplace['cover_images']??[];
  usort($photos,fn($a,$b)=>(int)($a['sort_order']??0)<=>(int)($b['sort_order']??0));
  $paths=array_merge(array_column($photos,'image_url'),[$workplace['card_image_url']??'',$workplace['cover_url']??'',$workplace['photo_url']??'']);
  foreach($paths as $path){
   // Accept only a public photo belonging to this linked workplace.
   $public=ctseo_public_image_path($path);
   if(!$public||!str_starts_with($public,'/api/v1/salons/'.$workplace['id'].'/'))continue;
   $candidate['image']=citano_api_image($public);return $cache[$id]=$candidate;
  }
 }
 return $cache[$id]=$fallback;
}
function ctseo_directory_card($person,$sample=false){
 if($person['kind']==='salon'&&empty($person['image']))$person['image']='https://api.citano.ir/static/citano-defaults/salon-v2.webp';
 if(!empty($person['secondary'])&&$person['kind']==='salon'){
  $url=ctseo_directory_url($GLOBALS['ctseo_directory_urls'][$person['id']]??'')
       ?:add_query_arg('citano_salon',$person['id'],home_url('/barber/')); ?>
  <article class="sd-card sd-directory-listing">
   <div class="sd-card-media"><img src="<?php echo esc_url($person['image']); ?>" alt="" loading="lazy"></div>
   <div class="sd-card-content">
    <h2><a title="<?php echo esc_attr($person['title']); ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($person['title']); ?></a></h2>
    <div class="sd-card-details"><p class="sd-location"><?php echo citano_sd_icon('pin'),esc_html(implode('، ',array_filter([$person['city'],$person['area']]))); ?></p></div>

    <p class="sd-slot">رزرو آنلاین فعال نیست</p>
    <a class="sd-card-action" href="<?php echo esc_url($url); ?>">مشاهده آرایشگاه</a>
   </div>
  </article>
 <?php return; }
 if(($person['kind']??'')!=='artist'){citano_sd_card($person,$sample);return;}
 $row=$GLOBALS['ctseo_artist_card_rows'][$person['id']]??[];
 $workplace=!empty($person['secondary'])?['name'=>'','image'=>'','id'=>'']:ctseo_artist_card_workplace($row);
 $portrait=function_exists('citano_pp_portrait')?citano_pp_portrait($row):citano_api_image($row['photo_url']??'');
 $url=ctseo_directory_url($row['public_url']??'')?:citano_artist_url($person['id']);
 $booking_blocked=empty($person['secondary'])&&function_exists('citano_pp_booking_blocked')&&citano_pp_booking_blocked($row,false);
 ?>
 <article class="sd-card ctdir-artist-card"><div class="sd-card-media ctdir-artist-banner">
 <?php if($workplace['image']){?><img class="ctdir-workplace-photo" src="<?php echo esc_url($workplace['image']); ?>" alt="<?php echo esc_attr('فضای '.$workplace['name'].'؛ محل فعالیت '.$person['title']); ?>" loading="lazy"><?php }else{?><div class="ctdir-workplace-placeholder" aria-hidden="true"></div><?php }?>
 <div class="ctdir-artist-avatar"><?php if($portrait){?><img class="ctdir-artist-portrait" src="<?php echo esc_url($portrait); ?>" alt="<?php echo esc_attr('عکس '.$person['title']); ?>" width="160" height="160" loading="lazy"><?php }else{?><svg role="img" aria-label="عکس پروفایل ثبت نشده" viewBox="0 0 64 64"><circle cx="32" cy="23" r="12"/><path d="M10 58c0-15 9-23 22-23s22 8 22 23"/></svg><?php }?></div>
 <button type="button" class="sd-favorite" data-salon-id="<?php echo esc_attr($person['id']); ?>" aria-label="<?php echo esc_attr('ذخیره در علاقه‌مندی‌ها: '.$person['title']); ?>" aria-pressed="false"><?php echo citano_sd_icon('heart'); ?></button>
 </div><div class="sd-card-content"><h2><a title="<?php echo esc_attr($person['title']); ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($person['title']); ?></a></h2>
 <?php if(!empty($person['is_demo'])){?><small class="sd-server-demo">نمونهٔ ثبت‌شده در سرور</small><?php }?>
 <div class="sd-card-details"><p class="sd-location"><?php echo citano_sd_icon('pin');echo esc_html(implode('، ',array_filter([$person['city'],$person['area']]))); ?></p></div>
 <?php if($workplace['name']){?><p class="ctdir-artist-workplace"><?php echo esc_html($workplace['name']); ?></p><?php }?>
 <?php if($booking_blocked){?><button type="button" class="sd-card-action ctdir-booking-disabled" disabled>رزرو نوبت</button><?php }else{?><a class="sd-card-action" href="<?php echo esc_url($url); ?>">مشاهده هنرمند</a><?php }?>
 </div></article>
 <?php
}

add_action('template_redirect',static function(){
 if(!ctseo_directory()||citano_sd_request('salon_kind')!=='artist')return;
 nocache_headers();
 header('Cache-Control: private, no-store',true);
});

// Keep the cover at panel size when the shared layout adds its avatar class.
add_action('wp_enqueue_scripts',static function(){
 if(!ctseo_directory()||citano_sd_request('salon_kind')!=='artist')return;
 wp_register_style('ctseo-artist-cover',false,[],null);
 wp_enqueue_style('ctseo-artist-cover');
 wp_add_inline_style('ctseo-artist-cover','.ctdir-artist-card .ctdir-booking-disabled{width:100%;font:inherit;opacity:.55;cursor:not-allowed}');
 wp_add_inline_style('ctseo-artist-cover','body.citano-directory-design .ctdir-artist-card img.ctdir-workplace-photo.ctdir-artist-avatar{position:static;inset:auto;width:100%;height:100%;aspect-ratio:auto;border:0;border-radius:0;box-shadow:none;z-index:auto}');
},2210);
