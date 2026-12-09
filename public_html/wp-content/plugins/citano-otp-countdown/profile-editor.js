(() => {
    const root = document.querySelector('[data-citano-account]');
    const view = new URL(location.href).searchParams.get('account_view');
    const card = root?.querySelector('[data-profile]');
    const form = card?.querySelector('[data-profile-form]');
    const places = card?.querySelector('.cauth-locations');
    const title = card?.querySelector('[data-profile-title]');
    const originalDate = form?.elements.birth_date;
    if (view !== 'profile' || !form || !places || !title || originalDate?.type !== 'date') return;
    const digits = text => text.replace(/[۰-۹٠-٩]/g, digit => String(digit.charCodeAt(0) % 16));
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

    const sidebar = document.createElement('nav');
    sidebar.className = 'citano-edit-nav';
    sidebar.setAttribute('aria-label', 'پروفایل من');
    sidebar.innerHTML = '<h2>پروفایل من</h2>';
    const info = document.createElement('button');
    info.type = 'button';
    info.textContent = 'اطلاعات حساب';
    const addresses = document.createElement('button');
    addresses.type = 'button';
    addresses.textContent = 'نشانی‌های ذخیره‌شده';
    const credentials = document.createElement('a');
    const credentialUrl = new URL(location.href);
    credentialUrl.searchParams.set('account_view', 'credentials');
    credentials.href = credentialUrl.href;
    credentials.textContent = 'امنیت و ورود';
    sidebar.append(info, addresses, credentials);
    card.before(sidebar);
    sidebar.hidden = true;

    const identity = document.createElement('div');
    identity.className = 'citano-edit-identity';
    const name = document.createElement('strong');
    const national = document.createElement('small');
    identity.append(name, national);


    const date = document.createElement('input');
    date.type = 'text';
    date.inputMode = 'numeric';
    date.dir = 'ltr';
    date.placeholder = '۱۳۷۰/۰۱/۱۵';
    date.required = originalDate.required;
    const dateLabel = originalDate.closest('label');




    date.addEventListener('input', () => {
        try {
            originalDate.value = date.value ? saveBirthDate(date.value) : '';
            date.setCustomValidity('');
        } catch (error) {
            originalDate.value = '';
            date.setCustomValidity(error.message);
        }
    });

    function selectPanel(showAddresses) {
        form.hidden = showAddresses;
        places.hidden = !showAddresses;
        info.setAttribute('aria-pressed', String(!showAddresses));
        addresses.setAttribute('aria-pressed', String(showAddresses));
    }
    info.addEventListener('click', () => selectPanel(false));
    addresses.addEventListener('click', () => selectPanel(true));

    function render() {
        const ready = !card.hidden && /پروفایل من|ویرایش پروفایل/.test(title.textContent);
        sidebar.hidden = !ready;
        if (!ready) return;
        root.classList.add('citano-edit-account');
        title.textContent = 'ویرایش پروفایل';
        form.querySelector('.cauth-photo-preview')?.after(identity);
        dateLabel.firstChild.textContent = 'تاریخ تولد (شمسی) *';
        originalDate.hidden = true;
        originalDate.required = false;
        originalDate.after(date);
        date.value = displayBirthDate(originalDate.value);
        name.textContent = [form.elements.first_name.value, form.elements.last_name.value].filter(Boolean).join(' ');
        const id = form.elements.national_id.value;
        national.textContent = id ? 'کد ملی: ••••••' + persianDigits(id.slice(-4)) : '';
        places.querySelector('h2').textContent = 'نشانی‌های ذخیره‌شده';
        selectPanel(false);
        observer.disconnect();
    }

    const observer = new MutationObserver(render);
    observer.observe(card, {attributes:true, attributeFilter:['hidden']});
    observer.observe(title, {childList:true});
    render();
})();

