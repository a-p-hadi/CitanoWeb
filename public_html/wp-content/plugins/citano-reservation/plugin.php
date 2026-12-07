<?php
/**
 * Plugin Name: Citano Web Reservations
 * Version: 1.2.107
 */
defined('ABSPATH') || exit;
function ctr_booking_params($key) {
    $args = [];
    foreach ([$key=>'citano_booking','artist_salon'=>'artist_salon','onsite_edit'=>'onsite_edit'] as $from=>$to) {
        $value = $_GET[$from] ?? '';
        if (is_string($value) && preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D', $value)) $args[$to]=$value;
    }
    return $args;
}
function ctr_booking_login_url() {
    $args=ctr_booking_params('citano_booking');
    $args['booking_return']=$args['citano_booking'] ?? '';
    unset($args['citano_booking']);
    return add_query_arg(['citano_account'=>1]+$args,home_url('/index.php'));
}
function ctr_require_session() {
    global $wpdb;
    nocache_headers();
    $cookie = defined('CITANO_WEB_SESSION_COOKIE') ? ($_COOKIE[CITANO_WEB_SESSION_COOKIE] ?? '') : '';
    if (is_string($cookie) && preg_match('/^[a-f0-9]{64}$/D',$cookie) && function_exists('citano_web_session_locked')) {
        $key='citano_web_'.hash('sha256',$cookie);
        $lock=substr($key,0,64);
        if ((string)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,4)',$lock)) !== '1') wp_die('لطفاً دوباره تلاش کنید.','',['response'=>503]);
        try { [$status,$data]=citano_web_session_locked($key,'state'); }
        finally { $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock)); }
        if ($status===200 && !empty($data['me']['personal_account_id'])) return;
        if ($status>=500) wp_die('ارتباط با حساب کاربری موقتاً برقرار نشد.','',['response'=>503]);
    }
    wp_safe_redirect(ctr_booking_login_url(),302);
    exit;
}
add_action('template_redirect',function(){
    if(!empty(ctr_booking_params('citano_booking')['citano_booking'])) ctr_require_session();
},0);
add_action('wp_footer',function(){
    $args=ctr_booking_params('booking_return');
    if(empty($_GET['citano_account']) || empty($args['citano_booking'])) return;
    $url=add_query_arg($args,home_url('/index.php'));
    ?><script>(()=>{const panel=document.querySelector('[data-citano-account] [data-profile]');if(!panel)return;const go=()=>{if(!panel.hidden&&panel.getClientRects().length)location.replace(<?php echo wp_json_encode($url); ?>)};new MutationObserver(go).observe(panel,{attributes:true,attributeFilter:['hidden','class','style']});go()})();</script><?php
});
add_filter('template_include',function($file){
    if(!empty(ctr_booking_params('citano_booking')['citano_booking'])){
        add_action('wp_enqueue_scripts',function(){
            wp_enqueue_style('citano-reserve',plugins_url('reserve.css',__FILE__),['dashicons'],'1.2.76');
            wp_enqueue_script('citano-reserve',plugins_url('reserve.js',__FILE__),[],'1.2.100',true);
        });
        return __DIR__.'/page.php';
    }
    if(basename($file)==='artist-profile.php'){
        add_action('wp_footer',function(){
            $id=citano_pp_artist_id();
            if(!$id)return;
            $url=add_query_arg('citano_booking',$id,home_url('/index.php'));
            ?><script>(()=>{const u=new URL(<?php echo wp_json_encode($url); ?>);const s=new URL(location.href).searchParams.get('artist_salon');const selected=document.querySelector('.ap-salon.is-selected[href]');const active=s||(selected&&new URL(selected.href).searchParams.get('artist_salon'));if(active)u.searchParams.set('artist_salon',active);for(const a of document.querySelectorAll('a[href="#artist-workplaces"],#artist-services a.ap-full')){a.href=u.href;a.textContent='رزرو نوبت'}const n=document.querySelector('.ap-action-note');if(n)n.textContent='انتخاب خدمت، مدل و زمان نوبت';})();</script><?php
        });
    }
    return $file;
},9500);
add_action('wp_enqueue_scripts',function(){
    $landing=function_exists('ctseo_landing_current') ? ctseo_landing_current() : null;
    if (($landing['type']??'')!=='city' && !(function_exists('ctseo_directory') && ctseo_directory())) return;
    $profiles=[];
    foreach(ctseo_feed() as $row){
        if($row['kind']==='stylist') $profiles[$row['url']]=$row['id'];
    }
    wp_enqueue_script('citano-card-booking',plugins_url('cards.js',__FILE__),[],'1.2.2',true);
    wp_add_inline_script('citano-card-booking','window.citanoCardBooking='.wp_json_encode(['profiles'=>$profiles,'entry'=>home_url('/index.php')]).';','before');
},100);
add_action('wp_enqueue_scripts',function(){
    if (($_GET['citano_account'] ?? '') !== '1' || ($_GET['account_view'] ?? '') === 'bookings') return;
    wp_enqueue_style('citano-account-carousel',plugins_url('account-carousel.css',__FILE__),[],'1.2.10');
    wp_enqueue_script('citano-account-carousel',plugins_url('account-carousel.js',__FILE__),[],'1.2.10',true);
});
function ctr_is_my_bookings_page() {
    return ($_GET['citano_account'] ?? '') === '1' && ($_GET['account_view'] ?? '') === 'bookings';
}
add_filter('body_class',function($classes){
    if (ctr_is_my_bookings_page()) $classes[] = 'citano-my-bookings-page';
    return $classes;
});
add_action('wp_enqueue_scripts',function(){
    if (ctr_is_my_bookings_page()) {
        wp_enqueue_style('citano-my-bookings',plugins_url('my-bookings.css',__FILE__),['dashicons'],'1.2.104');
    }
    wp_enqueue_script('citano-my-bookings',plugins_url('my-bookings.js',__FILE__),[],'1.2.107',true);
});
