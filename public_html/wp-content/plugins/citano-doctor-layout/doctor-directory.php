<?php
defined('ABSPATH') || exit;

function citano_doctor_directory_api($resource, $params) {
    $url = add_query_arg($params, 'https://api.citano.ir/api/v1/doctors/' . $resource);
    $key = 'citano_dr_' . md5($url);
    $cached = get_transient($key);
    if (is_array($cached)) {
        return $cached;
    }
    $response = wp_safe_remote_get($url, [
        'timeout' => 7, 'redirection' => 0, 'limit_response_size' => 1048576,
        'headers' => ['Accept' => 'application/json', 'X-Client-App' => 'citano', 'X-Client-Platform' => 'web', 'X-Client-Build' => '2'],
    ]);
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return null;
    }
    $payload = json_decode(wp_remote_retrieve_body($response), true);
    if (!isset($payload['count'], $payload['results']) || !is_array($payload['results'])) {
        return null;
    }
    set_transient($key, $payload, $resource === 'specialties/' ? HOUR_IN_SECONDS : 2 * MINUTE_IN_SECONDS);
    return $payload;
}

function citano_dr_field($key, $default = '') {
    $value = $_GET[$key] ?? '';
    return is_string($value) && trim($value) !== '' ? mb_substr(sanitize_text_field(wp_unslash($value)), 0, 100) : $default;
}

