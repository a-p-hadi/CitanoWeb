(() => {
  const {profiles, entry} = window.citanoCardBooking;
  const cards = '.ctdir-artist-card, .cc-cards article[data-kind="stylist"]';
  function configure(card) {
    const button = card.querySelector('.sd-card-action, :scope > div > a');
    if (!(button instanceof HTMLAnchorElement) || button.dataset.bookingReady) return;
    const profile = new URL(button.href);
    const id = profiles[profile.href] || profile.searchParams.get('citano_artist');
    if (!/^[a-f0-9-]{36}$/.test(id || '')) return;
    if (!card.querySelector('h2 a, h3 a')) {
      const heading = card.querySelector('h2, h3');
      if (!heading) return;
      const link = document.createElement('a');
      link.href = profile.href;
      link.append(...heading.childNodes);
      heading.append(link);
    }
    button.dataset.bookingReady = '1';
    const booking = new URL(entry);
    booking.searchParams.set('citano_booking', id);
    button.href = booking.href;
    button.textContent = 'رزرو نوبت';
    card.style.cursor = 'pointer';
    card.addEventListener('click', event => {
      if (event.defaultPrevented || event.target.closest('a,button,input,select,label') || getSelection()?.toString()) return;
      location.assign(profile.href);
    });
  }
  document.querySelectorAll(cards).forEach(configure);
  new MutationObserver(records => {
    for (const record of records) for (const child of record.addedNodes) {
      if (!(child instanceof Element)) continue;
      if (child.matches(cards)) configure(child);
      child.querySelectorAll(cards).forEach(configure);
    }
  }).observe(document.body, {childList:true, subtree:true});
})();
