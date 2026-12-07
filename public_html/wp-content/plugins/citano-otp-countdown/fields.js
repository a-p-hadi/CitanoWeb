(() => {
    const flagBase = new URL('flags/', document.currentScript.src);
    const phone = document.querySelector('[data-citano-account] [data-otp] [name=phone]');
    const code = document.querySelector('[data-citano-account] [data-verify] [name=code]');
    if (!phone || !code) return;

    const phoneRow = phone.closest('.cauth-phone');
    const prefix = phoneRow?.querySelector('span');
    if (prefix) {
        const flag = document.createElement('img');
        flag.alt = '';
        flag.className = 'citano-phone-flag';
        flag.setAttribute('aria-hidden', 'true');
        const arrow = document.createElement('i');
        arrow.setAttribute('aria-hidden', 'true');
        prefix.prepend(flag);
        prefix.append(arrow);
        prefix.classList.add('citano-phone-prefix');
        phoneRow.classList.add('citano-phone-row');
        phoneRow.dir = 'ltr';
        const display = document.createTextNode('');
        const country = document.createElement('select');
        country.name = 'phone_country';
        country.setAttribute('aria-label', 'کشور و پیش‌شمارهٔ موبایل');
        const names = new Intl.DisplayNames(['fa'], {type: 'region'});
        const entries = {IR:'98', AF:'93', IQ:'964', TR:'90', AE:'971', OM:'968', QA:'974', KW:'965', SA:'966', AM:'374', AZ:'994', GE:'995', PK:'92', IN:'91', DE:'49', GB:'44', FR:'33', CA:'1', US:'1', AU:'61'};
        for (const [region, callingCode] of Object.entries(entries)) {
            const option = new Option(names.of(region) + ' (+' + callingCode + ')', region);
            option.dataset.callingCode = callingCode;
            country.add(option);
        }
        prefix.replaceChildren(flag, display, arrow, country);
        function showCountry() {
            flag.src = new URL(country.value.toLowerCase() + '.svg', flagBase).href;
            display.textContent = '+' + country.selectedOptions[0].dataset.callingCode;
            phone.placeholder = country.value === 'IR' ? '912 345 6789' : 'شماره موبایل';
        }
        country.addEventListener('change', showCountry);
        showCountry();
    }

    const field = document.createElement('span');
    field.className = 'citano-code-field';
    field.dir = 'ltr';
    const cells = document.createElement('span');
    cells.className = 'citano-code-cells';
    cells.setAttribute('aria-hidden', 'true');
    const boxes = Array.from({length: 6}, () => cells.appendChild(document.createElement('span')));
    code.before(field);
    field.append(cells, code);

    function paint() {
        const value = code.value;
        const active = Math.min(code.selectionStart ?? value.length, 5);
        boxes.forEach((box, index) => {
            box.textContent = value[index] ?? '';
            box.classList.toggle('is-active', index === active);
        });
    }
    function submitCompleteCode() {
        if (code.value.length === 6) {
            code.form.requestSubmit(code.form.querySelector('button[type=submit]'));
        }
    }
    code.addEventListener('input', () => {
        const cursor = code.selectionStart ?? code.value.length;
        const count = code.value.slice(0, cursor).replace(/[^0-9۰-۹٠-٩]/g, '').length;
        code.value = code.value.replace(/[^0-9۰-۹٠-٩]/g, '');
        code.setSelectionRange(count, count);
        paint();
        submitCompleteCode();
    });
    code.addEventListener('paste', event => {
        const value = event.clipboardData?.getData('text').replace(/[^0-9۰-۹٠-٩]/g, '');
        if (value?.length !== 6) return;
        event.preventDefault();
        code.value = value;
        paint();
        submitCompleteCode();
    });
    code.addEventListener('focus', paint);
    code.ownerDocument.addEventListener('selectionchange', () => {
        if (document.activeElement === code) paint();
    });
    code.form.addEventListener('reset', () => queueMicrotask(paint));
    paint();
})();




