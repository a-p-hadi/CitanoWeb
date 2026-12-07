(() => {
    const locations = document.querySelector('[data-cdr-locations]');
    if (!locations) return;
    const country = locations.querySelector('[name=country]');
    const province = locations.querySelector('[name=province]');
    const city = locations.querySelector('[name=city]');
    const status = locations.parentElement.querySelector('[data-cdr-location-status]');
    let request;
    function reset(select) {
        select.options.length = 1;
        select.value = '';
        select.disabled = true;
    }
    async function load(level, parent, select) {
        request?.abort();
        status.textContent = '';
        if (!parent) return;
        const controller = new AbortController();
        request = controller;
        const url = new URL(locations.dataset.cdrLocations, location.href);
        url.searchParams.set('level', level);
        url.searchParams.set('parent', parent);
        status.textContent = 'در حال دریافت فهرست…';
        try {
            const response = await fetch(url, {signal: controller.signal});
            if (!response.ok) throw new Error();
            const {results} = await response.json();
            if (controller.signal.aborted) return;
            for (const item of results) select.add(new Option(item.name, item.id));
            select.disabled = !results.length;
            status.textContent = results.length ? '' : 'موردی برای این محدوده ثبت نشده است.';
        } catch {
            if (!controller.signal.aborted) status.textContent = 'فهرست دریافت نشد. دوباره انتخاب کنید.';
        }
    }
    province.disabled = province.options.length < 2;
    city.disabled = city.options.length < 2;
    country.addEventListener('change', () => {
        reset(province);
        reset(city);
        load('provinces', country.value, province);
    });
    province.addEventListener('change', () => {
        reset(city);
        load('cities', province.value, city);
    });
})();
