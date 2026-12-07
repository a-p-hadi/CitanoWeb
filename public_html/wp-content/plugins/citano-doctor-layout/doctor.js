const shareButton = document.querySelector('[data-cdp-share]');
if (shareButton) {
    const status = document.querySelector('[data-cdp-share-status]');
    shareButton.addEventListener('click', async () => {
        const url = document.querySelector('link[rel="canonical"]')?.href || location.href;
        try {
            if (navigator.share) {
                await navigator.share({ title: document.title, url });
            } else {
                await navigator.clipboard.writeText(url);
                status.textContent = 'پیوند کپی شد';
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                status.textContent = 'اشتراک‌گذاری در دسترس نیست';
            }
        }
    });
}

const favorite = document.querySelector('[data-cdp-favorite]');
if (favorite) {
    const key = 'citano:doctor-favorite:' + favorite.dataset.cdpFavorite;
    const status = document.querySelector('[data-cdp-share-status]');
    const render = (saved) => {
        favorite.setAttribute('aria-pressed', String(saved));
        favorite.firstElementChild.textContent = saved ? '♥' : '♡';
    };
    try {
        render(localStorage.getItem(key) === '1');
        favorite.addEventListener('click', () => {
            try {
                const saved = favorite.getAttribute('aria-pressed') !== 'true';
                if (saved) {
                    localStorage.setItem(key, '1');
                } else {
                    localStorage.removeItem(key);
                }
                render(saved);
                status.textContent = saved ? 'در این مرورگر ذخیره شد' : 'از علاقه‌مندی‌ها حذف شد';
            } catch {
                status.textContent = 'ذخیره در این مرورگر در دسترس نیست';
            }
        });
    } catch {
        favorite.disabled = true;
        favorite.title = 'ذخیره در این مرورگر در دسترس نیست';
    }
}

const carousels = document.querySelectorAll('[data-cdp-carousel]');
for (const carousel of carousels) {
    const direction = carousel.dataset.cdpCarousel === 'reverse' ? -1 : 1;
    const track = carousel.querySelector('[data-cdp-track]');
    const slides = [...track.querySelectorAll('img')];
    const prev = carousel.querySelector('[data-cdp-prev]');
    const next = carousel.querySelector('[data-cdp-next]');
    const play = carousel.querySelector('[data-cdp-play]');
    const dots = carousel.querySelector('[data-cdp-dots]');
    const mobile = matchMedia('(max-width:690px)');
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    let playing = false;
    let frame;
    let previousTime;
    let position = 0;
    let before = [], after = [];
    const capacity = () => mobile.matches ? 3 : 5;
    const cycle = () => after.length ? slides[0].getBoundingClientRect().right - after[0].getBoundingClientRect().right : 0;
    const wrap = (value, length) => ((value % length) + length) % length;

    function updateDots() {
        const length = cycle();
        const index = length ? Math.floor(wrap(-track.scrollLeft + 0.5, length) / length * dots.children.length) : 0;
        [...dots.children].forEach((dot, i) => dot.setAttribute('aria-current', String(i === index)));
    }

    function animate(time) {
        const length = cycle();
        if (length && previousTime !== undefined) {
            position = length + wrap(position + direction * Math.min(time - previousTime, 50) * 0.036, length);
            track.scrollLeft = -position;
        }
        previousTime = time;
        frame = requestAnimationFrame(animate);
    }

    function setPlaying(enabled) {
        cancelAnimationFrame(frame);
        playing = enabled;
        play.setAttribute('aria-pressed', String(playing));
        play.lastElementChild.classList.toggle('dashicons-controls-pause', playing);
        play.lastElementChild.classList.toggle('dashicons-controls-play', !playing);
        if (playing && !document.hidden) {
            track.scrollTo({left: track.scrollLeft, behavior: 'instant'});
            position = -track.scrollLeft;
            previousTime = undefined;
            frame = requestAnimationFrame(animate);
        }
    }

    function move(delta, absolute = false) {
        setPlaying(false);
        const length = cycle();
        if (!length) return;
        const start = length + wrap(-track.scrollLeft, length);
        track.scrollTo({left: -start, behavior: 'instant'});
        track.scrollTo({left: -(absolute ? length + delta : start + delta), behavior: reducedMotion.matches ? 'instant' : 'smooth'});
    }

    function setup() {
        const pages = Math.ceil(slides.length / capacity());
        prev.disabled = next.disabled = play.disabled = pages < 2;
        [...before, ...after].forEach(slide => slide.remove());
        before = after = [];
        if (pages > 1) {
            const copies = () => slides.map(slide => {
                const copy = slide.cloneNode();
                copy.setAttribute('aria-hidden', 'true');
                return copy;
            });
            before = copies();
            after = copies();
            track.prepend(...before);
            track.append(...after);
        }
        track.scrollTo({left: -cycle(), behavior: 'instant'});
        if (playing) setPlaying(true);
        dots.replaceChildren();
        for (let index = 0; pages > 1 && index < pages; index += 1) {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.setAttribute('aria-label', 'صفحه ' + (index + 1));
            dot.addEventListener('click', () => move(cycle() * index / pages, true));
            dots.append(dot);
        }
        if (pages < 2) setPlaying(false);
        updateDots();
    }

    prev.addEventListener('click', () => move(-cycle() / slides.length));
    next.addEventListener('click', () => move(cycle() / slides.length));
    play.addEventListener('click', () => setPlaying(!playing));
    track.addEventListener('scroll', updateDots, {passive:true});
    track.addEventListener('pointerdown', () => setPlaying(false));
    document.addEventListener('visibilitychange', () => setPlaying(playing));
    mobile.addEventListener('change', () => {
        const wasDisabled = play.disabled;
        setup();
        if (wasDisabled && !play.disabled && !reducedMotion.matches) setPlaying(true);
    });
    reducedMotion.addEventListener('change', () => { if (reducedMotion.matches) setPlaying(false); });
    setup();
    setPlaying(!play.disabled && !reducedMotion.matches);
}
const reviewList = document.querySelector('[data-cdp-review-items]');
if (reviewList) {
    const section = reviewList.closest('[data-cdp-reviews]');
    const sort = section.querySelector('[data-cdp-review-sort]');
    const navigation = section.querySelector('.cdp-review-pages');
    const previous = section.querySelector('[data-cdp-review-prev]');
    const next = section.querySelector('[data-cdp-review-next]');
    const status = section.querySelector('[data-cdp-review-page]');
    const items = [...reviewList.children];
    const pageSize = 3;
    const pages = Math.ceil(items.length / pageSize);
    const number = new Intl.NumberFormat('fa-IR');
    let page = 0;

    function showReviews() {
        items.sort((a, b) => {
            const byTime = Number(b.dataset.time) - Number(a.dataset.time);
            return sort.value === 'highest' ? Number(b.dataset.rating) - Number(a.dataset.rating) || byTime : byTime;
        });
        items.forEach((item, index) => {
            item.hidden = Math.floor(index / pageSize) !== page;
            reviewList.append(item);
        });
        previous.disabled = page === 0;
        next.disabled = page === pages - 1;
        status.textContent = number.format(page + 1) + ' از ' + number.format(pages);
    }

    sort.addEventListener('change', () => { page = 0; showReviews(); });
    previous.addEventListener('click', () => { page -= 1; showReviews(); });
    next.addEventListener('click', () => { page += 1; showReviews(); });
    navigation.hidden = pages < 2;
    showReviews();
}

