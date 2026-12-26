<?php
// This catalog and renderer are shared by WordPress and the offline HTML builder.
function citano_error_catalog(): array {
    return [
        403 => ['اجازه دسترسی به این صفحه را ندارید', 'اگر فکر می‌کنید باید به این صفحه دسترسی داشته باشید، با پشتیبانی تماس بگیرید.'],
        404 => ['اوه! این صفحه پیدا نشد', 'ممکن است آدرس را اشتباه وارد کرده باشید یا صفحهٔ موردنظر جابه‌جا شده باشد.'],
        410 => ['این لینک دیگر معتبر نیست', 'این لینک منقضی شده یا محتوای آن حذف شده است. از صفحهٔ اصلی شروع کنید.'],
        429 => ['تعداد درخواست‌ها بیش از حد مجاز است', 'در مدت کوتاهی چندین درخواست فرستاده‌اید. پس از پایان شمارش دوباره تلاش کنید.'],
        500 => ['مشکلی در سیتانو پیش آمده است', 'نتوانستیم صفحه را نمایش دهیم. لطفاً کمی بعد دوباره تلاش کنید.'],
        502 => ['ارتباط با سرور برقرار نشد', 'از یکی از سرورها پاسخ معتبری نگرفتیم. لطفاً چند لحظهٔ دیگر دوباره تلاش کنید.'],
        503 => ['سیتانو در حال به‌روزرسانی است', 'سپاس از صبوری شما. لطفاً چند دقیقهٔ دیگر دوباره وضعیت را بررسی کنید.'],
        504 => ['دریافت پاسخ از سرور طول کشید', 'سرور به‌موقع پاسخ نداد. لطفاً کمی بعد دوباره تلاش کنید.'],
    ];
}

function citano_error_number(int $code): string {
    return strtr((string)$code, array_combine(range(0,9), preg_split('//u','۰۱۲۳۴۵۶۷۸۹',-1,PREG_SPLIT_NO_EMPTY)));
}

function citano_error_main(int $code, string $image, array $urls, int $wait = 30): void {
    [$title,$description] = citano_error_catalog()[$code];
    $escape = static fn($s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $actions = [
        'home' => ['بازگشت به صفحه اصلی','M2 11 12 2l10 9M5 9v12h5v-7h4v7h5V9'],
        'support' => ['ارتباط با پشتیبانی','M3 15v-4a9 9 0 0 1 18 0v5q0 6-9 6M3 11h3v6H3zM21 11h-3v6h3z'],
        'doctors' => ['مشاهده پزشکان','M6 3H4v6a5 5 0 0 0 10 0V3h-2M9 14v2a5 5 0 0 0 10 0v-4M19 8a2 2 0 1 0 .01 0'],
        'barbers' => ['مشاهده آرایشگران','M6 2a3 3 0 1 0 .01 0M6 16a3 3 0 1 0 .01 0M8 7l13 13M8 17 21 4'],
        'retry' => [$code === 503 ? 'بررسی مجدد' : 'تلاش مجدد','M3 4V10H9M3 10A9 9 0 1 1 4 17'],
    ];
    $keys = $code === 404 ? ['home','support','doctors','barbers'] :
        ($code < 429 ? ['home','support'] : ['retry','home','support']);
    ?>
<main id="main" class="missing-main error-<?= $code ?>" dir="rtl">
    <img class="missing-art" src="<?= $escape($image) ?>" alt="خطای <?= citano_error_number($code) ?>" width="1920" height="819">
    <h1><?= $escape($title) ?></h1>
    <p><?= $escape($description) ?></p>
    <nav aria-label="مسیرهای پیشنهادی">
    <?php foreach ($keys as $key):
        if ($key !== 'retry' && empty($urls[$key])) continue;
        [$label,$path] = $actions[$key];
        if ($key === 'retry'): ?>
        <button type="button" class="missing-retry" data-wait="<?= $code === 429 ? $wait : 0 ?>" hidden>
        <?php else: ?>
        <a class="missing-<?= $key ?>" href="<?= $escape($urls[$key]) ?>">
        <?php endif; ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $path ?>"/></svg>
            <span><?= $escape($label) ?></span>
        <?= $key === 'retry' ? '</button>' : '</a>' ?>
    <?php endforeach; ?>
    </nav>
</main>
<?php
}

function citano_error_static(int $code): string {
    $assets = '/wp-content/themes/citano/assets/';
    $title = citano_error_catalog()[$code][0];
    ob_start();
    ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,follow">
<title><?= citano_error_number($code).' | '.htmlspecialchars($title, ENT_QUOTES,'UTF-8') ?> | سیتانو</title>
<link rel="stylesheet" href="<?= $assets ?>missing.css?ver=1.15.0">
<script defer src="<?= $assets ?>missing.js?ver=1.15.0"></script>
</head>
<body class="citano-missing error-static">
<div class="missing-screen">
<header><a href="/"><img src="<?= $assets ?>error-logo.png" alt="سیتانو" width="2172" height="724"></a></header>
<?php citano_error_main($code, $assets.$code.'.png', ['home'=>'/','support'=>'/contact','barbers'=>'/barber/']); ?>
</div>
</body></html>
<?php
    return ob_get_clean();
}
