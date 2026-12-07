(() => {
    const config = window.citanoDownloadAnalytics;
    if (!config || !globalThis.crypto?.randomUUID) return;
    const methods = new Map([
        ['dl-apk', 'direct_apk'],
        ['dl-bazaar', 'bazaar'],
        ['dl-myket', 'myket'],
        ['dl-sibapp', 'sibapp'],
        ['dl-sibche', 'sibche'],
        ['dl-web', 'web_app'],
    ]);

    function recordClick(click) {
        if (!click.isTrusted || (click.type === 'auxclick' && click.button !== 1)) return;
        const link = click.target.closest('a[href]');
        const card = link?.closest('.dl-method');
        if (!card || link.protocol !== 'https:') return;
        const method = Array.from(card.classList).map((name) => methods.get(name)).find(Boolean);
        if (!method) return;

        const event = {
            event_id: crypto.randomUUID(),
            occurred_at: new Date().toISOString(),
            event_kind: 'download_click',
            channel: 'web',
            product: config.product,
            page_key: 'download.' + config.product,
            content_id: method,
        };
        if (document.referrer) {
            const referrer = new URL(document.referrer);
            if (referrer.protocol === 'https:' || referrer.protocol === 'http:') {
                event.referrer_host = referrer.hostname;
            }
        }
        fetch(config.endpoint, {
            method: 'POST',
            credentials: 'omit',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                'X-Client-App': 'citano',
                'X-Client-Platform': 'web',
                'X-Client-Build': config.build,
            },
            body: JSON.stringify(event),
        }).catch(() => {});
    }

    document.addEventListener('click', recordClick, true);
    document.addEventListener('auxclick', recordClick, true);
})();
