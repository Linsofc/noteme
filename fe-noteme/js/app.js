const $ = selector => document.querySelector(selector);
const state = {
  user: null,
  notes: [],
  allNotes: [],
  activeDetailNote: null,
  pendingDeleteId: null,
  pendingDeleteReqId: null
};
let loadNotesSeq = 0;
let detailSeq = 0;

const SVG_ICONS = {
  notebook: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M8 3v18"/><path d="M2 7h3"/><path d="M2 12h3"/><path d="M2 17h3"/><path d="M11 8h5"/><path d="M11 12h5"/></svg>',
  search: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
  pin: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17v5"/><path d="M9 3h6l-1 6 3 3v2H7v-2l3-3-1-6z"/></svg>'
};

let toastTimer = null;
function toast(message, isError = false) {
  const target = $('#toast');
  if (!target) return;
  target.textContent = message;
  target.classList.toggle('toast-error', Boolean(isError));
  target.hidden = false;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => {
    target.hidden = true;
  }, 3000);
}

function formatDate(dateString, includeTime = false) {
  if (!dateString) return '—';
  const parsed = new Date(dateString.replace(' ', 'T'));
  if (Number.isNaN(parsed.getTime())) return dateString;
  const options = includeTime
    ? { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }
    : { day: 'numeric', month: 'short', year: 'numeric' };
  return parsed.toLocaleDateString('id-ID', options);
}

function syncUserIdentity(user) {
  document.querySelectorAll('.user-name').forEach(el => {
    el.textContent = user.name;
  });
  document.querySelectorAll('.user-email').forEach(el => {
    el.textContent = user.email;
  });
  const avatar = $('#profile-avatar');
  if (avatar) {
    avatar.textContent = (user.name || 'N').trim().charAt(0).toUpperCase();
  }
}

function renderSkeletonCards(container, count = 4) {
  const cards = Array.from({ length: count }, () => {
    const sk = document.createElement('div');
    sk.className = 'skeleton-card';
    sk.setAttribute('aria-hidden', 'true');
    ['short', 'title', 'medium', 'narrow'].forEach(variant => {
      const line = document.createElement('div');
      line.className = 'skeleton-line ' + variant;
      sk.append(line);
    });
    return sk;
  });
  container.replaceChildren(...cards);
}

function updateDashboardOverview(fullNotes) {
  const totalEl = $('#total-notes');
  const pinnedEl = $('#pinned-count');
  const catCountEl = $('#category-count');
  const chipsContainer = $('#category-chips');

  const countsByCategory = {};
  let pinnedTotal = 0;
  fullNotes.forEach(note => {
    if (Number(note.is_pinned)) pinnedTotal++;
    const cat = note.category || 'Personal';
    countsByCategory[cat] = (countsByCategory[cat] || 0) + 1;
  });

  const categories = Object.entries(countsByCategory).sort((a, b) => b[1] - a[1]);
  if (totalEl) totalEl.textContent = String(fullNotes.length);
  if (pinnedEl) pinnedEl.textContent = String(pinnedTotal);
  if (catCountEl) catCountEl.textContent = String(categories.length);

  if (chipsContainer) {
    if (!categories.length) {
      const emptyText = document.createElement('span');
      emptyText.className = 'muted';
      emptyText.textContent = 'Belum ada kategori tercatat.';
      chipsContainer.replaceChildren(emptyText);
    } else {
      const chips = categories.map(([cat, count]) => {
        const link = document.createElement('a');
        link.className = 'chip';
        link.href = 'notes.html?category=' + encodeURIComponent(cat);
        const nameSpan = document.createElement('span');
        nameSpan.textContent = cat;
        const countSpan = document.createElement('span');
        countSpan.className = 'chip-count';
        countSpan.textContent = '(' + count + ')';
        link.append(nameSpan, countSpan);
        return link;
      });
      chipsContainer.replaceChildren(...chips);
    }
  }
}

function sortNotesList(notes, sortValue) {
  const copy = [...notes];
  copy.sort((a, b) => {
    const pinDiff = Number(b.is_pinned) - Number(a.is_pinned);
    if (pinDiff !== 0) return pinDiff;
    if (sortValue === 'created_desc') {
      return String(b.created_at).localeCompare(String(a.created_at));
    }
    if (sortValue === 'oldest') {
      return String(a.updated_at).localeCompare(String(b.updated_at));
    }
    if (sortValue === 'title_asc') {
      return String(a.title).localeCompare(String(b.title), 'id');
    }
    return String(b.updated_at).localeCompare(String(a.updated_at));
  });
  return copy;
}

