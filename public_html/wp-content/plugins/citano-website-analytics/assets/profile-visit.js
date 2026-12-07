(() => {
    const config = window.citanoPageView;
    if (!config || !globalThis.crypto?.randomUUID) return;

    function recordVisit() {
        const event = {
            event_id: crypto.randomUUID(),
            occurred_at: new Date().toISOString(),
            page_key: config.key,
            product: 'website',
            channel: 'web',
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

    if (document.prerendering) {
        document.addEventListener('prerenderingchange', recordVisit, { once: true });
    } else {
        recordVisit();
    }
})();
