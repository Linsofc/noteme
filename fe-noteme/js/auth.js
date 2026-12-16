function setFieldError(input, message = '') {
  if (!input) return;
  input.classList.toggle('input-invalid', Boolean(message));
  const holder = input.closest('label, .field');
  if (!holder) return;
  let err = holder.querySelector('.field-error');
  if (!err && message) {
    err = document.createElement('span');
    err.className = 'field-error';
    holder.append(err);
  }
  if (err) {
    err.textContent = message;
    err.hidden = !message;
  }
}

function clearFormErrors(form) {
  form?.querySelectorAll('input, textarea, select').forEach(el => setFieldError(el, ''));
}

async function fetchCurrentUser(redirectOn401 = false) {
  const result = await api('/api/me', { redirectOn401 });
  if (result?.csrf_token) {
    sessionStorage.setItem('noteme_csrf', result.csrf_token);
  }
  return result.user;
}

async function performLogout() {
  try {
    await api('/api/logout', { method: 'POST', redirectOn401: false });
  } catch {
    // Session may already be expired
  }
  sessionStorage.removeItem('noteme_csrf');
  location.href = 'index.html';
}

function initAuthPage(page, notify) {
  fetchCurrentUser(false)
    .then(() => {
      location.href = 'dashboard.html';
    })
    .catch(() => {
      // Not logged in; stay on login/register page
    });

  const form = document.querySelector('#auth-form');
  if (!form) return;

  form.querySelectorAll('input').forEach(input => {
    input.addEventListener('input', () => setFieldError(input, ''));
  });

  form.addEventListener('submit', async event => {
    event.preventDefault();
    clearFormErrors(form);

    const nameInput = form.elements.namedItem('name');
    const emailInput = form.elements.namedItem('email');
    const passInput = form.elements.namedItem('password');
    const confirmInput = form.elements.namedItem('confirm_password');

    const email = (emailInput?.value || '').trim();
    const password = passInput?.value || '';
    let hasError = false;

    if (page === 'register') {
      const name = (nameInput?.value || '').trim();
      if (name.length < 2 || name.length > 80) {
        setFieldError(nameInput, 'Nama harus terdiri dari 2 sampai 80 karakter.');
        hasError = true;
      }
    }

    if (!email || email.length > 190 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      setFieldError(emailInput, 'Masukkan alamat email yang valid.');
      hasError = true;
    }

    if (password.length < 8 || password.length > 72) {
      setFieldError(passInput, 'Password harus terdiri dari 8 sampai 72 karakter.');
      hasError = true;
    }

    if (page === 'register' && confirmInput && password !== confirmInput.value) {
      setFieldError(confirmInput, 'Konfirmasi password belum cocok.');
      hasError = true;
    }

    if (hasError) return;

    const payload = page === 'register'
      ? { name: nameInput.value.trim(), email, password }
      : { email, password };

    const button = form.querySelector('button[type="submit"], button.button');
    const originalLabel = button.textContent;
    button.disabled = true;
    button.textContent = page === 'login' ? 'Memeriksa akun…' : 'Mendaftarkan…';

    try {
      const result = await api('/api/' + page, {
        method: 'POST',
        body: JSON.stringify(payload),
        redirectOn401: false
      });
      if (result?.csrf_token) {
        sessionStorage.setItem('noteme_csrf', result.csrf_token);
      }
      if (page === 'register') {
        sessionStorage.setItem('noteme_flash', 'Akun berhasil dibuat. Silakan masuk.');
        location.href = 'login.html';
      } else {
        location.href = 'dashboard.html';
      }
    } catch (error) {
      if (error.code === 'EMAIL_EXISTS' && emailInput) {
        setFieldError(emailInput, error.message);
      } else if (error.code === 'INVALID_CREDENTIALS' && passInput) {
        setFieldError(passInput, error.message);
      }
      notify(error.message, true);
    } finally {
      button.disabled = false;
      button.textContent = originalLabel;
    }
  });
}
