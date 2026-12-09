(() => {
    const carousel = document.querySelector('.beard-carousel');
    if (!carousel) return;
    const track = carousel.querySelector('.beard-carousel-track');
    const controls = carousel.querySelector('.beard-controls');
    const cards = Array.from(track.children);
    const dots = Array.from(carousel.querySelectorAll('.beard-dots button'));
    const toggle = carousel.querySelector('.beard-autoplay');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let index = 0;
    let timer;
    let playing = !motion.matches;
    let hover = false;
    let focus = false;

    function select(next, direction = 0) {
        const step = cards[0].getBoundingClientRect().width + (parseFloat(getComputedStyle(track).columnGap) || 0);
        index = (next + cards.length) % cards.length;
        track.append(...cards.slice(index), ...cards.slice(0, index));
        track.scrollLeft = 0;
        if (direction && !motion.matches) {
            for (const card of cards) {
                card.getAnimations().forEach(animation => animation.cancel());
                card.animate([{transform: 'translateX(' + (-direction * step) + 'px)'}, {transform: 'none'}], {
                    duration: 330,
                    easing: 'ease-out'
                });
            }
        }
        dots.forEach((dot, i) => {
            if (i === index) dot.setAttribute('aria-current', 'true');
            else dot.removeAttribute('aria-current');
        });
    }

    function syncPlayback() {
        clearInterval(timer);
        if (playing && !hover && !focus && !document.hidden) {
            timer = setInterval(() => select(index - 1, -1), 4200);
        }
        toggle.setAttribute('aria-pressed', String(playing));
        toggle.textContent = playing ? 'توقف پخش' : 'پخش خودکار';
    }

    toggle.addEventListener('click', () => {
        playing = !playing;
        syncPlayback();
    });
    carousel.querySelector('.beard-prev').addEventListener('click', () => select(index - 1, -1));
    carousel.querySelector('.beard-next').addEventListener('click', () => select(index + 1, 1));
    dots.forEach((dot, i) => dot.addEventListener('click', () => select(i)));
    carousel.addEventListener('mouseenter', () => { hover = true; syncPlayback(); });
    carousel.addEventListener('mouseleave', () => { hover = false; syncPlayback(); });
    carousel.addEventListener('focusin', () => { focus = true; syncPlayback(); });
    carousel.addEventListener('focusout', event => { focus = carousel.contains(event.relatedTarget); syncPlayback(); });
    document.addEventListener('visibilitychange', syncPlayback);
    motion.addEventListener('change', () => { playing = !motion.matches; syncPlayback(); });
    controls.hidden = false;
    carousel.classList.add('beard-carousel-ready');
    select(0);
    syncPlayback();
})();
