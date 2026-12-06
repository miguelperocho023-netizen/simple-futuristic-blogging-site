(() => {
  const search = document.querySelector('#story-search');
  const filter = document.querySelector('#status-filter');
  const rows = [...document.querySelectorAll('tbody tr')];
  function filterStories() {
    let count = 0;
    rows.forEach(row => {
      const visible = row.dataset.search.toLocaleLowerCase().includes(search.value.trim().toLocaleLowerCase()) && (filter.value === 'all' || row.dataset.status === filter.value);
      row.hidden = !visible; if (visible) count++;
    });
    document.querySelector('#table-empty').hidden = count !== 0;
    document.querySelector('#story-count').textContent = `${count} ${count === 1 ? 'story' : 'stories'}`;
  }
  if (search && filter) { search.addEventListener('input', filterStories); filter.addEventListener('change', filterStories); }
  document.querySelectorAll('.delete-form').forEach(form => form.addEventListener('submit', event => { if (!confirm('Delete this story permanently?')) event.preventDefault(); }));
  const form = document.querySelector('#editor-form');
  if (!form) return;
  const title = document.querySelector('#title'); const excerpt = document.querySelector('#excerpt'); const content = document.querySelector('#content'); const category = document.querySelector('#category'); const status = document.querySelector('#status');
  const key = `neural-studio-editor-${form.elements.id.value || 'new'}`;
  // Offer recovery without overwriting the server version or blocking the editor.
  try {
    const draft = localStorage.getItem(key);
    if (new URLSearchParams(location.search).has('saved')) {
      localStorage.removeItem(key);
      if (new URLSearchParams(location.search).get('from') === 'new') localStorage.removeItem('neural-studio-editor-new');
      history.replaceState(null, '', location.pathname + '?view=editor&id=' + encodeURIComponent(form.elements.id.value));
    } else if (draft) {
      const bar = document.createElement('div'); bar.className = 'restore-bar';
      const message = document.createElement('span'); message.textContent = 'Unsaved changes were found in this browser.';
      const restore = document.createElement('button'); restore.type = 'button'; restore.textContent = 'Restore changes';
      const dismiss = document.createElement('button'); dismiss.type = 'button'; dismiss.textContent = 'Dismiss';
      restore.addEventListener('click', () => { try { const values = JSON.parse(draft); for (const field of [title, excerpt, content, category, status]) if (typeof values[field.name] === 'string') field.value = values[field.name]; update(); } catch (_) {} bar.remove(); });
      dismiss.addEventListener('click', () => { try { localStorage.removeItem(key); } catch (_) {} bar.remove(); });
      bar.append(message, restore, dismiss); form.before(bar);
    }
  } catch (_) { /* Storage can be unavailable. */ }
  function update() {
    document.querySelector('#preview-title').textContent = title.value || 'Your story title will appear here';
    document.querySelector('#preview-excerpt').textContent = excerpt.value || 'A short description brings your story to life.';
    document.querySelector('#preview-topic').textContent = category.value || 'YOUR TOPIC';
    document.querySelector('#excerpt-count').textContent = `${excerpt.value.length} / 2000`;
    const text = content.value.replace(/<[^>]*>/g, ' ').trim();
    document.querySelector('#word-count').textContent = `${text ? text.split(/\s+/).length : 0} words`;
  }
  form.addEventListener('input', () => { update(); try { localStorage.setItem(key, JSON.stringify(Object.fromEntries([title, excerpt, content, category, status].map(field => [field.name, field.value])))); } catch (_) {} });
  update();
})();
