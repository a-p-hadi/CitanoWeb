<?php
/** Citano theme. */
defined('ABSPATH') || exit;
require_once __DIR__.'/inc/error-pages.php';
require_once __DIR__.'/inc/error-admin.php';

// For explicit public HTML failures, avoid booting templates again during wp_die().
add_filter('wp_die_handler', static function ($fallback) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || wp_is_json_request()
        || (defined('REST_REQUEST') && REST_REQUEST) || (defined('WP_CLI') && WP_CLI)
        || !str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) return $fallback;
    return static function ($message, $title, $args) use ($fallback) {
        $code = (int) ($args['response'] ?? 0);
        $file = __DIR__.'/errors/'.$code.'.html';
        if (headers_sent() || empty($args['exit'] ?? true) || !isset(citano_error_catalog()[$code])
            || !is_readable($file) || !empty($args['link_url']) || !empty($args['back_link'])) {
            return call_user_func($fallback, $message, $title, $args);
        }
        status_header($code);
        nocache_headers();
        header('Content-Type: text/html; charset=UTF-8');
        readfile($file);
        exit;
    };
});
// The host handles unknown URLs before WordPress when plain permalinks are enabled.
add_filter('request', static function ($vars) {
    if (($_GET['citano_missing'] ?? '') !== '1') return $vars;
    add_filter('redirect_canonical', '__return_false');
    return ['error' => '404'];
});

