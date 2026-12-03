const $ = selector => document.querySelector(selector);
const state = { user: null, notes: [] };

function toast(message) {
  const target = $('#toast');
  if (!target) return;
  target.textContent = message;
  target.hidden = false;
  setTimeout(() => { target.hidden = true; }, 2600);
}

async function start() {
  const page = document.body.dataset.page;
  if (page === 'login' || page === 'register') {
    const form = $('#auth-form');
    form.addEventListener('submit', async event => {
      event.preventDefault();
      const data = Object.fromEntries(new FormData(form));
      if (page === 'register' && data.password !== data.confirm_password) return toast('Konfirmasi password belum cocok.');
      delete data.confirm_password;
      const button = form.querySelector('button');
      button.disabled = true;
      try {
        const result = await api('/api/' + page, { method: 'POST', body: JSON.stringify(data) });
        if (result.csrf_token) sessionStorage.setItem('noteme_csrf', result.csrf_token);
        location.href = page === 'login' ? 'dashboard.html' : 'login.html';
      } catch (error) { toast(error.message); }
      finally { button.disabled = false; }
    });
    return;
  }

  if (['dashboard', 'notes', 'profile'].includes(page)) {
    try {
      const result = await api('/api/me');
      state.user = result.user;
      sessionStorage.setItem('noteme_csrf', result.csrf_token);
      document.querySelectorAll('.user-name').forEach(el => { el.textContent = result.user.name; });
      if (page !== 'profile') await loadNotes();
    } catch { location.href = 'login.html'; return; }
  }

  const search = $('#search');
  const categoryFilter = $('#category-filter');
  if (search) search.addEventListener('input', () => loadNotes(search.value, categoryFilter?.value || ''));
  if (categoryFilter) categoryFilter.addEventListener('change', () => loadNotes(search?.value || '', categoryFilter.value));
  $('#create-note')?.addEventListener('click', () => openEditor());
  $('#logout')?.addEventListener('click', async () => {
    try { await api('/api/logout', { method: 'POST', body: '{}' }); } catch { /* session may already be gone */ }
    sessionStorage.removeItem('noteme_csrf');
    location.href = 'index.html';
  });

  const profileForm = $('#profile-form');
  if (profileForm && state.user) {
    $('#profile-name').value = state.user.name;
    $('#profile-email').value = state.user.email;
    profileForm.addEventListener('submit', async event => {
      event.preventDefault();
      const payload = { name: $('#profile-name').value };
      if ($('#current-password').value || $('#new-password').value) {
        payload.current_password = $('#current-password').value;
        payload.new_password = $('#new-password').value;
      }
      try {
        const result = await api('/api/me', { method: 'PUT', body: JSON.stringify(payload) });
        state.user = result.user;
        document.querySelectorAll('.user-name').forEach(el => { el.textContent = result.user.name; });
        profileForm.reset();
        $('#profile-name').value = result.user.name;
        $('#profile-email').value = result.user.email;
        toast('Profil diperbarui.');
      } catch (error) { toast(error.message); }
    });
  }
}

async function loadNotes(query = '', category = '') {
  const list = $('#notes-list');
  if (!list) return;
  list.textContent = 'Memuat catatan…';
  try {
    const params = new URLSearchParams();
    if (query) params.set('q', query);
    if (category) params.set('category', category);
    const data = await api('/api/notes' + (params.size ? '?' + params : ''));
    state.notes = data.notes;
    if ($('#total-notes')) $('#total-notes').textContent = data.count;
    if ($('#pinned-count')) $('#pinned-count').textContent = data.notes.filter(note => Number(note.is_pinned)).length;
    if (!data.notes.length) {
      const empty = document.createElement('div');
      empty.className = 'empty';
      const title = document.createElement('h2');
      title.textContent = 'Belum ada catatan';
      const description = document.createElement('p');
      description.textContent = 'Mulai dengan menuliskan ide pertamamu.';
      const button = document.createElement('button');
      button.className = 'button';
      button.textContent = 'Buat catatan';
      button.onclick = () => openEditor();
      empty.append(title, description, button);
      list.replaceChildren(empty);
      return;
    }
    list.replaceChildren(...data.notes.map(note => {
      const card = document.createElement('article');
      card.className = 'note-card';
      const title = document.createElement('h3');
      title.textContent = note.title;
      const content = document.createElement('p');
      content.textContent = note.content.slice(0, 160);
      const meta = document.createElement('small');
      meta.textContent = note.category + ' · ' + new Date(note.updated_at).toLocaleDateString();
      const actions = document.createElement('div');
      actions.className = 'note-actions';
      const pin = document.createElement('button');
      pin.className = 'text-button';
      pin.textContent = Number(note.is_pinned) ? 'Lepas pin' : 'Sematkan';
      pin.onclick = () => togglePin(note.id);
      const edit = document.createElement('button');
      edit.className = 'text-button';
      edit.textContent = 'Edit';
      edit.onclick = () => openEditor(note);
      const remove = document.createElement('button');
      remove.className = 'text-button danger';
      remove.textContent = 'Hapus';
      remove.onclick = () => deleteNote(note.id);
      actions.append(pin, edit, remove);
      card.append(title, content, meta, actions);
      return card;
    }));
  } catch (error) { list.textContent = error.message; }
}

async function togglePin(id) {
  try { await api('/api/notes/' + id + '/pin', { method: 'POST', body: '{}' }); await refreshNotes(); }
  catch (error) { toast(error.message); }
}

function refreshNotes() { return loadNotes($('#search')?.value || '', $('#category-filter')?.value || ''); }

function openEditor(note = null) {
  const modal = $('#editor');
  modal.hidden = false;
  $('#note-title').value = note?.title || '';
  $('#note-content').value = note?.content || '';
  $('#note-category').value = note?.category || 'Personal';
  $('#note-form').onsubmit = async event => {
    event.preventDefault();
    const body = { title: $('#note-title').value, content: $('#note-content').value, category: $('#note-category').value };
    try {
      await api(note ? '/api/notes/' + note.id : '/api/notes', { method: note ? 'PUT' : 'POST', body: JSON.stringify(body) });
      modal.hidden = true;
      toast('Catatan tersimpan.');
      await refreshNotes();
    } catch (error) { toast(error.message); }
  };
  $('#cancel-editor').onclick = () => { modal.hidden = true; };
  $('#close-editor').onclick = () => { modal.hidden = true; };
}

async function deleteNote(id) {
  if (!confirm('Hapus catatan ini?')) return;
  try { await api('/api/notes/' + id, { method: 'DELETE' }); toast('Catatan dihapus.'); await refreshNotes(); }
  catch (error) { toast(error.message); }
}

document.addEventListener('DOMContentLoaded', start);
