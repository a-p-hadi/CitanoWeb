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
wp_enqueue_style('citano-account-map', citano_account_asset('leaflet.css'), [], '1.9.4');
wp_enqueue_style('citano-account', citano_account_asset('account.css'), ['citano','citano-account-map','dashicons'], '1.1.48');
wp_enqueue_style('citano-signin', citano_account_asset('signin.css'), ['citano-account'], '1.3.0');
wp_enqueue_script('citano-account-map', citano_account_asset('leaflet.js'), [], '1.9.4', true);
wp_enqueue_script('citano-account-qr', citano_account_asset('qrcode.js'), [], '1.4.4', true);
wp_enqueue_script('citano-account', citano_account_asset('account.js'), ['citano-account-menu','citano-account-map','citano-account-qr'], '1.3.0', true);
?>
<!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('citano-directory-design citano-account-page'); ?>>
<?php wp_body_open(); block_template_part('header'); ?>
<main id="main" class="cauth-shell" data-citano-account>
  <section class="cauth-card cauth-signin" data-login hidden>
   <div class="cauth-methods">
    <h1>ورود یا عضویت در سیتانو</h1>
    <div class="cauth-switch" aria-label="روش ورود">
      <button type="button" data-mode="otp" aria-pressed="true"><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="4.5" y="1" width="15" height="22" rx="3"/><path d="M11 4h2M12 20h.1"/></svg>ورود پیامکی</button>
      <button type="button" data-mode="password" aria-pressed="false"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M11 13a7 7 0 1 1 3 2L8 21H3v-4l6-6"/><circle cx="16" cy="8" r="1.5"/></svg>نام کاربری و رمز عبور</button>
    </div>
    <form method="post" data-otp>
      <label for="citano-login-mobile">شماره موبایل</label>
      <label class="cauth-phone"><span dir="ltr">+98</span><input id="citano-login-mobile" aria-label="شماره موبایل" name="phone" type="tel" dir="ltr" inputmode="tel" autocomplete="tel-national" placeholder="۹۱۲ ۳۴۵ ۶۷۸۹" required maxlength="24"></label>
      <button class="cauth-primary" type="submit" disabled>دریافت کد تأیید</button>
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
    <p class="cauth-legal">با ادامه، <button type="button" data-legal="terms">قوانین سیتانو</button> و <button type="button" data-legal="privacy">حریم خصوصی</button> را می‌پذیرید.</p>
   </div>
   <aside class="cauth-pair" data-qr aria-labelledby="cauth-pair-heading">
    <h2 id="cauth-pair-heading"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M2 8V5q0-3 3-3h3m8 0h3q3 0 3 3v3m0 8v3q0 3-3 3h-3m-8 0H5q-3 0-3-3v-3"/></svg>ورود سریع با QR</h2>
    <div data-qr-image></div>
    <div class="cauth-pair-actions">
      <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
      <time dir="ltr" data-qr-time aria-label="زمان باقی‌مانده">--:--</time>
      <button type="button" data-show-qr><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M22 4v6h-6M2 20v-6h6M3 9a10 10 0 0 1 19 1M2 14a10 10 0 0 0 19 1"/></svg>کد جدید</button>
    </div>
    <p data-qr-note role="status"></p>
    <p>کد را با دوربین گوشی اسکن کنید<br>و ورود را در اپلیکیشن سیتانو تأیید کنید.</p>
   </aside>
  </section>
  <nav class="cauth-profile-sidebar" data-profile-sidebar aria-label="بخش‌های پروفایل" hidden>
    <h2><span class="dashicons dashicons-admin-users" aria-hidden="true"></span> پروفایل من</h2>
    <div class="cauth-profile-nav">
      <a href="<?php echo esc_url(add_query_arg('account_view','profile',citano_account_url())); ?>" data-profile-nav-view="profile" aria-current="page"><span class="dashicons dashicons-admin-users" aria-hidden="true"></span> اطلاعات حساب</a>
      <button type="button" data-profile-addresses aria-controls="cauth-saved-addresses"><span class="dashicons dashicons-location" aria-hidden="true"></span> نشانی‌های ذخیره‌شده</button>
      <button type="button" data-profile-family aria-controls="cauth-family-panel"><span class="dashicons dashicons-groups" aria-hidden="true"></span> اعضای خانواده</button>
      <span aria-disabled="true"><span class="dashicons dashicons-money-alt" aria-hidden="true"></span> کیف پول‌ها</span>
      <button type="button" data-profile-phone><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> تغییر شماره موبایل</button>
      <a href="<?php echo esc_url(add_query_arg('account_view','credentials',citano_account_url())); ?>" data-profile-nav-view="credentials"><span class="dashicons dashicons-lock" aria-hidden="true"></span> نام کاربری و رمز عبور</a>
    </div>
  </nav>
  <section class="cauth-card cauth-profile" data-profile hidden>
    <header class="cauth-profile-head"><div class="cauth-profile-heading"><i class="cauth-person-symbol" aria-hidden="true"></i><h1 data-profile-title>تکمیل پروفایل</h1></div><span data-verified>شماره موبایل تأیید شد</span><button type="button" class="cauth-text" data-logout>خروج <i class="cauth-logout-icon" aria-hidden="true"></i></button><a class="cauth-outline" data-family-back hidden href="<?php echo esc_url(add_query_arg(['account_view'=>'profile','profile_panel'=>'family'],citano_account_url())); ?>">بازگشت به اعضای خانواده</a></header>
    <div class="cauth-profile-grid">
      <form id="cauth-profile-form" method="post" data-profile-form>
        <div class="cauth-photo">
          <div class="cauth-photo-preview"><i class="cauth-person-symbol" aria-hidden="true"></i><img data-avatar alt="عکس پروفایل" hidden></div>
          <label><input name="image" type="file" aria-label="انتخاب عکس پروفایل (اختیاری)" accept="image/jpeg,image/png,image/webp"><span class="cauth-photo-pick">انتخاب تصویر</span></label>
        </div>
        <div class="cauth-fields">
          <label>نام *<input name="first_name" autocomplete="given-name" required maxlength="100"></label>
          <label>نام خانوادگی *<input name="last_name" autocomplete="family-name" required maxlength="100"></label>
          <div class="cauth-identity-row">
            <label class="cauth-national-id-field">کد ملی *<span class="cauth-national-wrap"><input name="national_id" dir="ltr" inputmode="numeric" required maxlength="10" aria-describedby="cauth-national-hint"><span data-national-mask aria-hidden="true"></span></span><small id="cauth-national-hint">تراکنش‌های مالی فقط برای صاحب کد ملی انجام می‌شود.</small></label>
            <div class="cauth-birth-field">
              <label for="cauth-birth-date">تاریخ تولد (شمسی) *</label>
              <div class="cauth-birth-input-row">
                <input id="cauth-birth-date" name="birth_date" type="text" dir="ltr" autocomplete="off" maxlength="10" placeholder="۱۳۷۰/۰۱/۱۵" aria-describedby="cauth-birth-date-format" required>
                <details class="cauth-birth-picker" data-birth-picker>
                  <summary aria-label="باز و بسته کردن تقویم شمسی" title="تقویم شمسی">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 4h2m4 0h2m-8 3h2m4 0h2"/></svg>
                  </summary>
                  <div class="cauth-birth-options">
                    <div class="cauth-birth-selects">
                      <label>سال<select data-birth-year></select></label>
                      <label>ماه<select data-birth-month></select></label>
                    </div>
                    <p data-birth-hint>برای دیدن روزها، سال و ماه را انتخاب کنید.</p>
                    <table class="cauth-birth-grid" aria-label="روزهای ماه شمسی" data-birth-grid hidden>
                      <thead><tr>
                        <th scope="col" aria-label="شنبه">ش</th><th scope="col" aria-label="یکشنبه">ی</th>
                        <th scope="col" aria-label="دوشنبه">د</th><th scope="col" aria-label="سه‌شنبه">س</th>
                        <th scope="col" aria-label="چهارشنبه">چ</th><th scope="col" aria-label="پنجشنبه">پ</th>
                        <th scope="col" aria-label="جمعه">ج</th>
                      </tr></thead>
                      <tbody data-birth-days></tbody>
                    </table>
                  </div>
                </details>
              </div>
              <small id="cauth-birth-date-format">ابتدا سال، سپس ماه و روز را وارد کنید. نمونه <bdi dir="ltr">۱۳۷۰/۰۱/۱۵</bdi></small>
            </div>
          </div>
          <label>ایمیل (اختیاری)<input name="email" type="email" autocomplete="email" maxlength="254" aria-describedby="cauth-email-hint"><small id="cauth-email-hint">برای بازیابی رمز عبور استفاده می‌شود.</small></label>
          <label>شغل (اختیاری)<input name="occupation" maxlength="100"></label>
          <div data-family-relationship hidden><label>نسبت * <select name="relationship" disabled><option value="" disabled selected>انتخاب نسبت</option><option value="son" data-relationship="child" data-gender="male">پسر</option><option value="daughter" data-relationship="child" data-gender="female">دختر</option><option value="father" data-relationship="parent" data-gender="male">پدر</option><option value="mother" data-relationship="parent" data-gender="female">مادر</option><option value="brother" data-relationship="sibling" data-gender="male">برادر</option><option value="sister" data-relationship="sibling" data-gender="female">خواهر</option><option value="spouse" data-relationship="spouse">همسر</option><option value="other" data-relationship="other">سایر</option></select></label></div>
          <fieldset class="cauth-gender-field"><legend>جنسیت *</legend><label><input type="radio" name="gender" value="female" required> زن</label><label><input type="radio" name="gender" value="male" required> مرد</label></fieldset>
        </div>
        <div class="cauth-doctor-row">
          <label class="cauth-check"><input name="is_doctor" type="checkbox"> پزشک هستم</label>
          <label data-medical hidden>شماره نظام پزشکی *<input name="medical_number" inputmode="numeric" maxlength="20" placeholder="شماره نظام پزشکی خود را وارد کنید"></label>
        </div>
        <div data-consent hidden>
          <p class="cauth-legal"><button type="button" data-legal="terms">قوانین استفاده</button> و <button type="button" data-legal="privacy">حریم خصوصی</button></p>
          <label class="cauth-check"><input name="consent" type="checkbox"> این اسناد را می‌پذیرم.</label>
        </div>
      </form>
      <aside id="cauth-saved-addresses" class="cauth-locations">
        <h2 data-locations-title>موقعیت‌های من <span aria-hidden="true">⌖</span></h2><p data-current-place></p><ul data-places></ul>
        <button class="cauth-outline" type="button" data-add-place>＋ افزودن موقعیت جدید</button>
        <p class="cauth-location-hint"><span aria-hidden="true">ⓘ</span> برای معرفی نزدیک‌ترین سالن‌ها و مراکز خدماتی به شما استفاده می‌شود.</p>
      </aside>
      <div class="cauth-profile-actions">
        <button class="cauth-primary" type="submit" form="cauth-profile-form">ذخیره و ادامه</button>
      </div>
    </div>
    <section class="cauth-family" id="cauth-family-panel" aria-labelledby="cauth-family-title" hidden>
      <header><div><h1 id="cauth-family-title">اعضای خانواده</h1><span class="cauth-family-count" data-family-count></span><p>عضو موردنظر را برای رزرو انتخاب کنید.</p></div><button type="button" class="cauth-primary" data-family-add>＋ افزودن عضو</button></header>
      <ul data-family-members></ul>
    </section>
    <section class="cauth-phone-change" data-profile-phone-panel aria-labelledby="cauth-phone-change-title" hidden>
      <button type="button" class="cauth-text cauth-phone-back" data-phone-cancel>‹ بازگشت به اطلاعات حساب</button>
      <h1 id="cauth-phone-change-title">تغییر شماره موبایل</h1>
      <ol class="cauth-phone-steps" aria-label="مراحل تغییر شماره">
        <li data-phone-step="request" aria-current="step"><span aria-hidden="true">۱</span> شمارهٔ جدید</li>
        <li data-phone-step="verify"><span aria-hidden="true">۲</span> تأیید کد</li>
      </ol>
      <div class="cauth-phone-content">
        <form id="cauth-phone-request" data-profile-phone-request>
          <div class="cauth-phone-number"><strong>شمارهٔ فعلی</strong><bdi data-phone-current></bdi></div>
          <label>شماره موبایل جدید<input name="phone" type="tel" dir="ltr" autocomplete="tel" required maxlength="20" placeholder="۰۹•• ••• ••••"></label>
          <p>کد تأیید به شمارهٔ جدید ارسال می‌شود.</p>
        </form>
        <form id="cauth-phone-verify" data-profile-phone-verify hidden>
          <h2>کد تأیید را وارد کنید</h2>
          <p>کد ۶ رقمی به شمارهٔ جدید ارسال شد.</p>
          <div class="cauth-phone-number"><button type="button" class="cauth-text" data-phone-edit>ویرایش شماره</button><bdi data-phone-new></bdi></div>
          <div class="cauth-phone-code" dir="ltr" role="group" aria-label="کد تأیید شش‌رقمی">
            <?php for ($digit=1; $digit<=6; $digit++) { ?>
              <input name="digit<?php echo $digit; ?>" type="text" inputmode="numeric" maxlength="<?php echo $digit===1 ? 6 : 1; ?>" autocomplete="<?php echo $digit===1?'one-time-code':'off'; ?>" aria-label="رقم <?php echo $digit; ?> کد تأیید" required>
            <?php } ?>
          </div>
          <button type="button" class="cauth-text cauth-phone-resend" data-phone-resend>ارسال مجدد کد</button>
        </form>
      </div>
      <p class="cauth-phone-notice"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span>اطلاعات حساب شما حفظ می‌شود. پس از تأیید، با شمارهٔ جدید وارد شوید.<br>نشست دستگاه‌های قبلی بسته می‌شود.</span></p>
      <p role="status" class="cauth-status" data-profile-phone-status></p>
      <div class="cauth-phone-actions">
        <button type="submit" class="cauth-primary" form="cauth-phone-request" data-phone-send>ارسال کد تأیید</button>
        <button type="submit" class="cauth-primary" form="cauth-phone-verify" data-phone-submit hidden>تأیید و تغییر شماره</button>
        <button type="button" class="cauth-outline" data-phone-cancel>انصراف</button>
      </div>
    </section>
  </section>
  <section class="cauth-card cauth-credentials" data-credentials hidden aria-labelledby="cauth-credentials-title">
    <a class="cauth-text cauth-credentials-back" data-credentials-back href="<?php echo esc_url(add_query_arg('account_view','profile',citano_account_url())); ?>">‹ بازگشت به اطلاعات حساب</a>
    <h1 id="cauth-credentials-title">نام کاربری و رمز عبور</h1>
    <ol class="cauth-phone-steps" aria-label="مراحل ثبت اطلاعات ورود">
      <li data-credentials-step="mobile" aria-current="step"><span aria-hidden="true">۱</span> تأیید موبایل</li>
      <li data-credentials-step="details"><span aria-hidden="true">۲</span> اطلاعات ورود</li>
    </ol>
    <section class="cauth-credentials-stage" data-credentials-request>
      <h2>درخواست کد تأیید</h2>
      <p>برای ادامه، کد تأیید را به شمارهٔ موبایل ثبت‌شدهٔ حساب بفرستید.</p>
      <div class="cauth-phone-number"><strong><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> شماره موبایل حساب</strong><bdi data-credentials-phone></bdi></div>
      <div class="cauth-phone-actions">
        <button type="button" class="cauth-primary" data-credentials-code>درخواست کد تأیید</button>
        <a class="cauth-outline" data-credentials-back href="<?php echo esc_url(add_query_arg('account_view','profile',citano_account_url())); ?>">انصراف</a>
      </div>
    </section>
    <form class="cauth-credentials-stage" data-credentials-verify hidden>
      <h2>کد تأیید را وارد کنید</h2>
      <p>کد تأیید به شماره موبایل حساب شما ارسال شد.</p>
      <div class="cauth-phone-number"><strong><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> شماره موبایل حساب</strong><bdi data-credentials-phone></bdi></div>
      <div class="cauth-phone-code" dir="ltr" role="group" aria-label="کد تأیید شش‌رقمی">
        <?php for ($digit=1; $digit<=6; $digit++) { ?>
          <input type="text" inputmode="numeric" maxlength="<?php echo $digit===1?6:1; ?>" autocomplete="<?php echo $digit===1?'one-time-code':'off'; ?>" aria-label="رقم <?php echo $digit; ?> کد تأیید" required>
        <?php } ?>
      </div>
      <button type="button" class="cauth-text cauth-phone-resend" data-credentials-resend>ارسال مجدد کد</button>
      <div class="cauth-phone-actions">
        <button type="submit" class="cauth-primary">تأیید کد و ادامه</button>
        <a class="cauth-outline" data-credentials-back href="<?php echo esc_url(add_query_arg('account_view','profile',citano_account_url())); ?>">انصراف</a>
      </div>
    </form>
    <form class="cauth-credentials-details" data-credentials-form hidden>
      <label>نام کاربری<input name="username" dir="ltr" autocomplete="username" maxlength="32" aria-describedby="cauth-username-hint"></label>
      <small id="cauth-username-hint">با حرف انگلیسی شروع شود. ۳ تا ۳۲ حرف، عدد، نقطه یا زیرخط.</small>
      <label for="cauth-new-password" data-credentials-password-label>رمز عبور جدید</label>
      <div class="cauth-password-field"><input id="cauth-new-password" name="new_password" type="password" dir="ltr" autocomplete="new-password" minlength="10" maxlength="128" aria-describedby="cauth-password-rules"><button type="button" data-password-toggle aria-controls="cauth-new-password" aria-label="نمایش رمز عبور" aria-pressed="false"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button></div>
      <ul id="cauth-password-rules" class="cauth-password-rules"><li data-rule="length">حداقل ۱۰ نویسه</li><li data-rule="numeric">تمام نویسه‌ها عدد نباشند</li><li>رمز رایج یا شبیه اطلاعات حساب نباشد.</li></ul>
      <label for="cauth-repeat-password">تکرار رمز عبور</label>
      <div class="cauth-password-field"><input id="cauth-repeat-password" name="repeat_password" type="password" dir="ltr" autocomplete="new-password" maxlength="128"><button type="button" data-password-toggle aria-controls="cauth-repeat-password" aria-label="نمایش رمز عبور" aria-pressed="false"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button></div>
      <div class="cauth-phone-actions">
        <button type="submit" class="cauth-primary" data-credentials-save disabled>ذخیره اطلاعات ورود</button>
        <a class="cauth-outline" data-credentials-back href="<?php echo esc_url(add_query_arg('account_view','profile',citano_account_url())); ?>">انصراف</a>
      </div>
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
  <p class="cauth-status" role="status" aria-live="polite" data-status>در حال بررسی نشست…</p>
  <dialog data-family-dialog aria-labelledby="cauth-family-dialog-title">
    <h2 id="cauth-family-dialog-title" data-family-dialog-title></h2>
    <dl data-family-details hidden></dl>
    <button type="button" class="cauth-outline" data-close>بستن</button>
  </dialog>
  <dialog class="cauth-place-dialog" data-place-dialog aria-labelledby="cauth-place-title">
    <form method="post" data-place-form>
      <header class="cauth-place-header">
        <h2 id="cauth-place-title">افزودن موقعیت</h2>
        <button type="button" class="cauth-place-close" aria-label="بستن" data-close>×</button>
      </header>
      <div class="cauth-place-layout">
        <div class="cauth-place-fields">
          <fieldset class="cauth-place-types">
            <legend>نوع موقعیت</legend>
            <label><input type="radio" name="kind" value="home" checked><span>⌂ خانه</span></label>
            <label><input type="radio" name="kind" value="work"><span>محل کار</span></label>
            <label><input type="radio" name="kind" value="other"><span>سایر</span></label>
          </fieldset>
          <label data-place-label hidden>عنوان موقعیت<input name="label" disabled maxlength="100" placeholder="مثلاً خانه والدین"></label>
          <section class="cauth-place-selected" aria-labelledby="cauth-place-selected-title">
            <h3 id="cauth-place-selected-title">موقعیت انتخاب‌شده</h3>
            <div class="cauth-place-region">
              <label>کشور<output>ایران</output></label>
              <label>استان<output data-map-province>—</output></label>
              <label>شهر<output data-map-city>—</output></label>
            </div>
            <details class="cauth-place-manual">
              <summary>انتخاب دستی شهر</summary>
              <label>استان<select name="province"><option value="">انتخاب استان</option></select></label>
              <label>شهر<select name="city"><option value="">انتخاب شهر</option></select></label>
            </details>
          </section>
          <label>نشانی دقیق (اختیاری)<textarea name="address" maxlength="2000" placeholder="خیابان، پلاک و واحد"></textarea></label>
        </div>
        <div class="cauth-place-map-panel">
          <div class="cauth-place-map-frame">
            <div class="cauth-place-map" data-place-map aria-label="نقشهٔ انتخاب موقعیت"></div>
            <div class="cauth-place-map-tools">
              <div class="cauth-place-search">
                <input data-place-query aria-label="جست‌وجوی شهر یا نشانی" maxlength="200" placeholder="جست‌وجوی شهر یا نشانی">
                <button type="button" class="cauth-outline" data-place-search>جست‌وجو</button>
              </div>
              <ul class="cauth-place-results" data-place-results hidden></ul>
              <button type="button" class="cauth-outline" data-place-gps>موقعیت فعلی</button>
            </div>
          </div>
          <p class="cauth-place-hint">برای انتخاب موقعیت، روی نقشه کلیک کنید.</p>
        </div>
      </div>
      <p data-place-status role="status"></p>
      <footer class="cauth-place-footer">
        <button class="cauth-primary" type="submit">ذخیره موقعیت</button>
        <button type="button" class="cauth-outline" data-close>انصراف</button>
      </footer>
    </form>
  </dialog>
  <dialog data-legal-dialog><h2 data-legal-title></h2><div data-legal-body></div><button class="cauth-outline" type="button" data-close>بستن</button></dialog>
</main>
<div class="cauth-footer"><?php block_template_part('footer-about'); ?></div>
<?php wp_footer(); ?>
</body></html>