add_filter('template_include', static function ($template) {
    if (wp_is_json_request() || is_feed() || is_embed() || is_trackback() || is_robots()) return $template;

    // Plain permalinks can resolve an unmatched rewritten URL to the front page.
    global $wp, $wp_query, $_wp_current_template_id;
    if (!get_option('permalink_structure') && is_front_page()
        && basename($template) === 'template-canvas.php'
        && str_ends_with((string) $_wp_current_template_id, '//front-page')
        && empty($wp->query_vars)
        && !in_array(untrailingslashit((string) wp_parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), [
            untrailingslashit((string) wp_parse_url(home_url('/'), PHP_URL_PATH)),
            wp_parse_url(home_url('/index.php'), PHP_URL_PATH),
        ], true)) {
        $relative = trim((string) wp_parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
        $base = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if ($base !== '' && str_starts_with($relative, $base.'/')) {
            $relative = substr($relative, strlen($base) + 1);
        }
        $page = get_page_by_path($relative, OBJECT, ['page']);
        if ($page && $page->post_status === 'publish' && wp_safe_redirect(get_permalink($page))) {
            exit;
        }
        $wp_query->set_404();
    }
    $code = (int) http_response_code();
    if ($code < 400 && is_404()) $code = 404;
    if (!isset(citano_error_catalog()[$code]) || !in_array(basename($template), ['template-canvas.php','404.php'], true)) return $template;
    return citano_error_template($code);
}, 9000);

function citano_error_template(int $code): string {
    status_header($code);
    add_filter('pre_get_document_title', static fn() => citano_error_number($code).' | '.citano_error_catalog()[$code][0].' | سیتانو', 999);
    add_filter('wp_robots', 'wp_robots_no_robots');
    remove_action('wp_head', 'rel_canonical');
    nocache_headers();
    add_filter('render_block_core/html', static function ($html) {
        if (!str_contains($html, 'id="primary-menu"')) return $html;
        $menu = new WP_HTML_Tag_Processor($html);
        while ($menu->next_tag()) {
            $menu->remove_class('cv2-current');
            $menu->remove_attribute('aria-current');
        }
        return $menu->get_updated_html();
    }, PHP_INT_MAX);
    wp_enqueue_style('citano-missing', get_theme_file_uri('assets/missing.css'), ['citano'], '1.15.0');
    wp_enqueue_script('citano-missing', get_theme_file_uri('assets/missing.js'), [], '1.15.0', true);
    return get_theme_file_path('404.php');
}

function citano_setup() {
    add_theme_support('title-tag');
    add_theme_support('block-templates');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', array('height'=>80,'width'=>240,'flex-width'=>true,'flex-height'=>true));
    add_theme_support('html5', array('search-form','gallery','caption','style','script'));
    add_theme_support('responsive-embeds');
    add_theme_support('editor-styles');
    add_editor_style('style.css');
    register_nav_menus(array('primary'=>'منوی اصلی سیتانو','footer'=>'پیوندهای پابرگ'));
}
add_action('after_setup_theme','citano_setup');
function citano_assets() {
    wp_enqueue_style('citano',get_stylesheet_uri(),array(),'1.12.0');
    wp_enqueue_style('citano-header-sizing',get_theme_file_uri('assets/header-sizing.css'),['citano'],'1.14.1');
    wp_enqueue_script('citano',get_template_directory_uri().'/assets/site.js',array(),'1.12.0',true);
}
add_action('wp_enqueue_scripts','citano_assets');
function citano_defaults() {
 return array(
 'hero_title'=>'نوبت آرایشگاهت را', 'hero_accent'=>'با سیتانو رزرو کن',
 'hero_text'=>'آرایشگاه دلخواهت را پیدا کن، خدمات را ببین و زمان مناسب خودت را انتخاب کن.',
 'availability'=>'به‌زودی در دسترس شما',
 'steps_title'=>'تا نوبت بعدی، فقط سه قدم',
 'features_title'=>'همه چیز برای یک انتخاب راحت‌تر',
 'owners_title'=>'آرایشگاه شما، یک صفحه اختصاصی',
 'owners_text'=>'خدمات، تصاویر و راه‌های دسترسی سالن خود را در سیتانو معرفی کنید.',
 'owners_detail'=>'برای آشنایی با شرایط عضویت و معرفی آرایشگاه خود، از راه‌های ارتباطی رسمی سیتانو با ما تماس بگیرید. ثبت‌نام آنلاین پس از راه‌اندازی پلتفرم فعال خواهد شد.',
 'faq_1_q'=>'سیتانو چطور کار می‌کند؟',
 'faq_1_a'=>'سیتانو برای معرفی آرایشگاه‌ها و آسان‌تر کردن انتخاب و رزرو نوبت طراحی شده است. امکان رزرو پس از راه‌اندازی اپلیکیشن در دسترس خواهد بود.',
 'faq_2_q'=>'چگونه آرایشگاه خود را معرفی کنم؟',
 'faq_2_a'=>'در مرحله فعلی، اطلاعات آرایشگاه‌ها پس از بررسی توسط مدیر سایت ثبت می‌شود. ثبت‌نام و به‌روزرسانی خودکار پس از اتصال به پلتفرم فراهم خواهد شد.',
 'faq_3_q'=>'اپلیکیشن چه زمانی در دسترس است؟',
 'faq_3_a'=>'اپلیکیشن در حال آماده‌سازی برای انتشار است. زمان انتشار و لینک رسمی دریافت از همین سایت اعلام خواهد شد.',
 'contact_text'=>'راه‌های ارتباطی سیتانو به‌زودی در این بخش اعلام می‌شود.',
 'footer_text'=>'محصولی از آرا پیوند ایرانیان',
 'owners_url'=>'','app_url'=>'','contact_email'=>'','contact_phone'=>'',
 'step_1_title'=>'انتخاب آرایشگاه','step_1_text'=>'آرایشگاه موردنظر را در شهر خود پیدا کن.',
 'step_2_title'=>'انتخاب خدمت و زمان','step_2_text'=>'خدمات را ببین و زمان مناسب خودت را انتخاب کن.',
 'step_3_title'=>'تأیید نوبت','step_3_text'=>'با راه‌اندازی اپلیکیشن، نوبتت را در سیتانو نهایی کن.',
 'feature_1_title'=>'معرفی و تصاویر آرایشگاه','feature_1_text'=>'با فضای سالن، خدمات و حال‌وهوای آن آشنا شوید.',
 'feature_2_title'=>'خدمات در یک نگاه','feature_2_text'=>'خدمات معرفی‌شده توسط هر آرایشگاه را یک‌جا ببینید.',
 'feature_3_title'=>'مسیر دسترسی به سالن','feature_3_text'=>'نشانی و مسیر رسیدن به آرایشگاه را پیدا کنید.'
 );
}
function citano_text($key) { $d=citano_defaults(); return get_theme_mod('citano_'.$key,isset($d[$key])?$d[$key]:''); }
function citano_customizer($c) {
 $c->add_section('citano_content',array('title'=>'محتوای صفحه اصلی سیتانو','priority'=>30));
 $labels=array('hero_title'=>'تیتر اصلی','hero_accent'=>'بخش رنگی تیتر','hero_text'=>'متن معرفی','availability'=>'وضعیت انتشار اپلیکیشن','steps_title'=>'عنوان مراحل','features_title'=>'عنوان امکانات','owners_title'=>'عنوان بخش آرایشگاه‌ها','owners_text'=>'متن دعوت آرایشگاه‌ها','owners_detail'=>'توضیح شرایط عضویت','contact_text'=>'متن تماس','footer_text'=>'متن پابرگ','owners_url'=>'لینک واقعی ثبت‌نام (اختیاری)','app_url'=>'لینک واقعی دریافت اپلیکیشن (اختیاری)','contact_email'=>'ایمیل عمومی','contact_phone'=>'تلفن عمومی');
 for($i=1;$i<=3;$i++) { $labels['faq_'.$i.'_q']='پرسش '.$i; $labels['faq_'.$i.'_a']='پاسخ '.$i; }
 for($i=1;$i<=3;$i++) { $labels['step_'.$i.'_title']='عنوان مرحله '.$i; $labels['step_'.$i.'_text']='توضیح مرحله '.$i; $labels['feature_'.$i.'_title']='عنوان امکان '.$i; $labels['feature_'.$i.'_text']='توضیح امکان '.$i; }
 foreach(citano_defaults() as $key=>$value) {
  $url=in_array($key,array('owners_url','app_url'),true);
  $sanitize=$url?'esc_url_raw':($key==='contact_email'?'sanitize_email':'sanitize_textarea_field');
  $c->add_setting('citano_'.$key,array('default'=>$value,'sanitize_callback'=>$sanitize));
  $c->add_control('citano_'.$key,array('section'=>'citano_content','label'=>$labels[$key],'type'=>$url?'url':($key==='contact_email'?'email':'textarea')));
 }
 foreach(array('hero_image'=>'تصویر اصلی سالن','owner_image'=>'تصویر بخش عضویت') as $key=>$label) {
  $c->add_setting('citano_'.$key,array('sanitize_callback'=>'absint'));
  $c->add_control(new WP_Customize_Media_Control($c,'citano_'.$key,array('section'=>'citano_content','label'=>$label,'mime_type'=>'image')));
 }
}
// Homepage content is now edited through the Site Editor templates.
function citano_image($key) {
 $id=absint(get_theme_mod('citano_'.$key));
 if($id) { $url=wp_get_attachment_image_url($id,'large'); if($url) return $url; }
 return get_template_directory_uri().'/assets/salon.webp';
}
function citano_directory_url() { return post_type_exists('citano_salon')?get_post_type_archive_link('citano_salon'):home_url('/#salons'); }
function citano_menu_fallback() {
 echo '<ul class="nav-links"><li><a href="'.esc_url(home_url('/')).'">خانه</a></li><li><a href="'.esc_url(citano_directory_url()).'">آرایشگاه‌ها</a></li><li><a href="'.esc_url(home_url('/#owners')).'">ویژه آرایشگاه‌ها</a></li><li><a href="'.esc_url(home_url('/#faq')).'">پرسش‌های متداول</a></li></ul>';
}

// The reference homepage is serialized core block content, available as a template.
function citano_reference_search() {
 ob_start();
 ?><form class="cv2-search" action="<?php echo esc_url(citano_directory_url_live()); ?>" method="get" role="search" aria-label="جست‌وجوی آرایشگاه‌ها">
 <input type="hidden" name="citano_directory" value="1">
 <label><span>شهر</span><select name="salon_city"><option value="<?php echo esc_attr(get_option('citano_directory_city','اصفهان')); ?>"><?php echo esc_html(get_option('citano_directory_city','اصفهان')); ?></option></select></label>
 <label><span>نام آرایشگاه یا خدمت</span><input type="search" name="salon_q" placeholder="مثلاً کوتاهی مو، رنگ، میکاپ …" maxlength="120"></label>
 <button type="submit">جست‌وجو <span class="cv2-icon cv2-icon-search" aria-hidden="true"></span></button></form><?php
 return preg_replace('/>\s+</','><',ob_get_clean());
}
add_shortcode('citano_reference_search','citano_reference_search');
function citano_reference_salons() {
 if(post_type_exists('citano_salon')) {
  $published=wp_count_posts('citano_salon');
  if($published->publish && shortcode_exists('citano_salons')) return do_shortcode('[citano_salons limit="3"]');
 }
 ob_start();
 ?><p class="cv2-demo-label">نمایش نمونهٔ طراحی؛ این کارت‌ها آرایشگاه عضو نیستند.</p><div class="cv2-demo-cards"><?php
 foreach(array('salon-c','salon-b','salon-a') as $image) {
 ?><article class="cv2-demo-card"><div class="cv2-crop cv2-crop-<?php echo esc_attr($image); ?>"><img src="<?php echo esc_url(get_template_directory_uri().'/assets/reference.webp'); ?>" alt="تصویر مفهومی سالن زیبایی" width="870" height="1808" loading="lazy"></div><div><h3>آرایشگاه نمونه</h3><p class="cv3-location"><span class="cv3-location-icon" aria-hidden="true"></span>شهر · محله</p><span>پیش‌نمایش صفحه اختصاصی <span aria-hidden="true">←</span></span></div></article><?php
 }
 echo '</div>'; return preg_replace('/>\s+</','><',ob_get_clean());
}
add_shortcode('citano_reference_salons','citano_reference_salons');
add_filter('render_block',function($content,$block){
 if(!post_type_exists('citano_salon') && str_contains($content,'cv2-')) $content=str_replace('href="/salons/"','href="#salons"',$content);
 return $content;
},10,2);
// Search the published directory by salon name/content or service name.
add_filter('posts_search',function($search,$query){
 if(is_admin() || !$query->is_main_query() || !$query->is_post_type_archive('citano_salon') || !isset($_GET['salon_q']) || !is_string($_GET['salon_q'])) return $search;
 $keyword=sanitize_text_field(wp_unslash($_GET['salon_q']));
 if($keyword==='') return $search;
 global $wpdb;
 $like='%'.$wpdb->esc_like($keyword).'%';
 return $wpdb->prepare(" AND ( ( {$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s ) OR EXISTS (SELECT 1 FROM {$wpdb->term_relationships} AS ctr JOIN {$wpdb->term_taxonomy} AS ctt ON ctr.term_taxonomy_id=ctt.term_taxonomy_id JOIN {$wpdb->terms} AS ct ON ct.term_id=ctt.term_id WHERE ctr.object_id={$wpdb->posts}.ID AND ctt.taxonomy='citano_service' AND ct.name LIKE %s) ) AND {$wpdb->posts}.post_password='' ",$like,$like,$like);
},20,2);

// Install the requested editable About page once after the theme package update.
// Existing pages, including user drafts, are never overwritten or republished.
function citano_install_about_page() {
 if (!current_user_can('edit_pages') || get_option('citano_about_page_setup_v1')) return;
 $existing = get_page_by_path('about', OBJECT, 'page');
 if ($existing) { update_option('citano_about_page_setup_v1', (int)$existing->ID, false); return; }
 $file = get_template_directory().'/content/about-page.html';
 if (!is_readable($file)) return;
 $id = wp_insert_post(array('post_type'=>'page','post_status'=>'publish','post_title'=>'درباره ما','post_name'=>'about','post_content'=>wp_slash(file_get_contents($file))), true);
 if (is_wp_error($id) || !$id) return;
 update_post_meta($id, '_wp_page_template', 'page-about');
 update_option('citano_about_page_setup_v1', (int)$id, false);
}
add_action('admin_init', 'citano_install_about_page');
add_action('after_switch_theme', 'citano_install_about_page');
function citano_info_routes(): array {
    static $routes;
    if (isset($routes)) return $routes;
    $routes = [];
    foreach (['about','contact'] as $slug) {
        $id = (int) get_option('citano_'.$slug.'_page_setup_v1');
        $page = $id ? get_post($id) : get_page_by_path($slug, OBJECT, ['page']);
        if ($page && $page->post_type === 'page' && $page->post_status === 'publish') {
            $routes[$page->ID] = '/'.$slug;
        }
    }
    return $routes;
}
add_filter('page_link', static function ($url, $id) {
    $path = citano_info_routes()[$id] ?? null;
    return $path ? home_url($path) : $url;
}, 20, 2);
add_filter('request', static function ($vars) {
    if (is_admin()) return $vars;
    $path = untrailingslashit((string)wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
    if (!in_array($path, ['/about','/contact'], true)) return $vars;
    $id = array_search($path, citano_info_routes(), true);
    return $id ? ['page_id'=>$id] : $vars;
});
add_action('template_redirect', static function () {
    if (!is_page() || is_preview() || is_feed() || is_embed() || !in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD'], true)) return;
    $path = citano_info_routes()[get_queried_object_id()] ?? null;
    if (!$path) return;
    remove_action('template_redirect', 'redirect_canonical');
    $request = wp_parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($request === $path && !isset($_GET['page_id']) && !isset($_GET['pagename'])) return;
    $args = wp_unslash($_GET);
    unset($args['page_id'], $args['pagename'], $args['p']);
    if (wp_safe_redirect(add_query_arg(urlencode_deep($args), home_url($path)), 301)) exit;
}, 1);
function citano_is_about_page() {
 $about_id = (int)get_option('citano_about_page_setup_v1');
 return is_page('about') || ($about_id > 0 && is_page($about_id));
}
add_filter('body_class', function($classes) { if (citano_is_about_page()) $classes[]='citano-about-page'; return $classes; });
add_filter('render_block', function($content, $block) {
 if (!citano_is_about_page() || !str_contains($content, 'id="primary-menu"')) return $content;
 $content = str_replace('class="cv2-current" href="/"', 'href="/"', $content);
 return str_replace('<a href="/about/">', '<a class="cv2-current" aria-current="page" href="/about/">', $content);
}, 15, 2);
add_filter('render_block', function($content, $block) {
 if (!str_contains($content, 'href="/about/"')) return $content;
 $about_id = (int)get_option('citano_about_page_setup_v1');
 $about_post = $about_id ? get_post($about_id) : get_page_by_path('about', OBJECT, 'page');
 if (!$about_post || $about_post->post_status !== 'publish') return $content;
 return str_replace('href="/about/"', 'href="'.esc_url(get_permalink($about_post->ID)).'"', $content);
}, 25, 2);

// Targeted copy migration: only the two requested original About hero blocks.
function citano_update_about_hero_blocks($blocks, &$changed) {
 foreach($blocks as &$block) {
  $plain=trim(wp_strip_all_tags($block['innerHTML']??''));$replace=[];
  if($block['blockName']==='core/heading' && ($block['attrs']['level']??2)===1 && $plain==='پشت نام سیتانو')$replace=['پشت نام سیتانو','درباره سیتانو'];
  if($block['blockName']==='core/paragraph' && $plain==='آرا پیوند ایرانیان؛ پدیدآورنده و مالک سیتانو')$replace=['آرا پیوند ایرانیان؛ پدیدآورنده و مالک سیتانو','آرا پیوند ایرانیان؛ پدیدآورنده و توسعه دهنده سیتانو'];
  if($replace){$block['innerHTML']=str_replace($replace[0],$replace[1],$block['innerHTML']);foreach($block['innerContent'] as &$chunk)if(is_string($chunk))$chunk=str_replace($replace[0],$replace[1],$chunk);unset($chunk);$changed=true;}
  if(!empty($block['innerBlocks']))$block['innerBlocks']=citano_update_about_hero_blocks($block['innerBlocks'],$changed);
 }unset($block);return $blocks;
}
function citano_migrate_about_hero_v160() {
 if(get_option('citano_about_copy_v160') || !current_user_can('edit_pages'))return;
 $id=(int)get_option('citano_about_page_setup_v1');$post=$id?get_post($id):get_page_by_path('about',OBJECT,'page');
 if(!$post || !current_user_can('edit_post',$post->ID))return;
 $changed=false;$blocks=citano_update_about_hero_blocks(parse_blocks($post->post_content),$changed);
 if($changed){$result=wp_update_post(['ID'=>$post->ID,'post_content'=>wp_slash(serialize_blocks($blocks))],true);if(is_wp_error($result))return;}
 update_option('citano_about_copy_v160',1,false);
}
add_action('admin_init','citano_migrate_about_hero_v160',25);
function citano_install_contact_page() {
 if(!current_user_can('edit_pages') || get_option('citano_contact_page_setup_v1'))return;
 $existing=get_page_by_path('contact',OBJECT,'page');
 if($existing){update_option('citano_contact_page_setup_v1',(int)$existing->ID,false);return;}
 $file=get_template_directory().'/content/contact-page.html';if(!is_readable($file))return;
 $id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'تماس با ما','post_name'=>'contact','post_content'=>wp_slash(file_get_contents($file))],true);
 if(is_wp_error($id)||!$id)return;
 update_post_meta($id,'_wp_page_template','page-contact');update_option('citano_contact_page_setup_v1',(int)$id,false);
}
add_action('admin_init','citano_install_contact_page',20);add_action('after_switch_theme','citano_install_contact_page');
function citano_is_contact_page(){$id=(int)get_option('citano_contact_page_setup_v1');return is_page('contact')||($id>0&&is_page($id));}
add_filter('body_class',function($classes){if(citano_is_contact_page())$classes[]='citano-contact-page';return $classes;});
add_filter('render_block',function($content,$block){
 if(str_contains($content,'href="/#contact"')||str_contains($content,'href="#contact"')){
  $id=(int)get_option('citano_contact_page_setup_v1');$post=$id?get_post($id):get_page_by_path('contact',OBJECT,'page');
  if($post&&$post->post_status==='publish')$content=str_replace(['href="/#contact"','href="#contact"'],'href="'.esc_url(get_permalink($post->ID)).'"',$content);
 }
 if(citano_is_contact_page()&&str_contains($content,'id="primary-menu"')){
  $content=str_replace('class="cv2-current" href="/"','href="/"',$content);
  $id=(int)get_option('citano_contact_page_setup_v1');$url=$id?get_permalink($id):home_url('/contact/');
  $content=str_replace('<a href="'.esc_url($url).'">تماس با ما</a>','<a class="cv2-current" aria-current="page" href="'.esc_url($url).'">تماس با ما</a>',$content);
 }
 return $content;
},40,2);
add_action('init',function(){if(!shortcode_exists('citano_contact_form'))add_shortcode('citano_contact_form',function(){return '<div class="ct-plugin-needed">برای فعال شدن فرم تماس، افزونهٔ Citano Contact باید نصب و فعال شود.</div>';});},30);

// Only update the public email card; do not change form delivery or other copy.
function citano_update_email_blocks_v161($blocks,&$changed) {
 foreach($blocks as &$block){
  if($block['blockName']==='core/paragraph' && in_array('ct-email-placeholder',explode(' ',$block['attrs']['className']??''),true)){
   $links='<a href="mailto:info@citano.ir" dir="ltr">info@citano.ir</a><br><a href="mailto:support@citano.ir" dir="ltr">support@citano.ir</a>';
   $replace=function($html)use($links){return preg_replace_callback('/<p\b([^>]*)>.*?<\/p>/s',function($match)use($links){return '<p'.$match[1].'>'.$links.'</p>';},$html);};
   $new=$replace($block['innerHTML']);if($new!==$block['innerHTML'])$changed=true;$block['innerHTML']=$new;
   foreach($block['innerContent'] as &$chunk)if(is_string($chunk))$chunk=$replace($chunk);unset($chunk);
  }
  if(!empty($block['innerBlocks']))$block['innerBlocks']=citano_update_email_blocks_v161($block['innerBlocks'],$changed);
 }unset($block);return $blocks;
}
function citano_migrate_emails_v161(){
 if(get_option('citano_contact_emails_v161') || !current_user_can('edit_pages'))return;
 $id=(int)get_option('citano_contact_page_setup_v1');$post=$id?get_post($id):get_page_by_path('contact',OBJECT,'page');
 if(!$post||!current_user_can('edit_post',$post->ID))return;
 $changed=false;$blocks=citano_update_email_blocks_v161(parse_blocks($post->post_content),$changed);
 if($changed){$result=wp_update_post(['ID'=>$post->ID,'post_content'=>wp_slash(serialize_blocks($blocks))],true);if(is_wp_error($result))return;}
 update_option('citano_contact_emails_v161',1,false);
}
add_action('admin_init','citano_migrate_emails_v161',35);
// Also omit the old footer row in any previously saved template customization.
add_filter('render_block',function($content,$block){
 if($block['blockName']==='core/paragraph' && in_array('ca-footer-registration',explode(' ',$block['attrs']['className']??''),true))return '';
 return $content;
},50,2);

// Create only missing download pages. Existing pages and drafts are preserved.
function citano_download_products(){return ['citano'=>'سیتانو','barber'=>'سیتانوباربر','med'=>'سیتانومد'];}
function citano_install_download_pages(){
 if(!current_user_can('edit_pages'))return;
 foreach(citano_download_products() as $key=>$label){
  $slug='download-'.$key;if(get_option('citano_download_seed_'.$key))continue;$existing=get_page_by_path($slug,OBJECT,'page');
  if($existing){update_option('citano_download_seed_'.$key,1,false);continue;}
  $file=get_template_directory().'/content/'.$slug.'.html';if(!is_readable($file))continue;
  $id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'دانلود '.$label,'post_name'=>$slug,'post_content'=>wp_slash(file_get_contents($file))],true);
  if(!is_wp_error($id)&&$id){update_post_meta($id,'_wp_page_template','page-download');update_option('citano_download_seed_'.$key,1,false);}
 }
}
add_action('admin_init','citano_install_download_pages',22);add_action('after_switch_theme','citano_install_download_pages');
add_action('admin_init', static function () {
    register_setting('general', 'citano_med_download_visible', [
        'type'=>'boolean', 'default'=>false, 'sanitize_callback'=>'rest_sanitize_boolean',
    ]);
    add_settings_field('citano_med_download_visible', 'منوی دانلود سیتانو', static function () {
        echo '<input type="hidden" name="citano_med_download_visible" value="0">';
        echo '<label><input type="checkbox" name="citano_med_download_visible" value="1" '.
            checked(get_option('citano_med_download_visible', false), true, false).'> نمایش پزشکان در منوی دانلود</label>';
    }, 'general');
});

