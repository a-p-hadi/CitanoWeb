<?php
defined('ABSPATH') || exit;

$id = absint(get_query_var('citano_doctor'));
$doctor_api = function_exists('citano_pp_artist_api') ? 'citano_pp_artist_api' : 'citano_artist_api';
$doctor = $doctor_api('/doctors/' . $id . '/');
if (is_wp_error($doctor)) {
    require CITANO_PP_DIR . 'doctor-profile.php';
    return;
}

$title = sanitize_text_field($doctor['full_name'] ?? 'پزشک');
$photo = citano_api_image($doctor['photo_url'] ?? '');
$specialty = $doctor['specialty'] ?? '';
$practices = $doctor['practices'] ?? [];
$city = $practices[0]['city'] ?? '';
$bio = trim($doctor['additional_information'] ?? '');
$council = $doctor['medical_council_number'] ?? '';
require __DIR__ . '/cleaned-profile.php';
$canonical_url = function_exists('citano_pp_handle_canonical') ? 'citano_pp_handle_canonical' : 'citano_handle_canonical';
$canonical = $GLOBALS['citano_address_context']['canonical'] ?? $canonical_url(
    $doctor, add_query_arg('citano_doctor', $id, home_url('/index.php'))
);
status_header(200);
nocache_headers();
header('Cache-Control: private, no-store');
$review_account = citano_doctor_review_account();
$review_login_url = add_query_arg([
    'citano_account' => '1',
    'return_to' => '/index.php?citano_doctor=' . $id . '#cdp-review-title',
], home_url('/index.php'));
add_filter('document_title_parts', static function ($parts) use ($title) {
    $parts['title'] = $title;
    return $parts;
}, 99);
remove_action('wp_head', 'rel_canonical');
add_action('wp_head', static function () use ($canonical) {
    if ($canonical) {
        printf('<link rel="canonical" href="%s">', esc_url($canonical));
    }
});
if (function_exists('citano_pp_artist_prepare_virtual_query')) {
    citano_pp_artist_prepare_virtual_query();
} elseif (function_exists('citano_artist_prepare_virtual_query')) {
    citano_artist_prepare_virtual_query();
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class('citano-artist-design citano-doctor-layout'); ?> dir="rtl">
<?php wp_body_open(); block_template_part('header'); ?>
<main class="cdp-page">
    <section class="cdp-card cdp-hero" aria-labelledby="cdp-title">
        <div class="cdp-identity">
            <?php if ($photo) : ?>
                <img class="cdp-portrait" src="<?php echo esc_url($photo); ?>" alt="" width="144" height="144">
            <?php endif; ?>
            <div>
                <h1 id="cdp-title"><?php echo esc_html($title); ?></h1>
                <?php if ($specialty) : ?><p><?php echo esc_html($specialty); ?></p><?php endif; ?>
                <?php if ($council) : ?>
                    <p class="cdp-council"><span class="dashicons dashicons-id-alt" aria-hidden="true"></span> شماره نظام پزشکی <bdi><?php echo esc_html($council); ?></bdi></p>
                <?php endif; ?>
                <?php if ($city) : ?><p class="cdp-city"><?php echo esc_html($city); ?></p><?php endif; ?>
            </div>
        </div>
        <div class="cdp-hero-tools">
            <div class="cdp-hero-top">
                <div class="cdp-share">
                    <button type="button" class="cdp-share-button" data-cdp-share aria-label="اشتراک‌گذاری پروفایل" title="اشتراک‌گذاری پروفایل"><span class="dashicons dashicons-share" aria-hidden="true"></span></button>
                    <?php if (!empty($review_account['complete'])) : ?>
                        <button type="button" class="cdp-share-button" data-cdp-favorite="<?php echo esc_attr($id); ?>" aria-pressed="false" aria-label="علاقه‌مندی" title="علاقه‌مندی"><span aria-hidden="true">♡</span></button>
                    <?php else : ?>
                        <a class="cdp-share-button" href="<?php echo esc_url($review_login_url); ?>" aria-label="<?php echo esc_attr($review_account ? 'تکمیل پروفایل برای افزودن به علاقه‌مندی' : 'ورود برای افزودن به علاقه‌مندی'); ?>">♡</a>
                    <?php endif; ?>
                    <span class="cdp-hero-status" data-cdp-share-status role="status"></span>
                </div>
                <dl class="cdp-stats">
                    <div><dt>دنبال‌کننده</dt><dd aria-label="تعداد دنبال‌کنندگان در دسترس نیست">—</dd></div>
                    <div><dt>امتیاز</dt><dd aria-label="امتیاز ثبت نشده است"><span aria-hidden="true">★</span> —</dd></div>
                </dl>
            </div>
            <div class="cdp-actions">
                <button class="cdp-button" type="button" disabled title="نوبت‌گیری آنلاین در دسترس نیست"><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span> رزرو نوبت</button>
                <button class="cdp-button cdp-outline" type="button" disabled title="دنبال کردن آنلاین در دسترس نیست"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> دنبال کردن</button>
                <button class="cdp-button cdp-outline" type="button" disabled title="ارسال پیام آنلاین در دسترس نیست"><span class="dashicons dashicons-format-chat" aria-hidden="true"></span> پیام</button>
            </div>
        </div>
    </section>

    <div class="cdp-columns">
        <div class="cdp-side"><aside class="cdp-card cdp-practices" id="cdp-practices" aria-labelledby="cdp-practice-title">
            <h2 id="cdp-practice-title"><span class="dashicons dashicons-building" aria-hidden="true"></span> مراکز محل فعالیت</h2>
            <?php foreach ($practices as $practice) :
                $address = array_unique(array_filter([$practice['province'] ?? '', $practice['city'] ?? '', $practice['address'] ?? '']));
                $name = $practice['name'] ?? '';
                $name = preg_replace('/^آدرس و تلفن\s+/u', '', $name);
                ?>
                <details>
                    <summary><span class="cdp-practice-icon dashicons dashicons-building" aria-hidden="true"></span><span class="cdp-practice-name"><?php echo esc_html($name ?: 'محل فعالیت'); ?></span><span class="cdp-chevron dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span></summary>
                    <?php if ($address) : ?><p><?php echo esc_html(implode('، ', $address)); ?></p><?php endif; ?>
                    <?php foreach (($practice['phones'] ?? []) as $phone) :
                        $dial = preg_replace('/[^0-9+]/', '', $phone);
                        if (!$dial) { continue; } ?>
                        <p><a href="<?php echo esc_url('tel:' . $dial); ?>"><bdi dir="ltr"><?php echo esc_html($phone); ?></bdi></a></p>
                    <?php endforeach; ?>
                </details>
            <?php endforeach; ?>
            <?php if (!$practices) : ?><p class="cdp-empty">مرکز فعالی ثبت نشده است.</p><?php endif; ?>
            </aside><section class="cdp-card cdp-services">
                <h3>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3H4v5a5 5 0 0 0 10 0V3h-2M6 2v3m6-3v3M9 13v3a4 4 0 0 0 8 0v-2"/><circle cx="17" cy="12" r="2"/></svg>
                    خدمات قابل ارائه
                </h3>
                <?php if ($services) : ?>
                    <ul class="cdp-service-list" role="list">
                        <?php foreach ($services as $service) : ?>
                            <li>
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <?php if (strpos($service, 'ویزیت') !== false) : ?>
                                        <circle cx="12" cy="6" r="3.5"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2H4z"/>
                                    <?php elseif (preg_match('/جراحی|آندوسکوپی|اندوسکوپی/u', $service)) : ?>
                                        <path d="M3 21l5-7L18 4a2 2 0 0 1 3 3L11 17 3 21zm5-7 3 3m5-11 3 3"/>
                                    <?php else : ?>
                                        <rect x="4" y="6" width="16" height="14" rx="2"/><path d="M9 6V4h6v2m-6 7h6m-3-3v6"/>
                                    <?php endif; ?>
                                </svg>
                                <span><?php echo esc_html($service); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else : ?>
                    <p class="cdp-empty">فهرست خدمات ثبت نشده است.</p>
                <?php endif; ?>
                <div class="cdp-next-slot">
                    <span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
                    <span>اولین نوبت خالی</span>
                    <?php $next_slot = strtotime($doctor['next_available_at'] ?? '') ?: 0; ?>
                    <strong<?php if ($next_slot) : ?> data-cdp-date="<?php echo esc_attr($next_slot); ?>" data-cdp-weekday<?php endif; ?>><?php echo esc_html($next_slot ? wp_date('l j F', $next_slot) : 'در دسترس نیست'); ?></strong>
                </div>
            </section></div>
        <section class="cdp-card cdp-about" aria-labelledby="cdp-about-title">
            <div class="cdp-about-heading">
                <h2 id="cdp-about-title">درباره پزشک</h2>
            <?php if ($profile_social) : ?>
                <div class="cdp-about-social" role="group" aria-label="پیوندهای پزشک">
                    <?php foreach (['وب‌سایت پزشک' => 'admin-site-alt3', 'اینستاگرام' => 'instagram', 'لینکدین' => 'linkedin'] as $label => $icon) :
                        if (!isset($profile_social[$label])) { continue; }
                        ?>
                        <a class="cdp-share-button cdp-social-<?php echo esc_attr($icon); ?>" href="<?php echo esc_url($profile_social[$label]); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($label); ?>" title="<?php echo esc_attr($label); ?>">
                            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true">
                                <?php if ($icon === 'admin-site-alt3') : ?>
                                    <g fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="9.5"/><ellipse cx="12" cy="12" rx="4.5" ry="9.5"/><path d="M3 9h18M3 15h18M12 2.5v19"/></g>
                                <?php elseif ($icon === 'instagram') : ?>
                                    <g fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2.75" y="2.75" width="18.5" height="18.5" rx="5"/><circle cx="12" cy="12" r="4.1"/></g><circle cx="17.5" cy="6.5" r="1.15" fill="currentColor"/>
                                <?php else : ?>
                                    <path fill="currentColor" d="M4.7 8.1a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM3 9.6h3.4V21H3zm5.9 0h3.3v1.6c.7-1.2 1.9-1.9 3.5-1.9 3.1 0 4.5 1.8 4.5 5V21h-3.4v-6c0-1.7-.6-2.6-2-2.6-1.6 0-2.5 1-2.5 2.8V21H8.9z"/>
                                <?php endif; ?>
                            </svg>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            </div>
            <section class="cdp-inner cdp-intro">
                <h3><span class="dashicons dashicons-admin-users" aria-hidden="true"></span> معرفی پزشک</h3>
                <p><?php echo nl2br(esc_html($bio ?: 'توضیح کوتاهی ثبت نشده است.')); ?></p>
            </section>
            <section class="cdp-inner cdp-conditions">
                <h3><span class="dashicons dashicons-heart" aria-hidden="true"></span> بیماری‌های تحت درمان</h3>
                <?php if ($conditions) : ?>
                    <ul id="cdp-condition-list" tabindex="-1" class="cdp-condition-list" role="list">
                        <?php foreach ($conditions as $condition) : ?>
                            <li title="<?php echo esc_attr($condition); ?>"><?php echo esc_html($condition); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="cdp-condition-toggle" aria-controls="cdp-condition-list" aria-expanded="false" hidden>
                        <span>مشاهده همه بیماری‌ها</span>
                        <span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
                    </button>
                <?php else : ?>
                    <p class="cdp-empty">فهرست بیماری‌ها ثبت نشده است.</p>
                <?php endif; ?>
            </section>
            <div class="cdp-credentials">
                <section class="cdp-inner cdp-education">
                    <h3><span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span> تحصیلات و تخصص‌ها</h3>
                    <?php $render_profile_list($education); ?>
                    <?php foreach ($profile_links as $url => $label) : ?>
                        <p><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($label); ?></a></p>
                    <?php endforeach; ?>
                </section>
                <section class="cdp-inner">
                    <h3><span class="dashicons dashicons-awards" aria-hidden="true"></span> افتخارات و تقدیرنامه‌ها</h3>
                    <?php $render_profile_list($honors); ?>
                </section>
                <section class="cdp-inner">
                    <h3><span class="dashicons dashicons-media-document" aria-hidden="true"></span> مدارک و گواهی‌نامه‌های علمی</h3>
                    <?php $render_profile_list($qualifications); ?>
                </section>
            </div>
        </section>
    </div>
    <?php
    $portfolio_preview = $id === 16234 && ($_GET['portfolio_preview'] ?? '') === '1';
    $render_gallery = static function ($entries, $gallery_id, $heading, $unit, $empty, $direction) use ($portfolio_preview) {
        $portfolio = [];
        foreach ((array) $entries as $entry) {
            if (is_array($entry) && ($image = citano_api_image($entry['photo_url'] ?? ''))) {
                $portfolio[] = ['url' => $image, 'title' => $entry['title'] ?? ''];
            }
        }
        if ($portfolio_preview) {
            $portfolio = [];
            for ($number = 1; $number <= 8; $number++) {
                $portfolio[] = [
                    'url' => plugins_url("portfolio-preview/$number.jpg", __FILE__),
                    'title' => sprintf('عکس آزمایشی %d', $number),
                ];
            }
        }
        ?>
        <section class="cdp-card cdp-section cdp-portfolio" aria-labelledby="<?php echo esc_attr($gallery_id); ?>" data-cdp-carousel="<?php echo esc_attr($direction); ?>">
            <header class="cdp-section-heading">
                <h2 id="<?php echo esc_attr($gallery_id); ?>"><?php echo esc_html($heading); ?></h2>
                <span class="cdp-count"><span class="dashicons dashicons-format-gallery" aria-hidden="true"></span> <?php echo esc_html(number_format_i18n(count($portfolio))); ?> <?php echo esc_html($unit); ?></span>
                <button class="cdp-play" type="button" data-cdp-play aria-pressed="false" disabled>
                    <span>پخش خودکار</span><span class="cdp-round dashicons dashicons-controls-play" aria-hidden="true"></span>
                </button>
            </header>
            <?php if ($portfolio_preview) : ?>
                <p class="cdp-preview-note">پیش‌نمایش آزمایشی گالری • عکس‌های آزمایشی</p>
            <?php endif; ?>
            <div class="cdp-gallery">
                <button class="cdp-round cdp-gallery-arrow" type="button" data-cdp-prev aria-label="عکس قبلی" disabled></button>
                <div class="cdp-gallery-body">
                    <div class="cdp-gallery-track" data-cdp-track>
                        <?php if ($portfolio) : ?>
                            <?php foreach ($portfolio as $index => $item) : ?>
                                <img loading="lazy" src="<?php echo esc_url($item['url']); ?>" alt="<?php echo esc_attr($item['title'] ?: sprintf('عکس %d', $index + 1)); ?>" width="144" height="180">
                            <?php endforeach; ?>
                        <?php else : ?>
                            <?php for ($slot = 0; $slot < 5; $slot++) : ?><i aria-hidden="true"></i><?php endfor; ?>
                        <?php endif; ?>
                    </div>
                    <?php if (!$portfolio) : ?><p class="cdp-gallery-empty"><?php echo esc_html($empty); ?></p><?php endif; ?>
                </div>
                <button class="cdp-round cdp-gallery-arrow" type="button" data-cdp-next aria-label="عکس بعدی" disabled></button>
            </div>
            <div class="cdp-gallery-dots" data-cdp-dots></div>
        </section>
    <?php
    };
    $render_gallery($doctor['portfolio'] ?? [], 'cdp-portfolio-title', 'نمونه‌کارها', 'نمونه‌کار', 'نمونه‌کاری منتشر نشده است.', 'forward');
    $reviews = [];
    foreach ((array) ($doctor['reviews'] ?? []) as $review) {
        if (is_array($review) && in_array((int) ($review['rating'] ?? 0), [1, 2, 3, 4, 5], true)) {
            $reviews[] = $review;
        }
    }
    foreach (get_posts([
        'post_type' => 'citano_doctor_review',
        'post_status' => 'publish',
        'meta_key' => '_citano_doctor_id',
        'meta_value' => $id,
        'numberposts' => -1,
    ]) as $review_post) {
        $rating = (int) get_post_meta($review_post->ID, '_citano_rating', true);
        if ($rating >= 1 && $rating <= 5) {
            $reviews[] = [
                'rating' => $rating,
                'author_name' => get_post_meta($review_post->ID, '_citano_review_name', true),
                'text' => wp_strip_all_tags($review_post->post_content),
                'created_at' => gmdate('c', get_post_timestamp($review_post)),
            ];
        }
    }
    if ($portfolio_preview) {
        $reviews = [];
        foreach ([5, 5, 4, 5, 3, 5] as $index => $rating) {
            $reviews[] = [
                'rating' => $rating,
                'author_name' => sprintf('کاربر آزمایشی %d', $index + 1),
                'text' => 'متن آزمایشی برای بررسی چیدمان بخش نظرات.',
                'created_at' => sprintf('2026-11-%02d', 25 - $index),
            ];
        }
    }
    $counts = array_fill(1, 5, 0);
    foreach ($reviews as $review) {
        $counts[(int) $review['rating']]++;
    }
    $total = count($reviews);
    ?>
    <section class="cdp-card cdp-section cdp-reviews" aria-labelledby="cdp-review-title" data-cdp-reviews>
        <header class="cdp-section-heading">
            <h2 id="cdp-review-title"><span class="dashicons dashicons-format-chat" aria-hidden="true"></span> نظرات مراجعین</h2>
            <?php if (!empty($review_account['name'])) : ?>
                <button class="cdp-button cdp-review-submit-toggle" type="button" aria-controls="cdp-review-form" aria-expanded="false"><span class="dashicons dashicons-edit" aria-hidden="true"></span> ثبت نظر</button>
            <?php else : ?>
                <a class="cdp-button cdp-review-submit-toggle" href="<?php echo esc_url($review_login_url); ?>"><?php echo esc_html($review_account ? 'تکمیل پروفایل برای ثبت نظر' : 'ورود برای ثبت نظر'); ?></a>
            <?php endif; ?>
        </header>
        <?php
        $review_status = $_GET['review_status'] ?? '';
        $messages = ['published' => 'نظر شما منتشر شد.', 'login' => 'برای ثبت نظر وارد حساب سیتانو شوید.', 'profile' => 'برای ثبت نظر، پروفایل سیتانو را تکمیل کنید.', 'invalid' => 'امتیاز و متن نظر را بررسی کنید.', 'error' => 'ثبت نظر انجام نشد. دوباره تلاش کنید.'];
        if (is_string($review_status) && isset($messages[$review_status])) : ?>
            <p role="status"><?php echo esc_html($messages[$review_status]); ?></p>
        <?php endif; ?>
        <?php if (!empty($review_account['name'])) : ?>
        <form id="cdp-review-form" class="cdp-review-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" hidden>
            <h3>نظر شما</h3>
            <?php wp_nonce_field(citano_doctor_review_nonce_action($id)); ?>
            <input type="hidden" name="action" value="citano_doctor_review">
            <input type="hidden" name="doctor_id" value="<?php echo esc_attr($id); ?>">
            <div hidden><input name="review_website" tabindex="-1" autocomplete="off"></div>
            <fieldset><legend>امتیاز شما</legend><div class="cdp-review-stars">
                <?php for ($value = 5; $value >= 1; $value--) : ?>
                    <input type="radio" name="rating" id="cdp-star-<?php echo esc_attr($value); ?>" value="<?php echo esc_attr($value); ?>" required>
                    <label for="cdp-star-<?php echo esc_attr($value); ?>" aria-label="<?php echo esc_attr(sprintf('%d ستاره', $value)); ?>">★</label>
                <?php endfor; ?>
            </div></fieldset>
            <label class="cdp-review-text" for="cdp-review-text">متن نظر
                <textarea id="cdp-review-text" name="review_text" rows="2" maxlength="2000" placeholder="تجربهٔ خود را بنویسید" required></textarea>
            </label>
            <div class="cdp-review-form-actions">
                <button class="cdp-button" type="submit">ارسال نظر</button>
                <button class="cdp-button cdp-outline" type="button" data-cdp-review-cancel>انصراف</button>
            </div>
        </form>
        <?php endif; ?>
        <?php if ($portfolio_preview) : ?><p>پیش‌نمایش آزمایشی نظرات</p><?php endif; ?>
        <div class="cdp-review-grid">
            <div class="cdp-rating">
                <strong><span class="cdp-rating-star" aria-hidden="true">★</span>
                    <?php echo esc_html($total ? strtr(number_format(array_sum(array_column($reviews, 'rating')) / $total, 1, '٫', ''), ['0'=>'۰', '1'=>'۱', '2'=>'۲', '3'=>'۳', '4'=>'۴', '5'=>'۵', '6'=>'۶', '7'=>'۷', '8'=>'۸', '9'=>'۹']) : 'هنوز امتیازی ثبت نشده است'); ?>
                </strong>
                <p>بر اساس <?php echo esc_html(number_format_i18n($total)); ?> نظر</p>
                <div>
                    <?php for ($stars = 5; $stars >= 1; $stars--) :
                        $percent = $total ? 100 * $counts[$stars] / $total : 0;
                    ?>
                        <div class="cdp-rating-row">
                            <span><?php echo esc_html(number_format_i18n($stars)); ?> ستاره</span>
                            <i aria-hidden="true"><b style="width:<?php echo esc_attr((string) round($percent, 1)); ?>%"></b></i>
                            <span><?php echo esc_html(number_format_i18n($counts[$stars])); ?> (<?php echo esc_html(number_format_i18n($percent, 1)); ?>٪)</span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
            <div class="cdp-review-list">
                <?php if ($total) : ?>
                    <label class="cdp-review-sort">مرتب‌سازی:
                        <select data-cdp-review-sort><option value="newest">جدیدترین</option><option value="highest">بالاترین امتیاز</option></select>
                    </label>
                    <div data-cdp-review-items>
                        <?php foreach ($reviews as $review) :
                            $author = $review['author_name'] ?? 'کاربر';
                            $time = strtotime($review['created_at'] ?? '') ?: 0;
                            $rating = (int) $review['rating'];
                        ?>
                            <article class="cdp-review-item" data-rating="<?php echo esc_attr($rating); ?>" data-time="<?php echo esc_attr($time); ?>">
                                <span class="cdp-review-avatar dashicons dashicons-admin-users" aria-hidden="true"></span>
                                <div><strong><?php echo esc_html($author); ?></strong>
                                    <?php if ($time) : ?><small><time datetime="<?php echo esc_attr(gmdate('c', $time)); ?>" data-cdp-date="<?php echo esc_attr($time); ?>"></time></small><?php endif; ?>
                                </div>
                                <div class="cdp-review-message">
                                    <span class="cdp-rating-star" aria-label="<?php echo esc_attr(sprintf('%d از ۵ ستاره', $rating)); ?>"><?php echo esc_html(str_repeat('★', $rating)); ?></span>
                                    <p><?php echo esc_html($review['text'] ?? ''); ?></p>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <nav class="cdp-review-pages" aria-label="صفحه‌های نظرات" hidden>
                        <button type="button" data-cdp-review-prev>‹ قبلی</button>
                        <span data-cdp-review-page aria-live="polite"></span>
                        <button type="button" data-cdp-review-next>بعدی ›</button>
                    </nav>
                <?php else : ?>
                    <p class="cdp-review-empty">هنوز نظری ثبت نشده است.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php $render_gallery($doctor['education_posts'] ?? [], 'cdp-education-title', 'آموزش‌ها', 'پست', 'مطلب آموزشی منتشر نشده است.', 'reverse'); ?>
</main>
<?php block_template_part('footer-about'); wp_footer(); ?>
</body>
</html>