function buildEmptyState(isFiltered) {
  const empty = document.createElement('div');
  empty.className = 'empty';

  const iconBox = document.createElement('div');
  iconBox.className = 'empty-icon';
  iconBox.innerHTML = isFiltered ? SVG_ICONS.search : SVG_ICONS.notebook;

  const title = document.createElement('h2');
  title.textContent = isFiltered ? 'Catatan tidak ditemukan' : 'Belum ada catatan';

  const description = document.createElement('p');
  description.textContent = isFiltered
    ? 'Tidak ada catatan yang cocok dengan kata kunci atau kategori yang dipilih.'
    : 'Ruang catatanmu masih kosong. Mulai dengan menuliskan satu ide pertamamu.';

  const button = document.createElement('button');
  button.type = 'button';
  button.className = isFiltered ? 'button ghost' : 'button';
  button.textContent = isFiltered ? 'Reset pencarian & filter' : 'Buat catatan pertama';
  button.onclick = () => {
    if (isFiltered) {
      if ($('#search')) $('#search').value = '';
      if ($('#category-filter')) $('#category-filter').value = '';
      refreshNotes();
    } else {
      openEditor();
    }
  };

  empty.append(iconBox, title, description, button);
  return empty;
}

function buildNoteCard(note, index) {
  const isPinned = Boolean(Number(note.is_pinned));
  const card = document.createElement('article');
  card.className = 'note-card' + (isPinned ? ' is-pinned' : '');
  card.style.animationDelay = Math.min(index * 80, 400) + 'ms';

  const top = document.createElement('div');
  top.className = 'note-card-top';

  const catBadge = document.createElement('span');
  catBadge.className = 'badge';
  catBadge.textContent = note.category || 'Personal';
  top.append(catBadge);

  if (isPinned) {
    const pinBadge = document.createElement('span');
    pinBadge.className = 'badge badge-pin';
    pinBadge.innerHTML = SVG_ICONS.pin;
    const pinText = document.createElement('span');
    pinText.textContent = 'Tersemat';
    pinBadge.append(pinText);
    top.append(pinBadge);
  }

  const titleBtn = document.createElement('button');
  titleBtn.type = 'button';
  titleBtn.className = 'note-title-btn';
  titleBtn.textContent = note.title;
  titleBtn.onclick = () => openDetail(note.id);

  const excerpt = document.createElement('p');
  excerpt.className = 'note-excerpt';
  const rawContent = note.content || '';
  excerpt.textContent = rawContent.length > 160
    ? rawContent.slice(0, 160).trimEnd() + '…'
    : (rawContent || 'Tanpa isi tambahan.');

  const meta = document.createElement('small');
  meta.className = 'note-meta';
  meta.textContent = 'Diperbarui ' + formatDate(note.updated_at);

  const actions = document.createElement('div');
  actions.className = 'note-actions';

  const readBtn = document.createElement('button');
  readBtn.type = 'button';
  readBtn.className = 'text-button';
  readBtn.textContent = 'Baca detail';
  readBtn.onclick = () => openDetail(note.id);

  const pinBtn = document.createElement('button');
  pinBtn.type = 'button';
  pinBtn.className = 'text-button';
  pinBtn.textContent = isPinned ? 'Lepas pin' : 'Sematkan';
  pinBtn.onclick = () => togglePin(note.id);

  const editBtn = document.createElement('button');
  editBtn.type = 'button';
  editBtn.className = 'text-button';
  editBtn.textContent = 'Edit';
  editBtn.onclick = () => openEditor(note);

  const removeBtn = document.createElement('button');
  removeBtn.type = 'button';
  removeBtn.className = 'text-button danger';
  removeBtn.textContent = 'Hapus';
  removeBtn.onclick = () => askDeleteNote(note.id, note.title);

  actions.append(readBtn, pinBtn, editBtn, removeBtn);
  card.append(top, titleBtn, excerpt, meta, actions);
  return card;
}

