(() => {
  const tools = document.querySelector('.cc-tools');
  if (!tools) return;
  const cards = [...document.querySelectorAll('.cc-cards article')];
  const search = tools.querySelector('input');
  let kind = 'all';
  function normalize(text) {
    return text.replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[\s\u200c]+/g, ' ').trim();
  }
  function filter() {
    const query = normalize(search.value);
    for (const card of cards) {
      card.hidden = (kind !== 'all' && card.dataset.kind !== kind) || !normalize(card.dataset.search).includes(query);
    }
    document.querySelector('.cc-empty').hidden = cards.some(card => !card.hidden);
  }
  tools.querySelectorAll('[data-kind]').forEach(button => button.addEventListener('click', () => {
    kind = button.dataset.kind;
    tools.querySelectorAll('[data-kind]').forEach(item => item.setAttribute('aria-pressed', String(item === button)));
    filter();
  }));
  tools.querySelector('form').addEventListener('submit', event => { event.preventDefault(); filter(); });
  search.addEventListener('input', filter);
  tools.hidden = false;
})();
