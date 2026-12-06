(() => {
  const cards = [...document.querySelectorAll('.story-card')];
  const filters = [...document.querySelectorAll('.filter')];
  const search = document.querySelector('#search');
  const savedToggles = [...document.querySelectorAll('#saved-toggle, .mobile-saved')];
  const empty = document.querySelector('#empty-state');
  let category = 'all';
  let savedOnly = false;
  let saved = [];
  const storageKey = document.body.dataset.preview === 'true' ? 'neural-ink-preview-saved' : 'neural-ink-saved';
  try { const value = JSON.parse(localStorage.getItem(storageKey) || '[]'); if (Array.isArray(value)) saved = value.map(String); } catch (_) { /* Storage may be unavailable. */ }
  function render() {
    let visible = 0;
    const query = search.value.trim().toLocaleLowerCase();
    cards.forEach(card => {
      const show = (category === 'all' || card.dataset.category === category) && (!savedOnly || saved.includes(card.dataset.id)) && card.dataset.search.toLocaleLowerCase().includes(query);
      card.hidden = !show;
      if (show) visible++;
    });
    empty.hidden = visible > 0;
    empty.textContent = savedOnly ? 'No saved stories match. Save a story to find it here.' : 'No stories found. Try another search or topic.';
    filters.forEach(button => button.classList.toggle('active', button.dataset.filter === category));
    document.querySelectorAll('.save-button').forEach(button => {
      const isSaved = saved.includes(button.dataset.id);
      button.setAttribute('aria-pressed', String(isSaved));
      button.textContent = isSaved ? '♥' : '♡';
    });
    document.querySelector('.saved-count').textContent = saved.length;
    document.querySelector('.mobile-saved-count').textContent = saved.length;
    savedToggles.forEach(button => { button.setAttribute('aria-pressed', String(savedOnly)); button.classList.toggle('active', savedOnly); });
  }
  filters.forEach(button => button.addEventListener('click', () => { category = button.dataset.filter; render(); }));
  document.querySelectorAll('.topic-link').forEach(button => button.addEventListener('click', () => { category = button.dataset.topic; savedOnly = false; search.value = ''; render(); document.querySelector('#stories').scrollIntoView(); }));
  savedToggles.forEach(button => button.addEventListener('click', () => { savedOnly = !savedOnly; category = 'all'; search.value = ''; render(); document.querySelector('#stories').scrollIntoView(); }));
  search.addEventListener('input', render);
  document.querySelector('.search-shortcut').addEventListener('click', () => { document.querySelector('#stories').scrollIntoView(); search.focus(); });
  document.querySelectorAll('.save-button').forEach(button => button.addEventListener('click', () => {
    saved = saved.includes(button.dataset.id) ? saved.filter(id => id !== button.dataset.id) : [...saved, button.dataset.id];
    try { localStorage.setItem(storageKey, JSON.stringify(saved)); } catch (_) { /* Keep the selection for this session. */ }
    render();
  }));

  const reader = document.querySelector('#reader');
  const body = document.querySelector('#reader-body');
  const backdrop = document.querySelector('#reader-backdrop');
  const close = document.querySelector('#close-reader');
  let lastFocus = null;
  let requestNumber = 0;
  function closeReader() {
    requestNumber++;
    reader.classList.remove('open'); reader.setAttribute('aria-hidden', 'true'); backdrop.hidden = true; document.body.classList.remove('no-scroll');
    if (lastFocus) lastFocus.focus();
  }
  // Preserve common article formatting while stripping executable markup.
  function safeContent(html) {
    const doc = new DOMParser().parseFromString(html || '', 'text/html');
    const allowed = new Set(['P', 'BR', 'H2', 'H3', 'H4', 'STRONG', 'B', 'EM', 'I', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'A', 'CODE', 'PRE', 'IMG', 'HR']);
    function clean(node) {
      if (node.nodeType === Node.TEXT_NODE) return document.createTextNode(node.textContent);
      if (node.nodeType !== Node.ELEMENT_NODE || ['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT'].includes(node.tagName)) return document.createDocumentFragment();
      const element = allowed.has(node.tagName) ? document.createElement(node.tagName.toLowerCase()) : document.createDocumentFragment();
      if (node.tagName === 'A') { try { const url = new URL(node.getAttribute('href'), location.href); if (['http:', 'https:', 'mailto:'].includes(url.protocol)) element.setAttribute('href', url.href); } catch (_) {} }
      if (node.tagName === 'IMG') { try { const url = new URL(node.getAttribute('src'), location.href); if (['http:', 'https:'].includes(url.protocol)) element.setAttribute('src', url.href); element.setAttribute('alt', node.getAttribute('alt') || ''); } catch (_) {} }
      node.childNodes.forEach(child => element.appendChild(clean(child)));
      return element;
    }
    const fragment = document.createDocumentFragment(); doc.body.childNodes.forEach(child => fragment.appendChild(clean(child))); return fragment;
  }
  async function openReader(id) {
    const request = ++requestNumber;
    lastFocus = document.activeElement; reader.classList.add('open'); reader.setAttribute('aria-hidden', 'false'); backdrop.hidden = false; document.body.classList.add('no-scroll');
    body.replaceChildren(); const loading = document.createElement('p'); loading.textContent = 'Loading story…'; body.appendChild(loading); close.focus();
    try {
      const response = await fetch(`get_post.php?id=${encodeURIComponent(id)}`);
      if (!response.ok) throw new Error('Could not load story');
      const post = await response.json();
      if (request !== requestNumber) return;
      body.replaceChildren();
      const label = document.createElement('div'); label.className = 'reader-category'; label.textContent = post.category || 'Journal';
      const title = document.createElement('h1'); title.id = 'reader-title'; title.textContent = post.title;
      const date = document.createElement('div'); date.className = 'reader-date'; date.textContent = post.created_at ? new Date(post.created_at.replace(' ', 'T')).toLocaleDateString(undefined, {year:'numeric',month:'long',day:'numeric'}) : '';
      body.append(label, title, date);
      if (post.image_path) { const image = document.createElement('img'); image.className = 'reader-image'; image.alt = ''; image.src = `uploads/${String(post.image_path).split('/').filter(part => part !== '.' && part !== '..').map(encodeURIComponent).join('/')}`; body.appendChild(image); }
      const content = document.createElement('div'); content.className = 'reader-copy'; content.appendChild(safeContent(post.content)); body.appendChild(content);
      reader.scrollTop = 0;
    } catch (_) {
      if (request !== requestNumber) return;
      body.replaceChildren(); const message = document.createElement('p'); message.className = 'reader-error'; message.textContent = 'This story could not be loaded. Please try again.'; body.appendChild(message);
    }
  }
  document.querySelectorAll('.read-post').forEach(button => button.addEventListener('click', () => openReader(button.dataset.id)));
  close.addEventListener('click', closeReader); backdrop.addEventListener('click', closeReader);
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && reader.classList.contains('open')) closeReader();
    if (event.key === '/' && !reader.classList.contains('open') && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) { event.preventDefault(); document.querySelector('#stories').scrollIntoView(); search.focus(); }
    if (event.key === 'Tab' && reader.classList.contains('open')) {
      const focusable = [...reader.querySelectorAll('button, a[href], [tabindex="0"]')];
      if (focusable.length && event.shiftKey && document.activeElement === focusable[0]) { event.preventDefault(); focusable[focusable.length - 1].focus(); }
      else if (focusable.length && !event.shiftKey && document.activeElement === focusable[focusable.length - 1]) { event.preventDefault(); focusable[0].focus(); }
    }
  });
  render();
})();