// Upgrade old stored header blocks as well as the theme's file-based header.
add_filter('render_block',function($content,$block){
 $map=['citano'=>'citano','barbers'=>'barber','medics'=>'med'];
 if(str_contains($content, 'cv8-submenu') && !get_option('citano_med_download_visible', false)){
  $content=preg_replace_callback('~<div class="cv8-submenu"[^>]*>.*?</div>~s', static function($menu){
   return preg_replace('~<button\b[^>]*data-citano-info="medics"[^>]*>.*?</button>|<a\b[^>]*href="[^"]*/download/citanomed/?"[^>]*>.*?</a>~s','',$menu[0]);
  },$content);
 }
 foreach($map as $old=>$key){
  if(!str_contains($content,'data-citano-info="'.$old.'"'))continue;
  $post=get_page_by_path('download-'.$key,OBJECT,'page');if(!$post||$post->post_status!=='publish')continue;
  $url=esc_url(get_permalink($post));
  $content=preg_replace('/<button\b[^>]*data-citano-info="'.preg_quote($old,'/').'"[^>]*>(.*?)<\/button>/s','<a href="'.$url.'">$1</a>',$content);
 }
 if(is_page(['download-citano','download-barber','download-med'])&&str_contains($content,'id="primary-menu"')){
  $content=str_replace('class="cv2-current" href="/"','href="/"',$content);
  $content=str_replace('<details class="cv8-download">','<details class="cv8-download dl-nav-current">',$content);
 }
 return $content;
},60,2);

