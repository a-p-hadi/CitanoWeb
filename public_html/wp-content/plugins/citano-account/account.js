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
    const persianCalendar = new Intl.DateTimeFormat('fa-IR-u-ca-persian-nu-latn', {
        year:'numeric',month:'2-digit',day:'2-digit',timeZone:'UTC'
    });
    const iranCalendar = new Intl.DateTimeFormat(persianCalendar.resolvedOptions().locale, {
        year:'numeric',month:'2-digit',day:'2-digit',timeZone:'Asia/Tehran'
    });
    const dayMilliseconds = 86400000;
    const persianDigits = text => text.replace(/\d/g,digit => '۰۱۲۳۴۵۶۷۸۹'[digit]);
    function persianDateParts(date, calendar = persianCalendar) {
        const parts = calendar.formatToParts(date);
        return ['year','month','day'].map(type => Number(parts.find(part => part.type === type).value));
    }
    function displayBirthDate(value) {
        if (!value) return '';
        return formatPersianDate(persianDateParts(new Date(value+'T00:00:00Z')));
    }
    function formatPersianDate(parts) {
        return persianDigits(parts
            .map((part,index) => String(part).padStart(index === 0 ? 4 : 2,'0'))
            .join('/'));
    }
    function saveBirthDate(value, allowFuture = false) {
        const match = /^(\d{4})[/-](\d{1,2})[/-](\d{1,2})$/.exec(digits(value.trim()));
        const invalidDate = 'تاریخ تولد شمسی را به شکل سال/ماه/روز و با تاریخ معتبر وارد کنید.';
        if (!match) throw new Error(invalidDate);
        const [year,month,day] = match.slice(1).map(Number);
        if (!year || month < 1 || month > 12 || day < 1 || day > 31) throw new Error(invalidDate);
        const key = (y,m,d) => y*10000+m*100+d;
        const target = key(year,month,day);
        if (!allowFuture && target > key(...persianDateParts(new Date(),iranCalendar))) throw new Error('تاریخ تولد نمی‌تواند در آینده باشد.');
        let first = Date.UTC(year+621,0,1)/dayMilliseconds;
        let last = Date.UTC(year+623,0,1)/dayMilliseconds;
        while (first <= last) {
            const middle = Math.floor((first+last)/2);
            const date = new Date(middle*dayMilliseconds);
            const current = key(...persianDateParts(date));
            if (current === target) return date.toISOString().slice(0,10);
            if (current < target) first = middle+1;
            else last = middle-1;
        }
        throw new Error(invalidDate);
    }
    let challenge, tokens, personalId, accountPath, provinces, avatarUrl, terms, refreshing;
    let mode = 'otp', busy = false;
    let profileCity = '', profilePhone = '', selectedPlace = null;
    let profileCoordinates = null, editingPlace = null;
    function announce(message, error = false, target = status) {
        target.textContent = message;
        target.dataset.error = String(error);
    }
    const messages = {
        invalid_code:'کد واردشده درست نیست.',
        unsupported_mobile_country:'ارسال کد پیامکی برای این کشور فعال نیست.',
        invalid_challenge:'کد منقضی شده است. دوباره کد بگیرید.',
        otp_attempts_exceeded:'تعداد تلاش‌ها به حد مجاز رسیده است.',
        invalid_credentials:'نام کاربری یا رمز عبور درست نیست.',
        invalid_login_username:'قالب نام کاربری معتبر نیست.',
        weak_password:'رمز عبور ضعیف یا شبیه اطلاعات حساب است. رمز دیگری انتخاب کنید.',
        invalid_national_id:'کد ملی معتبر وارد کنید.',
        national_id_already_used:'این کد ملی قبلاً ثبت شده است.',
        phone_already_used:'این شماره موبایل قبلاً ثبت شده است.',
        medical_number_required:'شماره نظام پزشکی را وارد کنید.'
    };
    async function request(path, {method = 'GET', data, secure = false, binary = false, signal} = {}, retry = true) {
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
                method, headers:requestHeaders, credentials:'omit', cache:'no-store', signal,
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
            throw Object.assign(new Error(message),{code, details:body.error?.detail});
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
    const qrButton = find('[data-show-qr]');
    const qrImage = find('[data-qr-image]');
    const qrTime = find('[data-qr-time]');
    const qrNote = find('[data-qr-note]');
    let pairing;
    function stopPairing(message = '') {
        pairing?.abort();
        pairing = null;
        qrImage.replaceChildren();
        qrTime.textContent = '۰۰:۰۰';
        qrNote.textContent = message;
        qrButton.disabled = false;
    }
    async function startPairing() {
        stopPairing('در حال ساخت کد…');
        qrButton.disabled = true;
        pairing = new AbortController();
        const {signal} = pairing;
        const active = () => !signal.aborted && !find('[data-login]').hidden;
        const started = Date.now();
        const timeout = setTimeout(() => stopPairing('دریافت کد طول کشید. دوباره تلاش کنید.'),15000);
        signal.addEventListener('abort', () => clearTimeout(timeout), {once:true});
        try {
            const start = await request('auth/web/start/', {method:'POST',data:{},signal});
            clearTimeout(timeout);
            if (!active()) return;
            if (!/^https:\/\/(?:api|login)\.citano\.ir\/pair\/web\/#[-_A-Za-z0-9]{32}$/.test(start.qr_payload) ||
                !/^[-_A-Za-z0-9]{43}$/.test(start.poll) || !Number.isInteger(start.expires_in) || start.expires_in < 1) {
                throw new Error('کد ورود معتبر نیست.');
            }
            const qr = window.qrcode(0,'H');
            qr.addData(start.qr_payload);
            qr.make();
            const image = document.createElement('canvas');
            image.setAttribute('role','img');
            image.setAttribute('aria-label','کد ورود سیتانو');
            const size = qr.getModuleCount();
            image.width = image.height = (size + 8) * 8;
            const ctx = image.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0,0,image.width,image.height);
            ctx.fillStyle = '#052c48';
            for(let y=0;y<size;y++) for(let x=0;x<size;x++) {
                if(qr.isDark(y,x)) ctx.fillRect((x+4)*8,(y+4)*8,8,8);
            }
            qrImage.replaceChildren(image);
            qrNote.textContent = '';
            qrButton.disabled = false;
            const end = started + start.expires_in * 1000;
            const tick = () => {
                const left = Math.ceil((end-Date.now())/1000);
                if (left <= 0) return stopPairing('کد منقضی شد. کد جدید بگیرید.');
                const clock = [Math.floor(left/60),left%60].map(n=>String(n).padStart(2,'0')).join(':');
                qrTime.textContent = clock.replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]);
            };
            const timer = setInterval(tick, 500);
            signal.addEventListener('abort', () => clearInterval(timer), {once:true});
            tick();
            while (active()) {
                await new Promise(resolve => setTimeout(resolve,3000));
                if (!active()) return;
                if (busy || document.hidden || Date.now() >= end) continue;
                const result = await request('auth/web/poll/', {method:'POST',data:{poll:start.poll},signal});
                if (!active()) return;
                if (result.pending) continue;
                while (active() && busy) await new Promise(resolve => setTimeout(resolve,150));
                if (!active() || Date.now() >= end) return;
                return run(qrButton, () => startLogin(result));
            }
        } catch (error) {
            if (active()) stopPairing(error.message || 'کد در دسترس نیست.');
        }
    }
    qrButton.addEventListener('click', () => { if (!busy) startPairing(); });
    window.addEventListener('pagehide', () => stopPairing());
    window.addEventListener('pageshow', event => {
        if (event.persisted && !find('[data-login]').hidden) startPairing();
    });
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
    let pendingKey;
    bind(otp, async data => {
        const country = otp.elements.phone_country;
        const region = country?.value || 'IR';
        const prefix = '+' + (country?.selectedOptions[0]?.dataset.callingCode || '98');
        const raw = String(data.get('phone')).replace(/[۰-۹]/g, digit => String(digit.charCodeAt(0) - 1776))
            .replace(/[٠-٩]/g, digit => String(digit.charCodeAt(0) - 1632)).replace(/[\s()-]/g, '');
        const phone = raw.startsWith('+') ? raw : raw.startsWith('00') ? '+' + raw.slice(2) : prefix + raw.replace(/^0/, '');
        if (!phone.startsWith(prefix) || !/^\+[1-9]\d{6,14}$/.test(phone) || (region === 'IR' && !/^\+989\d{9}$/.test(phone))) {
            throw new Error('شماره موبایل معتبر برای کشور انتخاب‌شده وارد کنید.');
        }
        const key = 'citano.login.pending.' + (region === 'IR' ? phone.slice(3) : region + '.' + phone);
        let saved;
        try {
            for (const item of Object.keys(localStorage)) {
                if (!item.startsWith('citano.login.pending.')) continue;
                const entry = JSON.parse(localStorage.getItem(item));
                if (!entry || !(entry.until > Date.now())) localStorage.removeItem(item);
                else if (item === key && typeof entry.id === 'string') saved = entry;
            }
        } catch {}
        const resumed = Boolean(saved);
        if (!saved) {
            const result = await request('auth/otp/request/', {method:'POST', data:{phone,country_code:region}});
            if (result.delivery !== 'sms_accepted' || !result.challenge_id) throw new Error('ارسال پیامک تأیید نشد.');
            saved = {id:result.challenge_id, until:Date.now() + 120000};
            try { localStorage.setItem(key, JSON.stringify(saved)); } catch {}
        }
        challenge = saved.id;
        pendingKey = key;
        verify.dataset.resendAt = String(saved.until);
        find('[data-phone-label]').textContent = 'کد ارسال‌شده به شمارهٔ ' + '•••••' + phone.slice(-4) + ' را وارد کنید.';
        setMode('otp');
        announce(resumed ? 'کدی را که پیش‌تر برای شما پیامک شد وارد کنید.' : 'کد ورود ارسال شد.');
        verify.elements.code.focus();
    });
    bind(verify, async data => {
        const code = digits(String(data.get('code')));
        if (!/^\d{6}$/.test(code) || !challenge) throw new Error('کد شش رقمی را وارد کنید.');
        function clearPending() {
            try {
                if (JSON.parse(localStorage.getItem(pendingKey))?.id === challenge) localStorage.removeItem(pendingKey);
            } catch {}
        }
        let result;
        try {
            result = await request('auth/otp/verify/', {method:'POST', data:{challenge_id:challenge,code}});
        } catch (error) {
            if (error.message === messages.invalid_challenge || error.message === messages.otp_attempts_exceeded) {
                clearPending();
                delete verify.dataset.resendAt;
                challenge = null;
                verify.reset();
                setMode('otp');
            }
            throw error;
        }
        clearPending();
        challenge = null;
        verify.reset();
        web.showWait?.();
        let navigating = false;
        try {
            navigating = await startLogin(result);
        } finally {

            if (!navigating) {
                setMode('otp');
                web.hideWait?.();
            }
        }
    });
    bind(password, async data => {
        web.showWait?.();
        let navigating = false;
        try {
            const result = await request('auth/password/login/', {method:'POST', data:{
                identifier:String(data.get('identifier')).trim(), password:data.get('password'),country_code:'IR'
            }});
            navigating = await startLogin(result);
        } finally {
            password.elements.password.value = '';
            if (!navigating) web.hideWait?.();
        }
    });
    function options(select, rows, label, selected = '') {
        select.replaceChildren(new Option(label, ''));
        rows.forEach(row => select.add(new Option(row.name, row.id)));
        select.value = selected || '';
    }
    const birthPicker = find('[data-birth-picker]');
    const birthInput = profile.elements.birth_date;
    const birthYear = find('[data-birth-year]');
    const birthMonth = find('[data-birth-month]');
    const birthGrid = find('[data-birth-grid]');
    const birthDays = find('[data-birth-days]');
    const birthHint = find('[data-birth-hint]');
    const birthMonths = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور',
        'مهر','آبان','آذر','دی','بهمن','اسفند'];
    const birthNumber = index => ({id:String(index),name:persianDigits(String(index))});
    function updateBirthPicker(year, month, day) {
        const [currentYear,currentMonth,currentDay] = persianDateParts(new Date(),iranCalendar);
        birthYear.value = year ? String(year) : '';
        const monthCount = year === currentYear ? currentMonth : 12;
        options(birthMonth,year ? birthMonths.slice(0,monthCount).map((name,index) => ({id:String(index+1),name})) : [],
            'ماه',month ? String(month) : '');
        birthMonth.disabled = !birthYear.value;
        birthGrid.hidden = !birthMonth.value;
        birthHint.hidden = !birthGrid.hidden;
        birthDays.replaceChildren();
        if (birthGrid.hidden) return;
        const firstDate = saveBirthDate(formatPersianDate([year,month,1]));
        const offset = (new Date(firstDate+'T00:00:00Z').getUTCDay()+1)%7;
        let dayCount = month < 7 ? 31 : 30;
        if (month === 12) {
            try { saveBirthDate(formatPersianDate([year,12,30]),true); }
            catch { dayCount = 29; }
        }
        const lastSelectable = year === currentYear && month === currentMonth ? currentDay : dayCount;
        for (let week = 0; week < Math.ceil((offset+dayCount)/7); week++) {
            const row = birthDays.insertRow();
            for (let column = 0; column < 7; column++) {
                const cell = row.insertCell();
                const number = week*7+column-offset+1;
                if (number < 1 || number > dayCount) continue;
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = persianDigits(String(number));
                button.disabled = number > lastSelectable;
                if (number === day) button.classList.add('is-selected');
                button.addEventListener('click',() => {
                    birthInput.value = formatPersianDate([year,month,number]);
                    clearProfileError('birth_date');
                    closeBirthPicker();
                });
                cell.append(button);
            }
        }
    }
    function closeBirthPicker() {
        birthPicker.open = false;
        birthPicker.querySelector('summary').focus();
    }
    const birthInputRow = birthInput.closest('.cauth-birth-input-row');
    document.addEventListener('click',event => {
        if (birthPicker.open && !birthInputRow.contains(event.target)) birthPicker.open = false;
    },true);
    birthPicker.addEventListener('toggle',() => {
        if (!birthPicker.open) return;
        const [currentYear] = persianDateParts(new Date(),iranCalendar);
        const typed = /^(\d{4})[/-](\d{1,2})[/-](\d{1,2})$/.exec(digits(birthInput.value.trim()));
        const [year,month,day] = typed ? typed.slice(1).map(Number) : [];
        options(birthYear,Array.from({length:currentYear},(_,index) => birthNumber(currentYear-index)),'سال');
        updateBirthPicker(year,month,day);
    });
    birthPicker.addEventListener('change',event => {
        const year = Number(birthYear.value);
        const month = event.target === birthYear ? 0 : Number(birthMonth.value);
        const [savedYear,savedMonth,savedDay] = digits(birthInput.value).split(/[/-]/).map(Number);
        updateBirthPicker(year,month,year === savedYear && month === savedMonth ? savedDay : 0);
        if (event.target === birthYear && year) birthMonth.focus();
        if (event.target === birthMonth && month) birthDays.querySelector('button:not(:disabled)')?.focus();
    });
    birthPicker.addEventListener('keydown',event => {
        if (event.key === 'Escape' && birthPicker.open) {
            event.preventDefault();
            closeBirthPicker();
        }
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
        if(root.classList.contains('cauth-edit-profile')){
            renderSavedPlaces(result.results);
            return;
        }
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
                clearProfileError('city_id');
            });
            const separator=['home','work'].includes(item.kind)||['خانه','محل کار'].includes(item.label)?': ':'، ';
            label.append(radio,document.createTextNode([item.label,item.city].filter(Boolean).join(separator)));
            li.append(label);
            return li;
        }));
        if (!result.results.length) {
            const empty = document.createElement('li');
            empty.textContent = 'هنوز موقعیتی ثبت نشده است.';
            list.append(empty);
        }
    }
    function renderSavedPlaces(places){
        const list=find('[data-places]');
        const sameCity=places.filter(item=>item.city_id===profileCity);
        const current=selectedPlace?.id||sameCity.find(item=>profileCoordinates&&
            item.latitude!==null&&item.longitude!==null&&
            Number(item.latitude)===Number(profileCoordinates.latitude)&&Number(item.longitude)===Number(profileCoordinates.longitude))?.id||
            (!profileCoordinates&&sameCity.length===1?sameCity[0].id:null);
        list.replaceChildren();
        if(!places.length){
            const empty=document.createElement('li');
            empty.textContent='هنوز نشانی‌ای ذخیره نشده است.';
            list.append(empty);
            return;
        }
        for(const item of places){
            const row=document.createElement('li');
            const label=document.createElement('label');
            const radio=document.createElement('input');
            radio.type='radio';
            radio.name='profile_location';
            radio.checked=item.id===current;
            radio.addEventListener('change',()=>{
                if(busy){renderSavedPlaces(places);return;}
                run(null,async()=>{
                    try{
                        const coordinates={latitude:item.latitude??null,longitude:item.longitude??null};
                        const saved=await request(accountPath,{method:'PATCH',secure:true,data:{city_id:item.city_id,...coordinates}});
                        selectedPlace=item;
                        profileCity=saved.city_id;
                        profileCoordinates=item.latitude==null||item.longitude==null?null:coordinates;
                        renderSavedPlaces(places);
                        announce('موقعیت فعلی به‌روز شد.');
                    }catch(error){renderSavedPlaces(places);throw error;}
                });
            });
            const icon=document.createElement('span');
            icon.className='dashicons '+({home:'dashicons-admin-home',work:'dashicons-portfolio'}[item.kind]||'dashicons-location');
            icon.setAttribute('aria-hidden','true');
            const address=document.createElement('span');
            const title=document.createElement('strong');
            const city=document.createElement('small');
            title.textContent=item.label;
            city.textContent=item.city;
            address.append(title,city);
            label.append(radio,icon,address);
            row.append(label);
            if(item.id===current){
                const badge=document.createElement('span');
                badge.className='cauth-current-badge';
                badge.textContent='موقعیت فعلی';
                row.append(badge);
            }
            const actions=document.createElement('div');
            actions.className='cauth-address-actions';
            for(const [text,glyph,action] of [
                ['ویرایش','dashicons-edit',()=>openPlaceEditor(item)],
                ['حذف','dashicons-trash',button=>{
                    if(!window.confirm('این نشانی حذف شود؟'))return;
                    run(button,async()=>{
                        await request(accountPath+'locations/'+encodeURIComponent(item.id)+'/',{method:'DELETE',secure:true});
                        if(selectedPlace?.id===item.id)selectedPlace=null;
                        await loadPlaces();
                        announce('نشانی حذف شد.');
                    });
                }]
            ]){
                const button=document.createElement('button');
                button.type='button';
                button.className=text==='حذف'?'cauth-address-delete':'cauth-outline';
                button.setAttribute('aria-label',text+' '+item.label);
                const icon=document.createElement('span');
                icon.className='dashicons '+glyph;
                icon.setAttribute('aria-hidden','true');
                button.append(icon,document.createTextNode(text));
                button.addEventListener('click',()=>{if(!busy)action(button);});
                actions.append(button);
            }
            row.append(actions);
            list.append(row);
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
        stopPairing();
        const session = await web.call('start',{refresh_token:result.refresh_token});
        if (!session.access_token) throw new Error('نشست وب ایجاد نشد.');
        web.changed();
        return openProfile(session);
    }
    async function openProfile(result) {
        tokens = result;
        const me = await request('auth/me/', {secure:true});
        if (!/^[0-9a-f-]{36}$/i.test(me.personal_account_id || '')) throw new Error('پروفایل شخصی در دسترس نیست.');
        personalId = me.personal_account_id;
        profilePhone=me.phone||'';
        accountPath = 'accounts/'+personalId+'/';
        if (me.profile_complete && !view) {
            location.replace(web.returnTo());
            return true;
        }
        if (view === 'family-add' && me.profile_complete) {
            const [locations,owner]=await Promise.all([
                request('locations/countries/IR/provinces/'),
                request(accountPath,{secure:true})
            ]);
            provinces=locations.results;
            const spouse=profile.elements.relationship.querySelector('option[value="spouse"]');
            const oppositeGender={male:'female',female:'male'}[owner.gender];
            spouse.dataset.gender=oppositeGender||'';
            spouse.disabled=!oppositeGender;
            profile.reset();
            profile.elements.relationship.disabled=false;
            profile.elements.relationship.required=true;
            updateFamilyGender();
            find('[data-family-relationship]').hidden=false;
            find('[data-family-back]').hidden=false;
            find('[data-logout]').hidden=true;
            find('.cauth-doctor-row').hidden=true;
            find('[data-verified]').hidden=true;
            find('[data-login]').hidden=true;
            find('[data-profile]').hidden=false;
            root.classList.add('cauth-signed','cauth-add-family-member');
            medicalVisibility();
            announce('');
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
            find('[data-login]').hidden = false;
            throw new Error('برای تکمیل پروفایل این حساب از اپلیکیشن سیتانو استفاده کنید.');
        }
        terms = acceptance.acceptance_required ? (await request('legal/documents/?app=citano')).documents : null;
        provinces = locations.results;
        for (const field of ['first_name','last_name','national_id','occupation','email','gender','medical_number']) {
            profile.elements[field].value = record[field] || '';
        }
        profile.elements.birth_date.value = displayBirthDate(record.birth_date);
        updateNationalMask();
        profile.elements.is_doctor.checked = Boolean(record.is_doctor);
        medicalVisibility();
        profileCity = record.city_id || '';
        profileCoordinates=record.latitude!=null&&record.longitude!=null?{latitude:record.latitude,longitude:record.longitude}:null;
        selectedPlace = null;
        find('[data-current-place]').textContent = profileCity && record.city ? 'موقعیت فعلی: '+record.city : 'برای تکمیل پروفایل یک موقعیت انتخاب کنید.';
        find('[data-consent]').hidden = !terms;
        profile.elements.consent.required = Boolean(terms);
        find('[data-profile-title]').textContent = me.profile_complete ? 'پروفایل من' : 'تکمیل پروفایل';
        find('[data-verified]').hidden = me.phone_verification_source !== 'sms';
        find('[data-login]').hidden = true;
        find('[data-profile]').hidden = false;
        const editingProfile=me.profile_complete&&view==='profile';
        root.classList.toggle('cauth-edit-profile',editingProfile);
        find('[data-profile-sidebar]').hidden=!editingProfile;
        find('.cauth-locations').hidden=editingProfile;
        if(editingProfile){
            find('[data-locations-title]').textContent='نشانی‌های ذخیره‌شده';
            find('[data-add-place]').textContent='＋ افزودن نشانی';
            for(const link of root.querySelectorAll('[data-profile-nav-view]')){
                const url=new URL(link.href);
                const returnTo=new URL(web.returnTo());
                url.searchParams.set('return_to',returnTo.pathname+returnTo.search+returnTo.hash);
                link.href=url.href;
            }
        }
        root.classList.add('cauth-signed');
        const extras = await Promise.allSettled(editingProfile?[loadAvatar(record.photo_url)]:[loadPlaces(),loadAvatar(record.photo_url)]);
        announce(extras.some(item => item.status === 'rejected') ? 'بخشی از اطلاعات تکمیلی دریافت نشد.' : '');
        const panel=new URL(location.href).searchParams.get('profile_panel');
        if(editingProfile&&['addresses','phone','family'].includes(panel)){
            setTimeout(()=>find('[data-profile-'+panel+']').click(),0);
        }
    }
    const profileAddressTab=find('[data-profile-addresses]');
    const profileInfoTab=find('[data-profile-nav-view="profile"]');
    function showProfileAddresses(show){
        root.classList.toggle('cauth-show-addresses',show);
        profile.hidden=show;
        find('.cauth-profile-actions').hidden=show;
        find('.cauth-locations').hidden=!show;
        profileInfoTab.toggleAttribute('aria-current',!show);
        profileAddressTab.toggleAttribute('aria-current',show);
        (show?profileAddressTab:profileInfoTab).setAttribute('aria-current','page');
    }
    function goToProfilePanel(panel){
        const url=new URL(profileInfoTab.href);
        url.searchParams.set('profile_panel',panel);
        location.assign(url);
    }
    profileAddressTab.addEventListener('click',()=>{
        if(view==='credentials'){goToProfilePanel('addresses');return;}
        if(!root.classList.contains('cauth-edit-profile')||busy)return;
        if(!credentialPanel.hidden)closeCredentials();
        if(!phonePanel.hidden)closePhonePanel();
        closeFamilyPanel();
        showProfileAddresses(true);
        run(profileAddressTab,async()=>{await loadPlaces();announce('');});
    });
    profileInfoTab.addEventListener('click',event=>{
        if(view==='credentials'||(!profile.hidden&&credentialPanel.hidden))return;
        event.preventDefault();
        if(busy)return;
        if(!credentialPanel.hidden)closeCredentials();
        else if(!phonePanel.hidden)closePhonePanel();
        else if(!familyPanel.hidden)closeFamilyPanel();
        else showProfileAddresses(false);
        announce('');
    });
    function profileFields(name) {
        return name === 'city_id'
            ? [find('[data-add-place]')]
            : Array.from(profile.querySelectorAll('[name="'+CSS.escape(name)+'"]'));
    }
    const profileFieldMessages={
        first_name:'نام را وارد کنید.',
        last_name:'نام خانوادگی را وارد کنید.',
        national_id:'کد ملی معتبر ۱۰ رقمی وارد کنید.',
        birth_date:'تاریخ تولد شمسی معتبر را به ترتیب سال، ماه و روز وارد کنید.',
        gender:'جنسیت را انتخاب کنید.',
        email:'ایمیل را با قالب معتبر وارد کنید.',
        occupation:'عنوان شغل را بررسی کنید. حداکثر ۱۰۰ نویسه مجاز است.',
        medical_number:'شماره نظام پزشکی معتبر وارد کنید.',
        consent:'برای ادامه، قوانین و حریم خصوصی را بپذیرید.',
        city_id:'یک موقعیت اضافه یا انتخاب کنید.'
    };
    function updateNationalMask(){
        const input=profile.elements.national_id;
        const value=digits(input.value.trim());
        const mask=/^\d{10}$/.test(value)?'••••••'+persianDigits(value.slice(-4)):'';
        find('[data-national-mask]').textContent=mask;
        input.classList.toggle('cauth-mask-ready',Boolean(mask));
    }
    function markProfileField(name,message){
        const fields=profileFields(name), first=fields[0];
        if(!first)return;
        const id='cauth-error-'+name;
        let note=document.getElementById(id);
        if(!note){
            note=document.createElement('span');
            note.id=id;
            note.className='cauth-field-error';
            if(name==='gender')first.closest('fieldset').append(note);
            else if(name==='birth_date')first.closest('.cauth-birth-input-row').after(note);
            else if(name==='national_id')first.closest('.cauth-national-wrap').after(note);
            else if(name==='image')first.closest('label').after(note);
            else first.after(note);
        }
        note.textContent=message;
        for(const field of fields){
            field.setAttribute('aria-invalid','true');
            const descriptions=(field.getAttribute('aria-describedby')||'').split(/\s+/).filter(Boolean);
            field.setAttribute('aria-describedby',[...new Set([...descriptions,id])].join(' '));
        }
        return first;
    }
    function clearProfileError(name){
        const id='cauth-error-'+name;
        document.getElementById(id)?.remove();
        for(const field of profileFields(name)){
            field.removeAttribute('aria-invalid');
            const descriptions=(field.getAttribute('aria-describedby')||'').split(/\s+/).filter(value=>value&&value!==id);
            if(descriptions.length)field.setAttribute('aria-describedby',descriptions.join(' '));
            else field.removeAttribute('aria-describedby');
        }
    }
    function fieldError(message,field) {
        return Object.assign(new Error(message),{field});
    }
    profile.addEventListener('invalid', event => {
        const {name,validity,maxLength}=event.target;
        if(!name)return;
        const reason=validity.tooLong?'حداکثر '+persianDigits(String(maxLength))+' نویسه وارد کنید.':profileFieldMessages[name];
        markProfileField(name,reason||'مقدار این فیلد را بررسی کنید.');
    },true);
    function clearProfileField(event) {
        if(event.target.name)clearProfileError(event.target.name);
        if(event.target.name==='is_doctor'&&!event.target.checked)clearProfileError('medical_number');
    }
    profile.addEventListener('input',clearProfileField);
    profile.addEventListener('change',clearProfileField);
    profile.elements.national_id.addEventListener('input',updateNationalMask);
    function updateFamilyGender(){
        const gender=profile.elements.relationship.selectedOptions[0]?.dataset.gender;
        for(const radio of profile.querySelectorAll('input[name="gender"]')){
            if(gender||radio.disabled)radio.checked=radio.value===gender;
            radio.disabled=Boolean(gender);
        }
        clearProfileError('gender');
    }
    profile.elements.relationship.addEventListener('change',updateFamilyGender);
    async function saveProfile(data) {
        const cityId = selectedPlace?.city_id || profileCity;
        if (!cityId&&!root.classList.contains('cauth-edit-profile')) throw fieldError('ابتدا از بخش موقعیت‌های من یک موقعیت اضافه یا انتخاب کنید.','city_id');
        const image = data.get('image');
        if (image?.size > 5 * 1024 * 1024) throw fieldError('حجم عکس باید کمتر از ۵ مگابایت باشد.','image');
        let birthDate;
        try { birthDate = saveBirthDate(String(data.get('birth_date') || '')); }
        catch(error) { throw fieldError(error.message,'birth_date'); }
        if (terms) {
            await request('legal/acceptances/', {method:'POST',secure:true,data:{
                app:'citano',accepted:data.get('consent') === 'on',
                documents:terms.map(({id,sha256}) => ({id,sha256}))
            }});
            terms = null;
            find('[data-consent]').hidden = true;
            profile.elements.consent.required = false;
        }
        const fields = Object.fromEntries(['first_name','last_name','gender','occupation','email'].map(key => [key,String(data.get(key) || '').trim()]));
        const values={
            ...fields,birth_date:birthDate,national_id:digits(String(data.get('national_id'))),national_id_country:'IR',
            ...(cityId?{city_id:cityId}:{}),is_doctor:data.get('is_doctor') === 'on',
            medical_number:data.get('is_doctor') === 'on' ? digits(String(data.get('medical_number'))) : ''
        };
        const addingFamily=view==='family-add'&&!profile.elements.relationship.disabled;
        const record=addingFamily
            ? await request('accounts/',{method:'POST',secure:true,data:{
                ...values,display_name:(fields.first_name+' '+fields.last_name).trim().slice(0,100),
                relationship:profile.elements.relationship.selectedOptions[0].dataset.relationship,
                gender:profile.elements.relationship.selectedOptions[0].dataset.gender||fields.gender,
                saved_locations:[selectedPlace]
            }})
            : await request(accountPath,{method:'PATCH',secure:true,data:values});
        if(addingFamily){
            if(image?.size){
                const upload=new FormData();
                upload.append('image',image);
                try{await request('accounts/'+record.id+'/photo/',{method:'PUT',secure:true,data:upload});}
                catch{location.assign(familyListUrl('photo'));return;}
            }
            goToProfilePanel('family');
            return;
        }
        find('[data-profile-title]').textContent = record.profile_complete ? 'پروفایل من' : 'تکمیل پروفایل';
        if (image?.size) {
            const upload = new FormData();
            upload.append('image',image);
            try { await request(accountPath+'photo/',{method:'PUT',secure:true,data:upload}); }
            catch(error) {
                if(error.code==='validation_error'||error.code==='invalid_photo')
                    throw fieldError('مشخصات ذخیره شد، اما این عکس پذیرفته نشد.','image');
                throw new Error('مشخصات ذخیره شد، اما بارگذاری عکس انجام نشد.');
            }
            profile.elements.image.value = '';
            await loadAvatar(true);
        }
        web.changed();
        if (record.profile_complete) { location.assign(web.returnTo()); return; }
        announce('پروفایل در حساب سیتانو ذخیره شد.');
    }
    bind(profile,async data=>{
        profile.querySelectorAll('[aria-invalid]').forEach(field=>clearProfileError(field.name));
        clearProfileError('city_id');
        try { await saveProfile(data); }
        catch(error){
            const fieldByCode={
                invalid_national_id:'national_id',national_id_already_used:'national_id',
                medical_number_required:'medical_number',invalid_medical_number:'medical_number',
                invalid_profile_gender:'gender',birth_date_in_future:'birth_date'
            };
            const field=error.field||fieldByCode[error.code];
            const detailFields=error.code==='validation_error'&&error.details&&typeof error.details==='object'
                ? Object.keys(error.details) : [];
            const marked=[...new Set([field,...detailFields].filter(Boolean))].map(name=>{
                const detail=error.details?.[name];
                const code=Array.isArray(detail)?detail[0]:detail;
                const reason=field===name&&(error.field||messages[error.code])?error.message:
                    code==='birth_date_in_future'||error.code==='birth_date_in_future'?'تاریخ تولد نمی‌تواند در آینده باشد.':
                    messages[code]||profileFieldMessages[name]||'مقدار این فیلد را بررسی کنید.';
                return markProfileField(name,reason);
            });
            marked.find(Boolean)?.focus();
            throw error;
        }
    });
    const placeDialog = find('[data-place-dialog]');
    const placeStatus = find('[data-place-status]');
    const placeQuery = find('[data-place-query]');
    const placeResults = find('[data-place-results]');
    let map, marker, point, placeSelection = 0, searchRevision = 0;
    const cityNames = value => String(value || '').normalize('NFKC')
        .replace(/[يى]/g,'ی').replace(/ك/g,'ک')
        .replace(/^(?:استان|شهر|شهرستان)\s+/, '').replace(/[\s‌]+/g,'').toLowerCase();
    const matches = (row, name) => [row.name,row.name_en].some(value => value && cityNames(value) === cityNames(name));
    function updateRegion() {
        const {province,city} = place.elements;
        find('[data-map-province]').textContent = province.value ? province.selectedOptions[0].text : '—';
        find('[data-map-city]').textContent = city.value ? city.selectedOptions[0].text : '—';
    }
    function positionMap(lat, lng, center) {
        point = {latitude:lat.toFixed(6),longitude:lng.toFixed(6)};
        if (map) {
            marker ||= L.marker([lat,lng],{
                icon:L.divIcon({className:'cauth-map-pin',html:'<span></span>',iconSize:[34,42],iconAnchor:[17,39]}),
                interactive:false,keyboard:false
            }).addTo(map);
            marker.setLatLng([lat,lng]);
            if (center) map.setView([lat,lng],Math.max(16,map.getZoom()));
        }
    }
    function geocode(action, data) {
        return request('locations/geocode/'+action+'/',{method:'POST',secure:true,data});
    }
    async function selectPoint(lat, lng, {address, center = false} = {}) {
        if (busy || !placeDialog.open) return;
        const revision = ++placeSelection;
        const {province,city} = place.elements;
        province.value = '';
        options(city,[],'انتخاب شهر');
        updateRegion();
        positionMap(lat,lng,center);
        announce('در حال شناسایی شهر…',false,placeStatus);
        const current = () => placeDialog.open && revision === placeSelection;
        try {
            const result = address || (await geocode('reverse',point)).results[0];
            if (!current()) return;
            if (result?.countryCode && result.countryCode !== 'IR') {
                point = null;
                if (marker) { marker.remove(); marker = null; }
                throw new Error('موقعیتی در ایران انتخاب کنید.');
            }
            const region = provinces.find(row => matches(row,result?.province));
            if (!region) throw new Error('استان و شهر را از فهرست انتخاب کنید.');
            province.value = region.id;
            updateRegion();
            const {results} = await request('locations/provinces/'+encodeURIComponent(region.id)+'/cities/?limit=500');
            if (!current()) return;
            const resolved = results.find(row => matches(row,result.city)) || results.find(row => matches(row,result.district));
            options(city,results,'انتخاب شهر',resolved?.id);
            updateRegion();
            if (!resolved) throw new Error('شهر را از فهرست انتخاب کنید.');
            announce('',false,placeStatus);
        } catch (error) {
            if (!current()) return;
            find('.cauth-place-manual').open = true;
            announce(error.message,true,placeStatus);
        }
    }
    place.elements.province.addEventListener('change',async () => {
        const revision = ++placeSelection;
        const {province,city} = place.elements;
        const provinceId = province.value;
        options(city,[],'انتخاب شهر');
        updateRegion();
        if (!provinceId) return;
        try {
            const {results} = await request('locations/provinces/'+encodeURIComponent(provinceId)+'/cities/?limit=500');
            if (revision !== placeSelection) return;
            options(city,results,'انتخاب شهر');
            announce('',false,placeStatus);
        } catch (error) {
            if (revision === placeSelection) announce(error.message,true,placeStatus);
        }
    });
    place.elements.city.addEventListener('change',() => {
        ++placeSelection;
        updateRegion();
        announce('',false,placeStatus);
    });
    async function searchPlace() {
        const query = placeQuery.value.trim();
        if (!query || busy) return;
        const revision = ++searchRevision;
        placeResults.hidden = true;
        announce('در حال جست‌وجو…',false,placeStatus);
        try {
            const {results} = await geocode('search',{query});
            if (revision !== searchRevision || !placeDialog.open) return;
            placeResults.replaceChildren(...results.filter(item => item.countryCode === 'IR').map(item => {
                const li = document.createElement('li');
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = item.address || [item.city,item.province].filter(Boolean).join('، ');
                button.addEventListener('click',() => {
                    placeResults.hidden = true;
                    selectPoint(item.latitude,item.longitude,{address:item,center:true});
                });
                li.append(button);
                return li;
            }));
            placeResults.hidden = !placeResults.childElementCount;
            announce(placeResults.hidden ? 'نتیجه‌ای پیدا نشد. روی نقشه انتخاب کنید یا شهر را دستی وارد کنید.' : '',false,placeStatus);
        } catch (error) {
            if (revision === searchRevision && placeDialog.open) announce(error.message,true,placeStatus);
        }
    }
    find('[data-place-search]').addEventListener('click',searchPlace);
    placeQuery.addEventListener('input',() => { ++searchRevision; placeResults.hidden = true; });
    placeQuery.addEventListener('keydown',event => {
        if (event.key === 'Enter') { event.preventDefault(); searchPlace(); }
    });
    find('[data-place-gps]').addEventListener('click',() => {
        if (busy) return;
        if (!navigator.geolocation) {
            announce('موقعیت‌یابی در این مرورگر در دسترس نیست.',true,placeStatus);
            return;
        }
        const revision = ++placeSelection;
        announce('در حال دریافت موقعیت فعلی…',false,placeStatus);
        navigator.geolocation.getCurrentPosition(({coords}) => {
            if (revision === placeSelection) selectPoint(coords.latitude,coords.longitude,{center:true});
        },() => {
            if (revision === placeSelection && placeDialog.open) announce('موقعیت فعلی دریافت نشد. روی نقشه انتخاب کنید.',true,placeStatus);
        },{timeout:10000,maximumAge:0});
    });
    const locationLabels = {home:'خانه',work:'محل کار'};
    function updatePlaceLabel() {
        const custom = place.elements.kind.value === 'other';
        find('[data-place-label]').hidden = !custom;
        place.elements.label.required = custom;
        place.elements.label.disabled = !custom;
    }
    place.addEventListener('change',event => {
        if (event.target.name === 'kind') updatePlaceLabel();
    });
    placeDialog.addEventListener('close',() => { ++placeSelection; ++searchRevision; });
    async function openPlaceEditor(item=null) {
        if (busy) return;
        editingPlace=item;
        place.reset();
        find('#cauth-place-title').textContent=item?'ویرایش نشانی':'افزودن موقعیت';
        if(item){
            place.elements.kind.value=item.kind;
            place.elements.label.value=item.label;
            place.elements.address.value=item.address||'';
        }
        updatePlaceLabel();
        point = null;
        if (marker) { marker.remove(); marker = null; }
        placeResults.hidden = true;
        find('.cauth-place-manual').open = false;
        options(place.elements.province,provinces,'انتخاب استان');
        options(place.elements.city,[],'انتخاب شهر');
        updateRegion();
        announce('',false,placeStatus);
        placeDialog.showModal();
        if (!map && window.L) {
            map = L.map(find('[data-place-map]'),{zoomControl:false,scrollWheelZoom:true}).setView([32.4,53],5);
            L.control.zoom({position:'bottomleft',zoomInTitle:'بزرگ‌نمایی',zoomOutTitle:'کوچک‌نمایی'}).addTo(map);
            map.attributionControl.setPrefix(false);
            const hint = find('.cauth-place-hint');
            const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{
                maxZoom:19,referrerPolicy:'strict-origin-when-cross-origin',
                attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            });
            tiles.on('tileerror',() => {
                hint.textContent = 'بخشی از نقشه بارگیری نشد. می‌توانید جست‌وجو کنید یا شهر را دستی انتخاب کنید.';
            });
            tiles.addTo(map);
            map.on('click',({latlng}) => {
                ++searchRevision;
                placeResults.hidden = true;
                selectPoint(latlng.lat,latlng.lng);
            });
        }
        if (map) map.invalidateSize();
        else find('.cauth-place-manual').open = true;
        if(item){
            if(item.latitude!=null&&item.longitude!=null)positionMap(Number(item.latitude),Number(item.longitude),true);
            const revision=++placeSelection;
            place.elements.province.value=item.province_id;
            updateRegion();
            try{
                const {results}=await request('locations/provinces/'+encodeURIComponent(item.province_id)+'/cities/?limit=500');
                if(!placeDialog.open||revision!==placeSelection)return;
                options(place.elements.city,results,'انتخاب شهر',item.city_id);
                updateRegion();
            }catch(error){
                if(placeDialog.open&&revision===placeSelection)announce(error.message,true,placeStatus);
            }
        }
    }
    find('[data-add-place]').addEventListener('click',()=>openPlaceEditor());
    bind(place,async data => {
        if (!data.get('city')) throw new Error('ابتدا شهر موقعیت را مشخص کنید.');
        const kind = data.get('kind');
        const label = kind === 'other' ? String(data.get('label') || '').trim() : locationLabels[kind];
        if (!label) throw new Error('برای این موقعیت یک عنوان وارد کنید.');
        if(view==='family-add'&&!profile.elements.relationship.disabled){
            selectedPlace={kind,label,city_id:data.get('city'),address:data.get('address'),...point};
            find('[data-current-place]').textContent='موقعیت انتخاب‌شده: '+place.elements.city.selectedOptions[0].textContent;
            clearProfileError('city_id');
            placeDialog.close();
            announce('');
            return;
        }
        const path=accountPath+'locations/'+(editingPlace?encodeURIComponent(editingPlace.id)+'/':'');
        const saved = await request(path,{method:editingPlace?'PATCH':'POST',secure:true,data:{
            kind,label,city_id:data.get('city'),address:data.get('address'),...point
        }});
        if(!root.classList.contains('cauth-edit-profile')){
            selectedPlace = saved;
            find('[data-current-place]').textContent = 'موقعیت انتخاب‌شده: '+saved.city;
        }else if(selectedPlace?.id===saved.id){
            selectedPlace=null;
        }
        clearProfileError('city_id');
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
    const phonePanel=find('[data-profile-phone-panel]');
    const phoneTab=find('[data-profile-phone]');
    const phoneRequest=find('[data-profile-phone-request]');
    const phoneVerify=find('[data-profile-phone-verify]');
    const phoneStatus=find('[data-profile-phone-status]');
    const resend=find('[data-phone-resend]');
    const codeFields=Array.from(phoneVerify.querySelectorAll('input'));
    let phoneChallenge, nextPhone='', resendAt=0, phoneTimer;
    function maskPhone(value){
        const local=digits(value).replace(/^\+98/,'0');
        return local.length>=8?persianDigits(local.slice(0,4))+' ••• '+persianDigits(local.slice(-4)):'—';
    }
    function setPhoneStep(verifying){
        phoneRequest.hidden=verifying;
        phoneVerify.hidden=!verifying;
        find('[data-phone-send]').hidden=verifying;
        find('[data-phone-submit]').hidden=!verifying;
        for(const step of phonePanel.querySelectorAll('[data-phone-step]')){
            const first=step.dataset.phoneStep==='request';
            const current=first!==verifying;
            step.classList.toggle('is-done',first&&verifying);
            step.querySelector('span').textContent=first?(verifying?'✓':'۱'):'۲';
            if(current)step.setAttribute('aria-current','step');
            else step.removeAttribute('aria-current');
        }
    }
    function closePhonePanel(){
        clearInterval(phoneTimer);
        phoneChallenge=null;
        nextPhone='';
        phonePanel.hidden=true;
        root.classList.remove('cauth-show-phone');
        phoneTab.removeAttribute('aria-current');
        showProfileAddresses(false);
        phoneTab.focus();
    }
    phoneTab.addEventListener('click',()=>{
        if(view==='credentials'){goToProfilePanel('phone');return;}
        if(busy||!phonePanel.hidden)return;
        closeFamilyPanel();
        if(!credentialPanel.hidden)closeCredentials();
        showProfileAddresses(false);
        profileInfoTab.removeAttribute('aria-current');
        phoneTab.setAttribute('aria-current','page');
        profile.hidden=true;
        root.classList.add('cauth-show-phone');
        phonePanel.hidden=false;
        phoneRequest.reset();
        phoneVerify.reset();
        find('[data-phone-current]').textContent=maskPhone(profilePhone);
        setPhoneStep(false);
        announce('',false,phoneStatus);
        phoneRequest.elements.phone.focus();
    });
    phonePanel.querySelectorAll('[data-phone-cancel]').forEach(button=>button.addEventListener('click',()=>{
        if(!busy)closePhonePanel();
    }));
    find('[data-phone-edit]').addEventListener('click',()=>{
        if(busy)return;
        clearInterval(phoneTimer);
        phoneChallenge=null;
        setPhoneStep(false);
        phoneRequest.elements.phone.focus();
        announce('',false,phoneStatus);
    });
    function updateResend(){
        const remaining=Math.max(0,Math.ceil((resendAt-Date.now())/1000));
        resend.disabled=remaining>0;
        resend.textContent=remaining
            ?'ارسال مجدد کد تا '+persianDigits(String(Math.floor(remaining/60)).padStart(2,'0')+':'+String(remaining%60).padStart(2,'0'))
            :'ارسال مجدد کد';
        if(!remaining)clearInterval(phoneTimer);
    }
    async function sendPhoneCode(phone){
        const result=await request('auth/phone-change/request/',{method:'POST',secure:true,data:{phone,country_code:'IR'}});
        if(result.delivery!=='sms_accepted'||!result.challenge_id)throw new Error('ارسال پیامک تأیید نشد.');
        phoneChallenge=result.challenge_id;
        nextPhone=phone;
        find('[data-phone-new]').textContent=maskPhone(phone);
        phoneVerify.reset();
        setPhoneStep(true);
        clearInterval(phoneTimer);
        resendAt=Date.now()+120000;
        updateResend();
        phoneTimer=setInterval(updateResend,1000);
        codeFields[0].focus();
        announce('کد تأیید به شمارهٔ جدید ارسال شد.',false,phoneStatus);
    }
    bind(phoneRequest,async data=>{
        const phone=digits(String(data.get('phone'))).replace(/[\s()-]/g,'').replace(/^(?:\+98|0098|0)/,'');
        if(!/^9\d{9}$/.test(phone))throw new Error('شماره موبایل ایران را وارد کنید.');
        await sendPhoneCode('+98'+phone);
    },phoneStatus);
    resend.addEventListener('click',()=>{
        if(!busy&&nextPhone&&Date.now()>=resendAt)run(null,()=>sendPhoneCode(nextPhone),phoneStatus);
    });
    function wireCodeFields(fields){
        function fill(value,index){
            const input=digits(value).replace(/\D/g,'');
            if(!input){fields[index].value='';return;}
            const start=input.length>=6?0:index;
            const end=Math.min(start+input.length,fields.length);
            for(let i=start;i<end;i++)fields[i].value=input[i-start];
            fields[Math.min(end,fields.length-1)].focus();
        }
        fields.forEach((field,index)=>{
            field.addEventListener('input',()=>fill(field.value,index));
            field.addEventListener('paste',event=>{
                event.preventDefault();
                fill(event.clipboardData.getData('text'),index);
            });
            field.addEventListener('keydown',event=>{
                if(event.key==='Backspace'&&!field.value&&index>0)fields[index-1].focus();
            });
        });
    }
    wireCodeFields(codeFields);
    bind(phoneVerify,async data=>{
        const code=codeFields.map(field=>field.value).join('');
        if(!phoneChallenge||!/^\d{6}$/.test(code))throw new Error('کد شش رقمی را وارد کنید.');
        const result=await request('auth/phone-change/verify/',{method:'POST',secure:true,data:{challenge_id:phoneChallenge,code}});
        phoneChallenge=null;
        const session=await web.call('start',{refresh_token:result.refresh_token});
        if(session.me?.personal_account_id!==personalId)throw new Error('شماره تغییر کرد. دوباره وارد حساب شوید.');
        profilePhone=nextPhone;
        tokens=session;
        web.changed();
        closePhonePanel();
        announce('شماره موبایل تغییر کرد.');
    },phoneStatus);
    const credentialPanel=find('[data-credentials]');
    const credentialRequest=find('[data-credentials-request]');
    const credentialVerify=find('[data-credentials-verify]');
    const credentialResend=find('[data-credentials-resend]');
    const credentialCode=Array.from(credentialVerify.querySelectorAll('input'));
    const credentialSave=find('[data-credentials-save]');
    const credentialTab=find('[data-profile-nav-view="credentials"]');
    let editChallenge, verificationToken, credentialHasPassword, originalUsername='', credentialTimer;
    wireCodeFields(credentialCode);
    function showCredentialStep(stage){
        credentialRequest.hidden=stage!=='request';
        credentialVerify.hidden=stage!=='verify';
        credentials.hidden=stage!=='details';
        const details=stage==='details';
        for(const step of credentialPanel.querySelectorAll('[data-credentials-step]')){
            const mobile=step.dataset.credentialsStep==='mobile';
            step.classList.toggle('is-done',mobile&&details);
            step.querySelector('span').textContent=mobile?(details?'✓':'۱'):'۲';
            if(mobile!==details)step.setAttribute('aria-current','step');
            else step.removeAttribute('aria-current');
        }
    }
    async function openCredentials(){
        const result=await request('auth/credentials/',{secure:true});
        closeFamilyPanel();
        if(!phonePanel.hidden)closePhonePanel();
        clearInterval(credentialTimer);
        editChallenge=verificationToken=null;
        credentials.reset();
        credentialVerify.reset();
        credentialSave.disabled=true;
        originalUsername=result.username||'';
        credentialHasPassword=result.has_password;
        credentials.elements.username.value=originalUsername;
        credentials.elements.new_password.required=!credentialHasPassword;
        find('[data-credentials-password-label]').textContent=credentialHasPassword?'رمز عبور جدید (اختیاری)':'رمز عبور جدید';
        for(const number of credentialPanel.querySelectorAll('[data-credentials-phone]'))number.textContent=maskPhone(profilePhone);
        const previous=new URL(web.returnTo());
        for(const link of root.querySelectorAll('[data-profile-nav-view],[data-credentials-back]')){
            const url=new URL(link.href);
            url.searchParams.set('return_to',previous.pathname+previous.search+previous.hash);
            link.href=url.href;
        }
        profileInfoTab.removeAttribute('aria-current');
        profileAddressTab.removeAttribute('aria-current');
        credentialTab.setAttribute('aria-current','page');
        find('[data-profile-sidebar]').hidden=false;
        find('[data-login]').hidden=true;
        find('[data-profile]').hidden=true;
        credentialPanel.hidden=false;
        root.classList.add('cauth-signed','cauth-edit-profile','cauth-edit-credentials');
        showCredentialStep('request');
        announce('');
    }
    function closeCredentials(){
        clearInterval(credentialTimer);
        editChallenge=verificationToken=null;
        credentials.reset();
        credentialVerify.reset();
        credentialTab.removeAttribute('aria-current');
        credentialPanel.hidden=true;
        root.classList.remove('cauth-edit-credentials');
        find('[data-profile]').hidden=false;
        showProfileAddresses(false);
    }
    credentialTab.addEventListener('click',event=>{
        if(event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
        if(!root.classList.contains('cauth-edit-profile'))return;
        event.preventDefault();
        if(credentialPanel.hidden)run(null,openCredentials);
    });
    for(const link of credentialPanel.querySelectorAll('[data-credentials-back]')){
        link.addEventListener('click',event=>{
            if(view==='credentials'||event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
            event.preventDefault();
            if(busy)return;
            closeCredentials();
            profileInfoTab.focus();
            announce('');
        });
    }
    async function sendCredentialCode(){
        const result=await request('auth/credentials/edit/request/',{method:'POST',secure:true,data:{}});
        if(result.delivery!=='sms_accepted'||!result.challenge_id)throw new Error('ارسال پیامک تأیید نشد.');
        editChallenge=result.challenge_id;
        verificationToken=null;
        credentialVerify.reset();
        showCredentialStep('verify');
        clearInterval(credentialTimer);
        const resendAt=Date.now()+120000;
        function updateTimer(){
            const seconds=Math.max(0,Math.ceil((resendAt-Date.now())/1000));
            credentialResend.disabled=seconds>0;
            credentialResend.textContent=seconds?'ارسال مجدد کد تا '+persianDigits(String(Math.floor(seconds/60)).padStart(2,'0')+':'+String(seconds%60).padStart(2,'0')):'ارسال مجدد کد';
            if(!seconds)clearInterval(credentialTimer);
        }
        updateTimer();
        credentialTimer=setInterval(updateTimer,1000);
        credentialCode[0].focus();
        announce('');
    }
    find('[data-credentials-code]').addEventListener('click',event=>run(event.currentTarget,sendCredentialCode));
    credentialResend.addEventListener('click',()=>run(null,sendCredentialCode));
    bind(credentialVerify,async()=>{
        const code=credentialCode.map(field=>field.value).join('');
        if(!editChallenge||!/^\d{6}$/.test(code))throw new Error('کد شش رقمی را وارد کنید.');
        const proof=await request('auth/credentials/edit/verify/',{method:'POST',secure:true,data:{challenge_id:editChallenge,code}});
        if(!proof.verification_token)throw new Error('تأیید کد انجام نشد.');
        verificationToken=proof.verification_token;
        clearInterval(credentialTimer);
        showCredentialStep('details');
        credentials.elements.username.focus();
        announce('');
    });
    function credentialsValid(){
        const username=credentials.elements.username.value.trim().toLowerCase();
        const password=credentials.elements.new_password.value;
        const repeat=credentials.elements.repeat_password.value;
        const length=[...password].length>=10;
        const notNumeric=Boolean(password.trim())&&!/^\p{Nd}+$/u.test(password);
        find('[data-rule="length"]').classList.toggle('is-met',length);
        find('[data-rule="numeric"]').classList.toggle('is-met',notNumeric);
        const validUsername=!username||/^[a-z][a-z0-9_.]{2,31}$/.test(username);
        const validPassword=password?length&&notNumeric&&password===repeat:credentialHasPassword&&!repeat;
        return validUsername&&validPassword&&(username!==originalUsername||Boolean(password));
    }
    credentials.addEventListener('input',()=>{credentialSave.disabled=!credentialsValid();});
    for(const button of credentials.querySelectorAll('[data-password-toggle]')){
        button.addEventListener('click',()=>{
            const input=document.getElementById(button.getAttribute('aria-controls'));
            input.type=input.type==='password'?'text':'password';
            button.setAttribute('aria-pressed',String(input.type==='text'));
            button.setAttribute('aria-label',input.type==='text'?'پنهان‌کردن رمز عبور':'نمایش رمز عبور');
        });
    }
    bind(credentials,async data=>{
        if(!verificationToken||!credentialsValid())throw new Error('نام کاربری، رمز عبور و تکرار آن را بررسی کنید.');
        const username=String(data.get('username')||'').trim().toLowerCase();
        const update={verification_token:verificationToken};
        if(username!==originalUsername)update.username=username||null;
        if(data.get('new_password'))update.new_password=data.get('new_password');
        try{
            const result=await request('auth/credentials/edit/',{method:'PUT',secure:true,data:update});
            verificationToken=null;
            credentials.elements.new_password.value='';
            credentials.elements.repeat_password.value='';
            if(result.reauthentication_required){
                await web.call('logout');
                web.changed();
                location.reload();
                return;
            }
            if(view==='credentials')location.assign(profileInfoTab.href);
            else{
                closeCredentials();
                announce('نام کاربری ذخیره شد.');
            }
        }catch(error){
            if(error.code==='invalid_credential_verification'){
                verificationToken=null;
                showCredentialStep('request');
                throw new Error('مهلت تأیید پایان یافته است. دوباره کد بگیرید.');
            }
            throw error;
        }
    });

    const familyPanel=find('#cauth-family-panel');
    const familyTab=find('[data-profile-family]');
    const familyList=find('[data-family-members]');
    const familyDialog=find('[data-family-dialog]');
    const familyDetails=find('[data-family-details]');
    const familyStorageKey='citano-booking-recipient';
    function familyElement(tag,parent,value,className){
        const element=document.createElement(tag);
        if(value)element.textContent=value;
        if(className)element.className=className;
        parent.append(element);
        return element;
    }
    function familyIcon(parent,name){
        familyElement('span',parent,'','dashicons dashicons-'+name).setAttribute('aria-hidden','true');
    }
    function familyName(member){return member.full_name||member.display_name;}
    function familyRelation(member){
        if(member.is_personal||member.id===personalId)return 'خودم';
        const gender=member.gender;
        return {
            parent:gender==='male'?'پدر':gender==='female'?'مادر':'والد',
            child:gender==='male'?'پسر':gender==='female'?'دختر':'فرزند',
            sibling:gender==='male'?'برادر':gender==='female'?'خواهر':'خواهر یا برادر',
            spouse:'همسر',other:'سایر'
        }[member.relationship]||'—';
    }
    function familySelectable(member){
        return member.id===personalId||(member.is_active&&['owner','manager'].includes(member.permission));
    }
    function openFamilyDialog(title){
        find('[data-family-dialog-title]').textContent=title;
        familyDetails.hidden=false;
        familyDialog.showModal();
    }
    function showFamilyDetails(member){
        familyDetails.replaceChildren();
        const fields=[
            ['نام و نام خانوادگی',familyName(member)],['نسبت',familyRelation(member)],
            ['تاریخ تولد',displayBirthDate(member.birth_date)],['شهر',member.city]
        ];
        for(const [label,value] of fields){
            familyElement('dt',familyDetails,label);
            familyElement('dd',familyDetails,value||'—');
        }
        openFamilyDialog('اطلاعات عضو');
    }
    function renderFamily(members,selectedId){
        familyList.replaceChildren();
        find('[data-family-count]').textContent=persianDigits(String(members.length))+' نفر';
        for(const member of members){
            const selected=member.id===selectedId;
            const row=familyElement('li',familyList,'',selected?'is-active':'');
            const identity=familyElement('label',row,'','cauth-family-member');
            const radio=familyElement('input',identity);
            radio.type='radio';
            radio.name='cauth-booking-recipient';
            radio.disabled=!familySelectable(member);
            radio.checked=selected;
            const avatar=familyElement('span',identity,'','cauth-family-avatar');
            familyIcon(avatar,'admin-users');
            const name=familyElement('span',identity);
            familyElement('strong',name,familyName(member));
            familyElement('small',name,familyRelation(member));
            if(selected)familyElement('span',identity,'فعال','cauth-family-active');
            radio.addEventListener('change',()=>{
                try{
                    sessionStorage.setItem(familyStorageKey,JSON.stringify({owner:personalId,id:member.id}));
                }catch{
                    radio.checked=false;
                    const previous=familyList.querySelector('.is-active input');
                    if(previous)previous.checked=true;
                    announce('ذخیرهٔ انتخاب در مرورگر ممکن نشد.',true);
                    return;
                }
                const previous=familyList.querySelector('.is-active');
                previous?.classList.remove('is-active');
                previous?.querySelector('.cauth-family-active')?.remove();
                row.classList.add('is-active');
                familyElement('span',identity,'فعال','cauth-family-active');
                announce('');
            });
            const detail=familyElement('button',row,'مشاهده اطلاعات','cauth-family-view');
            detail.type='button';
            familyIcon(detail,'arrow-left-alt2');
            detail.addEventListener('click',()=>showFamilyDetails(member));
        }
    }
    async function loadFamily(){
        const {results}=await request('accounts/',{secure:true});
        const members=[...results.filter(member=>member.id===personalId),...results.filter(member=>member.id!==personalId)];
        let stored;
        try{stored=JSON.parse(sessionStorage.getItem(familyStorageKey));}catch{}
        const selected=stored?.owner===personalId&&members.some(member=>member.id===stored.id&&familySelectable(member));
        renderFamily(members,selected?stored.id:personalId);
    }
    function closeFamilyPanel(){
        if(familyPanel.hidden)return;
        familyPanel.hidden=true;
        root.classList.remove('cauth-show-family');
        familyTab.removeAttribute('aria-current');
        showProfileAddresses(false);
    }
    familyTab.addEventListener('click',()=>{
        if(view==='credentials'){goToProfilePanel('family');return;}
        if(busy||!root.classList.contains('cauth-edit-profile'))return;
        if(!phonePanel.hidden)closePhonePanel();
        if(!credentialPanel.hidden)closeCredentials();
        showProfileAddresses(false);
        profile.hidden=true;
        profileInfoTab.removeAttribute('aria-current');
        familyTab.setAttribute('aria-current','page');
        familyPanel.hidden=false;
        root.classList.add('cauth-show-family');
        run(familyTab,async()=>{
            await loadFamily();
            const url=new URL(location.href);
            const photoFailed=url.searchParams.get('family_notice')==='photo';
            if(photoFailed){
                url.searchParams.delete('family_notice');
                history.replaceState(history.state,'',url);
            }
            announce(photoFailed?'عضو اضافه شد، اما بارگذاری عکس انجام نشد.':'',photoFailed);
        });
    });
    find('[data-family-add]').addEventListener('click',()=>{
        if(busy)return;
        const url=new URL(profileInfoTab.href);
        url.searchParams.delete('profile_panel');
        url.searchParams.set('account_view','family-add');
        location.assign(url);
    });
    function familyListUrl(notice){
        const url=new URL(profileInfoTab.href);
        url.searchParams.set('profile_panel','family');
        if(notice)url.searchParams.set('family_notice',notice);
        return url.href;
    }
    find('[data-logout]').addEventListener('click', event => run(event.currentTarget,async () => {
        web.showWait?.();
        try {
            await web.call('logout');
            tokens = null;
            web.changed();
            location.assign(web.returnTo());
        } catch (error) {
            web.hideWait?.();
            throw error;
        }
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
        else {
            find('[data-login]').hidden = false;
            announce('');
            startPairing();
        }
    });
    otp.querySelector('button[type=submit]').disabled = false;
})();
