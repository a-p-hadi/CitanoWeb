<?php
defined('ABSPATH')||exit;
add_action('wp_enqueue_scripts',function(){
 if(!ctseo_directory())return;
 wp_enqueue_style('ctseo-directory-design',plugins_url('directory-design.css',__FILE__),['citano','citano-reference-typography'],'1.11.10');
 wp_deregister_script('citano-directory');
 wp_enqueue_script('citano-directory',plugins_url('directory-design.js',__FILE__),[],'1.11.10',true);
},2200);
add_action('template_redirect',function(){
 if(!ctseo_directory()||is_admin()||is_feed())return;
 ob_start(function($html){
  if(!str_contains($html,'id="sd-search"'))return $html;
  // Keep the editable introductory paragraph and FAQs; add only the visual steps.
  $steps='<div class="ctdir-steps"><article><span class="ctdir-step-icon cthome-icon-book" aria-hidden="true"></span><h3>۱. جستجوی سالن یا آرایشگر</h3><p>شهر و خدمت موردنظرت را انتخاب کن و نتایج را ببین.</p></article><article><span class="ctdir-step-icon cthome-icon-pin" aria-hidden="true"></span><h3>۲. بررسی پروفایل و خدمات</h3><p>اطلاعات، خدمات و راه‌های دسترسی سالن یا آرایشگر را بررسی کن.</p></article><article><span class="ctdir-step-icon cthome-icon-calendar" aria-hidden="true"></span><h3>۳. انتخاب زمان در اپلیکیشن</h3><p>برای انتخاب خدمت و زمان در دسترس، وارد اپلیکیشن سیتانو شو.</p></article></div>';
  $html=preg_replace('~(<section\b[^>]*class="[^"]*ctseo-directory-guide[^\"]*"[^>]*>\s*<h2\b[^>]*>.*?</h2>\s*<p\b[^>]*>.*?</p>)~s','$1'.$steps,$html,1);
  $html=preg_replace('~(<section\b[^>]*class="[^"]*ctseo-directory-guide[^\"]*"[^>]*>)~','$1<span class="ctdir-guide-visual" aria-hidden="true"></span>',$html,1);
  $html=preg_replace_callback('~<fieldset class="sd-kind">.*?</fieldset>~s',fn($m)=>str_replace('>هنرمند</a>','>آرایشگر</a>',$m[0]),$html,1);
  $html=preg_replace('~<div class="sd-results-heading sd-results-v2">.*?</div>~s',ctseo_directory_results_html($html),$html,1);
  return $html;
 });
},-10);
function ctseo_directory_results_html($html){
 // Derive counts from the server-rendered result heading; never seed mock totals.
 if(!preg_match('~<div class="sd-results-heading sd-results-v2"><h2 id="sd-results-title">([^<]*)</h2><p>([^<]*)</p></div>~s',$html,$m))return '';
 $label=trim($m[2]);
 $ascii=strtr($label,['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٬'=>'',','=>'']);
 $total=(int)$ascii;$page=min(max(1,absint(citano_sd_request('paged'))),max(1,(int)ceil($total/12)));
 if($total)$label.=' — نمایش '.citano_sd_number(($page-1)*12+1).' تا '.citano_sd_number(min($total,$page*12));
 return '<div class="sd-results-heading sd-results-v2"><h2 id="sd-results-title">'.esc_html($label).'</h2><p class="ctdir-result-hint">برای یافتن گزینه مناسب‌تر، شهر یا خدمت را مشخص کنید.</p></div>';
}
function ctseo_directory_pagination($pages,$page){
 $pages=max(0,(int)$pages);if(!$pages)return '';$page=min(max(1,(int)$page),$pages);
 $prev_content='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m10 5 7 7-7 7"/></svg><span>قبلی</span>';
 $next_content='<span>بعدی</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5-7 7 7 7"/></svg>';
 $html='<nav class="sd-pagination" aria-label="صفحه‌بندی آرایشگاه‌ها">';
 $html.=$page>1?'<a class="ctdir-page-arrow" href="'.esc_url(add_query_arg('paged',$page-1)).'" rel="prev">'.$prev_content.'</a>':'<span class="ctdir-disabled" aria-disabled="true">'.$prev_content.'</span>';
 $numbers=array_unique(array_merge([1,$pages],range(max(1,$page-2),min($pages,$page+2))));sort($numbers);$previous=0;
 foreach($numbers as $n){
  if($previous&&$n>$previous+1)$html.='<span aria-hidden="true">…</span>';
  $html.='<a href="'.esc_url(add_query_arg('paged',$n)).'"'.($n===$page?' aria-current="page"':'').'>'.esc_html(citano_sd_number($n)).'</a>';$previous=$n;
 }
 $html.=$page<$pages?'<a class="ctdir-page-arrow" href="'.esc_url(add_query_arg('paged',$page+1)).'" rel="next">'.$next_content.'</a>':'<span class="ctdir-disabled" aria-disabled="true">'.$next_content.'</span>';
 return $html.'<span class="ctdir-pagination-meta">صفحه '.esc_html(citano_sd_number($page)).' از '.esc_html(citano_sd_number($pages)).'</span></nav>';
}