async function loadNotes(query = '', category = '', updateGlobalStats = false) {
  const list = $('#notes-list');
  if (!list) return;
  const seq = ++loadNotesSeq;
  const page = document.body.dataset.page;
  const isFiltered = Boolean(query.trim() || category.trim());

  renderSkeletonCards(list, page === 'dashboard' ? 2 : 4);

  try {
    const params = new URLSearchParams();
    if (query.trim()) params.set('q', query.trim());
    if (category.trim()) params.set('category', category.trim());

    const data = await api('/api/notes' + (params.size ? '?' + params.toString() : ''));
    if (seq !== loadNotesSeq) return;
    state.notes = Array.isArray(data.notes) ? data.notes : [];

    if (!isFiltered || updateGlobalStats || !state.allNotes.length) {
      if (!isFiltered) {
        state.allNotes = state.notes;
      } else if (updateGlobalStats) {
        const allData = await api('/api/notes');
        if (seq !== loadNotesSeq) return;
        state.allNotes = Array.isArray(allData.notes) ? allData.notes : [];
      }
    }

    if (page === 'dashboard') {
      updateDashboardOverview(state.allNotes);
    }

    const sortMode = $('#sort-notes')?.value || 'updated_desc';
    let visibleNotes = sortNotesList(state.notes, sortMode);

    if (page === 'dashboard' && !isFiltered) {
      visibleNotes = visibleNotes.slice(0, 6);
    }

    if (!visibleNotes.length) {
      list.replaceChildren(buildEmptyState(isFiltered));
      return;
    }

    list.replaceChildren(...visibleNotes.map((note, idx) => buildNoteCard(note, idx)));
  } catch (error) {
    if (seq !== loadNotesSeq) return;
    const errBox = document.createElement('div');
    errBox.className = 'empty';
    const heading = document.createElement('h2');
    heading.textContent = 'Gagal memuat catatan';
    const msg = document.createElement('p');
    msg.textContent = error.message;
    const retryBtn = document.createElement('button');
    retryBtn.type = 'button';
    retryBtn.className = 'button ghost';
    retryBtn.textContent = 'Coba lagi';
    retryBtn.onclick = () => refreshNotes();
    errBox.append(heading, msg, retryBtn);
    list.replaceChildren(errBox);
  }
}

function refreshNotes(updateGlobalStats = false) {
  return loadNotes(
    $('#search')?.value || '',
    $('#category-filter')?.value || '',
    updateGlobalStats
  );
}

async function openDetail(id) {
  const modal = $('#detail-modal');
  if (!modal) return;
  const seq = ++detailSeq;
  modal.hidden = false;

  const titleEl = $('#detail-title');
  const categoryEl = $('#detail-category');
  const pinBadgeEl = $('#detail-pin-badge');
  const datesEl = $('#detail-dates');
  const contentEl = $('#detail-content');
  const pinBtn = $('#detail-pin-btn');
  const editBtn = $('#detail-edit-btn');
  const deleteBtn = $('#detail-delete-btn');

  titleEl.textContent = 'Memuat detail…';
  categoryEl.textContent = '…';
  pinBadgeEl.hidden = true;
  datesEl.textContent = '';

  const skeleton = document.createElement('div');
  skeleton.className = 'skeleton-block';
  ['medium', 'title', 'narrow'].forEach(cls => {
    const l = document.createElement('div');
    l.className = 'skeleton-line ' + cls;
    skeleton.append(l);
  });
  contentEl.replaceChildren(skeleton);

  try {
    const data = await api('/api/notes/' + id);
    if (seq !== detailSeq || modal.hidden) return;
    const note = data.note;
    state.activeDetailNote = note;
    const isPinned = Boolean(Number(note.is_pinned));

    titleEl.textContent = note.title;
    categoryEl.textContent = note.category || 'Personal';
    pinBadgeEl.hidden = !isPinned;
    datesEl.textContent =
      'Dibuat ' + formatDate(note.created_at, true) +
      ' · Diperbarui ' + formatDate(note.updated_at, true);
    contentEl.textContent = note.content || 'Tidak ada isi catatan.';

    pinBtn.textContent = isPinned ? 'Lepas pin' : 'Sematkan';
    pinBtn.onclick = async () => {
      await togglePin(note.id);
      if (!modal.hidden) await openDetail(note.id);
    };
    editBtn.onclick = () => {
      modal.hidden = true;
      openEditor(note);
    };
    deleteBtn.onclick = () => {
      modal.hidden = true;
      askDeleteNote(note.id, note.title);
    };
  } catch (error) {
    if (seq !== detailSeq) return;
    modal.hidden = true;
    toast(error.message, true);
  }
}

async function togglePin(id) {
  try {
    const res = await api('/api/notes/' + id + '/pin', { method: 'POST' });
    toast(res?.is_pinned ? 'Catatan disematkan.' : 'Pin catatan dilepas.');
    await refreshNotes(true);
  } catch (error) {
    toast(error.message, true);
  }
}

