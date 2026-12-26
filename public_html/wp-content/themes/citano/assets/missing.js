(() => {
    const nav = document.querySelector('.missing-main nav');
    if (!nav) return;
    const retry = nav.querySelector('.missing-retry');
    if (retry) {
        const label = retry.querySelector('span');
        const text = label.textContent;
        const end = Date.now() + Number(retry.dataset.wait) * 1000;
        const tick = () => {
            const remaining = Math.max(0, Math.ceil((end - Date.now()) / 1000));
            retry.disabled = remaining > 0;
            label.textContent = remaining ? text + ' (' + remaining.toLocaleString('fa-IR') + ' ثانیه)' : text;
            if (remaining) setTimeout(tick, 1000);
        };
        tick();
        retry.hidden = false;
        // Navigate with GET so a failed booking or payment POST is never resubmitted.
        retry.addEventListener('click', () => location.assign(location.pathname + location.search));
    }
    if (!/smart[- ]?tv|tizen|web[0o]s|netcast|hbbtv|android.+\btv\b|googletv|aft[a-z]|viera/i.test(navigator.userAgent)) return;
    document.body.classList.add('missing-tv');
    const available = () => Array.from(nav.querySelectorAll('a,button:not(:disabled)'));
    available()[0].focus();
    nav.addEventListener('keydown', event => {
        if (!['ArrowLeft','ArrowRight','ArrowDown','ArrowUp'].includes(event.key)) return;
        const links = available();
        const vertical = getComputedStyle(nav).flexDirection === 'column';
        const pos = a => vertical ? a.offsetTop : -a.offsetLeft;
        links.sort((a,b) => pos(a) - pos(b));
        const step = ['ArrowLeft','ArrowDown'].includes(event.key) ? 1 : -1;
        event.preventDefault();
        links[(links.indexOf(document.activeElement) + step + links.length) % links.length].focus();
    });
})();
