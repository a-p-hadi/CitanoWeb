<?php
defined('ABSPATH') || exit;

$booking = home_url('/download/citano');
$cta = 'رزرو نوبت فیشیال و پاکسازی صورت';
$steps = [
    ['۱', 'بررسی پوست و شست‌وشو', 'ابتدا درباره خشکی، چربی یا حساسیت پوست و محصولاتی که استفاده می‌کنید صحبت می‌کنیم. سپس آرایش، ضدآفتاب و چربی سطح پوست با شوینده مناسب پاک می‌شود.'],
    ['۲', 'لایه‌برداری ملایم', 'اگر وضعیت پوست اجازه دهد، از محصولی متناسب با پوست برای برداشتن سلول‌های مرده سطح آن استفاده می‌شود.'],
    ['۳', 'تخلیه انتخابی جوش‌های سرسیاه', 'در صورت نیاز و با توجه به وضعیت پوست، این مرحله روی نواحی مشخصی مانند بینی یا چانه انجام می‌شود.'],
    ['۴', 'ماسک و آبرسانی', 'ماسک و مرطوب‌کننده بر اساس نیاز پوست انتخاب می‌شوند. برای مثال، در پوستی که پس از شست‌وشو احساس کشیدگی دارد، تمرکز این مرحله روی آبرسانی است.'],
];
$skin_types = [
    ['پوست خشک یا کم‌آب', 'اگر بعد از شست‌وشو پوستتان احساس کشیدگی دارد یا بخش‌هایی از آن پوسته‌پوسته می‌شود، فیشیال با تمرکز بر آبرسانی گزینه‌ای برای بررسی است.'],
    ['پوست چرب یا مختلط', 'اگر پیشانی، بینی و چانه زودتر براق می‌شوند ولی گونه‌ها خشک‌ترند، می‌توان پاکسازی را روی نواحی چرب‌تر متمرکز کرد و برای گونه‌ها از محصولات ملایم‌تر استفاده کرد.'],
    ['پوست حساس', 'اگر پوستتان با بعضی محصولات به‌راحتی قرمز می‌شود یا می‌سوزد، پیش از شروع این موضوع را مطرح کنید تا محصولات و مراحل جلسه متناسب با واکنش پوست انتخاب شوند.'],
];
$questions = [
    ['آیا تخلیه جوش سرسیاه در هر جلسه انجام می‌شود؟', 'این مرحله به وضعیت پوست و هدف شما از جلسه بستگی دارد. اگر بیشتر به‌دنبال آبرسانی هستید، می‌توان جلسه را روی شست‌وشوی ملایم، ماسک و مرطوب‌کننده متمرکز کرد.'],
    ['هر چند وقت یک‌بار می‌توان فیشیال انجام داد؟', 'فاصله جلسات به نوع فیشیال، حساسیت پوست و واکنش آن به جلسه قبل بستگی دارد. برای انتخاب فاصله مناسب، به احساسی که پوستتان در روزهای بعد از جلسه دارد هم توجه کنید.'],
    ['پیش از مراجعه چه اطلاعاتی به آرایشگر بدهم؟', 'اگر به محصول خاصی واکنش داشته‌اید، اخیراً لایه‌برداری انجام داده‌اید یا از محصولات لایه‌بردار استفاده می‌کنید، پیش از شروع اطلاع دهید. همچنین بگویید بیشتر به‌دنبال آبرسانی هستید یا می‌خواهید روی ناحیه مشخصی مثل اطراف بینی تمرکز شود.'],
];
?>
<div class="citano-hair-color citano-facial">
    <main id="main" class="chc-wrap chc-main">
        <nav class="chc-breadcrumb" aria-label="مسیر صفحه"><a href="<?php echo esc_url(home_url('/barber/')); ?>">آرایشگاه‌ها</a> / خدمات / <span aria-current="page">فیشیال و پاکسازی صورت</span></nav>
        <section class="chc-hero" aria-labelledby="facial-title">
            <div class="chc-hero-copy">
                <h1 id="facial-title">فیشیال و <span>پاکسازی صورت</span></h1>
                <p>فیشیال و پاکسازی صورت مجموعه‌ای از مراحل مراقبت از پوست است که از تمیزکردن پوست شروع می‌شود و بسته به نیاز آن می‌تواند شامل لایه‌برداری ملایم، تخلیه انتخابی جوش‌های سرسیاه، ماسک و آبرسانی باشد. اگر بعد از شست‌وشو احساس کشیدگی دارید، تمرکز جلسه می‌تواند روی آبرسانی باشد. اگر بیشتر از چربی پیشانی، بینی و چانه یا جوش‌های سرسیاه اطراف بینی ناراضی هستید، مراحل پاکسازی با توجه به همان نواحی انتخاب می‌شوند.</p>
                <a class="chc-button" href="#facial-booking"><?php echo esc_html($cta); ?></a>
            </div>
            <img class="chc-hero-image" src="<?php echo esc_url(plugins_url('facial.webp', __FILE__)); ?>" alt="استفاده از ماسک صورت در جلسهٔ فیشیال" width="580" height="455" fetchpriority="high">
        </section>
        <section class="chc-section" id="facial-steps">
            <h2>فیشیال و پاکسازی صورت چه مراحلی دارد؟</h2>
            <ol class="facial-steps" role="list">
                <?php foreach ($steps as [$number, $title, $text]) : ?>
                    <li class="chc-card"><span class="facial-step-number" aria-hidden="true"><?php echo esc_html($number); ?></span><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($text); ?></p></li>
                <?php endforeach; ?>
            </ol>
        </section>
        <section class="chc-section chc-selection" id="facial-skin-types">
            <h2>کدام نوع فیشیال برای پوست شما مناسب است؟</h2>
            <div class="chc-tips">
                <?php foreach ($skin_types as [$title, $text]) : ?>
                    <article class="chc-card"><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($text); ?></p></article>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="chc-section chc-faq" id="facial-faq">
            <h2 class="wp-block-heading cv2-title">سؤالات متداول</h2>
            <?php foreach ($questions as [$question, $answer]) : ?>
                <details><summary><?php echo esc_html($question); ?></summary><p><?php echo esc_html($answer); ?></p></details>
            <?php endforeach; ?>
        </section>
        <?php if (function_exists('citcity_city_slider')) : ?>
            <?php $city_slider = citcity_city_slider('آرایشگاه‌ها و آرایشگرها به تفکیک شهر'); ?>
            <?php if ($city_slider !== '') : ?>
                <div class="chc-section chc-city-slider"><?php echo $city_slider; ?></div>
            <?php endif; ?>
        <?php endif; ?>
        <section class="chc-section chc-selection" aria-labelledby="facial-provider-notes">
            <div class="chc-provider-grid">
                <article class="chc-card"><h3 id="facial-provider-notes">پیش از رزرو فیشیال و پاکسازی صورت</h3><p>فیشیال پایه و خدمات تکمیلی مراقبت صورت ممکن است جداگانه ارائه شوند. نوع خدمت و مواد مصرفی را با سالن بررسی کنید. اطلاعات این صفحه درباره خدمات آرایشگاهی است. برای مشکل پزشکی پوست به پزشک مراجعه کنید.</p></article>
                <article class="chc-card"><h3>چگونه نوبت را نهایی کنیم؟</h3><p>پروفایل گزینهٔ موردنظر را باز کنید، اطلاعات و نمونه‌کارها را ببینید و از مسیر دریافت نوبت وارد اپلیکیشن سیتانو شوید. خدمت و زمان در دسترس را انتخاب و جزئیات را پیش از تأیید بررسی کنید. نمایش نام در این صفحه تضمین نوبت خالی یا رتبه‌بندی کیفیت نیست.</p></article>
            </div>
            <div class="facial-booking-links">
                <a href="<?php echo esc_url(home_url('/barber/')); ?>">مشاهده فهرست کامل سالن‌ها و آرایشگرها</a>
                <a href="<?php echo esc_url($booking); ?>">دریافت اپلیکیشن مشتریان سیتانو</a>
            </div>
        </section>
        <section class="chc-section chc-booking" id="facial-booking">
            <div>
                <h2><?php echo esc_html($cta); ?></h2>
                <p>برای رزرو نوبت، بگویید چه چیزی بیشتر توجهتان را جلب کرده است؛ خشکی گونه‌ها، چربی پیشانی و بینی یا جوش‌های سرسیاه. پیش از شروع، مراحل جلسه را با توجه به هدف شما و وضعیت پوستتان انتخاب می‌کنیم.</p>
            </div>
            <a class="chc-button" href="<?php echo esc_url($booking); ?>"><?php echo esc_html($cta); ?></a>
        </section>
        <?php echo ctseo_guide_links(['all', 'how-to-book'], true); ?>
        <?php echo ctseo_service_links_panel(); ?>
    </main>
</div>
