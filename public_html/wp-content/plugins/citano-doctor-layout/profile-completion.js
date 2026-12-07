(() => {
    const session = window.CitanoWebSession;
    if (!session?.call) return;

    const links = [...document.querySelectorAll('[data-citano-login]')];
    const labels = links.map(link => {
        const walker = document.createTreeWalker(link, NodeFilter.SHOW_TEXT);
        let node;
        while ((node = walker.nextNode())) {
            if (node.textContent.includes('ورود')) break;
        }
        return {link, node, original: node?.textContent, aria: link.getAttribute('aria-label')};
    });
    let fullName = '';
    let incomplete = false;
    function syncHeader() {
        for (const link of links) {
            if (incomplete && link.hidden) link.hidden = false;
            const label = link.parentElement.querySelector('.citano-user-menu summary');
            if (fullName && label && label.textContent !== fullName) label.textContent = fullName;
        }
    }
    const observer = new MutationObserver(syncHeader);
    for (const link of links) observer.observe(link.parentElement, {childList:true, subtree:true, attributes:true, attributeFilter:['hidden']});
    let request = 0;
    const actions = '.ap-actions a, .ap-tools a[aria-label="ذخیره در اپلیکیشن"], a.sp-book-artist, a.citano-button[rel="nofollow"]';

    document.addEventListener('click', async event => {
        const action = event.target.closest(actions);
        if (!action || event.defaultPrevented) return;
        event.preventDefault();
        const login = new URL('/index.php?citano_account=1', location.origin);
        login.searchParams.set('return_to', location.pathname + location.search + location.hash);
        try {
            const {me} = await session.call('state');
            location.assign(me?.profile_complete === true ? action.href : login.href);
        } catch {
            location.assign(login.href);
        }
    });

    async function update() {
        const current = ++request;
        try {
            const {me} = await session.call('state');
            if (current !== request) return;
            incomplete = Boolean(me && me.profile_complete !== true);
            document.documentElement.classList.toggle('citano-profile-incomplete', incomplete);
            fullName = '';
            labels.forEach(({link, node, original, aria}) => {
                if (node) node.textContent = incomplete ? 'تکمیل پروفایل' : original;
                if (incomplete) link.setAttribute('aria-label', 'تکمیل پروفایل');
                else if (aria === null) link.removeAttribute('aria-label');
                else link.setAttribute('aria-label', aria);
                if (me?.profile_complete === true && link.parentElement.querySelector('.citano-user-menu')) link.hidden = true;
            });
            syncHeader();
            if (links.length && me?.profile_complete === true) {
                const response = await fetch('/wp-admin/admin-ajax.php?action=citano_public_account_label', {credentials:'same-origin', cache:'no-store'});
                if (!response.ok) return;
                const {full_name: verifiedName} = await response.json();
                if (current !== request) return;
                fullName = verifiedName;
                syncHeader();
            }
        } catch {
            // Keep the last verified state if the account service is unavailable.
        }
    }

    window.addEventListener('citano-session-changed', update);
    window.addEventListener('pageshow', update);
    window.addEventListener('focus', update);
    update();
})();
