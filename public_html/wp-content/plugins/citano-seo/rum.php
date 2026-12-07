<?php
defined('ABSPATH')||exit;
// Only daily histogram counters. No visit rows, URLs, identifiers or request headers.
function ctseo_rum_bins($metric){return ['LCP'=>[1000,1500,2000,2500,3000,4000,6000,10000,60000],'INP'=>[100,150,200,300,500,800,1500,5000,60000],'CLS'=>[0,.05,.1,.15,.25,.5,1,10]][$metric]??[];}
function ctseo_rum_validate($v){
 if(!is_array($v)||array_diff(array_keys($v),['page','device','metrics','test'])||!in_array($v['page']??'', ['home','directory','salon','stylist','city','service','guide'],true)||!in_array($v['device']??'',['mobile','desktop'],true)||!is_array($v['metrics']??null)||count($v['metrics'])<1||count($v['metrics'])>3)return false;
 if(isset($v['test'])&&$v['test']!==true)return false;
 $out=[];foreach($v['metrics'] as $name=>$value){$bins=ctseo_rum_bins($name);if(!$bins||!is_numeric($value)||is_string($value)||!is_finite((float)$value)||$value<0||$value>end($bins))return false;foreach($bins as $i=>$upper)if($value<=$upper){$out[$name]=$i;break;}}
 return $out;
}
function ctseo_rum_table(){global $wpdb;return $wpdb->prefix.'ctseo_rum';}
function ctseo_rum_install(){
 if(get_option('ctseo_rum_schema')==='1')return;
 global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';$table=ctseo_rum_table();$charset=$wpdb->get_charset_collate();
 dbDelta("CREATE TABLE $table (day date NOT NULL, page varchar(12) NOT NULL, device varchar(8) NOT NULL, metric varchar(3) NOT NULL, bucket tinyint unsigned NOT NULL, samples bigint unsigned NOT NULL DEFAULT 0, PRIMARY KEY  (day,page,device,metric,bucket)) $charset;");
 if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))===$table)update_option('ctseo_rum_schema','1',false);
}
add_action('init',function(){ctseo_rum_install();if(!wp_next_scheduled('ctseo_rum_cleanup'))wp_schedule_event(time()+3600,'daily','ctseo_rum_cleanup');});
add_action('ctseo_rum_cleanup',function(){global $wpdb;$wpdb->query($wpdb->prepare('DELETE FROM '.ctseo_rum_table().' WHERE day < %s',gmdate('Y-m-d',time()-35*DAY_IN_SECONDS)));});
function ctseo_rum_origin($origin){return $origin===rtrim(home_url('/'),'/');}
add_action('rest_api_init',function(){
 register_rest_route('citano/v1','/vitals',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($request){
  if(!ctseo_rum_origin($request->get_header('origin')))return new WP_Error('origin','Forbidden',['status'=>403]);
  if(strlen($request->get_body())>512)return new WP_Error('size','Too large',['status'=>413]);
  $v=json_decode($request->get_body(),true);$metrics=ctseo_rum_validate($v);if($metrics===false)return new WP_Error('payload','Invalid payload',['status'=>400]);
  // Tests exercise production SQL in an isolated, excluded cohort.
  if(!empty($v['test']))$v['page']='test';
  global $wpdb;$table=ctseo_rum_table();$day=gmdate('Y-m-d');
  // Fixed cardinality and global daily cap: no IP-based rate limiter or identifier.
  $total=(int)$wpdb->get_var($wpdb->prepare("SELECT SUM(samples) FROM $table WHERE day=%s",$day));if($total>=300000)return new WP_Error('capacity','Daily capacity reached',['status'=>429]);
  foreach($metrics as $name=>$bucket){$ok=$wpdb->query($wpdb->prepare("INSERT INTO $table (day,page,device,metric,bucket,samples) VALUES (%s,%s,%s,%s,%d,1) ON DUPLICATE KEY UPDATE samples=LEAST(samples+1,300000)",$day,$v['page'],$v['device'],$name,$bucket));if($ok===false)return new WP_Error('storage','Unavailable',['status'=>503]);}
  $r=new WP_REST_Response(null,204);$r->header('Cache-Control','no-store');return $r;
 }]);
 register_rest_route('citano/v1','/vitals-report',['methods'=>'GET','permission_callback'=>function(){return current_user_can('manage_options');},'callback'=>function(){return ctseo_rum_report();}]);
});
function ctseo_rum_report(){
 global $wpdb;$since=gmdate('Y-m-d',time()-27*DAY_IN_SECONDS);$rows=$wpdb->get_results($wpdb->prepare('SELECT page,device,metric,bucket,SUM(samples) AS n FROM '.ctseo_rum_table()." WHERE day >= %s AND page <> 'test' GROUP BY page,device,metric,bucket ORDER BY page,device,metric,bucket",$since),ARRAY_A);$groups=[];
 foreach($rows as $r){$k=$r['page'].'/'.$r['device'].'/'.$r['metric'];$groups[$k]['samples']=($groups[$k]['samples']??0)+(int)$r['n'];$groups[$k]['buckets'][(int)$r['bucket']]=(int)$r['n'];}
 foreach($groups as $k=>&$g){$parts=explode('/',$k);$bins=ctseo_rum_bins($parts[2]);$target=ceil(.75*$g['samples']);$count=0;foreach($g['buckets'] as $i=>$n){$count+=$n;if($count>=$target){$g['p75_upper']=$bins[$i];break;}}$g['status']=$g['samples']<100?'insufficient-sample':'estimate';}unset($g);
 return ['window_days'=>28,'since_utc'=>$since,'retention_days'=>35,'note'=>'Approximate p75 histogram upper bounds; samples are metric reports, not unique people. Not Google CrUX. No URL-level data.','groups'=>$groups];
}
add_action('admin_menu',function(){add_management_page('تجربه واقعی کاربران','تجربه واقعی کاربران','manage_options','citano-vitals',function(){
 if(!current_user_can('manage_options'))return;
 echo '<div class="wrap"><h1>تجربه واقعی کاربران سیتانو</h1><p>۲۸ روز اخیر، زمان UTC؛ نگهداری ۳۵ روز. فقط شمارنده‌های تجمیعی نوع صفحه و موبایل/دسکتاپ ذخیره می‌شوند. نام، نشانی صفحه، IP، شناسه و اطلاعات رزرو در این سامانه ثبت نمی‌شود. لاگ‌های معمول میزبان مستقل از این سامانه‌اند.</p><p>صدک ۷۵ به‌صورت سقف بازه تخمین زده می‌شود. کمتر از ۱۰۰ نمونه برای نتیجه‌گیری کافی نیست. تعداد نمونه، تعداد اشخاص یکتا نیست و این گزارش جای CrUX گوگل را نمی‌گیرد. آزمایش‌های کنترل‌شده از گزارش حذف‌اند.</p><table class="widefat striped"><tr><th>نوع صفحه / دستگاه / سنجه</th><th>نمونه</th><th>سقف تقریبی p75</th><th>وضعیت</th></tr>';
 foreach(ctseo_rum_report()['groups'] as $key=>$g)echo '<tr><td>'.esc_html($key).'</td><td>'.(int)$g['samples'].'</td><td>'.esc_html($g['p75_upper']).'</td><td>'.esc_html($g['status']).'</td></tr>';
 echo '</table><p>LCP و INP: میلی‌ثانیه؛ CLS: بدون واحد. اگر جدول خالی است، هنوز بازدید واجد شرایط ثبت نشده است.</p><details><summary>خروجی تجمیعی JSON (قابل کپی)</summary><textarea readonly rows="16" style="width:100%;direction:ltr">'.esc_textarea(wp_json_encode(ctseo_rum_report(),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)).'</textarea></details></div>';
 });});
add_action('wp_footer',function(){
 if(is_user_logged_in()||is_preview()||is_404())return;
 $profile=ctseo_profile_data();$page=ctseo_home()?'home':(ctseo_directory()?'directory':($profile?($profile['kind']==='salon'?'salon':'stylist'):''));
 if(function_exists('ctseo_landing_current')&&($landing=ctseo_landing_current()))$page=$landing['type'];
 if(function_exists('ctseo_guide_current')&&ctseo_guide_current())$page='guide';if(!$page)return;
 wp_enqueue_script('ctseo-web-vitals',plugins_url('lib/web-vitals-6.2.3.js',__FILE__),[],'6.2.3',true);
 wp_enqueue_script('ctseo-rum',plugins_url('rum.js',__FILE__),['ctseo-web-vitals'],'1.5.0',true);
 wp_add_inline_script('ctseo-rum','window.ctseoRum='.wp_json_encode(['endpoint'=>rest_url('citano/v1/vitals'),'page'=>$page]).';','before');
},1);
