<?php
defined('ABSPATH') || exit;

// Keep authenticated details out of the public profile and SEO caches.
function citano_pp_contacts($row, $resource) {
    global $wpdb;
    $phones = $row['contact_phones'] ?? [];
    if (!$phones && !empty($row['public_phone'])) $phones = [['number'=>$row['public_phone']]];
    foreach ($phones as $index => $phone) unset($phones[$index]['verified_session']);
    $cookie = defined('CITANO_WEB_SESSION_COOKIE') ? ($_COOKIE[CITANO_WEB_SESSION_COOKIE] ?? '') : '';
    if (!$phones || !is_string($cookie) || !preg_match('/^[a-f0-9]{64}$/D', $cookie)
        || !function_exists('citano_web_session_locked') || !preg_match('/^[a-f0-9-]{36}$/D', $row['id'] ?? '')) {
        return $phones;
    }
    $key = 'citano_web_' . hash('sha256', $cookie);
    $lock = substr($key, 0, 64);
    if ((string)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 4)', $lock)) !== '1') return $phones;
    try {
        [$status, $session] = citano_web_session_locked($key, 'access');
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
    if ($status !== 200 || empty($session['access_token'])) return $phones;
    [$status, $detail] = citano_web_api($resource.'/'.$row['id'].'/', 'GET', null, $session['access_token']);
    if ($status !== 200 || ($detail['id'] ?? '') !== $row['id']) return $phones;
    $verified = $detail['contact_phones'] ?? [];
    if (!$verified && !empty($detail['public_phone'])) $verified = [['number'=>$detail['public_phone']]];
    foreach ($verified as &$phone) $phone['verified_session'] = true;
    return $verified;
}

function citano_pp_phone_link($phone) {
    $number = strtr($phone['number'], array_combine(
        preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY), array_merge(range(0,9),range(0,9))));
    $dial = preg_replace('/[()\s-]/', '', $number);
    if (!empty($phone['verified_session']) && preg_match('/^\+?[0-9]{7,15}$/D', $dial)) {
        echo '<a href="tel:'.esc_attr($dial).'">'.esc_html($phone['label']??'').' <bdi dir="ltr">'.esc_html($number).'</bdi></a>';
        return;
    }
    $local = preg_replace('/^(?:\+98|0098|98)?([1-9]\d{9})$/D','0$1',$dial);
    $masked = '****';
    if (preg_match('/^0[0-9*]{10}$/D', $local)) {
        $prefix = str_starts_with($local,'09') ? 4 : 3;
        $masked = substr($local,0,$prefix).str_repeat('*',7-$prefix).substr($local,-4);
    }
    echo '<a dir="ltr" href="'.esc_url(home_url('/login')).'" onclick="event.preventDefault();this.nextElementSibling.hidden=false">'.esc_html($masked).'</a>'
        .'<span hidden role="status" dir="rtl"> برای دیدن شماره باید وارد شوید. <a href="'.esc_url(home_url('/login')).'">ورود به سیتانو</a></span>';
}
