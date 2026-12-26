(() => {
    const nav = document.querySelector('.missing-main nav');
    if (!nav || !/smart[- ]?tv|tizen|web[0o]s|netcast|hbbtv|android.+\btv\b|googletv|aft[a-z]|viera/i.test(navigator.userAgent)) return;
    document.body.classList.add('missing-tv');
    const links = Array.from(nav.querySelectorAll('a'));
    links[0].focus();
    nav.addEventListener('keydown', event => {
        if (!['ArrowLeft','ArrowRight','ArrowDown','ArrowUp'].includes(event.key)) return;
        const vertical = getComputedStyle(nav).flexDirection === 'column';
        const pos = a => vertical ? a.offsetTop : -a.offsetLeft;
        links.sort((a,b) => pos(a) - pos(b));
        const step = ['ArrowLeft','ArrowDown'].includes(event.key) ? 1 : -1;
        event.preventDefault();
        links[(links.indexOf(document.activeElement) + step + links.length) % links.length].focus();
    });
})();
