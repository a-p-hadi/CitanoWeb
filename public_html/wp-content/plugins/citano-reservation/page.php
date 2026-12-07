<?php defined('ABSPATH')||exit;
$id=sanitize_text_field($_GET['citano_booking']);$data=citano_pp_artist_load($id);
$edit_id=ctr_booking_params('citano_booking')['onsite_edit']??'';
nocache_headers(); add_filter('pre_get_document_title',fn()=>'رزرو نوبت | سیتانو',9999);
?><!doctype html><html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset');?>"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,follow"><?php wp_head();?></head><body <?php body_class('citano-reservation');?> dir="rtl"><?php wp_body_open();block_template_part('header');?>
<main class="rb" id="main"><h1><?php echo $edit_id?'ویرایش درخواست خدمات در محل':'رزرو نوبت'; ?></h1>
<?php if(is_wp_error($data)||is_wp_error($data['salons'])){?><p>دریافت اطلاعات آرایشگر ممکن نشد. لطفاً دوباره تلاش کنید.</p><?php }else{
$artistLink=static function($url)use($data){
    $row=$data['row'];$photo=citano_api_image($row['photo_url']??'');
    ?><a class="rb-artist-link" href="<?php echo esc_url($url); ?>"><?php if($photo){?><img src="<?php echo esc_url($photo); ?>" alt=""><?php }?><strong><?php echo esc_html($row['display_name']); ?></strong></a><?php
};
$salonUrl=static fn($salonId)=>add_query_arg(['citano_directory'=>1,'citano_salon'=>$salonId],home_url('/index.php'));
$salons=$data['salons']['results'];$selected=count($salons)===1||!empty($_GET['artist_salon'])?$data['selected']:null;
if(!$selected){?><?php $artistLink(citano_pp_artist_url($id)); ?><h2>انتخاب سالن محل کار</h2><?php if(!$salons)echo '<p>سالن قابل رزروی پیدا نشد.</p>';foreach($salons as $s){?><div class="rb-salon-choice"><a class="rb-salon-link" href="<?php echo esc_url($salonUrl($s['id'])); ?>"><?php echo esc_html($s['name']); ?></a><a class="rb-choice" href="<?php echo esc_url(add_query_arg('artist_salon',$s['id'])); ?>">انتخاب سالن</a></div><?php }}else{
$offer=$data['offerings'];
$offerings=is_array($offer)?array_values(array_filter($offer['results'],static fn($offering)=>!empty($offering['is_active']))):[];
foreach ($offerings as &$offering) {
    $name=$offering['name'];
    $offering['booking_icon']=match(true) {
        ($offering['kind']??'')==='combination' => 'bundle',
        str_contains($name,'شست') => 'wash',
        str_contains($name,'رنگ') => 'hair-color',
        str_contains($name,'کوتاهی') => 'haircut',
        str_contains($name,'ریش'),str_contains($name,'اصلاح') => 'beard',
        str_contains($name,'داماد') => 'bundle',
        str_contains($name,'پوست'),str_contains($name,'فیشیال') => 'skin-care',
        str_contains($name,'وکس') => 'hair-removal',
        default => 'service',
    };
}
unset($offering);
$config=['id'=>$id,'onsiteEdit'=>$edit_id,'onsiteAllowed'=>!empty($data['row']['has_blue_badge']) && empty($data['row']['is_demo']),'salon'=>$selected['id'],'assets'=>plugins_url('/',__FILE__),'salonName'=>$selected['name'],'profileUrl'=>citano_pp_artist_url($id,['artist_salon'=>$selected['id']]),'offerings'=>$offerings,'loginUrl'=>ctr_booking_login_url(),'session'=>admin_url('admin-ajax.php?action=citano_web_session')];?>
<script type="application/json" id="rb-config"><?php echo wp_json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP);?></script>
<p id="rb-session-gate" role="status">در حال بررسی ورود به حساب سیتانو…</p>
<div class="rb-layout" hidden><section><div class="rb-progress"><button type="button" id="rb-back" hidden><span aria-hidden="true"></span>بازگشت</button><ol class="rb-steps"><li>خدمات</li><li>مدل</li><li>زمان</li><li>تأیید و پرداخت</li></ol></div><h2 id="rb-title">انتخاب خدمات</h2><div id="rb-view"></div><p id="rb-status" role="status"></p></section><aside><header><?php $artistLink($config['profileUrl']); ?><?php if (!empty($data['row']['has_blue_badge']) && empty($data['row']['is_demo'])) { ?><span class="rb-verified" aria-label="دارای تیک آبی سیتانو" role="img">✓</span><?php } ?></header><p><a class="rb-salon-link" href="<?php echo esc_url($salonUrl($selected['id'])); ?>"><?php echo esc_html($selected['name']); ?></a> <span class="rb-onsite-pill" data-rb-salon-place>در سالن</span></p><div id="rb-summary"></div><button id="rb-next">ادامه: انتخاب مدل</button></aside></div>
<?php }}?></main><?php block_template_part('footer-about');wp_footer();?></body></html>
