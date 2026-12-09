<?php
defined('ABSPATH') || exit;

$booking = home_url('/download/citano');
$cta = 'رزرو نوبت کوتاهی و فرم‌دهی ریش';
$services = [
    ['کوتاهی یکدست ریش و ته‌ریش', 'بلندی ریش با ماشین تنظیم می‌شود تا ظاهر مرتب‌تری پیدا کند. این گزینه برای حفظ ته‌ریش یا ریش کوتاه مناسب است.'],
    ['فرم‌دهی ریش متوسط و بلند', 'با تنظیم حجم کناره‌ها و بلندی زیر چانه، می‌توان به ریش فرم گرد، مربعی یا کشیده‌تری داد. اگر در حال بلندکردن ریش هستید، می‌توان فقط تارهای بیرون‌زده را کوتاه کرد.'],
    ['خط‌گیری گونه و گردن', 'موهای پراکنده اطراف ریش مرتب می‌شوند تا مرز ریش روی گونه و گردن مشخص‌تر شود. خط گونه را می‌توان نزدیک به رویش طبیعی نگه داشت یا آن را واضح‌تر کرد.'],
    ['سایه‌زنی ریش', 'بلندی ریش از کنار گوش به سمت فک به‌تدریج تغییر می‌کند تا محل اتصال ریش به خط مو نرم‌تر دیده شود. اگر کناره‌های مو فید شده باشد، می‌توان سایه ریش را با آن هماهنگ کرد.'],
    ['مرتب‌کردن سبیل', 'لبه سبیل در امتداد لب کوتاه می‌شود و حجم آن بسته به مدل دلخواهتان تنظیم می‌شود.'],
];
$shapes = [
    ['round', 'صورت گرد', 'اگر می‌خواهید صورت کشیده‌تر دیده شود، کناره‌های ریش را کم‌حجم‌تر و قسمت چانه را کمی بلندتر نگه دارید.'],
    ['oval', 'صورت بیضی', 'ریش کوتاه یکدست یا ریش متوسط با خط طبیعی گونه، دو گزینه برای امتحان‌اند. اگر ریش در گونه‌ها کم‌پشت‌تر است، می‌توانید مدل را با توجه به تراکم بیشتر مو در امتداد فک انتخاب کنید.'],
    ['square', 'صورت مربعی', 'اگر می‌خواهید زاویه فک بیشتر به چشم بیاید، ریش کوتاه با خط مرتب در امتداد فک را در نظر بگیرید. اگر فرم ملایم‌تری می‌پسندید، می‌توان گوشه‌های ریش را کمی گردتر کرد.'],
    ['long', 'صورت کشیده', 'اگر می‌خواهید کشیدگی صورت کمتر به چشم بیاید، بلندی ریش زیر چانه را محدود کنید و کمی حجم در کناره‌های فک نگه دارید.'],
];
$questions = [
    ['می‌توانم فرم ریشم را مرتب کنم و بلندی آن را حفظ کنم؟', 'بله. پیش از شروع بگویید که می‌خواهید ریشتان بلندتر شود یا بلندی فعلی را دوست دارید. در این صورت می‌توان فقط خط گونه و گردن، لبه سبیل و تارهای بیرون‌زده را مرتب کرد.'],
    ['اگر ریشم در بعضی قسمت‌ها کم‌پشت باشد، چه مدلی مناسب است؟', 'به محل کم‌پشتی بستگی دارد. اگر گونه‌ها کم‌پشت‌تر و ریش در امتداد فک پرتر است، می‌توان خط گونه را با توجه به رویش طبیعی تنظیم کرد و فرم ریش را بر اساس قسمت‌های پرتر شکل داد.'],
    ['هر چند وقت یک‌بار به مرتب‌کردن ریش نیاز دارم؟', 'به سرعت رشد ریش و فرم دلخواهتان بستگی دارد. در ته‌ریش یا مدل‌هایی با خط گونه و گردن مشخص، موهای تازه‌روییده زودتر به چشم می‌آیند. در ریش بلند با خط طبیعی، وقتی کناره‌ها یا زیر چانه از فرم خارج می‌شوند، زمان مناسبی برای مرتب‌کردن است.'],
];
?>
<div class="citano-hair-color citano-beard">
    <main id="main" class="chc-wrap chc-main">
        <nav class="chc-breadcrumb" aria-label="مسیر صفحه"><a href="<?php echo esc_url(home_url('/barber/')); ?>">آرایشگاه‌ها</a> / خدمات / <span aria-current="page">کوتاهی و فرم‌دهی ریش</span></nav>
        <section class="chc-hero" aria-labelledby="beard-title">
            <div class="chc-hero-copy">
                <h1 id="beard-title">کوتاهی و <span>فرم‌دهی ریش</span></h1>
                <p>در کوتاهی و فرم‌دهی ریش، بلندی و حجم ریش در گونه‌ها، امتداد فک و زیر چانه تنظیم می‌شود تا فرم دلخواهتان را بگیرد. می‌توانید ریش را یکدست کوتاه کنید، حجم کناره‌ها را بگیرید و چانه را بلندتر نگه دارید یا با حفظ بلندی فعلی، فقط خط گونه و گردن و تارهای بیرون‌زده را مرتب کنید. پیش از شروع، مشخص می‌کنیم کدام قسمت‌ها کوتاه شوند و خط ریش کجا قرار بگیرد.</p>
                <a class="chc-button" href="#beard-booking"><?php echo esc_html($cta); ?></a>
            </div>
            <img class="chc-hero-image" src="<?php echo esc_url(plugins_url('beard-trim.webp', __FILE__)); ?>" alt="آرایشگر در حال فرم‌دهی ریش با شانه" width="620" height="499" fetchpriority="high">
        </section>
        <section class="chc-section" aria-labelledby="beard-services-title">
            <h2 id="beard-services-title">انواع خدمات کوتاهی و فرم‌دهی ریش</h2>
            <div class="beard-carousel">
                <div class="beard-carousel-track" id="beard-services" tabindex="0" aria-label="کارت‌های خدمات کوتاهی ریش">
                    <?php foreach ($services as [$title, $text]) : ?>
                        <article class="chc-card"><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($text); ?></p></article>
                    <?php endforeach; ?>
                </div>
                <div class="beard-controls" hidden>
                    <button class="beard-prev" type="button" aria-label="خدمت قبلی" aria-controls="beard-services"></button>
                    <button class="beard-next" type="button" aria-label="خدمت بعدی" aria-controls="beard-services"></button>
                    <div class="beard-dots" aria-label="انتخاب خدمت">
                        <?php foreach ($services as [$title]) : ?>
                            <button type="button" aria-label="<?php echo esc_attr($title); ?>" aria-controls="beard-services"></button>
                        <?php endforeach; ?>
                    </div>
                    <button class="beard-autoplay" type="button" aria-pressed="false" aria-controls="beard-services">پخش خودکار</button>
                </div>
            </div>
        </section>
        <section class="chc-section chc-selection" id="beard-face-shapes">
            <h2>انتخاب مدل ریش بر اساس فرم صورت</h2>
            <p>تفاوت بلندی ریش در کناره‌ها و زیر چانه روی ظاهر فک و کشیدگی صورت اثر می‌گذارد. برای انتخاب مدل، فرم صورت را در کنار تراکم ریش و جهت رویش آن در نظر بگیرید.</p>
            <div class="hc-face-grid">
                <?php foreach ($shapes as [$shape, $title, $text]) : ?>
                    <article class="chc-card">
                        <span class="hc-face-icon hc-face-<?php echo esc_attr($shape); ?>" aria-hidden="true"></span>
                        <div><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($text); ?></p></div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php if (function_exists('citcity_city_slider')) : ?>
            <?php $city_slider = citcity_city_slider('آرایشگاه‌ها و آرایشگرها به تفکیک شهر'); ?>
            <?php if ($city_slider !== '') : ?>
                <div class="chc-section chc-city-slider"><?php echo $city_slider; ?></div>
            <?php endif; ?>
        <?php endif; ?>
        <section class="chc-section chc-provider-notes" aria-labelledby="beard-provider-notes">
            <div class="chc-provider-grid">
                <article class="chc-card"><h3 id="beard-provider-notes">پیش از رزرو کوتاهی و فرم‌دهی ریش</h3><p>فرم‌دهی ریش با اصلاح کامل صورت یا خط‌گیری گردن یکسان نیست. عنوان خدمت پروفایل را با نیاز خود تطبیق دهید و اگر چند خدمت می‌خواهید، جزئیات انتخاب را در اپلیکیشن بررسی کنید.</p></article>
                <article class="chc-card"><h3>چگونه نوبت را نهایی کنیم؟</h3><p>پروفایل گزینهٔ موردنظر را باز کنید، اطلاعات و نمونه‌کارها را ببینید و از مسیر دریافت نوبت وارد اپلیکیشن سیتانو شوید. خدمت و زمان در دسترس را انتخاب و جزئیات را پیش از تأیید بررسی کنید. نمایش نام در این صفحه تضمین نوبت خالی یا رتبه‌بندی کیفیت نیست.</p></article>
            </div>
            <div class="chc-provider-actions">
                <a class="chc-button" href="<?php echo esc_url(home_url('/barber/')); ?>">مشاهده فهرست کامل سالن‌ها و آرایشگرها</a>
                <a class="chc-button chc-provider-app" href="<?php echo esc_url($booking); ?>">دریافت اپلیکیشن مشتریان سیتانو</a>
            </div>
        </section>
        <section class="chc-section chc-faq" id="beard-faq">
            <h2 class="wp-block-heading cv2-title">سؤالات متداول</h2>
            <?php foreach ($questions as [$question, $answer]) : ?>
                <details><summary><?php echo esc_html($question); ?></summary><p><?php echo esc_html($answer); ?></p></details>
            <?php endforeach; ?>
        </section>
        <section class="chc-section chc-booking" id="beard-booking">
            <div><h2><?php echo esc_html($cta); ?></h2><p>برای مرتب‌کردن مدل فعلی یا تغییر فرم ریش، نوبت بگیرید. اگر عکسی از مدل دلخواهتان دارید، آن را همراه بیاورید و بگویید کدام جزئیات برایتان مهم است، از بلندی زیر چانه گرفته تا فرم خط گونه یا نحوه اتصال ریش به خط مو.</p></div>
            <a class="chc-button" href="<?php echo esc_url($booking); ?>"><?php echo esc_html($cta); ?></a>
        </section>
        <?php echo ctseo_guide_links(['all', 'how-to-book'], true, true); ?>
        <section class="ctseo-local-nav beard-service-links">
            <h2>انتخاب خدمت آرایشگاهی</h2>
            <?php echo ctseo_landing_nav('service'); ?>
        </section>
    </main>
</div>