$directory = home_url('/dr/');
$query = citano_dr_field('q');
$location_list = static function ($level, $parent = '') {
    if (!function_exists('citano_directory_locations')) return [];
    $items = citano_directory_locations($level, $parent);
    return is_array($items) ? $items : [];
};
$location_match = static function ($items, $value) {
    foreach ($items as $item) {
        if ($item['id'] === $value || $item['name'] === $value) return $item;
    }
    return ['id' => '', 'name' => ''];
};
$countries = $location_list('countries');
$country = $location_match($countries, citano_dr_field('country', 'IR'))['id'];
$provinces = $country ? $location_list('provinces', $country) : [];
$province = $location_match($provinces, citano_dr_field('province', isset($_GET['country']) ? '' : 'تهران'));
$cities = $province['id'] ? $location_list('cities', $province['id']) : [];
$city_record = $location_match($cities, citano_dr_field('city', isset($_GET['country']) ? '' : 'تهران'));
$city = $city_record['name'];
$search_available = $country === 'IR' && $city_record['id'] !== '';
$specialty = absint(citano_dr_field('specialty'));
$page_size = 16;
$max_page = intdiv(100000, $page_size) + 1;
$page = min($max_page, max(1, absint(citano_dr_field('result_page'))));
$filters = ['country' => $country, 'city' => $city_record['id'], 'province' => $province['id'], 'q' => $query, 'specialty' => $specialty];
$api_filters = array_filter(['city_id' => $city_record['id'], 'q' => $query, 'specialty_id' => $specialty], static function ($value) {
    return $value !== '' && $value !== 0;
});
$specialties = citano_doctor_directory_api('specialties/', ['limit' => 500]);
$rows = $search_available ? citano_doctor_directory_api('', $api_filters + ['limit' => $page_size, 'offset' => ($page - 1) * $page_size]) : null;
$count = (int) ($rows['count'] ?? 0);
$ratings = [];
$doctor_ids = array_map('absint', array_column($rows['results'] ?? [], 'id'));
if ($doctor_ids) {
    $published_reviews = get_posts([
        'post_type' => 'citano_doctor_review',
        'post_status' => 'publish',
        'numberposts' => -1,
        'meta_query' => [['key' => '_citano_doctor_id', 'value' => $doctor_ids, 'compare' => 'IN', 'type' => 'NUMERIC']],
    ]);
    foreach ($published_reviews as $review) {
        $doctor_id = (int) get_post_meta($review->ID, '_citano_doctor_id', true);
        $rating = (int) get_post_meta($review->ID, '_citano_rating', true);
        if ($rating < 1 || $rating > 5) continue;
        $ratings[$doctor_id][] = $rating;
    }
}
$persian_digits = array_combine(range(0, 9), ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹']);
$pages = max(1, (int) ceil($count / $page_size));
if ($rows !== null && $page > $pages) {
    wp_safe_redirect(add_query_arg($filters + ['result_page' => $pages], $directory));
    exit;
}
$specialty_rows = $specialties['results'] ?? [];
for ($offset = count($specialty_rows); $offset && $offset < (int) ($specialties['count'] ?? 0); $offset = count($specialty_rows)) {
    $batch = citano_doctor_directory_api('specialties/', ['limit' => 500, 'offset' => $offset]);
    if (empty($batch['results'])) {
        break;
    }
    $specialty_rows = array_merge($specialty_rows, $batch['results']);
}
$featured_specialties = [
    'قلب', 'پوست', 'زنان', 'کودکان', 'ارتوپدی', 'چشم',
];
$remaining_specialties = array_column($specialty_rows, null, 'id');
$sidebar_specialties = [];
foreach ($featured_specialties as $term) {
    foreach ($remaining_specialties as $id => $item) {
        if (str_starts_with($item['name'], $term)) {
            $sidebar_specialties[] = $item;
            unset($remaining_specialties[$id]);
            break;
        }
    }
}
$featured_specialty_rows = $sidebar_specialties;
$sidebar_specialties = array_merge($sidebar_specialties, array_values($remaining_specialties));
$asset = static function ($file) { return plugins_url($file, __FILE__); };
$specialty_icon = static function ($name) {
    $name = str_replace(['ي', 'ك', '‌'], ['ی', 'ک', ' '], $name);
    $terms = [
        'urgent' => 'اورژانس',
        'jaw' => 'فک', 'orthotic' => 'ارتوز|پروتز|ارتوپدی فنی',
        'chiro' => 'کایروپراکتیک', 'plastic' => 'پلاستیک|زیبایی',
        'uro' => 'اورولوژی|مجاری ادرار|ادراری', 'neph' => 'نفرولوژی|کلیه',
        'optom' => 'بینایی سنجی|اپتومتری', 'audio' => 'شنوایی',
        'speech' => 'گفتار', 'mental' => 'روان', 'brain' => 'مغز|نورولوژی|اعصاب',
        'heart' => 'قلب',
        'skin' => 'پوست', 'obgyn' => 'زنان|زایمان', 'midwife' => 'مامایی',
        'child' => 'کودک|اطفال|نوزاد', 'bone' => 'ارتوپد|استخوان',
        'eye' => 'چشم', 'ent' => 'گوش|حلق', 'digest' => 'گوارش|کبد',
        'endo' => 'غدد|متابولیسم|دیابت', 'lungs' => 'ریه|تنفسی',
        'blood' => 'خون', 'oncology' => 'سرطان|انکولوژی|پرتودرمانی',
        'allergy' => 'آلرژی|ایمنی|حساسیت', 'infection' => 'عفونی',
        'rheum' => 'رومات', 'dna' => 'ژنتیک', 'path' => 'آسیب شناسی|پاتولوژی',
        'food' => 'تغذیه', 'tooth' => 'دندان', 'physio' => 'فیزیوتراپی',
        'rehab' => 'توانبخشی|توان بخشی|طب فیزیکی|کاردرمانی',
        'sport' => 'ورزشی', 'pain' => 'درد|بیهوشی',
        'work' => 'طب کار|شغلی', 'forensic' => 'پزشکی قانونی',
        'traditional' => 'سنتی|طب ایرانی', 'internal' => 'داخلی',
        'surgery' => 'جراحی', 'general' => 'عمومی',
    ];
    foreach ($terms as $icon => $pattern) {
        if (preg_match('/' . $pattern . '/u', $name)) {
            return $icon;
        }
    }
    return 'general';
};
if (function_exists('citano_pp_artist_prepare_virtual_query')) {
    citano_pp_artist_prepare_virtual_query();
}
add_filter('body_class', static function ($classes) {
    return array_values(array_diff($classes, ['home', 'blog']));
});
status_header(200);
?><!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class('citano-dr-page citano-directory-design'); ?>>
<?php wp_body_open(); block_template_part('header'); ?>
<main class="cdr-page" id="main">
    <section class="cdr-hero">
        <div><nav aria-label="مسیر صفحه"><a href="<?php echo esc_url(home_url('/')); ?>">خانه</a> ‹ پزشکی</nav>
        <h1>جست‌وجوی پزشکان</h1>
        <p>با نام پزشک یا تخصص جست‌وجو کنید و اطلاعات مطب و نوبت‌ها را ببینید.</p></div>
        <?php if (is_file(__DIR__ . '/doctor-search-hero-transparent.png')) : ?><img src="<?php echo esc_url($asset('doctor-search-hero-transparent.png')); ?>" alt="" width="230" height="127"><?php endif; ?>
    </section>
    <form id="cdr-search" class="cdr-panel cdr-search" action="<?php echo esc_url($directory); ?>" method="get">
        <div class="cdr-search-top">
            <label>عبارت جست‌وجو<span class="cdr-field cdr-query-field"><span class="dashicons dashicons-search" aria-hidden="true"></span><input name="q" value="<?php echo esc_attr($query); ?>" placeholder="مثلاً دکتر قنبریان یا قلب و عروق" maxlength="100"></span></label>
            <label>تخصص پزشکی<span class="cdr-field"><span class="dashicons dashicons-screenoptions" aria-hidden="true"></span><select name="specialty"><option value="0">همه تخصص‌ها</option>
                <?php foreach ($specialty_rows as $item) : ?><option value="<?php echo esc_attr($item['id']); ?>" <?php selected($specialty, $item['id']); ?>><?php echo esc_html($item['name']); ?></option><?php endforeach; ?>
            </select></span></label>
            <button class="cdr-primary" type="submit"><span class="dashicons dashicons-search" aria-hidden="true"></span> جست‌وجو</button>
        </div>
        <div class="cdr-location" data-cdr-locations="<?php echo esc_url(rest_url('citano/v1/directory-locations')); ?>">
            <strong><span class="dashicons dashicons-location-alt" aria-hidden="true"></span> محدودهٔ جست‌وجو</strong>
            <?php foreach ([
                'country' => ['کشور', $countries, $country],
                'province' => ['استان', $provinces, $province['id']],
                'city' => ['شهر', $cities, $city_record['id']],
            ] as $field => [$label, $options, $selection]) : ?>
                <label><?php echo esc_html($label); ?> <select name="<?php echo esc_attr($field); ?>">
                    <option value="">انتخاب <?php echo esc_html($label); ?></option>
                    <?php foreach ($options as $option) : ?>
                        <option value="<?php echo esc_attr($option['id']); ?>" <?php selected($selection, $option['id']); ?>><?php echo esc_html($option['name']); ?></option>
                    <?php endforeach; ?>
                </select></label>
            <?php endforeach; ?>
            <a href="<?php echo esc_url($directory); ?>">پاک‌کردن فیلترها</a>
        </div>
        <p data-cdr-location-status role="status"></p>
    </form>
    <div class="cdr-columns">
        <aside class="cdr-panel cdr-sidebar">
            <h2>تخصص‌های پزشکی</h2>
            <a <?php if (!$specialty) echo 'aria-current="true"'; ?> href="<?php echo esc_url(add_query_arg(array_replace($filters, ['specialty' => 0]), $directory)); ?>"><img class="cdr-specialty-icon" src="<?php echo esc_url($asset('specialty-icons/all.svg')); ?>" width="24" height="24" alt=""> همه تخصص‌ها</a>
            <div class="cdr-specialty-list">
            <?php foreach ($sidebar_specialties as $item) : ?>
                <a <?php if ($specialty === (int) $item['id']) echo 'aria-current="true"'; ?> href="<?php echo esc_url(add_query_arg(array_replace($filters, ['specialty' => $item['id']]), $directory)); ?>"><img class="cdr-specialty-icon" src="<?php echo esc_url($asset('specialty-icons/' . $specialty_icon($item['name']) . '.svg')); ?>" width="24" height="24" alt=""> <?php echo esc_html($item['name']); ?></a>
            <?php endforeach; ?>
            </div>
        </aside>
        <section aria-labelledby="cdr-results">
            <header class="cdr-results-heading"><h2 id="cdr-results">پزشکان <?php echo esc_html($city); ?></h2>
                <?php if ($rows !== null) : ?><span><?php echo esc_html(number_format_i18n($count)); ?> پزشک</span><?php endif; ?>
            </header>
            <?php if ($rows === null || !$rows['results']) : ?>
                <?php
                $message = $rows === null ? 'فهرست پزشکان در دسترس نیست. دوباره تلاش کنید.' : 'پزشکی با این فیلترها پیدا نشد.';
                if (!$countries) $message = 'فهرست مکان‌ها در دسترس نیست. دوباره تلاش کنید.';
                elseif ($country && $country !== 'IR') $message = 'فهرست پزشکان فعلاً فقط برای ایران در دسترس است.';
                elseif (!$search_available) $message = 'کشور، استان و شهر را انتخاب کنید.';
                ?>
                <p class="cdr-panel cdr-empty"><?php echo esc_html($message); ?></p>
            <?php else : ?>
                <div class="cdr-results<?php if (count($rows['results']) === $page_size) echo ' cdr-results-full'; ?>">
                <?php foreach ($rows['results'] as $doctor) :
                    $practice = $doctor['practices'][0] ?? [];
                    $photo = function_exists('citano_api_image') ? citano_api_image($doctor['photo_url'] ?? '') : '';
                    $practice_name = preg_replace('/^آدرس و تلفن\s+/u', '', $practice['name'] ?? '');
                    $location = implode('، ', array_unique(array_filter([$practice['city'] ?? '', $practice_name])));
                    $doctor_ratings = $ratings[(int) $doctor['id']] ?? [];
                    $review_count = count($doctor_ratings);
                ?>
                    <article class="cdr-panel cdr-doctor">
                        <div class="cdr-doctor-info">
                            <?php if ($photo) : ?><img src="<?php echo esc_url($photo); ?>" alt="" width="70" height="70" loading="lazy"><?php else : ?><span class="cdr-avatar dashicons dashicons-admin-users" aria-hidden="true"></span><?php endif; ?>
                            <div><h3><a class="cdr-doctor-profile" href="<?php echo esc_url(add_query_arg('citano_doctor', absint($doctor['id']), home_url('/index.php'))); ?>"><?php echo esc_html($doctor['full_name']); ?></a></h3><p><?php echo esc_html($doctor['specialty'] ?? ''); ?></p>
                            <?php if ($location) : ?><small><span class="dashicons dashicons-location-alt" aria-hidden="true"></span> <?php echo esc_html($location); ?></small><?php endif; ?></div>
                            <div class="cdr-doctor-rating">
                                <?php if ($review_count) : ?>
                                    <strong><span aria-hidden="true">★</span> <?php echo esc_html(strtr(number_format(array_sum($doctor_ratings) / $review_count, 1, '٫', ''), $persian_digits)); ?></strong>
                                    <small><?php echo esc_html(strtr((string) $review_count, $persian_digits)); ?> نظر</small>
                                <?php else : ?>
                                    <small class="cdr-unrated">بدون امتیاز</small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="cdr-doctor-actions">
                            <span class="cdr-slot"><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span> زمان خالی در دسترس نیست</span>
                            <button class="cdr-primary cdr-booking-button" type="button" popovertarget="cdr-booking-notice"><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span> رزرو نوبت</button>
                        </div>
                    </article>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($pages > 1) : ?>
                <nav class="cdr-pagination" aria-label="صفحه‌های نتایج">
                    <?php if ($page > 1) : ?><a href="<?php echo esc_url(add_query_arg($filters + ['result_page' => $page - 1], $directory)); ?>">قبلی</a><?php else : ?><span class="cdr-page-disabled" aria-disabled="true">قبلی</span><?php endif; ?>
                    <span>صفحه <?php echo esc_html(number_format_i18n($page)); ?> از <?php echo esc_html(number_format_i18n($pages)); ?></span>
                    <?php if ($page < $pages && $page < $max_page) : ?><a href="<?php echo esc_url(add_query_arg($filters + ['result_page' => $page + 1], $directory)); ?>">بعدی</a><?php else : ?><span class="cdr-page-disabled" aria-disabled="true">بعدی</span><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    </div>
    <section class="cdr-discover" aria-label="روش‌های جست‌وجوی پزشک">
        <section class="cdr-discover-cities" aria-labelledby="cdr-city-title">
            <header><h2 id="cdr-city-title"><span class="dashicons dashicons-location-alt" aria-hidden="true"></span> انتخاب بر اساس شهر</h2><a href="#cdr-search">همهٔ شهرها <span aria-hidden="true">‹</span></a></header>
            <div class="hc-city-slider cdr-shared-city-slider"><div class="hc-city-slider-window">
        <div class="hc-city-viewport"><div class="hc-city-track">
                            <article class="hc-city-slide" data-city-name="اصفهان">
                                            <div class="hc-city-art" style="--hc-city-x:0%;--hc-city-y:0%;"><span>سی‌وسه‌پل</span></div>
                                        <div class="hc-city-slide-body"><h3>اصفهان</h3><a href="<?php echo esc_url(add_query_arg(['country'=>'IR','city'=>'اصفهان','province'=>'اصفهان'], $directory) . '#cdr-results'); ?>">مشاهده پزشکان</a></div>
                </article>
                            <article class="hc-city-slide" data-city-name="تهران">
                                            <div class="hc-city-art" style="--hc-city-x:48.02%;--hc-city-y:0%;"><span>برج آزادی</span></div>
                                        <div class="hc-city-slide-body"><h3>تهران</h3><a href="<?php echo esc_url(add_query_arg(['country'=>'IR','city'=>'تهران','province'=>'تهران'], $directory) . '#cdr-results'); ?>">مشاهده پزشکان</a></div>
                </article>
                            <article class="hc-city-slide" data-city-name="شیراز">
                                            <div class="hc-city-art" style="--hc-city-x:96.04%;--hc-city-y:0%;"><span>حافظیه</span></div>
                                        <div class="hc-city-slide-body"><h3>شیراز</h3><a href="<?php echo esc_url(add_query_arg(['country'=>'IR','city'=>'شیراز','province'=>'فارس'], $directory) . '#cdr-results'); ?>">مشاهده پزشکان</a></div>
                </article>
                            <article class="hc-city-slide" data-city-name="مشهد">
                                            <div class="hc-city-art" style="--hc-city-x:0%;--hc-city-y:50%;"><span>حرم امام رضا</span></div>
                                        <div class="hc-city-slide-body"><h3>مشهد</h3><a href="<?php echo esc_url(add_query_arg(['country'=>'IR','city'=>'مشهد','province'=>'خراسان رضوی'], $directory) . '#cdr-results'); ?>">مشاهده پزشکان</a></div>
                </article>
                            <article class="hc-city-slide" data-city-name="تبریز">
                                            <div class="hc-city-art" style="--hc-city-x:48.02%;--hc-city-y:50%;"><span>ائل‌گلی</span></div>
                                        <div class="hc-city-slide-body"><h3>تبریز</h3><a href="<?php echo esc_url(add_query_arg(['country'=>'IR','city'=>'تبریز','province'=>'آذربایجان شرقی'], $directory) . '#cdr-results'); ?>">مشاهده پزشکان</a></div>
                </article>
                            <article class="hc-city-slide" data-city-name="اهواز">
                                            <div class="hc-city-art" style="--hc-city-x:96.04%;--hc-city-y:50%;"><span>پل سفید</span></div>
                                        <div class="hc-city-slide-body"><h3>اهواز</h3><a href="<?php echo esc_url(add_query_arg(['country'=>'IR','city'=>'اهواز','province'=>'خوزستان'], $directory) . '#cdr-results'); ?>">مشاهده پزشکان</a></div>
                </article>
                            <article class="hc-city-slide" data-city-name="ساری">
                                            <div class="hc-city-art" style="--hc-city-x:0%;--hc-city-y:100%;"><span>برج ساعت</span></div>
                                        <div class="hc-city-slide-body"><h3>ساری</h3><a href="<?php echo esc_url(add_query_arg(['country'=>'IR','city'=>'ساری','province'=>'مازندران'], $directory) . '#cdr-results'); ?>">مشاهده پزشکان</a></div>
                </article>
                            <article class="hc-city-slide" data-city-name="کرج">
                                            <div class="hc-city-art" style="--hc-city-x:48.02%;--hc-city-y:100%;"><span>عمارت تاریخی</span></div>
                                        <div class="hc-city-slide-body"><h3>کرج</h3><a href="<?php echo esc_url(add_query_arg(['country'=>'IR','city'=>'کرج','province'=>'البرز'], $directory) . '#cdr-results'); ?>">مشاهده پزشکان</a></div>
                </article>
                            <article class="hc-city-slide" data-city-name="ارومیه">
                                            <div class="hc-city-art" style="--hc-city-x:96.04%;--hc-city-y:100%;"><span>بنای تاریخی</span></div>
                                        <div class="hc-city-slide-body"><h3>ارومیه</h3><a href="<?php echo esc_url(add_query_arg(['country'=>'IR','city'=>'ارومیه','province'=>'آذربایجان غربی'], $directory) . '#cdr-results'); ?>">مشاهده پزشکان</a></div>
                </article>
                    </div></div>
        <button type="button" class="hc-city-arrow hc-city-prev" aria-label="شهر قبلی" hidden>›</button>
        <button type="button" class="hc-city-arrow hc-city-next" aria-label="شهر بعدی" hidden>‹</button>
    </div>
    <div class="hc-city-slider-foot">
        <div class="hc-city-dots" role="group" aria-label="انتخاب شهر"></div>
        <span class="hc-city-position"></span>
    </div>
    </div></section>
        <section class="cdr-discover-specialties" aria-labelledby="cdr-specialty-title">
            <h2 id="cdr-specialty-title"><img src="<?php echo esc_url($asset('featured-heading.png')); ?>" alt=""> تخصص‌های مختلف</h2>
            <div>
                <?php foreach ($featured_specialty_rows as $item) : ?>
                    <a href="<?php echo esc_url(add_query_arg(array_replace($filters, ['q' => '', 'specialty' => $item['id']]), $directory) . '#cdr-results'); ?>">
                        <img src="<?php echo esc_url($asset('featured-' . $specialty_icon($item['name']) . '.png')); ?>" alt="" width="48" height="48">
                        <?php echo esc_html(['heart'=>'قلب و عروق','skin'=>'پوست و مو','obgyn'=>'زنان و زایمان','child'=>'کودکان','bone'=>'ارتوپدی','eye'=>'چشم‌پزشکی'][$specialty_icon($item['name'])] ?? $item['name']); ?><span aria-hidden="true">‹</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="cdr-discover-symptoms" aria-labelledby="cdr-symptoms-title">
            <h2 id="cdr-symptoms-title"><img src="<?php echo esc_url($asset('symptoms-case.png')); ?>" alt=""> علائم بیماری‌ها</h2>
            <form action="<?php echo esc_url($directory . '#cdr-results'); ?>" method="get">
                <?php foreach (['country', 'province', 'city'] as $field) : ?>
                    <input type="hidden" name="<?php echo esc_attr($field); ?>" value="<?php echo esc_attr($filters[$field]); ?>">
                <?php endforeach; ?>
                <div class="cdr-symptom-input"><button type="submit" aria-label="جست‌وجوی علائم"><span class="dashicons dashicons-search" aria-hidden="true"></span></button><input type="search" name="q" aria-label="عبارت جست‌وجوی علائم" placeholder="مثلاً سردرد یا کمردرد" maxlength="100" required></div>
            </form>
            <div class="cdr-symptom-links">
                <?php foreach (['سردرد', 'کمردرد', 'ریزش مو', 'درد مفاصل', 'سرفه', 'تپش قلب'] as $symptom) : ?>
                    <a href="<?php echo esc_url(add_query_arg(array_replace($filters, ['q' => $symptom, 'specialty' => 0]), $directory) . '#cdr-results'); ?>"><?php echo esc_html($symptom); ?></a>
                <?php endforeach; ?>
            </div>
        </section>
    </section>
</main>
<div id="cdr-booking-notice" class="cdr-booking-notice" popover role="dialog" aria-labelledby="cdr-booking-message" dir="rtl">
    <p id="cdr-booking-message">نوبت خالی برای رزرو در دسترس نیست.</p>
    <button class="cdr-primary" type="button" popovertarget="cdr-booking-notice" popovertargetaction="hide" autofocus>بستن</button>
</div>
<?php block_template_part('footer-about'); wp_footer(); ?>
</body>
</html>
