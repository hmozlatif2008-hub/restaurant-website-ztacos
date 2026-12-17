let csrfToken = '';
const apiBase = document.querySelector('meta[name="ztacos-api-base"]')?.content || '/api';
export async function api(path, options = {}) {
  const headers = new Headers(options.headers || {});
  let body = options.body;
  if (body && !(body instanceof FormData) && typeof body !== 'string') {
    headers.set('Content-Type', 'application/json'); body = JSON.stringify(body);
  }
  if (options.method && options.method !== 'GET' && csrfToken) headers.set('X-CSRF-Token', csrfToken);
  const response = await fetch(`${apiBase}${path}`, { ...options, body, headers, credentials: 'include' });
  const payload = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(payload.error || `Erreur ${response.status}`);
  if (payload.token) csrfToken = payload.token;
  if (payload.csrf) csrfToken = payload.csrf;
  return payload;
}
export async function initSession() { return api('/csrf'); }
