window.NOTEME_CONFIG = { API_BASE_URL: 'http://127.0.0.1:8000', FRONTEND_ASSET_BASE_URL: 'http://127.0.0.1:5500' };
document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('[data-api-docs]').forEach(link => { link.href = window.NOTEME_CONFIG.API_BASE_URL + '/docs/api'; }));
