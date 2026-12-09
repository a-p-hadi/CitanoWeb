<?php
defined('ABSPATH') || exit;

$booking = home_url('/download/citano');
$cta = 'رزرو نوبت کوتاهی موی کودک';
$services = [
    ["مرتب‌کردن چتری و دور صورت","موهای جلوی سر کوتاه یا به طرفین فرم داده می‌شوند تا جلوی چشم نیایند. این گزینه برای زمانی مناسب است که از بلندی بقیه موها راضی هستید."],
    ["کوتاهی با حفظ بلندی","نوک مو و قسمت‌هایی که از فرم خارج شده‌اند مرتب می‌شوند. اگر می‌خواهید مو همچنان قابل بستن یا بافتن باشد، پیش از شروع حداقل بلندی دلخواهتان را مشخص کنید."],
    ["مدل کوتاه با قیچی یا ماشین","می‌توان دور گوش و پشت گردن را کوتاه‌تر کرد و بالای سر را کمی بلندتر نگه داشت یا مو را یکدست کوتاه کرد. اگر کودک از صدای ماشین خوشش نمی‌آید، درباره امکان اجرای مدل با قیچی صحبت کنید."],
    ["فرم‌دهی موی فر و موج‌دار","برای تعیین بلندی، حالت مو در زمان خشک‌بودن را هم در نظر می‌گیریم. این موضوع به‌ویژه در کوتاهی چتری و موهای اطراف صورت اهمیت دارد، چون فرها بعد از خشک‌شدن ممکن است کوتاه‌تر دیده شوند."],
];
$questions = [
    ["آیا می‌توان فقط چتری یا دور گوش را کوتاه کرد؟","بله. اگر فرم کلی مو را دوست دارید، می‌توانید فقط برای مرتب‌کردن چتری، دور گوش یا پشت گردن نوبت بگیرید."],
    ["آیا برای کوتاهی باید موهای کودک خیس شود؟","این موضوع به جنس مو و مدل انتخابی بستگی دارد. اگر کودک از اسپری آب خوشش نمی‌آید، از ابتدا بگویید تا امکان کوتاهی روی موی خشک بررسی شود."],
    ["اگر کودک وسط کوتاهی خسته یا بی‌قرار شود، چه می‌شود؟","می‌توانیم مکث کنیم و وقتی کودک آماده بود ادامه بدهیم. اگر ادامه‌دادن برایش سخت باشد، با هماهنگی شما روی بخش‌های ضروری‌تر، مثل مرتب‌کردن موهای جلوی چشم، تمرکز می‌کنیم."],
];
?>
<div class="citano-hair-color citano-kids">
    <main id="main" class="chc-wrap chc-main">
        <nav class="chc-breadcrumb" aria-label="مسیر صفحه"><a href="<?php echo esc_url(home_url('/barber/')); ?>">آرایشگاه‌ها</a> / خدمات / <span aria-current="page">کوتاهی موی کودک</span></nav>
        <section class="chc-hero" aria-labelledby="kids-title">
            <div class="chc-hero-copy">
                <h1 id="kids-title">کوتاهی <span>موی کودک</span></h1>
                <p>در کوتاهی موی کودک، بلندی و فرم مو با توجه به حالت طبیعی آن و نیازهای روزمره کودک تنظیم می‌شود. گاهی کافی است چتری کمی کوتاه شود تا مو جلوی چشم نیاید یا موهای دور گوش و پشت گردن مرتب شوند. اگر مدل تازه‌ای می‌خواهید، می‌توان بلندی مو را طوری انتخاب کرد که شانه‌کردن آن راحت باشد یا همچنان بتوانید مو را پشت سر ببندید. پیش از شروع، درباره مقدار کوتاهی و نحوه انجام آن با شما و، در صورت تمایل، با خود کودک صحبت می‌کنیم.</p>
                <a class="chc-button" href="#kids-booking"><?php echo esc_html($cta); ?></a>
            </div>
            <img class="chc-hero-image" src="<?php echo esc_url(plugins_url('kids-haircut.webp', __FILE__)); ?>" alt="آرایشگر در حال کوتاه‌کردن موی کودک در حضور مادر" width="1536" height="1024" fetchpriority="high">
        </section>
        <section class="chc-section" aria-labelledby="kids-services-title">
            <h2 id="kids-services-title">انواع کوتاهی موی کودک</h2>
            <div class="beard-carousel">
                <div class="beard-carousel-track" id="kids-services" tabindex="0" aria-label="کارت‌های خدمات کوتاهی موی کودک">
                    <?php foreach ($services as [$title, $text]) : ?>
                        <article class="chc-card"><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($text); ?></p></article>
                    <?php endforeach; ?>
                </div>
                <div class="beard-controls" hidden>
                    <button class="beard-prev" type="button" aria-label="خدمت قبلی" aria-controls="kids-services"></button>
                    <button class="beard-next" type="button" aria-label="خدمت بعدی" aria-controls="kids-services"></button>
                    <div class="beard-dots" aria-label="انتخاب خدمت">
                        <?php foreach ($services as [$title]) : ?>
                            <button type="button" aria-label="<?php echo esc_attr($title); ?>" aria-controls="kids-services"></button>
                        <?php endforeach; ?>
                    </div>
                    <button class="beard-autoplay" type="button" aria-pressed="false" aria-controls="kids-services">پخش خودکار</button>
                </div>
            </div>
        </section>
        <div class="chc-section kids-advice">
            <section class="chc-card"><h2>چطور مدل مناسبی برای کودک انتخاب کنیم؟</h2><p>از عادت‌های روزمره کودک شروع کنید. اگر معمولاً موهایش را می‌بندد، مدلی انتخاب کنید که جلوی مو به پشت سر برسد. اگر دوست دارد موهایش باز بماند، درباره بلندی چتری و موهای اطراف صورت تصمیم بگیرید. اگر کودک مدل خاصی را دوست دارد، می‌توانید عکس آن را همراه بیاورید و پیش از شروع مشخص کنید کدام بخش مدل، مثل چتری یا بلندی روی گوش، برایش مهم‌تر است.</p></section>
            <section class="chc-card"><h2>اولین کوتاهی موی کودک</h2><p>پیش از مراجعه، با چند جمله ساده توضیح دهید که قرار است چه اتفاقی بیفتد. مثلاً بگویید آرایشگر اول موها را شانه می‌کند و بعد کمی از نوک آن‌ها را می‌گیرد. اگر کودک با صدای ماشین، اسپری آب یا پوشیدن پیش‌بند راحت نیست، این موضوع را هنگام رزرو یا پیش از شروع بگویید تا بتوانیم ترتیب مراحل را با توجه به راحتی او تنظیم کنیم. اگر دوست دارید دسته‌ای از موی اولین کوتاهی را به یادگار ببرید، از قبل اطلاع دهید.</p></section>
        </div>
        <?php if (function_exists('citcity_city_slider')) : ?>
            <?php $city_slider = citcity_city_slider('آرایشگاه‌ها و آرایشگرها به تفکیک شهر'); ?>
            <?php if ($city_slider !== '') : ?>
                <div class="chc-section chc-city-slider"><?php echo $city_slider; ?></div>
            <?php endif; ?>
        <?php endif; ?>
        <section class="chc-section chc-provider-notes" aria-labelledby="kids-provider-notes">
            <div class="chc-provider-grid">
                <article class="chc-card"><h3 id="kids-provider-notes">پیش از رزرو کوتاهی موی کودک</h3><p>برای هماهنگی نوبت کودک، پیش از مراجعه درباره سن کودک، مدت خدمت و همراهی والد با سالن هماهنگ کنید. وجود این خدمت در فهرست، به معنی تأیید زمان خالی نیست.</p></article>
                <article class="chc-card"><h3>چگونه نوبت را نهایی کنیم؟</h3><p>پروفایل گزینهٔ موردنظر را باز کنید، اطلاعات و نمونه‌کارها را ببینید و از مسیر دریافت نوبت وارد اپلیکیشن سیتانو شوید. خدمت و زمان در دسترس را انتخاب و جزئیات را پیش از تأیید بررسی کنید. نمایش نام در این صفحه تضمین نوبت خالی یا رتبه‌بندی کیفیت نیست.</p></article>
            </div>
            <div class="chc-provider-actions">
                <a class="chc-button" href="<?php echo esc_url(home_url('/barber/')); ?>">مشاهده فهرست کامل سالن‌ها و آرایشگرها</a>
                <a class="chc-button chc-provider-app" href="<?php echo esc_url($booking); ?>">دریافت اپلیکیشن مشتریان سیتانو</a>
            </div>
        </section>
        <section class="chc-section chc-faq" id="kids-faq">
            <h2 class="wp-block-heading cv2-title">سؤالات متداول</h2>
            <?php foreach ($questions as [$question, $answer]) : ?>
                <details><summary><?php echo esc_html($question); ?></summary><p><?php echo esc_html($answer); ?></p></details>
            <?php endforeach; ?>
        </section>
        <section class="chc-section chc-booking" id="kids-booking">
            <div><h2><?php echo esc_html($cta); ?></h2><p>هنگام رزرو بگویید که برای اولین کوتاهی، تغییر مدل یا مرتب‌کردن بخشی از مو مراجعه می‌کنید. اگر حفظ بلندی مو برای بستن آن یا استفاده از قیچی به‌جای ماشین برایتان مهم است، از همان ابتدا مطرح کنید.</p></div>
            <a class="chc-button" href="<?php echo esc_url($booking); ?>"><?php echo esc_html($cta); ?></a>
        </section>
        <?php echo ctseo_guide_links(['all', 'how-to-book'], true, true); ?>
        <section class="ctseo-local-nav beard-service-links">
            <h2>انتخاب خدمت آرایشگاهی</h2>
            <?php echo ctseo_landing_nav('service'); ?>
        </section>
    </main>
</div>
