<?php
defined('ABSPATH') || exit;
global $wp_query;
if ($wp_query instanceof WP_Query && $wp_query->is_singular && !($wp_query->get_queried_object() instanceof WP_Post)) {
    $wp_query->is_singular = $wp_query->is_single = $wp_query->is_page = $wp_query->is_attachment = false;
}
status_header(200);
nocache_headers();
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: script-src 'self' 'unsafe-inline'; connect-src 'self' https://api.citano.ir; form-action 'none'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
add_filter('pre_get_document_title', fn() => 'حساب سیتانو');
add_action('wp_head', fn() => print '<meta name="robots" content="noindex,follow">');
wp_enqueue_style('citano-account', citano_account_asset('account.css'), ['citano'], '1.1.8');
wp_enqueue_script('citano-account', citano_account_asset('account.js'), ['citano-account-menu'], '1.1.8', true);
?>
<!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('citano-directory-design citano-account-page'); ?>>
<?php wp_body_open(); block_template_part('header'); ?>
<main id="main" class="cauth-shell" data-citano-account>
  <section class="cauth-card" data-login>
    <h1>ورود یا عضویت در سیتانو</h1>
    <div class="cauth-switch" aria-label="روش ورود">
      <button type="button" data-mode="otp" aria-pressed="true">ورود پیامکی</button>
      <button type="button" data-mode="password" aria-pressed="false">نام کاربری و رمز عبور</button>
    </div>
    <form method="post" data-otp>
      <label class="cauth-phone"><span dir="ltr">+98</span><input aria-label="شماره موبایل" name="phone" type="tel" dir="ltr" inputmode="tel" autocomplete="tel-national" placeholder="912 xxx xxxx" required maxlength="24"></label>
      <button class="cauth-primary" type="submit" disabled>دریافت کد ورود</button>
    </form>
    <form method="post" data-verify hidden>
      <p data-phone-label></p>
      <label>کد شش رقمی<input name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required></label>
      <button class="cauth-primary" type="submit">تأیید و ادامه</button>
      <button type="button" class="cauth-text" data-change-phone>تغییر شماره یا دریافت دوبارهٔ کد</button>
    </form>
    <form method="post" data-password hidden>
      <label>نام کاربری یا شماره موبایل<input name="identifier" autocomplete="username" maxlength="254" required></label>
      <label>رمز عبور<input name="password" type="password" autocomplete="current-password" maxlength="128" required></label>
      <button class="cauth-primary" type="submit">ورود</button>
    </form>
    <p>اگر حساب ندارید، پس از تأیید شماره می‌توانید عضو شوید.</p>
    <p class="cauth-legal"><button type="button" data-legal="terms">قوانین استفاده از سیتانو</button> و <button type="button" data-legal="privacy">حریم خصوصی</button></p>
  </section>
  <section class="cauth-card cauth-profile" data-profile hidden>
    <header class="cauth-profile-head"><h1 data-profile-title>تکمیل پروفایل</h1><span data-verified>شماره موبایل تأیید شد</span><button type="button" class="cauth-text" data-logout>خروج</button></header>
    <div class="cauth-profile-grid">
      <form method="post" data-profile-form>
        <div class="cauth-photo">
          <div class="cauth-photo-preview"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m3 17 6-5 4 3 3-3 5 5"/></svg><img data-avatar alt="عکس پروفایل" hidden></div>
          <label>عکس پروفایل <small>(اختیاری)</small><input name="image" type="file" accept="image/jpeg,image/png,image/webp"><span class="cauth-photo-pick">انتخاب تصویر</span></label>
        </div>
        <div class="cauth-fields">
          <label>نام *<input name="first_name" autocomplete="given-name" required maxlength="100"></label>
          <label>نام خانوادگی *<input name="last_name" autocomplete="family-name" required maxlength="100"></label>
          <label>کد ملی *<input name="national_id" dir="ltr" inputmode="numeric" required maxlength="10"></label>
          <label>تاریخ تولد (میلادی) *<input name="birth_date" type="date" required></label>
          <fieldset><legend>جنسیت *</legend><label><input type="radio" name="gender" value="female" required> زن</label><label><input type="radio" name="gender" value="male" required> مرد</label></fieldset>
          <label>شغل (اختیاری)<input name="occupation" maxlength="100"></label>
          <label>ایمیل (اختیاری)<input name="email" type="email" autocomplete="email" maxlength="254"></label>
          <label class="cauth-check"><input name="is_doctor" type="checkbox"> پزشک هستم</label>
          <label data-medical hidden>شماره نظام پزشکی *<input name="medical_number" inputmode="numeric" maxlength="20"></label>
        </div>
        <div data-consent hidden>
          <p class="cauth-legal"><button type="button" data-legal="terms">قوانین استفاده</button> و <button type="button" data-legal="privacy">حریم خصوصی</button></p>
          <label class="cauth-check"><input name="consent" type="checkbox"> این اسناد را می‌پذیرم.</label>
        </div>
        <button class="cauth-primary" type="submit">ذخیره و ادامه</button>
      </form>
      <aside class="cauth-locations">
        <h2>موقعیت‌های من <span aria-hidden="true">⌖</span></h2><p>مکان‌هایی که در آن فعال هستید را برای نمایش خدمات و پیشنهادهای مربوطه اضافه کنید.</p><p data-current-place></p><ul data-places></ul>
        <button class="cauth-outline" type="button" data-add-place>＋ افزودن موقعیت جدید</button>
      </aside>
    </div>
  </section>
  <section class="cauth-card" data-credentials hidden>
    <h1>تغییر نام کاربری و رمز عبور</h1>
    <form method="post" data-credentials-form>
      <label>نام کاربری<input name="username" autocomplete="username" maxlength="32"></label>
      <label>رمز جدید (اختیاری)<input name="new_password" type="password" autocomplete="new-password" minlength="10" maxlength="128"></label>
      <button type="button" class="cauth-outline" data-credentials-code>دریافت کد تأیید تغییر</button>
      <label>کد شش رقمی<input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required></label>
      <button type="submit" class="cauth-primary">تأیید و ذخیره</button>
    </form>
  </section>
  <aside class="cauth-art" aria-hidden="true">
    <?php $logo = esc_url(citano_account_asset('citano-official-logo.png')); ?>
    <svg class="cauth-art-login" viewBox="0 0 1860 846" focusable="false">
      <defs>
        <mask id="cauth-login-mark"><rect width="1860" height="846" fill="white"/><rect x="260" y="35" width="380" height="299" fill="black"/></mask>
        <linearGradient id="cauth-screen" x2="0" y2="1"><stop stop-color="#acd9ec"/><stop offset="1" stop-color="#87bed4"/></linearGradient>
      </defs>
      <image href="<?php echo esc_url(citano_account_asset('art-login.webp')); ?>" width="1860" height="846" mask="url(#cauth-login-mark)"/>
      <image href="<?php echo $logo; ?>" x="205" y="95" width="455" height="219"/>
      <g transform="rotate(-13 1168 203)">
        <rect x="1068" y="119" width="202" height="158" rx="19" fill="url(#cauth-screen)"/>
        <image href="<?php echo $logo; ?>" x="1070" y="152" width="198" height="95"/>
      </g>
    </svg>
    <svg class="cauth-art-profile" viewBox="0 0 1064 1478" focusable="false">
      <defs><mask id="cauth-profile-mark"><rect width="1064" height="1478" fill="white"/><rect width="1064" height="578" fill="black"/></mask></defs>
      <image href="<?php echo esc_url(citano_account_asset('art-profile.webp')); ?>" width="1064" height="1478" mask="url(#cauth-profile-mark)"/>
      <image href="<?php echo $logo; ?>" x="87" y="102" width="890" height="428"/>
    </svg>
  </aside>
  <p class="cauth-status" role="status" aria-live="polite" data-status></p>
  <dialog data-place-dialog><form method="post" data-place-form>
    <h2>افزودن موقعیت</h2>
    <label>نام موقعیت<input name="label" required maxlength="100" placeholder="خانه"></label>
    <label>نوع<select name="kind"><option value="home">خانه</option><option value="work">محل کار</option><option value="other">سایر</option></select></label>
    <label>استان<select name="province" required><option value="">انتخاب استان</option></select></label>
    <label>شهر<select name="city" required><option value="">انتخاب شهر</option></select></label>
    <label>آدرس (اختیاری)<textarea name="address" maxlength="2000"></textarea></label>
    <p data-place-status role="status"></p>
    <button class="cauth-primary" type="submit">ذخیره موقعیت</button><button type="button" class="cauth-text" data-close>بستن</button>
  </form></dialog>
  <dialog data-legal-dialog><h2 data-legal-title></h2><div data-legal-body></div><button class="cauth-outline" type="button" data-close>بستن</button></dialog>
</main>
<div class="cauth-footer"><?php block_template_part('footer-about'); ?></div>
<?php wp_footer(); ?>
</body></html>