const persianDate = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
    timeZone: 'Asia/Tehran', year: 'numeric', month: '2-digit', day: '2-digit',
});
const persianSlot = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
    timeZone: 'Asia/Tehran', weekday: 'long', day: 'numeric', month: 'long',
});
document.querySelectorAll('[data-cdp-date]').forEach(element => {
    const timestamp = Number(element.dataset.cdpDate) * 1000;
    if (!Number.isFinite(timestamp)) return;
    element.textContent = (element.hasAttribute('data-cdp-weekday') ? persianSlot : persianDate).format(timestamp);
});

const reviewForm = document.querySelector('#cdp-review-form');
const reviewToggle = document.querySelector('.cdp-review-submit-toggle');
if (reviewForm && reviewToggle) {
    function toggleReview(open) {
        reviewForm.hidden = !open;
        reviewToggle.setAttribute('aria-expanded', String(open));
        (open ? reviewForm.querySelector('input[type="radio"]') : reviewToggle).focus();
    }
    reviewToggle.addEventListener('click', () => toggleReview(reviewForm.hidden));
    reviewForm.querySelector('[data-cdp-review-cancel]').addEventListener('click', () => toggleReview(false));
}

const conditionList = document.querySelector('#cdp-condition-list');
const conditionToggle = document.querySelector('.cdp-condition-toggle');
if (conditionList && conditionToggle && 'ResizeObserver' in window) {
    const entries = [...conditionList.children];
    const label = conditionToggle.firstElementChild;
    let expanded = false;

    function updateConditions() {
        conditionList.toggleAttribute('data-collapsed', !expanded);
        const firstRow = entries[0].offsetTop;
        const needsMore = entries.some(entry => entry.offsetTop > firstRow || entry.scrollWidth > entry.clientWidth);
        entries.forEach(entry => {
            if (!expanded && entry.offsetTop > firstRow) entry.setAttribute('aria-hidden', 'true');
            else entry.removeAttribute('aria-hidden');
        });
        conditionToggle.hidden = !expanded && !needsMore;
        conditionToggle.setAttribute('aria-expanded', String(expanded));
        label.textContent = expanded ? 'نمایش کمتر' : 'مشاهده همه بیماری‌ها';
    }

    conditionToggle.addEventListener('click', () => {
        expanded = !expanded;
        updateConditions();
        if (conditionToggle.hidden) conditionList.focus();
    });
    const observer = new ResizeObserver(updateConditions);
    observer.observe(conditionList);
    entries.forEach(entry => observer.observe(entry));
    updateConditions();
}