function openEditor(note = null) {
  const modal = $('#editor');
  const form = $('#note-form');
  if (!modal || !form) return;

  clearFormErrors(form);
  modal.hidden = false;

  const heading = $('#editor-heading');
  if (heading) heading.textContent = note ? 'Edit catatan' : 'Catatan baru';

  const titleInput = $('#note-title');
  const contentInput = $('#note-content');
  const categoryInput = $('#note-category');

  titleInput.value = note?.title || '';
  contentInput.value = note?.content || '';
  const targetCategory = note?.category || 'Personal';
  if (![...categoryInput.options].some(opt => opt.value === targetCategory || opt.text === targetCategory)) {
    const customOption = new Option(targetCategory, targetCategory);
    categoryInput.add(customOption);
  }
  categoryInput.value = targetCategory;
  titleInput.focus();

  let editorReqId = nextRequestId();
  let lastPayloadJson = '';

  form.onsubmit = async event => {
    event.preventDefault();
    clearFormErrors(form);

    const title = titleInput.value.trim();
    const content = contentInput.value.trim();
    const category = categoryInput.value.trim() || 'Personal';

    if (!title || title.length > 160) {
      setFieldError(titleInput, 'Judul wajib diisi (maksimal 160 karakter).');
      return;
    }
    if (content.length > 50000) {
      setFieldError(contentInput, 'Isi catatan maksimal 50.000 karakter.');
      return;
    }

    const payloadJson = JSON.stringify({ title, content, category });
    if (lastPayloadJson && lastPayloadJson !== payloadJson) {
      editorReqId = nextRequestId();
    }
    lastPayloadJson = payloadJson;

    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Menyimpan…';

    try {
      await api(note ? '/api/notes/' + note.id : '/api/notes', {
        method: note ? 'PUT' : 'POST',
        body: payloadJson,
        requestId: editorReqId
      });
      modal.hidden = true;
      toast(note ? 'Catatan diperbarui.' : 'Catatan baru tersimpan.');
      await refreshNotes(true);
    } catch (error) {
      toast(error.message, true);
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = originalText;
    }
  };
}

function askDeleteNote(id, title = '') {
  const modal = $('#confirm-modal');
  if (!modal) return;
  state.pendingDeleteId = id;
  state.pendingDeleteReqId = nextRequestId();
  const targetName = $('#confirm-note-title');
  if (targetName) {
    targetName.textContent = title ? '“' + title + '”' : 'catatan ini';
  }
  modal.hidden = false;
}

async function confirmDeleteNote() {
  const id = state.pendingDeleteId;
  const reqId = state.pendingDeleteReqId;
  const modal = $('#confirm-modal');
  const confirmBtn = $('#confirm-delete-btn');
  if (!id) return;

  confirmBtn.disabled = true;
  confirmBtn.textContent = 'Menghapus…';
  try {
    await api('/api/notes/' + id, { method: 'DELETE', requestId: reqId });
    if (modal) modal.hidden = true;
    state.pendingDeleteId = null;
    state.pendingDeleteReqId = null;
    toast('Catatan dihapus.');
    await refreshNotes(true);
  } catch (error) {
    toast(error.message, true);
  } finally {
    confirmBtn.disabled = false;
    confirmBtn.textContent = 'Ya, hapus';
  }
}

function bindModalDismissals() {
  $('#cancel-editor')?.addEventListener('click', () => { $('#editor').hidden = true; });
  $('#close-editor')?.addEventListener('click', () => { $('#editor').hidden = true; });
  $('#close-detail')?.addEventListener('click', () => { $('#detail-modal').hidden = true; });
  $('#close-detail-foot')?.addEventListener('click', () => { $('#detail-modal').hidden = true; });
  $('#cancel-delete-btn')?.addEventListener('click', () => { $('#confirm-modal').hidden = true; });
  $('#close-confirm')?.addEventListener('click', () => { $('#confirm-modal').hidden = true; });
  $('#confirm-delete-btn')?.addEventListener('click', confirmDeleteNote);

  document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
    backdrop.addEventListener('click', event => {
      if (event.target === backdrop) backdrop.hidden = true;
    });
  });

  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop:not([hidden])').forEach(el => {
        el.hidden = true;
      });
    }
  });
}

