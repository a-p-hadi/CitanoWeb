(() => {
    const dialog = document.getElementById('citano-invite');
    if (!dialog) return;
    const close = dialog.querySelector('a');
    const button = dialog.querySelector('button');
    const message = dialog.querySelector('[role=status]');
    const link = dialog.querySelector('input');
    dialog.showModal();
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        close.click();
    });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) close.click();
    });
    close.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        location.replace(close.href);
    });
    window.addEventListener('citano-session-changed', () => location.reload());
    button.addEventListener('click', async () => {
        message.hidden = false;
        if (link.value) {
            try {
                await navigator.clipboard.writeText(link.value);
                message.textContent = 'لینک دعوت کپی شد.';
            } catch {
                link.select();
                message.textContent = 'لینک انتخاب شد. آن را کپی کنید.';
            }
            return;
        }
        button.disabled = true;
        message.textContent = 'در حال دریافت لینک دعوت…';
        try {
            const session = await window.CitanoWebSession.call('access');
            if (!session.access_token) {
                const login = new URL('/index.php?citano_account=1', location.origin);
                login.searchParams.set('return_to', location.pathname);
                location.assign(login);
                return;
            }
            const response = await fetch('https://api.citano.ir/api/v1/referral-campaigns/' + dialog.dataset.id + '/link/', {
                method: 'POST', redirect: 'error', cache: 'no-store',
                headers: {Authorization: 'Bearer ' + session.access_token, 'X-Client-App':'citano',
                    'X-Client-Platform':'web', 'X-Client-Build':'2'}
            });
            if (response.status === 404) {
                message.textContent = 'این کمپین دیگر فعال نیست.';
                button.hidden = true;
                return;
            }
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (!/^https:\/\/ca9\.ir\/[a-zA-Z0-9]{6}$/.test(result.short_url)) throw new Error();
            link.value = result.short_url;
            link.hidden = false;
            message.textContent = 'لینک شخصی خود را برای دوستانتان بفرستید.';
            button.textContent = 'کپی لینک دعوت';
        } catch {
            message.textContent = 'دریافت لینک ممکن نشد. دوباره تلاش کنید.';
        } finally {
            button.disabled = false;
        }
    });
})();
