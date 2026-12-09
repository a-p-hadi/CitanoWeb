(() => {
  document.addEventListener('click', event => {
    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if (!(event.target instanceof Element)) return;
    const card = event.target.closest('.sp-artists-panel .sp-artist-card');
    if (!card || event.target.closest('.sp-book-artist')) return;
    const profile = card.querySelector('.ctseo-stylist-card-link[href]');
    if (!profile) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    location.assign(profile.href);
  }, true);
})();
