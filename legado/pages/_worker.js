const SESSION = '__Host-ifto-session';
const NONCE = '__Host-ifto-nonce';
const COOKIE_FLAGS = 'Path=/; Secure; HttpOnly; SameSite=Lax';
const PRIVATE = { 'Cache-Control': 'no-store' };
const IFTO_DOMAIN = /^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)*ifto\.edu\.br$/i;
let keys;
let keysExpireAt = 0;

function getCookie(request, name) {
  return (request.headers.get('Cookie') || '').split(/;\s*/)
    .find((cookie) => cookie.startsWith(`${name}=`))?.slice(name.length + 1);
}

function cookie(name, value, maxAge) {
  return `${name}=${value}; ${COOKIE_FLAGS}; Max-Age=${maxAge}`;
}

function redirect(path) {
  return new Response(null, { status: 303, headers: { ...PRIVATE, Location: path } });
}

function decodeBase64Url(value) {
  return Uint8Array.from(atob(value.replace(/-/g, '+').replace(/_/g, '/')), (char) => char.charCodeAt(0));
}

function isInstitutionalAccount(claims) {
  const emailDomain = typeof claims?.email === 'string' ? claims.email.split('@').pop().toLowerCase() : '';
  return claims?.email_verified === true &&
    typeof claims.hd === 'string' && IFTO_DOMAIN.test(claims.hd) && IFTO_DOMAIN.test(emailDomain);
}

async function googleKey(id) {
  if (!keys || Date.now() >= keysExpireAt) {
    const response = await fetch('https://www.googleapis.com/oauth2/v3/certs');
    if (!response.ok) throw new Error('Chaves do Google indisponíveis');
    ({ keys } = await response.json());
    const maxAge = Number(response.headers.get('Cache-Control')?.match(/max-age=(\d+)/)?.[1] || 60);
    keysExpireAt = Date.now() + maxAge * 1000;
  }
  return keys.find((key) => key.kid === id && key.kty === 'RSA');
}

async function verifyGoogleToken(token, clientId) {
  if (typeof token !== 'string' || token.length > 3800 || !/^[\w-]+\.[\w-]+\.[\w-]+$/.test(token)) return null;
  try {
    const [header, payload, signature] = token.split('.');
    const decoder = new TextDecoder();
    const meta = JSON.parse(decoder.decode(decodeBase64Url(header)));
    const claims = JSON.parse(decoder.decode(decodeBase64Url(payload)));
    const now = Date.now() / 1000;
    if (meta.alg !== 'RS256' || typeof meta.kid !== 'string' || claims.aud !== clientId ||
        !['https://accounts.google.com', 'accounts.google.com'].includes(claims.iss) ||
        !Number.isFinite(claims.exp) || claims.exp <= now || typeof claims.sub !== 'string' || !claims.sub) return null;
    const jwk = await googleKey(meta.kid);
    if (!jwk) return null;
    const algorithm = { name: 'RSASSA-PKCS1-v1_5', hash: 'SHA-256' };
    const key = await crypto.subtle.importKey('jwk', jwk, algorithm, false, ['verify']);
    const valid = await crypto.subtle.verify(algorithm, key, decodeBase64Url(signature), new TextEncoder().encode(`${header}.${payload}`));
    return valid ? claims : null;
  } catch {
    return null;
  }
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    const clientId = env.GOOGLE_CLIENT_ID;
    if (!/^[\w-]+\.apps\.googleusercontent\.com$/.test(clientId || '')) {
      return new Response('Login do Google ainda não configurado.', { status: 503, headers: PRIVATE });
    }

    if (url.pathname === '/api/login' && request.method === 'POST') {
      if (request.headers.get('Origin') !== url.origin) return new Response(null, { status: 403, headers: PRIVATE });
      const data = await request.json().catch(() => null);
      const claims = await verifyGoogleToken(data?.credential, clientId);
      const nonce = getCookie(request, NONCE);
      if (!claims || !nonce || claims.nonce !== nonce) return new Response(null, { status: 401, headers: PRIVATE });
      if (!isInstitutionalAccount(claims)) return new Response(null, { status: 403, headers: PRIVATE });
      const headers = new Headers(PRIVATE);
      headers.append('Set-Cookie', cookie(SESSION, data.credential, Math.floor(claims.exp - Date.now() / 1000)));
      headers.append('Set-Cookie', cookie(NONCE, '', 0));
      return new Response(null, { status: 204, headers });
    }

    if (url.pathname === '/api/logout' && request.method === 'POST') {
      if (request.headers.get('Origin') !== url.origin) return new Response(null, { status: 403, headers: PRIVATE });
      const response = redirect('/entrar');
      response.headers.append('Set-Cookie', cookie(SESSION, '', 0));
      return response;
    }

    if (['/login.css', '/login.js', '/favicon.svg', '/privacidade', '/privacidade.html'].includes(url.pathname)) return env.ASSETS.fetch(request);
    const identity = await verifyGoogleToken(getCookie(request, SESSION), clientId);
    const claims = isInstitutionalAccount(identity) ? identity : null;
    if (url.pathname === '/api/session') {
      return claims ? Response.json({ id: claims.sub, name: claims.name, picture: claims.picture }, { headers: PRIVATE })
        : new Response(null, { status: 401, headers: PRIVATE });
    }

    if (url.pathname === '/entrar' && request.method === 'GET') {
      if (claims) return redirect('/');
      const nonce = crypto.randomUUID();
      const html = await env.ASSETS.fetch(new Request(new URL('/login', url)));
      if (!html.ok) return new Response('Tela de login indisponível.', { status: 503, headers: PRIVATE });
      const body = (await html.text()).replace('__GOOGLE_CLIENT_ID__', clientId).replace('__LOGIN_NONCE__', nonce);
      return new Response(body, { status: html.status, headers: {
        ...PRIVATE,
        'Content-Type': 'text/html; charset=utf-8',
        'Cross-Origin-Opener-Policy': 'same-origin-allow-popups',
        'Set-Cookie': cookie(NONCE, nonce, 600),
      } });
    }

    if (!claims) return redirect('/entrar');
    const asset = await env.ASSETS.fetch(request);
    const response = new Response(asset.body, asset);
    response.headers.set('Cache-Control', 'private, no-store');
    return response;
  },
};
