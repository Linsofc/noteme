const API = window.NOTEME_CONFIG.API_BASE_URL;

async function api(path, options = {}) {
  const { redirectOn401, ...fetchOptions } = options;
  const method = (fetchOptions.method || 'GET').toUpperCase();
  const headers = { ...(fetchOptions.headers || {}) };
  if (fetchOptions.body !== undefined && !headers['Content-Type']) {
    headers['Content-Type'] = 'application/json';
  }
  const csrf = sessionStorage.getItem('noteme_csrf');
  if (csrf && ['POST', 'PUT', 'DELETE'].includes(method)) {
    headers['X-CSRF-Token'] = csrf;
  }

  let response;
  try {
    response = await fetch(API + path, {
      ...fetchOptions,
      method,
      headers,
      credentials: 'include'
    });
  } catch {
    throw new Error('Tidak dapat terhubung ke Main Server. Pastikan server aktif.');
  }

  const result = await response.json().catch(() => ({
    success: false,
    error: { code: 'INVALID_RESPONSE', message: 'Respons server tidak valid.' }
  }));

  if (!response.ok || result.success === false) {
    const code = result.error?.code || 'HTTP_' + response.status;
    const page = document.body?.dataset?.page || '';
    const shouldRedirect = redirectOn401 ?? ['dashboard', 'notes', 'profile'].includes(page);

    if (response.status === 401 && code === 'UNAUTHENTICATED' && shouldRedirect) {
      sessionStorage.removeItem('noteme_csrf');
      sessionStorage.setItem('noteme_flash', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
      location.href = 'login.html';
    }

    const err = new Error(result.error?.message || 'Permintaan gagal diproses.');
    err.code = code;
    err.status = response.status;
    throw err;
  }

  return result.data;
}
