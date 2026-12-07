<?php
/**
 * Plugin Name: Citano Salons | آرایشگاه‌های سیتانو
 * Description: مدیریت و نمایش صفحات اختصاصی آرایشگاه‌ها؛ فهرست قابل جست‌وجو، شهر و خدمات. نسخه دستی، بدون اتصال به سرور اپلیکیشن.
 * Version: 1.2.0
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * Author: Citano
 * License: GPL-2.0-or-later
 * Text Domain: citano-salons
 */
defined('ABSPATH') || exit;
function citano_salons_register() {
 register_post_type('citano_salon',array(
  'labels'=>array('name'=>'آرایشگاه‌ها','singular_name'=>'آرایشگاه','add_new'=>'افزودن آرایشگاه','add_new_item'=>'افزودن آرایشگاه','edit_item'=>'ویرایش آرایشگاه','new_item'=>'آرایشگاه جدید','view_item'=>'مشاهده آرایشگاه','search_items'=>'جست‌وجوی آرایشگاه‌ها','not_found'=>'آرایشگاهی پیدا نشد','all_items'=>'همه آرایشگاه‌ها'),
  'public'=>true,'show_in_rest'=>true,'has_archive'=>'salons','rewrite'=>array('slug'=>'salons','with_front'=>false),
  'menu_icon'=>'dashicons-store','supports'=>array('title','editor','thumbnail','excerpt','revisions'),
  'taxonomies'=>array('citano_city','citano_service'),'delete_with_user'=>false,
  'description'=>'اطلاعات عمومی آرایشگاه‌های عضو سیتانو'
 ));
 register_taxonomy('citano_city','citano_salon',array('label'=>'شهرها','labels'=>array('name'=>'شهرها','singular_name'=>'شهر','add_new_item'=>'افزودن شهر'),'public'=>false,'show_ui'=>true,'show_admin_column'=>true,'show_in_rest'=>true,'hierarchical'=>true,'rewrite'=>false));
 register_taxonomy('citano_service','citano_salon',array('label'=>'خدمات','labels'=>array('name'=>'خدمات','singular_name'=>'خدمت','add_new_item'=>'افزودن خدمت'),'public'=>false,'show_ui'=>true,'show_admin_column'=>true,'show_in_rest'=>true,'hierarchical'=>true,'rewrite'=>false));
}
add_action('init','citano_salons_register');
register_activation_hook(__FILE__,'citano_salons_activate');
function citano_salons_activate() { citano_salons_register(); flush_rewrite_rules(); }
register_deactivation_hook(__FILE__,'citano_salons_deactivate');
function citano_salons_deactivate() { unregister_post_type('citano_salon'); unregister_taxonomy('citano_city'); unregister_taxonomy('citano_service'); flush_rewrite_rules(); }
function citano_salons_fields() {
 return array('neighborhood'=>'محله','address'=>'نشانی عمومی سالن','phone'=>'تلفن عمومی سالن','hours'=>'ساعات فعالیت (متن آزاد)','map_url'=>'لینک نقشه (HTTPS)','booking_url'=>'لینک رزرو واقعی (HTTPS، اختیاری)');
}
add_action('add_meta_boxes_citano_salon',function(){add_meta_box('citano_details','اطلاعات عمومی آرایشگاه','citano_salons_metabox','citano_salon','normal','high');});
function citano_salons_metabox($post) {
 wp_nonce_field('citano_save_salon','citano_salon_nonce');
 echo '<p>این اطلاعات در صفحه عمومی نمایش داده می‌شوند. برای تصاویر بیشتر، در متن معرفی از بلوک «گالری» استفاده کنید. برای حذف موقت صفحه از سایت، وضعیت آن را به «پیش‌نویس» تغییر دهید.</p>';
 foreach(citano_salons_fields() as $key=>$label) {
  $type=str_ends_with($key,'_url')?'url':($key==='phone'?'tel':'text');
  echo '<p><label for="citano_'.esc_attr($key).'"><strong>'.esc_html($label).'</strong></label><br><input class="widefat" id="citano_'.esc_attr($key).'" name="citano['.esc_attr($key).']" type="'.esc_attr($type).'" value="'.esc_attr(get_post_meta($post->ID,'_citano_'.$key,true)).'" '.($type!=='text'?'dir="ltr"':'').'></p>';
 }
 echo '<p>شهر و خدمات را از ستون کناری انتخاب کنید. تصویر شاخص، تصویر کارت آرایشگاه است. لینک رزرو را فقط وقتی وارد کنید که مسیر واقعی رزرو آماده و فعال باشد.</p>';
}
function citano_salons_https($value) {
 $url=esc_url_raw($value,array('https'));
 return (strtolower((string)wp_parse_url($url,PHP_URL_SCHEME))==='https' && wp_parse_url($url,PHP_URL_HOST))?$url:'';
}
function citano_salons_save($post_id) {
 if(defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
 if(wp_is_post_revision($post_id) || !current_user_can('edit_post',$post_id)) return;
 if(!isset($_POST['citano_salon_nonce']) || !is_string($_POST['citano_salon_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['citano_salon_nonce'])),'citano_save_salon')) return;
 if(!isset($_POST['citano']) || !is_array($_POST['citano'])) return;
 foreach(citano_salons_fields() as $key=>$label) {
  if(!array_key_exists($key,$_POST['citano']) || !is_string($_POST['citano'][$key])) continue;
  $raw=wp_unslash($_POST['citano'][$key]);
  $value=str_ends_with($key,'_url')?citano_salons_https($raw):sanitize_text_field($raw);
  if($value==='') delete_post_meta($post_id,'_citano_'.$key); else update_post_meta($post_id,'_citano_'.$key,$value);
 }
}
add_action('save_post_citano_salon','citano_salons_save');
function citano_salons_assets() { wp_enqueue_style('citano-salons',plugins_url('salons.css',__FILE__),array(),'1.2.0'); }
add_action('wp_enqueue_scripts','citano_salons_assets');
function citano_salons_request($key) { return isset($_GET[$key]) && is_string($_GET[$key])?sanitize_text_field(wp_unslash($_GET[$key])):''; }
function citano_salons_query_args($limit=12,$page=1) {
 $args=array('post_type'=>'citano_salon','post_status'=>'publish','posts_per_page'=>$limit,'paged'=>$page,'orderby'=>'title','order'=>'ASC','ignore_sticky_posts'=>true);
 $q=citano_salons_request('salon_q'); if($q!=='') $args['s']=$q;
 $tax=array('relation'=>'AND');
 foreach(array('salon_city'=>'citano_city','salon_service'=>'citano_service') as $key=>$taxonomy) {
  $term=absint(citano_salons_request($key));
  if($term) $tax[]=array('taxonomy'=>$taxonomy,'field'=>'term_id','terms'=>$term);
 }
 if(count($tax)>1) $args['tax_query']=$tax;
 return $args;
}
function citano_salons_search_form() {
 $action=get_post_type_archive_link('citano_salon'); ?>
 <form class="citano-search" method="get" action="<?php echo esc_url($action); ?>" role="search" aria-label="جست‌وجوی آرایشگاه‌ها">
 <?php if(!get_option('permalink_structure')) { ?><input type="hidden" name="post_type" value="citano_salon"><?php } ?>
 <label>شهر<select name="salon_city"><option value="">همه شهرها</option><?php $cities=get_terms(array('taxonomy'=>'citano_city','hide_empty'=>true)); if(!is_wp_error($cities)) foreach($cities as $city) { ?><option value="<?php echo esc_attr($city->term_id); ?>" <?php selected(absint(citano_salons_request('salon_city')),$city->term_id); ?>><?php echo esc_html($city->name); ?></option><?php } ?></select></label>
 <label>نام آرایشگاه یا توضیحات<input type="search" name="salon_q" placeholder="نام آرایشگاه را بنویسید" value="<?php echo esc_attr(citano_salons_request('salon_q')); ?>" maxlength="120"></label>
 <label>خدمت<select name="salon_service"><option value="">همه خدمات</option><?php $services=get_terms(array('taxonomy'=>'citano_service','hide_empty'=>true)); if(!is_wp_error($services)) foreach($services as $service) { ?><option value="<?php echo esc_attr($service->term_id); ?>" <?php selected(absint(citano_salons_request('salon_service')),$service->term_id); ?>><?php echo esc_html($service->name); ?></option><?php } ?></select></label>
 <button type="submit" class="citano-button">جست‌وجو <span aria-hidden="true">⌕</span></button></form>
 <?php
}
function citano_salons_card($id,$heading='h3') {
 $heading=$heading==='h2'?'h2':'h3';
 $terms=get_the_terms($id,'citano_city'); $city=(!is_wp_error($terms) && $terms)?implode('، ',wp_list_pluck($terms,'name')):'';
 $location=implode(' · ',array_filter(array($city,get_post_meta($id,'_citano_neighborhood',true)))); ?>
 <article class="citano-card"><a class="citano-card-image" href="<?php echo esc_url(get_permalink($id)); ?>" tabindex="-1" aria-hidden="true"><?php if(has_post_thumbnail($id)) { echo get_the_post_thumbnail($id,'medium_large',array('loading'=>'lazy','alt'=>'')); } else { ?><span class="citano-placeholder">سیتانو</span><?php } ?></a><div class="citano-card-body"><<?php echo $heading; ?>><a href="<?php echo esc_url(get_permalink($id)); ?>"><?php echo esc_html(get_the_title($id)); ?></a></<?php echo $heading; ?>><?php if($location) { ?><p class="citano-location"><span class="citano-location-icon" aria-hidden="true"></span><?php echo esc_html($location); ?></p><?php } ?><a class="citano-card-link" href="<?php echo esc_url(get_permalink($id)); ?>">مشاهده صفحه آرایشگاه <span aria-hidden="true">←</span><span class="screen-reader-text"> <?php echo esc_html(get_the_title($id)); ?></span></a></div></article>
 <?php
}
function citano_salons_shortcode($atts) {
 $atts=shortcode_atts(array('limit'=>6),$atts,'citano_salons');
 $query=new WP_Query(array('post_type'=>'citano_salon','post_status'=>'publish','posts_per_page'=>max(1,min(24,absint($atts['limit']))),'orderby'=>'date','order'=>'DESC','no_found_rows'=>true));
 ob_start(); if($query->have_posts()) { echo '<div class="citano-cards">'; foreach($query->posts as $p) citano_salons_card($p->ID); echo '</div>'; } else { echo '<div class="citano-empty">آرایشگاه‌ها به‌زودی به سیتانو می‌پیوندند. پس از انتشار اطلاعات، صفحه اختصاصی هر سالن اینجا نمایش داده می‌شود.</div>'; } return ob_get_clean();
}
add_shortcode('citano_salons','citano_salons_shortcode');
function citano_salons_archive_query($q) {
 if(is_admin() || !$q->is_main_query() || !$q->is_post_type_archive('citano_salon')) return;
 foreach(citano_salons_query_args(12,max(1,absint($q->get('paged')))) as $key=>$value) $q->set($key,$value);
}
add_action('pre_get_posts','citano_salons_archive_query');
function citano_salons_template($template) {
 if(is_singular('citano_salon')) { $custom=locate_template('single-citano_salon.php'); return $custom?:__DIR__.'/templates/single.php'; }
 if(is_post_type_archive('citano_salon')) { $custom=locate_template('archive-citano_salon.php'); return $custom?:__DIR__.'/templates/archive.php'; }
 return $template;
}
add_filter('template_include','citano_salons_template');
// Standalone output also works when a block theme has no header.php/footer.php.
function citano_salons_header() {
 if(!wp_is_block_theme()) { get_header(); return; }
 ob_start();
 if(get_block_template(get_stylesheet().'//header','wp_template_part')) { block_template_part('header'); }
 else { ?><header class="citano-standalone"><a href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a></header><?php }
 $header=ob_get_clean();
 ?><!doctype html><html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head><body <?php body_class(); ?> dir="rtl"><?php wp_body_open(); echo $header;
}
function citano_salons_footer() {
 if(!wp_is_block_theme()) { get_footer(); return; }
 if(get_block_template(get_stylesheet().'//footer','wp_template_part')) block_template_part('footer');
 wp_footer(); echo '</body></html>';
}
add_filter('manage_citano_salon_posts_columns',function($columns){$columns['citano_phone']='تلفن عمومی';return $columns;});
add_action('manage_citano_salon_posts_custom_column',function($column,$id){if($column==='citano_phone') echo esc_html(get_post_meta($id,'_citano_phone',true));},10,2);
