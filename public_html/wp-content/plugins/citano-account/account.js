(() => {
    const root = document.querySelector('[data-citano-account]');
    if (!root) return;
    const web = window.CitanoWebSession;
    const view = new URL(location.href).searchParams.get('account_view');
    const api = 'https://api.citano.ir/api/v1/';
    const headers = {'X-Client-App':'citano','X-Client-Platform':'web','X-Client-Build':'2'};
    const find = selector => root.querySelector(selector);
    const otp = find('[data-otp]'), verify = find('[data-verify]'), password = find('[data-password]');
    const profile = find('[data-profile-form]'), place = find('[data-place-form]');
    const status = find('[data-status]');
    const digits = value => value.replace(/[۰-۹٠-٩]/g, digit => String(digit.charCodeAt(0) % 16));
    let challenge, tokens, personalId, accountPath, provinces, avatarUrl, terms, refreshing;
    let mode = 'otp', busy = false;
    let profileCity = '', selectedPlace = null;
    function announce(message, error = false, target = status) {
        target.textContent = message;
        target.dataset.error = String(error);
    }
    const messages = {
        invalid_code:'کد واردشده درست نیست.',
        invalid_challenge:'کد منقضی شده است. دوباره کد بگیرید.',
        otp_attempts_exceeded:'تعداد تلاش‌ها به حد مجاز رسیده است.',
        invalid_credentials:'نام کاربری یا رمز عبور درست نیست.',
        invalid_national_id:'کد ملی معتبر وارد کنید.',
        medical_number_required:'شماره نظام پزشکی را وارد کنید.'
    };
    async function request(path, {method = 'GET', data, secure = false, binary = false} = {}, retry = true) {
        if (secure && method !== 'GET' && retry) {
            const session = await web.call('access');
            if (!session.access_token || session.me.personal_account_id !== personalId) throw new Error('نشست پایان یافته است. دوباره وارد شوید.');
            tokens = session;
        }
        const requestHeaders = {...headers};
        const access = secure ? tokens.access_token : null;
        if (access) requestHeaders.Authorization = 'Bearer ' + access;
        if (data && !(data instanceof FormData)) requestHeaders['Content-Type'] = 'application/json';
        let response;
        try {
            response = await fetch(api + path, {
                method, headers:requestHeaders, credentials:'omit', cache:'no-store',
                redirect:'error', body:data instanceof FormData ? data : data ? JSON.stringify(data) : undefined
            });
        } catch {
            throw new Error('ارتباط با سیتانو برقرار نشد. دوباره تلاش کنید.');
        }
        if (response.status === 401 && secure && retry) {
            if (tokens.access_token === access) {
                refreshing ||= web.call('access')
                    .then(result => {
                        if (!result.access_token || result.me.personal_account_id !== personalId) throw new Error('نشست پایان یافته است. دوباره وارد شوید.');
                        tokens = result;
                    })
                    .finally(() => { refreshing = null; });
                await refreshing;
            }
            return request(path, {method,data,secure,binary}, false);
        }
        if (response.ok && binary) return response.blob();
        if (response.status === 204) return null;
        const body = await response.json().catch(() => ({}));
        if (!response.ok) {
            const code = body.code || body.error?.code || body.detail;
            const message = messages[code] || (response.status === 429
                ? 'تعداد درخواست‌ها زیاد است. کمی بعد دوباره تلاش کنید.'
                : response.status === 401 ? 'ورود تأیید نشد یا نشست پایان یافته است.'
                : response.status === 400 ? 'اطلاعات واردشده را بررسی کنید.'
                : 'درخواست انجام نشد. دوباره تلاش کنید.');
            throw new Error(message);
        }
        return body;
    }
    async function run(button, operation, target = status) {
        if (busy) return;
        busy = true;
        if (button) button.disabled = true;
        announce('در حال انجام…', false, target);
        try { await operation(); }
        catch (error) { announce(error.message, true, target); }
        finally { busy = false; if (button) button.disabled = false; }
    }
    function bind(form, operation, target = status) {
        form.addEventListener('submit', event => {
            event.preventDefault();
            run(event.submitter, () => operation(new FormData(form)), target);
        });
    }
    function setMode(next) {
        mode = next;
        otp.hidden = mode !== 'otp' || Boolean(challenge);
        verify.hidden = mode !== 'otp' || !challenge;
        password.hidden = mode !== 'password';
        root.querySelectorAll('[data-mode]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.mode === mode));
        });
    }
    root.querySelectorAll('[data-mode]').forEach(button => button.addEventListener('click', () => {
        if (!busy) { announce(''); setMode(button.dataset.mode); }
    }));
    find('[data-change-phone]').addEventListener('click', () => {
        if (busy) return;
        challenge = null;
        verify.reset();
        announce('');
        setMode('otp');
        otp.elements.phone.focus();
    });
    bind(otp, async data => {
        const phone = digits(String(data.get('phone'))).replace(/[\s()-]/g,'').replace(/^(?:\+98|0098|0)/,'');
        if (!/^9\d{9}$/.test(phone)) throw new Error('شماره موبایل ایران را وارد کنید.');
        const result = await request('auth/otp/request/', {method:'POST', data:{phone:'+98'+phone,country_code:'IR'}});
        if (result.delivery !== 'sms_accepted' || !result.challenge_id) throw new Error('ارسال پیامک تأیید نشد.');
        challenge = result.challenge_id;
        find('[data-phone-label]').textContent = 'کد ارسال‌شده به شمارهٔ ' + '۰۹•••••' + phone.slice(-4) + ' را وارد کنید.';
        setMode('otp');
        announce('کد ورود ارسال شد.');
        verify.elements.code.focus();
    });
    bind(verify, async data => {
        const code = digits(String(data.get('code')));
        if (!/^\d{6}$/.test(code) || !challenge) throw new Error('کد شش رقمی را وارد کنید.');
        const result = await request('auth/otp/verify/', {method:'POST', data:{challenge_id:challenge,code}});
        challenge = null;
        verify.reset();
        setMode('otp');
        await startLogin(result);
    });
    bind(password, async data => {
        let result;
        try {
            result = await request('auth/password/login/', {method:'POST', data:{
                identifier:String(data.get('identifier')).trim(), password:data.get('password'),country_code:'IR'
            }});
        } finally { password.elements.password.value = ''; }
        await startLogin(result);
    });
    function options(select, rows, label, selected = '') {
        select.replaceChildren(new Option(label, ''));
        rows.forEach(row => select.add(new Option(row.name, row.id)));
        select.value = selected || '';
    }
    async function loadCities(form, selected) {
        const province = form.elements.province.value, city = form.elements.city;
        options(city, [], 'انتخاب شهر');
        if (!province) return;
        const result = await request('locations/provinces/'+encodeURIComponent(province)+'/cities/?limit=500');
        if (form.elements.province.value === province) options(city,result.results,'انتخاب شهر',selected);
    }
    place.elements.province.addEventListener('change', () => {
        loadCities(place).catch(error => announce(error.message,true,find('[data-place-status]')));
    });
    function medicalVisibility() {
        const enabled = profile.elements.is_doctor.checked;
        find('[data-medical]').hidden = !enabled;
        profile.elements.medical_number.required = enabled;
    }
    profile.elements.is_doctor.addEventListener('change',medicalVisibility);
    async function loadPlaces() {
        const list = find('[data-places]');
        const result = await request(accountPath+'locations/', {secure:true});
        list.replaceChildren(...result.results.map(item => {
            const li = document.createElement('li');
            const label = document.createElement('label');
            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'profile_location';
            radio.checked = selectedPlace?.id === item.id;
            radio.addEventListener('change', () => {
                selectedPlace = item;
                find('[data-current-place]').textContent = 'موقعیت انتخاب‌شده: '+item.city;
            });
            label.append(radio,document.createTextNode([item.label,item.city].filter(Boolean).join('، ')));
            li.append(label);
            return li;
        }));
        if (!result.results.length) {
            const empty = document.createElement('li');
            empty.textContent = 'هنوز موقعیتی ثبت نشده است.';
            list.append(empty);
        }
    }
    async function loadAvatar(hasPhoto) {
        if (!hasPhoto) return;
        const blob = await request(accountPath+'photo/', {secure:true,binary:true});
        if (avatarUrl) URL.revokeObjectURL(avatarUrl);
        avatarUrl = URL.createObjectURL(blob);
        const image = find('[data-avatar]');
        image.src = avatarUrl;
        image.hidden = false;
    }
    async function startLogin(result) {
        if (!result.refresh_token) throw new Error('نشست ورود دریافت نشد.');
        const session = await web.call('start',{refresh_token:result.refresh_token});
        if (!session.access_token) throw new Error('نشست وب ایجاد نشد.');
        web.changed();
        await openProfile(session);
    }
    async function openProfile(result) {
        tokens = result;
        const me = await request('auth/me/', {secure:true});
        if (!/^[0-9a-f-]{36}$/i.test(me.personal_account_id || '')) throw new Error('پروفایل شخصی در دسترس نیست.');
        personalId = me.personal_account_id;
        accountPath = 'accounts/'+personalId+'/';
        if (me.profile_complete && !view) {
            location.replace(web.returnTo());
            return;
        }
        if (me.profile_complete && view === 'credentials') {
            await openCredentials();
            return;
        }
        const [record, locations, acceptance] = await Promise.all([
            request(accountPath,{secure:true}),
            request('locations/countries/IR/provinces/'),
            request('legal/acceptances/?app=citano',{secure:true})
        ]);
        if ((record.national_id_country && record.national_id_country !== 'IR') ||
            (record.country_id && record.country_id !== 'IR')) {
            await web.call('logout');
            web.changed();
            tokens = null;
            throw new Error('برای تکمیل پروفایل این حساب از اپلیکیشن سیتانو استفاده کنید.');
        }
        terms = acceptance.acceptance_required ? (await request('legal/documents/?app=citano')).documents : null;
        provinces = locations.results;
        for (const field of ['first_name','last_name','national_id','birth_date','occupation','email','gender','medical_number']) {
            profile.elements[field].value = record[field] || '';
        }
        profile.elements.is_doctor.checked = Boolean(record.is_doctor);
        medicalVisibility();
        profileCity = record.city_id || '';
        selectedPlace = null;
        find('[data-current-place]').textContent = profileCity && record.city ? 'موقعیت فعلی: '+record.city : 'برای تکمیل پروفایل یک موقعیت انتخاب کنید.';
        find('[data-consent]').hidden = !terms;
        profile.elements.consent.required = Boolean(terms);
        find('[data-profile-title]').textContent = me.profile_complete ? 'پروفایل من' : 'تکمیل پروفایل';
        find('[data-verified]').hidden = me.phone_verification_source !== 'sms';
        find('[data-login]').hidden = true;
        find('[data-profile]').hidden = false;
        root.classList.add('cauth-signed');
        const extras = await Promise.allSettled([loadPlaces(),loadAvatar(record.photo_url)]);
        announce(extras.some(item => item.status === 'rejected') ? 'بخشی از اطلاعات تکمیلی دریافت نشد.' : '');
    }
    bind(profile, async data => {
        const cityId = selectedPlace?.city_id || profileCity;
        if (!cityId) throw new Error('ابتدا از بخش موقعیت‌های من یک موقعیت اضافه یا انتخاب کنید.');
        const image = data.get('image');
        if (image?.size > 5 * 1024 * 1024) throw new Error('حجم عکس باید کمتر از ۵ مگابایت باشد.');
        if (terms) {
            await request('legal/acceptances/', {method:'POST',secure:true,data:{
                app:'citano',accepted:data.get('consent') === 'on',
                documents:terms.map(({id,sha256}) => ({id,sha256}))
            }});
            terms = null;
            find('[data-consent]').hidden = true;
            profile.elements.consent.required = false;
        }
        const fields = Object.fromEntries(['first_name','last_name','birth_date','gender','occupation','email'].map(key => [key,String(data.get(key) || '').trim()]));
        const record = await request(accountPath,{method:'PATCH',secure:true,data:{
            ...fields,national_id:digits(String(data.get('national_id'))),national_id_country:'IR',
            city_id:cityId,is_doctor:data.get('is_doctor') === 'on',
            medical_number:data.get('is_doctor') === 'on' ? digits(String(data.get('medical_number'))) : ''
        }});
        find('[data-profile-title]').textContent = record.profile_complete ? 'پروفایل من' : 'تکمیل پروفایل';
        if (image?.size) {
            const upload = new FormData();
            upload.append('image',image);
            try { await request(accountPath+'photo/',{method:'PUT',secure:true,data:upload}); }
            catch { throw new Error('مشخصات ذخیره شد، اما بارگذاری عکس انجام نشد.'); }
            profile.elements.image.value = '';
            await loadAvatar(true);
        }
        web.changed();
        if (record.profile_complete) { location.assign(web.returnTo()); return; }
        announce('پروفایل در حساب سیتانو ذخیره شد.');
    });
    const placeDialog = find('[data-place-dialog]');
    find('[data-add-place]').addEventListener('click', () => {
        if (busy) return;
        place.reset();
        options(place.elements.province,provinces,'انتخاب استان');
        options(place.elements.city,[],'انتخاب شهر');
        announce('',false,find('[data-place-status]'));
        placeDialog.showModal();
    });
    bind(place,async data => {
        const saved = await request(accountPath+'locations/',{method:'POST',secure:true,data:{
            kind:data.get('kind'),label:data.get('label'),city_id:data.get('city'),address:data.get('address')
        }});
        selectedPlace = saved;
        find('[data-current-place]').textContent = 'موقعیت انتخاب‌شده: '+saved.city;
        placeDialog.close();
        announce('موقعیت ذخیره شد.');
        try { await loadPlaces(); }
        catch { announce('موقعیت ذخیره شد، اما فهرست موقعیت‌ها دریافت نشد.',true); }
    },find('[data-place-status]'));
    root.querySelectorAll('[data-close]').forEach(button => button.addEventListener('click', () => button.closest('dialog').close()));
    root.querySelectorAll('[data-legal]').forEach(button => button.addEventListener('click', () => run(button,async () => {
        const documents = terms || (await request('legal/documents/?app=citano')).documents;
        const selected = documents.filter(item => button.dataset.legal === 'terms' ? item.kind.startsWith('terms_') : item.kind === 'privacy');
        if (!selected.length) throw new Error('سند در دسترس نیست.');
        find('[data-legal-title]').textContent = button.textContent;
        find('[data-legal-body]').textContent = selected.map(doc => doc.title+'\n\n'+doc.body).join('\n\n');
        find('[data-legal-dialog]').showModal();
        announce('');
    })));
    const credentials = find('[data-credentials-form]');
    let editChallenge;
    async function openCredentials() {
        const result = await request('auth/credentials/',{secure:true});
        credentials.elements.username.value = result.username || '';
        find('[data-login]').hidden = true;
        find('[data-profile]').hidden = true;
        find('[data-credentials]').hidden = false;
        announce('');
    }
    find('[data-credentials-code]').addEventListener('click', event => run(event.currentTarget,async () => {
        const result = await request('auth/credentials/edit/request/',{method:'POST',secure:true,data:{}});
        if (result.delivery !== 'sms_accepted' || !result.challenge_id) throw new Error('ارسال پیامک تأیید نشد.');
        editChallenge = result.challenge_id;
        announce('کد تأیید تغییر ارسال شد.');
    }));
    bind(credentials,async data => {
        const code = digits(String(data.get('code')));
        if (!editChallenge || !/^\d{6}$/.test(code)) throw new Error('ابتدا کد تأیید را دریافت و وارد کنید.');
        const proof = await request('auth/credentials/edit/verify/',{method:'POST',secure:true,data:{challenge_id:editChallenge,code}});
        const update = {username:String(data.get('username') || '').trim() || null,verification_token:proof.verification_token};
        if (data.get('new_password')) update.new_password = data.get('new_password');
        try {
            const result = await request('auth/credentials/edit/',{method:'PUT',secure:true,data:update});
            if (result.reauthentication_required) {
                await web.call('logout');
                web.changed();
                location.reload();
                return;
            }
            location.assign(web.returnTo());
        } finally {
            credentials.elements.new_password.value = '';
            credentials.elements.code.value = '';
            editChallenge = null;
        }
    });
    find('[data-logout]').addEventListener('click', event => run(event.currentTarget,async () => {
        await web.call('logout');
        tokens = null;
        web.changed();
        location.assign(web.returnTo());
    }));
    async function checkOwner() {
        if (!personalId) return;
        try {
            const session = await web.call('state');
            if (session.me?.personal_account_id !== personalId) location.reload();
        } catch { /* A temporary outage does not invalidate the account form. */ }
    }
    window.addEventListener('citano-session-changed',checkOwner);
    window.addEventListener('focus',checkOwner);
    run(null, async () => {
        const result = await web.call('access');
        if (result.access_token) await openProfile(result);
        else announce('');
    });
    otp.querySelector('button[type=submit]').disabled = false;
})();