// Official release links can be enabled without editing page designs.
function citano_sanitize_download_links($input){
 $clean=[];foreach(citano_download_products() as $key=>$label)foreach(['apk','bazaar','web','sibche'] as $kind){$name=$key.'_'.$kind;$clean[$name]=esc_url_raw(is_array($input)&&isset($input[$name])&&is_string($input[$name])?$input[$name]:'',['http','https']);}return $clean;
}
add_action('admin_init',function(){register_setting('citano_download_settings','citano_download_links',['type'=>'array','sanitize_callback'=>'citano_sanitize_download_links','default'=>[]]);});
add_action('admin_menu',function(){add_theme_page('لینک‌های دانلود سیتانو','لینک‌های دانلود','manage_options','citano-download-links','citano_download_settings_page');});
function citano_download_settings_page(){
 if(!current_user_can('manage_options'))return;
 $values=get_option('citano_download_links',[]);$kinds=['apk'=>'فایل APK','bazaar'=>'کافه‌بازار','web'=>'وب‌اپلیکیشن','sibche'=>'سیبچه'];
 echo '<div class="wrap"><h1>لینک‌های دانلود سیتانو</h1><p>تا زمانی که آدرس رسمی درج نشود، روش دریافت با وضعیت «به‌زودی» نمایش داده می‌شود.</p><form method="post" action="options.php">';settings_fields('citano_download_settings');
 foreach(citano_download_products() as $key=>$label){echo '<h2>'.esc_html($label).'</h2><table class="form-table">';foreach($kinds as $kind=>$title){$name=$key.'_'.$kind;echo '<tr><th><label for="dl-'.esc_attr($name).'">'.esc_html($title).'</label></th><td><input class="regular-text" type="url" dir="ltr" id="dl-'.esc_attr($name).'" name="citano_download_links['.esc_attr($name).']" value="'.esc_attr($values[$name]??'').'" placeholder="https://"></td></tr>';}echo '</table>';}
 submit_button('ذخیره لینک‌ها');echo '</form></div>';
}
add_filter('render_block',function($content,$block){
 if($block['blockName']!=='core/paragraph'||!preg_match('/(?:^| )dl-link-(citano|barber|med)-(apk|bazaar|web|sibche)(?: |$)/',$block['attrs']['className']??'',$match))return $content;
 $values=get_option('citano_download_links',[]);$url=$values[$match[1].'_'.$match[2]]??'';if(!$url)return $content;
 $labels=['apk'=>'دانلود','bazaar'=>'دریافت از بازار','web'=>'ورود','sibche'=>'دریافت از سیبچه'];
 return '<a class="dl-unavailable" href="'.esc_url($url).'">'.esc_html($labels[$match[2]]).'</a>';
},65,2);

// Apply the header label to older saved Site Editor button blocks too.
add_filter('render_block',function($content,$block){
 if($block['blockName']!=='core/button'||!str_contains($block['attrs']['className']??'','cv2-outline')||!preg_match('/href="[^\"]*#owners"/',$content))return $content;
 return str_replace(['ثبت‌نام آرایشگاه　⌂','ثبت‌نام آرایشگاه','ثبت نام آرایشگاه'],'ورود/عضویت',$content);
},70,2);

require_once get_template_directory().'/inc/directory.php';

require_once get_template_directory().'/inc/artist.php';

require_once get_template_directory().'/inc/profile-addresses.php';
