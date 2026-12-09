<?php
defined('ABSPATH') || exit;

$booking = home_url('/download/citano');
$cta = 'رزرو نوبت کراتین مو';
$steps = [
    ['۱', 'بررسی مو و انتخاب روش', 'آرایشگر حالت طبیعی مو، وضعیت ساقه و سابقه رنگ، دکلره یا صافی را بررسی می‌کند. در همین مرحله درباره میزان صافی موردنظرتان صحبت می‌کنید.'],
    ['۲', 'آماده‌سازی و موادگذاری', 'مو طبق دستور محصول آماده می‌شود و مواد روی دسته‌های مو پخش می‌شوند.'],
    ['۳', 'خشک‌کردن و اتوکشی', 'بسته به روش انتخابی، مو خشک و دسته‌به‌دسته اتوکشی می‌شود. در پایان، آرایشگر زمان اولین شست‌وشو و روش مراقبت متناسب با محصول را توضیح می‌دهد.'],
];
$hair_types = [
    ['موهای موج‌دار و وز', 'اگر هدف اصلی‌تان کم‌شدن وز است، بگویید دوست دارید موج مو تا چه اندازه باقی بماند. میزان تغییر حالت مو به روش انتخابی و ویژگی‌های موهایتان بستگی دارد.'],
    ['موهای فر', 'کراتین می‌تواند فرها را بازتر و مو را صاف‌تر کند. اگر حفظ حالت فر برایتان مهم است، پیش از رزرو درباره نتیجه‌ای که روش انتخابی روی فر موهایتان دارد سؤال کنید.'],
    ['موهای رنگ‌شده یا دکلره‌شده', 'سابقه روشن‌کردن مو و وضعیت ساقه در انتخاب روش تأثیر دارند. اگر نوک و ساقه مو شکننده‌اند یا بعضی قسمت‌ها چند بار دکلره شده‌اند، بهتر است امکان انجام کراتین پیش از رزرو قطعی بررسی شود.'],
];
$questions = [
    ['آیا کراتین مو باعث صافی کامل می‌شود؟', 'میزان صافی به حالت اولیه مو، محصول و روش اجرا بستگی دارد. ممکن است موهای موج‌دار صاف‌تر دیده شوند و در موهای فر بخشی از حالت طبیعی باقی بماند. پیش از شروع، مشخص کنید که هدفتان بیشتر کاهش وز است یا صافی محسوس.'],
    ['ماندگاری کراتین مو چقدر است؟', 'ماندگاری به نوع محصول، دفعات شست‌وشو و مراقبت بعد از جلسه بستگی دارد. اثر کراتین به‌تدریج کمتر می‌شود و موهای تازه‌روییده از ریشه با حالت طبیعی خود رشد می‌کنند.'],
    ['هزینه کراتین مو چطور مشخص می‌شود؟', 'هزینه به بلندی و حجم مو و میزان مواد موردنیاز بستگی دارد. برای برآورد اولیه، می‌توانید هنگام رزرو عکسی از موهایتان بفرستید که بلندی و حجم آن مشخص باشد.'],
];
?>
<div class="citano-hair-color citano-keratin">
    <main id="main" class="chc-wrap chc-main">
        <nav class="chc-breadcrumb" aria-label="مسیر صفحه"><a href="<?php echo esc_url(home_url('/barber/')); ?>">آرایشگاه‌ها</a> / خدمات / <span aria-current="page">کراتین مو</span></nav>
        <section class="chc-hero" aria-labelledby="keratin-title">
            <div class="chc-hero-copy">
                <h1 id="keratin-title">کراتین <span>مو</span></h1>
                <p>کراتین مو یکی از خدمات آرایشگاهی برای کاهش وز و صاف‌تر دیده‌شدن موهاست. در این روش، مواد کراتین روی ساقه مو قرار می‌گیرند و بسته به محصول، با حرارت تثبیت می‌شوند. نتیجه می‌تواند از کم‌شدن وز و مرتب‌تر شدن موج‌ها تا صاف‌تر شدن محسوس مو متفاوت باشد. اگر می‌خواهید موهایتان راحت‌تر حالت بگیرد و بخشی از موج طبیعی آن حفظ شود، پیش از شروع درباره میزان صافی دلخواهتان با آرایشگر صحبت کنید.</p>
                <a class="chc-button" href="#keratin-booking"><?php echo esc_html($cta); ?></a>
            </div>
            <img class="chc-hero-image" src="<?php echo esc_url(plugins_url('keratin.webp', __FILE__)); ?>" alt="فضای سالن آرایش با صندلی‌های فیروزه‌ای" width="583" height="411" fetchpriority="high">
        </section>
        <section class="chc-section" id="keratin-steps">
            <h2>کراتین مو چطور انجام می‌شود؟</h2>
            <ol class="chc-tips keratin-steps" role="list">
                <?php foreach ($steps as [$number, $title, $text]) : ?>
                    <li class="chc-card"><span class="keratin-step-number" aria-hidden="true"><?php echo esc_html($number); ?></span><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($text); ?></p></li>
                <?php endforeach; ?>
            </ol>
        </section>
        <section class="chc-section chc-selection" id="keratin-hair-types">
            <h2>نتیجه کراتین روی انواع مو</h2>
            <div class="chc-tips">
                <?php foreach ($hair_types as [$title, $text]) : ?>
                    <article class="chc-card"><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($text); ?></p></article>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="chc-section keratin-care" id="keratin-aftercare">
            <h2>مراقبت بعد از کراتین مو</h2>
            <p>زمان اولین شست‌وشو و انتخاب شامپو به محصولی که استفاده شده بستگی دارد. دستور مراقبت را در پایان جلسه بپرسید تا بدانید چه زمانی می‌توانید موهایتان را بشویید و چطور در خانه حالت بدهید. اگر قصد دارید موهایتان را رنگ یا دکلره کنید، از ابتدا مطرح کنید تا ترتیب انجام خدمات مشخص شود.</p>
        </section>
        <?php if (function_exists('citcity_city_slider')) : ?>
            <?php $city_slider = citcity_city_slider('آرایشگاه‌ها و آرایشگرها به تفکیک شهر'); ?>
            <?php if ($city_slider !== '') : ?>
                <div class="chc-section chc-city-slider"><?php echo $city_slider; ?></div>
            <?php endif; ?>
        <?php endif; ?>
        <section class="chc-section chc-provider-notes" aria-labelledby="keratin-provider-notes">
            <div class="chc-provider-grid">
                <article class="chc-card"><h3 id="keratin-provider-notes">پیش از رزرو کراتین مو</h3><p>پیش از انتخاب، وضعیت فعلی مو، سابقه رنگ و مواد مصرفی را با ارائه‌دهنده در میان بگذارید. قیمت، مدت انجام و امکان ارائه خدمت را از اطلاعات پروفایل و هماهنگی با سالن بررسی کنید.</p></article>
                <article class="chc-card"><h3>چگونه نوبت را نهایی کنیم؟</h3><p>پروفایل گزینهٔ موردنظر را باز کنید، اطلاعات و نمونه‌کارها را ببینید و از مسیر دریافت نوبت وارد اپلیکیشن سیتانو شوید. خدمت و زمان در دسترس را انتخاب و جزئیات را پیش از تأیید بررسی کنید. نمایش نام در این صفحه تضمین نوبت خالی یا رتبه‌بندی کیفیت نیست.</p></article>
            </div>
            <div class="chc-provider-actions">
                <a class="chc-button" href="<?php echo esc_url(home_url('/barber/')); ?>">مشاهده فهرست کامل سالن‌ها و آرایشگرها</a>
                <a class="chc-button chc-provider-app" href="<?php echo esc_url($booking); ?>">دریافت اپلیکیشن مشتریان سیتانو</a>
            </div>
        </section>
        <section class="chc-section chc-faq" id="keratin-faq">
            <h2 class="wp-block-heading cv2-title">سؤالات متداول</h2>
            <?php foreach ($questions as [$question, $answer]) : ?>
                <details><summary><?php echo esc_html($question); ?></summary><p><?php echo esc_html($answer); ?></p></details>
            <?php endforeach; ?>
        </section>
        <section class="chc-section chc-booking" id="keratin-booking">
            <div><h2><?php echo esc_html($cta); ?></h2><p>هنگام رزرو بگویید چه نتیجه‌ای می‌خواهید، از کم‌شدن وز و حفظ بخشی از موج طبیعی تا صاف‌تر شدن مو. اگر موهایتان را رنگ، دکلره یا صاف کرده‌اید، این موضوع را هم مطرح کنید تا پیش از شروع درباره روش مناسب، نتیجه قابل انتظار و هزینه صحبت کنیم.</p></div>
            <a class="chc-button" href="<?php echo esc_url($booking); ?>"><?php echo esc_html($cta); ?></a>
        </section>
        <?php echo ctseo_guide_links(['all', 'how-to-book'], true, true); ?>
        <section class="ctseo-local-nav beard-service-links">
            <h2>انتخاب خدمت آرایشگاهی</h2>
            <?php echo ctseo_landing_nav('service'); ?>
        </section>
    </main>
</div>
