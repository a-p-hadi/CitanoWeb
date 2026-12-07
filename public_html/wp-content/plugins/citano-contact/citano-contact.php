<?php
/**
 * Plugin Name: Citano Contact
 * Description: فرم تماس سیتانو و صندوق پیام خصوصی در پیشخوان؛ بدون وابستگی به ارسال ایمیل.
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 */
defined('ABSPATH') || exit;
final class Citano_Contact_Inbox {
 const TYPE='citano_message';
 private static $feedback=[];
 public static function boot() {
  add_action('init',[self::class,'register']);
  add_shortcode('citano_contact_form',[self::class,'form']);
  add_action('template_redirect',[self::class,'prepare']);
  add_action('admin_post_citano_contact_submit',[self::class,'handle']);
  add_action('admin_post_nopriv_citano_contact_submit',[self::class,'handle']);
  add_action('wp_enqueue_scripts',function(){if(self::is_contact())wp_enqueue_style('citano-contact',plugins_url('contact.css',__FILE__),[],'1.0.0');});
  add_action('add_meta_boxes',function(){add_meta_box('citano-contact-details','جزئیات پیام تماس',[self::class,'details'],self::TYPE,'normal','high');});
  add_filter('manage_'.self::TYPE.'_posts_columns',function($columns){return ['cb'=>$columns['cb'],'title'=>'موضوع','citano_name'=>'نام','citano_phone'=>'موبایل','date'=>'تاریخ ثبت'];});
  add_action('manage_'.self::TYPE.'_posts_custom_column',function($column,$id){if($column==='citano_name')echo esc_html(get_post_meta($id,'_citano_contact_name',true) ?: '—');if($column==='citano_phone')echo '<span dir="ltr">'.esc_html(get_post_meta($id,'_citano_contact_phone',true)).'</span>';},10,2);
 }
 public static function register() {
  $caps=[];foreach(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','delete_posts','publish_posts','read_private_posts','edit_private_posts','edit_published_posts','delete_private_posts','delete_published_posts','delete_others_posts'] as $key)$caps[$key]='manage_options';
  $caps['create_posts']='do_not_allow';
  register_post_type(self::TYPE,['labels'=>['name'=>'پیام‌های تماس','singular_name'=>'پیام تماس','edit_item'=>'مشاهده پیام تماس','all_items'=>'همه پیام‌ها','not_found'=>'پیامی ثبت نشده است.'],'public'=>false,'publicly_queryable'=>false,'exclude_from_search'=>true,'show_ui'=>true,'show_in_menu'=>true,'show_in_rest'=>false,'has_archive'=>false,'rewrite'=>false,'query_var'=>false,'menu_icon'=>'dashicons-email-alt','supports'=>['title'],'capabilities'=>$caps,'map_meta_cap'=>false,'can_export'=>true]);
 }
 public static function topics() {return ['general'=>'پرسش عمومی','salon'=>'ثبت‌نام و همکاری آرایشگاه','medical'=>'پزشکان و مراکز درمانی','cooperation'=>'پیشنهاد همکاری','support'=>'پشتیبانی','other'=>'سایر موارد'];}
 public static function is_contact() {
  $post=get_queried_object();return is_page('contact') || ($post instanceof WP_Post && has_shortcode($post->post_content,'citano_contact_form'));
 }
 public static function url() {
  $id=(int)get_option('citano_contact_page_setup_v1');$page=$id?get_post($id):get_page_by_path('contact',OBJECT,'page');
  return $page && $page->post_status==='publish'?get_permalink($page->ID):home_url('/contact/');
 }
 public static function prepare() {
  if(!self::is_contact())return;
  if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();
  $token=isset($_COOKIE['citano_contact_feedback']) && is_string($_COOKIE['citano_contact_feedback'])?$_COOKIE['citano_contact_feedback']:'';
  if(preg_match('/^[A-Za-z0-9]{32}$/',$token)){
   $state=get_transient('citano_contact_feedback_'.$token);if(is_array($state))self::$feedback=$state;
   delete_transient('citano_contact_feedback_'.$token);
   setcookie('citano_contact_feedback','',['expires'=>time()-3600,'path'=>'/','secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax']);
  }
 }
 private static function value($input,$key) {return isset($input[$key]) && is_string($input[$key])?wp_unslash($input[$key]):'';}
 private static function length($value) {return function_exists('mb_strlen')?mb_strlen($value):(preg_match_all('/./us',$value,$matches)?:0);}
 private static function truncate($value,$length) {return function_exists('mb_substr')?mb_substr($value,0,$length):implode('',array_slice(preg_split('//u',$value,-1,PREG_SPLIT_NO_EMPTY)?:[],0,$length));}
 public static function phone($value) {
  $value=strtr($value,['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
  $value=preg_replace('/[\s\-()]+/u','',trim($value));
  if(str_starts_with($value,'+98'))$value='0'.substr($value,3);elseif(str_starts_with($value,'0098'))$value='0'.substr($value,4);elseif(str_starts_with($value,'98'))$value='0'.substr($value,2);
  return $value;
 }
 public static function validate($input) {
  $name=sanitize_text_field(self::value($input,'citano_name'));$email=trim(self::value($input,'citano_email'));
  $data=['name'=>$name,'phone'=>self::phone(self::value($input,'citano_phone')),'email'=>sanitize_email($email),'topic'=>sanitize_key(self::value($input,'citano_topic')),'message'=>sanitize_textarea_field(self::value($input,'citano_message'))];$errors=[];
  if(self::length($name)>100)$errors['name']='نام باید حداکثر ۱۰۰ نویسه باشد.';
  if(!preg_match('/^09[0-9]{9}$/D',$data['phone']))$errors['phone']='شماره موبایل معتبر وارد کنید؛ مانند ۰۹۱۲۱۲۳۴۵۶۷.';
  if($email!=='' && (strlen($email)>254 || !is_email($email)))$errors['email']='آدرس ایمیل معتبر وارد کنید یا این فیلد را خالی بگذارید.';
  if(!array_key_exists($data['topic'],self::topics()))$errors['topic']='موضوع پیام را انتخاب کنید.';
  $length=self::length($data['message']);if($length<3 || $length>4000)$errors['message']='متن پیام باید بین ۳ تا ۴۰۰۰ نویسه باشد.';
  if(!empty($errors['email']))$data['email']=self::truncate($email,254);
  return ['data'=>$data,'errors'=>$errors];
 }
 public static function save($data,$submission,$remote_address) {
  if(!preg_match('/^[a-f0-9-]{36}$/iD',$submission))return new WP_Error('submission','فرم را تازه کنید و دوباره تلاش کنید.');
  $request_key='citano_contact_done_'.substr(wp_hash($submission),0,40);
  $previous=(int)get_transient($request_key);if($previous && get_post_type($previous)===self::TYPE)return $previous;
  $rate_key='citano_contact_rate_'.substr(wp_hash($remote_address),0,40);
  $attempts=(int)get_transient($rate_key);if($attempts>=3)return new WP_Error('rate','لطفاً چند دقیقه صبر کنید و دوباره پیام بفرستید.');
  $topics=self::topics();
  $id=wp_insert_post(['post_type'=>self::TYPE,'post_status'=>'private','post_title'=>$topics[$data['topic']],'post_content'=>wp_slash($data['message']),'post_author'=>0],true);
  if(is_wp_error($id) || !$id)return new WP_Error('storage','پیام ثبت نشد. لطفاً دوباره تلاش کنید.');
  foreach(['name','phone','email','topic'] as $key)update_post_meta($id,'_citano_contact_'.$key,wp_slash($data[$key]));
  set_transient($rate_key,$attempts+1,5*MINUTE_IN_SECONDS);set_transient($request_key,(int)$id,15*MINUTE_IN_SECONDS);
  return (int)$id;
 }
 private static function respond($state) {
  $token=wp_generate_password(32,false,false);set_transient('citano_contact_feedback_'.$token,$state,10*MINUTE_IN_SECONDS);
  setcookie('citano_contact_feedback',$token,['expires'=>time()+600,'path'=>'/','secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax']);
  nocache_headers();wp_safe_redirect(self::url().'#contact-form',303);exit;
 }
 public static function handle() {
  if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){status_header(405);exit;}
  $origin=$_SERVER['HTTP_ORIGIN']??'';
  if($origin && strtolower((string)wp_parse_url($origin,PHP_URL_HOST))!==strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST)))self::respond(['errors'=>['form'=>'ارسال فرم از این نشانی مجاز نیست.']]);
  $nonce=self::value($_POST,'citano_contact_nonce');
  if(!wp_verify_nonce($nonce,'citano_contact_submit'))self::respond(['errors'=>['form'=>'فرم منقضی شده است. لطفاً دوباره تلاش کنید.']]);
  if(trim(self::value($_POST,'citano_website'))!=='')self::respond(['errors'=>['form'=>'ارسال پیام ممکن نشد. لطفاً دوباره تلاش کنید.']]);
  $result=self::validate($_POST);if($result['errors'])self::respond($result);
  $saved=self::save($result['data'],self::value($_POST,'citano_submission'),(string)($_SERVER['REMOTE_ADDR']??'unknown'));
  if(is_wp_error($saved))self::respond(['data'=>$result['data'],'errors'=>['form'=>$saved->get_error_message()]]);
  self::respond(['success'=>true]);
 }
 public static function form() {
  $state=self::$feedback;$data=$state['data']??[];$errors=$state['errors']??[];ob_start();
  if(!empty($state['success']))echo '<div class="ct-feedback ct-success" role="status" tabindex="-1">پیام شما با موفقیت ثبت شد. از ارتباط شما با سیتانو سپاسگزاریم.</div>';
  if($errors){echo '<div class="ct-feedback ct-errors" role="alert" tabindex="-1"><strong>لطفاً این موارد را بررسی کنید:</strong><ul>';foreach($errors as $error)echo '<li>'.esc_html($error).'</li>';echo '</ul></div>';}
  ?><form id="contact-form" class="citano-contact-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
  <input type="hidden" name="action" value="citano_contact_submit"><input type="hidden" name="citano_submission" value="<?php echo esc_attr(wp_generate_uuid4()); ?>"><?php echo wp_nonce_field('citano_contact_submit','citano_contact_nonce',true,false); ?>
  <div class="ct-honeypot" aria-hidden="true"><label for="citano-website">این قسمت را خالی بگذارید</label><input id="citano-website" name="citano_website" type="text" tabindex="-1" autocomplete="off"></div>
  <div class="ct-form-grid">
   <div class="ct-field"><label for="citano-name">نام و نام خانوادگی <small>(اختیاری)</small></label><input id="citano-name" name="citano_name" autocomplete="name" maxlength="100" placeholder="مثلاً علی رضایی" value="<?php echo esc_attr($data['name']??''); ?>"></div>
   <div class="ct-field"><label for="citano-phone">شماره موبایل <span class="ct-required" aria-hidden="true">*</span></label><input id="citano-phone" name="citano_phone" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" maxlength="20" required placeholder="۰۹۱۲۱۲۳۴۵۶۷" value="<?php echo esc_attr($data['phone']??''); ?>" <?php if(isset($errors['phone']))echo 'aria-invalid="true"'; ?>></div>
   <div class="ct-field"><label for="citano-email">ایمیل <small>(اختیاری)</small></label><input id="citano-email" name="citano_email" type="email" autocomplete="email" dir="ltr" maxlength="254" placeholder="name@example.com" value="<?php echo esc_attr($data['email']??''); ?>" <?php if(isset($errors['email']))echo 'aria-invalid="true"'; ?>></div>
   <div class="ct-field"><label for="citano-topic">موضوع پیام <span class="ct-required" aria-hidden="true">*</span></label><select id="citano-topic" name="citano_topic" required <?php if(isset($errors['topic']))echo 'aria-invalid="true"'; ?>><option value="">انتخاب کنید</option><?php foreach(self::topics() as $value=>$title){?><option value="<?php echo esc_attr($value); ?>" <?php selected($data['topic']??'',$value); ?>><?php echo esc_html($title); ?></option><?php } ?></select></div>
   <div class="ct-field ct-field-message"><label for="citano-message">متن پیام <span class="ct-required" aria-hidden="true">*</span></label><textarea id="citano-message" name="citano_message" rows="5" minlength="3" maxlength="4000" required placeholder="پیام خود را اینجا بنویسید ..." <?php if(isset($errors['message']))echo 'aria-invalid="true"'; ?>><?php echo esc_textarea($data['message']??''); ?></textarea></div>
   <div class="ct-form-actions"><button type="submit">ارسال پیام</button><p><span class="ct-required" aria-hidden="true">*</span> تکمیل فیلدهای ستاره‌دار الزامی است.</p></div>
  </div></form><?php
  return preg_replace('/>\s+</','><',ob_get_clean());
 }
 public static function details($post) {
  if(!current_user_can('manage_options'))return;
  $labels=['name'=>'نام','phone'=>'موبایل','email'=>'ایمیل'];echo '<table class="widefat striped"><tbody>';
  foreach($labels as $key=>$label)echo '<tr><th>'.esc_html($label).'</th><td dir="auto">'.esc_html(get_post_meta($post->ID,'_citano_contact_'.$key,true) ?: '—').'</td></tr>';
  echo '</tbody></table><h3>متن پیام</h3><div style="white-space:pre-wrap;line-height:2">'.esc_html($post->post_content).'</div>';
 }
}
Citano_Contact_Inbox::boot();
