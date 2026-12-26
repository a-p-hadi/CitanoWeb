(() => {
    const accountUrl = new URL('/login', location.origin);
    const isAccount = url => /^\/login\/?$/.test(url.pathname) || url.searchParams.has('citano_account');
    const channel = typeof BroadcastChannel === 'function' ? new BroadcastChannel('citano-account') : null;
    async function call(operation, fields = {}) {
        const response = await fetch('/wp-admin/admin-ajax.php?action=citano_web_session', {
            method:'POST', credentials:'same-origin', cache:'no-store',
            headers:{'Content-Type':'application/json','X-Citano-Session':'1'},
            body:JSON.stringify({operation,...fields})
        });
        if (response.status === 401) return {me:null};
        if (!response.ok) throw new Error('ارتباط با حساب سیتانو برقرار نشد.');
        return response.json();
    }
    function changed() {
        channel?.postMessage('changed');
        if (!channel) {
            try { localStorage.setItem('citano-account-event', String(Date.now())); } catch {}
        }
        window.dispatchEvent(new Event('citano-session-changed'));
    }
    if (channel) channel.onmessage = () => window.dispatchEvent(new Event('citano-session-changed'));
    else window.addEventListener('storage', event => {
        if (event.key === 'citano-account-event') window.dispatchEvent(new Event('citano-session-changed'));
    });
    function destination(view) {
        const url = new URL(accountUrl);
        if (view) url.searchParams.set('account_view',view);
        const current = new URL(location.href);
        if (!isAccount(current) && current.href !== location.origin + '/') {
            url.searchParams.set('return_to',current.pathname+current.search+current.hash);
        } else if (current.searchParams.has('return_to')) {
            const previous = new URL(returnTo());
            url.searchParams.set('return_to',previous.pathname+previous.search+previous.hash);
        }
        return url.href;
    }
    function returnTo() {
        const value = new URL(location.href).searchParams.get('return_to');
        if (value && value.startsWith('/') && !value.startsWith('//')) {
            const url = new URL(value,location.origin);
            if (url.origin === location.origin &&
                !isAccount(url) &&
                !/^\/wp-(admin|login)(\/|\.php|$)/.test(url.pathname)) return url.href;
        }
        return location.origin+'/';
    }
    window.CitanoWebSession = {call,changed,returnTo};
    const mobileRegister = document.querySelector('#citano-mobile-menu .cm-menu-footer .cm-register');
    if (mobileRegister) {
        const mobileLogin = document.querySelector('#primary-menu [data-citano-login]') || document.createElement('a');
        mobileLogin.classList.add('citano-account-mobile','cm-register');
        mobileLogin.dataset.citanoLogin = '1';
        mobileLogin.textContent = 'ورود/عضویت';
        mobileLogin.addEventListener('click', () => document.dispatchEvent(new Event('citano:close-menu')));
        mobileRegister.replaceWith(mobileLogin);
    }
    const links = [...document.querySelectorAll('[data-citano-login]')];
    if (!links.length) return;
    for (const link of links) {
        link.href = destination();
        link.addEventListener('click', () => { link.href = destination(); });
    }
    function icon(kind) {
        const paths = {
            profile:'M13 6l5 5M4 20l4-1 12-12a2.8 2.8 0 0 0-4-4L4 15z',
            credentials:'M7 10V7a5 5 0 0 1 10 0v3M6 10h12a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2zm6 5v2',
            logout:'M11 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h6m0-9h11m-4-4 4 4-4 4'
        };
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns,'svg');
        svg.setAttribute('viewBox','0 0 24 24');
        svg.setAttribute('aria-hidden','true');
        const path = document.createElementNS(ns,'path');
        path.setAttribute('d',paths[kind]);
        svg.append(path);
        return svg;
    }
    function menu(name) {
        const details = document.createElement('details');
        details.className = 'citano-user-menu';
        const summary = document.createElement('summary');
        summary.textContent = name || 'حساب سیتانو';
        details.append(summary);
        const panel = document.createElement('div');
        panel.className = 'citano-user-panel';
        const link = document.createElement('a');
        link.append(icon('profile'), document.createTextNode('ویرایش پروفایل'));
        link.href = destination('profile');
        panel.append(link);
        const logout = document.createElement('button');
        logout.type = 'button';
        logout.append(icon('logout'), document.createTextNode('خروج از حساب'));
        const status = document.createElement('small');
        status.setAttribute('role','status');
        logout.addEventListener('click',async () => {
            logout.disabled = true;
            try {
                await call('logout');
                changed();
                if (isAccount(new URL(location.href))) location.assign(returnTo());
            } catch (error) {
                status.textContent = error.message;
                logout.disabled = false;
            }
        });
        panel.append(logout,status);
        details.append(panel);
        return details;
    }
    let last, pending = false, again = false;
    async function update() {
        if (pending) { again = true; return; }
        pending = true;
        try {
            const {me} = await call('state');
            const name = me ? me.display_name || 'حساب سیتانو' : null;
            if (last === name) return;
            last = name;
            for (const link of links) {
                link.parentElement.querySelector('.citano-user-menu')?.remove();
                link.hidden = Boolean(me);
                if (me) {
                    const control = menu(name);
                    if (link.classList.contains('citano-account-mobile')) control.classList.add('citano-user-mobile');
                    link.after(control);
                }
            }
        } catch { /* Leave the last verified menu visible during temporary connection failures. */ }
        finally {
            pending = false;
            if (again) { again = false; update(); }
        }
    }
    window.addEventListener('citano-session-changed',update);
    window.addEventListener('focus',update);
    window.addEventListener('pageshow',update);
    setInterval(() => { if (!document.hidden) update(); },60000);
    document.addEventListener('click',event => {
        for (const control of document.querySelectorAll('.citano-user-menu[open]')) {
            if (!control.contains(event.target)) control.open = false;
        }
    });
    document.addEventListener('keydown',event => {
        if (event.key === 'Escape') document.querySelectorAll('.citano-user-menu[open]').forEach(control => { control.open = false; });
    });
    update();
})();