function initProfileForm() {
  const profileForm = $('#profile-form');
  if (!profileForm || !state.user) return;

  const nameInput = $('#profile-name');
  const emailInput = $('#profile-email');
  const currentPassInput = $('#current-password');
  const newPassInput = $('#new-password');
  const confirmNewPassInput = $('#confirm-new-password');

  nameInput.value = state.user.name;
  emailInput.value = state.user.email;

  profileForm.querySelectorAll('input').forEach(input => {
    input.addEventListener('input', () => setFieldError(input, ''));
  });

  profileForm.addEventListener('submit', async event => {
    event.preventDefault();
    clearFormErrors(profileForm);

    const name = nameInput.value.trim();
    const currentPassword = currentPassInput.value;
    const newPassword = newPassInput.value;
    const confirmNew = confirmNewPassInput ? confirmNewPassInput.value : newPassword;
    let hasError = false;

    if (name.length < 2 || name.length > 80) {
      setFieldError(nameInput, 'Nama harus terdiri dari 2 sampai 80 karakter.');
      hasError = true;
    }

    if (currentPassword || newPassword || (confirmNewPassInput && confirmNewPassInput.value)) {
      if (!currentPassword || currentPassword.length > 72) {
        setFieldError(currentPassInput, 'Masukkan password saat ini yang valid.');
        hasError = true;
      }
      if (newPassword.length < 8 || newPassword.length > 72) {
        setFieldError(newPassInput, 'Password baru harus terdiri dari 8 sampai 72 karakter.');
        hasError = true;
      }
      if (confirmNewPassInput && newPassword !== confirmNew) {
        setFieldError(confirmNewPassInput, 'Konfirmasi password baru belum cocok.');
        hasError = true;
      }
    }

    if (hasError) return;

    const payload = { name };
    if (newPassword) {
      payload.current_password = currentPassword;
      payload.new_password = newPassword;
    }

    const submitBtn = profileForm.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    try {
      const result = await api('/api/me', {
        method: 'PUT',
        body: JSON.stringify(payload)
      });
      state.user = result.user;
      syncUserIdentity(result.user);
      currentPassInput.value = '';
      newPassInput.value = '';
      if (confirmNewPassInput) confirmNewPassInput.value = '';
      nameInput.value = result.user.name;
      emailInput.value = result.user.email;
      toast('Profil berhasil diperbarui.');
    } catch (error) {
      if (error.code === 'CURRENT_PASSWORD_INVALID') {
        setFieldError(currentPassInput, error.message);
      }
      toast(error.message, true);
    } finally {
      submitBtn.disabled = false;
    }
  });
}

async function start() {
  const page = document.body.dataset.page;
  const flash = sessionStorage.getItem('noteme_flash');
  if (flash) {
    sessionStorage.removeItem('noteme_flash');
    toast(flash);
  }

  if (page === 'login' || page === 'register') {
    initAuthPage(page, toast);
    return;
  }

  if (['dashboard', 'notes', 'profile'].includes(page)) {
    try {
      const user = await fetchCurrentUser();
      state.user = user;
      syncUserIdentity(user);
    } catch {
      location.href = 'login.html';
      return;
    }

    document.querySelectorAll('[data-logout]').forEach(btn => {
      btn.addEventListener('click', performLogout);
    });
    $('#logout')?.addEventListener('click', performLogout);

    bindModalDismissals();

    if (page === 'profile') {
      initProfileForm();
      return;
    }

    const search = $('#search');
    const categoryFilter = $('#category-filter');
    const sortSelect = $('#sort-notes');

    const urlParams = new URLSearchParams(location.search);
    const initialCategory = urlParams.get('category') || '';
    if (categoryFilter && initialCategory) {
      if (![...categoryFilter.options].some(o => o.value === initialCategory || o.text === initialCategory)) {
        categoryFilter.add(new Option(initialCategory, initialCategory));
      }
      categoryFilter.value = initialCategory;
    }

    let searchTimer = null;
    if (search) {
      search.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
          loadNotes(search.value, categoryFilter?.value || '');
        }, 220);
      });
    }

    if (categoryFilter) {
      categoryFilter.addEventListener('change', () => {
        loadNotes(search?.value || '', categoryFilter.value);
      });
    }

    if (sortSelect) {
      sortSelect.addEventListener('change', () => {
        const list = $('#notes-list');
        if (!list || !state.notes.length) return;
        const sorted = sortNotesList(state.notes, sortSelect.value);
        list.replaceChildren(...sorted.map((note, idx) => buildNoteCard(note, idx)));
      });
    }

    $('#create-note')?.addEventListener('click', () => openEditor());
    await loadNotes('', categoryFilter?.value || '', true);
  }
}

document.addEventListener('DOMContentLoaded', start);
