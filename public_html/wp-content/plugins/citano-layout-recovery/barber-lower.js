(() => {
    const template = document.getElementById('citano-barber-lower-template');
    const previousGuide = document.querySelector('.ctseo-directory-guide');
    if (!template || !previousGuide) return;

    const layout = template.content.cloneNode(true);
    const faq = layout.querySelector('.citano-booking-faq');
    if (faq) {
        const questions = [...previousGuide.querySelectorAll('details')];
        const rows = questions.map(question => {
            const row = document.createElement('details');
            const original = question.querySelector('summary');
            const label = original.cloneNode(true);
            label.querySelectorAll('span, svg').forEach(icon => icon.remove());
            const summary = document.createElement('summary');
            summary.textContent = label.textContent.trim();
            row.append(summary, ...[...question.children].filter(child => child !== original));
            return row;
        });
        if (rows.length) faq.replaceChildren(...rows);
        else faq.remove();
    }
    const citySlider = document.querySelector('.hc-city-slider');
    const bookingGuide = layout.querySelector('.citano-booking-guide');
    if (citySlider && bookingGuide) bookingGuide.after(citySlider);
    previousGuide.replaceWith(layout);

    const main = document.querySelector('.citano-barber-lower')?.closest('main');
    const header = document.querySelector('.cv2-header');
    if (main && header) {
        const syncWidth = () => {
            const width = header.getBoundingClientRect().width;
            if (width > 0) main.style.setProperty('--barber-header-width', width + 'px');
        };
        main.classList.add('citano-barber-search-width');
        syncWidth();
        if ('ResizeObserver' in window) new ResizeObserver(syncWidth).observe(header);
    }
    document.querySelector('.sd-page .ctseo-guide-related, .citano-barber-lower ~ .ctseo-guide-related')?.remove();
})();


